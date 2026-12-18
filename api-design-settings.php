<?php
// api-design-settings.php - Design Settings Backend & Two-Way Synchronization (Localhost <-> Main BD API v2)
declare(strict_types=1);

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

require_once __DIR__ . '/config.php';
requireAdminSession(true);

header('Content-Type: application/json; charset=utf-8');

const DS_SYNC_STATE_FILE = __DIR__ . '/data/design_settings_sync.json';

function ds_json_response(array $payload, int $statusCode = 200): void
{
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ds_save_sync_state(array $state): void
{
    $dir = dirname(DS_SYNC_STATE_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents(DS_SYNC_STATE_FILE, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function ds_get_sync_state(): array
{
    if (!file_exists(DS_SYNC_STATE_FILE)) {
        return ['last_synced_at' => null, 'total_records' => 0];
    }
    $raw = @file_get_contents(DS_SYNC_STATE_FILE);
    $data = $raw ? json_decode($raw, true) : null;
    return is_array($data) ? $data : ['last_synced_at' => null, 'total_records' => 0];
}

const DS_MEDIA_SYNC_FILE = __DIR__ . '/data/design_media_sync.json';

function ds_site_base_path(): string
{
    if (function_exists('bd_get_site_base_path')) {
        return bd_get_site_base_path();
    }
    $docRoot = str_replace('\\', '/', rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\'));
    $appRoot = str_replace('\\', '/', rtrim(__DIR__, '/\\'));
    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $rel = trim(substr($appRoot, strlen($docRoot)), '/');
        return $rel !== '' ? ('/' . $rel) : '';
    }
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (preg_match('#^(/[^/]+)#', $script, $m) && basename(__DIR__) === ltrim($m[1], '/')) {
        return $m[1];
    }
    return '/' . basename(__DIR__);
}

function ds_get_media_sync_map(): array
{
    if (!file_exists(DS_MEDIA_SYNC_FILE)) {
        return [];
    }
    $raw = @file_get_contents(DS_MEDIA_SYNC_FILE);
    $data = $raw ? json_decode($raw, true) : null;
    return is_array($data) ? $data : [];
}

function ds_save_media_sync_map(array $map): void
{
    $dir = dirname(DS_MEDIA_SYNC_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents(DS_MEDIA_SYNC_FILE, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function ds_upload_media_to_bd(string $filePath, string $safeName, string $ext): array
{
    $secret = defined('BD_UPLOAD_SECRET') ? (string)BD_UPLOAD_SECRET : '';
    $siteUrl = defined('BD_PUBLIC_URL') ? (string)BD_PUBLIC_URL : '';
    $widgetName = defined('BD_UPLOAD_WIDGET_NAME') ? (string)BD_UPLOAD_WIDGET_NAME : 'BDGS-CAU-ImageUpload';
    if ($secret === '' || $siteUrl === '') {
        return ['ok' => false, 'message' => 'Main BD upload configuration is missing.'];
    }

    $binary = @file_get_contents($filePath);
    if ($binary === false || $binary === '') {
        return ['ok' => false, 'message' => 'Failed to read local image file for synchronization.'];
    }

    $endpoint = rtrim($siteUrl, '/') . '/api/widget/json/post/' . rawurlencode($widgetName);
    $payload = [
        'action'          => 'upload',
        'secret'          => $secret,
        'type'            => 'generic_file',
        'folder'          => '/images/design-uploads/',
        'filename'        => $safeName,
        'exact_filename'  => $safeName,
        'image_extension' => $ext,
        'image_info'      => base64_encode($binary),
        'apply_setting'   => 0,
    ];

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'X-Bdgs-Upload-Secret: ' . $secret,
            'Accept: application/json',
        ],
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $raw = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'message' => $curlErr !== '' ? $curlErr : 'Main BD upload connection failed.'];
    }

    $decoded = json_decode((string)$raw, true);
    if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded) || ($decoded['status'] ?? '') !== 'success') {
        $errMsg = is_array($decoded) ? (string)($decoded['message'] ?? 'Main BD upload rejected.') : ('HTTP ' . $httpCode);
        return ['ok' => false, 'message' => $errMsg];
    }

    return [
        'ok'   => true,
        'path' => (string)($decoded['path'] ?? ('/images/design-uploads/' . $safeName)),
        'url'  => (string)($decoded['url'] ?? (rtrim($siteUrl, '/') . '/images/design-uploads/' . $safeName)),
    ];
}

function ds_fetch_all_from_bd(): array
{
    $allRows = [];
    $nextToken = '';
    $guard = 0;

    do {
        $params = ($nextToken !== '') ? ['page' => $nextToken] : ['limit' => 100];
        $res = callBdApi('website_design_settings/get', 'GET', $params, 12);
        if (!is_array($res) || ($res['status'] ?? '') !== 'success') {
            return [
                'ok'      => false,
                'message' => is_array($res) ? (string)($res['message'] ?? 'Main BD API request failed.') : 'Main BD API connection failed.'
            ];
        }
        $rows = is_array($res['message'] ?? null) ? $res['message'] : [];
        foreach ($rows as $row) {
            if (is_array($row) && !empty($row['setting_name'])) {
                $allRows[] = $row;
            }
        }
        $nextToken = trim((string)($res['next_page'] ?? ''));
        $guard++;
    } while ($nextToken !== '' && $guard < 25);

    return ['ok' => true, 'rows' => $allRows];
}

function ds_sync_bd_to_local(PDO $pdo): array
{
    $fetched = ds_fetch_all_from_bd();
    if (empty($fetched['ok'])) {
        return $fetched;
    }

    $rows = $fetched['rows'];
    $upserted = 0;

    $stmt = $pdo->prepare("
        INSERT INTO `website_design_settings` (`setting_id`, `setting_name`, `setting_value`, `layout_group`, `revision_timestamp`)
        VALUES (:setting_id, :setting_name, :setting_value, :layout_group, :revision_timestamp)
        ON DUPLICATE KEY UPDATE
            `setting_name`       = VALUES(`setting_name`),
            `setting_value`      = VALUES(`setting_value`),
            `layout_group`       = VALUES(`layout_group`),
            `revision_timestamp` = VALUES(`revision_timestamp`)
    ");

    foreach ($rows as $row) {
        $sid = (int)($row['setting_id'] ?? 0);
        $sName = trim((string)($row['setting_name'] ?? ''));
        if ($sid <= 0 || $sName === '') {
            continue;
        }
        $sVal = (string)($row['setting_value'] ?? '');
        $layoutGroup = (string)($row['layout_group'] ?? 'default_layout');
        $revTs = trim((string)($row['revision_timestamp'] ?? ''));
        if ($revTs === '') {
            $revTs = date('Y-m-d H:i:s');
        }
        $stmt->execute([
            ':setting_id'         => $sid,
            ':setting_name'       => $sName,
            ':setting_value'      => $sVal,
            ':layout_group'       => $layoutGroup,
            ':revision_timestamp' => $revTs,
        ]);
        $upserted++;
    }

    $state = [
        'last_synced_at' => date('Y-m-d H:i:s'),
        'total_records'  => $upserted,
    ];
    ds_save_sync_state($state);

    return ['ok' => true, 'synced_count' => $upserted, 'sync_state' => $state];
}

$pdo = getDbConnection();
if (!$pdo) {
    ds_json_response(['status' => 'error', 'message' => 'Database connection failed.'], 500);
}

$action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? 'load')));

