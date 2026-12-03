-- =====================================================================
-- WALISONGO KOMPUTER - Database lengkap (XAMPP / Laragon / MySQL lokal)
-- Satu file: struktur + data. Impor lewat phpMyAdmin atau: mysql -u root < walisongo-komputer.sql
-- Untuk hosting (InfinityFree dsb.) gunakan hosting-walisongo-komputer.sql.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS db_walisongo_pc CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_walisongo_pc;

-- Dibuat dari penggabungan walisongo-komputer.sql + upgrade_v2.sql + upgrade_v3_api.sql.
-- Aman diimpor ulang: tabel lama dihapus lalu dibuat ulang (termasuk sisa tabel
-- feedback_rekomendasi / gpu_dataset dari versi lama yang sudah tidak dipakai).
-- Setelah impor, isi data komponen dari API:  php db/sync_parts.php   (atau db/sync_web.php di hosting).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_aturan_komponen;
DROP TABLE IF EXISTS aturan_rakitan;
DROP TABLE IF EXISTS aturan_alokasi;
DROP TABLE IF EXISTS aturan_prioritas;
DROP TABLE IF EXISTS riwayat_rekomendasi;
DROP TABLE IF EXISTS feedback_rekomendasi;
DROP TABLE IF EXISTS gpu_dataset;
DROP TABLE IF EXISTS komponen;
DROP TABLE IF EXISTS beban_kerja;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- 1. STRUKTUR TABEL
-- =====================================================================

