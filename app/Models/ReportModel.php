<?php
namespace SiAkad\Models;
use SiAkad\Core\Database;

class ReportModel
{
    private $db;
    public function __construct(){ $this->db=Database::connection(); }
    private function rows(string $sql,array $params=[]): array { $s=$this->db->prepare($sql);$s->execute($params);return $s->fetchAll(); }
    public function report2a(): array { return $this->rows('/* Soal 2a */ SELECT prodi, COUNT(*) AS jumlah_mahasiswa FROM mahasiswa GROUP BY prodi ORDER BY prodi'); }
    public function report2b(): array { return $this->rows('/* Soal 2b */ SELECT mk.nama_mk,mk.sks,d.nama_dosen FROM matakuliah mk INNER JOIN dosen d ON d.nidn=mk.nidn ORDER BY mk.kode_mk'); }
    public function report2c(): array { return $this->rows('/* Soal 2c */ SELECT mk.nama_mk,ROUND(AVG(k.nilai_angka),2) AS rata_rata FROM matakuliah mk INNER JOIN krs k ON k.kode_mk=mk.kode_mk WHERE k.nilai_angka IS NOT NULL GROUP BY mk.kode_mk,mk.nama_mk ORDER BY rata_rata DESC'); }
    public function report2d(): array { return $this->rows('/* Soal 2d */ SELECT d.nama_dosen,COUNT(mk.kode_mk) AS jumlah_mk FROM dosen d INNER JOIN matakuliah mk ON mk.nidn=d.nidn GROUP BY d.nidn,d.nama_dosen HAVING COUNT(mk.kode_mk)>=2 ORDER BY d.nama_dosen'); }
    public function report2e(string $semester): array { return $this->rows('/* Soal 2e */ SELECT m.nim,m.nama,SUM(mk.sks) AS total_sks FROM mahasiswa m INNER JOIN krs k ON k.nim=m.nim INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE k.semester=? GROUP BY m.nim,m.nama HAVING SUM(mk.sks)>8 ORDER BY total_sks DESC,m.nama',[$semester]); }
    public function report2f(string $kode='IF201',int $angkatan=2024): array { return $this->rows('/* Soal 2f */ SELECT m.nim,m.nama,k.nilai_angka FROM mahasiswa m INNER JOIN krs k ON k.nim=m.nim INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE m.angkatan=? AND mk.kode_mk=? ORDER BY k.nilai_angka DESC',[$angkatan,$kode]); }
    public function report2g(string $semester): array { return $this->rows('/* Soal 2g */ SELECT mk.nama_mk,MAX(k.nilai_angka) AS nilai_tertinggi,MIN(k.nilai_angka) AS nilai_terendah,COUNT(k.nim) AS jumlah_peserta FROM matakuliah mk INNER JOIN krs k ON k.kode_mk=mk.kode_mk AND k.semester=? GROUP BY mk.kode_mk,mk.nama_mk ORDER BY mk.kode_mk',[$semester]); }
    public function report2h(string $semester): array { return $this->rows('/* Soal 2h */ SELECT mk.nama_mk FROM matakuliah mk LEFT JOIN krs k ON k.kode_mk=mk.kode_mk AND k.semester=? WHERE k.nim IS NULL ORDER BY mk.nama_mk',[$semester]); }
    public function report2i(): array { return $this->rows('/* Soal 2i */ SELECT m.nim,m.nama,ROUND(SUM(k.nilai_angka*mk.sks)/SUM(mk.sks),2) AS rata_tertimbang FROM mahasiswa m INNER JOIN krs k ON k.nim=m.nim INNER JOIN matakuliah mk ON mk.kode_mk=k.kode_mk WHERE k.nilai_angka IS NOT NULL GROUP BY m.nim,m.nama HAVING SUM(k.nilai_angka*mk.sks)/SUM(mk.sks)>=80 ORDER BY rata_tertimbang DESC'); }
    public function report2j(): array { return $this->rows('/* Soal 2j */ SELECT mk.nama_mk,COUNT(DISTINCT k.nim) AS jumlah_tidak_lulus FROM matakuliah mk INNER JOIN krs k ON k.kode_mk=mk.kode_mk WHERE k.nilai_angka<55 GROUP BY mk.kode_mk,mk.nama_mk HAVING COUNT(DISTINCT k.nim)>=2 ORDER BY jumlah_tidak_lulus DESC'); }
    public function all(string $semester,string $kodeMk,int $angkatan): array { return ['2a'=>$this->report2a(),'2b'=>$this->report2b(),'2c'=>$this->report2c(),'2d'=>$this->report2d(),'2e'=>$this->report2e($semester),'2f'=>$this->report2f($kodeMk,$angkatan),'2g'=>$this->report2g($semester),'2h'=>$this->report2h($semester),'2i'=>$this->report2i(),'2j'=>$this->report2j()]; }
}
