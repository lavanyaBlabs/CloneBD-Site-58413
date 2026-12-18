<?php
// cron-sync.php - Server-Side Background Synchronization Engine (BD Cloud <-> Local MySQL)
declare(strict_types=1);

// CLI or Cron Execution with secret authorization for HTTP
if (php_sapi_name() !== 'cli') {
    require_once __DIR__ . '/config.php';
    $authSecret = $_GET['secret'] ?? ($_SERVER['HTTP_X_SYNC_SECRET'] ?? '');
    $validSecret = getenv('BD_UPLOAD_SECRET') ?: 'bdforge-8976bfccd0d479204fa996dca79b54b871e01cfce2c96c61';
    if (!hash_equals($validSecret, (string)$authSecret) && empty($_SESSION['admin_logged_in'])) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Valid sync secret or admin session required.']);
        exit;
    }
} else {
    require_once __DIR__ . '/config.php';
}

require_once __DIR__ . '/api-membership-plans.php';
require_once __DIR__ . '/api-email-templates.php';
require_once __DIR__ . '/api-contact-form.php';

$startTime = microtime(true);

// Prevent concurrent cron-sync runs
$lockFilePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'clonebd_cron_sync.lock';
$lockHandle = @fopen($lockFilePath, 'c+');
if ($lockHandle && !@flock($lockHandle, LOCK_EX | LOCK_NB)) {
    @fclose($lockHandle);
    $busyMsg = 'Synchronization already in progress.';
    if (php_sapi_name() === 'cli') {
        echo "[" . date('Y-m-d H:i:s') . "] {$busyMsg}\n";
        exit(0);
    }
    http_response_code(409);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'busy', 'message' => $busyMsg]);
    exit;
}

$pdo = getDbConnection();

if (!$pdo) {
    $err = 'Database connection failed: cannot run background sync.';
    if (php_sapi_name() === 'cli') {
        fwrite(STDERR, "[ERROR] $err\n");
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => $err]);
    exit;
}

$results = [
    'timestamp' => date('Y-m-d H:i:s'),
    'members' => null,
    'categories' => null,
    'membership_plans' => null,
    'email_templates' => null,
    'events' => null,
    'properties' => null,
    'execution_time_seconds' => 0
];

// 0. Sync Members (Main BD -> Localhost users_data)
try {
    if (function_exists('syncBdUsersFromApi')) {
        $results['members'] = syncBdUsersFromApi($pdo);
    }
} catch (\Throwable $e) {
    $results['members'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 1. Sync Categories & Services
try {
    if (function_exists('syncBdCategoriesToLocalDb')) {
        $results['categories'] = syncBdCategoriesToLocalDb();
    }
} catch (\Throwable $e) {
    $results['categories'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 2. Sync Membership Plans
try {
    if (function_exists('mp_sync_plans_from_bd')) {
        $results['membership_plans'] = mp_sync_plans_from_bd($pdo);
    }
} catch (\Throwable $e) {
    $results['membership_plans'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 3. Sync Email Templates
try {
    if (function_exists('syncEmailTemplatesFromBdApi')) {
        $results['email_templates'] = syncEmailTemplatesFromBdApi($pdo);
    }
} catch (\Throwable $e) {
    $results['email_templates'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 4. Sync Events
try {
    if (function_exists('syncEventsWithBdApi')) {
        $results['events'] = syncEventsWithBdApi($pdo, 0);
    }
} catch (\Throwable $e) {
    $results['events'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 5. Sync Properties
try {
    if (function_exists('syncPropertiesWithBdApi')) {
        $results['properties'] = syncPropertiesWithBdApi($pdo, 0);
    }
} catch (\Throwable $e) {
    $results['properties'] = ['status' => 'error', 'message' => $e->getMessage()];
}

// 6. Sync Member Posts (Videos, Products, Photo Albums, Classifieds, Audio Files)
try {
    if (function_exists('syncAllMemberPostsWithBdApi')) {
        $results['member_posts'] = syncAllMemberPostsWithBdApi($pdo, 0);
    }
} catch (\Throwable $e) {
    $results['member_posts'] = ['status' => 'error', 'message' => $e->getMessage()];
}

$results['execution_time_seconds'] = round(microtime(true) - $startTime, 3);

if (isset($lockHandle) && is_resource($lockHandle)) {
    @flock($lockHandle, LOCK_UN);
    @fclose($lockHandle);
}

// Output log / response
if (php_sapi_name() === 'cli') {
    echo "[" . $results['timestamp'] . "] Background sync completed in " . $results['execution_time_seconds'] . "s\n";
    echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
} else {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'success', 'data' => $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}
