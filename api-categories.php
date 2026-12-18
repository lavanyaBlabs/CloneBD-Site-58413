<?php
// api-categories.php - Dynamic JSON API for Categories & Subcategories using list_professions, list_services, rel_services, users_data
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once __DIR__ . '/config.php';

// Direct sync parameter check if requested (?sync=1)
if (isset($_GET['sync']) && ($_GET['sync'] === '1' || $_GET['sync'] === 'true') && function_exists('syncBdCategoriesToLocalDb')) {
    syncBdCategoriesToLocalDb();
}

try {
    $pdo = getDbConnection();
    $categories = [];
    $subcategories = [];
    $subsubcategories = [];

    // Dynamically fetch profile_per_page for Member Specialties (data_id = 2) from data_categories
    $profilePerPage = 5;
    if ($pdo) {
        try {
            $stmtDc = $pdo->query("SELECT `profile_per_page` FROM `data_categories` WHERE `data_id` = 2 OR `data_name` LIKE '%Specialties%' LIMIT 1");
            if ($stmtDc) {
                $val = $stmtDc->fetchColumn();
                if ($val !== false && is_numeric($val) && (int)$val > 0) {
                    $profilePerPage = (int)$val;
                }
            }
        } catch (\Throwable $e) {
            error_log("API data_categories profile_per_page error: " . $e->getMessage());
        }
    }

    $action = strtolower(trim((string)($_GET['action'] ?? ($_POST['action'] ?? ''))));

    // Endpoint to Save and Synchronize Member Sub-Sub-Categories
    $isSaveCategoriesRequest = in_array($action, ['save_user_categories', 'save_categories', 'update_categories', 'save'])
        || isset($_POST['save_user_categories'])
        || (isset($_POST['action']) && in_array(strtolower(trim((string)$_POST['action'])), ['save_user_categories', 'save_categories', 'update_categories', 'save']));

    if ($isSaveCategoriesRequest) {
        // Read input from POST or JSON body
        $rawBody = file_get_contents('php://input');
        $jsonInput = json_decode($rawBody, true) ?: [];

        $userId = (int)($_POST['user_id'] ?? $_GET['user_id'] ?? $jsonInput['user_id'] ?? ($_SESSION['user_id'] ?? 0));
        
        $selectedCategories = null;
        if (isset($_POST['selected_categories'])) {
            $selectedCategories = is_array($_POST['selected_categories']) ? $_POST['selected_categories'] : [$_POST['selected_categories']];
        } elseif (isset($jsonInput['selected_categories'])) {
            $selectedCategories = is_array($jsonInput['selected_categories']) ? $jsonInput['selected_categories'] : [$jsonInput['selected_categories']];
        } elseif (isset($_POST['service'])) {
            $selectedCategories = is_array($_POST['service']) ? $_POST['service'] : [$_POST['service']];
        } elseif (isset($jsonInput['service'])) {
            $selectedCategories = is_array($jsonInput['service']) ? $jsonInput['service'] : [$jsonInput['service']];
        } else {
            // When all categories are unselected, empty array
            $selectedCategories = [];
        }

        if ($userId <= 0) {
            http_response_code(400);
            echo json_encode([
                'status'  => 'error',
                'message' => 'Valid user_id is required to save categories.'
            ]);
            exit;
        }

        $syncRes = syncUpdateBdUserServices($userId, (array)$selectedCategories, $pdo);

        // Fetch fresh selected categories (sub-sub categories if category has sub-subs, or direct sub-categories if direct only)
        $currentSelected = [];
        if ($pdo) {
            try {
                $uProf = 0;
                $stmtProf = $pdo->prepare("SELECT profession_id FROM users_data WHERE user_id = ? LIMIT 1");
                $stmtProf->execute([$userId]);
                $uProf = (int)$stmtProf->fetchColumn();

                $hasSubSubs = false;
                if ($uProf > 0) {
                    $stmtChk = $pdo->prepare("SELECT COUNT(*) FROM list_services WHERE profession_id = ? AND master_id > 0");
                    $stmtChk->execute([$uProf]);
                    $hasSubSubs = ((int)$stmtChk->fetchColumn() > 0);
                }

                if ($hasSubSubs) {
                    $stmtCur = $pdo->prepare("SELECT rs.service_id, ls.name, ls.master_id 
                        FROM rel_services rs 
                        JOIN list_services ls ON rs.service_id = ls.service_id 
                        WHERE rs.user_id = ? AND ls.master_id > 0 
                        ORDER BY rs.service_id ASC");
                    $stmtCur->execute([$userId]);
                } else {
                    $stmtCur = $pdo->prepare("SELECT rs.service_id, ls.name, ls.master_id 
                        FROM rel_services rs 
                        JOIN list_services ls ON rs.service_id = ls.service_id 
                        WHERE rs.user_id = ? AND ls.master_id = 0 AND (ls.profession_id = ? OR ? = 0)
                        ORDER BY rs.service_id ASC");
                    $stmtCur->execute([$userId, $uProf, $uProf]);
                }
                $currentSelected = $stmtCur->fetchAll(PDO::FETCH_ASSOC);
            } catch (\Throwable $e) {}
        }

        echo json_encode([
            'status'            => !empty($syncRes['success']) ? 'success' : 'partial_success',
            'user_id'           => $userId,
            'selected_services' => array_map('intval', array_column($currentSelected, 'service_id')),
            'categories'        => $currentSelected,
            'sync_details'      => $syncRes,
            'message'           => 'Sub-Sub-Categories saved locally and synchronized with Brilliant Directories!'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Endpoint for Specialists Settings / profile_per_page check
    if ($action === 'get_profile_per_page' || $action === 'specialists_settings') {
        echo json_encode([
            'status'           => 'success',
            'data_id'          => 2,
            'profile_per_page' => $profilePerPage
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Endpoint for Member Specialist Records with dynamic pagination / Load More
    $isSpecialistsRequest = in_array($action, ['specialists', 'specialties', 'member_specialties', 'get_specialties', 'specialists_load_more'])
        || isset($_GET['get_specialties'])
        || isset($_GET['fetch_specialists'])
        || (isset($_GET['user_id']) && (isset($_GET['offset']) || isset($_GET['limit'])));

    if ($isSpecialistsRequest) {
        $userId = (int)($_GET['user_id'] ?? $_GET['member_id'] ?? 0);
        $offset = max(0, (int)($_GET['offset'] ?? 0));
        $limit  = isset($_GET['limit']) && (int)$_GET['limit'] > 0 ? (int)$_GET['limit'] : $profilePerPage;

        $total   = 0;
        $records = [];
        $html    = '';

        if ($userId > 0 && $pdo) {
            // Count total specialist records for this member
            try {
                $stmtCount = $pdo->prepare("SELECT COUNT(DISTINCT r.service_id) FROM `rel_services` r WHERE r.user_id = :uid");
                $stmtCount->execute([':uid' => $userId]);
                $total = (int)$stmtCount->fetchColumn();
            } catch (\Throwable $e) {
                error_log("API specialists count error: " . $e->getMessage());
            }

            // Fetch member details
            $member = [];
            try {
                $stmtUser = $pdo->prepare("SELECT user_id, first_name, last_name, filename, profession_id, company, subscription_id FROM `users_data` WHERE `user_id` = :uid LIMIT 1");
                $stmtUser->execute([':uid' => $userId]);
                $uRow = $stmtUser->fetch(PDO::FETCH_ASSOC);
                if ($uRow) {
                    $fullName = trim(($uRow['first_name'] ?? '') . ' ' . ($uRow['last_name'] ?? ''));
                    $member = [
                        'id'              => (int)$uRow['user_id'],
                        'user_id'         => (int)$uRow['user_id'],
                        'name'            => $fullName,
                        'full_name'       => $fullName,
                        'company'         => (string)($uRow['company'] ?? ''),
                        'filename'        => (string)($uRow['filename'] ?? ''),
                        'subscription_id' => (int)($uRow['subscription_id'] ?? 1)
                    ];
                }
            } catch (\Throwable $e) {
                error_log("API member details error: " . $e->getMessage());
            }

            // Fetch paginated specialist records
            try {
                $stmtSpec = $pdo->prepare("
                    SELECT 
                        r.service_id, 
                        s.name, 
                        s.filename, 
                        s.master_id, 
                        s.profession_id, 
                        p.filename AS prof_filename, 
                        p.name AS prof_name
                    FROM `rel_services` r 
                    JOIN `list_services` s ON r.service_id = s.service_id
                    LEFT JOIN `list_professions` p ON p.profession_id = s.profession_id
                    WHERE r.user_id = :uid
                    GROUP BY r.service_id
                    ORDER BY s.sort_order ASC, s.master_id ASC, s.name ASC
                    LIMIT :limit OFFSET :offset
                ");
                $stmtSpec->bindValue(':uid', $userId, PDO::PARAM_INT);
                $stmtSpec->bindValue(':limit', $limit, PDO::PARAM_INT);
                $stmtSpec->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmtSpec->execute();
                $rows = $stmtSpec->fetchAll(PDO::FETCH_ASSOC);

                // Fetch template from data_categories
                $stmtTemplate = $pdo->query("SELECT profile_results_layout FROM `data_categories` WHERE `data_id` = 2 OR `data_name` LIKE '%Specialties%' LIMIT 1");
                $loopTemplate = (string)($stmtTemplate ? $stmtTemplate->fetchColumn() : '');

                require_once __DIR__ . '/bd_template_helpers.php';

                foreach ($rows as $s) {
                    $profData = [
                        'filename' => !empty($s['prof_filename']) ? $s['prof_filename'] : 'bespoke-tailoring',
                        'name'     => !empty($s['prof_name']) ? $s['prof_name'] : 'Bespoke Tailoring'
                    ];
                    $renderedItem = renderSpecialtiesLoopItem($loopTemplate, $s, $member, $profData, $GLOBALS['w'] ?? []);

                    $s['service_id']    = (int)$s['service_id'];
                    $s['master_id']     = (int)($s['master_id'] ?? 0);
                    $s['profession_id'] = (int)($s['profession_id'] ?? 0);
                    $catSlug            = !empty($s['filename']) ? $s['filename'] : (!empty($s['name']) ? strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', (string)$s['name']), '-')) : 'service-' . (int)$s['service_id']);
                    $s['slug']          = $catSlug;
                    $s['category_url']  = '/CloneBD-Site-58413/search_results.php?category=' . urlencode($catSlug);
                    $s['html']          = $renderedItem;

                    $records[] = $s;
                    $html     .= $renderedItem;
                }
            } catch (\Throwable $e) {
                error_log("API paginated specialists error: " . $e->getMessage());
            }
        }

        $count = count($records);
        $hasMore = ($offset + $count) < $total;
        $nextOffset = $hasMore ? ($offset + $count) : null;

        echo json_encode([
            'status'           => 'success',
            'profile_per_page' => $profilePerPage,
            'user_id'          => $userId,
            'total'            => $total,
            'offset'           => $offset,
            'limit'            => $limit,
            'count'            => $count,
            'has_more'         => $hasMore,
            'next_offset'      => $nextOffset,
            'records'          => $records,
            'html'             => $html
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($pdo) {
        if (function_exists('getLocalCategoriesData')) {
            $catData = getLocalCategoriesData();
            $categories = $catData['top'] ?? [];
            $subcategories = $catData['sub'] ?? [];
            $subsubcategories = $catData['subsub'] ?? [];
        }

        // 1. Fetch Top-Level Categories from list_professions with active member counts from users_data if empty
        if (empty($categories)) {
            try {
                $stmtProf = $pdo->query("
                    SELECT 
                        p.profession_id AS id,
                        p.profession_id,
                        p.name,
                        p.filename AS slug,
                        p.sort_order AS sort,
                        COUNT(DISTINCT CASE WHEN u.active IN ('1','2') THEN u.user_id END) AS members_count
                    FROM `list_professions` p
                    LEFT JOIN `users_data` u ON u.profession_id = p.profession_id
                    GROUP BY p.profession_id
                    ORDER BY p.sort_order ASC, p.name ASC
                ");
                if ($stmtProf) {
                    while ($row = $stmtProf->fetch(PDO::FETCH_ASSOC)) {
                        if (!empty($row['name'])) {
                            $categories[] = [
                                'id' => (int)$row['id'],
                                'profession_id' => (int)$row['id'],
                                'name' => trim((string)$row['name']),
                                'slug' => (string)($row['slug'] ?? ''),
                                'members' => (int)($row['members_count'] ?? 0)
                            ];
                        }
                    }
                }
            } catch (\Throwable $e) {
                error_log("API list_professions query error: " . $e->getMessage());
            }
        }

        // 2. Fetch Subcategories from list_services if empty
        // NOTE: Strictly master_id = 0 (or NULL / empty) to fetch ONLY subcategories and NEVER sub-sub categories!
        if (empty($subcategories)) {
            try {
                $stmtServ = $pdo->query("
                    SELECT 
                        s.service_id AS id,
                        s.service_id,
                        s.profession_id,
                        s.master_id,
                        s.name,
                        s.filename AS slug,
                        s.sort_order AS sort,
                        COUNT(DISTINCT CASE WHEN u.active IN ('1','2') THEN r.user_id END) AS members_count
                    FROM `list_services` s
                    LEFT JOIN `rel_services` r ON r.service_id = s.service_id
                    LEFT JOIN `users_data` u ON u.user_id = r.user_id
                    WHERE (s.master_id = 0 OR s.master_id IS NULL OR s.master_id = '')
                    GROUP BY s.service_id
                    ORDER BY s.sort_order ASC, s.name ASC
                ");
                if ($stmtServ) {
                    while ($row = $stmtServ->fetch(PDO::FETCH_ASSOC)) {
                        if (!empty($row['name'])) {
                            $subcategories[] = [
                                'id' => (int)$row['id'],
                                'service_id' => (int)$row['id'],
                                'profession_id' => (int)$row['profession_id'],
                                'parentId' => (int)$row['profession_id'],
                                'master_id' => (int)($row['master_id'] ?? 0),
                                'name' => trim((string)$row['name']),
                                'slug' => (string)($row['slug'] ?? ''),
                                'members' => (int)($row['members_count'] ?? 0)
                            ];
                        }
                    }
                }
            } catch (\Throwable $e) {
                error_log("API list_services query error: " . $e->getMessage());
            }
        }

        // 2b. Fetch Sub-Sub Categories from list_services (master_id > 0) if empty
        if (empty($subsubcategories)) {
            try {
                $stmtSubSub = $pdo->query("
                    SELECT 
                        s.service_id AS id,
                        s.service_id,
                        s.profession_id,
                        s.master_id,
                        s.name,
                        s.filename AS slug,
                        s.sort_order AS sort,
                        COUNT(DISTINCT CASE WHEN u.active IN ('1','2') THEN r.user_id END) AS members_count
                    FROM `list_services` s
                    LEFT JOIN `rel_services` r ON r.service_id = s.service_id
                    LEFT JOIN `users_data` u ON u.user_id = r.user_id
                    WHERE s.master_id > 0
                    GROUP BY s.service_id
                    ORDER BY s.sort_order ASC, s.name ASC
                ");
                if ($stmtSubSub) {
                    while ($row = $stmtSubSub->fetch(PDO::FETCH_ASSOC)) {
                        if (!empty($row['name'])) {
                            $subsubcategories[] = [
                                'id' => (int)$row['id'],
                                'service_id' => (int)$row['id'],
                                'profession_id' => (int)$row['profession_id'],
                                'topId' => (int)$row['profession_id'],
                                'master_id' => (int)$row['master_id'],
                                'parentId' => (int)$row['master_id'],
                                'name' => trim((string)$row['name']),
                                'slug' => (string)($row['slug'] ?? ''),
                                'members' => (int)($row['members_count'] ?? 0)
                            ];
                        }
                    }
                }
            } catch (\Throwable $e) {
                error_log("API list_services sub-sub query error: " . $e->getMessage());
            }
        }
    }

    // 3. Fallback to Brilliant Directories Cloud API if database tables are empty
    if (empty($categories) && defined('BD_API_KEY') && !empty(BD_API_KEY)) {
        try {
            $apiProfs = callBdApi('/list_professions/get');
            if (!empty($apiProfs['message']) && is_array($apiProfs['message'])) {
                foreach ($apiProfs['message'] as $p) {
                    $categories[] = [
                        'id' => (int)($p['profession_id'] ?? 0),
                        'profession_id' => (int)($p['profession_id'] ?? 0),
                        'name' => trim((string)($p['name'] ?? '')),
                        'slug' => (string)($p['filename'] ?? ''),
                        'members' => 0
                    ];
                }
            }
            $apiServs = callBdApi('/list_services/get');
            if (!empty($apiServs['message']) && is_array($apiServs['message'])) {
                foreach ($apiServs['message'] as $s) {
                    $mId = (int)($s['master_id'] ?? 0);
                    // Strictly skip sub-sub categories!
                    if ($mId > 0) {
                        continue;
                    }
                    $subcategories[] = [
                        'id' => (int)($s['service_id'] ?? 0),
                        'service_id' => (int)($s['service_id'] ?? 0),
                        'profession_id' => (int)($s['profession_id'] ?? 0),
                        'master_id' => 0,
                        'name' => trim((string)($s['name'] ?? '')),
                        'slug' => (string)($s['filename'] ?? ''),
                        'members' => 0
                    ];
                }
            }
        } catch (\Throwable $e) {}
    }

    // 4. Default Static Fallback matching StitchShe Directory if offline
    if (empty($categories)) {
        $categories = [
            ['id' => 36, 'profession_id' => 36, 'name' => 'Ready-Made Boutique', 'slug' => 'ready-made-boutique', 'members' => 4],
            ['id' => 37, 'profession_id' => 37, 'name' => 'Bespoke Tailoring', 'slug' => 'bespoke-tailoring', 'members' => 3],
            ['id' => 38, 'profession_id' => 38, 'name' => 'Bridal & Haute Couture', 'slug' => 'bridal-haute-couture', 'members' => 2],
            ['id' => 39, 'profession_id' => 39, 'name' => 'Aari & Zardozi Embroidery', 'slug' => 'aari-zardozi-embroidery', 'members' => 2],
            ['id' => 40, 'profession_id' => 40, 'name' => 'Express Alterations', 'slug' => 'express-alterations', 'members' => 1]
        ];
    }
    if (empty($subcategories)) {
        $subcategories = [
            ['id' => 247, 'service_id' => 247, 'profession_id' => 36, 'master_id' => 0, 'name' => 'Bridal Blouses', 'slug' => 'bridal-blouses', 'members' => 4],
            ['id' => 248, 'service_id' => 248, 'profession_id' => 36, 'master_id' => 0, 'name' => 'Bridal Lehengas', 'slug' => 'bridal-lehengas', 'members' => 3],
            ['id' => 249, 'service_id' => 249, 'profession_id' => 38, 'master_id' => 0, 'name' => 'Exclusive Bridal Blouse Stitching', 'slug' => 'exclusive-bridal-blouse-stitching', 'members' => 2],
            ['id' => 250, 'service_id' => 250, 'profession_id' => 38, 'master_id' => 0, 'name' => 'Hand-Embroidered Lehengas & Saree Draping', 'slug' => 'hand-embroidered-lehengas-saree-draping', 'members' => 2],
            ['id' => 251, 'service_id' => 251, 'profession_id' => 39, 'master_id' => 0, 'name' => 'Border Needlework', 'slug' => 'border-needlework', 'members' => 2],
            ['id' => 252, 'service_id' => 252, 'profession_id' => 39, 'master_id' => 0, 'name' => 'Handcrafted Lotus Aari Blouse', 'slug' => 'handcrafted-lotus-aari-blouse', 'members' => 2],
            ['id' => 253, 'service_id' => 253, 'profession_id' => 37, 'master_id' => 0, 'name' => 'Bespoke Festive Kurti Ensemble', 'slug' => 'bespoke-festive-kurti-ensemble', 'members' => 3],
            ['id' => 254, 'service_id' => 254, 'profession_id' => 37, 'master_id' => 0, 'name' => 'Coord Sets & Suits', 'slug' => 'coord-sets-suits', 'members' => 2],
            ['id' => 255, 'service_id' => 255, 'profession_id' => 40, 'master_id' => 0, 'name' => 'Blouse Resizing & Cup Adjustment', 'slug' => 'blouse-resizing-cup-adjustment', 'members' => 1],
            ['id' => 256, 'service_id' => 256, 'profession_id' => 40, 'master_id' => 0, 'name' => 'Fasteners & Repairs', 'slug' => 'fasteners-repairs', 'members' => 1]
        ];
    }

    // 5. Resolve user_id / member_id and parent top-level category filter
    $requestedUserId = (int)($_GET['user_id'] ?? $_POST['user_id'] ?? $_GET['member_id'] ?? $_POST['member_id'] ?? 0);
    
    // If member_id / user_id is provided, filter top categories to ONLY those selected by that member
    if ($requestedUserId > 0 && $pdo) {
        try {
            $stmtM = $pdo->prepare("
                SELECT DISTINCT profession_id FROM users_data WHERE user_id = :u1 AND profession_id > 0
                UNION
                SELECT DISTINCT ls.profession_id FROM rel_services rs 
                JOIN list_services ls ON rs.service_id = ls.service_id 
                WHERE rs.user_id = :u2 AND ls.profession_id > 0
            ");
            $stmtM->execute([':u1' => $requestedUserId, ':u2' => $requestedUserId]);
            $memberTopIds = array_map('intval', $stmtM->fetchAll(PDO::FETCH_COLUMN));
            if (!empty($memberTopIds)) {
                $categories = array_values(array_filter($categories, function($c) use ($memberTopIds) {
                    return in_array((int)($c['id'] ?? $c['profession_id'] ?? 0), $memberTopIds, true);
                }));
            }
        } catch (\Throwable $e) {
            error_log("API member top categories filter error: " . $e->getMessage());
        }
    }

    // Dynamically resolve parent top-level category filter (by ID, Name, or Slug)
    $catParam = trim((string)($_GET['parent_id'] ?? $_GET['profession_id'] ?? $_GET['category_id'] ?? $_GET['category'] ?? ''));
    $parentFilter = 0;

    if (is_numeric($catParam) && (int)$catParam > 0) {
        $parentFilter = (int)$catParam;
    } elseif (!empty($catParam) && strcasecmp($catParam, 'all') !== 0 && strcasecmp($catParam, 'any') !== 0) {
        $cleanParam = trim(html_entity_decode($catParam, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        foreach ($categories as $c) {
            $cName = trim(html_entity_decode((string)$c['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $cSlug = trim((string)($c['slug'] ?? ''));
            if (strcasecmp($cName, $cleanParam) === 0 ||
                (!empty($cSlug) && strcasecmp($cSlug, $cleanParam) === 0) ||
                (string)$c['id'] === $cleanParam) {
                $parentFilter = (int)$c['id'];
                break;
            }
        }

        // Robust DB fallback matching if exact match was not found (e.g. Bespoke Tailoring vs Bespoke Tailorings)
        if ($parentFilter === 0 && !empty($cleanParam) && $pdo) {
            $cleanNoS = rtrim($cleanParam, "sS \t\n\r\0\x0B");
            $cleanSlug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $cleanParam), '-'));
            $stmtFind = $pdo->prepare("
                SELECT profession_id FROM `list_professions`
                WHERE profession_id = ?
                   OR filename = ?
                   OR name = ?
                   OR filename = ?
                   OR (filename LIKE ? AND ? != '')
                   OR (name LIKE ? AND ? != '')
                LIMIT 1
            ");
            $stmtFind->execute([
                is_numeric($cleanParam) ? (int)$cleanParam : 0,
                $cleanParam,
                $cleanParam,
                $cleanSlug,
                '%' . $cleanNoS . '%',
                $cleanNoS,
                '%' . $cleanNoS . '%',
                $cleanNoS
            ]);
            $foundId = (int)$stmtFind->fetchColumn();
            if ($foundId > 0) {
                $parentFilter = $foundId;
            }
        }
    }

    // Subcategory master filter for sub-subcategories (by master_id, sub_id, or parent_service_id)
    $hasSubParam = isset($_GET['master_id']) || isset($_GET['sub_id']) || isset($_GET['parent_service_id']);
    $subFilter = (int)($_GET['master_id'] ?? $_GET['sub_id'] ?? $_GET['parent_service_id'] ?? 0);

    // Filter subcategories by the selected parent top-level category
    // STRICT RULE: Only subcategories where master_id = 0 (never sub-sub categories)
    $hasParentParam = isset($_GET['parent_id']) || isset($_GET['profession_id']) || isset($_GET['category_id']) || isset($_GET['category']);
    if ($parentFilter > 0) {
        $subcategories = array_values(array_filter($subcategories, function($s) use ($parentFilter) {
            return (int)($s['profession_id'] ?? $s['parentId'] ?? 0) === $parentFilter && empty($s['master_id']);
        }));
        $subsubcategories = array_values(array_filter($subsubcategories, function($ss) use ($parentFilter) {
            return (int)($ss['profession_id'] ?? $ss['topId'] ?? 0) === $parentFilter;
        }));
    } elseif ($hasParentParam) {
        // If profession_id/category was passed as empty or didn't match any category, return empty
        $subcategories = [];
        $subsubcategories = [];
    } else {
        // Guarantee no sub-sub categories in $subcategories
        $subcategories = array_values(array_filter($subcategories, function($s) {
            return empty($s['master_id']);
        }));
    }

    // Filter sub-subcategories by parent subcategory (master_id)
    if ($subFilter > 0) {
        $subsubcategories = array_values(array_filter($subsubcategories, function($ss) use ($subFilter) {
            return (int)($ss['master_id'] ?? $ss['parentId'] ?? 0) === $subFilter;
        }));
    } elseif ($hasSubParam) {
        $subsubcategories = [];
    }

    // If requested by a member (user_id > 0), refine subcategories and sub-subcategories if member selected specific ones
    if ($requestedUserId > 0 && $parentFilter > 0 && $pdo) {
        try {
            $stmtUserSubs = $pdo->prepare("
                SELECT DISTINCT rs.service_id 
                FROM rel_services rs 
                JOIN list_services ls ON rs.service_id = ls.service_id 
                WHERE rs.user_id = :uid AND ls.profession_id = :pid AND (ls.master_id = 0 OR ls.master_id IS NULL)
            ");
            $stmtUserSubs->execute([':uid' => $requestedUserId, ':pid' => $parentFilter]);
            $userSubIds = array_map('intval', $stmtUserSubs->fetchAll(PDO::FETCH_COLUMN));
            if (!empty($userSubIds)) {
                $subcategories = array_values(array_filter($subcategories, function($s) use ($userSubIds) {
                    return in_array((int)($s['service_id'] ?? $s['id'] ?? 0), $userSubIds, true);
                }));
            }
        } catch (\Throwable $e) {}
    }

    if ($requestedUserId > 0 && $subFilter > 0 && $pdo) {
        try {
            $stmtUserSubSubs = $pdo->prepare("
                SELECT DISTINCT rs.service_id 
                FROM rel_services rs 
                JOIN list_services ls ON rs.service_id = ls.service_id 
                WHERE rs.user_id = :uid AND ls.master_id = :mid
            ");
            $stmtUserSubSubs->execute([':uid' => $requestedUserId, ':mid' => $subFilter]);
            $userSubSubIds = array_map('intval', $stmtUserSubSubs->fetchAll(PDO::FETCH_COLUMN));
            if (!empty($userSubSubIds)) {
                $subsubcategories = array_values(array_filter($subsubcategories, function($ss) use ($userSubSubIds) {
                    return in_array((int)($ss['service_id'] ?? $ss['id'] ?? 0), $userSubSubIds, true);
                }));
            }
        } catch (\Throwable $e) {}
    }

    // 6. Fetch full specialization hierarchy (sub-categories and their child sub-sub categories)
    $specializations = [];
    $selectedServiceIds = [];

    $requestedUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : (isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0);
    if ($parentFilter <= 0 && $requestedUserId > 0 && $pdo) {
        try {
            $stmtUserProf = $pdo->prepare("SELECT profession_id FROM users_data WHERE user_id = ? LIMIT 1");
            $stmtUserProf->execute([$requestedUserId]);
            $uProf = (int)$stmtUserProf->fetchColumn();
            if ($uProf > 0) {
                $parentFilter = $uProf;
            }
        } catch (\Throwable $e) {}
    }

    if ($parentFilter > 0 && $pdo) {
        try {
            $stmtTree = $pdo->prepare("
                SELECT service_id, profession_id, master_id, name, filename, sort_order 
                FROM `list_services` 
                WHERE profession_id = ? 
                ORDER BY sort_order ASC, name ASC
            ");
            $stmtTree->execute([$parentFilter]);
            $treeRows = $stmtTree->fetchAll(PDO::FETCH_ASSOC);

            $mastersMap = [];
            $childrenMap = [];
            foreach ($treeRows as $r) {
                $mId = (int)($r['master_id'] ?? 0);
                $sId = (int)$r['service_id'];
                $profId = (int)($r['profession_id'] ?? 0);
                if ($mId === 0) {
                    $mastersMap[$sId] = [
                        'service_id'    => $sId,
                        'profession_id' => $profId,
                        'name'          => trim((string)$r['name']),
                        'slug'          => (string)($r['filename'] ?? ''),
                        'children'      => []
                    ];
                } else {
                    $childrenMap[$mId][] = [
                        'service_id'    => $sId,
                        'master_id'     => $mId,
                        'profession_id' => $profId,
                        'name'          => trim((string)$r['name']),
                        'slug'          => (string)($r['filename'] ?? '')
                    ];
                }
            }

            foreach ($childrenMap as $mId => $childList) {
                if (isset($mastersMap[$mId])) {
                    $mastersMap[$mId]['children'] = $childList;
                }
            }
            $specializations = array_values($mastersMap);
        } catch (\Throwable $e) {
            error_log("API specializations query error: " . $e->getMessage());
        }

        // Determine if parent category has sub-sub categories
        $hasParentSubSubs = false;
        if ($parentFilter > 0 && $pdo) {
            try {
                $stmtChk2 = $pdo->prepare("SELECT COUNT(*) FROM list_services WHERE profession_id = ? AND master_id > 0");
                $stmtChk2->execute([$parentFilter]);
                $hasParentSubSubs = ((int)$stmtChk2->fetchColumn() > 0);
            } catch (\Throwable $e) {}
        }

        // If user_id is provided, fetch their selected category IDs (sub-sub or direct sub)
        if ($requestedUserId > 0) {
            try {
                if ($hasParentSubSubs) {
                    $stmtUserServ = $pdo->prepare("SELECT rs.service_id 
                        FROM rel_services rs 
                        JOIN list_services ls ON rs.service_id = ls.service_id 
                        WHERE rs.user_id = ? AND ls.master_id > 0");
                    $stmtUserServ->execute([$requestedUserId]);
                } else {
                    $stmtUserServ = $pdo->prepare("SELECT rs.service_id 
                        FROM rel_services rs 
                        JOIN list_services ls ON rs.service_id = ls.service_id 
                        WHERE rs.user_id = ? AND ls.master_id = 0 AND (ls.profession_id = ? OR ? = 0)");
                    $stmtUserServ->execute([$requestedUserId, $parentFilter, $parentFilter]);
                }
                $selectedServiceIds = array_map('intval', $stmtUserServ->fetchAll(PDO::FETCH_COLUMN));
            } catch (\Throwable $e) {}
        }
    }

    // Output JSON response with both legacy and standard structures for 100% compatibility
    echo json_encode([
        'status' => 'success',
        'profile_per_page' => $profilePerPage,
        'selected_profession_id' => $parentFilter,
        'selected_sub_id' => $subFilter,
        'has_subsubs' => $hasParentSubSubs,
        'count_categories' => count($categories),
        'count_subcategories' => count($subcategories),
        'count_subsubcategories' => count($subsubcategories),
        'categories' => $categories,
        'subcategories' => $subcategories,
        'subsubcategories' => $subsubcategories,
        'specializations' => $specializations,
        'selected_services' => $selectedServiceIds,
        'top' => $categories,
        'sub' => $subcategories,
        'subsub' => $subsubcategories
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