if ($action === 'load') {
    $syncFirst = !empty($_GET['sync']);
    $syncWarning = null;
    if ($syncFirst) {
        $syncRes = ds_sync_bd_to_local($pdo);
        if (empty($syncRes['ok'])) {
            $syncWarning = (string)($syncRes['message'] ?? 'Sync from Main BD failed.');
        }
    }

    $rows = $pdo->query("SELECT setting_id, setting_name, setting_value, layout_group, revision_timestamp FROM website_design_settings ORDER BY setting_id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $settings = [];
    $meta = [];
    foreach ($rows as $r) {
        $name = (string)$r['setting_name'];
        $settings[$name] = (string)($r['setting_value'] ?? '');
        $meta[$name] = [
            'setting_id'         => (int)$r['setting_id'],
            'layout_group'       => (string)($r['layout_group'] ?? 'default_layout'),
            'revision_timestamp' => (string)($r['revision_timestamp'] ?? ''),
        ];
    }

    $sidebars = [];
    try {
        $sidebars = $pdo->query("SELECT sidebar_id, name FROM sidebars WHERE active = 0 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable $e) {}

    $menus = [];
    try {
        $menus = $pdo->query("SELECT menu_id, menu_name, menu_title FROM menus ORDER BY menu_id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable $e) {}

    ds_json_response([
        'status'       => 'success',
        'settings'     => $settings,
        'meta'         => $meta,
        'sidebars'     => $sidebars,
        'menus'        => $menus,
        'sync_state'   => ds_get_sync_state(),
        'sync_warning' => $syncWarning,
    ]);
}

if ($action === 'sync_from_bd') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        ds_json_response(['status' => 'error', 'message' => 'POST method required.'], 405);
    }
    $csrf = (string)($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        ds_json_response(['status' => 'error', 'message' => 'Invalid CSRF token.'], 403);
    }

    $res = ds_sync_bd_to_local($pdo);
    if (empty($res['ok'])) {
        ds_json_response(['status' => 'error', 'message' => (string)($res['message'] ?? 'Sync failed.')], 502);
    }
    ds_json_response([
        'status'       => 'success',
        'message'      => 'Synchronized ' . (int)$res['synced_count'] . ' design settings from Main BD.',
        'synced_count' => (int)$res['synced_count'],
        'sync_state'   => $res['sync_state'],
    ]);
}

if ($action === 'save') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        ds_json_response(['status' => 'error', 'message' => 'POST method required.'], 405);
    }

    $rawBody = file_get_contents('php://input');
    $payload = $rawBody ? json_decode($rawBody, true) : $_POST;
    if (!is_array($payload)) {
        ds_json_response(['status' => 'error', 'message' => 'Invalid JSON payload.'], 400);
    }

    $csrf = (string)($payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        ds_json_response(['status' => 'error', 'message' => 'Invalid CSRF token.'], 403);
    }

    $changes = $payload['changes'] ?? [];
    $loadedRevs = is_array($payload['loaded_revisions'] ?? null) ? $payload['loaded_revisions'] : [];
    $forceOverwrite = !empty($payload['force']);

    if (!is_array($changes) || empty($changes)) {
        ds_json_response(['status' => 'success', 'message' => 'No changes detected. Nothing was overwritten.', 'updated' => []]);
    }

    $updated = [];
    $conflicts = [];
    $failed = [];

    $stLookup = $pdo->prepare("SELECT setting_id, setting_name, setting_value, layout_group, revision_timestamp FROM website_design_settings WHERE setting_name = ? LIMIT 1");
    $stLocalUpd = $pdo->prepare("UPDATE `website_design_settings` SET `setting_value` = ?, `revision_timestamp` = ? WHERE `setting_id` = ?");

    foreach ($changes as $sName => $newValue) {
        $sName = trim((string)$sName);
        if ($sName === '' || !preg_match('/^[a-zA-Z0-9_\-]+$/', $sName)) {
            $failed[$sName] = 'Invalid setting identifier.';
            continue;
        }

        $stLookup->execute([$sName]);
        $row = $stLookup->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $failed[$sName] = 'Unknown design setting.';
            continue;
        }

        $settingId = (int)$row['setting_id'];
        $layoutGroup = (string)($row['layout_group'] ?? 'default_layout');
        $newValStr = is_scalar($newValue) ? (string)$newValue : '';

        if ($newValStr === (string)($row['setting_value'] ?? '')) {
            continue;
        }

        // Check remote revision timestamp for conflict protection before updating
        if (!$forceOverwrite && isset($loadedRevs[$sName]) && $loadedRevs[$sName] !== '') {
            $remoteCheck = callBdApi('website_design_settings/get/' . $settingId, 'GET', [], 8);
            if (is_array($remoteCheck) && ($remoteCheck['status'] ?? '') === 'success' && !empty($remoteCheck['message'][0])) {
                $remoteRev = (string)($remoteCheck['message'][0]['revision_timestamp'] ?? '');
                if ($remoteRev !== '' && $remoteRev !== (string)$loadedRevs[$sName]) {
                    $conflicts[$sName] = [
                        'setting_id'       => $settingId,
                        'loaded_revision'  => (string)$loadedRevs[$sName],
                        'remote_revision'  => $remoteRev,
                        'remote_value'     => (string)($remoteCheck['message'][0]['setting_value'] ?? ''),
                    ];
                    continue;
                }
            }
        }

        // Update Main BD via authorized REST API
        $bdRes = callBdApi('website_design_settings/update', 'PUT', [
            'setting_id'    => (string)$settingId,
            'setting_name'  => $sName,
            'setting_value' => $newValStr,
            'layout_group'  => $layoutGroup,
        ], 10);

        if (!is_array($bdRes) || ($bdRes['status'] ?? '') !== 'success') {
            $errMsg = is_array($bdRes) ? ($bdRes['message'] ?? 'Main BD update failed.') : 'Main BD API unreachable.';
            $failed[$sName] = is_string($errMsg) ? $errMsg : json_encode($errMsg);
            continue;
        }

        // Read back from Main BD to confirm persistence and sync exact revision_timestamp locally
        $finalVal = $newValStr;
        $finalRev = date('Y-m-d H:i:s');
        $readback = callBdApi('website_design_settings/get/' . $settingId, 'GET', [], 8);
        if (is_array($readback) && ($readback['status'] ?? '') === 'success' && !empty($readback['message'][0])) {
            $finalVal = (string)($readback['message'][0]['setting_value'] ?? $newValStr);
            $finalRev = (string)($readback['message'][0]['revision_timestamp'] ?? $finalRev);
        }

        $stLocalUpd->execute([$finalVal, $finalRev, $settingId]);
        $updated[$sName] = [
            'setting_id'         => $settingId,
            'setting_value'      => $finalVal,
            'revision_timestamp' => $finalRev,
        ];
    }

    if (!empty($updated)) {
        callBdApi('website_settings/refreshCache', 'POST', [], 8);
        ds_save_sync_state([
            'last_synced_at' => date('Y-m-d H:i:s'),
            'total_records'  => (int)$pdo->query("SELECT COUNT(*) FROM website_design_settings")->fetchColumn(),
        ]);
    }

    if (!empty($conflicts) && empty($updated) && empty($failed)) {
        ds_json_response([
            'status'    => 'conflict',
            'message'   => 'One or more settings were modified on Main BD since you loaded this page.',
            'conflicts' => $conflicts,
        ], 409);
    }

    if (!empty($failed)) {
        ds_json_response([
            'status'    => empty($updated) ? 'error' : 'partial',
            'message'   => empty($updated) ? 'Failed to save changes to Main BD.' : 'Some settings saved, while others failed.',
            'updated'   => $updated,
            'conflicts' => $conflicts,
            'failed'    => $failed,
        ], empty($updated) ? 502 : 207);
    }

    ds_json_response([
        'status'    => 'success',
        'message'   => 'Saved and synchronized ' . count($updated) . ' changed setting(s) with Main BD.',
        'updated'   => $updated,
        'conflicts' => $conflicts,
    ]);
}

