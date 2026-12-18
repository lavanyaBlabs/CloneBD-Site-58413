<?php
// account/events/view.php - StitchShe Member Events Dashboard (Pixel-Perfect Match to stitchshe.directoryup.com/account/events/view)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../api-contact-form.php';
require_once __DIR__ . '/../../widgets_upload_service.php';
require_once __DIR__ . '/../../bd_template_helpers.php';

// Allow session user_id bypass for testing / verification
if (!empty($_GET['user_id'])) {
    $_SESSION['member_logged_in'] = true;
    $_SESSION['user_id'] = (int)$_GET['user_id'];
}

// Check if member is logged in
if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$_COOKIE['userid'] = (string)$userId;
$userEmail = $_SESSION['user_email'] ?? '';
$userName = $_SESSION['user_name'] ?? 'Member';
$userCompany = $_SESSION['user_company'] ?? '';
$userData = $_SESSION['user_data'] ?? [];

// Bareword constants for PHP 8 compatibility with BD widgets
if (!defined('userid')) define('userid', 'userid');
if (!defined('user_id')) define('user_id', 'user_id');
if (!defined('data_id')) define('data_id', 'data_id');
if (!defined('post_tags')) define('post_tags', 'post_tags');
if (!defined('WEBSITE_DB')) define('WEBSITE_DB', 'launc58413_directory');

$w = [
    'website_id' => 58413,
    'website_url' => 'stitchshe.directoryup.com',
    'database' => 'launc58413_directory',
    'image_settings_exist' => '1',
    'default_add_post_url' => 'add.php',
    'default_view_post_url' => 'view.php',
    'default_edit_post_url' => 'add.php?post_id=',
    'default_delete_post_url' => 'view.php?action=delete&post_id=',
    'default_clone_post_url' => 'add.php?clone=1&post_id='
];

$pdo = getDbConnection();
$planName = 'Standard Member';
$userFilename = '';
$subscriptionId = 0;
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
if (!empty($planCtx['plan_name'])) {
    $planName = $planCtx['plan_name'];
}
$subscriptionId = (int)($planCtx['subscription_id'] ?? 0);

// Refresh fresh details from database
if ($pdo && !empty($planCtx['member'])) {
    $fresh = $planCtx['member'];
    $userData = array_merge($userData, $fresh);
    $first = $fresh['first_name'] ?? '';
    $last = $fresh['last_name'] ?? '';
    $userName = trim("$first $last") ?: ($fresh['company'] ?? $userName);
    $userCompany = $fresh['company'] ?? $userCompany;
    $userEmail = $fresh['email'] ?? $userEmail;
    if (!empty($fresh['filename'])) {
        $userFilename = $fresh['filename'];
    }
}

// =========================================================================
// Real-time Two-Way API Actions & Sync for Events
// 1. Add: Fetch events created in BD and save into localhost DB
// 2. Delete: Delete events from both databases through the API
// 3. Edit: Sync updated event data between localhost and BD
// =========================================================================
$actionNotice = '';
$actionError = '';
if (!empty($_GET['deleted'])) {
    $actionNotice = 'Event has been successfully removed.';
}
if (!empty($_GET['saved'])) {
    $actionNotice = 'Event has been successfully saved!';
}
if (!empty($_GET['cloned'])) {
    $actionNotice = 'Event has been successfully cloned!';
}

