<?php
// Local stand-in for the live /wapi/widget endpoint used by captured member pages and DataTables.
header('Content-Type: application/json; charset=utf-8');
$w = (string)($_GET['widget_name'] ?? '');

if (stripos($w, 'Get Center Coordinates') !== false) {
    echo json_encode(['lat' => '20.5937', 'lon' => '78.9629']);   // India centre, as on the live site map
    exit;
}

// Handle DataTables AJAX requests for Photo Albums / Properties datatable
if (stripos($w, 'Photo Albums datatable') !== false || stripos($w, 'Feature Body datatable') !== false || (isset($_GET['external_action']) && $_GET['external_action'] === 'getresults')) {
    require __DIR__ . '/../account/properties/view.php';
    exit;
}

// Handle Bootstrap - Contact Member Category Dropdowns chained AJAX requests
if (stripos($w, 'Contact Member Category Dropdowns') !== false && ($_GET['select_action'] ?? '') === 'find_children_cat') {
    require_once __DIR__ . '/../config.php';
    $pdo = function_exists('getDbConnection') ? getDbConnection() : null;
    $scope = trim((string)($_GET['scope'] ?? ''));
    $catId = (int)($_GET['category_id'] ?? 0);
    $cats = [];
    if ($pdo && $catId > 0) {
        try {
            if ($scope === 'top_id') {
                $st = $pdo->prepare("SELECT `service_id`, `name` FROM `list_services` WHERE `profession_id` = ? AND (`master_id` = 0 OR `master_id` IS NULL) ORDER BY `name` ASC");
                $st->execute([$catId]);
            } else {
                $st = $pdo->prepare("SELECT `service_id`, `name` FROM `list_services` WHERE `master_id` = ? ORDER BY `name` ASC");
                $st->execute([$catId]);
            }
            while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                $cats['_' . (int)$row['service_id']] = (string)$row['name'];
            }
        } catch (\Throwable $e) {}
    }
    echo json_encode(['cats' => !empty($cats) ? $cats : '']);
    exit;
}

http_response_code(404);
echo json_encode(['status' => 'error', 'message' => 'unsupported widget']);
