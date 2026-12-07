-- SiAkad | Skema inti dan data awal resmi dari latihan Kasus 2
-- Basis data: db_akademik | MySQL/MariaDB
-- Catatan: file ini membuat ulang database. Hapus DROP DATABASE jika ingin mempertahankan data lokal.
DROP DATABASE IF EXISTS db_akademik;
CREATE DATABASE db_akademik CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_akademik;

CREATE TABLE mahasiswa (
  nim CHAR(10) PRIMARY KEY,
  nama VARCHAR(50) NOT NULL,
  prodi VARCHAR(30) NOT NULL,
  angkatan INT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE dosen (
  nidn CHAR(10) PRIMARY KEY,
  nama_dosen VARCHAR(50) NOT NULL,
  email VARCHAR(50)
) ENGINE=InnoDB;

CREATE TABLE matakuliah (
  kode_mk CHAR(5) PRIMARY KEY,
  nama_mk VARCHAR(50) NOT NULL,
  sks INT NOT NULL,
  nidn CHAR(10),
  FOREIGN KEY (nidn) REFERENCES dosen(nidn)
) ENGINE=InnoDB;

CREATE TABLE krs (
  nim CHAR(10) NOT NULL,
  kode_mk CHAR(5) NOT NULL,
  semester VARCHAR(20) NOT NULL,
  nilai_angka DECIMAL(5,2),
  PRIMARY KEY (nim, kode_mk, semester),
  FOREIGN KEY (nim) REFERENCES mahasiswa(nim),
  FOREIGN KEY (kode_mk) REFERENCES matakuliah(kode_mk)
) ENGINE=InnoDB;

INSERT INTO mahasiswa VALUES
('2301010001','Ahmad Fauzi','Informatika',2023),
('2401010002','Bella Safitri','Informatika',2024),
('2401010003','Candra Wibowo','Informatika',2024),
('2402020004','Dian Permata','Sistem Informasi',2024),
('2502020005','Eko Saputra','Sistem Informasi',2025),
('2501010006','Fitri Handayani','Informatika',2025);

INSERT INTO dosen VALUES
('0011018001','Dr. Hendra Wijaya','hendra@kampus.ac.id'),
('0012028502','Ratna Sari, M.Kom.','ratna@kampus.ac.id'),
('0013039003','Agus Setiawan, M.T.','agus@kampus.ac.id'),
('0014048804','Maya Anggraini, M.Kom.','maya@kampus.ac.id');

INSERT INTO matakuliah VALUES
('IF201','Basis Data',3,'0011018001'),
('IF202','Struktur Data',4,'0011018001'),
('IF203','Pemrograman Web',3,'0012028502'),
('IF204','Jaringan Komputer',3,'0013039003'),
('IF205','Kecerdasan Buatan',3,'0012028502'),
('SI201','Analisis dan Perancangan Sistem',3,'0014048804');

INSERT INTO krs VALUES
('2301010001','IF201','2025/2026 Genap',85),
('2301010001','IF202','2025/2026 Genap',78),
('2301010001','IF205','2025/2026 Genap',90),
('2301010001','IF204','2026/2027 Ganjil',88),
('2401010002','IF201','2026/2027 Ganjil',92),
('2401010002','IF202','2026/2027 Ganjil',81),
('2401010002','IF203','2026/2027 Ganjil',87),
('2401010003','IF201','2026/2027 Ganjil',74),
('2401010003','IF202','2026/2027 Ganjil',50),
('2401010003','IF203','2026/2027 Ganjil',68),
('2402020004','IF201','2026/2027 Ganjil',52),
('2402020004','IF203','2026/2027 Ganjil',79),
('2402020004','SI201','2026/2027 Ganjil',83),
('2502020005','IF201','2026/2027 Ganjil',88),
('2502020005','SI201','2026/2027 Ganjil',70),
('2501010006','IF201','2026/2027 Ganjil',45),
('2501010006','IF202','2026/2027 Ganjil',66);
