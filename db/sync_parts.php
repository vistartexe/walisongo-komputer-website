<?php
/**
 * Sinkronisasi komponen dari API ke database.
 *   php db/sync_parts.php             -> ambil dari API (cadangan: cache dataset/api_cache)
 *   php db/sync_parts.php --offline   -> hanya pakai berkas cache lokal
 *   php db/sync_parts.php --only=CPU,GPU
 * Jadwalkan (cron / Task Scheduler) bila ingin data diperbarui berkala.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Jalankan lewat terminal: php db/sync_parts.php'); }
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/PartsSync.php';

$cfg = require __DIR__ . '/../config/parts_api.php';
$offline = in_array('--offline', $argv, true);
$only = [];
foreach ($argv as $a) { if (strpos($a, '--only=') === 0) { $only = array_filter(explode(',', substr($a, 7))); } }

$sync = new PartsSync($cfg, function ($m) { echo $m, PHP_EOL; });
try {
    $sum = $sync->run(db(), $offline, $only);
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
echo PHP_EOL, "Ringkasan:", PHP_EOL;
foreach ($sum as $k => $s) { echo str_pad($k, 12), json_encode($s), PHP_EOL; }
echo "Selesai. Buka situs dan cek halaman Katalog / Database.", PHP_EOL;
