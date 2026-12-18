<?php
/**
 * Brilliant Directories Autosuggest / Autocomplete API Endpoint
 * Handles:
 *   /api/suggest/json/get/{rules}?tID={tID}&q={query}
 * Dynamic MySQL Integration across Members, Single Posts, and Multi-Item Groups
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-cache, must-revalidate');

$query = trim((string)($_GET['q'] ?? $_GET['query'] ?? ''));
if ($query === '') {
    echo '[]';
    exit;
}

// Extract rules parameter from $_GET or directly from REQUEST_URI
$rawRules = (string)($_GET['rules'] ?? '');
if ($rawRules === '') {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    if (preg_match('#/api/suggest/json/get/([^?]+)#i', $requestUri, $matches)) {
        $rawRules = urldecode($matches[1]);
    }
} else {
    $rawRules = urldecode($rawRules);
}

if ($rawRules === '') {
    echo '[]';
    exit;
}

$pdo = getDbConnection();
if (!$pdo) {
    echo '[]';
    exit;
}

// Load data_categories slugs for accurate post and group permalinks
$slugMap = [
    1  => 'listing',
    5  => 'audio',
    6  => 'classifieds',
    7  => 'coupons',
    8  => 'events',
    9  => 'jobs',
    10 => 'photo-albums',
    11 => 'products',
    12 => 'properties',
    13 => 'videos',
    14 => 'blog',
    15 => 'articles',
    71 => 'discussions',
    73 => 'digital-products',
];

try {
    $catStmt = $pdo->query("SELECT data_id, data_filename FROM data_categories WHERE data_filename != ''");
    if ($catStmt) {
        while ($catRow = $catStmt->fetch(PDO::FETCH_ASSOC)) {
            $cid = (int)($catRow['data_id'] ?? 0);
            $cSlug = trim((string)($catRow['data_filename'] ?? ''));
            if ($cid > 0 && $cSlug !== '') {
                $slugMap[$cid] = $cSlug;
            }
        }
    }
} catch (Exception $e) {
    // Keep default slug map
}

function getSingularLabel(string $title): string
{
    $title = trim($title);
    $singularMap = [
        'Classifieds'            => 'Classified',
        'Photo Albums'           => 'Photo Album',
        'Events'                 => 'Event',
        'Job Listings'           => 'Job Listing',
        'Properties'             => 'Property',
        'Products'               => 'Product',
        'Coupons'                => 'Coupon',
        'Videos'                 => 'Video',
        'SoundCloud Posts'       => 'SoundCloud Post',
        'Website Blog Articles'  => 'Website Blog Article',
        'Community Articles'     => 'Community Article',
        'Member Listings'        => 'Member Listing',
        'Discussions'            => 'Discussion',
        'Digital Products'       => 'Digital Product',
    ];
    if (isset($singularMap[$title])) {
        return $singularMap[$title];
    }
    if (str_ends_with($title, 'ies')) {
        return substr($title, 0, -3) . 'y';
    }
    if (str_ends_with($title, 's') && !str_ends_with($title, 'ss')) {
        return substr($title, 0, -1);
    }
    return $title;
}

$ruleEntries = explode('|', $rawRules);
$results = [];
$searchLike = '%' . $query . '%';

foreach ($ruleEntries as $ruleStr) {
    $ruleStr = trim($ruleStr);
    if ($ruleStr === '') {
        continue;
    }

    $tokens = explode(',', $ruleStr);
    if (count($tokens) < 3) {
        continue;
    }

    $dataId = (int)($tokens[0] ?? 0);
    $table = trim($tokens[1] ?? '');
    $title = trim($tokens[2] ?? '');
    $active = isset($tokens[3]) ? (int)$tokens[3] : 1;

    if ($active !== 1) {
        continue;
    }

    $limit = isset($tokens[8]) && (int)$tokens[8] > 0 ? (int)$tokens[8] : 3;
    if ($limit > 10) {
        $limit = 10;
    }

    $categoryItems = [];
    $singularTitle = getSingularLabel($title);

    // 1. Members: users_data
    if ($table === 'users_data') {
        try {
            $userSql = "SELECT u.user_id, u.first_name, u.last_name, u.company, u.city, u.state_ln, u.state_code, u.country_ln, u.filename,
                               p.file AS photo_file, p.type AS photo_type
                        FROM users_data u
                        LEFT JOIN users_photo p ON p.user_id = u.user_id AND p.type IN ('logo', 'photo')
                        WHERE (u.active = 2 OR u.active = 1 OR u.active = 'active')
                          AND (u.first_name LIKE :q OR u.last_name LIKE :q OR u.company LIKE :q OR CONCAT(u.first_name, ' ', u.last_name) LIKE :q)
                        GROUP BY u.user_id
                        ORDER BY (CASE WHEN u.first_name LIKE :qExact OR u.company LIKE :qExact THEN 0 ELSE 1 END), u.user_id ASC
                        LIMIT " . (int)$limit;
            $uStmt = $pdo->prepare($userSql);
            $uStmt->bindValue(':q', $searchLike, PDO::PARAM_STR);
            $uStmt->bindValue(':qExact', $query . '%', PDO::PARAM_STR);
            $uStmt->execute();

            while ($u = $uStmt->fetch(PDO::FETCH_ASSOC)) {
                $firstName = trim((string)($u['first_name'] ?? ''));
                $lastName = trim((string)($u['last_name'] ?? ''));
                $fullName = trim($firstName . ' ' . $lastName);
                $company = trim((string)($u['company'] ?? ''));

                $city = trim((string)($u['city'] ?? ''));
                $stateCode = trim((string)($u['state_code'] ?? ''));
                $stateLn = trim((string)($u['state_ln'] ?? ''));
                $locParts = [];
                if ($city !== '') $locParts[] = $city;
                if ($stateCode !== '') {
                    $locParts[] = $stateCode;
                } elseif ($stateLn !== '') {
                    $locParts[] = $stateLn;
                }
                $location = !empty($locParts) ? implode(', ', $locParts) : 'novalue';

                $fn = trim((string)($u['filename'] ?? ''));
                $link = $fn !== '' ? ('/' . ltrim($fn, '/')) : 'novalue';

                $photo = 'novalue';
                if (!empty($u['photo_file'])) {
                    $prefix = ($u['photo_type'] === 'logo') ? '/logos/profile/' : '/pictures/profile/';
                    $photo = $prefix . $u['photo_file'];
                }

                $categoryItems[] = [
                    'value'    => $fullName !== '' ? $fullName : ($company !== '' ? $company : 'Member'),
                    'comes_f'  => $company !== '' ? $company : ($fullName !== '' ? $fullName : 'Member Listings'),
                    'location' => $location,
                    'link'     => $link,
                    'photo'    => $photo
                ];
            }
        } catch (Exception $e) {
            // Error handling
        }
    }

    // 2. Multi-Item Groups: users_portfolio_groups
    elseif ($table === 'users_portfolio_groups') {
        try {
            $slug = $slugMap[$dataId] ?? 'classifieds';
            $gSql = "SELECT g.group_id, g.data_id, g.user_id, g.group_name, g.group_filename, g.group_location, g.post_location,
                            (SELECT p.file FROM users_portfolio p WHERE p.group_id = g.group_id AND p.file != '' ORDER BY p.order ASC, p.photo_id ASC LIMIT 1) AS photo_file
                     FROM users_portfolio_groups g
                     WHERE g.data_id = :data_id
                       AND (g.group_status = 1 OR g.group_status IS NULL)
                       AND (g.group_name LIKE :q OR g.group_desc LIKE :q OR g.post_tags LIKE :q)
                     ORDER BY g.group_id DESC
                     LIMIT " . (int)$limit;
            $gStmt = $pdo->prepare($gSql);
            $gStmt->bindValue(':data_id', $dataId, PDO::PARAM_INT);
            $gStmt->bindValue(':q', $searchLike, PDO::PARAM_STR);
            $gStmt->execute();

            while ($g = $gStmt->fetch(PDO::FETCH_ASSOC)) {
                $gid = (string)($g['group_id'] ?? '');
                $gName = trim(htmlspecialchars_decode((string)($g['group_name'] ?? '')));
                $gVal = $gName . ' -/- users_portfolio_groups' . $gid;

                $loc = trim((string)($g['group_location'] ?? ''));
                if ($loc === '') {
                    $loc = trim((string)($g['post_location'] ?? ''));
                }

                $fn = trim((string)($g['group_filename'] ?? ''));
                if ($fn !== '') {
                    $cleanFn = ltrim(preg_replace('#^' . preg_quote($slug, '#') . '/#i', '', $fn), '/');
                    $link = '/' . $slug . '/' . $cleanFn;
                } else {
                    $link = '/' . $slug;
                }

                $photo = 'novalue';
                if (!empty($g['photo_file'])) {
                    $photo = '/photos/display/' . $g['photo_file'];
                }

                $categoryItems[] = [
                    'group_id'     => $gid,
                    'value'        => $gVal,
                    'index_column' => $gVal,
                    'comes_f'      => $singularTitle,
                    'location'     => $loc,
                    'link'         => $link,
                    'photo'        => $photo
                ];
            }
        } catch (Exception $e) {
            // Error handling
        }
    }

    // 3. Single Posts: data_posts
    elseif ($table === 'data_posts') {
        try {
            $slug = $slugMap[$dataId] ?? 'posts';
            $pSql = "SELECT post_id, data_id, user_id, post_title, post_filename, post_image, post_location, post_city, post_state
                     FROM data_posts
                     WHERE data_id = :data_id
                       AND (post_status = 1 OR post_status IS NULL)
                       AND (post_title LIKE :q OR post_content LIKE :q OR post_tags LIKE :q)
                     ORDER BY post_id DESC
                     LIMIT " . (int)$limit;
            $pStmt = $pdo->prepare($pSql);
            $pStmt->bindValue(':data_id', $dataId, PDO::PARAM_INT);
            $pStmt->bindValue(':q', $searchLike, PDO::PARAM_STR);
            $pStmt->execute();

            while ($p = $pStmt->fetch(PDO::FETCH_ASSOC)) {
                $pid = (string)($p['post_id'] ?? '');
                $pTitle = trim(htmlspecialchars_decode((string)($p['post_title'] ?? '')));
                $pVal = $pTitle . ' -/- data_posts' . $pid;

                $loc = trim((string)($p['post_location'] ?? ''));
                if ($loc === '') {
                    $pc = trim((string)($p['post_city'] ?? ''));
                    $ps = trim((string)($p['post_state'] ?? ''));
                    if ($pc !== '' && $ps !== '') {
                        $loc = $pc . ', ' . $ps;
                    } elseif ($pc !== '') {
                        $loc = $pc;
                    }
                }

                $fn = trim((string)($p['post_filename'] ?? ''));
                if ($fn !== '') {
                    $cleanFn = ltrim(preg_replace('#^' . preg_quote($slug, '#') . '/#i', '', $fn), '/');
                    $link = '/' . $slug . '/' . $cleanFn;
                } else {
                    $link = '/' . $slug;
                }

                $photo = 'novalue';
                if (!empty($p['post_image'])) {
                    $photo = $p['post_image'];
                }

                $categoryItems[] = [
                    'value'        => $pVal,
                    'index_column' => $pVal,
                    'comes_f'      => $singularTitle,
                    'location'     => $loc,
                    'link'         => $link,
                    'photo'        => $photo
                ];
            }
        } catch (Exception $e) {
            // Error handling
        }
    }

    // If matching items found for this rule, output heading followed by the items
    if (!empty($categoryItems)) {
        $results[] = [
            'value'    => $title,
            'comes_f'  => 'heading',
            'location' => 'novalue',
            'link'     => 'novalue',
            'photo'    => 'novalue'
        ];
        foreach ($categoryItems as $item) {
            $results[] = $item;
        }
    }
}

echo json_encode($results, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

