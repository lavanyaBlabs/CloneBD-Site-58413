<?php
// api-widgets-upload.php - REST/AJAX API Endpoint for Widgets Upload Functionality
declare(strict_types=1);

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/widgets_upload_service.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

// Parse request data from JSON body or standard $_POST
$in = $_POST;
$rawBody = file_get_contents('php://input');
if (empty($in) && !empty($rawBody)) {
    $maybeJson = json_decode($rawBody, true);
    if (is_array($maybeJson)) {
        $in = $maybeJson;
    }
}

// Support action via $_GET or input payload
$action = strtolower(trim((string)($in['action'] ?? ($_GET['action'] ?? 'upload'))));

try {
    switch ($action) {
        case 'ping':
            $secret = !empty($in['secret']) ? (string)$in['secret'] : (defined('BD_UPLOAD_SECRET') ? BD_UPLOAD_SECRET : null);
            $siteUrl = !empty($in['site_url']) ? (string)$in['site_url'] : (defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : null);
            $res = WidgetsUploadService::pingLiveWidget($secret, $siteUrl);
            if (ob_get_length()) ob_clean();
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;

        case 'get_registry':
        case 'catalog':
            $summary = WidgetsUploadService::getCatalogSummary();
            if (ob_get_length()) ob_clean();
            echo json_encode([
                'status' => 'success',
                'data'   => $summary
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;

        case 'get_image_settings':
        case 'image_settings':
            $settings = WidgetsUploadService::getImageSettings();
            if (ob_get_length()) ob_clean();
            echo json_encode([
                'status'  => 'success',
                'message' => $settings
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;

        case 'deploy':
        case 'deploy_widget':
            $secret = !empty($in['secret']) ? (string)$in['secret'] : null;
            $res = WidgetsUploadService::deployWidget($secret);
            if (ob_get_length()) ob_clean();
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;

        case 'undeploy':
        case 'undeploy_widget':
            $res = WidgetsUploadService::undeployWidget();
            if (ob_get_length()) ob_clean();
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;

        case 'site_info':
            $pdo = getDbConnection();
            $dbConnected = ($pdo !== null);
            $tableCounts = [];
            if ($pdo) {
                try {
                    $chkTables = ['data_widgets', 'website_settings', 'website_design_settings', 'users_photo', 'users_data', 'list_professions', 'list_services'];
                    foreach ($chkTables as $t) {
                        $tableCounts[$t] = (int)$pdo->query("SELECT count(*) FROM `{$t}`")->fetchColumn();
                    }
                } catch (Throwable $e) {}
            }

            $liveInfo = null;
            if (!empty(BD_API_KEY)) {
                $liveInfo = callBdApi('/general_settings/get');
            }

            if (ob_get_length()) ob_clean();
            echo json_encode([
                'status'        => 'success',
                'db_connected'  => $dbConnected,
                'db_name'       => DB_NAME,
                'table_counts'  => $tableCounts,
                'bd_api_key_set'=> !empty(BD_API_KEY),
                'bd_base_url'   => defined('BD_BASE_URL') ? BD_BASE_URL : null,
                'bd_public_url' => defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : null,
                'live_settings' => $liveInfo
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;

        case 'delete_file':
            $type = (string)($in['type'] ?? 'generic_file');
            $file = (string)($in['file'] ?? ($in['filename'] ?? ''));
            if (empty($file)) {
                throw new InvalidArgumentException("Filename ('file') is required to delete");
            }
            $res = WidgetsUploadService::deleteFile($type, $file);
            if (ob_get_length()) ob_clean();
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;

        case 'verify':
        case 'verify_file':
            $path = (string)($in['path'] ?? ($in['file'] ?? ''));
            if (empty($path)) {
                throw new InvalidArgumentException("Path is required for verification");
            }
            $res = WidgetsUploadService::verifyFile($path);
            if (ob_get_length()) ob_clean();
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;

        case 'upload':
        default:
            $fileData = null;
            if (isset($_FILES['image_file'])) {
                $fileData = $_FILES['image_file'];
            } elseif (isset($_FILES['file'])) {
                $fileData = $_FILES['file'];
            } elseif (isset($_FILES['image'])) {
                $fileData = $_FILES['image'];
            }

            $res = WidgetsUploadService::processUpload($in, $fileData);
            if (ob_get_length()) ob_clean();
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;
    }

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(400);
    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage(),
        'action'  => $action
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}
