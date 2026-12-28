🌐 **Language:**

English | [Bahasa Indonesia](README-ID.md)

# Walisongo Komputer - PC Build Recommendation Expert System

**Walisongo Komputer is a PHP and MySQL/MariaDB web application that recommends compatible PC specifications using a forward-chaining expert system, automated hardware compatibility validation, a searchable 8-category catalog synced from the open PC Part Dataset (`docyx/pc-part-dataset`), and shareable 8-character recommendation codes.**

---

## Table of Contents

- [Overview & Key Features](#overview--key-features)
- [Tech Stack](#tech-stack)
- [Project Structure](#project-structure)
- [Prerequisites](#prerequisites)
- [Getting Started (Local)](#getting-started-local)
- [Environment Variables & Configuration](#environment-variables--configuration)
- [Database & API Sync Setup](#database--api-sync-setup)
- [Expert System Rules & Normalization](#expert-system-rules--normalization)
- [API Endpoints](#api-endpoints)
- [Deployment & Shared Hosting Sync](#deployment--shared-hosting-sync)
- [Security Notes](#security-notes)

---

## Overview & Key Features

- **Forward-Chaining Expert System (`lib/ExpertSystem.php`):** Loads facts and rules from MySQL/MariaDB (`beban_kerja`, `aturan_alokasi`, `aturan_prioritas`, `komponen`, `aturan_rakitan`, `detail_aturan_komponen`). Applies rules R1–R4, selects components sequentially (`CPU → Motherboard → GPU → RAM → Storage → Cooler → Casing → PSU`), validates compatibility, and runs up to 25 budget-correction downgrade iterations when total price exceeds the target budget.
- **Hardware Compatibility & Bottleneck Validation:** Checks CPU–motherboard socket match, DDR4/DDR5 RAM compatibility, motherboard–casing form factor (`ITX < mATX < ATX < EATX`), cooler wattage rating ≥ CPU TDP, PSU headroom (`< 1.25×` error, `< 1.4×` warning, `≥ 1.4×` safe), CPU–GPU bottleneck warnings (score ratio `> 1.45` or `< 0.55`), and iGPU presence when no discrete GPU is selected.
- **6-Step Interactive Recommendation Wizard (`recommendation/`):** Multi-page questionnaire (`recommendation.html` + `recommendation-2..6.html`) persisted in `sessionStorage` (with `window.name` fallback), featuring a live progress bar, step navigation guards, Select All/None controls, exact budget input (`Rp 500,000`–`Rp 500,000,000`), minimum-cost estimate from the API, `?reset=1` navbar reset, and an 8-character saved-code lookup form.
- **Dynamic Results, Alternatives & Part Swapping (`result.html`):** Displays the primary build alongside two generated alternatives (**Alternatif Hemat** at `0.75×` budget and **Alternatif Performa Tinggi** at `1.35×` budget) that can be promoted to primary, up to 3 price-closest compatible swap options per part re-validated server-side via `api/validate.php`, per-part explanations, a full reasoning trace, WhatsApp consultation links, and `@media print` PDF/print output.
- **Shareable 8-Character Recommendation Codes:** Every `POST api/recommend.php` request persists input and result JSON in `riwayat_rekomendasi` using an uppercase alphanumeric token (`ABCDEFGHJKLMNPQRSTUVWXYZ23456789`, excluding ambiguous characters) retrievable via `result.html?k=CODE` and `GET api/result.php?k=CODE`. Result copy buttons copy the code itself rather than the URL.
- **Priced Catalog, Component Database & Local Shortlist:** Offers 8 hardware categories (`CPU`, `GPU`, `Motherboard`, `RAM`, `Storage`, `PSU`, `Cooler`, `Casing`) across `catalog.html` (priced items only, `per=24`, plus a `localStorage` shortlist `ws_shortlist_v1` with estimated total and WhatsApp export) and `db-comps/database-*.html` (includes unpriced items via `view=db`, `per=25`, sortable columns).
- **PC Part Dataset Sync & Offline Cache (`db/sync_parts.php`):** Pulls JSON feeds from `docyx/pc-part-dataset` (jsDelivr CDN with GitHub Raw fallback) using cURL or `file_get_contents`, converts USD prices to IDR with rounding (`config/parts_api.php`), normalizes specs via `lib/PartsNormalizer.php`, and stores local snapshots under `dataset/api_cache/` (**45,951** total records, **10,349** priced across the shipped cache files).
- **Recommendation-Only Scope & Client-Side Contact:** Focuses strictly on specification guidance with no shopping cart, assembly service, checkout, or admin CRUD panel. All component thumbnails use custom category SVGs (`assets/parts/*.svg`), and the `contact.html` feedback form validates Indonesian WhatsApp numbers client-side before opening WhatsApp directly.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| Backend Runtime | PHP 7.1+ (uses `: void`, nullable `?array`/`?string` return types, `random_int`, `hash_equals`, spaceship `<=>`) |
| PHP Extensions | `pdo`, `pdo_mysql`, `json`, `mbstring` (`mb_substr`); `curl` *(optional — falls back to `file_get_contents`)* |
| Database | MySQL / MariaDB (`InnoDB`, `utf8mb4`), accessed via PHP PDO with native prepared statements (`ATTR_EMULATE_PREPARES => false`) |
| Web Server Config | Apache `.htaccess` (`mod_headers`: `Cache-Control: no-cache, max-age=0, must-revalidate` for `.html`, `.css`, `.js`, `.mjs`, `.json`, `.php`) |
| Frontend | Static HTML5 (`lang="id"`), CSS3 (`css/style.css` + `css/theme.css` "Emerald Tech" theme with `@media print`), Vanilla JS (`WS.url()` relative path helper) |
| Typography & Assets | Google Fonts (`Plus Jakarta Sans` weights 400–800), category SVGs (`assets/parts/*.svg`), `assets/rekomendasi.svg`, PNG logo/hero background, ICO favicon |
| Client Storage | `sessionStorage` (`ws_rec_v1`, fallback `window.name`) for wizard state; `localStorage` (`ws_shortlist_v1`) for catalog shortlist |
| External Data Source | `docyx/pc-part-dataset` open JSON via jsDelivr CDN / GitHub Raw, cached in `dataset/api_cache/` |
| Hosting / Sync | Local XAMPP/Laragon (CLI sync via `db/sync_parts.php`) or PHP shared hosting such as InfinityFree (browser sync via `db/sync_web.php`) |

---

## Project Structure

```text
walisongo-komputer-website-main/
├── .htaccess                              # Apache dev cache-control headers (HTML/CSS/JS/JSON/PHP)
├── README.md                              # Primary English documentation
├── README-ID.md                           # Bahasa Indonesia mirror documentation
├── index.html                             # Landing page (hero, stats, featured parts per category)
├── catalog.html                           # Filterable priced component catalog with shortlist modal
├── contact.html                           # System overview, FAQ & WhatsApp feedback form
├── result.html                            # Build result, alternatives, part swap, trace & print PDF
├── api/
│   ├── _bootstrap.php                     # DB bootstrap, JSON helpers, HTTP method guard & error handler
│   ├── featured.php                       # GET top 3 priced components (min Rp 100,000) by score per category
│   ├── meta.php                           # GET category metadata, columns, filters, counts & min prices
│   ├── parts.php                          # GET search, multi-facet filters, sorting & pagination
│   ├── recommend.php                      # POST run expert system & persist 8-char recommendation token
│   ├── result.php                         # GET saved recommendation JSON by 8-char code (?k=CODE)
│   └── validate.php                       # POST re-validate swapped part codes server-side
├── assets/
│   ├── background.png                     # Hero background image (~8.6 MB)
│   ├── favicon.ico                        # Browser tab icon
│   ├── logo.png                           # Brand logo displayed in navbar across all 19 HTML pages
│   ├── rekomendasi.svg                    # Recommendation page illustration
│   └── parts/                             # 8 category SVGs (cpu, gpu, motherboard, ram, storage, psu, cooler, casing)
├── config/
│   ├── database.php                       # PDO MySQL/MariaDB config & WS_DB_* env var loader
│   └── parts_api.php                      # PC Part Dataset URLs, USD→IDR rate, rounding & file map
├── css/
│   ├── style.css                          # Base layout, wizard, catalog, result & @media print styles
│   └── theme.css                          # "Emerald Tech" theme overrides loaded after style.css
├── dataset/
│   └── api_cache/                         # 8 local JSON snapshots (45,951 total / 10,349 priced rows)
├── db/
│   ├── walisongo-komputer.sql             # Local schema + 49 sample parts + 3 rules (CREATE DATABASE/USE)
│   ├── hosting-walisongo-komputer.sql     # Shared-hosting SQL (identical, no CREATE DATABASE/USE)
│   ├── sync_parts.php                     # CLI sync script (--offline, --only=CPU,GPU)
│   └── sync_web.php                       # Browser offline-cache sync for hosting without CLI
├── db-comps/
│   ├── database.html                      # Component database index (8 category cards)
│   └── database-<category>.html           # 8 category table pages (cpu, gpu, motherboard, ram, storage, psu, cooler, casing)
├── js/
│   ├── common.js                          # WS.url(), Rupiah formatters, HTML escape, fetch API & toast
│   ├── home.js                            # Landing page stats & featured category cards
│   ├── wizard.js                          # 6-step wizard state, validation, min-cost note & code lookup
│   ├── result.js                          # Result renderer, promote alt, server swap & copy code
│   ├── catalog.js                         # Catalog tabs, facets, URL sync, pagination & shortlist hook
│   ├── database.js                        # Database overview & sortable category table browser
│   ├── shortlist.js                       # localStorage shortlist ("Daftar Pilihan") & WhatsApp summary
│   └── script.js                          # Shared WhatsApp helper (WA_NUMBER), dropdown & mobile nav
├── lib/
│   ├── ExpertSystem.php                   # Forward-chaining engine (R1–R4), compatibility & rule matcher
│   ├── PartsCatalog.php                   # SQL filter builder, search, facets, sorting & metadata
│   ├── PartsNormalizer.php                # Socket/DDR/TDP/cooler heuristics & 0–100 scoring
│   └── PartsSync.php                      # HTTP/cache fetcher, transaction replace & seed deactivator
└── recommendation/
    ├── recommendation.html                # Step 1: components (+ ?reset=1 & saved-code lookup form)
    ├── recommendation-2.html              # Step 2: workload & software checkboxes
    ├── recommendation-3.html              # Step 3: budget range or exact budget input
    ├── recommendation-4.html              # Step 4: optimization priority
    ├── recommendation-5.html              # Step 5: brand/platform preference
    └── recommendation-6.html              # Step 6: summary & submit to expert system
```

---

## Prerequisites

- **PHP 7.1+** (XAMPP, Laragon, or PHP CLI) with `pdo`, `pdo_mysql`, `json`, and `mbstring` extensions enabled
- **MySQL or MariaDB** with phpMyAdmin or CLI access
- **PHP `curl` extension** *(Optional — `lib/PartsSync.php` falls back automatically to `file_get_contents` if cURL is disabled)*
- **Apache `mod_headers`** *(Optional — recommended so `.htaccess` dev cache-control headers take effect)*
- **Internet connection** *(Optional — only needed for live dataset downloads and Google Fonts `Plus Jakarta Sans`; offline JSON caches are already shipped in `dataset/api_cache/`)*

---

## Getting Started (Local)

1. **Copy the project into your web server root** (for example `htdocs/walisongo-komputer-website/` in XAMPP or `www/walisongo-komputer-website/` in Laragon). No Composer or npm build step is required.
2. **Import the database schema and seed data:** Open **phpMyAdmin** and import `db/walisongo-komputer.sql` (drops old tables including legacy `feedback_rekomendasi` and `gpu_dataset`, creates 7 tables, and seeds 4 workloads, 49 sample components, and 3 preset rules). Or via CLI:

```bash
# macOS / Linux (MySQL CLI)
mysql -u root < db/walisongo-komputer.sql

# Windows (PowerShell - ensure mysql.exe is in PATH, or use phpMyAdmin)
Get-Content db/walisongo-komputer.sql | mysql -u root
```

3. **Adjust database credentials:** Edit defaults in `config/database.php` or set `WS_DB_*` environment variables if your MySQL host, database name, user, or password differ from `localhost` / `db_walisongo_pc` / `root` / empty password.
4. **Sync component data from the API or local cache:** Run `db/sync_parts.php` from the repository root (`--only` values are case-sensitive and match database category names: `CPU`, `GPU`, `Motherboard`, `RAM`, `Storage`, `PSU`, `Cooler`, `Casing`):

```bash
# macOS / Linux (live fetch with dataset/api_cache/ fallback)
php db/sync_parts.php

# macOS / Linux (offline, using shipped local cache only)
php db/sync_parts.php --offline

# macOS / Linux (specific categories only — case-sensitive)
php db/sync_parts.php --only=CPU,GPU

# Windows (PowerShell - live fetch)
php db/sync_parts.php

# Windows (PowerShell - offline cache)
php db/sync_parts.php --offline
```

5. **Open the site over HTTP** (e.g., `http://localhost/walisongo-komputer-website/`). Do not open HTML files directly via `file://`, because `fetch()` calls to `api/*.php` and `WS.url()` routing require a PHP web server.

---

## Environment Variables & Configuration

This repository does not include a `.env` file or `.env.example`. Database credentials are read via PHP `getenv()` in `config/database.php`, while dataset sync parameters live in `config/parts_api.php` and the admin WhatsApp target lives in `js/script.js`.

| Variable | Required | Description |
| :--- | :---: | :--- |
| `WS_DB_HOST` | No | MySQL/MariaDB host in `config/database.php`. Defaults to `localhost`. |
| `WS_DB_NAME` | No | Database name in `config/database.php`. Defaults to `db_walisongo_pc`. |
| `WS_DB_USER` | No | Database username in `config/database.php`. Defaults to `root`. |
| `WS_DB_PASS` | No | Database password in `config/database.php`. Defaults to `""`; checked with `!== false` so an explicit empty string is preserved. |
| `WS_DB_DSN` | Optional | Full PDO DSN override in `config/database.php` (e.g., an SQLite DSN for testing). Defaults to `mysql:host=<host>;dbname=<name>;charset=utf8mb4`. |
| `sources` (`config/parts_api.php`) | Yes | Ordered array of JSON URL templates (`{file}` replaced per category): jsDelivr CDN first, GitHub Raw fallback second. |
| `usd_idr` (`config/parts_api.php`) | Yes | USD-to-IDR exchange rate multiplier. Defaults to `16500`. |
| `price_factor` (`config/parts_api.php`) | Yes | Margin/tax multiplier applied after currency conversion. Defaults to `1.0`. |
| `round_to` (`config/parts_api.php`) | Yes | Rupiah rounding increment for converted prices. Defaults to `10000`. |
| `timeout` (`config/parts_api.php`) | Yes | HTTP timeout in seconds for API downloads. Defaults to `40`. |
| `WA_NUMBER` (`js/script.js`) | Yes | Frontend WhatsApp recipient number (international digits, no `+`) used by `waLink()` across result, shortlist, and contact pages. Replace before publishing. |

---

## Database & API Sync Setup

- **Local vs. Hosting SQL Scripts:** `db/walisongo-komputer.sql` creates and selects `db_walisongo_pc` (`CREATE DATABASE IF NOT EXISTS` + `USE`). `db/hosting-walisongo-komputer.sql` is identical except it omits those two statements for shared hosts where databases are created in a hosting panel.
- **Database Schema (7 Active Tables):** `komponen` (hardware facts, `sumber = 'contoh' | 'api'`, `utama = 1` flag), `beban_kerja` (4 workloads + min VRAM/RAM/SSD + score column), `aturan_rakitan` (3 store preset rules: `RULE_01`–`RULE_03`), `detail_aturan_komponen` (join table linking rules to parts), `aturan_alokasi` (base % budget per workload/category), `aturan_prioritas` (weight multipliers per priority), and `riwayat_rekomendasi` (8-char token, `input_json`, `hasil_json`, `total_harga`, `created_at`). Re-importing safely drops legacy `feedback_rekomendasi` and `gpu_dataset` tables if present.
- **Seed Data vs. API Sync Transition:** The SQL dump seeds **49 sample components** (CPU: 10, Motherboard: 8, GPU: 9, RAM: 5, Storage: 4, PSU: 6, Cooler: 4, Casing: 3). When `PartsSync::store()` imports a category with at least one `utama = 1` API row, it deletes old `sumber = 'api'` rows for that category, inserts the synced rows inside a transaction, and marks old `sumber = 'contoh'` rows as `Habis` (so `RULE_01`–`RULE_03` preset cards are automatically suppressed once seed parts are deactivated).
- **Shipped Offline Cache (`dataset/api_cache/`):**

| Category | Cache File | Total Rows | Priced Rows |
| :--- | :--- | ---: | ---: |
| CPU | `cpu.json` | 1,413 | 547 |
| GPU | `video-card.json` | 6,636 | 1,275 |
| Motherboard | `motherboard.json` | 4,973 | 951 |
| RAM | `memory.json` | 13,553 | 2,907 |
| Storage | `internal-hard-drive.json` | 6,461 | 2,103 |
| PSU | `power-supply.json` | 3,438 | 567 |
| Cooler | `cpu-cooler.json` | 2,851 | 946 |
| Casing | `case.json` | 6,626 | 1,053 |
| **Total** | **8 files** | **45,951** | **10,349** |

---

## Expert System Rules & Normalization

- **Workload Allocations (`aturan_alokasi` & `beban_kerja`):**
  - `WL_CREATOR` (Desain Grafis & Video 4K): min 8GB VRAM / 32GB RAM / 1000GB SSD (creator score) — GPU 28%, CPU 22%, Mobo 12%, RAM 10%, Storage 9%, PSU 8%, Casing 7%, Cooler 4%.
  - `WL_GAMING` (Gaming & Streaming): min 8GB VRAM / 16GB RAM / 500GB SSD (gaming score) — GPU 36%, CPU 17%, Mobo 11%, Casing 9%, Storage 8%, PSU 8%, RAM 7%, Cooler 4%.
  - `WL_3D_AI` (Arsitektur, 3D Render & AI): min 12GB VRAM / 32GB RAM / 1000GB SSD (creator score) — CPU 26%, GPU 26%, Mobo 12%, RAM 12%, Storage 8%, PSU 8%, Cooler 4%, Casing 4%.
  - `WL_OFFICE` (Kantor, Kuliah & Multitasking): min 0GB VRAM / 16GB RAM / 500GB SSD (creator score) — CPU 30%, Mobo 16%, RAM 14%, Storage 14%, PSU 10%, Casing 10%, Cooler 6%, GPU 0%.
- **Inference Rules R1–R4 (`lib/ExpertSystem.php`):**
  - **R1:** Loads base % weights from `aturan_alokasi` for selected categories.
  - **R2 (`SW_BOOST`):** Adds percentage points when specific software is checked (Premiere: CPU +3 / RAM +3; After: RAM +4 / CPU +2; Blender: GPU +12 / CPU +4; AutoCAD: CPU +5 / RAM +2; Game: GPU +12; VS Code: CPU +4 / RAM +3).
  - **R3:** Multiplies weights by `aturan_prioritas` (Performa Maksimal, Siap Upgrade, Efisiensi Daya, Budget Saver; unlisted categories default to `1.0`).
  - **R4:** If GPU weight `< 5%` and more than one category is selected, discrete GPU is dropped and CPU must have `igpu = 1`.
- **Budget & Minimum-Spec Relaxations:** Default range upper bounds are `lt5`: Rp 5M, `5-10`: Rp 10M, `10-18`: Rp 18M, `18-28`: Rp 28M, `gt28`: Rp 40M; exact budget input accepts `Rp 500,000`–`Rp 500,000,000`. Below Rp 18M, minimum VRAM is capped at 8GB; below Rp 8M, minimum RAM is capped at 16GB and minimum SSD at 500GB. Target PSU wattage is total load × `1.6` (upgrade) or `1.4` (others) rounded up to multiples of 50W, with an upper cap of `1.3×` (`1.5×` for upgrade/efficiency).
- **Heuristics in `lib/PartsNormalizer.php`:** Because `cpu.json` omits `socket`, sockets (`LGA1851`, `LGA1700`, `LGA1200`, `LGA1151`, `AM5`, `AM4`) are inferred via regex from the CPU model name. GPU performance and TDP use an **85-chipset table** (up to RTX 5090, RX 9070 XT, Arc B580); motherboard chipsets use a **38-entry table**. Part codes follow `<3-letter prefix>-<9-char SHA-1>`. Rows with uncertain attributes remain visible in `db-comps/` with `utama = 0`, while the expert system uses only the cheapest ready, priced variant per model group (`utama = 1`). All scores (0–100) are relative heuristics, not third-party benchmarks.

---

## API Endpoints

All endpoints include `api/_bootstrap.php`, returning `application/json; charset=utf-8` with `X-Content-Type-Options: nosniff`. Wrong HTTP methods return `405`, `InvalidArgumentException` returns `422`, and unexpected exceptions are logged server-side with the `[walisongo]` prefix while returning a generic `500` JSON error.

| Endpoint | Method | Purpose & Parameters |
| :--- | :---: | :--- |
| `api/meta.php` | GET | Returns category definitions (slug, label, columns, filters, counts, `minPrice`), overall total, and `fromApi` flag. |
| `api/featured.php` | GET | Returns the top 3 priced components (`min_price=100000`) ordered by `score` per category for `index.html`. |
| `api/parts.php` | GET | Search/filter/paginate (`cat`, `q`, `brand`, `socket`, `ram`, `ff`, `varian`, `min_price`, `max_price`, `minkap`, `minwatt`, `sort`, `page`, `per` 1–100 default 24, `view=catalog\|db`, `facets=1`). `view=db` includes unpriced items. |
| `api/recommend.php` | POST | JSON `{work, budget, budget_exact, prio, brand, parts[], sw[]}` → runs `ExpertSystem`, saves to `riwayat_rekomendasi` with an 8-char token (up to 5 retries on SQLSTATE `23000`), returns full result JSON. |
| `api/result.php` | GET | `?k=TOKEN` (strictly validated against `/^[A-Z0-9]{8}$/` after uppercase trim) → returns saved `hasil_json` or `404`. \vert{} \vert{} `api/validate.php` \vert{} POST \vert{} JSON `{kodes:[...], work:"desain"}` → recomputes total, watt, `psu_min`, `checks`, and price map (validates against `utama = 1` parts). \vert{}  ---  ## Deployment & Shared Hosting Sync  1. **Upload project files** to your hosting web root (include `dataset/api_cache/` if the host lacks CLI or outbound HTTP access). 2. **Import `db/hosting-walisongo-komputer.sql`** into the MySQL/MariaDB database created in your hosting panel via phpMyAdmin. 3. **Update `config/database.php`** (or set `WS_DB_*` environment variables if supported) with production database credentials, and update `WA_NUMBER` in `js/script.js`. 4. **Run browser-based cache sync with `db/sync_web.php` (shared hosting without SSH/CLI):** - Replace `$KUNCI` inside `db/sync_web.php` with a fresh random password before uploading.
   - Visit `https://your-domain/db/sync_web.php?key=YOUR_KEY&only=CPU` and repeat **one category per call** (exact capitalization: `GPU`, `Motherboard`, `RAM`, `Storage`, `PSU`, `Cooler`, `Casing`) to avoid timeouts. The script sets `set_time_limit(300)`, `memory_limit=256M`, and always reads offline from `dataset/api_cache/`.
   - **Delete `db/sync_web.php` immediately after all 8 categories finish syncing.**
5. **Optional Scheduled Sync (VPS/CLI):** Run `php db/sync_parts.php` via cron or Windows Task Scheduler to refresh component data periodically.

---

## Security Notes

- **Rotate `$KUNCI` and delete `db/sync_web.php`:** The archived `db/sync_web.php` contains a hardcoded non-placeholder `$KUNCI` value. Always replace it with a unique random secret before uploading and remove `db/sync_web.php` from production immediately after syncing.
- **Keep database credentials out of the repository:** Use `WS_DB_*` environment variables in production rather than committing real database passwords inside `config/database.php`.
- **Replace the frontend WhatsApp number:** Update `WA_NUMBER` in `js/script.js` before publishing so no unintended contact number remains.
- **Error disclosure & server logs:** `api/_bootstrap.php` hides database exception details from API responses and logs them server-side with the `[walisongo]` prefix; inspect Apache/PHP error logs if HTTP `500` occurs.
- **Scope & limitations:** There is no authentication or admin CRUD panel (data is managed via phpMyAdmin or sync scripts). Very small budgets still return a minimum build flagged as `over_budget