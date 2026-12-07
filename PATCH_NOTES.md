# SiAkad Advanced — audit dan perbaikan form/data dinamis

## Perbaikan input utama

1. Field `mahasiswa.nim`, `dosen.nidn`, dan `matakuliah.kode_mk` dapat diisi ketika tambah dan diedit ketika ubah. Field tersebut sebelumnya terkunci pada mode edit.
2. Perubahan NIM memindahkan seluruh referensi KRS secara transaksional tanpa mengubah struktur empat tabel inti.
3. Perubahan NIDN memperbarui foreign key mata kuliah dan relasi akun dosen dalam satu transaksi.
4. Perubahan kode mata kuliah memperbarui referensi KRS dalam satu transaksi.
5. Jika key baru duplikat atau operasi relasi gagal, transaksi di-rollback dan data lama tetap dipertahankan.
6. KRS sekarang memiliki form edit untuk mengubah mahasiswa, mata kuliah, dan semester; nilai lama dipertahankan, duplikasi dan batas SKS diperiksa ulang.
7. Nilai dapat dikosongkan kembali menjadi NULL; kolom identitas di dialog nilai tetap non-editable dengan sengaja, karena identitas transaksi dikelola melalui KRS.

## Audit semua form

- Mahasiswa: NIM, nama, prodi, angkatan — create/update.
- Dosen: NIDN, nama dosen, email — create/update.
- Mata kuliah: kode, nama, SKS, dosen pengampu — create/update.
- KRS: mahasiswa, kode MK, semester — create/update.
- Nilai: nilai angka 0–100 atau NULL — create/update pada record KRS.
- Pengaturan: semester aktif, batas SKS, nama institusi, workspace. Nilai batas lulus 55 dipertahankan sesuai ketentuan latihan.
- Pengguna: nama tampilan, username, role, relasi dosen, status akun, password opsional saat edit. Self-role dan self-deactivation dilindungi.
- Activity log: read-only untuk menjaga integritas catatan audit.

## Data dinamis

- Pilihan prodi dan angkatan berasal dari `SELECT DISTINCT` tabel mahasiswa, ditambah input prodi bebas maksimal 30 karakter.
- Daftar dosen, mata kuliah, semester, mahasiswa, dan peserta berasal dari database.
- Query dashboard dan laporan membaca data terbaru. Query 2f menerima pilihan kode MK dan angkatan dinamis dari UI; semua report 2a–2j tetap raw SQL eksplisit tanpa subquery.
- Setelah penyimpanan berhasil, controller redirect ke halaman daftar yang memuat ulang data dari database.
- Nama workspace/institusi dan semester aktif mengikuti tabel `app_settings`.

## Validasi dan keamanan

- Server-side validation: NIM/NIDN tepat 10 digit, kode MK tepat 5 alfanumerik, panjang kolom, format email, SKS, nilai, semester, serta relasi foreign key.
- Seluruh masukan ke query memakai prepared statements.
- Pengubahan primary key yang melibatkan banyak tabel memakai transaksi.
- Form POST menggunakan CSRF token.

## Pemeriksaan yang dilakukan

- PHP lint: seluruh 45 file PHP lulus.
- JavaScript syntax check: semua file JS lulus.
- Render test: field utama tersedia dan tidak readonly/disabled di form tambah/edit.
- SQLite relational simulation: baseline query 2a–2j, perubahan NIM/NIDN/kode MK, perubahan KRS, dan pilihan data dinamis lulus. SQLite digunakan hanya untuk simulasi logika relasi; bukan pengganti uji MySQL.
- HTTP smoke test: halaman login merespons HTTP 200 di PHP built-in server.

## Batas pengujian

Lingkungan pembuat source tidak menyediakan MySQL/MariaDB maupun ekstensi `pdo_mysql`; karena itu koneksi PHP-MySQL, login ke database, dan transaksi MySQL aktual tetap perlu diuji di XAMPP pengguna.
