"""SQLite simulation of SiAkad relational/report behavior.
This is a lightweight regression aid, NOT a substitute for running MySQL/MariaDB + PHP in XAMPP.
Run: python tests/sqlite-regression.py
"""
import json
import pathlib
import re
import sqlite3

ROOT = pathlib.Path(__file__).resolve().parents[1]
sql_file = (ROOT / 'database/01_schema_dan_data.sql').read_text(encoding='utf-8')
con = sqlite3.connect(':memory:')
con.row_factory = sqlite3.Row
con.execute('PRAGMA foreign_keys=ON')
con.executescript('''
CREATE TABLE mahasiswa(nim CHAR(10) PRIMARY KEY,nama VARCHAR(50) NOT NULL,prodi VARCHAR(30) NOT NULL,angkatan INT NOT NULL);
CREATE TABLE dosen(nidn CHAR(10) PRIMARY KEY,nama_dosen VARCHAR(50) NOT NULL,email VARCHAR(50));
CREATE TABLE matakuliah(kode_mk CHAR(5) PRIMARY KEY,nama_mk VARCHAR(50) NOT NULL,sks INT NOT NULL,nidn CHAR(10),FOREIGN KEY(nidn) REFERENCES dosen(nidn));
CREATE TABLE krs(nim CHAR(10) NOT NULL,kode_mk CHAR(5) NOT NULL,semester VARCHAR(20) NOT NULL,nilai_angka DECIMAL(5,2),PRIMARY KEY(nim,kode_mk,semester),FOREIGN KEY(nim) REFERENCES mahasiswa(nim),FOREIGN KEY(kode_mk) REFERENCES matakuliah(kode_mk));
CREATE TABLE users(id_user INTEGER PRIMARY KEY,username TEXT UNIQUE,password_hash TEXT,nama_tampil TEXT,role TEXT,nidn CHAR(10),is_active INT,FOREIGN KEY(nidn) REFERENCES dosen(nidn));
''')

# Load original sample INSERT statements from the project schema.
for table in ('mahasiswa', 'dosen', 'matakuliah', 'krs'):
    match = re.search(rf'INSERT INTO {table}(?:\s*\([^)]*\))?\s+VALUES\s*(.*?);', sql_file, re.S | re.I)
    if not match:
        raise RuntimeError(f'Missing seed data for {table}')
    con.executescript(f'INSERT INTO {table} VALUES {match.group(1)};')
con.commit()

