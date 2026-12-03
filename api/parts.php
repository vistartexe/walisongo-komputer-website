<?php
// GET ?cat=&q=&brand=&socket=&ram=&ff=&varian=&min_price=&max_price=&minkap=&minwatt=&sort=&page=&per=&view=catalog|db&facets=1
// -> {total,page,pages,items[,facets]}  (view=db menyertakan komponen tanpa harga)
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../lib/PartsCatalog.php';

run_api(function () {
    require_method('GET');
    $priced = ($_GET['view'] ?? 'catalog') !== 'db';
    $res = PartsCatalog::search(db(), $_GET, $priced);
    if (!empty($_GET['facets'])) { $res['facets'] = PartsCatalog::facets(db(), $_GET, $priced); }
    json_out($res);
});
