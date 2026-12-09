CREATE DATABASE IF NOT EXISTS db_buket
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_buket;

CREATE TABLE admin (
  id_admin INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
  id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  no_hp VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE produk (
  id_produk INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  jenis ENUM('bunga','uang') NOT NULL,
  deskripsi TEXT NULL,
  harga_dasar DECIMAL(12,0) NOT NULL,
  gambar VARCHAR(255) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE komponen (
  id_komponen INT AUTO_INCREMENT PRIMARY KEY,
  tipe ENUM('bunga','hiasan','ukuran','pembungkus') NOT NULL,
  nama VARCHAR(100) NOT NULL,
  tambahan_harga DECIMAL(12,0) NOT NULL DEFAULT 0,
  aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE pesanan (
  id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
  nomor_pesanan VARCHAR(30) NOT NULL UNIQUE,
  id_pelanggan INT NULL,
  id_produk INT NULL,
  nama_pemesan VARCHAR(100) NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  nama_penerima VARCHAR(100) NOT NULL,
  metode ENUM('ambil','kirim') NOT NULL,
  alamat TEXT NULL,
  tanggal_pengerjaan DATE NOT NULL,
  nominal_uang DECIMAL(12,0) NOT NULL DEFAULT 0,
  kartu_ucapan TEXT NULL,
  catatan TEXT NULL,
  biaya_kemasan DECIMAL(12,0) NOT NULL DEFAULT 0,
  total_harga DECIMAL(12,0) NOT NULL,
  jumlah_dp DECIMAL(12,0) NOT NULL,
  batas_bayar DATETIME NOT NULL,
  status ENUM('menunggu_pembayaran','dikonfirmasi','diproses',
              'siap','selesai','dibatalkan','kedaluwarsa')
         NOT NULL DEFAULT 'menunggu_pembayaran',
  dp_terverifikasi TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                  ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan) ON DELETE SET NULL,
  FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON DELETE SET NULL,
  INDEX idx_pelanggan (id_pelanggan),
  INDEX idx_tanggal (tanggal_pengerjaan),
  INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE detail_pesanan (
  id_detail INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan INT NOT NULL,
  id_komponen INT NULL,
  tipe VARCHAR(20) NOT NULL,
  nama_komponen VARCHAR(100) NOT NULL,
  jumlah INT NOT NULL DEFAULT 1,
  harga_satuan DECIMAL(12,0) NOT NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
  FOREIGN KEY (id_komponen) REFERENCES komponen(id_komponen) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE pengaturan (
  kunci VARCHAR(50) PRIMARY KEY,
  nilai VARCHAR(100) NOT NULL,
  keterangan VARCHAR(200) NULL
) ENGINE=InnoDB;

-- ASUMSI SIMULASI (belum dikonfirmasi pemilik usaha): AB-01..AB-04, AB-06
INSERT INTO pengaturan (kunci, nilai, keterangan) VALUES
('kuota_harian',   '5',     'AB-01: maksimal pesanan per tanggal'),
('lead_time_hari', '3',     'AB-02: pesanan minimal H-n'),
('persen_dp',      '50',    'AB-03: persen DP dari total'),
('batas_bayar_jam','24',    'AB-04: batas bayar DP dalam jam'),
('biaya_kemasan',  '10000', 'AB-06: biaya kemasan (angka contoh)');

-- Data contoh (dummy)
INSERT INTO produk (nama, jenis, deskripsi, harga_dasar) VALUES
('Buket Mawar Pink', 'bunga', 'Contoh buket mawar', 250000),
('Buket Matahari',   'bunga', 'Contoh buket bunga matahari', 200000),
('Buket Uang Wisuda','uang',  'Contoh buket uang', 100000);

INSERT INTO komponen (tipe, nama, tambahan_harga) VALUES
('bunga',      'Mawar (per tangkai)',     15000),
('bunga',      'Tulip (per tangkai)',     20000),
('hiasan',     'Pita satin',               5000),
('hiasan',     'Boneka kecil',            25000),
('ukuran',     'Kecil',                       0),
('ukuran',     'Sedang',                  50000),
('ukuran',     'Besar',                  100000),
('pembungkus', 'Kertas putih',                0),
('pembungkus', 'Kertas pink',              5000),
('pembungkus', 'Kertas cokelat',           5000);
