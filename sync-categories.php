<?php
// sync-categories.php - Synchronize categories (list_professions, list_services, rel_services, users_data) between Brilliant Directories and Local Database
declare(strict_types=1);

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $stats = syncBdCategoriesToLocalDb();
    $categories = getLocalCategoriesData();

    if (isset($stats['status']) && $stats['status'] === 'error') {
        if (ob_get_length()) {
            ob_clean();
        }
        echo json_encode([
            'status' => 'error',
            'message' => 'Sync failed: ' . ($stats['message'] ?? 'Database connection or operation failed'),
            'stats' => $stats,
            'categories' => $categories
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (ob_get_length()) {
        ob_clean();
    }
    echo json_encode([
        'status' => 'success',
        'message' => 'Successfully synchronized categories and member relations from Brilliant Directories!',
        'stats' => $stats,
        'categories' => $categories
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
} catch (Throwable $e) {
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Sync failed: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

