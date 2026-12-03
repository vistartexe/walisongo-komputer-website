<?php
/**
 * Konfigurasi sumber API komponen PC.
 *
 * Sumber: "PC Part Dataset" (docyx/pc-part-dataset) - JSON terbuka per kategori,
 * diakses lewat CDN jsDelivr (tanpa API key). Ganti 'sources' bila ingin memakai
 * API lain yang memiliki format JSON serupa (daftar objek: name, price, ...).
 */
return [
    // Urutan dicoba satu per satu sampai berhasil. {file} diganti nama berkas kategori.
    'sources' => [
        'https://cdn.jsdelivr.net/gh/docyx/pc-part-dataset@main/data/json/{file}.json',
        'https://raw.githubusercontent.com/docyx/pc-part-dataset/main/data/json/{file}.json',
    ],
    // Kurs untuk mengubah harga USD pada dataset ke Rupiah, plus faktor pajak/margin toko.
    'usd_idr'      => 16500,
    'price_factor' => 1.0,
    'round_to'     => 10000,
    'timeout'      => 40,
    'cache_dir'    => __DIR__ . '/../dataset/api_cache',
    // kategori basis data => berkas pada API
    'files' => [
        'CPU' => 'cpu', 'GPU' => 'video-card', 'Motherboard' => 'motherboard', 'RAM' => 'memory',
        'Storage' => 'internal-hard-drive', 'PSU' => 'power-supply', 'Cooler' => 'cpu-cooler', 'Casing' => 'case',
    ],
];
