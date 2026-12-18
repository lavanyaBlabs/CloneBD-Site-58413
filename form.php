<?php
// form.php - Web Page Builder Page Handler (/form) for [form=form_testing]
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
$siteBasePrefix = rtrim($siteBase, '/');

if ($pdo && isset($_GET['sync']) && $_GET['sync'] === '1') {
    syncContactFormFromBdApi($pdo, 'form_testing');
}

// Load synchronized Web Page Builder record from list_seo
$seoRow = null;
if ($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT seo_id, filename, seo_type, title, h1, h2, content FROM list_seo WHERE filename = ? LIMIT 1");
        $stmt->execute(['form']);
        $seoRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (\Throwable $e) {
        error_log('form.php list_seo lookup error: ' . $e->getMessage());
    }
}

$pageTitle = trim((string)($seoRow['title'] ?? ''));
if ($pageTitle === '') {
    $pageTitle = trim((string)($seoRow['h1'] ?? '')) ?: 'Form Testing';
}
$pageH1 = trim((string)($seoRow['h1'] ?? ''));
$rawContent = (string)($seoRow['content'] ?? '');
if (trim($rawContent) === '') {
    $rawContent = '[form=form_testing]';
}

// Render synchronized page content dynamically via BD shortcode engine
$renderedContent = function_exists('replaceBdTokens')
    ? replaceBdTokens($rawContent, [], [], [
        'seo'    => $seoRow ?? [],
        'action' => $siteBasePrefix . '/api-contact-form.php',
    ])
    : $rawContent;