-- Komponen PC (fakta). Baris sumber='contoh' = data awal; sumber='api' = hasil sinkronisasi API.
CREATE TABLE komponen (
    id_part             INT AUTO_INCREMENT PRIMARY KEY,
    kode_part           VARCHAR(24) UNIQUE NOT NULL,
    kategori            ENUM('CPU','Motherboard','GPU','RAM','Storage','PSU','Cooler','Casing') NOT NULL,
    label_peran         VARCHAR(50),
    brand               VARCHAR(40) NOT NULL,
    nama_part           VARCHAR(200) NOT NULL,
    spesifikasi_singkat VARCHAR(300) NULL,
    harga               DECIMAL(12,0) NOT NULL,
    socket              VARCHAR(20) DEFAULT NULL COMMENT 'CPU & Motherboard (LGA1700 / AM5 / AM4)',
    tipe_ram            VARCHAR(10) DEFAULT NULL COMMENT 'Motherboard & RAM (DDR4 / DDR5)',
    watt_tdp            INT DEFAULT 0 COMMENT 'Konsumsi daya; untuk PSU = kapasitas watt',
    stok_status         ENUM('Stok Tersedia','Stok Terbatas','Habis') DEFAULT 'Stok Tersedia',
    skor_gaming         TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Skor 0-100 untuk beban gaming',
    skor_kreator        TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Skor 0-100 untuk beban kreator/3D/kantor',
    kapasitas           INT NOT NULL DEFAULT 0 COMMENT 'GPU=VRAM GB, RAM/Storage=GB, Cooler=watt pendingin',
    form_factor         VARCHAR(10) DEFAULT NULL COMMENT 'mATX / ATX (Motherboard & Casing)',
    igpu                TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = CPU punya grafis bawaan',
    garansi             VARCHAR(30) NOT NULL DEFAULT '1 Tahun',
    popularitas         TINYINT UNSIGNED NOT NULL DEFAULT 5,
    sumber              VARCHAR(10) NOT NULL DEFAULT 'contoh' COMMENT 'contoh | api',
    produsen            VARCHAR(40) NULL COMMENT 'Pabrikan/merek papan (mis. ASUS, MSI)',
    varian              VARCHAR(40) NULL COMMENT 'Sub-tipe: NVMe/SATA/HDD, 80+ Gold, AIO/Air, tipe casing',
    spek_json           TEXT NULL COMMENT 'Seluruh spesifikasi terstruktur dari API',
    utama               TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = varian termurah per model, dipakai mesin inferensi',
    KEY idx_kat (kategori, harga),
    KEY idx_sumber (sumber)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Beban kerja (4 kartu di kuesioner) + syarat minimum untuk mesin inferensi
CREATE TABLE beban_kerja (
    id_workload        INT AUTO_INCREMENT PRIMARY KEY,
    kode_workload      VARCHAR(20) UNIQUE NOT NULL,
    nama_workload      VARCHAR(100) NOT NULL,
    deskripsi          VARCHAR(255),
    syarat_spesifikasi VARCHAR(150),
    min_vram           INT NOT NULL DEFAULT 0,
    min_ram            INT NOT NULL DEFAULT 16,
    min_ssd            INT NOT NULL DEFAULT 500,
    kolom_skor         ENUM('gaming','kreator') NOT NULL DEFAULT 'kreator'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Aturan pakar / paket rakitan (rule base)
CREATE TABLE aturan_rakitan (
    id_aturan            INT AUTO_INCREMENT PRIMARY KEY,
    kode_aturan          VARCHAR(15) UNIQUE NOT NULL,
    id_workload          INT NOT NULL,
    nama_paket           VARCHAR(100) NOT NULL,
    judul_kombinasi      VARCHAR(150) NOT NULL,
    rentang_budget       ENUM('< 5 Juta','5 - 10 Juta','10 - 18 Juta','18 - 28 Juta','> 28 Juta') NOT NULL,
    prioritas            ENUM('Performa Maksimal','Siap Upgrade','Efisiensi Daya','Budget Saver') NOT NULL,
    preferensi_brand     ENUM('Bebas','Intel + NVIDIA','Full AMD') NOT NULL,
    rekomendasi_psu_watt INT NOT NULL,
    alasan_pakar_1       TEXT,
    alasan_pakar_2       TEXT,
    alasan_pakar_3       TEXT,
    FOREIGN KEY (id_workload) REFERENCES beban_kerja(id_workload) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Relasi part per aturan pakar
CREATE TABLE detail_aturan_komponen (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_aturan INT NOT NULL,
    id_part   INT NOT NULL,
    FOREIGN KEY (id_aturan) REFERENCES aturan_rakitan(id_aturan) ON DELETE CASCADE,
    FOREIGN KEY (id_part)   REFERENCES komponen(id_part) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Aturan alokasi budget (% budget per kategori) per beban kerja
CREATE TABLE aturan_alokasi (
    id_alokasi    INT AUTO_INCREMENT PRIMARY KEY,
    kode_workload VARCHAR(20) NOT NULL,
    kategori      ENUM('CPU','Motherboard','GPU','RAM','Storage','PSU','Cooler','Casing') NOT NULL,
    persen        DECIMAL(5,2) NOT NULL,
    UNIQUE KEY uq_alok (kode_workload, kategori),
    FOREIGN KEY (kode_workload) REFERENCES beban_kerja(kode_workload) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pengali bobot per prioritas (kategori yang tidak tercantum = 1.0)
CREATE TABLE aturan_prioritas (
    id_prioritas INT AUTO_INCREMENT PRIMARY KEY,
    prioritas    ENUM('Performa Maksimal','Siap Upgrade','Efisiensi Daya','Budget Saver') NOT NULL,
    kategori     ENUM('CPU','Motherboard','GPU','RAM','Storage','PSU','Cooler','Casing') NOT NULL,
    pengali      DECIMAL(4,2) NOT NULL,
    UNIQUE KEY uq_prio (prioritas, kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Riwayat hasil rekomendasi (kode 8 karakter untuk membuka kembali hasil)
CREATE TABLE riwayat_rekomendasi (
    id_riwayat  INT AUTO_INCREMENT PRIMARY KEY,
    token       CHAR(8) NOT NULL UNIQUE,
    input_json  LONGTEXT NOT NULL,
    hasil_json  LONGTEXT NOT NULL,
    total_harga DECIMAL(12,0) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- 2. DATA BASIS PENGETAHUAN
-- =====================================================================

-- Beban kerja
INSERT INTO beban_kerja (kode_workload, nama_workload, deskripsi, syarat_spesifikasi) VALUES
('WL_CREATOR', 'Desain Grafis & Video 4K', 'Photoshop, Premiere Pro, After Effects, Illustrator, Canva, rendering video mulus tanpa patah.', 'VRAM GPU >= 8GB, RAM 32GB Recommended, SSD NVMe Kencang'),
('WL_GAMING', 'Gaming & Streaming', 'Game eSports & AAA visual tinggi, frame rate stabil tinggi, encoder NVENC / AV1 untuk streaming.', 'High Clock CPU, Ray Tracing / DLSS, 144Hz Ready'),
('WL_3D_AI', 'Arsitektur, 3D Render & AI', 'Blender, AutoCAD, SketchUp, rendering 3D, simulasi, pemrograman berat & machine learning.', 'Banyak Core/Threads, CUDA Cores Tinggi, RAM 32-64GB+'),
('WL_OFFICE', 'Kantor, Kuliah & Multitasking', 'Aplikasi kasir, akuntansi, dokumen spreadsheet ratusan baris, multitasking browser stabil harian.', 'Hemat Daya, iGPU Cukup, Multitasking Stabil');

UPDATE beban_kerja SET min_vram=8,  min_ram=32, min_ssd=1000, kolom_skor='kreator' WHERE kode_workload='WL_CREATOR';
UPDATE beban_kerja SET min_vram=8,  min_ram=16, min_ssd=500,  kolom_skor='gaming'  WHERE kode_workload='WL_GAMING';
UPDATE beban_kerja SET min_vram=12, min_ram=32, min_ssd=1000, kolom_skor='kreator' WHERE kode_workload='WL_3D_AI';
UPDATE beban_kerja SET min_vram=0,  min_ram=16, min_ssd=500,  kolom_skor='kreator' WHERE kode_workload='WL_OFFICE';

-- Komponen data awal (HARGA CONTOH, sesuaikan dengan toko). Kategori yang sudah terisi dari API
-- otomatis menonaktifkan baris contoh ini saat sinkronisasi.
INSERT INTO komponen (kode_part, kategori, label_peran, brand, nama_part, spesifikasi_singkat, harga, socket, tipe_ram, watt_tdp,
                      skor_gaming, skor_kreator, kapasitas, form_factor, igpu, garansi, popularitas) VALUES
-- CPU
('CPU01', 'CPU', 'Otak Komputasi', 'Intel', 'Intel Core i5-14500 (14 Core / 20 Thread)', 'Socket LGA1700, Up to 5.0GHz, Intel UHD 770', 3850000, 'LGA1700', NULL, 154, 70, 76, 0, NULL, 1, '3 Tahun', 8),
('CPU02', 'CPU', 'Otak Komputasi', 'AMD', 'AMD Ryzen 5 5600X (6 Core / 12 Thread)', 'Socket AM4, Up to 4.6GHz, Efisiensi Tinggi', 2150000, 'AM4', NULL, 65, 62, 58, 0, NULL, 0, '3 Tahun', 7),
('CPU03', 'CPU', 'Otak Komputasi', 'AMD', 'AMD Ryzen 7 7700X (8 Core / 16 Thread)', 'Socket AM5, Up to 5.4GHz, Zen 4 Architecture', 4950000, 'AM5', NULL, 105, 82, 84, 0, NULL, 1, '3 Tahun', 9),
('CPU04', 'CPU', 'Otak Komputasi', 'Intel', 'Intel Core i3-12100 (4 Core / 8 Thread)', 'Socket LGA1700, hingga 4.3GHz, iGPU UHD 730, hemat daya', 1650000, 'LGA1700', NULL, 89, 40, 36, 0, NULL, 1, '3 Tahun', 7),
('CPU05', 'CPU', 'Otak Komputasi', 'AMD', 'AMD Ryzen 5 5500 (6 Core / 12 Thread)', 'Socket AM4, hingga 4.2GHz, tanpa iGPU, nilai terbaik entry-level', 1350000, 'AM4', NULL, 65, 52, 50, 0, NULL, 0, '3 Tahun', 8),
('CPU06', 'CPU', 'Otak Komputasi', 'AMD', 'AMD Ryzen 5 5600G (6 Core / 12 Thread)', 'Socket AM4, iGPU Radeon Vega 7, cocok kantor tanpa VGA', 1750000, 'AM4', NULL, 65, 50, 52, 0, NULL, 1, '3 Tahun', 7),
('CPU07', 'CPU', 'Otak Komputasi', 'Intel', 'Intel Core i5-14600K (14 Core / 20 Thread)', 'Socket LGA1700, hingga 5.3GHz, iGPU UHD 770, unlocked', 3850000, 'LGA1700', NULL, 181, 78, 82, 0, NULL, 1, '3 Tahun', 9),
('CPU08', 'CPU', 'Otak Komputasi', 'AMD', 'AMD Ryzen 5 7600X (6 Core / 12 Thread)', 'Socket AM5, hingga 5.3GHz, platform DDR5 jangka panjang', 3950000, 'AM5', NULL, 105, 74, 70, 0, NULL, 1, '3 Tahun', 10),
('CPU09', 'CPU', 'Otak Komputasi', 'AMD', 'AMD Ryzen 7 7800X3D (8 Core / 16 Thread)', 'Socket AM5, 3D V-Cache, CPU gaming tercepat di kelasnya', 7650000, 'AM5', NULL, 120, 95, 80, 0, NULL, 1, '3 Tahun', 9),
('CPU10', 'CPU', 'Otak Komputasi', 'Intel', 'Intel Core i7-14700K (20 Core / 28 Thread)', 'Socket LGA1700, hingga 5.6GHz, multi-core tinggi untuk render', 6250000, 'LGA1700', NULL, 253, 85, 92, 0, NULL, 1, '3 Tahun', 7),

-- Motherboard
('MOB01', 'Motherboard', 'Soket & Konektivitas', 'ASRock', 'ASRock B760M Pro RS WiFi DDR5', 'mATX, LGA1700, 4x DDR5, PCIe 4.0, 3x M.2 NVMe', 2350000, 'LGA1700', 'DDR5', 50, 65, 65, 0, 'mATX', 0, '3 Tahun', 8),
('MOB02', 'Motherboard', 'Soket & Konektivitas', 'MSI', 'MSI B550M PRO-VDH WIFI', 'mATX, Socket AM4, 4x DDR4, PCIe 4.0 M.2', 1750000, 'AM4', 'DDR4', 45, 55, 55, 0, 'mATX', 0, '3 Tahun', 6),
('MOB03', 'Motherboard', 'Soket & Konektivitas', 'Gigabyte', 'Gigabyte B650M AORUS ELITE AX', 'mATX, Socket AM5, DDR5, WiFi 6E, VRM Tangguh', 3450000, 'AM5', 'DDR5', 55, 75, 75, 0, 'mATX', 0, '3 Tahun', 7),
('MOB04', 'Motherboard', 'Soket & Konektivitas', 'Gigabyte', 'Gigabyte H610M S2H DDR4', 'mATX, LGA1700, 2x DDR4, M.2 NVMe, kantor/entry-level', 1150000, 'LGA1700', 'DDR4', 40, 40, 40, 0, 'mATX', 0, '3 Tahun', 7),
('MOB05', 'Motherboard', 'Soket & Konektivitas', 'ASRock', 'ASRock A520M-HDV', 'mATX, Socket AM4, 2x DDR4, entry-level', 900000, 'AM4', 'DDR4', 35, 35, 35, 0, 'mATX', 0, '3 Tahun', 6),
('MOB06', 'Motherboard', 'Soket & Konektivitas', 'MSI', 'MSI PRO B760M-E DDR4', 'mATX, LGA1700, 2x DDR4, PCIe 4.0, 2x M.2', 1850000, 'LGA1700', 'DDR4', 45, 55, 55, 0, 'mATX', 0, '3 Tahun', 7),
('MOB07', 'Motherboard', 'Soket & Konektivitas', 'ASRock', 'ASRock A620M-HDV/M.2', 'mATX, Socket AM5, 2x DDR5, jalur upgrade AM5 hemat', 1450000, 'AM5', 'DDR5', 45, 50, 50, 0, 'mATX', 0, '3 Tahun', 6),
('MOB08', 'Motherboard', 'Soket & Konektivitas', 'ASUS', 'ASUS TUF Gaming Z790-PLUS WIFI DDR5', 'ATX, LGA1700, 4x DDR5, VRM kuat untuk CPU K-series, WiFi 6E', 4650000, 'LGA1700', 'DDR5', 60, 85, 85, 0, 'ATX', 0, '3 Tahun', 5),

-- GPU
('GPU01', 'GPU', 'Akselerasi Visual & AI', 'NVIDIA', 'ZOTAC Gaming RTX 4060 8GB GDDR6', 'Twin Edge OC, DLSS 3, NVENC Gen 8, Ray Tracing', 4850000, NULL, NULL, 115, 60, 62, 8, NULL, 0, 'Resmi 3 Tahun', 12),
('GPU02', 'GPU', 'Akselerasi Visual & AI', 'NVIDIA', 'GeForce RTX 3060 12GB GDDR6 (VRAM Lega)', '12GB VRAM untuk aset tekstur & video 4K, CUDA Cores', 4450000, NULL, NULL, 170, 52, 60, 12, NULL, 0, 'Resmi 3 Tahun', 9),
('GPU03', 'GPU', 'Akselerasi Visual & AI', 'NVIDIA', 'GeForce RTX 4070 Super 12GB GDDR6X', 'Performa Render 3D & AI Ekstrem, Dual AV1 Encoder', 9850000, NULL, NULL, 220, 80, 85, 12, NULL, 0, 'Resmi 3 Tahun', 8),
('GPU04', 'GPU', 'Akselerasi Visual & AI', 'AMD', 'Sapphire Pulse Radeon RX 6600 8GB GDDR6', 'Hemat daya, cocok gaming 1080p', 2650000, NULL, NULL, 132, 48, 32, 8, NULL, 0, 'Resmi 2 Tahun', 8),
('GPU05', 'GPU', 'Akselerasi Visual & AI', 'AMD', 'Sapphire Pulse Radeon RX 7600 8GB GDDR6', 'RDNA 3, AV1 encoder, gaming 1080p tinggi', 3450000, NULL, NULL, 165, 58, 38, 8, NULL, 0, 'Resmi 2 Tahun', 8),
('GPU06', 'GPU', 'Akselerasi Visual & AI', 'NVIDIA', 'ASUS Dual GeForce RTX 4060 Ti 16GB GDDR6', 'VRAM 16GB untuk render, AI, dan video 4K', 7450000, NULL, NULL, 165, 68, 74, 16, NULL, 0, 'Resmi 3 Tahun', 6),
('GPU07', 'GPU', 'Akselerasi Visual & AI', 'AMD', 'Sapphire Nitro+ Radeon RX 7800 XT 16GB', 'VRAM 16GB, gaming 1440p tinggi', 8100000, NULL, NULL, 263, 86, 62, 16, NULL, 0, 'Resmi 2 Tahun', 7),
('GPU08', 'GPU', 'Akselerasi Visual & AI', 'NVIDIA', 'MSI GeForce RTX 4070 Ti SUPER 16GB GDDR6X', 'Render 3D & AI kelas atas, gaming 4K', 14750000, NULL, NULL, 285, 90, 95, 16, NULL, 0, 'Resmi 3 Tahun', 5),
('GPU09', 'GPU', 'Akselerasi Visual & AI', 'NVIDIA', 'ZOTAC GeForce RTX 3050 6GB', 'Entry-level NVIDIA, tanpa konektor daya tambahan', 2650000, NULL, NULL, 70, 38, 40, 6, NULL, 0, 'Resmi 3 Tahun', 6),

-- RAM
('RAM01', 'RAM', 'Memori Multitasking', 'Kingston', 'Kingston FURY Beast 32GB (2x16GB) DDR5 6000MHz', 'Dual Channel Kit, Intel XMP 3.0 & AMD EXPO, CL36', 1850000, NULL, 'DDR5', 15, 80, 80, 32, NULL, 0, 'Lifetime', 11),
('RAM02', 'RAM', 'Memori Multitasking', 'Corsair', 'Corsair Vengeance LPX 32GB (2x16GB) DDR4 3600MHz', 'Dual Channel DDR4, Low Profile Heatspreader', 1150000, NULL, 'DDR4', 10, 60, 60, 32, NULL, 0, 'Lifetime', 7),
('RAM03', 'RAM', 'Memori Multitasking', 'Kingston', 'Kingston FURY Beast 16GB (2x8GB) DDR4 3200MHz', 'Dual channel, plug & play', 520000, NULL, 'DDR4', 8, 40, 38, 16, NULL, 0, 'Lifetime', 9),
('RAM04', 'RAM', 'Memori Multitasking', 'Kingston', 'Kingston FURY Beast 16GB (2x8GB) DDR5 5600MHz', 'Dual channel DDR5, XMP 3.0', 850000, NULL, 'DDR5', 10, 55, 52, 16, NULL, 0, 'Lifetime', 8),
('RAM05', 'RAM', 'Memori Multitasking', 'Corsair', 'Corsair Vengeance 64GB (2x32GB) DDR5 6000MHz CL30', 'Kapasitas besar untuk 3D, simulasi, dan AI', 3650000, NULL, 'DDR5', 20, 82, 95, 64, NULL, 0, 'Lifetime', 5),

-- Storage
('SSD01', 'Storage', 'Penyimpanan Cepat', 'Kingston', 'Kingston KC3000 1TB NVMe PCIe 4.0', 'Read Speed up to 7000MB/s, Write 6000MB/s, Graphene Heatsink', 1350000, NULL, NULL, 10, 85, 85, 1000, NULL, 0, '5 Tahun', 7),
('SSD02', 'Storage', 'Penyimpanan Cepat', 'Kingston', 'Kingston NV2 500GB NVMe PCIe 4.0', 'Baca hingga 3500MB/s, hemat untuk OS & aplikasi', 520000, NULL, NULL, 8, 45, 45, 500, NULL, 0, '3 Tahun', 8),
('SSD03', 'Storage', 'Penyimpanan Cepat', 'Kingston', 'Kingston NV2 1TB NVMe PCIe 4.0', 'Baca hingga 3500MB/s, kapasitas lega', 850000, NULL, NULL, 8, 60, 60, 1000, NULL, 0, '3 Tahun', 9),
('SSD04', 'Storage', 'Penyimpanan Cepat', 'Samsung', 'Samsung 990 PRO 2TB NVMe PCIe 4.0', 'Baca hingga 7450MB/s, untuk proyek video & aset besar', 3150000, NULL, NULL, 10, 95, 95, 2000, NULL, 0, '5 Tahun', 5),

-- PSU
('PSU01', 'PSU', 'Suplai Daya Stabil', 'Corsair', 'Corsair CX650 650W 80+ Bronze Certified', 'Flat Black Cables, Proteksi OVP/OPP/SCP Lengkap, Garansi 5 Tahun', 1050000, NULL, NULL, 650, 50, 50, 0, NULL, 0, '3 Tahun', 6),
('PSU02', 'PSU', 'Suplai Daya Stabil', 'MSI', 'MSI MAG A750GL PCIE5 750W 80+ Gold Modular', 'Full Modular, ATX 3.0 Ready, 16-pin PCIe 5.0 Cable', 1650000, NULL, NULL, 750, 80, 80, 0, NULL, 0, '5 Tahun', 6),
('PSU06', 'PSU', 'Suplai Daya Stabil', 'Corsair', 'Corsair CV450 450W 80+ Bronze', 'Proteksi dasar, cukup untuk PC kantor & entry-level gaming', 620000, NULL, NULL, 450, 45, 45, 0, NULL, 0, '3 Tahun', 6),
('PSU03', 'PSU', 'Suplai Daya Stabil', 'Corsair', 'Corsair CX550 550W 80+ Bronze', 'Proteksi OVP/OPP/SCP, kabel non-modular', 820000, NULL, NULL, 550, 48, 48, 0, NULL, 0, '3 Tahun', 6),
('PSU04', 'PSU', 'Suplai Daya Stabil', 'Corsair', 'Corsair RM850e 850W 80+ Gold Modular ATX 3.0', 'Full modular, 12VHPWR siap untuk GPU kelas atas', 1950000, NULL, NULL, 850, 88, 88, 0, NULL, 0, '7 Tahun', 5),
('PSU05', 'PSU', 'Suplai Daya Stabil', 'Corsair', 'Corsair RM1000e 1000W 80+ Gold Modular ATX 3.0', 'Headroom besar untuk CPU & GPU flagship', 2450000, NULL, NULL, 1000, 90, 90, 0, NULL, 0, '7 Tahun', 3),

-- Cooler
('CLR01', 'Cooler', 'Pendingin Prosesor', 'Thermalright', 'Thermalright Assassin Spirit 120 V2', '4x Heatpipes, 120mm PWM Quiet Fan, Suhu Terjaga < 70C', 320000, NULL, NULL, 5, 55, 55, 160, NULL, 0, '2 Tahun', 5),
('CLR02', 'Cooler', 'Pendingin Prosesor', 'Deepcool', 'Deepcool AK400', 'Single tower, 4 heatpipe, kipas 120mm', 420000, NULL, NULL, 5, 62, 62, 220, NULL, 0, '2 Tahun', 8),
('CLR03', 'Cooler', 'Pendingin Prosesor', 'Deepcool', 'Deepcool LE520 AIO 240mm', 'Liquid cooler 240mm ARGB', 1150000, NULL, NULL, 12, 80, 80, 280, NULL, 0, '3 Tahun', 6),
('CLR04', 'Cooler', 'Pendingin Prosesor', 'Arctic', 'Arctic Liquid Freezer III 360 ARGB', 'Liquid cooler 360mm, suhu rendah untuk CPU flagship', 2150000, NULL, NULL, 15, 95, 95, 380, NULL, 0, '6 Tahun', 4),

-- Casing
('CAS01', 'Casing', 'Sirkulasi Udara', 'Montech', 'Montech Air 100 ARGB Mesh (4x ARGB Fan)', 'High Airflow Mesh Front Panel, Tempered Glass Side Panel', 850000, NULL, NULL, 20, 60, 60, 0, 'mATX', 0, '1 Tahun', 4),
('CAS02', 'Casing', 'Sirkulasi Udara', 'Lian Li', 'Lian Li Lancool 216 Mesh ATX', 'Airflow tinggi, muat motherboard ATX, 2 kipas 160mm', 1750000, NULL, NULL, 20, 85, 85, 0, 'ATX', 0, '1 Tahun', 6),
('CAS03', 'Casing', 'Sirkulasi Udara', 'Standar', 'Casing Office mATX Standar', 'Micro-ATX, ringkas, untuk kantor/kuliah', 450000, NULL, NULL, 10, 35, 35, 0, 'mATX', 0, '1 Tahun', 5);

-- Aturan pakar (rule base)
INSERT INTO aturan_rakitan (
    kode_aturan, id_workload, nama_paket, judul_kombinasi, rentang_budget, prioritas, preferensi_brand, rekomendasi_psu_watt,
    alasan_pakar_1, alasan_pakar_2, alasan_pakar_3
) VALUES
-- Rule 1: Paket Utama di Halaman Hasil (10 - 18 Juta)
('RULE_01', (SELECT id_workload FROM beban_kerja WHERE kode_workload = 'WL_CREATOR'), 'Creator Studio Pro', 'Intel Core i5-14500 + RTX 4060 8GB + 32GB DDR5', '10 - 18 Juta', 'Performa Maksimal', 'Bebas', 650,
 'CPU Intel i5-14500 (14 Core/20 Thread) sangat optimal untuk timeline scrub Premiere Pro dengan fitur Intel QuickSync tanpa drop frame.',
 'GPU RTX 4060 8GB NVIDIA Gen-4 dilengkapi akselerasi hardware NVENC/AV1 berkecepatan tinggi serta dukungan AI CUDA pada Adobe Creative Cloud.',
 'RAM 32GB DDR5 6000MHz Dual Channel memberikan bandwidth melimpah untuk buka aplikasi desain grafis berat dan preview rendering mulus.'),

-- Rule 2: Paket Alternatif Lebih Hemat (10 - 18 Juta / ~13 Jutaan)
('RULE_02', (SELECT id_workload FROM beban_kerja WHERE kode_workload = 'WL_CREATOR'), 'Creator Starter AMD', 'AMD Ryzen 5 5600X + RTX 3060 12GB + 32GB DDR4', '10 - 18 Juta', 'Budget Saver', 'Bebas', 550,
 'Kombinasi Ryzen 5 5600X dan RAM 32GB DDR4 memberikan rasio harga-per-performa terbaik untuk editing video 1080p hingga 4K ringan.',
 'Kapasitas VRAM 12GB pada RTX 3060 sangat membantu menampung aset grafik beresolusi tinggi tanpa kehabisan memori grafis.',
 'Sangat efisien daya dan mudah di-upgrade tanpa perlu mengganti sistem pendingin kelas berat.'),

-- Rule 3: Paket Alternatif Performa Tinggi (18 - 28 Juta / ~24 Jutaan)
('RULE_03', (SELECT id_workload FROM beban_kerja WHERE kode_workload = 'WL_CREATOR'), 'Creator Ultra X', 'AMD Ryzen 7 7700X + RTX 4070 Super 12GB + 32GB DDR5', '18 - 28 Juta', 'Siap Upgrade', 'Bebas', 750,
 'Platform Socket AM5 menjamin jalur upgrade prosesor generasi mendatang tanpa perlu ganti motherboard.',
 'RTX 4070 Super 12GB memangkas waktu rendering 3D Blender dan ekspor video 4K After Effects hingga 45% lebih cepat.',
 'Didukung PSU 750W 80+ Gold Full Modular untuk kestabilan arus listrik pada beban kerja studio profesional.');

-- Relasi komponen ke aturan pakar
-- Isi 8 Komponen untuk RULE_01 (Creator Studio Pro)
INSERT INTO detail_aturan_komponen (id_aturan, id_part)
SELECT a.id_aturan, k.id_part
FROM aturan_rakitan AS a
CROSS JOIN komponen AS k
WHERE a.kode_aturan = 'RULE_01'
    AND k.kode_part IN ('CPU01', 'MOB01', 'GPU01', 'RAM01', 'SSD01', 'PSU01', 'CLR01', 'CAS01');

-- Isi 8 Komponen untuk RULE_02 (Creator Starter AMD)
INSERT INTO detail_aturan_komponen (id_aturan, id_part)
SELECT a.id_aturan, k.id_part
FROM aturan_rakitan AS a
CROSS JOIN komponen AS k
WHERE a.kode_aturan = 'RULE_02'
    AND k.kode_part IN ('CPU02', 'MOB02', 'GPU02', 'RAM02', 'SSD01', 'PSU01', 'CLR01', 'CAS01');

-- Isi 8 Komponen untuk RULE_03 (Creator Ultra X)
INSERT INTO detail_aturan_komponen (id_aturan, id_part)
SELECT a.id_aturan, k.id_part
FROM aturan_rakitan AS a
CROSS JOIN komponen AS k
WHERE a.kode_aturan = 'RULE_03'
    AND k.kode_part IN ('CPU03', 'MOB03', 'GPU03', 'RAM01', 'SSD01', 'PSU02', 'CLR01', 'CAS01');

-- Aturan alokasi budget
INSERT INTO aturan_alokasi (kode_workload, kategori, persen) VALUES
('WL_CREATOR','CPU',22),('WL_CREATOR','Motherboard',12),('WL_CREATOR','GPU',28),('WL_CREATOR','RAM',10),
('WL_CREATOR','Storage',9),('WL_CREATOR','PSU',8),('WL_CREATOR','Cooler',4),('WL_CREATOR','Casing',7),
('WL_GAMING','CPU',17),('WL_GAMING','Motherboard',11),('WL_GAMING','GPU',36),('WL_GAMING','RAM',7),
('WL_GAMING','Storage',8),('WL_GAMING','PSU',8),('WL_GAMING','Cooler',4),('WL_GAMING','Casing',9),
('WL_3D_AI','CPU',26),('WL_3D_AI','Motherboard',12),('WL_3D_AI','GPU',26),('WL_3D_AI','RAM',12),
('WL_3D_AI','Storage',8),('WL_3D_AI','PSU',8),('WL_3D_AI','Cooler',4),('WL_3D_AI','Casing',4),
('WL_OFFICE','CPU',30),('WL_OFFICE','Motherboard',16),('WL_OFFICE','GPU',0),('WL_OFFICE','RAM',14),
('WL_OFFICE','Storage',14),('WL_OFFICE','PSU',10),('WL_OFFICE','Cooler',6),('WL_OFFICE','Casing',10);

-- Pengali prioritas
INSERT INTO aturan_prioritas (prioritas, kategori, pengali) VALUES
('Performa Maksimal','CPU',1.15),('Performa Maksimal','GPU',1.15),('Performa Maksimal','Casing',0.80),('Performa Maksimal','Cooler',0.80),
('Siap Upgrade','Motherboard',1.40),('Siap Upgrade','PSU',1.50),('Siap Upgrade','CPU',0.95),
('Efisiensi Daya','Cooler',1.80),('Efisiensi Daya','PSU',1.30),('Efisiensi Daya','Casing',1.20),('Efisiensi Daya','GPU',0.90),
('Budget Saver','Casing',0.60),('Budget Saver','Cooler',0.70),('Budget Saver','Motherboard',0.90);
