/* Katalog: kategori, filter, pencarian, urutan, dan paginasi semuanya dari API (api/meta.php & api/parts.php). */
(function () {
  var $ = function (s) { return document.querySelector(s); };
  var META = null, CAT_ALL = { slug: "all", label: "Semua Komponen", filters: { brand: "Brand" } };
  var MULTI = ["brand", "socket", "ram", "ff", "varian"];
  var KAP_OPT = { gpu: [4, 8, 12, 16, 24], ram: [8, 16, 32, 64], storage: [250, 500, 1000, 2000, 4000] };
  var KAP_UNIT = { gpu: "GB", ram: "GB", storage: "GB" };
  var WATT_OPT = [450, 550, 650, 750, 850, 1000];
  var S = { cat: "all", q: "", sort: "pop", page: 1, min_price: "", max_price: "", minkap: "", minwatt: "" };
  MULTI.forEach(function (k) { S[k] = []; });
  var reqId = 0;

  function fromUrl() {
    var p = new URLSearchParams(location.search);
    Object.keys(S).forEach(function (k) {
      if (!p.has(k)) { return; }
      S[k] = MULTI.indexOf(k) > -1 ? p.get(k).split(",").filter(Boolean) : (k === "page" ? parseInt(p.get(k), 10) || 1 : p.get(k));
    });
  }
  function toUrl() {
    var o = {}; Object.keys(S).forEach(function (k) { if (S[k] && S[k].length !== 0 && !(k === "page" && S[k] === 1) && !(k === "cat" && S[k] === "all") && !(k === "sort" && S[k] === "pop")) { o[k] = S[k]; } });
    var q = WS.qs(o); history.replaceState(null, "", q ? "?" + q : location.pathname);
  }
  function cat() { return META.categories.filter(function (c) { return c.slug === S.cat; })[0] || CAT_ALL; }

  function renderTabs() {
    var tabs = [{ slug: "all", short: "Semua", priced: META.priced }].concat(META.categories);
    $("#catTabs").innerHTML = tabs.map(function (c) {
      return '<button type="button" class="cat-tab' + (c.slug === S.cat ? " on" : "") + '" data-cat="' + c.slug + '">' + WS.esc(c.short) + "<em>" + c.priced.toLocaleString("id-ID") + "</em></button>";
    }).join("");
  }

  function group(title, key, list) {
    if (!list || !list.length) { return ""; }
    return '<fieldset class="flt"><legend>' + WS.esc(title) + "</legend>" + list.map(function (o) {
      return '<label class="flt-opt"><input type="checkbox" data-k="' + key + '" value="' + WS.esc(o.v) + '"' + (S[key].indexOf(o.v) > -1 ? " checked" : "") + "><span>" + WS.esc(o.v) +
        "</span><em>" + o.n.toLocaleString("id-ID") + "</em></label>";
    }).join("") + "</fieldset>";
  }
  function selectGroup(title, key, opts, unit) {
    return '<fieldset class="flt"><legend>' + title + '</legend><select data-k="' + key + '" class="flt-sel"><option value="">Semua</option>' +
      opts.map(function (v) { return '<option value="' + v + '"' + (String(S[key]) === String(v) ? " selected" : "") + ">≥ " + v + " " + unit + "</option>"; }).join("") + "</select></fieldset>";
  }

  function renderFilters(f) {
    var c = cat(), h = "";
    var order = ["varian", "socket", "ram", "ff", "brand"];
    order.forEach(function (k) {
      if (c.filters && c.filters[k]) { h += group(c.filters[k], k, f[k]); }
    });
    if (c.filters && c.filters.minkap) { h += selectGroup(c.filters.minkap, "minkap", KAP_OPT[S.cat] || [], KAP_UNIT[S.cat] || ""); }
    if (c.filters && c.filters.minwatt) { h += selectGroup(c.filters.minwatt, "minwatt", WATT_OPT, "W"); }
    h += '<fieldset class="flt"><legend>Rentang Harga</legend><div class="flt-price"><input type="number" min="0" step="50000" id="fMin" placeholder="' +
      (f.price.min ? "Min " + f.price.min : "Min") + '" value="' + WS.esc(S.min_price) + '"><span>–</span><input type="number" min="0" step="50000" id="fMax" placeholder="' +
      (f.price.max ? "Maks " + f.price.max : "Maks") + '" value="' + WS.esc(S.max_price) + '"></div><small>' +
      (f.price.max ? "Tersedia " + WS.rpShort(f.price.min) + " – " + WS.rpShort(f.price.max) : "") + "</small></fieldset>";
    $("#filters").innerHTML = h;
  }

  var PARTS = {};
  function card(p) {
    PARTS[p.id] = p;
    return '<article class="part-card">' +
      '<div class="p-media">' + WS.img(p) + '<span class="p-badge">' + WS.esc(p.catLabel.replace(/ \(.*\)/, "")) + "</span></div>" +
      '<div class="p-body"><div class="p-brand">' + WS.esc(p.brand) + (p.produsen && p.produsen !== p.brand ? " · " + WS.esc(p.produsen) : "") + "</div>" +
      "<h3>" + WS.esc(p.name) + "</h3>" +
      "<ul>" + p.pts.map(function (t) { return "<li>" + WS.esc(t) + "</li>"; }).join("") + "</ul>" +
      '<div class="p-foot"><b>' + WS.rp(p.price) + '</b><button type="button" class="btn dark sm sl-add" data-sl-add="' + WS.esc(p.id) + '"></button></div></div></article>';
  }

  function pager(r) {
    if (r.pages <= 1) { $("#pager").innerHTML = ""; return; }
    var pages = [], a = Math.max(1, r.page - 2), b = Math.min(r.pages, r.page + 2);
    if (a > 1) { pages.push(1); if (a > 2) { pages.push("…"); } }
    for (var i = a; i <= b; i++) { pages.push(i); }
    if (b < r.pages) { if (b < r.pages - 1) { pages.push("…"); } pages.push(r.pages); }
    $("#pager").innerHTML = '<button data-p="' + (r.page - 1) + '"' + (r.page <= 1 ? " disabled" : "") + ">‹ Sebelumnya</button>" +
      pages.map(function (p) { return p === "…" ? "<span>…</span>" : '<button data-p="' + p + '"' + (p === r.page ? ' class="on" aria-current="page"' : "") + ">" + p + "</button>"; }).join("") +
      '<button data-p="' + (r.page + 1) + '"' + (r.page >= r.pages ? " disabled" : "") + ">Berikutnya ›</button>";
  }

  function load(scroll) {
    var id = ++reqId;
    $("#partGrid").classList.add("loading");
    var q = { cat: S.cat, q: S.q, sort: S.sort, page: S.page, per: 24, min_price: S.min_price, max_price: S.max_price, minkap: S.minkap, minwatt: S.minwatt, facets: 1 };
    MULTI.forEach(function (k) { q[k] = S[k]; });
    toUrl();
    WS.api("api/parts.php?" + WS.qs(q)).then(function (r) {
      if (id !== reqId) { return; }
      $("#partGrid").classList.remove("loading");
      renderFilters(r.facets);
      $("#count").innerHTML = "<b>" + r.total.toLocaleString("id-ID") + "</b> komponen" + (S.cat !== "all" ? " · " + WS.esc(cat().label) : "") + (r.pages > 1 ? " · halaman " + r.page + " dari " + r.pages : "");
      $("#partGrid").innerHTML = r.items.length ? r.items.map(card).join("") :
        '<div class="empty"><b>Tidak ada komponen yang cocok.</b><p>Ubah kata kunci atau longgarkan filter.</p><button type="button" class="btn dark" id="clear">Reset Filter</button></div>';
      Array.prototype.forEach.call(document.querySelectorAll("[data-sl-add]"), WSList.mark);
      pager(r);
      if (scroll) { $("#catTop").scrollIntoView({ behavior: "smooth", block: "start" }); }
    }).catch(function (e) {
      if (id !== reqId) { return; }
      $("#partGrid").classList.remove("loading");
      $("#partGrid").innerHTML = '<div class="empty err"><b>Gagal memuat data komponen.</b><p>' + WS.esc(e.message) + "</p></div>";
    });
  }

  function resetFilters() {
    MULTI.forEach(function (k) { S[k] = []; }); S.minkap = S.minwatt = S.min_price = S.max_price = ""; S.q = ""; $("#q").value = ""; S.page = 1;
  }

  document.addEventListener("click", function (e) {
    var ad = e.target.closest("[data-sl-add]");
    if (ad) { var pp = PARTS[ad.getAttribute("data-sl-add")]; if (pp) { if (WSList.has(pp.id)) { WSList.remove(pp.id); } else { WSList.add(pp); WS.toast(pp.name + " ditambahkan ke daftar pilihan."); } } return; }
    var t = e.target.closest(".cat-tab");
    if (t) { resetFilters(); S.cat = t.dataset.cat; renderTabs(); load(); return; }
    var pb = e.target.closest("#pager button");
    if (pb && !pb.disabled) { S.page = parseInt(pb.dataset.p, 10); load(true); return; }
    if (e.target.closest("#clear") || e.target.closest("#resetAll")) { resetFilters(); load(); }
  });
  document.addEventListener("change", function (e) {
    var t = e.target, k = t.dataset && t.dataset.k;
    if (k) {
      if (t.type === "checkbox") { var i = S[k].indexOf(t.value); if (t.checked && i < 0) { S[k].push(t.value); } else if (!t.checked && i > -1) { S[k].splice(i, 1); } }
      else { S[k] = t.value; }
      S.page = 1; load();
    } else if (t.id === "sortSel") { S.sort = t.value; S.page = 1; load(); }
  });
  document.addEventListener("input", WS.debounce(function (e) {
    if (e.target.id === "q") { S.q = e.target.value.trim(); S.page = 1; load(); }
    else if (e.target.id === "fMin" || e.target.id === "fMax") { S.min_price = $("#fMin").value; S.max_price = $("#fMax").value; S.page = 1; load(); }
  }, 350));

  fromUrl();
  $("#q").value = S.q; $("#sortSel").value = S.sort;
  WS.meta().then(function (m) {
    META = m;
    if (!m.total) { $("#partGrid").innerHTML = '<div class="empty err"><b>Database komponen masih kosong.</b><p>Jalankan <code>php db/sync_parts.php</code> untuk mengambil data dari API.</p></div>'; return; }
    renderTabs(); load();
  }).catch(function (e) { $("#partGrid").innerHTML = '<div class="empty err"><b>Tidak dapat terhubung ke server.</b><p>' + WS.esc(e.message) + "</p></div>"; });
})();
