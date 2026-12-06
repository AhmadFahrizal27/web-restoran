-- =====================================================
-- Database: Sistem Informasi Restoran (UAS)
-- Import via phpMyAdmin atau: mysql -u root -p < restoran_db.sql
-- =====================================================
CREATE DATABASE IF NOT EXISTS restoran_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restoran_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS pesanan_item, pesanan, menu, meja, users, role_permissions, permissions, roles;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- RBAC ----------
CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(30) NOT NULL UNIQUE,
  deskripsi VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(40) NOT NULL UNIQUE,
  modul VARCHAR(30) NOT NULL,
  deskripsi VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id INT NOT NULL,
  permission_id INT NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Pengguna ----------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(100) NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role_id INT NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

-- ---------- Menu ----------
CREATE TABLE menu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  kategori ENUM('Makanan','Minuman','Dessert') NOT NULL,
  harga DECIMAL(12,0) NOT NULL,
  stok INT NOT NULL DEFAULT 0,
  deskripsi VARCHAR(255) NULL,
  tersedia TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- Meja ----------
CREATE TABLE meja (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nomor VARCHAR(10) NOT NULL UNIQUE,
  kapasitas INT NOT NULL,
  status ENUM('tersedia','terisi','dipesan') NOT NULL DEFAULT 'tersedia'
) ENGINE=InnoDB;

-- ---------- Pesanan ----------
CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  meja_id INT NOT NULL,
  user_id INT NOT NULL,
  nama_pelanggan VARCHAR(100) NULL,
  catatan VARCHAR(255) NULL,
  status ENUM('baru','diproses','siap','selesai','dibatalkan') NOT NULL DEFAULT 'baru',
  status_bayar ENUM('belum','lunas') NOT NULL DEFAULT 'belum',
  metode_bayar ENUM('tunai','qris','kartu') NULL,
  total DECIMAL(12,0) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (meja_id) REFERENCES meja(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE pesanan_item (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  menu_id INT NOT NULL,
  qty INT NOT NULL,
  harga DECIMAL(12,0) NOT NULL,
  subtotal DECIMAL(12,0) NOT NULL,
  FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
  FOREIGN KEY (menu_id) REFERENCES menu(id)
) ENGINE=InnoDB;

-- =====================================================
-- DATA AWAL
-- =====================================================
INSERT INTO roles (id, nama, deskripsi) VALUES
(1,'admin','Pengelola sistem: akses penuh termasuk pengguna dan RBAC'),
(2,'kasir','Memproses pembayaran pesanan dan melihat laporan penjualan'),
(3,'pelayan','Mengambil pesanan pelanggan dan mengelola status meja'),
(4,'koki','Melihat antrean pesanan dan memperbarui status memasak');

INSERT INTO permissions (id, kode, modul, deskripsi) VALUES
(1,'dashboard.view','Dashboard','Melihat dashboard'),
(2,'menu.view','Menu','Melihat daftar menu'),
(3,'menu.create','Menu','Menambah menu'),
(4,'menu.update','Menu','Mengubah menu'),
(5,'menu.delete','Menu','Menghapus menu'),
(6,'meja.view','Meja','Melihat daftar meja'),
(7,'meja.create','Meja','Menambah meja'),
(8,'meja.update','Meja','Mengubah meja'),
(9,'meja.delete','Meja','Menghapus meja'),
(10,'pesanan.view','Pesanan','Melihat daftar dan detail pesanan'),
(11,'pesanan.create','Pesanan','Membuat pesanan baru'),
(12,'pesanan.update','Pesanan','Mengubah isi pesanan'),
(13,'pesanan.delete','Pesanan','Menghapus pesanan'),
(14,'pesanan.status','Pesanan','Mengubah status pesanan (diproses, siap, selesai)'),
(15,'pesanan.bayar','Pesanan','Memproses pembayaran pesanan'),
(16,'pengguna.view','Pengguna','Melihat daftar pengguna'),
(17,'pengguna.create','Pengguna','Menambah pengguna'),
(18,'pengguna.update','Pengguna','Mengubah pengguna'),
(19,'pengguna.delete','Pengguna','Menghapus pengguna'),
(20,'laporan.view','Laporan','Melihat laporan penjualan'),
(21,'rbac.manage','RBAC','Mengelola hak akses setiap role');

INSERT INTO role_permissions (role_id, permission_id) SELECT 1, id FROM permissions;
INSERT INTO role_permissions (role_id, permission_id) VALUES
(2,1),(2,2),(2,6),(2,10),(2,14),(2,15),(2,20),
(3,1),(3,2),(3,6),(3,8),(3,10),(3,11),(3,12),(3,14),
(4,1),(4,2),(4,4),(4,10),(4,14);

-- Password semua akun demo: password123
INSERT INTO users (nama_lengkap, username, password, role_id) VALUES
('Ahmad Fahrizal','admin','$2b$12$pNcEvYl.0l9/XrDks7vUHepbC9O5tzacSieZ9BvU6eulXOuxr3b0C',1),
('Siti Kasir','kasir','$2b$12$pNcEvYl.0l9/XrDks7vUHepbC9O5tzacSieZ9BvU6eulXOuxr3b0C',2),
('Budi Pelayan','pelayan','$2b$12$pNcEvYl.0l9/XrDks7vUHepbC9O5tzacSieZ9BvU6eulXOuxr3b0C',3),
('Chef Rina','koki','$2b$12$pNcEvYl.0l9/XrDks7vUHepbC9O5tzacSieZ9BvU6eulXOuxr3b0C',4);

INSERT INTO menu (nama, kategori, harga, stok, deskripsi) VALUES
('Nasi Goreng Spesial','Makanan',28000,50,'Nasi goreng dengan telur, ayam, dan acar'),
('Ayam Bakar Madu','Makanan',35000,40,'Ayam bakar bumbu madu dengan lalapan'),
('Mie Goreng Seafood','Makanan',32000,35,'Mie goreng dengan udang dan cumi'),
('Soto Ayam','Makanan',25000,30,'Soto ayam kuah kuning dengan nasi'),
('Es Teh Manis','Minuman',6000,100,'Teh manis dingin'),
('Jus Alpukat','Minuman',16000,40,'Jus alpukat segar dengan susu coklat'),
('Kopi Susu','Minuman',18000,60,'Espresso dengan susu dan gula aren'),
('Pisang Goreng Keju','Dessert',15000,25,'Pisang goreng dengan keju dan coklat'),
('Es Krim Vanilla','Dessert',14000,30,'Dua scoop es krim vanilla');

INSERT INTO meja (nomor, kapasitas, status) VALUES
('M01',2,'tersedia'),('M02',2,'tersedia'),('M03',4,'tersedia'),
('M04',4,'tersedia'),('M05',6,'tersedia'),('M06',8,'tersedia');
