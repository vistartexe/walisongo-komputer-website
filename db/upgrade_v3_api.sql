-- =====================================================================
-- UPGRADE v3 - Data komponen dari API (PC Part Dataset)
-- Jalankan SETELAH walisongo-komputer.sql dan upgrade_v2.sql.
-- Setelah itu isi data: php db/sync_parts.php
-- =====================================================================
USE db_walisongo_pc;

ALTER TABLE komponen
  MODIFY kode_part VARCHAR(24) NOT NULL,
  MODIFY nama_part VARCHAR(200) NOT NULL,
  MODIFY spesifikasi_singkat VARCHAR(300) NULL,
  MODIFY brand VARCHAR(40) NOT NULL,
  MODIFY form_factor VARCHAR(10) NULL,
  ADD COLUMN sumber    VARCHAR(10) NOT NULL DEFAULT 'contoh' COMMENT 'contoh | api',
  ADD COLUMN produsen  VARCHAR(40) NULL COMMENT 'Pabrikan/merek papan (mis. ASUS, MSI)',
  ADD COLUMN varian    VARCHAR(40) NULL COMMENT 'Sub-tipe: NVMe/SATA/HDD, 80+ Gold, AIO/Air, tipe casing',
  ADD COLUMN spek_json TEXT NULL COMMENT 'Seluruh spesifikasi terstruktur dari API',
  ADD COLUMN image_url VARCHAR(300) NULL COMMENT 'URL gambar produk bila API menyediakan',
  ADD COLUMN utama     TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = varian termurah per model, dipakai mesin inferensi',
  ADD COLUMN grup      VARCHAR(120) NULL,
  ADD KEY idx_kat (kategori, harga),
  ADD KEY idx_sumber (sumber);
