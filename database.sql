CREATE DATABASE IF NOT EXISTS inventaris_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inventaris_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE,
    keterangan TEXT NULL
);

CREATE TABLE barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT NOT NULL,
    kode_barang VARCHAR(30) NOT NULL UNIQUE,
    nama_barang VARCHAR(150) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    status ENUM('Tersedia', 'Stok Menipis', 'Habis') NOT NULL DEFAULT 'Tersedia',
    foto VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_barang_kategori
        FOREIGN KEY (kategori_id) REFERENCES kategori(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

CREATE TABLE riwayat_stok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barang_id INT NOT NULL,
    user_id INT NULL,
    jenis ENUM('Masuk', 'Keluar') NOT NULL,
    jumlah INT NOT NULL,
    keterangan VARCHAR(255) NULL,
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_riwayat_barang
        FOREIGN KEY (barang_id) REFERENCES barang(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_riwayat_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

INSERT INTO kategori (nama_kategori, keterangan) VALUES
('Elektronik', 'Perangkat elektronik, kabel, dan aksesoris'),
('ATK', 'Alat tulis kantor dan perlengkapan kertas'),
('Perabotan', 'Meja, kursi, lemari, dan perlengkapan ruang');

INSERT INTO barang (kategori_id, kode_barang, nama_barang, stok, status, foto) VALUES
(1, 'BRG-001', 'Keyboard Mechanical', 15, 'Tersedia', NULL),
(1, 'BRG-002', 'Mouse Wireless', 4, 'Stok Menipis', NULL),
(2, 'BRG-003', 'Kertas A4 80gsm (Rim)', 25, 'Tersedia', NULL),
(3, 'BRG-004', 'Kursi Ergonomis', 0, 'Habis', NULL);
