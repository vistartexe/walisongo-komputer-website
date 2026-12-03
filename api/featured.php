<?php
// GET -> komponen unggulan (skor tertinggi yang ber-harga) per kategori, untuk beranda
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../lib/PartsCatalog.php';

run_api(function () {
    require_method('GET');
    $out = [];
    foreach (array_keys(PartsCatalog::CATS) as $slug) {
        $r = PartsCatalog::search(db(), ['cat' => $slug, 'sort' => 'score', 'per' => 3, 'min_price' => 100000], true);
        $out[$slug] = $r['items'];
    }
    json_out($out);
});