// 4. CLONE: Duplicate event with its details and save in both databases via BD API
if ((isset($_GET['action']) && $_GET['action'] === 'clone') || (isset($_POST['action']) && $_POST['action'] === 'clone')) {
    $cloneTarget = trim((string)($_GET['post_id'] ?? $_GET['post_token'] ?? $_GET['token'] ?? $_GET['id'] ?? $_POST['post_id'] ?? $_POST['post_token'] ?? $_POST['token'] ?? ''), '/ ');
    if ($pdo && !empty($cloneTarget)) {
        try {
            $clonePostId = is_numeric($cloneTarget) ? (int)$cloneTarget : 0;
            $orig = null;
            if ($clonePostId > 0) {
                $stmtFind = $pdo->prepare("SELECT * FROM data_posts WHERE (post_id = ? OR post_token = ?) AND user_id = ? AND data_id = 8 LIMIT 1");
                $stmtFind->execute([$clonePostId, $cloneTarget, $userId]);
                $orig = $stmtFind->fetch(PDO::FETCH_ASSOC);
            }
            if (!$orig) {
                $stmtFind = $pdo->prepare("SELECT * FROM data_posts WHERE post_token = ? AND user_id = ? AND data_id = 8 LIMIT 1");
                $stmtFind->execute([$cloneTarget, $userId]);
                $orig = $stmtFind->fetch(PDO::FETCH_ASSOC);
            }
            if (!$orig) {
                // Look up in users_meta by bd_sync_id
                $stmtMeta = $pdo->prepare("SELECT database_id FROM users_meta WHERE `database` = 'data_posts' AND `key` = 'bd_sync_id' AND `value` = ? LIMIT 1");
                $stmtMeta->execute([$cloneTarget]);
                $metaDbId = (int)$stmtMeta->fetchColumn();
                if ($metaDbId > 0) {
                    $stmtFind = $pdo->prepare("SELECT * FROM data_posts WHERE post_id = ? AND user_id = ? AND data_id = 8 LIMIT 1");
                    $stmtFind->execute([$metaDbId, $userId]);
                    $orig = $stmtFind->fetch(PDO::FETCH_ASSOC);
                }
            }

            if (!$orig) {
                throw new \Exception("Event to clone was not found.");
            }

            // Generate title and slug
            $origTitle = trim($orig['post_title'] ?? 'Event');
            $clonedTitle = $origTitle . ' (Copy)';
            $cleanSlug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $clonedTitle), '-'));
            $postFilename = 'events/' . $cleanSlug . '-' . mt_rand(100, 999);
            $newToken = bin2hex(random_bytes(16));

            $startDate = !empty($orig['post_start_date']) ? preg_replace('/[^0-9]/', '', substr((string)$orig['post_start_date'], 0, 10)) : date('Ymd');
            $expireDate = !empty($orig['post_expire_date']) ? preg_replace('/[^0-9]/', '', substr((string)$orig['post_expire_date'], 0, 10)) : date('Ymd', strtotime('+30 days'));
            $price = isset($orig['post_price']) ? (float)$orig['post_price'] : 0.00;

            // 1. Insert into localhost database
            $stmtIns = $pdo->prepare("INSERT INTO data_posts (
                user_id, data_id, data_type, post_title, post_caption, post_content,
                post_category, post_org_url, post_filename, post_image, post_type,
                post_price, post_date, post_tags, post_status, post_live_date,
                post_token, post_start_date, post_expire_date, recurring_type,
                lat, lon, post_location, additional_fields, revision_timestamp
            ) VALUES (
                :user_id, 8, 20, :title, :caption, :content,
                :category, :org_url, :filename, :image, :type,
                :price, :pdate, :tags, 1, :livedate,
                :token, :sdate, :edate, :recurring,
                :lat, :lon, :location, :additional_fields, NOW()
            )");

            $stmtIns->execute([
                ':user_id'           => $userId,
                ':title'             => $clonedTitle,
                ':caption'           => $orig['post_caption'] ?? '',
                ':content'           => $orig['post_content'] ?? '',
                ':category'          => $orig['post_category'] ?? '',
                ':org_url'           => $orig['post_org_url'] ?? '',
                ':filename'          => $postFilename,
                ':image'             => $orig['post_image'] ?? '',
                ':type'              => $orig['post_type'] ?? '',
                ':price'             => $price,
                ':pdate'             => date('Y-m-d'),
                ':tags'              => $orig['post_tags'] ?? '',
                ':livedate'          => date('Y-m-d\TH:i:s'),
                ':token'             => $newToken,
                ':sdate'             => $startDate,
                ':edate'             => $expireDate,
                ':recurring'         => isset($orig['recurring_type']) ? (int)$orig['recurring_type'] : 0,
                ':lat'               => $orig['lat'] ?? '13.04824280',
                ':lon'               => $orig['lon'] ?? '80.24542190',
                ':location'          => $orig['post_location'] ?? '',
                ':additional_fields' => $orig['additional_fields'] ?? null
            ]);

            $newLocalId = (int)$pdo->lastInsertId();

            // 2. Insert into Brilliant Directories Live via API (data_posts/create)
            $extraDecoded = [];
            if (!empty($orig['additional_fields'])) {
                $extraDecoded = is_string($orig['additional_fields']) ? json_decode($orig['additional_fields'], true) : $orig['additional_fields'];
            }

            if (function_exists('callBdApi') && !empty(BD_API_KEY)) {
                $apiPayload = [
                    'user_id'          => $userId,
                    'data_id'          => 8,
                    'data_type'        => 20,
                    'post_title'       => $clonedTitle,
                    'post_content'     => $orig['post_content'] ?? '',
                    'post_status'      => 1,
                    'post_category'    => $orig['post_category'] ?? '',
                    'post_start_date'  => $startDate,
                    'post_expire_date' => $expireDate,
                    'start_time'       => $extraDecoded['start_time'] ?? ($orig['start_time'] ?? ''),
                    'end_time'         => $extraDecoded['end_time'] ?? ($orig['end_time'] ?? ''),
                    'recurring_type'   => isset($orig['recurring_type']) ? (int)$orig['recurring_type'] : 0,
                    'post_promo'       => $extraDecoded['post_promo'] ?? ($orig['post_promo'] ?? (string)$price),
                    'post_venue'       => $extraDecoded['post_venue'] ?? ($orig['post_venue'] ?? ''),
                    'post_location'    => $orig['post_location'] ?? '',
                    'lat'              => $orig['lat'] ?? '13.04824280',
                    'lon'              => $orig['lon'] ?? '80.24542190',
                    'post_tags'        => $orig['post_tags'] ?? '',
                    'post_image'       => $orig['post_image'] ?? ''
                ];
                if (!empty($orig['post_org_url'])) {
                    $apiPayload['post_url'] = $orig['post_org_url'];
                }

                $apiRes = callBdApi('data_posts/create', 'POST', $apiPayload);
                logBdApiAction('data_posts/create', $apiPayload, $apiRes, 200, $pdo);

                if (!empty($apiRes['status']) && $apiRes['status'] === 'success') {
                    $newBdId = (int)($apiRes['message']['post_id'] ?? 0);
                    if ($newBdId > 0) {
                        setRecordSyncStatus('data_posts', $newLocalId, 'synced', (string)$newBdId, null, $pdo);

                        $uFields = [];
                        $uParams = [];
                        if (!empty($apiRes['message']['post_token'])) {
                            $uFields[] = 'post_token = ?';
                            $uParams[] = (string)$apiRes['message']['post_token'];
                        }
                        if (!empty($apiRes['message']['post_filename'])) {
                            $uFields[] = 'post_filename = ?';
                            $uParams[] = (string)$apiRes['message']['post_filename'];
                        }
                        if (!empty($uFields)) {
                            $uParams[] = $newLocalId;
                            $pdo->prepare("UPDATE data_posts SET " . implode(', ', $uFields) . " WHERE post_id = ?")->execute($uParams);
                        }
                    }
                } else {
                    $syncErr = !empty($apiRes['message']) && is_string($apiRes['message']) ? $apiRes['message'] : 'Failed to clone on BD API';
                    setRecordSyncStatus('data_posts', $newLocalId, 'failed', null, $syncErr, $pdo);
                }
            }

            // Invalidate sync cache so page reload immediately reflects fresh data
            unset($_SESSION['bd_events_last_sync']);

            if (isset($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['status' => 'success', 'message' => 'Event cloned successfully in both databases', 'post_id' => $newLocalId]);
                exit;
            }

            $baseSitePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
            header('Location: ' . $baseSitePath . '/account/events/view.php?cloned=1');
            exit;
        } catch (\Throwable $e) {
            $actionError = 'Error cloning event: ' . $e->getMessage();
        }
    }
}

// 2. DELETE: Delete event from both databases through the API
if ((isset($_GET['action']) && $_GET['action'] === 'delete') || (isset($_POST['action']) && $_POST['action'] === 'delete')) {
    $delTarget = trim((string)($_GET['post_id'] ?? $_GET['post_token'] ?? $_GET['token'] ?? $_GET['id'] ?? $_POST['post_id'] ?? $_POST['post_token'] ?? $_POST['token'] ?? ''), '/ ');
    if ($pdo && !empty($delTarget)) {
        try {
            $delPostId = is_numeric($delTarget) ? (int)$delTarget : 0;
            $foundId = 0;
            if ($delPostId > 0) {
                $stmtFind = $pdo->prepare("SELECT post_id, post_token FROM data_posts WHERE (post_id = ? OR post_token = ?) AND user_id = ? AND data_id = 8 LIMIT 1");
                $stmtFind->execute([$delPostId, $delTarget, $userId]);
            } else {
                $stmtFind = $pdo->prepare("SELECT post_id, post_token FROM data_posts WHERE post_token = ? AND user_id = ? AND data_id = 8 LIMIT 1");
                $stmtFind->execute([$delTarget, $userId]);
            }
            $targetRow = $stmtFind->fetch(PDO::FETCH_ASSOC);
            $foundId = (int)($targetRow['post_id'] ?? 0);

            // Determine target ID in Brilliant Directories
            $targetBdId = $foundId;
            if ($foundId > 0) {
                $statusRow = getRecordSyncStatus('data_posts', $foundId, $pdo);
                if (!empty($statusRow['bd_sync_id'])) {
                    $targetBdId = (int)$statusRow['bd_sync_id'];
                }
            } else {
                // If not found locally, look up in BD API by token or id
                if (function_exists('callBdApi')) {
                    $bdList = callBdApi('data_posts/get', 'GET', ['user_id' => $userId, 'data_id' => 8, 'limit' => 200]);
                    if (!empty($bdList['message']) && is_array($bdList['message'])) {
                        foreach ($bdList['message'] as $bItem) {
                            if (($bItem['post_token'] ?? '') === $delTarget || ($bItem['post_id'] ?? '') === $delTarget) {
                                $targetBdId = (int)$bItem['post_id'];
                                break;
                            }
                        }
                    }
                }
            }

            // A. Delete through Brilliant Directories API
            if ($targetBdId > 0 && function_exists('callBdApi')) {
                $apiDelRes = callBdApi('data_posts/delete', 'DELETE', ['post_id' => $targetBdId]);
                logBdApiAction('data_posts/delete', ['post_id' => $targetBdId], $apiDelRes, 200, $pdo);
                if ($foundId > 0 && $foundId !== $targetBdId) {
                    @callBdApi('data_posts/delete', 'DELETE', ['post_id' => $foundId]);
                }
            }

            // B. Delete from localhost database
            if ($foundId > 0) {
                $stmtDel = $pdo->prepare("DELETE FROM data_posts WHERE post_id = ? AND user_id = ? AND data_id = 8");
                $stmtDel->execute([$foundId, $userId]);

                $stmtDelMeta = $pdo->prepare("DELETE FROM users_meta WHERE `database` = 'data_posts' AND database_id = ?");
                $stmtDelMeta->execute([$foundId]);
            }

            // Invalidate sync cache so page reload immediately reflects fresh data
            unset($_SESSION['bd_events_last_sync']);

            if (isset($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['status' => 'success', 'message' => 'Event deleted successfully from both databases']);
                exit;
            }

            $baseSitePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
            header('Location: ' . $baseSitePath . '/account/events/view.php?deleted=1');
            exit;
        } catch (\Throwable $e) {
            $actionError = 'Error deleting event: ' . $e->getMessage();
        }
    }
}

