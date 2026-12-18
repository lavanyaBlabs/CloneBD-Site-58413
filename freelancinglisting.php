<?php
// freelancinglisting.php - Task 31 Web Page Builder Page Handler (/freelancinglisting)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

require_once __DIR__ . '/config.php';

// Bridge Localhost users_meta custom fields (e.g., open_to_work, hourly_rate, freelancer_portfolio_url) into getUser()
if (!function_exists('getUser')) {
    function getUser($userId, $w = []): array {
        $pdo = getDbConnection();
        $uid = (int)$userId;
        if (!$pdo || $uid <= 0) {
            return [];
        }
        try {
            $stmt = $pdo->prepare("SELECT * FROM users_data WHERE user_id = ? LIMIT 1");
            $stmt->execute([$uid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return [];
            }
            $stmtMeta = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database` = 'users_data' AND database_id = ?");
            $stmtMeta->execute([$uid]);
            while ($mRow = $stmtMeta->fetch(PDO::FETCH_ASSOC)) {
                $mKey = trim((string)($mRow['key'] ?? ''));
                if ($mKey !== '' && (!array_key_exists($mKey, $row) || trim((string)$row[$mKey]) === '')) {
                    $row[$mKey] = (string)($mRow['value'] ?? '');
                }
            }
            return $row;
        } catch (\Throwable $e) {
            return [];
        }
    }
}

require_once __DIR__ . '/bd_template_helpers.php';
require_once __DIR__ . '/api-contact-form.php';

$pdo = getDbConnection();
$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// Bridge Localhost authenticated member session to BD's $_COOKIE['userid'] expectation for this request
if (!empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id'])) {
    $_COOKIE['userid'] = (string)(int)$_SESSION['user_id'];
} else {
    $_COOKIE['userid'] = '';
}

// Localhost compatibility shims for BD core functions used by synchronized Widget #184
if (!function_exists('getUserPhoto')) {
    function getUserPhoto($userId, $listingType = '', $w = []): array {
        $pdo = getDbConnection();
        $uid = (int)$userId;
        if (!$pdo || $uid <= 0) {
            return ['file' => ''];
        }
        try {
            $stmt = $pdo->prepare("SELECT file, type FROM users_photo WHERE user_id = ? ORDER BY FIELD(type, 'photo', 'logo'), photo_id DESC LIMIT 1");
            $stmt->execute([$uid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $file = trim((string)($row['file'] ?? ''));
            if ($file === '') {
                return ['file' => ''];
            }
            if (preg_match('#^https?://#i', $file)) {
                return ['file' => $file];
            }
            $cleanFile = ltrim($file, '/');
            $siteBase = function_exists('bd_get_site_base_path') ? rtrim(bd_get_site_base_path(), '/') : '/CloneBD-Site-58413';
            if (file_exists(__DIR__ . '/pictures/profile/' . $cleanFile)) {
                return ['file' => $siteBase . '/pictures/profile/' . $cleanFile];
            }
            if (file_exists(__DIR__ . '/' . $cleanFile)) {
                return ['file' => $siteBase . '/' . $cleanFile];
            }
            return ['file' => 'https://stitchshe.directoryup.com/pictures/profile/' . $cleanFile];
        } catch (\Throwable $e) {
            return ['file' => ''];
        }
    }
}

if (!function_exists('getProfession')) {
    function getProfession($professionId, $w = []): string {
        $pdo = getDbConnection();
        $pid = (int)$professionId;
        if (!$pdo || $pid <= 0) {
            return '';
        }
        try {
            $stmt = $pdo->prepare("SELECT name FROM list_professions WHERE profession_id = ? LIMIT 1");
            $stmt->execute([$pid]);
            $name = $stmt->fetchColumn();
            return $name !== false ? (string)$name : '';
        } catch (\Throwable $e) {
            return '';
        }
    }
}

// Load synchronized Web Page Builder record from list_seo
$seoRow = null;
if ($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT seo_id, filename, seo_type, title, h1, h2, content FROM list_seo WHERE filename = ? LIMIT 1");
        $stmt->execute(['freelancinglisting']);
        $seoRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (\Throwable $e) {
        error_log('freelancinglisting list_seo lookup error: ' . $e->getMessage());
    }
}

$pageTitle = trim((string)($seoRow['title'] ?? ''));
if ($pageTitle === '') {
    $pageTitle = trim((string)($seoRow['h1'] ?? '')) ?: 'Freelancing Listing';
}
$pageH1 = trim((string)($seoRow['h1'] ?? '')) ?: 'Freelancing Listing';
$rawContent = (string)($seoRow['content'] ?? '');
if (trim($rawContent) === '') {
    $rawContent = '[widget=freelancing-profile-member-details]';
}

$currencySymbol = function_exists('bd_get_currency_symbol') ? bd_get_currency_symbol($pdo) : '$';
$renderedContent = function_exists('replaceBdTokens')
    ? replaceBdTokens($rawContent, [], [], [
        'seo' => $seoRow ?? [],
        'w' => ['member_feature_currency' => $currencySymbol],
    ])
    : $rawContent;

// Rewrite root-relative login URL for localhost subdirectory
$siteBasePrefix = rtrim($siteBase, '/');
if ($siteBasePrefix !== '') {
    $renderedContent = str_replace(
        'href="/login"',
        'href="' . htmlspecialchars($siteBasePrefix, ENT_QUOTES, 'UTF-8') . '/login"',
        $renderedContent
    );
}
?>
<!DOCTYPE html>
<html lang="en-US" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=2, user-scalable=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .fllisting-page-main {
            max-width: 1140px;
            margin: 0 auto;
            padding: 28px 15px 50px;
            min-height: 60vh;
        }
        .fllisting-page-h1 {
            font-size: 32px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 22px 0;
            text-align: center;
        }
    </style>
</head>
<body>
    <?php
    $GLOBALS['is_getmatched_page'] = true;
    include __DIR__ . '/navbar.php';
    ?>

    <main class="fllisting-page-main">
        <div class="container">
            <?php if ($pageH1 !== ''): ?>
                <h1 class="fllisting-page-h1"><?= htmlspecialchars($pageH1, ENT_QUOTES, 'UTF-8') ?></h1>
            <?php endif; ?>
            <div class="fllisting-page-content">
                <?= $renderedContent ?>
            </div>
        </div>
    </main>

    <?php if (file_exists(__DIR__ . '/footer.php')) { include __DIR__ . '/footer.php'; } ?>
</body>
</html>
