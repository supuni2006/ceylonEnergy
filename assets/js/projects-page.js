/* ==========================================================================
   Projects page
   --------------------------------------------------------------------------
   TO ADD NEW PHOTOS: copy the image into the matching folder, then add one
   line to the matching list below.

     assets/images/project-page/completed-sites/     -> PHOTOS.sites
     assets/images/project-page/completed-services/  -> PHOTOS.services

   The first photo in each list is used as the card's cover image.
   ========================================================================== */
(function () {
  "use strict";

  var SITES    = "assets/images/project-page/completed-sites/";
  var SERVICES = "assets/images/project-page/completed-services/";

  var PHOTOS = {
    sites: [
      // New photos go here, e.g.  SITES + "site-01.jpg",
      // Existing site photos already in the repo (remove if you don't want them):
      "assets/images/completed-projects/loc-colombo/proj-project-01/photo-002.png",
      "assets/images/completed-projects/loc-colombo/proj-project-01/photo-003.png",
      "assets/images/completed-projects/loc-colombo/proj-project-01/photo-004.png",
      "assets/images/completed-projects/loc-rathnapura/proj-sabaragamuwa-university/photo-005.png"
    ],
    services: [
      // New photos go here, e.g.  SERVICES + "service-01.jpg",
      "assets/images/solar-packages/ces-solar-services.png"
    ]
  };

  var TITLES = { sites: "Completed Sites", services: "Completed Services" };
  var PLACEHOLDER = "assets/images/dummy.png";

  /* ---------- nav (mobile toggle) ---------- */
  var navToggle = document.getElementById("navToggle");
  var navLinks  = document.getElementById("navLinks");
  navToggle.addEventListener("click", function () {
    var open = navLinks.classList.toggle("is-open");
    navToggle.classList.toggle("is-open", open);
    navToggle.setAttribute("aria-expanded", open);
  });

  /* ---------- cards ---------- */
  function setCard(cat, imgId, countId) {
    var list = PHOTOS[cat];
    var img = document.getElementById(imgId);
    img.onerror = function () { img.onerror = null; img.src = PLACEHOLDER; };
    img.src = list.length ? list[0] : PLACEHOLDER;
    document.getElementById(countId).textContent =
      list.length + (list.length === 1 ? " photo" : " photos");
  }
  setCard("sites", "ppCoverSites", "ppCountSites");
  setCard("services", "ppCoverServices", "ppCountServices");

  /* ---------- gallery ---------- */
  var cards   = document.getElementById("ppCards");
  var gallery = document.getElementById("ppGallery");
  var grid    = document.getElementById("ppGrid");
  var empty   = document.getElementById("ppEmpty");
  var current = [];
  var idx = 0;

  function openCategory(cat) {
    current = PHOTOS[cat];
    document.getElementById("ppTitle").textContent = TITLES[cat];
    grid.innerHTML = "";
    current.forEach(function (src, i) {
      var item = document.createElement("div");
      item.className = "proj-item";
      item.innerHTML = '<img src="' + src + '" alt="' + TITLES[cat] + ' photo ' + (i + 1) +
        '" loading="lazy"><span class="plus"></span>';
      item.querySelector("img").onerror = function () { this.onerror = null; this.src = PLACEHOLDER; };
      item.addEventListener("click", function () { openLightbox(i); });
      grid.appendChild(item);
    });
    empty.hidden = current.length > 0;
    cards.hidden = true;
    gallery.hidden = false;
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  cards.addEventListener("click", function (e) {
    var card = e.target.closest(".pp-card");
    if (card) openCategory(card.getAttribute("data-cat"));
  });
  document.getElementById("ppBack").addEventListener("click", function () {
    gallery.hidden = true;
    cards.hidden = false;
  });

  /* ---------- lightbox ---------- */
  var lb = document.getElementById("ppLightbox");
  var lbImg = document.getElementById("ppLbImg");

  function show(i) {
    if (!current.length) return;
    idx = (i + current.length) % current.length;
    lbImg.src = current[idx];
  }
  function openLightbox(i) { show(i); lb.classList.add("is-open"); }
  function closeLightbox() { lb.classList.remove("is-open"); }

  document.getElementById("ppLbClose").addEventListener("click", closeLightbox);
  document.getElementById("ppLbPrev").addEventListener("click", function () { show(idx - 1); });
  document.getElementById("ppLbNext").addEventListener("click", function () { show(idx + 1); });
  lb.addEventListener("click", function (e) { if (e.target === lb) closeLightbox(); });
  document.addEventListener("keydown", function (e) {
    if (!lb.classList.contains("is-open")) return;
    if (e.key === "Escape") closeLightbox();
    if (e.key === "ArrowLeft") show(idx - 1);
    if (e.key === "ArrowRight") show(idx + 1);
  });
})();