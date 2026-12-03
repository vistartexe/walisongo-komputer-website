/* Halaman Database: overview (db-comps/database.html) dan tabel per kategori (database-<kategori>.html), data dari API. */
(function () {
  var $ = function (s) { return document.querySelector(s); };
  var slug = document.body.getAttribute("data-cat");

  /* ---------- overview ---------- */
  if (!slug) {
    WS.meta().then(function (m) {
      $("#dbTotal").textContent = m.total.toLocaleString("id-ID");
      $("#dbCats").innerHTML = m.categories.map(function (c) {
        return '<a class="db-card" href="database-' + c.slug + '.html"><div class="db-img">' + WS.imgByItem(c.image, c.slug, c.label, "p-img") + "</div><div><h3>" + WS.esc(c.label) +
          "</h3><p>" + WS.esc(c.desc) + '</p><div class="db-meta"><b>' + c.count.toLocaleString("id-ID") + "</b> data" + (c.minPrice ? " · mulai " + WS.rpShort(c.minPrice) : "") + "</div></div></a>";
      }).join("");
    }).catch(function (e) { $("#dbCats").innerHTML = '<div class="empty err"><b>Gagal memuat.</b><p>' + WS.esc(e.message) + "</p></div>"; });
    return;
  }

  /* ---------- tabel kategori ---------- */
  var META, C, S = { q: "", sort: "pop", page: 1, brand: "", socket: "", ram: "", ff: "", varian: "" };
  var FKEYS = ["varian", "socket", "ram", "ff", "brand"], id = 0;
  var SORTS = { name: ["az", "za"], brand: ["brand", "brand"], price: ["low", "high"], cap: ["cap", "cap"] };

  function load() {
    var my = ++id, q = { cat: slug, view: "db", per: 25, facets: 1, q: S.q, sort: S.sort, page: S.page };
    FKEYS.forEach(function (k) { q[k] = S[k]; });
    $("#tbl").classList.add("loading");
    WS.api("api/parts.php?" + WS.qs(q)).then(function (r) {
      if (my !== id) { return; }
      $("#tbl").classList.remove("loading");
      var f = r.facets, fh = "";
      FKEYS.forEach(function (k) {
        if (!C.filters[k] || !f[k].length) { return; }
        fh += '<label class="db-flt"><span>' + WS.esc(C.filters[k]) + '</span><select data-k="' + k + '"><option value="">Semua</option>' + f[k].map(function (o) {
          return '<option value="' + WS.esc(o.v) + '"' + (S[k] === o.v ? " selected" : "") + ">" + WS.esc(o.v) + " (" + o.n + ")</option>"; }).join("") + "</select></label>";
      });
      $("#dbFilters").innerHTML = fh;
      $("#dbCount").innerHTML = "<b>" + r.total.toLocaleString("id-ID") + "</b> data" + (r.pages > 1 ? " · halaman " + r.page + " dari " + r.pages : "");
      var cols = Object.keys(C.cols);
      var th = function (label, key, sortable) { var on = sortable && (S.sort === SORTS[key][0] || S.sort === SORTS[key][1]); return "<th" + (sortable ? ' class="srt' + (on ? " on" : "") + '" data-s="' + key + '"' : "") + ">" + label + (sortable ? ' <i aria-hidden="true">⇅</i>' : "") + "</th>"; };
      var head = "<tr><th></th>" + th("Produk", "name", true) + th("Brand", "brand", true) + cols.map(function (k) { return "<th>" + WS.esc(C.cols[k]) + "</th>"; }).join("") + th("Harga", "price", true) + "</tr>";
      var body = r.items.map(function (p) {
        return '<tr><td class="t-img">' + WS.img(p, "t-pic") + '</td><td class="t-name"><b>' + WS.esc(p.name) + "</b></td><td>" + WS.esc(p.brand) + "</td>" +
          cols.map(function (k) { return "<td>" + WS.esc(p.specs[k] != null ? p.specs[k] : "–") + "</td>"; }).join("") +
          '<td class="t-price">' + (p.price ? WS.rp(p.price) : '<span class="muted">Belum tersedia</span>') + "</td></tr>";
      }).join("");
      $("#tbl").innerHTML = "<thead>" + head + "</thead><tbody>" + (body || '<tr><td colspan="' + (cols.length + 4) + '" class="empty-row">Tidak ada data yang cocok.</td></tr>') + "</tbody>";
      var pg = [], a = Math.max(1, r.page - 2), b = Math.min(r.pages, r.page + 2);
      for (var i = a; i <= b; i++) { pg.push(i); }
      $("#pager").innerHTML = r.pages <= 1 ? "" : '<button data-p="' + (r.page - 1) + '"' + (r.page <= 1 ? " disabled" : "") + ">‹ Sebelumnya</button>" +
        (a > 1 ? '<button data-p="1">1</button><span>…</span>' : "") + pg.map(function (p) { return '<button data-p="' + p + '"' + (p === r.page ? ' class="on"' : "") + ">" + p + "</button>"; }).join("") +
        (b < r.pages ? '<span>…</span><button data-p="' + r.pages + '">' + r.pages + "</button>" : "") + '<button data-p="' + (r.page + 1) + '"' + (r.page >= r.pages ? " disabled" : "") + ">Berikutnya ›</button>";
    }).catch(function (e) { if (my === id) { $("#tbl").classList.remove("loading"); $("#tbl").innerHTML = '<tbody><tr><td class="empty-row">Gagal memuat: ' + WS.esc(e.message) + "</td></tr></tbody>"; } });
  }

  document.addEventListener("click", function (e) {
    var p = e.target.closest("#pager button");
    if (p && !p.disabled) { S.page = parseInt(p.dataset.p, 10); load(); $("#dbTop").scrollIntoView({ behavior: "smooth" }); return; }
    var th = e.target.closest("th.srt");
    if (th) { var pair = SORTS[th.dataset.s]; S.sort = S.sort === pair[0] ? pair[1] : pair[0]; if (th.dataset.s === "brand" || th.dataset.s === "cap") { S.sort = pair[0]; } S.page = 1; load(); }
  });
  document.addEventListener("change", function (e) {
    var k = e.target.dataset && e.target.dataset.k;
    if (k) { S[k] = e.target.value; S.page = 1; load(); }
    else if (e.target.id === "dbSort") { S.sort = e.target.value; S.page = 1; load(); }
  });
  document.addEventListener("input", WS.debounce(function (e) { if (e.target.id === "dbQ") { S.q = e.target.value.trim(); S.page = 1; load(); } }, 350));

  WS.meta().then(function (m) {
    META = m; C = m.categories.filter(function (c) { return c.slug === slug; })[0];
    if (!C) { return; }
    $("#dbImg").innerHTML = WS.imgByItem(C.image, C.slug, C.label, "p-img");
    $("#dbTotalCat").textContent = C.count.toLocaleString("id-ID") + " data · " + C.priced.toLocaleString("id-ID") + " ber-harga";
    if (!C.count) { $("#tbl").innerHTML = '<tbody><tr><td class="empty-row">Belum ada data. Jalankan <code>php db/sync_parts.php</code>.</td></tr></tbody>'; return; }
    load();
  }).catch(function (e) { $("#tbl").innerHTML = '<tbody><tr><td class="empty-row">' + WS.esc(e.message) + "</td></tr></tbody>"; });
})();