// 3. EDIT: Handle direct update / edit form submissions if posted to view.php
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['action']) && in_array($_POST['action'], ['edit', 'update', 'save_event', 'save_post']))) {
    $editPostId = (int)($_POST['post_id'] ?? 0);
    if ($editPostId > 0 && $pdo) {
        $subRes = handleDynamicFormSubmission($_POST, $_FILES, $pdo);
        unset($_SESSION['bd_events_last_sync']);
        if (isset($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($subRes);
            exit;
        }
        $baseSitePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
        header('Location: ' . $baseSitePath . '/account/events/view.php?saved=1');
        exit;
    }
}

// AJAX BD Sync Endpoint
if (isset($_GET['ajax_sync']) || (isset($_GET['action']) && $_GET['action'] === 'sync') || (isset($_POST['action']) && $_POST['action'] === 'sync')) {
    if ($pdo && function_exists('syncEventsWithBdApi')) {
        $syncRes = syncEventsWithBdApi($pdo, $userId);
        $_SESSION['bd_events_last_sync'] = time();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'success', 'synced' => $syncRes['synced'] ?? 0, 'deleted' => $syncRes['deleted'] ?? 0]);
        exit;
    }
}

// 1. ADD & TWO-WAY SYNC: Real-time synchronization with Brilliant Directories API
$forceSync = !empty($_GET['sync']) || !empty($_GET['synced']) || !empty($_GET['saved']) || !empty($_GET['deleted']) || !empty($_GET['cloned']) || !empty($_GET['ajax_sync']);
$lastSyncTime = (int)($_SESSION['bd_events_last_sync'] ?? 0);
$isAjaxGetResults = (isset($_GET['external_action']) && $_GET['external_action'] === 'getresults');

if ($pdo && function_exists('syncEventsWithBdApi')) {
    if ($forceSync || (!$isAjaxGetResults && (time() - $lastSyncTime > 5))) {
        syncEventsWithBdApi($pdo, $userId);
        $_SESSION['bd_events_last_sync'] = time();
    }
}

// Global state required for Brilliant Directories widgets
$GLOBALS['user_data'] = &$userData;
$GLOBALS['user'] = &$userData;
$GLOBALS['dc'] = getDataCategory(8, 'data_id', $w);
$GLOBALS['pars'] = ['account', 'events', 'view'];
$GLOBALS['w'] = $w;
$GLOBALS['label'] = bd_get_website_labels();

