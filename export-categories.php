<?php
// export-categories.php - Backend Export for Categories (Top-Level, Sub-Level, Sub-Sub-Level)
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$catData = getLocalCategoriesData();
$topLevel = $catData['top'] ?? [];
$subLevel = $catData['sub'] ?? [];
$subsubLevel = $catData['subsub'] ?? [];

$rows = [
    ["Top-Level Category", "Sub-Level Category", "Sub-Sub-Level Category"]
];

$exportedSubIds = [];
$exportedSubSubIds = [];

foreach ($topLevel as $top) {
    $topId = (int)$top['id'];
    $topName = trim((string)$top['name']);
    if (empty($topName)) continue;

    $childSubs = array_filter($subLevel, function($s) use ($topId) {
        return (int)($s['parentId'] ?? $s['profession_id'] ?? 0) === $topId;
    });

    if (empty($childSubs)) {
        $rows[] = [$topName, '', ''];
        continue;
    }

    foreach ($childSubs as $sub) {
        $subId = (int)$sub['id'];
        $exportedSubIds[$subId] = true;
        $subName = trim((string)$sub['name']);

        $childSubSubs = array_filter($subsubLevel, function($ss) use ($subId) {
            return (int)($ss['parentId'] ?? $ss['master_id'] ?? 0) === $subId;
        });

        if (empty($childSubSubs)) {
            $rows[] = [$topName, $subName, ''];
            continue;
        }

        foreach ($childSubSubs as $ss) {
            $ssId = (int)$ss['id'];
            $exportedSubSubIds[$ssId] = true;
            $ssName = trim((string)$ss['name']);
            $rows[] = [$topName, $subName, $ssName];
        }
    }
}

// Any orphaned subcategories
foreach ($subLevel as $sub) {
    $subId = (int)$sub['id'];
    if (!isset($exportedSubIds[$subId])) {
        $subName = trim((string)$sub['name']);
        $topName = trim((string)($sub['parent'] ?? $sub['parent_name'] ?? ''));
        $childSubSubs = array_filter($subsubLevel, function($ss) use ($subId) {
            return (int)($ss['parentId'] ?? $ss['master_id'] ?? 0) === $subId;
        });
        if (empty($childSubSubs)) {
            $rows[] = [$topName, $subName, ''];
        } else {
            foreach ($childSubSubs as $ss) {
                $exportedSubSubIds[(int)$ss['id']] = true;
                $rows[] = [$topName, $subName, trim((string)$ss['name'])];
            }
        }
    }
}

// Any orphaned sub-subcategories
foreach ($subsubLevel as $ss) {
    $ssId = (int)$ss['id'];
    if (!isset($exportedSubSubIds[$ssId])) {
        $ssName = trim((string)$ss['name']);
        $subName = trim((string)($ss['parentSubCategory'] ?? $ss['parent'] ?? ''));
        $topName = trim((string)($ss['topCategory'] ?? ''));
        $rows[] = [$topName, $subName, $ssName];
    }
}

// Check requested format: json or csv
$format = strtolower((string)($_GET['format'] ?? 'csv'));

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'success', 'rows' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// Default: CSV download with UTF-8 BOM for Excel
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="stitchshe_member_categories.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$fp = fopen('php://output', 'w');
// Write UTF-8 BOM
fwrite($fp, "\xEF\xBB\xBF");

foreach ($rows as $row) {
    fputcsv($fp, $row);
}
fclose($fp);
exit;

