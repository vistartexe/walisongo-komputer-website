# Walisongo Komputer v2 — Sistem Pakar Rekomendasi Spesifikasi Komputer

## 1. Cara menjalankan (XAMPP / Laragon)
1. Import **satu file** `db/walisongo-komputer.sql` lewat phpMyAdmin (sudah berisi struktur + data awal; aman diimpor ulang karena tabel lama dihapus dulu). Untuk **hosting** (mis. InfinityFree) gunakan `db/hosting-walisongo-komputer.sql` — sama persis tetapi tanpa `CREATE DATABASE`/`USE`.
2. Sesuaikan `config/database.php` bila perlu (host, user, password).
3. **Ambil data komponen dari API** (terminal di folder proyek, butuh internet):
   `php db/sync_parts.php`
   - Sumber: PC Part Dataset (JSON terbuka, lewat jsDelivr, tanpa API key) — diatur di `config/parts_api.php` (URL, kurs USD→IDR `usd_idr`, pembulatan harga).
   - Hasil unduhan disimpan di `dataset/api_cache/`; bila internet mati, `php db/sync_parts.php --offline` memakai cache itu.
   - Opsi lain: `--only=CPU,GPU`. Jalankan ulang kapan saja (atau jadwalkan) untuk memperbarui data.
   - Ringkasan per kategori ditampilkan di akhir: jumlah rekaman API, tersimpan, ber-harga, dan dipakai mesin pakar. Bila ada kategori 0, cek pesan `gagal:` / `format tidak dikenali:` di atasnya.
