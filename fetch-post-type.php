<?php
// fetch-post-type.php - API Endpoint to fetch and sync live Post Type settings from Brilliant Directories API to localhost admin & database
declare(strict_types=1);

require_once __DIR__ . '/config.php';
$isPublicRead = isset($_GET['data_id']) && (isset($_GET['public']) || (isset($_GET['action']) && in_array(strtolower((string)$_GET['action']), ['get_settings', 'view_setting'], true)));
if (!$isPublicRead) {
    requireAdminSession(true);
} else {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}

header('Content-Type: application/json; charset=utf-8');

function jsonResponse(int $statusCode, array $data): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$action = strtolower(trim((string)($_REQUEST['action'] ?? $_GET['action'] ?? $_POST['action'] ?? '')));
$dataIdParam = trim((string)($_REQUEST['data_id'] ?? $_GET['data_id'] ?? $_POST['data_id'] ?? ''));

// Handle Code Template Request
$templateDataId = (int)($_REQUEST['template_data_id'] ?? 0);
if ($templateDataId > 0) {
    $tpl = getPostTypeCodeTemplateById($templateDataId);
    if (!$tpl) {
        jsonResponse(404, [
            'status'  => 'error',
            'message' => 'Code template not found for post type ID ' . $templateDataId
        ]);
    }
    jsonResponse(200, [
        'status'   => 'success',
        'template' => $tpl
    ]);
}

// Handle Revision Request
$revisionDataId = (int)($_REQUEST['revision_data_id'] ?? 0);
$revisionId = trim((string)($_REQUEST['revision_id'] ?? ''));
if ($revisionDataId > 0) {
    $revs = getPostTypeRevisions($revisionDataId);
    if ($revisionId !== '') {
        foreach ($revs as $rev) {
            if (($rev['revision_id'] ?? '') === $revisionId) {
                jsonResponse(200, [
                    'status'   => 'success',
                    'revision' => $rev
                ]);
            }
        }
        jsonResponse(404, [
            'status'  => 'error',
            'message' => 'Revision snapshot not found.'
        ]);
    }
    jsonResponse(200, [
        'status'    => 'success',
        'revisions' => $revs
    ]);
}

// Handle BD -> Localhost Sync All Post Types
if ($action === 'sync_all' || !empty($_REQUEST['sync_all']) || $dataIdParam === 'all') {
    $cats = fetchBdApiCategories();
    if (!$cats || !is_array($cats)) {
        jsonResponse(502, [
            'status'  => 'error',
            'message' => 'Failed to fetch categories from Brilliant Directories API. Please check your API connection and credentials.'
        ]);
    }

    $synced = [];
    foreach ($cats as $cat) {
        $cId = (int)($cat['data_id'] ?? 0);
        if ($cId > 0) {
            syncBdDataToLocalDb($cat, $cId);
            $synced[] = [
                'data_id'       => $cId,
                'data_name'     => $cat['data_name'] ?? '',
                'data_filename' => $cat['data_filename'] ?? '',
                'form_name'     => $cat['form_name'] ?? ''
            ];
        }
    }

    jsonResponse(200, [
        'status'     => 'success',
        'message'    => 'Successfully synced ' . count($synced) . ' post types from Brilliant Directories to localhost database!',
        'count'      => count($synced),
        'categories' => $synced
    ]);
}

// Handle Single Post Type Sync / Fetch
$dataId = (int)($dataIdParam !== '' ? $dataIdParam : ($_REQUEST['myid'] ?? $_GET['myid'] ?? $_POST['myid'] ?? BD_POST_TYPE_ID));
if ($dataId <= 0) {
    $dataId = BD_POST_TYPE_ID;
}

if ($isPublicRead || $action === 'get_settings' || $action === 'view_setting') {
    $settings = getSavedSettings($dataId, false);
    if (!empty($settings['data_name'])) {
        jsonResponse(200, [
            'status'    => 'success',
            'message'   => 'Fetched post settings from local database.',
            'data_id'   => $dataId,
            'data_name' => $settings['data_name'],
            'settings'  => $settings,
            'source'    => 'local_database'
        ]);
    }
}

// 1. Fetch live data from Brilliant Directories Cloud API & sync to localhost database
$apiRow = fetchBdApiPostType($dataId);

if ($apiRow) {
    // 2. Retrieve fully consolidated saved settings (with live API sync)
    $settings = getSavedSettings($dataId, true);

    jsonResponse(200, [
        'status'    => 'success',
        'message'   => 'Successfully fetched latest post settings for "' . ($apiRow['data_name'] ?? ('ID ' . $dataId)) . '" from Brilliant Directories API and synced to local database.',
        'data_id'   => $dataId,
        'data_name' => $apiRow['data_name'] ?? '',
        'settings'  => $settings,
        'source'    => 'bd_api'
    ]);
}

// Fallback: If external BD API is unreachable or offline, retrieve directly from local database
$settings = getSavedSettings($dataId, false);
if (!empty($settings['data_name'])) {
    jsonResponse(200, [
        'status'    => 'success',
        'message'   => 'Fetched post settings for "' . $settings['data_name'] . '" from local database.',
        'data_id'   => $dataId,
        'data_name' => $settings['data_name'],
        'settings'  => $settings,
        'source'    => 'local_database'
    ]);
}

jsonResponse(502, [
    'status'  => 'error',
    'message' => 'Failed to fetch post settings from Brilliant Directories API for post type ID ' . $dataId . '. Check API connection and credentials.'
]);
