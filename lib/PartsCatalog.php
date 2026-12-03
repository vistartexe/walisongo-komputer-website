<?php
/** Definisi kategori, bentuk JSON komponen, dan pencarian/filter katalog untuk seluruh API. */
class PartsCatalog
{
    const CATS = [
        'cpu' => ['kat' => 'CPU', 'label' => 'Processor (CPU)', 'short' => 'CPU', 'img' => 'assets/parts/cpu.svg', 'desc' => 'Otak komputasi: core, clock, TDP, dan socket.',
            'cols' => ['cores' => 'Core / Thread', 'clock' => 'Clock', 'tdp' => 'TDP', 'socket' => 'Socket', 'igpu' => 'iGPU'],
            'filters' => ['socket' => 'Socket', 'brand' => 'Brand']],
        'gpu' => ['kat' => 'GPU', 'label' => 'Kartu Grafis (GPU)', 'short' => 'GPU', 'img' => 'assets/parts/gpu.svg', 'desc' => 'Kartu grafis: chipset, VRAM, clock, dan panjang kartu.',
            'cols' => ['chipset' => 'Chipset', 'vram' => 'VRAM', 'clock' => 'Clock', 'length' => 'Panjang', 'tdp' => 'Daya (TDP)'],
            'filters' => ['brand' => 'Chipset', 'minkap' => 'VRAM minimal']],
        'motherboard' => ['kat' => 'Motherboard', 'label' => 'Motherboard', 'short' => 'Motherboard', 'img' => 'assets/parts/motherboard.svg', 'desc' => 'Papan induk: socket, chipset, form factor, tipe RAM.',
            'cols' => ['socket' => 'Socket', 'chipset' => 'Chipset', 'ff' => 'Form Factor', 'ram' => 'Tipe RAM', 'slots' => 'Slot RAM', 'maxmem' => 'RAM Maks'],
            'filters' => ['socket' => 'Socket', 'ram' => 'Tipe RAM', 'ff' => 'Form Factor', 'brand' => 'Brand']],
        'ram' => ['kat' => 'RAM', 'label' => 'RAM & Memory', 'short' => 'RAM', 'img' => 'assets/parts/ram.svg', 'desc' => 'Memori: tipe DDR, kecepatan, kapasitas, dan latensi.',
            'cols' => ['speed' => 'Kecepatan', 'kit' => 'Kit', 'cap' => 'Total', 'cl' => 'CAS'],
            'filters' => ['ram' => 'Tipe RAM', 'minkap' => 'Kapasitas minimal', 'brand' => 'Brand']],
        'storage' => ['kat' => 'Storage', 'label' => 'SSD & Storage', 'short' => 'Storage', 'img' => 'assets/parts/storage.svg', 'desc' => 'Penyimpanan: kapasitas, jenis (NVMe/SATA/HDD), dan antarmuka.',
            'cols' => ['kind' => 'Jenis', 'cap' => 'Kapasitas', 'ff' => 'Form Factor', 'iface' => 'Antarmuka', 'cache' => 'Cache'],
            'filters' => ['varian' => 'Jenis', 'minkap' => 'Kapasitas minimal', 'brand' => 'Brand']],
        'psu' => ['kat' => 'PSU', 'label' => 'Power Supply (PSU)', 'short' => 'PSU', 'img' => 'assets/parts/psu.svg', 'desc' => 'Catu daya: watt, sertifikasi 80+, dan modularitas.',
            'cols' => ['watt' => 'Daya', 'eff' => 'Sertifikasi', 'modular' => 'Modular', 'type' => 'Tipe'],
            'filters' => ['varian' => 'Sertifikasi', 'minwatt' => 'Daya minimal', 'brand' => 'Brand']],
        'cooler' => ['kat' => 'Cooler', 'label' => 'CPU Cooler', 'short' => 'Cooler', 'img' => 'assets/parts/cooler.svg', 'desc' => 'Pendingin prosesor: air cooler & AIO liquid.',
            'cols' => ['kind' => 'Jenis', 'cap' => 'Est. Pendinginan', 'rpm' => 'Kecepatan Kipas', 'noise' => 'Kebisingan'],
            'filters' => ['varian' => 'Jenis', 'brand' => 'Brand']],
        'casing' => ['kat' => 'Casing', 'label' => 'Casing PC', 'short' => 'Casing', 'img' => 'assets/parts/casing.svg', 'desc' => 'Casing: tipe, form factor, panel samping, dan volume.',
            'cols' => ['type' => 'Tipe', 'ff' => 'Form Factor', 'side' => 'Panel Samping', 'vol' => 'Volume'],
            'filters' => ['ff' => 'Form Factor', 'brand' => 'Brand']],
    ];

