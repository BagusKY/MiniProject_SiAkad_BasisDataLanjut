-- SiAkad | Tabel tambahan. Tidak mengubah empat tabel inti.
USE db_akademik;

CREATE TABLE IF NOT EXISTS users (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(40) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  nama_tampil VARCHAR(80) NOT NULL,
  role ENUM('admin','dosen','pimpinan') NOT NULL DEFAULT 'admin',
  nidn CHAR(10) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_dosen FOREIGN KEY (nidn) REFERENCES dosen(nidn)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_logs (
  id_log BIGINT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NULL,
  action VARCHAR(40) NOT NULL,
  module VARCHAR(40) NOT NULL,
  description VARCHAR(255) NOT NULL,
  before_data JSON NULL,
  after_data JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_activity_created (created_at),
  CONSTRAINT fk_logs_user FOREIGN KEY (id_user) REFERENCES users(id_user)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS app_settings (
  setting_key VARCHAR(60) PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Akun demo. Ganti password setelah login pertama kali.
INSERT INTO users (username,password_hash,nama_tampil,role,nidn) VALUES
('admin','$2y$12$5j5THb0vx/teUOQuXzFcWule4NZpUmBpU3VmP.UIKuHL3eZHGvD1O','Administrator SiAkad','admin',NULL),
('dosen1','$2y$12$J3AGPOlmXcLgtJKeUANO/u39IfsNfTMWM3OxpGkaAdOIznwfILYwq','Dr. Hendra Wijaya','dosen','0011018001'),
('pimpinan','$2y$12$aYLE6fGbrhELeyC9hbySdOesDH/KBg9Gv3XfQlu0AbB5DDTcBaJfu','Pimpinan Program Studi','pimpinan',NULL)
ON DUPLICATE KEY UPDATE username = VALUES(username);

INSERT INTO app_settings (setting_key,setting_value) VALUES
('active_semester','2026/2027 Ganjil'),
('max_sks','24'),
('passing_grade','55'),
('institution_name','Program Studi'),
('study_program','Informatika')
ON DUPLICATE KEY UPDATE setting_key = VALUES(setting_key);
