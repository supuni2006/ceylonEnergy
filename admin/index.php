<?php
/**
 * The admin panel now has four separate pages (Completed Sites = projects.php,
 * Completed Services = cards.php, Attachments, Awards). This file is kept
 * only as the default landing URL and just forwards to Completed Sites.
 */
require_once __DIR__ . '/inc/auth.php';

ce_require_login();

header('Location: projects.php');
exit;