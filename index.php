<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/admin_auth.php';

require_admin_login();

include_once __DIR__ . '/dashboard.php';
