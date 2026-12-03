<?php
require_once __DIR__ . '/PartsNormalizer.php';

/** Mengambil data komponen dari API, menormalkan, dan menyimpannya ke tabel `komponen`. */
class PartsSync
{
    private $cfg;
    private $log;

    public function __construct(array $cfg, callable $log = null)
    {
        $this->cfg = $cfg;
        $this->log = $log ?: function ($m) {};
    }

    private function say(string $m): void { call_user_func($this->log, $m); }

    /** Ambil JSON satu berkas: API -> cache. */
    public function fetch(string $file, bool $offline = false): array
    {
        $dir = $this->cfg['cache_dir'];
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        $cache = rtrim($dir, '/\\') . '/' . $file . '.json';
        if (!$offline) {
            foreach ($this->cfg['sources'] as $tpl) {
                $url = str_replace('{file}', $file, $tpl);
                $body = $this->http($url);
                if ($body === null) { $this->say("  gagal: $url"); continue; }
                $d = json_decode($body, true);
                $list = $this->listOf($d);
                if ($list) { @file_put_contents($cache, $body); $this->say("  ok   : $url (" . count($list) . ' rekaman)'); return $list; }
                $this->say("  format tidak dikenali: $url");
            }
        }
        if (is_file($cache)) {
            $list = $this->listOf(json_decode((string)file_get_contents($cache), true));
            if ($list) { $this->say("  cache: $cache (" . count($list) . ' rekaman)'); return $list; }
        }
        return [];
    }

    private function listOf($d): array
    {
        if (!is_array($d)) { return []; }
        if (isset($d[0]) && is_array($d[0])) { return $d; }
        foreach (['data', 'items', 'results', 'parts', 'products'] as $k) {
            if (isset($d[$k]) && is_array($d[$k]) && isset($d[$k][0])) { return $d[$k]; }
        }
        return [];
    }

    private function http(string $url): ?string
    {
        $t = (int)$this->cfg['timeout'];
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => $t,
                CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_USERAGENT => 'WalisongoKomputer-Sync/1.0', CURLOPT_ENCODING => '']);
            $b = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
            return ($b !== false && $code === 200) ? $b : null;
        }
        $ctx = stream_context_create(['http' => ['timeout' => $t, 'header' => "User-Agent: WalisongoKomputer-Sync/1.0\r\n"]]);
        $b = @file_get_contents($url, false, $ctx);
        return $b === false ? null : $b;
    }

    /** Sinkronisasi penuh. Mengembalikan ringkasan per kategori. */
    public function run(PDO $db, bool $offline = false, array $only = []): array
    {
        $sum = []; $all = [];
        foreach ($this->cfg['files'] as $kat => $file) {
            if ($only && !in_array($kat, $only, true)) { continue; }
            $this->say("[$kat] ($file)");
            $raw = $this->fetch($file, $offline);
            if (!$raw) { $sum[$kat] = ['raw' => 0, 'error' => 'tidak ada data']; continue; }
            $rows = PartsNormalizer::category($kat, $raw, $this->cfg);
            $sum[$kat] = [
                'raw' => count($raw), 'disimpan' => count($rows),
                'berharga' => count(array_filter($rows, function ($r) { return $r['harga'] > 0; })),
                'utama' => count(array_filter($rows, function ($r) { return $r['utama']; })),
            ];
            $this->say(sprintf('  -> %d disimpan, %d punya harga, %d dipakai mesin pakar', $sum[$kat]['disimpan'], $sum[$kat]['berharga'], $sum[$kat]['utama']));
            $all[$kat] = $rows;
        }
        if (!$all) { throw new RuntimeException('Tidak ada data yang berhasil diambil dari API maupun cache.'); }
        $this->store($db, $all);
        return $sum;
    }

    private function store(PDO $db, array $all): void
    {
        $role = ['CPU' => 'Otak Komputasi', 'Motherboard' => 'Soket & Konektivitas', 'GPU' => 'Akselerasi Visual & AI', 'RAM' => 'Memori Multitasking',
                 'Storage' => 'Penyimpanan Cepat', 'PSU' => 'Suplai Daya Stabil', 'Cooler' => 'Pendingin Prosesor', 'Casing' => 'Sirkulasi Udara'];
        $db->beginTransaction();
        try {
            foreach (array_keys($all) as $kat) { $db->prepare("DELETE FROM komponen WHERE sumber = 'api' AND kategori = ?")->execute([$kat]); }
            $st = $db->prepare('INSERT INTO komponen (kode_part, kategori, label_peran, brand, nama_part, spesifikasi_singkat, harga, socket, tipe_ram,
                watt_tdp, stok_status, skor_gaming, skor_kreator, kapasitas, form_factor, igpu, garansi, popularitas, sumber, produsen, varian,
                spek_json, image_url, utama, grup) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            foreach ($all as $kat => $rows) {
                foreach ($rows as $r) {
                    $st->execute([$r['kode'], $kat, $role[$kat], mb_substr($r['brand'], 0, 40), mb_substr($r['nama'], 0, 200), mb_substr($r['spesifikasi'], 0, 300),
                        $r['harga'], $r['socket'], $r['tipe_ram'], $r['watt_tdp'], 'Stok Tersedia', $r['skor_gaming'], $r['skor_kreator'], $r['kapasitas'],
                        $r['form_factor'], $r['igpu'], 'Sesuai distributor', $r['popularitas'], 'api', mb_substr((string)$r['produsen'], 0, 40),
                        $r['varian'] !== null ? mb_substr((string)$r['varian'], 0, 40) : null, json_encode($r['spek'], JSON_UNESCAPED_UNICODE),
                        $r['image_url'], $r['utama'], mb_substr((string)$r['grup'], 0, 120)]);
                }
            }
            // data contoh lama dinonaktifkan bila kategori sudah terisi dari API
            foreach (array_keys($all) as $kat) {
                $n = $db->prepare("SELECT COUNT(*) FROM komponen WHERE sumber='api' AND utama=1 AND kategori=?");
                $n->execute([$kat]);
                if ((int)$n->fetchColumn() > 0) { $db->prepare("UPDATE komponen SET stok_status='Habis' WHERE sumber='contoh' AND kategori=?")->execute([$kat]); }
            }
            $db->commit();
        } catch (Throwable $e) { $db->rollBack(); throw $e; }
    }
}
