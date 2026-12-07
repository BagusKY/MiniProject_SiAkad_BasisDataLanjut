# SiAkad Advanced — QA Summary

Pemeriksaan source sebelum diserahkan:

- 45 file PHP lulus `php -l`.
- Semua file JavaScript lulus `node --check`.
- Form render audit memastikan kolom primary key pada form tambah/edit tersedia dan tidak readonly/disabled.
- SQLite relational simulation memeriksa baseline jumlah hasil query 2a–2j, perubahan primary key NIM/NIDN/kode MK, relasi KRS, perubahan KRS, nilai dan NULL, serta opsi prodi/angkatan dinamis.
- PHP built-in server smoke test: halaman login merespons HTTP 200.

## Batas QA

Runtime ini tidak memiliki MySQL/MariaDB dan PHP extension `pdo_mysql`, sehingga koneksi database aktual, autentikasi berbasis MySQL, `SELECT ... FOR UPDATE`, dan transaksi InnoDB belum diuji di XAMPP. SQLite simulation hanya untuk memeriksa logika relasional dan baseline query yang kompatibel; uji integrasi MySQL tetap harus dijalankan di komputer pengguna.
