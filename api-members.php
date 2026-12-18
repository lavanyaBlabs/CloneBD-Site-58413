<?php
// api-members.php - Member Management API & Two-Way Synchronization (Main BD <-> Localhost)
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (!function_exists('setRecordSyncStatus')) {
    @include_once __DIR__ . '/api-contact-form.php';
}

/**
 * Member account status dictionary matching Main BD.
 */
function getMemberStatusMap(): array
{
    return [
        2 => ['label' => 'Active',     'slug' => 'active',     'tone' => 'success'],
        1 => ['label' => 'Not Active', 'slug' => 'not_active', 'tone' => 'neutral'],
        3 => ['label' => 'On Hold',    'slug' => 'on_hold',    'tone' => 'warning'],
        4 => ['label' => 'Cancelled',  'slug' => 'cancelled',  'tone' => 'danger'],
        5 => ['label' => 'Past Due',   'slug' => 'past_due',   'tone' => 'danger'],
        0 => ['label' => 'Incomplete', 'slug' => 'incomplete', 'tone' => 'info'],
    ];
}

/**
 * Normalize BD compact timestamp (YYYYMMDDHHIISS) or SQL datetime into formatted display string.
 */
function formatMemberDate(?string $raw): array
{
    $s = trim((string)$raw);
    if ($s === '' || $s === '0' || str_starts_with($s, '0000-00-00') || str_starts_with($s, '1970-01-01')) {
        return ['display' => '', 'iso' => '', 'sort' => 0];
    }

    if (preg_match('/^\d{14}$/', $s)) {
        $dt = DateTime::createFromFormat('YmdHis', $s);
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}/', $s, $m)) {
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', str_replace('T', ' ', $m[0]));
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}/', $s, $m)) {
        $dt = DateTime::createFromFormat('Y-m-d', $m[0]);
    } else {
        $ts = strtotime($s);
        $dt = ($ts !== false && $ts > 0) ? (new DateTime())->setTimestamp($ts) : false;
    }

    if (!$dt instanceof DateTime) {
        return ['display' => $s, 'iso' => '', 'sort' => 0];
    }

    return [
        'display' => $dt->format('M j, Y, g:i a'),
        'iso'     => $dt->format('Y-m-d'),
        'sort'    => (int)$dt->format('YmdHis'),
    ];
}

/**
 * Resolve currency symbol from website_settings.
 */
function getMemberCurrencySymbol(PDO $pdo): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $cached = '₹';
    try {
        $st = $pdo->query("SELECT `result` FROM `website_settings` WHERE `field` = 'member_feature_currency' LIMIT 1");
        $val = (string)$st->fetchColumn();
        if ($val !== '') {
            $cached = html_entity_decode($val, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    } catch (\Throwable $e) {}
    return $cached;
}

/**
 * Generate a safe unique filename slug for a member profile.
 */
function buildMemberFilename(PDO $pdo, string $firstName, string $lastName, string $company, int $excludeId = 0): string
{
    $base = trim($company !== '' ? $company : ($firstName . ' ' . $lastName));
    if ($base === '') {
        $base = 'member';
    }
    $slug = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $base));
    $slug = trim($slug, '-');
    if ($slug === '') {
        $slug = 'member';
    }

    $candidate = $slug;
    $i = 1;
    $st = $pdo->prepare("SELECT COUNT(*) FROM `users_data` WHERE `filename` = ? AND `user_id` != ?");
    while ($i < 100) {
        $st->execute([$candidate, $excludeId]);
        if ((int)$st->fetchColumn() === 0) {
            return $candidate;
        }
        $i++;
        $candidate = $slug . '-' . $i;
    }
    return $slug . '-' . time();
}

/**
 * Resolve member photo/avatar URL from local users_photo row.
 */
function resolveMemberAvatarUrl(?array $photoRow): string
{
    if (!$photoRow || empty($photoRow['file'])) {
        return '';
    }
    $file = trim((string)$photoRow['file']);
    if ($file === '') {
        return '';
    }
    if (preg_match('/^https?:\/\//i', $file)) {
        return $file;
    }
    $clean = ltrim($file, '/');
    if (file_exists(__DIR__ . '/' . $clean)) {
        return $clean;
    }
    if (file_exists(__DIR__ . '/pictures/profile/' . $clean)) {
        return 'pictures/profile/' . $clean;
    }
    if (file_exists(__DIR__ . '/logos/profile/' . $clean)) {
        return 'logos/profile/' . $clean;
    }
    return 'https://stitchshe.directoryup.com/pictures/profile/' . rawurlencode(basename($clean));
}

/**
 * Count members missing geocode coordinates who have a location string.
 */
function countPendingGeocodeMembers(PDO $pdo): int
{
    try {
        return (int)$pdo->query("
            SELECT COUNT(*) FROM `users_data`
            WHERE (COALESCE(TRIM(`city`), '') != '' OR COALESCE(TRIM(`address1`), '') != '' OR COALESCE(TRIM(`zip_code`), '') != '')
              AND (`lat` IS NULL OR TRIM(`lat`) = '' OR CAST(`lat` AS DECIMAL(12,6)) = 0 OR `lon` IS NULL OR TRIM(`lon`) = '' OR CAST(`lon` AS DECIMAL(12,6)) = 0)
        ")->fetchColumn();
    } catch (\Throwable $e) {
        return 0;
    }
}

/**
 * Build dynamic filter facets strictly from MySQL database tables (zero hardcoding).
 */
function fetchMemberFilterFacets(PDO $pdo): array
{
    $facets = [
        'plans'             => [],
        'top_categories'    => [],
        'sub_categories'    => [],
        'sub_sub_categories'=> [],
        'statuses'          => [],
        'joined_via'        => [],
        'forms'             => [],
        'tags'              => [],
        'ip_countries'      => [],
        'pending_geocode'   => countPendingGeocodeMembers($pdo),
        'currency'          => getMemberCurrencySymbol($pdo),
    ];

    // Statuses from dictionary + counts
    $statusCounts = [];
    try {
        foreach ($pdo->query("SELECT `active`, COUNT(*) c FROM `users_data` GROUP BY `active`")->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $statusCounts[(int)$r['active']] = (int)$r['c'];
        }
    } catch (\Throwable $e) {}
    foreach (getMemberStatusMap() as $code => $meta) {
        $facets['statuses'][] = [
            'value' => $code,
            'label' => $meta['label'],
            'tone'  => $meta['tone'],
            'count' => $statusCounts[$code] ?? 0,
        ];
    }

    // Membership Plans
    try {
        $rows = $pdo->query("
            SELECT s.`subscription_id`, s.`subscription_name`, s.`profile_type`,
                   (SELECT COUNT(*) FROM `users_data` u WHERE u.`subscription_id` = s.`subscription_id`) AS member_count
            FROM `subscription_types` s
            ORDER BY s.`subscription_name` ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $facets['plans'][] = [
                'id'           => (int)$r['subscription_id'],
                'name'         => (string)$r['subscription_name'],
                'profile_type' => (string)$r['profile_type'],
                'count'        => (int)$r['member_count'],
            ];
        }
    } catch (\Throwable $e) {}

    // Top-level Categories
    try {
        $rows = $pdo->query("SELECT `profession_id`, `name` FROM `list_professions` ORDER BY `name` ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $facets['top_categories'][] = [
                'id'   => (int)$r['profession_id'],
                'name' => (string)$r['name'],
            ];
        }
    } catch (\Throwable $e) {}

    // Sub & Sub-Sub Categories
    try {
        $rows = $pdo->query("SELECT `service_id`, `name`, `profession_id`, `master_id` FROM `list_services` ORDER BY `name` ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $item = [
                'id'            => (int)$r['service_id'],
                'name'          => (string)$r['name'],
                'profession_id' => (int)$r['profession_id'],
                'master_id'     => (int)$r['master_id'],
            ];
            if ((int)$r['master_id'] === 0) {
                $facets['sub_categories'][] = $item;
            } else {
                $facets['sub_sub_categories'][] = $item;
            }
        }
    } catch (\Throwable $e) {}

    // Joined Via (from users_meta sign_up_origin)
    try {
        $rows = $pdo->query("
            SELECT DISTINCT `value`
            FROM `users_meta`
            WHERE `database` = 'users_data' AND `key` = 'sign_up_origin' AND TRIM(`value`) != ''
            ORDER BY `value` ASC
        ")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($rows as $val) {
            $facets['joined_via'][] = (string)$val;
        }
    } catch (\Throwable $e) {}

    // Member Tags
    try {
        $rows = $pdo->query("SELECT `id`, `tag_name` FROM `tags` ORDER BY `tag_name` ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $facets['tags'][] = [
                'id'   => (int)$r['id'],
                'name' => (string)$r['tag_name'],
            ];
        }
    } catch (\Throwable $e) {}

    // Forms Submitted / Not Submitted
    try {
        $rows = $pdo->query("
            SELECT DISTINCT `form_name`
            FROM `user_submitted_forms`
            WHERE TRIM(`form_name`) != ''
            ORDER BY `form_name` ASC
        ")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($rows as $fn) {
            $facets['forms'][] = (string)$fn;
        }
    } catch (\Throwable $e) {}

    // User IP Countries (from users_data.country_code / country_ln)
    try {
        $rows = $pdo->query("
            SELECT DISTINCT UPPER(TRIM(`country_code`)) AS cc, MAX(TRIM(`country_ln`)) AS cn
            FROM `users_data`
            WHERE TRIM(`country_code`) != ''
            GROUP BY UPPER(TRIM(`country_code`))
            ORDER BY cn ASC, cc ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $facets['ip_countries'][] = [
                'code' => (string)$r['cc'],
                'name' => (string)($r['cn'] ?: $r['cc']),
            ];
        }
    } catch (\Throwable $e) {}

    return $facets;
}

