<?php
// api-search.php - Member Listings API handler for Home Search & Member streams
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/bd_template_helpers.php';

/**
 * Fetch all active members from live BD API (or local database fallback)
 */
function getBdMembers(string $keyword = '', int $limit = 12): array
{
    $members = [];
    $rawList = null;

    // 1. Try Live Brilliant Directories Cloud API
    if (defined('BD_API_KEY') && !empty(BD_API_KEY)) {
        $url = rtrim(BD_BASE_URL, '/') . '/user/get';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'X-Api-Key: ' . BD_API_KEY,
                'Accept: application/json'
            ],
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        $raw = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw && $httpCode === 200) {
            $json = json_decode($raw, true);
            if (isset($json['status']) && $json['status'] === 'success' && !empty($json['message'])) {
                $rawList = $json['message'];
            }
        }
    }

    // 2. Fallback to local MySQL database (launc58413_directory -> users_data)
    if ($rawList === null) {
        $pdo = getDbConnection();
        if ($pdo) {
            try {
                $stmt = $pdo->query("SELECT * FROM `users_data` WHERE `active` = '2' OR `active` = '1' ORDER BY `user_id` ASC LIMIT 50");
                $rawList = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                error_log("DB Member read error: " . $e->getMessage());
            }
        }
    }

    if (empty($rawList)) {
        return [];
    }

    $pdo = getDbConnection();
    $professionsMap = [];
    $subcategoriesByProf = [];
    if ($pdo) {
        try {
            $stmtProf = $pdo->query("SELECT profession_id, name FROM `list_professions`");
            while ($pRow = $stmtProf->fetch(PDO::FETCH_ASSOC)) {
                $professionsMap[(int)$pRow['profession_id']] = trim((string)$pRow['name']);
            }
            $stmtSub = $pdo->query("
                SELECT profession_id, name 
                FROM `list_services` 
                WHERE (master_id = 0 OR master_id IS NULL OR master_id = '') 
                ORDER BY sort_order ASC, name ASC
            ");
            while ($subRow = $stmtSub->fetch(PDO::FETCH_ASSOC)) {
                $subcategoriesByProf[(int)$subRow['profession_id']][] = trim((string)$subRow['name']);
            }
        } catch (Throwable $e) {}
    }

    $kw = mb_strtolower(trim($keyword));
    $seenUserIds = [];

    foreach ($rawList as $u) {
        // Skip default admin user
        $uId = (int)($u['user_id'] ?? 0);
        if ($uId <= 0 || isset($seenUserIds[$uId])) {
            continue;
        }
        $seenUserIds[$uId] = true;
        $fName = trim((string)($u['first_name'] ?? ''));
        $lName = trim((string)($u['last_name'] ?? ''));
        $fullName = trim($fName . ' ' . $lName);
        $company = trim((string)($u['company'] ?? ''));

        if ($uId === 5 && stripos($fullName, 'Admin') !== false) {
            continue;
        }

        // Skip genuinely blank-name entries
        $displayName = $fullName ?: $company;
        if (empty($displayName)) {
            continue;
        }

        $profId = (int)($u['profession_id'] ?? 0);
        $position = trim((string)($u['position'] ?? ''));
        $category = $professionsMap[$profId] ?? trim((string)($u['profession_name'] ?? ''));
        $rawSubs = trim((string)($u['all_subcategories'] ?? $u['service'] ?? ''));
        $specialtiesList = ($rawSubs !== '') ? array_values(array_filter(array_map('trim', explode(',', $rawSubs)))) : [];
        $specialtiesText = !empty($specialtiesList) ? implode(', ', array_unique($specialtiesList)) : '';
        $desc = trim((string)($u['search_description'] ?? $u['about_me'] ?? ''));

        $city = trim((string)($u['city'] ?? ''));
        $state = trim((string)($u['state_ln'] ?? $u['state_code'] ?? ''));
        $country = trim((string)($u['country_ln'] ?? $u['country'] ?? ''));
        $zip = trim((string)($u['zip_code'] ?? ''));
        $phone = trim((string)($u['phone_number'] ?? ''));
        $email = trim((string)($u['email'] ?? ''));
        $services = trim((string)($u['all_subcategories'] ?? $u['service'] ?? ''));

        $locParts = array_filter(array_map('trim', [$city, $state, $country, $zip]), function($val) {
            return $val !== '' && $val !== null;
        });
        $formattedLocation = implode(', ', $locParts);
        
        // Resolve image URL
        $img = trim((string)($u['image_main_file'] ?? $u['profile_photo'] ?? ''));
        if (empty($img)) {
            $img = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';
        } elseif (strpos($img, 'http') !== 0) {
            $img = 'https://stitchshe.directoryup.com/' . ltrim($img, '/');
        }

        // Keyword filter if specified
        if ($kw !== '') {
            $haystack = mb_strtolower($fullName . ' ' . $company . ' ' . $position . ' ' . $category . ' ' . $specialtiesText . ' ' . $city . ' ' . $state . ' ' . $desc . ' ' . $services);
            if (mb_strpos($haystack, $kw) === false) {
                continue;
            }
        }

        $members[] = [
            'id' => $uId,
            'name' => $fullName ?: ($company ?: 'Artisan Specialist'),
            'company' => $company ?: $fullName,
            'position' => $position,
            'category' => $category,
            'specialties' => $specialtiesText,
            'city' => $city,
            'state' => $state,
            'country' => $country,
            'zip_code' => $zip,
            'location' => $formattedLocation,
            'phone' => $phone,
            'email' => $email,
            'image' => $img,
            'description' => $desc,
            'filename' => $u['filename'] ?? '',
            'rating' => 5,
            'verified' => true
        ];

        if (count($members) >= $limit) {
            break;
        }
    }

    return $members;
}