    public static function slugOf(string $kat): string
    {
        foreach (self::CATS as $s => $c) { if ($c['kat'] === $kat) { return $s; } }
        return 'cpu';
    }

    public static function image(array $r): string
    {
        // hanya ilustrasi per kategori (foto produk dari API tidak dipakai)
        return self::CATS[self::slugOf($r['kategori'])]['img'];
    }

    public static function shape(array $r): array
    {
        $slug = self::slugOf($r['kategori']);
        $spec = (string)($r['spesifikasi_singkat'] ?? '');
        $specs = !empty($r['spek_json']) ? (json_decode($r['spek_json'], true) ?: []) : [];
        return [
            'id' => $r['kode_part'], 'cat' => $slug, 'catLabel' => self::CATS[$slug]['label'], 'brand' => $r['brand'],
            'produsen' => $r['produsen'] ?? $r['brand'], 'name' => $r['nama_part'], 'spec' => $spec,
            'pts' => array_slice(array_values(array_filter(array_map('trim', explode(',', $spec)))), 0, 3),
            'price' => (int)$r['harga'], 'pop' => (int)$r['popularitas'], 'skorG' => (int)$r['skor_gaming'], 'skorK' => (int)$r['skor_kreator'],
            'image' => self::image($r), 'specs' => (object)$specs, 'varian' => $r['varian'] ?? null,
            'socket' => $r['socket'] ?? null, 'ramType' => $r['tipe_ram'] ?? null, 'ff' => $r['form_factor'] ?? null,
            'sumber' => $r['sumber'] ?? 'contoh',
            'war' => ($r['sumber'] ?? '') === 'api' ? 'Harga estimasi, cek ketersediaan ke admin' : 'Garansi ' . ($r['garansi'] ?? '-'),
        ];
    }

