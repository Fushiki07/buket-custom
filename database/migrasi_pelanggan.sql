-- Migrasi Siklus 3: Sistem Login Pelanggan & Riwayat Pesanan
-- Jalankan pada database db_buket yang sudah ada.

USE db_buket;

CREATE TABLE IF NOT EXISTS pelanggan (
  id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  no_hp VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE pesanan
  ADD COLUMN id_pelanggan INT NULL AFTER nomor_pesanan,
  ADD INDEX idx_pelanggan (id_pelanggan),
  ADD CONSTRAINT fk_pesanan_pelanggan
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
    ON DELETE SET NULL;
