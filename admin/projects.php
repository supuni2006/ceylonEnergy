<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/projects.php';
require_once __DIR__ . '/inc/nav.php';

ce_require_login();

$locations = ce_load_projects();
$flash = ce_flash_take();
$csrf = ce_csrf_token();

ce_admin_head('Projects');
ce_admin_header('projects', 'Project Gallery');
?>
<main class="admin-main">

  <?php if ($flash): ?>
    <div class="notice notice-<?= $flash['type'] === 'error' ? 'error' : 'ok' ?>" id="admin-flash" tabindex="-1"><?= htmlspecialchars($flash['msg']) ?></div>
  <?php endif; ?>

  <?php
    // Photos are stored in Cloudinary now, so adding or removing one
    // needs the backend running. The list below still renders without
    // it, which would otherwise make this page look perfectly fine
    // right up until the first upload fails.
    $api = ce_api_probe();
    if (ce_env('ADMIN_API_TOKEN') === 'replace_with_a_long_random_string'):
  ?>
    <div class="notice notice-error">
      <strong>Your admin token is still the example placeholder.</strong>
      That value is published in <code>.env.example</code> in this repository,
      so anyone who can read it could change or delete the gallery. Generate a
      real one and put it in <code>.env</code> as <code>ADMIN_API_TOKEN</code>:
      <br><code>node -e "console.log(require('crypto').randomBytes(32).toString('hex'))"</code>
      <br>Then restart the backend.
    </div>
  <?php elseif (!$api['ok']): ?>
    <div class="notice notice-error">
      <strong>Adding and removing photos will not work yet.</strong>
      <?= htmlspecialchars($api['problem']) ?>
      <span class="fine-print">
        <?php switch (ce_api_base_source()):
          case 'no-env-file': ?>
            (There is no <code>.env</code> file at <code><?= htmlspecialchars(SITE_ROOT) ?>/.env</code>, so the panel fell back to its built-in
            <code>http://localhost:5050</code>. Create that file — the path is exact, not a suggestion.)
        <?php break; case 'env-missing-key': ?>
            (Your <code>.env</code> at <code><?= htmlspecialchars(SITE_ROOT) ?>/.env</code> is being read, but it has no
            <code>GALLERY_API_BASE</code> line, so the panel fell back to its built-in <code>http://localhost:5050</code>. Add the line.)
        <?php break; default: ?>
            (Your <code>.env</code> is being read and it says <code>GALLERY_API_BASE=<?= htmlspecialchars(ce_api_base()) ?></code>.
            That address is the problem, not the file — change it to wherever the backend actually runs.)
        <?php endswitch; ?>
        The gallery below still lists everything, because that is read from a local file.
      </span>
      <br><a href="check-env.php">Open the setup check</a> for the full picture — the exact path, what parsed, and what answered.
    </div>
  <?php elseif (($api['health']['mongo'] ?? '') !== 'connected'): ?>
    <div class="notice notice-error">
      <strong>The backend is running but cannot reach MongoDB Atlas.</strong>
      Check your <code>MONGODB_URI</code> in <code>.env</code>, and that this
      server's IP is allowed under Atlas &rarr; Network Access.
      Run <code>npm run check-db</code> for a clearer message.
    </div>
  <?php endif; ?>

  <section class="admin-card">
    <h2>Add a location</h2>
    <p class="muted">Locations group projects on the live site (e.g. "Colombo", "Kaluthara") and show up as the first level of the gallery.</p>
    <form method="post" action="project-actions.php">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
      <input type="hidden" name="action" value="add_location">
      <label>Location name <input type="text" name="name" maxlength="80" required></label>
      <button class="btn" type="submit">Add Location</button>
    </form>
  </section>

  <?php if (!$locations): ?>
    <p class="muted">No locations yet — add one above to get started.</p>
  <?php endif; ?>

  <?php foreach ($locations as $loc): ?>
  <section class="admin-card">
    <div class="admin-card-head">
      <h2><?= htmlspecialchars($loc['name']) ?></h2>
      <form method="post" action="project-actions.php" onsubmit="return confirm('Remove this whole location and all its projects from the live site? Photo files stay on disk.');">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="action" value="delete_location">
        <input type="hidden" name="location_id" value="<?= htmlspecialchars($loc['id']) ?>">
        <button class="btn btn-ghost btn-danger" type="submit">Remove location</button>
      </form>
    </div>

    <form method="post" action="project-actions.php" class="inline-form">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
      <input type="hidden" name="action" value="add_project">
      <input type="hidden" name="location_id" value="<?= htmlspecialchars($loc['id']) ?>">
      <label>New project name <input type="text" name="name" maxlength="80" required></label>
      <button class="btn btn-ghost" type="submit">Add Project</button>
    </form>

    <?php if (!$loc['projects']): ?>
      <p class="muted fine-print">No projects in this location yet.</p>
    <?php endif; ?>

    <?php foreach ($loc['projects'] as $proj): ?>
      <div class="project-block">
        <div class="admin-card-head">
          <h3><?= htmlspecialchars($proj['name']) ?> <span class="fine-print">(<?= count($proj['photos']) ?> photo<?= count($proj['photos']) === 1 ? '' : 's' ?>)</span></h3>
          <form method="post" action="project-actions.php" onsubmit="return confirm('Remove this project and its photos from the live site?');">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="action" value="delete_project">
            <input type="hidden" name="location_id" value="<?= htmlspecialchars($loc['id']) ?>">
            <input type="hidden" name="project_id" value="<?= htmlspecialchars($proj['id']) ?>">
            <button class="btn btn-ghost btn-danger" type="submit">Remove project</button>
          </form>
        </div>

        <?php if ($proj['photos']): ?>
        <div class="thumb-grid">
          <?php foreach ($proj['photos'] as $photo): ?>
            <div class="thumb-item">
              <img src="<?= htmlspecialchars(ce_photo_thumb($photo)) ?>" loading="lazy" alt=""
                   onerror="this.onerror=null;this.src='../assets/images/dummy.png';">
              <form method="post" action="project-actions.php" onsubmit="return confirm('Remove this photo? It is deleted from Cloudinary and cannot be undone.');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="action" value="delete_photo">
                <input type="hidden" name="location_id" value="<?= htmlspecialchars($loc['id']) ?>">
                <input type="hidden" name="project_id" value="<?= htmlspecialchars($proj['id']) ?>">
                <input type="hidden" name="photo" value="<?= htmlspecialchars(ce_photo_id($photo)) ?>">
                <button class="thumb-remove" type="submit" aria-label="Remove photo">✕</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="post" action="project-actions.php" enctype="multipart/form-data" class="inline-form">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
          <input type="hidden" name="action" value="add_photo">
          <input type="hidden" name="location_id" value="<?= htmlspecialchars($loc['id']) ?>">
          <input type="hidden" name="project_id" value="<?= htmlspecialchars($proj['id']) ?>">
          <label class="file-field">Add photo (JPG or PNG) <input type="file" name="photo" accept="image/jpeg,image/png" required></label>
          <button class="btn btn-ghost" type="submit">Upload Photo</button>
        </form>
      </div>
    <?php endforeach; ?>
  </section>
  <?php endforeach; ?>

</main>
<?php ce_admin_foot(); ?>
<style>
  .compact-alert {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 12px auto;
    padding: 7px 12px;
    background: #fdf0ef;
    border: 1px solid #f0c9c6;
    border-left: 4px solid #c0392b;
    border-radius: 8px;
    color: #8a2a21;
    font: 500 13px/1.3 system-ui, -apple-system, "Segoe UI", sans-serif;
  }
  .compact-alert .ca-text { flex: 1; }
  .compact-alert a,
  .compact-alert button {
    padding: 0;
    border: 0;
    background: none;
    color: #1565c0;
    font: inherit;
    font-weight: 600;
    text-decoration: underline;
    cursor: pointer;
    white-space: nowrap;
  }
</style>

<script>
document.addEventListener("DOMContentLoaded", function () {
  // Find the outermost element holding the long error text (not the whole page)
  var all = document.body.querySelectorAll("div, p, section, aside, article");
  var original = null;
  for (var i = 0; i < all.length; i++) {
    var t = all[i].textContent;
    if (t.indexOf("will not work yet") !== -1 && t.indexOf("Add a location") === -1) {
      original = all[i];
      break;
    }
  }
  if (!original) return;

  // Keep the same width and alignment as the original box
  var cs = getComputedStyle(original);
  var width = original.offsetWidth;

  // Reuse the original "setup check" link
  var setupLink = null;
  original.querySelectorAll("a").forEach(function (a) {
    if (/setup check/i.test(a.textContent)) setupLink = a.getAttribute("href");
  });

  var bar = document.createElement("div");
  bar.className = "compact-alert";
  bar.setAttribute("role", "alert");
  bar.style.maxWidth = width + "px";
  bar.style.marginLeft = cs.marginLeft;
  bar.style.marginRight = cs.marginRight;

  var text = document.createElement("span");
  text.className = "ca-text";
  text.textContent = "⚠ Backend is offline, so adding and removing photos won't work yet.";
  bar.appendChild(text);

  var toggle = document.createElement("button");
  toggle.type = "button";
  toggle.textContent = "Details";
  bar.appendChild(toggle);

  if (setupLink) {
    var link = document.createElement("a");
    link.href = setupLink;
    link.textContent = "Setup check";
    bar.appendChild(link);
  }

  // Hide the big box; "Details" shows it again
  original.style.display = "none";
  original.parentNode.insertBefore(bar, original);

  toggle.addEventListener("click", function () {
    var hidden = original.style.display === "none";
    original.style.display = hidden ? "" : "none";
    toggle.textContent = hidden ? "Hide" : "Details";
  });
});
</script>