    private static function csv($v): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string)$v)), 'strlen'));
    }

    /** Membangun WHERE + parameter dari query string. $priced: hanya komponen ber-harga. */
    public static function where(array $g, bool $priced, ?string $skip = null): array
    {
        $w = ["stok_status <> 'Habis'"]; $p = [];
        if ($priced) { $w[] = 'harga > 0'; }
        $slug = (string)($g['cat'] ?? '');
        if ($slug !== '' && $slug !== 'all') {
            if (!isset(self::CATS[$slug])) { throw new InvalidArgumentException('Kategori tidak dikenal'); }
            $w[] = 'kategori = ?'; $p[] = self::CATS[$slug]['kat'];
        }
        $in = function ($col, $key) use (&$w, &$p, $g, $skip) {
            if ($skip === $key) { return; }
            $v = self::csv($g[$key] ?? '');
            if ($v) { $w[] = "$col IN (" . implode(',', array_fill(0, count($v), '?')) . ')'; $p = array_merge($p, $v); }
        };
        $in('brand', 'brand'); $in('socket', 'socket'); $in('tipe_ram', 'ram'); $in('form_factor', 'ff'); $in('varian', 'varian');
        foreach (preg_split('/\s+/', trim(str_replace(['%', '_'], ' ', (string)($g['q'] ?? '')))) as $t) {
            if ($t === '') { continue; }
            $w[] = '(nama_part LIKE ? OR brand LIKE ? OR spesifikasi_singkat LIKE ?)';
            $like = '%' . mb_substr($t, 0, 40) . '%'; array_push($p, $like, $like, $like);
        }
        if (isset($g['min_price']) && $g['min_price'] !== '') { $w[] = 'harga >= ?'; $p[] = (int)$g['min_price']; }
        if (isset($g['max_price']) && $g['max_price'] !== '') { $w[] = 'harga <= ?'; $p[] = (int)$g['max_price']; }
        if (isset($g['minkap']) && $g['minkap'] !== '') { $w[] = 'kapasitas >= ?'; $p[] = (int)$g['minkap']; }
        if (isset($g['minwatt']) && $g['minwatt'] !== '') { $w[] = 'watt_tdp >= ?'; $p[] = (int)$g['minwatt']; }
        return [implode(' AND ', $w), $p];
    }

    public static function search(PDO $db, array $g, bool $priced): array
    {
        [$w, $p] = self::where($g, $priced);
        $sorts = [
            'pop' => 'popularitas DESC, (skor_gaming + skor_kreator) DESC, harga ASC',
            'low' => '(harga = 0), harga ASC', 'high' => 'harga DESC',
            'az' => 'nama_part ASC', 'za' => 'nama_part DESC', 'brand' => 'brand ASC, nama_part ASC',
            'cap' => 'kapasitas DESC, nama_part ASC', 'watt' => 'watt_tdp DESC, nama_part ASC',
            'score' => '(skor_gaming + skor_kreator) DESC, nama_part ASC',
        ];
        $order = $sorts[$g['sort'] ?? 'pop'] ?? $sorts['pop'];
        $per = max(1, min(100, (int)($g['per'] ?? 24)));
        $c = $db->prepare("SELECT COUNT(*) FROM komponen WHERE $w"); $c->execute($p);
        $total = (int)$c->fetchColumn();
        $pages = max(1, (int)ceil($total / $per));
        $page = max(1, min($pages, (int)($g['page'] ?? 1)));
        $off = ($page - 1) * $per;
        $st = $db->prepare("SELECT * FROM komponen WHERE $w ORDER BY $order, id_part LIMIT $per OFFSET $off");
        $st->execute($p);
        return ['total' => $total, 'page' => $page, 'pages' => $pages, 'per' => $per,
                'items' => array_map([self::class, 'shape'], $st->fetchAll())];
    }

    /** Opsi filter (dengan jumlah) untuk satu kategori / semua. Tiap facet dihitung dengan mengabaikan filternya sendiri. */
    public static function facets(PDO $db, array $g, bool $priced): array
    {
        $out = [];
        $cols = ['brand' => 'brand', 'socket' => 'socket', 'ram' => 'tipe_ram', 'ff' => 'form_factor', 'varian' => 'varian'];
        foreach ($cols as $key => $col) {
            [$w, $p] = self::where($g, $priced, $key);
            $st = $db->prepare("SELECT $col AS v, COUNT(*) AS n FROM komponen WHERE $w AND $col IS NOT NULL AND $col <> '' GROUP BY $col ORDER BY n DESC, v ASC LIMIT 60");
            $st->execute($p);
            $out[$key] = array_map(function ($r) { return ['v' => $r['v'], 'n' => (int)$r['n']]; }, $st->fetchAll());
        }
        [$w, $p] = self::where(array_diff_key($g, ['min_price' => 1, 'max_price' => 1]), $priced);
        $st = $db->prepare("SELECT MIN(harga) AS lo, MAX(harga) AS hi FROM komponen WHERE $w AND harga > 0"); $st->execute($p);
        $r = $st->fetch();
        $out['price'] = ['min' => (int)($r['lo'] ?? 0), 'max' => (int)($r['hi'] ?? 0)];
        return $out;
    }

    public static function meta(PDO $db): array
    {
        $cats = [];
        $st = $db->query("SELECT kategori, COUNT(*) AS n, SUM(CASE WHEN harga > 0 THEN 1 ELSE 0 END) AS np, MIN(CASE WHEN harga > 0 THEN harga END) AS lo
                          FROM komponen WHERE stok_status <> 'Habis' GROUP BY kategori");
        $stat = [];
        foreach ($st->fetchAll() as $r) { $stat[$r['kategori']] = $r; }
        $total = 0; $totalPriced = 0;
        foreach (self::CATS as $slug => $c) {
            $s = $stat[$c['kat']] ?? ['n' => 0, 'np' => 0, 'lo' => null];
            $total += (int)$s['n']; $totalPriced += (int)$s['np'];
            $cats[] = ['slug' => $slug, 'label' => $c['label'], 'short' => $c['short'], 'desc' => $c['desc'], 'image' => $c['img'], 'cols' => $c['cols'],
                       'filters' => $c['filters'], 'count' => (int)$s['n'], 'priced' => (int)$s['np'], 'minPrice' => $s['lo'] !== null ? (int)$s['lo'] : null];
        }
        $src = $db->query("SELECT COUNT(*) FROM komponen WHERE sumber = 'api' AND stok_status <> 'Habis'")->fetchColumn();
        return ['categories' => $cats, 'total' => $total, 'priced' => $totalPriced, 'fromApi' => (int)$src > 0];
    }
}
