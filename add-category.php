<?php
// add-category.php - Add New Categories to Brilliant Directories API and Local Database
declare(strict_types=1);

require_once __DIR__ . '/config.php';
requireAdminSession(true);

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
    $parentId = (int)($_POST['master_id'] ?? $_POST['parent_id'] ?? $jsonData['master_id'] ?? $jsonData['parent_id'] ?? 0);
    $topId = (int)($_POST['top_id'] ?? $jsonData['top_id'] ?? 0);

    // Extract names: can be raw textarea string or array
    $rawNames = $_POST['category_names'] ?? $_POST['top_textarea'] ?? $_POST['sub_textarea'] ?? $jsonData['names'] ?? $jsonData['categories'] ?? '';
    $categoryNames = [];

    if (is_array($rawNames)) {
        $categoryNames = array_filter(array_map('trim', $rawNames));
    } elseif (is_string($rawNames)) {
        $lines = preg_split('/\r?\n/', $rawNames);
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $categoryNames[] = $line;
            }
        }
    }

    $categoryNames = array_values(array_unique($categoryNames));

    if (empty($categoryNames)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Please enter at least one category name.']);
        exit;
    }

    $createdList = [];
    foreach ($categoryNames as $name) {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
        $slug = trim($slug, '-');

        $data = [
            'name' => $name,
            'slug' => $slug,
            'parent_id' => $parentId,
            'top_id' => $topId,
            'sort' => 0
        ];

        $res = createCategoryInBdAndLocal($level, $data);
        $createdList[] = $res;
    }

    $allCategories = getLocalCategoriesData();

    echo json_encode([
        'status' => 'success',
        'message' => 'Successfully created ' . count($createdList) . ' new categories in Brilliant Directories and Local Database!',
        'created_count' => count($createdList),
        'created' => $createdList,
        'categories' => $allCategories
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to add category: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

