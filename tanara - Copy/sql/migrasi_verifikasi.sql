-- MIGRASI untuk database `tanara` yang SUDAH berisi data (tanpa import ulang / tanpa menghapus data).
-- Jalankan SEKALI lewat phpMyAdmin: pilih database `tanara` -> tab SQL -> tempel -> Go.
-- (Jika Anda memang ingin mulai dari nol, cukup import sql/tanara.sql yang sudah diperbarui.)
USE tanara;

ALTER TABLE poktan
  MODIFY status ENUM('aktif','menunggu','ditolak') NOT NULL DEFAULT 'aktif',
  ADD COLUMN komoditas_utama VARCHAR(120) NULL AFTER luas_lahan,
  ADD COLUMN lokasi VARCHAR(150) NOT NULL DEFAULT 'Desa Srikaton, Kec. Adiluwih, Kab. Pringsewu' AFTER komoditas_utama,
  ADD COLUMN ditinjau_at DATETIME NULL,
  ADD COLUMN catatan_verifikasi VARCHAR(500) NULL,
  ADD INDEX idx_poktan_status (status);

ALTER TABLE users
  MODIFY status ENUM('aktif','nonaktif','menunggu','ditolak') NOT NULL DEFAULT 'aktif';

CREATE TABLE IF NOT EXISTS verifikasi_poktan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  poktan_id INT NOT NULL,
  ketua_id INT NULL,
  verifikator_id INT NULL,
  aksi ENUM('validasi','tolak') NOT NULL,
  catatan VARCHAR(500) NULL,
  konfirmasi_wa TINYINT(1) NOT NULL DEFAULT 0,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (aksi, created_at),
  FOREIGN KEY (poktan_id) REFERENCES poktan(id) ON DELETE CASCADE,
  FOREIGN KEY (ketua_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (verifikator_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS api_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifikasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  isi TEXT NOT NULL,
  laporan_id INT NULL,
  dibaca TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id, dibaca),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (laporan_id) REFERENCES laporan_hama(id) ON DELETE SET NULL
) ENGINE=InnoDB;
