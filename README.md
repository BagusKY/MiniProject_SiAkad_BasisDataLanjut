# SiAkad — Academic Management System

Aplikasi web Sistem Informasi Akademik untuk Mini Project mata kuliah Basis Data Lanjut. Proyek dibuat dengan PHP Native, MySQL/MariaDB, Bootstrap 5, JavaScript, dan Chart.js.

## 1. Fitur

### Fitur inti sesuai Mini Project
- Dashboard dan ringkasan jumlah mahasiswa per program studi (Soal 2a).
- CRUD mahasiswa, dosen, dan mata kuliah. Form mahasiswa menerima nama program studi bebas hingga 30 karakter (termasuk Manajemen Informatika); NIM tetap tepat 10 digit sesuai skema asli.
- Daftar mata kuliah dan dosen pengampu (Soal 2b).
- KRS per mahasiswa dan semester dengan validasi duplikasi serta batas SKS.
- Input dan perubahan nilai dengan validasi 0–100.
- Statistik rata-rata nilai (2c), beban dosen (2d), total SKS (2e), peserta MK (2f), nilai tertinggi/terendah (2g), MK tanpa peserta (2h), rata-rata tertimbang (2i), dan jumlah mahasiswa tidak lulus (2j).
- Profil akademik mahasiswa dan transkrip cetak.
- Prepared statement, transaksi pada proses KRS, validasi sisi server, CSRF token, password hashing, serta role check.

### Pengembangan tambahan
- Role admin, dosen, dan pimpinan.
- Activity log.
- Pengaturan semester aktif, batas SKS, dan batas kelulusan.
- Search, filter, pagination, export CSV.
- Dark mode, responsive sidebar, modal konfirmasi, toast/alert, Chart.js.

## 2. Persyaratan
- PHP 8.1 atau lebih baru.
- Apache dan MySQL/MariaDB (disarankan XAMPP).
- Ekstensi PHP `pdo_mysql` aktif.
- Browser modern.
- Koneksi internet saat membuka aplikasi jika Bootstrap, Bootstrap Icons, Chart.js, dan Google Fonts dimuat dari CDN.

## 3. Instalasi di XAMPP

1. Ekstrak folder `siakad` ke `C:\xampp\htdocs\`.
2. Buka XAMPP Control Panel, jalankan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`.
4. Pilih menu **Import**, lalu import `database/01_schema_dan_data.sql`.
   - **Penting:** skrip ini menjalankan `DROP DATABASE IF EXISTS db_akademik`. Data lama dalam database bernama sama akan dihapus dan dibuat ulang. Backup dahulu jika database sudah berisi data penting.
5. Setelah berhasil, import `database/02_tambahan.sql`.
6. Periksa konfigurasi di `app/config/database.php`. Default XAMPP: host `127.0.0.1`, port `3306`, username `root`, password kosong.
7. Buka `http://localhost/siakad/` (otomatis diarahkan ke folder `public`), atau akses langsung `http://localhost/siakad/public/`.

## 4. Akun demo

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `Admin123!` |
| Dosen | `dosen1` | `Dosen123!` |
| Pimpinan | `pimpinan` | `Pimpinan123!` |

Akun dosen demo terhubung ke NIDN `0011018001` (Dr. Hendra Wijaya). Untuk penggunaan di luar demonstrasi, segera ubah password akun demo dan buat akun baru melalui halaman **Pengaturan**.

## 5. Konfigurasi koneksi database

Edit `app/config/database.php` bila pengaturan MySQL berbeda. Alternatifnya, aplikasi membaca environment variable berikut:

- `SIAKAD_DB_HOST`
- `SIAKAD_DB_PORT`
- `SIAKAD_DB_NAME`
- `SIAKAD_DB_USER`
- `SIAKAD_DB_PASS`

## 6. Struktur direktori

```text
siakad/
├── app/
│   ├── config/          # Konfigurasi aplikasi dan database
│   ├── Core/            # Database, autentikasi, controller dasar, helper
│   ├── Controllers/     # Pengendali halaman dan aksi
│   ├── Models/          # Query SQL dan akses data
│   └── Views/           # Template halaman dan komponen UI
├── database/            # Skema/data asli dan tabel tambahan
├── public/              # Front controller, CSS, JavaScript, aset publik
├── storage/logs/        # Lokasi log (disiapkan untuk pengembangan)
├── tests/               # Checklist dan baseline pengujian
├── README.md
└── .gitignore
```

## 7. Catatan ketentuan akademik

- Empat tabel inti (`mahasiswa`, `dosen`, `matakuliah`, `krs`) tidak diubah strukturnya.
- Tabel tambahan hanya `users`, `activity_logs`, dan `app_settings`.
- Query laporan 2a–2j ditulis sebagai SQL eksplisit di `app/Models/ReportModel.php`, tanpa subquery.
- Query laporan 2e dan 2g memakai semester sebagai parameter. Laporan 2f memakai mata kuliah dan angkatan sebagai parameter. Parameter awal 2f adalah Basis Data dan angkatan 2024.
- Query 2j tidak diberi filter semester karena soal latihan tidak membatasinya pada satu semester.
- Nilai `NULL` tidak dihitung dalam rata-rata dan ditampilkan sebagai `–`.
- Batas kelulusan 55 mengikuti soal latihan dan dipertahankan agar hasil query baseline tidak berubah.
- Batas SKS default 24 dapat diatur melalui Pengaturan.
- Tanggal acuan demo dikonfigurasi `2026-11-13`. Fitur keterlambatan bukan bagian dari studi kasus SiAkad.