// Unwrap <p> tags that WYSIWYG editors often wrap around [form=...] shortcodes
$renderedContent = preg_replace('#<p>\s*(<form\b)#i', '$1', $renderedContent);
$renderedContent = preg_replace('#(</form>)\s*</p>#i', '$1', $renderedContent);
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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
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
        .bd-form-page-main {
            max-width: 780px;
            margin: 0 auto;
            padding: 36px 15px 60px;
            min-height: 65vh;
        }
        .bd-form-page-h1 {
            font-size: 30px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 24px 0;
            text-align: center;
        }
        .bd-form-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 28px 30px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        }
        .bd-contact-form .contact-label {
            display: block;
            font-weight: 600;
            font-size: 13.5px;
            color: #334155;
            margin-bottom: 6px;
        }
        .bd-contact-form .contact-input {
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            box-shadow: none;
            font-size: 14px;
            padding: 9px 12px;
            height: auto;
        }
        .bd-contact-form .contact-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
            outline: none;
        }
        .bd-contact-form .contact-input.has-error {
            border-color: #dc2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12);
        }
        .bd-contact-form .contact-consent-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 12px 14px;
        }
        .bd-contact-form .consent-checkbox-label {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-weight: 400;
            font-size: 12.5px;
            line-height: 1.5;
            color: #475569;
            margin: 0;
            cursor: pointer;
        }
        .bd-contact-form .consent-checkbox-label input[type="checkbox"] {
            margin-top: 3px;
            flex-shrink: 0;
        }
        .bd-contact-form .contact-submit-btn {
            padding: 11px 20px;
            font-size: 15px;
            font-weight: 600;
            border-radius: 6px;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/navbar.php'; ?>

    <main class="bd-form-page-main">
        <?php if ($pageH1 !== ''): ?>
            <h1 class="bd-form-page-h1"><?= htmlspecialchars($pageH1, ENT_QUOTES, 'UTF-8') ?></h1>
        <?php endif; ?>
        <div class="bd-form-card">
            <?= $renderedContent ?>
        </div>
    </main>

    <?php if (file_exists(__DIR__ . '/footer.php')) { include __DIR__ . '/footer.php'; } ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var contactForm = document.getElementById('contactForm');
        if (!contactForm) return;

        var alertSuccess = document.getElementById('formAlertSuccess');
        var alertSuccessText = document.getElementById('formAlertSuccessText');
        var alertError = document.getElementById('formAlertError');
        var alertErrorText = document.getElementById('formAlertErrorText');
        var submitBtn = document.getElementById('contactSubmitBtn');

        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();

            if (alertSuccess) alertSuccess.style.display = 'none';
            if (alertError) alertError.style.display = 'none';
            contactForm.querySelectorAll('.contact-input').forEach(function(el) {
                el.classList.remove('has-error');
            });

            var isValid = true;
            var firstInvalid = null;
            var errorMessages = [];

            var requiredFields = contactForm.querySelectorAll('[data-required="1"], [required]');
            requiredFields.forEach(function(field) {
                if (field.type === 'checkbox') {
                    if (!field.checked) {
                        isValid = false;
                        errorMessages.push('Please check the consent box to proceed.');
                        if (!firstInvalid) firstInvalid = field;
                    }
                } else if (field.value.trim() === '') {
                    isValid = false;
                    field.classList.add('has-error');
                    var labelEl = field.closest('.form-group') ? field.closest('.form-group').querySelector('label') : null;
                    var fieldLabel = labelEl ? labelEl.textContent.replace('*', '').trim() : field.getAttribute('name');
                    errorMessages.push('Please fill in "' + fieldLabel + '".');
                    if (!firstInvalid) firstInvalid = field;
                } else if (field.type === 'email') {
                    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(field.value.trim())) {
                        isValid = false;
                        field.classList.add('has-error');
                        errorMessages.push('Please enter a valid email address.');
                        if (!firstInvalid) firstInvalid = field;
                    }
                }
            });

            var customValInputs = contactForm.querySelectorAll('[data-validate="1"]');
            customValInputs.forEach(function(el) {
                var v = el.value ? el.value.trim() : '';
                if (v === '') return;

                var labelEl = el.closest('.form-group') ? el.closest('.form-group').querySelector('label') : null;
                var fieldLabel = labelEl ? labelEl.textContent.replace('*', '').trim() : (el.getAttribute('name') || 'Field');

                var minLen = el.getAttribute('data-val-min-len');
                var maxLen = el.getAttribute('data-val-max-len');
                var lenMsg = el.getAttribute('data-val-len-msg');
                if (minLen !== null && minLen !== '' && v.length < parseInt(minLen, 10)) {
                    isValid = false;
                    el.classList.add('has-error');
                    errorMessages.push(lenMsg || ('Field "' + fieldLabel + '" must be at least ' + minLen + ' characters.'));
                    if (!firstInvalid) firstInvalid = el;
                } else if (maxLen !== null && maxLen !== '' && v.length > parseInt(maxLen, 10)) {
                    isValid = false;
                    el.classList.add('has-error');
                    errorMessages.push(lenMsg || ('Field "' + fieldLabel + '" cannot exceed ' + maxLen + ' characters.'));
                    if (!firstInvalid) firstInvalid = el;
                }

                var minNum = el.getAttribute('data-val-min-num');
                var maxNum = el.getAttribute('data-val-max-num');
                var numMsg = el.getAttribute('data-val-num-msg');
                if ((minNum !== null && minNum !== '') || (maxNum !== null && maxNum !== '')) {
                    var num = parseFloat(v);
                    if (isNaN(num)) {
                        isValid = false;
                        el.classList.add('has-error');
                        errorMessages.push(numMsg || ('Field "' + fieldLabel + '" must be a valid number.'));
                        if (!firstInvalid) firstInvalid = el;
                    } else if (minNum !== null && minNum !== '' && num < parseFloat(minNum)) {
                        isValid = false;
                        el.classList.add('has-error');
                        errorMessages.push(numMsg || ('Value for "' + fieldLabel + '" must be at least ' + minNum + '.'));
                        if (!firstInvalid) firstInvalid = el;
                    } else if (maxNum !== null && maxNum !== '' && num > parseFloat(maxNum)) {
                        isValid = false;
                        el.classList.add('has-error');
                        errorMessages.push(numMsg || ('Value for "' + fieldLabel + '" cannot exceed ' + maxNum + '.'));
                        if (!firstInvalid) firstInvalid = el;
                    }
                }

                var regexStr = el.getAttribute('data-val-regex');
                var regexMsg = el.getAttribute('data-val-regex-msg');
                if (regexStr) {
                    try {
                        var reg = new RegExp(regexStr);
                        if (!reg.test(v)) {
                            isValid = false;
                            el.classList.add('has-error');
                            errorMessages.push(regexMsg || ('Field "' + fieldLabel + '" does not match required format.'));
                            if (!firstInvalid) firstInvalid = el;
                        }
                    } catch (err) {}
                }
            });

            if (!isValid) {
                if (alertErrorText) alertErrorText.innerHTML = errorMessages.join('<br>');
                if (alertError) alertError.style.display = 'block';
                if (firstInvalid) firstInvalid.focus();
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                var txtSpan = submitBtn.querySelector('.btn-text');
                var spnSpan = submitBtn.querySelector('.btn-spinner');
                if (txtSpan) txtSpan.style.display = 'none';
                if (spnSpan) spnSpan.style.display = 'inline-block';
            }

            var formData = new FormData(contactForm);
            var targetUrl = contactForm.getAttribute('action') || '<?= htmlspecialchars($siteBasePrefix . '/api-contact-form.php', ENT_QUOTES, 'UTF-8') ?>';

            fetch(targetUrl, {
                method: 'POST',
                body: formData,
                headers: { 'Accept': 'application/json' }
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data && data.status === 'success') {
                    if (alertSuccessText && data.message) {
                        alertSuccessText.textContent = data.message;
                    }
                    if (alertSuccess) {
                        alertSuccess.style.display = 'block';
                        alertSuccess.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                    contactForm.reset();
                } else {
                    if (alertErrorText) {
                        alertErrorText.innerHTML = (data && data.message) ? data.message : 'An error occurred while sending your message. Please try again.';
                    }
                    if (alertError) {
                        alertError.style.display = 'block';
                        alertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }
            })
            .catch(function() {
                if (alertErrorText) {
                    alertErrorText.innerHTML = 'Network error: could not connect to server. Please try again.';
                }
                if (alertError) alertError.style.display = 'block';
            })
            .finally(function() {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    var txtSpan = submitBtn.querySelector('.btn-text');
                    var spnSpan = submitBtn.querySelector('.btn-spinner');
                    if (txtSpan) txtSpan.style.display = 'inline-block';
                    if (spnSpan) spnSpan.style.display = 'none';
                }
            });
        });
    });
    </script>
</body>
</html>
