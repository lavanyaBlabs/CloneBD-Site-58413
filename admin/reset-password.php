<?php
// admin/reset-password.php - Brilliant Directories Admin Password Reset Page
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../admin_auth.php';

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$validation = admin_validate_reset_token($token);

$errorMsg = '';
$successMsg = '';
$passwordUpdated = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$validation['valid']) {
        $errorMsg = $validation['message'];
    } else {
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        $result = admin_complete_password_reset($token, $newPassword, $confirmPassword);
        if ($result['success']) {
            $successMsg = $result['message'];
            $passwordUpdated = true;
        } else {
            $errorMsg = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password - StitchShe Admin Area</title>
    <!-- Google Fonts Quicksand -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Quicksand:400,500,600,700&display=swap">
    <!-- FontAwesome for Lock & Eye Icons -->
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
            margin-bottom: 26px;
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
        .form-group.last-group {
            margin-bottom: 22px;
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
            padding: 10px 40px 10px 16px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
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
        .password-toggle-btn {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            cursor: pointer;
            font-size: 14px;
            border: none;
            background: transparent;
            padding: 4px;
        }
        .password-toggle-btn:hover {
            color: #111827;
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
            text-decoration: none;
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
        <?php if ($passwordUpdated): ?>
            <!-- Success Screen -->
            <h1 class="admin-login-title">Password Reset Complete</h1>
            <p class="admin-login-subtitle">Your password has been successfully updated.</p>

            <div class="admin-login-alert admin-login-success" role="alert">
                <i class="fa fa-check-circle" style="margin-right: 5px;"></i>
                <?= htmlspecialchars($successMsg) ?>
            </div>

            <a href="login.php" class="btn-login-now">
                Log In to Admin Area
            </a>

        <?php elseif (!$validation['valid']): ?>
            <!-- Invalid or Expired Token Screen -->
            <h1 class="admin-login-title">Reset Link Expired</h1>
            <p class="admin-login-subtitle">This password reset link is invalid or expired.</p>

            <div class="admin-login-alert" role="alert">
                <i class="fa fa-exclamation-circle" style="margin-right: 5px;"></i>
                <?= htmlspecialchars($validation['message']) ?>
            </div>

            <a href="login.php?action=retrieve" class="btn-login-now">
                Request New Reset Link
            </a>

            <div class="forgot-password-wrap">
                <a href="login.php" class="forgot-password-link">
                    Return to Login Page
                </a>
            </div>

        <?php else: ?>
            <!-- Set New Password Form -->
            <h1 class="admin-login-title">Create New Password</h1>
            <p class="admin-login-subtitle">For administrator <strong><?= htmlspecialchars($validation['email']) ?></strong></p>

            <?php if (!empty($errorMsg)): ?>
            <div class="admin-login-alert" role="alert">
                <i class="fa fa-exclamation-circle" style="margin-right: 5px;"></i>
                <?= htmlspecialchars($errorMsg) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="reset-password.php?token=<?= urlencode($token) ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="form-group">
                    <input 
                        type="password" 
                        name="new_password" 
                        id="new_password" 
                        class="form-control-admin" 
                        placeholder="Enter New Password" 
                        required 
                        autofocus
                        autocomplete="new-password"
                    >
                    <button type="button" class="password-toggle-btn" onclick="togglePass('new_password', this)" title="Show/Hide Password" aria-label="Show or hide password">
                        <i class="fa fa-eye"></i>
                    </button>
                </div>

                <div class="form-group last-group">
                    <input 
                        type="password" 
                        name="confirm_password" 
                        id="confirm_password" 
                        class="form-control-admin" 
                        placeholder="Confirm New Password" 
                        required 
                        autocomplete="new-password"
                    >
                    <button type="button" class="password-toggle-btn" onclick="togglePass('confirm_password', this)" title="Show/Hide Password" aria-label="Show or hide password">
                        <i class="fa fa-eye"></i>
                    </button>
                </div>

                <button type="submit" class="btn-login-now">
                    Update Password
                </button>

                <div class="forgot-password-wrap">
                    <a href="login.php" class="forgot-password-link">
                        Have Password? Return to Login Page
                    </a>
                </div>
            </form>

            <script>
                function togglePass(inputId, btn) {
                    var input = document.getElementById(inputId);
                    var icon = btn.querySelector('i');
                    if (!input || !icon) return;
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                }
            </script>
        <?php endif; ?>
    </div>

</body>
</html>