if ($action === 'media_list') {
    $items = [];
    $imgDirs = [
        __DIR__ . '/images'                => '/images',
        __DIR__ . '/images/design-uploads' => '/images/design-uploads',
    ];
    foreach ($imgDirs as $dirPath => $webPrefix) {
        if (!is_dir($dirPath)) {
            continue;
        }
        $files = @scandir($dirPath) ?: [];
        foreach ($files as $f) {
            if ($f === '.' || $f === '..') continue;
            $full = $dirPath . '/' . $f;
            if (!is_file($full)) continue;
            if (!preg_match('/\.(jpe?g|png|gif|webp|svg)$/i', $f)) continue;
            $items[] = [
                'name' => $f,
                'path' => $webPrefix . '/' . $f,
                'url'  => ds_site_base_path() . $webPrefix . '/' . $f,
            ];
        }
    }

    // Include synchronized Main BD image paths from website_design_settings
    $seen = array_column($items, 'path');
    $stImg = $pdo->query("SELECT setting_value FROM website_design_settings WHERE setting_value LIKE '%/images/%' OR setting_value LIKE '%/uploads/%'");
    if ($stImg) {
        while ($val = $stImg->fetchColumn()) {
            $val = trim((string)$val);
            if ($val !== '' && preg_match('/\.(jpe?g|png|gif|webp|svg)$/i', $val) && !in_array($val, $seen, true)) {
                $seen[] = $val;
                $preview = (preg_match('#^https?://#i', $val)) ? $val : (rtrim((string)BD_PUBLIC_URL, '/') . '/' . ltrim($val, '/'));
                $items[] = [
                    'name' => basename($val),
                    'path' => $val,
                    'url'  => $preview,
                ];
            }
        }
    }

    ds_json_response(['status' => 'success', 'items' => $items]);
}

