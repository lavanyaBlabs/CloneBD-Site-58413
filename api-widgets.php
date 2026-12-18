<?php
// api-widgets.php - Centralized Localhost BD Widget & Favorites API Endpoint
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/bd_template_helpers.php';

header('Content-Type: text/html; charset=UTF-8');

// Determine widget name from query parameter or path
$widgetName = (string)($_GET['name'] ?? $_GET['widget_name'] ?? '');
if ($widgetName === '' && isset($_SERVER['REQUEST_URI'])) {
    $parsedUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
    if (preg_match('#(?:data_widgets/widget_name/|api/widget/(?:json|html)/get/|api/data/html/get/data_widgets/widget_name\?name=)([^/?]+)#i', $_SERVER['REQUEST_URI'], $m)) {
        $widgetName = urldecode($m[1]);
    }
}
$widgetName = trim($widgetName);

// 0. Task 31: Freelancing Details Widget HTML/AJAX endpoint (/api/widget/html/get/freelancingdetails)
if (strcasecmp($widgetName, 'freelancingdetails') === 0) {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @session_start();
    }
    if (!empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id'])) {
        $_COOKIE['userid'] = (string)(int)$_SESSION['user_id'];
    } else {
        $_COOKIE['userid'] = '';
    }
    $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
    $currencySymbol = function_exists('bd_get_currency_symbol') ? bd_get_currency_symbol($pdo) : '$';
    echo bd_render_widget('freelancingdetails', [
        'w' => ['member_feature_currency' => $currencySymbol],
    ]);
    exit;
}

