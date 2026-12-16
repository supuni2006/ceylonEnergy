<?php
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/cards.php';

ce_require_login();

function ce_cards_back() {
    // Completed Sites lives on projects.php, Completed Services on cards.php.
    $page = (($_POST['category'] ?? '') === 'services') ? 'cards.php#services' : 'cards.php#sites';
    header('Location: ' . $page);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ce_cards_back();
}

if (ce_post_too_large()) {
    $limit = ce_ini_bytes(ini_get('post_max_size'));
    ce_flash_set('Those photos together are bigger than the server allows (' . ($limit > 0 ? ce_human_bytes($limit) : 'its current limit')
        . ' per upload). Upload fewer or smaller photos at a time, or ask your host to raise post_max_size and upload_max_filesize.', 'error');
    ce_cards_back();
}

if (!ce_csrf_check($_POST['csrf'] ?? '')) {
    ce_flash_set('Your session expired — please try again.', 'error');
    ce_cards_back();
}

$action = (string)($_POST['action'] ?? '');
$cat    = (string)($_POST['category'] ?? '');
$cats   = ce_card_categories();

if (!isset($cats[$cat])) {
    ce_flash_set('Unknown card.', 'error');
    ce_cards_back();
}

if ($action === 'add_photos') {

    $files = ce_normalise_multi_files($_FILES['images'] ?? null);
    if (!$files) {
        ce_flash_set('Please choose at least one photo to upload.', 'error');
        ce_cards_back();
    }
    if (count($files) > MAX_CARD_FILES_PER_UPLOAD) {
        ce_flash_set('Please upload at most ' . MAX_CARD_FILES_PER_UPLOAD . ' photos at a time.', 'error');
        ce_cards_back();
    }

    // Validate everything first so a bad file doesn't leave a half-finished upload.
    $validated = [];
    foreach ($files as $f) {
        $ext = ce_validate_card_image($f);
        if (!in_array($ext, ['jpg', 'png', 'webp'], true)) {
            ce_flash_set($ext, 'error');
            ce_cards_back();
        }
        $validated[] = [$f, $ext];
    }

    $saved = 0;
    foreach ($validated as [$f, $ext]) {
        if (ce_add_card_photo($cat, $f, $ext)) $saved++;
    }

    if ($saved === 0) {
        ce_flash_set('Could not save the photos. Please check server file permissions and try again.', 'error');
    } else {
        ce_flash_set($saved . ($saved === 1 ? ' photo' : ' photos') . ' added to ' . $cats[$cat]['label'] . ' — now live on the website.');
    }

} elseif ($action === 'delete_photo') {

    if (ce_delete_card_photo($cat, (string)($_POST['id'] ?? ''))) {
        ce_flash_set('Photo removed.');
    } else {
        ce_flash_set('Could not find that photo — it may already be removed.', 'error');
    }

} else {
    ce_flash_set('Unknown action.', 'error');
}

ce_cards_back();