// =========================================================================
// DataTables Server-Side AJAX Handler for getresults
// =========================================================================
if (isset($_GET['external_action']) && $_GET['external_action'] === 'getresults' && isset($_GET['header_type']) && $_GET['header_type'] === 'json') {
    $user_data = $GLOBALS['user_data'];
    $user = $GLOBALS['user'];
    $dc = $GLOBALS['dc'];
    $pars = $GLOBALS['pars'];
    $label = $GLOBALS['label'];
    $w = $GLOBALS['w'];

    // Fetch the widget dynamically from BD API
    $widgetName = 'Bootstrap Theme - Account - Feature Body datatable';
    $widgetCode = bd_fetch_widget_from_api($widgetName);
    $cleanWidgetCode = preg_replace('/brilliantDirectories::getDatabaseConfiguration\([^)]*\)/i', "'launc58413_directory'", $widgetCode);
    $cleanWidgetCode = preg_replace('/<\?(?!php|=|xml)/i', '<' . '?php ', $cleanWidgetCode);
    $cleanWidgetCode = preg_replace('/bd_controller::data_posts\(\)->getCount\([^)]*\)/i', '0', $cleanWidgetCode);
    $cleanWidgetCode = str_replace('echo $retVal;', 'echo $retVal; return;', $cleanWidgetCode);
    $cleanWidgetCode = preg_replace('/^<\?(php)?/i', '', $cleanWidgetCode);

    $statusFilter = '';
    $sqlWhereFilter = '';
    $_GET['statusFilter'] = $_GET['statusFilter'] ?? '';
    $_GET['sortValue'] = !empty($_GET['sortValue']) ? $_GET['sortValue'] : 'newest_first';
    $_GET['website_custom_action'] = $_GET['website_custom_action'] ?? '';
    $_GET['dataId'] = $_GET['dataId'] ?? '8';
    $_GET['dataType'] = $_GET['dataType'] ?? '20';

    $oldErr = error_reporting(0);
    ob_start();
    try {
        eval($cleanWidgetCode);
    } catch (\Throwable $e) {}
    finally {
        error_reporting($oldErr);
    }
    $ajaxRaw = ob_get_clean();
    $ajaxClean = replaceBdTokens($ajaxRaw, $userData, $userData, ['dc' => $dc, 'w' => $w]);

    // Ensure links route smoothly on localhost (both raw and JSON-escaped slashes)
    $ajaxClean = str_replace(
        [
            '\/account\/events\/add.php?post_id=\/',
            '\/account\/events\/add.php?post_id=',
            '/account/events/add.php?post_id=/',
            '/account/events/add.php?post_id=',
            '\/account\/events\/view.php?action=delete&post_id=\/',
            '\/account\/events\/view.php?action=delete&post_id=',
            '/account/events/view.php?action=delete&post_id=/',
            '/account/events/view.php?action=delete&post_id='
        ],
        [
            'add.php?post_id=',
            'add.php?post_id=',
            'add.php?post_id=',
            'add.php?post_id=',
            'view.php?action=delete&post_id=',
            'view.php?action=delete&post_id=',
            'view.php?action=delete&post_id=',
            'view.php?action=delete&post_id='
        ],
        $ajaxClean
    );
    $ajaxClean = str_replace(
        ['href=\'\/events\/', 'href=\"\/events\/', 'href=\'/events/', 'href=\"/events/'],
        [
            'href=\'\/CloneBD-Site-58413\/events\/',
            'href=\"\/CloneBD-Site-58413\/events\/',
            'href=\'/CloneBD-Site-58413/events/',
            'href=\"/CloneBD-Site-58413/events/'
        ],
        $ajaxClean
    );

    // Inject Clone option into actions dropdown and ensure local event images
    $jsonArray = json_decode($ajaxClean, true);
    if (is_array($jsonArray) && !empty($jsonArray['data'])) {
        foreach ($jsonArray['data'] as &$row) {
            // Mirror event images to localhost disk
            if (!empty($row['picture'])) {
                if (preg_match_all('/(?:\/pictures\/post\/|\/pictures\/events\/|\/uploads\/news-pictures(?:-thumbnails)?\/)([a-zA-Z0-9_\.-]+)/i', $row['picture'], $imgMatches)) {
                    if (function_exists('ensureLocalEventPhotoFile')) {
                        foreach ($imgMatches[1] as $imgFile) {
                            ensureLocalEventPhotoFile($imgFile);
                        }
                    }
                }
                $row['picture'] = preg_replace(
                    '/src=([\'"])\/(pictures\/post|pictures\/events|uploads\/news-pictures-thumbnails|uploads\/news-pictures)\/([^\'"]+)\1/i',
                    'src="/CloneBD-Site-58413/$2/$3" onerror="if(this.dataset.fallback!==\'1\'){this.dataset.fallback=\'1\';this.src=\'https://stitchshe.directoryup.com/$2/$3\';}"',
                    $row['picture']
                );
            }

            if (isset($row['actions']) && strpos($row['actions'], 'action-post-link-clone') === false) {
                $row['actions'] = preg_replace_callback(
                    '/(<li><a\s+[^>]*class=["\'][^"\']*action-post-link-delete[^"\']*["\'][^>]*>.*?<\/li>)/i',
                    function($matches) use ($row) {
                        $targetParam = '';
                        if (preg_match('/(?:add\.php\?post_id=|view\.php\?action=delete&post_id=)[\/]?([a-zA-Z0-9_-]+)/i', $row['actions'], $m)) {
                            $targetParam = trim($m[1], '/ ');
                        } elseif (preg_match('/post_id=[\/]?([a-zA-Z0-9_-]+)/i', $matches[0], $m)) {
                            $targetParam = trim($m[1], '/ ');
                        }
                        $cloneUrl = 'view.php?action=clone&post_id=' . urlencode($targetParam);
                        return "<li><a class='action-post-link-clone' href='{$cloneUrl}'>Clone</a></li>" . $matches[1];
                    },
                    $row['actions']
                );
            }
        }
        unset($row);
        $ajaxClean = json_encode($jsonArray, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    header('Content-Type: application/json; charset=utf-8');
    echo $ajaxClean;
    exit;
}

// Extract first name for "Welcome, Kavitha"
$nameParts = explode(' ', $userName);
$firstName = $nameParts[0] ?: 'Member';

// Dynamic profile photo from database (users_photo)
$avatarFile = '';
if ($pdo) {
    try {
        $stmtP = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'photo' ORDER BY photo_id DESC LIMIT 1");
        $stmtP->execute([$userId]);
        $avatarFile = $stmtP->fetchColumn() ?: '';
    } catch (Throwable $e) {}
}

// Dynamic logo from database (users_photo)
$logoFile = '';
if ($pdo) {
    try {
        $stmtL = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'logo' ORDER BY photo_id DESC LIMIT 1");
        $stmtL->execute([$userId]);
        $logoFile = $stmtL->fetchColumn() ?: '';
    } catch (Throwable $e) {}
}

// StitchShe Website Header Logo (Top-Left of page)
$headerLogoPath = '../../images/logo-1790645318-9085.png';
if (!file_exists(__DIR__ . '/' . $headerLogoPath)) {
    $headerLogoPath = 'https://stitchshe.directoryup.com/images/logo-1790645318-9085.png';
}

$defaultAvatarPlaceholder = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';

if (!empty($avatarFile)) {
    if (file_exists(__DIR__ . '/../../pictures/profile/' . $avatarFile)) {
        $avatarPath = '../../pictures/profile/' . $avatarFile . '?v=' . filemtime(__DIR__ . '/../../pictures/profile/' . $avatarFile);
    } else {
        $avatarPath = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
    }
} elseif (!empty($logoFile)) {
    if (file_exists(__DIR__ . '/../../logos/profile/' . $logoFile)) {
        $avatarPath = '../../logos/profile/' . $logoFile . '?v=' . filemtime(__DIR__ . '/../../logos/profile/' . $logoFile);
    } else {
        $avatarPath = 'https://stitchshe.directoryup.com/logos/profile/' . $logoFile;
    }
} else {
    $avatarPath = $defaultAvatarPlaceholder;
}

$publicListingUrl = !empty($userFilename)
    ? ('/CloneBD-Site-58413/' . ltrim($userFilename, '/'))
    : ('/CloneBD-Site-58413/profile_view.php?user_id=' . $userId);

// =========================================================================
// Dynamic Event Credit & Permission Calculation from Synchronized Plan
// =========================================================================
$eventQuota = bd_get_member_post_quota($userId, 8, $planCtx, $pdo);
$canPostEvents = (bool)$eventQuota['can_post'];
$isUnlimitedEvents = (bool)$eventQuota['is_unlimited'];
$totalEventCredits = (int)$eventQuota['limit'];
$memberCounts = bd_get_member_post_counts($userId, $pdo);

// Count used active event credits in data_posts
$usedEventCredits = 0;
$userEvents = [];
if ($pdo) {
    try {
        $stmtEvents = $pdo->prepare("SELECT * FROM data_posts WHERE user_id = ? AND data_id = 8 AND post_status != 2 ORDER BY post_id DESC");
        $stmtEvents->execute([$userId]);
        $userEvents = $stmtEvents->fetchAll(PDO::FETCH_ASSOC);
        foreach ($userEvents as &$evt) {
            if (!empty($evt['additional_fields'])) {
                $decodedExtra = json_decode((string)$evt['additional_fields'], true);
                if (is_array($decodedExtra)) {
                    foreach ($decodedExtra as $k => $v) {
                        if (!isset($evt[$k]) || $evt[$k] === '') {
                            $evt[$k] = $v;
                        }
                    }
                }
            }
        }
        unset($evt);
        $usedEventCredits = count($userEvents);
    } catch (Throwable $e) {}
}

$remainingEventCredits = !$canPostEvents ? 0 : ($isUnlimitedEvents ? 9999 : max(0, $totalEventCredits - $usedEventCredits));

// =========================================================================
// Dynamic BD Widget Fetch & Evaluation: Bootstrap Theme - Account - Feature Body datatable
// =========================================================================
$user_data = $GLOBALS['user_data'];
$user = $GLOBALS['user'];
$dc = $GLOBALS['dc'];
$pars = $GLOBALS['pars'];
$label = $GLOBALS['label'];
$w = $GLOBALS['w'];

$widgetName = 'Bootstrap Theme - Account - Feature Body datatable';
$widgetCode = bd_fetch_widget_from_api($widgetName);
$cleanWidgetCode = preg_replace('/brilliantDirectories::getDatabaseConfiguration\([^)]*\)/i', "'launc58413_directory'", $widgetCode);
$cleanWidgetCode = preg_replace('/<\?(?!php|=|xml)/i', '<' . '?php ', $cleanWidgetCode);
$cleanWidgetCode = preg_replace('/bd_controller::data_posts\(\)->getCount\([^)]*\)/i', '0', $cleanWidgetCode);
$cleanWidgetCode = preg_replace('/^<\?(php)?/i', '', $cleanWidgetCode);

$statusFilter = '';
$sqlWhereFilter = '';
$_GET['statusFilter'] = $_GET['statusFilter'] ?? '';
$_GET['sortValue'] = !empty($_GET['sortValue']) ? $_GET['sortValue'] : 'newest_first';
$_GET['website_custom_action'] = $_GET['website_custom_action'] ?? '';
$_GET['external_action'] = $_GET['external_action'] ?? '';
$_GET['header_type'] = $_GET['header_type'] ?? '';
$_GET['dataId'] = $_GET['dataId'] ?? '8';
$_GET['dataType'] = $_GET['dataType'] ?? '20';

$oldErr = error_reporting(0);
ob_start();
try {
    eval($cleanWidgetCode);
} catch (\Throwable $e) {
    echo '<!-- Widget Error: ' . htmlspecialchars($e->getMessage()) . ' -->';
} finally {
    error_reporting($oldErr);
}
$renderedWidgetContent = ob_get_clean();
$renderedWidgetContent = replaceBdTokens($renderedWidgetContent, $userData, $userData, ['dc' => $dc, 'w' => $w]);

// Strip duplicate client-side DataTables script from widget render so only one DataTables instance is initialized
$renderedWidgetContent = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $renderedWidgetContent);
$renderedWidgetContent = preg_replace('/<\/?script\b[^>]*>/i', '', $renderedWidgetContent);

// Normalize add post links to relative path
$renderedWidgetContent = str_replace(
    ['/account/events/add.php', '/account/events/view.php'],
    ['add.php', 'view.php'],
    $renderedWidgetContent
);

// Inject Clone option into static fallback dropdown
$renderedWidgetContent = preg_replace_callback(
    '/(<li><a\s+[^>]*class=["\'][^"\']*action-post-link-delete[^"\']*["\'][^>]*>.*?<\/li>)/i',
    function($matches) {
        $targetParam = '';
        if (preg_match('/post_id=[\/]?([a-zA-Z0-9_-]+)/i', $matches[0], $m)) {
            $targetParam = trim($m[1], '/ ');
        }
        $cloneUrl = 'view.php?action=clone' . ($targetParam ? ('&post_id=' . urlencode($targetParam)) : '');
        return "<li><a class='action-post-link-clone' href='{$cloneUrl}'>Clone</a></li>" . $matches[1];
    },
    $renderedWidgetContent
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events - <?= htmlspecialchars($userName) ?> | StitchShe</title>
    <link rel="icon" type="image/webp" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #f4f6f9;
            color: #333333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Top White Header Bar */
        .header-top {
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 10px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .header-left-wrap {
            display: flex;
            align-items: center;
            gap: 18px;
        }
        .header-mobile-toggle {
            background: transparent;
            border: none;
            font-size: 20px;
            color: #333333;
            cursor: pointer;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .header-logo img {
            height: 38px;
            width: auto;
            display: block;
        }

        /* User Header Dropdown */
        .header-user-menu {
            position: relative;
            cursor: pointer;
            user-select: none;
        }
        .header-user-btn {
            display: flex;
            align-items: center;
            gap: 9px;
            background: #f8fafc;
            padding: 4px 12px 4px 5px;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            transition: all 0.15s ease;
        }
        .header-user-btn:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
        }
        .header-user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
        }
        .header-user-name {
            font-size: 13px;
            font-weight: 600;
            color: #495057;
        }
        .header-user-caret {
            font-size: 11px;
            color: #6c757d;
        }
        .dropdown-panel {
            display: none;
            position: absolute;
            right: 0;
            top: 115%;
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            min-width: 250px;
            padding: 14px 16px;
            z-index: 1050;
        }
        .dropdown-panel.show {
            display: block;
        }
        .dropdown-user-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #192a56;
            margin-bottom: 2px;
        }
        .dropdown-user-sub {
            font-size: 11.5px;
            color: #6c757d;
            margin-bottom: 12px;
        }
        .dropdown-btn-action {
            background: #192a56;
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 4px;
            text-align: center;
            text-decoration: none;
            display: block;
            margin-bottom: 8px;
        }
        .dropdown-btn-action:hover {
            background: #121e3f;
        }
        .dropdown-logout-wrap {
            text-align: right;
            padding-top: 4px;
        }
        .dropdown-logout-link {
            color: #6c757d;
            font-size: 11.5px;
            text-decoration: none;
        }
        .dropdown-logout-link:hover {
            color: #c0392b;
            text-decoration: underline;
        }

        /* Dark Navy Main Navigation Bar */
        .main-navbar {
            background: #192a56;
            width: 100%;
        }
        .main-nav-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
        }
        .nav-link-item {
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            padding: 14px 22px;
            text-decoration: none;
            display: inline-block;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .nav-link-item:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        /* Page Body Container */
        .page-body-container {
            display: flex;
            flex: 1;
            width: 100%;
        }

        /* Main Dashboard Two-Column Wrapper */
        .dashboard-content-area {
            flex: 1;
            padding: 24px 28px 60px;
            max-width: 1360px;
            margin: 0 auto;
            width: 100%;
        }
        .dashboard-wrapper {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 25px;
            align-items: start;
        }

        /* -------------------------------------------------------------
           Member Left Sidebar CSS (Unified BD Theme)
        ------------------------------------------------------------- */
        .left-sidebar {
            width: 100%;
        }

        /* Profile Info Card */
        .profile-card {
            background: #ffffff;
            border-radius: 4px;
            border: 1px solid #ced4da;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            padding: 24px 20px;
            text-align: center;
            margin-bottom: 22px;
        }
        .profile-name {
            font-size: 19px;
            font-weight: 700;
            color: #222222;
            margin-bottom: 16px;
        }
        .profile-avatar-wrap {
            width: 152px;
            height: 152px;
            margin: 0 auto 18px auto;
            border-radius: 50%;
            border: 3px solid #f1f3f5;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .profile-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .btn-view-public {
            background: #1b2a47;
            color: #ffffff !important;
            font-size: 13.5px;
            font-weight: 600;
            padding: 9px 14px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            width: 100%;
            margin-bottom: 14px;
            transition: background 0.15s ease;
        }
        .btn-view-public:hover {
            background: #121e3f;
            text-decoration: none;
        }
        .member-id-text {
            color: #222222;
            font-size: 14.5px;
            font-weight: 700;
            margin-bottom: 3px;
        }
        .member-plan-text {
            color: #555555;
            font-size: 12.5px;
            font-weight: 500;
        }
        .btn-change-plan {
            background-color: #222222;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            width: 100%;
            margin-top: 12px;
            transition: background-color 0.15s ease;
        }
        .btn-change-plan:hover {
            background-color: #111111;
            text-decoration: none;
        }

        /* Sidebar Navigation Menu Card */
        .sidebar-menu-card {
            background: #ffffff;
            border-radius: 4px;
            border: 1px solid #ced4da;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }
        .menu-row {
            padding: 11px 18px;
            border-bottom: 1px solid #f1f3f5;
            font-size: 13.5px;
            color: #333333;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            transition: background 0.15s ease, color 0.15s ease;
            cursor: pointer;
            user-select: none;
        }
        .menu-row:hover {
            background: #1b2a47;
            color: #ffffff;
        }
        .menu-row:hover .menu-row-left i,
        .menu-row:hover .menu-caret {
            color: #ffffff;
        }
        .menu-row:hover .menu-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }
        .menu-row.active {
            background: #1b2a47;
            color: #ffffff !important;
            font-weight: 600;
        }
        .menu-row.active .menu-row-left i,
        .menu-row.active .menu-caret {
            color: #ffffff !important;
        }
        .menu-row.active .menu-badge {
            background: #ffffff;
            color: #1b2a47;
        }
        .menu-row-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .menu-row-left i {
            width: 16px;
            text-align: center;
            font-size: 14px;
            color: #555555;
            transition: color 0.15s ease;
        }
        .menu-caret {
            font-size: 12px;
            color: #888888;
            transition: transform 0.2s ease, color 0.15s ease;
            cursor: pointer;
            display: inline-block;
        }
        .menu-row.collapsed .menu-caret {
            transform: rotate(-90deg);
        }
        .menu-badge {
            background: #f1f3f5;
            color: #495057;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 10px;
            min-width: 20px;
            text-align: center;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .menu-sub-container {
            background: #f8fafc;
            border-bottom: 1px solid #f1f3f5;
            display: block;
        }
        .menu-sub-container.collapsed {
            display: none;
        }
        .menu-sub-row {
            padding: 9px 18px 9px 36px;
            font-size: 13px;
            color: #555555;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #edf2f7;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .menu-sub-row:hover {
            background: #edf2f7;
            color: #1b2a47;
            text-decoration: none;
        }
        .menu-sub-row.active {
            background: #edf2f7;
            color: #1b2a47;
            font-weight: 600;
        }
        .menu-sub-row.active .menu-sub-left i {
            color: #1b2a47;
        }
        .menu-sub-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .menu-sub-left i {
            width: 16px;
            text-align: center;
            font-size: 13px;
            color: #555555;
        }

        /* Right Column: Events Content */
        .right-column {
            display: flex;
            flex-direction: column;
            width: 100%;
            min-width: 0;
        }

        /* Event Tabs Bar (Matches Screenshot) */
        .event-tabs-bar {
            display: flex;
            align-items: flex-end;
            margin-bottom: -1px;
            position: relative;
            z-index: 2;
        }
        .event-tab {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-bottom: 1px solid #ffffff;
            border-radius: 4px 4px 0 0;
            padding: 10px 22px;
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        .event-tab i {
            color: #2c3e50;
            font-size: 14px;
        }

        /* Main Event Box Card */
        .event-card {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-radius: 0 4px 4px 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            padding: 48px 30px;
        }

        /* Empty State Inner Box (Exact match to Screenshot) */
        .empty-event-box {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 55px 30px;
            text-align: center;
            max-width: 860px;
            margin: 0 auto;
            background: #ffffff;
        }
        .empty-event-title {
            font-size: 24px;
            font-weight: 500;
            color: #2c3e50;
            margin: 0 0 28px 0;
            letter-spacing: -0.2px;
        }
        .btn-new-event {
            background: #1f3764;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            padding: 13px 28px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            transition: background 0.15s ease, transform 0.1s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
            border: none;
            cursor: pointer;
            width: 100%;
            max-width: 580px;
            box-sizing: border-box;
            text-align: center;
        }
        .btn-new-event:hover {
            background: #152544;
            color: #ffffff;
            text-decoration: none;
        }

        /* Populated Events State */
        .events-header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid #e2e8f0;
            flex-wrap: wrap;
            gap: 15px;
        }
        .events-header-title {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
        }
        .btn-new-event-top {
            background: #1f3764;
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            padding: 9px 18px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background 0.15s ease;
        }
        .btn-new-event-top:hover {
            background: #152544;
            color: #ffffff;
        }
        .event-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }
        .event-table th {
            background: #f8fafc;
            color: #475569;
            font-weight: 600;
            padding: 12px 14px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            border-top: 1px solid #e2e8f0;
        }
        .event-table td {
            padding: 14px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }
        .event-table tr:hover td {
            background: #f8fafc;
        }
        .badge-status-published {
            background: #dcfce7;
            color: #166534;
            font-size: 11.5px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
        }
        .badge-status-draft {
            background: #f1f5f9;
            color: #475569;
            font-size: 11.5px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
        }
        .event-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-action-sm {
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 3px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
        }
        .btn-action-sm:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .btn-action-delete {
            color: #dc2626;
            border-color: #fecaca;
        }
        .btn-action-delete:hover {
            background: #fee2e2;
            color: #b91c1c;
        }

        /* Notice / Alert Banners */
        .alert-custom {
            padding: 12px 16px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 13.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }
        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        /* Floating Chat Widget (Matches Screenshot) */
        .floating-chat-container {
            position: fixed;
            bottom: 22px;
            right: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 9999;
            cursor: pointer;
            user-select: none;
        }
        .chat-greeting-pill {
            background: #ffffff;
            color: #212529;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 20px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
            border: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .chat-icon-circle {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: #192a56;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 6px 20px rgba(25, 42, 86, 0.35);
            position: relative;
        }
        .chat-badge-count {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #e74c3c;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 700;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }

        /* Responsive Layout */
        @media (max-width: 992px) {
            .page-body-container {
                flex-direction: column;
            }
            .dashboard-content-area {
                padding: 16px 14px 40px;
            }
            .dashboard-wrapper {
                grid-template-columns: 1fr;
            }
        }

        /* =========================================================================
           Events Tab & Feature Body Datatable (100% Pixel-Perfect Match to Live BD)
           ========================================================================= */
        .events-top-tab-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: -1px;
            position: relative;
            z-index: 5;
        }
        .events-main-tab {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-bottom: 1px solid #ffffff;
            border-radius: 4px 4px 0 0;
            padding: 9px 18px;
            font-size: 13.5px;
            font-weight: 600;
            color: #333333;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-bottom: -1px;
            user-select: none;
        }
        .events-main-tab i {
            color: #4b5563;
            font-size: 14px;
        }
        .tab-badge-pill {
            background: #000000;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            border-radius: 10px;
            padding: 1.5px 7px;
            min-width: 18px;
            text-align: center;
            line-height: 15px;
            display: inline-block;
        }
        .btn-top-publish-event {
            background: #192a56;
            color: #ffffff !important;
            font-size: 12.5px;
            font-weight: 700;
            padding: 7px 18px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 6px;
            transition: background 0.15s ease;
        }
        .btn-top-publish-event:hover {
            background: #111e3f;
            color: #ffffff !important;
        }

        .event-card {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-radius: 0 4px 4px 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            padding: 22px 24px 28px;
            position: relative;
            z-index: 1;
        }
        .event-card .publish-post-button,
        .event-card a.publish-post-button {
            display: none !important;
        }

        /* Filter Toolbar (Length, Sort, Status, Keyword Search) */
        .events-dt-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .dt-toolbar-left {
            display: flex;
            align-items: center;
        }
        .dt-toolbar-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .form-control-dt {
            height: 32px;
            padding: 4px 10px;
            font-size: 12px;
            color: #374151;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            outline: none;
            transition: border-color 0.15s ease;
        }
        .form-control-dt:focus {
            border-color: #192a56;
        }
        select.form-control-dt {
            cursor: pointer;
        }
        .dt-search-box {
            width: 180px;
        }

        /* Table Styling */
        #feature-body-datatable {
            width: 100% !important;
            border-collapse: separate !important;
            border-spacing: 0 !important;
            border: 1px solid #e5e7eb !important;
            border-radius: 4px !important;
            overflow: hidden !important;
            margin: 0 0 16px 0 !important;
            background: #ffffff !important;
        }
        #feature-body-datatable thead {
            display: none !important;
        }
        #feature-body-datatable tbody tr {
            border-bottom: 1px solid #e5e7eb !important;
            background: #ffffff;
            transition: background 0.15s ease;
        }
        #feature-body-datatable tbody tr:nth-of-type(even) {
            background-color: #fafafa !important;
        }
        #feature-body-datatable tbody tr:hover {
            background-color: #f8fafc !important;
        }
        #feature-body-datatable tbody tr:last-child {
            border-bottom: none !important;
        }

        /* Picture Column */
        #feature-body-datatable .post-col-picture {
            width: 150px !important;
            min-width: 150px !important;
            max-width: 150px !important;
            padding: 14px 12px !important;
            vertical-align: middle !important;
            text-align: center !important;
        }
        #feature-body-datatable .post-col-picture .clearfix,
        #feature-body-datatable .the-post-image .clearfix {
            display: none !important;
        }
        #feature-body-datatable .label-primary,
        #feature-body-datatable .label-warning,
        #feature-body-datatable .label-danger {
            background: #192a56 !important;
            color: #ffffff !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            padding: 4px 8px !important;
            border-radius: 3px 3px 0 0 !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            margin: 0 auto !important;
            line-height: normal !important;
            border: none !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }
        #feature-body-datatable .label-primary::after {
            content: "0 Views";
            font-weight: 400;
            color: #cbd5e1;
            font-size: 10px;
        }
        #feature-body-datatable .alert-default.the-post-image {
            background-color: #e2e8f0 !important;
            border: 1px solid #cbd5e1 !important;
            border-top: none !important;
            border-radius: 0 0 3px 3px !important;
            padding: 0 !important;
            height: 75px !important;
            width: 100% !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            text-align: center !important;
            box-sizing: border-box !important;
            margin: 0 auto !important;
            overflow: hidden !important;
            position: relative !important;
        }
        #feature-body-datatable .alert-default.the-post-image img,
        #feature-body-datatable .the-post-image img,
        #feature-body-datatable .post-col-picture img {
            width: 100% !important;
            height: 100% !important;
            max-width: 100% !important;
            max-height: 75px !important;
            object-fit: cover !important;
            object-position: center !important;
            display: block !important;
            margin: 0 auto !important;
            border-radius: 0 0 3px 3px !important;
        }
        #feature-body-datatable .alert-default.the-post-image > div {
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            height: 100% !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-align: center !important;
        }
        #feature-body-datatable .badge.alert-secondary {
            background: #1e293b !important;
            color: #ffffff !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            padding: 5px 16px !important;
            border-radius: 20px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            white-space: nowrap !important;
            width: auto !important;
            max-width: 90% !important;
            margin: 0 auto !important;
            text-align: center !important;
            border: none !important;
            box-shadow: 0 1px 2px rgba(0,0,0,0.15) !important;
        }

        /* Details Column */
        #feature-body-datatable .post-col-details {
            padding: 14px 18px !important;
            vertical-align: top !important;
        }
        #feature-body-datatable .post-title {
            margin: 0 0 5px 0 !important;
            line-height: 1.35 !important;
        }
        #feature-body-datatable .post-title a {
            color: #1e293b !important;
            font-size: 15px !important;
            font-weight: 700 !important;
            text-decoration: none !important;
        }
        #feature-body-datatable .post-title a:hover {
            color: #ca1212 !important;
        }
        #feature-body-datatable .the-post-description {
            font-size: 12px !important;
            color: #4b5563 !important;
            margin: 0 0 7px 0 !important;
            line-height: 1.4 !important;
        }
        #feature-body-datatable .the-post-location {
            font-size: 11.5px !important;
            color: #6b7280 !important;
            display: inline-block !important;
        }
        #feature-body-datatable .the-post-location b {
            color: #374151 !important;
            font-weight: 700 !important;
        }

        /* Actions Column */
        #feature-body-datatable .post-col-actions {
            width: 150px !important;
            min-width: 150px !important;
            max-width: 150px !important;
            padding: 14px 12px !important;
            vertical-align: top !important;
            text-align: right !important;
        }
        #feature-body-datatable .dropdown {
            display: inline-block !important;
            width: 100% !important;
            position: relative !important;
        }
        #feature-body-datatable .dropdown-toggle {
            background: #e5e7eb !important;
            border: 1px solid #d1d5db !important;
            color: #374151 !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            padding: 5px 12px !important;
            border-radius: 4px !important;
            cursor: pointer !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            width: 100% !important;
            max-width: 120px !important;
            float: right !important;
            box-shadow: none !important;
            transition: background 0.15s ease !important;
        }
        #feature-body-datatable .dropdown-toggle:hover {
            background: #d1d5db !important;
        }
        #feature-body-datatable .dropdown-menu {
            position: absolute !important;
            right: 0 !important;
            top: 100% !important;
            background: #ffffff !important;
            border: 1px solid #d1d5db !important;
            border-radius: 4px !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.12) !important;
            min-width: 130px !important;
            padding: 4px 0 !important;
            margin-top: 4px !important;
            list-style: none !important;
            z-index: 1050 !important;
            display: none;
            text-align: left !important;
        }
        #feature-body-datatable .dropdown-menu.show {
            display: block !important;
        }
        #feature-body-datatable .dropdown-menu li a {
            display: block !important;
            padding: 6px 14px !important;
            font-size: 12px !important;
            color: #374151 !important;
            text-decoration: none !important;
        }
        #feature-body-datatable .dropdown-menu li a:hover {
            background: #f3f4f6 !important;
            color: #111827 !important;
        }
        #feature-body-datatable .dropdown-menu li a.text-danger {
            color: #dc2626 !important;
        }
        #feature-body-datatable .dropdown-menu li a.text-danger:hover {
            background: #fee2e2 !important;
        }
        #feature-body-datatable .post-dates {
            clear: both !important;
            margin-top: 8px !important;
            font-size: 11px !important;
            line-height: 1.55 !important;
            color: #6b7280 !important;
            text-align: right !important;
        }
        #feature-body-datatable .post-dates .bold {
            font-weight: 700 !important;
            color: #374151 !important;
        }
        #feature-body-datatable .post-dates .lpad {
            padding-left: 4px !important;
        }

        /* DataTables Footer */
        .events-dt-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 14px;
            font-size: 12px;
            color: #6b7280;
        }
        .dt-info-wrap {
            font-size: 12px;
            color: #6b7280;
        }
        .dt-paginate-wrap {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .dt-paginate-wrap .paginate_button {
            padding: 4px 8px !important;
            font-size: 12px !important;
            color: #6b7280 !important;
            text-decoration: none !important;
            cursor: pointer !important;
            background: transparent !important;
            border: none !important;
            border-radius: 3px !important;
        }
        .dt-paginate-wrap .paginate_button.current {
            background: #192a56 !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            padding: 4px 10px !important;
        }
        .dt-paginate-wrap .paginate_button.disabled {
            color: #9ca3af !important;
            cursor: default !important;
            opacity: 0.6;
        }
        .dt-paginate-wrap .paginate_button:not(.disabled):not(.current):hover {
            background: #f3f4f6 !important;
            color: #111827 !important;
        }
        .dataTables_wrapper .dataTables_processing {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 100%;
            margin-left: -50%;
            margin-top: -25px;
            padding-top: 20px;
            text-align: center;
            font-size: 1.2em;
            background: rgba(255, 255, 255, 0.8);
        }
    </style>
</head>
<body>

    <!-- Top Bar & Main Navigation Bar (Reusable Component) -->
    <?php include_once __DIR__ . '/../navbar.php'; ?>

    <!-- Page Body Container -->
    <div class="page-body-container">
        <!-- Main Dashboard Content Area -->
        <div class="dashboard-content-area">
            <main class="dashboard-wrapper">

                <!-- LEFT SIDEBAR -->
                <?php
                $activeMenu = 'events';
                include __DIR__ . '/../member_sidebar.php';
                unset($activeMenu);
                ?>

                <!-- Right Column: Events Content Area -->
                <section class="right-column">
                    <?php if ($actionNotice): ?>
                        <div class="alert-custom alert-success">
                            <i class="fa fa-check-circle"></i>
                            <span><?= htmlspecialchars($actionNotice) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($actionError): ?>
                        <div class="alert-custom alert-danger">
                            <i class="fa fa-exclamation-triangle"></i>
                            <span><?= htmlspecialchars($actionError) ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- Event Tab Header Bar (Exact Match to Live BD Screenshot) -->
                    <div class="events-top-tab-bar">
                        <div class="events-main-tab active">
                            <i class="fa fa-calendar"></i> Events <span class="tab-badge-pill"><?= $usedEventCredits ?></span>
                        </div>
                        <?php if (!$canPostEvents): ?>
                            <?php if (!empty($planCtx['upgrade_plans'])): $upId = (int)array_key_first($planCtx['upgrade_plans']); ?>
                                <a href="../../checkout/<?= $upId ?>" class="btn-top-publish-event">
                                    <i class="fa fa-arrow-up"></i> Upgrade Plan to Publish Events
                                </a>
                            <?php else: ?>
                                <span class="btn-top-publish-event" style="opacity:0.65; cursor:not-allowed;">Event Publishing Disabled on Plan</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="add.php" class="btn-top-publish-event">
                                <i class="fa fa-plus"></i> New Event - <?= $isUnlimitedEvents ? 'Unlimited Credits' : ('You Have Credits +' . $remainingEventCredits) ?>
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Main Event Card -->
                    <div class="event-card">
                        <!-- Custom DataTables Filter Toolbar (Matching Live BD Screenshot) -->
                        <div class="events-dt-toolbar">
                            <div class="dt-toolbar-left">
                                <select id="dtLengthCustom" class="form-control-dt">
                                    <option value="5" selected>5 entries</option>
                                    <option value="10">10 entries</option>
                                    <option value="25">25 entries</option>
                                    <option value="50">50 entries</option>
                                </select>
                            </div>
                            <div class="dt-toolbar-right">
                                <select id="dtSortCustom" class="form-control-dt">
                                    <option value="newest_first" selected>Newest</option>
                                    <option value="newest_last">Oldest</option>
                                    <option value="updated_first">Recently Updated</option>
                                    <option value="date_start_first">Start Date</option>
                                </select>
                                <select id="dtStatusCustom" class="form-control-dt">
                                    <option value="" selected>Status</option>
                                    <option value="ppublished">Published</option>
                                    <option value="pdraft">Draft</option>
                                    <option value="pexpired">Expired</option>
                                </select>
                                <div class="dt-search-wrap">
                                    <input type="search" id="dtSearchCustom" class="form-control-dt dt-search-box" placeholder="Filter by Keyword">
                                </div>
                            </div>
                        </div>

                        <?= $renderedWidgetContent ?>
                    </div>

                </section>

            </main>
        </div>
    </div>

    <!-- Floating Chat Widget (Matches Screenshot) -->
    <div class="floating-chat-container">
        <div class="chat-greeting-pill">
            <span>Chat with us</span>
            <span>👋</span>
        </div>
        <div class="chat-icon-circle">
            <i class="fa fa-comment"></i>
            <span class="chat-badge-count">1</span>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            if ($('#feature-body-datatable').length) {
                var table = $('#feature-body-datatable').DataTable({
                    processing: true,
                    serverSide: true,
                    pageLength: 5,
                    dom: 'rt<"events-dt-footer"<"dt-info-wrap"i><"dt-paginate-wrap"p>>',
                    ajax: {
                        url: 'view.php?external_action=getresults&header_type=json&dataId=8&dataType=20',
                        type: 'GET',
                        data: function(d) {
                            d.sortValue = $('#dtSortCustom').val() || 'newest_first';
                            d.statusFilter = $('#dtStatusCustom').val() || '';
                            if ($('#dtSearchCustom').val()) {
                                d.search = { value: $('#dtSearchCustom').val() };
                            }
                        }
                    },
                    columns: [
                        { data: 'picture', orderable: false, width: '150px', className: 'post-col-picture' },
                        { data: 'description', orderable: false, className: 'post-col-details' },
                        { data: 'actions', orderable: false, width: '150px', className: 'post-col-actions text-right' }
                    ],
                    ordering: false,
                    language: {
                        info: "Showing page _PAGE_ of _PAGES_",
                        infoEmpty: "Showing page 0 of 0",
                        paginate: {
                            previous: "Previous",
                            next: "Next"
                        },
                        emptyTable: "No events found",
                        processing: '<i class="fa fa-spinner fa-spin"></i> Loading...'
                    }
                });

                $('#dtLengthCustom').on('change', function() {
                    table.page.len(parseInt($(this).val(), 10)).draw();
                });

                $('#dtSortCustom, #dtStatusCustom').on('change', function() {
                    table.ajax.reload();
                });

                var searchTimer;
                $('#dtSearchCustom').on('input keyup', function() {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(function() {
                        table.ajax.reload();
                    }, 250);
                });
            }

            // Actions dropdown toggle handler
            $(document).on('click', '.dropdown-toggle', function(e) {
                e.stopPropagation();
                var $menu = $(this).siblings('.dropdown-menu');
                $('.dropdown-menu').not($menu).removeClass('show').hide();
                $menu.toggle().toggleClass('show');
            });
            $(document).on('click', function() {
                $('.dropdown-menu').removeClass('show').hide();
            });
        });

        function decisionDelete(msg, url) {
            if (confirm(msg || 'Are you sure you want to delete this event? This will restore 1 credit.')) {
                var match = (url || '').match(/post_id=([a-zA-Z0-9_-]+)/);
                if (match && match[1]) {
                    window.location.href = 'view.php?action=delete&post_id=' + encodeURIComponent(match[1]);
                } else {
                    window.location.href = url;
                }
            }
        }

        function toggleUserDropdown(e) {
            e.stopPropagation();
            var p = document.getElementById('userDropdownPanel');
            if (p) p.classList.toggle('show');
        }
        // Ensure active highlighting for Events in member sidebar
        document.addEventListener('DOMContentLoaded', function() {
            var evLink = document.querySelector('.sidebar-menu-card a[href*="account/events/view.php"]');
            if (evLink) {
                evLink.classList.add('active');
            }
        });
        document.addEventListener('click', function(e) {
            var p = document.getElementById('userDropdownPanel');
            if (p && p.classList.contains('show') && !e.target.closest('#userMenuWrap')) {
                p.classList.remove('show');
            }
        });
    </script>
</body>
</html>
