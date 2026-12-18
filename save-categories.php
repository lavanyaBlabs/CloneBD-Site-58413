<?php
// save-categories.php - Save Category Changes to both Local Database and Brilliant Directories API
declare(strict_types=1);

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST method required']);
    exit;
}

try {
    $rawInput = file_get_contents('php://input');
    $jsonData = json_decode($rawInput, true);

    $level = $_POST['level'] ?? $jsonData['level'] ?? 'top';
    $updatedCount = 0;
    $results = [];

    if (!empty($jsonData['items']) && is_array($jsonData['items'])) {
        // JSON payload format: { level: 'top', items: [ {id: 36, name: '...', ...} ] }
        foreach ($jsonData['items'] as $item) {
            $id = (int)($item['id'] ?? $item['profession_id'] ?? $item['service_id'] ?? 0);
            if ($id <= 0) continue;
            $itemLevel = $item['level'] ?? $level;
            $res = saveCategoryToLocalAndBd($itemLevel, $id, $item);
            $results[] = $res;
            $updatedCount++;
        }
    } elseif (!empty($_POST['list']) && is_array($_POST['list'])) {
        // Standard form POST format: list[36]=..., filename[36]=..., sort_order[36]=...
        $names = $_POST['list'];
        $filenames = $_POST['filename'] ?? [];
        $sortOrders = $_POST['sort_order'] ?? [];
        $prices = $_POST['lead_price'] ?? [];
        $keywords = $_POST['keywords'] ?? [];
        $images = $_POST['image'] ?? [];

        foreach ($names as $idStr => $name) {
            $id = (int)$idStr;
            if ($id <= 0) continue;
            $data = [
                'name' => $name,
                'slug' => $filenames[$id] ?? '',
                'sort' => $sortOrders[$id] ?? 0,
                'price' => $prices[$id] ?? '',
                'keywords' => $keywords[$id] ?? '',
                'image' => $images[$id] ?? ''
            ];
            $res = saveCategoryToLocalAndBd($level, $id, $data);
            $results[] = $res;
            $updatedCount++;
        }
    } elseif (!empty($_POST['id'])) {
        // Single item POST: id=36, name=..., ...
        $id = (int)$_POST['id'];
        $res = saveCategoryToLocalAndBd($level, $id, $_POST);
        $results[] = $res;
        $updatedCount++;
    }

    $allCategories = getLocalCategoriesData();

    echo json_encode([
        'status' => 'success',
        'message' => "Successfully saved {$updatedCount} category updates to local database and Brilliant Directories!",
        'updated_count' => $updatedCount,
        'results' => $results,
        'categories' => $allCategories
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Save failed: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

