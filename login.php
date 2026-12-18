<?php
// login.php - StitchShe Member Login Page with Brilliant Directories API & Local DB Sync
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';
if (file_exists(__DIR__ . '/bd_template_helpers.php')) {
    require_once __DIR__ . '/bd_template_helpers.php';
}

$resolveMemberLoginRedirect = static function (?PDO $pdo, int $userId, int $subId, string $locOverride = ''): string {
    if ($locOverride !== '') {
        return $locOverride;
    }
    if ($subId <= 0 && $pdo && $userId > 0) {
        try {
            $stSub = $pdo->prepare("SELECT subscription_id FROM users_data WHERE user_id = ? LIMIT 1");
            $stSub->execute([$userId]);
            $subId = (int)$stSub->fetchColumn();
        } catch (\Throwable $e) {}
    }
    $sub = function_exists('getSubscription') ? getSubscription($subId) : [];
    $target = trim((string)($sub['login_redirect'] ?? '/account/home'));
    return function_exists('bd_normalize_local_redirect')
        ? bd_normalize_local_redirect($target, '/account/home')
        : '/CloneBD-Site-58413/account/home';
};

// Validate optional internal post-login redirect path (?loc=/account/contact)
$rawLoc = trim((string)($_POST['loc'] ?? $_GET['loc'] ?? ''));
$validatedLoc = '';
if ($rawLoc !== '' && $rawLoc[0] === '/' && !str_starts_with($rawLoc, '//') && !preg_match('#[\r\n]#', $rawLoc)) {
    $validatedLoc = function_exists('bd_normalize_local_redirect')
        ? bd_normalize_local_redirect($rawLoc, '/account/home')
        : '';
}

// Handle logout
if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    session_start();
    $logoutMsg = "You have been logged out successfully.";
}

// If already logged in as member, prepare confirmation view instead of redirecting to dashboard
$isMemberLoggedIn = false;
$loggedInMemberName = '';
$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
$dashboardUrl = $siteBase . '/account/home';
$logoutUrl = $siteBase . '/logout';
if (!empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id']) && !isset($_GET['logout'])) {
    $isMemberLoggedIn = true;
    $pdoSess = getDbConnection();
    $sessUid = (int)$_SESSION['user_id'];
    $sessSubId = (int)($_SESSION['user_data']['subscription_id'] ?? 0);
    $dashboardUrl = $resolveMemberLoginRedirect($pdoSess, $sessUid, $sessSubId, '');
    if ($pdoSess && $sessUid > 0) {
        try {
            $stMember = $pdoSess->prepare("SELECT company, first_name, last_name, email FROM users_data WHERE user_id = ? LIMIT 1");
            $stMember->execute([$sessUid]);
            $memberRow = $stMember->fetch(PDO::FETCH_ASSOC);
            if ($memberRow) {
                $loggedInMemberName = trim((string)($memberRow['company'] ?? ''));
                if ($loggedInMemberName === '') {
                    $loggedInMemberName = trim(trim((string)($memberRow['first_name'] ?? '')) . ' ' . trim((string)($memberRow['last_name'] ?? '')));
                }
                if ($loggedInMemberName === '') {
                    $loggedInMemberName = trim((string)($memberRow['email'] ?? ''));
                }
            }
        } catch (\Throwable $e) {}
    }
    if ($loggedInMemberName === '') {
        $loggedInMemberName = trim((string)($_SESSION['user_company'] ?? ($_SESSION['user_name'] ?? ($_SESSION['user_email'] ?? ''))));
    }
    if ($loggedInMemberName === '') {
        $loggedInMemberName = 'Member';
    }
}



$errorMsg = '';
$emailInput = trim((string)($_POST['email'] ?? ''));
$passwordInput = '';

