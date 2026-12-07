# Checklist Pengujian SiAkad

## A. Persiapan
- [ ] Import `01_schema_dan_data.sql` pada MySQL/MariaDB.
- [ ] Import `02_tambahan.sql`.
- [ ] Pastikan PHP `pdo_mysql` aktif.
- [ ] Uji login akun admin, dosen, dan pimpinan.

## B. Autentikasi dan hak akses
- [ ] Kredensial salah ditolak.
- [ ] Akun nonaktif tidak dapat login.
- [ ] Dosen hanya dapat mengubah nilai mata kuliah yang diampu.
- [ ] Dosen tidak dapat membuka halaman CRUD master data.
- [ ] Pimpinan hanya dapat mengakses dashboard, laporan, dan akademik mahasiswa.
- [ ] CSRF token wajib pada semua aksi POST.

## C. Master data
- [ ] Tambah, ubah, hapus mahasiswa.
- [ ] NIM dapat diisi saat tambah dan diedit saat ubah.
- [ ] NIM duplikat ditolak.
- [ ] Mahasiswa dengan KRS tidak dapat dihapus.
- [ ] Tambah, ubah, hapus dosen.
- [ ] NIDN dapat diisi saat tambah dan diedit saat ubah.
- [ ] Dosen yang masih mengampu mata kuliah tidak dapat dihapus.
- [ ] Tambah, ubah, hapus mata kuliah.
- [ ] Kode MK dapat diisi saat tambah dan diedit saat ubah.
- [ ] Mata kuliah dengan riwayat KRS tidak dapat dihapus.
- [ ] Search, filter, pagination dan CSV berfungsi.

## D. KRS dan nilai
- [ ] Tambah KRS baru dengan kombinasi mahasiswa, MK, semester yang valid.
- [ ] KRS duplikat pada semester yang sama ditolak.
- [ ] MK yang sama boleh diambil di semester berbeda.
- [ ] Total SKS yang melebihi batas ditolak.
- [ ] KRS baru memiliki `nilai_angka = NULL`.
- [ ] Nilai di luar 0–100 ditolak.
- [ ] Nilai kosong ditampilkan sebagai `–` dan dikecualikan dari rata-rata.
- [ ] Penghapusan KRS menggunakan ketiga kunci komposit.
- [ ] Form ubah KRS dapat mengganti mahasiswa, MK, dan semester, serta mempertahankan nilai yang lama.

## E. Laporan SQL
- [ ] 2a sesuai baseline.
- [ ] 2b sesuai baseline.
- [ ] 2c sesuai baseline.
- [ ] 2d sesuai baseline.
- [ ] 2e sesuai baseline dengan semester 2026/2027 Ganjil.
- [ ] 2f sesuai baseline dengan Basis Data dan angkatan 2024.
- [ ] 2g sesuai baseline dengan semester 2026/2027 Ganjil.
- [ ] 2h menampilkan Kecerdasan Buatan pada semester 2026/2027 Ganjil.
- [ ] 2i sesuai baseline.
- [ ] 2j menampilkan Basis Data dengan 2 mahasiswa tidak lulus.

## F. Tampilan dan responsivitas
- [ ] Desktop 1440 px.
- [ ] Laptop 1024 px.
- [ ] Tablet 768 px.
- [ ] Mobile 375 px.
- [ ] Sidebar mobile dapat dibuka dan ditutup.
- [ ] Dark mode berfungsi.
- [ ] Modal, alert, filter, dan grafik berfungsi.
- [ ] Transkrip dapat dicetak atau disimpan sebagai PDF melalui browser.

## G. Pengumpulan
- [ ] README sesuai kondisi instalasi final.
- [ ] Repository berisi source code dan SQL.
- [ ] Laporan PDF berisi deskripsi, query, screenshot, dan lembar uji.
- [ ] Video demo 5–10 menit.
- [ ] Setiap anggota berkontribusi melalui commit Git.


## Tambahan pengujian form mahasiswa

1. Login sebagai `admin`.
2. Buka Mahasiswa > Tambah Mahasiswa.
3. Isi NIM tepat 10 digit, nama, Program Studi `Manajemen Informatika`, dan angkatan 2025.
4. Simpan. Pastikan data muncul di daftar mahasiswa.
5. Buka Ubah pada baris tersebut. Pastikan NIM, nama, prodi, dan angkatan dapat diubah.
6. Ubah NIM ke 10 digit yang belum digunakan lalu simpan; pastikan daftar, profil akademik, dan seluruh KRS terhubung ke NIM baru. Uji juga perubahan nama, prodi, dan angkatan.
7. Coba masukkan NIM yang sudah digunakan; sistem harus menolak dan mempertahankan isian form.
8. Coba NIM kurang/lebih dari 10 digit; sistem harus menolak sesuai skema inti.
9. Coba login sebagai `dosen1` atau `pimpinan`; menu CRUD mahasiswa memang tidak tersedia untuk role tersebut.


## Regression tests — editable keys and dynamic data

- [ ] Edit NIM mahasiswa; seluruh baris KRS tetap terhubung dengan NIM baru.
- [ ] Edit NIDN dosen; seluruh mata kuliah dan akun dosen terkait memakai NIDN baru.
- [ ] Edit kode mata kuliah; seluruh baris KRS terkait memakai kode baru.
- [ ] Coba mengganti primary key menjadi nilai yang sudah digunakan; seluruh perubahan dibatalkan dan data lama tetap ada.
- [ ] Edit isi KRS (mahasiswa, mata kuliah, semester); nilai yang telah diinput tetap dipertahankan.
- [ ] KRS duplikat atau perubahan yang melewati batas SKS ditolak.
- [ ] Tambah prodi/angkatan baru; opsi filter mahasiswa ikut menampilkan nilai baru.
- [ ] Tambah dosen/mata kuliah; dropdown pengampu, KRS, dan laporan ikut menyesuaikan.
- [ ] Ubah nilai; statistik, rata-rata, status kelulusan, dan transkrip ikut berubah.
- [ ] Kosongkan nilai; status berubah menjadi belum dinilai dan nilai NULL tidak ikut rata-rata.
- [ ] Ubah semester aktif dan nama workspace; topbar dan default formulir ikut berubah.
- [ ] Edit akun pengguna; nama, username, role, relasi dosen, dan status tersimpan sesuai hak akses.

## Fields intentionally read-only / immutable

- Ambang kelulusan 55: dipertahankan sesuai ketentuan Soal 2j pada modul.
- Identitas mahasiswa dan mata kuliah pada dialog edit nilai: menjadi penanda baris KRS yang sedang diubah; perubahan relasinya dilakukan melalui menu KRS.
- Activity log: catatan audit bersifat append-only dan tidak diedit dari antarmuka.
