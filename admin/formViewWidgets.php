<?php
// admin/formViewWidgets.php - Brilliant Directories Widget Manager & Full-Page Widget Editor
// StitchShe Administration Console (#58413)
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../admin_auth.php';

$pdo = getDbConnection();
$current_page = 'formViewWidgets.php';

$method    = (string)($_GET['method'] ?? 'View');
$myId      = (int)($_GET['myid'] ?? $_GET['widget_id'] ?? 0);
$websiteId = (string)($_GET['website_id'] ?? (defined('BD_WEBSITE_ID') ? BD_WEBSITE_ID : '58413'));

// ============================================================================
// AJAX / API ACTIONS (Two-Way Sync, CRUD, Actions Dropdown Backend)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' || (isset($_GET['action']) && $_GET['action'] !== '')) {
    $action = (string)($_POST['action'] ?? $_GET['action'] ?? '');

    if (!empty($action)) {
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');

        if (!$pdo) {
            echo json_encode(['success' => false, 'message' => 'Database connection unavailable']);
            exit;
        }

        // --------------------------------------------------------------------
        // ACTION: SEARCH WIDGETS (For Search Widgets input in Editor)
        // --------------------------------------------------------------------
        if ($action === 'search_widgets') {
            $term = trim((string)($_POST['term'] ?? $_GET['term'] ?? ''));
            try {
                $st = $pdo->prepare("SELECT widget_id, widget_name FROM `data_widgets` WHERE widget_id > 0 AND (widget_name LIKE ? OR widget_id = ?) ORDER BY widget_name ASC LIMIT 15");
                $st->execute(["%{$term}%", is_numeric($term) ? (int)$term : -1]);
                $list = $st->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'results' => $list]);
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
        }

        // --------------------------------------------------------------------
        // ACTION 1: FETCH WIDGETS LIST (For Table Listing)
        // --------------------------------------------------------------------
        if ($action === 'fetch_widgets') {
            $search = trim((string)($_POST['search'] ?? ''));
            $statusFilter = trim((string)($_POST['status'] ?? 'all'));
            $sortCol = (string)($_POST['sort_col'] ?? 'revision_timestamp');
            $sortDir = strtoupper((string)($_POST['sort_dir'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

            $allowedCols = [
                'widget_id'          => 'widget_id',
                'widget_name'        => 'widget_name',
                'status'             => 'status',
                'date_updated'       => 'date_updated',
                'revision_timestamp' => 'revision_timestamp'
            ];
            $orderCol = $allowedCols[$sortCol] ?? 'revision_timestamp';

            $where = ["widget_id > 0"];
            $params = [];

            if ($search !== '') {
                $where[] = "(widget_name LIKE ? OR widget_id = ? OR short_code LIKE ?)";
                $params[] = "%{$search}%";
                $params[] = is_numeric($search) ? (int)$search : -1;
                $params[] = "%{$search}%";
            }

            if ($statusFilter !== '' && strtolower($statusFilter) !== 'all' && strtolower($statusFilter) !== 'any status') {
                $where[] = "status = ?";
                $params[] = ucfirst(strtolower($statusFilter));
            }

            $sql = "SELECT widget_id, widget_name, widget_type, status, date_updated, revision_timestamp, short_code 
                    FROM `data_widgets` 
                    WHERE " . implode(' AND ', $where) . " 
                    ORDER BY {$orderCol} {$sortDir}";

            try {
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $widgets = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $totalCount = (int)$pdo->query("SELECT COUNT(*) FROM `data_widgets` WHERE widget_id > 0")->fetchColumn();

                echo json_encode([
                    'success'        => true,
                    'widgets'        => $widgets,
                    'total_count'    => $totalCount,
                    'filtered_count' => count($widgets)
                ]);
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => 'Query error: ' . $e->getMessage()]);
            }
            exit;
        }

        // --------------------------------------------------------------------
        // ACTION 2: GET SINGLE WIDGET CODE
        // --------------------------------------------------------------------
        if ($action === 'get_widget') {
            $widgetId = (int)($_POST['widget_id'] ?? $_GET['widget_id'] ?? 0);
            try {
                $stmt = $pdo->prepare("SELECT widget_id, widget_name, widget_type, status, widget_data, widget_style, widget_javascript, short_code, date_updated, revision_timestamp FROM `data_widgets` WHERE widget_id = ? LIMIT 1");
                $stmt->execute([$widgetId]);
                $w = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($w) {
                    echo json_encode(['success' => true, 'widget' => $w]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Widget not found']);
                }
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
        }

        // --------------------------------------------------------------------
        // ACTION 3: SAVE WIDGET (Localhost -> BD Two-Way Sync)
        // --------------------------------------------------------------------
        if ($action === 'save_widget') {
            $widgetId = (int)($_POST['widget_id'] ?? 0);
            $widgetName = trim((string)($_POST['widget_name'] ?? ''));
            $widgetType = trim((string)($_POST['widget_type'] ?? 'Widget'));
            $widgetData = (string)($_POST['widget_data'] ?? '');
            $widgetStyle = (string)($_POST['widget_style'] ?? '');
            $widgetJs = (string)($_POST['widget_javascript'] ?? '');

            if ($widgetName === '') {
                echo json_encode(['success' => false, 'message' => 'Widget Name is required']);
                exit;
            }

            try {
                if ($widgetId > 0) {
                    // 1. Update in Local Database
                    $stmtUpd = $pdo->prepare("
                        UPDATE `data_widgets` SET
                            `widget_name` = :name,
                            `widget_type` = :type,
                            `widget_data` = :data,
                            `widget_style` = :style,
                            `widget_javascript` = :js,
                            `revision_timestamp` = NOW()
                        WHERE `widget_id` = :id
                    ");
                    $stmtUpd->execute([
                        ':name'  => $widgetName,
                        ':type'  => $widgetType ?: 'Widget',
                        ':data'  => $widgetData,
                        ':style' => $widgetStyle,
                        ':js'    => $widgetJs,
                        ':id'    => $widgetId
                    ]);

                    // 2. Synchronize with Brilliant Directories Live API
                    $apiResult = null;
                    if (!empty(BD_API_KEY)) {
                        $apiResult = callBdApi('/data_widgets/update', 'PUT', [
                            'widget_id'         => $widgetId,
                            'widget_name'       => $widgetName,
                            'widget_type'       => $widgetType ?: 'Widget',
                            'widget_data'       => $widgetData,
                            'widget_style'      => $widgetStyle,
                            'widget_javascript' => $widgetJs
                        ], 12);
                        @callBdApi('/cache/refresh', 'POST', ['scope' => 'all'], 5);
                    }

                    echo json_encode([
                        'success'     => true,
                        'message'     => 'Widget updated in Local Database and synchronized with Brilliant Directories!',
                        'widget_id'   => $widgetId,
                        'widget_name' => $widgetName,
                        'api_result'  => $apiResult
                    ]);
                } else {
                    // CREATE NEW WIDGET
                    $shortCode = 'data_widgets-' . md5(uniqid((string)mt_rand(), true)) . '.bd';

                    // 1. Create on Live BD API first to obtain authoritative widget_id
                    $liveId = null;
                    $apiResult = null;
                    if (!empty(BD_API_KEY)) {
                        $apiResult = callBdApi('/data_widgets/create', 'POST', [
                            'widget_name'       => $widgetName,
                            'widget_data'       => $widgetData,
                            'widget_style'      => $widgetStyle,
                            'widget_javascript' => $widgetJs,
                            'widget_type'       => $widgetType ?: 'Widget',
                            'widget_viewport'   => 'front'
                        ], 12);

                        if (!empty($apiResult['message']['widget_id'])) {
                            $liveId = (int)$apiResult['message']['widget_id'];
                        } elseif (!empty($apiResult['widget_id'])) {
                            $liveId = (int)$apiResult['widget_id'];
                        }
                    }

                    // 2. Insert into Local Database
                    if ($liveId && $liveId > 0) {
                        $stmtIns = $pdo->prepare("
                            INSERT INTO `data_widgets` (
                                `widget_id`, `widget_name`, `widget_type`, `status`, `widget_data`, `widget_style`,
                                `widget_javascript`, `short_code`, `date_updated`, `revision_timestamp`,
                                `bootstrap_enabled`, `ssl_enabled`, `mobile_enabled`, `widget_html_element`
                            ) VALUES (
                                :id, :name, :type, 'Enabled', :data, :style, :js, :short_code, NOW(), NOW(), 4, 1, 1, 'div'
                            )
                            ON DUPLICATE KEY UPDATE
                                `widget_name` = VALUES(`widget_name`),
                                `widget_type` = VALUES(`widget_type`),
                                `widget_data` = VALUES(`widget_data`),
                                `widget_style` = VALUES(`widget_style`),
                                `widget_javascript` = VALUES(`widget_javascript`),
                                `revision_timestamp` = NOW()
                        ");
                        $stmtIns->execute([
                            ':id'         => $liveId,
                            ':name'       => $widgetName,
                            ':type'       => $widgetType ?: 'Widget',
                            ':data'       => $widgetData,
                            ':style'      => $widgetStyle,
                            ':js'         => $widgetJs,
                            ':short_code' => $shortCode
                        ]);
                        $newId = $liveId;
                    } else {
                        $stmtIns = $pdo->prepare("
                            INSERT INTO `data_widgets` (
                                `widget_name`, `widget_type`, `status`, `widget_data`, `widget_style`,
                                `widget_javascript`, `short_code`, `date_updated`, `revision_timestamp`,
                                `bootstrap_enabled`, `ssl_enabled`, `mobile_enabled`, `widget_html_element`
                            ) VALUES (
                                :name, :type, 'Enabled', :data, :style, :js, :short_code, NOW(), NOW(), 4, 1, 1, 'div'
                            )
                        ");
                        $stmtIns->execute([
                            ':name'       => $widgetName,
                            ':type'       => $widgetType ?: 'Widget',
                            ':data'       => $widgetData,
                            ':style'      => $widgetStyle,
                            ':js'         => $widgetJs,
                            ':short_code' => $shortCode
                        ]);
                        $newId = (int)$pdo->lastInsertId();
                    }

                    if (!empty(BD_API_KEY)) {
                        @callBdApi('/cache/refresh', 'POST', ['scope' => 'all'], 5);
                    }

                    echo json_encode([
                        'success'     => true,
                        'message'     => 'New widget created in Local Database and synchronized with Brilliant Directories!',
                        'widget_id'   => $newId,
                        'widget_name' => $widgetName,
                        'api_result'  => $apiResult
                    ]);
                }
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => 'Save error: ' . $e->getMessage()]);
            }
            exit;
        }

        // --------------------------------------------------------------------
        // ACTION 4: CLONE WIDGET
        // --------------------------------------------------------------------
        if ($action === 'clone_widget') {
            $widgetId = (int)($_POST['widget_id'] ?? 0);
            if ($widgetId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid widget ID']);
                exit;
            }

            try {
                $stmt = $pdo->prepare("SELECT * FROM `data_widgets` WHERE widget_id = ? LIMIT 1");
                $stmt->execute([$widgetId]);
                $orig = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$orig) {
                    echo json_encode(['success' => false, 'message' => 'Source widget not found']);
                    exit;
                }

                $cloneName = $orig['widget_name'] . ' - Copy';
                $stChk = $pdo->prepare("SELECT COUNT(*) FROM `data_widgets` WHERE widget_name = ?");
                $stChk->execute([$cloneName]);
                if ((int)$stChk->fetchColumn() > 0) {
                    $cloneName = $orig['widget_name'] . ' - Copy ' . substr(uniqid(), -4);
                }

                $newShortCode = 'data_widgets-' . md5(uniqid((string)mt_rand(), true)) . '.bd';

                // 1. Sync to BD API
                $liveId = null;
                if (!empty(BD_API_KEY)) {
                    $createRes = callBdApi('/data_widgets/create', 'POST', [
                        'widget_name'       => $cloneName,
                        'widget_data'       => $orig['widget_data'],
                        'widget_style'      => $orig['widget_style'],
                        'widget_javascript' => $orig['widget_javascript'],
                        'widget_type'       => $orig['widget_type'] ?: 'Widget',
                        'widget_viewport'   => $orig['widget_viewport'] ?: 'front'
                    ], 12);

                    if (!empty($createRes['message']['widget_id'])) {
                        $liveId = (int)$createRes['message']['widget_id'];
                    } elseif (!empty($createRes['widget_id'])) {
                        $liveId = (int)$createRes['widget_id'];
                    }
                    @callBdApi('/cache/refresh', 'POST', ['scope' => 'all'], 5);
                }

                // 2. Insert into Local DB
                if ($liveId && $liveId > 0) {
                    $ins = $pdo->prepare("
                        INSERT INTO `data_widgets` (
                            `widget_id`, `widget_name`, `widget_type`, `status`, `widget_data`, `widget_style`,
                            `widget_javascript`, `widget_class`, `widget_viewport`, `date_updated`, `short_code`,
                            `bootstrap_enabled`, `ssl_enabled`, `mobile_enabled`, `revision_timestamp`,
                            `widget_html_element`, `widget_settings`, `widget_values`
                        ) VALUES (
                            :id, :name, :type, 'Enabled', :data, :style,
                            :js, :class, :viewport, NOW(), :short_code,
                            :boot, :ssl, :mob, NOW(),
                            :elem, :sett, :val
                        )
                    ");
                    $ins->execute([
                        ':id'         => $liveId,
                        ':name'       => $cloneName,
                        ':type'       => $orig['widget_type'] ?: 'Widget',
                        ':data'       => $orig['widget_data'],
                        ':style'      => $orig['widget_style'],
                        ':js'         => $orig['widget_javascript'],
                        ':class'      => $orig['widget_class'],
                        ':viewport'   => $orig['widget_viewport'],
                        ':short_code' => $newShortCode,
                        ':boot'       => (int)($orig['bootstrap_enabled'] ?: 4),
                        ':ssl'        => (int)($orig['ssl_enabled'] ?: 1),
                        ':mob'        => (int)($orig['mobile_enabled'] ?: 1),
                        ':elem'       => $orig['widget_html_element'] ?: 'div',
                        ':sett'       => $orig['widget_settings'] ?: '',
                        ':val'        => $orig['widget_values'] ?: ''
                    ]);
                    $newId = $liveId;
                } else {
                    $ins = $pdo->prepare("
                        INSERT INTO `data_widgets` (
                            `widget_name`, `widget_type`, `status`, `widget_data`, `widget_style`,
                            `widget_javascript`, `widget_class`, `widget_viewport`, `date_updated`, `short_code`,
                            `bootstrap_enabled`, `ssl_enabled`, `mobile_enabled`, `revision_timestamp`,
                            `widget_html_element`, `widget_settings`, `widget_values`
                        ) VALUES (
                            :name, :type, 'Enabled', :data, :style,
                            :js, :class, :viewport, NOW(), :short_code,
                            :boot, :ssl, :mob, NOW(),
                            :elem, :sett, :val
                        )
                    ");
                    $ins->execute([
                        ':name'       => $cloneName,
                        ':type'       => $orig['widget_type'] ?: 'Widget',
                        ':data'       => $orig['widget_data'],
                        ':style'      => $orig['widget_style'],
                        ':js'         => $orig['widget_javascript'],
                        ':class'      => $orig['widget_class'],
                        ':viewport'   => $orig['widget_viewport'],
                        ':short_code' => $newShortCode,
                        ':boot'       => (int)($orig['bootstrap_enabled'] ?: 4),
                        ':ssl'        => (int)($orig['ssl_enabled'] ?: 1),
                        ':mob'        => (int)($orig['mobile_enabled'] ?: 1),
                        ':elem'       => $orig['widget_html_element'] ?: 'div',
                        ':sett'       => $orig['widget_settings'] ?: '',
                        ':val'        => $orig['widget_values'] ?: ''
                    ]);
                    $newId = (int)$pdo->lastInsertId();
                }

                echo json_encode([
                    'success'    => true,
                    'message'    => "Widget cloned successfully as \"{$cloneName}\" and synchronized with BD!",
                    'widget_id'  => $newId,
                    'clone_name' => $cloneName
                ]);
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => 'Clone error: ' . $e->getMessage()]);
            }
            exit;
        }

        // --------------------------------------------------------------------
        // ACTION 5: EXPORT WIDGET
        // --------------------------------------------------------------------
        if ($action === 'export_widget') {
            $widgetId = (int)($_POST['widget_id'] ?? $_GET['widget_id'] ?? 0);
            try {
                $stmt = $pdo->prepare("SELECT * FROM `data_widgets` WHERE widget_id = ? LIMIT 1");
                $stmt->execute([$widgetId]);
                $w = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$w) {
                    echo json_encode(['success' => false, 'message' => 'Widget not found']);
                    exit;
                }

                $exportData = [
                    'generator'        => 'Brilliant Directories Widget Exporter',
                    'export_timestamp' => date('Y-m-d H:i:s'),
                    'widget_id'        => (int)$w['widget_id'],
                    'widget_name'      => $w['widget_name'],
                    'widget_type'      => $w['widget_type'],
                    'status'           => $w['status'],
                    'short_code'       => $w['short_code'],
                    'date_updated'     => $w['date_updated'],
                    'widget_html'      => $w['widget_data'],
                    'widget_css'       => $w['widget_style'],
                    'widget_js'        => $w['widget_javascript'],
                    'widget_settings'  => $w['widget_settings']
                ];

                $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $w['widget_name']) . '_export.json';

                if (isset($_GET['download']) && $_GET['download'] === '1') {
                    header('Content-Disposition: attachment; filename="' . $filename . '"');
                    echo json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                    exit;
                }

                echo json_encode([
                    'success'  => true,
                    'filename' => $filename,
                    'data'     => $exportData
                ]);
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
        }

        // --------------------------------------------------------------------
        // ACTION 6: SAVE HISTORY / REVISION
        // --------------------------------------------------------------------
        if ($action === 'save_history') {
            $widgetId = (int)($_POST['widget_id'] ?? 0);
            try {
                $st = $pdo->prepare("UPDATE `data_widgets` SET `revision_timestamp` = NOW() WHERE widget_id = ?");
                $st->execute([$widgetId]);

                echo json_encode([
                    'success' => true,
                    'message' => 'Widget revision timestamp updated to current time. (Note: Brilliant Directories Cloud maintains a single active revision for widgets; separate multi-version rollback snapshots are not supported by the upstream BD API).'
                ]);
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
        }

        // --------------------------------------------------------------------
        // ACTION 7: TOGGLE STATUS (Disable / Enable Widget)
        // --------------------------------------------------------------------
        if ($action === 'toggle_status') {
            $widgetId = (int)($_POST['widget_id'] ?? 0);
            try {
                $st = $pdo->prepare("SELECT status, widget_name FROM `data_widgets` WHERE widget_id = ? LIMIT 1");
                $st->execute([$widgetId]);
                $cur = $st->fetch(PDO::FETCH_ASSOC);

                if (!$cur) {
                    echo json_encode(['success' => false, 'message' => 'Widget not found']);
                    exit;
                }

                $newStatus = ($cur['status'] === 'Disabled') ? 'Enabled' : 'Disabled';

                $upd = $pdo->prepare("UPDATE `data_widgets` SET `status` = ?, `revision_timestamp` = NOW() WHERE widget_id = ?");
                $upd->execute([$newStatus, $widgetId]);

                if (!empty(BD_API_KEY)) {
                    @callBdApi('/data_widgets/update', 'PUT', [
                        'widget_id' => $widgetId,
                        'status'    => $newStatus
                    ], 8);
                    @callBdApi('/cache/refresh', 'POST', ['scope' => 'all'], 5);
                }

                echo json_encode([
                    'success'    => true,
                    'new_status' => $newStatus,
                    'message'    => "Widget status successfully updated to {$newStatus}!"
                ]);
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
        }

        // --------------------------------------------------------------------
        // ACTION 8: DELETE WIDGET
        // --------------------------------------------------------------------
        if ($action === 'delete_widget') {
            $widgetId = (int)($_POST['widget_id'] ?? 0);
            if ($widgetId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid widget ID']);
                exit;
            }

            try {
                $del = $pdo->prepare("DELETE FROM `data_widgets` WHERE widget_id = ?");
                $del->execute([$widgetId]);

                $apiResult = null;
                if (!empty(BD_API_KEY)) {
                    $apiResult = callBdApi('/data_widgets/delete', 'DELETE', [
                        'widget_id' => $widgetId
                    ], 10);
                    @callBdApi('/cache/refresh', 'POST', ['scope' => 'all'], 5);
                }

                echo json_encode([
                    'success'    => true,
                    'message'    => 'Widget deleted from Local Database and synchronized with Brilliant Directories!',
                    'api_result' => $apiResult
                ]);
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => 'Delete error: ' . $e->getMessage()]);
            }
            exit;
        }

        // --------------------------------------------------------------------
        // ACTION 9: BD -> LOCALHOST SYNCHRONIZATION (Transactional, Paged, Duplicate-Safe)
        // --------------------------------------------------------------------
        if ($action === 'bd_sync' || $action === 'sync_from_bd') {
            $lockFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bd_widgets_sync.lock';
            if (file_exists($lockFile) && (time() - filemtime($lockFile) < 30)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'A synchronization is currently in progress. Please wait a moment.'
                ]);
                exit;
            }
            @touch($lockFile);

            if (empty(BD_API_KEY)) {
                @unlink($lockFile);
                echo json_encode([
                    'success' => false,
                    'message' => 'Brilliant Directories API Key is not configured.'
                ]);
                exit;
            }

            $targetWidgetId = (int)($_POST['widget_id'] ?? $_GET['widget_id'] ?? 0);
            $remoteWidgets = [];
            $apiFailed = false;
            $apiErrorMessage = '';

            try {
                if ($targetWidgetId > 0) {
                    // Single widget retrieval: GET /data_widgets/get/{id}
                    $res = callBdApi("/data_widgets/get/{$targetWidgetId}", 'GET', [], 12);
                    if (!empty($res['message'])) {
                        $item = is_array($res['message'][0] ?? null) ? $res['message'][0] : $res['message'];
                        if (!empty($item['widget_id'])) {
                            $remoteWidgets[(int)$item['widget_id']] = $item;
                        }
                    }
                    if (empty($remoteWidgets)) {
                        $res2 = callBdApi('/data_widgets/get', 'GET', [
                            'property'          => 'widget_id',
                            'property_value'    => (string)$targetWidgetId,
                            'property_operator' => 'eq'
                        ], 12);
                        if (!empty($res2['message'])) {
                            $item = is_array($res2['message'][0] ?? null) ? $res2['message'][0] : $res2['message'];
                            if (!empty($item['widget_id'])) {
                                $remoteWidgets[(int)$item['widget_id']] = $item;
                            }
                        }
                    }
                    if (empty($remoteWidgets)) {
                        @unlink($lockFile);
                        echo json_encode([
                            'success' => false,
                            'message' => "Widget #{$targetWidgetId} was not found on Brilliant Directories API."
                        ]);
                        exit;
                    }
                } else {
                    // Full Paged Retrieval: GET /data_widgets/get with page=1, 2, ...
                    $page = 1;
                    $limit = 100;
                    $seenIds = [];

                    while ($page <= 25) {
                        $res = callBdApi('/data_widgets/get', 'GET', [
                            'output_type' => 'array',
                            'limit'       => $limit,
                            'page'        => $page
                        ], 15);

                        if ($res === null || ($res['status'] ?? '') === 'error' || !isset($res['message']) || !is_array($res['message'])) {
                            $apiFailed = true;
                            $apiErrorMessage = (string)($res['message'] ?? 'Unable to connect to Brilliant Directories API');
                            break;
                        }

                        $batch = $res['message'];
                        if (empty($batch)) {
                            break;
                        }

                        $newInPage = 0;
                        foreach ($batch as $w) {
                            $wid = $w['widget_id'] ?? null;
                            if (empty($wid) || !is_numeric($wid) || (int)$wid <= 0) {
                                continue;
                            }
                            $wid = (int)$wid;
                            if (!isset($seenIds[$wid])) {
                                $seenIds[$wid] = true;
                                $remoteWidgets[$wid] = $w;
                                $newInPage++;
                            }
                        }

                        if (count($batch) < $limit || $newInPage === 0) {
                            break;
                        }
                        $page++;
                    }

                    if ($apiFailed && empty($remoteWidgets)) {
                        @unlink($lockFile);
                        echo json_encode([
                            'success' => false,
                            'message' => 'Brilliant Directories API Error: ' . $apiErrorMessage
                        ]);
                        exit;
                    }
                }

                // Query existing local widgets to detect modifications accurately
                $stmtExisting = $pdo->query("SELECT * FROM `data_widgets` WHERE `widget_id` > 0");
                $localWidgets = [];
                while ($row = $stmtExisting->fetch(PDO::FETCH_ASSOC)) {
                    $localWidgets[(int)$row['widget_id']] = $row;
                }

                $fetchedCount   = count($remoteWidgets);
                $addedCount     = 0;
                $updatedCount   = 0;
                $unchangedCount = 0;
                $failedCount    = 0;

                // Begin Database Transaction for Data Integrity
                $pdo->beginTransaction();

                $stmtInsert = $pdo->prepare("
                    INSERT INTO `data_widgets` (
                        `widget_id`, `widget_name`, `widget_type`, `status`, `widget_data`, `widget_style`,
                        `widget_class`, `widget_viewport`, `date_updated`, `short_code`,
                        `bootstrap_enabled`, `ssl_enabled`, `mobile_enabled`, `revision_timestamp`,
                        `widget_html_element`, `widget_javascript`, `widget_settings`, `widget_values`, `div_id`
                    ) VALUES (
                        :widget_id, :widget_name, :widget_type, :status, :widget_data, :widget_style,
                        :widget_class, :widget_viewport, :date_updated, :short_code,
                        :bootstrap_enabled, :ssl_enabled, :mobile_enabled, :revision_timestamp,
                        :widget_html_element, :widget_javascript, :widget_settings, :widget_values, :div_id
                    )
                ");

                $stmtUpdate = $pdo->prepare("
                    UPDATE `data_widgets` SET
                        `widget_name` = :widget_name,
                        `widget_type` = :widget_type,
                        `status` = :status,
                        `widget_data` = :widget_data,
                        `widget_style` = :widget_style,
                        `widget_class` = :widget_class,
                        `widget_viewport` = :widget_viewport,
                        `date_updated` = :date_updated,
                        `short_code` = :short_code,
                        `bootstrap_enabled` = :bootstrap_enabled,
                        `ssl_enabled` = :ssl_enabled,
                        `mobile_enabled` = :mobile_enabled,
                        `revision_timestamp` = :revision_timestamp,
                        `widget_html_element` = :widget_html_element,
                        `widget_javascript` = :widget_javascript,
                        `widget_settings` = :widget_settings,
                        `widget_values` = :widget_values,
                        `div_id` = :div_id
                    WHERE `widget_id` = :widget_id
                ");

                foreach ($remoteWidgets as $wid => $w) {
                    try {
                        $wname = (string)($w['widget_name'] ?? '');
                        $status = 'Enabled';
                        if ($wid === 132 || $wid === 133) {
                            $status = 'Duplicate';
                        } elseif (stripos($wname, 'DISABLED -') === 0 || strtolower((string)($w['status'] ?? '')) === 'disabled') {
                            $status = 'Disabled';
                        } elseif (!empty($w['status'])) {
                            $status = ucfirst(strtolower((string)$w['status']));
                        }

                        $widgetData        = (string)($w['widget_data'] ?? '');
                        $widgetStyle       = (string)($w['widget_style'] ?? '');
                        $widgetJs          = (string)($w['widget_javascript'] ?? '');
                        $widgetSettings    = (string)($w['widget_settings'] ?? '');
                        $widgetValues      = (string)($w['widget_values'] ?? '');
                        $widgetClass       = (string)($w['widget_class'] ?? '');
                        $widgetViewport    = (string)($w['widget_viewport'] ?? 'front');
                        $widgetHtmlElement = (string)($w['widget_html_element'] ?? 'div');
                        $divId             = (string)($w['div_id'] ?? '');
                        $shortCode         = (string)($w['short_code'] ?? '');
                        $dateUpdated       = (string)($w['date_updated'] ?? date('Y-m-d H:i:s'));
                        $revisionTimestamp = !empty($w['revision_timestamp']) ? (string)$w['revision_timestamp'] : date('Y-m-d H:i:s');
                        $widgetType        = (string)($w['widget_type'] ?? 'Widget');
                        $bootstrapEnabled  = (int)($w['bootstrap_enabled'] ?? 1);
                        $sslEnabled        = (int)($w['ssl_enabled'] ?? 1);
                        $mobileEnabled     = (int)($w['mobile_enabled'] ?? 1);

                        $params = [
                            ':widget_id'          => $wid,
                            ':widget_name'        => $wname,
                            ':widget_type'        => $widgetType,
                            ':status'             => $status,
                            ':widget_data'        => $widgetData,
                            ':widget_style'       => $widgetStyle,
                            ':widget_class'       => $widgetClass,
                            ':widget_viewport'    => $widgetViewport,
                            ':date_updated'       => $dateUpdated,
                            ':short_code'         => $shortCode,
                            ':bootstrap_enabled'  => $bootstrapEnabled,
                            ':ssl_enabled'        => $sslEnabled,
                            ':mobile_enabled'     => $mobileEnabled,
                            ':revision_timestamp' => $revisionTimestamp,
                            ':widget_html_element'=> $widgetHtmlElement,
                            ':widget_javascript'  => $widgetJs,
                            ':widget_settings'    => $widgetSettings,
                            ':widget_values'      => $widgetValues,
                            ':div_id'             => $divId
                        ];

                        if (isset($localWidgets[$wid])) {
                            $loc = $localWidgets[$wid];
                            $isIdentical = (
                                $loc['widget_name'] === $wname &&
                                $loc['widget_type'] === $widgetType &&
                                $loc['status'] === $status &&
                                $loc['widget_data'] === $widgetData &&
                                $loc['widget_style'] === $widgetStyle &&
                                $loc['widget_javascript'] === $widgetJs &&
                                $loc['widget_class'] === $widgetClass &&
                                $loc['widget_viewport'] === $widgetViewport &&
                                $loc['div_id'] === $divId &&
                                $loc['short_code'] === $shortCode
                            );

                            if ($isIdentical) {
                                $unchangedCount++;
                            } else {
                                $stmtUpdate->execute($params);
                                $updatedCount++;
                            }
                        } else {
                            $stmtInsert->execute($params);
                            $addedCount++;
                        }
                    } catch (\Throwable $rowEx) {
                        $failedCount++;
                        error_log("BD Sync error on widget #{$wid}: " . $rowEx->getMessage());
                    }
                }

                $pdo->commit();

                // Invalidate local in-memory widget caches
                if (function_exists('bd_clear_widgets_cache')) {
                    bd_clear_widgets_cache();
                }
                @unlink($lockFile);

                echo json_encode([
                    'success'   => true,
                    'fetched'   => $fetchedCount,
                    'added'     => $addedCount,
                    'updated'   => $updatedCount,
                    'unchanged' => $unchangedCount,
                    'failed'    => $failedCount,
                    'message'   => "Synchronization complete! {$fetchedCount} widgets processed.",
                    'details'   => "Widgets fetched: {$fetchedCount} | Newly added: {$addedCount} | Updated: {$updatedCount} | Unchanged: {$unchangedCount} | Failed: {$failedCount}"
                ]);
                exit;
            } catch (\Throwable $e) {
                if ($pdo && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                @unlink($lockFile);
                echo json_encode([
                    'success' => false,
                    'message' => 'Synchronization failed: ' . $e->getMessage()
                ]);
                exit;
            }
        }

        echo json_encode(['success' => false, 'message' => 'Unknown action']);
        exit;
    }
}

// ============================================================================
// MODE SELECTION: FULL-PAGE EDIT vs. TABLE LIST VIEW
// ============================================================================
$isEditMode = (strtolower($method) === 'edit');
$editWidget = null;

if ($isEditMode) {
    if ($myId > 0 && $pdo) {
        try {
            $stmtWidget = $pdo->prepare("SELECT * FROM `data_widgets` WHERE `widget_id` = ? LIMIT 1");
            $stmtWidget->execute([$myId]);
            $editWidget = $stmtWidget->fetch(PDO::FETCH_ASSOC);

            // If not found in local DB, attempt to fetch from BD API on the fly
            if (!$editWidget && !empty(BD_API_KEY)) {
                $apiRes = callBdApi('/data_widgets/get', 'GET', [
                    'property' => 'widget_id',
                    'property_value' => (string)$myId,
                    'property_operator' => 'eq'
                ], 10);
                if (!empty($apiRes['message']) && is_array($apiRes['message'])) {
                    $item = is_array($apiRes['message'][0] ?? null) ? $apiRes['message'][0] : $apiRes['message'];
                    if (!empty($item['widget_id'])) {
                        $editWidget = $item;
                    }
                }
            }
        } catch (Throwable $e) {
            $editWidget = null;
        }
    }

    if (!$editWidget) {
        $editWidget = [
            'widget_id'          => $myId,
            'widget_name'        => ($myId > 0) ? 'Widget #' . $myId : 'New Custom Widget',
            'widget_type'        => 'Widget',
            'status'             => 'Enabled',
            'widget_data'        => '',
            'widget_style'       => '',
            'widget_javascript'  => '',
            'date_updated'       => date('Y-m-d H:i:s'),
            'revision_timestamp' => date('Y-m-d H:i:s'),
            'short_code'         => ($myId > 0) ? 'data_widgets-' . md5((string)$myId) . '.bd' : ''
        ];
    }
} else {
    // List View
    $widgets = [];
    $totalRecords = 0;
    if ($pdo) {
        try {
            $stmtInit = $pdo->query("
                SELECT widget_id, widget_name, widget_type, status, date_updated, revision_timestamp, short_code 
                FROM `data_widgets` 
                WHERE widget_id > 0 
                ORDER BY revision_timestamp DESC
            ");
            $widgets = $stmtInit->fetchAll(PDO::FETCH_ASSOC);
            $totalRecords = count($widgets);
        } catch (Throwable $e) {
            $widgets = [];
        }
    }
}

function formatWidgetDate(?string $dtStr): array {
    if (empty($dtStr) || $dtStr === '0000-00-00 00:00:00') {
        return ['date' => '—', 'time' => ''];
    }
    $ts = strtotime($dtStr);
    if ($ts === false) return ['date' => $dtStr, 'time' => ''];
    return [
        'date' => date('M j, Y', $ts),
        'time' => date('g:i a', $ts)
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEditMode ? 'Edit Widget #' . $editWidget['widget_id'] . ' - StitchShe Administration Console' : 'Widget Manager - StitchShe Administration Console' ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons & Font Awesome -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Ace Code Editor -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.32.7/ace.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.32.7/ext-searchbox.min.js"></script>

    <style>
        :root {
            --bd-navy: #193144;
            --bd-navy-dark: #122230;
            --bd-teal: #00796b;
            --bd-teal-dark: #004d40;
            --bd-teal-button: #0e5a52;
            --bd-teal-button-hover: #09433c;
            --bd-orange: #f26522;
            --bd-purple: #6366f1;
            --bd-bg: #eef2f6;
            --bd-card-bg: #ffffff;
            --bd-border: #e2e8f0;
            --bd-text: #1e293b;
            --bd-text-muted: #64748b;
            --bd-green-badge: #dcfce7;
            --bd-green-text: #15803d;
            --bd-yellow-badge: #fef3c7;
            --bd-yellow-text: #b45309;
            --bd-yellow-row: #fff9eb;
            --bd-red-badge: #fee2e2;
            --bd-red-text: #b91c1c;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        body {
            background-color: var(--bd-bg);
            color: var(--bd-text);
            font-size: 13px;
            line-height: 1.5;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* =========================================================
           TOPBAR NAVIGATION (Pixel-Perfect BD Admin Console)
           ========================================================= */
        .admin-topbar {
            background-color: var(--bd-navy);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            color: #ffffff;
            position: sticky;
            top: 0;
            z-index: 1000;
            width: 100%;
            height: 48px;
        }

        .topbar-main-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
            padding: 0 16px;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .switch-website-link {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #ffffff;
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 500;
            padding: 4px 8px;
            border-radius: 4px;
            transition: background 0.15s;
        }

        .switch-website-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }

        .search-group {
            display: flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 4px;
            overflow: hidden;
            height: 30px;
        }

        .search-scope-select {
            background: transparent;
            border: none;
            color: #e2e8f0;
            font-size: 12px;
            padding: 0 8px;
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            outline: none;
            cursor: pointer;
        }

        .search-scope-select option {
            background: #1e293b;
            color: #ffffff;
        }

        .search-input-field {
            background: transparent;
            border: none;
            color: #ffffff;
            font-size: 12px;
            padding: 0 10px;
            outline: none;
            width: 170px;
        }

        .search-input-field::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .search-btn {
            background: transparent;
            border: none;
            color: rgba(255, 255, 255, 0.7);
            padding: 0 10px;
            cursor: pointer;
            height: 100%;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-bd-butler {
            background: var(--bd-purple);
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 4px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-visit-website {
            background: var(--bd-orange);
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 4px 12px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .account-dropdown-trigger {
            background: transparent;
            border: none;
            color: #ffffff;
            font-size: 12px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            padding: 4px 8px;
        }

        /* =========================================================
           LAYOUT STRUCTURE
           ========================================================= */
        .admin-layout-container {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: calc(100vh - 48px);
            position: relative;
            background-color: var(--bd-bg);
            margin-left: 200px;
            transition: margin-left 0.2s ease;
        }

        .main_sidemenu:not(.open) ~ .admin-layout-container {
            margin-left: 55px;
        }

        .main_sidemenu {
            top: 48px !important;
        }

        .admin-main-content {
            flex: 1;
            padding: 12px 24px 60px 24px;
            background-color: #ffffff;
            border-top-left-radius: 16px;
            min-height: calc(100vh - 48px);
            box-shadow: -2px -2px 10px rgba(0, 0, 0, 0.08);
        }

        /* Subheader Metadata Row */
        .meta-subrow {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding: 4px 0 14px 0;
            gap: 16px;
            font-size: 11.5px;
            color: #718096;
        }

        .build-version-info {
            color: #64748b;
        }

        .btn-refresh-live {
            background: #1f3044;
            border: 1px solid #2e4764;
            color: #ffffff;
            border-radius: 4px;
            padding: 5px 12px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
        }

        .btn-refresh-live:hover {
            background: #2a415a;
        }

        .spin-icon {
            animation: spin 1s linear infinite;
        }
        @keyframes spin { 100% { transform: rotate(360deg); } }

        /* =========================================================
           VIEW 1: WIDGET MANAGER TABLE LIST VIEW
           ========================================================= */
        .top-info-banner {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 20px;
            color: #374151;
            font-size: 13.5px;
        }

        .top-info-banner i {
            color: #6b7280;
            font-size: 16px;
        }

        .page-header-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .page-header-left h1 {
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .page-header-left p {
            font-size: 13.5px;
            color: var(--bd-text-muted);
        }

        .btn-new-widget {
            background: var(--bd-teal-button);
            color: #ffffff;
            border: none;
            border-radius: 5px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
            text-decoration: none;
        }

        .btn-new-widget:hover {
            background: var(--bd-teal-button-hover);
            color: #ffffff;
        }

        .btn-bd-sync {
            background: #0284c7;
            color: #ffffff;
            border: none;
            border-radius: 5px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s ease;
            text-decoration: none;
            box-shadow: 0 1px 3px rgba(2, 132, 199, 0.25);
        }

        .btn-bd-sync:hover {
            background: #0369a1;
            color: #ffffff;
        }

        .btn-bd-sync:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .toolbar-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        .toolbar-left {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            max-width: 780px;
        }

        .filter-search-group {
            display: flex;
            align-items: center;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            height: 36px;
            flex: 1;
        }

        .filter-status-select {
            background: transparent;
            border: none;
            border-right: 1px solid #d1d5db;
            padding: 0 12px;
            font-size: 13px;
            color: #374151;
            outline: none;
            cursor: pointer;
            height: 100%;
        }

        .filter-search-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 12px;
            flex: 1;
        }

        .filter-search-wrap i {
            color: #9ca3af;
            font-size: 13px;
        }

        .filter-search-input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 13px;
            color: #1f2937;
        }

        .filter-updated-select {
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            height: 36px;
            padding: 0 12px;
            font-size: 13px;
            color: #374151;
            outline: none;
            cursor: pointer;
        }

        .date-range-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            height: 36px;
            padding: 0 12px;
            color: #6b7280;
            font-size: 13px;
        }

        .date-range-wrap input {
            border: none;
            outline: none;
            font-size: 13px;
            color: #374151;
            width: 100px;
        }

        .toolbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .record-count-display {
            font-size: 13px;
            color: #64748b;
            font-weight: 500;
        }

        .btn-tool-icon {
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #4b5563;
            cursor: pointer;
            transition: all 0.15s;
        }

        .btn-tool-icon:hover {
            background: #f3f4f6;
            color: #111827;
        }

        .table-responsive-container {
            width: 100%;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            overflow: visible;
            background: #ffffff;
        }

        .widget-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .widget-table thead {
            background: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
        }

        .widget-table th {
            padding: 10px 14px;
            font-size: 11px;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            user-select: none;
            white-space: nowrap;
        }

        .widget-table th.sortable {
            cursor: pointer;
        }

        .widget-table th.sortable:hover {
            color: #111827;
        }

        .widget-table th i.sort-icon {
            font-size: 10px;
            margin-left: 4px;
            color: #9ca3af;
        }

        .widget-table th.sorted-active i.sort-icon {
            color: #0f172a;
        }

        .widget-table tbody tr {
            border-bottom: 1px solid #f1f5f9;
            transition: background 0.15s;
        }

        .widget-table tbody tr:hover {
            background-color: #f8fafc;
        }

        .widget-table tbody tr.row-duplicate {
            background-color: var(--bd-yellow-row);
        }
        .widget-table tbody tr.row-duplicate:hover {
            background-color: #fef5dd;
        }

        .widget-table td {
            padding: 12px 14px;
            vertical-align: middle;
            font-size: 13px;
        }

        .custom-checkbox {
            width: 16px;
            height: 16px;
            cursor: pointer;
            accent-color: #0e5a52;
        }

        .td-id {
            color: #64748b;
            font-weight: 500;
            width: 50px;
        }

        .widget-main-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-edit-widget {
            background: #1e2428;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 4px 12px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-edit-widget:hover {
            background: #000000;
            color: #ffffff;
        }

        .actions-dropdown-wrapper {
            position: relative;
            display: inline-block;
        }

        .btn-actions-trigger {
            background: #ffffff;
            border: 1px solid #d1d5db;
            color: #374151;
            border-radius: 4px;
            padding: 4px 10px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
        }

        .btn-actions-trigger:hover,
        .btn-actions-trigger.active {
            background: #f3f4f6;
            border-color: #9ca3af;
        }

        .actions-menu-dropdown {
            display: none;
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15), 0 4px 10px rgba(0, 0, 0, 0.05);
            min-width: 175px;
            z-index: 9999;
            padding: 6px 0;
            list-style: none;
            animation: fadeInDown 0.12s ease-out;
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .actions-menu-dropdown.show {
            display: block;
        }

        .actions-menu-dropdown li a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 7px 16px;
            font-size: 12.5px;
            font-weight: 500;
            color: #374151;
            text-decoration: none;
            transition: background 0.12s, color 0.12s;
            cursor: pointer;
        }

        .actions-menu-dropdown li a:hover {
            background-color: #f3f4f6;
            color: #111827;
        }

        .actions-menu-dropdown li a i {
            font-size: 13px;
            width: 16px;
            text-align: center;
            color: #6b7280;
        }

        .actions-menu-dropdown .menu-divider {
            height: 1px;
            background: #e5e7eb;
            margin: 5px 0;
        }

        .actions-menu-dropdown li a.item-delete {
            color: #dc2626 !important;
        }
        .actions-menu-dropdown li a.item-delete i {
            color: #dc2626 !important;
        }
        .actions-menu-dropdown li a.item-delete:hover {
            background-color: #fef2f2 !important;
        }

        .widget-name-link {
            color: #0b574f;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            cursor: pointer;
        }
        .widget-name-link:hover {
            text-decoration: underline;
            color: #004d40;
        }

        .btn-copy-name-shortcut {
            background: transparent;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            padding: 2px 4px;
            margin-left: 4px;
            border-radius: 3px;
        }
        .btn-copy-name-shortcut:hover {
            color: #0b574f;
            background: #f0fdf4;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-align: center;
            letter-spacing: 0.2px;
        }
        .badge-enabled {
            background-color: var(--bd-green-badge);
            color: var(--bd-green-text);
        }
        .badge-duplicate {
            background-color: var(--bd-yellow-badge);
            color: var(--bd-yellow-text);
        }
        .badge-disabled {
            background-color: var(--bd-red-badge);
            color: var(--bd-red-text);
        }

        .date-cell {
            white-space: nowrap;
        }
        .date-cell .d-date {
            font-size: 12.5px;
            color: #374151;
            font-weight: 500;
        }
        .date-cell .d-time {
            font-size: 11px;
            color: #6b7280;
            display: block;
        }

        /* =========================================================
           VIEW 2: FULL-PAGE WIDGET EDITOR (Exact Match to Screenshot)
           ========================================================= */
        .editor-page-container {
            width: 100%;
        }

        /* Breadcrumb */
        .editor-breadcrumb {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 12px;
        }
        .editor-breadcrumb a {
            color: #00796b;
            text-decoration: none;
            font-weight: 500;
        }
        .editor-breadcrumb a:hover {
            text-decoration: underline;
        }
        .editor-breadcrumb span.sep {
            margin: 0 6px;
            color: #cbd5e1;
        }

        /* Title & Top Action Row */
        .editor-title-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .editor-title-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .editor-widget-title {
            font-size: 26px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            cursor: pointer;
        }

        .btn-edit-title-icon {
            background: transparent;
            border: none;
            color: #64748b;
            font-size: 15px;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            transition: all 0.15s;
        }
        .btn-edit-title-icon:hover {
            color: #0e5a52;
            background: #f1f5f9;
        }

        .editor-title-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .search-widgets-box {
            display: flex;
            align-items: center;
            position: relative;
        }

        .search-widgets-input {
            border: 1px solid #d1d5db;
            border-right: none;
            border-top-left-radius: 4px;
            border-bottom-left-radius: 4px;
            padding: 6px 12px;
            font-size: 12.5px;
            width: 170px;
            outline: none;
        }
        .search-widgets-input:focus {
            border-color: #0e5a52;
        }

        .search-widgets-btn {
            background: #f8fafc;
            border: 1px solid #d1d5db;
            border-top-right-radius: 4px;
            border-bottom-right-radius: 4px;
            padding: 6px 14px;
            font-size: 12.5px;
            font-weight: 500;
            color: #374151;
            cursor: pointer;
            transition: background 0.15s;
        }
        .search-widgets-btn:hover {
            background: #e2e8f0;
        }

        /* Search Autocomplete Dropdown */
        .search-results-dropdown {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
            max-height: 250px;
            overflow-y: auto;
            z-index: 10000;
            list-style: none;
        }
        .search-results-dropdown li a {
            display: block;
            padding: 8px 12px;
            font-size: 12.5px;
            color: #1e293b;
            text-decoration: none;
            border-bottom: 1px solid #f1f5f9;
        }
        .search-results-dropdown li a:hover {
            background-color: #f1f5f9;
            color: #0e5a52;
        }

        /* Tabs & Action Controls Row */
        .editor-controls-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 0px;
            margin-bottom: 12px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .editor-language-tabs {
            display: flex;
            align-items: center;
            gap: 24px;
        }

        .lang-tab-item {
            font-size: 13.5px;
            font-weight: 600;
            color: #64748b;
            padding: 8px 4px 10px 4px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.15s;
            text-decoration: none;
        }

        .lang-tab-item:hover {
            color: #0f172a;
        }

        .lang-tab-item.active {
            color: #0f172a;
            border-bottom-color: #0f172a;
        }

        .editor-action-controls {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 6px;
        }

        /* Controls Dropdown & Buttons */
        .btn-editor-ctrl {
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 500;
            color: #374151;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
            text-decoration: none;
        }
        .btn-editor-ctrl:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }

        .select-editor-revisions {
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 500;
            color: #374151;
            outline: none;
            cursor: pointer;
        }

        .btn-editor-butler {
            background: #6366f1;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 5px 14px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-editor-butler:hover {
            background: #4f46e5;
        }

        .btn-editor-save {
            background: var(--bd-teal-button);
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 5px 16px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
        }
        .btn-editor-save:hover {
            background: var(--bd-teal-button-hover);
        }

        /* Subtitle Note */
        .editor-subtitle-note {
            font-size: 12px;
            color: #64748b;
            font-style: normal;
            margin-bottom: 12px;
        }

        /* Code Editor Container & Toolbar */
        .code-editor-outer {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #ffffff;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .code-editor-outer.fullscreen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            z-index: 999999;
            border-radius: 0;
            margin: 0;
        }

        .editor-top-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 6px 12px;
            font-size: 12px;
        }

        .editor-tb-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-tb-icon {
            background: transparent;
            border: none;
            color: #64748b;
            font-size: 13px;
            cursor: pointer;
            padding: 4px 6px;
            border-radius: 4px;
            transition: all 0.15s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn-tb-icon:hover {
            color: #0f172a;
            background: #e2e8f0;
        }

        .editor-tb-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* The Ace Editor Canvas */
        #mainAceEditor,
        #mainAceEditor * {
            font-family: 'JetBrains Mono', 'Consolas', monospace;
        }

        #mainAceEditor {
            width: 100%;
            height: 520px;
            font-size: 13px;
            line-height: 1.5;
        }

        .code-editor-outer.fullscreen #mainAceEditor {
            height: calc(100vh - 40px);
        }

        /* Bottom Widget Type Selector */
        .editor-bottom-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 0;
            flex-wrap: wrap;
            gap: 16px;
        }

        .widget-type-picker {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .widget-type-picker label {
            font-size: 13px;
            color: #475569;
            font-weight: 500;
        }

        .widget-type-select {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 14px;
            font-size: 13px;
            color: #1e293b;
            outline: none;
            cursor: pointer;
            min-width: 160px;
        }
        .widget-type-select:focus {
            border-color: #0e5a52;
        }

        .editor-bottom-right-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-back-to-list {
            color: #0e5a52;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }
        .btn-back-to-list:hover {
            text-decoration: underline;
        }

        /* Floating Help Center */
        .floating-help-center {
            position: fixed;
            bottom: 24px;
            right: 24px;
            display: flex;
            align-items: center;
            gap: 8px;
            z-index: 999;
        }

        .help-avatar-circle {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #1e293b;
            border: 2px solid #ffffff;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .btn-help-center-pill {
            background: #008b8b;
            color: #ffffff;
            border: none;
            border-radius: 20px;
            padding: 8px 16px;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
        }
    </style>
</head>
<body>

    <!-- =========================================================
         TOPBAR NAVIGATION
         ========================================================= -->
    <header class="admin-topbar">
        <div class="topbar-main-row">
            <div class="topbar-left">
                <a href="javascript:void(0)" class="switch-website-link">
                    <i class="fa-regular fa-circle-left"></i>
                    <span>Switch Website</span>
                </a>

                <div class="search-group">
                    <select class="search-scope-select">
                        <option value="all">All</option>
                        <option value="members">Members</option>
                        <option value="widgets" selected>Widgets</option>
                    </select>
                    <input type="text" class="search-input-field" placeholder="Search Website..." id="globalTopSearch">
                    <button type="button" class="search-btn" title="Search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </div>
            </div>

            <div class="topbar-right">
                <button type="button" class="btn-bd-butler" onclick="triggerButlerAssist()">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span>BD Butler</span>
                </button>

                <a href="/CloneBD-Site-58413/home.php" target="_blank" class="btn-visit-website">
                    <span>Visit Website</span>
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>

                <button type="button" class="account-dropdown-trigger">
                    <i class="fa-regular fa-circle-user" style="font-size: 18px;"></i>
                    <span>My Account</span>
                    <i class="fa-solid fa-caret-down" style="font-size: 10px;"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- =========================================================
         SIDEBAR NAVIGATION
         ========================================================= -->
    <?php include __DIR__ . '/../sidebar.php'; ?>

    <!-- =========================================================
         MAIN APPLICATION WORKSPACE
         ========================================================= -->
    <div class="admin-layout-container body_container menu_open" data-shell-main="">
        <main class="admin-main-content">

            <!-- Subheader Metadata Row -->
            <div class="meta-subrow">
                <span class="build-version-info">
                    Build Version: <strong>4.0</strong> &nbsp;|&nbsp; Website Time: <span id="websiteLiveClock"><?= date('D, M j Y g:i a') ?> UTC+05:30</span>
                </span>
                <button type="button" class="btn-refresh-live" id="btnRefreshLive" title="Two-Way Sync from Brilliant Directories Live API">
                    <i class="fa-solid fa-arrows-rotate" id="refreshIcon"></i>
                    <span>Refresh Live Site</span>
                </button>
            </div>

            <?php if ($isEditMode): ?>
            <!-- =========================================================
                 FULL-PAGE WIDGET EDITOR VIEW (Exact Match to Screenshot)
                 ========================================================= -->
            <div class="editor-page-container">
                <!-- Breadcrumb -->
                <div class="editor-breadcrumb">
                    <a href="/CloneBD-Site-58413/formViewWidgets.php?form_name=widgets&amp;method=View">Widget Manager</a>
                    <span class="sep">/</span>
                    <span>Edit Widget #<?= htmlspecialchars((string)$editWidget['widget_id']) ?></span>
                </div>

                <!-- Title & Top Action Row -->
                <div class="editor-title-row">
                    <div class="editor-title-left">
                        <h1 class="editor-widget-title" id="displayWidgetTitle" onclick="promptRenameWidget()"><?= htmlspecialchars((string)$editWidget['widget_name']) ?></h1>
                        <button type="button" class="btn-edit-title-icon" title="Edit Widget Name" onclick="promptRenameWidget()">
                            <i class="fa-solid fa-pencil"></i>
                        </button>
                    </div>

                    <div class="editor-title-right">
                        <button type="button" class="btn-bd-sync" id="btnBdSyncEditor" onclick="triggerBdSync()">
                            <i class="fa-solid fa-rotate" id="bdSyncIconEditor"></i>
                            <span>BD Sync</span>
                        </button>
                        <a href="/CloneBD-Site-58413/formViewWidgets.php?website_id=58413&amp;form_name=widgets&amp;myid=0&amp;method=Edit" class="btn-new-widget">
                            <i class="fa-solid fa-plus"></i>
                            <span>New Widget</span>
                        </a>

                        <div class="search-widgets-box">
                            <input type="text" class="search-widgets-input" id="searchWidgetsInput" placeholder="Search widgets" autocomplete="off">
                            <button type="button" class="search-widgets-btn" id="btnSearchWidgets">Search</button>
                            <ul class="search-results-dropdown" id="searchResultsDropdown"></ul>
                        </div>
                    </div>
                </div>

                <!-- Tabs & Action Controls Row -->
                <div class="editor-controls-row">
                    <!-- Language Tabs -->
                    <div class="editor-language-tabs">
                        <a href="javascript:void(0)" class="lang-tab-item active" id="tabBtnHtml" onclick="switchEditorTab('html')">HTML</a>
                        <a href="javascript:void(0)" class="lang-tab-item" id="tabBtnCss" onclick="switchEditorTab('css')">CSS</a>
                        <a href="javascript:void(0)" class="lang-tab-item" id="tabBtnJs" onclick="switchEditorTab('js')">Javascript</a>
                    </div>

                    <!-- Action Controls -->
                    <div class="editor-action-controls">
                        <!-- Revisions Dropdown -->
                        <select class="select-editor-revisions" id="selectRevisions" onchange="handleRevisionSelect(this.value)">
                            <option value="">Revisions</option>
                            <option value="current">Current Version (<?= htmlspecialchars((string)$editWidget['revision_timestamp']) ?>)</option>
                            <option value="initial">Initial Created (<?= htmlspecialchars((string)$editWidget['date_updated']) ?>)</option>
                        </select>

                        <!-- Shortcode Dropdown -->
                        <div class="actions-dropdown-wrapper">
                            <button type="button" class="btn-editor-ctrl" onclick="toggleShortcodeMenu(this, event)">
                                <i class="fa-regular fa-clone"></i>
                                <span>Shortcode</span>
                                <i class="fa-solid fa-chevron-down" style="font-size: 9px;"></i>
                            </button>
                            <ul class="actions-menu-dropdown" id="shortcodeMenuDropdown" style="min-width: 210px;">
                                <li>
                                    <a href="javascript:void(0)" onclick="copyShortcodeText('[widget=<?= htmlspecialchars(addslashes((string)$editWidget['widget_name'])) ?>]')">
                                        <i class="fa-regular fa-copy"></i>
                                        <span>Copy Widget Shortcode</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="javascript:void(0)" onclick="copyShortcodeText('&lt;?php echo widget(\'<?= htmlspecialchars(addslashes((string)$editWidget['widget_name'])) ?>\'); ?&gt;')">
                                        <i class="fa-brands fa-php"></i>
                                        <span>Copy PHP Code</span>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Export Button -->
                        <a href="/CloneBD-Site-58413/formViewWidgets.php?action=export_widget&amp;download=1&amp;widget_id=<?= $editWidget['widget_id'] ?>" class="btn-editor-ctrl">
                            <i class="fa-solid fa-download"></i>
                            <span>Export</span>
                        </a>

                        <!-- BD Butler Button -->
                        <button type="button" class="btn-editor-butler" onclick="triggerButlerAssist()">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                            <span>BD Butler</span>
                        </button>

                        <!-- Save Changes Button -->
                        <button type="button" class="btn-editor-save" id="btnSaveTop" onclick="saveEditorWidget()">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Save Changes</span>
                        </button>
                    </div>
                </div>

                <!-- Subtitle Note -->
                <p class="editor-subtitle-note">
                    The HTML box supports: HTML, CSS, Javascript and PHP. NOTE: you can not create php functions in the widget editor
                </p>

                <!-- Code Editor Container -->
                <div class="code-editor-outer" id="editorOuterContainer">
                    <div class="editor-top-toolbar">
                        <div class="editor-tb-left">
                            <button type="button" class="btn-tb-icon" title="Search (Ctrl+F)" onclick="triggerAceSearch()">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </button>
                        </div>
                        <div class="editor-tb-right">
                            <button type="button" class="btn-tb-icon" title="Undo (Ctrl+Z)" onclick="aceEditorUndo()">
                                <i class="fa-solid fa-rotate-left"></i>
                            </button>
                            <button type="button" class="btn-tb-icon" title="Redo (Ctrl+Y)" onclick="aceEditorRedo()">
                                <i class="fa-solid fa-rotate-right"></i>
                            </button>
                            <button type="button" class="btn-tb-icon" title="Toggle Dark/Light Mode" onclick="toggleAceTheme()">
                                <i class="fa-regular fa-moon" id="themeIcon"></i>
                            </button>
                            <button type="button" class="btn-tb-icon" title="Copy Code" onclick="copyCurrentTabCode()">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                            <button type="button" class="btn-tb-icon" title="Fullscreen" onclick="toggleFullscreenEditor()">
                                <i class="fa-solid fa-expand" id="fullscreenIcon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Ace Editor Div Canvas -->
                    <div id="mainAceEditor"></div>
                </div>

                <!-- Bottom Widget Type Selector & Save Bar -->
                <div class="editor-bottom-bar">
                    <div class="widget-type-picker">
                        <label for="widgetTypeSelect">Type of widget (optional)</label>
                        <select class="widget-type-select" id="widgetTypeSelect">
                            <option value="Widget" <?= ($editWidget['widget_type'] === 'Widget' || empty($editWidget['widget_type'])) ? 'selected' : '' ?>>Widget (Default)</option>
                            <option value="Sidebar Component" <?= ($editWidget['widget_type'] === 'Sidebar Component') ? 'selected' : '' ?>>Sidebar Component</option>
                            <option value="Menu Item / Header" <?= ($editWidget['widget_type'] === 'Menu Item / Header') ? 'selected' : '' ?>>Menu Item / Header</option>
                            <option value="Footer Component" <?= ($editWidget['widget_type'] === 'Footer Component') ? 'selected' : '' ?>>Footer Component</option>
                            <option value="Custom Form" <?= ($editWidget['widget_type'] === 'Custom Form') ? 'selected' : '' ?>>Custom Form</option>
                            <option value="Member Dashboard" <?= ($editWidget['widget_type'] === 'Member Dashboard') ? 'selected' : '' ?>>Member Dashboard</option>
                        </select>
                    </div>

                    <div class="editor-bottom-right-actions">
                        <a href="/CloneBD-Site-58413/formViewWidgets.php?form_name=widgets&amp;method=View" class="btn-back-to-list">
                            &larr; Back to Widget Manager
                        </a>
                        <button type="button" class="btn-editor-save" id="btnSaveBottom" onclick="saveEditorWidget()">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Save Changes</span>
                        </button>
                    </div>
                </div>
            </div>

            <?php else: ?>
            <!-- =========================================================
                 TABLE LIST VIEW (Full-Page Table)
                 ========================================================= -->
            <!-- Top Information Banner -->
            <div class="top-info-banner">
                <i class="fa-solid fa-circle-info"></i>
                <span>Customizing widgets affects your website. Disable widgets to troubleshoot issues.</span>
            </div>

            <!-- Page Heading & New Widget Button -->
            <div class="page-header-row">
                <div class="page-header-left">
                    <h1>Widget Manager</h1>
                    <p>Customize the default widgets your website uses, or create your own.</p>
                </div>
                <div class="page-header-right" style="display:flex; align-items:center; gap:10px;">
                    <button type="button" class="btn-bd-sync" id="btnBdSync" onclick="triggerBdSync()">
                        <i class="fa-solid fa-rotate" id="bdSyncIcon"></i>
                        <span>BD Sync</span>
                    </button>
                    <a href="/CloneBD-Site-58413/formViewWidgets.php?website_id=58413&amp;form_name=widgets&amp;myid=0&amp;method=Edit" class="btn-new-widget">
                        <i class="fa-solid fa-plus"></i>
                        <span>New Widget</span>
                    </a>
                </div>
            </div>

            <!-- Filters and Toolbar -->
            <div class="toolbar-container">
                <div class="toolbar-left">
                    <div class="filter-search-group">
                        <select class="filter-status-select" id="filterStatus">
                            <option value="all">Any status</option>
                            <option value="Enabled">Enabled</option>
                            <option value="Duplicate">Duplicate</option>
                            <option value="Disabled">Disabled</option>
                        </select>
                        <div class="filter-search-wrap">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" class="filter-search-input" id="filterSearch" placeholder="Search" autocomplete="off">
                        </div>
                    </div>

                    <select class="filter-updated-select" id="filterSortDate">
                        <option value="revision_timestamp">Updated</option>
                        <option value="date_updated">Created</option>
                    </select>

                    <div class="date-range-wrap">
                        <i class="fa-regular fa-calendar"></i>
                        <input type="text" placeholder="Date range" id="filterDateRange">
                    </div>
                </div>

                <div class="toolbar-right">
                    <span class="record-count-display"><span id="recordCountText"><?= $totalRecords ?></span> records</span>
                    
                    <button type="button" class="btn-tool-icon" id="btnColVisibility" title="Column Visibility">
                        <i class="fa-solid fa-table-columns"></i>
                    </button>
                    <button type="button" class="btn-tool-icon" id="btnTableSettings" title="Table Settings">
                        <i class="fa-solid fa-sliders"></i>
                    </button>
                </div>
            </div>

            <!-- Widget Data Table -->
            <div class="table-responsive-container">
                <table class="widget-table" id="widgetsTable">
                    <thead>
                        <tr>
                            <th style="width: 36px; text-align: center;">
                                <input type="checkbox" class="custom-checkbox" id="checkAllRows" title="Select All">
                            </th>
                            <th class="sortable col-id" data-col="widget_id" style="width: 65px;">
                                ID <i class="fa-solid fa-sort sort-icon"></i>
                            </th>
                            <th class="sortable col-name" data-col="widget_name">
                                CUSTOM WIDGETS <i class="fa-solid fa-sort sort-icon"></i>
                            </th>
                            <th class="sortable col-status" data-col="status" style="width: 120px;">
                                STATUS <i class="fa-solid fa-sort sort-icon"></i>
                            </th>
                            <th class="sortable col-created" data-col="date_updated" style="width: 150px;">
                                CREATED <i class="fa-solid fa-sort sort-icon"></i>
                            </th>
                            <th class="sortable sorted-active col-updated" data-col="revision_timestamp" style="width: 150px;">
                                UPDATED <i class="fa-solid fa-arrow-down-long sort-icon" id="activeSortIcon"></i>
                            </th>
                        </tr>
                    </thead>
                    <tbody id="widgetsTableBody">
                        <?php if (empty($widgets)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 40px; color: #94a3b8;">
                                    <i class="fa-solid fa-cubes" style="font-size: 32px; margin-bottom: 12px; display: block;"></i>
                                    No custom widgets found. Click <strong>Refresh Live Site</strong> to sync from Brilliant Directories.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($widgets as $w): 
                                $isDuplicate = (strtolower($w['status'] ?? '') === 'duplicate' || (int)$w['widget_id'] === 132 || (int)$w['widget_id'] === 133);
                                $rowClass = $isDuplicate ? 'row-duplicate' : '';
                                $created = formatWidgetDate($w['date_updated'] ?? null);
                                $updated = formatWidgetDate($w['revision_timestamp'] ?? null);
                                $status = $w['status'] ?: ($isDuplicate ? 'Duplicate' : 'Enabled');
                                $statusBadgeClass = ($status === 'Duplicate') ? 'badge-duplicate' : (($status === 'Disabled') ? 'badge-disabled' : 'badge-enabled');
                                $editUrl = "/CloneBD-Site-58413/formViewWidgets.php?website_id=58413&amp;form_name=widgets&amp;myid=" . $w['widget_id'] . "&amp;method=Edit";
                            ?>
                                <tr class="<?= $rowClass ?>" id="widget-row-<?= $w['widget_id'] ?>" data-id="<?= $w['widget_id'] ?>" data-name="<?= htmlspecialchars((string)$w['widget_name']) ?>" data-status="<?= htmlspecialchars($status) ?>">
                                    <td style="text-align: center;">
                                        <input type="checkbox" class="custom-checkbox row-select-cb" value="<?= $w['widget_id'] ?>">
                                    </td>
                                    <td class="td-id col-id"><?= $w['widget_id'] ?></td>
                                    <td class="col-name">
                                        <div class="widget-main-cell">
                                            <!-- Full-Page Edit Button (Direct Navigation) -->
                                            <a href="<?= $editUrl ?>" class="btn-edit-widget">Edit</a>

                                            <!-- Actions Dropdown Trigger -->
                                            <div class="actions-dropdown-wrapper">
                                                <button type="button" class="btn-actions-trigger" onclick="toggleActionsDropdown(this, event)">
                                                    <span>Actions</span>
                                                    <i class="fa-solid fa-chevron-down" style="font-size: 9px;"></i>
                                                </button>
                                                <!-- Actions Menu Dropdown (Screenshot 2 Match) -->
                                                <ul class="actions-menu-dropdown">
                                                    <li>
                                                        <a href="javascript:void(0)" onclick="handleAction('copy_shortcode', <?= $w['widget_id'] ?>, '<?= htmlspecialchars(addslashes((string)$w['widget_name'])) ?>')">
                                                            <i class="fa-regular fa-clone"></i>
                                                            <span>Copy Shortcode</span>
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a href="javascript:void(0)" onclick="handleAction('clone', <?= $w['widget_id'] ?>)">
                                                            <i class="fa-regular fa-copy"></i>
                                                            <span>Clone Widget</span>
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a href="javascript:void(0)" onclick="handleAction('export', <?= $w['widget_id'] ?>)">
                                                            <i class="fa-solid fa-download"></i>
                                                            <span>Export Widget</span>
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a href="javascript:void(0)" onclick="handleAction('save_history', <?= $w['widget_id'] ?>)">
                                                            <i class="fa-regular fa-clock"></i>
                                                            <span>Save History</span>
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a href="javascript:void(0)" onclick="handleAction('toggle_status', <?= $w['widget_id'] ?>)">
                                                            <i class="fa-solid fa-toggle-on"></i>
                                                            <span><?= ($status === 'Disabled') ? 'Enable Widget' : 'Disable Widget' ?></span>
                                                        </a>
                                                    </li>
                                                    <li class="menu-divider"></li>
                                                    <li>
                                                        <a href="javascript:void(0)" class="item-delete" onclick="handleAction('delete', <?= $w['widget_id'] ?>, '<?= htmlspecialchars(addslashes((string)$w['widget_name'])) ?>')">
                                                            <i class="fa-regular fa-trash-can"></i>
                                                            <span>Delete Widget</span>
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>

                                            <!-- Widget Name Link (Direct Navigation to Full-Page Editor) -->
                                            <a href="<?= $editUrl ?>" class="widget-name-link"><?= htmlspecialchars((string)$w['widget_name']) ?></a>

                                            <!-- Copy Shortcut Icon -->
                                            <button type="button" class="btn-copy-name-shortcut" title="Copy Shortcode" onclick="handleAction('copy_shortcode', <?= $w['widget_id'] ?>, '<?= htmlspecialchars(addslashes((string)$w['widget_name'])) ?>')">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="col-status">
                                        <span class="status-badge <?= $statusBadgeClass ?>" id="badge-<?= $w['widget_id'] ?>"><?= htmlspecialchars($status) ?></span>
                                    </td>
                                    <td class="date-cell col-created">
                                        <span class="d-date"><?= $created['date'] ?></span>
                                        <span class="d-time"><?= $created['time'] ?></span>
                                    </td>
                                    <td class="date-cell col-updated">
                                        <span class="d-date"><?= $updated['date'] ?></span>
                                        <span class="d-time"><?= $updated['time'] ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

        </main>
    </div>

    <!-- Floating Help Center -->
    <div class="floating-help-center">
        <div class="help-avatar-circle" title="BD Butler Assistant">
            <i class="fa-solid fa-robot" style="color: #f59e0b; font-size: 20px;"></i>
        </div>
        <button type="button" class="btn-help-center-pill">
            <i class="fa-regular fa-circle-question" style="font-size: 14px;"></i>
            <span>HELP CENTER</span>
        </button>
    </div>

    <!-- =========================================================
         JAVASCRIPT CONTROLLERS
         ========================================================= -->
    <script>
        // Global State & Data
        const isEditMode = <?= $isEditMode ? 'true' : 'false' ?>;
        let activeDropdownMenu = null;

        // ----------------------------------------------------
        // Live Clock Tracker
        // ----------------------------------------------------
        function updateLiveClock() {
            const now = new Date();
            const options = { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true };
            const timeStr = now.toLocaleString('en-US', options).replace(',', '') + ' UTC+05:30';
            const el = document.getElementById('websiteLiveClock');
            if (el) el.innerText = timeStr;
        }
        setInterval(updateLiveClock, 30000);

        // ----------------------------------------------------
        // BD Sync Handler (Brilliant Directories -> Localhost API Synchronization)
        // ----------------------------------------------------
        function triggerBdSync() {
            const syncButtons = [
                document.getElementById('btnBdSync'),
                document.getElementById('btnBdSyncEditor'),
                document.getElementById('btnRefreshLive')
            ].filter(Boolean);

            syncButtons.forEach(btn => {
                btn.disabled = true;
                const icon = btn.querySelector('i');
                if (icon) icon.classList.add('spin-icon');
            });

            Swal.fire({
                title: 'Synchronizing with Brilliant Directories...',
                html: '<div style="margin-top:12px; text-align:center;"><i class="fa-solid fa-cloud-arrow-down fa-bounce" style="font-size:36px; color:#0284c7; margin-bottom:14px; display:inline-block;"></i><p style="font-size:13.5px; color:#1e293b; margin-bottom:6px;">Connecting to Brilliant Directories official Widgets API...</p><p style="color:#64748b; font-size:12px;">Fetching all accessible custom widget records and updating local database...</p></div>',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => { Swal.showLoading(); }
            });

            $.ajax({
                url: 'formViewWidgets.php',
                type: 'POST',
                data: {
                    action: 'bd_sync'
                },
                dataType: 'json',
                timeout: 50000
            }).done(function(res) {
                syncButtons.forEach(btn => {
                    btn.disabled = false;
                    const icon = btn.querySelector('i');
                    if (icon) icon.classList.remove('spin-icon');
                });

                if (res && res.success) {
                    const resultsHtml = `
                        <div style="text-align: left; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px 18px; font-size: 13.5px; line-height: 2; margin-top: 10px;">
                            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin-bottom: 4px;">
                                <span><i class="fa-solid fa-cubes" style="color:#64748b; width:20px;"></i> <strong>Widgets fetched:</strong></span>
                                <span style="font-weight: 700; color: #0f172a;">${res.fetched ?? 0}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin-bottom: 4px;">
                                <span><i class="fa-solid fa-circle-plus" style="color:#16a34a; width:20px;"></i> <strong>Newly added:</strong></span>
                                <span style="font-weight: 700; color: #16a34a;">${res.added ?? 0}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin-bottom: 4px;">
                                <span><i class="fa-solid fa-pen-to-square" style="color:#0284c7; width:20px;"></i> <strong>Updated:</strong></span>
                                <span style="font-weight: 700; color: #0284c7;">${res.updated ?? 0}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; margin-bottom: 4px;">
                                <span><i class="fa-solid fa-equals" style="color:#64748b; width:20px;"></i> <strong>Unchanged:</strong></span>
                                <span style="font-weight: 700; color: #64748b;">${res.unchanged ?? 0}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span><i class="fa-solid fa-circle-exclamation" style="color:${(res.failed ?? 0) > 0 ? '#dc2626' : '#94a3b8'}; width:20px;"></i> <strong>Failed:</strong></span>
                                <span style="font-weight: 700; color:${(res.failed ?? 0) > 0 ? '#dc2626' : '#94a3b8'};">${res.failed ?? 0}</span>
                            </div>
                        </div>
                    `;

                    Swal.fire({
                        icon: 'success',
                        title: 'BD Sync Complete!',
                        html: resultsHtml,
                        confirmButtonColor: '#0e5a52',
                        confirmButtonText: 'OK / Refresh View'
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Synchronization Error',
                        text: res ? res.message : 'Invalid response from synchronization service.',
                        confirmButtonColor: '#dc2626'
                    });
                }
            }).fail(function(xhr, status, error) {
                syncButtons.forEach(btn => {
                    btn.disabled = false;
                    const icon = btn.querySelector('i');
                    if (icon) icon.classList.remove('spin-icon');
                });

                Swal.fire({
                    icon: 'error',
                    title: 'Network Timeout / Error',
                    text: 'Failed to communicate with synchronization service: ' + (error || status),
                    confirmButtonColor: '#dc2626'
                });
            });
        }

        const refreshBtn = document.getElementById('btnRefreshLive');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', triggerBdSync);
        }

        <?php if ($isEditMode): ?>
        // ====================================================================
        // FULL-PAGE WIDGET EDITOR SCRIPTS
        // ====================================================================
        let aceEditor = null;
        let currentTab = 'html';
        let currentTheme = 'chrome'; // 'chrome' (light) or 'tomorrow_night' (dark)
        let tabContents = {
            html: <?= json_encode((string)($editWidget['widget_data'] ?? '')) ?>,
            css:  <?= json_encode((string)($editWidget['widget_style'] ?? '')) ?>,
            js:   <?= json_encode((string)($editWidget['widget_javascript'] ?? '')) ?>
        };
        let currentWidgetId = <?= (int)$editWidget['widget_id'] ?>;
        let currentWidgetName = <?= json_encode((string)$editWidget['widget_name']) ?>;

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Ace Editor
            aceEditor = ace.edit("mainAceEditor");
            aceEditor.setTheme("ace/theme/chrome");
            aceEditor.session.setMode("ace/mode/php");
            aceEditor.session.setUseWrapMode(true);
            aceEditor.setShowPrintMargin(false);
            aceEditor.session.setValue(tabContents.html, -1);

            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(function() {
                    if (aceEditor) aceEditor.renderer.updateFontSize();
                });
            }

            // Bind Ctrl+S to save
            aceEditor.commands.addCommand({
                name: 'saveWidget',
                bindKey: { win: 'Ctrl-S', mac: 'Command-S' },
                exec: function() {
                    saveEditorWidget();
                }
            });

            // Live sync back into tabContents on change
            aceEditor.session.on('change', function() {
                tabContents[currentTab] = aceEditor.getValue();
            });

            // Setup Search Widgets in Editor Header
            setupSearchWidgetsAutocomplete();
        });

        // Tab Switching
        function switchEditorTab(tab) {
            if (currentTab === tab) return;

            // Save active tab code
            tabContents[currentTab] = aceEditor.getValue();

            // Switch UI tabs
            document.querySelectorAll('.lang-tab-item').forEach(el => el.classList.remove('active'));
            if (tab === 'html') document.getElementById('tabBtnHtml').classList.add('active');
            if (tab === 'css')  document.getElementById('tabBtnCss').classList.add('active');
            if (tab === 'js')   document.getElementById('tabBtnJs').classList.add('active');

            currentTab = tab;

            // Switch Ace Mode
            if (tab === 'html') {
                aceEditor.session.setMode("ace/mode/php");
            } else if (tab === 'css') {
                aceEditor.session.setMode("ace/mode/css");
            } else if (tab === 'js') {
                aceEditor.session.setMode("ace/mode/javascript");
            }

            // Set Ace value
            aceEditor.session.setValue(tabContents[tab] || '', -1);
            aceEditor.focus();
        }

        // Toolbar: Search
        function triggerAceSearch() {
            if (aceEditor) aceEditor.execCommand('find');
        }

        // Toolbar: Undo / Redo
        function aceEditorUndo() {
            if (aceEditor) aceEditor.undo();
        }
        function aceEditorRedo() {
            if (aceEditor) aceEditor.redo();
        }

        // Toolbar: Toggle Dark/Light Theme
        function toggleAceTheme() {
            const icon = document.getElementById('themeIcon');
            if (currentTheme === 'chrome') {
                currentTheme = 'tomorrow_night';
                aceEditor.setTheme("ace/theme/tomorrow_night");
                icon.className = 'fa-regular fa-sun';
            } else {
                currentTheme = 'chrome';
                aceEditor.setTheme("ace/theme/chrome");
                icon.className = 'fa-regular fa-moon';
            }
        }

        // Toolbar: Copy Code
        function copyCurrentTabCode() {
            const code = aceEditor.getValue();
            navigator.clipboard.writeText(code).then(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Copied!',
                    text: `Current ${currentTab.toUpperCase()} tab code copied to clipboard.`,
                    timer: 1500,
                    showConfirmButton: false
                });
            });
        }

        // Toolbar: Fullscreen Toggle
        function toggleFullscreenEditor() {
            const container = document.getElementById('editorOuterContainer');
            const icon = document.getElementById('fullscreenIcon');
            container.classList.toggle('fullscreen');
            if (container.classList.contains('fullscreen')) {
                icon.className = 'fa-solid fa-compress';
            } else {
                icon.className = 'fa-solid fa-expand';
            }
            if (aceEditor) aceEditor.resize();
        }

        // Rename Widget
        function promptRenameWidget() {
            Swal.fire({
                title: 'Rename Widget',
                input: 'text',
                inputValue: currentWidgetName,
                showCancelButton: true,
                confirmButtonColor: '#0e5a52',
                confirmButtonText: 'Update Name',
                inputValidator: (val) => {
                    if (!val || !val.trim()) return 'Widget name cannot be empty!';
                }
            }).then((res) => {
                if (res.isConfirmed && res.value) {
                    currentWidgetName = res.value.trim();
                    document.getElementById('displayWidgetTitle').innerText = currentWidgetName;
                    saveEditorWidget(false);
                }
            });
        }

        // Shortcode Dropdown Toggle
        function toggleShortcodeMenu(btn, e) {
            e.stopPropagation();
            const menu = document.getElementById('shortcodeMenuDropdown');
            menu.classList.toggle('show');
        }

        function copyShortcodeText(text) {
            document.getElementById('shortcodeMenuDropdown').classList.remove('show');
            navigator.clipboard.writeText(text).then(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Shortcode Copied!',
                    html: `<code style="background:#f1f5f9; padding:4px 8px; border-radius:4px;">${escapeHtml(text)}</code><br><br>Copied to clipboard.`,
                    timer: 1600,
                    showConfirmButton: false
                });
            });
        }

        document.addEventListener('click', function(e) {
            const menu = document.getElementById('shortcodeMenuDropdown');
            if (menu && !e.target.closest('.actions-dropdown-wrapper')) {
                menu.classList.remove('show');
            }
        });

        // Revisions Select
        function handleRevisionSelect(val) {
            if (!val) return;
            if (val === 'current') {
                Swal.fire({
                    title: 'Current Active Version',
                    text: 'Currently viewing active code version from database and BD Cloud.',
                    icon: 'info',
                    confirmButtonColor: '#0e5a52'
                });
            } else if (val === 'initial') {
                Swal.fire({
                    title: 'Initial Revision',
                    text: 'Created on: <?= htmlspecialchars((string)$editWidget['date_updated']) ?>',
                    icon: 'info',
                    confirmButtonColor: '#0e5a52'
                });
            }
        }

        // Butler Assistant Trigger
        function triggerButlerAssist() {
            Swal.fire({
                title: 'BD Butler Code Assistant',
                text: 'BD Butler is connected and ready to inspect or validate your widget templates.',
                icon: 'info',
                confirmButtonColor: '#6366f1'
            });
        }

        // Search Widgets in Header
        function setupSearchWidgetsAutocomplete() {
            const input = document.getElementById('searchWidgetsInput');
            const dropdown = document.getElementById('searchResultsDropdown');

            input.addEventListener('input', function() {
                const term = input.value.trim();
                if (term.length < 2) {
                    dropdown.style.display = 'none';
                    return;
                }

                $.get('formViewWidgets.php', { action: 'search_widgets', term: term }, function(res) {
                    if (res && res.success && res.results.length > 0) {
                        let html = '';
                        res.results.forEach(w => {
                            html += `<li><a href="/CloneBD-Site-58413/formViewWidgets.php?website_id=58413&amp;form_name=widgets&amp;myid=${w.widget_id}&amp;method=Edit">#${w.widget_id} - ${escapeHtml(w.widget_name)}</a></li>`;
                        });
                        dropdown.innerHTML = html;
                        dropdown.style.display = 'block';
                    } else {
                        dropdown.style.display = 'none';
                    }
                }, 'json');
            });

            document.getElementById('btnSearchWidgets').addEventListener('click', function() {
                const term = input.value.trim();
                if (!term) return;
                $.get('formViewWidgets.php', { action: 'search_widgets', term: term }, function(res) {
                    if (res && res.success && res.results.length > 0) {
                        window.location.href = `/CloneBD-Site-58413/formViewWidgets.php?website_id=58413&form_name=widgets&myid=${res.results[0].widget_id}&method=Edit`;
                    } else {
                        Swal.fire({ icon: 'info', title: 'Not Found', text: 'No widgets found matching: ' + term });
                    }
                }, 'json');
            });

            document.addEventListener('click', function(e) {
                if (!e.target.closest('.search-widgets-box')) {
                    dropdown.style.display = 'none';
                }
            });
        }

        // SAVE WIDGET FUNCTION (Localhost -> BD Synchronization)
        function saveEditorWidget(showLoading = true) {
            tabContents[currentTab] = aceEditor.getValue();
            const widgetType = document.getElementById('widgetTypeSelect').value;

            const btns = [document.getElementById('btnSaveTop'), document.getElementById('btnSaveBottom')];
            btns.forEach(b => {
                b.disabled = true;
                b.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Saving...`;
            });

            if (showLoading) {
                Swal.fire({
                    title: 'Saving Widget...',
                    text: 'Updating Local Database and synchronizing with Brilliant Directories API...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });
            }

            $.post('formViewWidgets.php', {
                action: 'save_widget',
                widget_id: currentWidgetId,
                widget_name: currentWidgetName,
                widget_type: widgetType,
                widget_data: tabContents.html,
                widget_style: tabContents.css,
                widget_javascript: tabContents.js
            }, function(res) {
                btns.forEach(b => {
                    b.disabled = false;
                    b.innerHTML = `<i class="fa-solid fa-floppy-disk"></i> Save Changes`;
                });

                if (res && res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Saved Successfully!',
                        text: res.message,
                        timer: 1600,
                        showConfirmButton: false
                    }).then(() => {
                        if (currentWidgetId === 0 && res.widget_id > 0) {
                            window.location.href = `/CloneBD-Site-58413/formViewWidgets.php?website_id=58413&form_name=widgets&myid=${res.widget_id}&method=Edit`;
                        }
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Save Failed', text: res ? res.message : 'Unknown error' });
                }
            }, 'json').fail(function() {
                btns.forEach(b => {
                    b.disabled = false;
                    b.innerHTML = `<i class="fa-solid fa-floppy-disk"></i> Save Changes`;
                });
                Swal.fire({ icon: 'error', title: 'Network Error', text: 'Failed to communicate with local server' });
            });
        }

        <?php else: ?>
        // ====================================================================
        // TABLE LIST VIEW SCRIPTS
        // ====================================================================
        let currentSortCol = 'revision_timestamp';
        let currentSortDir = 'DESC';

        function toggleActionsDropdown(btn, e) {
            e.stopPropagation();
            const wrapper = btn.closest('.actions-dropdown-wrapper');
            const menu = wrapper.querySelector('.actions-menu-dropdown');
            const wasOpen = menu.classList.contains('show');

            closeAllActionsDropdowns();

            if (!wasOpen) {
                menu.classList.add('show');
                btn.classList.add('active');
                activeDropdownMenu = menu;
            }
        }

        function closeAllActionsDropdowns() {
            document.querySelectorAll('.actions-menu-dropdown.show').forEach(m => m.classList.remove('show'));
            document.querySelectorAll('.btn-actions-trigger.active').forEach(b => b.classList.remove('active'));
            activeDropdownMenu = null;
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.actions-dropdown-wrapper')) {
                closeAllActionsDropdowns();
            }
        });

        function handleAction(type, widgetId, widgetName) {
            closeAllActionsDropdowns();

            // 1. Copy Shortcode
            if (type === 'copy_shortcode') {
                const shortcode = `[widget=${widgetName}]`;
                navigator.clipboard.writeText(shortcode).then(() => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Shortcode Copied!',
                        html: `<span style="font-family: monospace; background: #f1f5f9; padding: 4px 8px; border-radius: 4px;">${shortcode}</span><br><br>Copied to clipboard successfully!`,
                        timer: 1600,
                        showConfirmButton: false
                    });
                }).catch(() => {
                    prompt('Copy Widget Shortcode:', shortcode);
                });
                return;
            }

            // 2. Clone Widget
            if (type === 'clone') {
                Swal.fire({
                    title: 'Cloning Widget...',
                    text: 'Creating clone in Local Database and syncing with BD...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.post('formViewWidgets.php', { action: 'clone_widget', widget_id: widgetId }, function(res) {
                    if (res && res.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Widget Cloned!',
                            text: res.message,
                            timer: 1800,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Clone Failed', text: res ? res.message : 'Unknown error' });
                    }
                }, 'json');
                return;
            }

            // 3. Export Widget
            if (type === 'export') {
                window.location.href = `formViewWidgets.php?action=export_widget&download=1&widget_id=${widgetId}`;
                Swal.fire({
                    icon: 'success',
                    title: 'Exporting Widget',
                    text: 'Your widget download has started.',
                    timer: 1500,
                    showConfirmButton: false
                });
                return;
            }

            // 4. Save History
            if (type === 'save_history') {
                Swal.fire({
                    title: 'Saving History...',
                    didOpen: () => { Swal.showLoading(); }
                });

                $.post('formViewWidgets.php', { action: 'save_history', widget_id: widgetId }, function(res) {
                    if (res && res.success) {
                        Swal.fire({
                            icon: 'info',
                            title: 'History Status',
                            text: res.message,
                            confirmButtonColor: '#0e5a52'
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: res ? res.message : 'Error' });
                    }
                }, 'json');
                return;
            }

            // 5. Disable / Enable Widget
            if (type === 'toggle_status') {
                $.post('formViewWidgets.php', { action: 'toggle_status', widget_id: widgetId }, function(res) {
                    if (res && res.success) {
                        const badge = document.getElementById('badge-' + widgetId);
                        const row = document.getElementById('widget-row-' + widgetId);
                        if (badge) {
                            badge.innerText = res.new_status;
                            badge.className = 'status-badge ' + (res.new_status === 'Enabled' ? 'badge-enabled' : 'badge-disabled');
                        }
                        if (row) {
                            row.setAttribute('data-status', res.new_status);
                        }
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Updated',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: 'Failed', text: res ? res.message : 'Error updating status' });
                    }
                }, 'json');
                return;
            }

            // 6. Delete Widget
            if (type === 'delete') {
                Swal.fire({
                    title: 'Delete Widget?',
                    html: `Are you sure you want to permanently delete <strong>${widgetName}</strong>?<br><span style="color:#ef4444; font-size:12px;">This will remove the widget from Localhost and Brilliant Directories.</span>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Yes, Delete Widget'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: 'Deleting...',
                            text: 'Removing from database and BD...',
                            allowOutsideClick: false,
                            didOpen: () => { Swal.showLoading(); }
                        });

                        $.post('formViewWidgets.php', { action: 'delete_widget', widget_id: widgetId }, function(res) {
                            if (res && res.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Deleted!',
                                    text: res.message,
                                    timer: 1600,
                                    showConfirmButton: false
                                }).then(() => {
                                    window.location.reload();
                                });
                            } else {
                                Swal.fire({ icon: 'error', title: 'Delete Failed', text: res ? res.message : 'Unknown error' });
                            }
                        }, 'json');
                    }
                });
                return;
            }
        }

        // Live Table Filtering
        function applyClientFilters() {
            const query = document.getElementById('filterSearch').value.toLowerCase().trim();
            const statusFilter = document.getElementById('filterStatus').value;
            const rows = document.querySelectorAll('#widgetsTableBody tr');
            let visibleCount = 0;

            rows.forEach(row => {
                if (!row.hasAttribute('data-name')) return;
                const name = row.getAttribute('data-name').toLowerCase();
                const id = row.getAttribute('data-id');
                const status = row.getAttribute('data-status');

                let matchSearch = (query === '' || name.includes(query) || id === query);
                let matchStatus = (statusFilter === 'all' || statusFilter === 'any status' || status.toLowerCase() === statusFilter.toLowerCase());

                if (matchSearch && matchStatus) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            document.getElementById('recordCountText').innerText = visibleCount;
        }

        document.getElementById('filterSearch').addEventListener('input', applyClientFilters);
        document.getElementById('filterStatus').addEventListener('change', applyClientFilters);

        // Sorting
        document.querySelectorAll('th.sortable').forEach(th => {
            th.addEventListener('click', function() {
                const col = this.getAttribute('data-col');
                if (currentSortCol === col) {
                    currentSortDir = (currentSortDir === 'ASC') ? 'DESC' : 'ASC';
                } else {
                    currentSortCol = col;
                    currentSortDir = 'DESC';
                }

                document.querySelectorAll('th.sortable').forEach(t => t.classList.remove('sorted-active'));
                this.classList.add('sorted-active');

                // AJAX fetch sorted
                const searchVal = document.getElementById('filterSearch').value;
                const statusVal = document.getElementById('filterStatus').value;
                $.post('formViewWidgets.php', {
                    action: 'fetch_widgets',
                    search: searchVal,
                    status: statusVal,
                    sort_col: currentSortCol,
                    sort_dir: currentSortDir
                }, function(res) {
                    if (res && res.success) {
                        renderTableRows(res.widgets);
                        document.getElementById('recordCountText').innerText = res.filtered_count;
                    }
                }, 'json');
            });
        });

        function renderTableRows(widgets) {
            const tbody = document.getElementById('widgetsTableBody');
            if (!widgets || widgets.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" style="text-align: center; padding: 40px; color: #94a3b8;"><i class="fa-solid fa-cubes" style="font-size: 32px; margin-bottom: 12px; display: block;"></i>No widgets matching filter.</td></tr>`;
                return;
            }

            let html = '';
            widgets.forEach(w => {
                const isDup = (w.status === 'Duplicate' || w.widget_id == 132 || w.widget_id == 133);
                const rowClass = isDup ? 'row-duplicate' : '';
                const badgeClass = (w.status === 'Duplicate') ? 'badge-duplicate' : ((w.status === 'Disabled') ? 'badge-disabled' : 'badge-enabled');
                const createdDate = formatDate(w.date_updated);
                const updatedDate = formatDate(w.revision_timestamp);
                const editUrl = `/CloneBD-Site-58413/formViewWidgets.php?website_id=58413&amp;form_name=widgets&amp;myid=${w.widget_id}&amp;method=Edit`;

                html += `
                <tr class="${rowClass}" id="widget-row-${w.widget_id}" data-id="${w.widget_id}" data-name="${escapeHtml(w.widget_name)}" data-status="${w.status}">
                    <td style="text-align: center;">
                        <input type="checkbox" class="custom-checkbox row-select-cb" value="${w.widget_id}">
                    </td>
                    <td class="td-id col-id">${w.widget_id}</td>
                    <td class="col-name">
                        <div class="widget-main-cell">
                            <a href="${editUrl}" class="btn-edit-widget">Edit</a>
                            <div class="actions-dropdown-wrapper">
                                <button type="button" class="btn-actions-trigger" onclick="toggleActionsDropdown(this, event)">
                                    <span>Actions</span>
                                    <i class="fa-solid fa-chevron-down" style="font-size: 9px;"></i>
                                </button>
                                <ul class="actions-menu-dropdown">
                                    <li><a href="javascript:void(0)" onclick="handleAction('copy_shortcode', ${w.widget_id}, '${escapeJs(w.widget_name)}')"><i class="fa-regular fa-clone"></i><span>Copy Shortcode</span></a></li>
                                    <li><a href="javascript:void(0)" onclick="handleAction('clone', ${w.widget_id})"><i class="fa-regular fa-copy"></i><span>Clone Widget</span></a></li>
                                    <li><a href="javascript:void(0)" onclick="handleAction('export', ${w.widget_id})"><i class="fa-solid fa-download"></i><span>Export Widget</span></a></li>
                                    <li><a href="javascript:void(0)" onclick="handleAction('save_history', ${w.widget_id})"><i class="fa-regular fa-clock"></i><span>Save History</span></a></li>
                                    <li><a href="javascript:void(0)" onclick="handleAction('toggle_status', ${w.widget_id})"><i class="fa-solid fa-toggle-on"></i><span>${w.status === 'Disabled' ? 'Enable Widget' : 'Disable Widget'}</span></a></li>
                                    <li class="menu-divider"></li>
                                    <li><a href="javascript:void(0)" class="item-delete" onclick="handleAction('delete', ${w.widget_id}, '${escapeJs(w.widget_name)}')"><i class="fa-regular fa-trash-can"></i><span>Delete Widget</span></a></li>
                                </ul>
                            </div>
                            <a href="${editUrl}" class="widget-name-link">${escapeHtml(w.widget_name)}</a>
                            <button type="button" class="btn-copy-name-shortcut" title="Copy Shortcode" onclick="handleAction('copy_shortcode', ${w.widget_id}, '${escapeJs(w.widget_name)}')">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                        </div>
                    </td>
                    <td class="col-status">
                        <span class="status-badge ${badgeClass}" id="badge-${w.widget_id}">${escapeHtml(w.status)}</span>
                    </td>
                    <td class="date-cell col-created">
                        <span class="d-date">${createdDate.date}</span>
                        <span class="d-time">${createdDate.time}</span>
                    </td>
                    <td class="date-cell col-updated">
                        <span class="d-date">${updatedDate.date}</span>
                        <span class="d-time">${updatedDate.time}</span>
                    </td>
                </tr>`;
            });

            tbody.innerHTML = html;
        }

        // Column Visibility
        document.getElementById('btnColVisibility').addEventListener('click', function() {
            Swal.fire({
                title: 'Column Visibility',
                html: `
                    <div style="text-align: left; padding: 10px 20px;">
                        <label style="display:block; margin-bottom: 8px;"><input type="checkbox" checked onchange="$('.col-id').toggle()"> ID Column</label>
                        <label style="display:block; margin-bottom: 8px;"><input type="checkbox" checked onchange="$('.col-status').toggle()"> Status Column</label>
                        <label style="display:block; margin-bottom: 8px;"><input type="checkbox" checked onchange="$('.col-created').toggle()"> Created Column</label>
                        <label style="display:block; margin-bottom: 8px;"><input type="checkbox" checked onchange="$('.col-updated').toggle()"> Updated Column</label>
                    </div>
                `,
                confirmButtonColor: '#0e5a52'
            });
        });

        // Table Settings
        document.getElementById('btnTableSettings').addEventListener('click', function() {
            Swal.fire({
                title: 'Table Settings',
                text: 'All custom widgets are dynamically loaded from data_widgets in MySQL and synchronized with Brilliant Directories Cloud API.',
                icon: 'info',
                confirmButtonColor: '#0e5a52'
            });
        });
        <?php endif; ?>

        function formatDate(str) {
            if (!str) return { date: '—', time: '' };
            const d = new Date(str.replace(' ', 'T'));
            if (isNaN(d.getTime())) return { date: str, time: '' };
            return {
                date: d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }),
                time: d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true }).toLowerCase()
            };
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }

        function escapeJs(str) {
            if (!str) return '';
            return str.replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '\\"');
        }
    </script>
</body>
</html>
