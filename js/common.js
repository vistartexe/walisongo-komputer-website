/* Helper bersama: format rupiah, escape HTML, panggilan API, gambar komponen, toast. */
window.WS = (function () {
  // URL akar situs (folder induk dari js/), dihitung dari lokasi berkas ini agar halaman di subfolder tetap benar
  var ROOT = (function () {
    var el = document.currentScript || document.querySelector('script[src*="js/common.js"]');
    var s = el && el.src;
    return s ? s.replace(/js\/[^\/?#]*([?#].*)?$/, "") : "";
  })();
  function url(p) { return /^([a-z]+:)?\/\//i.test(p) || p.charAt(0) === "/" ? p : ROOT + p; }

  var FALLBACK = {
    cpu: url("assets/parts/cpu.svg"), gpu: url("assets/parts/gpu.svg"), ram: url("assets/parts/ram.svg"), motherboard: url("assets/parts/motherboard.svg"),
    storage: url("assets/parts/storage.svg"), psu: url("assets/parts/psu.svg"), cooler: url("assets/parts/cooler.svg"), casing: url("assets/parts/casing.svg")
  };

  function rp(n) { return "Rp " + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, "."); }
  function rpShort(n) {
    if (n >= 1e6) { return "Rp " + (n / 1e6).toFixed(n % 1e6 === 0 ? 0 : 1).replace(".", ",") + " jt"; }
    if (n >= 1e3) { return "Rp " + Math.round(n / 1e3) + " rb"; }
    return rp(n);
  }

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  // fetch JSON; melempar Error dengan pesan dari server bila gagal
  function api(u, body) {
    var opt = body === undefined ? {} : {
      method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(body)
    };
    return fetch(url(u), opt).then(function (r) {
      return r.text().then(function (txt) {
        var d;
        try { d = JSON.parse(txt); } catch (e) {
          throw new Error("Server tidak mengembalikan JSON. Pastikan halaman dibuka lewat http://localhost (PHP aktif), bukan file://");
        }
        if (!r.ok) { throw new Error(d.error || "Permintaan gagal (" + r.status + ")"); }
        return d;
      });
    });
  }

  var metaP;
  function meta() { return metaP || (metaP = api("api/meta.php")); }

  function qs(obj) {
    var p = new URLSearchParams();
    Object.keys(obj).forEach(function (k) {
      var v = obj[k];
      if (Array.isArray(v)) { v = v.join(","); }
      if (v !== "" && v != null && v !== false) { p.set(k, v); }
    });
    return p.toString();
  }

  function debounce(fn, ms) { var t; return function () { var a = arguments, c = this; clearTimeout(t); t = setTimeout(function () { fn.apply(c, a); }, ms); }; }

  // gambar komponen: selalu ilustrasi per kategori
  function img(p, cls) {
    var fb = FALLBACK[p.cat] || FALLBACK.cpu;
    return '<img class="' + (cls || "p-img") + '" src="' + fb + '" alt="' + esc(p.name) + '" loading="lazy" ' +
           "onerror=\"this.onerror=null;this.src='" + fb + "'\">";
  }
  function imgByItem(src, slug, alt, cls) {
    var fb = FALLBACK[slug] || FALLBACK.cpu;
    return '<img class="' + (cls || "p-img") + '" src="' + fb + '" alt="' + esc(alt) + '" loading="lazy" ' +
           "onerror=\"this.onerror=null;this.src='" + fb + "'\">";
  }

  var timer;
  function toast(msg, isErr) {
    var t = document.getElementById("ws-toast");
    if (!t) { t = document.createElement("div"); t.id = "ws-toast"; t.setAttribute("role", "status"); document.body.appendChild(t); }
    t.textContent = msg;
    t.className = "ws-toast show" + (isErr ? " err" : "");
    clearTimeout(timer);
    timer = setTimeout(function () { t.className = "ws-toast"; }, 4200);
  }

  return { root: ROOT, url: url, rp: rp, rpShort: rpShort, esc: esc, api: api, meta: meta, qs: qs, debounce: debounce, img: img, imgByItem: imgByItem, toast: toast, FALLBACK: FALLBACK };
})();