if ($action === 'media_upload') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        ds_json_response(['status' => 'error', 'message' => 'POST method required.'], 405);
    }
    $csrf = (string)($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $csrf)) {
        ds_json_response(['status' => 'error', 'message' => 'Invalid CSRF token.'], 403);
    }
    if (empty($_FILES['image']) || !is_uploaded_file($_FILES['image']['tmp_name'])) {
        ds_json_response(['status' => 'error', 'message' => 'No image file uploaded.'], 400);
    }

    $file = $_FILES['image'];
    if ((int)$file['size'] > 5 * 1024 * 1024) {
        ds_json_response(['status' => 'error', 'message' => 'Image must be 5 MB or smaller.'], 400);
    }

    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) {
        ds_json_response(['status' => 'error', 'message' => 'Unsupported image type. Allowed: JPG, PNG, GIF, WEBP, SVG.'], 400);
    }

    $uploadDir = __DIR__ . '/images/design-uploads';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    $fileHash = @hash_file('sha256', (string)$file['tmp_name']) ?: '';
    $safeName = $fileHash !== ''
        ? ('ds_' . substr($fileHash, 0, 16) . '.' . $ext)
        : ('ds_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext);
    $dest = $uploadDir . '/' . $safeName;
    if (!is_file($dest)) {
        if (!@move_uploaded_file($file['tmp_name'], $dest)) {
            ds_json_response(['status' => 'error', 'message' => 'Failed to save uploaded image locally.'], 500);
        }
    }

    $relPath = '/images/design-uploads/' . $safeName;
    $localUrl = ds_site_base_path() . $relPath;
    $syncMap = ds_get_media_sync_map();

    if ($fileHash !== '' && isset($syncMap[$safeName]) && !empty($syncMap[$safeName]['bd_synced']) && ($syncMap[$safeName]['sha256'] ?? '') === $fileHash) {
        ds_json_response([
            'status'       => 'success',
            'path'         => $relPath,
            'url'          => $localUrl,
            'remote_url'   => (string)($syncMap[$safeName]['bd_url'] ?? (rtrim((string)BD_PUBLIC_URL, '/') . $relPath)),
            'bd_synced'    => true,
            'deduplicated' => true,
        ]);
    }

    $bdRes = ds_upload_media_to_bd($dest, $safeName, $ext);
    if (empty($bdRes['ok'])) {
        ds_json_response([
            'status'    => 'error',
            'message'   => 'Image saved locally, but Main BD synchronization failed: ' . (string)($bdRes['message'] ?? 'Unknown error'),
            'path'      => $relPath,
            'url'       => $localUrl,
            'bd_synced' => false,
        ], 502);
    }

    if ($fileHash !== '') {
        $syncMap[$safeName] = [
            'sha256'    => $fileHash,
            'path'      => $relPath,
            'bd_synced' => true,
            'bd_url'    => (string)$bdRes['url'],
            'synced_at' => date('Y-m-d H:i:s'),
        ];
        ds_save_media_sync_map($syncMap);
    }

    ds_json_response([
        'status'       => 'success',
        'path'         => $relPath,
        'url'          => $localUrl,
        'remote_url'   => (string)$bdRes['url'],
        'bd_synced'    => true,
        'deduplicated' => false,
    ]);
}

ds_json_response(['status' => 'error', 'message' => 'Unsupported action.'], 400);
