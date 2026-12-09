-- TANARA - Skema & data contoh (MySQL/MariaDB, XAMPP). Import lewat phpMyAdmin.
CREATE DATABASE IF NOT EXISTS tanara CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tanara;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS password_otp, password_reset_gagal, password_resets, notifikasi, api_tokens, verifikasi_poktan, kegiatan, laporan_hama, lahan, komoditas, poktan, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE poktan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  ketua_id INT NULL,
  jumlah_anggota INT NOT NULL DEFAULT 0,
  luas_lahan DECIMAL(8,2) NOT NULL DEFAULT 0,
  komoditas_utama VARCHAR(120) NULL,
  lokasi VARCHAR(150) NOT NULL DEFAULT 'Desa Srikaton, Kec. Adiluwih, Kab. Pringsewu',
  status ENUM('aktif','menunggu','ditolak') NOT NULL DEFAULT 'aktif',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ditinjau_at DATETIME NULL,
  catatan_verifikasi VARCHAR(500) NULL,
  INDEX (status)
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role ENUM('admin','gapoktan','ppl','ketua_poktan','petani') NOT NULL,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  no_hp VARCHAR(25) NULL,
  npwp VARCHAR(30) NULL,
  umur TINYINT UNSIGNED NULL,
  alamat VARCHAR(150) NULL,
  foto VARCHAR(150) NULL,
  poktan_id INT NULL,
  status ENUM('aktif','nonaktif','menunggu','ditolak') NOT NULL DEFAULT 'aktif',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (role), INDEX (poktan_id),
  FOREIGN KEY (poktan_id) REFERENCES poktan(id) ON DELETE SET NULL
) ENGINE=InnoDB;
ALTER TABLE poktan ADD FOREIGN KEY (ketua_id) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE komoditas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE lahan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  petani_id INT NOT NULL,
  komoditas_id INT NOT NULL,
  luas DECIMAL(6,2) NOT NULL,
  FOREIGN KEY (petani_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (komoditas_id) REFERENCES komoditas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE laporan_hama (
  id INT AUTO_INCREMENT PRIMARY KEY,
  petani_id INT NOT NULL,
  nama_hama VARCHAR(100) NOT NULL,
  keluhan TEXT NOT NULL,
  luas_terdampak DECIMAL(5,2) NOT NULL DEFAULT 0,
  foto VARCHAR(150) NULL,
  status ENUM('menunggu','selesai') NOT NULL DEFAULT 'menunggu',
  respons TEXT NULL,
  ppl_id INT NULL,
  ditangani_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (status),
  FOREIGN KEY (petani_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE kegiatan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(120) NOT NULL,
  poktan_id INT NOT NULL,
  waktu DATETIME NOT NULL,
  materi TEXT NULL,
  foto TEXT NULL,
  ppl_id INT NULL,
  FOREIGN KEY (poktan_id) REFERENCES poktan(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Catatan audit setiap validasi/penolakan pengajuan Poktan (siapa, kapan, apakah sudah konfirmasi WhatsApp)
CREATE TABLE verifikasi_poktan (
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

-- Dipakai API aplikasi petani (api/login.php menyimpan hash token; api/notifikasi.php membaca notifikasi)
CREATE TABLE api_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifikasi (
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

-- Fitur Lupa Password (lupa-password.php & reset-password.php)
-- Token reset: yang disimpan hanya hash-nya, berlaku singkat, sekali pakai.
CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  ip VARCHAR(45) NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id, used_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Catatan verifikasi yang gagal (pembatas percobaan tebak nomor HP)
CREATE TABLE password_reset_gagal (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (username, created_at),
  INDEX (ip, created_at)
) ENGINE=InnoDB;


-- OTP lupa password: yang disimpan hanya hash-nya, berlaku 5 menit, maks. 5 kali salah.
CREATE TABLE password_otp (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  otp_hash CHAR(64) NOT NULL,
  attempts TINYINT NOT NULL DEFAULT 0,
  ip VARCHAR(45) NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id, used_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Akun login contoh:  admin/admin123 | BudiSetiawan/gapoktan123 | RyanNur/ppl12345 | petani: petani123
INSERT INTO poktan (id,nama,jumlah_anggota,luas_lahan,status,created_at) VALUES
(1,'Poktan Tani Makmur',45,32.0,'aktif',NOW()),(2,'Poktan Sumber Rejeki',30,25.0,'aktif',NOW()),
(3,'Poktan Subur Asri',38,28.5,'aktif',NOW()),(4,'Poktan Harapan Jaya',52,44.0,'aktif',NOW()),
(5,'Poktan Tirta Kencana',26,18.0,'aktif',NOW()),(6,'Poktan Sari Bumi',40,35.0,'aktif',NOW()),
(7,'Poktan Bina Mandiri',34,22.4,'aktif',NOW()),(8,'Poktan Kuta Mulya',29,31.2,'aktif',NOW()),
(9,'Poktan Harapan Tani II',0,0,'menunggu',NOW()),(10,'Poktan Tani Jaya Abadi',0,0,'menunggu',DATE_SUB(NOW(),INTERVAL 1 DAY)),
(11,'Poktan Subur Sentosa',0,0,'menunggu',DATE_SUB(NOW(),INTERVAL 2 DAY)),(12,'Poktan Sumber Makmur Timur',0,0,'menunggu',DATE_SUB(NOW(),INTERVAL 3 DAY));
UPDATE poktan SET komoditas_utama='Padi Sawah & Jagung Pipil' WHERE id=9; UPDATE poktan SET komoditas_utama='Cabai Merah & Tomat' WHERE id=10;
UPDATE poktan SET komoditas_utama='Padi Sawah' WHERE id=11; UPDATE poktan SET komoditas_utama='Singkong & Kacang Tanah' WHERE id=12;

INSERT INTO users (id,role,nama,username,password,no_hp,npwp,umur,foto,status,poktan_id) VALUES
(1,'admin','Budi','admin','$2y$10$nU0TbXe8el34Fm92ZWyLZurMU3O4nzZ/o1e.xrtpR9B/fIzS6JDxG','+62 811-0000-0001',NULL,NULL,NULL,'aktif',NULL),
(2,'gapoktan','Sunardi','Sunardi','$2y$10$z21uLPhmv8VAlB./Y06.luXN.Tk.h5v2NXPzT1/gXkfO2iGeiv5fO','+62 813-7922-8401','12.345.678.9-012.000',52,'Sunardi.jpg','aktif',NULL),
(4,'ppl','Ryan Nur','RyanNur','$2y$10$JY.jLkPo0eqO5IhbM1ijeuz8WHNJUqttkQTAZWuV2fS4IOu9U8InS','+62 812-2354-5678',NULL,35,'ryan.jpg','aktif',NULL),
(7,'ketua_poktan','Ahmad Subarjo','AhmadSub','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 812-7341-8901',NULL,50,NULL,'aktif',1),
(8,'ketua_poktan','Budi Santoso','BudiSan','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 821-8843-1209',NULL,47,NULL,'aktif',2),
(9,'ketua_poktan','Suyatno','Suyatno','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 857-6921-3345',NULL,55,NULL,'aktif',3),
(10,'ketua_poktan','Solihin','Solihin','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 813-2940-5188',NULL,45,NULL,'aktif',4),
(11,'ketua_poktan','Sutrisno','Sutrisno','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 878-1102-7749',NULL,52,NULL,'nonaktif',5),
(12,'petani','M. Nur Rohim','NurRohim','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 812-1111-0001',NULL,44,'petani1.jpg','aktif',1),
(13,'petani','Sri Wahyuni','SriWahyuni','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 812-1111-0002',NULL,39,'petani2.jpg','aktif',1),
(14,'petani','Joko Susilo','JokoSusilo','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 812-1111-0003',NULL,46,'petani3.jpg','aktif',3),
(15,'petani','Siti Rohmah','SitiRohmah','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 812-1111-0004',NULL,42,'petani4.jpg','aktif',6),
(16,'petani','Slamet Riyadi','SlametRiyadi','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 812-1111-0005',NULL,51,'petani5.jpg','aktif',1),
(17,'petani','Sukirno','Sukirno','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 812-1111-0006',NULL,49,'petani6.jpg','aktif',2),
(18,'petani','Supardi','Supardi','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 812-1111-0007',NULL,47,'petani3.jpg','aktif',2),
(19,'petani','Agus Purwanto','AgusPur','$2y$10$1DYz3RiAH9HxSZsb7K5D5OAkmsqnrI55dbn/VcaEmfG.0DCBI3.CS','+62 812-1111-0008',NULL,38,'petani5.jpg','nonaktif',7);
UPDATE users SET alamat='RT 04 / RW 01, Dusun Krajan Utara' WHERE id=12;
UPDATE users SET alamat='RT 02 / RW 02, Dusun Krajan' WHERE id=13;
UPDATE users SET alamat='RT 01 / RW 03, Dusun Sidomulyo' WHERE id IN (14,18);
UPDATE users SET alamat='RT 03 / RW 02, Dusun Krajan Kidul' WHERE id=15;
UPDATE users SET alamat='RT 02 / RW 01, Dusun Sawah Baru' WHERE id=16;
UPDATE users SET alamat='RT 04 / RW 03, Dusun Sidomulyo' WHERE id IN (17,19);
UPDATE poktan SET ketua_id=7 WHERE id=1; UPDATE poktan SET ketua_id=8 WHERE id=2;
UPDATE poktan SET ketua_id=9 WHERE id=3; UPDATE poktan SET ketua_id=10 WHERE id=4; UPDATE poktan SET ketua_id=11 WHERE id=5;

INSERT INTO komoditas (id,nama) VALUES (1,'Padi'),(2,'Jagung Manis'),(3,'Cabai Merah'),(4,'Kedelai'),(5,'Bawang Merah'),(6,'Singkong'),(7,'Tomat Sayur'),(8,'Kacang Tanah'),(9,'Sayuran'),(10,'Palawija'),(11,'Cabai Rawit'),(12,'Jagung Hibrida');

INSERT INTO lahan (petani_id,komoditas_id,luas) VALUES
(12,1,0.9),(13,9,0.8),(13,3,0.7),(14,2,0.7),(14,1,0.7),(14,10,0.7),(15,3,0.6),(15,7,0.5),
(16,1,1.0),(16,1,0.9),(16,4,0.9),(17,1,0.8),(17,6,0.8),(18,2,1.2),(19,1,0.9);

INSERT INTO laporan_hama (petani_id,nama_hama,keluhan,luas_terdampak,foto,status,respons,created_at) VALUES
(12,'Wereng Batang Coklat','Ditemukan koloni wereng coklat di pangkal rumpun padi petak 3A. Daun mulai tampak menguning keemasan dan mengering di bagian ujung (hopperburn awal). Mohon rekomendasi insektisida sistemik dan langkah penanganan cepat.',2.0,'gejala1.jpg','menunggu',NULL,DATE_SUB(NOW(),INTERVAL 1 HOUR)),
(18,'Ulat Grayak (Spodoptera)','Daun tanaman muda tercabik-cabik habis pada malam hari.',1.5,'ulat.jpg','menunggu',NULL,DATE_SUB(NOW(),INTERVAL 18 HOUR)),
(14,'Penggerek Batang Padi','Pucuk daun mati (sundep) pada fase vegetatif awal.',1.5,'gejala2.jpg','menunggu',NULL,DATE_SUB(NOW(),INTERVAL 19 HOUR)),
(13,'Kutu Kebul & Kutu Putih','Daun tanaman cabai dan palawija berkerut dan menguning.',0.8,NULL,'menunggu',NULL,DATE_SUB(NOW(),INTERVAL 20 HOUR)),
(16,'Walang Sangit','Bulir padi masa pengisian banyak hampa dan berbau.',1.2,'gejala3.jpg','menunggu',NULL,DATE_SUB(NOW(),INTERVAL 2 DAY)),
(17,'Bercak Daun Pirikularia (Blast)','Bercak berbentuk belah ketupat warna coklat keabuan pada daun.',0.8,NULL,'menunggu',NULL,DATE_SUB(NOW(),INTERVAL 2 DAY)),
(12,'Walang Sangit','Tercium bau menyengat di sekitar sawah dan beberapa bulir padi muda menghitam.',0.6,NULL,'selesai','Semprot insektisida sesuai dosis anjuran sore hari.','2024-08-12 08:00:00'),
(12,'Ulat Grayak','Daun terpotong-potong dan berlubang parah pada fase vegetatif awal.',0.5,NULL,'selesai','Gunakan Beauveria bassiana, bersihkan gulma.','2024-07-04 08:00:00'),
(15,'Tikus Sawah','Batang padi dirobohkan di beberapa petak.',0.5,NULL,'selesai','Gropyokan serentak dan pasang TBS.','2024-09-20 08:00:00');

INSERT INTO kegiatan (judul,poktan_id,waktu,materi,foto,ppl_id) VALUES
('Sosialisasi Pengendalian Hama Wereng Batang Coklat & Penggunaan Beauveria Bassiana',1,'2024-10-24 09:00:00','Materi difokuskan pada proporsi takaran NPK Pelangi dan urea bersubsidi untuk fase vegetatif 15 HST. Petani Poktan Tani Makmur aktif berkonsultasi mengenai pencegahan daun menguning dan pemupukan presisi berbasis uji tanah sederhana (PUTS).','demplot1.jpg',4),
('Pelatihan Pembuatan Pupuk Organik Cair (POC) dari Limbah Jerami Padi',2,'2024-10-21 14:00:00','Praktik pembuatan POC dari jerami padi.',NULL,4),
('Manajemen Pola Tanam Serentak dan Pengaturan Irigasi Tersier',3,'2024-10-18 08:30:00','Pengaturan jadwal tanam serentak.',NULL,4),
('Demonstrasi Plot Varietas Padi Ciherang Tahan Rebah',4,'2024-10-14 10:00:00','Demplot varietas Ciherang.',NULL,4),
('Bimtek Aplikasi Tanara & Monitoring Laporan Hama Mandiri',5,'2024-10-10 09:30:00','Pelatihan penggunaan aplikasi.',NULL,4);

-- Pengajuan akun Poktan yang menunggu verifikasi admin
INSERT INTO users (id,role,nama,username,password,no_hp,umur,status,poktan_id,created_at) VALUES
(20,'ketua_poktan','Bambang Sutrisno','BambangSut','$2y$10$9NAFsMFOQHFbHsptde3Kbe1AXvZ1HvfUx0RLduiRzjynQbAncPufe','+62 812-3456-7890',50,'menunggu',9,NOW()),
(21,'ketua_poktan','Hj. Murtiningsih','Murtiningsih','$2y$10$9NAFsMFOQHFbHsptde3Kbe1AXvZ1HvfUx0RLduiRzjynQbAncPufe','+62 852-9876-5432',55,'menunggu',10,DATE_SUB(NOW(),INTERVAL 1 DAY)),
(22,'ketua_poktan','Dwi Handoko','DwiHandoko','$2y$10$9NAFsMFOQHFbHsptde3Kbe1AXvZ1HvfUx0RLduiRzjynQbAncPufe','+62 813-7766-5544',46,'menunggu',11,DATE_SUB(NOW(),INTERVAL 2 DAY)),
(23,'ketua_poktan','Kasim Supriyadi','KasimSup','$2y$10$9NAFsMFOQHFbHsptde3Kbe1AXvZ1HvfUx0RLduiRzjynQbAncPufe','+62 821-4455-6677',53,'menunggu',12,DATE_SUB(NOW(),INTERVAL 3 DAY));
UPDATE poktan SET ketua_id=20 WHERE id=9; UPDATE poktan SET ketua_id=21 WHERE id=10; UPDATE poktan SET ketua_id=22 WHERE id=11; UPDATE poktan SET ketua_id=23 WHERE id=12;
UPDATE laporan_hama SET ditangani_at=created_at WHERE status='selesai';
UPDATE laporan_hama SET ditangani_at=NOW() WHERE id IN (8,9);
