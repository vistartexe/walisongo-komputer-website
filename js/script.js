/* Fungsi bersama: tautan WhatsApp, peta toko, dan navigasi (dropdown Database + menu mobile).
   GANTI nomor dan alamat di bawah ini dengan data toko yang sebenarnya. */

var WA_NUMBER = "6281290242008";
var MAP_QUERY = "Jl. Prof. Dr. Hamka, Tambakaji, Ngaliyan, Kota Semarang";

function waLink(text) {
  return "https://wa.me/" + WA_NUMBER + "?text=" + encodeURIComponent(text);
}

document.addEventListener("click", function (e) {
  var wa = e.target.closest("[data-wa]");
  if (wa) {
    e.preventDefault();
    window.open(waLink(wa.getAttribute("data-wa")), "_blank", "noopener");
    return;
  }
  var map = e.target.closest("[data-map]");
  if (map) {
    e.preventDefault();
    window.open("https://www.google.com/maps/search/?api=1&query=" + encodeURIComponent(MAP_QUERY), "_blank", "noopener");
    return;
  }

  // dropdown Database: klik/ketuk pada layar sentuh membuka menu, klik di luar menutup
  var dd = document.querySelector(".dd");
  var tg = e.target.closest(".dd-caret");
  if (dd && tg) { e.preventDefault(); var o = dd.classList.toggle("open"); tg.setAttribute("aria-expanded", o); return; }
  if (dd && !e.target.closest(".dd")) { dd.classList.remove("open"); var c = dd.querySelector(".dd-caret"); if (c) { c.setAttribute("aria-expanded", "false"); } }

  // menu mobile
  var nt = e.target.closest(".nav-toggle");
  if (nt) { var open = document.body.classList.toggle("nav-open"); nt.setAttribute("aria-expanded", open); }
});

document.addEventListener("keydown", function (e) {
  if (e.key === "Escape") {
    var dd = document.querySelector(".dd");
    if (dd) { dd.classList.remove("open"); }
    document.body.classList.remove("nav-open");
  }
});
