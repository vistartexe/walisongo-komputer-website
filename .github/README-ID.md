🌐 **Bahasa:**

[English](README.md) | Bahasa Indonesia

# Walisongo Komputer - Sistem Pakar Rekomendasi Rakitan PC

**Walisongo Komputer adalah aplikasi web PHP dan MySQL/MariaDB yang merekomendasikan spesifikasi PC kompatibel menggunakan sistem pakar forward chaining, validasi kompatibilitas hardware otomatis, katalog 8 kategori yang dapat dicari dari dataset terbuka PC Part Dataset (`docyx/pc-part-dataset`), dan kode rekomendasi 8 karakter yang dapat dibagikan.**

---

## Daftar Isi

- [Ringkasan & Fitur Utama](#ringkasan--fitur-utama)
- [Teknologi yang Digunakan](#teknologi-yang-digunakan)
- [Struktur Proyek](#struktur-proyek)
- [Persyaratan](#persyaratan)
- [Menjalankan Secara Lokal](#menjalankan-secara-lokal)
- [Variabel Lingkungan & Konfigurasi](#variabel-lingkungan--konfigurasi)
- [Pengaturan Database & Sinkronisasi API](#pengaturan-database--sinkronisasi-api)
- [Aturan Sistem Pakar & Normalisasi Data](#aturan-sistem-pakar--normalisasi-data)
- [Endpoint API](#endpoint-api)
- [Deployment & Sinkronisasi Hosting](#deployment--sinkronisasi-hosting)
- [Catatan Keamanan](#catatan-keamanan)

---

## Ringkasan & Fitur Utama

- **Sistem Pakar Forward Chaining (`lib/ExpertSystem.php`):** Memuat fakta dan aturan dari MySQL/MariaDB (`beban_kerja`, `aturan_alokasi`, `aturan_prioritas`, `komponen`, `aturan_rakitan`, `detail_aturan_komponen`). Menerapkan aturan R1–R4, memilih komponen secara berurutan (`CPU → Motherboard → GPU → RAM → Storage → Cooler → Casing → PSU`), memeriksa kompatibilitas, dan menjalankan hingga 25 iterasi koreksi penurunan komponen bila total harga melebihi budget target.
- **Validasi Kompatibilitas & Bottleneck:** Memeriksa kecocokan socket CPU–motherboard, tipe RAM DDR4/DDR5, form factor motherboard–casing (`ITX < mATX < ATX < EATX`), kapasitas pendingin cooler ≥ TDP CPU, headroom PSU (`< 1,25×` error, `< 1,4×` peringatan, `≥ 1,4×` aman), peringatan bottleneck CPU–GPU (rasio skor `> 1,45` atau `< 0,55`), serta keberadaan iGPU bila tidak memilih GPU diskrit.
- **Kuesioner Rekomendasi 6 Langkah (`recommendation/`):** Form multi-halaman (`recommendation.html` + `recommendation-2..6.html`) dengan penyimpanan state di `sessionStorage` (cadangan `window.name`), dilengkapi progress bar langsung, penjaga urutan langkah, tombol Pilih Semua/Kosongkan, input budget spesifik (`Rp 500.000`–`Rp 500.000.000`), estimasi biaya minimum dari API, reset lewat `?reset=1`, dan form pencarian kode rekomendasi tersimpan.
- **Halaman Hasil Dinamis, Alternatif & Tukar Part (`result.html`):** Menampilkan rakitan utama beserta dua alternatif otomatis (**Alternatif Hemat** pada `0,75×` budget dan **Alternatif Performa Tinggi** pada `1,35×` budget) yang dapat dijadikan utama, hingga 3 opsi tukar komponen kompatibel terdekat harganya yang divalidasi ulang di server lewat `api/validate.php`, alasan per komponen, jejak penalaran lengkap, tombol konsultasi WhatsApp, serta cetak/simpan PDF lewat `@media print`.
- **Kode Rekomendasi 8 Karakter:** Setiap panggilan `POST api/recommend.php` menyimpan JSON input dan hasil ke tabel `riwayat_rekomendasi` dengan token alfanumerik huruf besar (`ABCDEFGHJKLMNPQRSTUVWXYZ23456789`, tanpa karakter ambigu) yang dapat dibuka ulang melalui `result.html?k=KODE` dan `GET api/result.php?k=KODE`. Tombol salin menyalin *kode* saja (bukan tautan penuh).
- **Katalog Ber-harga, Database Komponen & Daftar Pilihan:** Menyediakan 8 kategori (`CPU`, `GPU`, `Motherboard`, `RAM`, `Storage`, `PSU`, `Cooler`, `Casing`) di `catalog.html` (khusus komponen ber-harga, `per=24`, plus Daftar Pilihan `localStorage` `ws_shortlist_v1` lengkap dengan total estimasi dan ekspor WhatsApp) serta `db-comps/database-*.html` (menyertakan item tanpa harga lewat `view=db`, `per=25`, kolom dapat diurutkan).
- **Sinkronisasi PC Part Dataset & Cache Offline (`db/sync_parts.php`):** Mengambil JSON dari `docyx/pc-part-dataset` (CDN jsDelivr dengan cadangan GitHub Raw) menggunakan cURL atau `file_get_contents`, mengonversi harga USD ke IDR beserta pembulatan (`config/parts_api.php`), menormalkan spesifikasi lewat `lib/PartsNormalizer.php`, dan menyimpan salinan lokal di `dataset/api_cache/` (**45.951** rekaman total, **10.349** ber-harga pada cache bawaan).
- **Fokus Rekomendasi Saja & Kontak Sisi Klien:** Berfokus penuh pada panduan spesifikasi tanpa keranjang belanja, jasa perakitan, checkout, atau panel admin CRUD. Seluruh gambar komponen memakai ilustrasi SVG per kategori (`assets/parts/*.svg`), dan formulir masukan di `contact.html` memvalidasi nomor WhatsApp Indonesia di browser sebelum membuka WhatsApp secara langsung.

---

## Teknologi yang Digunakan

| Lapisan | Teknologi |
| :--- | :--- |
| Runtime Backend | PHP 7.1+ (memakai `: void`, tipe balik nullable `?array`/`?string`, `random_int`, `hash_equals`, operator `<=>`) |
| Ekstensi PHP | `pdo`, `pdo_mysql`, `json`, `mbstring` (`mb_substr`); `curl` *(opsional — cadangan `file_get_contents`)* |
| Database | MySQL / MariaDB (`InnoDB`, `utf8mb4`), diakses via PHP PDO dengan prepared statements asli (`ATTR_EMULATE_PREPARES => false`) |
| Konfigurasi Web Server | Apache `.htaccess` (`mod_headers`: `Cache-Control: no-cache, max-age=0, must-revalidate` untuk `.html`, `.css`, `.js`, `.mjs`, `.json`, `.php`) |
| Frontend | HTML5 statis (`lang="id"`), CSS3 (`css/style.css` + `css/theme.css` tema "Emerald Tech" dengan `@media print`), Vanilla JS (helper path relatif `WS.url()`) |
| Tipografi & Aset | Google Fonts (`Plus Jakarta Sans` bobot 400–800), SVG kategori (`assets/parts/*.svg`), `assets/rekomendasi.svg`, logo/latar PNG, favicon ICO |
| Penyimpanan Klien | `sessionStorage` (`ws_rec_v1`, cadangan `window.name`) untuk state wizard; `localStorage` (`ws_shortlist_v1`) untuk Daftar Pilihan katalog |
| Sumber Data Eksternal | JSON terbuka `docyx/pc-part-dataset` via CDN jsDelivr / GitHub Raw, disimpan di `dataset/api_cache/` |
| Hosting / Sinkronisasi | XAMPP/Laragon lokal (sinkronisasi CLI via `db/sync_parts.php`) atau shared hosting PHP seperti InfinityFree (sinkronisasi browser via `db/sync_web.php`) |

---

## Struktur Proyek

```text
walisongo-komputer-website-main/
├── .htaccess                              # Header cache-control Apache untuk pengembangan (HTML/CSS/JS/JSON/PHP)
├── README.md                              # Dokumentasi utama berbahasa Inggris
├── README-ID.md                           # Dokumentasi pendamping berbahasa Indonesia
├── index.html                             # Beranda (hero, statistik & komponen unggulan per kategori)
├── catalog.html                           # Katalog komponen ber-harga dengan filter & modal Daftar Pilihan
├── contact.html                           # Tentang sistem, FAQ & formulir masukan WhatsApp
├── result.html                            # Hasil rekomendasi, alternatif, tukar part, jejak & cetak PDF
├── api/
│   ├── _bootstrap.php                     # Bootstrap DB, helper JSON, validasi method HTTP & handler error
│   ├── featured.php                       # GET 3 komponen unggulan ber-harga (min Rp 100.000) skor tertinggi
│   ├── meta.php                           # GET metadata kategori, kolom, filter, jumlah & harga mulai
│   ├── parts.php                          # GET pencarian, filter multi-facet, urutan & paginasi
│   ├── recommend.php                      # POST jalankan sistem pakar & simpan kode rekomendasi 8 karakter
│   ├── result.php                         # GET JSON rekomendasi tersimpan lewat kode 8 karakter (?k=KODE)
│   └── validate.php                       # POST validasi ulang kode komponen hasil tukar part di server
├── assets/
│   ├── background.png                     # Gambar latar hero (~8,6 MB)
│   ├── favicon.ico                        # Ikon tab browser
│   ├── logo.png                           # Logo merek pada navbar di seluruh 19 halaman HTML
│   ├── rekomendasi.svg                    # Ilustrasi halaman rekomendasi
│   └── parts/                             # 8 SVG kategori (cpu, gpu, motherboard, ram, storage, psu, cooler, casing)
├── config/
│   ├── database.php                       # Konfigurasi PDO MySQL/MariaDB & loader env var WS_DB_*
│   └── parts_api.php                      # URL PC Part Dataset, kurs USD→IDR, pembulatan & pemetaan file
├── css/
│   ├── style.css                          # Gaya dasar tata letak, wizard, katalog, hasil & @media print
│   └── theme.css                          # Override tema "Emerald Tech" yang dimuat setelah style.css
├── dataset/
│   └── api_cache/                         # 8 salinan lokal JSON (45.951 total / 10.349 baris ber-harga)
├── db/
│   ├── walisongo-komputer.sql             # Skema lokal + 49 part contoh + 3 aturan (CREATE DATABASE/USE)
│   ├── hosting-walisongo-komputer.sql     # Skema shared hosting (identik, tanpa CREATE DATABASE/USE)
│   ├── sync_parts.php                     # Skrip sinkronisasi CLI (--offline, --only=CPU,GPU)
│   └── sync_web.php                       # Sinkronisasi cache offline via browser untuk hosting tanpa CLI
├── db-comps/
│   ├── database.html                      # Halaman indeks database komponen (8 kartu kategori)
│   └── database-<kategori>.html           # 8 halaman tabel (cpu, gpu, motherboard, ram, storage, psu, cooler, casing)
├── js/
│   ├── common.js                          # WS.url(), format Rupiah, escape HTML, fetch API & toast
│   ├── home.js                            # Statistik beranda & kartu kategori unggulan
│   ├── wizard.js                          # State wizard 6 langkah, validasi, catatan biaya min & cek kode
│   ├── result.js                          # Render hasil, jadikan utama, tukar part & salin kode
│   ├── catalog.js                         # Tab katalog, facet, sinkronisasi URL, paginasi & Daftar Pilihan
│   ├── database.js                        # Ringkasan database & tabel kategori yang dapat diurutkan
│   ├── shortlist.js                       # Daftar Pilihan berbasis localStorage & ringkasan WhatsApp
│   └── script.js                          # Helper WhatsApp bersama (WA_NUMBER), dropdown & nav mobile
├── lib/
│   ├── ExpertSystem.php                   # Mesin forward chaining (R1–R4), kompatibilitas & pencocokan aturan
│   ├── PartsCatalog.php                   # Builder filter SQL, pencarian, facet, urutan & metadata
│   ├── PartsNormalizer.php                # Heuristik socket/DDR/TDP/cooler & skor 0–100
│   └── PartsSync.php                      # Pengambil HTTP/cache, penggantian transaksi & penonaktifan data contoh
└── recommendation/
    ├── recommendation.html                # Langkah 1: komponen (+ ?reset=1 & form cek kode tersimpan)
    ├── recommendation-2.html              # Langkah 2: beban kerja & pilihan software
    ├── recommendation-3.html              # Langkah 3: rentang budget atau input budget spesifik
    ├── recommendation-4.html              # Langkah 4: prioritas optimasi
    ├── recommendation-5.html              # Langkah 5: preferensi brand/platform
    └── recommendation-6.html              # Langkah 6: ringkasan & kirim ke sistem pakar
```

---

## Persyaratan

- **PHP 7.1+** (XAMPP, Laragon, atau PHP CLI) dengan ekstensi `pdo`, `pdo_mysql`, `json`, dan `mbstring` aktif
- **MySQL atau MariaDB** beserta akses phpMyAdmin atau CLI
- **Ekstensi PHP `curl`** *(Opsional — `lib/PartsSync.php` beralih otomatis ke `file_get_contents` bila cURL tidak aktif)*
- **Apache `mod_headers`** *(Opsional — disarankan agar header cache pengembangan `.htaccess` berjalan)*
- **Koneksi Internet** *(Opsional — hanya diperlukan untuk unduh dataset live dan Google Fonts `Plus Jakarta Sans`; cache JSON sudah tersedia di `dataset/api_cache/`)*

---

## Menjalankan Secara Lokal

1. **Salin proyek ke root web server Anda** (misalnya `htdocs/walisongo-komputer-website/` di XAMPP atau `www/walisongo-komputer-website/` di Laragon). Tidak diperlukan langkah build Composer maupun npm.
2. **Impor skema dan data awal database:** Buka **phpMyAdmin** lalu impor `db/walisongo-komputer.sql` (menghapus tabel lama termasuk tabel warisan `feedback_rekomendasi` dan `gpu_dataset`, membuat 7 tabel, serta mengisi 4 beban kerja, 49 komponen contoh, dan 3 aturan paket pakar). Atau melalui CLI:

```bash
# macOS / Linux (MySQL CLI)
mysql -u root < db/walisongo-komputer.sql

# Windows (PowerShell - pastikan mysql.exe ada di PATH, atau gunakan phpMyAdmin)
Get-Content db/walisongo-komputer.sql | mysql -u root
```

3. **Sesuaikan kredensial database:** Ubah nilai default di `config/database.php` atau atur variabel lingkungan `WS_DB_*` bila host, nama database, username, atau password MySQL Anda berbeda dari `localhost` / `db_walisongo_pc` / `root` / password kosong.
4. **Sinkronisasi data komponen dari API atau cache lokal:** Jalankan `db/sync_parts.php` dari akar repositori (nilai `--only` peka huruf besar/kecil mengikuti nama kategori database: `CPU`, `GPU`, `Motherboard`, `RAM`, `Storage`, `PSU`, `Cooler`, `Casing`):

```bash
# macOS / Linux (ambil online dengan cadangan dataset/api_cache/)
php db/sync_parts.php

# macOS / Linux (offline, hanya memakai cache lokal)
php db/sync_parts.php --offline

# macOS / Linux (kategori tertentu saja — peka huruf besar/kecil)
php db/sync_parts.php --only=CPU,GPU

# Windows (PowerShell - ambil online)
php db/sync_parts.php

# Windows (PowerShell - cache offline)
php db/sync_parts.php --offline
```

5. **Buka situs lewat HTTP** (misalnya `http://localhost/walisongo-komputer-website/`). Jangan membuka file HTML langsung lewat `file://`, karena panggilan `fetch()` ke `api/*.php` dan routing `WS.url()` memerlukan server PHP.

---

## Variabel Lingkungan & Konfigurasi

Repositori ini tidak menyertakan file `.env` maupun `.env.example`. Kredensial database dibaca melalui PHP `getenv()` di `config/database.php`, parameter sinkronisasi dataset berada di `config/parts_api.php`, dan nomor tujuan WhatsApp admin berada di `js/script.js`.

| Variabel | Wajib | Deskripsi |
| :--- | :---: | :--- |
| `WS_DB_HOST` | Tidak | Host MySQL/MariaDB pada `config/database.php`. Default: `localhost`. |
| `WS_DB_NAME` | Tidak | Nama database pada `config/database.php`. Default: `db_walisongo_pc`. |
| `WS_DB_USER` | Tidak | Username database pada `config/database.php`. Default: `root`. |
| `WS_DB_PASS` | Tidak | Password database pada `config/database.php`. Default: `""`; diperiksa dengan `!== false` agar string kosong eksplisit tetap dipertahankan. |
| `WS_DB_DSN` | Opsional | Override DSN PDO penuh di `config/database.php` (misalnya DSN SQLite untuk pengujian). Default: `mysql:host=<host>;dbname=<name>;charset=utf8mb4`. |
| `sources` (`config/parts_api.php`) | Ya | Array berurutan template URL JSON (`{file}` diganti per kategori): CDN jsDelivr pertama, cadangan GitHub Raw kedua. |
| `usd_idr` (`config/parts_api.php`) | Ya | Pengali kurs USD ke IDR. Default: `16500`. |
| `price_factor` (`config/parts_api.php`) | Ya | Pengali margin/pajak setelah konversi mata uang. Default: `1.0`. |
| `round_to` (`config/parts_api.php`) | Ya | Kelipatan pembulatan Rupiah untuk harga hasil konversi. Default: `10000`. |
| `timeout` (`config/parts_api.php`) | Ya | Timeout HTTP dalam detik untuk pengunduhan API. Default: `40`. |
| `WA_NUMBER` (`js/script.js`) | Ya | Nomor WhatsApp penerima di frontend (digit internasional, tanpa `+`) yang dipakai `waLink()` pada halaman hasil, Daftar Pilihan, dan kontak. Ganti sebelum publikasi. |

---

## Pengaturan Database & Sinkronisasi API

- **Skrip SQL Lokal vs. Hosting:** `db/walisongo-komputer.sql` membuat dan memilih `db_walisongo_pc` (`CREATE DATABASE IF NOT EXISTS` + `USE`). `db/hosting-walisongo-komputer.sql` identik kecuali meniadakan kedua pernyataan tersebut untuk shared hosting yang membuat database lewat panel kontrol.
- **Skema Database (7 Tabel Aktif):** `komponen` (fakta hardware, `sumber = 'contoh' | 'api'`, flag `utama = 1`), `beban_kerja` (4 beban kerja + syarat min VRAM/RAM/SSD + kolom skor), `aturan_rakitan` (3 aturan paket toko: `RULE_01`–`RULE_03`), `detail_aturan_komponen` (tabel penghubung aturan ke komponen), `aturan_alokasi` (bobot % budget dasar per beban kerja/kategori), `aturan_prioritas` (pengali bobot per prioritas), dan `riwayat_rekomendasi` (token 8 karakter, `input_json`, `hasil_json`, `total_harga`, `created_at`). Pengimporan ulang otomatis menghapus tabel warisan `feedback_rekomendasi` dan `gpu_dataset` jika ada.
- **Transisi Data Contoh ke Sinkronisasi API:** Dump SQL mengisi **49 komponen contoh** (CPU: 10, Motherboard: 8, GPU: 9, RAM: 5, Storage: 4, PSU: 6, Cooler: 4, Casing: 3). Ketika `PartsSync::store()` mengimpor sebuah kategori dengan minimal satu baris API `utama = 1`, baris lama `sumber = 'api'` pada kategori tersebut dihapus dan diganti baris baru di dalam satu transaksi, sementara baris `sumber = 'contoh'` ditandai `Habis` (sehingga kartu paket `RULE_01`–`RULE_03` otomatis tidak ditampilkan setelah data contoh dinonaktifkan).
- **Cache Offline Bawaan (`dataset/api_cache/`):**

| Kategori | File Cache | Total Baris | Baris Ber-harga |
| :--- | :--- | ---: | ---: |
| CPU | `cpu.json` | 1.413 | 547 |
| GPU | `video-card.json` | 6.636 | 1.275 |
| Motherboard | `motherboard.json` | 4.973 | 951 |
| RAM | `memory.json` | 13.553 | 2.907 |
| Storage | `internal-hard-drive.json` | 6.461 | 2.103 |
| PSU | `power-supply.json` | 3.438 | 567 |
| Cooler | `cpu-cooler.json` | 2.851 | 946 |
| Casing | `case.json` | 6.626 | 1.053 |
| **Total** | **8 file** | **45.951** | **10.349** |

---

## Aturan Sistem Pakar & Normalisasi Data

- **Alokasi Beban Kerja (`aturan_alokasi` & `beban_kerja`):**
  - `WL_CREATOR` (Desain Grafis & Video 4K): min 8GB VRAM / 32GB RAM / 1000GB SSD (skor kreator) — GPU 28%, CPU 22%, Mobo 12%, RAM 10%, Storage 9%, PSU 8%, Casing 7%, Cooler 4%.
  - `WL_GAMING` (Gaming & Streaming): min 8GB VRAM / 16GB RAM / 500GB SSD (skor gaming) — GPU 36%, CPU 17%, Mobo 11%, Casing 9%, Storage 8%, PSU 8%, RAM 7%, Cooler 4%.
  - `WL_3D_AI` (Arsitektur, 3D Render & AI): min 12GB VRAM / 32GB RAM / 1000GB SSD (skor kreator) — CPU 26%, GPU 26%, Mobo 12%, RAM 12%, Storage 8%, PSU 8%, Cooler 4%, Casing 4%.
  - `WL_OFFICE` (Kantor, Kuliah & Multitasking): min 0GB VRAM / 16GB RAM / 500GB SSD (skor kreator) — CPU 30%, Mobo 16%, RAM 14%, Storage 14%, PSU 10%, Casing 10%, Cooler 6%, GPU 0%.
- **Aturan Inferensi R1–R4 (`lib/ExpertSystem.php`):**
  - **R1:** Memuat bobot % dasar dari `aturan_alokasi` untuk kategori yang dipilih.
  - **R2 (`SW_BOOST`):** Menambah poin persentase bila software tertentu dicentang (Premiere: CPU +3 / RAM +3; After: RAM +4 / CPU +2; Blender: GPU +12 / CPU +4; AutoCAD: CPU +5 / RAM +2; Game: GPU +12; VS Code: CPU +4 / RAM +3).
  - **R3:** Mengalikan bobot dengan `aturan_prioritas` (Performa Maksimal, Siap Upgrade, Efisiensi Daya, Budget Saver; kategori yang tidak tercantum default `1,0`).
  - **R4:** Jika bobot GPU `< 5%` dan lebih dari satu kategori dipilih, GPU diskrit dilepas dan CPU wajib memiliki `igpu = 1`.
- **Budget & Pelonggaran Syarat Minimum:** Batas atas rentang default adalah `lt5`: Rp 5 jt, `5-10`: Rp 10 jt, `10-18`: Rp 18 jt, `18-28`: Rp 28 jt, `gt28`: Rp 40 jt; input budget spesifik menerima `Rp 500.000`–`Rp 500.000.000`. Di bawah Rp 18 jt, syarat VRAM minimum dibatasi 8GB; di bawah Rp 8 jt, RAM minimum dibatasi 16GB dan SSD minimum 500GB. Target daya PSU adalah total beban × `1,6` (upgrade) atau `1,4` (lainnya) dibulatkan ke atas kelipatan 50W, dengan batas atas `1,3×` (`1,5×` untuk upgrade/efisien).
- **Heuristik pada `lib/PartsNormalizer.php`:** Karena `cpu.json` tidak memuat field `socket`, socket (`LGA1851`, `LGA1700`, `LGA1200`, `LGA1151`, `AM5`, `AM4`) diturunkan dengan regex dari nama model CPU. Performa dan TDP GPU memakai **tabel 85 chipset** (hingga RTX 5090, RX 9070 XT, Arc B580); chipset motherboard memakai **tabel 38 entri**. Kode komponen dibuat dengan format `<3 huruf awal>-<9 karakter SHA-1>`. Baris yang atributnya belum pasti tetap tampil di `db-comps/` dengan `utama = 0`, sedangkan mesin pakar hanya memakai varian termurah per grup model yang siap dan ber-harga (`utama = 1`). Seluruh skor (0–100) bersifat heuristik relatif, bukan hasil benchmark pihak ketiga.

---

## Endpoint API

Seluruh endpoint memuat `api/_bootstrap.php`, mengembalikan `application/json; charset=utf-8` dengan header `X-Content-Type-Options: nosniff`. Method yang salah mengembalikan `405`, `InvalidArgumentException` mengembalikan `422`, dan exception tak terduga dicatat di server dengan prefiks `[walisongo]` sambil mengembalikan error JSON generik `500`.

| Endpoint | Method | Tujuan & Parameter |
| :--- | :---: | :--- |
| `api/meta.php` | GET | Mengembalikan definisi kategori (slug, label, kolom, filter, jumlah, `minPrice`), total keseluruhan, dan flag `fromApi`. |
| `api/featured.php` | GET | Mengembalikan 3 komponen ber-harga teratas (`min_price=100000`) berdasarkan `score` per kategori untuk `index.html`. |
| `api/parts.php` | GET | Cari/filter/paginasi (`cat`, `q`, `brand`, `socket`, `ram`, `ff`, `varian`, `min_price`, `max_price`, `minkap`, `minwatt`, `sort`, `page`, `per` 1–100 default 24, `view=catalog\|db`, `facets=1`). `view=db` menyertakan item tanpa harga. |
| `api/recommend.php` | POST | JSON `{work, budget, budget_exact, prio, brand, parts[], sw[]}` → menjalankan `ExpertSystem`, menyimpan ke `riwayat_rekomendasi` dengan token 8 karakter (maks 5 percobaan ulang pada SQLSTATE `23000`), mengembalikan JSON hasil lengkap. |
| `api/result.php` | GET | `?k=TOKEN` (diperiksa ketat `/^[A-Z0-9]{8}$/` setelah uppercase trim) → mengembalikan `hasil_json` tersimpan atau `404`. |
| `api/validate.php` | POST | JSON `{kodes:[...], work:"desain"}` → menghitung ulang total, watt, `psu_min`, `checks`, dan peta harga (memvalidasi terhadap part `utama = 1`). |

---

## Deployment & Sinkronisasi Hosting

1. **Unggah file proyek** ke root web hosting Anda (sertakan `dataset/api_cache/` bila hosting tidak punya akses terminal atau HTTP keluar).
2. **Impor `db/hosting-walisongo-komputer.sql`** ke database MySQL/MariaDB yang sudah dibuat lewat phpMyAdmin di panel hosting.
3. **Perbarui `config/database.php`** (atau atur variabel lingkungan `WS_DB_*` jika didukung) dengan kredensial database produksi, lalu perbarui `WA_NUMBER` di `js/script.js`.
4. **Jalankan sinkronisasi cache lewat browser dengan `db/sync_web.php` (hosting tanpa SSH/CLI):**
   - Ganti nilai `$KUNCI` di dalam `db/sync_web.php` dengan kata sandi acak baru sebelum diunggah.
   - Kunjungi `https://domain-anda/db/sync_web.php?key=KUNCI_ANDA&only=CPU` lalu ulangi **satu kategori per panggilan** (penulisan kapital persis: `GPU`, `Motherboard`, `RAM`, `Storage`, `PSU`, `Cooler`, `Casing`) untuk menghindari timeout. Skrip mengatur `set_time_limit(300)`, `memory_limit=256M`, dan selalu membaca offline dari `dataset/api_cache/`.
   - **Hapus `db/sync_web.php` segera setelah ke-8 kategori selesai disinkronkan.**
5. **Penjadwalan Berkala Opsional (VPS/CLI):** Jalankan `php db/sync_parts.php` melalui cron atau Windows Task Scheduler untuk memperbarui data komponen secara rutin.

---

## Catatan Keamanan

- **Ganti `$KUNCI` dan hapus `db/sync_web.php`:** File `db/sync_web.php` pada arsip berisi nilai `$KUNCI` hardcoded yang bukan placeholder. Selalu ganti dengan kunci acak unik sebelum diunggah dan hapus `db/sync_web.php` dari produksi segera setelah sinkronisasi selesai.
- **Jaga kredensial database di luar repositori:** Gunakan variabel lingkungan `WS_DB_*` pada produksi alih-alih menyimpan password database asli di `config/database.php`.
- **Ganti nomor WhatsApp frontend:** Perbarui `WA_NUMBER` di `js/script.js` sebelum publikasi agar tidak meninggalkan nomor kontak yang tidak semestinya.
- **Perlindungan pesan error & log:** `api/_bootstrap.php` menyembunyikan detail exception database dari respons API dan mencatatnya di log server dengan prefiks `[walisongo]`; periksa error log Apache/PHP jika muncul HTTP `500`.
- **Cakupan & keterbatasan:** Belum tersedia autentikasi maupun panel admin CRUD (pengelolaan data dilakukan lewat phpMyAdmin atau skrip sinkronisasi). Budget sangat kecil tetap menampilkan rakitan minimum dengan penanda `over_budget`; pilihan upgrade parsial tidak memvalidasi kompatibilitas dengan part lama pengguna; dan harga pada katalog adalah estimasi konversi USD→IDR yang perlu diverifikasi ke harga toko lokal.