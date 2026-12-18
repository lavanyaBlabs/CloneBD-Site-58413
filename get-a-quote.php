<?php
// get-a-quote.php - Task 9 Web Page Builder Page Handler (/get-a-quote)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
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
        $stmt->execute(['get-a-quote']);
        $seoRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (\Throwable $e) {
        error_log('get-a-quote list_seo lookup error: ' . $e->getMessage());
    }
}

$pageTitle = trim((string)($seoRow['title'] ?? ''));
if ($pageTitle === '') {
    $pageTitle = trim((string)($seoRow['h1'] ?? '')) ?: 'Custom Quote Request';
}
$pageH1 = trim((string)($seoRow['h1'] ?? '')) ?: 'Custom Quote Request';
$rawContent = (string)($seoRow['content'] ?? '');
if (trim($rawContent) === '') {
    $rawContent = '[widget=quote-request-form]';
}

// Render synchronized page content BEFORE HTML output so widget AJAX POSTs return clean JSON and exit
$renderedContent = function_exists('replaceBdTokens')
    ? replaceBdTokens($rawContent, [], [], ['seo' => $seoRow ?? []])
    : $rawContent;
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .qrf-page-main {
            max-width: 1140px;
            margin: 0 auto;
            padding: 30px 15px 50px;
            min-height: 60vh;
        }
        .qrf-page-h1 {
            font-size: 32px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 22px 0;
            text-align: center;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/navbar.php'; ?>

    <main class="qrf-page-main">
        <div class="container">
            <h1 class="qrf-page-h1"><?= htmlspecialchars($pageH1, ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="qrf-page-content">
                <?= $renderedContent ?>
            </div>
        </div>
    </main>

    <?php if (file_exists(__DIR__ . '/footer.php')) { include __DIR__ . '/footer.php'; } ?>
</body>
</html>
