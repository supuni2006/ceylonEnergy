// Extra custom scripts for Ceylon Energy & Engineering Services
document.addEventListener("DOMContentLoaded", function () {
  var mq = window.matchMedia("(max-width: 800px)");

  /* ---------- 1. Header buttons -> labeled bottom bar (mobile) ---------- */
  var fallbackNames = ["CRM", "Portal", "Solar Cal"];

  var found = Array.prototype.filter.call(
    document.querySelectorAll("header a, nav a, .navbar a"),
    function (a) {
      var t = a.textContent.trim();
      return t.indexOf("→") !== -1 || /^(CRM|Portal|Solar\s*Cal)\b/i.test(t);
    }
  ).slice(0, 3);

  if (found.length) {
    var bar = document.createElement("div");
    bar.className = "mobile-cta-bar";

    found.forEach(function (orig, i) {
      var label =
        orig.textContent.replace(/→/g, "").replace(/\s+/g, " ").trim() ||
        fallbackNames[i] ||
        "Open";

      var a = document.createElement("a");
      a.href = orig.getAttribute("href") || "#";
      if (orig.target) a.target = orig.target;
      if (orig.rel) a.rel = orig.rel;

      var text = document.createElement("span");
      text.textContent = label;
      var arrow = document.createElement("b");
      arrow.textContent = "→";

      a.appendChild(text);
      a.appendChild(arrow);
      bar.appendChild(a);

      orig.classList.add("cta-original"); // hidden on mobile by CSS
    });

    document.body.appendChild(bar);
  }

  /* ---------- 2. Badge: move into the hero card on mobile ---------- */
  var badge = document.querySelector(".hero-badge");
  var h1 = Array.prototype.filter.call(
    document.querySelectorAll("h1"),
    function (h) { return /Ceylon/i.test(h.textContent); }
  )[0];
  var home = badge ? badge.parentNode : null;

  function placeBadge() {
    if (!badge || !h1) return;
    var card = h1.parentNode;
    if (mq.matches) {
      if (badge.parentNode !== card) card.insertBefore(badge, card.firstChild);
    } else if (badge.parentNode !== home) {
      home.insertBefore(badge, home.firstChild);
    }
  }

  placeBadge();
  if (mq.addEventListener) mq.addEventListener("change", placeBadge);
  else mq.addListener(placeBadge);
});