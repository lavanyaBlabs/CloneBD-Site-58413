<?php
// joins.php - Web Page Builder Page Handler (/joins)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/bd_template_helpers.php';
require_once __DIR__ . '/api-contact-form.php';

$pdo = getDbConnection();
$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// Load synchronized Web Page Builder record from list_seo
$seoRow = null;
if ($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT seo_id, filename, seo_type, title, h1, h2, content FROM list_seo WHERE filename = ? LIMIT 1");
        $stmt->execute(['joins']);
        $seoRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (\Throwable $e) {
        error_log('joins list_seo lookup error: ' . $e->getMessage());
    }
}

$pageTitle = trim((string)($seoRow['title'] ?? ''));
if ($pageTitle === '') {
    $pageTitle = trim((string)($seoRow['h1'] ?? '')) ?: 'Create Your Account | StitchShe';
}
$pageH1 = trim((string)($seoRow['h1'] ?? ''));
$rawContent = (string)($seoRow['content'] ?? '');
if (trim($rawContent) === '') {
    $rawContent = '[widget=join-profile-selector]';
}

// Render synchronized page content dynamically via BD shortcode engine
$renderedContent = function_exists('replaceBdTokens')
    ? replaceBdTokens($rawContent, [], [], ['seo' => $seoRow ?? []])
    : $rawContent;

// Guard against shared widget renderer double-wrapping <script> tags from widget_javascript
$renderedContent = preg_replace('#<script>\s*(<script\b[^>]*>)#i', '$1', $renderedContent);
$renderedContent = preg_replace('#</script>\s*</script>#i', '</script>', $renderedContent);

// Rewrite root-relative registration & login URLs for localhost subdirectory
$siteBasePrefix = rtrim($siteBase, '/');
if ($siteBasePrefix !== '') {
    $renderedContent = str_replace(
        [
            'action="/api/widget/json/get/custom-join-signup-action"',
            "window.location.assign('/login?loc=/account/contact')",
        ],
        [
            'action="' . htmlspecialchars($siteBasePrefix, ENT_QUOTES, 'UTF-8') . '/api/widget/json/get/custom-join-signup-action"',
            "window.location.assign('" . $siteBasePrefix . "/login?loc=/account/contact')",
        ],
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
        .joins-page-main {
            max-width: 1140px;
            margin: 0 auto;
            padding: 20px 15px 50px;
            min-height: 60vh;
        }
        .joins-page-h1 {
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

    <main class="joins-page-main">
        <div class="container">
            <?php if ($pageH1 !== ''): ?>
                <h1 class="joins-page-h1"><?= htmlspecialchars($pageH1, ENT_QUOTES, 'UTF-8') ?></h1>
            <?php endif; ?>
            <div class="joins-page-content">
                <?= $renderedContent ?>
            </div>
        </div>
    </main>

    <?php if (file_exists(__DIR__ . '/footer.php')) { include __DIR__ . '/footer.php'; } ?>
</body>
</html>