4. Buka lewat server PHP (mis. `http://localhost/walisongo-komputer-website/`). Jangan buka file HTML langsung (file://).

## 2. Arsitektur sistem pakar
| Komponen sistem pakar | Implementasi |
|---|---|
| **Basis pengetahuan** | Tabel `beban_kerja` (syarat min. VRAM/RAM/SSD), `aturan_alokasi` (% budget per kategori), `aturan_prioritas` (pengali bobot), `komponen` (fakta: harga, skor, socket, tipe RAM, watt, kapasitas), `aturan_rakitan` (paket pakar toko) |
| **Mesin inferensi** | `lib/ExpertSystem.php` — forward chaining: fakta pengguna → bobot kategori (R1–R4) → pilih part berurutan CPU→Motherboard→GPU→RAM→Storage→Cooler→Casing→PSU, tiap pilihan memicu aturan kompatibilitas → verifikasi → koreksi bila melebihi budget |
| **Antarmuka** | `recommendation/recommendation.html` + `recommendation/recommendation-2..6.html` (kuesioner 6 halaman dengan progress bar), `result.html`, `catalog.html`, `db-comps/database.html` + `db-comps/database-<kategori>.html` |
| **Penjelasan (explanation)** | Alasan per part, daftar cek kompatibilitas, dan "jejak penalaran" di halaman hasil |

Aturan kompatibilitas: socket CPU–motherboard, tipe RAM (DDR4/DDR5), form factor motherboard–casing, kapasitas cooler ≥ TDP CPU, PSU ≥ 1,25× beban (aman ≥ 1,4×), peringatan bottleneck CPU–GPU, dan iGPU bila tanpa VGA.

## 3. Fitur baru / revisi
- **Koneksi database** (PDO) + endpoint di `api/`: `recommend`, `result`, `validate`, `parts`, `meta`, `featured`.
- **Form rekomendasi hidup**: ringkasan pilihan real-time, tombol "Pilih Semua", **input budget spesifik** (mengganti rentang), validasi.
- **Halaman hasil dinamis**: rekomendasi utama + 2 alternatif (Hemat & Performa Tinggi) yang bisa "Jadikan Utama", **tukar komponen per satuan** dengan validasi kompatibilitas ulang di server, paket pakar toko dari `aturan_rakitan`, pesan via WhatsApp, cetak/simpan PDF.
- **Riwayat & tautan berbagi**: setiap hasil disimpan dengan kode 8 karakter (`result.html?k=KODE`).
- **Katalog dari database** (sebelumnya array statis) — 49 komponen siap pakai.
- Perbaikan kecil: path favicon relatif, harga coret/diskon palsu dihapus (tidak ada data diskon), link `Konsultasi WhatsApp` di form kini berfungsi.

## 4. Hal yang perlu Anda ketahui
- **Harga & skor komponen adalah data contoh.** Sesuaikan harga di tabel `komponen` dengan harga toko. Kolom `skor_gaming` / `skor_kreator` (0–100) adalah penilaian relatif buatan peneliti — sebaiknya dijustifikasi dengan benchmark (mis. PassMark/Blender Open Data) di laporan.
- **Belum diuji dengan PHP/MySQL sungguhan** (lingkungan pembuatan tidak memiliki keduanya). Mohon uji alur penuh di komputer Anda; jika ada error, lihat log Apache (`error.log`).
- Budget sangat kecil (mis. gaming < Rp 5 juta untuk 8 part) tidak mungkin dipenuhi; sistem tetap menampilkan konfigurasi minimum dengan penanda "melebihi budget".
- Bila hanya memilih sebagian komponen (mode upgrade), sistem tidak mengetahui part lama Anda sehingga tidak bisa memeriksa kompatibilitas dengannya.
- Belum ada panel admin untuk CRUD komponen — saat ini ubah data lewat phpMyAdmin. Ini kandidat pengembangan berikutnya.


## 5. Perubahan v3: data dari API
- **Sumber data**: tabel `komponen` kini diisi dari API lewat `db/sync_parts.php` (`lib/PartsSync.php` + `lib/PartsNormalizer.php`). Data contoh lama otomatis dinonaktifkan per kategori setelah sinkronisasi berhasil.
- **Yang diturunkan oleh normalizer** (tidak ada di API): socket CPU (dari nama model), tipe RAM motherboard (dari nama/socket), TDP & skor GPU (tabel chipset di `PartsNormalizer::GPU`), kapasitas pendingin cooler, skor 0–100 tiap komponen. Bila tidak bisa dipastikan, baris tetap tampil di Database tetapi tidak dipakai mesin pakar (`utama = 0`). Mesin hanya memakai varian termurah per model.
- **Harga**: USD × kurs `usd_idr` × `price_factor`, dibulatkan. Harga di dataset bersifat acuan, bukan harga toko; atur kurs/faktor di `config/parts_api.php`.
- **Gambar**: seluruh komponen memakai **ilustrasi per kategori** (`assets/parts/*.svg`); foto produk dari API tidak dipakai.
- **Endpoint baru**: `api/meta.php` (kategori, jumlah, harga mulai), `api/parts.php` (pencarian + filter + paginasi + facet), `api/featured.php` (beranda). Halaman GPU lama digantikan `db-comps/database-gpu.html`.
- **Navigasi**: Beranda · Rekomendasi · Katalog · Database (dropdown 8 kategori) · Kontak.
- **Tema**: `css/theme.css` (dimuat setelah `css/style.css`).

## 6. Perubahan v4: fokus sistem pakar (rekomendasi saja)
- **Ruang lingkup**: situs hanya memberi rekomendasi spesifikasi; tidak ada layanan perakitan atau penjualan unit. Teks halaman beranda, hasil, katalog, dan kontak disesuaikan.
- **Struktur folder**: CSS di `css/` (`style.css`, `theme.css`), seluruh JavaScript di `js/` (termasuk `script.js` dan `shortlist.js`).
- **Kode rekomendasi**: halaman hasil menyalin *kode* (bukan tautan); halaman Rekomendasi (langkah 1) punya form untuk membuka hasil dari kode (`result.html?k=KODE`).
- **Navbar "Rekomendasi"** membuka `recommendation.html?reset=1` yang mereset kuesioner; tombol "Ingin Ubah Komponen / Budget" di halaman hasil mempertahankan jawaban.
- **Katalog**: tombol "Tambah ke Daftar" + tombol melayang "Daftar Pilihan" (pop-up daftar komponen, total estimasi, dan tombol konsultasi ke admin via WhatsApp). Daftar disimpan di `localStorage` peramban.
- Dataset GPU lama (`dataset/gpu_specs_*.csv`) dihapus karena tidak dipakai; cache API tetap di `dataset/api_cache/`.

## 7. Perubahan v5: perapian
- **Struktur folder**: halaman Database kini di `db-comps/` (`database.html`, `database-<kategori>.html`) dan kuesioner di `recommendation/` (`recommendation.html`, `recommendation-2..6.html`). `index`, `catalog`, `contact`, `result` tetap di akar. Path CSS/JS/gambar/API dihitung relatif; JavaScript memakai `WS.url()` (di `js/common.js`) sehingga tetap benar di subfolder maupun hosting.
- **SQL disatukan**: `db/walisongo-komputer.sql` (lokal) dan `db/hosting-walisongo-komputer.sql` (hosting). File `upgrade_v2.sql` dan `upgrade_v3_api.sql` dihapus.
- **Dihapus karena tidak dipakai**: fitur umpan balik (`api/feedback.php`, tabel `feedback_rekomendasi`), tabel `gpu_dataset`, kolom `dataset_nama`, `image_url`, `grup`, `db/uji_simulasi_engine.py`, `assets/favicon.png`. Tombol "Salin Kode Rekomendasi" di bagian bawah `result.html` kini benar-benar menyalin kode.
- Logo navbar diperbesar (62px → 72px) dan kata "Semarang" dihapus dari footer.
- **Hosting tanpa terminal**: `db/sync_web.php` menjalankan sinkronisasi (dari cache `dataset/api_cache/`) lewat browser; ganti `$KUNCI`, panggil per kategori (`?key=...&only=CPU`), lalu **hapus file ini dari hosting**.
