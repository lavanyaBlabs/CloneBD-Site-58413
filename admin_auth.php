<?php
// admin_auth.php - Centralized Admin Authentication & Session Management
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';

/**
 * Check if an administrator is currently authenticated.
 */
function is_admin_logged_in(): bool {
    return !empty($_SESSION['admin_logged_in']) && !empty($_SESSION['admin_email']);
}

/**
 * Get current authenticated administrator email.
 */
function get_admin_email(): string {
    return (string)($_SESSION['admin_email'] ?? 'admin@stitchshe.directoryup.com');
}

/**
 * Guard protected admin routes; redirect to admin login page if unauthenticated.
 */
function require_admin_login(): void {
    if (!is_admin_logged_in()) {
        $siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
        header('Location: ' . $siteBase . '/admin/login.php');
        exit;
    }
}

/**
 * Authenticate admin against `login` table and environment credentials.
 */
function authenticate_admin(string $email, string $password): array {
    $email = trim($email);
    if (empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'Please enter both your email address and password.'];
    }

    $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
    $adminUser = null;

    if ($pdo) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM `login` WHERE `email` = ? LIMIT 1");
            $stmt->execute([$email]);
            $adminUser = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log("DB Admin login query error: " . $e->getMessage());
        }
    }

    $envAdminEmail = getenv('ADMIN_EMAIL') ?: 'admin@stitchshe.directoryup.com';
    $envAdminPass = getenv('ADMIN_PASSWORD') ?: 'Admin@123456';

    $isValid = false;

    if ($adminUser) {
        $storedHash = (string)($adminUser['password'] ?? '');
        if (!empty($storedHash) && password_verify($password, $storedHash)) {
            $isValid = true;
        } elseif (!empty($storedHash) && hash_equals($storedHash, md5($password))) {
            $isValid = true;
            // Upgrade md5 hash to bcrypt
            if ($pdo && !empty($adminUser['id'])) {
                try {
                    $upd = $pdo->prepare("UPDATE `login` SET `password` = ? WHERE `id` = ?");
                    $upd->execute([password_hash($password, PASSWORD_DEFAULT), $adminUser['id']]);
                } catch (\Throwable $e) {}
            }
        } elseif (hash_equals($envAdminPass, $password)) {
            $isValid = true;
        }
    } elseif (strcasecmp($email, $envAdminEmail) === 0 && hash_equals($envAdminPass, $password)) {
        $isValid = true;
        // Optionally store into login table
        if ($pdo) {
            try {
                $ins = $pdo->prepare("INSERT INTO `login` (`email`, `password`, `createdAt`) VALUES (?, ?, NOW())");
                $ins->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
                $adminUser = ['id' => $pdo->lastInsertId(), 'email' => $email];
            } catch (\Throwable $e) {}
        }
    }

    if ($isValid) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = (int)($adminUser['id'] ?? 1);
        $_SESSION['admin_email'] = $email;
        $_SESSION['admin_role'] = 'Administrator';
        $_SESSION['admin_login_time'] = time();

        return ['success' => true, 'email' => $email];
    }

    return ['success' => false, 'message' => 'Invalid email address or password. Please try again.'];
}

/**
 * Destroy admin session securely.
 */
function admin_sign_out(): void {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }
    unset(
        $_SESSION['admin_logged_in'],
        $_SESSION['admin_id'],
        $_SESSION['admin_email'],
        $_SESSION['admin_role'],
        $_SESSION['admin_login_time']
    );
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Send password reset email using PHPMailer & AWS SES SMTP settings from .env
 */