# Raw report SQL equivalent to app/Models/ReportModel.php.
queries = {
    '2a': ("SELECT prodi, COUNT(*) AS jumlah_mahasiswa FROM mahasiswa GROUP BY prodi ORDER BY prodi", ()),
    '2b': ("SELECT mk.nama_mk,mk.sks,d.nama_dosen FROM matakuliah mk INNER JOIN dosen d ON d.nidn=mk.nidn ORDER BY mk.kode_mk", ()),
    '2c': ("SELECT mk.nama_mk,ROUND(AVG(k.nilai_angka),2) AS rata_rata FROM matakuliah mk INNER JOIN krs k ON k.kode_mk=mk.kode_mk WHERE k.nilai_angka IS NOT NULL GROUP BY mk.kode_mk,mk.nama_mk ORDER BY rata_rata DESC", ()),
    '2d': ("SELECT d.nama_dosen,COUNT(mk.kode_mk) AS jumlah_mk FROM dosen d INNER JOIN matakuliah mk ON mk.nidn=d.nidn GROUP BY d.nidn,d.nama_dosen HAVING COUNT(mk.kode_mk)>=2 ORDER BY d.nama_dosen", ()),
    '2e': ("SELECT m.nim,m.nama,SUM(mk.sks) AS total_sks FROM mahasiswa m INNER JOIN krs k ON k.nim=m.nim INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE k.semester=? GROUP BY m.nim,m.nama HAVING SUM(mk.sks)>8 ORDER BY total_sks DESC,m.nama", ('2026/2027 Ganjil',)),
    '2f': ("SELECT m.nim,m.nama,k.nilai_angka FROM mahasiswa m INNER JOIN krs k ON k.nim=m.nim INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE m.angkatan=? AND mk.kode_mk=? ORDER BY k.nilai_angka DESC", (2024, 'IF201')),
    '2g': ("SELECT mk.nama_mk,MAX(k.nilai_angka) AS nilai_tertinggi,MIN(k.nilai_angka) AS nilai_terendah,COUNT(k.nim) AS jumlah_peserta FROM matakuliah mk INNER JOIN krs k ON k.kode_mk=mk.kode_mk AND k.semester=? GROUP BY mk.kode_mk,mk.nama_mk ORDER BY mk.kode_mk", ('2026/2027 Ganjil',)),
    '2h': ("SELECT mk.nama_mk FROM matakuliah mk LEFT JOIN krs k ON k.kode_mk=mk.kode_mk AND k.semester=? WHERE k.nim IS NULL ORDER BY mk.nama_mk", ('2026/2027 Ganjil',)),
    '2i': ("SELECT m.nim,m.nama,ROUND(SUM(k.nilai_angka*mk.sks)/SUM(mk.sks),2) AS rata_tertimbang FROM mahasiswa m INNER JOIN krs k ON k.nim=m.nim INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE k.nilai_angka IS NOT NULL GROUP BY m.nim,m.nama HAVING SUM(k.nilai_angka*mk.sks)/SUM(mk.sks)>=80 ORDER BY rata_tertimbang DESC", ()),
    '2j': ("SELECT mk.nama_mk,COUNT(DISTINCT k.nim) AS jumlah_tidak_lulus FROM matakuliah mk INNER JOIN krs k ON k.kode_mk=mk.kode_mk WHERE k.nilai_angka<55 GROUP BY mk.kode_mk,mk.nama_mk HAVING COUNT(DISTINCT k.nim)>=2 ORDER BY jumlah_tidak_lulus DESC", ()),
}
report_rows = {key: [dict(row) for row in con.execute(query, params).fetchall()] for key, (query, params) in queries.items()}
expected = {'2a': 2, '2b': 6, '2c': 6, '2d': 2, '2e': 3, '2f': 3, '2g': 5, '2h': 1, '2i': 2, '2j': 1}
assert {key: len(rows) for key, rows in report_rows.items()} == expected
assert report_rows['2a'] == [
    {'prodi': 'Informatika', 'jumlah_mahasiswa': 4},
    {'prodi': 'Sistem Informasi', 'jumlah_mahasiswa': 2},
]
assert report_rows['2c'][0]['rata_rata'] == 90.0
assert report_rows['2c'][-1]['rata_rata'] == 68.75
assert report_rows['2h'] == [{'nama_mk': 'Kecerdasan Buatan'}]
assert report_rows['2j'] == [{'nama_mk': 'Basis Data', 'jumlah_tidak_lulus': 2}]

# Demonstrate that duplicate primary-key changes are rejected and rolled back.
old_student_count = con.execute('SELECT COUNT(*) FROM mahasiswa').fetchone()[0]
con.execute('BEGIN')
try:
    con.execute('INSERT INTO mahasiswa VALUES(?,?,?,?)', ('2401010002', 'Duplikat', 'Informatika', 2024))
    raise AssertionError('Duplicate NIM should have failed')
except sqlite3.IntegrityError:
    con.rollback()
assert con.execute('SELECT COUNT(*) FROM mahasiswa').fetchone()[0] == old_student_count

# Rekey student NIM and preserve all KRS references.
con.execute('BEGIN')
con.execute('INSERT INTO mahasiswa VALUES(?,?,?,?)', ('2601010099', 'Bagus Test', 'Manajemen Informatika', 2025))
con.execute('UPDATE krs SET nim=? WHERE nim=?', ('2601010099', '2501010006'))
con.execute('DELETE FROM mahasiswa WHERE nim=?', ('2501010006',))
con.commit()
assert con.execute('SELECT COUNT(*) FROM krs WHERE nim=?', ('2601010099',)).fetchone()[0] == 2
assert con.execute('SELECT COUNT(*) FROM mahasiswa WHERE nim=?', ('2501010006',)).fetchone()[0] == 0

