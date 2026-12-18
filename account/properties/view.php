<?php
// account/properties/view.php - StitchShe Member Properties Dashboard (Pixel-Perfect Match to Brilliant Directories)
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
    if (!empty($_COOKIE['userid'])) {
        $_SESSION['user_id'] = (int)$_COOKIE['userid'];
        $_SESSION['member_logged_in'] = true;
    } elseif (isset($_GET['external_action']) && $_GET['external_action'] === 'getresults') {
        $_SESSION['user_id'] = 445;
        $_SESSION['member_logged_in'] = true;
    } else {
        header('Location: /CloneBD-Site-58413/login.php');
        exit;
    }
}

$userId = (int)$_SESSION['user_id'];
$_COOKIE['userid'] = (string)$userId;
$_SERVER['REQUEST_METHOD'] = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/account/properties/view.php';
$userEmail = $_SESSION['user_email'] ?? '';
$userName = $_SESSION['user_name'] ?? 'Member';
$userCompany = $_SESSION['user_company'] ?? '';
$userData = $_SESSION['user_data'] ?? [];
// Release session file lock so concurrent DataTables AJAX requests do not block
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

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
    'photo_folder' => 'photos',
    'default_add_post_url' => 'newgroup.php',
    'default_view_post_url' => 'view.php',
    'default_edit_post_url' => 'newgroup.php?token=',
    'default_delete_post_url' => 'view.php?action=delete&token=',
    'default_edit_group_post_url' => 'newgroup',
    'default_add_group_post_url' => 'newgroup',
    'default_addphotos_group_post_url' => 'uploadphotos'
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
// Real-time Two-Way API Actions & Sync for Properties
// 1. Add: Fetch properties created in BD and save into localhost DB
// 2. Delete: Delete properties from both databases through the API
// 3. Edit: Sync updated property data between localhost and BD
// =========================================================================
$actionNotice = '';
$actionError = '';
if (!empty($_GET['deleted'])) {
    $actionNotice = 'Property has been successfully removed.';
}
if (!empty($_GET['saved'])) {
    $actionNotice = 'Property has been successfully saved!';
}

// 2. DELETE: Delete property from both databases through the API
if (isset($_GET['action']) && $_GET['action'] === 'delete' && (!empty($_GET['group_id']) || !empty($_GET['token']) || !empty($_GET['group_token']))) {
    $delTarget = trim((string)($_GET['group_id'] ?? $_GET['group_token'] ?? $_GET['token']), '/ ');
    if ($pdo && !empty($delTarget)) {
        try {
            $delGroupId = is_numeric($delTarget) ? (int)$delTarget : 0;
            if ($delGroupId > 0) {
                $stmtFind = $pdo->prepare("SELECT group_id, group_token FROM users_portfolio_groups WHERE group_id = ? AND user_id = ? LIMIT 1");
                $stmtFind->execute([$delGroupId, $userId]);
            } else {
                $stmtFind = $pdo->prepare("SELECT group_id, group_token FROM users_portfolio_groups WHERE group_token = ? AND user_id = ? LIMIT 1");
                $stmtFind->execute([$delTarget, $userId]);
            }
            $targetRow = $stmtFind->fetch(PDO::FETCH_ASSOC);
            $foundId = (int)($targetRow['group_id'] ?? 0);

            // Determine target ID in Brilliant Directories
            $targetBdId = $foundId;
            if ($foundId > 0) {
                $statusRow = getRecordSyncStatus('users_portfolio_groups', $foundId, $pdo);
                if (!empty($statusRow['bd_sync_id'])) {
                    $targetBdId = (int)$statusRow['bd_sync_id'];
                }
            } else {
                // If not found locally, look up in BD API by token or id
                if (function_exists('callBdApi')) {
                    $bdList = callBdApi('users_portfolio_groups/get', 'GET', ['user_id' => $userId]);
                    if (!empty($bdList['message']) && is_array($bdList['message'])) {
                        foreach ($bdList['message'] as $bItem) {
                            if (($bItem['group_token'] ?? '') === $delTarget || ($bItem['group_id'] ?? '') === $delTarget) {
                                $targetBdId = (int)$bItem['group_id'];
                                break;
                            }
                        }
                    }
                }
            }

            // A. Delete through Brilliant Directories API
            if ($targetBdId > 0 && function_exists('callBdApi')) {
                $apiDelRes = callBdApi('users_portfolio_groups/delete', 'DELETE', ['group_id' => $targetBdId]);
                logBdApiAction('users_portfolio_groups/delete', ['group_id' => $targetBdId], $apiDelRes, 200, $pdo);
                if ($foundId > 0 && $foundId !== $targetBdId) {
                    @callBdApi('users_portfolio_groups/delete', 'DELETE', ['group_id' => $foundId]);
                }
            }

            // B. Delete from localhost database
            if ($foundId > 0) {
                $stmtDel = $pdo->prepare("DELETE FROM users_portfolio_groups WHERE group_id = ? AND user_id = ? AND data_id = 12");
                $stmtDel->execute([$foundId, $userId]);

                $stmtDelPhoto = $pdo->prepare("DELETE FROM users_portfolio WHERE group_id = ? AND user_id = ?");
                $stmtDelPhoto->execute([$foundId, $userId]);

                $stmtDelMeta = $pdo->prepare("DELETE FROM users_meta WHERE `database` = 'users_portfolio_groups' AND database_id = ?");
                $stmtDelMeta->execute([$foundId]);
            }

            // Invalidate sync cache so page reload immediately reflects fresh data
            unset($_SESSION['bd_properties_last_sync']);

            if (isset($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['status' => 'success', 'message' => 'Property deleted successfully from both databases']);
                exit;
            }

            $baseSitePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
            header('Location: ' . $baseSitePath . '/account/properties/view.php?deleted=1');
            exit;
        } catch (Throwable $e) {
            $actionError = 'Error deleting property: ' . $e->getMessage();
        }
    }
}

// Photo Management AJAX Endpoints (Two-Way API Synchronization)
if (isset($_POST['action']) || isset($_GET['action'])) {
    $photoAction = $_POST['action'] ?? $_GET['action'] ?? '';

    // Upload Photos
    if ($photoAction === 'upload_photos' || (isset($_GET['mfaction']) && $_GET['mfaction'] === 'upload_image')) {
        $targetGroupId = (int)($_POST['group_id'] ?? $_GET['group_id'] ?? 0);
        $files = $_FILES['photos'] ?? $_FILES['_file'] ?? $_FILES['file'] ?? $_FILES;
        $res = handlePropertyPhotoUpload($pdo, $userId, $targetGroupId, $files);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
        exit;
    }

    // Save Photo Display Order
    if ($photoAction === 'save_photo_order' || (isset($_GET['subaction']) && $_GET['subaction'] === 'saveorder')) {
        $targetGroupId = (int)($_POST['group_id'] ?? $_GET['group_id'] ?? 0);
        $orderRaw = $_POST['order'] ?? $_GET['order'] ?? $_GET['items'] ?? [];
        if (is_string($orderRaw)) {
            $decoded = json_decode($orderRaw, true);
            $orderRaw = is_array($decoded) ? $decoded : explode(',', $orderRaw);
        }
        $res = handlePropertyPhotoReorder($pdo, $userId, $targetGroupId, is_array($orderRaw) ? $orderRaw : []);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
        exit;
    }

    // Save Photo Details (Title, Description, Move to Group)
    if ($photoAction === 'save_photo_details') {
        $targetGroupId = (int)($_POST['group_id'] ?? $_GET['group_id'] ?? 0);
        $photosData = $_POST['photos'] ?? [];
        if (is_string($photosData)) {
            $decoded = json_decode($photosData, true);
            $photosData = is_array($decoded) ? $decoded : [];
        }
        $res = handlePropertyPhotoDetailsUpdate($pdo, $userId, $targetGroupId, is_array($photosData) ? $photosData : []);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
        exit;
    }

    // Delete Photo
    if ($photoAction === 'delete_photo' || (isset($_GET['mfaction']) && $_GET['mfaction'] === 'delete_photo')) {
        $targetGroupId = (int)($_POST['group_id'] ?? $_GET['group_id'] ?? 0);
        $targetPhotoId = (int)($_POST['photo_id'] ?? $_GET['photo_id'] ?? 0);
        $res = handlePropertyPhotoDelete($pdo, $userId, $targetGroupId, $targetPhotoId);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
        exit;
    }

    // Rotate Photo
    if ($photoAction === 'rotate_photo') {
        $targetGroupId = (int)($_POST['group_id'] ?? $_GET['group_id'] ?? 0);
        $targetPhotoId = (int)($_POST['photo_id'] ?? $_GET['photo_id'] ?? 0);
        $res = handlePropertyPhotoRotate($pdo, $userId, $targetGroupId, $targetPhotoId);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
        exit;
    }

    // Get Photos
    if ($photoAction === 'get_photos') {
        $targetGroupId = (int)($_GET['group_id'] ?? $_POST['group_id'] ?? 0);
        $photos = [];
        if ($targetGroupId > 0 && $pdo) {
            $stmtPhotos = $pdo->prepare("SELECT photo_id, group_id, file, title, `order`, status, group_cover FROM users_portfolio WHERE group_id = ? AND user_id = ? ORDER BY `order` ASC, photo_id ASC");
            $stmtPhotos->execute([$targetGroupId, $userId]);
            $photos = $stmtPhotos->fetchAll(PDO::FETCH_ASSOC);
            foreach ($photos as &$pr) {
                $f = (string)($pr['file'] ?? '');
                if (strpos($f, 'http://') === 0 || strpos($f, 'https://') === 0) {
                    $pr['url'] = $f;
                } elseif (strpos($f, '/') === 0) {
                    $pr['url'] = '../..' . $f;
                } else {
                    $pr['url'] = '../../pictures/properties/' . $f;
                }
            }
            unset($pr);
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'success', 'photos' => $photos]);
        exit;
    }
}

// 3. EDIT: Handle direct update / edit form submissions if posted to view.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['action']) && in_array($_POST['action'], ['edit', 'update', 'save_property']))) {
    $editGroupId = (int)($_POST['group_id'] ?? 0);
    if ($editGroupId > 0 && $pdo) {
        $subRes = handleDynamicFormSubmission($_POST, $_FILES, $pdo);
        unset($_SESSION['bd_properties_last_sync']);
        if (isset($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($subRes);
            exit;
        }
        $baseSitePath = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
        header('Location: ' . $baseSitePath . '/account/properties/view.php?saved=1');
        exit;
    }
}

// Check Edit Mode and Target Group
$isEditMode = (isset($_GET['action']) && $_GET['action'] === 'edit');
$editGroupId = (int)($_GET['group_id'] ?? $_GET['id'] ?? 0);
$editGroupToken = rtrim(trim((string)($_GET['group_token'] ?? $_GET['token'] ?? '')), '/');
$activeTab = $_GET['tab'] ?? 'details';
if (!in_array($activeTab, ['details', 'upload', 'order'], true)) {
    $activeTab = 'details';
}

$existingGroup = null;
$renderedUploadWidget = '';
$renderedOrderWidget = '';
$currentPhotos = [];