/**
 * Fetch filtered, sorted, paginated member list from MySQL with batched secondary queries (no N+1).
 */
function fetchLocalMembers(PDO $pdo, array $filters = [], int $page = 1, int $limit = 50): array
{
    $page = max(1, $page);
    $limit = max(1, min(200, $limit));
    $offset = ($page - 1) * $limit;

    $where = ['1=1'];
    $params = [];

    // 1. Keyword search (Name, ID, URL, Token, Company)
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $cleanId = ltrim($q, '#');
        $like = '%' . $q . '%';
        if (ctype_digit($cleanId)) {
            $where[] = "(u.`user_id` = :q_id OR u.`first_name` LIKE :q_like OR u.`last_name` LIKE :q_like OR CONCAT(u.`first_name`, ' ', u.`last_name`) LIKE :q_like OR u.`company` LIKE :q_like OR u.`filename` LIKE :q_like OR u.`token` LIKE :q_like)";
            $params[':q_id'] = (int)$cleanId;
            $params[':q_like'] = $like;
        } else {
            $where[] = "(u.`first_name` LIKE :q_like OR u.`last_name` LIKE :q_like OR CONCAT(u.`first_name`, ' ', u.`last_name`) LIKE :q_like OR u.`company` LIKE :q_like OR u.`filename` LIKE :q_like OR u.`token` LIKE :q_like)";
            $params[':q_like'] = $like;
        }
    }

    // 2. Email filter
    $email = trim((string)($filters['email'] ?? ''));
    if ($email !== '') {
        $where[] = "u.`email` LIKE :email";
        $params[':email'] = '%' . $email . '%';
    }

    // 3. Location filter
    $location = trim((string)($filters['location'] ?? ''));
    if ($location !== '') {
        $where[] = "(u.`city` LIKE :loc OR u.`state_code` LIKE :loc OR u.`state_ln` LIKE :loc OR u.`country_code` LIKE :loc OR u.`country_ln` LIKE :loc OR u.`zip_code` LIKE :loc OR u.`address1` LIKE :loc)";
        $params[':loc'] = '%' . $location . '%';
    }

    // 4. Membership Plans (multi)
    $plans = array_values(array_filter(array_map('intval', (array)($filters['plans'] ?? []))));
    if (!empty($plans)) {
        $phs = [];
        foreach ($plans as $i => $pid) {
            $ph = ':plan_' . $i;
            $phs[] = $ph;
            $params[$ph] = $pid;
        }
        $where[] = "u.`subscription_id` IN (" . implode(',', $phs) . ")";
    }

    // 5. Account Status (multi)
    if (isset($filters['statuses']) && is_array($filters['statuses']) && count($filters['statuses']) > 0) {
        $phs = [];
        foreach (array_values($filters['statuses']) as $i => $stVal) {
            if ($stVal === '' || $stVal === null) continue;
            $ph = ':st_' . $i;
            $phs[] = $ph;
            $params[$ph] = (int)$stVal;
        }
        if (!empty($phs)) {
            $where[] = "u.`active` IN (" . implode(',', $phs) . ")";
        }
    }

    // 6. Verified Status (multi)
    if (isset($filters['verified']) && is_array($filters['verified']) && count($filters['verified']) > 0) {
        $phs = [];
        foreach (array_values($filters['verified']) as $i => $vVal) {
            if ($vVal === '' || $vVal === null) continue;
            $ph = ':ver_' . $i;
            $phs[] = $ph;
            $params[$ph] = (int)$vVal;
        }
        if (!empty($phs)) {
            $where[] = "COALESCE(u.`verified`, 0) IN (" . implode(',', $phs) . ")";
        }
    }

    // 7. Member Type / Listing Type (multi)
    $memberTypes = array_values(array_filter(array_map('strval', (array)($filters['member_type'] ?? []))));
    if (!empty($memberTypes)) {
        $phs = [];
        foreach ($memberTypes as $i => $mt) {
            $ph = ':mt_' . $i;
            $phs[] = $ph;
            $params[$ph] = $mt;
        }
        $where[] = "u.`listing_type` IN (" . implode(',', $phs) . ")";
    }

    // 8. Top-Level Category
    $topCat = (int)($filters['top_category'] ?? 0);
    if ($topCat > 0) {
        $where[] = "u.`profession_id` = :top_cat";
        $params[':top_cat'] = $topCat;
    }

    // 9. Sub / Sub-Sub Category
    $subCat = (string)($filters['sub_category'] ?? '');
    if ($subCat === 'none') {
        $where[] = "NOT EXISTS (SELECT 1 FROM `rel_services` rs WHERE rs.`user_id` = u.`user_id`)";
    } elseif (ctype_digit($subCat) && (int)$subCat > 0) {
        $where[] = "EXISTS (SELECT 1 FROM `rel_services` rs WHERE rs.`user_id` = u.`user_id` AND rs.`service_id` = :sub_cat)";
        $params[':sub_cat'] = (int)$subCat;
    }

    $subSubCat = (string)($filters['sub_sub_category'] ?? '');
    if ($subSubCat === 'none') {
        $where[] = "NOT EXISTS (SELECT 1 FROM `rel_services` rs JOIN `list_services` ls ON ls.`service_id` = rs.`service_id` WHERE rs.`user_id` = u.`user_id` AND ls.`master_id` > 0)";
    } elseif (ctype_digit($subSubCat) && (int)$subSubCat > 0) {
        $where[] = "EXISTS (SELECT 1 FROM `rel_services` rs WHERE rs.`user_id` = u.`user_id` AND rs.`service_id` = :sub_sub_cat)";
        $params[':sub_sub_cat'] = (int)$subSubCat;
    }

    // 10. Joined Date Range (format: YYYY-MM-DD)
    $joinedFrom = trim((string)($filters['joined_from'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $joinedFrom)) {
        $where[] = "u.`signup_date` >= :j_from";
        $params[':j_from'] = (int)(str_replace('-', '', $joinedFrom) . '000000');
    }
    $joinedTo = trim((string)($filters['joined_to'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $joinedTo)) {
        $where[] = "u.`signup_date` <= :j_to";
        $params[':j_to'] = (int)(str_replace('-', '', $joinedTo) . '235959');
    }

    // 11. Login Date Range
    $loginFrom = trim((string)($filters['login_from'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $loginFrom)) {
        $where[] = "REPLACE(REPLACE(REPLACE(LEFT(u.`last_login`, 10), '-', ''), ' ', ''), ':', '') >= :l_from";
        $params[':l_from'] = str_replace('-', '', $loginFrom);
    }
    $loginTo = trim((string)($filters['login_to'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $loginTo)) {
        $where[] = "REPLACE(REPLACE(REPLACE(LEFT(u.`last_login`, 10), '-', ''), ' ', ''), ':', '') <= :l_to";
        $params[':l_to'] = str_replace('-', '', $loginTo);
    }

    // 12. Joined Via (users_meta.sign_up_origin)
    $joinedVia = array_values(array_filter(array_map('strval', (array)($filters['joined_via'] ?? []))));
    if (!empty($joinedVia)) {
        $phs = [];
        foreach ($joinedVia as $i => $jv) {
            $ph = ':jv_' . $i;
            $phs[] = $ph;
            $params[$ph] = $jv;
        }
        $where[] = "EXISTS (SELECT 1 FROM `users_meta` um WHERE um.`database` = 'users_data' AND um.`database_id` = u.`user_id` AND um.`key` = 'sign_up_origin' AND um.`value` IN (" . implode(',', $phs) . "))";
    }

    // 13. Forms Submitted / Not Submitted
    $formsSub = array_values(array_filter(array_map('strval', (array)($filters['forms_submitted'] ?? []))));
    if (!empty($formsSub)) {
        $phs = [];
        foreach ($formsSub as $i => $fn) {
            $ph = ':fs_' . $i;
            $phs[] = $ph;
            $params[$ph] = $fn;
        }
        $where[] = "EXISTS (SELECT 1 FROM `user_submitted_forms` usf WHERE usf.`user_id` = u.`user_id` AND usf.`form_name` IN (" . implode(',', $phs) . "))";
    }
    $formsNotSub = array_values(array_filter(array_map('strval', (array)($filters['forms_not_submitted'] ?? []))));
    if (!empty($formsNotSub)) {
        $phs = [];
        foreach ($formsNotSub as $i => $fn) {
            $ph = ':fns_' . $i;
            $phs[] = $ph;
            $params[$ph] = $fn;
        }
        $where[] = "NOT EXISTS (SELECT 1 FROM `user_submitted_forms` usf WHERE usf.`user_id` = u.`user_id` AND usf.`form_name` IN (" . implode(',', $phs) . "))";
    }

    // 14. Member Tags
    $tagIds = array_values(array_filter(array_map('intval', (array)($filters['tags'] ?? []))));
    if (!empty($tagIds)) {
        $phs = [];
        foreach ($tagIds as $i => $tid) {
            $ph = ':tag_' . $i;
            $phs[] = $ph;
            $params[$ph] = $tid;
        }
        $where[] = "EXISTS (SELECT 1 FROM `rel_tags` rt WHERE rt.`object_id` = u.`user_id` AND rt.`tag_id` IN (" . implode(',', $phs) . "))";
    }

    // 15. User IP Country (matches country_code)
    $ipCountries = array_values(array_filter(array_map('strval', (array)($filters['ip_country'] ?? []))));
    if (!empty($ipCountries)) {
        $phs = [];
        foreach ($ipCountries as $i => $cc) {
            $ph = ':cc_' . $i;
            $phs[] = $ph;
            $params[$ph] = strtoupper($cc);
        }
        $where[] = "UPPER(u.`country_code`) IN (" . implode(',', $phs) . ")";
    }

    // 16. User IP (stored in users_meta join_ip / last_login_ip if present)
    $userIp = trim((string)($filters['user_ip'] ?? ''));
    if ($userIp !== '') {
        $where[] = "EXISTS (SELECT 1 FROM `users_meta` um WHERE um.`database` = 'users_data' AND um.`database_id` = u.`user_id` AND um.`key` IN ('join_ip', 'last_login_ip', 'signup_ip', 'ip') AND um.`value` LIKE :uip)";
        $params[':uip'] = '%' . $userIp . '%';
    }

    // 17. Profile Images filter
    $imgFilter = array_values(array_filter(array_map('strval', (array)($filters['profile_images'] ?? []))));
    if (!empty($imgFilter)) {
        $imgClauses = [];
        foreach ($imgFilter as $im) {
            if ($im === 'has_photo') {
                $imgClauses[] = "EXISTS (SELECT 1 FROM `users_photo` up WHERE up.`user_id` = u.`user_id` AND up.`type` = 'photo' AND TRIM(up.`file`) != '')";
            } elseif ($im === 'no_photo') {
                $imgClauses[] = "NOT EXISTS (SELECT 1 FROM `users_photo` up WHERE up.`user_id` = u.`user_id` AND up.`type` = 'photo' AND TRIM(up.`file`) != '')";
            } elseif ($im === 'has_logo') {
                $imgClauses[] = "EXISTS (SELECT 1 FROM `users_photo` up WHERE up.`user_id` = u.`user_id` AND up.`type` = 'logo' AND TRIM(up.`file`) != '')";
            } elseif ($im === 'no_logo') {
                $imgClauses[] = "NOT EXISTS (SELECT 1 FROM `users_photo` up WHERE up.`user_id` = u.`user_id` AND up.`type` = 'logo' AND TRIM(up.`file`) != '')";
            }
        }
        if (!empty($imgClauses)) {
            $where[] = '(' . implode(' OR ', $imgClauses) . ')';
        }
    }

    // 18. Find Duplicates
    $dups = array_values(array_filter(array_map('strval', (array)($filters['duplicates'] ?? []))));
    if (!empty($dups)) {
        $dupClauses = [];
        if (in_array('email', $dups, true)) {
            $dupClauses[] = "LOWER(u.`email`) IN (SELECT LOWER(`email`) FROM `users_data` WHERE TRIM(`email`) != '' GROUP BY LOWER(`email`) HAVING COUNT(*) > 1)";
        }
        if (in_array('company', $dups, true)) {
            $dupClauses[] = "LOWER(u.`company`) IN (SELECT LOWER(`company`) FROM `users_data` WHERE TRIM(`company`) != '' GROUP BY LOWER(`company`) HAVING COUNT(*) > 1)";
        }
        if (in_array('phone', $dups, true)) {
            $dupClauses[] = "u.`phone_number` IN (SELECT `phone_number` FROM `users_data` WHERE TRIM(`phone_number`) != '' GROUP BY `phone_number` HAVING COUNT(*) > 1)";
        }
        if (!empty($dupClauses)) {
            $where[] = '(' . implode(' OR ', $dupClauses) . ')';
        }
    }

    // 19. Sorting (matches all 14 Main BD sort options)
    $sortKey = trim((string)($filters['sort'] ?? 'id_desc'));
    $orderSql = match ($sortKey) {
        'name_asc'      => "LOWER(COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(u.`first_name`,''), NULLIF(u.`last_name`,'')), ''), u.`company`, u.`email`)) ASC, u.`user_id` DESC",
        'name_desc'     => "LOWER(COALESCE(NULLIF(CONCAT_WS(' ', NULLIF(u.`first_name`,''), NULLIF(u.`last_name`,'')), ''), u.`company`, u.`email`)) DESC, u.`user_id` DESC",
        'id_asc'        => "u.`user_id` ASC",
        'id_desc'       => "u.`user_id` DESC",
        'newest'        => "u.`signup_date` DESC, u.`user_id` DESC",
        'oldest'        => "u.`signup_date` ASC, u.`user_id` ASC",
        'views_desc'    => "view_count DESC, u.`user_id` DESC",
        'views_asc'     => "view_count ASC, u.`user_id` DESC",
        'credits_desc'  => "credit_amount DESC, u.`user_id` DESC",
        'credits_asc'   => "credit_amount ASC, u.`user_id` DESC",
        'revenue_desc'  => "revenue_amount DESC, u.`user_id` DESC",
        'revenue_asc'   => "revenue_amount ASC, u.`user_id` DESC",
        'likes_desc'    => "likes_count DESC, u.`user_id` DESC",
        'likes_asc'     => "likes_count ASC, u.`user_id` DESC",
        default         => "u.`user_id` DESC",
    };

    $whereSql = implode(' AND ', $where);

    // Total count
    $countSql = "SELECT COUNT(*) FROM `users_data` u WHERE {$whereSql}";
    $stCount = $pdo->prepare($countSql);
    $stCount->execute($params);
    $total = (int)$stCount->fetchColumn();

    $totalPages = max(1, (int)ceil($total / $limit));
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $limit;
    }

    // Main query with aggregated click views, revenue/credits meta, plan, and top-level category
    $sql = "
        SELECT
            u.`user_id`, u.`first_name`, u.`last_name`, u.`email`, u.`company`, u.`phone_number`,
            u.`address1`, u.`address2`, u.`city`, u.`zip_code`, u.`state_code`, u.`state_ln`,
            u.`country_code`, u.`country_ln`, u.`website`, u.`twitter`, u.`youtube`, u.`facebook`,
            u.`linkedin`, u.`instagram`, u.`pinterest`, u.`blog`, u.`listing_type`, u.`active`,
            u.`verified`, u.`featured`, u.`subscription_id`, u.`profession_id`, u.`filename`,
            u.`token`, u.`signup_date`, u.`last_login`, u.`lat`, u.`lon`, u.`no_geo`, u.`parent_id`,
            u.`modtime`,
            st.`subscription_name`, st.`profile_type`,
            lp.`name` AS `profession_name`,
            COALESCE((SELECT COUNT(*) FROM `users_clicks` uc WHERE uc.`user_id` = u.`user_id`), 0) AS `view_count`,
            COALESCE((SELECT CAST(um.`value` AS DECIMAL(12,2)) FROM `users_meta` um WHERE um.`database`='users_data' AND um.`database_id`=u.`user_id` AND um.`key`='credit_balance' LIMIT 1), 0) AS `credit_amount`,
            COALESCE((SELECT CAST(um.`value` AS DECIMAL(12,2)) FROM `users_meta` um WHERE um.`database`='users_data' AND um.`database_id`=u.`user_id` AND um.`key`='total_revenue' LIMIT 1), 0) AS `revenue_amount`,
            COALESCE((SELECT CAST(um.`value` AS UNSIGNED) FROM `users_meta` um WHERE um.`database`='users_data' AND um.`database_id`=u.`user_id` AND um.`key`='likes_count' LIMIT 1), 0) AS `likes_count`
        FROM `users_data` u
        LEFT JOIN `subscription_types` st ON st.`subscription_id` = u.`subscription_id`
        LEFT JOIN `list_professions` lp ON lp.`profession_id` = u.`profession_id`
        WHERE {$whereSql}
        ORDER BY {$orderSql}
        LIMIT {$limit} OFFSET {$offset}
    ";
    $stRows = $pdo->prepare($sql);
    $stRows->execute($params);
    $rows = $stRows->fetchAll(PDO::FETCH_ASSOC);

    $userIds = array_map(static fn($r) => (int)$r['user_id'], $rows);
    $photosByUser = [];
    $metaByUser = [];
    $tagsByUser = [];
    $subCatsByUser = [];

    if (!empty($userIds)) {
        $inPh = implode(',', array_fill(0, count($userIds), '?'));

        // Batch photos (prefer type='photo', fallback 'logo')
        $stPh = $pdo->prepare("
            SELECT `photo_id`, `user_id`, `file`, `type`
            FROM `users_photo`
            WHERE `user_id` IN ({$inPh}) AND TRIM(`file`) != ''
            ORDER BY FIELD(`type`, 'photo', 'logo'), `photo_id` DESC
        ");
        $stPh->execute($userIds);
        foreach ($stPh->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $uid = (int)$p['user_id'];
            if (!isset($photosByUser[$uid])) {
                $photosByUser[$uid] = $p;
            }
        }

        // Batch relevant users_meta keys
        $metaKeys = ['sign_up_origin', 'join_ip', 'last_login_ip', 'ip_country', 'whatsapp', 'tiktok', 'snapchat', 'sync_status', 'sync_error', 'bd_user_id', 'credit_balance', 'total_revenue'];
        $mkPh = implode(',', array_fill(0, count($metaKeys), '?'));
        $stMeta = $pdo->prepare("
            SELECT `database_id`, `key`, `value`
            FROM `users_meta`
            WHERE `database` = 'users_data' AND `database_id` IN ({$inPh}) AND `key` IN ({$mkPh})
        ");
        $stMeta->execute(array_merge($userIds, $metaKeys));
        foreach ($stMeta->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $uid = (int)$m['database_id'];
            $metaByUser[$uid][(string)$m['key']] = (string)$m['value'];
        }

        // Batch tags
        try {
            $stTags = $pdo->prepare("
                SELECT rt.`object_id`, t.`id`, t.`tag_name`
                FROM `rel_tags` rt
                JOIN `tags` t ON t.`id` = rt.`tag_id`
                WHERE rt.`object_id` IN ({$inPh})
                ORDER BY t.`tag_name` ASC
            ");
            $stTags->execute($userIds);
            foreach ($stTags->fetchAll(PDO::FETCH_ASSOC) as $t) {
                $tagsByUser[(int)$t['object_id']][] = [
                    'id'   => (int)$t['id'],
                    'name' => (string)$t['tag_name'],
                ];
            }
        } catch (\Throwable $e) {}

        // Batch sub-categories count/names
        try {
            $stCats = $pdo->prepare("
                SELECT rs.`user_id`, ls.`service_id`, ls.`name`
                FROM `rel_services` rs
                JOIN `list_services` ls ON ls.`service_id` = rs.`service_id`
                WHERE rs.`user_id` IN ({$inPh})
                ORDER BY ls.`name` ASC
            ");
            $stCats->execute($userIds);
            foreach ($stCats->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $subCatsByUser[(int)$c['user_id']][] = [
                    'id'   => (int)$c['service_id'],
                    'name' => (string)$c['name'],
                ];
            }
        } catch (\Throwable $e) {}
    }

    $statusMap = getMemberStatusMap();
    $currency = getMemberCurrencySymbol($pdo);
    $publicBase = defined('BD_PUBLIC_URL') ? rtrim(BD_PUBLIC_URL, '/') : 'https://stitchshe.directoryup.com';

    $items = [];
    foreach ($rows as $r) {
        $uid = (int)$r['user_id'];
        $activeCode = (int)$r['active'];
        $stMetaInfo = $statusMap[$activeCode] ?? ['label' => 'Unknown', 'slug' => 'unknown', 'tone' => 'neutral'];
        $meta = $metaByUser[$uid] ?? [];

        $fullName = trim(((string)$r['first_name']) . ' ' . ((string)$r['last_name']));
        if ($fullName === '') {
            $fullName = (string)($r['company'] ?: $r['email'] ?: ('Member #' . $uid));
        }

        $locParts = array_filter([
            trim((string)$r['city']),
            trim((string)$r['state_code']),
            trim((string)$r['country_code']),
        ]);
        $locationLabel = implode(', ', $locParts);

        $lat = trim((string)($r['lat'] ?? ''));
        $lon = trim((string)($r['lon'] ?? ''));
        $hasGeo = ($lat !== '' && $lat !== '0' && $lon !== '' && $lon !== '0');
        $geoLabel = $hasGeo
            ? number_format((float)$lat, 2, '.', '') . ',' . number_format((float)$lon, 2, '.', '')
            : '';

        $joinedFmt = formatMemberDate((string)($r['signup_date'] ?? ''));
        $loginFmt = formatMemberDate((string)($r['last_login'] ?? ''));

        $origin = trim((string)($meta['sign_up_origin'] ?? ''));
        if ($origin === '') {
            $origin = 'API';
        }

        $filename = ltrim(trim((string)($r['filename'] ?? '')), '/');
        $liveUrl = $filename !== '' ? ($publicBase . '/' . $filename) : '';

        $items[] = [
            'user_id'         => $uid,
            'full_name'       => $fullName,
            'first_name'      => (string)$r['first_name'],
            'last_name'       => (string)$r['last_name'],
            'email'           => (string)$r['email'],
            'company'         => (string)$r['company'],
            'phone_number'    => (string)$r['phone_number'],
            'address1'        => (string)$r['address1'],
            'city'            => (string)$r['city'],
            'state_code'      => (string)$r['state_code'],
            'country_code'    => (string)$r['country_code'],
            'zip_code'        => (string)$r['zip_code'],
            'location_label'  => $locationLabel,
            'lat'             => $lat,
            'lon'             => $lon,
            'has_geo'         => $hasGeo,
            'geo_label'       => $geoLabel,
            'no_geo'          => (int)($r['no_geo'] ?? 0),
            'listing_type'    => (string)($r['listing_type'] ?: 'Individual'),
            'active'          => $activeCode,
            'status_label'    => $stMetaInfo['label'],
            'status_slug'     => $stMetaInfo['slug'],
            'status_tone'     => $stMetaInfo['tone'],
            'verified'        => (int)($r['verified'] ?? 0),
            'featured'        => (int)($r['featured'] ?? 0),
            'subscription_id' => (int)($r['subscription_id'] ?? 0),
            'plan_name'       => (string)($r['subscription_name'] ?? 'Unassigned'),
            'profile_type'    => (string)($r['profile_type'] ?? ''),
            'profession_id'   => (int)($r['profession_id'] ?? 0),
            'profession_name' => (string)($r['profession_name'] ?? ''),
            'sub_categories'  => $subCatsByUser[$uid] ?? [],
            'tags'            => $tagsByUser[$uid] ?? [],
            'filename'        => $filename,
            'live_url'        => $liveUrl,
            'token'           => (string)($r['token'] ?? ''),
            'avatar_url'      => resolveMemberAvatarUrl($photosByUser[$uid] ?? null),
            'joined_via'      => $origin,
            'joined_display'  => $joinedFmt['display'],
            'joined_iso'      => $joinedFmt['iso'],
            'login_display'   => $loginFmt['display'],
            'join_ip'         => (string)($meta['join_ip'] ?? ''),
            'login_ip'        => (string)($meta['last_login_ip'] ?? ''),
            'ip_country'      => (string)($meta['ip_country'] ?? ''),
            'website'         => (string)($r['website'] ?? ''),
            'facebook'        => (string)($r['facebook'] ?? ''),
            'twitter'         => (string)($r['twitter'] ?? ''),
            'linkedin'        => (string)($r['linkedin'] ?? ''),
            'instagram'       => (string)($r['instagram'] ?? ''),
            'youtube'         => (string)($r['youtube'] ?? ''),
            'pinterest'       => (string)($r['pinterest'] ?? ''),
            'blog'            => (string)($r['blog'] ?? ''),
            'whatsapp'        => (string)($meta['whatsapp'] ?? ''),
            'tiktok'          => (string)($meta['tiktok'] ?? ''),
            'snapchat'        => (string)($meta['snapchat'] ?? ''),
            'view_count'      => (int)($r['view_count'] ?? 0),
            'revenue_amount'  => (float)($r['revenue_amount'] ?? 0),
            'credit_amount'   => (float)($r['credit_amount'] ?? 0),
            'currency'        => $currency,
            'sync_status'     => (string)($meta['sync_status'] ?? 'synced'),
            'sync_error'      => (string)($meta['sync_error'] ?? ''),
            'bd_user_id'      => (string)($meta['bd_user_id'] ?? $uid),
        ];
    }

    return [
        'items'           => $items,
        'total'           => $total,
        'page'            => $page,
        'limit'           => $limit,
        'total_pages'     => $totalPages,
        'from'            => $total > 0 ? ($offset + 1) : 0,
        'to'              => min($total, $offset + count($items)),
        'currency'        => $currency,
        'pending_geocode' => countPendingGeocodeMembers($pdo),
    ];
}

/**
 * Helper to upsert a single key/value in users_meta for a member.
 */
function upsertMemberMeta(PDO $pdo, int $userId, string $key, string $value): void
{
    $chk = $pdo->prepare("SELECT COUNT(*) FROM `users_meta` WHERE `database` = 'users_data' AND `database_id` = ? AND `key` = ?");
    $chk->execute([$userId, $key]);
    if ((int)$chk->fetchColumn() > 0) {
        $upd = $pdo->prepare("UPDATE `users_meta` SET `value` = ? WHERE `database` = 'users_data' AND `database_id` = ? AND `key` = ?");
        $upd->execute([$value, $userId, $key]);
    } else {
        $ins = $pdo->prepare("INSERT INTO `users_meta` (`database`, `database_id`, `key`, `value`) VALUES ('users_data', ?, ?, ?)");
        $ins->execute([$userId, $key, $value]);
    }
}

/**
 * Create a new member on Main BD API (POST /user/create) and return result.
 */
function createMemberOnBdApi(array $payload, PDO $pdo): array
{
    if (!defined('BD_API_KEY') || empty(BD_API_KEY)) {
        return ['success' => false, 'message' => 'BD API key not configured'];
    }
    $url = rtrim(BD_BASE_URL, '/') . '/user/create';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($payload),
        CURLOPT_HTTPHEADER     => [
            'X-Api-Key: ' . BD_API_KEY,
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json',
        ],
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $raw = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    $decoded = json_decode((string)$raw, true);
    if (function_exists('logBdApiAction')) {
        logBdApiAction('/api/v2/user/create', $payload, $decoded ?: $raw, $httpCode, $pdo);
    }

    $ok = ($httpCode >= 200 && $httpCode < 300) && (($decoded['status'] ?? '') === 'success');
    if ($ok) {
        $remoteId = (int)($decoded['message']['user_id'] ?? $decoded['user_id'] ?? 0);
        return ['success' => true, 'user_id' => $remoteId, 'data' => $decoded];
    }
    return [
        'success' => false,
        'message' => $err ?: (is_array($decoded['message'] ?? null) ? json_encode($decoded['message']) : (string)($decoded['message'] ?? 'BD API create failed')),
        'http_code' => $httpCode,
    ];
}

/**
 * Delete a member on Main BD API (DELETE /user/delete).
 */
function deleteMemberOnBdApi(int $userId, PDO $pdo): array
{
    if (!defined('BD_API_KEY') || empty(BD_API_KEY)) {
        return ['success' => false, 'message' => 'BD API key not configured'];
    }
    $url = rtrim(BD_BASE_URL, '/') . '/user/delete';
    $payload = ['user_id' => $userId];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => 'DELETE',
        CURLOPT_POSTFIELDS     => http_build_query($payload),
        CURLOPT_HTTPHEADER     => [
            'X-Api-Key: ' . BD_API_KEY,
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json',
        ],
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $raw = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    $decoded = json_decode((string)$raw, true);
    if (function_exists('logBdApiAction')) {
        logBdApiAction('/api/v2/user/delete', $payload, $decoded ?: $raw, $httpCode, $pdo);
    }

    $ok = ($httpCode >= 200 && $httpCode < 300) && (!isset($decoded['status']) || $decoded['status'] === 'success');
    return [
        'success'   => $ok,
        'http_code' => $httpCode,
        'message'   => $ok ? 'Deleted on BD' : ($err ?: (string)($decoded['message'] ?? 'BD API delete failed')),
    ];
}

/**
 * Fire parallel BD /user/update requests using curl_multi for fast bulk synchronization.
 */
function batchSyncUpdateBdUsers(array $updatesByUserId, PDO $pdo): array
{
    if (empty($updatesByUserId) || !defined('BD_API_KEY') || empty(BD_API_KEY)) {
        return ['synced' => 0, 'failed' => count($updatesByUserId), 'errors' => ['BD API unavailable']];
    }

    $mh = curl_multi_init();
    $handles = [];
    $url = rtrim(BD_BASE_URL, '/') . '/user/update';

    foreach ($updatesByUserId as $uid => $fields) {
        $payload = array_merge($fields, ['user_id' => (int)$uid]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => 'PUT',
            CURLOPT_POSTFIELDS     => http_build_query($payload),
            CURLOPT_HTTPHEADER     => [
                'X-Api-Key: ' . BD_API_KEY,
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[(int)$uid] = $ch;
    }

    $running = null;
    do {
        curl_multi_exec($mh, $running);
        if ($running > 0) {
            curl_multi_select($mh, 0.2);
        }
    } while ($running > 0);

    $synced = 0;
    $failed = 0;
    $errors = [];

    foreach ($handles as $uid => $ch) {
        $raw = curl_multi_getcontent($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        $decoded = json_decode((string)$raw, true);
        $ok = ($code >= 200 && $code < 300) && (!isset($decoded['status']) || $decoded['status'] === 'success');
        if ($ok) {
            $synced++;
            if (function_exists('setRecordSyncStatus')) {
                setRecordSyncStatus('users_data', $uid, 'synced', (string)$uid, null, $pdo);
            }
        } else {
            $failed++;
            $msg = $err ?: (string)($decoded['message'] ?? "HTTP {$code}");
            $errors[] = "Member #{$uid}: {$msg}";
            if (function_exists('setRecordSyncStatus')) {
                setRecordSyncStatus('users_data', $uid, 'failed', null, $msg, $pdo);
            }
        }
    }
    curl_multi_close($mh);

    return ['synced' => $synced, 'failed' => $failed, 'errors' => $errors];
}

// ============================================================================
// HTTP API DISPATCHER (only runs when api-members.php is requested directly)
// ============================================================================
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    $action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

    // CSV Export streams directly instead of JSON
    if ($action === 'export_csv') {
        requireAdminSession(false);
        $pdo = getDbConnection();
        if (!$pdo) {
            http_response_code(500);
            echo 'Database connection failed';
            exit;
        }
        $filters = json_decode((string)($_GET['filters'] ?? '{}'), true) ?: $_GET;
        $data = fetchLocalMembers($pdo, $filters, 1, 2000);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="members-export-' . date('Y-m-d-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Member ID', 'First Name', 'Last Name', 'Full Name', 'Email', 'Company', 'Phone', 'Listing Type', 'Status', 'Verified', 'Membership Plan', 'Top Category', 'City', 'State', 'Country', 'ZIP', 'Lat', 'Lon', 'Joined Via', 'Join Date', 'Last Login', 'Profile Views', 'Revenue', 'Credits', 'Profile URL']);
        foreach ($data['items'] as $m) {
            fputcsv($out, [
                $m['user_id'],
                $m['first_name'],
                $m['last_name'],
                $m['full_name'],
                $m['email'],
                $m['company'],
                $m['phone_number'],
                $m['listing_type'],
                $m['status_label'],
                $m['verified'] ? 'Yes' : 'No',
                $m['plan_name'],
                $m['profession_name'],
                $m['city'],
                $m['state_code'],
                $m['country_code'],
                $m['zip_code'],
                $m['lat'],
                $m['lon'],
                $m['joined_via'],
                $m['joined_display'],
                $m['login_display'],
                $m['view_count'],
                $m['revenue_amount'],
                $m['credit_amount'],
                $m['live_url'],
            ]);
        }
        fclose($out);
        exit;
    }

    // Standard JSON API response (except login_as_member which performs a POST redirect into a new tab)
    if ($action === 'login_as_member') {
        if (file_exists(__DIR__ . '/admin_auth.php')) {
            require_once __DIR__ . '/admin_auth.php';
        }
        if (file_exists(__DIR__ . '/bd_template_helpers.php')) {
            require_once __DIR__ . '/bd_template_helpers.php';
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo 'Method Not Allowed. Please use the Login as Member action button.';
            exit;
        }

        if (!function_exists('is_admin_logged_in') || !is_admin_logged_in()) {
            http_response_code(403);
            echo 'Unauthorized: Please sign in as an administrator to use Login as Member.';
            exit;
        }

        $csrfPost = (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $csrfSess = (string)($_SESSION['csrf_token'] ?? '');
        if ($csrfSess === '' || $csrfPost === '' || !hash_equals($csrfSess, $csrfPost)) {
            http_response_code(403);
            echo 'Forbidden: Invalid CSRF security token. Please reload viewMembers.php and try again.';
            exit;
        }

        $targetUserId = (int)($_POST['user_id'] ?? 0);
        if ($targetUserId <= 0) {
            http_response_code(400);
            echo 'Invalid member ID.';
            exit;
        }

        $pdo = getDbConnection();
        if (!$pdo) {
            http_response_code(500);
            echo 'Database connection failed.';
            exit;
        }

        $st = $pdo->prepare("SELECT * FROM `users_data` WHERE `user_id` = ? LIMIT 1");
        $st->execute([$targetUserId]);
        $member = $st->fetch(PDO::FETCH_ASSOC);
        if (!$member) {
            http_response_code(404);
            echo 'Selected member account was not found.';
            exit;
        }

        // Preserve existing admin session and CSRF token; clear all previous frontend member state
        $memberSessionKeys = [
            'member_logged_in',
            'user_id',
            'user_email',
            'user_name',
            'user_first_name',
            'user_company',
            'user_data',
            'subscription_id',
            'redirect_to',
            'upgrade_success',
            'account_flash_notice',
            'flash_bd_update_error',
            'flash_bd_update_message',
            'flash_bd_update_success',
            'flash_save_error',
            'flash_save_success',
        ];
        foreach ($memberSessionKeys as $mKey) {
            unset($_SESSION[$mKey]);
        }

        // Securely regenerate session ID while keeping admin session & CSRF token intact
        session_regenerate_id(true);

        // Remove sensitive fields before storing user_data in session
        unset($member['password'], $member['cookie']);

        // Establish selected member session using the existing frontend auth keys from login.php
        $memberFullName = trim(((string)($member['first_name'] ?? '')) . ' ' . ((string)($member['last_name'] ?? '')));
        if ($memberFullName === '') {
            $memberFullName = (string)($member['company'] ?: ($member['email'] ?: 'Member'));
        }

        $_SESSION['member_logged_in'] = true;
        $_SESSION['user_id']          = (int)$member['user_id'];
        $_SESSION['user_email']       = (string)($member['email'] ?? '');
        $_SESSION['user_name']        = $memberFullName;
        $_SESSION['user_first_name']  = (string)($member['first_name'] ?? '');
        $_SESSION['user_company']     = (string)($member['company'] ?? '');
        $_SESSION['subscription_id']  = (int)($member['subscription_id'] ?? 0);
        $_SESSION['user_data']        = $member;

        // Resolve member dashboard redirect matching login.php
        $subId = (int)($member['subscription_id'] ?? 0);
        $sub = function_exists('getSubscription') ? getSubscription($subId) : [];
        $target = trim((string)($sub['login_redirect'] ?? '/account/home'));
        $redirectUrl = function_exists('bd_normalize_local_redirect')
            ? bd_normalize_local_redirect($target, '/account/home')
            : '/CloneBD-Site-58413/account/home';

        header('Location: ' . $redirectUrl);
        exit;
    }

    requireAdminSession(true);
    if (ob_get_length()) {
        @ob_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $pdo = getDbConnection();
    if (!$pdo) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
        exit;
    }

    // Helper for CSRF check on mutating actions
    $verifyCsrf = static function (): bool {
        $token = (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $sess = (string)($_SESSION['csrf_token'] ?? '');
        return ($sess !== '' && $token !== '' && hash_equals($sess, $token));
    };

    try {
        switch ($action) {
            case 'facets':
                echo json_encode(['status' => 'success', 'facets' => fetchMemberFilterFacets($pdo)]);
                break;

            case 'list':
                $rawFilters = $_GET['filters'] ?? $_POST['filters'] ?? null;
                $filters = is_string($rawFilters) ? (json_decode($rawFilters, true) ?: []) : (array)($rawFilters ?: $_GET);
                $page = (int)($_GET['page'] ?? $_POST['page'] ?? ($filters['page'] ?? 1));
                $limit = (int)($_GET['limit'] ?? $_POST['limit'] ?? ($filters['limit'] ?? 50));
                $data = fetchLocalMembers($pdo, $filters, $page, $limit);
                echo json_encode(['status' => 'success'] + $data);
                break;

            case 'get_member':
                $uid = (int)($_GET['user_id'] ?? $_POST['user_id'] ?? 0);
                if ($uid <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'Invalid member ID']);
                    break;
                }
                $st = $pdo->prepare("
                    SELECT u.*, st.`subscription_name`, lp.`name` AS `profession_name`
                    FROM `users_data` u
                    LEFT JOIN `subscription_types` st ON st.`subscription_id` = u.`subscription_id`
                    LEFT JOIN `list_professions` lp ON lp.`profession_id` = u.`profession_id`
                    WHERE u.`user_id` = ? LIMIT 1
                ");
                $st->execute([$uid]);
                $member = $st->fetch(PDO::FETCH_ASSOC);
                if (!$member) {
                    echo json_encode(['status' => 'error', 'message' => 'Member not found']);
                    break;
                }
                unset($member['password'], $member['cookie']);

                // Sub-categories
                $stSub = $pdo->prepare("SELECT rs.`service_id`, ls.`name` FROM `rel_services` rs JOIN `list_services` ls ON ls.`service_id` = rs.`service_id` WHERE rs.`user_id` = ?");
                $stSub->execute([$uid]);
                $member['sub_categories'] = $stSub->fetchAll(PDO::FETCH_ASSOC);

                // Tags
                $stTags = $pdo->prepare("SELECT rt.`tag_id`, t.`tag_name` FROM `rel_tags` rt JOIN `tags` t ON t.`id` = rt.`tag_id` WHERE rt.`object_id` = ?");
                $stTags->execute([$uid]);
                $member['tags'] = $stTags->fetchAll(PDO::FETCH_ASSOC);

                // Recent clicks (profile statistics)
                $stClicks = $pdo->prepare("SELECT `click_type`, `click_name`, `date_clicked`, `click_url` FROM `users_clicks` WHERE `user_id` = ? ORDER BY `click_id` DESC LIMIT 20");
                $stClicks->execute([$uid]);
                $member['recent_clicks'] = $stClicks->fetchAll(PDO::FETCH_ASSOC);

                // Meta
                $stMeta = $pdo->prepare("SELECT `key`, `value` FROM `users_meta` WHERE `database` = 'users_data' AND `database_id` = ? AND `key` IN ('sign_up_origin', 'whatsapp', 'tiktok', 'snapchat', 'credit_balance', 'total_revenue', 'sync_status', 'sync_error')");
                $stMeta->execute([$uid]);
                $member['meta'] = $stMeta->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

                $stPhoto = $pdo->prepare("SELECT `photo_id`, `file`, `type` FROM `users_photo` WHERE `user_id` = ? AND TRIM(`file`) != '' ORDER BY FIELD(`type`,'photo','logo'), `photo_id` DESC LIMIT 1");
                $stPhoto->execute([$uid]);
                $member['avatar_url'] = resolveMemberAvatarUrl($stPhoto->fetch(PDO::FETCH_ASSOC) ?: null);

                $member['joined_display'] = formatMemberDate((string)($member['signup_date'] ?? ''))['display'];
                $member['login_display'] = formatMemberDate((string)($member['last_login'] ?? ''))['display'];
                $statusMap = getMemberStatusMap();
                $member['status_label'] = ($statusMap[(int)$member['active']]['label'] ?? 'Unknown');

                echo json_encode(['status' => 'success', 'member' => $member]);
                break;

            case 'create_member':
                if (!$verifyCsrf()) {
                    http_response_code(403);
                    echo json_encode(['status' => 'error', 'message' => 'Security token mismatch. Please reload the page.']);
                    break;
                }
                $email = trim((string)($_POST['email'] ?? ''));
                $firstName = trim((string)($_POST['first_name'] ?? ''));
                $lastName = trim((string)($_POST['last_name'] ?? ''));
                $company = trim((string)($_POST['company'] ?? ''));
                $phone = trim((string)($_POST['phone_number'] ?? ''));
                $password = (string)($_POST['password'] ?? '');
                $subscriptionId = (int)($_POST['subscription_id'] ?? 3);
                $listingType = trim((string)($_POST['listing_type'] ?? 'Individual')) ?: 'Individual';
                $active = isset($_POST['active']) ? (int)$_POST['active'] : 2;
                $verified = isset($_POST['verified']) ? (int)$_POST['verified'] : 0;
                $professionId = (int)($_POST['profession_id'] ?? 0);
                $city = trim((string)($_POST['city'] ?? ''));
                $stateCode = trim((string)($_POST['state_code'] ?? ''));
                $countryCode = trim((string)($_POST['country_code'] ?? ''));
                $zipCode = trim((string)($_POST['zip_code'] ?? ''));

                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
                    break;
                }

                // Duplicate email check
                $chk = $pdo->prepare("SELECT `user_id` FROM `users_data` WHERE LOWER(`email`) = LOWER(?) LIMIT 1");
                $chk->execute([$email]);
                if ($chk->fetchColumn() !== false) {
                    echo json_encode(['status' => 'error', 'message' => 'A member with this email address already exists.']);
                    break;
                }

                $filename = buildMemberFilename($pdo, $firstName, $lastName, $company);
                $token = md5($email . microtime(true) . random_int(1000, 9999));
                $signupDate = (int)date('YmdHis');
                $passPlain = $password !== '' ? $password : bin2hex(random_bytes(5));
                $passHash = password_hash($passPlain, PASSWORD_DEFAULT);

                // First push to BD API so IDs stay unified when possible
                $bdPayload = [
                    'email'           => $email,
                    'password'        => $passPlain,
                    'first_name'      => $firstName,
                    'last_name'       => $lastName,
                    'company'         => $company,
                    'phone_number'    => $phone,
                    'subscription_id' => $subscriptionId,
                    'listing_type'    => $listingType,
                    'active'          => $active,
                    'verified'        => $verified,
                    'profession_id'   => $professionId,
                    'city'            => $city,
                    'state_code'      => $stateCode,
                    'country_code'    => $countryCode,
                    'zip_code'        => $zipCode,
                    'filename'        => $filename,
                ];
                $bdRes = createMemberOnBdApi($bdPayload, $pdo);
                $newId = (int)($bdRes['user_id'] ?? 0);

                if ($newId > 0) {
                    $ins = $pdo->prepare("
                        INSERT INTO `users_data` (
                            `user_id`, `first_name`, `last_name`, `email`, `company`, `phone_number`,
                            `subscription_id`, `listing_type`, `active`, `verified`, `profession_id`,
                            `city`, `state_code`, `country_code`, `zip_code`, `filename`, `token`,
                            `signup_date`, `password`
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $ins->execute([$newId, $firstName, $lastName, $email, $company, $phone, $subscriptionId, $listingType, $active, $verified, $professionId, $city, $stateCode, $countryCode, $zipCode, $filename, $token, $signupDate, $passHash]);
                } else {
                    $ins = $pdo->prepare("
                        INSERT INTO `users_data` (
                            `first_name`, `last_name`, `email`, `company`, `phone_number`,
                            `subscription_id`, `listing_type`, `active`, `verified`, `profession_id`,
                            `city`, `state_code`, `country_code`, `zip_code`, `filename`, `token`,
                            `signup_date`, `password`
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $ins->execute([$firstName, $lastName, $email, $company, $phone, $subscriptionId, $listingType, $active, $verified, $professionId, $city, $stateCode, $countryCode, $zipCode, $filename, $token, $signupDate, $passHash]);
                    $newId = (int)$pdo->lastInsertId();
                }

                upsertMemberMeta($pdo, $newId, 'sign_up_origin', 'Admin');
                if (function_exists('setRecordSyncStatus')) {
                    setRecordSyncStatus('users_data', $newId, $bdRes['success'] ? 'synced' : 'failed', $bdRes['success'] ? (string)$newId : null, $bdRes['success'] ? null : ($bdRes['message'] ?? 'Sync failed'), $pdo);
                }

                echo json_encode([
                    'status'     => 'success',
                    'user_id'    => $newId,
                    'bd_synced'  => (bool)$bdRes['success'],
                    'message'    => $bdRes['success']
                        ? "Member #{$newId} created and synced to Main BD."
                        : "Member #{$newId} created locally. Main BD sync warning: " . ($bdRes['message'] ?? 'Unknown error'),
                ]);
                break;

            case 'update_member':
                if (!$verifyCsrf()) {
                    http_response_code(403);
                    echo json_encode(['status' => 'error', 'message' => 'Security token mismatch. Please reload the page.']);
                    break;
                }
                $uid = (int)($_POST['user_id'] ?? 0);
                if ($uid <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'Invalid member ID']);
                    break;
                }

                $allowed = [
                    'first_name', 'last_name', 'email', 'company', 'phone_number',
                    'address1', 'city', 'state_code', 'country_code', 'zip_code',
                    'website', 'facebook', 'twitter', 'linkedin', 'instagram', 'youtube', 'blog',
                    'listing_type', 'active', 'verified', 'featured', 'subscription_id',
                    'profession_id', 'lat', 'lon', 'no_geo', 'filename',
                ];

                $updates = [];
                $sqlSets = [];
                $sqlParams = [];
                foreach ($allowed as $field) {
                    if (!array_key_exists($field, $_POST)) {
                        continue;
                    }
                    $val = trim((string)$_POST[$field]);
                    if (in_array($field, ['active', 'verified', 'featured', 'subscription_id', 'profession_id', 'no_geo'], true)) {
                        $val = ($field === 'featured') ? bdNormalizeFeaturedOrder($val) : (int)$val;
                    }
                    $updates[$field] = $val;
                    $sqlSets[] = "`{$field}` = :{$field}";
                    $sqlParams[":{$field}"] = $val;
                }

                // Optional password update
                $newPassword = (string)($_POST['new_password'] ?? '');
                if ($newPassword !== '') {
                    $sqlSets[] = "`password` = :password_hash";
                    $sqlParams[':password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
                    $updates['password'] = $newPassword;
                }

                if (empty($sqlSets)) {
                    echo json_encode(['status' => 'error', 'message' => 'No fields supplied for update.']);
                    break;
                }

                $sqlParams[':uid'] = $uid;
                $upd = $pdo->prepare("UPDATE `users_data` SET " . implode(', ', $sqlSets) . " WHERE `user_id` = :uid");
                $upd->execute($sqlParams);

                // Optional whatsapp meta
                if (array_key_exists('whatsapp', $_POST)) {
                    upsertMemberMeta($pdo, $uid, 'whatsapp', trim((string)$_POST['whatsapp']));
                }

                // Automatically sync to Live BD API
                $bdRes = syncUpdateBdUser($uid, $updates, $pdo);

                echo json_encode([
                    'status'    => 'success',
                    'bd_synced' => (bool)$bdRes['success'],
                    'message'   => $bdRes['success']
                        ? "Member #{$uid} updated and synced to Main BD."
                        : "Member #{$uid} updated locally. Main BD sync warning: " . ($bdRes['message'] ?? 'Unknown error'),
                ]);
                break;

            case 'delete_member':
                if (!$verifyCsrf()) {
                    http_response_code(403);
                    echo json_encode(['status' => 'error', 'message' => 'Security token mismatch.']);
                    break;
                }
                $uid = (int)($_POST['user_id'] ?? 0);
                if ($uid <= 0) {
                    echo json_encode(['status' => 'error', 'message' => 'Invalid member ID']);
                    break;
                }
                $pdo->prepare("DELETE FROM `rel_services` WHERE `user_id` = ?")->execute([$uid]);
                $pdo->prepare("DELETE FROM `rel_tags` WHERE `object_id` = ?")->execute([$uid]);
                $pdo->prepare("DELETE FROM `users_meta` WHERE `database` = 'users_data' AND `database_id` = ?")->execute([$uid]);
                $pdo->prepare("DELETE FROM `users_data` WHERE `user_id` = ?")->execute([$uid]);

                $bdRes = deleteMemberOnBdApi($uid, $pdo);
                echo json_encode([
                    'status'    => 'success',
                    'bd_synced' => (bool)$bdRes['success'],
                    'message'   => $bdRes['success']
                        ? "Member #{$uid} deleted locally and on Main BD."
                        : "Member #{$uid} deleted locally. Main BD note: " . ($bdRes['message'] ?? ''),
                ]);
                break;

            case 'clone_member':
                if (!$verifyCsrf()) {
                    http_response_code(403);
                    echo json_encode(['status' => 'error', 'message' => 'Security token mismatch.']);
                    break;
                }
                $uid = (int)($_POST['user_id'] ?? 0);
                $st = $pdo->prepare("SELECT * FROM `users_data` WHERE `user_id` = ? LIMIT 1");
                $st->execute([$uid]);
                $src = $st->fetch(PDO::FETCH_ASSOC);
                if (!$src) {
                    echo json_encode(['status' => 'error', 'message' => 'Source member not found.']);
                    break;
                }
                $newEmail = 'clone-' . $uid . '-' . time() . '@clone.local';
                $newFilename = buildMemberFilename($pdo, (string)$src['first_name'], (string)$src['last_name'], (string)$src['company']);
                $newToken = md5($newEmail . microtime(true));
                $signupDate = (int)date('YmdHis');

                $bdPayload = [
                    'email'           => $newEmail,
                    'first_name'      => (string)$src['first_name'],
                    'last_name'       => trim((string)$src['last_name'] . ' (Copy)'),
                    'company'         => (string)$src['company'],
                    'phone_number'    => (string)$src['phone_number'],
                    'subscription_id' => (int)$src['subscription_id'],
                    'listing_type'    => (string)($src['listing_type'] ?: 'Individual'),
                    'active'          => 1, // Not Active by default for safety
                    'profession_id'   => (int)$src['profession_id'],
                    'city'            => (string)$src['city'],
                    'state_code'      => (string)$src['state_code'],
                    'country_code'    => (string)$src['country_code'],
                    'zip_code'        => (string)$src['zip_code'],
                    'filename'        => $newFilename,
                ];
                $bdRes = createMemberOnBdApi($bdPayload, $pdo);
                $newId = (int)($bdRes['user_id'] ?? 0);

                if ($newId > 0) {
                    $pdo->prepare("INSERT INTO `users_data` (`user_id`,`first_name`,`last_name`,`email`,`company`,`phone_number`,`subscription_id`,`listing_type`,`active`,`profession_id`,`city`,`state_code`,`country_code`,`zip_code`,`filename`,`token`,`signup_date`,`password`) VALUES (?,?,?,?,?,?,?,?,1,?,?,?,?,?,?,?,?,?)")
                        ->execute([$newId, $bdPayload['first_name'], $bdPayload['last_name'], $newEmail, $bdPayload['company'], $bdPayload['phone_number'], $bdPayload['subscription_id'], $bdPayload['listing_type'], $bdPayload['profession_id'], $bdPayload['city'], $bdPayload['state_code'], $bdPayload['country_code'], $bdPayload['zip_code'], $newFilename, $newToken, $signupDate, '']);
                } else {
                    $pdo->prepare("INSERT INTO `users_data` (`first_name`,`last_name`,`email`,`company`,`phone_number`,`subscription_id`,`listing_type`,`active`,`profession_id`,`city`,`state_code`,`country_code`,`zip_code`,`filename`,`token`,`signup_date`,`password`) VALUES (?,?,?,?,?,?,?,1,?,?,?,?,?,?,?,?,?)")
                        ->execute([$bdPayload['first_name'], $bdPayload['last_name'], $newEmail, $bdPayload['company'], $bdPayload['phone_number'], $bdPayload['subscription_id'], $bdPayload['listing_type'], $bdPayload['profession_id'], $bdPayload['city'], $bdPayload['state_code'], $bdPayload['country_code'], $bdPayload['zip_code'], $newFilename, $newToken, $signupDate, '']);
                    $newId = (int)$pdo->lastInsertId();
                }
                upsertMemberMeta($pdo, $newId, 'sign_up_origin', 'Admin Clone');

                echo json_encode([
                    'status'    => 'success',
                    'user_id'   => $newId,
                    'bd_synced' => (bool)$bdRes['success'],
                    'message'   => "Cloned member #{$uid} into new inactive member #{$newId}.",
                ]);
                break;

            case 'bulk_action':
                if (!$verifyCsrf()) {
                    http_response_code(403);
                    echo json_encode(['status' => 'error', 'message' => 'Security token mismatch.']);
                    break;
                }
                $bulkType = trim((string)($_POST['bulk_type'] ?? ''));
                $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['user_ids'] ?? [])))));
                if (empty($ids)) {
                    echo json_encode(['status' => 'error', 'message' => 'Please select at least one member.']);
                    break;
                }

                $inPh = implode(',', array_fill(0, count($ids), '?'));
                $bdBatch = [];
                $affected = count($ids);
                $msg = '';

                switch ($bulkType) {
                    case 'update_status':
                        $val = (int)($_POST['value'] ?? 2);
                        $pdo->prepare("UPDATE `users_data` SET `active` = ? WHERE `user_id` IN ({$inPh})")->execute(array_merge([$val], $ids));
                        foreach ($ids as $id) { $bdBatch[$id] = ['active' => $val]; }
                        $msg = "Updated account status for {$affected} member(s).";
                        break;

                    case 'update_verified':
                        $val = (int)($_POST['value'] ?? 1);
                        $pdo->prepare("UPDATE `users_data` SET `verified` = ? WHERE `user_id` IN ({$inPh})")->execute(array_merge([$val], $ids));
                        foreach ($ids as $id) { $bdBatch[$id] = ['verified' => $val]; }
                        $msg = "Updated verified status for {$affected} member(s).";
                        break;

                    case 'update_listing_type':
                        $val = trim((string)($_POST['value'] ?? 'Individual')) ?: 'Individual';
                        $pdo->prepare("UPDATE `users_data` SET `listing_type` = ? WHERE `user_id` IN ({$inPh})")->execute(array_merge([$val], $ids));
                        foreach ($ids as $id) { $bdBatch[$id] = ['listing_type' => $val]; }
                        $msg = "Updated listing type to {$val} for {$affected} member(s).";
                        break;

                    case 'update_top_category':
                        $val = (int)($_POST['value'] ?? 0);
                        $pdo->prepare("UPDATE `users_data` SET `profession_id` = ? WHERE `user_id` IN ({$inPh})")->execute(array_merge([$val], $ids));
                        foreach ($ids as $id) { $bdBatch[$id] = ['profession_id' => $val]; }
                        $msg = "Updated top-level category for {$affected} member(s).";
                        break;

                    case 'update_all_categories':
                        $topVal = (int)($_POST['value'] ?? 0);
                        $subVal = (int)($_POST['sub_value'] ?? 0);
                        $pdo->prepare("UPDATE `users_data` SET `profession_id` = ? WHERE `user_id` IN ({$inPh})")->execute(array_merge([$topVal], $ids));
                        if ($subVal > 0) {
                            $stIns = $pdo->prepare("INSERT IGNORE INTO `rel_services` (`user_id`, `service_id`) VALUES (?, ?)");
                            foreach ($ids as $id) {
                                $pdo->prepare("DELETE FROM `rel_services` WHERE `user_id` = ?")->execute([$id]);
                                $stIns->execute([$id, $subVal]);
                            }
                        }
                        foreach ($ids as $id) { $bdBatch[$id] = ['profession_id' => $topVal]; }
                        $msg = "Updated categories for {$affected} member(s).";
                        break;

                    case 'update_join_date':
                        $rawDate = trim((string)($_POST['value'] ?? ''));
                        $normDate = bdNormalizeSignupDate($rawDate);
                        if ($normDate <= 0) {
                            echo json_encode(['status' => 'error', 'message' => 'Please enter a valid join date (YYYY-MM-DD).']);
                            exit;
                        }
                        $pdo->prepare("UPDATE `users_data` SET `signup_date` = ? WHERE `user_id` IN ({$inPh})")->execute(array_merge([$normDate], $ids));
                        foreach ($ids as $id) { $bdBatch[$id] = ['signup_date' => $normDate]; }
                        $msg = "Updated join date for {$affected} member(s).";
                        break;

                    case 'update_plan':
                        $val = (int)($_POST['value'] ?? 0);
                        if ($val <= 0) {
                            echo json_encode(['status' => 'error', 'message' => 'Please choose a valid membership plan.']);
                            exit;
                        }
                        $pdo->prepare("UPDATE `users_data` SET `subscription_id` = ? WHERE `user_id` IN ({$inPh})")->execute(array_merge([$val], $ids));
                        foreach ($ids as $id) { $bdBatch[$id] = ['subscription_id' => $val]; }
                        $msg = "Updated membership plan for {$affected} member(s).";
                        break;

                    case 'update_tags':
                        $tagId = (int)($_POST['value'] ?? 0);
                        $mode = (string)($_POST['sub_value'] ?? 'add');
                        if ($tagId <= 0) {
                            echo json_encode(['status' => 'error', 'message' => 'Please select a tag.']);
                            exit;
                        }
                        if ($mode === 'remove') {
                            $pdo->prepare("DELETE FROM `rel_tags` WHERE `tag_id` = ? AND `object_id` IN ({$inPh})")->execute(array_merge([$tagId], $ids));
                            $msg = "Removed tag from {$affected} member(s).";
                        } else {
                            $stChk = $pdo->prepare("SELECT COUNT(*) FROM `rel_tags` WHERE `tag_id` = ? AND `object_id` = ?");
                            $stIns = $pdo->prepare("INSERT INTO `rel_tags` (`tag_id`, `object_id`, `tag_type_id`, `added_by`, `created_at`) VALUES (?, ?, 1, 'admin', NOW())");
                            foreach ($ids as $id) {
                                $stChk->execute([$tagId, $id]);
                                if ((int)$stChk->fetchColumn() === 0) {
                                    $stIns->execute([$tagId, $id]);
                                }
                            }
                            $msg = "Added tag to {$affected} member(s).";
                        }
                        break;

                    case 'update_credits':
                        $amount = (float)($_POST['value'] ?? 0);
                        $mode = (string)($_POST['sub_value'] ?? 'add');
                        foreach ($ids as $id) {
                            $stCur = $pdo->prepare("SELECT `value` FROM `users_meta` WHERE `database`='users_data' AND `database_id`=? AND `key`='credit_balance' LIMIT 1");
                            $stCur->execute([$id]);
                            $cur = (float)$stCur->fetchColumn();
                            $next = ($mode === 'remove') ? max(0, $cur - $amount) : ($cur + $amount);
                            upsertMemberMeta($pdo, $id, 'credit_balance', number_format($next, 2, '.', ''));
                        }
                        $msg = ($mode === 'remove' ? 'Removed' : 'Added') . " credits for {$affected} member(s).";
                        break;

                    case 'create_smart_list':
                        $listName = trim((string)($_POST['value'] ?? ''));
                        if ($listName === '') {
                            echo json_encode(['status' => 'error', 'message' => 'Please enter a Smart List name.']);
                            exit;
                        }
                        $token = md5($listName . microtime(true));
                        $qParams = json_encode(['user_ids' => $ids]);
                        $pdo->prepare("INSERT INTO `smart_lists` (`smart_list_name`, `smart_list_query_token`, `smart_list_type`, `smart_list_modified_by`, `smart_list_created_by`, `smart_list_created`, `smart_list_query_params`) VALUES (?, ?, 'member', 'admin', 'admin', NOW(), ?)")
                            ->execute([$listName, $token, $qParams]);
                        $msg = "Created Smart List \"{$listName}\" with {$affected} member(s).";
                        break;

                    case 'change_post_ownership':
                        $targetUid = (int)($_POST['value'] ?? 0);
                        if ($targetUid <= 0) {
                            echo json_encode(['status' => 'error', 'message' => 'Please enter a valid target Member ID.']);
                            exit;
                        }
                        $pdo->prepare("UPDATE `users_portfolio` SET `user_id` = ? WHERE `user_id` IN ({$inPh})")->execute(array_merge([$targetUid], $ids));
                        $pdo->prepare("UPDATE `users_portfolio_groups` SET `user_id` = ? WHERE `user_id` IN ({$inPh})")->execute(array_merge([$targetUid], $ids));
                        $msg = "Transferred posts from {$affected} member(s) to Member #{$targetUid}.";
                        break;

                    case 'change_parent_member':
                        $parentUid = (int)($_POST['value'] ?? 0);
                        $pdo->prepare("UPDATE `users_data` SET `parent_id` = ? WHERE `user_id` IN ({$inPh})")->execute(array_merge([$parentUid], $ids));
                        foreach ($ids as $id) { $bdBatch[$id] = ['parent_id' => $parentUid]; }
                        $msg = "Updated parent member to #{$parentUid} for {$affected} member(s).";
                        break;

                    case 'delete_members':
                        $pdo->prepare("DELETE FROM `rel_services` WHERE `user_id` IN ({$inPh})")->execute($ids);
                        $pdo->prepare("DELETE FROM `rel_tags` WHERE `object_id` IN ({$inPh})")->execute($ids);
                        $pdo->prepare("DELETE FROM `users_meta` WHERE `database` = 'users_data' AND `database_id` IN ({$inPh})")->execute($ids);
                        $pdo->prepare("DELETE FROM `users_data` WHERE `user_id` IN ({$inPh})")->execute($ids);
                        $bdDelOk = 0;
                        foreach ($ids as $id) {
                            $dr = deleteMemberOnBdApi($id, $pdo);
                            if (!empty($dr['success'])) { $bdDelOk++; }
                        }
                        echo json_encode(['status' => 'success', 'message' => "Deleted {$affected} member(s) locally ({$bdDelOk} synced to Main BD)."]);
                        exit;

                    default:
                        echo json_encode(['status' => 'error', 'message' => 'Unsupported bulk action.']);
                        exit;
                }

                $bdSyncRes = null;
                if (!empty($bdBatch)) {
                    $bdSyncRes = batchSyncUpdateBdUsers($bdBatch, $pdo);
                    $msg .= " (Main BD synced: {$bdSyncRes['synced']}/" . count($bdBatch) . ")";
                }

                echo json_encode(['status' => 'success', 'message' => $msg, 'bd_sync' => $bdSyncRes]);
                break;

            case 'create_smart_list':
                if (!$verifyCsrf()) {
                    http_response_code(403);
                    echo json_encode(['status' => 'error', 'message' => 'Security token mismatch.']);
                    break;
                }
                $name = trim((string)($_POST['name'] ?? ''));
                $filtersJson = (string)($_POST['filters'] ?? '{}');
                if ($name === '') {
                    echo json_encode(['status' => 'error', 'message' => 'Please enter a Smart List name.']);
                    break;
                }
                $token = md5($name . microtime(true));
                $pdo->prepare("INSERT INTO `smart_lists` (`smart_list_name`, `smart_list_query_token`, `smart_list_type`, `smart_list_modified_by`, `smart_list_created_by`, `smart_list_created`, `smart_list_query_params`) VALUES (?, ?, 'member', 'admin', 'admin', NOW(), ?)")
                    ->execute([$name, $token, $filtersJson]);
                echo json_encode(['status' => 'success', 'smart_list_id' => (int)$pdo->lastInsertId(), 'message' => "Smart List \"{$name}\" created successfully."]);
                break;

            case 'pending_geocode':
                $rows = $pdo->query("
                    SELECT `user_id`, `first_name`, `last_name`, `company`, `address1`, `city`, `state_code`, `country_code`, `zip_code`, `lat`, `lon`
                    FROM `users_data`
                    WHERE (COALESCE(TRIM(`city`), '') != '' OR COALESCE(TRIM(`address1`), '') != '' OR COALESCE(TRIM(`zip_code`), '') != '')
                      AND (`lat` IS NULL OR TRIM(`lat`) = '' OR CAST(`lat` AS DECIMAL(12,6)) = 0 OR `lon` IS NULL OR TRIM(`lon`) = '' OR CAST(`lon` AS DECIMAL(12,6)) = 0)
                    ORDER BY `user_id` DESC
                ")->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['status' => 'success', 'items' => $rows, 'count' => count($rows)]);
                break;

            case 'bd_sync':
                if (!$verifyCsrf()) {
                    http_response_code(403);
                    echo json_encode(['status' => 'error', 'message' => 'Security token mismatch.']);
                    break;
                }
                $res = syncBdUsersFromApi($pdo);
                echo json_encode([
                    'status'   => ($res['status'] === 'error') ? 'error' : 'success',
                    'sync'     => $res,
                    'message'  => sprintf(
                        'BD Sync complete: fetched %d, inserted %d, updated %d, skipped %d.',
                        (int)($res['fetched'] ?? 0),
                        (int)($res['inserted'] ?? 0),
                        (int)($res['updated'] ?? 0),
                        (int)($res['skipped'] ?? 0)
                    ),
                ]);
                break;

            default:
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Unknown API action.']);
                break;
        }
    } catch (\Throwable $e) {
        error_log('api-members.php error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
    }
    exit;
}
