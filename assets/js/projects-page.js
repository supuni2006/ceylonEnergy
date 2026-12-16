/* ==========================================================================
   Projects cards  (Completed Sites / Completed Services)
   --------------------------------------------------------------------------
   COMPLETED SITES   -> location cards -> project cards -> photos
                        (locations/projects/photos come from the old gallery:
                         assets/data/projects.json, or the live API when
                         window.CE_GALLERY_API is set)
                        + a "Latest Photos" card for photos added through the
                        admin panel ("Project Cards" tab) or listed below.
   COMPLETED SERVICES -> photos

   TO ADD PHOTOS BY HAND: copy the image into the matching folder and add one
   line to the list below.
     assets/images/project-page/completed-sites/     -> NEW_PHOTOS.sites
     assets/images/project-page/completed-services/  -> NEW_PHOTOS.services
   ========================================================================== */
(function () {
  "use strict";

  var SITES    = "assets/images/project-page/completed-sites/";
  var SERVICES = "assets/images/project-page/completed-services/";

  var NEW_PHOTOS = {
    sites: [
      // e.g.  SITES + "site-01.jpg",
    ],
    services: [
      // e.g.  SERVICES + "service-01.jpg",
      "assets/images/solar-packages/ces-solar-services.png"
    ]
  };

  var CARDS_JSON   = "assets/data/project-cards.json";   // written by admin/cards.php
  var GALLERY_API  = window.CE_GALLERY_API || "";
  var GALLERY_JSON = "assets/data/projects.json";
  var PLACEHOLDER  = "assets/images/dummy.png";
  var TITLES = { sites: "Completed Sites", services: "Completed Services" };
  var LATEST = "Latest Photos";

  function esc(str) {
    return String(str == null ? "" : str).replace(/&/g, "&amp;").replace(/</g, "&lt;")
      .replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#39;");
  }
  function toPhoto(p) {
    if (typeof p === "string") return { thumb: p, large: p };
    return {
      thumb: p.thumb || p.medium || p.url || PLACEHOLDER,
      large: p.large || p.medium || p.url || p.thumb || PLACEHOLDER
    };
  }
  function plural(n, word) { return n + " " + word + (n === 1 ? "" : "s"); }

  /* ---------- data ---------- */
  var latestSites = NEW_PHOTOS.sites.map(toPhoto);   // + admin uploads once loaded
  var servicePhotos = NEW_PHOTOS.services.map(toPhoto);
  var LOCATIONS = [];                                 // [{name, cover, projects:[{name, cover, photos}]}]

  function normalise(payload) {
    var list = Array.isArray(payload) ? payload : (payload && payload.locations) || [];
    return list.map(function (loc) {
      var projects = (loc.projects || []).map(function (proj) {
        var photos = (proj.photos || []).map(toPhoto);
        return { name: proj.name || "Project", photos: photos, cover: photos[0] ? photos[0].thumb : PLACEHOLDER };
      }).filter(function (p) { return p.photos.length; });
      return {
        name: loc.name || "Location",
        projects: projects,
        cover: (loc.cover && loc.cover.thumb) || (projects[0] && projects[0].cover) || PLACEHOLDER
      };
    }).filter(function (l) { return l.projects.length; });
  }
  function fromJson() {
    return fetch(GALLERY_JSON, { cache: "no-store" })
      .then(function (r) { return r.ok ? r.json() : []; })
      .catch(function () { return []; });
  }
  function loadOld() {
    if (!window.fetch) return Promise.resolve([]);
    if (!GALLERY_API) return fromJson().then(normalise);
    return fetch(GALLERY_API.replace(/\/$/, "") + "/api/projects", { cache: "no-store" })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(normalise)
      .then(function (l) { if (!l.length) throw new Error("empty"); return l; })
      .catch(function () { return fromJson().then(normalise); });
  }
  function loadAdminCards() {
    if (!window.fetch) return Promise.resolve({ sites: [], services: [] });
    return fetch(CARDS_JSON, { cache: "no-store" })
      .then(function (r) { return r.ok ? r.json() : {}; })
      .catch(function () { return {}; })
      .then(function (d) {
        function urls(list) {
          return (Array.isArray(list) ? list : []).slice()
            .sort(function (a, b) { return String(b.addedAt || "").localeCompare(String(a.addedAt || "")); })
            .map(function (p) { return toPhoto(p.url); });
        }
        return { sites: urls(d && d.sites), services: urls(d && d.services) };
      });
  }

  /* ---------- nav (mobile toggle) — only projects.html needs this ---------- */
  if (document.body.hasAttribute("data-own-nav")) {
    var navToggle = document.getElementById("navToggle");
    var navLinks  = document.getElementById("navLinks");
    navToggle.addEventListener("click", function () {
      var open = navLinks.classList.toggle("is-open");
      navToggle.classList.toggle("is-open", open);
      navToggle.setAttribute("aria-expanded", open);
    });
  }

  /* ---------- the two top cards ---------- */
  function sitesPhotoTotal() {
    var n = latestSites.length;
    LOCATIONS.forEach(function (l) { l.projects.forEach(function (p) { n += p.photos.length; }); });
    return n;
  }
  function setCard(imgId, countId, cover, count) {
    var img = document.getElementById(imgId);
    img.onerror = function () { img.onerror = null; img.src = PLACEHOLDER; };
    img.src = cover || PLACEHOLDER;
    document.getElementById(countId).textContent = plural(count, "photo");
  }
  function renderCards() {
    var sitesCover = latestSites.length ? latestSites[0].thumb : (LOCATIONS[0] && LOCATIONS[0].cover);
    setCard("ppCoverSites", "ppCountSites", sitesCover, sitesPhotoTotal());
    setCard("ppCoverServices", "ppCountServices", servicePhotos[0] && servicePhotos[0].thumb, servicePhotos.length);
  }
  renderCards();

  Promise.all([loadAdminCards(), loadOld()]).then(function (res) {
    latestSites   = res[0].sites.concat(latestSites);       // admin uploads first
    servicePhotos = res[0].services.concat(servicePhotos);
    LOCATIONS     = res[1];
    renderCards();
    if (state.cat) render();                                 // data arrived while a view was open
  });

  /* ---------- drill-down gallery ---------- */
  var cards    = document.getElementById("ppCards");
  var gallery  = document.getElementById("ppGallery");
  var crumbs   = document.getElementById("ppCrumbs");
  var albums   = document.getElementById("ppAlbums");
  var grid     = document.getElementById("ppGrid");
  var empty    = document.getElementById("ppEmpty");
  var section  = cards.closest("section");

  // state: cat = "sites"|"services"|null ; loc = location object | "latest" | null ; proj = project object | null
  var state = { cat: null, loc: null, proj: null };
  var current = [];   // photos shown in the grid (also what the lightbox steps through)
  var idx = 0;

  function toTop() { section.scrollIntoView({ behavior: "smooth", block: "start" }); }

  function renderCrumbs() {
    var parts = ['<button type="button" data-nav="root">All Projects</button>'];
    var trail = [];
    if (state.cat) trail.push({ label: TITLES[state.cat], nav: "cat" });
    if (state.loc) trail.push({ label: state.loc === "latest" ? LATEST : state.loc.name, nav: "loc" });
    if (state.proj) trail.push({ label: state.proj.name, nav: "proj" });
    trail.forEach(function (t, i) {
      parts.push('<span class="sep">/</span>');
      if (i === trail.length - 1) parts.push('<span class="current">' + esc(t.label) + '</span>');
      else parts.push('<button type="button" data-nav="' + t.nav + '">' + esc(t.label) + '</button>');
    });
    crumbs.innerHTML = parts.join("");
  }

  function albumCard(attrs, img, title, meta) {
    return '<div class="album-card" role="button" tabindex="0" ' + attrs + '>' +
      '<img src="' + esc(img) + '" alt="' + esc(title) + '" loading="lazy" onerror="this.onerror=null;this.src=\'' + PLACEHOLDER + '\';">' +
      '<div class="album-label"><h4>' + esc(title) + '</h4><span>' + esc(meta) + '</span></div></div>';
  }

  function showAlbums(html) {
    albums.innerHTML = html;
    albums.hidden = false; grid.hidden = true; empty.hidden = true;
  }
  function showPhotos(list, label) {
    current = list;
    grid.innerHTML = "";
    list.forEach(function (photo, i) {
      var item = document.createElement("div");
      item.className = "proj-item";
      var img = document.createElement("img");
      img.src = photo.thumb;
      img.alt = label + " photo " + (i + 1);
      img.loading = "lazy";
      img.onerror = function () { img.onerror = null; img.src = PLACEHOLDER; };
      var plus = document.createElement("span");
      plus.className = "plus";
      item.appendChild(img); item.appendChild(plus);
      item.addEventListener("click", function () { openLightbox(i); });
      grid.appendChild(item);
    });
    albums.hidden = true; grid.hidden = false;
    empty.hidden = list.length > 0;
  }

  function render() {
    renderCrumbs();
    if (state.cat === "services") {
      showPhotos(servicePhotos, TITLES.services);
    } else if (state.proj) {
      showPhotos(state.proj.photos, state.proj.name);
    } else if (state.loc === "latest") {
      showPhotos(latestSites, LATEST);
    } else if (state.loc) {
      showAlbums(state.loc.projects.map(function (p, i) {
        return albumCard('data-project="' + i + '"', p.cover, p.name, plural(p.photos.length, "photo"));
      }).join(""));
    } else {
      // Completed Sites: location cards (plus "Latest Photos" first when there are any)
      var html = "";
      if (latestSites.length) {
        html += albumCard('data-loc="latest"', latestSites[0].thumb, LATEST, plural(latestSites.length, "photo"));
      }
      LOCATIONS.forEach(function (loc, i) {
        var photos = loc.projects.reduce(function (n, p) { return n + p.photos.length; }, 0);
        html += albumCard('data-loc="' + i + '"', loc.cover, loc.name,
          plural(loc.projects.length, "project") + " · " + plural(photos, "photo"));
      });
      if (html) showAlbums(html);
      else { albums.hidden = true; grid.hidden = true; empty.hidden = false; }
    }
  }

  function openCategory(cat) {
    state = { cat: cat, loc: null, proj: null };
    cards.hidden = true;
    gallery.hidden = false;
    render();
    toTop();
  }

  cards.addEventListener("click", function (e) {
    var card = e.target.closest(".pp-card");
    if (card) openCategory(card.getAttribute("data-cat"));
  });

  function activateAlbum(e) {
    var card = e.target.closest(".album-card");
    if (!card) return;
    if (card.hasAttribute("data-loc")) {
      var v = card.getAttribute("data-loc");
      state.loc = v === "latest" ? "latest" : LOCATIONS[parseInt(v, 10)];
      state.proj = null;
    } else if (card.hasAttribute("data-project") && state.loc && state.loc !== "latest") {
      state.proj = state.loc.projects[parseInt(card.getAttribute("data-project"), 10)];
    } else return;
    render();
    toTop();
  }
  albums.addEventListener("click", activateAlbum);
  albums.addEventListener("keydown", function (e) {
    if (e.key === "Enter" || e.key === " ") { e.preventDefault(); activateAlbum(e); }
  });

  crumbs.addEventListener("click", function (e) {
    var btn = e.target.closest("button[data-nav]");
    if (!btn) return;
    var nav = btn.getAttribute("data-nav");
    if (nav === "root") {
      state = { cat: null, loc: null, proj: null };
      gallery.hidden = true; cards.hidden = false;
    } else if (nav === "cat") {
      state.loc = null; state.proj = null; render();
    } else if (nav === "loc") {
      state.proj = null; render();
    }
    toTop();
  });

  /* ---------- lightbox ---------- */
  var lb = document.getElementById("ppLightbox");
  var lbImg = document.getElementById("ppLbImg");

  function show(i) {
    if (!current.length) return;
    idx = (i + current.length) % current.length;
    lbImg.src = current[idx].large;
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