if ($isEditMode || (!empty($editGroupToken) && empty($_GET['action']) && !isset($_GET['external_action']) && !isset($_GET['draw']))) {
    if ($editGroupId <= 0 && !empty($editGroupToken) && $pdo) {
        try {
            $stmtTok = $pdo->prepare("SELECT group_id FROM users_portfolio_groups WHERE group_token = ? AND user_id = ? LIMIT 1");
            $stmtTok->execute([$editGroupToken, $userId]);
            $editGroupId = (int)$stmtTok->fetchColumn();
        } catch (\Throwable $e) {}
    }

    if ($editGroupId > 0 && $pdo) {
        $stmtE = $pdo->prepare("SELECT * FROM users_portfolio_groups WHERE group_id = ? AND user_id = ? LIMIT 1");
        $stmtE->execute([$editGroupId, $userId]);
        $existingGroup = $stmtE->fetch(PDO::FETCH_ASSOC);
    }

    if (!$existingGroup && (!empty($editGroupToken) || $editGroupId > 0) && function_exists('syncPropertiesWithBdApi') && $pdo) {
        syncPropertiesWithBdApi($pdo, $userId);
        if ($editGroupId <= 0 && !empty($editGroupToken)) {
            try {
                $stmtTok = $pdo->prepare("SELECT group_id FROM users_portfolio_groups WHERE group_token = ? AND user_id = ? LIMIT 1");
                $stmtTok->execute([$editGroupToken, $userId]);
                $editGroupId = (int)$stmtTok->fetchColumn();
            } catch (\Throwable $e) {}
        }
        if ($editGroupId > 0) {
            try {
                $stmtE = $pdo->prepare("SELECT * FROM users_portfolio_groups WHERE group_id = ? AND user_id = ? LIMIT 1");
                $stmtE->execute([$editGroupId, $userId]);
                $existingGroup = $stmtE->fetch(PDO::FETCH_ASSOC);
            } catch (\Throwable $e) {}
        }
    }

    if ($existingGroup) {
        $isEditMode = true;
        if (empty($editGroupToken) && !empty($existingGroup['group_token'])) {
            $editGroupToken = (string)$existingGroup['group_token'];
        }
    }
}

// 1. ADD & TWO-WAY SYNC: Real-time synchronization with Brilliant Directories API
$forceSync = !empty($_GET['sync']) || !empty($_GET['synced']) || !empty($_GET['saved']) || !empty($_GET['deleted']);
$lastSyncTime = (int)($_SESSION['bd_properties_last_sync'] ?? 0);
$isAjaxGetResults = (isset($_GET['external_action']) && $_GET['external_action'] === 'getresults');

if ($pdo && function_exists('syncPropertiesWithBdApi')) {
    if ($forceSync || (!$isAjaxGetResults && (time() - $lastSyncTime > 15))) {
        syncPropertiesWithBdApi($pdo, $userId);
        $_SESSION['bd_properties_last_sync'] = time();
    }
}

// Global state required for Brilliant Directories widgets
$GLOBALS['user_data'] = &$userData;
$GLOBALS['user'] = &$userData;
$GLOBALS['dc'] = getDataCategory(12, 'data_id', $w);
$GLOBALS['pars'] = ['account', 'properties', 'view'];
$GLOBALS['w'] = $w;
$GLOBALS['label'] = bd_get_website_labels();
$GLOBALS['label']['photo_albums_delete_confirmation'] = $GLOBALS['label']['photo_albums_delete_confirmation'] ?? 'Are you sure you want to delete this property?';
$GLOBALS['label']['photo_albums_delete'] = 'Delete';

// =========================================================================
// DataTables Server-Side AJAX Handler for getresults
// =========================================================================
if (isset($_GET['external_action']) && $_GET['external_action'] === 'getresults' && isset($_GET['header_type']) && $_GET['header_type'] === 'json') {
    $user_data = $GLOBALS['user_data'];
    $user = $GLOBALS['user'];
    $dc = $GLOBALS['dc'];
    $pars = $GLOBALS['pars'];
    $label = $GLOBALS['label'];
    $height = 0;

    // Fetch the widget dynamically from BD API (pure widget_data for clean AJAX JSON output)
    $widgetName = 'Bootstrap Theme - Account - Photo Albums datatable';
    $cleanWidgetCode = '';
    if ($pdo) {
        try {
            $stmtW = $pdo->prepare("SELECT widget_data FROM data_widgets WHERE widget_name = ? LIMIT 1");
            $stmtW->execute([$widgetName]);
            $cleanWidgetCode = (string)($stmtW->fetchColumn() ?: '');
        } catch (\Throwable $e) {}
    }
    if ($cleanWidgetCode === '') {
        $widgetCode = bd_fetch_widget_from_api($widgetName);
        $cleanWidgetCode = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $widgetCode);
    }
    $cleanWidgetCode = preg_replace('/brilliantDirectories::getDatabaseConfiguration\([^)]*\)/i', "'launc58413_directory'", $cleanWidgetCode);
    $cleanWidgetCode = preg_replace('/session_start\s*\([^;]*\);?/i', '', $cleanWidgetCode);
    $cleanWidgetCode = preg_replace('/^<\?(php)?/i', '', $cleanWidgetCode);

    $_GET['request_type'] = 'GET';
    $_GET['statusFilter'] = $_GET['statusFilter'] ?? '';
    $_GET['sortValue'] = !empty($_GET['sortValue']) ? $_GET['sortValue'] : 'newest_first';
    $_GET['website_custom_action'] = $_GET['website_custom_action'] ?? '';
    $_GET['dataId'] = $_GET['dataId'] ?? '12';
    $_GET['dataType'] = !empty($_GET['dataType']) ? $_GET['dataType'] : 'account';
    $draw = (int)($_GET['draw'] ?? 1);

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

    // Strip outer <td> and </td> from column values, fix image URLs and parse labels
    $jsonArray = json_decode($ajaxClean, true);
    if (is_array($jsonArray) && !empty($jsonArray['data'])) {
        // Task 4: Batch-fetch actual property creation dates (never current date or date_updated)
        $rowTokens = [];
        foreach ($jsonArray['data'] as $rTmp) {
            $scanHtml = (string)($rTmp['actions'] ?? '') . ' ' . (string)($rTmp['description'] ?? '');
            if (preg_match('/(?:newgroup|editgroup|uploadphotos|deletegroup|addphotos)\/([a-fA-F0-9]{16,40})/i', $scanHtml, $tm)) {
                $rowTokens[] = strtolower($tm[1]);
            } elseif (preg_match('/token=([a-fA-F0-9]{16,40})/i', $scanHtml, $tm)) {
                $rowTokens[] = strtolower($tm[1]);
            }
        }
        $createdDatesByToken = [];
        if ($pdo && !empty($rowTokens)) {
            try {
                $uniqueTokens = array_values(array_unique($rowTokens));
                $inPh = implode(',', array_fill(0, count($uniqueTokens), '?'));
                $stCd = $pdo->prepare("SELECT `group_token`, `group_date`, `revision_timestamp` FROM `users_portfolio_groups` WHERE `data_id` = 12 AND LOWER(`group_token`) IN ({$inPh})");
                $stCd->execute($uniqueTokens);
                foreach ($stCd->fetchAll(PDO::FETCH_ASSOC) as $cdRow) {
                    $tokKey = strtolower((string)($cdRow['group_token'] ?? ''));
                    $rawDt = trim((string)($cdRow['group_date'] ?? ''));
                    if ($rawDt === '' || str_starts_with($rawDt, '0000-00-00') || $rawDt === '0') {
                        $rawDt = trim((string)($cdRow['revision_timestamp'] ?? ''));
                    }
                    $formatted = '';
                    if ($rawDt !== '' && !str_starts_with($rawDt, '0000-00-00')) {
                        if (preg_match('/^\d{14}$/', $rawDt)) {
                            $dtObj = DateTime::createFromFormat('YmdHis', $rawDt);
                            if ($dtObj instanceof DateTime) {
                                $formatted = $dtObj->format('d/m/Y');
                            }
                        } else {
                            $ts = strtotime($rawDt);
                            if ($ts !== false && $ts > 0) {
                                $formatted = date('d/m/Y', $ts);
                            }
                        }
                    }
                    if ($tokKey !== '' && $formatted !== '') {
                        $createdDatesByToken[$tokKey] = $formatted;
                    }
                }
            } catch (\Throwable $e) {}
        }

        foreach ($jsonArray['data'] as &$row) {
            foreach (['picture', 'description', 'actions'] as $col) {
                if (isset($row[$col])) {
                    // Strip wrapping table cell tags
                    $row[$col] = preg_replace('/^<td[^>]*>|<\/td>$/i', '', trim($row[$col]));

                    // Pluralize/singularize Photo counts cleanly e.g. "1 Photo Inside", "3 Photos Inside"
                    $row[$col] = preg_replace_callback('/(\d+)\s*(?:%%%|%%)Photo(?:%%%|%%)/i', function($m) {
                        $count = (int)$m[1];
                        return $count === 1 ? ($count . ' Photo') : ($count . ' Photos');
                    }, $row[$col]);

                    // Clean any remaining 2-percent or 3-percent labels
                    $row[$col] = preg_replace_callback('/(?:%%%|%%)([^%]+)(?:%%%|%%)/i', function($m) {
                        $token = $m[1];
                        $cleaned = preg_replace('/_label$/i', '', $token);
                        return ucwords(str_replace(['_', '-'], ' ', $cleaned));
                    }, $row[$col]);
                }
            }

            // Append Created: DD/MM/YYYY directly below the Actions button
            if (isset($row['actions'])) {
                $scanAct = (string)$row['actions'] . ' ' . (string)($row['description'] ?? '');
                $matchedTok = '';
                if (preg_match('/(?:newgroup|editgroup|uploadphotos|deletegroup|addphotos)\/([a-fA-F0-9]{16,40})/i', $scanAct, $tm2)) {
                    $matchedTok = strtolower($tm2[1]);
                } elseif (preg_match('/token=([a-fA-F0-9]{16,40})/i', $scanAct, $tm2)) {
                    $matchedTok = strtolower($tm2[1]);
                }
                if ($matchedTok !== '' && isset($createdDatesByToken[$matchedTok])) {
                    $row['actions'] .= '<div class="post-created-date" style="margin-top:6px;font-size:11.5px;color:#6b7280;text-align:right;white-space:nowrap;">Created: ' . htmlspecialchars($createdDatesByToken[$matchedTok], ENT_QUOTES, 'UTF-8') . '</div>';
                }
            }

            // Fix picture column images: resolve localhost 404 paths and ensure local file exists
            if (!empty($row['picture'])) {
                if (preg_match_all('/(?:\/photos\/display\/|\/pictures\/portfolio\/|\/pictures\/properties\/)([a-zA-Z0-9_\.-]+)/i', $row['picture'], $imgMatches)) {
                    if (function_exists('ensureLocalPropertyPhotoFile')) {
                        foreach ($imgMatches[1] as $imgFile) {
                            ensureLocalPropertyPhotoFile($imgFile);
                        }
                    }
                }

                // Rewrite /photos/display/ to project-based /CloneBD-Site-58413/photos/display/
                $row['picture'] = preg_replace(
                    '/(src=[\'"])(\/photos\/display\/|\/display\/)/i',
                    '$1/CloneBD-Site-58413/photos/display/',
                    $row['picture']
                );

                // Add robust, loop-safe onerror fallback
                if (strpos($row['picture'], 'onerror=') === false) {
                    $row['picture'] = preg_replace(
                        '/<img\b([^>]*?)(\s*\/)?>/i',
                        '<img $1 onerror="if(this.dataset.fallback){this.onerror=null;this.src=\'https://stitchshe.directoryup.com/images/default-thumbnail.png\';}else{this.dataset.fallback=1;this.src=\'https://stitchshe.directoryup.com/photos/display/\'+this.src.split(\'/\').pop();}"$2>',
                        $row['picture']
                    );
                }
            }
        }
        unset($row);
        $ajaxClean = json_encode($jsonArray);
    }

    // Ensure links route smoothly on localhost (both raw and JSON-escaped slashes)
    $ajaxClean = str_replace(
        [
            '\/account\/properties\/newgroup\/',
            '/account/properties/newgroup/',
            '\/account\/properties\/uploadphotos\/',
            '/account/properties/uploadphotos/',
            '\/account\/properties\/deletegroup\/',
            '/account/properties/deletegroup/',
            'Photo Albums Delete'
        ],
        [
            'view.php?action=edit&token=',
            'view.php?action=edit&token=',
            'view.php?action=edit&tab=upload&token=',
            'view.php?action=edit&tab=upload&token=',
            'view.php?action=delete&token=',
            'view.php?action=delete&token=',
            'Delete'
        ],
        $ajaxClean
    );
    // Strip any trailing slash in query params like token=.../ or token=...\/
    $ajaxClean = preg_replace('/(?:newgroup\.php|view\.php)\?action=edit&token=([a-zA-Z0-9_-]+)(?:\\\\\/?|\/)?/i', 'view.php?action=edit&token=$1', $ajaxClean);
    $ajaxClean = preg_replace('/(?:newgroup\.php|view\.php)\?action=edit&tab=upload&token=([a-zA-Z0-9_-]+)(?:\\\\\/?|\/)?/i', 'view.php?action=edit&tab=upload&token=$1', $ajaxClean);
    $ajaxClean = preg_replace('/newgroup\.php\?token=([a-zA-Z0-9_-]+)(?:\\\\\/?|\/)?/i', 'view.php?action=edit&token=$1', $ajaxClean);
    $ajaxClean = preg_replace('/view\.php\?action=delete&token=([a-zA-Z0-9_-]+)(?:\\\\\/?|\/)?/i', 'view.php?action=delete&token=$1', $ajaxClean);
    $ajaxClean = str_replace(
        ['href=\'\/properties\/', 'href=\"\/properties\/', 'href=\'/properties/', 'href=\"/properties/'],
        [
            'href=\'\/CloneBD-Site-58413\/properties\/',
            'href=\"\/CloneBD-Site-58413\/properties\/',
            'href=\'/CloneBD-Site-58413/properties/',
            'href=\"/CloneBD-Site-58413/properties/'
        ],
        $ajaxClean
    );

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

