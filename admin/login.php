<?php
// admin/login.php - Pixel-Perfect Brilliant Directories Admin Login & Password Reset Request Page
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../admin_auth.php';

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// If already authenticated as administrator, redirect directly to admin dashboard
if (is_admin_logged_in()) {
    header('Location: ' . $siteBase . '/');
    exit;
}

$action = (string)($_GET['action'] ?? 'login');
$isRetrieve = ($action === 'retrieve' || $action === 'forgot');

$errorMsg = '';
$successMsg = '';
$emailInput = trim((string)($_POST['email'] ?? ''));

// Handle form submissions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if ($isRetrieve) {
        // Password Reset Request
        $resetResult = admin_request_password_reset($emailInput);
        if ($resetResult['success']) {
            $successMsg = $resetResult['message'];
            $emailInput = ''; // Clear on success
        } else {
            $errorMsg = $resetResult['message'];
        }
    } else {
        // Standard Admin Authentication
        $password = (string)($_POST['password'] ?? '');
        $authResult = authenticate_admin($emailInput, $password);

        if ($authResult['success']) {
            $redirectUrl = !empty($_GET['redirect']) ? (string)$_GET['redirect'] : ($siteBase . '/');
            header('Location: ' . $redirectUrl);
            exit;
        } else {
            $errorMsg = $authResult['message'] ?? 'Invalid email address or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isRetrieve ? 'Reset My Password' : 'Admin Area Login' ?></title>
    <!-- Google Fonts Quicksand -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Quicksand:400,500,600,700&display=swap">
    <!-- FontAwesome for Lock Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            background-color: #F8FBFF;
            font-family: 'Quicksand', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #111827;
        }
        .admin-login-card {
            background-color: #FFFFFF;
            width: 100%;
            max-width: 430px;
            border-radius: 20px;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.035);
            border: 1px solid rgba(226, 232, 240, 0.7);
            padding: 48px 38px 40px 38px;
            text-align: center;
        }
        .admin-login-title {
            font-size: 25px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 8px;
            letter-spacing: -0.2px;
        }
        .admin-login-subtitle {
            font-size: 13.5px;
            color: #374151;
            margin-bottom: 28px;
            line-height: 1.5;
        }
        .admin-login-subtitle strong {
            font-weight: 700;
            color: #111827;
        }
        .admin-login-alert {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            border-radius: 6px;
            padding: 11px 14px;
            font-size: 13px;
            font-weight: 500;
            text-align: center;
            margin-bottom: 22px;
            line-height: 1.45;
        }
        .admin-login-alert.admin-login-success {
            background-color: #ecfdf5;
            border-color: #a7f3d0;
            color: #065f46;
        }
        .form-group {
            margin-bottom: 16px;
            position: relative;
            width: 100%;
        }
        .form-group.password-group {
            margin-bottom: 20px;
        }
        .form-control-admin {
            width: 100%;
            height: 46px;
            background-color: #EDF4FF;
            border: 1px solid #d9e6f7;
            border-radius: 6px;
            font-size: 14px;
            color: #1f2937;
            font-family: inherit;
            text-align: center;
            padding: 10px 16px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .form-group.password-group .form-control-admin {
            padding-right: 35px;
        }
        .form-control-admin::placeholder {
            color: #9ca3af;
            opacity: 1;
            text-align: center;
            font-size: 13.5px;
        }
        .form-control-admin:focus {
            border-color: #276CCF;
            background-color: #EDF4FF;
            box-shadow: 0 0 0 2px rgba(39, 108, 207, 0.15);
        }
        .password-lock-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #111827;
            font-size: 12px;
            pointer-events: none;
        }
        .btn-login-now {
            width: 100%;
            height: 46px;
            background-color: #276CCF;
            color: #FFFFFF;
            border: none;
            border-radius: 6px;
            font-size: 14.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: background-color 0.15s ease;
            margin-bottom: 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-login-now:hover {
            background-color: #1f5cb5;
        }
        .btn-login-now:active {
            background-color: #1a4f9e;
        }
        .forgot-password-wrap {
            text-align: center;
        }
        .forgot-password-link {
            font-size: 12.5px;
            color: #5588D5;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.15s ease, text-decoration 0.15s ease;
        }
        .forgot-password-link:hover {
            color: #276CCF;
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="admin-login-card">
        <?php if ($isRetrieve): ?>
            <!-- Reset My Password Card (Matching BD Reference UI) -->
            <h1 class="admin-login-title">Reset My Password</h1>
            <p class="admin-login-subtitle">Enter <strong>Account Email Address</strong></p>

            <?php if (!empty($successMsg)): ?>
            <div class="admin-login-alert admin-login-success" role="alert">
                <i class="fa fa-check-circle" style="margin-right: 5px;"></i>
                <?= htmlspecialchars($successMsg) ?>
            </div>
            <?php elseif (!empty($errorMsg)): ?>
            <div class="admin-login-alert" role="alert">
                <i class="fa fa-exclamation-circle" style="margin-right: 5px;"></i>
                <?= htmlspecialchars($errorMsg) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="login.php?action=retrieve">
                <div class="form-group">
                    <input 
                        type="email" 
                        name="email" 
                        class="form-control-admin" 
                        placeholder="Enter Email Address" 
                        value="<?= htmlspecialchars($emailInput) ?>" 
                        required 
                        autofocus
                        autocomplete="email"
                    >
                </div>

                <button type="submit" class="btn-login-now" style="margin-top: 4px;">
                    Send Password Reset Email
                </button>

                <div class="forgot-password-wrap">
                    <a href="login.php" class="forgot-password-link">
                        Have Password? Return to Login Page
                    </a>
                </div>
            </form>

        <?php else: ?>
            <!-- Standard Admin Area Login Card -->
            <h1 class="admin-login-title">Admin Area Login</h1>
            <p class="admin-login-subtitle">Enter <strong>Account Email Address</strong> and <strong>Password</strong></p>

            <?php if (!empty($errorMsg)): ?>
            <div class="admin-login-alert" role="alert">
                <i class="fa fa-exclamation-circle" style="margin-right: 5px;"></i>
                <?= htmlspecialchars($errorMsg) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="login.php<?= !empty($_GET['redirect']) ? '?redirect=' . urlencode((string)$_GET['redirect']) : '' ?>">
                <div class="form-group">
                    <input 
                        type="email" 
                        name="email" 
                        class="form-control-admin" 
                        placeholder="Enter Email Address" 
                        value="<?= htmlspecialchars($emailInput) ?>" 
                        required 
                        autofocus
                        autocomplete="username"
                    >
                </div>

                <div class="form-group password-group">
                    <input 
                        type="password" 
                        name="password" 
                        class="form-control-admin" 
                        placeholder="Enter Password" 
                        required 
                        autocomplete="current-password"
                    >
                    <i class="fa fa-lock password-lock-icon" aria-hidden="true"></i>
                </div>

                <button type="submit" class="btn-login-now">
                    Log In Now
                </button>

                <div class="forgot-password-wrap">
                    <a href="login.php?action=retrieve" class="forgot-password-link">
                        Forgot Password? Click to Reset
                    </a>
                </div>
            </form>
        <?php endif; ?>
    </div>

</body>
</html>
