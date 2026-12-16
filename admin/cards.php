<?php
/** Project Cards — Completed Sites and Completed Services photos for "Our Projects" on the live site. */
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/cards.php';
require_once __DIR__ . '/inc/nav.php';

ce_require_login();

$flash = ce_flash_take();
$csrf  = ce_csrf_token();

ce_admin_head('Project Cards');
ce_admin_header('cards', 'Project Cards');
?>
<main class="admin-main">

  <?php if ($flash): ?>
    <div class="notice notice-<?= $flash['type'] === 'error' ? 'error' : 'ok' ?>" id="admin-flash" tabindex="-1"><?= htmlspecialchars($flash['msg']) ?></div>
  <?php endif; ?>

<?php foreach (array_intersect_key(ce_card_categories(), ['services' => true]) as $cat => $info):    $photos = ce_list_card_photos($cat); ?>

    <section class="admin-card" id="<?= htmlspecialchars($cat) ?>">
      <h2><?= htmlspecialchars($info['label']) ?> (<?= count($photos) ?>)</h2>
      <p class="muted">Photos shown on the "<?= htmlspecialchars($info['label']) ?>" card in Our Projects on the live site, newest first. Uploading never changes existing photos.</p>

      <form method="post" action="card-actions.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="action" value="add_photos">
        <input type="hidden" name="category" value="<?= htmlspecialchars($cat) ?>">

        <label class="file-field">
          <span>Photos (JPG, PNG or WEBP — up to <?= (int)MAX_CARD_FILES_PER_UPLOAD ?> at a time, <?= ce_human_bytes(MAX_CARD_IMAGE_BYTES) ?> each)</span>
          <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required>
        </label>

        <button class="btn" type="submit">Upload to <?= htmlspecialchars($info['label']) ?></button>
      </form>

      <?php if (!$photos): ?>
        <p class="muted">No photos yet — upload some above and they will appear here and on the live site.</p>
      <?php else: ?>
        <div class="thumb-grid">
          <?php foreach ($photos as $p): ?>
            <div class="thumb-item">
              <img src="../<?= htmlspecialchars($p['url'] ?? '') ?>" loading="lazy" alt="">
              <form method="post" action="card-actions.php" onsubmit="return confirm('Remove this photo from the live site?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="action" value="delete_photo">
                <input type="hidden" name="category" value="<?= htmlspecialchars($cat) ?>">
                <input type="hidden" name="id" value="<?= htmlspecialchars($p['id'] ?? '') ?>">
                <button class="thumb-remove" type="submit" aria-label="Remove photo">✕</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  <?php endforeach; ?>

</main>
<?php ce_admin_foot(); ?>
