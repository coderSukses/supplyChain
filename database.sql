-- ============================================================
-- Sistem Manajemen Supply Restoran - Skema MySQL
-- Sesuai Class Diagram pada SRS (bagian 4.3)
-- Import via phpMyAdmin (tab Import) atau: mysql -u root < database.sql
-- ============================================================
CREATE DATABASE IF NOT EXISTS supply_restoran CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE supply_restoran;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS log_aktivitas, detail_po, purchase_order, detail_permintaan, permintaan_pengadaan,
  detail_transaksi, transaksi_stok, detail_request, request_bahan, stok, lokasi, barang, supplier, user;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE user (
  id_user   INT AUTO_INCREMENT PRIMARY KEY,
  username  VARCHAR(50)  NOT NULL UNIQUE,
  password  VARCHAR(255) NOT NULL COMMENT 'bcrypt hash',
  nama      VARCHAR(100) NOT NULL,
  role      ENUM('Kitchen','Gudang','Pengadaan') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE barang (
  kode_barang  VARCHAR(20)  PRIMARY KEY,
  nama_barang  VARCHAR(100) NOT NULL,
  kategori     VARCHAR(50)  NOT NULL,
  satuan       VARCHAR(20)  NOT NULL,
  stok_minimum INT NOT NULL DEFAULT 0 COMMENT 'Batas Low Stock Alert'
) ENGINE=InnoDB;

CREATE TABLE lokasi (
  id_lokasi    INT AUTO_INCREMENT PRIMARY KEY,
  nama_lokasi  VARCHAR(50) NOT NULL,
  jenis_lokasi ENUM('Gudang','Kitchen') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE stok (
  id_stok     INT AUTO_INCREMENT PRIMARY KEY,
  kode_barang VARCHAR(20) NOT NULL,
  id_lokasi   INT NOT NULL,
  jumlah      INT NOT NULL DEFAULT 0 CHECK (jumlah >= 0),
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_stok (kode_barang, id_lokasi),
  FOREIGN KEY (kode_barang) REFERENCES barang(kode_barang) ON UPDATE CASCADE ON DELETE RESTRICT,
  FOREIGN KEY (id_lokasi)   REFERENCES lokasi(id_lokasi)
) ENGINE=InnoDB;

CREATE TABLE request_bahan (            -- RO: Kitchen -> Gudang
  id_request INT AUTO_INCREMENT PRIMARY KEY,
  tanggal    DATE NOT NULL,
  id_user    INT NOT NULL,
  status     ENUM('Menunggu','Disetujui','Ditolak','Selesai') NOT NULL DEFAULT 'Menunggu',
  catatan    TEXT NULL,
  FOREIGN KEY (id_user) REFERENCES user(id_user)
) ENGINE=InnoDB;

CREATE TABLE detail_request (
  id_detail_request INT AUTO_INCREMENT PRIMARY KEY,
  id_request        INT NOT NULL,
  kode_barang       VARCHAR(20) NOT NULL,
  jumlah_diminta    INT NOT NULL CHECK (jumlah_diminta > 0),
  jumlah_disetujui  INT NULL,
  FOREIGN KEY (id_request)  REFERENCES request_bahan(id_request) ON DELETE CASCADE,
  FOREIGN KEY (kode_barang) REFERENCES barang(kode_barang) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE transaksi_stok (
  id_transaksi    INT AUTO_INCREMENT PRIMARY KEY,
  tanggal         DATETIME NOT NULL,
  jenis_transaksi ENUM('Masuk','Keluar','Pindah') NOT NULL,
  id_user         INT NOT NULL,
  lokasi_asal     INT NULL COMMENT 'NULL jika dari Supplier',
  lokasi_tujuan   INT NOT NULL,
  referensi       VARCHAR(30) NULL COMMENT 'No. RO atau No. PO terkait',
  FOREIGN KEY (id_user)       REFERENCES user(id_user),
  FOREIGN KEY (lokasi_asal)   REFERENCES lokasi(id_lokasi),
  FOREIGN KEY (lokasi_tujuan) REFERENCES lokasi(id_lokasi)
) ENGINE=InnoDB;

CREATE TABLE detail_transaksi (
  id_detail_transaksi INT AUTO_INCREMENT PRIMARY KEY,
  id_transaksi        INT NOT NULL,
  kode_barang         VARCHAR(20) NOT NULL,
  jumlah              INT NOT NULL,
  FOREIGN KEY (id_transaksi) REFERENCES transaksi_stok(id_transaksi) ON DELETE CASCADE,
  FOREIGN KEY (kode_barang)  REFERENCES barang(kode_barang) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE permintaan_pengadaan (     -- Gudang -> Pengadaan
  id_permintaan INT AUTO_INCREMENT PRIMARY KEY,
  tanggal       DATE NOT NULL,
  id_user       INT NOT NULL,
  status        ENUM('Menunggu','Diproses','Selesai') NOT NULL DEFAULT 'Menunggu',
  catatan       TEXT NULL,
  FOREIGN KEY (id_user) REFERENCES user(id_user)
) ENGINE=InnoDB;

CREATE TABLE detail_permintaan (
  id_detail_permintaan INT AUTO_INCREMENT PRIMARY KEY,
  id_permintaan        INT NOT NULL,
  kode_barang          VARCHAR(20) NOT NULL,
  jumlah_diminta       INT NOT NULL CHECK (jumlah_diminta > 0),
  FOREIGN KEY (id_permintaan) REFERENCES permintaan_pengadaan(id_permintaan) ON DELETE CASCADE,
  FOREIGN KEY (kode_barang)   REFERENCES barang(kode_barang) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE supplier (
  id_supplier   INT AUTO_INCREMENT PRIMARY KEY,
  nama_supplier VARCHAR(100) NOT NULL,
  alamat        TEXT NULL,
  telepon       VARCHAR(20) NULL,
  email         VARCHAR(100) NULL
) ENGINE=InnoDB;

CREATE TABLE purchase_order (           -- Pengadaan -> Supplier
  id_po         INT AUTO_INCREMENT PRIMARY KEY,
  tanggal_po    DATE NOT NULL,
  id_supplier   INT NOT NULL,
  id_permintaan INT NOT NULL,
  status        ENUM('Menunggu','Dipesan','Dikirim','Diterima') NOT NULL DEFAULT 'Dipesan',
  total         DECIMAL(12,2) NOT NULL DEFAULT 0,
  catatan       TEXT NULL COMMENT 'Selisih / kondisi barang saat diterima',
  FOREIGN KEY (id_supplier)   REFERENCES supplier(id_supplier),
  FOREIGN KEY (id_permintaan) REFERENCES permintaan_pengadaan(id_permintaan)
) ENGINE=InnoDB;

CREATE TABLE detail_po (
  id_detail_po    INT AUTO_INCREMENT PRIMARY KEY,
  id_po           INT NOT NULL,
  kode_barang     VARCHAR(20) NOT NULL,
  jumlah          INT NOT NULL,
  harga           DECIMAL(12,2) NOT NULL DEFAULT 0,
  jumlah_diterima INT NULL,
  FOREIGN KEY (id_po)       REFERENCES purchase_order(id_po) ON DELETE CASCADE,
  FOREIGN KEY (kode_barang) REFERENCES barang(kode_barang) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE log_aktivitas (            -- NFR-12: riwayat aktivitas pengguna
  id_log  INT AUTO_INCREMENT PRIMARY KEY,
  waktu   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_user INT NULL,
  aksi    VARCHAR(255) NOT NULL,
  FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ===================== DATA AWAL =====================
-- Password: kitchen123 / gudang123 / pengadaan123 (bcrypt)
INSERT INTO user (username, password, nama, role) VALUES
('kitchen',   '$2y$10$35PEc8JSOGc3tQSVhQqH4uDGvMdSGVLLTIqfUUuRmDOYV4AZifDQC', 'Staff Kitchen',   'Kitchen'),
('gudang',    '$2y$10$jImvRKtwdMVJcOLboJZCfu1TFd0ojX.aC6EjAOiwLp/dIKveFdKba', 'Staff Gudang',    'Gudang'),
('pengadaan', '$2y$10$iAzpe/sP20LGuHxsLck9ku6TqVPm7XdwxjNOJzAJCkDH59D50u.6a', 'Staff Pengadaan', 'Pengadaan');

INSERT INTO lokasi (nama_lokasi, jenis_lokasi) VALUES ('Gudang Utama','Gudang'), ('Dapur Kitchen','Kitchen');

INSERT INTO barang (kode_barang, nama_barang, kategori, satuan, stok_minimum) VALUES
('BB001','Beras','Bahan Pokok','kg',20),
('BB002','Minyak Goreng','Bahan Pokok','liter',10),
('BB003','Ayam Potong','Protein','kg',15),
('BB004','Daging Sapi','Protein','kg',10),
('BB005','Telur','Protein','kg',8),
('BB006','Bawang Merah','Bumbu','kg',5),
('BB007','Bawang Putih','Bumbu','kg',5),
('BB008','Cabai Merah','Bumbu','kg',5),
('BB009','Gula Pasir','Bahan Pokok','kg',10),
('BB010','Tepung Terigu','Bahan Pokok','kg',10);

-- stok awal: Gudang (id 1) & Kitchen (id 2); beberapa sengaja di bawah minimum agar Low Stock Alert terlihat
INSERT INTO stok (kode_barang, id_lokasi, jumlah) VALUES
('BB001',1,100),('BB002',1,40),('BB003',1,12),('BB004',1,30),('BB005',1,25),
('BB006',1,4),('BB007',1,15),('BB008',1,20),('BB009',1,50),('BB010',1,30),
('BB001',2,15),('BB002',2,6),('BB003',2,10),('BB004',2,8),('BB005',2,5),
('BB006',2,3),('BB007',2,6),('BB008',2,7),('BB009',2,12),('BB010',2,9);

INSERT INTO supplier (nama_supplier, alamat, telepon, email) VALUES
('CV Sumber Pangan','Jl. Pasar Induk No. 12, Jakarta','021-5551234','sales@sumberpangan.example'),
('PT Protein Segar','Jl. Peternakan No. 5, Bogor','0251-777888','order@proteinsegar.example'),
('UD Tani Makmur','Jl. Raya Lembang No. 88, Bandung','022-4445566','tanimakmur@example.com');
