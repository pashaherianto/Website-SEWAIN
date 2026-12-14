-- =========================================================
-- SEWAIN - Sistem Informasi Penyewaan Barang
-- Reservasi dan Pengelolaan Ketersediaan Stok Berbasis Web
-- Import lewat phpMyAdmin, atau: mysql -u root < sewain.sql
-- =========================================================
CREATE DATABASE IF NOT EXISTS sewain CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE sewain;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS log_aktivitas, blokir_ketersediaan, pengembalian, serah_terima, pembayaran,
  pesanan, hold_stok, media_barang, barang, kategori, toko, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  role ENUM('pelanggan','penyedia','admin') NOT NULL DEFAULT 'pelanggan',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE toko (
  id_toko INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL UNIQUE,
  id_admin INT NULL,
  nama_toko VARCHAR(100) NOT NULL,
  alamat TEXT NOT NULL,
  kota VARCHAR(60) NOT NULL,
  bukti_identitas VARCHAR(255) NULL,
  status_verifikasi ENUM('menunggu','perlu_perbaikan','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  catatan_admin TEXT NULL,
  tgl_verifikasi DATETIME NULL,
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
  FOREIGN KEY (id_admin) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id_kategori INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE barang (
  id_barang INT AUTO_INCREMENT PRIMARY KEY,
  id_toko INT NOT NULL,
  id_kategori INT NOT NULL,
  nama_barang VARCHAR(120) NOT NULL,
  deskripsi TEXT,
  harga_sewa DECIMAL(12,2) NOT NULL,
  total_stok INT NOT NULL DEFAULT 1,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (id_toko) REFERENCES toko(id_toko) ON DELETE CASCADE,
  FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
) ENGINE=InnoDB;

CREATE TABLE media_barang (
  id_media INT AUTO_INCREMENT PRIMARY KEY,
  id_barang INT NOT NULL,
  jenis ENUM('gambar','video') NOT NULL DEFAULT 'gambar',
  path_file VARCHAR(255) NOT NULL,
  FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE hold_stok (
  id_hold INT AUTO_INCREMENT PRIMARY KEY,
  id_barang INT NOT NULL,
  id_user INT NOT NULL,
  tgl_mulai DATE NOT NULL,
  tgl_selesai DATE NOT NULL,
  jumlah INT NOT NULL,
  waktu_kadaluarsa DATETIME NOT NULL,
  status ENUM('aktif','diajukan','dikonversi','dilepas','kedaluwarsa') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE CASCADE,
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pesanan (
  id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
  kode_pesanan VARCHAR(20) NOT NULL UNIQUE,
  id_user INT NOT NULL,
  id_barang INT NOT NULL,
  id_hold INT NULL,
  tgl_mulai DATE NOT NULL,
  tgl_selesai DATE NOT NULL,
  jumlah INT NOT NULL,
  total_harga DECIMAL(12,2) NOT NULL,
  status_pesanan ENUM('menunggu_keputusan','menunggu_dibayar','siap_diserahkan','sedang_dipakai',
    'menunggu_dikembalikan','selesai','ditolak') NOT NULL DEFAULT 'menunggu_keputusan',
  alasan_penolakan TEXT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_user) REFERENCES users(id_user),
  FOREIGN KEY (id_barang) REFERENCES barang(id_barang),
  FOREIGN KEY (id_hold) REFERENCES hold_stok(id_hold) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
  id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan INT NOT NULL UNIQUE,
  metode ENUM('tunai','transfer','e-wallet') NOT NULL,
  nominal DECIMAL(12,2) NOT NULL,
  status ENUM('belum_dibayar','terkonfirmasi') NOT NULL DEFAULT 'belum_dibayar',
  tgl_konfirmasi DATETIME NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE serah_terima (
  id_serah_terima INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan INT NOT NULL UNIQUE,
  tgl_serah DATETIME NOT NULL,
  catatan_kondisi TEXT,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pengembalian (
  id_pengembalian INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan INT NOT NULL UNIQUE,
  tgl_kembali DATETIME NOT NULL,
  kondisi_barang TEXT,
  status ENUM('diajukan','terkonfirmasi') NOT NULL DEFAULT 'diajukan',
  tgl_konfirmasi DATETIME NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE blokir_ketersediaan (
  id_blokir INT AUTO_INCREMENT PRIMARY KEY,
  id_barang INT NOT NULL,
  tgl_mulai DATE NOT NULL,
  tgl_selesai DATE NOT NULL,
  jumlah INT NOT NULL,
  alasan VARCHAR(255),
  FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE log_aktivitas (
  id_log INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NULL,
  aksi VARCHAR(60) NOT NULL,
  tabel_terkait VARCHAR(40),
  id_terkait INT,
  keterangan TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Data awal. Semua password: password123
-- admin@sewain.com (admin) | rental@sewain.com, outdoor@sewain.com (penyedia) | budi@gmail.com (pelanggan)
-- ---------------------------------------------------------
INSERT INTO users (nama, email, password, no_hp, role) VALUES
('Admin SEWAIN', 'admin@sewain.com', '$2y$10$oNzxDbmBgb5wCe2VLdmkEeR.OuqeQe2QnONKlhZOAwsS8yIWNZf2G', '081200000001', 'admin'),
('Rudi Hartono', 'rental@sewain.com', '$2y$10$oNzxDbmBgb5wCe2VLdmkEeR.OuqeQe2QnONKlhZOAwsS8yIWNZf2G', '081200000002', 'penyedia'),
('Sinta Dewi', 'outdoor@sewain.com', '$2y$10$oNzxDbmBgb5wCe2VLdmkEeR.OuqeQe2QnONKlhZOAwsS8yIWNZf2G', '081200000003', 'penyedia'),
('Budi Santoso', 'budi@gmail.com', '$2y$10$oNzxDbmBgb5wCe2VLdmkEeR.OuqeQe2QnONKlhZOAwsS8yIWNZf2G', '081200000004', 'pelanggan'),
('Andi Pratama', 'andi@gmail.com', '$2y$10$oNzxDbmBgb5wCe2VLdmkEeR.OuqeQe2QnONKlhZOAwsS8yIWNZf2G', '081200000005', 'penyedia');

INSERT INTO toko (id_user, id_admin, nama_toko, alamat, kota, status_verifikasi, tgl_verifikasi) VALUES
(2, 1, 'Rudi Kamera Rental', 'Jl. Ketintang Baru No. 12', 'Surabaya', 'disetujui', NOW()),
(3, 1, 'Sinta Outdoor Gear', 'Jl. Raya Lidah Wetan No. 5', 'Surabaya', 'disetujui', NOW()),
(5, NULL, 'Andi Sound System', 'Jl. Veteran No. 8', 'Lamongan', 'menunggu', NULL);

INSERT INTO kategori (nama_kategori) VALUES
('Kamera & Foto'), ('Camping & Outdoor'), ('Elektronik'), ('Perlengkapan Acara'), ('Kendaraan');

INSERT INTO barang (id_toko, id_kategori, nama_barang, deskripsi, harga_sewa, total_stok) VALUES
(1, 1, 'Kamera Canon EOS 1500D', 'Kamera DSLR 24MP, lensa kit 18-55mm, baterai cadangan, dan memori 32GB.', 75000, 3),
(1, 1, 'Tripod Takara ECO-196', 'Tripod ringan tinggi maksimal 1,6 m untuk kamera dan HP.', 15000, 5),
(1, 3, 'Proyektor Epson EB-X500', 'Proyektor 3300 lumens lengkap dengan kabel HDMI dan tas.', 100000, 2),
(2, 2, 'Tenda Dome 4 Orang', 'Tenda double layer kapasitas 4 orang, tahan hujan.', 50000, 4),
(2, 2, 'Carrier 60L', 'Tas gunung 60 liter dengan rain cover.', 30000, 6),
(2, 2, 'Kompor Portable + Gas', 'Kompor lipat untuk camping, termasuk 1 tabung gas.', 20000, 5);

INSERT INTO media_barang (id_barang, jenis, path_file) VALUES
(1,'gambar','contoh-kamera.svg'),(2,'gambar','contoh-tripod.svg'),(3,'gambar','contoh-proyektor.svg'),
(4,'gambar','contoh-tenda.svg'),(5,'gambar','contoh-carrier.svg'),(6,'gambar','contoh-kompor.svg');

INSERT INTO blokir_ketersediaan (id_barang, tgl_mulai, tgl_selesai, jumlah, alasan) VALUES
(4, CURDATE() + INTERVAL 3 DAY, CURDATE() + INTERVAL 5 DAY, 2, 'Disewa langsung di toko (offline)');
