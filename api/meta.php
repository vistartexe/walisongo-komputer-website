<?php
// GET -> daftar kategori (slug, label, kolom, filter, jumlah komponen, harga mulai) untuk navigasi, beranda, katalog, database
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../lib/PartsCatalog.php';

run_api(function () {
    require_method('GET');
    json_out(PartsCatalog::meta(db()));
});
