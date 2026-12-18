<?php
// profile_view.php - Exact StitchShe Brilliant Directories Member Profile Match
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api-search.php';
require_once __DIR__ . '/bd_template_helpers.php';
require_once __DIR__ . '/api-contact-form.php';

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// 0. Fetch Dynamic Post Type Settings from Local Database & API
$postTypeSettings = getSavedSettings();

// Profile Page Design Settings (tab-profile)
$overviewTabName       = !empty($postTypeSettings['profile_tab']) ? $postTypeSettings['profile_tab'] : 'Overview';
$profileTabOrder       = (string)($postTypeSettings['profile_display_order'] ?? '1');
$isOverviewTabHidden   = ($profileTabOrder === '-1' || trim($profileTabOrder) === 'Hide on profile Pages');
$profileHeaderCode     = (string)($postTypeSettings['profile_header'] ?? $postTypeSettings['profile_header_code'] ?? '');
$profileLoopCode       = (string)($postTypeSettings['profile_results_layout'] ?? $postTypeSettings['profile_loop_code'] ?? '');
$profileFooterCode     = (string)($postTypeSettings['profile_footer'] ?? $postTypeSettings['profile_footer_code'] ?? '');

// General Settings (tab-general)
$protectSearchResults = false;
if (isset($postTypeSettings['protect_search_results'])) {
    $protectSearchResults = ((string)$postTypeSettings['protect_search_results'] === '1' || strtolower((string)$postTypeSettings['protect_search_results']) === 'yes');
} elseif (isset($postTypeSettings['always_on'])) {
    $protectSearchResults = ((string)$postTypeSettings['always_on'] === '0');
}
$isMemberLoggedIn = (!empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id'])) || !empty($_SESSION['user_id']) || !empty($_SESSION['userid']) || !empty($_SESSION['user']) || !empty($_SESSION['member']);
$isLoggedIn = $isMemberLoggedIn;
$isProtectedAccess = $protectSearchResults && !$isLoggedIn;

// Display Map Settings (enable_map / display_map_location / distance_search)
$displayProfileMap = true;
if (isset($postTypeSettings['enable_map'])) {
    $displayProfileMap = ((string)$postTypeSettings['enable_map'] === '1' || strtolower((string)$postTypeSettings['enable_map']) === 'yes');
} elseif (isset($postTypeSettings['display_map_location'])) {
    $displayProfileMap = (strtolower((string)$postTypeSettings['display_map_location']) === 'yes' || (string)$postTypeSettings['display_map_location'] === '1');
} elseif (isset($postTypeSettings['distance_search'])) {
    $displayProfileMap = ((string)$postTypeSettings['distance_search'] === '1');
}

// 1. Capture requested member identifier (filename, id, or slug)
$rawParam = trim((string)($_GET['filename'] ?? $_GET['id'] ?? $_GET['user_id'] ?? $_GET['slug'] ?? ''));

// If raw request URI has path components
if (empty($rawParam)) {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
    $relPath = preg_replace('#^/?(CloneBD-Site-58413/)?#i', '', $uriPath);
    if (!empty($relPath) && $relPath !== 'profile_view.php') {
        $rawParam = $relPath;
    }
}

$isConnectTab = false;
if (str_ends_with($rawParam, '/connect')) {
    $isConnectTab = true;
    $rawParam = substr($rawParam, 0, -8);
} elseif (str_ends_with($rawParam, '/writeareview')) {
    $rawParam = substr($rawParam, 0, -13);
}

$cleanParam = trim($rawParam, '/');

// 2. Fetch all members and find matching member
$allMembers = getDetailedSearchResults('', '', '', 0);
$member = null;

// Search in all members
foreach ($allMembers as $m) {
    $mFile = trim($m['filename'] ?? '', '/');
    if ($cleanParam !== '' && ($mFile === $cleanParam || (isset($m['id']) && (string)$m['id'] === $cleanParam))) {
        $member = $m;
        break;
    }
}

// Fallback search by slug (last segment of path, e.g. meera-s or meera s)
if (!$member && $cleanParam !== '') {
    $slug = basename($cleanParam);
    $slugHyphen = strtolower(str_replace([' ', '_'], '-', $slug));
    $cleanHyphen = strtolower(str_replace(' ', '-', $cleanParam));
    foreach ($allMembers as $m) {
        $mFile = trim($m['filename'] ?? '', '/');
        $mBase = basename($mFile);
        if ($mBase === $slug || $mBase === $slugHyphen || $mFile === $cleanHyphen) {
            $member = $m;
            break;
        }
    }
}

// Check if the requested identifier matches a Membership Plan custom URL / filename (e.g., /pro-members) BEFORE fuzzy LIKE lookup
if (!$member && $cleanParam !== '' && function_exists('bd_resolve_subscription_plan')) {
    try {
        $pdoPlanRoute = getDbConnection();
        $matchedPlan = bd_resolve_subscription_plan(basename($cleanParam), $pdoPlanRoute ?: null);
        if (!empty($matchedPlan['__found'])) {
            $_GET['subscription_id'] = (string)$matchedPlan['subscription_id'];
            $_GET['plan_slug'] = (string)($matchedPlan['subscription_filename'] ?? basename($cleanParam));
            require __DIR__ . '/search_results.php';
            exit;
        }
    } catch (\Throwable $e) {
        error_log("Plan routing check error: " . $e->getMessage());
    }
}

// Check if the requested identifier matches a Post Type custom URL permalink (e.g., /upcoming-events, /events, /properties)
if (!$member && $cleanParam !== '') {
    $firstSegment = strtolower(explode('/', trim($cleanParam, '/'))[0] ?? '');
    if ($firstSegment !== '') {
        try {
            $pdoRoutePt = function_exists('getDbConnection') ? getDbConnection() : null;
            if ($pdoRoutePt) {
                $stmtPt = $pdoRoutePt->prepare("SELECT * FROM data_categories WHERE (data_filename = ? OR system_name = ?) AND data_id > 1 LIMIT 1");
                $stmtPt->execute([$firstSegment, $firstSegment]);
                $matchedPt = $stmtPt->fetch(PDO::FETCH_ASSOC);
                if ($matchedPt) {
                    $_GET['data_id'] = (string)$matchedPt['data_id'];
                    $_GET['type'] = (string)($matchedPt['data_filename'] ?: $firstSegment);
                    $pathParts = explode('/', trim($cleanParam, '/'));
                    if (count($pathParts) > 1 && !empty($pathParts[1])) {
                        $_GET['slug'] = $pathParts[1];
                    }
                    require __DIR__ . '/member-posts.php';
                    exit;
                }
            }
        } catch (\Throwable $e) {
            error_log("Post type routing check error: " . $e->getMessage());
        }
    }
}

// Check if the requested identifier matches a Category Link URL (Top Level, Sub Level, or Sub-Sub Level)
if (!$member && $cleanParam !== '') {
    try {
        $pdoCat = function_exists('getDbConnection') ? getDbConnection() : null;
        if ($pdoCat) {
            $catSlugCand = basename($cleanParam);
            // 1. Check list_services (Sub-Level & Sub-Sub-Level)
            $stmtCat = $pdoCat->prepare("SELECT service_id, profession_id, master_id, name, filename, 'service' AS cat_type FROM `list_services` WHERE `filename` = :p1 OR `filename` = :p2 LIMIT 1");
            $stmtCat->execute([':p1' => $cleanParam, ':p2' => $catSlugCand]);
            $matchedCat = $stmtCat->fetch(PDO::FETCH_ASSOC);

            // 2. Check list_professions (Top-Level)
            if (!$matchedCat) {
                $stmtProf = $pdoCat->prepare("SELECT profession_id, name, filename, 'profession' AS cat_type FROM `list_professions` WHERE `filename` = :p1 OR `filename` = :p2 LIMIT 1");
                $stmtProf->execute([':p1' => $cleanParam, ':p2' => $catSlugCand]);
                $matchedCat = $stmtProf->fetch(PDO::FETCH_ASSOC);
            }

            if ($matchedCat) {
                $_GET['category'] = (string)$matchedCat['filename'];
                if ($matchedCat['cat_type'] === 'service') {
                    if (!empty($matchedCat['master_id'])) {
                        $_GET['sub_category'] = (string)$matchedCat['service_id'];
                    } else {
                        $_GET['service_id'] = (string)$matchedCat['service_id'];
                    }
                } else {
                    $_GET['profession_id'] = (string)$matchedCat['profession_id'];
                }
                require __DIR__ . '/search_results.php';
                exit;
            }
        }
    } catch (\Throwable $e) {
        error_log("Category routing check error: " . $e->getMessage());
    }
}

// Direct DB lookup fallback if still not found
if (!$member && $cleanParam !== '') {
    try {
        $pdo = getDbConnection();
        if ($pdo) {
            $slugNorm = strtolower(str_replace([' ', '_'], '-', basename($cleanParam)));
            $stmt = $pdo->prepare("SELECT * FROM users_data WHERE filename = :fn OR filename LIKE :like_fn OR filename LIKE :like_norm OR user_id = :uid LIMIT 1");
            $stmt->execute([
                ':fn' => $cleanParam,
                ':like_fn' => '%' . basename($cleanParam) . '%',
                ':like_norm' => '%' . $slugNorm . '%',
                ':uid' => is_numeric($cleanParam) ? (int)$cleanParam : 0
            ]);
            $u = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($u) {
                $member = [
                    'id' => (int)$u['user_id'],
                    'name' => trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: ($u['company'] ?? 'Artisan Specialist'),
                    'first_name' => $u['first_name'] ?? '',
                    'last_name' => $u['last_name'] ?? '',
                    'company' => $u['company'] ?? '',
                    'position' => $u['position'] ?? 'Artisan Designer',
                    'category' => '',
                    'city' => $u['city'] ?? '',
                    'state' => $u['state_ln'] ?? $u['state_code'] ?? '',
                    'zip_code' => $u['zip_code'] ?? '',
                    'country' => $u['country_ln'] ?? 'India',
                    'address' => $u['address1'] ?? '',
                    'address2' => $u['address2'] ?? '',
                    'location' => trim(($u['city'] ?? '') . (($u['city'] ?? '') && ($u['state_ln'] ?? '') ? ', ' : '') . ($u['state_ln'] ?? '')),
                    'phone' => $u['phone_number'] ?? '',
                    'email' => $u['email'] ?? '',
                    'image' => 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png',
                    'description' => strip_tags($u['about_me'] ?? ''),
                    'lat' => $u['lat'] ?? '',
                    'lon' => $u['lon'] ?? '',
                    'filename' => $u['filename'] ?? '',
                    'subscription_id' => (int)($u['subscription_id'] ?? 0),
                    'verified' => !empty($u['verified'])
                ];
            }
        }
    } catch (\Throwable $e) {
        error_log("DB lookup error: " . $e->getMessage());
    }
}

// Fallback to first member only when no specific member/plan slug was requested
if (!$member && $cleanParam === '' && !empty($allMembers)) {
    $member = $allMembers[0];
}
if (!$member) {
    http_response_code(404);
}

// Helper function to detect website/social media platform from URL, domain, or field key
if (!function_exists('getSocialPlatformDetails')) {
    function getSocialPlatformDetails(string $rawUrl, string $fieldKey = ''): ?array
    {
        $url = trim(urldecode(trim($rawUrl)));
        if ($url === '' || $url === '#' || $url === 'http://' || $url === 'https://') {
            return null;
        }

        $keyLower = strtolower(trim($fieldKey));
        if ($keyLower === 'whatsapp' || $keyLower === 'whats_app_number') {
            if (!preg_match('#^[a-zA-Z]+://#', $url)) {
                $cleanDigits = preg_replace('/\D/', '', $url);
                if (!empty($cleanDigits)) {
                    $url = 'https://wa.me/' . $cleanDigits;
                }
            }
        } elseif (!preg_match('#^[a-zA-Z]+://#', $url) && !str_starts_with($url, '//')) {
            if (str_starts_with($url, 'wa.me/')) {
                $url = 'https://' . $url;
            } else {
                $url = 'https://' . $url;
            }
        }

        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        $path = strtolower((string)parse_url($url, PHP_URL_PATH));

        // URL must have a valid host containing a dot and no spaces
        if (empty($host) || strpos($host, '.') === false || strpos($host, ' ') !== false || preg_match('/[^a-zA-Z0-9.-]/', $host)) {
            return null;
        }

        if (strpos($host, 'facebook.com') !== false || strpos($host, 'fb.com') !== false || strpos($host, 'fb.me') !== false || $keyLower === 'facebook') {
            return [
                'platform' => 'facebook',
                'label'    => 'Facebook',
                'url'      => $url,
                'icon'     => 'fab fa-facebook-f',
                'class'    => 'social-circle-facebook'
            ];
        }

        if (strpos($host, 'instagram.com') !== false || strpos($host, 'instagr.am') !== false || $keyLower === 'instagram') {
            return [
                'platform' => 'instagram',
                'label'    => 'Instagram',
                'url'      => $url,
                'icon'     => 'fab fa-instagram',
                'class'    => 'social-circle-instagram'
            ];
        }

        if (strpos($host, 'youtube.com') !== false || strpos($host, 'youtu.be') !== false || $keyLower === 'youtube') {
            return [
                'platform' => 'youtube',
                'label'    => 'YouTube',
                'url'      => $url,
                'icon'     => 'fab fa-youtube',
                'class'    => 'social-circle-youtube'
            ];
        }

        if (strpos($host, 'linkedin.com') !== false || $keyLower === 'linkedin') {
            return [
                'platform' => 'linkedin',
                'label'    => 'LinkedIn',
                'url'      => $url,
                'icon'     => 'fab fa-linkedin-in',
                'class'    => 'social-circle-linkedin'
            ];
        }

        if (strpos($host, 'twitter.com') !== false || strpos($host, 'x.com') !== false || $keyLower === 'twitter') {
            return [
                'platform' => 'twitter',
                'label'    => 'X (Twitter)',
                'url'      => $url,
                'icon'     => 'fab fa-x-twitter',
                'class'    => 'social-circle-twitter'
            ];
        }

        if (strpos($host, 'whatsapp.com') !== false || strpos($host, 'wa.me') !== false || $keyLower === 'whatsapp') {
            return [
                'platform' => 'whatsapp',
                'label'    => 'WhatsApp',
                'url'      => $url,
                'icon'     => 'fab fa-whatsapp',
                'class'    => 'social-circle-whatsapp'
            ];
        }

        if (strpos($host, 'tiktok.com') !== false || $keyLower === 'tiktok') {
            return [
                'platform' => 'tiktok',
                'label'    => 'TikTok',
                'url'      => $url,
                'icon'     => 'fab fa-tiktok',
                'class'    => 'social-circle-tiktok'
            ];
        }

        if (strpos($host, 'snapchat.com') !== false || $keyLower === 'snapchat') {
            return [
                'platform' => 'snapchat',
                'label'    => 'Snapchat',
                'url'      => $url,
                'icon'     => 'fab fa-snapchat',
                'class'    => 'social-circle-snapchat'
            ];
        }

        if (strpos($host, 'pinterest.com') !== false || strpos($host, 'pin.it') !== false || $keyLower === 'pinterest') {
            return [
                'platform' => 'pinterest',
                'label'    => 'Pinterest',
                'url'      => $url,
                'icon'     => 'fab fa-pinterest-p',
                'class'    => 'social-circle-pinterest'
            ];
        }

        if (strpos($host, 'threads.net') !== false || $keyLower === 'threads') {
            return [
                'platform' => 'threads',
                'label'    => 'Threads',
                'url'      => $url,
                'icon'     => 'fab fa-threads',
                'class'    => 'social-circle-threads'
            ];
        }

        if (strpos($host, 'github.com') !== false || $keyLower === 'github') {
            return [
                'platform' => 'github',
                'label'    => 'GitHub',
                'url'      => $url,
                'icon'     => 'fab fa-github',
                'class'    => 'social-circle-github'
            ];
        }

        if (strpos($host, 'vimeo.com') !== false || $keyLower === 'vimeo') {
            return [
                'platform' => 'vimeo',
                'label'    => 'Vimeo',
                'url'      => $url,
                'icon'     => 'fab fa-vimeo-v',
                'class'    => 'social-circle-vimeo'
            ];
        }

        if (strpos($host, 'calendly.com') !== false || strpos($path, 'silk123') !== false || $keyLower === 'booking_link') {
            return [
                'platform' => 'booking',
                'label'    => 'Schedule Appointment',
                'url'      => $url,
                'icon'     => 'fa fa-calendar-check-o',
                'class'    => 'social-circle-booking'
            ];
        }

        if (strpos($host, 'medium.com') !== false || strpos($host, 'wordpress.com') !== false || strpos($host, 'blogger.com') !== false || $keyLower === 'blog') {
            return [
                'platform' => 'blog',
                'label'    => 'Blog',
                'url'      => $url,
                'icon'     => 'fa fa-rss',
                'class'    => 'social-circle-blog'
            ];
        }

        return [
            'platform' => 'website',
            'label'    => 'Website',
            'url'      => $url,
            'icon'     => 'fa fa-globe',
            'class'    => 'social-circle-website'
        ];
    }
}

// 3. Enrich member details from database
$aboutMeHtml = '';
$quote = '';
$experience = '';
$affiliation = '';
$awards = '';
$credentials = '';
$hours = '';
$website = '';
$instagram = '';
$facebook = '';
$twitter = '';
$linkedin = '';
$youtube = '';
$pinterest = '';
$blog = '';
$whatsapp = '';
$tiktok = '';
$snapchat = '';
$cv = '';
$address2 = '';
$bookingLink = '';
$companyLogoUrl = '';
$socialLinksList = [];
$postsArticles = [];
$postsCoupons = [];
$postsJobs = [];
$postsPhotos = [];
$postsDiscussions = [];
$postsEvents = [];
$postsProperties = [];
$postsVideos = [];
$postsClassifieds = [];
$postsProducts = [];
$postsBlog = [];
$postsAudio = [];
$postsDigital = [];
$allPostsByDataId = [];
$allGroupsByDataId = [];
$memberServiceAreas = [];
$dbRow = null;
$memberMeta = [];
$sub = [];
$memberSubId = 0;

if ($member && !empty($member['id'])) {
    try {
        $pdo = getDbConnection();
        if ($pdo) {
            $memberId = (int)$member['id'];

            // 1. Live BD API Sync Fetch for Member Contact Information / Website Links
            // Synchronize latest member website & social media links from Brilliant Directories API into local DB
            $bdUser = null;
            if (function_exists('syncFetchBdUser')) {
                try {
                    $bdUser = syncFetchBdUser($memberId, $pdo, false, 'member_contact_details');
                } catch (\Throwable $e) {
                    error_log("Profile BD sync fetch error: " . $e->getMessage());
                }
            }

            // 2. Query users_data
            $stmt = $pdo->prepare("SELECT * FROM users_data WHERE user_id = :uid LIMIT 1");
            $stmt->execute([':uid' => $memberId]);
            $dbRow = $stmt->fetch(PDO::FETCH_ASSOC);

            // 3. Query users_meta for all saved metadata
            $stmtM = $pdo->prepare("SELECT `key`, `value` FROM users_meta WHERE `database` = 'users_data' AND database_id = :uid");
            $stmtM->execute([':uid' => $memberId]);
            while ($mRow = $stmtM->fetch(PDO::FETCH_ASSOC)) {
                $memberMeta[$mRow['key']] = $mRow['value'];
            }

            if ($dbRow) {
                $aboutMeHtml = (string)($dbRow['about_me'] ?? '');
                $quote = (string)($dbRow['quote'] ?? '');
                $experience = (string)($dbRow['experience'] ?? '');
                $affiliation = (string)($dbRow['affiliation'] ?? '');
                $awards = (string)($dbRow['awards'] ?? '');
                $credentials = (string)($dbRow['credentials'] ?? '');
                $hours = (string)($dbRow['rep_matters'] ?? '');
                $cv = (string)($dbRow['cv'] ?? '');
                $address2 = (string)($dbRow['address2'] ?? '');
                $bookingLink = trim(urldecode((string)($dbRow['booking_link'] ?? $memberMeta['booking_link'] ?? $dbRow['appointment_url'] ?? '')));
                $website = trim(urldecode((string)($dbRow['website'] ?? $memberMeta['website'] ?? '')));
                $instagram = trim(urldecode((string)($dbRow['instagram'] ?? $memberMeta['instagram'] ?? '')));
                $facebook = trim(urldecode((string)($dbRow['facebook'] ?? $memberMeta['facebook'] ?? '')));
                $twitter = trim(urldecode((string)($dbRow['twitter'] ?? $memberMeta['twitter'] ?? '')));
                $linkedin = trim(urldecode((string)($dbRow['linkedin'] ?? $memberMeta['linkedin'] ?? '')));
                $github = trim(urldecode((string)($dbRow['github'] ?? $memberMeta['github'] ?? '')));
                $googlePlus = trim(urldecode((string)($dbRow['google_plus'] ?? $memberMeta['google_plus'] ?? '')));
                $youtube = trim(urldecode((string)($dbRow['youtube'] ?? $memberMeta['youtube'] ?? '')));
                $pinterest = trim(urldecode((string)($dbRow['pinterest'] ?? $memberMeta['pinterest'] ?? '')));
                $blog = trim(urldecode((string)($dbRow['blog'] ?? $memberMeta['blog'] ?? '')));
                $whatsapp = trim(urldecode((string)($memberMeta['whatsapp'] ?? $memberMeta['whats_app_number'] ?? '')));
                $tiktok = trim(urldecode((string)($memberMeta['tiktok'] ?? '')));
                $snapchat = trim(urldecode((string)($memberMeta['snapchat'] ?? '')));
            }

            $memberSubId = (int)($dbRow['subscription_id'] ?? ($member['subscription_id'] ?? ($member['subscription']['subscription_id'] ?? 0)));
            if ($memberSubId > 0) {
                if (function_exists('getSubscription')) {
                    $sub = getSubscription($memberSubId, [], true);
                }
                if (empty($sub) && !empty($member['subscription']) && is_array($member['subscription'])) {
                    $sub = $member['subscription'];
                }
                if (empty($sub) && $pdo) {
                    $stSubFallback = $pdo->prepare("SELECT * FROM subscription_types WHERE subscription_id = ? LIMIT 1");
                    $stSubFallback->execute([$memberSubId]);
                    $sub = $stSubFallback->fetch(PDO::FETCH_ASSOC) ?: [];
                }
            }

            // Task 28: Fetch Form 1 (Contact Details) field_display_view settings dynamically
            $contactFormName = !empty($sub['contact_details_form']) ? (string)$sub['contact_details_form'] : 'member_contact_details';
            $socialDisplayMap = [];
            try {
                $stFf = $pdo->prepare("SELECT field_name, field_display_view FROM form_fields WHERE form_name = ?");
                $stFf->execute([$contactFormName]);
                foreach ($stFf->fetchAll(PDO::FETCH_ASSOC) as $ffRow) {
                    $socialDisplayMap[(string)$ffRow['field_name']] = ((int)$ffRow['field_display_view'] === 1);
                }
            } catch (\Throwable $e) {}

            // Targeted Fix: Dynamically fetch & format Languages and Gender from Contact Details form data
            $formatMemberFieldVal = static function ($raw): string {
                if (is_array($raw)) {
                    $items = array_filter(array_map(static fn($v) => trim((string)$v), $raw), static fn($v) => $v !== '');
                    return implode(', ', $items);
                }
                $str = trim((string)$raw);
                if ($str === '') return '';
                if (str_starts_with($str, '[') && str_ends_with($str, ']')) {
                    $decoded = json_decode($str, true);
                    if (is_array($decoded)) {
                        $items = array_filter(array_map(static fn($v) => trim((string)$v), $decoded), static fn($v) => $v !== '');
                        return implode(', ', $items);
                    }
                }
                if (str_starts_with($str, 'a:') && strpos($str, '{') !== false) {
                    $unser = @unserialize($str, ['allowed_classes' => false]);
                    if (is_array($unser)) {
                        $items = array_filter(array_map(static fn($v) => trim((string)$v), $unser), static fn($v) => $v !== '');
                        return implode(', ', $items);
                    }
                }
                return $str;
            };
            $memberLanguages = $formatMemberFieldVal($dbRow['languages_spoken'] ?? $memberMeta['languages_spoken'] ?? '');
            $memberGender = $formatMemberFieldVal($dbRow['gender'] ?? $memberMeta['gender'] ?? '');
            $showLanguagesField = !empty($socialDisplayMap['languages_spoken']) && $memberLanguages !== '';
            $showGenderField = !empty($socialDisplayMap['gender']) && $memberGender !== '';

            // Build complete list of social media links from Account / Contact form respecting Display View
            $seenUrls = [];
            $addSocialLink = static function($rawUrl, string $fieldKey = '') use (&$socialLinksList, &$seenUrls, $socialDisplayMap) {
                if (empty($rawUrl) || !is_scalar($rawUrl)) return;
                if ($fieldKey !== '' && !empty($socialDisplayMap) && empty($socialDisplayMap[$fieldKey])) {
                    return;
                }
                $decoded = trim(urldecode(trim((string)$rawUrl)));
                if ($decoded === '' || $decoded === '#' || $decoded === 'http://' || $decoded === 'https://' || preg_match('/^(javascript|data|vbscript):/i', $decoded)) return;
                if ($fieldKey === 'github' && strpos($decoded, '.') === false && !preg_match('#^[a-zA-Z]+://#', $decoded)) {
                    $decoded = 'https://github.com/' . ltrim($decoded, '/@');
                }

                $plat = getSocialPlatformDetails($decoded, $fieldKey);
                if (!$plat || empty($plat['url'])) return;

                $normUrl = rtrim(strtolower($plat['url']), '/');
                if (isset($seenUrls[$normUrl])) return;
                $seenUrls[$normUrl] = true;

                $socialLinksList[] = $plat;
            };

            // Social media icons in Online Social Profiles (website & booking_link have dedicated rows)
            $addSocialLink($facebook ?? '', 'facebook');
            $addSocialLink($twitter ?? '', 'twitter');
            $addSocialLink($linkedin ?? '', 'linkedin');
            $addSocialLink($github ?? '', 'github');
            $addSocialLink($googlePlus ?? '', 'google_plus');
            $addSocialLink($youtube ?? '', 'youtube');
            $addSocialLink($instagram ?? '', 'instagram');
            $addSocialLink($pinterest ?? '', 'pinterest');
            $addSocialLink($tiktok ?? '', 'tiktok');
            $addSocialLink($snapchat ?? '', 'snapchat');
            $addSocialLink($whatsapp ?? '', 'whatsapp');
            $addSocialLink($blog ?? '', 'blog');

            // Support any additional social links saved in users_meta (only if enabled in Display View)
            if (!empty($memberMeta)) {
                foreach ($memberMeta as $mk => $mv) {
                    if (str_starts_with($mk, 'seo_') || str_ends_with($mk, '_hidden') || str_starts_with($mk, 'sync_') || in_array($mk, ['owner_id', 'claimed_by', 'bd_sync_id'], true)) {
                        continue;
                    }
                    if (in_array($mk, ['booking_link', 'whatsapp', 'tiktok', 'snapchat', 'website', 'blog', 'facebook', 'instagram', 'youtube', 'linkedin', 'github', 'google_plus', 'twitter', 'pinterest'], true)) {
                        continue;
                    }
                    if ((stripos($mk, 'social') !== false || stripos($mk, 'link') !== false || stripos($mk, 'url') !== false) && !empty($socialDisplayMap[$mk])) {
                        $addSocialLink($mv, $mk);
                    }
                }
            }

            // Fallback WhatsApp link from phone only if WhatsApp Display View is enabled
            if (empty($whatsapp) && !empty($member['phone']) && !empty($socialDisplayMap['whatsapp'])) {
                $addSocialLink('https://wa.me/' . preg_replace('/\D/', '', $member['phone']), 'whatsapp');
            }

            // Fetch member's profile photo and logo from users_photo
            $stmtPhoto = $pdo->prepare("SELECT file, type FROM users_photo WHERE user_id = :uid ORDER BY photo_id DESC");
            $stmtPhoto->execute([':uid' => $member['id']]);
            while ($pRow = $stmtPhoto->fetch(PDO::FETCH_ASSOC)) {
                if ($pRow['type'] === 'photo' && empty($userPhotoFile)) {
                    $userPhotoFile = $pRow['file'];
                    if (file_exists(__DIR__ . '/pictures/profile/' . $userPhotoFile)) {
                        $member['image'] = 'pictures/profile/' . $userPhotoFile;
                    } else {
                        $member['image'] = 'https://stitchshe.directoryup.com/pictures/profile/' . $userPhotoFile;
                    }
                } elseif ($pRow['type'] === 'logo' && empty($companyLogoUrl)) {
                    $companyLogoFile = $pRow['file'];
                    if (file_exists(__DIR__ . '/logos/profile/' . $companyLogoFile)) {
                        $companyLogoUrl = 'logos/profile/' . $companyLogoFile;
                    } else {
                        $companyLogoUrl = 'https://stitchshe.directoryup.com/logos/profile/' . $companyLogoFile;
                    }
                }
            }

            // Auto sync member posts with Brilliant Directories API (cached for 60 seconds)
            if (!empty($_GET['sync']) || empty($_SESSION['last_profile_posts_sync_' . $memberId]) || (time() - (int)($_SESSION['last_profile_posts_sync_' . $memberId] ?? 0)) > 60) {
                if (!function_exists('syncAllMemberPostsWithBdApi')) {
                    @include_once __DIR__ . '/api-contact-form.php';
                }
                if (function_exists('syncAllMemberPostsWithBdApi')) {
                    try {
                        syncAllMemberPostsWithBdApi($pdo, $memberId);
                    } catch (\Throwable $e) {}
                }
                $_SESSION['last_profile_posts_sync_' . $memberId] = time();
            }

            // Fetch published posts from data_posts
            $stmtPosts = $pdo->prepare("SELECT * FROM data_posts WHERE user_id = :uid AND post_status = 1 ORDER BY post_id DESC");
            $stmtPosts->execute([':uid' => $member['id']]);
            $allPosts = $stmtPosts->fetchAll(PDO::FETCH_ASSOC);
            foreach ($allPosts as $p) {
                $dt = (int)($p['data_id'] ?? 0);
                $allPostsByDataId[$dt][] = $p;
                if ($dt === 15) {
                    $postsArticles[] = $p;
                } elseif ($dt === 14) {
                    $postsBlog[] = $p;
                    $postsArticles[] = $p; // Also include in articles fallback
                } elseif ($dt === 7) {
                    $postsCoupons[] = $p;
                } elseif ($dt === 9) {
                    $postsJobs[] = $p;
                } elseif ($dt === 71) {
                    $postsDiscussions[] = $p;
                } elseif ($dt === 8) {
                    $postsEvents[] = $p;
                } elseif ($dt === 13) {
                    $postsVideos[] = $p;
                } elseif ($dt === 5) {
                    $postsAudio[] = $p;
                }
            }

            // Fetch published Portfolio Groups (Photos, Properties, Products, Classifieds) from users_portfolio_groups with cover photo
            $stmtAlbums = $pdo->prepare("
                SELECT g.*,
                       (SELECT p.file FROM users_portfolio p WHERE p.group_id = g.group_id ORDER BY p.group_cover DESC, p.order ASC, p.photo_id ASC LIMIT 1) AS cover_file,
                       (SELECT p.original_image_url FROM users_portfolio p WHERE p.group_id = g.group_id ORDER BY p.group_cover DESC, p.order ASC, p.photo_id ASC LIMIT 1) AS cover_orig
                FROM users_portfolio_groups g
                WHERE g.user_id = :uid AND g.group_status = 1
                ORDER BY g.group_order ASC, g.group_id DESC
            ");
            $stmtAlbums->execute([':uid' => $member['id']]);
            $allGroups = $stmtAlbums->fetchAll(PDO::FETCH_ASSOC);
            foreach ($allGroups as $g) {
                $gdt = (int)($g['data_id'] ?? 0);
                $allGroupsByDataId[$gdt][] = $g;
                if ($gdt === 10) {
                    $postsPhotos[] = $g;
                } elseif ($gdt === 12) {
                    $postsProperties[] = $g;
                } elseif ($gdt === 6) {
                    $postsClassifieds[] = $g;
                } elseif ($gdt === 11) {
                    $postsProducts[] = $g;
                } elseif ($gdt === 73) {
                    $postsDigital[] = $g;
                }
            }

            // Aggregate all posts by post type from both data_posts and users_portfolio_groups
            $postsArticles    = array_merge($allPostsByDataId[15] ?? [], $allPostsByDataId[14] ?? [], $allGroupsByDataId[15] ?? [], $allGroupsByDataId[14] ?? []);
            $postsCoupons     = array_merge($allPostsByDataId[7] ?? [], $allGroupsByDataId[7] ?? []);
            $postsJobs        = array_merge($allPostsByDataId[9] ?? [], $allGroupsByDataId[9] ?? []);
            $postsPhotos      = array_merge($allGroupsByDataId[10] ?? [], $allPostsByDataId[10] ?? []);
            $postsDiscussions = array_merge($allPostsByDataId[71] ?? [], $allGroupsByDataId[71] ?? []);
            $postsEvents      = array_merge($allPostsByDataId[8] ?? [], $allGroupsByDataId[8] ?? []);
            $postsProperties  = array_merge($allGroupsByDataId[12] ?? [], $allPostsByDataId[12] ?? []);
            $postsClassifieds = array_merge($allGroupsByDataId[6] ?? [], $allPostsByDataId[6] ?? []);
            $postsVideos      = array_merge($allPostsByDataId[13] ?? [], $allGroupsByDataId[13] ?? []);
            $postsProducts    = array_merge($allGroupsByDataId[11] ?? [], $allPostsByDataId[11] ?? []);
            $postsAudio       = array_merge($allPostsByDataId[5] ?? [], $allGroupsByDataId[5] ?? []);
            $postsDigital     = array_merge($allGroupsByDataId[73] ?? [], $allPostsByDataId[73] ?? []);

            // Fetch real service areas from service_areas table
            $stmtAreas = $pdo->prepare("SELECT * FROM service_areas WHERE user_id = :uid ORDER BY area_id ASC");
            $stmtAreas->execute([':uid' => $member['id']]);
            $memberServiceAreas = $stmtAreas->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (\Throwable $e) {
        error_log("Profile data load error: " . $e->getMessage());
    }
}

// Resolve plan settings dynamically (Tab 2: Profile Page, Tab 4: Search Visibility, Tab 5: Post Publishing)
$subVal = static function (string $key, string $default = '') use ($sub): string {
    return (isset($sub[$key]) && $sub[$key] !== null && $sub[$key] !== '') ? (string)$sub[$key] : $default;
};

$viewerUserId = (int)($_SESSION['user_id'] ?? 0);
$viewerSubId = (int)($_SESSION['subscription_id'] ?? 0);
$viewerFirstName = '';
$viewerFullName = '';
$viewerAvatar = '';
$viewerPlanName = '';
$viewerPublicUrl = '';

if ($viewerUserId > 0 && !empty($pdo)) {
    try {
        $stV = $pdo->prepare("SELECT u.first_name, u.last_name, u.company, u.filename, u.subscription_id, s.subscription_name,
            (SELECT ph.file FROM users_photo ph WHERE ph.user_id = u.user_id AND ph.type = 'photo' ORDER BY ph.photo_id DESC LIMIT 1) AS photo_file,
            (SELECT ph2.file FROM users_photo ph2 WHERE ph2.user_id = u.user_id AND ph2.type = 'logo' ORDER BY ph2.photo_id DESC LIMIT 1) AS logo_file
            FROM users_data u
            LEFT JOIN subscription_types s ON u.subscription_id = s.subscription_id
            WHERE u.user_id = ? LIMIT 1");
        $stV->execute([$viewerUserId]);
        $vData = $stV->fetch(PDO::FETCH_ASSOC);
        if ($vData) {
            $viewerFirstName = trim((string)$vData['first_name']);
            $viewerFullName = trim($vData['first_name'] . ' ' . $vData['last_name']) ?: ($vData['company'] ?: 'Member');
            $viewerPlanName = $vData['subscription_name'] ?: 'Member';
            $viewerPublicUrl = ltrim((string)($vData['filename'] ?? ''), '/');
            if ($viewerSubId <= 0) {
                $viewerSubId = (int)($vData['subscription_id'] ?? 0);
            }
            $vFile = $vData['photo_file'] ?: $vData['logo_file'];
            if ($vFile) {
                $vFileClean = ltrim((string)$vFile, '/');
                if (file_exists(__DIR__ . '/pictures/profile/' . $vFileClean)) {
                    $viewerAvatar = 'pictures/profile/' . $vFileClean;
                } else {
                    $viewerAvatar = 'https://stitchshe.directoryup.com/pictures/profile/' . $vFileClean;
                }
            }
        }
    } catch (\Throwable $e) {}
}

if (empty($viewerFirstName)) {
    $viewerFirstName = $_SESSION['user_first_name'] ?? ($_SESSION['first_name'] ?? 'Kavitha');
}
if (empty($viewerFullName)) {
    $viewerFullName = $_SESSION['user_name'] ?? 'Kavitha Mani S';
}
if (empty($viewerAvatar)) {
    $viewerAvatar = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';
}

$logoPath = 'images/logo-1790645318-9085.png';
if (!file_exists(__DIR__ . '/' . $logoPath)) {
    $logoPath = 'https://stitchshe.directoryup.com/images/logo-1790645318-9085.png';
}
$isAdminViewer = !empty($_SESSION['admin_logged_in']);
$isOwnProfile = ($viewerUserId > 0 && $member && $viewerUserId === (int)($member['id'] ?? $member['user_id'] ?? 0));

$isProfileHiddenByPlan = false;
$isProfileRestricted = false;

// 1. Check Global Post Type Protection (always_on = 0 / protect_search_results)
if ($protectSearchResults && !$isMemberLoggedIn) {
    $isProfileRestricted = true;
    $isProtectedAccess = true;
}

// 2. Check Member's Assigned Membership Plan Protection (Protect Profile Pages)
if (!$isOwnProfile && !empty($sub)) {
    $planArchived = ((int)($sub['sub_active'] ?? 0) !== 0);
    $planSearchable = ($subVal('searchable', '1') !== '0');
    if ($planArchived || !$planSearchable) {
        $isProtectedAccess = true;
        $isProfileHiddenByPlan = true;
    } else {
        $restrictMode = (string)$subVal('membership_restriction', '0');
        $restrictTokens = array_map('trim', explode(',', strtolower($restrictMode)));
        $isProfileProtected = in_array('profile_pages', $restrictTokens, true) || in_array('1', $restrictTokens, true);
        if ($isProfileProtected && !$isMemberLoggedIn) {
            $isProfileRestricted = true;
            $isProtectedAccess = true;
        }
    }
}

$rawHeaderVal        = strtolower(trim((string)$subVal('page_header', '0')));
$hideWebsiteHeader   = ($rawHeaderVal === '1' || $rawHeaderVal === 'yes' || $rawHeaderVal === 'true');
$rawFooterVal        = strtolower(trim((string)$subVal('page_footer', '0')));
$hideWebsiteFooter   = ($rawFooterVal === '1' || $rawFooterVal === 'yes' || $rawFooterVal === 'true');
$showBreadcrumbs     = ($subVal('show_breadcrumbs', '1') !== '0');
$canReceiveMessages  = ($subVal('receive_messages', '0') !== '1');
$bannerPosition      = strtolower(trim((string)$subVal('profile_connection_banner_position', $subVal('profile_claim_banner_position', 'below_profile_photo')))) ?: 'below_profile_photo';
$showReviewsBtn      = ($subVal('reviews_enabled', '0') === '1');
$showPhoneNumber     = ((int)trim((string)$subVal('show_phone', '1')) === 1);
$isPaidPlanMember    = (
    strtolower(trim((string)$subVal('profile_type', ''))) === 'paid'
    || (float)$subVal('monthly_amount', '0') > 0
    || (float)$subVal('yearly_amount', '0') > 0
    || (float)$subVal('one_time_amount', '0') > 0
);
$isFeaturedMember    = (
    (int)($dbRow['featured'] ?? 0) > 0
    || (int)($bdUser['featured'] ?? 0) > 0
);
$isVerifiedMember    = (
    !empty($member['verified'])
    || (int)($dbRow['verified'] ?? 0) === 1
    || (int)($bdUser['verified'] ?? 0) === 1
);
$useClickToCall      = ($subVal('enable_click_Call', '1') !== '0');
$showWebsiteLink     = ($subVal('website_link', '1') !== '0');
$showSocialLinks     = ($subVal('social_link', '1') !== '0');
$showMemberAddress   = ($subVal('profile_layout', $subVal('show_address', '1')) !== '0');
$showContactSection  = ($subVal('show_contact_detail', '1') !== '0');
$showAboutSection    = ($subVal('show_about_tab', '1') !== '0');
$showListingDetails  = ($subVal('show_listing_details', '1') !== '0');
$hideSpecialtiesPlan = ((string)$subVal('hide_specialties', '0') === '1' || strtolower((string)$subVal('profile_show_specialties', 'yes')) === 'no');
$noindexProfile      = ($subVal('index_rule', '0') === '1');
$nofollowProfileLinks = ($subVal('nofollow_links', '1') === '1');
$externalLinkRel     = $nofollowProfileLinks ? 'nofollow noopener noreferrer' : 'noopener noreferrer';
$showProfileAds      = ($subVal('display_ads', '0') === '1');
$profileSidebarName  = trim($subVal('profile_sidebar', ''));

$planLocationLimit = (int)$subVal('location_limit', '0');
if ($planLocationLimit > 0 && count($memberServiceAreas) > $planLocationLimit) {
    $memberServiceAreas = array_slice($memberServiceAreas, 0, $planLocationLimit);
}

$planProfileBadgeRaw = trim($subVal('profile_badge', ''));
$planProfileBadgeSrc = '';
if ($planProfileBadgeRaw !== '') {
    $planProfileBadgeSrc = preg_match('#^https?://#i', $planProfileBadgeRaw)
        ? $planProfileBadgeRaw
        : ltrim($planProfileBadgeRaw, '/');
}

$planCanPublishIds = array_values(array_filter(array_map('intval', explode(',', $subVal('data_settings', ''))), static function ($id) {
    return $id > 0;
}));
$planTabAllowed = static function (int $dataId) use ($memberSubId, $planCanPublishIds): bool {
    if ($memberSubId <= 0 || empty($planCanPublishIds)) {
        return true;
    }
    return in_array($dataId, $planCanPublishIds, true);
};
$canReadPlanPosts = true;

// Helper to resolve cover image across photos/display, pictures/photos, uploads
$resolveCoverPhoto = static function ($file, $orig = '') use ($siteBase): string {
    if (empty($file) && empty($orig)) {
        return '';
    }
    $cf = ltrim((string)$file, '/');
    if ($cf !== '') {
        $candidatePaths = [
            'photos/display/' . $cf,
            'photos/original/' . $cf,
            'photos/thumbnail/' . $cf,
            'pictures/photos/' . $cf,
            'uploads/' . $cf,
        ];
        foreach ($candidatePaths as $rel) {
            if (file_exists(__DIR__ . '/' . $rel)) {
                return $siteBase . '/' . $rel;
            }
        }
        return 'https://stitchshe.directoryup.com/photos/display/' . $cf;
    }
    return (string)$orig;
};

// Helper to resolve event post image
$resolveEventImage = static function ($img) use ($siteBase): string {
    if (empty($img)) {
        return '';
    }
    $raw = trim((string)$img);
    if (preg_match('#^https?://#i', $raw)) {
        return $raw;
    }
    $clean = ltrim($raw, '/');
    $candidates = [
        $clean,
        'uploads/' . $clean,
        'uploads/news-pictures/' . basename($clean),
        'pictures/events/' . basename($clean),
    ];
    foreach ($candidates as $cand) {
        if (file_exists(__DIR__ . '/' . $cand)) {
            return $siteBase . '/' . $cand;
        }
    }
    return $siteBase . '/' . $clean;
};

// Helper to safely format event date from various string formats (YYYYMMDD, YYYY-MM-DD, YYYYMMDDHH, etc.)
$formatEventDate = static function ($rawDate): array {
    $raw = trim((string)$rawDate);
    if ($raw === '') {
        return ['formatted' => '', 'month' => '', 'day' => ''];
    }
    $ts = strtotime($raw);
    if ($ts === false && preg_match('/^(\d{4})(\d{2})(\d{2})/', $raw, $mDate)) {
        $ts = mktime(0, 0, 0, (int)$mDate[2], (int)$mDate[3], (int)$mDate[1]);
    }
    if ($ts !== false) {
        return [
            'formatted' => date('M d, Y', $ts),
            'month'     => date('M', $ts),
            'day'       => date('d', $ts),
        ];
    }
    return ['formatted' => $raw, 'month' => '', 'day' => ''];
};

$orderInt = static function (string $key, int $default) use ($subVal): int {
    $v = trim($subVal($key, (string)$default));
    if (in_array(strtolower($v), ['empty', 'none', 'hide', '-- none --'], true)) {
        return 0;
    }
    if (preg_match('/^-?\d+/', $v, $m)) {
        return (int)$m[0];
    }
    return $default;
};
$orderMapOrder       = $orderInt('location_map_order', 1);
$orderQuoteOrder     = $orderInt('user_quote_order', 2);
$orderAboutOrder     = $orderInt('about_order', 3);
$orderListingOrder   = $orderInt('listing_details_order', 4);
$orderAreasOrder     = $orderInt('list_services_areas_order', 5);
$orderContactOrder   = $orderInt('contact_details_order', 6);

if (empty($aboutMeHtml) && !empty($member['description'])) {
    $aboutMeHtml = '<p style="font-size: 15px; line-height: 1.7; color: #374151;">' . nl2br(htmlspecialchars($member['description'])) . '</p>';
}

$memberId = (int)($member['user_id'] ?? $member['id'] ?? 0);
$memberName = $member ? ($member['name'] ?? 'Member Profile') : 'Member Not Found';
$memberCompany = $member['company'] ?? '';
$memberPosition = $member['position'] ?? '';
$memberCategory = !empty($member['category']) ? $member['category'] : 'Boutique & Tailorl';

// =========================================================================
// Dynamic Claim Listing Eligibility (Membership Plan ID 6)
// =========================================================================
$isClaimEligible = false;
$claimMemberName = '';
$CLAIM_PLAN_ID = 6;

$isClaimPlan = ((int)$memberSubId === $CLAIM_PLAN_ID || strtolower(trim((string)($sub['profile_type'] ?? ''))) === 'claim');

if ($memberId > 0 && $isClaimPlan) {
    // 1. Check if listing already has a registered owner in users_data parent_id
    $hasRegisteredOwner = false;
    if (!empty($dbRow['parent_id']) && (int)$dbRow['parent_id'] > 0) {
        $hasRegisteredOwner = true;
    }

    // 2. Check users_meta for registered owner or completed claim link
    if (!$hasRegisteredOwner && !empty($pdo)) {
        try {
            $stOwner = $pdo->prepare("SELECT `value` FROM users_meta WHERE `database` = 'users_data' AND `database_id` = ? AND `key` IN ('owner_id', 'claimed_by_id', 'claim_account_id', 'claimed_by') LIMIT 1");
            $stOwner->execute([$memberId]);
            $ownerVal = $stOwner->fetchColumn();
            if ($ownerVal !== false && $ownerVal !== '' && $ownerVal !== null && (int)$ownerVal > 0) {
                $hasRegisteredOwner = true;
            }
        } catch (\Throwable $e) {
            error_log("Claim ownership check error: " . $e->getMessage());
        }
    }

    // 3. Check plan banner position setting (do not show if set to hide/none)
    $claimBannerPos = strtolower(trim((string)$subVal('profile_connection_banner_position', $subVal('profile_claim_banner_position', 'below_profile_photo'))));
    if (in_array($claimBannerPos, ['hide', 'none', '0'], true)) {
        $hasRegisteredOwner = true;
    }

    if (!$hasRegisteredOwner) {
        $isClaimEligible = true;
        // Dynamically resolve member name from actual listing record
        $claimMemberName = !empty($memberName) && $memberName !== 'Member Profile' 
            ? trim($memberName) 
            : (!empty($dbRow['first_name']) ? trim($dbRow['first_name']) : (!empty($member['first_name']) ? trim($member['first_name']) : ''));
    }
}
$memberProfessionId = (int)($member['profession_id'] ?? 0);
$memberCity = $member['city'] ?? '';
$memberState = $member['state'] ?? '';
$memberAddress = $member['address'] ?? '';
$memberZip = $member['zip_code'] ?? '';
$memberCountry = $member['country'] ?? '';
$memberPhone = $member['phone'] ?? '';
$memberEmail = $member['email'] ?? '';
$memberImage = $member['image'] ?? 'data:image/svg+xml;charset=UTF-8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><rect width="120" height="120" fill="#e2e8f0"/><circle cx="60" cy="46" r="22" fill="#94a3b8"/><path d="M20 110c0-22 18-36 40-36s40 14 40 36" fill="#94a3b8"/></svg>');
$memberLat = !empty($member['lat']) ? (float)$member['lat'] : 13.04824280;
$memberLng = !empty($member['lon']) ? (float)$member['lon'] : 80.24542190;
$memberFilename = $member['filename'] ?? '';

// Location string
$locationParts = $showMemberAddress ? array_filter([$memberCity, $memberState, $memberZip]) : [];
$locationLine = implode(', ', $locationParts);

// Website context
$w = [
    'website_id' => '1',
    'website_name' => 'StitchShe',
    'profile_services_display_limit' => 5,
    'default_connect_url' => 'contact.php'
];

// Dynamically Render Profile Code Editors from Local Database & API
$profileHeaderHtml     = renderProfileHeader($profileHeaderCode, $member ?? [], $w);
$customProfileLoopHtml = renderProfileLoop($profileLoopCode, $member ?? [], $dbRow ?? [], $w);
$profileFooterHtml     = renderProfileFooter($profileFooterCode, $member ?? [], $w);

$pageTitle = $memberName . ' - ' . $memberCategory . ' - StitchShe';
?>
<!DOCTYPE html>
<html lang="en-US" dir="ltr">
<head>
    <meta charset="UTF-8">
    <base href="/CloneBD-Site-58413/">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=2, user-scalable=1">
    <?php if (!empty($noindexProfile)): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <title><?= htmlspecialchars($pageTitle) ?></title>

    <!-- Google Fonts & Bootstrap 3 & Font Awesome & Bootstrap Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,400;0,600;0,700;0,800;1,400;1,600&family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Google Maps Script with Async Parameter & Console Warning Cleaner -->
    <script>
      (function() {
        var origWarn = console.warn;
        console.warn = function() {
          if (arguments.length > 0 && typeof arguments[0] === 'string') {
            if (arguments[0].indexOf('Google Maps JavaScript API has been loaded directly') !== -1 ||
                arguments[0].indexOf('google.maps.Marker is deprecated') !== -1) {
              return;
            }
          }
          origWarn.apply(console, arguments);
        };
      })();
    </script>
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyB5jOVLsJBkI5tSeaJTEcOqkzCbVtArdXE&libraries=places&language=en&loading=async" async defer></script>

    <!-- jQuery & Bootstrap JS (with local fallback) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>window.jQuery || document.write('<script src="member-posts/assets/cdn/www.optimizecdn.com/directory/cdn/assets/bootstrap/libraries/latest/jquery.min.js"><\/script>')</script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
    <script>$.fn.emulateTransitionEnd || document.write('<script src="member-posts/assets/cdn/www.optimizecdn.com/directory/cdn/assets/bootstrap/libraries/latest/bootstrap.min.js"><\/script>')</script>

    <style>
        body {
            background-color: #ffffff;
            font-family: 'Open Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #333333;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }

        /* Members Only Restriction Card - Exact Match to Screenshot */
        .members-only-restriction-wrapper {
            background-color: #f8fafc;
            min-height: 480px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 20px 80px 20px;
            box-sizing: border-box;
        }
        .members-only-restriction-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 820px;
            padding: 55px 40px;
            text-align: center;
            box-sizing: border-box;
        }
        .restriction-title {
            font-size: 34px;
            font-weight: 400;
            color: #222222;
            margin: 0 0 16px 0;
            line-height: 1.25;
            font-family: inherit;
        }
        .restriction-subtitle {
            font-size: 21px;
            color: #4b5563;
            margin: 0 0 32px 0;
            font-weight: 400;
            line-height: 1.4;
        }
        .link-login {
            color: #d9534f;
            font-weight: 700;
            text-decoration: none !important;
        }
        .link-login:hover {
            color: #c9302c;
            text-decoration: underline !important;
        }
        .link-join {
            color: #1e395b;
            font-weight: 700;
            text-decoration: none !important;
        }
        .link-join:hover {
            color: #152943;
            text-decoration: underline !important;
        }
        .restriction-btn-wrap {
            margin-top: 10px;
        }
        .btn-back-previous {
            background-color: #2c3e50;
            color: #ffffff !important;
            font-size: 14.5px;
            font-weight: 600;
            padding: 10px 28px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-back-previous:hover {
            background-color: #1a252f;
        }
        .bottom-newsletter-strip {
            background: #192a56;
            color: #ffffff;
            padding: 14px 0;
            text-align: center;
            font-weight: 600;
            font-size: 15px;
            border-radius: 6px;
            margin: 40px 15px 0 15px;
        }

        /* Container constraints matching StitchShe */
        .container {
            max-width: 1220px;
            padding-left: 15px;
            padding-right: 15px;
            margin-right: auto;
            margin-left: auto;
        }

        /* 1. Breadcrumbs Matching Screenshot 1 Exactly */
        .profile-breadcrumbs-container {
            padding: 18px 0 14px 0;
            font-size: 13px;
            color: #718096;
            background: #ffffff;
        }
        .profile-breadcrumbs-container a {
            color: #334155;
            text-decoration: none;
            font-weight: 500;
        }
        .profile-breadcrumbs-container a:hover {
            color: rgb(34, 34, 34);
        }
        .profile-breadcrumbs-container .active-crumb {
            color: rgb(34, 34, 34);
            font-weight: 600;
        }

        /* 2. Member Profile Header Matching Screenshot 1 Exactly */
        .member-profile-header {
            margin-bottom: 20px;
            padding-top: 5px;
        }
        .member-profile-header .profile-image {
            padding-right: 0;
            text-align: center;
        }
        .member-avatar-img {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #e2e8f0;
            display: inline-block;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        /* Center Details */
        .the-header-member-main-info {
            padding-left: 24px;
        }
        .header-member-name h1 {
            color: rgb(34, 34, 34);
            font-size: 32px;
            font-weight: 700;
            margin: 0 0 6px 0;
            line-height: 1.15;
            font-family: 'Open Sans', 'Inter', sans-serif;
        }
        .header-favorite-button {
            text-align: right;
            padding-top: 4px;
        }
        .favorite-save-btn {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #1e293b;
            font-size: 11px;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .favorite-save-btn:hover {
            border-color: rgb(34, 34, 34);
            color: rgb(34, 34, 34);
        }

        /* Member Info details */
        .profile-header-top-category {
            color: rgb(34, 34, 34);
            font-size: 14px;
            font-weight: 600;
            display: block;
            margin-bottom: 2px;
        }
        .profile-header-company {
            color: rgb(34, 34, 34);
            font-size: 13.5px;
            font-weight: 500;
            display: block;
            margin-bottom: 4px;
        }
        .profile-header-location {
            color: #334155;
            font-size: 13.5px;
            font-weight: 500;
            display: block;
            margin-bottom: 14px;
        }
        .profile-header-location i {
            color: rgb(34, 34, 34);
            margin-right: 4px;
        }

        /* Send Message Navy Button - Wide Pill Matching Screenshot 1 */
        .btn-navy-send-message {
            background: #192a56;
            color: #ffffff !important;
            border: none;
            border-radius: 25px;
            height: 42px;
            padding: 0 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none !important;
            box-shadow: 0 2px 6px rgba(25, 42, 86, 0.2);
            transition: background 0.2s;
            width: 100%;
            max-width: 320px;
        }
        .btn-navy-send-message:hover {
            background: #101c38;
        }

        /* Quote This Business Button - Exact Match to Main BD */
        .btn-quote-this-business {
            background-color: rgb(25, 42, 86);
            color: rgb(255, 255, 255);
            font-family: 'Poppins', sans-serif;
            font-size: 16px;
            font-weight: 400;
            width: 100%;
            min-height: 46px;
            border-radius: 12px;
            padding: 12px 16px;
            margin: 10px 0 0 0;
            border: 1px solid rgb(25, 42, 86);
            text-align: center;
            display: block;
            line-height: 1.2em;
            box-shadow: none;
            cursor: pointer;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .btn-quote-this-business:hover,
        .btn-quote-this-business:focus,
        .btn-quote-this-business:active,
        .btn-quote-this-business:active:focus {
            background-color: rgba(25, 42, 86, 0.95);
            border-color: rgb(25, 42, 86);
            color: rgb(255, 255, 255);
            text-decoration: none;
            outline: none;
            box-shadow: none;
        }

        /* Quote This Business Modal - Narrowly Scoped to #quoteThisBusinessModal */
        #quoteThisBusinessModal .modal-content {
            background: rgb(250, 250, 250);
            color: rgb(34, 34, 34);
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            border: 1px solid rgba(0, 0, 0, 0.2);
            border-radius: 6px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
        }
        #quoteThisBusinessModal .modal-header {
            background: rgb(250, 250, 250);
            border-bottom: 1px solid rgb(234, 234, 234);
            padding: 15px;
        }
        #quoteThisBusinessModal .modal-header .close {
            float: right;
            color: rgb(34, 34, 34);
            opacity: 1;
            font-size: 21px;
            font-weight: 600;
            line-height: 21px;
            margin-top: -2px;
            padding: 0;
            background: transparent;
            border: 0;
            text-shadow: none;
            cursor: pointer;
        }
        #quoteThisBusinessModal .modal-title {
            font-family: "Playfair Display", serif;
            font-size: 18px;
            font-weight: 700;
            color: rgb(15, 36, 68);
            margin: 0;
            line-height: 1.42857;
        }
        #quoteThisBusinessModal .modal-body {
            background: rgb(250, 250, 250);
            color: rgb(34, 34, 34);
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            padding: 15px;
        }
        #quoteThisBusinessModal .form-section-title-wrap {
            margin-top: 0 !important;
            margin-bottom: 15px !important;
        }
        #quoteThisBusinessModal .form-section-title {
            font-family: 'Inter', sans-serif !important;
            font-size: 24px !important;
            font-weight: 600 !important;
            color: rgb(34, 34, 34) !important;
            border-bottom: 1px solid rgb(234, 234, 234) !important;
            padding-bottom: 5px !important;
            margin: 0 !important;
            line-height: 1.3 !important;
        }
        #quoteThisBusinessModal label.contact-label {
            font-family: 'Inter', sans-serif;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgb(122, 134, 153);
            margin-bottom: 5px;
            display: block;
        }
        #quoteThisBusinessModal .contact-form-group {
            margin-bottom: 15px !important;
        }
        #quoteThisBusinessModal .contact-input,
        #quoteThisBusinessModal select.contact-select {
            background-color: rgb(255, 255, 255);
            color: rgb(15, 36, 68);
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 400;
            height: 45px;
            width: 100%;
            border: 1px solid rgb(238, 238, 238);
            border-radius: 10px;
            box-shadow: none;
            padding: 8px 12px;
        }
        #quoteThisBusinessModal .contact-input:focus,
        #quoteThisBusinessModal select.contact-select:focus {
            border-color: rgb(25, 42, 86);
            outline: none;
            box-shadow: none;
        }
        #quoteThisBusinessModal textarea.contact-textarea {
            height: auto;
            min-height: 98px;
            resize: vertical;
        }
        #quoteThisBusinessModal .contact-consent-box {
            background: rgb(255, 255, 255);
            border: 1px solid rgb(238, 238, 238);
            border-radius: 10px;
            padding: 12px 15px;
        }
        #quoteThisBusinessModal .consent-checkbox-label {
            font-family: 'Inter', sans-serif;
            font-size: 13.6px;
            font-weight: 400;
            color: rgb(122, 134, 153);
            text-transform: uppercase;
            letter-spacing: 1px;
            line-height: 19.4px;
            padding-left: 20px;
            margin-bottom: 0;
            display: block;
            position: relative;
            cursor: pointer;
        }
        #quoteThisBusinessModal .consent-checkbox-label input[type="checkbox"] {
            width: 13px;
            height: 13px;
            position: absolute;
            left: 0;
            top: 4px;
            margin: 0;
        }
        #quoteThisBusinessModal .contact-submit-btn {
            background-color: rgb(25, 42, 86);
            color: rgb(255, 255, 255);
            border: 1px solid rgb(25, 42, 86);
            border-radius: 12px;
            padding: 12px 16px;
            font-family: 'Inter', sans-serif;
            font-size: 16px;
            font-weight: 400;
            line-height: 19.2px;
            min-height: 46px;
            width: 100%;
            cursor: pointer;
            display: block;
            box-shadow: none;
        }
        #quoteThisBusinessModal .contact-submit-btn:hover,
        #quoteThisBusinessModal .contact-submit-btn:focus,
        #quoteThisBusinessModal .contact-submit-btn:active {
            background-color: rgba(25, 42, 86, 0.95);
            border-color: rgb(25, 42, 86);
            color: rgb(255, 255, 255);
            outline: none;
            box-shadow: none;
        }

        /* Write a Review Button - Solid Red Matching Screenshot 1 */
        .btn-red-write-review {
            background: rgb(34, 34, 34);
            color: #ffffff !important;
            border: 1px solid rgb(34, 34, 34);
            border-radius: 6px;
            height: 40px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none !important;
            margin-bottom: 10px;
            transition: background 0.2s;
        }
        .btn-red-write-review:hover {
            background: #a90e0e;
        }

        /* See Phone Number Button - White with Red Border Matching Screenshot 1 */
        .btn-white-see-phone {
            background: #ffffff;
            color: rgb(34, 34, 34);
            border: 1px solid rgb(34, 34, 34);
            border-radius: 6px;
            height: 40px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-white-see-phone:hover {
            background: #fdf2f2;
        }
        .btn-white-see-phone.revealed {
            background: #ffffff !important;
            color: rgb(34, 34, 34) !important;
            border-color: rgb(34, 34, 34) !important;
        }

        /* Badges Column on Far Right Matching Screenshot 1 */
        .member-badges-col {
            text-align: center;
            padding-left: 0;
            padding-right: 0;
        }
        .member-badge-img {
            width: 52px;
            height: 52px;
            object-fit: contain;
            display: inline-block;
            margin-bottom: 10px;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.08));
        }
        .member-status-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            margin-top: 6px;
        }
        .member-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.02em;
            line-height: 1.2;
        }
        .member-badge-premium {
            background: linear-gradient(135deg, #6d28d9, #9333ea);
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(109, 40, 217, 0.25);
        }
        .member-badge-featured {
            background: linear-gradient(135deg, #d97706, #f59e0b);
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(217, 119, 6, 0.25);
        }
        .member-featured-gallery-section {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 18px 20px;
            margin-bottom: 18px;
        }
        .member-featured-gallery-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1f5f9;
        }
        .member-featured-gallery-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }
        .member-gallery-count {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            padding: 4px 10px;
            border-radius: 999px;
        }
        .member-featured-gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 12px;
        }
        .member-featured-gallery-card {
            display: block;
            text-decoration: none !important;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            background: #f8fafc;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .member-featured-gallery-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
        }
        .member-featured-gallery-thumb {
            width: 100%;
            height: 130px;
            overflow: hidden;
            background: #e2e8f0;
        }
        .member-featured-gallery-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .member-featured-gallery-caption {
            padding: 8px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* 3. Make a Connection Bar Matching Screenshot 1 */
        .make-connection-strip {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px 14px;
            margin: 12px 0 16px 0;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            line-height: 1.4;
        }
        .mc-icon {
            font-size: 15px;
            color: #111827;
            display: inline-flex;
            align-items: center;
        }
        .mc-title {
            font-weight: 800;
            color: #111827;
            letter-spacing: 0.3px;
            font-size: 13px;
        }
        .mc-desc {
            color: #374151;
            font-size: 13px;
        }
        .mc-btn {
            background: #111111;
            color: #ffffff !important;
            border: none;
            border-radius: 12px;
            padding: 2px 12px;
            font-weight: 700;
            font-size: 11px;
            line-height: 1.4;
            text-decoration: none !important;
            margin-left: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s ease;
        }
        .mc-btn:hover {
            background: #374151;
            color: #ffffff !important;
        }

        /* Claim Listing Banner (Pixel-Perfect Match to StitchShe Screenshot) */
        .claim-listing-banner {
            background: #ffffff;
            border: 1px solid #d5d9df;
            border-radius: 4px;
            padding: 12px 18px;
            margin: 15px 0 24px 0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }
        .claim-listing-content {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 14px;
            color: #333333;
            width: 100%;
        }
        .claim-icon {
            font-size: 15px;
            color: #222222;
            margin-right: 2px;
        }
        .claim-member-title {
            font-weight: 700;
            color: #222222;
        }
        .claim-callout-text {
            color: #333333;
            font-weight: 400;
        }
        .btn-claim-listing {
            background: #111111;
            color: #ffffff !important;
            font-size: 12px;
            font-weight: 700;
            line-height: 1;
            padding: 7px 15px;
            border-radius: 20px;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-left: 6px;
            transition: background-color 0.2s ease;
            cursor: pointer;
        }
        .btn-claim-listing:hover {
            background: #333333;
            color: #ffffff !important;
            text-decoration: none;
        }
        @media (max-width: 767px) {
            .claim-listing-banner {
                padding: 12px 14px;
            }
            .claim-listing-content {
                gap: 6px;
            }
            .btn-claim-listing {
                margin-left: 0;
                margin-top: 4px;
            }
        }

        /* 4. Horizontal Tab Bar Matching Screenshot 1 */
        .profile-tabs-header-wrapper {
            background: #f5f5f5;
            border: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            border-radius: 4px 4px 0 0;
            padding: 6px 6px 0 6px;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            position: relative;
            z-index: 1;
        }
        .tab-scroll-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 12px;
            padding: 6px 8px;
            cursor: pointer;
            display: none;
        }
        @media (max-width: 768px) {
            .tab-scroll-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
        }
        .profile-nav-tabs {
            border-bottom: none;
            display: flex;
            align-items: flex-end;
            gap: 2px;
            margin: 0 0 -1px 0;
            padding: 0;
            flex-grow: 1;
            overflow-x: auto;
            scrollbar-width: none;
        }
        .profile-nav-tabs::-webkit-scrollbar {
            display: none;
        }
        .profile-nav-tabs > li {
            margin-bottom: 0;
            margin-right: 2px;
            display: inline-block;
        }
        .profile-nav-tabs > li > a {
            background: #f5f5f5;
            border: 1px solid #e2e8f0 !important;
            border-bottom: 1px solid #e2e8f0 !important;
            border-radius: 4px 4px 0 0;
            font-size: 12.5px;
            font-weight: 600;
            color: #555555;
            padding: 7px 16px;
            margin: 0;
            text-decoration: none !important;
            display: block;
            transition: all 0.15s ease-in-out;
            white-space: nowrap;
        }
        .profile-nav-tabs > li > a:hover {
            background: #ffffff;
            color: #111827;
            border-color: #d1d5db !important;
        }
        .profile-nav-tabs > li.active > a,
        .profile-nav-tabs > li.active > a:focus,
        .profile-nav-tabs > li.active > a:hover {
            background: #ffffff !important;
            color: #111827 !important;
            font-weight: 700;
            border: 1px solid #e2e8f0 !important;
            border-bottom: 1px solid #ffffff !important;
            box-shadow: none;
            position: relative;
            margin-bottom: 0;
            z-index: 2;
        }

        /* 5. Tab Pane Content Container */
        .profile-tab-pane-content {
            border: 1px solid #e2e8f0;
            border-top: none;
            background: #ffffff;
            padding: 22px;
            border-radius: 0 0 6px 6px;
            margin-bottom: 30px;
        }
        .profile-tab-pane-content .tab-pane,
        .tab-pane[id^="tab-"] {
            display: none !important;
        }
        .profile-tab-pane-content .tab-pane.active,
        .tab-pane[id^="tab-"].active {
            display: block !important;
        }

        /* 6. Specialties Tab Styles (data_id = 2) */
        .specialties-table {
            border-bottom: 1px solid #f1f5f9;
            padding: 12px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }
        .specialties-table:last-child {
            border-bottom: none;
        }
        .specialty-name {
            font-size: 14px;
            font-weight: 600;
        }
        .specialty-name .btn,
        .specialty-name a {
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
            padding: 0;
            background: transparent;
            border: none;
            box-shadow: none;
            text-align: left;
            text-decoration: none;
            cursor: pointer !important;
            display: inline-block;
        }
        .specialty-name .btn:hover,
        .specialty-name a:hover {
            color: #1b75d0 !important;
            text-decoration: underline !important;
            cursor: pointer !important;
        }
        .sub-specialty-indent {
            padding-left: 28px;
            position: relative;
        }
        .sub-specialty-indent::before {
            content: "—";
            position: absolute;
            left: 10px;
            color: #94a3b8;
            font-weight: 400;
        }
        .specialty-link {
            text-align: right;
        }
        .specialty-link .btn-primary {
            background-color: #1b75d0 !important;
            border-color: #155da5 !important;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 600;
            padding: 6px 16px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.15s ease;
        }
        .specialty-link .btn-primary:hover {
            background-color: #155da5 !important;
        }
        @media (max-width: 767px) {
            .specialties-table {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            .specialty-link {
                text-align: left;
            }
        }

        /* Specialists Load More Button */
        .specialties-load-more-wrapper {
            text-align: center;
            padding: 24px 0 16px 0;
            width: 100%;
            clear: both;
        }
        .btn-load-more-specialties {
            display: inline-block !important;
            background-color: #1b75d0 !important;
            border: 1px solid #155da5 !important;
            color: #ffffff !important;
            font-size: 14px !important;
            font-weight: 600 !important;
            padding: 10px 28px !important;
            border-radius: 4px !important;
            cursor: pointer !important;
            text-align: center !important;
            text-decoration: none !important;
            transition: all 0.15s ease !important;
            box-shadow: 0 2px 4px rgba(27, 117, 208, 0.2) !important;
        }
        .btn-load-more-specialties:hover {
            background-color: #155da5 !important;
            border-color: #0f467e !important;
            color: #ffffff !important;
        }
        .btn-load-more-specialties:active,
        .btn-load-more-specialties:focus {
            background-color: #155da5 !important;
            border-color: #0f467e !important;
            color: #ffffff !important;
            outline: none !important;
        }
        .btn-load-more-specialties:disabled {
            opacity: 0.7 !important;
            cursor: not-allowed !important;
        }
        .specialties-load-more-error {
            color: #dc2626;
            font-size: 13px;
            margin-top: 10px;
        }

        /* Google Map Card with Red Header Matching Screenshot 1 */
        .profile-map-wrapper {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 24px;
        }
        .map-red-header {
            background: rgb(34, 34, 34);
            color: #ffffff;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 700;
        }
        .map-red-header a {
            color: #ffffff !important;
            text-decoration: none !important;
        }
        .map-red-header a:hover {
            text-decoration: underline !important;
        }
        #profile-google-map {
            width: 100%;
            height: 240px;
            background: #e2e8f0;
        }

        /* Quote Block with Large Glyph Matching Screenshot 1 & 2 */
        .profile-quote-card {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            background: #f8fafc;
            border-radius: 6px;
            padding: 20px 24px;
            margin-bottom: 28px;
        }
        .quote-glyph {
            font-size: 56px;
            font-family: Georgia, serif;
            line-height: 0.7;
            color: #cbd5e1;
            user-select: none;
        }
        .quote-body-text {
            margin: 0;
            font-family: Georgia, 'Times New Roman', serif;
            font-style: italic;
            font-size: 17px;
            color: #7f1d1d;
            line-height: 1.5;
        }

        /* Headings */
        .profile-h2-heading {
            font-size: 21px;
            font-weight: 700;
            color: #111827;
            margin: 28px 0 16px 0;
            font-family: 'Open Sans', 'Inter', sans-serif;
        }
        /* Task 28: Dynamic Skills Section */
        .overview-tab-skills {
            margin-top: 15px;
            margin-bottom: 18px;
        }
        .member-skills-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }
        .member-skill-badge {
            display: inline-block;
            background-color: #f4f6f9;
            color: #192a56;
            border: 1px solid #d5dce6;
            border-radius: 20px;
            padding: 5px 14px;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.4;
        }
        @media (max-width: 767px) {
            .member-skills-tags {
                justify-content: center;
            }
        }
        .profile-h3-heading {
            font-size: 18px;
            font-weight: 700;
            color: #111827;
            margin: 28px 0 14px 0;
            font-family: 'Open Sans', 'Inter', sans-serif;
        }

        /* Details Table Matching Screenshot 2, 3, 4 */
        .profile-details-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border: 1px solid #f1f5f9;
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 24px;
        }
        .profile-details-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .profile-details-table tr:nth-child(odd) {
            background-color: #ffffff;
        }
        .profile-details-table td {
            padding: 12px 18px;
            font-size: 13.5px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .profile-details-table tr:last-child td {
            border-bottom: none;
        }
        .table-label-col {
            width: 30%;
            color: rgb(34, 34, 34);
            font-weight: 700;
        }
        .table-label-dark {
            color: #111827 !important;
            font-weight: 700 !important;
        }
        .table-val-col {
            color: #1f2937;
            line-height: 1.5;
        }
        .table-val-red {
            color: rgb(34, 34, 34);
            font-weight: 500;
        }

        /* Additional Service Areas Box Matching Screenshot 3 */
        .service-areas-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 14px 18px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 28px;
        }
        .service-area-pill {
            background: #ffffff;
            color: #334155;
            font-size: 12.5px;
            font-weight: 600;
            padding: 6px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .service-area-pill i {
            color: #64748b;
        }

        /* Social Icons Circle */
        .social-circle-link {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #ffffff !important;
            font-size: 13px;
            margin-right: 6px;
            margin-bottom: 4px;
            text-decoration: none !important;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .social-circle-link:hover {
            opacity: 0.9;
            transform: scale(1.08);
            color: #ffffff !important;
        }
        .social-circle-facebook { background: #1877f2; }
        .social-circle-instagram { background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%); }
        .social-circle-youtube { background: #ff0000; }
        .social-circle-linkedin { background: #0077b5; }
        .social-circle-twitter { background: #000000; }
        .social-circle-whatsapp { background: #25d366; }
        .social-circle-tiktok { background: #000000; }
        .social-circle-snapchat { background: #fffc00; color: #222222 !important; }
        .social-circle-pinterest { background: #cb2027; }
        .social-circle-website { background: #20bf6b; }
        .social-circle-booking { background: #3867d6; }
        .social-circle-blog { background: #fa8231; }
        .social-circle-threads { background: #000000; }
        .social-circle-github { background: #333333; }
        .social-circle-vimeo { background: #1ab7ea; }

        /* 6. Right Sidebar Widgets Matching Screenshot 1, 2, 3, 4 */
        .profile-sidebar-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }
        .sidebar-card-title {
            font-size: 18px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 16px 0;
            padding-bottom: 8px;
            border-bottom: 1px solid #f1f5f9;
        }
        .sidebar-form-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 5px;
            display: block;
        }
        .sidebar-form-label span.req {
            color: rgb(34, 34, 34);
        }
        .sidebar-form-input {
            width: 100%;
            height: 38px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 13px;
            color: #1f2937;
            margin-bottom: 12px;
            box-shadow: none;
            transition: border-color 0.2s;
        }
        .sidebar-form-input:focus {
            border-color: #192a56;
            outline: none;
        }
        .sidebar-mini-map-box {
            width: 100%;
            height: 140px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 12px;
            background: #f1f5f9;
            position: relative;
        }
        .sidebar-form-textarea {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            padding: 8px 12px;
            font-size: 13px;
            color: #1f2937;
            margin-bottom: 10px;
            resize: vertical;
        }
        .sidebar-form-textarea:focus {
            border-color: #192a56;
            outline: none;
        }
        .sidebar-consent-text {
            font-size: 11px;
            color: #6b7280;
            line-height: 1.45;
            margin-bottom: 16px;
            display: flex;
            align-items: flex-start;
            gap: 6px;
        }
        .sidebar-consent-text input[type="checkbox"] {
            margin-top: 2px;
        }
        .btn-sidebar-submit-msg {
            background: #192a56;
            color: #ffffff !important;
            border: none;
            border-radius: 4px;
            height: 42px;
            width: 100%;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-sidebar-submit-msg:hover {
            background: #101c38;
        }

        /* Share Widget */
        .share-buttons-row {
            display: flex;
            gap: 6px;
        }
        .share-btn {
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            color: #ffffff !important;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none !important;
            padding: 0 10px;
            gap: 5px;
        }
        .share-facebook { background: #1877f2; }
        .share-linkedin { background: #0a66c2; }
        .share-twitter { background: #000000; width: 34px; }
        .share-link { background: rgb(34, 34, 34); width: 34px; }

        /* Related Searches Widget */
        .related-searches-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .related-searches-list li {
            margin-bottom: 8px;
        }
        .related-searches-list li a {
            color: #2563eb;
            font-size: 12.5px;
            text-decoration: none;
        }
        .related-searches-list li a:hover {
            text-decoration: underline;
        }

        /* 7. Floating Chat Widget Matching Screenshot 1, 2, 3, 4 */
        .floating-chat-bubble-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .floating-chat-pill {
            background: #ffffff;
            color: #1e293b;
            font-size: 13px;
            font-weight: 600;
            padding: 7px 16px;
            border-radius: 20px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.12);
            border: 1px solid #e2e8f0;
        }
        .floating-chat-icon-btn {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #2563eb;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 4px 14px rgba(37,99,235,0.4);
            cursor: pointer;
            position: relative;
        }
        .floating-chat-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #dc2626;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }

        /* Post Card Style for Articles, Jobs, etc. */
        .post-feed-card {
            border-bottom: 1px solid #eaeaea;
            padding: 16px 0;
        }
        .post-feed-card:last-child {
            border-bottom: none;
        }
        .post-feed-title {
            font-size: 18px;
            font-weight: 700;
            color: #192a56;
            text-decoration: none;
            display: block;
            margin-bottom: 6px;
        }
        .post-feed-title:hover {
            color: rgb(34, 34, 34);
            text-decoration: underline;
        }
        .post-feed-meta {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 10px;
        }
        .post-feed-body {
            font-size: 14px;
            color: #334155;
            line-height: 1.6;
        }

        /* 1. Website Header & Main Navigation Matching StitchShe Reference Screenshot */
        .site-header-top {
            background-color: #ffffff;
            border-bottom: 1px solid #e9ecef;
            width: 100%;
        }
        .site-header-container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 10px 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .site-header-logo {
            display: flex;
            align-items: center;
        }
        .site-logo-img {
            max-height: 42px;
            height: auto;
            display: block;
            object-fit: contain;
        }
        .site-header-user-area {
            position: relative;
        }
        .site-header-user-pill {
            background: #f8f9fa;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 4px 14px 4px 6px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            font-family: inherit;
            outline: none;
        }
        .site-header-user-pill:hover,
        .site-header-user-pill.active {
            background: #edf2f7;
            border-color: #cbd5e1;
        }
        .site-header-user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #dee2e6;
        }
        .site-header-user-name {
            font-size: 13px;
            font-weight: 600;
            color: #495057;
        }
        .site-header-user-caret {
            font-size: 11px;
            color: #6c757d;
            transition: transform 0.2s ease;
        }
        .site-header-user-pill.active .site-header-user-caret {
            transform: rotate(180deg);
        }
        .site-header-dropdown-menu {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            width: 220px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12);
            padding: 16px 14px 10px 14px;
            z-index: 1000;
            display: none;
            animation: bdDropdownFade 0.18s ease-out;
        }
        .site-header-dropdown-menu.active {
            display: block;
        }
        @keyframes bdDropdownFade {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .site-header-dropdown-menu::before {
            content: '';
            position: absolute;
            top: -7px;
            right: 38px;
            width: 12px;
            height: 12px;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            border-left: 1px solid #e2e8f0;
            transform: rotate(45deg);
        }
        .dropdown-avatar-wrap {
            width: 86px;
            height: 86px;
            margin: 2px auto 10px auto;
            border-radius: 50%;
            overflow: hidden;
            border: 2px solid #f1f3f5;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            background: #e9ecef;
        }
        .dropdown-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .dropdown-name-wrap {
            text-align: center;
            margin-bottom: 12px;
        }
        .dropdown-name-badge {
            background: #fbeaf0;
            color: #842029;
            font-size: 12px;
            font-weight: 600;
            padding: 3px 14px;
            border-radius: 12px;
            display: inline-block;
            line-height: 1.4;
        }
        .dropdown-info-block {
            text-align: left;
            margin-bottom: 12px;
            padding: 0 4px;
        }
        .dropdown-info-row {
            font-size: 11.5px;
            line-height: 1.5;
            color: #555555;
            margin-bottom: 2px;
        }
        .dropdown-info-row .info-label {
            color: #666666;
            font-weight: 500;
        }
        .dropdown-info-row .info-val {
            color: #222222;
            font-weight: 700;
        }
        .dropdown-actions-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            margin-bottom: 10px;
        }
        .dropdown-btn-action {
            background: #192a56;
            color: #ffffff !important;
            font-size: 11.5px;
            font-weight: 600;
            padding: 7px 4px;
            border-radius: 4px;
            text-align: center;
            text-decoration: none;
            display: block;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .dropdown-btn-action:hover {
            background: #121e3f;
        }
        .dropdown-logout-wrap {
            text-align: right;
            padding: 2px 4px 2px 0;
        }
        .dropdown-logout-link {
            color: #6c757d;
            font-size: 11.5px;
            font-weight: 500;
            text-decoration: none;
            transition: color 0.15s ease;
        }
        .dropdown-logout-link:hover {
            color: #c0392b;
            text-decoration: underline;
        }
        .site-header-guest-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-guest-login {
            color: #192a56 !important;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            padding: 6px 12px;
        }
        .btn-guest-login:hover {
            text-decoration: underline;
        }
        .btn-guest-join {
            background: rgb(34, 34, 34);
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 4px;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .btn-guest-join:hover {
            background: #a90e0e;
        }

        /* 2. Dark Navy Main Navigation Bar */
        .site-main-navbar {
            background: #192a56;
            width: 100%;
        }
        .site-main-nav-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
        }
        .site-nav-link {
            color: #ffffff !important;
            font-size: 13.5px;
            font-weight: 600;
            padding: 14px 22px;
            text-decoration: none !important;
            display: inline-block;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .site-nav-link:hover, .site-nav-link.active {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff !important;
        }

        @media (max-width: 992px) {
            .site-header-container {
                padding: 10px 16px;
            }
            .site-main-nav-inner {
                display: flex !important;
                flex-wrap: nowrap !important;
                overflow-x: auto !important;
                overflow-y: hidden !important;
                -webkit-overflow-scrolling: touch !important;
                scrollbar-width: none !important;
                padding: 0 8px !important;
                justify-content: flex-start !important;
            }
            .site-main-nav-inner::-webkit-scrollbar {
                display: none !important;
            }
            .site-nav-link {
                flex-shrink: 0 !important;
                padding: 11px 16px !important;
                font-size: 13px !important;
            }
        }
    </style>
</head>
<body>

    <?php if (empty($hideWebsiteHeader)): ?>
    <!-- ========================================== -->
    <!-- 0. TOP WEBSITE HEADER (Logo & Member Pill) -->
    <!-- ========================================== -->
    <header class="site-header-top">
        <div class="site-header-container">
            <div class="site-header-logo">
                <a href="home.php">
                    <img src="<?= htmlspecialchars($logoPath) ?>" alt="StitchShe" class="site-logo-img">
                </a>
            </div>
            <div class="site-header-user-area" id="header_user_area">
                <?php if (!empty($isMemberLoggedIn) && $viewerUserId > 0): ?>
                <button type="button" class="site-header-user-pill" id="header_user_dropdown_btn" aria-expanded="false" aria-haspopup="true">
                    <img src="<?= htmlspecialchars($viewerAvatar) ?>" alt="<?= htmlspecialchars($viewerFirstName) ?>" class="site-header-user-avatar">
                    <span class="site-header-user-name">Welcome, <?= htmlspecialchars($viewerFirstName) ?></span>
                    <i class="fa fa-caret-down site-header-user-caret"></i>
                </button>

                <!-- User Profile Dropdown Menu Popover -->
                <div class="site-header-dropdown-menu" id="header_dropdown_menu">
                    <div class="dropdown-avatar-wrap">
                        <img src="<?= htmlspecialchars($viewerAvatar) ?>" alt="<?= htmlspecialchars($viewerFirstName) ?>" class="dropdown-avatar-img">
                    </div>
                    <div class="dropdown-name-wrap">
                        <span class="dropdown-name-badge"><?= htmlspecialchars($viewerFullName) ?></span>
                    </div>
                    <div class="dropdown-info-block">
                        <div class="dropdown-info-row">
                            <span class="info-label">Status:</span>
                            <span class="info-val">Active</span>
                        </div>
                        <div class="dropdown-info-row">
                            <span class="info-label">Plan:</span>
                            <span class="info-val"><?= htmlspecialchars($viewerPlanName) ?></span>
                        </div>
                    </div>
                    <div class="dropdown-actions-row">
                        <?php
                        $viewerListingUrl = '';
                        if ($viewerUserId > 0) {
                            if (empty($viewerPublicUrl) && !empty($pdo)) {
                                try {
                                    $stVp = $pdo->prepare("SELECT filename FROM users_data WHERE user_id = ? LIMIT 1");
                                    $stVp->execute([$viewerUserId]);
                                    $viewerPublicUrl = ltrim((string)$stVp->fetchColumn(), '/');
                                } catch (\Throwable $e) {}
                            }
                            $viewerListingUrl = !empty($viewerPublicUrl)
                                ? (rtrim($siteBase, '/') . '/' . ltrim($viewerPublicUrl, '/'))
                                : (rtrim($siteBase, '/') . '/profile_view.php?user_id=' . $viewerUserId);
                        }
                        if ($viewerListingUrl): ?>
                        <a href="<?= htmlspecialchars($viewerListingUrl) ?>" class="dropdown-btn-action">View Listing</a>
                        <?php endif; ?>
                        <a href="account/home.php" class="dropdown-btn-action">Dashboard</a>
                    </div>
                    <div class="dropdown-logout-wrap">
                        <a href="login.php?logout=1" class="dropdown-logout-link">Logout</a>
                    </div>
                </div>
                <?php else: ?>
                <div class="site-header-guest-actions">
                    <a href="login.php" class="btn-guest-login"><i class="fa fa-sign-in"></i> Member Login</a>
                    <a href="checkout" class="btn-guest-join">Join Today</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Navigation Bar -->
    <nav class="site-main-navbar" aria-label="Main Navigation">
        <div class="site-main-nav-inner">
            <a href="home.php" class="site-nav-link">Home</a>
            <a href="categories.php" class="site-nav-link">Categories</a>
            <a href="search_results.php" class="site-nav-link">Search Directory</a>
            <a href="home.php#blog" class="site-nav-link">Website Blog</a>
            <a href="contact-us.php" class="site-nav-link">About Us</a>
            <a href="home.php#galleries" class="site-nav-link">Media Galleries</a>
            <a href="home.php#articles" class="site-nav-link">Articles</a>
            <a href="home.php#job" class="site-nav-link">Job</a>
        </div>
    </nav>
    <?php endif; ?>

    <?php if (!empty($isProfileRestricted)): ?>
    <!-- Members-Only Access Restriction Screen Matching Exact Reference Screenshot -->
    <div class="members-only-restriction-wrapper">
        <div class="members-only-restriction-card">
            <h1 class="restriction-title">This Content Is For Members Only</h1>
            <p class="restriction-subtitle">
                For access, <a href="login.php" class="link-login">Click to Login <i class="fa fa-sign-in"></i></a> or <a href="login.php" class="link-join">Become a Member</a>
            </p>
            <div class="restriction-btn-wrap">
                <button type="button" class="btn-back-previous" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='home.php'; }">Back to Previous Page</button>
            </div>
        </div>
    </div>

    <!-- Bottom Newsletter Bar Matching Reference Screenshot -->
    <div class="bottom-newsletter-strip">
        Join Our Newsletter &nbsp;&nbsp;&nbsp;&nbsp;|&nbsp;&nbsp;&nbsp;&nbsp; Click to Subscribe &nbsp;<i class="fa-solid fa-circle-chevron-right"></i>
    </div>

    <?php if (empty($hideWebsiteFooter) && file_exists(__DIR__ . '/footer.php')): ?>
        <?php include __DIR__ . '/footer.php'; ?>
    <?php endif; ?>

    <!-- Floating Chat Widget -->
    <div class="floating-chat-bubble-container">
        <div class="floating-chat-pill">Chat with us 👋</div>
        <div class="floating-chat-icon-btn">
            <i class="bi bi-chat-fill"></i>
            <span class="floating-chat-badge">1</span>
        </div>
    </div>
    </body>
    </html>
    <?php exit; ?>
    <?php endif; ?>

    <!-- Main Container Matching Exact User Screenshot -->
    <div class="container">

        <?php if (!empty($isProfileHiddenByPlan) || !$member): ?>
        <div class="alert alert-warning" style="margin-top:30px; padding:24px; border-radius:8px;">
            <h3 style="margin-top:0;"><i class="fa fa-info-circle"></i> <?= !$member ? 'Member Profile Not Found' : 'Profile Not Public' ?></h3>
            <p style="margin-bottom:14px;"><?= !$member ? 'The requested member profile could not be found.' : 'This member profile is not currently public under its membership visibility settings.' ?></p>
            <a href="search_results.php" class="btn btn-primary">Browse Member Directory</a>
        </div>
        <?php else: ?>

        <!-- 1. Top Breadcrumbs Matching Screenshot 1 -->
        <?php if (!empty($showBreadcrumbs)): ?>
        <div class="profile-breadcrumbs-container">
            <a href="home.php">Home</a> /
            <?php if ($showMemberAddress && $memberCountry): ?><a href="search_results.php?location_value=<?= urlencode($memberCountry) ?>"><?= htmlspecialchars($memberCountry) ?></a> /<?php endif; ?>
            <?php if ($showMemberAddress && $memberState): ?><a href="search_results.php?location_value=<?= urlencode($memberState) ?>"><?= htmlspecialchars($memberState) ?></a> /<?php endif; ?>
            <?php if ($showMemberAddress && $memberCity): ?><a href="search_results.php?location_value=<?= urlencode($memberCity) ?>"><?= htmlspecialchars($memberCity) ?></a> /<?php endif; ?>
            <?php if ($memberCategory): ?><a href="search_results.php?q=<?= urlencode($memberCategory) ?>"><?= htmlspecialchars($memberCategory) ?></a> /<?php endif; ?>
            <span class="active-crumb"><?= htmlspecialchars($memberName) ?></span>
        </div>
        <?php endif; ?>

        <?php
        $connectionStripHtml = '';
        if ($canReceiveMessages && !in_array($bannerPosition, ['hide', 'none', '0'], true) && empty($isClaimPlan)) {
            ob_start(); ?>
            <div class="make-connection-strip">
                <span class="mc-icon"><i class="fa fa-comment-o"></i></span>
                <span class="mc-title">MAKE A CONNECTION</span>
                <span class="mc-desc"><?= htmlspecialchars($memberName) ?> is accepting messages<?= $isProtectedAccess ? ' (Members Only)' : '' ?>:</span>
                <?php if ($isProtectedAccess): ?>
                <a href="login.php" class="mc-btn"><i class="fa fa-lock"></i> Login to Connect</a>
                <?php else: ?>
                <a href="#contact-sidebar-widget" onclick="$('html, body').animate({scrollTop: $('#contact-sidebar-widget').offset().top - 80}, 400);" class="mc-btn">Send Message</a>
                <?php endif; ?>
            </div>
            <?php
            $connectionStripHtml = ob_get_clean();
        }

        $claimBannerHtml = '';
        if (!empty($isClaimEligible) && !in_array($bannerPosition, ['hide', 'none', '0'], true)) {
            $claimJoinPage = trim((string)$subVal('claim_link_join_page', ''));
            if (!empty($claimJoinPage)) {
                $claimListingUrl = (strpos($claimJoinPage, 'http://') === 0 || strpos($claimJoinPage, 'https://') === 0)
                    ? $claimJoinPage
                    : rtrim($siteBase, '/') . '/' . ltrim($claimJoinPage, '/');
            } else {
                $claimListingUrl = $siteBase . '/checkout.php?subscription_id=' . (int)$memberSubId . '&claim=' . (int)$memberId;
            }
            ob_start(); ?>
            <div class="claim-listing-banner">
                <div class="claim-listing-content">
                    <i class="fa fa-pencil-square-o claim-icon" aria-hidden="true"></i>
                    <span class="claim-text-wrap">
                        <strong class="claim-member-title">Are you <?= htmlspecialchars($claimMemberName) ?> ?</strong>
                        <span class="claim-callout-text">Claim this listing now.</span>
                    </span>
                    <a href="<?= htmlspecialchars($claimListingUrl) ?>" class="btn-claim-listing">Claim Listing</a>
                </div>
            </div>
            <?php
            $claimBannerHtml = ob_get_clean();
        }

        // Render Above Profile Photo
        if (in_array($bannerPosition, ['above_profile_photo', 'top', 'above'], true)) {
            if (!empty($connectionStripHtml)) {
                echo $connectionStripHtml;
            }
            if (!empty($claimBannerHtml)) {
                echo $claimBannerHtml;
            }
        }
        ?>

        <!-- 2. Hero Section Matching Screenshot 1 Exactly -->
        <div class="row member-profile-header">
            
            <!-- Left Circular Avatar Photo -->
            <div class="col-xs-12 col-sm-2 profile-image">
                <img src="<?= htmlspecialchars($memberImage) ?>" alt="<?= htmlspecialchars($memberName) ?>" class="member-avatar-img">
            </div>

            <!-- Center Info (Col-sm-9) -->
            <div class="col-xs-12 col-sm-9 the-header-member-main-info">
                
                <!-- Row 1: Name and Heart SAVE button -->
                <div class="row">
                    <div class="col-xs-8 col-sm-8 header-member-name">
                        <h1><?= htmlspecialchars($memberName) ?></h1>
                        <?php if ($isPaidPlanMember || $isFeaturedMember): ?>
                        <div class="member-status-badges" aria-label="Member status badges">
                            <?php if ($isPaidPlanMember): ?>
                            <span class="member-status-badge member-badge-premium" title="Premium Paid Membership">
                                <i class="fa fa-diamond" aria-hidden="true"></i> Premium
                            </span>
                            <?php endif; ?>
                            <?php if ($isFeaturedMember): ?>
                            <span class="member-status-badge member-badge-featured" title="Featured Member">
                                <i class="fa fa-star" aria-hidden="true"></i> Featured
                            </span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-xs-4 col-sm-4 header-favorite-button">
                        <button type="button" class="favorite-save-btn" onclick="$(this).find('i').toggleClass('text-danger');">
                            <i class="fa fa-heart"></i> SAVE
                        </button>
                    </div>
                </div>

                <!-- Row 2: Two Sub-columns (Details + Action Buttons) -->
                <div class="row">
                    
                    <!-- Left Sub-column: Category, Position, Location, Send Message -->
                    <div class="col-xs-12 col-sm-6" style="padding-top: 4px;">
                        <span class="profile-header-top-category"><?= htmlspecialchars($memberCategory) ?></span>
                        <span class="profile-header-company"><?= $memberPosition ? htmlspecialchars($memberPosition) . ($memberCompany ? ' at ' . htmlspecialchars($memberCompany) : '') : htmlspecialchars($memberCompany) ?></span>
                        <span class="profile-header-location">
                            <i class="fa fa-map-marker"></i> <?= htmlspecialchars($locationLine) ?>
                        </span>
                        
                        <?php if ($canReceiveMessages): ?>
                        <?php if ($isProtectedAccess): ?>
                        <a href="login.php" class="btn-navy-send-message">
                            <i class="fa fa-lock"></i> Send Message (Members Only)
                        </a>
                        <?php else: ?>
                        <a href="#contact-sidebar-widget" onclick="$('html, body').animate({scrollTop: $('#contact-sidebar-widget').offset().top - 80}, 400);" class="btn-navy-send-message">
                            <i class="fa fa-comments"></i> Send Message
                        </a>
                        <button type="button" class="btn btn-primary btn-block btn-lg btn-quote-this-business" data-toggle="modal" data-target="#quoteThisBusinessModal">
                            Quote This Business
                        </button>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Right Sub-column: Write a Review, See Phone Number -->
                    <div class="col-xs-12 col-sm-6" style="padding-top: 4px;">
                        <?php 
                        $memberSlug = ltrim((string)($member['filename'] ?? ($dbRow['filename'] ?? $cleanParam ?? '')), '/');
                        $memberWriteReviewUrl = (function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413') . '/' . $memberSlug . '/writeareview';
                        ?>
                        <?php if ($showReviewsBtn): ?>
                        <a href="<?= htmlspecialchars($memberWriteReviewUrl) ?>" class="btn-red-write-review">
                            <i class="fa fa-pencil-alt"></i> Write a Review
                        </a>
                        <?php endif; ?>
                        <?php if ($showPhoneNumber && !empty($memberPhone)): ?>
                        <?php if ($isProtectedAccess): ?>
                        <a href="login.php" class="btn-white-see-phone" style="display:inline-flex; align-items:center; justify-content:center; text-decoration:none;">
                            <i class="fa fa-lock"></i> See Phone (Members Only)
                        </a>
                        <?php elseif ($useClickToCall): ?>
                        <button type="button" class="btn-white-see-phone" onclick="revealPhone(this)" data-phone="<?= htmlspecialchars($memberPhone) ?>">
                            <i class="fa fa-phone"></i> See Phone Number
                        </button>
                        <?php else: ?>
                        <a href="tel:<?= htmlspecialchars(preg_replace('/[^+\d]/', '', $memberPhone)) ?>" class="btn-white-see-phone" style="display:inline-flex; align-items:center; justify-content:center; text-decoration:none;">
                            <i class="fa fa-phone"></i> <?= htmlspecialchars($memberPhone) ?>
                        </a>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>

                </div>

            </div>

            <!-- Far Right Badges Column (Col-sm-1) Driven Dynamically by Membership Plan & Verified Status -->
            <?php if (!empty($planProfileBadgeSrc) || !empty($isVerifiedMember)): ?>
            <div class="hidden-xs col-sm-1 member-badges-col">
                <?php if (!empty($planProfileBadgeSrc)): ?>
                <img src="<?= htmlspecialchars($planProfileBadgeSrc) ?>" alt="<?= htmlspecialchars($subVal('subscription_name', 'Member Badge')) ?>" class="member-badge-img" title="<?= htmlspecialchars($subVal('subscription_name', 'Membership Plan Badge')) ?>">
                <?php endif; ?>
                <?php if (!empty($isVerifiedMember)):
                    $verifiedBadgeSrc = file_exists(__DIR__ . '/images/verified_icon.png')
                        ? 'images/verified_icon.png'
                        : 'https://stitchshe.directoryup.com/images/hired.png';
                ?>
                <img src="<?= htmlspecialchars($verifiedBadgeSrc) ?>" alt="Verified Member" class="member-badge-img member-verified-badge-img" title="Verified Member">
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>

        <!-- 3. Make a Connection / Claim Listing Banner (Below Profile Photo) -->
        <?php
        if (!in_array($bannerPosition, ['above_profile_photo', 'top', 'above', 'hide', 'none', '0'], true)) {
            if (!empty($connectionStripHtml)) {
                echo $connectionStripHtml;
            }
            if (!empty($claimBannerHtml)) {
                echo $claimBannerHtml;
            }
        }
        ?>

        <!-- 4. Main Two Column Layout: Left Content (col-md-8) + Right Sidebar (col-md-4) -->
        <div class="row">
            
            <!-- Left Main Content Column -->
            <div class="col-md-8 col-sm-12">

                <?php
                // Dynamic Profile Page Tab Ordering
                $overviewOrderNum = 1;
                if (isset($postTypeSettings['profile_display_order'])) {
                    if (preg_match('/^-?\d+/', trim((string)$postTypeSettings['profile_display_order']), $mOrder)) {
                        $overviewOrderNum = (int)$mOrder[0];
                    }
                }
                $isOverviewTabHidden = ($overviewOrderNum === -1 || trim((string)($postTypeSettings['profile_display_order'] ?? '')) === 'Hide on profile Pages');

                // Default display orders for feature post types matching Brilliant Directories standard
                $categoryOrders = [
                    2  => 2,  // Member Specialties default 2
                    14 => 4,  // Articles (Website Blog Article) default 4
                    7  => 7,  // Coupons default 7
                    9  => 9,  // Jobs default 9
                    10 => 10, // Photo Albums default 10
                ];

                // Fetch Member Specialties Post Type (data_id = 2) settings & sync from Brilliant Directories
                $specialtiesPostType = null;
                if (!empty(BD_API_KEY)) {
                    try {
                        $apiSpec = fetchBdApiPostType(2);
                        if (!empty($apiSpec)) {
                            $specialtiesPostType = $apiSpec;
                        }
                    } catch (\Throwable $e) {}
                }
                if (!$specialtiesPostType && $pdo) {
                    try {
                        $stmtSpec = $pdo->query("SELECT * FROM `data_categories` WHERE `data_id` = 2 OR `data_name` LIKE '%Specialties%' LIMIT 1");
                        $specialtiesPostType = $stmtSpec ? $stmtSpec->fetch(PDO::FETCH_ASSOC) : null;
                    } catch (\Throwable $e) {}
                }

                $specialtiesTabRaw = $specialtiesPostType['profile_tab'] ?? '%%Service%%';
                $specialtiesTabName = ($specialtiesTabRaw === '%%Service%%' || empty($specialtiesTabRaw)) ? 'Specialties' : str_replace('%%Service%%', 'Specialties', $specialtiesTabRaw);
                $specialtiesOrderNum = 2;
                if (isset($specialtiesPostType['profile_display_order'])) {
                    if (preg_match('/^-?\d+/', trim((string)$specialtiesPostType['profile_display_order']), $mSpecOrder)) {
                        $specialtiesOrderNum = (int)$mSpecOrder[0];
                    }
                }
                $isSpecialtiesTabHidden = ($specialtiesOrderNum === -1 || trim((string)($specialtiesPostType['profile_display_order'] ?? '')) === 'Hide on profile Pages' || !empty($hideSpecialtiesPlan) || !$planTabAllowed(2));

                $specialtiesHeaderCode = (string)($specialtiesPostType['profile_header'] ?? '');
                $specialtiesLoopCode   = (string)($specialtiesPostType['profile_results_layout'] ?? '');
                $specialtiesFooterCode = (string)($specialtiesPostType['profile_footer'] ?? '');

                // Fetch member's specialties from rel_services and list_services
                $memberSpecialties = [];
                if ($member && !empty($member['id']) && $pdo) {
                    try {
                        $stmtMemSpec = $pdo->prepare("
                            SELECT r.service_id, s.name, s.filename, s.master_id, s.profession_id, p.filename AS prof_filename, p.name AS prof_name
                            FROM `rel_services` r 
                            JOIN `list_services` s ON r.service_id = s.service_id
                            LEFT JOIN `list_professions` p ON p.profession_id = s.profession_id
                            WHERE r.user_id = :uid
                            ORDER BY s.sort_order ASC, s.master_id ASC, s.name ASC
                        ");
                        $stmtMemSpec->execute([':uid' => $member['id']]);
                        $memberSpecialties = $stmtMemSpec->fetchAll(PDO::FETCH_ASSOC);
                    } catch (\Throwable $e) {}
                }

                $allPostCategories = [];
                if ($pdo) {
                    try {
                        $stmtCats = $pdo->query("SELECT data_id, data_name, data_filename, profile_tab, profile_display_order, profile_per_page, profile_header, profile_results_layout, profile_footer, always_on FROM data_categories WHERE data_id NOT IN (1, 3, 4)");
                        while ($cRow = $stmtCats->fetch(PDO::FETCH_ASSOC)) {
                            $catId = (int)$cRow['data_id'];
                            if (empty($cRow['profile_results_layout']) && function_exists('getSavedSettings')) {
                                $catSaved = getSavedSettings($catId);
                                if (!empty($catSaved['profile_results_layout'])) {
                                    $cRow['profile_results_layout'] = (string)$catSaved['profile_results_layout'];
                                } elseif (!empty($catSaved['profile_loop_code'])) {
                                    $cRow['profile_results_layout'] = (string)$catSaved['profile_loop_code'];
                                }
                            }
                            $allPostCategories[$catId] = $cRow;
                        }
                    } catch (\Throwable $e) {}
                }

                $isTabRestrictedForGuest = static function(int $ptId) use ($allPostCategories, $isLoggedIn, $isAdminViewer, $isOwnProfile): bool {
                    if ($ptId <= 1 || $isLoggedIn || !empty($isAdminViewer) || !empty($isOwnProfile)) {
                        return false;
                    }
                    if (function_exists('bd_is_post_type_search_protected')) {
                        return bd_is_post_type_search_protected($ptId);
                    }
                    $cat = $allPostCategories[$ptId] ?? null;
                    $ao = '1';
                    if ($cat && isset($cat['always_on']) && $cat['always_on'] !== '') {
                        $ao = (string)$cat['always_on'];
                    } else {
                        $ptSettings = function_exists('getSavedSettings') ? getSavedSettings($ptId) : [];
                        $ao = (string)($ptSettings['always_on'] ?? '1');
                    }
                    return in_array($ao, ['0', '11', '12'], true) || ((string)($ptSettings['protect_search_results'] ?? '0') === '1');
                };

                $renderTabMembersOnlyCard = static function() use ($siteBase): string {
                    if (function_exists('bd_render_members_only_screen')) {
                        return '<div class="members-only-profile-restriction">' . bd_render_members_only_screen($siteBase, false) . '</div>';
                    }
                    return '
                    <div class="members-only-profile-restriction">
                        <div class="members-only-restriction-card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05); max-width:820px; margin:25px auto 35px auto; padding:45px 30px; text-align:center;">
                            <h2 class="restriction-title" style="font-size:28px; font-weight:400; color:#222222; margin:0 0 14px 0; line-height:1.3;">This Content Is For Members Only</h2>
                            <p class="restriction-subtitle" style="font-size:18px; color:#4b5563; margin:0; line-height:1.4;">
                                For access, <a href="' . htmlspecialchars($siteBase) . '/login.php" class="link-login" style="color:#c0392b; font-weight:700; text-decoration:none;">Click to Login <span style="font-size:16px; margin-left:2px;">&#10145;</span></a> or <a href="' . htmlspecialchars($siteBase) . '/checkout/2" class="link-join" style="color:#1e395b; font-weight:700; text-decoration:none;">Become a Member</a>
                            </p>
                        </div>
                    </div>';
                };

                $parseTabOrder = static function (?array $cat, int $defaultOrder): int {
                    if (!$cat || !isset($cat['profile_display_order'])) {
                        return $defaultOrder;
                    }
                    $raw = trim((string)$cat['profile_display_order']);
                    if ($raw === '-1' || strtolower($raw) === 'hide on profile pages') {
                        return -1;
                    }
                    if (preg_match('/^-?\d+/', $raw, $m)) {
                        return (int)$m[0];
                    }
                    return $defaultOrder;
                };

                $getTabTitle = static function (?array $cat, string $defaultTitle, int $count): string {
                    $title = (!empty($cat['profile_tab']) && $cat['profile_tab'] !== 'Overview') ? $cat['profile_tab'] : $defaultTitle;
                    return $title . ' (' . $count . ')';
                };

                $specialtiesCat   = $allPostCategories[2] ?? null;
                $specialtiesOrder = $parseTabOrder($specialtiesCat, $specialtiesOrderNum);
                $isSpecialtiesTabHidden = ($isSpecialtiesTabHidden || $specialtiesOrder === -1 || count($memberSpecialties) === 0);

                $artCat           = $allPostCategories[15] ?? $allPostCategories[14] ?? null;
                $articlesOrder    = $parseTabOrder($artCat, 4);
                $articlesTabEnabled = ($articlesOrder !== -1) && ($planTabAllowed(15) || $planTabAllowed(14) || count($postsArticles) > 0);

                $cpnCat           = $allPostCategories[7] ?? null;
                $couponsOrder     = $parseTabOrder($cpnCat, 7);
                $couponsTabEnabled = ($couponsOrder !== -1) && ($planTabAllowed(7) || count($postsCoupons) > 0);

                $jobCat           = $allPostCategories[9] ?? null;
                $jobsOrder        = $parseTabOrder($jobCat, 9);
                $jobsTabEnabled   = ($jobsOrder !== -1) && ($planTabAllowed(9) || count($postsJobs) > 0);

                $photoCat         = $allPostCategories[10] ?? null;
                $photoAlbumsOrder = $parseTabOrder($photoCat, 10);
                $photoAlbumsTabEnabled = ($photoAlbumsOrder !== -1) && ($planTabAllowed(10) || count($postsPhotos) > 0);

                $discCat          = $allPostCategories[71] ?? null;
                $discussionsOrder = $parseTabOrder($discCat, 14);
                $discussionsTabEnabled = ($discussionsOrder !== -1) && ($planTabAllowed(71) || count($postsDiscussions) > 0);

                $evtCat           = $allPostCategories[8] ?? null;
                $eventsOrder      = $parseTabOrder($evtCat, 8);
                $eventsTabEnabled = ($eventsOrder !== -1) && ($planTabAllowed(8) || count($postsEvents) > 0);

                $propCat          = $allPostCategories[12] ?? null;
                if (!$propCat && $pdo) {
                    try {
                        $stmtProp = $pdo->query("SELECT * FROM data_categories WHERE data_id = 12 LIMIT 1");
                        $propCat = $stmtProp ? $stmtProp->fetch(PDO::FETCH_ASSOC) : null;
                    } catch (\Throwable $e) {}
                }
                if ($propCat && function_exists('getSavedSettings')) {
                    $propSaved = getSavedSettings(12);
                    if (!empty($propSaved)) {
                        if (empty($propCat['profile_header'])) {
                            $propCat['profile_header'] = (string)($propSaved['profile_header_code'] ?? $propSaved['profile_header'] ?? '');
                        }
                        if (empty($propCat['profile_results_layout'])) {
                            $propCat['profile_results_layout'] = (string)($propSaved['profile_results_layout'] ?? $propSaved['profile_loop_code'] ?? '');
                        }
                        if (empty($propCat['profile_footer'])) {
                            $propCat['profile_footer'] = (string)($propSaved['profile_footer_code'] ?? $propSaved['profile_footer'] ?? '');
                        }
                    }
                }
                $propertiesOrder  = $parseTabOrder($propCat, 12);
                $propertiesTabEnabled = ($propertiesOrder !== -1) && ($planTabAllowed(12) || count($postsProperties) > 0);

                $clsCat           = $allPostCategories[6] ?? null;
                $classifiedsOrder = $parseTabOrder($clsCat, 6);
                $classifiedsTabEnabled = ($classifiedsOrder !== -1) && ($planTabAllowed(6) || count($postsClassifieds) > 0);

                $vidCat           = $allPostCategories[13] ?? null;
                $videosOrder      = $parseTabOrder($vidCat, 13);
                $videosTabEnabled = ($videosOrder !== -1) && ($planTabAllowed(13) || count($postsVideos) > 0);

                $prodCat          = $allPostCategories[11] ?? null;
                $productsOrder    = $parseTabOrder($prodCat, 11);
                $productsTabEnabled = ($productsOrder !== -1) && ($planTabAllowed(11) || count($postsProducts) > 0);

                $audCat           = $allPostCategories[5] ?? null;
                $audioOrder       = $parseTabOrder($audCat, 5);
                $audioTabEnabled  = ($audioOrder !== -1) && ($planTabAllowed(5) || count($postsAudio) > 0);

                $digCat           = $allPostCategories[73] ?? null;
                $digitalOrder     = $parseTabOrder($digCat, 10);
                $digitalTabEnabled = ($digitalOrder !== -1) && ($planTabAllowed(73) || count($postsDigital) > 0);

                // Build the array of tabs to display
                $profileTabsList = [];

                // 1. Overview Tab
                if (!$isOverviewTabHidden) {
                    $profileTabsList[] = [
                        'id'    => 'tab-overview',
                        'title' => $overviewTabName,
                        'order' => $overviewOrderNum
                    ];
                }

                // 2. Specialties Tab (data_id = 2)
                if (!$isSpecialtiesTabHidden) {
                    $profileTabsList[] = [
                        'id'    => 'tab-specialties',
                        'title' => $getTabTitle($specialtiesCat, 'Specialties', count($memberSpecialties)),
                        'order' => $specialtiesOrder
                    ];
                }

                // 3. Articles Tab (data_id 15 = Community Articles / 14 = Blog Articles)
                if ($articlesTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-articles',
                        'title' => $getTabTitle($artCat, 'Articles', count($postsArticles)),
                        'order' => $articlesOrder
                    ];
                }

                // 4. Coupons Tab (data_id 7)
                if ($couponsTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-coupons',
                        'title' => $getTabTitle($cpnCat, 'Coupons', count($postsCoupons)),
                        'order' => $couponsOrder
                    ];
                }

                // 5. Jobs Tab (data_id 9)
                if ($jobsTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-jobs',
                        'title' => $getTabTitle($jobCat, 'Jobs', count($postsJobs)),
                        'order' => $jobsOrder
                    ];
                }

                // 6. Photo Albums Tab (data_id 10)
                if ($photoAlbumsTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-photo-albums',
                        'title' => $getTabTitle($photoCat, 'Photo Albums', count($postsPhotos)),
                        'order' => $photoAlbumsOrder
                    ];
                }

                // 7. Discussions Tab (data_id 71)
                if ($discussionsTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-discussions',
                        'title' => $getTabTitle($discCat, 'Discussions', count($postsDiscussions)),
                        'order' => $discussionsOrder
                    ];
                }

                // 8. Events Tab (data_id 8)
                if ($eventsTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-events',
                        'title' => $getTabTitle($evtCat, 'Events', count($postsEvents)),
                        'order' => $eventsOrder
                    ];
                }

                // 9. Properties Tab (data_id 12)
                if ($propertiesTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-properties',
                        'title' => $getTabTitle($propCat, 'Properties', count($postsProperties)),
                        'order' => $propertiesOrder
                    ];
                }

                // 10. Classifieds Tab (data_id 6)
                if ($classifiedsTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-classifieds',
                        'title' => $getTabTitle($clsCat, 'Classifieds', count($postsClassifieds)),
                        'order' => $classifiedsOrder
                    ];
                }

                // 11. Videos Tab (data_id 13)
                if ($videosTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-videos',
                        'title' => $getTabTitle($vidCat, 'Videos', count($postsVideos)),
                        'order' => $videosOrder
                    ];
                }

                // 12. Products Tab (data_id 11)
                if ($productsTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-products',
                        'title' => $getTabTitle($prodCat, 'Products', count($postsProducts)),
                        'order' => $productsOrder
                    ];
                }

                // 13. Audio / SoundCloud Tab (data_id 5)
                if ($audioTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-audio',
                        'title' => $getTabTitle($audCat, 'Audio', count($postsAudio)),
                        'order' => $audioOrder
                    ];
                }

                // 14. Digital Products Tab (data_id 73)
                if ($digitalTabEnabled) {
                    $profileTabsList[] = [
                        'id'    => 'tab-digital-products',
                        'title' => $getTabTitle($digCat, 'Digital Products', count($postsDigital)),
                        'order' => $digitalOrder
                    ];
                }

                // Sort tabs ascending according to Profile Page Tab Order
                usort($profileTabsList, function ($a, $b) {
                    if ($a['order'] === $b['order']) {
                        return 0;
                    }
                    return ($a['order'] < $b['order']) ? -1 : 1;
                });

                // The active tab is the first tab in the sorted list
                $activeTabId = !empty($profileTabsList) ? $profileTabsList[0]['id'] : 'tab-overview';
                ?>

                <?php
                // Task 32: Showcase Gallery for Premium or Featured members using published Photo Albums
                if (($isPaidPlanMember || $isFeaturedMember) && !empty($postsPhotos) && empty($GLOBALS['bd_task32_gallery_rendered']) && !empty($pdo) && !empty($member['id'])) {
                    $galGroupMap = [];
                    foreach ($postsPhotos as $albRow) {
                        $gid = (int)($albRow['group_id'] ?? 0);
                        if ($gid > 0) {
                            $galGroupMap[$gid] = $albRow;
                        }
                    }
                    if (!empty($galGroupMap)) {
                        $gidIn = implode(',', array_map('intval', array_keys($galGroupMap)));
                        $stGal = $pdo->prepare("SELECT photo_id, group_id, file, original_image_url, title FROM `users_portfolio` WHERE user_id = :uid AND group_id IN ({$gidIn}) AND ((file IS NOT NULL AND TRIM(file) != '') OR (original_image_url IS NOT NULL AND TRIM(original_image_url) != '')) ORDER BY group_id DESC, `order` ASC, photo_id ASC LIMIT 24");
                        $stGal->execute([':uid' => (int)$member['id']]);
                        $galRows = $stGal->fetchAll(PDO::FETCH_ASSOC);
                        $galleryItems = [];
                        $seenGal = [];
                        $galBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';
                        foreach ($galRows as $gRow) {
                            $imgUrl = $resolveCoverPhoto((string)($gRow['file'] ?? ''), (string)($gRow['original_image_url'] ?? ''));
                            if ($imgUrl === '') {
                                continue;
                            }
                            $dedupKey = strtolower($imgUrl);
                            if (isset($seenGal[$dedupKey])) {
                                continue;
                            }
                            $seenGal[$dedupKey] = true;
                            $gid = (int)($gRow['group_id'] ?? 0);
                            $alb = $galGroupMap[$gid] ?? [];
                            $albFn = ltrim((string)($alb['group_filename'] ?? ''), '/');
                            $albUrl = $albFn !== '' ? rtrim($galBase, '/') . '/' . $albFn : '#';
                            $galleryItems[] = [
                                'img'        => $imgUrl,
                                'title'      => trim((string)($gRow['title'] ?? '')),
                                'album_name' => trim((string)($alb['group_name'] ?? 'Photo Album')),
                                'album_url'  => $albUrl,
                            ];
                            if (count($galleryItems) >= 12) {
                                break;
                            }
                        }
                        if (!empty($galleryItems)) {
                            $GLOBALS['bd_task32_gallery_rendered'] = true;
                            ?>
                            <section id="member-featured-gallery" class="member-featured-gallery-section" aria-label="Member Photo Gallery">
                                <div class="member-featured-gallery-header">
                                    <h3><i class="fa fa-picture-o" aria-hidden="true"></i> <?= htmlspecialchars($memberName) ?> Showcase Gallery</h3>
                                    <span class="member-gallery-count"><?= count($galleryItems) ?> <?= count($galleryItems) === 1 ? 'Photo' : 'Photos' ?></span>
                                </div>
                                <div class="member-featured-gallery-grid">
                                    <?php foreach ($galleryItems as $gItem): ?>
                                        <a class="member-featured-gallery-card" href="<?= htmlspecialchars($gItem['album_url']) ?>" title="<?= htmlspecialchars($gItem['album_name']) ?>">
                                            <div class="member-featured-gallery-thumb">
                                                <img loading="lazy" src="<?= htmlspecialchars($gItem['img']) ?>" alt="<?= htmlspecialchars($gItem['title'] !== '' ? $gItem['title'] : $gItem['album_name']) ?>">
                                            </div>
                                            <div class="member-featured-gallery-caption"><?= htmlspecialchars($gItem['album_name']) ?></div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </section>
                            <?php
                        }
                    }
                }
                ?>

                <!-- Horizontal Tab Bar Matching Screenshot 1 -->
                <div class="profile-tabs-header-wrapper">
                    <button type="button" class="tab-scroll-btn" onclick="scrollTabs('left')"><i class="fa fa-chevron-left"></i></button>
                    <ul class="nav nav-tabs profile-nav-tabs" id="profileTabList">
                        <?php foreach ($profileTabsList as $tabItem): ?>
                            <li class="<?= $tabItem['id'] === $activeTabId ? 'active' : '' ?>">
                                <a href="#<?= $tabItem['id'] ?>" data-toggle="tab"><?= htmlspecialchars($tabItem['title']) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="tab-scroll-btn" onclick="scrollTabs('right')"><i class="fa fa-chevron-right"></i></button>
                </div>

                <!-- Tab Pane Content Container -->
                <div class="tab-content profile-tab-pane-content">
                    
                    <?php if (!$isOverviewTabHidden): ?>
                    <!-- TAB 1: OVERVIEW (Matching Screenshot 1, 2, 3, 4) -->
                    <div class="tab-pane <?= $activeTabId === 'tab-overview' ? 'active' : '' ?>" id="tab-overview">

                        <!-- Members-Only Access Protection Banner (when protect_search_results is active and guest visitor) -->
                        <?php if ($isProtectedAccess): ?>
                        <div class="members-only-protect-card" style="background: #ffffff; border: 1px solid #fde68a; border-left: 5px solid #d97706; border-radius: 8px; padding: 22px 20px; margin: 0 0 25px 0; box-shadow: 0 4px 14px rgba(217,119,6,0.08);">
                            <div style="display: flex; gap: 15px; align-items: flex-start;">
                                <div style="width: 42px; height: 42px; border-radius: 50%; background: #fef3c7; display: flex; align-items: center; justify-content: center; color: #d97706; font-size: 18px; flex-shrink: 0;">
                                    <i class="fa fa-lock"></i>
                                </div>
                                <div>
                                    <h4 style="margin: 0 0 6px 0; color: #92400e; font-size: 16px; font-weight: 700;">Members-Only Profile Access</h4>
                                    <p style="margin: 0 0 12px 0; color: #78350f; font-size: 13.5px; line-height: 1.5;">Viewing full member profile details and direct contact features is restricted to registered members. Please sign in to your member account to connect with <?= htmlspecialchars($memberName) ?>.</p>
                                    <div style="display: flex; gap: 10px;">
                                        <a href="login.php" class="btn btn-sm" style="background: #d97706; color: #ffffff; font-weight: 700; padding: 6px 16px; border-radius: 4px; border: none; text-decoration: none;">Member Login</a>
                                        <a href="checkout.php" class="btn btn-sm btn-default" style="font-weight: 600; padding: 6px 16px; border-radius: 4px; text-decoration: none;">Join as Member</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Dynamic Profile Page Header Code from Database / API (tab-profile: Page Header Code) -->
                        <?php if (!empty($profileHeaderHtml)): ?>
                            <div class="profile-header-dynamic-code" style="margin-bottom: 20px;">
                                <?= $profileHeaderHtml ?>
                            </div>
                        <?php endif; ?>

                        <!-- Dynamic Profile Page Loop Code from Database / API (tab-profile: Page Loop Code) -->
                        <?php if (!empty($customProfileLoopHtml)): ?>
                            <div class="profile-loop-dynamic-code" style="margin-bottom: 20px;">
                                <?= $customProfileLoopHtml ?>
                            </div>
                        <?php endif; ?>

                        <?php
                        // Ordered Overview Sections (Tab 2: Location Map, Quote, About Me, Listing Details, Service Areas, Contact Details)
                        $overviewSections = [];

                        if ($displayProfileMap && $orderMapOrder > 0 && $showMemberAddress):
                            ob_start();
                        ?>
                        <div class="profile-map-wrapper">
                            <div class="map-red-header">
                                <a href="https://maps.google.com/?q=<?= urlencode(trim($memberAddress . ' ' . $memberCity . ' ' . $memberState)) ?>" target="_blank" rel="<?= htmlspecialchars($externalLinkRel) ?>">
                                    Get Directions <i class="fa fa-external-link-alt" style="font-size: 10px;"></i>
                                </a>
                                <a href="https://maps.google.com/?q=<?= urlencode(trim($memberAddress . ' ' . $memberCity . ' ' . $memberState)) ?>" target="_blank" rel="<?= htmlspecialchars($externalLinkRel) ?>">
                                    View Larger Map
                                </a>
                            </div>
                            <div id="profile-google-map"></div>
                        </div>
                        <?php
                            $overviewSections[] = ['order' => $orderMapOrder, 'seq' => 1, 'html' => ob_get_clean()];
                        endif;
                        ?>

                        <!-- Quote Block with Big Quotation Mark -->
                        <?php if ($quote && $orderQuoteOrder > 0): ob_start(); ?>
                            <div class="profile-quote-card">
                                <div class="quote-glyph">“</div>
                                <p class="quote-body-text"><?= htmlspecialchars($quote) ?></p>
                            </div>
                        <?php $overviewSections[] = ['order' => $orderQuoteOrder, 'seq' => 2, 'html' => ob_get_clean()]; endif; ?>

                        <!-- Section: About -->
                        <?php if ($showAboutSection && $orderAboutOrder > 0 && trim(strip_tags($aboutMeHtml)) !== ''): ob_start(); ?>
                        <h2 class="profile-h2-heading">About</h2>
                        <div class="profile-intro-banner-wrap">
                            <?= $aboutMeHtml ?>
                        </div>
                        <?php $overviewSections[] = ['order' => $orderAboutOrder, 'seq' => 3, 'html' => ob_get_clean()]; endif; ?>

                        <!-- Section: Skills (Task 28 - Dynamic from rel_services + list_services) -->
                        <?php
                        $skillUserId = (int)($member['id'] ?? 0);
                        $skillNames = [];
                        if ($skillUserId > 0 && $pdo) {
                            try {
                                $stSkills = $pdo->prepare("SELECT DISTINCT TRIM(ls.name) AS skill_name
                                    FROM rel_services rs
                                    INNER JOIN list_services ls ON ls.service_id = rs.service_id
                                    WHERE rs.user_id = ? AND ls.name IS NOT NULL AND TRIM(ls.name) != ''
                                    ORDER BY ls.master_id ASC, ls.name ASC");
                                $stSkills->execute([$skillUserId]);
                                $seenSkills = [];
                                foreach ($stSkills->fetchAll(PDO::FETCH_COLUMN) as $rawSkill) {
                                    $sName = trim((string)$rawSkill);
                                    if ($sName !== '') {
                                        $sKey = strtolower($sName);
                                        if (!isset($seenSkills[$sKey])) {
                                            $seenSkills[$sKey] = true;
                                            $skillNames[] = $sName;
                                        }
                                    }
                                }
                            } catch (\Throwable $e) {}
                        }
                        if (!empty($skillNames)):
                            ob_start();
                        ?>
                        <div class="overview-tab-skills">
                            <h2 class="profile-h2-heading">Skills</h2>
                            <div class="member-skills-tags">
                                <?php foreach ($skillNames as $sName): ?>
                                    <span class="member-skill-badge"><?= htmlspecialchars($sName, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php
                            $overviewSections[] = ['order' => ($orderAboutOrder > 0 ? $orderAboutOrder : 5), 'seq' => 4, 'html' => ob_get_clean()];
                        endif;
                        ?>

                        <!-- Section: Company Details -->
                        <?php $hasCompanyDetailsData = ($cv || $experience || $hours || $affiliation || $credentials || $awards); ?>
                        <?php if ($showListingDetails && $orderListingOrder > 0 && $hasCompanyDetailsData): ob_start(); ?>
                        <h3 class="profile-h3-heading">Company Details</h3>
                        <table class="profile-details-table">
                            <tbody>
                                <?php if ($cv): ?>
                                    <tr>
                                        <td class="table-label-col">Upload CV or Brochure</td>
                                        <td class="table-val-col">
                                            <a href="https://stitchshe.directoryup.com/<?= htmlspecialchars(ltrim($cv, '/')) ?>" target="_blank" rel="<?= htmlspecialchars($externalLinkRel) ?>" class="btn btn-sm btn-primary" style="background:#2563eb; border:none; padding:5px 16px; font-size:12.5px; font-weight:600; border-radius:4px;">
                                                View This File
                                            </a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($experience): ?>
                                    <tr>
                                        <td class="table-label-col table-label-dark">Year Established</td>
                                        <td class="table-val-col"><?= htmlspecialchars($experience) ?></td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($hours): ?>
                                    <tr>
                                        <td class="table-label-col">Hours of Operation</td>
                                        <td class="table-val-col">
                                            <?php
                                            $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $hours));
                                            foreach ($lines as $lineIdx => $lineText) {
                                                $t = trim($lineText);
                                                if (stripos($t, 'Sunday') !== false) {
                                                    echo '<span style="color:rgb(34, 34, 34); display:block;">' . htmlspecialchars($t) . '</span>';
                                                } else {
                                                    echo '<span style="display:block;">' . htmlspecialchars($t) . '</span>';
                                                }
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($affiliation): ?>
                                    <tr>
                                        <td class="table-label-col table-label-dark">Accepted Forms of Payments</td>
                                        <td class="table-val-col"><?= htmlspecialchars($affiliation) ?></td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($credentials): ?>
                                    <tr>
                                        <td class="table-label-col">Credentials</td>
                                        <td class="table-val-col table-val-red"><?= htmlspecialchars($credentials) ?></td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($awards): ?>
                                    <tr>
                                        <td class="table-label-col table-label-dark">Honors &amp; Awards</td>
                                        <td class="table-val-col"><?= htmlspecialchars($awards) ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <?php $overviewSections[] = ['order' => $orderListingOrder, 'seq' => 5, 'html' => ob_get_clean()]; endif; ?>

                        <!-- Section: Additional Service Areas (Dynamic from service_areas table) -->
                        <?php if ($orderAreasOrder > 0 && $showMemberAddress && !empty($memberServiceAreas)): ob_start(); ?>
                        <h3 class="profile-h3-heading">Additional Service Areas</h3>
                        <div class="service-areas-box">
                            <?php foreach ($memberServiceAreas as $sa):
                                $areaLabel = trim((string)($sa['city'] ?? ''));
                                $stateLabel = trim((string)($sa['state_sn'] ?? ''));
                                $addrLabel = trim((string)($sa['address'] ?? ''));
                                $displayArea = $areaLabel ?: $addrLabel;
                                if ($displayArea !== '' && $stateLabel !== '' && stripos($displayArea, $stateLabel) === false && strlen($stateLabel) > 2) {
                                    $displayArea .= ', ' . $stateLabel;
                                }
                                if ($displayArea === '') continue;
                            ?>
                            <span class="service-area-pill"><i class="fa fa-map-marker-alt"></i> <?= htmlspecialchars($displayArea) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php $overviewSections[] = ['order' => $orderAreasOrder, 'seq' => 6, 'html' => ob_get_clean()]; endif; ?>

                        <!-- Section: Contact Information -->
                        <?php
                        $hasSocialItems = $showSocialLinks && !empty($socialLinksList);
                        $locationLines = $showMemberAddress ? array_filter([
                            trim((string)$memberCountry),
                            trim((string)($address2 ?: $memberAddress)),
                            trim(implode(', ', array_filter([$memberCity, $memberState, $memberZip])))
                        ]) : [];
                        $hasContactDetailsRows = ($memberCompany || $companyLogoUrl || ($showWebsiteLink && ($website || $bookingLink)) || $hasSocialItems || ($showPhoneNumber && $memberPhone) || !empty($locationLines) || !empty($showLanguagesField) || !empty($showGenderField));
                        if ($showContactSection && $orderContactOrder > 0 && $hasContactDetailsRows):
                            ob_start();
                        ?>
                        <h3 class="profile-h3-heading">Contact Information</h3>
                        <table class="profile-details-table">
                            <tbody>
                                <?php if ($memberCompany): ?>
                                    <tr>
                                        <td class="table-label-col">Company Name</td>
                                        <td class="table-val-col table-val-red"><?= htmlspecialchars($memberCompany) ?></td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($companyLogoUrl): ?>
                                    <tr>
                                        <td class="table-label-col table-label-dark">Company Logo</td>
                                        <td class="table-val-col">
                                            <img src="<?= htmlspecialchars($companyLogoUrl) ?>" alt="Logo" style="max-height: 55px; width: auto;">
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($showWebsiteLink && $website): ?>
                                    <tr>
                                        <td class="table-label-col table-label-dark">Visit Website</td>
                                        <td class="table-val-col">
                                            <a href="<?= htmlspecialchars($website) ?>" target="_blank" rel="<?= htmlspecialchars($externalLinkRel) ?>" style="color:#2563eb; text-decoration:none;"><?= htmlspecialchars($website) ?></a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($showWebsiteLink && $bookingLink): ?>
                                    <tr>
                                        <td class="table-label-col">Schedule Appointment</td>
                                        <td class="table-val-col">
                                            <a href="<?= htmlspecialchars($bookingLink) ?>" target="_blank" rel="<?= htmlspecialchars($externalLinkRel) ?>" style="color:#2563eb; text-decoration:none;"><?= htmlspecialchars($bookingLink) ?></a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($hasSocialItems): ?>
                                    <tr>
                                        <td class="table-label-col table-label-dark">Online Social Profiles</td>
                                        <td class="table-val-col">
                                            <?php if (!empty($socialLinksList)): ?>
                                                <?php foreach ($socialLinksList as $item): ?>
                                                    <a href="<?= htmlspecialchars($item['url']) ?>" target="_blank" rel="<?= htmlspecialchars($externalLinkRel) ?>" class="social-circle-link <?= htmlspecialchars($item['class']) ?>" title="<?= htmlspecialchars($item['label']) ?>"><i class="<?= htmlspecialchars($item['icon']) ?>"></i></a>
                                                <?php endforeach; ?>
                                            <?php elseif ($showPhoneNumber && $memberPhone): ?>
                                                <a href="https://wa.me/<?= preg_replace('/\D/', '', $memberPhone) ?>" target="_blank" rel="<?= htmlspecialchars($externalLinkRel) ?>" class="social-circle-link social-circle-whatsapp" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php if ($showPhoneNumber && $memberPhone): ?>
                                    <tr>
                                        <td class="table-label-col table-label-dark">Phone Number</td>
                                        <td class="table-val-col">
                                            <?php if ($isProtectedAccess): ?>
                                                <a href="login.php" class="btn btn-white-see-phone" style="width:auto; padding:0 22px; height: 36px; display:inline-flex; align-items:center; text-decoration:none;">
                                                    <i class="fa fa-lock"></i> Login to View Phone
                                                </a>
                                            <?php elseif ($useClickToCall): ?>
                                                <button type="button" class="btn btn-white-see-phone" style="width:auto; padding:0 22px; height: 36px;" onclick="revealPhone(this)" data-phone="<?= htmlspecialchars($memberPhone) ?>">
                                                    <i class="fa fa-phone"></i> See Phone Number
                                                </button>
                                            <?php else: ?>
                                                <a href="tel:<?= htmlspecialchars(preg_replace('/[^+\d]/', '', $memberPhone)) ?>" style="color:rgb(34, 34, 34); font-weight:700; text-decoration:underline;"><?= htmlspecialchars($memberPhone) ?></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php if (!empty($locationLines)): ?>
                                    <tr>
                                        <td class="table-label-col">Location</td>
                                        <td class="table-val-col">
                                            <?= implode('<br>', array_map('htmlspecialchars', $locationLines)) ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <?php if (!empty($showLanguagesField)): ?>
                                    <tr>
                                        <td class="table-label-col">Languages</td>
                                        <td class="table-val-col"><?= htmlspecialchars($memberLanguages) ?></td>
                                    </tr>
                                <?php endif; ?>
                                <?php if (!empty($showGenderField)): ?>
                                    <tr>
                                        <td class="table-label-col table-label-dark">Gender</td>
                                        <td class="table-val-col"><?= htmlspecialchars($memberGender) ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <?php
                            $overviewSections[] = ['order' => $orderContactOrder, 'seq' => 7, 'html' => ob_get_clean()];
                        endif;

                        // Sort & output Overview Sections dynamically by Membership Plan order fields
                        usort($overviewSections, static function ($a, $b) {
                            if ($a['order'] === $b['order']) {
                                return $a['seq'] <=> $b['seq'];
                            }
                            return $a['order'] <=> $b['order'];
                        });
                        foreach ($overviewSections as $sec) {
                            echo $sec['html'];
                        }
                        ?>

                        <!-- Dynamic Profile Page Footer Code from Database / API (tab-profile: Page Footer Code) -->
                        <?php if (!empty($profileFooterHtml)): ?>
                            <div class="profile-footer-dynamic-code" style="margin-top: 20px;">
                                <?= $profileFooterHtml ?>
                            </div>
                        <?php endif; ?>

                    </div>
                    <?php endif; ?>

                    <!-- TAB: SPECIALTIES (data_id = 2) -->
                    <?php if (!$isSpecialtiesTabHidden): ?>
                    <div class="tab-pane <?= $activeTabId === 'tab-specialties' ? 'active' : '' ?>" id="tab-specialties" data-member-id="<?= (int)($member['id'] ?? 0) ?>">
                        <?php if ($isTabRestrictedForGuest(2)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        echo renderSpecialtiesHeader($specialtiesHeaderCode, $member ?? [], $w ?? []);
                        ?>

                        <div id="specialties-records-list" name="profile_results_layout">
                        <?php if (!empty($memberSpecialties)): ?>
                            <?php 
                            // Fetch profile_results_layout column value from data_categories table (data_id = 2) through existing API
                            $profileResultsLayout = '';
                            if (!empty($specialtiesPostType['profile_results_layout'])) {
                                $profileResultsLayout = (string)$specialtiesPostType['profile_results_layout'];
                            } elseif (function_exists('fetchBdApiPostType')) {
                                $specialtiesApi = fetchBdApiPostType(2);
                                if (!empty($specialtiesApi['profile_results_layout'])) {
                                    $profileResultsLayout = (string)$specialtiesApi['profile_results_layout'];
                                }
                            }
                            if (empty($profileResultsLayout) && !empty($specialtiesLoopCode)) {
                                $profileResultsLayout = (string)$specialtiesLoopCode;
                            } elseif (empty($profileResultsLayout) && $pdo) {
                                try {
                                    $stmtLayout = $pdo->query("SELECT `profile_results_layout` FROM `data_categories` WHERE `data_id` = 2 OR `data_name` LIKE '%Specialties%' LIMIT 1");
                                    $profileResultsLayout = (string)($stmtLayout ? $stmtLayout->fetchColumn() : '');
                                } catch (\Throwable $e) {}
                            }

                            $profData = [
                                'filename' => !empty($memberSpecialties[0]['prof_filename']) ? $memberSpecialties[0]['prof_filename'] : (!empty($memberProfession) ? strtolower(str_replace(' ', '-', $memberProfession)) : 'bespoke-tailoring'),
                                'name'     => !empty($memberSpecialties[0]['prof_name']) ? $memberSpecialties[0]['prof_name'] : ($memberCategory ?? 'Bespoke Tailoring')
                            ];
                            $initialSpecialtiesLimit = (int)($specialtiesPostType['profile_per_page'] ?? 5);
                            if ($initialSpecialtiesLimit <= 0) {
                                $initialSpecialtiesLimit = 5;
                            }
                            $initialSpecialtiesSlice = array_slice($memberSpecialties, 0, $initialSpecialtiesLimit);

                            // Dynamically render the SPECIALTIES loop based on profile_results_layout from API response
                            foreach ($initialSpecialtiesSlice as $s): 
                                echo renderSpecialtiesLoopItem($profileResultsLayout, $s, $member ?? [], $profData, $w ?? []);
                            endforeach; 
                            ?>
                        <?php else: ?>
                            <p id="no-specialties-msg" style="color:#64748b; font-size:14px; padding: 15px 0;">No specialties listed for this member.</p>
                        <?php endif; ?>
                        </div>

                        <!-- Click to Load More Results Button -->
                        <div class="specialties-load-more-wrapper" id="specialties-load-more-container" style="<?= (count($memberSpecialties) > ($specialtiesPostType['profile_per_page'] ?? 5)) ? 'display: block;' : 'display: none;' ?>">
                            <button type="button" class="btn btn-default btn-load-more-specialties" id="btn-load-more-specialties">
                                Click to Load More Results
                            </button>
                            <div class="specialties-load-more-error" id="specialties-load-more-error" style="display: none;"></div>
                        </div>

                        <?php
                        echo renderSpecialtiesFooter($specialtiesFooterCode, $member ?? [], $w ?? []);
                        ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php
                    $currSymProfile = function_exists('bd_get_currency_symbol') ? bd_get_currency_symbol($pdo ?? null) : '₹';
                    $renderExcerpt = static function (array $row, int $limit = 220): string {
                        $txt = trim(html_entity_decode(strip_tags((string)($row['post_content'] ?? $row['group_desc'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        if (mb_strlen($txt) > $limit) {
                            return mb_substr($txt, 0, $limit) . '...';
                        }
                        return $txt;
                    };
                    ?>

                    <?php if (!empty($articlesTabEnabled)): ?>
                    <!-- TAB: ARTICLES -->
                    <div class="tab-pane <?= $activeTabId === 'tab-articles' ? 'active' : '' ?>" id="tab-articles">
                        <?php if ($isTabRestrictedForGuest(15) || $isTabRestrictedForGuest(14)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        if (!empty($artCat['profile_header'])) {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($artCat['profile_header'], $member ?? [], $w ?? [], $artCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">' . htmlspecialchars($memberName . ' ' . ($artCat['profile_tab'] ?? 'Community Articles')) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsArticles)): ?>
                            <?php
                            $artLimit = (int)($artCat['profile_per_page'] ?? 10);
                            if ($artLimit <= 0) { $artLimit = 10; }
                            $displayArts = array_slice($postsArticles, 0, $artLimit);
                            $artLoopTemplate = trim((string)($artCat['profile_results_layout'] ?? ''));
                            foreach ($displayArts as $art):
                                $customArtHtml = renderProfilePostLoopItem($artLoopTemplate, $art, $member ?? [], $artCat ?? [], $w ?? []);
                                if ($customArtHtml !== '') {
                                    echo $customArtHtml;
                                } else {
                                    $artBody = $renderExcerpt($art);
                            ?>
                                <div class="post-feed-card">
                                    <a href="<?= !empty($art['post_filename']) ? htmlspecialchars(ltrim((string)$art['post_filename'], '/')) : 'javascript:void(0)' ?>" class="post-feed-title"><?= htmlspecialchars((string)($art['post_title'] ?? '')) ?></a>
                                    <div class="post-feed-meta"><i class="fa fa-calendar"></i> Posted by <?= htmlspecialchars((string)($art['post_author'] ?? $memberName)) ?><?= !empty($art['post_category']) ? ' &bull; ' . htmlspecialchars((string)$art['post_category']) : '' ?></div>
                                    <?php if ($artBody !== ''): ?>
                                    <div class="post-feed-body"><?= htmlspecialchars($artBody) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php
                                }
                            endforeach;
                            ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No articles published by this member yet.</p>
                        <?php endif; ?>
                        <?php if (!empty($artCat['profile_footer'])): ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= $artCat['profile_footer'] ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($couponsTabEnabled)): ?>
                    <!-- TAB: COUPONS -->
                    <div class="tab-pane <?= $activeTabId === 'tab-coupons' ? 'active' : '' ?>" id="tab-coupons">
                        <?php if ($isTabRestrictedForGuest(7)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        if (!empty($cpnCat['profile_header'])) {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($cpnCat['profile_header'], $member ?? [], $w ?? [], $cpnCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">' . htmlspecialchars($memberName . ' ' . ($cpnCat['profile_tab'] ?? 'Coupons & Offers')) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsCoupons)): ?>
                            <?php
                            $cpnLimit = (int)($cpnCat['profile_per_page'] ?? 10);
                            if ($cpnLimit <= 0) { $cpnLimit = 10; }
                            $displayCpns = array_slice($postsCoupons, 0, $cpnLimit);
                            $cpnLoopTemplate = trim((string)($cpnCat['profile_results_layout'] ?? ''));
                            foreach ($displayCpns as $cpn):
                                $customCpnHtml = renderProfilePostLoopItem($cpnLoopTemplate, $cpn, $member ?? [], $cpnCat ?? [], $w ?? []);
                                if ($customCpnHtml !== '') {
                                    echo $customCpnHtml;
                                } else {
                                    $cpnBody = $renderExcerpt($cpn);
                            ?>
                                <div class="alert alert-success" style="background:#ecfdf5; border:1px solid #10b981; color:#065f46; border-radius:6px; padding:18px; margin-bottom:15px;">
                                    <h4 style="margin:0 0 8px 0; font-weight:700;"><i class="fa fa-tag"></i> <?= htmlspecialchars((string)($cpn['post_title'] ?? '')) ?></h4>
                                    <?php if ($cpnBody !== ''): ?>
                                    <p style="margin:0; font-size:14px;"><?= htmlspecialchars($cpnBody) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php
                                }
                            endforeach;
                            ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No active coupons published by this member.</p>
                        <?php endif; ?>
                        <?php if (!empty($cpnCat['profile_footer'])): ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= $cpnCat['profile_footer'] ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($jobsTabEnabled)): ?>
                    <!-- TAB: JOBS -->
                    <div class="tab-pane <?= $activeTabId === 'tab-jobs' ? 'active' : '' ?>" id="tab-jobs">
                        <?php if ($isTabRestrictedForGuest(9)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        if (!empty($jobCat['profile_header'])) {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($jobCat['profile_header'], $member ?? [], $w ?? [], $jobCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">Open Positions at ' . htmlspecialchars($memberCompany ?: $memberName) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsJobs)): ?>
                            <?php
                            $jobLimit = (int)($jobCat['profile_per_page'] ?? 10);
                            if ($jobLimit <= 0) { $jobLimit = 10; }
                            $displayJobs = array_slice($postsJobs, 0, $jobLimit);
                            $jobLoopTemplate = trim((string)($jobCat['profile_results_layout'] ?? ''));
                            foreach ($displayJobs as $job):
                                $customJobHtml = renderProfilePostLoopItem($jobLoopTemplate, $job, $member ?? [], $jobCat ?? [], $w ?? []);
                                if ($customJobHtml !== '') {
                                    echo $customJobHtml;
                                } else {
                                    $jobPrice = (float)($job['post_price'] ?? 0);
                                    $jobBody = $renderExcerpt($job);
                            ?>
                                <div class="post-feed-card">
                                    <?php if ($jobPrice > 0): ?>
                                    <span class="badge" style="background:#192a56; float:right; font-size:12px; padding:5px 10px;"><?= htmlspecialchars($currSymProfile . number_format($jobPrice, 0)) ?></span>
                                    <?php endif; ?>
                                    <a href="<?= !empty($job['post_filename']) ? htmlspecialchars(ltrim((string)$job['post_filename'], '/')) : 'javascript:void(0)' ?>" class="post-feed-title"><?= htmlspecialchars((string)($job['post_title'] ?? '')) ?></a>
                                    <div class="post-feed-meta">
                                        <?php if (!empty($job['post_location'])): ?><i class="fa fa-map-marker"></i> <?= htmlspecialchars((string)$job['post_location']) ?> &bull; <?php endif; ?>
                                        <?= htmlspecialchars((string)($job['post_job'] ?? $job['post_category'] ?? 'Listing')) ?>
                                    </div>
                                    <?php if ($jobBody !== ''): ?>
                                    <div class="post-feed-body"><?= htmlspecialchars($jobBody) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php
                                }
                            endforeach;
                            ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No job openings published by this member.</p>
                        <?php endif; ?>
                        <?php if (!empty($jobCat['profile_footer'])): ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= $jobCat['profile_footer'] ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($photoAlbumsTabEnabled)): ?>
                    <!-- TAB: PHOTO ALBUMS -->
                    <div class="tab-pane <?= $activeTabId === 'tab-photo-albums' ? 'active' : '' ?>" id="tab-photo-albums">
                        <?php if ($isTabRestrictedForGuest(10)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        if (!empty($photoCat['profile_header'])) {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($photoCat['profile_header'], $member ?? [], $w ?? [], $photoCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">' . htmlspecialchars($memberName . ' ' . ($photoCat['profile_tab'] ?? 'Photo Albums')) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsPhotos)): ?>
                            <?php
                            $photoLimit = (int)($photoCat['profile_per_page'] ?? 10);
                            if ($photoLimit <= 0) { $photoLimit = 10; }
                            $displayPhotos = array_slice($postsPhotos, 0, $photoLimit);
                            $photoLoopTemplate = trim((string)($photoCat['profile_results_layout'] ?? ''));
                            if ($photoLoopTemplate !== ''):
                                foreach ($displayPhotos as $alb) {
                                    echo renderProfilePostLoopItem($photoLoopTemplate, $alb, $member ?? [], $photoCat ?? [], $w ?? []);
                                }
                            else:
                            ?>
                            <div class="row">
                                <?php foreach ($displayPhotos as $alb):
                                    $coverSrc = $resolveCoverPhoto($alb['cover_file'] ?? '', $alb['cover_orig'] ?? '');
                                    $albDesc = $renderExcerpt($alb, 160);
                                ?>
                                <div class="col-sm-6">
                                    <div style="border:1px solid #e2e8f0; border-radius:6px; overflow:hidden; margin-bottom:16px;">
                                        <?php if ($coverSrc !== ''): ?>
                                        <img src="<?= htmlspecialchars($coverSrc) ?>" alt="<?= htmlspecialchars((string)($alb['group_name'] ?? 'Photo Album')) ?>" style="width:100%; height:220px; object-fit:cover;">
                                        <?php endif; ?>
                                        <div style="padding:14px;">
                                            <h4 style="margin:0 0 6px 0; font-weight:700; font-size:16px; color:#192a56;"><?= htmlspecialchars((string)($alb['group_name'] ?? '')) ?></h4>
                                            <?php if ($albDesc !== ''): ?>
                                            <p style="margin:0; font-size:13px; color:#64748b;"><?= htmlspecialchars($albDesc) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No photo albums published by this member.</p>
                        <?php endif; ?>
                        <?php if (!empty($photoCat['profile_footer'])): ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= $photoCat['profile_footer'] ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($discussionsTabEnabled)): ?>
                    <!-- TAB: DISCUSSIONS -->
                    <div class="tab-pane <?= $activeTabId === 'tab-discussions' ? 'active' : '' ?>" id="tab-discussions">
                        <?php if ($isTabRestrictedForGuest(71)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        if (!empty($discCat['profile_header'])) {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($discCat['profile_header'], $member ?? [], $w ?? [], $discCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">' . htmlspecialchars($memberName . ' ' . ($discCat['profile_tab'] ?? 'Discussions')) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsDiscussions)): ?>
                            <?php
                            $discLimit = (int)($discCat['profile_per_page'] ?? 10);
                            if ($discLimit <= 0) { $discLimit = 10; }
                            $displayDiscs = array_slice($postsDiscussions, 0, $discLimit);
                            $discLoopTemplate = trim((string)($discCat['profile_results_layout'] ?? ''));
                            foreach ($displayDiscs as $disc):
                                $customDiscHtml = renderProfilePostLoopItem($discLoopTemplate, $disc, $member ?? [], $discCat ?? [], $w ?? []);
                                if ($customDiscHtml !== '') {
                                    echo $customDiscHtml;
                                } else {
                                    $discBody = $renderExcerpt($disc);
                            ?>
                                <div class="post-feed-card">
                                    <a href="<?= !empty($disc['post_filename']) ? htmlspecialchars(ltrim((string)$disc['post_filename'], '/')) : 'javascript:void(0)' ?>" class="post-feed-title"><?= htmlspecialchars((string)($disc['post_title'] ?? '')) ?></a>
                                    <div class="post-feed-meta"><i class="fa fa-comments"></i> <?= htmlspecialchars((string)($disc['post_category'] ?? 'Community Discussion')) ?></div>
                                    <?php if ($discBody !== ''): ?>
                                    <div class="post-feed-body"><?= htmlspecialchars($discBody) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php
                                }
                            endforeach;
                            ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No discussions started by this member yet.</p>
                        <?php endif; ?>
                        <?php if (!empty($discCat['profile_footer'])): ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= $discCat['profile_footer'] ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($eventsTabEnabled)): ?>
                    <!-- TAB: EVENTS -->
                    <div class="tab-pane <?= $activeTabId === 'tab-events' ? 'active' : '' ?>" id="tab-events">
                        <?php if ($isTabRestrictedForGuest(8)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        if (!empty($evtCat['profile_header'])) {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($evtCat['profile_header'], $member ?? [], $w ?? [], $evtCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">' . htmlspecialchars($memberName . ' ' . ($evtCat['profile_tab'] ?? 'Events')) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsEvents)): ?>
                            <?php
                            $evtLimit = (int)($evtCat['profile_per_page'] ?? 10);
                            if ($evtLimit <= 0) { $evtLimit = 10; }
                            $displayEvts = array_slice($postsEvents, 0, $evtLimit);
                            $evtLoopTemplate = trim((string)($evtCat['profile_results_layout'] ?? ''));

                            foreach ($displayEvts as $evt):
                                $customEvtHtml = ($evtLoopTemplate !== '')
                                    ? renderProfilePostLoopItem($evtLoopTemplate, $evt, $member ?? [], $evtCat ?? [], $w ?? [])
                                    : '';
                                if ($customEvtHtml !== '' && strpos($customEvtHtml, '[widget=') !== false && function_exists('bd_process_widgets')) {
                                    $customEvtHtml = bd_process_widgets($customEvtHtml, [
                                        'post' => $evt,
                                        'post_data' => $evt,
                                        'user' => $member ?? [],
                                        'user_data' => $member ?? [],
                                        'dc' => $evtCat ?? [],
                                        'post_type' => $evtCat ?? [],
                                        'w' => $w ?? []
                                    ]);
                                }
                                if (trim($customEvtHtml) !== '') {
                                    $customEvtHtml = rtrim($customEvtHtml);
                                    if (preg_match('/<\/?[a-zA-Z][a-zA-Z0-9]*(?:\s[^>]*)?$/', $customEvtHtml)) {
                                        $customEvtHtml .= '>';
                                    }
                                    echo $customEvtHtml;
                                } else {
                                    $evtBody = $renderExcerpt($evt);
                                    $evtDateInfo = $formatEventDate($evt['post_start_date'] ?? '');
                                    $evtDate = $evtDateInfo['formatted'];
                                    $evtMonth = $evtDateInfo['month'];
                                    $evtDay = $evtDateInfo['day'];
                                    $evtImgUrl = $resolveEventImage($evt['post_image'] ?? $evt['cover_file'] ?? '');
                            ?>
                                <div class="post-feed-card" style="display:flex; gap:16px; align-items:flex-start; margin-bottom:16px; border:1px solid #e2e8f0; padding:16px; border-radius:6px; background:#ffffff;">
                                    <?php if ($evtImgUrl !== ''): ?>
                                    <div style="flex-shrink:0; width:120px; height:80px; border-radius:4px; overflow:hidden; border:1px solid #e2e8f0;">
                                        <img src="<?= htmlspecialchars($evtImgUrl) ?>" alt="<?= htmlspecialchars((string)($evt['post_title'] ?? 'Event')) ?>" style="width:100%; height:100%; object-fit:cover;">
                                    </div>
                                    <?php elseif ($evtMonth !== '' && $evtDay !== ''): ?>
                                    <div style="background:#192a56; color:#fff; text-align:center; padding:8px 12px; border-radius:4px; min-width:65px; flex-shrink:0;">
                                        <div style="font-size:11px; text-transform:uppercase; font-weight:700;"><?= htmlspecialchars($evtMonth) ?></div>
                                        <div style="font-size:20px; font-weight:800; line-height:1.1;"><?= htmlspecialchars($evtDay) ?></div>
                                    </div>
                                    <?php endif; ?>
                                    <div style="flex:1;">
                                        <a href="<?= !empty($evt['post_filename']) ? htmlspecialchars(ltrim((string)$evt['post_filename'], '/')) : 'javascript:void(0)' ?>" class="post-feed-title" style="font-size:16px; font-weight:700; color:#192a56; text-decoration:none;"><?= htmlspecialchars((string)($evt['post_title'] ?? '')) ?></a>
                                        <div class="post-feed-meta" style="color:#64748b; font-size:13px; margin:4px 0 8px 0;">
                                            <?php if (!empty($evt['post_location'])): ?><i class="fa fa-map-marker"></i> <?= htmlspecialchars((string)$evt['post_location']) ?> &bull; <?php endif; ?>
                                            <i class="fa fa-calendar"></i> <?= htmlspecialchars($evtDate ?: 'Upcoming') ?>
                                            <?php if (!empty($evt['post_price']) && (float)$evt['post_price'] > 0): ?> &bull; <strong><?= htmlspecialchars($currSymProfile . number_format((float)$evt['post_price'], 0)) ?></strong><?php endif; ?>
                                        </div>
                                        <?php if ($evtBody !== ''): ?>
                                        <div class="post-feed-body" style="color:#334155; font-size:14px;"><?= htmlspecialchars($evtBody) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php
                                }
                            endforeach;
                            ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No upcoming events published by this member.</p>
                        <?php endif; ?>
                        <?php if (!empty($evtCat['profile_footer'])): ?>
                            <?php
                            $evtFooterHtml = rtrim((string)$evtCat['profile_footer']);
                            if (preg_match('/<\/?[a-zA-Z][a-zA-Z0-9]*(?:\s[^>]*)?$/', $evtFooterHtml)) {
                                $evtFooterHtml .= '>';
                            }
                            ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= $evtFooterHtml ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($propertiesTabEnabled)): ?>
                    <!-- TAB: PROPERTIES -->
                    <div class="tab-pane <?= $activeTabId === 'tab-properties' ? 'active' : '' ?>" id="tab-properties">
                        <?php if ($isTabRestrictedForGuest(12)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        $propHeaderCode = trim((string)($propCat['profile_header'] ?? ''));
                        if ($propHeaderCode !== '') {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($propHeaderCode, $member ?? [], $w ?? [], $propCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">' . htmlspecialchars($memberName . ' ' . ($propCat['profile_tab'] ?? 'Properties')) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsProperties)): ?>
                            <?php
                            $propLimit = (int)($propCat['profile_per_page'] ?? 10);
                            if ($propLimit <= 0) { $propLimit = 10; }
                            $displayProps = array_slice($postsProperties, 0, $propLimit);
                            $propLoopTemplate = trim((string)($propCat['profile_results_layout'] ?? ''));

                            $renderedAnyProp = false;
                            if ($propLoopTemplate !== '') {
                                foreach ($displayProps as $prop) {
                                    $customPropHtml = renderProfilePostLoopItem($propLoopTemplate, $prop, $member ?? [], $propCat ?? [], $w ?? []);
                                    if (strpos($customPropHtml, '[widget=') !== false && function_exists('bd_process_widgets')) {
                                        $customPropHtml = bd_process_widgets($customPropHtml, [
                                            'post' => $prop,
                                            'post_data' => $prop,
                                            'user' => $member ?? [],
                                            'user_data' => $member ?? [],
                                            'dc' => $propCat ?? [],
                                            'post_type' => $propCat ?? [],
                                            'w' => $w ?? []
                                        ]);
                                    }
                                    if (trim($customPropHtml) !== '') {
                                        echo $customPropHtml;
                                        $renderedAnyProp = true;
                                    }
                                }
                            }

                            if (!$renderedAnyProp):
                            ?>
                            <div class="row">
                                <?php foreach ($displayProps as $prop):
                                    $coverSrc = $resolveCoverPhoto($prop['cover_file'] ?? '', $prop['cover_orig'] ?? '');
                                    $propDesc = $renderExcerpt($prop, 160);
                                    $propStatus = !empty($prop['property_status']) ? (string)$prop['property_status'] : '';
                                    $propType = !empty($prop['property_type']) ? (string)$prop['property_type'] : '';
                                    $propPrice = !empty($prop['property_price']) ? (float)$prop['property_price'] : 0;
                                    $propBeds = !empty($prop['property_beds']) ? (int)$prop['property_beds'] : 0;
                                    $propBaths = !empty($prop['property_baths']) ? (int)$prop['property_baths'] : 0;
                                    $propSqft = !empty($prop['property_sqr_foot']) ? (float)$prop['property_sqr_foot'] : 0;
                                    $propLoc = !empty($prop['post_location']) ? (string)$prop['post_location'] : (!empty($prop['group_location']) ? (string)$prop['group_location'] : '');
                                    $propLink = !empty($prop['group_filename']) ? htmlspecialchars(ltrim((string)$prop['group_filename'], '/')) : 'javascript:void(0)';
                                ?>
                                <div class="col-sm-6">
                                    <div style="border:1px solid #e2e8f0; border-radius:6px; overflow:hidden; margin-bottom:20px; background:#ffffff; box-shadow:0 1px 3px rgba(0,0,0,0.05); display:flex; flex-direction:column;">
                                        <div style="position:relative; width:100%; height:220px; background:#f1f5f9;">
                                            <?php if ($coverSrc !== ''): ?>
                                            <img src="<?= htmlspecialchars($coverSrc) ?>" alt="<?= htmlspecialchars((string)($prop['group_name'] ?? 'Property')) ?>" style="width:100%; height:100%; object-fit:cover;">
                                            <?php else: ?>
                                            <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:#94a3b8; font-size:40px;"><i class="fa fa-home"></i></div>
                                            <?php endif; ?>
                                            <?php if ($propType !== '' || $propStatus !== ''): ?>
                                            <div style="position:absolute; top:10px; left:10px; right:10px; display:flex; justify-content:space-between; gap:8px;">
                                                <?php if ($propType !== ''): ?>
                                                <span style="background:#192a56; color:#ffffff; font-size:11px; font-weight:700; padding:4px 8px; border-radius:3px; text-transform:uppercase;"><?= htmlspecialchars($propType) ?></span>
                                                <?php endif; ?>
                                                <?php if ($propStatus !== ''): ?>
                                                <span style="background:#334155; color:#ffffff; font-size:11px; font-weight:700; padding:4px 8px; border-radius:3px; text-transform:uppercase;"><?= htmlspecialchars($propStatus) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <div style="padding:16px; flex:1; display:flex; flex-direction:column;">
                                            <h4 style="margin:0 0 6px 0; font-weight:700; font-size:16px; line-height:1.3;">
                                                <a href="<?= $propLink ?>" style="color:#192a56; text-decoration:none;"><?= htmlspecialchars((string)($prop['group_name'] ?? '')) ?></a>
                                            </h4>
                                            <?php if ($propLoc !== ''): ?>
                                            <div style="font-size:12px; color:#64748b; margin-bottom:8px;"><i class="fa fa-map-marker"></i> <?= htmlspecialchars($propLoc) ?></div>
                                            <?php endif; ?>
                                            <?php if ($propDesc !== ''): ?>
                                            <p style="margin:0 0 12px 0; font-size:13px; color:#475569; line-height:1.5; flex:1;"><?= htmlspecialchars($propDesc) ?></p>
                                            <?php endif; ?>
                                            <div style="display:flex; flex-wrap:wrap; gap:12px; font-size:12px; color:#64748b; padding-top:10px; border-top:1px solid #f1f5f9; align-items:center; justify-content:space-between;">
                                                <div style="display:flex; gap:10px;">
                                                    <?php if ($propBeds > 0): ?><span><i class="fa fa-bed"></i> <?= $propBeds ?> Beds</span><?php endif; ?>
                                                    <?php if ($propBaths > 0): ?><span><i class="fa fa-bath"></i> <?= $propBaths ?> Baths</span><?php endif; ?>
                                                    <?php if ($propSqft > 0): ?><span><i class="fa fa-arrows-alt"></i> <?= number_format($propSqft, 0) ?> Sq Ft</span><?php endif; ?>
                                                </div>
                                                <?php if ($propPrice > 0): ?>
                                                <span style="font-weight:700; font-size:15px; color:#192a56;"><?= htmlspecialchars($currSymProfile . number_format($propPrice, 0)) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div style="margin-top:12px;">
                                                <a href="<?= $propLink ?>" class="btn btn-sm" style="background:#192a56; color:#ffffff; font-weight:600; padding:6px 14px; border-radius:4px; text-decoration:none; display:inline-block;">View Details</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No properties published by this member.</p>
                        <?php endif; ?>
                        <?php
                        $propFooterCode = trim((string)($propCat['profile_footer'] ?? ''));
                        if ($propFooterCode !== ''):
                        ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= renderProfileFooter($propFooterCode, $member ?? [], $w ?? [], $propCat ?? []) ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($classifiedsTabEnabled)): ?>
                    <!-- TAB: CLASSIFIEDS -->
                    <div class="tab-pane <?= $activeTabId === 'tab-classifieds' ? 'active' : '' ?>" id="tab-classifieds">
                        <?php if ($isTabRestrictedForGuest(6)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        if (!empty($clsCat['profile_header'])) {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($clsCat['profile_header'], $member ?? [], $w ?? [], $clsCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">' . htmlspecialchars($memberName . ' ' . ($clsCat['profile_tab'] ?? 'Classifieds')) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsClassifieds)): ?>
                            <?php
                            $clsLimit = (int)($clsCat['profile_per_page'] ?? 10);
                            if ($clsLimit <= 0) { $clsLimit = 10; }
                            $displayCls = array_slice($postsClassifieds, 0, $clsLimit);
                            $clsLoopTemplate = trim((string)($clsCat['profile_results_layout'] ?? ''));
                            if ($clsLoopTemplate !== ''):
                                foreach ($displayCls as $cls) {
                                    echo renderProfilePostLoopItem($clsLoopTemplate, $cls, $member ?? [], $clsCat ?? [], $w ?? []);
                                }
                            else:
                            ?>
                            <div class="row">
                                <?php foreach ($displayCls as $cls):
                                    $coverSrc = $resolveCoverPhoto($cls['cover_file'] ?? '', $cls['cover_orig'] ?? '');
                                    $clsDesc = $renderExcerpt($cls, 160);
                                ?>
                                <div class="col-sm-6">
                                    <div style="border:1px solid #e2e8f0; border-radius:6px; overflow:hidden; margin-bottom:16px;">
                                        <?php if ($coverSrc !== ''): ?>
                                        <img src="<?= htmlspecialchars($coverSrc) ?>" alt="<?= htmlspecialchars((string)($cls['group_name'] ?? 'Classified')) ?>" style="width:100%; height:200px; object-fit:cover;">
                                        <?php endif; ?>
                                        <div style="padding:14px;">
                                            <h4 style="margin:0 0 6px 0; font-weight:700; font-size:16px; color:#192a56;">
                                                <a href="<?= !empty($cls['group_filename']) ? htmlspecialchars(ltrim((string)$cls['group_filename'], '/')) : 'javascript:void(0)' ?>" style="color:#192a56; text-decoration:none;"><?= htmlspecialchars((string)($cls['group_name'] ?? '')) ?></a>
                                            </h4>
                                            <?php if (!empty($cls['post_location'])): ?>
                                            <div style="font-size:12px; color:#64748b; margin-bottom:8px;"><i class="fa fa-map-marker"></i> <?= htmlspecialchars((string)$cls['post_location']) ?></div>
                                            <?php endif; ?>
                                            <?php if ($clsDesc !== ''): ?>
                                            <p style="margin:0; font-size:13px; color:#475569;"><?= htmlspecialchars($clsDesc) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No classifieds published by this member.</p>
                        <?php endif; ?>
                        <?php if (!empty($clsCat['profile_footer'])): ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= $clsCat['profile_footer'] ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($videosTabEnabled)): ?>
                    <!-- TAB: VIDEOS -->
                    <div class="tab-pane <?= $activeTabId === 'tab-videos' ? 'active' : '' ?>" id="tab-videos">
                        <?php if ($isTabRestrictedForGuest(13)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        if (!empty($vidCat['profile_header'])) {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($vidCat['profile_header'], $member ?? [], $w ?? [], $vidCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">' . htmlspecialchars($memberName . ' ' . ($vidCat['profile_tab'] ?? 'Videos')) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsVideos)): ?>
                            <?php
                            $vidLimit = (int)($vidCat['profile_per_page'] ?? 10);
                            if ($vidLimit <= 0) { $vidLimit = 10; }
                            $displayVids = array_slice($postsVideos, 0, $vidLimit);
                            $vidLoopTemplate = trim((string)($vidCat['profile_results_layout'] ?? ''));
                            foreach ($displayVids as $vid):
                                $customVidHtml = renderProfilePostLoopItem($vidLoopTemplate, $vid, $member ?? [], $vidCat ?? [], $w ?? []);
                                if ($customVidHtml !== '') {
                                    echo $customVidHtml;
                                } else {
                                    $vidBody = $renderExcerpt($vid);
                            ?>
                                <div class="post-feed-card">
                                    <a href="<?= !empty($vid['post_filename']) ? htmlspecialchars(ltrim((string)$vid['post_filename'], '/')) : 'javascript:void(0)' ?>" class="post-feed-title"><?= htmlspecialchars((string)($vid['post_title'] ?? '')) ?></a>
                                    <div class="post-feed-meta"><i class="fa fa-video"></i> Video Post</div>
                                    <?php if ($vidBody !== ''): ?>
                                    <div class="post-feed-body"><?= htmlspecialchars($vidBody) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php
                                }
                            endforeach;
                            ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No videos published by this member.</p>
                        <?php endif; ?>
                        <?php if (!empty($vidCat['profile_footer'])): ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= $vidCat['profile_footer'] ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($productsTabEnabled)): ?>
                    <!-- TAB: PRODUCTS -->
                    <div class="tab-pane <?= $activeTabId === 'tab-products' ? 'active' : '' ?>" id="tab-products">
                        <?php if ($isTabRestrictedForGuest(11)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        if (!empty($prodCat['profile_header'])) {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($prodCat['profile_header'], $member ?? [], $w ?? [], $prodCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">' . htmlspecialchars($memberName . ' ' . ($prodCat['profile_tab'] ?? 'Products')) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsProducts)): ?>
                            <?php
                            $prodLimit = (int)($prodCat['profile_per_page'] ?? 10);
                            if ($prodLimit <= 0) { $prodLimit = 10; }
                            $displayProds = array_slice($postsProducts, 0, $prodLimit);
                            $prodLoopTemplate = trim((string)($prodCat['profile_results_layout'] ?? ''));
                            if ($prodLoopTemplate !== ''):
                                foreach ($displayProds as $prod) {
                                    echo renderProfilePostLoopItem($prodLoopTemplate, $prod, $member ?? [], $prodCat ?? [], $w ?? []);
                                }
                            else:
                            ?>
                            <div class="row">
                                <?php foreach ($displayProds as $prod):
                                    $coverSrc = $resolveCoverPhoto($prod['cover_file'] ?? '', $prod['cover_orig'] ?? '');
                                    $prodDesc = $renderExcerpt($prod, 160);
                                ?>
                                <div class="col-sm-6">
                                    <div style="border:1px solid #e2e8f0; border-radius:6px; overflow:hidden; margin-bottom:16px;">
                                        <?php if ($coverSrc !== ''): ?>
                                        <img src="<?= htmlspecialchars($coverSrc) ?>" alt="<?= htmlspecialchars((string)($prod['group_name'] ?? 'Product')) ?>" style="width:100%; height:200px; object-fit:cover;">
                                        <?php endif; ?>
                                        <div style="padding:14px;">
                                            <h4 style="margin:0 0 6px 0; font-weight:700; font-size:16px; color:#192a56;">
                                                <a href="<?= !empty($prod['group_filename']) ? htmlspecialchars(ltrim((string)$prod['group_filename'], '/')) : 'javascript:void(0)' ?>" style="color:#192a56; text-decoration:none;"><?= htmlspecialchars((string)($prod['group_name'] ?? '')) ?></a>
                                            </h4>
                                            <?php if ($prodDesc !== ''): ?>
                                            <p style="margin:0; font-size:13px; color:#475569;"><?= htmlspecialchars($prodDesc) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No products published by this member.</p>
                        <?php endif; ?>
                        <?php if (!empty($prodCat['profile_footer'])): ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= $prodCat['profile_footer'] ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($audioTabEnabled)): ?>
                    <!-- TAB: AUDIO -->
                    <div class="tab-pane <?= $activeTabId === 'tab-audio' ? 'active' : '' ?>" id="tab-audio">
                        <?php if ($isTabRestrictedForGuest(5)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        if (!empty($audCat['profile_header'])) {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($audCat['profile_header'], $member ?? [], $w ?? [], $audCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">' . htmlspecialchars($memberName . ' ' . ($audCat['profile_tab'] ?? 'Audio')) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsAudio)): ?>
                            <?php
                            $audLimit = (int)($audCat['profile_per_page'] ?? 10);
                            if ($audLimit <= 0) { $audLimit = 10; }
                            $displayAuds = array_slice($postsAudio, 0, $audLimit);
                            $audLoopTemplate = trim((string)($audCat['profile_results_layout'] ?? ''));
                            foreach ($displayAuds as $aud):
                                $customAudHtml = renderProfilePostLoopItem($audLoopTemplate, $aud, $member ?? [], $audCat ?? [], $w ?? []);
                                if ($customAudHtml !== '') {
                                    echo $customAudHtml;
                                } else {
                                    $audBody = $renderExcerpt($aud);
                            ?>
                                <div class="post-feed-card">
                                    <a href="<?= !empty($aud['post_filename']) ? htmlspecialchars(ltrim((string)$aud['post_filename'], '/')) : 'javascript:void(0)' ?>" class="post-feed-title"><?= htmlspecialchars((string)($aud['post_title'] ?? '')) ?></a>
                                    <div class="post-feed-meta"><i class="fa fa-music"></i> Audio Post</div>
                                    <?php if ($audBody !== ''): ?>
                                    <div class="post-feed-body"><?= htmlspecialchars($audBody) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php
                                }
                            endforeach;
                            ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No audio tracks published by this member.</p>
                        <?php endif; ?>
                        <?php if (!empty($audCat['profile_footer'])): ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= $audCat['profile_footer'] ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($digitalTabEnabled)): ?>
                    <!-- TAB: DIGITAL PRODUCTS -->
                    <div class="tab-pane <?= $activeTabId === 'tab-digital-products' ? 'active' : '' ?>" id="tab-digital-products">
                        <?php if ($isTabRestrictedForGuest(73)): ?>
                            <?= $renderTabMembersOnlyCard() ?>
                        <?php else: ?>
                        <?php
                        if (!empty($digCat['profile_header'])) {
                            echo '<div class="profile-tab-custom-header">' . renderProfileHeader($digCat['profile_header'], $member ?? [], $w ?? [], $digCat ?? []) . '</div>';
                        } else {
                            echo '<h2 class="profile-h2-heading">' . htmlspecialchars($memberName . ' ' . ($digCat['profile_tab'] ?? 'Digital Products')) . '</h2><hr style="margin: 10px 0 20px 0;">';
                        }
                        ?>
                        <?php if (!empty($postsDigital)): ?>
                            <?php
                            $digLimit = (int)($digCat['profile_per_page'] ?? 10);
                            if ($digLimit <= 0) { $digLimit = 10; }
                            $displayDigs = array_slice($postsDigital, 0, $digLimit);
                            $digLoopTemplate = trim((string)($digCat['profile_results_layout'] ?? ''));
                            $isDummyDigLoop = in_array(strtolower($digLoopTemplate), ['<h1>loop</h1>', 'loop', '<p>loop</p>'], true);

                            $renderedAnyDig = false;
                            if (!$isDummyDigLoop && $digLoopTemplate !== '') {
                                foreach ($displayDigs as $dig) {
                                    $customDigHtml = renderProfilePostLoopItem($digLoopTemplate, $dig, $member ?? [], $digCat ?? [], $w ?? []);
                                    if ($customDigHtml !== '' && !in_array(strtolower(trim(strip_tags($customDigHtml))), ['', 'loop'], true)) {
                                        echo $customDigHtml;
                                        $renderedAnyDig = true;
                                    }
                                }
                            }

                            if (!$renderedAnyDig):
                            ?>
                            <div class="row">
                                <?php foreach ($displayDigs as $dig):
                                    $coverSrc = $resolveCoverPhoto($dig['cover_file'] ?? '', $dig['cover_orig'] ?? '');
                                    $digDesc = $renderExcerpt($dig, 160);
                                    $digPrice = !empty($dig['property_price']) ? (float)$dig['property_price'] : (!empty($dig['post_price']) ? (float)$dig['post_price'] : 0);
                                    $digLink = !empty($dig['group_filename']) ? htmlspecialchars(ltrim((string)$dig['group_filename'], '/')) : (!empty($dig['post_filename']) ? htmlspecialchars(ltrim((string)$dig['post_filename'], '/')) : 'javascript:void(0)');
                                    $digTitle = (string)($dig['group_name'] ?? $dig['post_title'] ?? 'Digital Product');
                                ?>
                                <div class="col-sm-6">
                                    <div style="border:1px solid #e2e8f0; border-radius:6px; overflow:hidden; margin-bottom:20px; background:#ffffff; box-shadow:0 1px 3px rgba(0,0,0,0.05); display:flex; flex-direction:column;">
                                        <div style="position:relative; width:100%; height:200px; background:#f8fafc;">
                                            <?php if ($coverSrc !== ''): ?>
                                            <img src="<?= htmlspecialchars($coverSrc) ?>" alt="<?= htmlspecialchars($digTitle) ?>" style="width:100%; height:100%; object-fit:cover;">
                                            <?php else: ?>
                                            <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:#94a3b8; font-size:40px;"><i class="fa fa-download"></i></div>
                                            <?php endif; ?>
                                        </div>
                                        <div style="padding:16px; flex:1; display:flex; flex-direction:column;">
                                            <h4 style="margin:0 0 6px 0; font-weight:700; font-size:16px; line-height:1.3;">
                                                <a href="<?= $digLink ?>" style="color:#192a56; text-decoration:none;"><?= htmlspecialchars($digTitle) ?></a>
                                            </h4>
                                            <?php if ($digDesc !== ''): ?>
                                            <p style="margin:0 0 12px 0; font-size:13px; color:#475569; line-height:1.5; flex:1;"><?= htmlspecialchars($digDesc) ?></p>
                                            <?php endif; ?>
                                            <div style="display:flex; justify-content:space-between; align-items:center; padding-top:10px; border-top:1px solid #f1f5f9; margin-top:auto;">
                                                <?php if ($digPrice > 0): ?>
                                                <span style="font-weight:700; font-size:15px; color:#192a56;"><?= htmlspecialchars($currSymProfile . number_format($digPrice, 0)) ?></span>
                                                <?php else: ?>
                                                <span style="font-weight:700; font-size:13px; color:#10b981;">Free Download</span>
                                                <?php endif; ?>
                                                <a href="<?= $digLink ?>" class="btn btn-sm" style="background:#192a56; color:#ffffff; font-weight:600; padding:6px 14px; border-radius:4px; text-decoration:none;">View Details</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:14px;">No digital products published by this member.</p>
                        <?php endif; ?>
                        <?php if (!empty($digCat['profile_footer'])): ?>
                            <div class="profile-tab-custom-footer" style="margin-top:20px;"><?= $digCat['profile_footer'] ?></div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                </div>

            </div>

            <!-- Right Sidebar Column (col-md-4) -->
            <div class="col-md-4 col-sm-12" data-profile-sidebar="<?= htmlspecialchars($profileSidebarName) ?>" data-profile-ads="<?= $showProfileAds ? '1' : '0' ?>">
                
                <?php if ($canReceiveMessages): ?>
                <!-- Widget 1: Contact Member Form Card (Dynamic [form=bootstrap_get_match]) -->
                <div class="profile-sidebar-card" id="contact-sidebar-widget">
                    <h3 class="sidebar-card-title">Contact <?= htmlspecialchars($memberName) ?></h3>
                    
                    <?= renderBdFormShortcode('[form=bootstrap_get_match]', [
                        'action'               => 'api-contact-form.php',
                        'theme'                => 'sidebar',
                        'member'               => $member,
                        'member_id'            => $memberId,
                        'member_name'          => $memberName,
                        'member_location'      => trim($memberCity . ', ' . $memberState, ', '),
                        'member_category'      => $memberCategory,
                        'member_profession_id' => $memberProfessionId,
                        'display_map'          => $displayProfileMap,
                        'is_protected_access'  => $isProtectedAccess
                    ]) ?>
                </div>
                <?php endif; ?>

                <!-- Widget 2: Share This Page -->
                <div class="profile-sidebar-card">
                    <h4 class="sidebar-card-title"><i class="fa fa-share-alt" style="margin-right:6px;"></i> Share This Page</h4>
                    <div class="share-buttons-row">
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode('https://stitchshe.com/' . $memberFilename) ?>" target="_blank" class="share-btn share-facebook">
                            <i class="fab fa-facebook-f"></i> Facebook
                        </a>
                        <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?= urlencode('https://stitchshe.com/' . $memberFilename) ?>" target="_blank" class="share-btn share-linkedin">
                            <i class="fab fa-linkedin-in"></i> LinkedIn
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?= urlencode('https://stitchshe.com/' . $memberFilename) ?>" target="_blank" class="share-btn share-twitter">
                            <i class="fab fa-x-twitter"></i>
                        </a>
                        <a href="javascript:void(0)" onclick="navigator.clipboard.writeText(window.location.href); alert('Profile link copied to clipboard!');" class="share-btn share-link" title="Copy Link">
                            <i class="fa fa-link"></i>
                        </a>
                    </div>
                </div>

                <!-- Widget 3: Related Searches -->
                <?php if ($memberCategory): ?>
                <div class="profile-sidebar-card">
                    <h4 class="sidebar-card-title">Related Searches</h4>
                    <ul class="related-searches-list">
                        <li><a href="search_results.php?q=<?= urlencode($memberCategory) ?>">All <?= htmlspecialchars($memberCategory) ?></a></li>
                        <?php if ($showMemberAddress && $memberCity): ?><li><a href="search_results.php?q=<?= urlencode($memberCategory) ?>&location_value=<?= urlencode($memberCity) ?>"><?= htmlspecialchars($memberCategory) ?> in <?= htmlspecialchars($memberCity) ?></a></li><?php endif; ?>
                        <?php if ($showMemberAddress && $memberState): ?><li><a href="search_results.php?q=<?= urlencode($memberCategory) ?>&location_value=<?= urlencode($memberState) ?>"><?= htmlspecialchars($memberCategory) ?> in <?= htmlspecialchars($memberState) ?></a></li><?php endif; ?>
                        <?php if ($showMemberAddress && $memberCountry): ?><li><a href="search_results.php?q=<?= urlencode($memberCategory) ?>&location_value=<?= urlencode($memberCountry) ?>"><?= htmlspecialchars($memberCategory) ?> in <?= htmlspecialchars($memberCountry) ?></a></li><?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>

            </div>

        </div>

        <?php endif; ?>

    </div>

    <!-- Bottom Newsletter Bar Matching Reference Screenshot -->
    <div class="bottom-newsletter-strip">
        Join Our Newsletter &nbsp;&nbsp;&nbsp;&nbsp;|&nbsp;&nbsp;&nbsp;&nbsp; Click to Subscribe &nbsp;<i class="fa-solid fa-circle-chevron-right"></i>
    </div>

    <!-- Website Footer -->
    <?php if (empty($hideWebsiteFooter) && file_exists(__DIR__ . '/footer.php')): ?>
        <?php include __DIR__ . '/footer.php'; ?>
    <?php endif; ?>

    <!-- 7. Floating Chat Widget (Matching Screenshot 1, 2, 3, 4) -->
    <div class="floating-chat-bubble-container">
        <div class="floating-chat-pill">Chat with us 👋</div>
        <div class="floating-chat-icon-btn">
            <i class="bi bi-chat-fill"></i>
            <span class="floating-chat-badge">1</span>
        </div>
    </div>

    <?php if (!empty($member) && empty($isProfileRestricted) && !empty($canReceiveMessages) && empty($isProtectedAccess)): ?>
    <!-- Quote This Business Modal ([form=request_a_quote]) -->
    <div class="modal fade" id="quoteThisBusinessModal" tabindex="-1" role="dialog" aria-labelledby="quoteThisBusinessModalLabel">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="quoteThisBusinessModalLabel">Quote This Business - <?= htmlspecialchars($memberName) ?></h4>
                </div>
                <div class="modal-body" id="quoteModalFormWrapper">
                    <?= renderBdFormShortcode('[form=request_a_quote]', [
                        'action'               => 'api-contact-form.php',
                        'theme'                => 'page',
                        'member'               => $member,
                        'member_id'            => $memberId,
                        'member_name'          => $memberName,
                        'member_location'      => trim($memberCity . ', ' . $memberState, ', '),
                        'member_category'      => $memberCategory,
                        'member_profession_id' => $memberProfessionId,
                        'display_map'          => false,
                        'is_protected_access'  => $isProtectedAccess
                    ]) ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Google Maps Scripts & Interactive Helpers -->
    <script>
        var memberCoords = {
            lat: <?= (float)$memberLat ?>,
            lng: <?= (float)$memberLng ?>
        };
        var memberTitle = <?= json_encode($memberName) ?>;
        var memberAddress = <?= json_encode($memberAddress ? ($memberAddress . ', ' . $memberCity) : $memberCity) ?>;

        function initProfileMaps() {
            var mainMapEl = document.getElementById('profile-google-map');
            var miniMapEl = document.getElementById('sidebar-mini-map');

            if (typeof google === 'undefined' || typeof google.maps === 'undefined') {
                var q = encodeURIComponent(memberAddress + ', India');
                if (mainMapEl) mainMapEl.innerHTML = '<iframe width="100%" height="240" frameborder="0" style="border:0;" src="https://maps.google.com/maps?q=' + q + '&t=&z=14&ie=UTF8&iwloc=&output=embed" allowfullscreen></iframe>';
                if (miniMapEl) miniMapEl.innerHTML = '<iframe width="100%" height="140" frameborder="0" style="border:0;" src="https://maps.google.com/maps?q=' + q + '&t=&z=14&ie=UTF8&iwloc=&output=embed" allowfullscreen></iframe>';
                return;
            }

            try {
                // 1. Main Overview Map
                if (mainMapEl) {
                    var mainMap = new google.maps.Map(mainMapEl, {
                        zoom: 14,
                        center: memberCoords,
                        mapTypeId: google.maps.MapTypeId.ROADMAP,
                        scrollwheel: false,
                        streetViewControl: false,
                        mapTypeControl: false
                    });
                    new google.maps.Marker({
                        position: memberCoords,
                        map: mainMap,
                        title: memberTitle,
                        animation: google.maps.Animation.DROP
                    });
                }

                // 2. Sidebar Mini Map
                if (miniMapEl) {
                    var miniMap = new google.maps.Map(miniMapEl, {
                        zoom: 13,
                        center: memberCoords,
                        mapTypeId: google.maps.MapTypeId.ROADMAP,
                        scrollwheel: false,
                        disableDefaultUI: true
                    });
                    new google.maps.Marker({
                        position: memberCoords,
                        map: miniMap,
                        title: memberTitle
                    });
                }
            } catch (err) {
                console.error("Map load error:", err);
            }
        }

        function revealPhone(btn) {
            var phone = $(btn).attr('data-phone');
            if (phone) {
                $(btn).addClass('revealed').html('<a href="tel:' + phone + '" style="color:rgb(34, 34, 34); text-decoration:underline; font-weight:700;"><i class="fa fa-phone"></i> Call: ' + phone + '</a>');
            }
        }

        // Mobile Navigation Toggle (matching contact-us.php)
        var navToggleBtn = document.getElementById('mobileNavToggleBtn');
        var mobileNavMenu = document.getElementById('mobileNavMenu');
        if (navToggleBtn && mobileNavMenu) {
            navToggleBtn.addEventListener('click', function() {
                mobileNavMenu.classList.toggle('in');
            });
        }

        // Set origin URL dynamically
        var originInput = document.getElementById('url_origin_input');
        if (originInput) {
            originInput.value = window.location.href;
        }

        // AJAX Form Submission Handler for Dynamic Brilliant Directories Form
        var contactForm = document.getElementById('contactForm');
        var submitBtn = document.getElementById('contactSubmitBtn');
        var alertSuccess = document.getElementById('formAlertSuccess');
        var alertError = document.getElementById('formAlertError');
        var alertSuccessText = document.getElementById('formAlertSuccessText');
        var alertErrorText = document.getElementById('formAlertErrorText');

        if (contactForm) {
            contactForm.addEventListener('submit', function(e) {
                e.preventDefault();

                // Reset states
                if (alertSuccess) alertSuccess.style.display = 'none';
                if (alertError) alertError.style.display = 'none';
                var inputs = contactForm.querySelectorAll('.contact-input, .sidebar-form-input, .sidebar-form-textarea');
                inputs.forEach(function(el) { el.classList.remove('has-error'); el.style.borderColor = ''; });

                var isValid = true;
                var firstInvalid = null;
                var errorMessages = [];

                // Client-side required field check
                var requiredFields = contactForm.querySelectorAll('[data-required="1"], [required]');
                requiredFields.forEach(function(field) {
                    if (field.type === 'checkbox') {
                        if (!field.checked) {
                            isValid = false;
                            errorMessages.push('Please check the consent agreement to proceed.');
                            if (!firstInvalid) firstInvalid = field;
                        }
                    } else if (field.value.trim() === '') {
                        isValid = false;
                        field.classList.add('has-error');
                        field.style.borderColor = 'rgb(34, 34, 34)';
                        var labelEl = field.closest('.form-group') ? field.closest('.form-group').querySelector('label') : null;
                        if (!labelEl && field.id) {
                            labelEl = document.querySelector('label[for="' + field.id + '"]');
                        }
                        var fieldLabel = labelEl ? labelEl.textContent.replace('*', '').trim() : (field.getAttribute('name') || 'This field');
                        errorMessages.push('Please fill in "' + fieldLabel + '".');
                        if (!firstInvalid) firstInvalid = field;
                    } else if (field.type === 'email') {
                        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(field.value.trim())) {
                            isValid = false;
                            field.classList.add('has-error');
                            field.style.borderColor = 'rgb(34, 34, 34)';
                            errorMessages.push('Please enter a valid email address.');
                            if (!firstInvalid) firstInvalid = field;
                        }
                    }
                });

                // Custom validation rules configured via Form Builder
                var customValInputs = contactForm.querySelectorAll('[data-validate="1"]');
                customValInputs.forEach(function(el) {
                    var v = el.value ? el.value.trim() : '';
                    if (v === '') return;

                    var labelEl = el.closest('.form-group') ? el.closest('.form-group').querySelector('label') : null;
                    if (!labelEl && el.id) {
                        labelEl = document.querySelector('label[for="' + el.id + '"]');
                    }
                    var fieldLabel = labelEl ? labelEl.textContent.replace('*', '').trim() : (el.getAttribute('name') || 'Field');

                    var minLen = el.getAttribute('data-val-min-len');
                    var maxLen = el.getAttribute('data-val-max-len');
                    var lenMsg = el.getAttribute('data-val-len-msg');
                    if (minLen !== null && minLen !== '' && v.length < parseInt(minLen, 10)) {
                        isValid = false;
                        el.classList.add('has-error');
                        el.style.borderColor = 'rgb(34, 34, 34)';
                        errorMessages.push(lenMsg || ('Field "' + fieldLabel + '" must be at least ' + minLen + ' characters.'));
                        if (!firstInvalid) firstInvalid = el;
                    } else if (maxLen !== null && maxLen !== '' && v.length > parseInt(maxLen, 10)) {
                        isValid = false;
                        el.classList.add('has-error');
                        el.style.borderColor = 'rgb(34, 34, 34)';
                        errorMessages.push(lenMsg || ('Field "' + fieldLabel + '" cannot exceed ' + maxLen + ' characters.'));
                        if (!firstInvalid) firstInvalid = el;
                    }

                    var minNum = el.getAttribute('data-val-min-num');
                    var maxNum = el.getAttribute('data-val-max-num');
                    var numMsg = el.getAttribute('data-val-num-msg');
                    if ((minNum !== null && minNum !== '') || (maxNum !== null && maxNum !== '')) {
                        var num = parseFloat(v);
                        if (isNaN(num)) {
                            isValid = false;
                            el.classList.add('has-error');
                            el.style.borderColor = 'rgb(34, 34, 34)';
                            errorMessages.push(numMsg || ('Field "' + fieldLabel + '" must be a valid number.'));
                            if (!firstInvalid) firstInvalid = el;
                        } else if (minNum !== null && minNum !== '' && num < parseFloat(minNum)) {
                            isValid = false;
                            el.classList.add('has-error');
                            el.style.borderColor = 'rgb(34, 34, 34)';
                            errorMessages.push(numMsg || ('Value for "' + fieldLabel + '" must be at least ' + minNum + '.'));
                            if (!firstInvalid) firstInvalid = el;
                        } else if (maxNum !== null && maxNum !== '' && num > parseFloat(maxNum)) {
                            isValid = false;
                            el.classList.add('has-error');
                            el.style.borderColor = 'rgb(34, 34, 34)';
                            errorMessages.push(numMsg || ('Value for "' + fieldLabel + '" cannot exceed ' + maxNum + '.'));
                            if (!firstInvalid) firstInvalid = el;
                        }
                    }

                    var regexStr = el.getAttribute('data-val-regex');
                    var regexMsg = el.getAttribute('data-val-regex-msg');
                    if (regexStr) {
                        try {
                            var reg = new RegExp(regexStr);
                            if (!reg.test(v)) {
                                isValid = false;
                                el.classList.add('has-error');
                                el.style.borderColor = 'rgb(34, 34, 34)';
                                errorMessages.push(regexMsg || ('Field "' + fieldLabel + '" does not match required format.'));
                                if (!firstInvalid) firstInvalid = el;
                            }
                        } catch (err) {}
                    }
                });

                if (!isValid) {
                    if (alertError && alertErrorText) {
                        alertErrorText.innerHTML = errorMessages.join('<br>');
                        alertError.style.display = 'block';
                    }
                    if (firstInvalid) firstInvalid.focus();
                    return;
                }

                // Show loading spinner
                if (submitBtn) {
                    submitBtn.disabled = true;
                    var txtSpan = submitBtn.querySelector('.btn-text');
                    var spnSpan = submitBtn.querySelector('.btn-spinner');
                    if (txtSpan) txtSpan.style.display = 'none';
                    if (spnSpan) spnSpan.style.display = 'inline-block';
                }

                var formData = new FormData(contactForm);
                var targetUrl = contactForm.getAttribute('action') || 'api-contact-form.php';

                fetch(targetUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json'
                    }
                })
                .then(function(res) {
                    return res.json();
                })
                .then(function(data) {
                    if (data && data.status === 'success') {
                        if (alertSuccess && alertSuccessText) {
                            alertSuccessText.innerHTML = data.message || 'Thank you! Your message has been sent successfully.';
                            alertSuccess.style.display = 'block';
                            alertSuccess.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                        var locVal = contactForm.querySelector('[name="lead_location"]') ? contactForm.querySelector('[name="lead_location"]').value : '';
                        contactForm.reset();
                        if (locVal && contactForm.querySelector('[name="lead_location"]')) {
                            contactForm.querySelector('[name="lead_location"]').value = locVal;
                        }
                    } else {
                        if (alertError && alertErrorText) {
                            alertErrorText.innerHTML = (data && data.message) ? data.message : 'An error occurred while sending your message. Please try again.';
                            alertError.style.display = 'block';
                            alertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                    }
                })
                .catch(function(err) {
                    console.error('Submission error:', err);
                    if (alertError && alertErrorText) {
                        alertErrorText.innerHTML = 'Network error: could not connect to server. Please try again.';
                        alertError.style.display = 'block';
                    }
                })
                .finally(function() {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        var txtSpan = submitBtn.querySelector('.btn-text');
                        var spnSpan = submitBtn.querySelector('.btn-spinner');
                        if (txtSpan) txtSpan.style.display = 'inline-block';
                        if (spnSpan) spnSpan.style.display = 'none';
                    }
                });
            });
        }

        function scrollTabs(direction) {
            var tabList = document.getElementById('profileTabList');
            if (tabList) {
                tabList.scrollBy({ left: direction === 'left' ? -150 : 150, behavior: 'smooth' });
            }
        }

        $(document).ready(function() {
            setTimeout(initProfileMaps, 300);
        });

        // Dynamic "Click to Load More Results" for Specialists Tab
        (function() {
            var specialtiesTab = document.getElementById('tab-specialties');
            if (!specialtiesTab) return;

            var memberId = parseInt(specialtiesTab.getAttribute('data-member-id'), 10) || <?= (int)($member['id'] ?? 0) ?>;
            if (!memberId) return;

            var listContainer = document.getElementById('specialties-records-list');
            var loadMoreContainer = document.getElementById('specialties-load-more-container');
            var loadMoreBtn = document.getElementById('btn-load-more-specialties');
            var errorEl = document.getElementById('specialties-load-more-error');

            var apiBaseUrl = (window.location.pathname.indexOf('/CloneBD-Site-58413/') !== -1 ? '/CloneBD-Site-58413/api-categories.php' : 'api-categories.php');

            var profilePerPage = <?= (int)($specialtiesPostType['profile_per_page'] ?? 5) ?>;
            var currentOffset = 0;
            var totalRecords = 0;
            var isLoading = false;
            var loadedServiceIds = new Set();

            function registerInitialItems() {
                if (!listContainer) return;
                var items = listContainer.querySelectorAll('.specialties-table');
                items.forEach(function(item) {
                    var sId = item.getAttribute('data-service-id');
                    if (sId) {
                        loadedServiceIds.add(String(sId));
                    }
                });
                currentOffset = items.length;
            }

            // Append records while strictly avoiding duplicate display and preserving complete loop template HTML
            function appendRecords(records, htmlSnippet) {
                if (!listContainer) return;
                if (records && records.length > 0) {
                    records.forEach(function(rec) {
                        var sId = rec ? String(rec.service_id) : '';
                        if (sId && loadedServiceIds.has(sId)) {
                            return; // Skip duplicate record
                        }
                        if (sId) {
                            loadedServiceIds.add(sId);
                        }
                        if (rec.html) {
                            var tempDiv = document.createElement('div');
                            tempDiv.innerHTML = rec.html;
                            while (tempDiv.firstChild) {
                                listContainer.appendChild(tempDiv.firstChild);
                            }
                        }
                    });
                } else if (htmlSnippet) {
                    var tempDiv = document.createElement('div');
                    tempDiv.innerHTML = htmlSnippet;
                    while (tempDiv.firstChild) {
                        listContainer.appendChild(tempDiv.firstChild);
                    }
                }
            }

            function updateButtonVisibility(hasMore, offset, total) {
                if (!loadMoreContainer) return;
                var moreAvailable = hasMore;
                if (typeof moreAvailable === 'undefined') {
                    moreAvailable = (offset < total);
                }
                if (moreAvailable && total > offset) {
                    loadMoreContainer.style.display = 'block';
                } else {
                    loadMoreContainer.style.display = 'none';
                }
            }

            // Fetch specialist records through the API
            function fetchSpecialists(offset, isInitialLoad) {
                if (isLoading) return;
                isLoading = true;

                if (errorEl) {
                    errorEl.style.display = 'none';
                    errorEl.textContent = '';
                }

                if (!isInitialLoad && loadMoreBtn) {
                    loadMoreBtn.disabled = true;
                    loadMoreBtn.innerHTML = '<i class="fa fa-spinner fa-spin" style="margin-right: 8px;"></i> Loading...';
                }

                var url = apiBaseUrl + '?action=specialists&user_id=' + encodeURIComponent(memberId) + '&offset=' + encodeURIComponent(offset) + '&limit=' + encodeURIComponent(profilePerPage) + '&_t=' + Date.now();

                fetch(url)
                    .then(function(res) {
                        if (!res.ok) {
                            throw new Error('HTTP error ' + res.status);
                        }
                        return res.json();
                    })
                    .then(function(data) {
                        isLoading = false;
                        if (data.status !== 'success') {
                            throw new Error(data.message || 'API error');
                        }

                        // Dynamically update profile_per_page and total count from API
                        if (data.profile_per_page && data.profile_per_page > 0) {
                            profilePerPage = parseInt(data.profile_per_page, 10);
                        }
                        if (typeof data.total !== 'undefined') {
                            totalRecords = parseInt(data.total, 10);
                        }

                        if (isInitialLoad) {
                            // If initial server-rendered items are already present, do not wipe them
                            var initialItemCount = listContainer.querySelectorAll('.specialties-table').length;
                            if (initialItemCount === 0) {
                                if (data.records && data.records.length > 0) {
                                    loadedServiceIds.clear();
                                    listContainer.innerHTML = '';
                                    appendRecords(data.records, data.html);
                                    currentOffset = data.records.length;
                                } else if (data.total === 0) {
                                    listContainer.innerHTML = '<p id="no-specialties-msg" style="color:#64748b; font-size:14px; padding: 15px 0;">No specialties listed for this member.</p>';
                                    currentOffset = 0;
                                }
                            } else {
                                currentOffset = initialItemCount;
                            }
                        } else {
                            // On button click: append new records below existing records
                            appendRecords(data.records, data.html);
                            currentOffset += (data.count || (data.records ? data.records.length : 0));
                        }

                        // Update or hide button when all records are displayed
                        updateButtonVisibility(data.has_more, currentOffset, totalRecords);

                        if (!isInitialLoad && loadMoreBtn) {
                            loadMoreBtn.disabled = false;
                            loadMoreBtn.innerHTML = 'Click to Load More Results';
                        }
                    })
                    .catch(function(err) {
                        isLoading = false;
                        console.error('Error fetching specialists:', err);
                        if (!isInitialLoad && loadMoreBtn) {
                            loadMoreBtn.disabled = false;
                            loadMoreBtn.innerHTML = 'Click to Load More Results';
                        }
                        if (errorEl) {
                            errorEl.textContent = 'Unable to load more results. Please try again.';
                            errorEl.style.display = 'block';
                        }
                    });
            }

            // Click event listener on Load More button
            if (loadMoreBtn) {
                loadMoreBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    fetchSpecialists(currentOffset, false);
                });
            }

            // Click event delegation: Make each displayed category clickable with dynamic URLs
            $('#tab-specialties').on('click', '.specialty-name a, .specialty-name', function(e) {
                var $target = $(e.target);
                // Do not intercept if clicking the Request Information button or other links
                if ($target.closest('.specialty-link').length > 0) {
                    return;
                }
                var $link = $(this).is('a') ? $(this) : $(this).find('a').first();
                var catUrl = $link.attr('data-category-url') || $link.attr('href');
                if (catUrl && catUrl !== '#' && catUrl.indexOf('javascript:') === -1) {
                    e.preventDefault();
                    window.location.href = catUrl;
                }
            });

            // On page load: Fetch initial specialist data & profile_per_page dynamically via API
            $(document).ready(function() {
                registerInitialItems();
                fetchSpecialists(0, true);
            });
        })();

        // Standalone resilient tab switching for all profile tabs (Properties, Photo Albums, Events, etc.)
        var initialProfileTabId = '';
        function switchProfileTab(targetId, options) {
            if (!targetId || targetId === '#' || targetId.charAt(0) !== '#') return;
            var targetPane = document.querySelector('.profile-tab-pane-content .tab-pane' + targetId) || document.querySelector(targetId);
            if (!targetPane || !targetPane.classList.contains('tab-pane')) return;

            options = options || {};
            var historyMode = options.historyMode || 'push';

            // 1. Update tab navigation list active state
            var allTabLis = document.querySelectorAll('#profileTabList li');
            allTabLis.forEach(function(li) {
                li.classList.remove('active');
            });
            var activeLink = document.querySelector('#profileTabList a[href="' + targetId + '"]');
            if (activeLink) {
                var parentLi = activeLink.closest('li');
                if (parentLi) {
                    parentLi.classList.add('active');
                }
            }

            // 2. Hide all tab panes and show only the selected pane
            var allPanes = document.querySelectorAll('.profile-tab-pane-content .tab-pane, .tab-pane[id^="tab-"]');
            allPanes.forEach(function(p) {
                p.classList.remove('active');
                p.classList.remove('in');
                p.style.display = 'none';
            });
            targetPane.classList.add('active');
            targetPane.classList.add('in');
            targetPane.style.display = 'block';

            // 3. Update browser URL hash while preserving current profile pathname & query (avoids <base href> rewrite)
            if (historyMode !== 'none' && window.history) {
                var nextUrl = window.location.pathname + window.location.search + targetId;
                if (historyMode === 'push' && window.history.pushState) {
                    if (window.location.hash !== targetId) {
                        window.history.pushState({ profileTab: targetId }, '', nextUrl);
                    }
                } else if (historyMode === 'replace' && window.history.replaceState) {
                    window.history.replaceState({ profileTab: targetId }, '', nextUrl);
                }
            }

            // 4. Trigger maps if overview tab opened
            if (targetId === '#tab-overview' && typeof initProfileMaps === 'function') {
                setTimeout(initProfileMaps, 100);
            }
        }

        // Attach click, initial load, and Back/Forward history listeners for profile tabs
        document.addEventListener('DOMContentLoaded', function() {
            var activeDefaultPane = document.querySelector('.profile-tab-pane-content .tab-pane.active') || document.querySelector('.tab-pane[id^="tab-"].active');
            if (activeDefaultPane && activeDefaultPane.id) {
                initialProfileTabId = '#' + activeDefaultPane.id;
            } else {
                var firstTabLink = document.querySelector('#profileTabList a[href^="#"]');
                if (firstTabLink) {
                    initialProfileTabId = firstTabLink.getAttribute('href');
                }
            }

            var tabList = document.getElementById('profileTabList');
            if (tabList) {
                tabList.addEventListener('click', function(e) {
                    var link = e.target.closest('a[href^="#"]');
                    if (!link || !tabList.contains(link)) return;
                    e.preventDefault();
                    e.stopPropagation();
                    var targetId = link.getAttribute('href');
                    switchProfileTab(targetId, { historyMode: 'push' });
                });
            }

            // Handle URL hash on initial page load
            var hash = window.location.hash;
            var hashPane = (hash && hash.charAt(0) === '#') ? (document.querySelector('.profile-tab-pane-content .tab-pane' + hash) || document.querySelector('.tab-pane[id^="tab-"]' + hash)) : null;
            if (hashPane) {
                switchProfileTab(hash, { historyMode: 'replace' });
            } else if (initialProfileTabId && window.history && window.history.replaceState) {
                window.history.replaceState({ profileTab: initialProfileTabId }, '', window.location.pathname + window.location.search);
            }

            window.addEventListener('popstate', function(e) {
                var targetHash = (e.state && e.state.profileTab) ? e.state.profileTab : (window.location.hash || initialProfileTabId);
                if (targetHash) {
                    switchProfileTab(targetHash, { historyMode: 'none' });
                }
            });

            window.addEventListener('hashchange', function() {
                var targetHash = window.location.hash || initialProfileTabId;
                if (targetHash) {
                    switchProfileTab(targetHash, { historyMode: 'none' });
                }
            });
        });

        // Header user dropdown toggle
        document.addEventListener('DOMContentLoaded', function() {
            var dropdownBtn = document.getElementById('header_user_dropdown_btn');
            var dropdownMenu = document.getElementById('header_dropdown_menu');
            if (dropdownBtn && dropdownMenu) {
                dropdownBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var isOpen = dropdownMenu.classList.contains('active');
                    if (isOpen) {
                        dropdownMenu.classList.remove('active');
                        dropdownBtn.classList.remove('active');
                        dropdownBtn.setAttribute('aria-expanded', 'false');
                    } else {
                        dropdownMenu.classList.add('active');
                        dropdownBtn.classList.add('active');
                        dropdownBtn.setAttribute('aria-expanded', 'true');
                    }
                });
                dropdownMenu.addEventListener('click', function(e) { e.stopPropagation(); });
                document.addEventListener('click', function(e) {
                    if (!dropdownMenu.contains(e.target) && !dropdownBtn.contains(e.target)) {
                        dropdownMenu.classList.remove('active');
                        dropdownBtn.classList.remove('active');
                        dropdownBtn.setAttribute('aria-expanded', 'false');
                    }
                });
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape') {
                        dropdownMenu.classList.remove('active');
                        dropdownBtn.classList.remove('active');
                        dropdownBtn.setAttribute('aria-expanded', 'false');
                    }
                });
            }
        });
        // Scoped AJAX Submission Handler for Quote This Business Modal ([form=request_a_quote])
        (function() {
            var modalWrapper = document.getElementById('quoteModalFormWrapper');
            if (!modalWrapper) return;

            var quoteForm = modalWrapper.querySelector('form');
            if (!quoteForm) return;

            var qSubmitBtn = quoteForm.querySelector('#contactSubmitBtn, button[type="submit"], input[type="submit"]');
            var qAlertSuccess = quoteForm.querySelector('#formAlertSuccess');
            var qAlertError = quoteForm.querySelector('#formAlertError');
            var qAlertSuccessText = quoteForm.querySelector('#formAlertSuccessText');
            var qAlertErrorText = quoteForm.querySelector('#formAlertErrorText');
            var qOriginInput = quoteForm.querySelector('input[name="url_origin"]');
            if (qOriginInput) {
                qOriginInput.value = window.location.href;
            }

            quoteForm.addEventListener('submit', function(e) {
                e.preventDefault();

                if (qAlertSuccess) qAlertSuccess.style.display = 'none';
                if (qAlertError) qAlertError.style.display = 'none';
                var inputs = quoteForm.querySelectorAll('.contact-input, select, textarea');
                inputs.forEach(function(el) { el.classList.remove('has-error'); el.style.borderColor = ''; });

                var isValid = true;
                var firstInvalid = null;
                var errorMessages = [];

                var requiredFields = quoteForm.querySelectorAll('[data-required="1"], [required]');
                requiredFields.forEach(function(field) {
                    if (field.type === 'checkbox') {
                        if (!field.checked) {
                            isValid = false;
                            errorMessages.push('Please check the consent agreement to proceed.');
                            if (!firstInvalid) firstInvalid = field;
                        }
                    } else if (field.value.trim() === '') {
                        isValid = false;
                        field.classList.add('has-error');
                        field.style.borderColor = '#dc2626';
                        var labelEl = field.closest('.form-group') ? field.closest('.form-group').querySelector('label') : null;
                        if (!labelEl && field.id) {
                            labelEl = quoteForm.querySelector('label[for="' + field.id + '"]');
                        }
                        var fieldLabel = labelEl ? labelEl.textContent.replace('*', '').trim() : (field.getAttribute('name') || 'This field');
                        errorMessages.push('Please fill in "' + fieldLabel + '".');
                        if (!firstInvalid) firstInvalid = field;
                    } else if (field.type === 'email') {
                        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(field.value.trim())) {
                            isValid = false;
                            field.classList.add('has-error');
                            field.style.borderColor = '#dc2626';
                            errorMessages.push('Please enter a valid email address.');
                            if (!firstInvalid) firstInvalid = field;
                        }
                    }
                });

                if (!isValid) {
                    if (qAlertError && qAlertErrorText) {
                        qAlertErrorText.innerHTML = errorMessages.join('<br>');
                        qAlertError.style.display = 'block';
                        qAlertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                    if (firstInvalid) firstInvalid.focus();
                    return;
                }

                if (qSubmitBtn) {
                    qSubmitBtn.disabled = true;
                    var txtSpan = qSubmitBtn.querySelector('.btn-text');
                    var spnSpan = qSubmitBtn.querySelector('.btn-spinner');
                    if (txtSpan) txtSpan.style.display = 'none';
                    if (spnSpan) spnSpan.style.display = 'inline-block';
                }

                var formData = new FormData(quoteForm);
                var targetUrl = quoteForm.getAttribute('action') || 'api-contact-form.php';

                fetch(targetUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json'
                    }
                })
                .then(function(res) {
                    return res.json();
                })
                .then(function(data) {
                    if (data && data.status === 'success') {
                        if (qAlertSuccess && qAlertSuccessText) {
                            qAlertSuccessText.innerHTML = data.message || 'Thank you! Your quote request has been submitted successfully. We will get back to you shortly.';
                            qAlertSuccess.style.display = 'block';
                            qAlertSuccess.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                        quoteForm.reset();
                        if (qOriginInput) {
                            qOriginInput.value = window.location.href;
                        }
                    } else {
                        if (qAlertError && qAlertErrorText) {
                            qAlertErrorText.innerHTML = (data && data.message) ? data.message : 'An error occurred while submitting your quote request. Please try again.';
                            qAlertError.style.display = 'block';
                            qAlertError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                    }
                })
                .catch(function(err) {
                    console.error('Quote submission error:', err);
                    if (qAlertError && qAlertErrorText) {
                        qAlertErrorText.innerHTML = 'Network error: could not connect to server. Please try again.';
                        qAlertError.style.display = 'block';
                    }
                })
                .finally(function() {
                    if (qSubmitBtn) {
                        qSubmitBtn.disabled = false;
                        var txtSpan = qSubmitBtn.querySelector('.btn-text');
                        var spnSpan = qSubmitBtn.querySelector('.btn-spinner');
                        if (txtSpan) txtSpan.style.display = 'inline-block';
                        if (spnSpan) spnSpan.style.display = 'none';
                    }
                });
            });
        })();
    </script>
</body>
</html>
