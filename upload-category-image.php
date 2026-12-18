<?php
// upload-category-image.php - Upload, store, save to DB, and synchronize Homepage Images for Member Categories
declare(strict_types=1);

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/widgets_upload_service.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (ob_get_length()) ob_clean();
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST method required']);
    exit;
}

try {
    $pdo = getDbConnection();
    if (!$pdo) {
        throw new RuntimeException('Database connection failed.');
    }

    $id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
    $level = isset($_POST['level']) ? strtolower(trim((string)$_POST['level'])) : 'top';
    $action = isset($_POST['action']) ? strtolower(trim((string)$_POST['action'])) : 'upload';

    if ($id <= 0) {
        throw new InvalidArgumentException('Invalid Category ID.');
    }

    if (!in_array($level, ['top', 'sub', 'subsub'], true)) {
        throw new InvalidArgumentException('Invalid category level. Must be top, sub, or subsub.');
    }

    // Map level to Widgets Upload target type and storage folder
    $targetTypeMap = [
        'top'    => 'category_top_image',
        'sub'    => 'category_sub_image',
        'subsub' => 'category_subsub_image'
    ];
    $folderMap = [
        'top'    => 'top-categories',
        'sub'    => 'sub-categories',
        'subsub' => 'sub-sub-categories'
    ];

    $targetType = $targetTypeMap[$level];
    $folderName = $folderMap[$level];
    $targetDir = __DIR__ . '/images/member-categories/' . $folderName;

    if (!is_dir($targetDir)) {
        if (!@mkdir($targetDir, 0777, true) && !is_dir($targetDir)) {
            throw new RuntimeException("Failed to create storage directory for {$level}-level images.");
        }
    }

    // Verify category exists in database
    if ($level === 'top') {
        $stmtChk = $pdo->prepare("SELECT profession_id, image FROM `list_professions` WHERE `profession_id` = :id LIMIT 1");
        $stmtChk->execute([':id' => $id]);
        $catRow = $stmtChk->fetch(PDO::FETCH_ASSOC);
        if (!$catRow) {
            throw new RuntimeException("Top-level category ID {$id} not found in database.");
        }
        $existingImage = $catRow['image'] ?? '';
        $metaId = 0;
    } else {
        $stmtChk = $pdo->prepare("
            SELECT s.service_id, s.image, um.value AS meta_value, um.meta_id 
            FROM `list_services` s
            LEFT JOIN `users_meta` um ON um.database = 'list_services' AND um.database_id = s.service_id AND um.key = 'image'
            WHERE s.service_id = :id 
            LIMIT 1
        ");
        $stmtChk->execute([':id' => $id]);
        $catRow = $stmtChk->fetch(PDO::FETCH_ASSOC);
        if (!$catRow) {
            throw new RuntimeException("Category ID {$id} not found in database.");
        }
        $existingImage = !empty($catRow['meta_value']) ? $catRow['meta_value'] : ($catRow['image'] ?? '');
        $metaId = (int)($catRow['meta_id'] ?? 0);
    }

    // ----------------------------------------------------
    // ACTION: REMOVE IMAGE
    // ----------------------------------------------------
    if ($action === 'remove') {
        $extraParams = [];
        if ($level === 'top') {
            $extraParams['profession_id'] = (string)$id;
        } else {
            $extraParams['service_id'] = (string)$id;
        }

        // 1. Delete file and clear category image remotely in Brilliant Directories
        $oldFn = !empty($existingImage) ? basename($existingImage) : '';
        $deleteResult = null;
        try {
            $deleteResult = WidgetsUploadService::deleteFile($targetType, $oldFn, $extraParams);
        } catch (Throwable $e) {
            // Fallback direct local deletion if file exists locally
            if (!empty($oldFn)) {
                $localOld = $targetDir . '/' . $oldFn;
                if (is_file($localOld)) @unlink($localOld);
            }
            $deleteResult = [
                'status'  => 'error',
                'message' => $e->getMessage()
            ];
        }

        // Verify BD sync did not fail if BD is configured
        if (!empty(BD_API_KEY)) {
            $bdOk = !empty($deleteResult['db_cleared_remote']) 
                || (!empty($deleteResult['remote_response']['status']) && $deleteResult['remote_response']['status'] === 'success');
            if (!$bdOk) {
                $bdErrMsg = $deleteResult['remote_response']['message'] ?? ($deleteResult['message'] ?? 'Failed to synchronize category image removal with Brilliant Directories.');
                if (ob_get_length()) ob_clean();
                http_response_code(502);
                echo json_encode([
                    'status'        => 'error',
                    'message'       => 'Brilliant Directories API Sync Error: ' . $bdErrMsg,
                    'level'         => $level,
                    'category_id'   => $id,
                    'delete_result' => $deleteResult
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        // 2. Clear image in Localhost Database
        if ($level === 'top') {
            $stmtUpd = $pdo->prepare("UPDATE `list_professions` SET `image` = '', `revision_timestamp` = NOW() WHERE `profession_id` = :id");
            $stmtUpd->execute([':id' => $id]);

            // 3. Additional REST API sync to ensure all BD endpoints register the update
            $bdRes = callBdApi('/list_professions/update', 'PUT', [
                'profession_id' => $id,
                'image'         => ''
            ]);
        } else {
            // Sub-Level or Sub-Sub-Level: update users_meta and list_services
            $stmtMeta = $pdo->prepare("UPDATE `users_meta` SET `value` = '', `revision_timestamp` = NOW() WHERE `database` = 'list_services' AND `database_id` = :id AND `key` = 'image'");
            $stmtMeta->execute([':id' => $id]);

            $stmtServ = $pdo->prepare("UPDATE `list_services` SET `image` = '', `revision_timestamp` = NOW() WHERE `service_id` = :id");
            $stmtServ->execute([':id' => $id]);

            // 3. Additional REST API sync
            if ($metaId > 0) {
                callBdApi('/users_meta/update', 'PUT', [
                    'meta_id' => $metaId,
                    'value'   => ''
                ]);
            }
            $bdRes = callBdApi('/list_services/update', 'PUT', [
                'service_id' => $id,
                'image'      => ''
            ]);
        }

        @callBdApi('/cache/refresh', 'POST', ['scope' => 'all']);

        if (ob_get_length()) ob_clean();
        echo json_encode([
            'status'         => 'success',
            'message'        => 'Homepage image removed and synchronized with Brilliant Directories successfully!',
            'level'          => $level,
            'category_id'    => $id,
            'bd_response'    => $bdRes ?? null,
            'sync_details'   => $deleteResult
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ----------------------------------------------------
    // ACTION: UPLOAD IMAGE (Using Widgets Upload Reference Service)
    // ----------------------------------------------------
    if (empty($_FILES['image']) || !is_array($_FILES['image'])) {
        throw new InvalidArgumentException('No image file was received for upload.');
    }

    // Clean up old file if replacing
    if (!empty($existingImage)) {
        $oldFn = basename($existingImage);
        try {
            WidgetsUploadService::deleteFile($targetType, $oldFn);
        } catch (Throwable $e) {}
    }

    // Prepare upload parameters for WidgetsUploadService
    $uploadParams = [
        'type'          => $targetType,
        'apply_setting' => '1',
        'sync_live'     => '1',
        'name_prefix'   => "cat_{$level}_{$id}"
    ];

    if ($level === 'top') {
        $uploadParams['profession_id'] = (string)$id;
    } else {
        $uploadParams['service_id'] = (string)$id;
    }

    // Process upload via WidgetsUploadService:
    // - Validates size, extension, MIME, raster format
    // - Saves file locally to /images/member-categories/{folder}/
    // - Updates localhost DB (list_professions.image or list_services.image + users_meta)
    // - Calls live BD Cloud widget (BDGS-CAU-ImageUpload) to save physical file on BD server & update BD database
    // - Flushes live cache
    $uploadResult = WidgetsUploadService::processUpload($uploadParams, $_FILES['image']);

    if (($uploadResult['status'] ?? '') !== 'success') {
        throw new RuntimeException($uploadResult['message'] ?? 'Upload processing failed.');
    }

    $dbImagePath = $uploadResult['path']; // e.g. /images/member-categories/top-categories/cat_top_1_xxx.png
    $webImageUrl = '/CloneBD-Site-58413' . $dbImagePath;
    $remoteUrl   = $uploadResult['remote_url'] ?? ('https://stitchshe.directoryup.com' . $dbImagePath);
    $newFileName = $uploadResult['file'];

    // Additional dual-sync via standard BD REST APIs to ensure all cache layers are populated
    $bdResponse = null;
    if ($level === 'top') {
        $bdResponse = callBdApi('/list_professions/update', 'PUT', [
            'profession_id' => $id,
            'image'         => $dbImagePath
        ]);
    } else {
        // For sub/subsub, ensure BD API users_meta record is updated/created
        $bdMetaRes = null;
        if ($metaId > 0) {
            $bdMetaRes = callBdApi('/users_meta/update', 'PUT', [
                'meta_id' => $metaId,
                'value'   => $dbImagePath
            ]);
        }
        if (empty($bdMetaRes) || (isset($bdMetaRes['status']) && $bdMetaRes['status'] !== 'success')) {
            $bdMetaRes = callBdApi('/users_meta/create', 'POST', [
                'database'    => 'list_services',
                'database_id' => $id,
                'key'         => 'image',
                'value'       => $dbImagePath
            ]);
            if (!empty($bdMetaRes['message']['meta_id'])) {
                $newMetaId = (int)$bdMetaRes['message']['meta_id'];
                if ($newMetaId > 0) {
                    try {
                        $pdo->prepare("UPDATE `users_meta` SET `meta_id` = :bd_id WHERE `database` = 'list_services' AND `database_id` = :sid AND `key` = 'image'")
                            ->execute([':bd_id' => $newMetaId, ':sid' => $id]);
                    } catch (Throwable $e) {}
                }
            }
        }

        $bdServRes = callBdApi('/list_services/update', 'PUT', [
            'service_id' => $id,
            'image'      => $dbImagePath
        ]);

        $bdResponse = [
            'users_meta'    => $bdMetaRes,
            'list_services' => $bdServRes
        ];
    }

    if (ob_get_length()) ob_clean();
    echo json_encode([
        'status'         => 'success',
        'message'        => 'Homepage image uploaded and synchronized with Brilliant Directories successfully!',
        'image_url'      => $webImageUrl,
        'image_path'     => $dbImagePath,
        'remote_url'     => $remoteUrl,
        'filename'       => $newFileName,
        'level'          => $level,
        'category_id'    => $id,
        'upload_details' => $uploadResult,
        'bd_response'    => $bdResponse
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}
