<?php
/**
 * Sinkronisasi data komponen lewat BROWSER (untuk hosting gratis tanpa terminal, mis. InfinityFree).
 * Selalu memakai cache dataset/api_cache (tanpa internet).
 *
 * Cara pakai:
 *   1. Ganti $KUNCI di bawah dengan kata sandi acak Anda sendiri.
 *   2. Buka:  https://domain-anda/db/sync_web.php?key=KUNCI_ANDA&only=CPU
 *      lalu ulangi untuk: GPU, Motherboard, RAM, Storage, PSU, Cooler, Casing (satu per satu agar tidak timeout).
 *   3. SETELAH SELESAI, HAPUS file ini dari hosting.
 */
$KUNCI = 'apigoesboom321';

header('Content-Type: text/plain; charset=utf-8');
if ($KUNCI === 'GANTI_DENGAN_KATA_SANDI_ACAK' || !isset($_GET['key']) || !hash_equals($KUNCI, (string)$_GET['key'])) {
    http_response_code(403); exit("Akses ditolak. Isi \$KUNCI di file ini lalu panggil dengan ?key=KUNCI\n");
}
@set_time_limit(300); @ini_set('memory_limit', '256M');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/PartsSync.php';

$cfg = require __DIR__ . '/../config/parts_api.php';
$only = isset($_GET['only']) ? array_filter(explode(',', $_GET['only'])) : [];
$sync = new PartsSync($cfg, function ($m) { echo $m, "\n"; @flush(); });
try {
    $sum = $sync->run(db(), true, $only);   // true = offline, pakai cache
} catch (Throwable $e) { http_response_code(500); exit('GAGAL: ' . $e->getMessage() . "\n"); }
echo "\nRingkasan:\n";
foreach ($sum as $k => $s) { echo str_pad($k, 12), json_encode($s), "\n"; }
echo "\nSelesai. Jika semua 8 kategori sudah dijalankan, HAPUS db/sync_web.php dari hosting.\n";
