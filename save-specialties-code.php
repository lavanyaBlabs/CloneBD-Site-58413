<?php
// save-specialties-code.php - Two-way Synchronization between Localhost Database and Brilliant Directories Cloud API for Member Specialties (data_id = 2)
declare(strict_types=1);

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

// ==============================================================
// 1. GET: Fetch latest data from Brilliant Directories Cloud API
// and sync into local MySQL database (data_categories)
// ==============================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $apiData = null;
        if (!empty(BD_API_KEY)) {
            $apiData = fetchBdApiPostType(2);
        }

        $pdo = getDbConnection();
        if (!$apiData && $pdo) {
            $stmt = $pdo->query("SELECT * FROM `data_categories` WHERE `data_id` = 2 OR `data_name` LIKE '%Specialties%' LIMIT 1");
            $apiData = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
        }

        if (!$apiData) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Post Type data_id=2 not found'
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'status' => 'success',
            'data'   => [
                'data_id'                => (int)($apiData['data_id'] ?? 2),
                'data_name'              => $apiData['data_name'] ?? 'Member Specialties-1',
                'profile_tab'            => $apiData['profile_tab'] ?? '%%Service%%',
                'profile_display_order'  => (int)($apiData['profile_display_order'] ?? 2),
                'profile_per_page'       => (int)($apiData['profile_per_page'] ?? 9999),
                'profile_header'         => $apiData['profile_header'] ?? '',
                'profile_results_layout' => $apiData['profile_results_layout'] ?? '',
                'profile_footer'         => $apiData['profile_footer'] ?? ''
            ]
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Error fetching: ' . $e->getMessage()
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// ==============================================================
// 2. POST: Save changes to Localhost DB AND Brilliant Directories
// Cloud API (Two-Way Sync)
// ==============================================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'GET or POST method required']);
    exit;
}

try {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?? $_POST;

    $pdo = getDbConnection();
    if (!$pdo) {
        throw new Exception('Database connection failed');
    }

    $postTypeName = trim((string)($data['data_name'] ?? ''));
    if ($postTypeName === '') {
        $postTypeName = 'Member Specialties-1';
    }
    $tabTitle   = trim((string)($data['profile_tab'] ?? '%%Service%%'));
    $tabOrder   = (int)($data['profile_display_order'] ?? 2);
    $perPage    = (int)($data['profile_per_page'] ?? 9999);
    $headerCode = (string)($data['profile_header'] ?? '');
    $loopCode   = (string)($data['profile_results_layout'] ?? '');
    $footerCode = (string)($data['profile_footer'] ?? '');

    // -------------------------------------------------------------
    // STEP 1: SAVE TO LOCAL MYSQL DATABASE (data_categories)
    // -------------------------------------------------------------
    $stmt = $pdo->prepare("
        UPDATE `data_categories` SET
            `data_name`              = :data_name,
            `profile_tab`            = :profile_tab,
            `profile_display_order`  = :profile_display_order,
            `profile_per_page`       = :profile_per_page,
            `profile_header`         = :profile_header,
            `profile_results_layout` = :profile_results_layout,
            `profile_footer`         = :profile_footer,
            `revision_timestamp`     = NOW()
        WHERE `data_id` = 2 OR `data_name` = 'Member Specialties' OR `data_name` = 'Member Specialties-1'
    ");

    $stmt->execute([
        ':data_name'              => $postTypeName,
        ':profile_tab'            => $tabTitle,
        ':profile_display_order'  => $tabOrder,
        ':profile_per_page'       => $perPage,
        ':profile_header'         => $headerCode,
        ':profile_results_layout' => $loopCode,
        ':profile_footer'         => $footerCode
    ]);

    // If row did not exist locally, insert it
    if ($stmt->rowCount() === 0) {
        $chkExist = $pdo->prepare("SELECT COUNT(*) FROM `data_categories` WHERE `data_id` = 2");
        $chkExist->execute();
        if ((int)$chkExist->fetchColumn() === 0) {
            $ins = $pdo->prepare("INSERT INTO `data_categories` (`data_id`, `data_name`, `profile_tab`, `profile_display_order`, `profile_per_page`, `profile_header`, `profile_results_layout`, `profile_footer`, `revision_timestamp`) VALUES (2, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $ins->execute([$postTypeName, $tabTitle, $tabOrder, $perPage, $headerCode, $loopCode, $footerCode]);
        }
    }

    $localDbUpdated = true;

    // -------------------------------------------------------------
    // STEP 2: UPDATE LIVE BRILLIANT DIRECTORIES CLOUD API
    // (PUT /api/v2/data_categories/update)
    // -------------------------------------------------------------
    $bdApiUpdated = false;
    $bdApiResponse = null;
    $bdApiError = null;

    if (!empty(BD_API_KEY)) {
        $bdUrl = rtrim(BD_BASE_URL, '/') . '/data_categories/update';

        $bdPayload = [
            'data_id'                => 2,
            'data_name'              => $postTypeName,
            'profile_tab'            => $tabTitle,
            'profile_display_order'  => (string)$tabOrder,
            'profile_per_page'       => (string)$perPage,
            'profile_header'         => $headerCode,
            'profile_results_layout' => $loopCode,
            'profile_footer'         => $footerCode
        ];

        $ch = curl_init($bdUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => 'PUT',
            CURLOPT_POSTFIELDS     => http_build_query($bdPayload),
            CURLOPT_HTTPHEADER     => [
                'X-Api-Key: ' . BD_API_KEY,
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json'
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => false
        ]);

        $rawResponse = curl_exec($ch);
        $bdApiError = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode((string)$rawResponse, true);
        $bdApiResponse = $decoded ?: $rawResponse;
        $bdApiUpdated = ($httpCode >= 200 && $httpCode < 300) && (($decoded['status'] ?? '') === 'success' || !empty($decoded));

        // If BD returned updated data, sync it back into local DB
        if ($bdApiUpdated && isset($decoded['message']) && is_array($decoded['message'])) {
            syncBdDataToLocalDb($decoded['message'], 2);
        }
    }

    echo json_encode([
        'status'           => 'success',
        'message'          => $bdApiUpdated
            ? 'Post Type changes saved to Localhost DB and Brilliant Directories Live Cloud DB successfully!'
            : 'Post Type saved to Localhost DB. (BD Cloud API: ' . ($bdApiError ?: 'Key not set or pending') . ')',
        'local_db_updated' => $localDbUpdated,
        'bd_cloud_synced'  => $bdApiUpdated,
        'data_name'        => $postTypeName,
        'bd_response'      => $bdApiResponse
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Failed to save: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
