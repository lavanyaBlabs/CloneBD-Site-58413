<?php
// import-categories-process.php - Process Category CSV Import to Localhost & Brilliant Directories API
declare(strict_types=1);

@set_time_limit(300);
@ini_set('memory_limit', '256M');

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST method required']);
    exit;
}

try {
    $pdo = getDbConnection();
    if (!$pdo) {
        throw new RuntimeException("Local database connection failed.");
    }

    $deleteExisting = (!empty($_POST['delete_existing']) && $_POST['delete_existing'] !== 'false' && $_POST['delete_existing'] !== '0');

    // Check uploaded file or JSON payload
    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $rawInput = file_get_contents('php://input');
        $jsonData = json_decode($rawInput, true);
        if (isset($jsonData['delete_existing'])) {
            $deleteExisting = !empty($jsonData['delete_existing']);
        }
        $csvRows = $jsonData['rows'] ?? null;
    } else {
        $filePath = $_FILES['csv_file']['tmp_name'];
        $fileContent = file_get_contents($filePath);
        if ($fileContent === false) {
            throw new RuntimeException("Could not read uploaded CSV file.");
        }

        // Remove UTF-8 BOM if present
        if (str_starts_with($fileContent, "\xEF\xBB\xBF")) {
            $fileContent = substr($fileContent, 3);
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($fileContent));
        $csvRows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') continue;
            $csvRows[] = str_getcsv($line);
        }
    }

    if (empty($csvRows) || !is_array($csvRows)) {
        throw new RuntimeException("No valid CSV data provided.");
    }

    // Skip header row if present
    $firstRow = $csvRows[0];
    if (isset($firstRow[0]) && preg_match('/top[-_\s]?level/i', (string)$firstRow[0])) {
        array_shift($csvRows);
    }

    if (empty($csvRows)) {
        throw new RuntimeException("CSV file contains only header or is empty.");
    }

    // Handle "Delete existing member top and sub level categories"
    if ($deleteExisting) {
        // 1. Delete on Brilliant Directories API if API key is configured
        if (!empty(BD_API_KEY)) {
            try {
                // Delete services first (sub and sub-sub)
                $existingServices = $pdo->query("SELECT `service_id` FROM `list_services` ORDER BY `master_id` DESC")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($existingServices as $sId) {
                    callBdApi('/list_services/delete', 'DELETE', ['service_id' => (int)$sId]);
                }

                // Delete professions (top-level)
                $existingProfessions = $pdo->query("SELECT `profession_id` FROM `list_professions`")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($existingProfessions as $pId) {
                    callBdApi('/list_professions/delete', 'DELETE', ['profession_id' => (int)$pId]);
                }
            } catch (Throwable $e) {
                error_log("BD API wipe error: " . $e->getMessage());
            }
        }

        // 2. Wipe local DB tables
        $pdo->exec("DELETE FROM `rel_services`");
        $pdo->exec("DELETE FROM `list_services`");
        $pdo->exec("DELETE FROM `list_professions`");
    }

    // Load current existing categories from local DB (which matches BD)
    $topMap = []; // name_lower => profession_id
    $stmtTop = $pdo->query("SELECT profession_id, name FROM `list_professions`");
    while ($r = $stmtTop->fetch(PDO::FETCH_ASSOC)) {
        $topMap[strtolower(trim($r['name']))] = (int)$r['profession_id'];
    }

    $subMap = []; // "top_id:sub_name_lower" => service_id
    $stmtSub = $pdo->query("SELECT service_id, profession_id, name FROM `list_services` WHERE master_id = 0");
    while ($r = $stmtSub->fetch(PDO::FETCH_ASSOC)) {
        $key = $r['profession_id'] . ':' . strtolower(trim($r['name']));
        $subMap[$key] = (int)$r['service_id'];
    }

    $subSubMap = []; // "sub_id:subsub_name_lower" => service_id
    $stmtSS = $pdo->query("SELECT service_id, master_id, name FROM `list_services` WHERE master_id > 0");
    while ($r = $stmtSS->fetch(PDO::FETCH_ASSOC)) {
        $key = $r['master_id'] . ':' . strtolower(trim($r['name']));
        $subSubMap[$key] = (int)$r['service_id'];
    }

    $topSortOrder = count($topMap) + 1;
    $subSortOrder = count($subMap) + 1;
    $subSubSortOrder = count($subSubMap) + 1;

    $importedTopCount = 0;
    $importedSubCount = 0;
    $importedSubSubCount = 0;
    $bdApiSyncedCount = 0;

    foreach ($csvRows as $row) {
        $topName = trim((string)($row[0] ?? ''));
        $subName = trim((string)($row[1] ?? ''));
        $subSubName = trim((string)($row[2] ?? ''));

        if (empty($topName)) {
            continue;
        }

        $topKey = strtolower($topName);
        $topId = $topMap[$topKey] ?? 0;

        // 1. Create Top-Level Category on Brilliant Directories & Localhost if not exists
        if ($topId === 0) {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $topName));
            $slug = trim($slug, '-');

            $topRes = createCategoryInBdAndLocal('top', [
                'name' => $topName,
                'slug' => $slug,
                'sort' => $topSortOrder++
            ]);

            if (!empty($topRes['id'])) {
                $topId = (int)$topRes['id'];
                $topMap[$topKey] = $topId;
                $importedTopCount++;
                if (!empty($topRes['bd_response']['status']) && $topRes['bd_response']['status'] === 'success') {
                    $bdApiSyncedCount++;
                }
            }
        }

        if (empty($subName) || $topId <= 0) {
            continue;
        }

        // 2. Create Sub-Level Category on Brilliant Directories & Localhost if not exists
        $subKey = $topId . ':' . strtolower($subName);
        $subId = $subMap[$subKey] ?? 0;

        if ($subId === 0) {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $subName));
            $slug = trim($slug, '-');

            $subRes = createCategoryInBdAndLocal('sub', [
                'name' => $subName,
                'slug' => $slug,
                'top_id' => $topId,
                'parent_id' => $topId,
                'master_id' => 0,
                'sort' => $subSortOrder++
            ]);

            if (!empty($subRes['id'])) {
                $subId = (int)$subRes['id'];
                $subMap[$subKey] = $subId;
                $importedSubCount++;
                if (!empty($subRes['bd_response']['status']) && $subRes['bd_response']['status'] === 'success') {
                    $bdApiSyncedCount++;
                }
            }
        }

        if (empty($subSubName) || $subId <= 0) {
            continue;
        }

        // 3. Create Sub-Sub-Level Category on Brilliant Directories & Localhost if not exists
        $subSubKey = $subId . ':' . strtolower($subSubName);
        $subSubId = $subSubMap[$subSubKey] ?? 0;

        if ($subSubId === 0) {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $subSubName));
            $slug = trim($slug, '-');

            $ssRes = createCategoryInBdAndLocal('subsub', [
                'name' => $subSubName,
                'slug' => $slug,
                'top_id' => $topId,
                'parent_id' => $subId,
                'master_id' => $subId,
                'sort' => $subSubSortOrder++
            ]);

            if (!empty($ssRes['id'])) {
                $subSubId = (int)$ssRes['id'];
                $subSubMap[$subSubKey] = $subSubId;
                $importedSubSubCount++;
                if (!empty($ssRes['bd_response']['status']) && $ssRes['bd_response']['status'] === 'success') {
                    $bdApiSyncedCount++;
                }
            }
        }
    }

    // Refresh category data from database
    $allCategories = getLocalCategoriesData();

    $totalCreated = $importedTopCount + $importedSubCount + $importedSubSubCount;

    echo json_encode([
        'status' => 'success',
        'message' => "Successfully imported and synced {$totalCreated} categories to Brilliant Directories & Localhost! (Top: {$importedTopCount}, Sub: {$importedSubCount}, Sub-Sub: {$importedSubSubCount})",
        'counts' => [
            'top' => $importedTopCount,
            'sub' => $importedSubCount,
            'subsub' => $importedSubSubCount,
            'total' => $totalCreated,
            'bd_synced' => $bdApiSyncedCount
        ],
        'bd_connected' => !empty(BD_API_KEY),
        'categories' => $allCategories
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