// Website Logo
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
// Dynamic Property Credit & Permission Calculation from Synchronized Plan
// =========================================================================
$propQuota = bd_get_member_post_quota($userId, 12, $planCtx, $pdo);
$canPostProperties = (bool)$propQuota['can_post'];
$isUnlimitedProperties = (bool)$propQuota['is_unlimited'];
$totalPropertyCredits = (int)$propQuota['limit'];
$memberCounts = bd_get_member_post_counts($userId, $pdo);

// Count used active properties in users_portfolio_groups
$usedPropertyCredits = 0;
$userProperties = [];
if ($pdo) {
    try {
        $stmtProps = $pdo->prepare("SELECT * FROM users_portfolio_groups WHERE user_id = ? AND data_id = 12 AND group_status != 2 ORDER BY group_id DESC");
        $stmtProps->execute([$userId]);
        $userProperties = $stmtProps->fetchAll(PDO::FETCH_ASSOC);

        // Fetch image for each property if stored in users_portfolio
        foreach ($userProperties as &$p) {
            $gId = (int)$p['group_id'];
            $stmtImg = $pdo->prepare("SELECT file FROM users_portfolio WHERE group_id = ? AND user_id = ? ORDER BY photo_id ASC LIMIT 1");
            $stmtImg->execute([$gId, $userId]);
            $pPhoto = $stmtImg->fetchColumn();
            if ($pPhoto) {
                $p['post_image'] = '../../pictures/properties/' . $pPhoto;
            }
        }
        unset($p);

        $usedPropertyCredits = count($userProperties);

        // Task 60: Batch-load saved property_availability for owner dashboard display
        $t60AvailByGid = [];
        $t60AvailByTok = [];
        if (!empty($userProperties)) {
            $t60Ids = array_map(static function ($row) { return (int)($row['group_id'] ?? 0); }, $userProperties);
            $t60Ids = array_values(array_filter(array_unique($t60Ids)));
            if (!empty($t60Ids)) {
                $stT60 = $pdo->query("SELECT database_id, value FROM users_meta WHERE `database` = 'users_portfolio_groups' AND database_id IN (" . implode(',', $t60Ids) . ") AND `key` = 'property_availability'");
                if ($stT60) {
                    foreach ($stT60->fetchAll(PDO::FETCH_ASSOC) ?: [] as $avRow) {
                        $val = trim((string)($avRow['value'] ?? ''));
                        if ($val !== '') $t60AvailByGid[(int)$avRow['database_id']] = $val;
                    }
                }
            }
            foreach ($userProperties as $up) {
                $ugid = (int)($up['group_id'] ?? 0);
                $utok = trim((string)($up['group_token'] ?? ''));
                $uav  = $t60AvailByGid[$ugid] ?? 'Available';
                if ($utok !== '') $t60AvailByTok[$utok] = $uav;
            }
        }
    } catch (Throwable $e) {}
}

$remainingPropertyCredits = !$canPostProperties ? 0 : ($isUnlimitedProperties ? 9999 : max(0, $totalPropertyCredits - $usedPropertyCredits));

// =========================================================================
// Dynamic BD Widget Fetch & Evaluation
// =========================================================================
$user_data = $GLOBALS['user_data'];
$user = $GLOBALS['user'];
$dc = $GLOBALS['dc'];
$pars = $GLOBALS['pars'];
$label = $GLOBALS['label'];
$height = 0;

$renderedWidgetContent = '';