function send_admin_reset_email(string $toEmail, string $resetUrl): array {
    $autoloadPath = __DIR__ . '/vendor/autoload.php';
    if (!file_exists($autoloadPath)) {
        return ['success' => false, 'message' => 'Mailer vendor library not found.'];
    }
    require_once $autoloadPath;

    $smtpHost = getenv('SMTP_HOST') ?: ($_ENV['SMTP_HOST'] ?? 'email-smtp.us-west-2.amazonaws.com');
    $smtpPort = (int)(getenv('SMTP_PORT') ?: ($_ENV['SMTP_PORT'] ?? 587));
    $smtpUser = getenv('SMTP_USERNAME') ?: ($_ENV['SMTP_USERNAME'] ?? '');
    $smtpPass = getenv('SMTP_PASSWORD') ?: ($_ENV['SMTP_PASSWORD'] ?? '');
    $smtpFrom = getenv('SMTP_FROM_EMAIL') ?: ($_ENV['SMTP_FROM_EMAIL'] ?? 'noreply@work.businesslabs.org');
    $smtpFromName = getenv('SMTP_FROM_NAME') ?: ($_ENV['SMTP_FROM_NAME'] ?? 'StitchShe Directory');

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $smtpHost;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
        $mail->Port       = $smtpPort;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout    = 8;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($smtpFrom, $smtpFromName);
        $mail->addAddress($toEmail);

        $subject = 'Reset Your Password - StitchShe Admin Area';
        $mail->Subject = $subject;

        $htmlBody = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #F8FBFF; color: #1f2937; margin: 0; padding: 20px; }
        .email-container { max-width: 540px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #e5e7eb; padding: 36px 32px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .email-header { text-align: center; margin-bottom: 24px; padding-bottom: 20px; border-bottom: 1px solid #f3f4f6; }
        .email-title { font-size: 20px; font-weight: 700; color: #111827; margin: 0 0 6px 0; }
        .email-subtitle { font-size: 14px; color: #6b7280; margin: 0; }
        .content-p { font-size: 14.5px; line-height: 1.6; color: #374151; margin: 0 0 16px 0; }
        .btn-container { text-align: center; margin: 28px 0; }
        .reset-button { display: inline-block; background-color: #276CCF; color: #ffffff !important; text-decoration: none; font-size: 15px; font-weight: 600; padding: 13px 28px; border-radius: 6px; }
        .link-alt { font-size: 12.5px; color: #6b7280; word-break: break-all; line-height: 1.5; margin-top: 24px; }
        .link-alt a { color: #276CCF; }
        .footer-note { font-size: 12px; color: #9ca3af; margin-top: 28px; padding-top: 16px; border-top: 1px solid #f3f4f6; text-align: center; }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <h1 class="email-title">StitchShe Directory</h1>
            <p class="email-subtitle">Admin Area Password Assistance</p>
        </div>
        <p class="content-p">Hello,</p>
        <p class="content-p">We received a request to reset the password for your StitchShe administrator account (<strong>{$toEmail}</strong>).</p>
        <p class="content-p">Click the button below to choose a new password. This reset link will expire in <strong>30 minutes</strong>.</p>
        
        <div class="btn-container">
            <a href="{$resetUrl}" class="reset-button" target="_blank">Reset My Password</a>
        </div>
        
        <p class="content-p">If you did not request this password reset, please disregard this email. Your password will remain unchanged and your account stays secure.</p>
        
        <div class="link-alt">
            If the button doesn't work, copy and paste this link into your browser:<br>
            <a href="{$resetUrl}" target="_blank">{$resetUrl}</a>
        </div>
        
        <div class="footer-note">
            This is an automated message from StitchShe Directory Admin Authentication. Please do not reply to this email.
        </div>
    </div>
</body>
</html>
HTML;

        $plainText = "Hello,\n\nWe received a request to reset your StitchShe Admin password.\n\nPlease visit the following link to reset your password (valid for 30 minutes):\n{$resetUrl}\n\nIf you did not request this, please ignore this email.\n";

        $mail->isHTML(true);
        $mail->Body    = $htmlBody;
        $mail->AltBody = $plainText;

        $mail->send();

        // Optional log in email_outbox
        $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("INSERT INTO `email_outbox` 
                    (`to_email`, `from_email`, `from_name`, `subject`, `html`, `text`, `digest`, `api_key_id`, `status`, `response`, `params`, `source`, `send_date`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, '', 'success', ?, ?, 'admin:password_reset', NOW())");
                $stmt->execute([
                    $toEmail,
                    $smtpFrom,
                    $smtpFromName,
                    $subject,
                    @gzcompress($htmlBody) ?: $htmlBody,
                    @gzcompress($plainText) ?: $plainText,
                    substr($plainText, 0, 250),
                    json_encode(['mailer' => 'PHPMailer', 'status' => 'sent']),
                    json_encode(['action' => 'admin_reset_password', 'email' => $toEmail])
                ]);
            } catch (\Throwable $e) {
                error_log("Outbox log error: " . $e->getMessage());
            }
        }

        return ['success' => true, 'message' => 'Reset email dispatched successfully.'];
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        $errMsg = $mail->ErrorInfo ?: $e->getMessage();
        error_log("Admin reset PHPMailer error: " . $errMsg);
        return ['success' => false, 'message' => 'Email delivery failed: ' . $errMsg];
    } catch (\Throwable $e) {
        error_log("Admin reset general error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Email delivery failed: ' . $e->getMessage()];
    }
}

/**
 * Handle admin request for password reset:
 * 1. Validate email.
 * 2. Verify admin exists in login table / env.
 * 3. Generate secure random token & hash it.
 * 4. Store hashed token in `admin_password_resets` with 30-min expiration.
 * 5. Send reset email via PHPMailer.
 */
function admin_request_password_reset(string $email, ?string $siteBaseUrl = null): array {
    $email = trim($email);

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Please enter a valid email address.'];
    }

    $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
    $adminFound = false;

    if ($pdo) {
        try {
            $stmt = $pdo->prepare("SELECT `id`, `email` FROM `login` WHERE LOWER(`email`) = LOWER(?) LIMIT 1");
            $stmt->execute([$email]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $adminFound = true;
                $email = (string)$row['email'];
            }
        } catch (\Throwable $e) {
            error_log("DB check admin email error: " . $e->getMessage());
        }
    }

    $envAdminEmail = getenv('ADMIN_EMAIL') ?: 'admin@stitchshe.directoryup.com';
    if (!$adminFound && strcasecmp($email, $envAdminEmail) === 0) {
        $adminFound = true;
        $email = $envAdminEmail;
    }

    if (!$adminFound) {
        return ['success' => false, 'message' => 'No administrator account found with that email address.'];
    }

    // Generate cryptographically secure random token (64 hex characters)
    try {
        $rawToken = bin2hex(random_bytes(32));
    } catch (\Throwable $e) {
        $rawToken = bin2hex(openssl_random_pseudo_bytes(32));
    }
    $tokenHash = hash('sha256', $rawToken);

    if ($pdo) {
        try {
            // Invalidate older unused reset tokens for this email
            $stmtInv = $pdo->prepare("UPDATE `admin_password_resets` SET `used_at` = NOW() WHERE LOWER(`email`) = LOWER(?) AND `used_at` IS NULL");
            $stmtInv->execute([$email]);

            // Insert new reset token valid for 30 minutes
            $stmtIns = $pdo->prepare("INSERT INTO `admin_password_resets` (`email`, `token_hash`, `expires_at`, `created_at`) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), NOW())");
            $stmtIns->execute([$email, $tokenHash]);
        } catch (\Throwable $e) {
            error_log("Failed to insert admin_password_resets: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error generating reset token.'];
        }
    }

    // Determine host & base url
    if ($siteBaseUrl === null) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
        $siteBaseUrl = "{$protocol}://{$host}{$base}";
    }

    $resetUrl = rtrim($siteBaseUrl, '/') . '/admin/reset-password.php?token=' . urlencode($rawToken);

    // Send email
    $mailResult = send_admin_reset_email($email, $resetUrl);

    if (!$mailResult['success']) {
        return ['success' => false, 'message' => $mailResult['message']];
    }

    return [
        'success' => true,
        'message' => 'A password reset link has been sent to ' . htmlspecialchars($email) . '. Please check your inbox and spam folder.',
        'raw_token' => $rawToken // for automated testing/validation if needed
    ];
}

/**
 * Validate password reset token:
 * Checks SHA-256 hash against `admin_password_resets`, expiration, and used state.
 */
function admin_validate_reset_token(string $rawToken): array {
    $rawToken = trim($rawToken);
    if (empty($rawToken) || strlen($rawToken) < 32) {
        return ['valid' => false, 'message' => 'Invalid or malformed password reset link.'];
    }

    $tokenHash = hash('sha256', $rawToken);
    $pdo = function_exists('getDbConnection') ? getDbConnection() : null;

    if (!$pdo) {
        return ['valid' => false, 'message' => 'Database connection unavailable.'];
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM `admin_password_resets` WHERE `token_hash` = ? LIMIT 1");
        $stmt->execute([$tokenHash]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            return ['valid' => false, 'message' => 'This password reset link is invalid or does not exist.'];
        }

        if (!empty($record['used_at'])) {
            return ['valid' => false, 'message' => 'This password reset link has already been used. Please request a new link.'];
        }

        $expiresAt = strtotime((string)$record['expires_at']);
        if ($expiresAt !== false && $expiresAt < time()) {
            return ['valid' => false, 'message' => 'This password reset link has expired (links are valid for 30 minutes). Please request a new link.'];
        }

        return [
            'valid' => true,
            'email' => (string)$record['email'],
            'record' => $record
        ];
    } catch (\Throwable $e) {
        error_log("Token validation error: " . $e->getMessage());
        return ['valid' => false, 'message' => 'An error occurred while validating your reset link.'];
    }
}

/**
 * Complete password reset:
 * Updates `login` table with new password hash and marks token as used.
 */
function admin_complete_password_reset(string $rawToken, string $newPassword, string $confirmPassword): array {
    $newPassword = trim($newPassword);
    $confirmPassword = trim($confirmPassword);

    if (empty($newPassword)) {
        return ['success' => false, 'message' => 'Please enter a new password.'];
    }

    if (strlen($newPassword) < 6) {
        return ['success' => false, 'message' => 'New password must be at least 6 characters long.'];
    }

    if ($newPassword !== $confirmPassword) {
        return ['success' => false, 'message' => 'The entered passwords do not match. Please verify and try again.'];
    }

    $validation = admin_validate_reset_token($rawToken);
    if (!$validation['valid']) {
        return ['success' => false, 'message' => $validation['message']];
    }

    $email = $validation['email'];
    $resetId = (int)$validation['record']['id'];
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

    $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
    if (!$pdo) {
        return ['success' => false, 'message' => 'Database connection unavailable.'];
    }

    try {
        // Update password in login table
        $stmt = $pdo->prepare("SELECT `id` FROM `login` WHERE LOWER(`email`) = LOWER(?) LIMIT 1");
        $stmt->execute([$email]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $upd = $pdo->prepare("UPDATE `login` SET `password` = ? WHERE `id` = ?");
            $upd->execute([$hashedPassword, $existing['id']]);
        } else {
            $ins = $pdo->prepare("INSERT INTO `login` (`email`, `password`, `createdAt`) VALUES (?, ?, NOW())");
            $ins->execute([$email, $hashedPassword]);
        }

        // Mark token as used
        $updToken = $pdo->prepare("UPDATE `admin_password_resets` SET `used_at` = NOW() WHERE `id` = ?");
        $updToken->execute([$resetId]);

        return [
            'success' => true,
            'message' => 'Your password has been successfully reset! You can now log in with your new credentials.',
            'email' => $email
        ];
    } catch (\Throwable $e) {
        error_log("Failed to complete password reset: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update password in database: ' . $e->getMessage()];
    }
}