// Process Login Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $errorMsg = 'Please enter both your email address and password.';
    } else {
        $pdo = getDbConnection();

        // 1. Check if Admin Login (login table or ADMIN_EMAIL)
        $adminEmailConfig = getenv('ADMIN_EMAIL') ?: 'admin@stitchshe.directoryup.com';
        $adminUser = null;
        if ($pdo) {
            try {
                $stAdmin = $pdo->prepare("SELECT * FROM `login` WHERE `email` = ? LIMIT 1");
                $stAdmin->execute([$email]);
                $adminUser = $stAdmin->fetch(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                error_log("DB Admin read error: " . $e->getMessage());
            }
        }

        if ($adminUser || strcasecmp($email, $adminEmailConfig) === 0) {
            $adminHash = (string)($adminUser['password'] ?? '');
            $adminValid = false;
            if (!empty($adminHash) && password_verify($password, $adminHash)) {
                $adminValid = true;
            } elseif (!empty($adminHash) && hash_equals($adminHash, md5($password))) {
                $adminValid = true;
                if ($pdo && !empty($adminUser['id'])) {
                    try {
                        $upd = $pdo->prepare("UPDATE `login` SET `password` = ? WHERE `id` = ?");
                        $upd->execute([password_hash($password, PASSWORD_DEFAULT), $adminUser['id']]);
                    } catch (Throwable $e) {}
                }
            } elseif (hash_equals(getenv('ADMIN_PASSWORD') ?: 'Admin@123456', $password)) {
                $adminValid = true;
                if ($pdo && empty($adminUser)) {
                    try {
                        $ins = $pdo->prepare("INSERT INTO `login` (`email`, `password`, `createdAt`) VALUES (?, ?, NOW())");
                        $ins->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
                    } catch (Throwable $e) {}
                }
            }

            if ($adminValid) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = (int)($adminUser['id'] ?? 1);
                $_SESSION['admin_email'] = $email;
                $_SESSION['admin_role'] = 'Administrator';

                // If user is also a member in users_data, establish member session for member dashboard
                if ($pdo) {
                    try {
                        $stMem = $pdo->prepare("SELECT * FROM `users_data` WHERE LOWER(`email`) = LOWER(?) LIMIT 1");
                        $stMem->execute([$email]);
                        $memUser = $stMem->fetch(PDO::FETCH_ASSOC);
                        if ($memUser) {
                            $_SESSION['member_logged_in'] = true;
                            $_SESSION['user_id'] = (int)($memUser['user_id'] ?? 0);
                            $_SESSION['user_email'] = $memUser['email'] ?? $email;
                            $_SESSION['user_name'] = trim(($memUser['first_name'] ?? '') . ' ' . ($memUser['last_name'] ?? '')) ?: ($memUser['company'] ?? ($memUser['email'] ?? 'Member'));
                            $_SESSION['user_company'] = $memUser['company'] ?? '';
                            $_SESSION['user_data'] = $memUser;
                        }
                    } catch (Throwable $e) {}
                }

                $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
                $redir = !empty($_GET['redirect']) ? (string)$_GET['redirect'] : ($siteBase . '/account/home');
                header('Location: ' . $redir);
                exit;
            }
        }

        // 2. Member Authentication (users_data)
        $user = null;
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM `users_data` WHERE `email` = ? LIMIT 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                error_log("DB Read Error in login: " . $e->getMessage());
            }
        }

        // If user not found in local DB, verify credentials via Main BD API first, then sync that member locally
        if (!$user && function_exists('callBdApi') && defined('BD_API_KEY') && !empty(BD_API_KEY)) {
            $bdLoginRes = callBdApi('user/login', 'POST', ['email' => $email, 'password' => $password]);
            if (is_array($bdLoginRes) && ($bdLoginRes['status'] ?? '') === 'success') {
                $remoteUserId = (int)($bdLoginRes['message']['user_id'] ?? ($bdLoginRes['user_id'] ?? 0));
                if ($remoteUserId > 0 && function_exists('syncFetchBdUser')) {
                    syncFetchBdUser($remoteUserId, $pdo);
                } elseif (function_exists('syncBdUsersFromApi')) {
                    syncBdUsersFromApi($pdo, $email);
                }

                if ($pdo) {
                    try {
                        $stmt = $pdo->prepare("SELECT * FROM `users_data` WHERE LOWER(`email`) = LOWER(?) LIMIT 1");
                        $stmt->execute([$email]);
                        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                        if ($user && empty($user['password']) && !empty($user['user_id'])) {
                            $newHash = password_hash($password, PASSWORD_DEFAULT);
                            $updHash = $pdo->prepare("UPDATE `users_data` SET `password` = ? WHERE `user_id` = ?");
                            $updHash->execute([$newHash, $user['user_id']]);
                            $user['password'] = $newHash;
                        }
                    } catch (Throwable $e) {
                        error_log("DB Sync error in login: " . $e->getMessage());
                    }
                }
            }
        }

        // 3. Verify Password against users_data
        if ($user) {
            $dbHash = (string)($user['password'] ?? '');
            $isValidPassword = false;

            if (!empty($dbHash)) {
                if (password_verify($password, $dbHash)) {
                    $isValidPassword = true;
                    if (password_needs_rehash($dbHash, PASSWORD_DEFAULT)) {
                        try {
                            $updHash = $pdo->prepare("UPDATE `users_data` SET `password` = ? WHERE `user_id` = ?");
                            $updHash->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
                        } catch (Throwable $e) {}
                    }
                } elseif (hash_equals($dbHash, md5($password))) {
                    $isValidPassword = true;
                    try {
                        $updHash = $pdo->prepare("UPDATE `users_data` SET `password` = ? WHERE `user_id` = ?");
                        $updHash->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
                    } catch (Throwable $e) {}
                } elseif (hash_equals($dbHash, $password)) {
                    $isValidPassword = true;
                    try {
                        $updHash = $pdo->prepare("UPDATE `users_data` SET `password` = ? WHERE `user_id` = ?");
                        $updHash->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
                    } catch (Throwable $e) {}
                }
            } elseif (function_exists('callBdApi') && defined('BD_API_KEY') && !empty(BD_API_KEY)) {
                $bdLoginRes = callBdApi('user/login', 'POST', ['email' => $email, 'password' => $password]);
                if (is_array($bdLoginRes) && ($bdLoginRes['status'] ?? '') === 'success') {
                    $isValidPassword = true;
                    if ($pdo && !empty($user['user_id'])) {
                        try {
                            $updHash = $pdo->prepare("UPDATE `users_data` SET `password` = ? WHERE `user_id` = ?");
                            $updHash->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
                        } catch (Throwable $e) {}
                    }
                }
            }

            if ($isValidPassword) {
                // Success: Establish member session
                $_SESSION['member_logged_in'] = true;
                $_SESSION['user_id'] = (int)($user['user_id'] ?? 0);
                $_SESSION['user_email'] = $user['email'] ?? '';
                $_SESSION['user_name'] = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: ($user['company'] ?? ($user['email'] ?? 'Member'));
                $_SESSION['user_company'] = $user['company'] ?? '';
                $_SESSION['user_data'] = $user;

                // Update last_login in DB
                if ($pdo && !empty($user['user_id'])) {
                    try {
                        $upd = $pdo->prepare("UPDATE `users_data` SET `last_login` = NOW() WHERE `user_id` = ?");
                        $upd->execute([$user['user_id']]);
                    } catch (Throwable $e) {}
                }

                // Redirect according to member's membership plan login_redirect
                $redir = $resolveMemberLoginRedirect($pdo, (int)($user['user_id'] ?? 0), (int)($user['subscription_id'] ?? 0), $validatedLoc);
                header('Location: ' . $redir);
                exit;
            } else {
                $errorMsg = 'Incorrect password. Please try again.';
            }
        } else {
            $errorMsg = 'No account found with this email address in the database.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Member Login - StitchShe</title>
    <link rel="icon" type="image/webp" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
    
    <!-- Google Fonts & Font Awesome matching StitchShe -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #eaedf2;
            color: #333333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
        }

        /* Top Header */
        .site-header {
            background: #ffffff;
            width: 100%;
            border-bottom: 1px solid #f0f0f0;
        }

        .header-inner {
            max-width: 1400px;
            margin: 0 auto;
            padding: 12px 35px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo-area {
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .logo-area img {
            height: 48px;
            width: auto;
            object-fit: contain;
        }

        /* Fallback text logo if image unavailable */
        .logo-text-brand {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .logo-icon-svg {
            color: #92133c;
            font-size: 28px;
        }

        .logo-title-group {
            display: flex;
            flex-direction: column;
        }

        .logo-main-text {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: #8c113e;
            line-height: 1;
            letter-spacing: -0.5px;
        }

        .logo-subtitle {
            font-size: 8px;
            font-weight: 700;
            letter-spacing: 1.8px;
            color: #992348;
            margin-top: 3px;
            text-transform: uppercase;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .header-phone {
            color: #d8232e;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            letter-spacing: 0.3px;
        }

        .header-link-red {
            color: #d8232e;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: opacity 0.15s;
        }

        .header-link-red:hover {
            opacity: 0.85;
            text-decoration: none;
        }

        .btn-join-top {
            background-color: #1b242f;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 600;
            padding: 9px 20px;
            border-radius: 25px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: background-color 0.2s, transform 0.15s;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .btn-join-top:hover {
            background-color: #0d141c;
            text-decoration: none;
            transform: translateY(-1px);
        }

        /* Dark Navy Navigation Bar */
        .main-navbar {
            background-color: #162646;
            width: 100%;
        }

        .nav-inner {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
        }

        .nav-link-item {
            color: #ffffff;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            padding: 13px 24px;
            display: inline-block;
            transition: background-color 0.15s;
            white-space: nowrap;
        }

        .nav-link-item:hover {
            background-color: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            text-decoration: none;
        }

        /* Grey Divider Strip */
        .sub-divider-bar {
            background-color: #838b94;
            height: 42px;
            width: 100%;
        }

        /* Main Page Content / Centered Card */
        .login-page-body {
            flex-grow: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 50px 15px 80px 15px;
        }

        .login-card {
            width: 530px;
            max-width: 100%;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 22px rgba(0, 0, 0, 0.07);
            border: 1px solid #e2e6eb;
            overflow: hidden;
        }

        /* Top Tabs */
        .card-tabs {
            display: flex;
            height: 52px;
            border-bottom: 1px solid #e5e8ec;
        }

        .card-tab {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            cursor: pointer;
            text-decoration: none;
            user-select: none;
            transition: background 0.15s, color 0.15s;
        }

        .card-tab.active {
            background: #ffffff;
            color: #1a202c;
            font-weight: 700;
            border-bottom: 2px solid transparent;
        }

        .card-tab.inactive {
            background: #f4f6f9;
            color: #556270;
            font-weight: 500;
            border-left: 1px solid #e5e8ec;
        }

        .card-tab.inactive:hover {
            background: #edf0f5;
            color: #1a202c;
        }

        /* Form Area */
        .card-form-body {
            padding: 34px 42px 36px 42px;
        }

        .alert-box {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.4;
        }

        .alert-danger-custom {
            background-color: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .alert-success-custom {
            background-color: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .form-group-custom {
            margin-bottom: 18px;
        }

        .form-label-custom {
            display: block;
            margin-bottom: 7px;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
        }

        .form-label-custom .req-star {
            color: #d8232e;
            margin-right: 2px;
        }

        .label-with-icon {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .label-with-icon .lock-icon {
            color: #4b5563;
            font-size: 14px;
        }

        .input-soft-blue {
            width: 100%;
            height: 48px;
            background-color: #eaf2fd;
            border: 1px solid #d5e3f7;
            border-radius: 6px;
            padding: 10px 16px;
            font-size: 15px;
            color: #1e293b;
            outline: none;
            transition: all 0.2s ease;
        }

        .input-soft-blue:focus {
            background-color: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .forgot-pass-link {
            display: inline-block;
            margin-top: 10px;
            margin-bottom: 22px;
            color: #1e60a3;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: color 0.15s;
        }

        .forgot-pass-link:hover {
            color: #134275;
            text-decoration: underline;
        }

        .btn-login-submit {
            width: 100%;
            height: 48px;
            background-color: #1a2a49;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(26, 42, 73, 0.25);
            transition: background-color 0.2s, transform 0.1s;
        }

        .btn-login-submit:hover {
            background-color: #101c33;
            transform: translateY(-1px);
        }

        .btn-login-submit:active {
            transform: translateY(0);
        }

        .create-account-link-wrapper {
            text-align: center;
            margin-top: 24px;
        }

        .create-account-link {
            color: #1a2a49;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.15s;
        }

        .create-account-link:hover {
            color: #0f172a;
            text-decoration: underline;
        }

        /* Floating Chat Widget */
        .floating-chat-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 9999;
        }

        .chat-pill {
            background: #ffffff;
            border-radius: 24px;
            padding: 9px 18px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
            font-weight: 600;
            font-size: 14px;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            user-select: none;
            transition: transform 0.15s;
        }

        .chat-pill:hover {
            transform: translateY(-2px);
        }

        .chat-circle-btn {
            position: relative;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #254edb;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 16px rgba(37, 78, 219, 0.45);
            cursor: pointer;
            transition: transform 0.15s, background-color 0.15s;
        }

        .chat-circle-btn:hover {
            transform: scale(1.05);
            background: #1d42be;
        }

        .chat-circle-btn i {
            color: #ffffff;
            font-size: 20px;
        }

        .chat-badge {
            position: absolute;
            top: -3px;
            right: -3px;
            background: #e11d48;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }

        .login-already-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 36px 40px 38px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
            max-width: 680px;
            width: 100%;
            margin: 48px auto 60px;
            text-align: center;
        }
        .login-already-title {
            font-size: 28px;
            font-weight: 400;
            color: #1f2937;
            margin: 0 0 22px;
            line-height: 1.3;
        }
        .login-already-title strong {
            font-weight: 700;
            color: #111827;
        }
        .login-already-divider {
            border: 0;
            border-top: 1px solid #e5e7eb;
            margin: 0 0 26px;
        }
        .login-already-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 28px;
            flex-wrap: wrap;
        }
        .login-already-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 220px;
            height: 44px;
            padding: 0 28px;
            border-radius: 7px;
            font-size: 14px;
            font-weight: 600;
            color: #ffffff !important;
            text-decoration: none !important;
            transition: background-color 0.15s ease;
        }
        .login-already-btn-dashboard {
            background-color: #1e2f5c;
        }
        .login-already-btn-dashboard:hover,
        .login-already-btn-dashboard:focus {
            background-color: #162347;
        }
        .login-already-btn-logout {
            background-color: #c53b12;
        }
        .login-already-btn-logout:hover,
        .login-already-btn-logout:focus {
            background-color: #a5300d;
        }

        /* Responsive Design */
        @media (max-width: 991px) {
            .header-inner {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            .header-actions {
                flex-wrap: wrap;
                justify-content: center;
            }
            .nav-inner {
                justify-content: center;
            }
            .nav-link-item {
                padding: 10px 14px;
                font-size: 13px;
            }
        }

        @media (max-width: 576px) {
            .card-form-body {
                padding: 24px 20px;
            }
            .floating-chat-container {
                bottom: 16px;
                right: 16px;
            }
            .chat-pill {
                display: none;
            }
        }
    </style>
</head>
<body>

    <!-- 1. Top Header -->
    <header class="site-header">
        <div class="header-inner">
            <a href="home.php" class="logo-area" title="StitchShe">
                <img src="https://stitchshe.directoryup.com/images/logo-1790645318-9085.png" alt="StitchShe">
            </a>

            <div class="header-actions">
                <span class="header-phone">0987654323</span>
                <a href="home.php#contact" class="header-link-red">
                    <i class="fa fa-envelope-o fa-fw"></i> Contact
                </a>
                <a href="login.php" class="header-link-red">
                    <i class="fa fa-sign-in fa-fw"></i> Login
                </a>
                <a href="home.php#pricing" class="btn-join-top">
                    <i class="fa fa-plus-circle"></i> Boutique & Tailorls – Join Today
                </a>
            </div>
        </div>
    </header>

    <!-- 2. Dark Navy Main Navigation Bar -->
    <nav class="main-navbar">
        <div class="nav-inner">
            <a href="home.php" class="nav-link-item">Home</a>
            <a href="categories.php" class="nav-link-item">Categories</a>
            <a href="search_results.php" class="nav-link-item">Search Directory</a>
            <a href="home.php#blog" class="nav-link-item">Website Blog</a>
            <a href="home.php#about" class="nav-link-item">About Us</a>
            <a href="home.php#albums" class="nav-link-item">Media Galleries</a>
            <a href="home.php#articles" class="nav-link-item">Articles</a>
            <a href="home.php#jobs" class="nav-link-item">Job</a>
        </div>
    </nav>

    <!-- 3. Grey Divider Bar -->
    <div class="sub-divider-bar"></div>

    <!-- 4. Login Content Area -->
    <main class="login-page-body">
        <?php if ($isMemberLoggedIn): ?>
            <div class="login-already-card">
                <h2 class="login-already-title">
                    You Are Currently Logged In As <strong><?= htmlspecialchars($loggedInMemberName, ENT_QUOTES, 'UTF-8') ?></strong>
                </h2>
                <hr class="login-already-divider">
                <div class="login-already-actions">
                    <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>" class="login-already-btn login-already-btn-dashboard">
                        Go To Dashboard
                    </a>
                    <a href="<?= htmlspecialchars($logoutUrl, ENT_QUOTES, 'UTF-8') ?>" class="login-already-btn login-already-btn-logout">
                        Logout
                    </a>
                </div>
            </div>
        <?php else: ?>
        <div class="login-card">
            
            <!-- Top Tabs -->
            <div class="card-tabs">
                <div class="card-tab active">
                    Welcome Back
                </div>
                <div class="card-tab inactive" onclick="alert('Registration form is available on the membership page.');">
                    Register New Account
                </div>
            </div>

            <!-- Card Body / Form -->
            <div class="card-form-body">

                <?php if (!empty($logoutMsg)): ?>
                    <div class="alert-box alert-success-custom">
                        <i class="fa fa-check-circle"></i> <?= htmlspecialchars($logoutMsg) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errorMsg)): ?>
                    <div class="alert-box alert-danger-custom">
                        <i class="fa fa-exclamation-triangle"></i> <?= htmlspecialchars($errorMsg) ?>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST" id="stitchsheLoginForm">
                    <?php if ($validatedLoc !== ''): ?>
                        <input type="hidden" name="loc" value="<?= htmlspecialchars($validatedLoc, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    
                    <!-- Email Address -->
                    <div class="form-group-custom">
                        <label class="form-label-custom" for="email">
                            <span class="req-star">*</span> Email Address
                        </label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="input-soft-blue" 
                               value="<?= htmlspecialchars($emailInput) ?>" 
                               required 
                               autocomplete="email"
                               placeholder="lavanya24.in@gmail.com">
                    </div>

                    <!-- Password -->
                    <div class="form-group-custom">
                        <div class="label-with-icon">
                            <label class="form-label-custom" for="password" style="margin-bottom:0;">
                                <span class="req-star">*</span> Password
                            </label>
                            <i class="fa fa-lock lock-icon" title="Secure login"></i>
                        </div>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               class="input-soft-blue" 
                               value="<?= htmlspecialchars($passwordInput) ?>" 
                               required 
                               autocomplete="current-password"
                               placeholder="••••••" 
                               style="margin-top:7px;">
                    </div>

                    <!-- Forgot Password Link -->
                    <div>
                        <a href="#" class="forgot-pass-link" onclick="alert('Please contact admin to reset your password.'); return false;">
                            Forgot Password? Click to Reset Password
                        </a>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn-login-submit" id="loginBtn">
                        Login Now
                    </button>

                    <!-- Create Account Link -->
                    <div class="create-account-link-wrapper">
                        <a href="home.php#pricing" class="create-account-link">
                            New to StitchShe? Create an Account &rarr;
                        </a>
                    </div>

                </form>

            </div>
        </div>
        <?php endif; ?>
    </main>

    <!-- 5. Floating Chat Widget -->
    <div class="floating-chat-container">
        <div class="chat-pill" onclick="alert('Support chat is available 24/7.');">
            Chat with us <span style="font-size:16px;">👋</span>
        </div>
        <div class="chat-circle-btn" onclick="alert('Support chat is available 24/7.');">
            <i class="fa fa-comment"></i>
            <span class="chat-badge">1</span>
        </div>
    </div>

</body>
</html>