/**
 * Detailed search for search_results.php with keyword, location, sorting & rating
 */
function getDetailedSearchResults(
    string $keyword = '', 
    string $location = '', 
    string $sort = '', 
    int $rating = 0, 
    string $defaultSort = 'alphabet-asc',
    string $keywordFilter = 'level_3',
    string $ignorePriority = '0',
    string $category = '',
    string $subCategory = ''
): array
{
    $pdo = getDbConnection();
    if (!$pdo) {
        return [];
    }

    // 1. Fetch from local DB with professions & latest photo (deduplicated by user_id)
    $sql = "SELECT u.*, p.name AS profession_name, 
            (SELECT ph.file FROM `users_photo` ph WHERE ph.user_id = u.user_id ORDER BY (ph.type = 'photo') DESC, ph.photo_id DESC LIMIT 1) AS photo_file 
            FROM `users_data` u 
            LEFT JOIN `list_professions` p ON u.profession_id = p.profession_id 
            WHERE u.active IN ('1','2') AND u.user_id != 5
            GROUP BY u.user_id";
    $stmt = $pdo->query($sql);
    $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

    // Batch prefetch all subscription_types + users_meta in 2 queries (zero N+1 queries)
    $subscriptionMap = [];
    try {
        $stStmt = $pdo->query("SELECT * FROM `subscription_types`");
        if ($stStmt) {
            foreach ($stStmt->fetchAll(PDO::FETCH_ASSOC) as $stRow) {
                $sid = (int)($stRow['subscription_id'] ?? 0);
                if ($sid > 0) {
                    $stRow['__found'] = true;
                    $subscriptionMap[$sid] = $stRow;
                }
            }
        }
        if (!empty($subscriptionMap)) {
            $umStmt = $pdo->query("SELECT `database_id`, `key`, `value` FROM `users_meta` WHERE `database` = 'subscription_types'");
            if ($umStmt) {
                foreach ($umStmt->fetchAll(PDO::FETCH_ASSOC) as $umRow) {
                    $sid = (int)($umRow['database_id'] ?? 0);
                    $k = (string)($umRow['key'] ?? '');
                    if ($sid > 0 && $k !== '' && isset($subscriptionMap[$sid])) {
                        $subscriptionMap[$sid][$k] = $umRow['value'];
                    }
                }
            }
        }
    } catch (\Throwable $e) {
        error_log('api-search batch subscription prefetch error: ' . $e->getMessage());
    }
    // Determine logged-in viewer ID and membership plan
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @session_start();
    }
    $viewerUserId = (int)($_SESSION['user_id'] ?? $_COOKIE['userid'] ?? 0);
    $viewerSubId = 0;
    if ($viewerUserId > 0) {
        if ($pdo) {
            try {
                $vStmt = $pdo->prepare("SELECT `subscription_id` FROM `users_data` WHERE `user_id` = ? LIMIT 1");
                $vStmt->execute([$viewerUserId]);
                $viewerSubId = (int)$vStmt->fetchColumn();
            } catch (\Throwable $e) {}
        }
        if ($viewerSubId <= 0 && !empty($_SESSION['user_data']['subscription_id'])) {
            $viewerSubId = (int)$_SESSION['user_data']['subscription_id'];
        }
        if ($viewerSubId <= 0 && !empty($_SESSION['subscription_id'])) {
            $viewerSubId = (int)$_SESSION['subscription_id'];
        }
    }
    $isViewerLoggedIn = ($viewerUserId > 0 && $viewerSubId > 0) || (session_status() === PHP_SESSION_ACTIVE && (!empty($_SESSION['member_logged_in']) || !empty($_SESSION['user_id'])));

    // Extract logged-in viewer plan's allowed search plans from Hidden Member Profile Settings
    // Brilliant Directories Rule: "If you select all options or deselect all options, this member can search for all valid listings."
    $viewerAllowedPlanIds = [];
    $viewerHasPlanFilter = false;
    if ($isViewerLoggedIn && $viewerSubId > 0 && isset($subscriptionMap[$viewerSubId])) {
        $viewerSub = $subscriptionMap[$viewerSubId];
        $vRawPerms = (string)($viewerSub['search_membership_permissions'] ?? '');
        if ($vRawPerms !== '' && $vRawPerms !== ',') {
            $vTokens = array_values(array_filter(array_map('trim', explode(',', $vRawPerms)), static fn($t) => $t !== ''));
            $numTokens = [];
            foreach ($vTokens as $tok) {
                if (ctype_digit($tok) && (int)$tok > 0) {
                    $numTokens[] = (int)$tok;
                }
            }
            $allSystemPlanIds = array_map('intval', array_keys($subscriptionMap));
            // Only apply filtering if a specific subset of plans is selected (not all, and not none)
            if (!empty($numTokens) && count($numTokens) < count($allSystemPlanIds)) {
                $viewerAllowedPlanIds = $numTokens;
                $viewerHasPlanFilter = true;
            }
        }
    }

    // 2. Fetch live data from BD API if configured (with cursor pagination)
    $bdRaw = null;
    $bdFetchComplete = false;
    $bdExpectedTotal = 0;
    if (defined('BD_API_KEY') && !empty(BD_API_KEY)) {
        $bdRaw = [];
        $nextCursor = '';
        $seenCursors = [];
        $pageCount = 0;
        $maxPages = 20;
        $bdFetchComplete = true;

        do {
            $pageCount++;
            $apiUrl = rtrim(BD_BASE_URL, '/') . '/user/get';
            if ($nextCursor !== '') {
                $apiUrl .= '?page=' . rawurlencode($nextCursor);
            }
            $ch = curl_init($apiUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['X-Api-Key: ' . BD_API_KEY, 'Accept: application/json'],
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => false
            ]);
            $raw = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if (!$raw || $code !== 200) {
                $bdFetchComplete = false;
                break;
            }
            $json = json_decode($raw, true);
            if (!isset($json['message']) || !is_array($json['message'])) {
                $bdFetchComplete = false;
                break;
            }
            if ($bdExpectedTotal <= 0 && isset($json['total']) && is_numeric($json['total'])) {
                $bdExpectedTotal = (int)$json['total'];
            }
            foreach ($json['message'] as $bm) {
                $bmUid = (int)($bm['user_id'] ?? 0);
                if ($bmUid > 0) {
                    $bdRaw[$bmUid] = $bm;
                }
            }
            $nextCursor = trim((string)($json['next_page'] ?? ''));
            if ($nextCursor === '' || isset($seenCursors[$nextCursor])) {
                break;
            }
            $seenCursors[$nextCursor] = true;
        } while ($pageCount < $maxPages);

        if ($nextCursor !== '' || ($bdExpectedTotal > 0 && count($bdRaw) < $bdExpectedTotal)) {
            $bdFetchComplete = false;
        }
        if (empty($bdRaw)) {
            $bdRaw = null;
            $bdFetchComplete = false;
        }
    }

    // 3. Auto-sync & merge / delete members based on live BD Cloud API
    if (!empty($bdRaw) && is_array($bdRaw) && count($bdRaw) >= 5) {
        $existingLocalIds = array_map('intval', array_column($rows, 'user_id'));

        // A. Add new members from BD Cloud API that are missing locally
        foreach ($bdRaw as $apiUid => $apiUser) {
            $apiUid = (int)$apiUid;
            if ($apiUid <= 0 || $apiUid === 5) {
                continue;
            }
            if (!in_array($apiUid, $existingLocalIds, true)) {
                // New member added on BD Cloud! Add to rows immediately
                $rows[] = $apiUser;
                // Auto-sync into local MySQL users_data
                if ($pdo) {
                    try {
                        $ins = $pdo->prepare("
                            INSERT INTO `users_data` (
                                `user_id`, `email`, `first_name`, `last_name`, `company`, `city`, `state_ln`, `zip_code`, `phone_number`, `active`, `profession_id`, `position`, `search_description`
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 2, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE
                                `first_name` = VALUES(`first_name`),
                                `last_name` = VALUES(`last_name`),
                                `company` = VALUES(`company`),
                                `city` = VALUES(`city`),
                                `profession_id` = VALUES(`profession_id`),
                                `position` = VALUES(`position`),
                                `search_description` = VALUES(`search_description`),
                                `active` = 2
                        ");
                        $ins->execute([
                            $apiUid,
                            $apiUser['email'] ?? '',
                            $apiUser['first_name'] ?? '',
                            $apiUser['last_name'] ?? '',
                            $apiUser['company'] ?? '',
                            $apiUser['city'] ?? '',
                            $apiUser['state_ln'] ?? $apiUser['state_code'] ?? '',
                            $apiUser['zip_code'] ?? '',
                            $apiUser['phone_number'] ?? '',
                            (int)($apiUser['profession_id'] ?? 1),
                            $apiUser['position'] ?? '',
                            $apiUser['search_description'] ?? ''
                        ]);
                    } catch (Throwable $e) {
                        error_log("Auto-sync new member error: " . $e->getMessage());
                    }
                }
            }
        }

        // B. Automatically delete members locally that have been deleted in BD Cloud API (only when full API response succeeded)
        if ($bdFetchComplete) {
            $filteredRows = [];
            foreach ($rows as $r) {
                $rUid = (int)($r['user_id'] ?? 0);
                if ($rUid > 0 && $rUid !== 5) {
                    // If member is not present in live BD Cloud API response:
                    if (!isset($bdRaw[$rUid])) {
                        // Delete from local database so it stays completely in sync
                        if ($pdo) {
                            try {
                                $pdo->prepare("DELETE FROM `users_data` WHERE `user_id` = ?")->execute([$rUid]);
                                $pdo->prepare("DELETE FROM `users_photo` WHERE `user_id` = ?")->execute([$rUid]);
                            } catch (Throwable $e) {
                                error_log("Auto-delete member error: " . $e->getMessage());
                            }
                        }
                        continue; // Skip from search results
                    }
                }
                $filteredRows[] = $r;
            }
            $rows = $filteredRows;
        }
    }

    $members = [];
    $seenUserIds = [];
    $kw = mb_strtolower(trim($keyword));
    $loc = mb_strtolower(trim($location));
    $catFilter = mb_strtolower(trim($category));
    $normCatFilter = str_replace(['-', '_'], ' ', $catFilter);
    $subCatFilter = mb_strtolower(trim($subCategory));
    $normSubCatFilter = str_replace(['-', '_'], ' ', $subCatFilter);

    // Dynamic resolution of category slugs/names/IDs to database IDs (Top-Level & Sub/Sub-Sub-Level)
    $targetProfessionId = 0;
    $targetServiceIds = [];
    $targetSubServiceIds = [];

    if ($pdo) {
        if ($catFilter !== '' && $catFilter !== 'all' && $catFilter !== 'any') {
            // Check list_professions (Top-Level Category)
            try {
                $stP = $pdo->prepare("SELECT profession_id FROM `list_professions` WHERE `filename` = ? OR `profession_id` = ? OR `name` = ? LIMIT 1");
                $stP->execute([$catFilter, is_numeric($catFilter) ? (int)$catFilter : 0, $catFilter]);
                $pIdVal = $stP->fetchColumn();
                if ($pIdVal) {
                    $targetProfessionId = (int)$pIdVal;
                }
            } catch (\Throwable $e) {}

            // Check list_services (Sub-Level & Sub-Sub-Level Category)
            try {
                $stS = $pdo->prepare("SELECT service_id, master_id, profession_id FROM `list_services` WHERE `filename` = ? OR `service_id` = ? OR `name` = ? LIMIT 1");
                $stS->execute([$catFilter, is_numeric($catFilter) ? (int)$catFilter : 0, $catFilter]);
                $sRow = $stS->fetch(PDO::FETCH_ASSOC);
                if ($sRow) {
                    $sId = (int)$sRow['service_id'];
                    $targetServiceIds[] = $sId;
                    if (empty($sRow['master_id'])) {
                        // Sub-Level category: fetch all child sub-sub categories
                        $stChild = $pdo->prepare("SELECT service_id FROM `list_services` WHERE `master_id` = ?");
                        $stChild->execute([$sId]);
                        while ($cId = $stChild->fetchColumn()) {
                            $targetServiceIds[] = (int)$cId;
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        if ($subCatFilter !== '' && $subCatFilter !== 'all' && $subCatFilter !== 'any') {
            try {
                $stSub = $pdo->prepare("SELECT service_id, master_id FROM `list_services` WHERE `filename` = ? OR `service_id` = ? OR `name` = ? LIMIT 1");
                $stSub->execute([$subCatFilter, is_numeric($subCatFilter) ? (int)$subCatFilter : 0, $subCatFilter]);
                $subRow = $stSub->fetch(PDO::FETCH_ASSOC);
                if ($subRow) {
                    $subIdVal = (int)$subRow['service_id'];
                    $targetSubServiceIds[] = $subIdVal;
                    if (empty($subRow['master_id'])) {
                        $stSubChild = $pdo->prepare("SELECT service_id FROM `list_services` WHERE `master_id` = ?");
                        $stSubChild->execute([$subIdVal]);
                        while ($scId = $stSubChild->fetchColumn()) {
                            $targetSubServiceIds[] = (int)$scId;
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }
    }

    // Pre-fetch all user services from local MySQL rel_services
    $userServicesMap = [];
    $userServiceNamesMap = [];
    $professionsMap = [];
    $professionsSlugMap = [];
    $subcategoriesByProf = [];
    $reviewsMap = [];
    if ($pdo) {
        try {
            $stmtRS = $pdo->query("
                SELECT r.user_id, r.service_id, s.name as service_name, s.filename as service_slug, s.master_id, s.profession_id 
                FROM `rel_services` r 
                JOIN `list_services` s ON r.service_id = s.service_id
            ");
            while ($rs = $stmtRS->fetch(PDO::FETCH_ASSOC)) {
                $uid = (int)$rs['user_id'];
                $userServicesMap[$uid][] = $rs;
                $userServiceNamesMap[$uid][] = $rs['service_name'];
            }
        } catch (Throwable $e) {}

        // Pre-fetch professions dictionary from list_professions
        try {
            $stmtProf = $pdo->query("SELECT profession_id, name, filename FROM `list_professions`");
            while ($pRow = $stmtProf->fetch(PDO::FETCH_ASSOC)) {
                $pId = (int)$pRow['profession_id'];
                $pName = trim((string)$pRow['name']);
                $pSlug = trim((string)($pRow['filename'] ?? ''));
                $professionsMap[$pId] = $pName;
                if ($pSlug !== '') {
                    $professionsSlugMap[$pSlug] = $pId;
                }
            }
        } catch (Throwable $e) {}

        // Pre-fetch reviews and ratings for all members in 1 batch query (zero N+1)
        try {
            $rStmt = $pdo->query("
                SELECT user_id, 
                       COUNT(*) AS review_count, 
                       COALESCE(ROUND(AVG(NULLIF(rating_overall, 0))), 0) AS overall_rating,
                       COALESCE(AVG(NULLIF(rating_overall, 0)), 0) AS avg_rating
                FROM `users_reviews` 
                WHERE review_status IN (1, 2, 4) 
                GROUP BY user_id
            ");
            if ($rStmt) {
                while ($rRow = $rStmt->fetch(PDO::FETCH_ASSOC)) {
                    $reviewsMap[(int)$rRow['user_id']] = [
                        'count' => (int)$rRow['review_count'],
                        'rating' => (int)$rRow['overall_rating'],
                        'avg' => (float)$rRow['avg_rating']
                    ];
                }
            }
        } catch (\Throwable $e) {}

        // Pre-fetch subcategories from list_services (master_id = 0) grouped by profession_id
        try {
            $stmtSub = $pdo->query("
                SELECT service_id, profession_id, name 
                FROM `list_services` 
                WHERE (master_id = 0 OR master_id IS NULL OR master_id = '') 
                ORDER BY sort_order ASC, name ASC
            ");
            while ($subRow = $stmtSub->fetch(PDO::FETCH_ASSOC)) {
                $pId = (int)$subRow['profession_id'];
                $subcategoriesByProf[$pId][] = trim((string)$subRow['name']);
            }
        } catch (Throwable $e) {}
    }

    foreach ($rows as $u) {
        $uId = (int)$u['user_id'];
        if ($uId <= 0 || isset($seenUserIds[$uId])) {
            continue;
        }
        $seenUserIds[$uId] = true;
        $bdUser = $bdRaw[$uId] ?? null;

        $fName = trim((string)($bdUser['first_name'] ?? $u['first_name'] ?? ''));
        $lName = trim((string)($bdUser['last_name'] ?? $u['last_name'] ?? ''));
        $fullName = trim($fName . ' ' . $lName);
        $company = trim((string)($bdUser['company'] ?? $u['company'] ?? ''));

        // Skip genuinely blank-name entries
        $displayName = $fullName ?: $company;
        if (empty($displayName)) {
            continue;
        }

        // 1. Position from users_data
        $position = trim((string)($u['position'] ?? $bdUser['position'] ?? ''));

        // 2. Category from list_professions based on profession_id
        $profId = (int)($bdUser['profession_id'] ?? $u['profession_id'] ?? 0);
        if ($profId <= 0 && !empty($u['profession_id'])) {
            $profId = (int)$u['profession_id'];
        }
        $categoryName = $professionsMap[$profId] ?? trim((string)($u['profession_name'] ?? ''));

        // 3. Specialties: Fetch corresponding subcategories using profession_id
        $specialtiesList = [];
        if (!empty($userServicesMap[$uId])) {
            foreach ($userServicesMap[$uId] as $srv) {
                if ((int)$srv['profession_id'] === $profId && empty($srv['master_id'])) {
                    $specialtiesList[] = $srv['service_name'];
                }
            }
        }
        $specialtiesText = !empty($specialtiesList) ? implode(', ', array_unique($specialtiesList)) : '';

        // 4. Description from users_data search_description
        $desc = trim((string)($u['search_description'] ?? $bdUser['search_description'] ?? ''));
        if (empty($desc)) {
            $desc = trim(strip_tags((string)($u['about_me'] ?? $bdUser['about_me'] ?? '')));
        }

        // 5. Location from users_data: city, state_ln, country_ln, zip_code
        // Formatted in exact order: City, State, Country, Zip Code
        $city = trim((string)($u['city'] ?? $bdUser['city'] ?? ''));
        $state = trim((string)($u['state_ln'] ?? $bdUser['state_ln'] ?? $u['state_code'] ?? ''));
        $country = trim((string)($u['country_ln'] ?? $bdUser['country_ln'] ?? ''));
        $zip = trim((string)($u['zip_code'] ?? $bdUser['zip_code'] ?? ''));
        $address = trim((string)($u['address1'] ?? $bdUser['address1'] ?? ''));

        $locParts = array_filter(array_map('trim', [$city, $state, $country, $zip]), function($val) {
            return $val !== '' && $val !== null;
        });
        $formattedLocation = implode(', ', $locParts);

        $phone = trim((string)($bdUser['phone_number'] ?? $u['phone_number'] ?? ''));
        $email = trim((string)($bdUser['email'] ?? $u['email'] ?? ''));
        $lat = trim((string)($bdUser['lat'] ?? $u['lat'] ?? ''));
        $lon = trim((string)($bdUser['lon'] ?? $u['lon'] ?? ''));
        $filename = trim((string)($bdUser['filename'] ?? $u['filename'] ?? ''));

        $userServices = $userServicesMap[$uId] ?? [];
        $userServiceIds = !empty($userServices) ? array_map('intval', array_column($userServices, 'service_id')) : [];

        // Category filter (if chosen via URL category, service, profession or category search module)
        if ($catFilter !== '' && $catFilter !== 'all' && $catFilter !== 'any') {
            $memCat = mb_strtolower($categoryName);
            $catMatched = false;

            // 1. Direct match on Top-Level Profession ID (via resolved target ID or slug)
            if ($targetProfessionId > 0 && ($profId === $targetProfessionId || (int)($u['profession_id'] ?? 0) === $targetProfessionId)) {
                $catMatched = true;
            }

            // 2. Direct match on Sub/Sub-Sub-Level Service IDs
            if (!$catMatched && !empty($targetServiceIds) && !empty($userServiceIds)) {
                if (!empty(array_intersect($targetServiceIds, $userServiceIds))) {
                    $catMatched = true;
                }
            }

            // 3. Fallback match on profession name or profession slug
            if (!$catMatched) {
                if ($memCat === $catFilter || $memCat === $normCatFilter || (string)$u['profession_id'] === $catFilter || (string)$profId === $catFilter) {
                    $catMatched = true;
                } elseif (mb_strpos($memCat, $normCatFilter) !== false || mb_strpos($normCatFilter, $memCat) !== false) {
                    $catMatched = true;
                } elseif (isset($professionsSlugMap[$catFilter]) && ($profId === (int)$professionsSlugMap[$catFilter] || (int)($u['profession_id'] ?? 0) === (int)$professionsSlugMap[$catFilter])) {
                    $catMatched = true;
                }
            }

            // 4. Match against user's services in rel_services (by ID, slug, or name)
            if (!$catMatched && !empty($userServices)) {
                foreach ($userServices as $srv) {
                    $sId = (string)($srv['service_id'] ?? '');
                    $sName = mb_strtolower($srv['service_name'] ?? '');
                    $sSlug = mb_strtolower($srv['service_slug'] ?? '');
                    $sNormName = str_replace(['-', '_'], ' ', $sName);

                    if ($sId === $catFilter || $sSlug === $catFilter || $sName === $catFilter ||
                        $sNormName === $normCatFilter ||
                        mb_strpos($sSlug, $catFilter) !== false || mb_strpos($catFilter, $sSlug) !== false ||
                        mb_strpos($sName, $catFilter) !== false || mb_strpos($catFilter, $sName) !== false ||
                        mb_strpos($sNormName, $normCatFilter) !== false || mb_strpos($normCatFilter, $sNormName) !== false) {
                        $catMatched = true;
                        break;
                    }
                }
            }

            // 5. Match against specialtiesText
            if (!$catMatched && !empty($specialtiesText)) {
                $specLower = mb_strtolower($specialtiesText);
                if (mb_strpos($specLower, $catFilter) !== false || mb_strpos($specLower, $normCatFilter) !== false) {
                    $catMatched = true;
                }
            }

            if (!$catMatched) {
                continue;
            }
        }

        // Sub-Category filter (chosen via "Specializing in:" dropdown or subcategory routing)
        if ($subCatFilter !== '' && $subCatFilter !== 'all' && $subCatFilter !== 'any') {
            $subMatched = false;

            // 1. Direct match on resolved Sub-Category Service IDs
            if (!empty($targetSubServiceIds) && !empty($userServiceIds)) {
                if (!empty(array_intersect($targetSubServiceIds, $userServiceIds))) {
                    $subMatched = true;
                }
            }

            // 2. Match against user's services in rel_services (by ID, slug, or name)
            if (!$subMatched && !empty($userServices)) {
                foreach ($userServices as $srv) {
                    $sId = (string)($srv['service_id'] ?? '');
                    $sName = mb_strtolower($srv['service_name'] ?? '');
                    $sSlug = mb_strtolower($srv['service_slug'] ?? '');
                    $sNormName = str_replace(['-', '_'], ' ', $sName);

                    if ($sId === $subCatFilter || $sSlug === $subCatFilter || $sName === $subCatFilter ||
                        $sNormName === $normSubCatFilter ||
                        mb_strpos($sSlug, $subCatFilter) !== false || mb_strpos($subCatFilter, $sSlug) !== false ||
                        mb_strpos($sName, $subCatFilter) !== false || mb_strpos($subCatFilter, $sName) !== false ||
                        mb_strpos($sNormName, $normSubCatFilter) !== false || mb_strpos($normSubCatFilter, $sNormName) !== false) {
                        $subMatched = true;
                        break;
                    }
                }
            }

            // 3. Match against specialtiesText
            if (!$subMatched && !empty($specialtiesText)) {
                $specLower = mb_strtolower($specialtiesText);
                if (mb_strpos($specLower, $subCatFilter) !== false || mb_strpos($specLower, $normSubCatFilter) !== false) {
                    $subMatched = true;
                }
            }

            if (!$subMatched) {
                continue;
            }
        }

        // Image resolving: BD Cloud API photo or local database photo
        $img = '';
        if (!empty($bdUser['image_main_file'])) {
            $img = $bdUser['image_main_file'];
        } elseif (!empty($bdUser['profile_photo'])) {
            $img = $bdUser['profile_photo'];
        } elseif (!empty($u['photo_file'])) {
            $folder = (strpos($u['photo_file'], 'limage-') === 0) ? 'logos/profile/' : 'pictures/profile/';
            $localRel = $folder . $u['photo_file'];
            if (file_exists(__DIR__ . '/' . $localRel)) {
                $img = '/CloneBD-Site-58413/' . $localRel;
            } else {
                $img = 'https://stitchshe.directoryup.com/' . $localRel;
            }
        }
        if (!empty($img) && strpos($img, 'http') !== 0 && strpos($img, '/') !== 0) {
            $img = 'https://stitchshe.directoryup.com/' . ltrim($img, '/');
        }
        if (empty($img)) {
            $img = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';
        }

        // Keyword filter: Respects Edit Post Settings "keyword_search_filter"
        if ($kw !== '') {
            if ($keywordFilter === 'level_2') {
                // Search Default Fields Only (faster, standard name/company/location)
                $haystack = mb_strtolower($fullName . ' ' . $company . ' ' . $city . ' ' . $state);
            } else {
                // Search Default Fields + Custom Fields (level_3, comprehensive)
                $haystack = mb_strtolower($fullName . ' ' . $company . ' ' . $position . ' ' . $categoryName . ' ' . $desc . ' ' . $city . ' ' . $state . ' ' . $specialtiesText);
            }
            if (mb_strpos($haystack, $kw) === false) {
                continue;
            }
        }

        // Location filter
        if ($loc !== '') {
            $locFields = [
                $city,
                $state,
                $zip,
                $country,
                $address,
                $u['city'] ?? '',
                $u['state'] ?? '',
                $u['state_code'] ?? '',
                $u['state_ln'] ?? '',
                $u['zip_code'] ?? '',
                $u['country_code'] ?? '',
                $u['country_ln'] ?? '',
                $bdUser['city'] ?? '',
                $bdUser['state_ln'] ?? '',
                $bdUser['zip_code'] ?? ''
            ];
            $locHaystack = mb_strtolower(implode(' ', array_filter(array_map('strval', $locFields))));
            if (mb_strpos($locHaystack, $loc) === false) {
                continue;
            }
        }

        // Enforce Membership Plan Search Visibility & Priority rules dynamically from DB
        $subId = (int)($bdUser['subscription_id'] ?? $u['subscription_id'] ?? 0);
        $sub = $subscriptionMap[$subId] ?? [];
        if (!empty($sub)) {
            // Skip archived or non-searchable plans
            if ((int)($sub['sub_active'] ?? 0) !== 0) {
                continue;
            }
            if ((string)($sub['searchable'] ?? '1') === '0') {
                continue;
            }
            // 1. RULE: Hidden Member Profile Settings (Checked = SHOW, Unchecked = HIDE)
            // Filtering is strictly based on the LOGGED-IN VIEWER'S membership plan:
            if ($isViewerLoggedIn && $viewerSubId > 0 && $viewerHasPlanFilter) {
                if (!in_array($subId, $viewerAllowedPlanIds, true)) {
                    // Target member's plan is not checked in viewer plan's Hidden Member Profile Settings -> HIDE!
                    continue;
                }
            }

            // 2. RULE: Unregistered Visitor / Guest Access (when viewer is not logged in)
            if (!$isViewerLoggedIn) {
                // Enforce Members-Only Restriction level 1 (hide search results for guests)
                $memberRestriction = trim((string)($sub['membership_restriction'] ?? '0'));
                $mRestrTokens = array_map('trim', explode(',', $memberRestriction));
                if (in_array('1', $mRestrTokens, true) || in_array('search_results', $mRestrTokens, true) || $memberRestriction === 'members_only') {
                    continue;
                }

                // Check if target plan permits unregistered visitors (token 'visitor')
                $rawPerms = trim((string)($sub['search_membership_permissions'] ?? ''));
                if ($rawPerms !== '' && $rawPerms !== ',') {
                    $permTokens = array_values(array_filter(array_map(static function ($t) {
                        return strtolower(trim($t));
                    }, explode(',', $rawPerms)), static fn($t) => $t !== ''));
                    $visitorAllowed = in_array('visitor', $permTokens, true) && !in_array('members_only', $permTokens, true);
                    if (!$visitorAllowed) {
                        continue;
                    }
                } elseif ($rawPerms === ',') {
                    continue;
                }
            }
        }

        $searchPriority = !empty($sub) ? (int)($sub['search_priority'] ?? 99) : 99;
        $hideSpecialties = (!empty($sub) && (string)($sub['hide_specialties'] ?? '0') === '1');
        $badgeFile = !empty($sub['category_badge']) ? ltrim((string)$sub['category_badge'], '/') : '';
        $isVerified = !empty($u['verified']) || !empty($bdUser['verified']);

        // Dynamic ratings & reviews from pre-fetched reviewsMap
        $userReview = $reviewsMap[$uId] ?? ['count' => 0, 'rating' => 0, 'avg' => 0.0];
        $overallRating = (int)($userReview['rating'] ?? 0);
        $reviewCount = (int)($userReview['count'] ?? 0);

        // Overall Rating Filter: 0 = Any Rating, 1..5 = Minimum Star Rating
        if ($rating > 0 && $overallRating < $rating) {
            continue;
        }

        $members[] = [
            'id' => $uId,
            'name' => $fullName ?: ($company ?: 'Member'),
            'first_name' => $fName,
            'last_name' => $lName,
            'company' => $company ?: $fullName,
            'position' => $position,
            'profession_id' => $profId,
            'category' => $categoryName,
            'city' => $city,
            'state' => $state,
            'state_ln' => $state,
            'zip_code' => $zip,
            'country' => $country,
            'country_ln' => $country,
            'address' => $address,
            'location' => $formattedLocation,
            'phone' => $phone,
            'email' => $email,
            'image' => $img,
            'description' => $desc,
            'lat' => $lat,
            'lon' => $lon,
            'filename' => $filename,
            'verified' => $isVerified,
            'subscription_id' => $subId,
            'subscription' => $sub,
            'search_priority' => $searchPriority,
            'level' => $subId,
            'badge' => $badgeFile,
            'specialties' => $hideSpecialties ? '' : $specialtiesText,
            'overall_rating' => $overallRating,
            'rating' => $overallRating,
            'review_count' => $reviewCount,
            'reviews' => $reviewCount
        ];
    }

    // Determine effective sorting: user-selected sort overrides setting-defined default sort
    $effectiveSort = !empty($sort) ? $sort : $defaultSort;

    $cmp = function($a, $b) use ($effectiveSort) {
        if ($effectiveSort === 'name ASC' || $effectiveSort === 'alphabet-asc') {
            return strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
        } elseif ($effectiveSort === 'name DESC' || $effectiveSort === 'alphabet-desc') {
            return strcasecmp((string)($b['name'] ?? ''), (string)($a['name'] ?? ''));
        } elseif ($effectiveSort === 'last_name_asc') {
            $lnCmp = strcasecmp((string)($a['last_name'] ?? ''), (string)($b['last_name'] ?? ''));
            return $lnCmp !== 0 ? $lnCmp : strcasecmp((string)($a['first_name'] ?? ''), (string)($b['first_name'] ?? ''));
        } elseif ($effectiveSort === 'last_name_desc') {
            $lnCmp = strcasecmp((string)($b['last_name'] ?? ''), (string)($a['last_name'] ?? ''));
            return $lnCmp !== 0 ? $lnCmp : strcasecmp((string)($b['first_name'] ?? ''), (string)($a['first_name'] ?? ''));
        } elseif ($effectiveSort === 'reviews') {
            $revCmp = ((int)($b['review_count'] ?? 0)) <=> ((int)($a['review_count'] ?? 0));
            if ($revCmp !== 0) {
                return $revCmp;
            }
            $ratCmp = ((int)($b['overall_rating'] ?? 0)) <=> ((int)($a['overall_rating'] ?? 0));
            if ($ratCmp !== 0) {
                return $ratCmp;
            }
            return strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
        } elseif ($effectiveSort === 'userid-asc') {
            return (int)$a['id'] <=> (int)$b['id'];
        } elseif ($effectiveSort === 'userid-desc') {
            return (int)$b['id'] <=> (int)$a['id'];
        }
        $prioCmp = ((int)($a['search_priority'] ?? 99)) <=> ((int)($b['search_priority'] ?? 99));
        if ($prioCmp !== 0) {
            return $prioCmp;
        }
        $nameCmp = strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
        return $nameCmp !== 0 ? $nameCmp : ((int)$a['id'] <=> (int)$b['id']);
    };

    if ($effectiveSort === 'random') {
        shuffle($members);
    } elseif (!empty($sort)) {
        // User explicitly picked a sorting option: sort directly without grouping by search priority
        usort($members, $cmp);
    } elseif ($ignorePriority === '0') {
        // Respect Membership Plan Search Priority when using default sort
        usort($members, function($a, $b) use ($cmp) {
            $prioA = (int)($a['search_priority'] ?? 99);
            $prioB = (int)($b['search_priority'] ?? 99);
            if ($prioA !== $prioB) {
                return $prioA <=> $prioB;
            }
            return $cmp($a, $b);
        });
    } else {
        // Ignore Membership Plan Search Priority: sort purely by default sort criteria
        usort($members, $cmp);
    }

    return $members;
}

// Handle AJAX requests
if (isset($_GET['action']) && $_GET['action'] === 'search') {
    header('Content-Type: application/json; charset=utf-8');
    $q = (string)($_GET['q'] ?? '');
    $subFilter = (int)($_GET['subscription_id'] ?? 0);
    $results = getDetailedSearchResults($q, '', '', 0, 'alphabet-asc', 'level_3', '0', '', '');
    if ($subFilter > 0) {
        $results = array_values(array_filter($results, static function ($m) use ($subFilter) {
            return (int)($m['subscription_id'] ?? 0) === $subFilter;
        }));
    }
    $results = array_slice($results, 0, 50);
    echo json_encode([
        'status' => 'success',
        'query' => $q,
        'subscription_id' => $subFilter,
        'count' => count($results),
        'members' => $results
    ]);
    exit;
}