# Rekey lecturer NIDN and update both matakuliah and users references.
con.execute('INSERT INTO users VALUES(1,"demo","hash","Dosen Demo","dosen","0011018001",1)')
con.commit()
con.execute('BEGIN')
con.execute('INSERT INTO dosen VALUES(?,?,?)', ('0099999999', 'Dosen Baru', 'new@kampus.ac.id'))
con.execute('UPDATE matakuliah SET nidn=? WHERE nidn=?', ('0099999999', '0011018001'))
con.execute('UPDATE users SET nidn=? WHERE nidn=?', ('0099999999', '0011018001'))
con.execute('DELETE FROM dosen WHERE nidn=?', ('0011018001',))
con.commit()
assert con.execute('SELECT COUNT(*) FROM matakuliah WHERE nidn=?', ('0099999999',)).fetchone()[0] == 2
assert con.execute('SELECT nidn FROM users WHERE id_user=1').fetchone()[0] == '0099999999'

# Rekey course code and make sure KRS joins display the new course record.
con.execute('BEGIN')
con.execute('INSERT INTO matakuliah VALUES(?,?,?,?)', ('IF299', 'Basis Data Revisi', 3, '0099999999'))
con.execute('UPDATE krs SET kode_mk=? WHERE kode_mk=?', ('IF299', 'IF201'))
con.execute('DELETE FROM matakuliah WHERE kode_mk=?', ('IF201',))
con.commit()
assert con.execute('SELECT COUNT(*) FROM krs WHERE kode_mk=?', ('IF299',)).fetchone()[0] == 6
assert con.execute('SELECT mk.nama_mk FROM krs k JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE k.kode_mk=? LIMIT 1', ('IF299',)).fetchone()[0] == 'Basis Data Revisi'

# Edit a KRS key without losing its grade.
original = ('2401010002', 'IF299', '2026/2027 Ganjil')
target = ('2401010002', 'IF299', '2027/2028 Ganjil')
con.execute('BEGIN')
exists = con.execute('SELECT 1 FROM krs WHERE nim=? AND kode_mk=? AND semester=?', original).fetchone()
assert exists
new_sks = con.execute('SELECT sks FROM matakuliah WHERE kode_mk=?', (target[1],)).fetchone()[0]
other_sks = con.execute('SELECT COALESCE(SUM(mk.sks),0) FROM krs k JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE k.nim=? AND k.semester=? AND NOT(k.nim=? AND k.kode_mk=? AND k.semester=?)', (target[0], target[2], *original)).fetchone()[0]
assert other_sks + new_sks <= 24
con.execute('UPDATE krs SET nim=?,kode_mk=?,semester=? WHERE nim=? AND kode_mk=? AND semester=?', (*target, *original))
con.commit()
assert con.execute('SELECT nilai_angka FROM krs WHERE nim=? AND kode_mk=? AND semester=?', target).fetchone()[0] == 92

# Change grade: summary/status and average query now see the updated score.
con.execute('UPDATE krs SET nilai_angka=40 WHERE nim=? AND kode_mk=? AND semester=?', target)
assert con.execute('SELECT nilai_angka<55 FROM krs WHERE nim=? AND kode_mk=? AND semester=?', target).fetchone()[0] == 1
con.execute('UPDATE krs SET nilai_angka=NULL WHERE nim=? AND kode_mk=? AND semester=?', target)
assert con.execute('SELECT nilai_angka FROM krs WHERE nim=? AND kode_mk=? AND semester=?', target).fetchone()[0] is None

# New prodi and cohort appear dynamically in distinct filter options and dashboards.
con.execute('INSERT INTO mahasiswa VALUES(?,?,?,?)', ('2601010098', 'Mahasiswa Baru', 'Sistem Teknologi Informasi', 2026))
programs = [row[0] for row in con.execute('SELECT DISTINCT prodi FROM mahasiswa ORDER BY prodi')]
cohorts = [row[0] for row in con.execute('SELECT DISTINCT angkatan FROM mahasiswa ORDER BY angkatan DESC')]
assert 'Sistem Teknologi Informasi' in programs and 2026 in cohorts
assert con.execute('SELECT COUNT(*) FROM mahasiswa').fetchone()[0] == 7

print(json.dumps({
    'baseline_report_row_counts': {key: len(rows) for key, rows in report_rows.items()},
    'primary_key_rekey': 'student, lecturer, course: PASS',
    'rekey_preserves_relations': 'PASS',
    'krs_edit_preserves_grade': 'PASS',
    'grade_update_and_null': 'PASS',
    'dynamic_program_and_cohort_options': 'PASS',
    'dynamic_student_count_after_insert': con.execute('SELECT COUNT(*) FROM mahasiswa').fetchone()[0],
}, indent=2))
