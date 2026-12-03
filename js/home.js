/* Beranda: angka statistik dan komponen unggulan per kategori diambil dari API. */
(function () {
  var $ = function (s) { return document.querySelector(s); };
  WS.meta().then(function (m) {
    var set = function (id, v) { var e = document.getElementById(id); if (e) { e.textContent = v; } };
    set("stTotal", m.total.toLocaleString("id-ID") + "+");
    set("stCats", m.categories.length);
    var lo = m.categories.map(function (c) { return c.minPrice; }).filter(Boolean);
    set("stFrom", lo.length ? WS.rpShort(Math.min.apply(null, lo)) : "-");
    return WS.api("api/featured.php").then(function (f) {
      var host = $("#featGrid"); if (!host) { return; }
      host.innerHTML = m.categories.map(function (c) {
        var top = (f[c.slug] || [])[0];
        return '<article class="card prod-lite"><a class="pl-media" href="db-comps/database-' + c.slug + '.html" aria-label="Database ' + WS.esc(c.short) + '">' +
          (top ? WS.img(top, "p-img") : WS.imgByItem(c.image, c.slug, c.label, "p-img")) + '<span class="p-badge">' + WS.esc(c.short) + "</span></a>" +
          '<div class="pl-body"><h3>' + WS.esc(c.label) + "</h3>" +
          (top ? '<p class="pl-top"><span>Skor tertinggi</span>' + WS.esc(top.name) + "</p>" : '<p class="pl-top">Belum ada data</p>') +
          '<div class="pl-foot"><span><b>' + c.priced.toLocaleString("id-ID") + "</b> komponen" + (c.minPrice ? " · mulai " + WS.rpShort(c.minPrice) : "") + "</span>" +
          '<a href="catalog.html?cat=' + c.slug + '">Lihat katalog →</a></div></div></article>';
      }).join("");
    });
  }).catch(function () {
    var host = $("#featGrid"); if (host) { host.innerHTML = '<p class="muted">Data komponen belum dapat dimuat. Pastikan server PHP & database aktif.</p>'; }
  });
})();
