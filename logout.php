<?php
// logout.php - Universal Session Termination for StitchShe Clone
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

@session_destroy();

$siteBase = '/CloneBD-Site-58413';
if (file_exists(__DIR__ . '/bd_template_helpers.php')) {
    require_once __DIR__ . '/bd_template_helpers.php';
    if (function_exists('bd_get_site_base_path')) {
        $siteBase = bd_get_site_base_path();
    }
}

header('Location: ' . $siteBase . '/login.php?logout=1');
exit;