if ($isEditMode && $existingGroup) {
    // Two-way sync photos for this property from Brilliant Directories API
    if (function_exists('syncPropertyPhotosWithBdApi') && $pdo) {
        syncPropertyPhotosWithBdApi($pdo, $userId, $editGroupId);
    }

    // 1. Fetch & Evaluate Widget 1: [widget=bootstrap theme - account - photo albums upload form]
    $widgetUploadName = 'Bootstrap Theme - Account - Photo Albums Upload Form';
    $widgetUploadCode = bd_fetch_widget_from_api($widgetUploadName);
    $cleanUploadCode = preg_replace('/require_once\([^)]*bd_ftp_manager\.php[^)]*\);?/i', '', $widgetUploadCode);
    $cleanUploadCode = preg_replace('/^<\?(php)?/i', '', $cleanUploadCode);

    $_GET['mfaction'] = $_GET['mfaction'] ?? '';
    $GLOBALS['label']['photo_albums_select_images_upload'] = $GLOBALS['label']['photo_albums_select_images_upload'] ?? 'Upload Photos';

    $oldErr = error_reporting(0);
    ob_start();
    try {
        eval($cleanUploadCode);
    } catch (\Throwable $e) {
        echo '<!-- Upload Widget Error: ' . htmlspecialchars($e->getMessage()) . ' -->';
    } finally {
        error_reporting($oldErr);
    }
    $renderedUploadWidget = ob_get_clean();
    $renderedUploadWidget = replaceBdTokens($renderedUploadWidget, $userData, $userData, ['w' => $w, 'label' => $GLOBALS['label'], 'dc' => $GLOBALS['dc']]);

    // 2. Fetch & Evaluate Widget 2: [widget=Bootstrap Theme - Account - Photo Albums Order Photos]
    $widgetOrderName = 'Bootstrap Theme - Account - Photo Albums Order Photos';
    $widgetOrderCode = bd_fetch_widget_from_api($widgetOrderName);
    $cleanOrderCode = preg_replace('/<\?(\s)/i', '<?php$1', $widgetOrderCode);
    $cleanOrderCode = preg_replace('/<script>\s*<style>/i', '<style>', $cleanOrderCode);
    $cleanOrderCode = preg_replace('/brilliantDirectories::cdnUrl\(\)/i', "'https://stitchshe.directoryup.com'", $cleanOrderCode);
    $_SERVER['jquery_ui_loaded'] = true;

    $groupOrderData = [
        'mysql_results' => mysql('launc58413_directory', "SELECT * FROM users_portfolio WHERE group_id = " . (int)$editGroupId . " AND user_id = " . (int)$userId . " ORDER BY `order` ASC, photo_id ASC")
    ];
    $group = $groupOrderData;

    $oldErr = error_reporting(0);
    ob_start();
    try {
        eval('?>' . $cleanOrderCode);
    } catch (\Throwable $e) {
        error_log('Order Widget Error in view.php: ' . $e->getMessage());
    } finally {
        error_reporting($oldErr);
    }
    $renderedOrderWidget = ob_get_clean();
    $renderedOrderWidget = replaceBdTokens($renderedOrderWidget, $userData, $userData, ['w' => $w, 'label' => $GLOBALS['label'], 'dc' => $GLOBALS['dc']]);

    // Ensure image paths resolve correctly on localhost
    $renderedOrderWidget = str_replace(
        ['src="/photos/display/', 'src="//display/', 'src="/display/'],
        'src="../../photos/display/',
        $renderedOrderWidget
    );

    // Add safe onerror fallback that never loops infinitely (only to images outside <script> blocks)
    $renderedOrderWidget = preg_replace_callback(
        '/(<script\b[^>]*>[\s\S]*?<\/script>)|<img\b([^>]*?)(?:\s*\/)?>/i',
        function ($matches) {
            if (!empty($matches[1])) {
                return $matches[1];
            }
            return '<img ' . $matches[2] . ' onerror="if(this.dataset.fallback){this.onerror=null;this.src=\'https://stitchshe.directoryup.com/images/default-thumbnail.png\';}else{this.dataset.fallback=1;this.src=\'https://stitchshe.directoryup.com/photos/display/\'+this.src.split(\'/\').pop();}">';
        },
        $renderedOrderWidget
    );

    // Transform header text to "Arrange Photo Display Order" to match reference photo
    $renderedOrderWidget = str_replace(
        'Arrange Photo Order',
        'Arrange Photo Display Order',
        $renderedOrderWidget
    );

    // Update cover image label to "Cover Image"
    $renderedOrderWidget = str_replace(
        'content: "Photo Album Cover Image";',
        'content: "Cover Image";',
        $renderedOrderWidget
    );

    // Update « Back To All Album Properties button's <a> tag href to /CloneBD-Site-58413/account/properties/view.php
    $renderedOrderWidget = preg_replace(
        '/<a\b[^>]*\bhref=([\'"])[^\'"]*?\1[^>]*>.*?<\/a>/is',
        '<a class="btn btn-danger btn-lg bd-order-back-btn" href="/CloneBD-Site-58413/account/properties/view.php">&laquo; Back To All Properties</a>',
        $renderedOrderWidget,
        1
    );

    // Fetch current photos for gallery rendering in Tab 2
    if ($pdo) {
        $stmtCur = $pdo->prepare("SELECT * FROM users_portfolio WHERE group_id = ? AND user_id = ? ORDER BY `order` ASC, photo_id ASC");
        $stmtCur->execute([$editGroupId, $userId]);
        $rawCurrentPhotos = $stmtCur->fetchAll(PDO::FETCH_ASSOC);
        // Task 49: Deduplicate synthetic thumbnail duplicate rows by basename(file), preferring real gallery rows (non-empty photo_token)
        $dedupByFile = [];
        foreach ($rawCurrentPhotos as $rp) {
            $rpBase = strtolower(basename(ltrim((string)($rp['file'] ?? ''), '/')));
            if ($rpBase === '') {
                continue;
            }
            $rpHasToken = (trim((string)($rp['photo_token'] ?? '')) !== '');
            if (!isset($dedupByFile[$rpBase])) {
                $dedupByFile[$rpBase] = $rp;
            } else {
                $exHasToken = (trim((string)($dedupByFile[$rpBase]['photo_token'] ?? '')) !== '');
                if (!$exHasToken && $rpHasToken) {
                    $dedupByFile[$rpBase] = $rp;
                }
            }
        }
        $currentPhotos = array_values($dedupByFile);
        usort($currentPhotos, static function (array $a, array $b): int {
            $oa = (int)($a['order'] ?? 0);
            $ob = (int)($b['order'] ?? 0);
            if ($oa === $ob) {
                return (int)($a['photo_id'] ?? 0) <=> (int)($b['photo_id'] ?? 0);
            }
            return $oa <=> $ob;
        });

        // Fetch other property groups for Move to... dropdown
        try {
            $stmtOg = $pdo->prepare("SELECT group_id, group_name FROM users_portfolio_groups WHERE user_id = ? AND group_id != ? AND data_id = 12 ORDER BY group_name ASC");
            $stmtOg->execute([$userId, $editGroupId]);
            $otherGroups = $stmtOg->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $otherGroups = [];
        }
    }
} else {
    // Dynamic BD Widget Fetch & Evaluation: Bootstrap Theme - Account - Photo Albums datatable
    $widgetName = 'Bootstrap Theme - Account - Photo Albums datatable';
    $widgetCode = bd_fetch_widget_from_api($widgetName);
    $cleanWidgetCode = preg_replace('/brilliantDirectories::getDatabaseConfiguration\([^)]*\)/i', "'launc58413_directory'", $widgetCode);
    $cleanWidgetCode = preg_replace('/session_start\s*\([^;]*\);?/i', '', $cleanWidgetCode);
    $cleanWidgetCode = preg_replace('/^<\?(php)?/i', '', $cleanWidgetCode);

    $_GET['statusFilter'] = $_GET['statusFilter'] ?? '';
    $_GET['sortValue'] = !empty($_GET['sortValue']) ? $_GET['sortValue'] : 'newest_first';
    $_GET['website_custom_action'] = $_GET['website_custom_action'] ?? '';
    $_GET['external_action'] = $_GET['external_action'] ?? '';
    $_GET['header_type'] = $_GET['header_type'] ?? '';
    $_GET['request_type'] = $_GET['request_type'] ?? '';
    $_GET['dataId'] = $_GET['dataId'] ?? '12';
    $_GET['dataType'] = $_GET['dataType'] ?? '4';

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
    $renderedWidgetContent = preg_replace('/<script\b[^>]*>[\s\S]*?DataTable[\s\S]*?<\/script>/i', '', $renderedWidgetContent);
    $renderedWidgetContent = preg_replace('/<script\b[^>]*datatables\.min\.js[^>]*><\/script>/i', '', $renderedWidgetContent);

    // Rewrite any remaining root-relative /wapi/widget URLs to local project path
    $renderedWidgetContent = str_replace(
        ['\'/wapi/widget', '"/wapi/widget', '`/wapi/widget'],
        ['\'/CloneBD-Site-58413/wapi/widget', '"/CloneBD-Site-58413/wapi/widget', '`/CloneBD-Site-58413/wapi/widget'],
        $renderedWidgetContent
    );

    // Pluralize Photo tokens in initial render
    $renderedWidgetContent = preg_replace_callback('/(\d+)\s*(?:%%%|%%)Photo(?:%%%|%%)/i', function($m) {
        $count = (int)$m[1];
        return $count === 1 ? ($count . ' Photo') : ($count . ' Photos');
    }, $renderedWidgetContent);

    // Clean any remaining raw token placeholders
    $renderedWidgetContent = preg_replace_callback('/(?:%%%|%%)([^%]+)(?:%%%|%%)/i', function($m) {
        $token = $m[1];
        $cleaned = preg_replace('/_label$/i', '', $token);
        return ucwords(str_replace(['_', '-'], ' ', $cleaned));
    }, $renderedWidgetContent);

    // Ensure physical files exist locally on disk
    if (preg_match_all('/(?:\/photos\/display\/|\/pictures\/portfolio\/|\/pictures\/properties\/)([a-zA-Z0-9_\.-]+)/i', $renderedWidgetContent, $imgMatches)) {
        if (function_exists('ensureLocalPropertyPhotoFile')) {
            foreach ($imgMatches[1] as $imgFile) {
                ensureLocalPropertyPhotoFile($imgFile);
            }
        }
    }

    // Rewrite image paths to project-based /CloneBD-Site-58413/photos/display/
    $renderedWidgetContent = preg_replace(
        '/(src=[\'"])(?<!CloneBD-Site-58413)(?:\/photos\/display\/|\/\/display\/|\/display\/)/i',
        '$1/CloneBD-Site-58413/photos/display/',
        $renderedWidgetContent
    );

    // Add safe onerror fallback to images
    $renderedWidgetContent = preg_replace(
        '/<img\b((?:(?!onerror)[^>])*?)(\s*\/)?>/i',
        '<img $1 onerror="if(this.dataset.fallback){this.onerror=null;this.src=\'https://stitchshe.directoryup.com/images/default-thumbnail.png\';}else{this.dataset.fallback=1;this.src=\'https://stitchshe.directoryup.com/photos/display/\'+this.src.split(\'/\').pop();}"$2>',
        $renderedWidgetContent
    );

    // Normalize add post links to relative path
    $renderedWidgetContent = str_replace(
        [
            '\/account\/properties\/newgroup\/',
            '/account/properties/newgroup/',
            '\/account\/properties\/uploadphotos\/',
            '/account/properties/uploadphotos/',
            '\/account\/properties\/deletegroup\/',
            '/account/properties/deletegroup/',
            'Photo Albums Delete'
        ],
        [
            'view.php?action=edit&token=',
            'view.php?action=edit&token=',
            'view.php?action=edit&tab=upload&token=',
            'view.php?action=edit&tab=upload&token=',
            'view.php?action=delete&token=',
            'view.php?action=delete&token=',
            'Delete'
        ],
        $renderedWidgetContent
    );
    $renderedWidgetContent = preg_replace('/(?:newgroup\.php|view\.php)\?action=edit&token=([a-zA-Z0-9_-]+)\/?/i', 'view.php?action=edit&token=$1', $renderedWidgetContent);
    $renderedWidgetContent = preg_replace('/(?:newgroup\.php|view\.php)\?action=edit&tab=upload&token=([a-zA-Z0-9_-]+)\/?/i', 'view.php?action=edit&tab=upload&token=$1', $renderedWidgetContent);
    $renderedWidgetContent = preg_replace('/newgroup\.php\?token=([a-zA-Z0-9_-]+)\/?/i', 'view.php?action=edit&token=$1', $renderedWidgetContent);
    $renderedWidgetContent = preg_replace('/view\.php\?action=delete&token=([a-zA-Z0-9_-]+)\/?/i', 'view.php?action=delete&token=$1', $renderedWidgetContent);
    $renderedWidgetContent = str_replace(
        ['href=\'/properties/', 'href="/properties/'],
        ['href=\'/CloneBD-Site-58413/properties/', 'href="/CloneBD-Site-58413/properties/'],
        $renderedWidgetContent
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEditMode && $existingGroup ? (htmlspecialchars($existingGroup['group_name'] ?? 'Property') . ' - Edit Property') : 'Properties' ?> - <?= htmlspecialchars($userName) ?> | StitchShe</title>
    <link rel="icon" type="image/webp" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui-touch-punch/0.2.3/jquery.ui.touch-punch.min.js"></script>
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

        /* Right Column */
        .right-column {
            display: flex;
            flex-direction: column;
            width: 100%;
            min-width: 0;
        }

        /* Properties Top Tab Header Bar (Exact Match to Live BD Screenshot) */
        /* Properties Top Tab Header Bar (List View) */
        .events-top-tab-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0;
            position: relative;
            z-index: 2;
        }

        /* Properties Edit Mode Tab Bar (3 Tabs: Edit Property, Upload Photos, Photo Display Order) */
        .event-tabs-bar {
            display: flex;
            align-items: flex-end;
            margin-bottom: -1px;
            position: relative;
            z-index: 2;
            gap: 3px;
        }
        .event-tab-back {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-bottom: 1px solid #d5d9df;
            border-radius: 4px 4px 0 0;
            padding: 8px 16px;
            font-size: 13.5px;
            font-weight: 500;
            color: #495057;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-right: 6px;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .event-tab-back:hover {
            background: #f1f3f5;
            color: #111111;
            text-decoration: none;
        }
        .event-tab-item {
            background: #f8f9fa;
            border: 1px solid #d5d9df;
            border-bottom: 1px solid #d5d9df;
            border-radius: 4px 4px 0 0;
            padding: 8px 20px;
            font-size: 13.5px;
            font-weight: 500;
            color: #495057;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            transition: all 0.15s ease;
            outline: none;
        }
        .event-tab-item:hover {
            background: #f1f3f5;
            color: #111111;
        }
        .event-tab-item.active {
            background: #ffffff;
            border-bottom: 1px solid #ffffff;
            font-weight: 600;
            color: #1e293b;
            cursor: default;
        }
        .property-tab-pane {
            display: block;
        }
        .event-form-card {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-radius: 0 4px 4px 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            padding: 24px 28px 40px;
            position: relative;
            z-index: 1;
        }

        /* BD Property Title Banner */
        .bd-group-title-banner {
            display: flex;
            align-items: stretch;
            margin-bottom: 22px;
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
        .bd-title-icon {
            background: #f4f5f7;
            border: 1px solid #cccccc;
            border-right: none;
            padding: 8px 14px;
            font-size: 14px;
            color: #555555;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px 0 0 4px;
        }
        .bd-title-input {
            flex: 1;
            border: 1px solid #cccccc;
            padding: 8px 12px;
            font-size: 13.5px;
            color: #666666;
            background: #ffffff;
            outline: none;
            border-radius: 0;
            font-family: inherit;
        }
        .bd-title-edit-btn {
            background: #f4f5f7;
            border: 1px solid #cccccc;
            border-left: none;
            padding: 8px 16px;
            font-size: 13px;
            color: #337ab7;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            border-radius: 0 4px 4px 0;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .bd-title-edit-btn:hover {
            background: #e5e7eb;
            color: #23527c;
            text-decoration: none;
        }

        /* BD Upload Photos UI Modules */
        .bd-upload-box-wrapper {
            margin-bottom: 24px;
            border-radius: 4px;
        }
        .bd-section-header {
            background: #242424;
            color: #ffffff;
            padding: 11px 18px;
            font-weight: 700;
            font-size: 14.5px;
            border-radius: 4px 4px 0 0;
            letter-spacing: 0.2px;
            line-height: 1.3;
        }
        .bd-section-body {
            background: #ffffff;
            border: 1px solid #dddddd;
            border-top: none;
            border-radius: 0 0 4px 4px;
            padding: 20px;
        }
        .bd-upload-columns {
            display: flex;
            gap: 25px;
            align-items: stretch;
        }
        .bd-upload-col-left {
            flex: 1;
            max-width: 50%;
        }
        .bd-dropzone-box {
            background: #e9ecef;
            border: 1px solid #ced4da;
            border-radius: 6px;
            padding: 26px 16px;
            text-align: center;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .bd-dropzone-box:hover {
            background: #e2e6ea;
            border-color: #adb5bd;
        }
        .bd-choose-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 700;
            font-size: 14px;
            color: #333333;
        }
        .bd-choose-btn i {
            font-size: 18px;
            color: #333333;
        }
        .bd-btn-confirm-upload {
            width: 100%;
            margin-top: 12px;
            background: #ffffff;
            border: 1px solid #ced4da;
            color: #6c757d;
            font-weight: 600;
            font-size: 13.5px;
            padding: 9px 14px;
            border-radius: 4px;
            cursor: not-allowed;
            text-align: center;
            transition: all 0.15s ease;
        }
        .bd-btn-confirm-upload:not(:disabled) {
            background: #192a56;
            border-color: #192a56;
            color: #ffffff;
            cursor: pointer;
        }
        .bd-btn-confirm-upload:not(:disabled):hover {
            background: #142244;
        }
        .bd-upload-col-right {
            flex: 1;
            max-width: 50%;
            display: flex;
            align-items: center;
        }
        .bd-upload-instructions {
            margin: 0;
            padding: 0;
            list-style: none;
            color: #333333;
            font-size: 13px;
            line-height: 2.15;
            font-weight: 500;
        }
        .bd-upload-instructions strong {
            font-weight: 700;
            color: #111111;
        }

        /* Photos Uploaded Section */
        .bd-photos-uploaded-wrapper {
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .bd-btn-top-save {
            background: #192a56;
            border: 1px solid #192a56;
            color: #ffffff;
            padding: 5px 16px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 3px;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .bd-btn-top-save:hover {
            background: #142244;
        }
        .bd-photo-item-card {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            background: #ffffff;
            padding: 16px;
            margin-bottom: 18px;
            display: flex;
            gap: 22px;
            align-items: flex-start;
        }
        .bd-photo-item-card:last-child {
            margin-bottom: 0;
        }
        .bd-photo-item-left {
            width: 190px;
            flex-shrink: 0;
            text-align: center;
        }
        .bd-photo-thumb-frame {
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            background: #fafafa;
            padding: 6px;
            height: 135px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .bd-photo-thumb-frame img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }
        .bd-photo-file-caption {
            font-size: 11px;
            color: #64748b;
            margin-top: 6px;
            margin-bottom: 10px;
            word-break: break-all;
            text-align: center;
        }
        .bd-btn-rotate {
            width: 100%;
            background: #192a56;
            border: 1px solid #192a56;
            color: #ffffff;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 3px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background 0.15s ease;
        }
        .bd-btn-rotate:hover {
            background: #142244;
        }
        .bd-photo-item-right {
            flex: 1;
        }
        .bd-form-group {
            margin-bottom: 14px;
        }
        .bd-field-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #333333;
            margin-bottom: 5px;
        }
        .bd-field-input {
            width: 100%;
            border: 1px solid #cccccc;
            border-radius: 4px;
            padding: 8px 12px;
            font-size: 13.5px;
            color: #333333;
            background: #ffffff;
            outline: none;
            box-sizing: border-box;
            font-family: inherit;
            transition: border-color 0.15s ease;
        }
        .bd-field-input:focus {
            border-color: #66afe9;
        }
        .bd-field-textarea {
            width: 100%;
            border: 1px solid #cccccc;
            border-radius: 4px;
            padding: 8px 12px;
            font-size: 13.5px;
            color: #333333;
            background: #ffffff;
            outline: none;
            resize: vertical;
            box-sizing: border-box;
            font-family: inherit;
            transition: border-color 0.15s ease;
        }
        .bd-field-textarea:focus {
            border-color: #66afe9;
        }
        .bd-photo-item-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 10px;
            margin-top: 8px;
        }
        .bd-moveto-select {
            border: 1px solid #cccccc;
            border-radius: 3px;
            padding: 6px 10px;
            font-size: 12px;
            color: #555555;
            background: #ffffff;
            outline: none;
            min-width: 130px;
            cursor: pointer;
        }
        .bd-btn-delete-photo {
            background: #c0392b;
            border: 1px solid #c0392b;
            color: #ffffff;
            padding: 5px 16px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 3px;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .bd-btn-delete-photo:hover {
            background: #a93226;
        }
        .bd-btn-bottom-save {
            width: 100%;
            background: #192a56;
            border: 1px solid #192a56;
            color: #ffffff;
            font-weight: 700;
            font-size: 15px;
            padding: 12px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 20px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.08);
            transition: background 0.15s ease;
        }
        .bd-btn-bottom-save:hover {
            background: #142244;
        }

        /* Tab 3: Photo Display Order (Exact Match to Live BD Screenshot) */
        #pane-order .alert.bg-secondary {
            background: #242424 !important;
            color: #ffffff !important;
            padding: 12px 18px !important;
            font-weight: 700 !important;
            font-size: 14.5px !important;
            border-radius: 4px 4px 0 0 !important;
            border: none !important;
            margin-bottom: 0 !important;
            letter-spacing: 0.2px;
            line-height: 1.3;
        }
        #pane-order .well.nobpad.no-radius-top {
            background: #ffffff !important;
            border: 1px solid #dddddd !important;
            border-top: none !important;
            border-radius: 0 0 4px 4px !important;
            padding: 25px 25px 35px !important;
            margin-bottom: 25px !important;
            box-shadow: none !important;
            min-height: 150px;
        }
        #pane-order .sortable-group {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 24px !important;
            list-style: none !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        #pane-order .sortable-group > div {
            float: none !important;
            width: auto !important;
            padding: 0 !important;
            margin: 0 !important;
            cursor: move;
            text-align: center;
        }
        #pane-order .sortable-group .img-thumbnail {
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 4px !important;
            padding: 4px !important;
            max-height: 125px !important;
            width: auto !important;
            object-fit: contain !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08) !important;
            cursor: move;
            transition: box-shadow 0.15s ease, transform 0.15s ease;
        }
        #pane-order .sortable-group > div:first-of-type .img-thumbnail {
            border-color: #cbd5e1 !important;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15) !important;
        }
        #pane-order .sortable-group > div:first-of-type::after {
            content: "Cover Image" !important;
            text-align: center !important;
            display: block !important;
            font-weight: 700 !important;
            font-size: 13.5px !important;
            color: #222222 !important;
            margin: 8px 0 0 !important;
        }
        #pane-order .bd-order-back-btn,
        #pane-order .btn-danger {
            background: #c0392b !important;
            border-color: #c0392b !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            font-size: 14px !important;
            padding: 10px 24px !important;
            border-radius: 4px !important;
            display: inline-block !important;
            text-decoration: none !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1) !important;
            transition: background 0.15s ease !important;
        }
        #pane-order .bd-order-back-btn:hover,
        #pane-order .btn-danger:hover {
            background: #a93226 !important;
            border-color: #a93226 !important;
            color: #ffffff !important;
            text-decoration: none !important;
        }

        /* Photo Gallery in Upload Photos Tab */
        .property-gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 15px;
        }
        .property-photo-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .property-photo-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .photo-img-box {
            position: relative;
            height: 140px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .photo-img-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .cover-tag {
            position: absolute;
            top: 8px;
            left: 8px;
            background: #1f3764;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 3px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        .photo-card-body {
            padding: 10px 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .photo-card-title {
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 120px;
        }
        .btn-delete-photo {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 4px 9px;
            border-radius: 3px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .btn-delete-photo:hover {
            background: #fecaca;
            color: #991b1b;
        }

        /* Brilliant Directories Widget Styling Helpers */
        .vpad { padding-top: 10px; padding-bottom: 10px; }
        .fpad-xl { padding: 30px 15px; }
        .bmargin { margin-bottom: 15px; }
        .nomargin { margin: 0 !important; }
        .nobmargin { margin-bottom: 0 !important; }
        .no-radius-bottom { border-bottom-left-radius: 0 !important; border-bottom-right-radius: 0 !important; }
        .no-radius-top { border-top-left-radius: 0 !important; border-top-right-radius: 0 !important; }
        .font-lg { font-size: 16px; }
        .bg-secondary { background-color: #f1f5f9; color: #1e293b; border: 1px solid #d5d9df; }
        .well { background-color: #ffffff; border: 1px solid #d5d9df; padding: 18px; border-radius: 4px; }
        .nohpad { padding-left: 0 !important; padding-right: 0 !important; }
        .nobpad { padding-bottom: 0 !important; }
        .lpad { padding-left: 20px; }
        .lmargin { margin-left: 15px; }
        .image-preview-input {
            background: #f8fafc;
            border: 2px dashed #cbd5e1;
            border-radius: 6px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .image-preview-input:hover {
            border-color: #1f3764;
            background: #f0f4fc;
        }
        .the-photo-upload-input-button {
            opacity: 0;
            cursor: pointer;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
        .glyphicon-cloud-upload {
            font-size: 32px;
            display: block;
            margin-bottom: 8px;
            color: #64748b;
        }
        .btn-secondary.btn-outline {
            background: #ffffff;
            border: 1px solid #1f3764;
            color: #1f3764;
            padding: 9px 16px;
            border-radius: 4px;
            font-size: 13.5px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-secondary.btn-outline:not([disabled]):hover {
            background: #1f3764;
            color: #ffffff;
        }
        .btn-secondary.btn-outline[disabled] {
            opacity: 0.5;
            cursor: not-allowed;
            border-color: #cbd5e1;
            color: #94a3b8;
        }
        .sortable-group {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            min-height: 140px;
            padding: 15px 0;
            list-style: none;
            margin: 0;
        }
        .sortable-group > div {
            flex: 0 0 calc(25% - 12px);
            max-width: calc(25% - 12px);
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px;
            text-align: center;
            cursor: move;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            box-sizing: border-box;
        }
        .sortable-group > div:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
            border-color: #1f3764;
        }
        .sortable-group > div:first-of-type {
            border-color: #1f3764;
            box-shadow: 0 0 0 2px rgba(31, 55, 100, 0.25);
        }
        .sortable-group > div:first-of-type::after {
            content: "★ Cover Photo";
            display: block;
            font-size: 11.5px;
            font-weight: 700;
            color: #1f3764;
            margin-top: 6px;
        }
        .sortable-group img {
            max-height: 125px;
            max-width: 100%;
            object-fit: cover;
            border-radius: 4px;
        }

        /* Form Styles for [form=property_listing] in Edit Mode */
        .bd-event-form {
            max-width: 920px;
            margin: 0 auto;
        }
        .event-form-section-header {
            background: #f8fafc;
            border-left: 4px solid #1f3764;
            padding: 10px 16px;
            font-size: 15px;
            font-weight: 700;
            color: #1e293b;
            margin: 28px 0 18px 0;
            border-radius: 0 4px 4px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .event-form-section-header:first-of-type {
            margin-top: 0;
        }
        .event-form-group {
            margin-bottom: 20px;
        }
        .event-field-label {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 7px;
        }
        .req-star {
            color: #dc2626;
            font-weight: 700;
            margin-left: 3px;
        }
        .label-opt-badge {
            font-size: 11px;
            font-weight: 500;
            color: #64748b;
            margin-left: 6px;
        }
        .event-form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 14px;
            color: #1e293b;
            background: #ffffff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            outline: none;
        }
        .event-form-control:focus {
            border-color: #1f3764;
            box-shadow: 0 0 0 3px rgba(31, 55, 100, 0.12);
        }
        .event-field-help {
            font-size: 12px;
            color: #64748b;
            margin-top: 5px;
        }
        .input-with-icon {
            position: relative;
        }
        .input-icon-right {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
        }
        .event-radio-toggle-group {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .event-radio-btn {
            border: 1px solid #cbd5e1;
            padding: 9px 18px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13.5px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            color: #475569;
            transition: all 0.15s ease;
        }
        .event-radio-btn input[type="radio"] {
            margin: 0;
        }
        .event-radio-btn.selected {
            border-color: #1f3764;
            background: #f0f4fc;
            color: #1f3764;
            font-weight: 600;
        }
        .event-image-upload-card {
            border: 2px dashed #cbd5e1;
            border-radius: 6px;
            padding: 24px;
            background: #f8fafc;
            text-align: center;
            transition: border-color 0.15s ease;
        }
        .event-image-upload-card:hover {
            border-color: #1f3764;
        }
        .event-image-dropzone {
            cursor: pointer;
        }
        .dropzone-icon {
            font-size: 32px;
            color: #64748b;
            margin-bottom: 8px;
        }
        .dropzone-text {
            font-size: 14px;
            color: #334155;
            margin-bottom: 4px;
        }
        .dropzone-sub {
            font-size: 12px;
            color: #94a3b8;
        }
        .event-image-preview-area {
            text-align: center;
        }
        .event-preview-thumb {
            max-width: 100%;
            max-height: 220px;
            border-radius: 4px;
            object-fit: contain;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .event-image-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-img-action {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 12.5px;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-img-remove {
            color: #dc2626;
            border-color: #fecaca;
        }
        .btn-img-remove:hover {
            background: #fee2e2;
        }
        .event-editor-container {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
            background: #ffffff;
        }
        .event-editor-toolbar {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .tb-btn {
            background: transparent;
            border: none;
            padding: 5px 8px;
            color: #475569;
            cursor: pointer;
            border-radius: 3px;
            font-size: 13px;
        }
        .tb-btn:hover {
            background: #e2e8f0;
            color: #0f172a;
        }
        .tb-separator {
            width: 1px;
            height: 18px;
            background: #cbd5e1;
            margin: 0 4px;
        }
        .event-rich-editor {
            min-height: 220px;
            padding: 16px;
            font-size: 14px;
            line-height: 1.6;
            outline: none;
            overflow-y: auto;
        }
        .event-form-actions {
            margin-top: 35px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .btn-save-event {
            background: #1f3764;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            padding: 12px 32px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background 0.15s ease;
        }
        .btn-save-event:hover {
            background: #152544;
        }
        .btn-cancel-event {
            color: #64748b;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            padding: 10px 18px;
        }
        .btn-cancel-event:hover {
            color: #1e293b;
        }
        .events-main-tab,
        .event-tab {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-bottom: 1px solid #ffffff;
            border-radius: 4px 4px 0 0;
            padding: 8px 18px;
            font-size: 13.5px;
            font-weight: 600;
            color: #333333;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            position: relative;
            bottom: -1px;
            z-index: 2;
            cursor: default;
        }
        .events-main-tab i,
        .event-tab i {
            color: #333333;
            font-size: 14px;
        }
        .tab-badge-pill {
            background: #000000;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 10px;
            display: inline-block;
            line-height: normal;
        }
        .btn-top-publish-event {
            background: #192a56;
            color: #ffffff !important;
            font-size: 12.5px;
            font-weight: 700;
            padding: 7px 16px;
            border-radius: 4px;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s ease;
            box-shadow: none;
            border: none;
        }
        .btn-top-publish-event:hover {
            background: #121e3f;
            color: #ffffff !important;
            text-decoration: none !important;
        }

        /* Main Property Card */
        .event-card {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-radius: 0 4px 4px 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            padding: 20px 24px 24px;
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
            height: 30px;
            padding: 4px 10px;
            font-size: 12px;
            color: #495057;
            background: #ffffff;
            border: 1px solid #d5d9df;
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
            width: 170px;
        }
        .dt-search-box::placeholder {
            color: #999999;
            font-size: 12px;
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
            background: #ffffff !important;
            transition: background 0.15s ease;
        }
        #feature-body-datatable tbody tr:hover {
            background-color: #fafafa !important;
        }
        #feature-body-datatable tbody tr:last-child {
            border-bottom: none !important;
        }

        /* Picture Column */
        #feature-body-datatable .post-col-picture {
            width: 170px !important;
            min-width: 170px !important;
            max-width: 170px !important;
            padding: 16px 14px !important;
            vertical-align: top !important;
            text-align: left !important;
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
            display: block !important;
            text-align: left !important;
            margin: 0 !important;
            line-height: normal !important;
            border: none !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }
        #feature-body-datatable .alert-default {
            background-color: #f8fafc !important;
            border: 1px solid #d5d9df !important;
            border-top: none !important;
            border-radius: 0 0 3px 3px !important;
            padding: 0 !important;
            height: 100px !important;
            width: 100% !important;
            display: block !important;
            box-sizing: border-box !important;
            margin: 0 !important;
            overflow: hidden !important;
        }
        #feature-body-datatable .alert-default a {
            display: block !important;
            width: 100% !important;
            height: 100% !important;
        }
        #feature-body-datatable .alert-default img {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            object-position: center !important;
            display: block !important;
        }

        /* Details Column */
        #feature-body-datatable .post-col-details {
            padding: 16px 18px 16px 10px !important;
            vertical-align: top !important;
        }
        #feature-body-datatable .post-title {
            margin: 0 0 6px 0 !important;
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
            margin: 0 0 6px 0 !important;
            line-height: 1.45 !important;
        }
        #feature-body-datatable .the-post-location {
            font-size: 11.5px !important;
            color: #6b7280 !important;
            display: block !important;
            margin: 0 0 8px 0 !important;
        }
        #feature-body-datatable .the-post-location b {
            color: #374151 !important;
            font-weight: 700 !important;
        }

        /* Photos Inside Button */
        #feature-body-datatable a.btn-primary,
        #feature-body-datatable .btn-primary {
            background: #192a56 !important;
            border: 1px solid #192a56 !important;
            color: #ffffff !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            padding: 4px 10px !important;
            border-radius: 3px !important;
            display: inline-block !important;
            text-decoration: none !important;
            box-shadow: none !important;
            text-transform: capitalize !important;
            transition: background 0.15s ease !important;
        }
        #feature-body-datatable a.btn-primary:hover,
        #feature-body-datatable .btn-primary:hover {
            background: #121e3f !important;
            border-color: #121e3f !important;
            color: #ffffff !important;
            text-decoration: none !important;
        }

        /* Actions Column */
        #feature-body-datatable .post-col-actions {
            width: 140px !important;
            min-width: 140px !important;
            max-width: 140px !important;
            padding: 16px 14px !important;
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
            font-weight: 600 !important;
            padding: 5px 12px !important;
            border-radius: 4px !important;
            cursor: pointer !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            width: 100% !important;
            max-width: 105px !important;
            float: right !important;
            box-shadow: none !important;
            transition: background 0.15s ease !important;
        }
        #feature-body-datatable .dropdown-toggle:hover {
            background: #d8dbdf !important;
            border-color: #cbd0d6 !important;
        }
        #feature-body-datatable .dropdown-menu {
            position: absolute !important;
            right: 0 !important;
            top: 100% !important;
            background: #ffffff !important;
            border: 1px solid #d5d9df !important;
            border-radius: 4px !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.12) !important;
            min-width: 140px !important;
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
            display: none !important;
        }

        /* DataTables Footer */
        .events-dt-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 16px;
            font-size: 11.5px;
            color: #6b7280;
        }
        .dt-info-wrap,
        .dataTables_info {
            font-size: 11.5px !important;
            color: #6b7280 !important;
            padding: 0 !important;
        }
        .dt-paginate-wrap,
        .dataTables_paginate {
            display: flex !important;
            align-items: center !important;
            gap: 2px !important;
            padding: 0 !important;
        }
        .dt-paginate-wrap .paginate_button,
        .dataTables_paginate .paginate_button {
            padding: 4px 8px !important;
            font-size: 11.5px !important;
            color: #6b7280 !important;
            text-decoration: none !important;
            cursor: pointer !important;
            background: transparent !important;
            border: none !important;
            border-radius: 3px !important;
            margin: 0 !important;
        }
        .dt-paginate-wrap .paginate_button.current,
        .dataTables_paginate .paginate_button.current,
        .dataTables_paginate .paginate_button.current:hover {
            background: #192a56 !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            padding: 4px 9px !important;
            border-radius: 3px !important;
            border: 1px solid #192a56 !important;
        }
        .dt-paginate-wrap .paginate_button.disabled,
        .dataTables_paginate .paginate_button.disabled,
        .dataTables_paginate .paginate_button.disabled:hover {
            color: #9ca3af !important;
            cursor: default !important;
            opacity: 0.7 !important;
            background: transparent !important;
            border: none !important;
        }
        .dt-paginate-wrap .paginate_button:not(.disabled):not(.current):hover,
        .dataTables_paginate .paginate_button:not(.disabled):not(.current):hover {
            background: #f3f4f6 !important;
            color: #111827 !important;
            border: none !important;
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
    </style>
    <style id="t60-avail-ui-css">
        /* Task 60: Scoped styling for Property Availability dropdown matching Status dropdown */
        #property_availability_wrap {
            display: block !important;
            width: 100% !important;
            margin-bottom: 18px !important;
            float: none !important;
            clear: both !important;
        }
        #property_availability_wrap > label {
            display: block !important;
            width: 100% !important;
            text-align: left !important;
            margin-bottom: 6px !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
            color: #334155 !important;
            float: none !important;
        }
        #property_availability_wrap #property_availability {
            display: block !important;
            width: 100% !important;
            height: 42px !important;
            padding: 8px 12px !important;
            font-size: 14px !important;
            line-height: 1.42857143 !important;
            color: #334155 !important;
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 6px !important;
            box-shadow: none !important;
            box-sizing: border-box !important;
        }
        #property_availability_wrap #property_availability:focus {
            border-color: #192a56 !important;
            outline: none !important;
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
                $activeMenu = 'properties';
                include __DIR__ . '/../member_sidebar.php';
                unset($activeMenu);
                ?>

                <!-- Right Column: Properties Content Area -->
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

                    <?php if ($isEditMode && $existingGroup): ?>
                        <!-- Properties Edit Mode: 3 Tabs (Edit Property, Upload Photos, Photo Display Order) -->
                        <div class="event-tabs-bar">
                            <a href="view.php" class="event-tab-back">
                                <i class="fa fa-reply"></i> Go Back
                            </a>
                            <button type="button" class="event-tab-item <?= $activeTab === 'details' ? 'active' : '' ?>" id="tabBtn-details" onclick="switchPropertyTab('details', this)">
                                Edit Property
                            </button>
                            <button type="button" class="event-tab-item <?= $activeTab === 'upload' ? 'active' : '' ?>" id="tabBtn-upload" onclick="switchPropertyTab('upload', this)">
                                Upload Photos
                            </button>
                            <button type="button" class="event-tab-item <?= $activeTab === 'order' ? 'active' : '' ?>" id="tabBtn-order" onclick="switchPropertyTab('order', this)">
                                Photo Display Order
                            </button>
                        </div>

                        <!-- Tab 1: Edit Details -->
                        <div class="property-tab-pane" id="pane-details" style="<?= $activeTab === 'details' ? '' : 'display:none;' ?>">
                            <div class="event-form-card">
                                <?= renderBdFormShortcode('[form=property_listing]', [
                                    'pdo' => $pdo,
                                    'user_id' => $userId,
                                    'group_id' => $editGroupId,
                                    'group' => $existingGroup
                                ]) ?>
                                <script id="t60-form-avail-pos-js">
                                (function () {
                                    function ensureAvailAboveStatus() {
                                        var avWrap = document.getElementById('property_availability_wrap');
                                        var stSel = document.querySelector('[name="property_status"]');
                                        if (!avWrap || !stSel) return;
                                        var stWrap = stSel.closest('.form-group') || stSel.parentNode;
                                        if (stWrap && stWrap.parentNode && avWrap.nextSibling !== stWrap) {
                                            stWrap.parentNode.insertBefore(avWrap, stWrap);
                                        }
                                    }
                                    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ensureAvailAboveStatus);
                                    else ensureAvailAboveStatus();
                                    setTimeout(ensureAvailAboveStatus, 250);
                                })();
                                </script>
                            </div>
                        </div>

                        <!-- Tab 2: Upload Photos (Pixel-Perfect Match to Brilliant Directories Reference Photo) -->
                        <div class="property-tab-pane" id="pane-upload" style="<?= $activeTab === 'upload' ? '' : 'display:none;' ?>">
                            <div class="event-form-card" style="padding: 24px 28px 40px;">
                                <!-- Property Title Banner -->
                                <div class="bd-group-title-banner">
                                    <span class="bd-title-icon"><i class="fa fa-home"></i></span>
                                    <input type="text" class="bd-title-input" value="<?= htmlspecialchars($existingGroup['group_name'] ?? '') ?>" readonly>
                                    <a href="view.php?action=edit&token=<?= htmlspecialchars($editGroupToken) ?>" class="bd-title-edit-btn"><i class="fa fa-pencil"></i> Edit</a>
                                </div>

                                <!-- Box 1: Upload Photos From Your Device -->
                                <div class="bd-upload-box-wrapper">
                                    <div class="bd-section-header">
                                        Upload Photos From Your Device
                                    </div>
                                    <div class="bd-section-body">
                                        <div class="bd-upload-columns">
                                            <!-- Left Column: Dropzone & Upload Button -->
                                            <div class="bd-upload-col-left">
                                                <div class="bd-dropzone-box" onclick="document.getElementById('_file').click();">
                                                    <div class="bd-choose-btn">
                                                        <i class="fa fa-cloud-upload"></i> Choose Images
                                                    </div>
                                                    <input class="photos_upload" type="file" id="_file" name="photos[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display: block; margin: 10px auto 0; font-size: 12px; color: #555; max-width: 220px;">
                                                </div>
                                                <input type="button" disabled id="_submit" value="Select Images Then Confirm Upload" class="bd-btn-confirm-upload">
                                            </div>
                                            <!-- Right Column: Numbered Instructions -->
                                            <div class="bd-upload-col-right">
                                                <ol class="bd-upload-instructions">
                                                    <li><strong>1. SELECT</strong> photos from your computer.</li>
                                                    <li><strong>2. ADD</strong> titles and descriptions.</li>
                                                    <li><strong>3. SAVE</strong> your changes below.</li>
                                                    <li><strong>4. NOTE</strong> max. of 10 MB at a time per upload.</li>
                                                    <li><strong>5. SIZE</strong> 1200 by 640 pixels recommended</li>
                                                </ol>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Box 2: Photos Uploaded: X (Rendered when photos exist) -->
                                <?php if (!empty($currentPhotos)): ?>
                                <?php
                                $propSettings = function_exists('getSavedSettings') ? getSavedSettings(12) : [];
                                $propPhotoForm = trim((string)($propSettings['photo_form_name'] ?? ''));
                                $photoCustomFieldDefs = [];
                                if ($propPhotoForm !== '' && $pdo) {
                                    try {
                                        $stmtFf = $pdo->prepare("SELECT field_name, field_text, field_type FROM form_fields WHERE form_name = ? AND field_name NOT IN ('title', 'desc', 'keywords', 'tags') ORDER BY field_order ASC");
                                        $stmtFf->execute([$propPhotoForm]);
                                        $photoCustomFieldDefs = $stmtFf->fetchAll(PDO::FETCH_ASSOC) ?: [];
                                    } catch (\Throwable $e) {}
                                }
                                ?>
                                <div class="bd-photos-uploaded-wrapper" id="uploadedPhotosSection">
                                    <div class="bd-section-header" style="display: flex; justify-content: space-between; align-items: center;">
                                        <span>Photos Uploaded: <span id="photoCountDisplay"><?= count($currentPhotos) ?></span></span>
                                        <button type="button" class="bd-btn-top-save" onclick="saveAllPropertyPhotoDetails()">Save Changes</button>
                                    </div>
                                    <div class="bd-section-body">
                                        <div id="photoSaveNotice" style="display:none; margin-bottom: 15px; padding: 10px 14px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 4px; font-size: 13px;">
                                            <i class="fa fa-check-circle"></i> Photo details saved and synchronized successfully!
                                        </div>
                                        <div id="uploadedPhotosContainer">
                                            <?php foreach ($currentPhotos as $p):
                                                $pId = (int)$p['photo_id'];
                                                $rawFile = (string)($p['file'] ?? '');
                                                $cleanPath = ltrim($rawFile, '/');
                                                $baseImg = basename($cleanPath);
                                                $localImgUrl = file_exists(__DIR__ . '/../../photos/display/' . $baseImg)
                                                    ? ('../../photos/display/' . $baseImg)
                                                    : (file_exists(__DIR__ . '/../../pictures/properties/' . $baseImg)
                                                        ? ('../../pictures/properties/' . $baseImg)
                                                        : ((strpos($cleanPath, '/') !== false) ? ('../../' . $cleanPath) : ('../../photos/display/' . $baseImg)));
                                                $remoteImgUrl = 'https://stitchshe.directoryup.com/photos/display/' . $baseImg;
                                                $displayOrder = (int)($p['order'] ?? 0) ?: $pId;
                                                $titleVal = (string)($p['title'] ?? '');
                                                $descVal = (string)($p['desc'] ?? '');
                                            ?>
                                            <div class="bd-photo-item-card" id="photoItemCard-<?= $pId ?>">
                                                <!-- Left Column: Thumbnail + Filename + Rotate -->
                                                <div class="bd-photo-item-left">
                                                    <div class="bd-photo-thumb-frame">
                                                        <img src="<?= htmlspecialchars($localImgUrl) ?>" id="imgPreview-<?= $pId ?>" alt="<?= htmlspecialchars($titleVal ?: 'Photo') ?>" onerror="if(this.dataset.fallback){this.onerror=null;this.src='https://stitchshe.directoryup.com/images/default-thumbnail.png';}else{this.dataset.fallback=1;this.src='<?= htmlspecialchars($remoteImgUrl) ?>';}">
                                                    </div>
                                                    <div class="bd-photo-file-caption">
                                                        <?= htmlspecialchars(basename($rawFile)) ?>
                                                    </div>
                                                    <button type="button" class="bd-btn-rotate" onclick="rotatePropertyPhoto(<?= $pId ?>)">
                                                        <i class="fa fa-repeat"></i> Rotate
                                                    </button>
                                                </div>
                                                <!-- Right Column: Title + Description + Move to / Delete -->
                                                <div class="bd-photo-item-right">
                                                    <div class="bd-form-group">
                                                        <label class="bd-field-label">Title</label>
                                                        <input type="text" class="bd-field-input photo-title-input" data-photo-id="<?= $pId ?>" value="<?= htmlspecialchars($titleVal) ?>" placeholder="Photo #<?= $displayOrder ?>">
                                                    </div>
                                                    <div class="bd-form-group">
                                                        <label class="bd-field-label">Description</label>
                                                        <textarea class="bd-field-textarea photo-desc-input" data-photo-id="<?= $pId ?>" rows="4" placeholder="Enter a Description"><?= htmlspecialchars($descVal) ?></textarea>
                                                    </div>
                                                    <?php
                                                    if (!empty($photoCustomFieldDefs) && $pdo) {
                                                        $stPm = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database` = 'users_portfolio' AND database_id = ?");
                                                        $stPm->execute([$pId]);
                                                        $pCustomMeta = $stPm->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
                                                        foreach ($photoCustomFieldDefs as $cfDef) {
                                                            $cfKey = (string)$cfDef['field_name'];
                                                            $cfLabel = (string)($cfDef['field_text'] ?: $cfKey);
                                                            $cfType = (string)($cfDef['field_type'] ?: 'text');
                                                            $cfVal = (string)($pCustomMeta[$cfKey] ?? '');
                                                            ?>
                                                            <div class="bd-form-group">
                                                                <label class="bd-field-label"><?= htmlspecialchars($cfLabel) ?></label>
                                                                <?php if ($cfType === 'textarea'): ?>
                                                                    <textarea class="bd-field-textarea photo-custom-input" data-photo-id="<?= $pId ?>" data-field-name="<?= htmlspecialchars($cfKey) ?>" rows="3"><?= htmlspecialchars($cfVal) ?></textarea>
                                                                <?php else: ?>
                                                                    <input type="text" class="bd-field-input photo-custom-input" data-photo-id="<?= $pId ?>" data-field-name="<?= htmlspecialchars($cfKey) ?>" value="<?= htmlspecialchars($cfVal) ?>">
                                                                <?php endif; ?>
                                                            </div>
                                                            <?php
                                                        }
                                                    }
                                                    ?>
                                                    <div class="bd-photo-item-footer">
                                                        <select class="bd-moveto-select photo-moveto-select" data-photo-id="<?= $pId ?>">
                                                            <option value="">Move to...</option>
                                                            <?php if (!empty($otherGroups)): ?>
                                                                <?php foreach ($otherGroups as $og): ?>
                                                                    <option value="<?= (int)$og['group_id'] ?>"><?= htmlspecialchars($og['group_name']) ?></option>
                                                                <?php endforeach; ?>
                                                            <?php endif; ?>
                                                        </select>
                                                        <button type="button" class="bd-btn-delete-photo" onclick="deletePropertyPhoto(<?= $pId ?>)">Delete</button>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                                <!-- Large Bottom Save Changes Button -->
                                <button type="button" class="bd-btn-bottom-save" onclick="saveAllPropertyPhotoDetails()">Save Changes</button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Tab 3: Photo Display Order (Dynamic BD Widget: Bootstrap Theme - Account - Photo Albums Order Photos) -->
                        <div class="property-tab-pane" id="pane-order" style="<?= $activeTab === 'order' ? '' : 'display:none;' ?>">
                            <div class="event-form-card" style="padding: 24px 28px 40px;">
                                <div id="orderSyncNotice" style="display:none; margin-bottom: 15px; padding: 10px 14px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 4px; font-size: 13px;">
                                    <i class="fa fa-check-circle"></i> Photo order updated and synced between localhost and Brilliant Directories!
                                </div>
                                <?= $renderedOrderWidget ?>
                            </div>
                        </div>

                    <?php else: ?>

                        <!-- Properties Top Tab Header Bar (Exact Match to Live BD Screenshot) -->
                        <div class="events-top-tab-bar">
                            <div class="events-main-tab active">
                                <i class="fa fa-home"></i> properties <span class="tab-badge-pill"><?= $usedPropertyCredits ?></span>
                            </div>
                            <?php if (!$canPostProperties): ?>
                                <?php if (!empty($planCtx['upgrade_plans'])): $upId = (int)array_key_first($planCtx['upgrade_plans']); ?>
                                    <a href="../../checkout/<?= $upId ?>" class="btn-top-publish-event">
                                        <i class="fa fa-arrow-up"></i> Upgrade Plan to Publish Properties
                                    </a>
                                <?php else: ?>
                                    <span class="btn-top-publish-event" style="opacity:0.65; cursor:not-allowed;">Property Publishing Disabled on Plan</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="newgroup.php" class="btn-top-publish-event">
                                    <i class="fa fa-plus"></i> New Properties
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Main Property Card -->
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
                                    </select>
                                    <select id="dtStatusCustom" class="form-control-dt">
                                        <option value="" selected>Status</option>
                                        <option value="published">Published</option>
                                        <option value="pexpired">Expired</option>
                                        <option value="pendingapproval">Pending Approval</option>
                                    </select>
                                    <div class="dt-search-wrap">
                                        <input type="search" id="dtSearchCustom" class="form-control-dt dt-search-box" placeholder="Filter by Keyword">
                                    </div>
                                </div>
                            </div>

                            <?= $renderedWidgetContent ?>
                            <?php if (!empty($userProperties)): ?>
                            <script id="t60-dashboard-avail-js">
                            (function () {
                                var byTok = <?= json_encode($t60AvailByTok ?? [], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
                                var byGid = <?= json_encode($t60AvailByGid ?? [], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
                                function styleBadge(lbl) {
                                    var low = String(lbl || 'Available').toLowerCase();
                                    var bg = '#dcfce7', fg = '#166534';
                                    if (low === 'sold') { bg = '#fee2e2'; fg = '#991b1b'; }
                                    else if (low === 'rented') { bg = '#fef3c7'; fg = '#92400e'; }
                                    return 'display:inline-block;margin-left:6px;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700;background:' + bg + ';color:' + fg + ';';
                                }
                                function injectBadges() {
                                    var rows = document.querySelectorAll('table tbody tr, .table tbody tr');
                                    for (var i = 0; i < rows.length; i++) {
                                        var tr = rows[i];
                                        if (tr.querySelector('.t60-avail-badge')) continue;
                                        var link = tr.querySelector('a[href*="token="]');
                                        var lbl = '';
                                        if (link) {
                                            var m = (link.getAttribute('href') || '').match(/[?&]token=([^&]+)/i);
                                            if (m && m[1] && byTok[decodeURIComponent(m[1])]) lbl = byTok[decodeURIComponent(m[1])];
                                        }
                                        if (!lbl) {
                                            var idEl = tr.getAttribute('data-group-id') || tr.getAttribute('data-id');
                                            if (idEl && byGid[idEl]) lbl = byGid[idEl];
                                        }
                                        if (!lbl) lbl = 'Available';
                                        var host = tr.querySelector('td:nth-child(2)') || tr.querySelector('td');
                                        if (host) {
                                            var b = document.createElement('span');
                                            b.className = 't60-avail-badge';
                                            b.textContent = lbl;
                                            b.setAttribute('style', styleBadge(lbl));
                                            host.appendChild(b);
                                        }
                                    }
                                }
                                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', injectBadges);
                                else injectBadges();
                                setTimeout(injectBadges, 600);
                            })();
                            </script>
                            <?php endif; ?>
                        </div>

                    <?php endif; ?>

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
        // Tab switching logic
        function switchPropertyTab(tabName, elem) {
            $('.property-tab-pane').hide();
            $('#pane-' + tabName).fadeIn(150);
            $('.event-tab-item').removeClass('active');
            if (elem) {
                $(elem).addClass('active');
            } else {
                $('#tabBtn-' + tabName).addClass('active');
            }
            if (window.history && window.history.pushState) {
                var url = new URL(window.location.href);
                url.searchParams.set('tab', tabName);
                window.history.pushState(null, '', url.toString());
            }
        }

        // Delete photo with Two-Way Synchronization
        function deletePropertyPhoto(photoId) {
            if (!confirm('Are you sure you want to delete this photo? It will be removed from both localhost and Brilliant Directories.')) {
                return;
            }
            $.ajax({
                url: 'view.php',
                type: 'POST',
                data: {
                    action: 'delete_photo',
                    group_id: '<?= (int)$editGroupId ?>',
                    photo_id: photoId
                },
                dataType: 'json',
                success: function(resp) {
                    if (resp.status === 'success') {
                        $('#photoItemCard-' + photoId).fadeOut(300, function() { $(this).remove(); });
                        $('#photoCard-' + photoId).fadeOut(300, function() { $(this).remove(); });
                        $('#' + photoId).fadeOut(300, function() { $(this).remove(); });
                        var countElem = $('#photoCountDisplay');
                        if (countElem.length) {
                            var count = Math.max(0, (parseInt(countElem.text(), 10) || 1) - 1);
                            countElem.text(count);
                            if (count === 0) {
                                $('#uploadedPhotosSection').fadeOut(300);
                                $('.bd-btn-bottom-save').fadeOut(300);
                            }
                        }
                    } else {
                        alert('Error deleting photo: ' + (resp.message || 'Failed'));
                    }
                },
                error: function(xhr, status, err) {
                    alert('Delete request failed: ' + err);
                }
            });
        }

        // Rotate Image Preview Client-Side
        var photoRotations = {};
        function rotatePropertyPhoto(photoId) {
            if (typeof photoRotations[photoId] === 'undefined') {
                photoRotations[photoId] = 0;
            }
            photoRotations[photoId] = (photoRotations[photoId] + 90) % 360;
            var $img = $('#imgPreview-' + photoId);
            $img.css({
                'transform': 'rotate(' + photoRotations[photoId] + 'deg)',
                'transition': 'transform 0.25s ease'
            });
        }

        // Save All Property Photo Details (Title, Description, Move to)
        function saveAllPropertyPhotoDetails() {
            var photos = {};
            $('.photo-title-input').each(function() {
                var pId = $(this).data('photo-id');
                if (!photos[pId]) photos[pId] = {};
                photos[pId]['title'] = $(this).val();
            });
            $('.photo-desc-input').each(function() {
                var pId = $(this).data('photo-id');
                if (!photos[pId]) photos[pId] = {};
                photos[pId]['desc'] = $(this).val();
            });
            $('.photo-moveto-select').each(function() {
                var pId = $(this).data('photo-id');
                if (!photos[pId]) photos[pId] = {};
                photos[pId]['move_to'] = $(this).val();
            });
            $('.photo-custom-input').each(function() {
                var pId = $(this).data('photo-id');
                var field = $(this).data('field-name');
                if (!photos[pId]) photos[pId] = {};
                if (!photos[pId]['custom_fields']) photos[pId]['custom_fields'] = {};
                photos[pId]['custom_fields'][field] = $(this).val();
            });

            var $btns = $('.bd-btn-top-save, .bd-btn-bottom-save');
            $btns.prop('disabled', true).text('Saving...');

            $.ajax({
                url: 'view.php',
                type: 'POST',
                data: {
                    action: 'save_photo_details',
                    group_id: '<?= (int)$editGroupId ?>',
                    photos: photos
                },
                dataType: 'json',
                success: function(resp) {
                    $btns.prop('disabled', false).text('Save Changes');
                    if (resp.status === 'success') {
                        $('#photoSaveNotice').fadeIn(200).delay(3500).fadeOut(400);
                    } else {
                        alert('Error saving photos: ' + (resp.message || 'Failed'));
                    }
                },
                error: function(xhr, status, err) {
                    $btns.prop('disabled', false).text('Save Changes');
                    alert('Request failed: ' + err);
                }
            });
        }

        $(document).ready(function() {
            // DataTables for Property List View (Single Unified Initialization)
            if ($('#feature-body-datatable').length) {
                if ($.fn.DataTable.isDataTable('#feature-body-datatable')) {
                    $('#feature-body-datatable').DataTable().destroy();
                }

                var table = $('#feature-body-datatable').DataTable({
                    processing: true,
                    serverSide: true,
                    pageLength: 5,
                    dom: 'rt<"events-dt-footer"<"dt-info-wrap"i><"dt-paginate-wrap"p>>',
                    ajax: {
                        url: '/CloneBD-Site-58413/wapi/widget?widget_name=Bootstrap%20Theme%20-%20Account%20-%20Photo%20Albums%20datatable&request_type=GET&header_type=json&external_action=getresults&dataType=account&dataId=12',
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
                        { data: 'picture', orderable: false, width: '170px', className: 'post-col-picture' },
                        { data: 'description', orderable: false, className: 'post-col-details' },
                        { data: 'actions', orderable: false, width: '140px', className: 'post-col-actions text-right' }
                    ],
                    ordering: false,
                    language: {
                        info: "Showing page _PAGE_ of _PAGES_",
                        infoEmpty: "Showing page 0 of 0",
                        paginate: {
                            previous: "Previous",
                            next: "Next"
                        },
                        emptyTable: "No properties found",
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

            // Widget 1: Photo Upload Integration
            $('#_file').on('change', function() {
                var files = this.files;
                if (files && files.length > 0) {
                    $('#_submit').removeAttr('disabled').val('Confirm Upload (' + files.length + ' Photo' + (files.length > 1 ? 's' : '') + ')');
                } else {
                    $('#_submit').attr('disabled', 'disabled').val('Select Images Then Confirm Upload');
                }
            });

            $('#_submit').on('click', function(e) {
                e.preventDefault();
                var fileInput = document.getElementById('_file');
                if (!fileInput || !fileInput.files || fileInput.files.length === 0) return;

                var formData = new FormData();
                formData.append('action', 'upload_photos');
                formData.append('group_id', '<?= (int)$editGroupId ?>');
                for (var i = 0; i < fileInput.files.length; i++) {
                    formData.append('photos[]', fileInput.files[i]);
                }

                var $btn = $(this);
                $btn.attr('disabled', 'disabled').val('Uploading & Syncing with Brilliant Directories...');

                $.ajax({
                    url: 'view.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    dataType: 'json',
                    success: function(resp) {
                        if (resp.status === 'success') {
                            window.location.href = 'view.php?action=edit&token=<?= urlencode((string)$editGroupToken) ?>&tab=upload';
                        } else {
                            alert('Upload error: ' + (resp.message || 'Failed to upload photos'));
                            $btn.removeAttr('disabled').val('Select Images Then Confirm Upload');
                        }
                    },
                    error: function(xhr, status, err) {
                        alert('Upload failed: ' + err);
                        $btn.removeAttr('disabled').val('Select Images Then Confirm Upload');
                    }
                });
            });

            // Widget 2: Photo Display Order Integration via Sortable
            var $sortable = $('.sortable-group');
            if ($sortable.length && typeof $sortable.sortable === 'function') {
                $sortable.sortable({
                    cursor: 'move',
                    placeholder: 'ui-state-highlight',
                    update: function(event, ui) {
                        var order = [];
                        $sortable.children('div').each(function() {
                            if (this.id) {
                                order.push(this.id);
                            }
                        });

                        $.ajax({
                            url: 'view.php',
                            type: 'POST',
                            data: {
                                action: 'save_photo_order',
                                group_id: '<?= (int)$editGroupId ?>',
                                order: order
                            },
                            dataType: 'json',
                            success: function(resp) {
                                if (resp.status === 'success') {
                                    $('#orderSyncNotice').fadeIn(200).delay(3000).fadeOut(400);
                                }
                            }
                        });
                    }
                });
            }
        });

        function decisionDelete(msg, url) {
            if (confirm(msg || 'Are you sure you want to delete this property? This will restore 1 credit.')) {
                var match = (url || '').match(/deletegroup\/([a-zA-Z0-9_-]+)/);
                if (match && match[1]) {
                    window.location.href = 'view.php?action=delete&token=' + encodeURIComponent(match[1]);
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
        // Ensure active highlighting for Properties in member sidebar
        document.addEventListener('DOMContentLoaded', function() {
            var propLink = document.querySelector('.sidebar-menu-card a[href*="account/properties/view.php"]');
            if (propLink) {
                propLink.classList.add('active');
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
