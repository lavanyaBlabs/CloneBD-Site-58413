<?php
// admin/logout.php - Admin Sign Out Handler
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../admin_auth.php';

admin_sign_out();

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
header('Location: ' . $siteBase . '/admin/login.php');
exit;
