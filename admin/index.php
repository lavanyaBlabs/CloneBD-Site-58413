<?php
// admin/index.php - Admin Entry Router
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../admin_auth.php';

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

if (!is_admin_logged_in()) {
    header('Location: ' . $siteBase . '/admin/login.php');
    exit;
}

header('Location: ' . $siteBase . '/');
exit;
