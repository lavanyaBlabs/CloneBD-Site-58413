<?php
// agencylisting.php - Task 30 Web Page Builder Page Handler (/agencylisting)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

require_once __DIR__ . '/config.php';

// Bridge Localhost users_meta custom fields into getUser() before bd_template_helpers.php defines its fallback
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

// Localhost compatibility shim for getUserPhoto() used by synchronized Widget #181
if (!function_exists('getUserPhoto')) {
    function getUserPhoto($userId, $listingType = '', $w = []): array {
        $pdo = getDbConnection();
        $uid = (int)$userId;
        if (!$pdo || $uid <= 0) {
            return ['file' => ''];
        }
        try {
            $isCompany = (strcasecmp(trim((string)$listingType), 'Company') === 0 || strcasecmp(trim((string)$listingType), 'Business') === 0);
            $orderSql = $isCompany
                ? "ORDER BY FIELD(type, 'logo', 'photo'), photo_id DESC LIMIT 1"
                : "ORDER BY FIELD(type, 'photo', 'logo'), photo_id DESC LIMIT 1";
            $stmt = $pdo->prepare("SELECT file, type FROM users_photo WHERE user_id = ? " . $orderSql);
            $stmt->execute([$uid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $file = trim((string)($row['file'] ?? ''));
            $pType = trim((string)($row['type'] ?? 'photo'));
            if ($file === '') {
                return ['file' => ''];
            }
            if (preg_match('#^https?://#i', $file)) {
                return ['file' => $file];
            }
            $cleanFile = ltrim($file, '/');
            $siteBase = function_exists('bd_get_site_base_path') ? rtrim(bd_get_site_base_path(), '/') : '/CloneBD-Site-58413';
            if ($pType === 'logo') {
                if (file_exists(__DIR__ . '/logos/profile/' . $cleanFile)) {
                    return ['file' => $siteBase . '/logos/profile/' . $cleanFile];
                }
                if (file_exists(__DIR__ . '/pictures/profile/' . $cleanFile)) {
                    return ['file' => $siteBase . '/pictures/profile/' . $cleanFile];
                }
                return ['file' => 'https://stitchshe.directoryup.com/logos/profile/' . $cleanFile];
            }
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

// Load synchronized Web Page Builder record from list_seo
$seoRow = null;
if ($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT seo_id, filename, seo_type, title, h1, h2, content FROM list_seo WHERE filename = ? LIMIT 1");
        $stmt->execute(['agencylisting']);
        $seoRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (\Throwable $e) {
        error_log('agencylisting list_seo lookup error: ' . $e->getMessage());
    }
}

$pageTitle = trim((string)($seoRow['title'] ?? ''));
if ($pageTitle === '') {
    $pageTitle = trim((string)($seoRow['h1'] ?? '')) ?: 'Agency Listing';
}
$pageH1 = trim((string)($seoRow['h1'] ?? '')) ?: 'Agency Listing';
$rawContent = (string)($seoRow['content'] ?? '');
if (trim($rawContent) === '') {
    $rawContent = '[widget=agency-profile-member-details]';
}

// Render synchronized widget and form shortcodes dynamically via BD shortcode engine
$renderedContent = function_exists('replaceBdTokens')
    ? replaceBdTokens($rawContent, [], [], ['seo' => $seoRow ?? []])
    : $rawContent;

// Ensure synchronized widget_style CSS is loaded even when Widget #181 returns early (guest / individual notice)
$widgetStyleCss = '';
if ($pdo && stripos($renderedContent, '<style') === false) {
    try {
        $stmtCss = $pdo->prepare("SELECT widget_style FROM data_widgets WHERE widget_name = 'agency-profile-member-details' OR widget_id = 181 LIMIT 1");
        $stmtCss->execute();
        $widgetStyleCss = trim((string)$stmtCss->fetchColumn());
    } catch (\Throwable $e) {}
}

// Rewrite root-relative links for localhost subdirectory
$siteBasePrefix = rtrim($siteBase, '/');
if ($siteBasePrefix !== '') {
    $renderedContent = str_replace(
        ['href="/login"', 'href="/developerlisting"'],
        [
            'href="' . htmlspecialchars($siteBasePrefix, ENT_QUOTES, 'UTF-8') . '/login"',
            'href="' . htmlspecialchars($siteBasePrefix, ENT_QUOTES, 'UTF-8') . '/developerlisting"',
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
        .agencylisting-page-main {
            max-width: 1140px;
            margin: 0 auto;
            padding: 28px 15px 50px;
            min-height: 60vh;
        }
        .agencylisting-page-h1 {
            font-size: 32px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 22px 0;
            text-align: center;
        }
        #quoteThisBusinessModal .modal-content {
            border-radius: 10px;
            border: 1px solid #dbe4f0;
            overflow: hidden;
        }
        #quoteThisBusinessModal .modal-header {
            background: #0f2347;
            color: #ffffff;
            border-bottom: 1px solid #1b3668;
        }
        #quoteThisBusinessModal .modal-header .close {
            color: #ffffff;
            opacity: 0.85;
            text-shadow: none;
        }
        #quoteThisBusinessModal .modal-title {
            font-weight: 700;
            color: #ffffff;
        }
    </style>
    <?php if ($widgetStyleCss !== ''): ?>
    <style><?= $widgetStyleCss ?></style>
    <?php endif; ?>
</head>
<body>
    <?php
    $GLOBALS['is_getmatched_page'] = true;
    include __DIR__ . '/navbar.php';
    ?>

    <main class="agencylisting-page-main">
        <div class="container">
            <?php if ($pageH1 !== ''): ?>
                <h1 class="agencylisting-page-h1"><?= htmlspecialchars($pageH1, ENT_QUOTES, 'UTF-8') ?></h1>
            <?php endif; ?>
            <div class="agencylisting-page-content">
                <?= $renderedContent ?>
            </div>
        </div>
    </main>

    <?php if (file_exists(__DIR__ . '/footer.php')) { include __DIR__ . '/footer.php'; } ?>

    <script>
    (function() {
        var modalEl = document.getElementById('quoteThisBusinessModal');
        if (!modalEl) return;

        var quoteForm = modalEl.querySelector('form');
        if (!quoteForm) return;

        var qSubmitBtn = quoteForm.querySelector('#contactSubmitBtn, button[type="submit"], input[type="submit"]');
        var qAlertSuccess = quoteForm.querySelector('#formAlertSuccess');
        var qAlertError = quoteForm.querySelector('#formAlertError');
        var qAlertSuccessText = quoteForm.querySelector('#formAlertSuccessText');
        var qAlertErrorText = quoteForm.querySelector('#formAlertErrorText');
        var qOriginInput = quoteForm.querySelector('input[name="url_origin"]');
        if (qOriginInput) {
            qOriginInput.value = window.location.href;
        }

        quoteForm.addEventListener('submit', function(e) {
            e.preventDefault();

            if (qAlertSuccess) qAlertSuccess.style.display = 'none';
            if (qAlertError) qAlertError.style.display = 'none';
            var inputs = quoteForm.querySelectorAll('.contact-input, select, textarea');
            inputs.forEach(function(el) { el.classList.remove('has-error'); el.style.borderColor = ''; });

            var isValid = true;
            var firstInvalid = null;
            var errorMessages = [];

            var requiredFields = quoteForm.querySelectorAll('[data-required="1"], [required]');
            requiredFields.forEach(function(field) {
                if (field.type === 'checkbox') {
                    if (!field.checked) {
                        isValid = false;
                        errorMessages.push('Please check the consent agreement to proceed.');
                        if (!firstInvalid) firstInvalid = field;
                    }
                } else if (field.value.trim() === '') {
                    isValid = false;
                    field.classList.add('has-error');
                    field.style.borderColor = '#dc2626';
                    var labelEl = field.closest('.form-group') ? field.closest('.form-group').querySelector('label') : null;
                    if (!labelEl && field.id) {
                        labelEl = quoteForm.querySelector('label[for="' + field.id + '"]');
                    }
                    var fieldLabel = labelEl ? labelEl.textContent.replace('*', '').trim() : (field.getAttribute('name') || 'This field');
                    errorMessages.push('Please fill in "' + fieldLabel + '".');
                    if (!firstInvalid) firstInvalid = field;
                } else if (field.type === 'email') {
                    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(field.value.trim())) {
                        isValid = false;
                        field.classList.add('has-error');
                        field.style.borderColor = '#dc2626';
                        errorMessages.push('Please enter a valid email address.');
                        if (!firstInvalid) firstInvalid = field;
                    }
                }
            });

            if (!isValid) {
                if (qAlertError && qAlertErrorText) {
                    qAlertErrorText.innerHTML = errorMessages.join('<br>');
                    qAlertError.style.display = 'block';
                    qAlertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                if (firstInvalid) firstInvalid.focus();
                return;
            }

            if (qSubmitBtn) {
                qSubmitBtn.disabled = true;
                var txtSpan = qSubmitBtn.querySelector('.btn-text');
                var spnSpan = qSubmitBtn.querySelector('.btn-spinner');
                if (txtSpan) txtSpan.style.display = 'none';
                if (spnSpan) spnSpan.style.display = 'inline-block';
            }

            var formData = new FormData(quoteForm);
            var targetUrl = quoteForm.getAttribute('action') || 'api-contact-form.php';

            fetch(targetUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(function(res) {
                return res.json();
            })
            .then(function(data) {
                if (data && data.status === 'success') {
                    if (qAlertSuccess && qAlertSuccessText) {
                        qAlertSuccessText.innerHTML = data.message || 'Thank you! Your quote request has been submitted successfully.';
                        qAlertSuccess.style.display = 'block';
                        qAlertSuccess.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                    quoteForm.reset();
                    if (qOriginInput) {
                        qOriginInput.value = window.location.href;
                    }
                } else {
                    if (qAlertError && qAlertErrorText) {
                        qAlertErrorText.innerHTML = (data && data.message) ? data.message : 'An error occurred while submitting your quote request. Please try again.';
                        qAlertError.style.display = 'block';
                        qAlertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }
            })
            .catch(function(err) {
                console.error('Quote submission error:', err);
                if (qAlertError && qAlertErrorText) {
                    qAlertErrorText.innerHTML = 'Network error: could not connect to server. Please try again.';
                    qAlertError.style.display = 'block';
                }
            })
            .finally(function() {
                if (qSubmitBtn) {
                    qSubmitBtn.disabled = false;
                    var txtSpan = qSubmitBtn.querySelector('.btn-text');
                    var spnSpan = qSubmitBtn.querySelector('.btn-spinner');
                    if (txtSpan) txtSpan.style.display = '';
                    if (spnSpan) spnSpan.style.display = 'none';
                }
            });
        });
    })();
    </script>
</body>
</html>
