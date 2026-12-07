# Audit Field dan Perilaku Data — SiAkad Advanced

Dokumen ini menjelaskan field mana yang dapat diisi/diedit, bagaimana penyimpanannya, dan apa yang berubah pada halaman lain setelah data disimpan.

| Modul | Field yang dapat diisi/diedit | Penyimpanan | Efek perubahan pada aplikasi |
|---|---|---|---|
| Mahasiswa | NIM, nama, prodi, angkatan | INSERT/UPDATE | Direktori, filter prodi/angkatan, dashboard, laporan 2a, KRS, profil, transkrip ikut membaca data terkini. |
| Dosen | NIDN, nama, email | INSERT/UPDATE | Daftar dosen, beban mengajar 2d, pilihan dosen di mata kuliah, akun dosen terkait. |
| Mata kuliah | Kode, nama, SKS, dosen pengampu | INSERT/UPDATE | Katalog, KRS, daftar nilai, statistik 2b/2c/2g/2h/2j, pilihan mata kuliah. |
| KRS | Mahasiswa, mata kuliah, semester | INSERT/UPDATE/DELETE | Daftar KRS, profil akademik, total SKS 2e, peserta 2f, statistik 2g/2h, rata-rata tertimbang 2i, tidak lulus 2j. |
| Nilai | Nilai angka 0–100 atau kosong untuk NULL | UPDATE `krs.nilai_angka` | Status lulus, huruf mutu, rata-rata, statistik, dashboard, transkrip berubah. |
| Pengguna | Nama, username, role, NIDN dosen, status akun, password opsional | INSERT/UPDATE | Hak menu dan akses berubah; akun dosen terhubung dengan NIDN dosen. |
| Pengaturan | Semester aktif, batas SKS, institusi, workspace | UPDATE/UPSERT | Semester chip, batas KRS, nama workspace, footer dan konteks dashboard berubah. |

## Field yang memang tidak diedit di tempat tersebut

1. `passing_grade` ditampilkan sebagai 55 dan tidak dapat diubah, karena batas lulus pada soal 2j adalah nilai di bawah 55.
2. Nama mahasiswa dan nama mata kuliah pada modal input nilai hanya informasi identifikasi (disabled). Untuk memindahkan mahasiswa/MK pada satu record KRS, gunakan menu **KRS Mahasiswa → Ubah KRS**; nilai lama dipertahankan.
3. Activity log read-only agar riwayat audit tidak dapat dimanipulasi dari antarmuka.
4. Role dan status akun pengguna yang sedang dipakai admin tidak dapat diubah untuk mencegah admin mengunci akses dirinya sendiri.

## Perubahan primary key yang aman

Tabel inti tidak diubah. Karena foreign key tidak boleh putus, penggantian primary key dilakukan dengan transaksi berurutan: buat parent baru, pindahkan foreign key ke key baru, hapus parent lama, lalu COMMIT. Jika salah satu langkah gagal, ROLLBACK.

- NIM: pindahkan `krs.nim`.
- NIDN: pindahkan `matakuliah.nidn` serta `users.nidn`.
- Kode MK: pindahkan `krs.kode_mk`.

## Bagaimana konten web menyesuaikan data

Halaman tidak mengandalkan array data statis. Setiap request daftar, dashboard, akademik, dan laporan menjalankan query pada database. Opsi filter prodi/angkatan/semester/dosen/mata kuliah diambil dari data aktual. Setelah operasi simpan, aplikasi mengarahkan kembali ke halaman yang membaca data terbaru. Dengan demikian, statistik, tabel, label, pilihan, dan relasi akademik mengikuti data yang tersimpan.
