CREATE DATABASE IF NOT EXISTS ecocraft_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecocraft_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_pengguna VARCHAR(100) NOT NULL UNIQUE,
    pin_angka VARCHAR(50) NOT NULL,
    role_label VARCHAR(50) DEFAULT 'Pengelola Sampah',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS transaksi_sampah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
    nama_penyetor VARCHAR(100) NOT NULL,
    jenis_sampah ENUM('Organik', 'Anorganik') NOT NULL,
    kategori_karya ENUM('Kerajinan Anorganik', 'Kompos & Pupuk Organik', 'Dekorasi & Anyaman') NOT NULL,
    nama_karya VARCHAR(150) NOT NULL,
    berat_kg DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    nilai_rupiah DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    bulan_ke TINYINT NOT NULL DEFAULT 1,
    tahun_ke INT NOT NULL DEFAULT 2026,
    tanggal_input DATE NOT NULL
);

INSERT INTO transaksi_sampah (kode_transaksi, nama_penyetor, jenis_sampah, kategori_karya, nama_karya, berat_kg, nilai_rupiah, bulan_ke, tahun_ke, tanggal_input) VALUES
('TRX-2026-001', 'Sari Wulandari', 'Anorganik', 'Kerajinan Anorganik', 'Tas Anyaman Kemasan Kopi', 18.50, 6500000, 1, 2026, '2026-01-15'),
('TRX-2026-002', 'Budi Santoso', 'Organik', 'Kompos & Pupuk Organik', 'Pupuk Kompos Daun & Eco-Enzyme', 42.00, 7800000, 2, 2026, '2026-02-12'),
('TRX-2026-003', 'Dewi Lestari', 'Anorganik', 'Dekorasi & Anyaman', 'Lampu Hias Botol Kaca & Rotan', 24.00, 7200000, 3, 2026, '2026-03-19'),
('TRX-2026-004', 'Rizky Pratama', 'Anorganik', 'Kerajinan Anorganik', 'Pot Bunga Ban Bekas Lukis', 35.00, 9500000, 4, 2026, '2026-04-08'),
('TRX-2026-005', 'Nadia Kusuma', 'Organik', 'Kompos & Pupuk Organik', 'Media Tanam Organik Tempurung', 50.00, 11000000, 5, 2026, '2026-05-22'),
('TRX-2026-006', 'Hendra Wijaya', 'Anorganik', 'Dekorasi & Anyaman', 'Keranjang Eceng Gondok & Plastik', 29.00, 10400000, 6, 2026, '2026-06-14'),
('TRX-2026-007', 'Ayu Rahmawati', 'Anorganik', 'Kerajinan Anorganik', 'Dompet Resleting Bungkus Deterjen', 31.50, 12500000, 7, 2026, '2026-07-11'),
('TRX-2026-008', 'Fajar Nugroho', 'Organik', 'Kompos & Pupuk Organik', 'Pupuk Cair Organik Limbah Buah', 46.00, 13200000, 8, 2026, '2026-08-27'),
('TRX-2026-009', 'Mega Putri', 'Anorganik', 'Dekorasi & Anyaman', 'Vas Bunga Kertas Daur Ulang', 22.50, 12800000, 9, 2026, '2026-09-09'),
('TRX-2026-010', 'Dian Permata', 'Anorganik', 'Kerajinan Anorganik', 'Cermin Bingkai Tutup Botol', 27.00, 14000000, 10, 2026, '2026-10-17'),
('TRX-2026-011', 'Yusuf Maulana', 'Organik', 'Kompos & Pupuk Organik', 'Briket Arang Batok & Serbuk Kayu', 55.00, 13800000, 11, 2026, '2026-11-20'),
('TRX-2026-012', 'Ratna Sari', 'Anorganik', 'Dekorasi & Anyaman', 'Kap Lampu Anyaman Bambu & Kaleng', 33.00, 14850000, 12, 2026, '2026-12-05');
