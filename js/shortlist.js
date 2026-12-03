/* Daftar Pilihan komponen (katalog): simpan sementara di peramban, tampilkan di pop-up,
   lalu kirim ringkasannya ke admin Walisongo Komputer untuk konsultasi. Bukan keranjang belanja / pemesanan. */
(function () {
  var KEY = "ws_shortlist_v1", mem = [];
  function load() {
    try { var d = JSON.parse(localStorage.getItem(KEY) || "null"); if (Array.isArray(d)) { return d; } } catch (e) {}
    return mem;
  }
  function store(list) { mem = list; try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) {} }
  var list = load();

  function has(id) { return list.some(function (x) { return x.id === id; }); }
  function total() { return list.reduce(function (s, x) { return s + (x.price || 0); }, 0); }

  function add(p) {
    if (has(p.id)) { return false; }
    list.push({ id: p.id, name: p.name, brand: p.brand, cat: p.cat, catLabel: p.catLabel, price: p.price });
    store(list); sync(); return true;
  }
  function remove(id) { list = list.filter(function (x) { return x.id !== id; }); store(list); sync(); }
  function clear() { list = []; store(list); sync(); }

  /* ---------- UI ---------- */
  var fab, modal;
  function build() {
    fab = document.createElement("button");
    fab.type = "button"; fab.className = "sl-fab"; fab.id = "slFab";
    fab.innerHTML = '<svg class="i"><use href="#grid"></use></svg><span>Daftar Pilihan</span><b id="slCount">0</b>';
    document.body.appendChild(fab);
    modal = document.createElement("div");
    modal.className = "sl-modal"; modal.id = "slModal"; modal.hidden = true;
    modal.innerHTML = '<div class="sl-back" data-sl-close></div><div class="sl-box" role="dialog" aria-modal="true" aria-labelledby="slTitle">' +
      '<div class="sl-head"><div><h2 id="slTitle">Daftar Komponen Pilihan</h2><p>Komponen yang Anda tandai dari katalog. Harga bersifat estimasi.</p></div>' +
      '<button type="button" class="sl-x" data-sl-close aria-label="Tutup">&times;</button></div>' +
      '<div class="sl-body" id="slBody"></div>' +
      '<div class="sl-foot"><div class="sl-total"><small>Total estimasi</small><b id="slTotal">Rp 0</b></div>' +
      '<div class="sl-acts"><button type="button" class="btn out" id="slClear">Kosongkan</button>' +
      '<a href="#" class="btn dark" id="slWa"><svg class="i"><use href="#chat"></use></svg>Konsultasi ke Admin</a></div></div></div>';
    document.body.appendChild(modal);
  }

  function renderModal() {
    var body = document.getElementById("slBody");
    if (!list.length) {
      body.innerHTML = '<div class="sl-empty"><b>Daftar masih kosong.</b><p>Tekan &ldquo;Tambah ke Daftar&rdquo; pada komponen di katalog untuk mengumpulkan pilihan Anda di sini.</p></div>';
    } else {
      body.innerHTML = '<ul class="sl-list">' + list.map(function (x) {
        return '<li><img src="' + WS.FALLBACK[x.cat] + '" alt=""><div class="sl-it"><small>' + WS.esc(x.catLabel.replace(/ \(.*\)/, "")) + " · " + WS.esc(x.brand) + "</small><b>" + WS.esc(x.name) +
          '</b></div><div class="sl-pr">' + WS.rp(x.price) + '</div><button type="button" class="sl-rm" data-sl-rm="' + WS.esc(x.id) + '" aria-label="Hapus ' + WS.esc(x.name) + '">&times;</button></li>';
      }).join("") + "</ul>";
    }
    document.getElementById("slTotal").textContent = WS.rp(total());
    var wa = document.getElementById("slWa");
    wa.classList.toggle("is-disabled", !list.length);
    wa.setAttribute("data-wa", "Halo admin Walisongo Komputer, saya ingin berkonsultasi tentang daftar komponen pilihan dari katalog:\n" +
      list.map(function (x, i) { return (i + 1) + ". " + x.catLabel.replace(/ \(.*\)/, "") + ": " + x.name + " (" + WS.rp(x.price) + ")"; }).join("\n") +
      "\nTotal estimasi: " + WS.rp(total()) + "\nMohon masukan apakah kombinasi ini sudah cocok dan kompatibel.");
  }

  function sync() {
    if (!fab) { return; }
    document.getElementById("slCount").textContent = list.length;
    fab.classList.toggle("has", list.length > 0);
    Array.prototype.forEach.call(document.querySelectorAll("[data-sl-add]"), mark);
    if (!modal.hidden) { renderModal(); }
  }
  function mark(btn) {
    var on = has(btn.getAttribute("data-sl-add"));
    btn.classList.toggle("is-on", on);
    btn.innerHTML = on ? '<svg class="i"><use href="#ok"></use></svg>Di Daftar' : '<svg class="i"><use href="#plus"></use></svg>Tambah ke Daftar';
  }
  function open() { renderModal(); modal.hidden = false; document.body.classList.add("sl-lock"); }
  function close() { modal.hidden = true; document.body.classList.remove("sl-lock"); fab.focus(); }

  document.addEventListener("click", function (e) {
    if (e.target.closest("#slFab")) { open(); return; }
    if (e.target.closest("[data-sl-close]")) { close(); return; }
    var rm = e.target.closest("[data-sl-rm]");
    if (rm) { remove(rm.getAttribute("data-sl-rm")); return; }
    if (e.target.closest("#slClear")) { clear(); return; }
    if (e.target.closest("#slWa.is-disabled")) { e.preventDefault(); e.stopImmediatePropagation(); WS.toast("Tambahkan komponen ke daftar terlebih dahulu.", true); }
  }, true);
  document.addEventListener("keydown", function (e) { if (e.key === "Escape" && modal && !modal.hidden) { close(); } });

  build(); sync();
  window.WSList = { add: add, remove: remove, has: has, mark: mark, sync: sync };
})();
