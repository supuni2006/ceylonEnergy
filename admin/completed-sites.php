<?php
/** Completed Sites photos for "Our Projects" on the live site. */
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/cards.php';
require_once __DIR__ . '/inc/nav.php';

ce_require_login();

$flash = ce_flash_take();
$csrf  = ce_csrf_token();

ce_admin_head('Completed Sites');
ce_admin_header('sites', 'Completed Sites');
?>
<main class="admin-main">

  <?php if ($flash): ?>
    <div class="notice notice-<?= $flash['type'] === 'error' ? 'error' : 'ok' ?>" id="admin-flash" tabindex="-1"><?= htmlspecialchars($flash['msg']) ?></div>
  <?php endif; ?>

  <?php
    $cat  = 'sites';
    $info = ce_card_categories()[$cat];
    require __DIR__ . '/inc/card-section.php';
  ?>

</main>
<?php ce_admin_foot(); ?>