## 8. Keamanan dan deployment

Proyek ini ditujukan untuk lingkungan pengembangan lokal dan demonstrasi tugas. Sebelum dipublikasikan ke server umum, lakukan hardening tambahan: HTTPS, konfigurasi cookie/session sesuai hosting, pembatasan percobaan login, kebijakan password, backup database, pengaturan kredensial di luar web root, dan audit akses. Jangan commit kredensial produksi ke Git.

## 9. Pengujian

Lihat `tests/test-case.md` dan `tests/sql-baseline.md`. Jalankan pengujian pada MySQL/MariaDB lokal karena lingkungan penyusunan source tidak menyediakan server MySQL dan ekstensi `pdo_mysql`.

## 10. Catatan library frontend

Bootstrap 5.3.3, Bootstrap Icons, Chart.js 4.4.7, dan Google Fonts dipanggil melalui CDN. Untuk demonstrasi tanpa internet, unduh library tersebut dan ubah referensi CDN menjadi file lokal di `public/assets/vendor/`.

## 11. Form, perubahan primary key, dan data dinamis

Seluruh field master kini dapat diisi ketika tambah dan diedit ketika ubah, termasuk tiga kolom primary key yang sebelumnya terkunci:

- **Mahasiswa:** `nim` bisa diisi dan diedit (tepat 10 digit), `nama`, `prodi`, `angkatan`. Saat NIM berubah, sistem memindahkan seluruh referensi `krs.nim` dalam satu transaksi. Jika NIM baru sudah dipakai atau transaksi gagal, perubahan dibatalkan.
- **Dosen:** `nidn` bisa diisi dan diedit (tepat 10 digit), `nama_dosen`, `email`. Saat NIDN berubah, sistem memperbarui `matakuliah.nidn` dan `users.nidn` dalam satu transaksi.
- **Mata Kuliah:** `kode_mk` bisa diisi dan diedit (tepat 5 karakter alfanumerik), `nama_mk`, `sks`, `nidn` dosen pengampu. Saat kode berubah, referensi `krs.kode_mk` ikut diperbarui dalam satu transaksi.
- **KRS:** mahasiswa, mata kuliah, dan semester dapat ditambah maupun diedit. Kombinasi tiga kolom tetap mengikuti primary key komposit. Perubahan KRS mempertahankan nilai yang telah tersimpan, memeriksa duplikasi, dan menghitung ulang batas SKS.
- **Nilai:** nilai bisa diisi, diubah, atau dikosongkan untuk mengembalikan nilai menjadi `NULL`. Mahasiswa dan mata kuliah pada modal nilai ditampilkan non-editable karena identitas transaksi diubah melalui menu KRS.
- **Pengaturan:** semester aktif, batas SKS, nama institusi, dan nama workspace dapat diubah. Batas kelulusan tetap 55 karena soal latihan menetapkan nilai tersebut.
- **Pengguna:** nama tampilan, username, role, relasi NIDN dosen, status akun (untuk akun lain), dan password (opsional saat edit) dapat diperbarui. Akun yang sedang digunakan tidak dapat menurunkan role atau menonaktifkan dirinya sendiri.
- **Activity log:** bersifat read-only sebagai catatan audit; bukan data master yang diedit langsung.

### Data yang otomatis menyesuaikan

Daftar mahasiswa, dosen, mata kuliah, KRS, nilai, statistik, grafik, total pada dashboard, transkrip, dan daftar filter diambil dari database pada setiap permintaan halaman. Pilihan program studi dan angkatan dibuat dari nilai berbeda yang benar-benar ada pada tabel mahasiswa; pilihan dosen, mata kuliah, serta semester berasal dari tabel masing-masing. Setelah operasi simpan berhasil, aplikasi kembali ke halaman daftar dan membaca data terbaru.

### Validasi field

- NIM/NIDN: tepat 10 digit sesuai `CHAR(10)`.
- Kode mata kuliah: tepat 5 karakter alfanumerik sesuai `CHAR(5)`.
- Nama mahasiswa/mata kuliah/dosen: maksimal 50 karakter.
- Program studi: maksimal 30 karakter sesuai skema asli.
- Email dosen: opsional, tetapi harus valid jika diisi dan maksimal 50 karakter.
- SKS mata kuliah: 1–6; batas maksimum SKS per semester diatur dari Pengaturan (default 24).
- Nilai: 0–100 atau kosong (`NULL`).
- Semester KRS: wajib diisi dan maksimal 20 karakter.

Untuk detail uji per field dan perilaku perubahan relasi, lihat `FIELD_AUDIT.md` dan `tests/test-case.md`.

### Troubleshooting

- Pengelolaan data master hanya tersedia untuk role **admin**. Jika tombol tambah/edit tidak tersedia, periksa role akun.
- Jika perubahan primary key ditolak, pastikan key baru belum digunakan dan semua relasi masih valid.
- Jika MySQL mengembalikan error, periksa pesan notifikasi pada halaman, pastikan MySQL aktif, `pdo_mysql` serta `mbstring` aktif, dan konfigurasi `app/config/database.php` sesuai.
- Ketika NIDN dosen berubah, akun dosen terkait ikut diperbarui di database. Pengguna dosen yang sedang login perlu logout lalu login kembali agar session memuat NIDN terbaru.
- Setelah menambah atau mengubah data, halaman dan grafik akan membaca data baru setelah redirect/refresh. Untuk menguji baseline tepat sesuai dokumen latihan, gunakan data awal yang belum diubah atau pulihkan backup database.

