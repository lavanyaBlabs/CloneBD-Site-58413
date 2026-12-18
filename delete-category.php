<?php
// delete-category.php - Delete Category from Brilliant Directories API and Local Database
declare(strict_types=1);

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';
requireAdminSession(true);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST or DELETE method required']);
    exit;
}

try {
    $rawInput = file_get_contents('php://input');
    $jsonData = !empty($rawInput) ? json_decode($rawInput, true) : null;

    $level = $_POST['level'] ?? $jsonData['level'] ?? $_GET['level'] ?? 'top';
    $ids = [];

    if (!empty($_POST['id'])) {
        $ids[] = (int)$_POST['id'];
    } elseif (!empty($_POST['ids']) && is_array($_POST['ids'])) {
        $ids = array_map('intval', $_POST['ids']);
    } elseif (!empty($jsonData['id'])) {
        $ids[] = (int)$jsonData['id'];
    } elseif (!empty($jsonData['ids']) && is_array($jsonData['ids'])) {
        $ids = array_map('intval', $jsonData['ids']);
    } elseif (!empty($_GET['id'])) {
        $ids[] = (int)$_GET['id'];
    }

    $ids = array_values(array_unique(array_filter($ids, fn($id) => $id > 0)));

    if (empty($ids)) {
        if (ob_get_length()) {
            ob_clean();
        }
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'No category ID specified for deletion.']);
        exit;
    }

    $deletedResults = [];
    $errors = [];
    foreach ($ids as $id) {
        $res = deleteCategoryFromBdAndLocal((string)$level, $id);
        if (($res['status'] ?? '') === 'success') {
            $deletedResults[] = $res;
        } else {
            $errors[] = $res['message'] ?? "Error deleting ID $id";
        }
    }

    $allCategories = getLocalCategoriesData();

    if (ob_get_length()) {
        ob_clean();
    }

    if (empty($deletedResults) && !empty($errors)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => implode('; ', $errors),
            'categories' => $allCategories
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Successfully deleted ' . count($deletedResults) . ' category(ies) from Brilliant Directories and Local Database!',
        'deleted_count' => count($deletedResults),
        'results' => $deletedResults,
        'errors' => $errors,
        'categories' => $allCategories
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
} catch (Throwable $e) {
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Delete failed: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}