// 1. Handle Favorites Widget API
if ($widgetName === '' || stripos($widgetName, 'Add to Favorites Button') !== false || stripos($widgetName, 'Favorites') !== false) {
    $pdo = function_exists('getDbConnection') ? getDbConnection() : null;

    $clickUserId  = (int)($_POST['favoriteUserClickId'] ?? ($_SESSION['user']['user_id'] ?? ($_SESSION['admin_user']['user_id'] ?? 0)));
    $ownerId      = (int)($_POST['favoriteUserId'] ?? 0);
    $dataType     = (int)($_POST['favoriteDataType'] ?? 20);
    $featureId    = (int)($_POST['favoriteDataId'] ?? 0);
    $postId       = $_POST['favoritePostId'] ?? 0;
    $favoriteMode = (string)($_POST['favoriteMode'] ?? 'detail');
    $action       = strtolower(trim((string)($_POST['favoriteAction'] ?? 'check')));

    if ($action === 'check') {
        $saved = [];
        if ($pdo && $clickUserId > 0) {
            try {
                if ($favoriteMode === 'multiSidebar') {
                    $st = $pdo->prepare("SELECT postId AS postQuery, featureId AS dataQuery FROM users_favorite WHERE userId = ?");
                    $st->execute([$clickUserId]);
                    $saved = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } else {
                    $st = $pdo->prepare("SELECT postId FROM users_favorite WHERE userId = ?");
                    $st->execute([$clickUserId]);
                    $rows = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
                    $saved = array_values(array_map('intval', $rows));
                }
            } catch (\Throwable $e) {
                $saved = [];
            }
        }
        $json = json_encode($saved);
        echo '<split>' . $json . '<split>';
        exit;
    }

    if ($action === 'add') {
        if ($pdo && $clickUserId > 0) {
            $postIds = is_array($postId) ? $postId : [$postId];
            foreach ($postIds as $pid) {
                $pid = (int)$pid;
                try {
                    $st = $pdo->prepare("INSERT INTO users_favorite (userId, ownerId, postId, dataType, featureId, checked) 
                        VALUES (?, ?, ?, ?, ?, 1)
                        ON DUPLICATE KEY UPDATE checked = 1");
                    $st->execute([$clickUserId, $ownerId, $pid, $dataType, $featureId]);
                } catch (\Throwable $e) {}
            }
        }
        echo '<split>success<split>';
        exit;
    }

    if ($action === 'delete') {
        if ($pdo && $clickUserId > 0) {
            $postIds = is_array($postId) ? $postId : [$postId];
            foreach ($postIds as $pid) {
                $pid = (int)$pid;
                try {
                    if ($pid > 0) {
                        $st = $pdo->prepare("DELETE FROM users_favorite WHERE userId = ? AND postId = ?");
                        $st->execute([$clickUserId, $pid]);
                    } elseif ($ownerId > 0) {
                        $st = $pdo->prepare("DELETE FROM users_favorite WHERE userId = ? AND ownerId = ? AND dataType = 10");
                        $st->execute([$clickUserId, $ownerId]);
                    }
                } catch (\Throwable $e) {}
            }
        }
        echo '<split>success<split>';
        exit;
    }

    echo '<split>[]<split>';
    exit;
}

// 2. Scoped Compatibility Adapter for Synchronized Widget 170 (custom-join-signup-action)
if (strcasecmp($widgetName, 'custom-join-signup-action') === 0) {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @session_start();
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
    }

    if (!class_exists('REST_controller')) {
        class REST_controller {
            public static function response($data): void {
                if (!headers_sent()) {
                    header('Content-Type: application/json; charset=UTF-8');
                }
                echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }
        }
    }

    if (!function_exists('jps_local_create_member_and_sync')) {
        function jps_local_create_member_and_sync(array $apiPayload, ?PDO $pdo = null): array {
            if (!function_exists('callBdApi') || !defined('BD_API_KEY') || empty(BD_API_KEY)) {
                return ['status' => 'error', 'message' => 'BD API configuration unavailable'];
            }

            $apiResp = callBdApi('user/create', 'POST', $apiPayload);
            if (!is_array($apiResp) || ($apiResp['status'] ?? '') !== 'success' || empty($apiResp['message']['user_id'])) {
                return is_array($apiResp) ? $apiResp : ['status' => 'error', 'message' => 'API request failed'];
            }

            $newUserId = (int)$apiResp['message']['user_id'];
            if ($pdo && $newUserId > 0) {
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO `users_data` (
                            `user_id`, `email`, `first_name`, `listing_type`, `company`, `experience`, `subscription_id`, `active`, `signup_date`
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                            `email` = VALUES(`email`),
                            `first_name` = VALUES(`first_name`),
                            `listing_type` = VALUES(`listing_type`),
                            `company` = VALUES(`company`),
                            `experience` = VALUES(`experience`),
                            `subscription_id` = VALUES(`subscription_id`),
                            `active` = VALUES(`active`)
                    ");
                    $stmt->execute([
                        $newUserId,
                        (string)($apiPayload['email'] ?? ''),
                        (string)($apiPayload['first_name'] ?? ''),
                        (string)($apiPayload['listing_type'] ?? 'Individual'),
                        (string)($apiPayload['company'] ?? ''),
                        isset($apiPayload['experience']) ? (int)$apiPayload['experience'] : null,
                        (int)($apiPayload['subscription_id'] ?? 3),
                        (int)($apiPayload['active'] ?? 2),
                        date('YmdHis')
                    ]);
                } catch (\Throwable $e) {
                    error_log('jps_local_create_member_and_sync local insert error for user_id=' . $newUserId . ': ' . $e->getMessage());
                }

                if (function_exists('syncFetchBdUser')) {
                    try {
                        syncFetchBdUser($newUserId, $pdo);
                    } catch (\Throwable $e) {
                        error_log('jps_local_create_member_and_sync syncFetchBdUser error for user_id=' . $newUserId . ': ' . $e->getMessage());
                    }
                }
            }

            return $apiResp;
        }
    }

    $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
    $w = ['database' => defined('DB_NAME') ? DB_NAME : 'launc58413_directory'];

    $widgetCode = '';
    if ($pdo) {
        try {
            $stW = $pdo->prepare("SELECT widget_data FROM data_widgets WHERE widget_name = ? LIMIT 1");
            $stW->execute(['custom-join-signup-action']);
            $widgetCode = (string)($stW->fetchColumn() ?: '');
        } catch (\Throwable $e) {
            error_log('custom-join-signup-action fetch error: ' . $e->getMessage());
        }
    }

    if ($widgetCode === '') {
        REST_controller::response(['result' => 'error', 'status' => 'error', 'message' => 'Registration handler unavailable.']);
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $localSiteUrl = $scheme . '://' . $host;

    $adaptedCode = str_replace(
        'brilliantDirectories::getWebsiteUrl(true)',
        var_export($localSiteUrl, true),
        $widgetCode
    );

    // Replace hardcoded widget token + inline cURL block with .env callBdApi() + local DB sync
    $adaptedCode = preg_replace(
        '/\$keyRes\s*=\s*mysql\([\s\S]*?\$apiToken\s*=\s*\x27[^\x27]*\x27;\s*\}\s*if\s*\(\s*\$apiToken\s*===\s*\x27\x27\s*\)\s*\{[\s\S]*?\}\s*else\s*\{([\s\S]*?)\$apiUrl\s*=[\s\S]*?\$apiResp\s*=\s*is_string\(\$rawResp\)\s*\?\s*json_decode\(\$rawResp,\s*true\)\s*:\s*null;/',
        "if (true) {\n\$1\n                    \$apiResp = jps_local_create_member_and_sync(\$apiPayload, \$pdo);\n                    \$httpCode = (is_array(\$apiResp) && (\$apiResp['status'] ?? '') === 'success') ? 200 : 400;\n                    \$curlErrno = 0;\n                    \$curlError = '';\n                    \$sslVerifyResult = 0;\n                    \$sanitizedUrl = defined('BD_BASE_URL') ? rtrim((string)BD_BASE_URL, '/') . '/user/create' : '';",
        $adaptedCode,
        1,
        $replacedCount
    );

    if ($replacedCount !== 1) {
        error_log('custom-join-signup-action adapter pattern mismatch');
        REST_controller::response(['result' => 'error', 'status' => 'error', 'message' => 'Registration compatibility adapter error.']);
    }

    try {
        eval('?' . '>' . $adaptedCode);
    } catch (\Throwable $e) {
        error_log('custom-join-signup-action execution error: ' . $e->getMessage());
        REST_controller::response(['result' => 'error', 'status' => 'error', 'message' => 'Unable to process registration request.']);
    }
    exit;
}

// 3. Fallback to generic BD Widget Rendering
if (function_exists('bd_render_widget')) {
    echo bd_render_widget($widgetName, $_POST);
    exit;
}

echo '';
