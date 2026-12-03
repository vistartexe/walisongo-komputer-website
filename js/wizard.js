/* Wizard rekomendasi: tiap langkah = satu halaman. State disimpan di sessionStorage (cadangan: window.name),
   progress bar + indikator langkah di bagian atas, validasi per langkah, dan pengiriman ke sistem pakar. */
(function () {
  var $ = function (s) { return document.querySelector(s); };
  var $$ = function (s) { return Array.prototype.slice.call(document.querySelectorAll(s)); };

  var STEPS = [
    { n: 1, file: "recommendation.html",   label: "Komponen" },
    { n: 2, file: "recommendation-2.html", label: "Beban Kerja" },
    { n: 3, file: "recommendation-3.html", label: "Budget" },
    { n: 4, file: "recommendation-4.html", label: "Prioritas" },
    { n: 5, file: "recommendation-5.html", label: "Platform" },
    { n: 6, file: "recommendation-6.html", label: "Ringkasan" }
  ];
  var TOTAL = STEPS.length;
  var PARTS = [
    { s: "CPU", slug: "cpu", t: "Processor (CPU)" }, { s: "VGA", slug: "gpu", t: "Kartu Grafis (VGA/GPU)" },
    { s: "RAM", slug: "ram", t: "RAM (Memory)" }, { s: "Mobo", slug: "motherboard", t: "Motherboard" },
    { s: "SSD", slug: "storage", t: "Storage (SSD / HDD)" }, { s: "PSU", slug: "psu", t: "Power Supply (PSU)" },
    { s: "Cooler", slug: "cooler", t: "Cooler / Pendingin" }, { s: "Casing", slug: "casing", t: "Casing PC" }
  ];
  var LAB = {
    work: { desain: "Desain Grafis & Video 4K", gaming: "Gaming & Streaming", "3d": "Arsitektur, 3D Render & AI", kantor: "Kantor, Kuliah & Multitasking" },
    budget: { lt5: "< 5 Juta", "5-10": "5 - 10 Juta", "10-18": "10 - 18 Juta", "18-28": "18 - 28 Juta", gt28: "> 28 Juta" },
    prio: { performa: "Performa Maksimal & Kompatibel", upgrade: "Siap Upgrade Jangka Panjang", efisien: "Efisiensi Daya & Suhu Dingin", hemat: "Budget Saver (Nilai Terbaik)" },
    brand: { bebas: "Rekomendasi Bebas Bottleneck", "intel-nvidia": "Prioritas Intel + NVIDIA", amd: "Prioritas Full AMD" }
  };
  var SW_DEFAULT = {
    desain: ["Premiere, PS", "After Effects"], gaming: ["Game AAA, Esports"],
    "3d": ["Blender, 3ds Max", "AutoCAD, SketchUp"], kantor: []
  };
  var KEY = "ws_rec_v1";

  /* ---------- penyimpanan ---------- */
  function fresh() {
    return { parts: PARTS.map(function (p) { return p.s; }), work: "desain", sw: SW_DEFAULT.desain.slice(), swTouched: false,
             budget: "10-18", exact: 0, prio: "performa", brand: "bebas", done: {} };
  }
  function read() {
    var raw = null;
    try { raw = sessionStorage.getItem(KEY); } catch (e) {}
    if (!raw && window.name.indexOf(KEY + ":") === 0) { raw = window.name.slice(KEY.length + 1); }
    try { var d = raw ? JSON.parse(raw) : null; return d && d.parts ? Object.assign(fresh(), d) : fresh(); } catch (e) { return fresh(); }
  }
  var S = read();
  function save() {
    var raw = JSON.stringify(S);
    try { sessionStorage.setItem(KEY, raw); } catch (e) {}
    window.name = KEY + ":" + raw;
  }
  function reset() {
    S = fresh(); save();
  }

  /* ---------- validasi ---------- */
  function valid(n) {
    if (n === 1) { return S.parts.length > 0 ? "" : "Pilih minimal satu komponen untuk dicarikan rekomendasi."; }
    if (n === 3) {
      if (S.exact && (S.exact < 500000 || S.exact > 500000000)) { return "Budget spesifik harus antara Rp 500.000 dan Rp 500.000.000."; }
      if (!S.exact && !LAB.budget[S.budget]) { return "Pilih salah satu rentang budget atau isi budget spesifik."; }
    }
    return "";
  }
  function firstIncomplete(before) {
    for (var i = 1; i < before; i++) { if (!S.done[i]) { return i; } }
    return 0;
  }

  /* ---------- progress bar & indikator langkah ---------- */
  var cur = parseInt(document.body.getAttribute("data-step"), 10) || 1;

  function renderProgress() {
    var host = $("#wzProgress");
    if (!host) { return; }
    var doneN = 0;
    STEPS.forEach(function (s) { if (S.done[s.n] && s.n !== cur) { doneN++; } });
    if (!valid(cur) && !firstIncomplete(cur)) { doneN++; }   // langkah aktif dihitung bila terisi lengkap
    var pct = Math.round(doneN / TOTAL * 100);
    var items = STEPS.map(function (s) {
      var st = s.n === cur ? "now" : (S.done[s.n] ? "done" : "todo");
      var inner = '<i>' + (st === "done" ? "&#10003;" : s.n) + "</i><span>" + s.label + "</span>";
      var can = st !== "todo";
      return '<li class="' + st + '"' + (s.n === cur ? ' aria-current="step"' : "") + ">" +
        (can ? '<a href="' + s.file + '">' + inner + "</a>" : '<span class="wz-dis" title="Selesaikan langkah sebelumnya dahulu">' + inner + "</span>") + "</li>";
    }).join("");
    host.innerHTML =
      '<div class="wrap wz-pwrap"><div class="wz-ptop"><b>Langkah ' + cur + " dari " + TOTAL + " <em>· " + STEPS[cur - 1].label + "</em></b>" +
      '<span class="wz-pct" id="wzPct">' + pct + '% terisi</span></div>' +
      '<div class="wz-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + pct + '" aria-label="Progres kuesioner"><i style="width:' + pct + '%"></i></div>' +
      '<ol class="wz-steps">' + items + "</ol></div>";
  }

  /* ---------- muat state ke form ---------- */
  function applyToForm() {
    $$('input[name="part"]').forEach(function (i) { i.checked = S.parts.indexOf(i.dataset.s) > -1; });
    $$('input[name="work"]').forEach(function (i) { i.checked = i.dataset.v === S.work; });
    $$('input[name="sw"]').forEach(function (i) { i.checked = S.sw.indexOf(i.dataset.s) > -1; });
    $$('input[name="budget"]').forEach(function (i) { i.checked = !S.exact && i.dataset.v === S.budget; });
    $$('input[name="prio"]').forEach(function (i) { i.checked = i.dataset.v === S.prio; });
    $$('input[name="brand"]').forEach(function (i) { i.checked = i.dataset.v === S.brand; });
    var ex = $("#budgetExact"); if (ex) { ex.value = S.exact || ""; }
  }

  function showError(msg) {
    var e = $("#wzError");
    if (!e) { return; }
    e.textContent = msg || ""; e.hidden = !msg;
    var n = $("#wzNext"); if (n) { n.classList.toggle("is-disabled", !!msg); n.setAttribute("aria-disabled", msg ? "true" : "false"); }
  }

  /* ---------- budget (langkah 3) ---------- */
  var minCost = null;
  function updateBudgetUi() {
    if (!$("#cur")) { return; }
    var label = S.exact ? WS.rp(S.exact) : (LAB.budget[S.budget] || "-");
    var chip = $('input[name="budget"][data-v="' + S.budget + '"]');
    $("#cur").textContent = label;
    $("#rangeMid").textContent = S.exact ? "Budget spesifik: " + WS.rp(S.exact)
      : (chip ? "Rp " + label.replace(/^[<>] /, "") + " (sekitar Rp " + chip.dataset.mid + " Juta)" : "Belum memilih");
    $("#fill").style.width = (S.exact ? Math.min(95, Math.max(5, S.exact / 40000000 * 100)) : (chip && !S.exact ? chip.dataset.pct : 0)) + "%";
    var note = $("#minNote");
    if (note && minCost) {
      var b = S.exact || ({ lt5: 5e6, "5-10": 1e7, "10-18": 1.8e7, "18-28": 2.8e7, gt28: 4e7 }[S.budget] || 0);
      note.hidden = false;
      note.className = "wz-note " + (b && b < minCost ? "warn" : "ok");
      note.innerHTML = "<b>Perkiraan biaya minimum</b> untuk " + minCost.n + " komponen pilihan Anda dari database API: <b>" + WS.rp(minCost.sum) + "</b>. " +
        (b && b < minCost.sum ? "Budget Anda di bawah angka ini, sistem akan menampilkan konfigurasi minimum dengan penanda melebihi budget." : "Budget Anda mencukupi.");
    }
  }
  function loadMinCost() {
    if (!$("#minNote") && !$("#sMin")) { return; }
    WS.meta().then(function (m) {
      var sum = 0, n = 0;
      m.categories.forEach(function (c) {
        var p = PARTS.filter(function (x) { return x.slug === c.slug; })[0];
        if (p && S.parts.indexOf(p.s) > -1 && c.minPrice) { sum += c.minPrice; n++; }
      });
      minCost = n ? { sum: sum, n: n } : null;
      updateBudgetUi();
      var sm = $("#sMin"); if (sm && minCost) { sm.textContent = "Perkiraan biaya minimum untuk " + minCost.n + " komponen: " + WS.rp(minCost.sum) + " (data API)"; }
    }).catch(function () {});
  }

  /* ---------- langkah 1: jumlah komponen dari API ---------- */
  function fillPartMeta() {
    var ph = $$("[data-meta]");
    if (!ph.length) { return; }
    WS.meta().then(function (m) {
      m.categories.forEach(function (c) {
        $$('[data-meta="' + c.slug + '"]').forEach(function (el) { el.textContent = c.priced ? c.priced.toLocaleString("id-ID") + " komponen" + (c.minPrice ? " • mulai " + WS.rpShort(c.minPrice) : "") : "Belum ada data"; });
        $$('[data-thumb="' + c.slug + '"]').forEach(function (el) { el.innerHTML = WS.imgByItem(c.image, c.slug, c.label, "wz-thumb-img"); });
      });
    }).catch(function () {});
  }
  function partCount() {
    var e = $("#partCount");
    if (e) { e.textContent = S.parts.length + " dari " + PARTS.length + " komponen dipilih" + (S.parts.length === PARTS.length ? " (PC lengkap)" : ""); }
  }

  /* ---------- langkah 6: ringkasan ---------- */
  function renderSummary() {
    if (!$("#sPart")) { return; }
    var names = PARTS.filter(function (p) { return S.parts.indexOf(p.s) > -1; }).map(function (p) { return p.t.replace(/ \(.*\)/, ""); });
    $("#sPart").textContent = S.parts.length === PARTS.length ? "PC lengkap (8 komponen)" : (names.join(", ") || "-");
    $("#sCount").textContent = S.parts.length + " dari " + PARTS.length + " komponen";
    $("#sWork").textContent = LAB.work[S.work] || "-";
    $("#sSw").textContent = S.sw.length ? S.sw.length + " software dipilih" : "Belum ada software";
    $("#sBud").textContent = S.exact ? WS.rp(S.exact) : (LAB.budget[S.budget] || "-");
    $("#sBudS").textContent = S.exact ? "Budget spesifik" : "Rentang budget";
    $("#sPrio").textContent = LAB.prio[S.prio] || "-";
    $("#sBrand").textContent = LAB.brand[S.brand] || "-";
    var filled = 0; for (var i = 1; i <= 5; i++) { if (S.done[i] && !valid(i)) { filled++; } }
    $("#sFilled").textContent = filled + "/5 Terisi";
    $("#sReady").hidden = filled < 5;
    $("#sNotReady").hidden = filled >= 5;
  }

  function submit(btn) {
    var bad = 0; for (var i = 1; i <= 5; i++) { if (!S.done[i] || valid(i)) { bad = i; break; } }
    if (bad) { location.href = STEPS[bad - 1].file; return; }
    var payload = { parts: S.parts, work: S.work, budget: S.budget, budget_exact: S.exact || 0, prio: S.prio, brand: S.brand, sw: S.sw };
    var old = btn.innerHTML;
    btn.classList.add("is-disabled"); btn.textContent = "Sistem pakar sedang menganalisis…";
    WS.api("api/recommend.php", payload).then(function (d) {
      S.done[6] = true; save();
      location.href = WS.url("result.html?k=" + encodeURIComponent(d.token));
    }).catch(function (err) {
      WS.toast(err.message, true);
      btn.innerHTML = old; btn.classList.remove("is-disabled");
    });
  }

  /* ---------- event ---------- */
  document.addEventListener("change", function (e) {
    var t = e.target, n = t.name;
    if (n === "part") { S.parts = $$('input[name="part"]:checked').map(function (x) { return x.dataset.s; }); partCount(); }
    else if (n === "work") {
      S.work = t.dataset.v;
      if (!S.swTouched) { S.sw = (SW_DEFAULT[S.work] || []).slice(); $$('input[name="sw"]').forEach(function (i) { i.checked = S.sw.indexOf(i.dataset.s) > -1; }); }
    }
    else if (n === "sw") { S.sw = $$('input[name="sw"]:checked').map(function (x) { return x.dataset.s; }); S.swTouched = true; }
    else if (n === "budget") { S.budget = t.dataset.v; S.exact = 0; var ex = $("#budgetExact"); if (ex) { ex.value = ""; } updateBudgetUi(); }
    else if (n === "prio") { S.prio = t.dataset.v; }
    else if (n === "brand") { S.brand = t.dataset.v; }
    else { return; }
    save(); showError(valid(cur)); renderProgress();
  });

  var ex = $("#budgetExact");
  if (ex) { ex.addEventListener("input", function () {
    var v = parseInt(ex.value, 10); S.exact = v > 0 ? v : 0;
    if (S.exact) { $$('input[name="budget"]').forEach(function (r) { r.checked = false; }); }
    else if (!S.budget || !LAB.budget[S.budget]) { S.budget = "10-18"; var d = $('input[name="budget"][data-v="10-18"]'); if (d) { d.checked = true; } }
    else { var c = $('input[name="budget"][data-v="' + S.budget + '"]'); if (c) { c.checked = true; } }
    save(); updateBudgetUi(); showError(valid(cur)); renderProgress();
  }); }

  document.addEventListener("click", function (e) {
    var a = e.target.closest("#all");
    if (a) { S.parts = PARTS.map(function (p) { return p.s; }); applyToForm(); partCount(); save(); showError(""); renderProgress(); return; }
    if (e.target.closest("#none")) { S.parts = []; applyToForm(); partCount(); save(); showError(valid(cur)); renderProgress(); return; }
    if (e.target.closest("#wzReset")) { e.preventDefault(); reset(); location.href = STEPS[0].file; return; }
    var nx = e.target.closest("#wzNext");
    if (nx) {
      e.preventDefault();
      if (nx.classList.contains("is-disabled")) { return; }
      var err = valid(cur);
      if (err) { showError(err); WS.toast(err, true); return; }
      if (nx.id === "wzNext" && nx.dataset.submit) { submit(nx); return; }
      S.done[cur] = true; save(); location.href = STEPS[cur].file;
      return;
    }
    if (e.target.closest("#wzBack")) { save(); }
  });

  /* ---------- form kode rekomendasi (langkah 1) ---------- */
  var codeForm = $("#wzCodeForm");
  if (codeForm) {
    codeForm.addEventListener("submit", function (e) {
      e.preventDefault();
      var raw = $("#codeInput").value.trim(), err = $("#codeErr");
      var m = raw.match(/[?&]k=([A-Za-z0-9]+)/);           // izinkan menempel tautan lama
      var kode = (m ? m[1] : raw).toUpperCase().replace(/[^A-Z0-9]/g, "");
      var fail = function (t) { err.textContent = t; err.hidden = false; $("#codeInput").focus(); };
      if (kode.length < 6) { fail("Kode rekomendasi terdiri dari 8 karakter huruf/angka. Periksa kembali kode Anda."); return; }
      err.hidden = true;
      WS.api("api/result.php?k=" + encodeURIComponent(kode)).then(function () {
        location.href = WS.url("result.html?k=" + encodeURIComponent(kode));
      }).catch(function () { fail("Kode \u201C" + kode + "\u201D tidak ditemukan. Pastikan kode sudah benar."); });
    });
  }

  /* ---------- init ---------- */
  if (/[?&]reset=1/.test(location.search)) {   // klik "Rekomendasi" di navbar = mulai dari awal
    reset();
    if (history.replaceState) { history.replaceState(null, "", location.pathname); }
  }
  var gap = cur > 1 ? firstIncomplete(cur) : 0;
  if (gap) {
    try { sessionStorage.setItem("ws_rec_msg", "Selesaikan Langkah " + gap + " (" + STEPS[gap - 1].label + ") terlebih dahulu."); } catch (e) {}
    location.replace(STEPS[gap - 1].file);
    return;
  }
  try { var m = sessionStorage.getItem("ws_rec_msg"); if (m) { sessionStorage.removeItem("ws_rec_msg"); setTimeout(function () { WS.toast(m, true); }, 300); } } catch (e) {}

  var back = $("#wzBack");
  if (back) { back.setAttribute("href", cur > 1 ? STEPS[cur - 2].file : WS.url("index.html")); }
  applyToForm(); partCount(); fillPartMeta(); loadMinCost(); updateBudgetUi(); renderSummary();
  showError(valid(cur)); renderProgress();
})();
