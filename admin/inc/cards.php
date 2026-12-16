<?php
/**
 * Ceylon Energy Services — Admin: project cards (Completed Sites / Completed Services)
 *
 * Powers the two image cards in "Our Projects" on the live site
 * (assets/js/projects-page.js reads CARDS_JSON). Additive like the other
 * admin modules: uploading never touches existing photos.
 */
require_once __DIR__ . '/config.php';

/** category key => [label, folder name inside CARDS_IMAGES_DIR] */
function ce_card_categories() {
    return [
        'sites'    => ['label' => 'Completed Sites',    'dir' => 'completed-sites'],
        'services' => ['label' => 'Completed Services', 'dir' => 'completed-services'],
    ];
}

/** Load { sites: [...], services: [...] } exactly as stored. */
function ce_load_cards_raw() {
    $data = [];
    if (file_exists(CARDS_JSON)) {
        $json = json_decode(file_get_contents(CARDS_JSON), true);
        if (is_array($json)) $data = $json;
    }
    foreach (array_keys(ce_card_categories()) as $cat) {
        if (!isset($data[$cat]) || !is_array($data[$cat])) $data[$cat] = [];
    }
    return $data;
}

function ce_save_cards_raw($data) {
    $dir = dirname(CARDS_JSON);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $tmp = CARDS_JSON . '.tmp';
    file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    rename($tmp, CARDS_JSON);
}

/** Photos of one category, newest first. */
function ce_list_card_photos($cat) {
    $data = ce_load_cards_raw();
    $items = $data[$cat] ?? [];
    usort($items, function ($a, $b) {
        return strcmp($b['addedAt'] ?? '', $a['addedAt'] ?? '');
    });
    return $items;
}

/**
 * Validate one uploaded image ($_FILES-style single entry).
 * Returns the extension ('jpg'/'png'/'webp') or an error message.
 */
function ce_validate_card_image($file) {
    if (empty($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return 'Please choose at least one photo to upload.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return '"' . $file['name'] . '" failed to upload (error code ' . $file['error'] . ').';
    }
    if ($file['size'] > MAX_CARD_IMAGE_BYTES) {
        return '"' . $file['name'] . '" is larger than the ' . ce_human_bytes(MAX_CARD_IMAGE_BYTES) . ' limit.';
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($map[$mime])) {
        return '"' . $file['name'] . '" must be a JPG, PNG, or WEBP image.';
    }
    return $map[$mime];
}

/**
 * Turn PHP's $_FILES['images'] (multi-file layout) into a list of
 * single-file entries.
 */
function ce_normalise_multi_files($files) {
    $out = [];
    if (empty($files) || !isset($files['name'])) return $out;
    if (!is_array($files['name'])) return [$files];
    foreach ($files['name'] as $i => $name) {
        if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $out[] = [
            'name'     => $name,
            'type'     => $files['type'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error'    => $files['error'][$i],
            'size'     => $files['size'][$i],
        ];
    }
    return $out;
}

/**
 * Save one validated photo into a category. Returns the new id or false.
 */
function ce_add_card_photo($cat, $file, $ext) {
    $cats = ce_card_categories();
    if (!isset($cats[$cat])) return false;

    $folder = CARDS_IMAGES_DIR . '/' . $cats[$cat]['dir'];
    if (!is_dir($folder)) mkdir($folder, 0755, true);

    $id = date('Ymd-His') . '-' . bin2hex(random_bytes(3));
    $dest = $folder . '/' . $id . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return false;

    $data = ce_load_cards_raw();
    $data[$cat][] = [
        'id'      => $id,
        'url'     => 'assets/images/project-page/' . $cats[$cat]['dir'] . '/' . $id . '.' . $ext,
        'addedAt' => date('c'),
    ];
    ce_save_cards_raw($data);
    return $id;
}

/** Remove a photo by id (also deletes the file). */
function ce_delete_card_photo($cat, $id) {
    $cats = ce_card_categories();
    if (!isset($cats[$cat])) return false;

    $data = ce_load_cards_raw();
    $keep = [];
    $removed = null;
    foreach ($data[$cat] as $item) {
        if (($item['id'] ?? '') === $id) $removed = $item; else $keep[] = $item;
    }
    if (!$removed) return false;

    $data[$cat] = $keep;
    ce_save_cards_raw($data);

    $path = SITE_ROOT . '/' . ltrim($removed['url'] ?? '', '/');
    if ($path !== SITE_ROOT . '/' && file_exists($path)) @unlink($path);
    return true;
}