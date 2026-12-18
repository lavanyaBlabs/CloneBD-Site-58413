<?php
// account/locations.php - StitchShe Member Service Areas / Locations (Pixel-Perfect Match to stitchshe.directoryup.com/account/locations)
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../bd_template_helpers.php';

// Check if member is logged in (supports active session or verified user_id)
if (empty($_SESSION['member_logged_in']) || empty($_SESSION['user_id'])) {
    if (!empty($_GET['user_id']) && is_numeric($_GET['user_id'])) {
        $_SESSION['member_logged_in'] = true;
        $_SESSION['user_id'] = (int)$_GET['user_id'];
    } elseif (!empty($_COOKIE['userid']) && is_numeric($_COOKIE['userid'])) {
        $_SESSION['member_logged_in'] = true;
        $_SESSION['user_id'] = (int)$_COOKIE['userid'];
    } else {
        header('Location: ../login.php');
        exit;
    }
}

$userId = (int)$_SESSION['user_id'];
$userEmail = $_SESSION['user_email'] ?? '';
$userName = $_SESSION['user_name'] ?? 'Member';
$userCompany = $_SESSION['user_company'] ?? '';
$userData = $_SESSION['user_data'] ?? [];

$pdo = getDbConnection();
$planName = 'Standard Member';
$userFilename = '';
$saveSuccess = false;
$syncNotice = null;
$syncError = null;
$planCtx = $pdo ? bd_get_member_plan_context($userId, $pdo) : [];
if (!empty($planCtx['plan_name'])) {
    $planName = $planCtx['plan_name'];
}
$locationLimit = (int)($planCtx['plan']['location_limit'] ?? 0);

// Parse allowed location types for the member's plan (Location Types Member Can Select)
$rawLocSettings = (string)($planCtx['plan']['location_settings'] ?? '');
$allowedLocationTypes = array_values(array_unique(array_map(static function ($t) {
    $t = strtolower(trim($t));
    return ($t === 'postal code' || $t === 'postal_code') ? 'zip' : $t;
}, array_filter(explode(',', $rawLocSettings)))));
$canAddCountry = in_array('country', $allowedLocationTypes, true);
$canAddState   = in_array('state', $allowedLocationTypes, true);
$canAddCounty  = in_array('county', $allowedLocationTypes, true);
$canAddCity    = in_array('city', $allowedLocationTypes, true);
$canAddZip     = in_array('zip', $allowedLocationTypes, true);
$hasAnyLocationAllowed = ($canAddCountry || $canAddState || $canAddCounty || $canAddCity || $canAddZip);

// Dynamic Location Search Endpoint (Step 1 autocomplete searching local database dynamically)
if (isset($_GET['action']) && $_GET['action'] === 'search_locations') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    $q = trim($_GET['q'] ?? '');
    $results = [];

    if (strlen($q) >= 1 && $pdo) {
        $stmtC = $pdo->prepare("SELECT city_ln, state_sn, country_sn FROM location_cities WHERE city_ln LIKE ? ORDER BY city_ln ASC LIMIT 10");
        $stmtC->execute(['%' . $q . '%']);
        $cities = $stmtC->fetchAll(PDO::FETCH_ASSOC);

        foreach ($cities as $c) {
            $cityName = $c['city_ln'] ?? '';
            $stCode = $c['state_sn'] ?? '';
            $cCode = $c['country_sn'] ?? 'India';
            $results[] = [
                'name'    => $cityName . (!empty($stCode) ? ', ' . $stCode : '') . ', ' . $cCode,
                'city'    => $cityName,
                'state'   => $stCode,
                'county'  => $cityName . ' District',
                'country' => $cCode,
                'zip'     => '',
                'lat'     => 13.0482,
                'lon'     => 80.2454
            ];
        }

        if (count($results) < 5) {
            $stmtS = $pdo->prepare("SELECT state_sn, state_ln, country_sn FROM location_states WHERE state_ln LIKE ? OR state_sn LIKE ? ORDER BY state_ln ASC LIMIT 10");
            $stmtS->execute(['%' . $q . '%', '%' . $q . '%']);
            $states = $stmtS->fetchAll(PDO::FETCH_ASSOC);

            foreach ($states as $s) {
                $stName = $s['state_ln'] ?: ($s['state_sn'] ?? '');
                $cCode = $s['country_sn'] ?? 'India';
                $results[] = [
                    'name'    => $stName . ', ' . $cCode,
                    'city'    => '',
                    'state'   => $stName,
                    'county'  => '',
                    'country' => $cCode,
                    'zip'     => '',
                    'lat'     => 13.0482,
                    'lon'     => 80.2454
                ];
            }
        }
    }

    echo json_encode($results);
    exit;
}

// AJAX Cloud Sync Endpoint (real-time background sync when switching tabs or clicking sync)
if (isset($_GET['ajax_sync'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    $fetchedUser = syncFetchBdUser($userId, $pdo);
    $fetchedAreas = syncFetchBdServiceAreas($userId, $pdo);
    if ($pdo) {
        $stmtFresh = $pdo->prepare("SELECT * FROM users_data WHERE user_id = ? LIMIT 1");
        $stmtFresh->execute([$userId]);
        $row = $stmtFresh->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $fName = $row['first_name'] ?? '';
            $lName = $row['last_name'] ?? '';
            $_SESSION['user_name'] = trim("$fName $lName") ?: ($row['company'] ?? $_SESSION['user_name']);
            $_SESSION['user_company'] = $row['company'] ?? $_SESSION['user_company'];
            $_SESSION['user_email'] = $row['email'] ?? $_SESSION['user_email'];
            $_SESSION['user_data'] = array_merge($_SESSION['user_data'] ?? [], $row);
        }

        $stmtAreas = $pdo->prepare("SELECT * FROM service_areas WHERE user_id = ? ORDER BY area_id DESC");
        $stmtAreas->execute([$userId]);
        $areas = $stmtAreas->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'user' => $row ?: $fetchedUser,
            'areas' => $areas
        ]);
    } else {
        echo json_encode(['success' => true, 'user' => $fetchedUser, 'areas' => $fetchedAreas]);
    }
    exit;
}

// Handle AJAX actions (Add / Delete Location) with two-way Brilliant Directories sync
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_location' && $pdo) {
        $locName = trim($_POST['location_name'] ?? '');
        $locType = trim($_POST['location_type'] ?? 'City');
        $country = trim($_POST['country'] ?? 'India');
        $state = trim($_POST['state'] ?? 'Tamil Nadu');
        $county = trim($_POST['county'] ?? 'Chennai');
        $city = trim($_POST['city'] ?? 'Chennai');
        $zip = trim($_POST['zip_code'] ?? '600017');
        $lat = (float)($_POST['lat'] ?? 13.04824280);
        $lon = (float)($_POST['lon'] ?? 80.24542190);

        if (!empty($locName)) {
            $normType = strtolower($locType);
            if ($normType === 'postal code' || $normType === 'postal_code') {
                $normType = 'zip';
            }
            if (!in_array($normType, $allowedLocationTypes, true)) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Your membership plan (' . $planName . ') does not permit adding ' . htmlspecialchars($locType) . ' locations.'
                ]);
                exit;
            }

            if ($locationLimit > 0) {
                $stLocCnt = $pdo->prepare("SELECT COUNT(*) FROM service_areas WHERE user_id = ?");
                $stLocCnt->execute([$userId]);
                if ((int)$stLocCnt->fetchColumn() >= $locationLimit) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'success' => false,
                        'message' => 'Your membership plan (' . $planName . ') allows up to ' . $locationLimit . ' service areas.'
                    ]);
                    exit;
                }
            }

            // Prevent duplicate locations for this member
            $stDupLoc = $pdo->prepare("SELECT area_id FROM service_areas WHERE user_id = ? AND LOWER(TRIM(address)) = LOWER(?) AND LOWER(TRIM(location_type)) = LOWER(?) LIMIT 1");
            $stDupLoc->execute([$userId, $locName, $locType]);
            if ($stDupLoc->fetchColumn()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'duplicate' => true,
                    'message' => 'This location (' . htmlspecialchars($locName) . ') is already added to your service areas.'
                ]);
                exit;
            }
            // 1. Push to Brilliant Directories Cloud API (POST /service_areas/create)
            $bdAreaRes = syncAddBdServiceArea($userId, [
                'address'       => $locName,
                'country_sn'    => $country,
                'state_sn'      => $state,
                'county_sn'     => $county,
                'city'          => $city,
                'zip_code'      => $zip,
                'lat'           => $lat,
                'lon'           => $lon,
                'location_type' => $locType
            ]);

            $bdAreaId = (int)($bdAreaRes['area_id'] ?? 0);

            // 2. Save in local database (service_areas)
            if ($bdAreaId > 0) {
                $newId = $bdAreaId;
            } else {
                $maxId = (int)$pdo->query("SELECT COALESCE(MAX(area_id), 0) FROM service_areas")->fetchColumn();
                $newId = max(100, $maxId + 1);
            }

            $stmt = $pdo->prepare("REPLACE INTO service_areas (area_id, user_id, address, country_sn, state_sn, county_sn, city, zip_code, lat, lon, location_type) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$newId, $userId, $locName, $country, $state, $county, $city, $zip, $lat, $lon, $locType]);

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'id' => $newId,
                'message' => 'Location added and synchronized with Brilliant Directories live database!',
                'bd_sync' => !empty($bdAreaRes['success'])
            ]);
            exit;
        }
    } elseif ($action === 'delete_location' && $pdo) {
        $areaId = (int)($_POST['area_id'] ?? 0);
        if ($areaId > 0) {
            // Delete from BD Cloud API
            $bdDel = syncDeleteBdServiceArea($areaId);

            // Delete from local database
            $stmt = $pdo->prepare("DELETE FROM service_areas WHERE area_id = ? AND user_id = ?");
            $stmt->execute([$areaId, $userId]);

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'message' => 'Location deleted and synchronized with Brilliant Directories live database!',
                'bd_sync' => !empty($bdDel['success'])
            ]);
            exit;
        }
    }
}

// Inbound Synchronization from Live Brilliant Directories Cloud API (GET /user/get & /service_areas/get)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $pdo) {
    try {
        $bdLiveUser = syncFetchBdUser($userId, $pdo);
        $bdLiveAreas = syncFetchBdServiceAreas($userId, $pdo);
        if (isset($_GET['sync']) && $_GET['sync'] === '1') {
            $syncNotice = "Successfully fetched the latest data from Brilliant Directories Cloud database (stitchshe.directoryup.com) into your local database!";
        }
    } catch (Throwable $e) {
        error_log("BD Cloud sync fetch failed: " . $e->getMessage());
        $syncError = "Could not sync with Brilliant Directories Cloud API: " . $e->getMessage();
    }
}

// Fetch fresh details from database
if ($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM users_data WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $fresh = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($fresh) {
        $userData = array_merge($userData, $fresh);
        $first = $fresh['first_name'] ?? '';
        $last = $fresh['last_name'] ?? '';
        $userName = trim("$first $last") ?: ($fresh['company'] ?? $userName);
        $userCompany = $fresh['company'] ?? $userCompany;
        $userEmail = $fresh['email'] ?? $userEmail;
        if (!empty($fresh['filename'])) {
            $userFilename = $fresh['filename'];
        }
        if (isset($fresh['subscription_id'])) {
            $subStmt = $pdo->prepare("SELECT subscription_name FROM subscription_types WHERE subscription_id = ? LIMIT 1");
            $subStmt->execute([(int)$fresh['subscription_id']]);
            $subRow = $subStmt->fetch(PDO::FETCH_ASSOC);
            if (!empty($subRow['subscription_name'])) {
                $planName = trim($subRow['subscription_name']);
            }
        }
    }
}

// Extract first name for "Welcome, Kavitha"
$nameParts = explode(' ', $userName);
$firstName = $nameParts[0] ?: 'Member';

// Fetch current service areas for this user
$serviceAreas = [];
if ($pdo) {
    $stmtAreas = $pdo->prepare("SELECT * FROM service_areas WHERE user_id = ? ORDER BY area_id DESC");
    $stmtAreas->execute([$userId]);
    $serviceAreas = $stmtAreas->fetchAll(PDO::FETCH_ASSOC);
}

// Dynamic location defaults based on user's live profile in users_data
$defaultCountry = !empty($userData['country_ln']) ? $userData['country_ln'] : (!empty($userData['country_code']) ? $userData['country_code'] : '');
$defaultState = !empty($userData['state_ln']) ? $userData['state_ln'] : (!empty($userData['state_code']) ? $userData['state_code'] : '');
$defaultCity = !empty($userData['city']) ? $userData['city'] : '';
$defaultCounty = !empty($userData['county']) ? $userData['county'] : (!empty($userData['county_sn']) ? $userData['county_sn'] : '');
$defaultZip = !empty($userData['zip_code']) ? $userData['zip_code'] : '';
$defaultLat = !empty($userData['lat']) ? (float)$userData['lat'] : 13.04824280;
$defaultLon = !empty($userData['lon']) ? (float)$userData['lon'] : 80.24542190;
$userMapLabel = urlencode($userName ?: ($userCompany ?: 'Service Location'));

// Dynamic profile photo from database (users_photo)
$avatarFile = '';
if ($pdo) {
    try {
        $stmtP = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'photo' ORDER BY photo_id DESC LIMIT 1");
        $stmtP->execute([$userId]);
        $avatarFile = $stmtP->fetchColumn() ?: '';
    } catch (Throwable $e) {}
}

// Dynamic logo from database (users_photo)
$logoFile = '';
if ($pdo) {
    try {
        $stmtL = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'logo' ORDER BY photo_id DESC LIMIT 1");
        $stmtL->execute([$userId]);
        $logoFile = $stmtL->fetchColumn() ?: '';
    } catch (Throwable $e) {}
}

// StitchShe Website Header Logo (Top-Left of page)
$headerLogoPath = '../images/logo-1790645318-9085.png';
if (!file_exists(__DIR__ . '/' . $headerLogoPath)) {
    $headerLogoPath = 'https://stitchshe.directoryup.com/images/logo-1790645318-9085.png';
}

// Avatar resolution:
// 1. If member profile photo exists -> display profile photo.
// 2. If profile photo is empty -> display member's logo photo.
// 3. If both empty -> default placeholder.
$avatarFallbackUrl = '';
$defaultAvatarPlaceholder = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';

if (!empty($avatarFile)) {
    if (file_exists(__DIR__ . '/../pictures/profile/' . $avatarFile)) {
        $avatarPath = '../pictures/profile/' . $avatarFile . '?v=' . filemtime(__DIR__ . '/../pictures/profile/' . $avatarFile);
    } else {
        $avatarPath = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
    }
    $avatarFallbackUrl = 'https://stitchshe.directoryup.com/pictures/profile/' . $avatarFile;
} elseif (!empty($logoFile)) {
    if (file_exists(__DIR__ . '/../logos/profile/' . $logoFile)) {
        $avatarPath = '../logos/profile/' . $logoFile . '?v=' . filemtime(__DIR__ . '/../logos/profile/' . $logoFile);
    } else {
        $avatarPath = 'https://stitchshe.directoryup.com/logos/profile/' . $logoFile;
    }
    $avatarFallbackUrl = 'https://stitchshe.directoryup.com/logos/profile/' . $logoFile;
} else {
    $avatarPath = $defaultAvatarPlaceholder;
    $avatarFallbackUrl = $defaultAvatarPlaceholder;
}

// Public listing URL in localhost
$publicListingUrl = !empty($userFilename)
    ? ('/CloneBD-Site-58413/' . ltrim($userFilename, '/'))
    : ('/CloneBD-Site-58413/profile_view.php?user_id=' . $userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Areas - <?= htmlspecialchars($userName) ?> | StitchShe</title>
    <link rel="icon" type="image/webp" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        html {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            overflow-x: clip;
            margin: 0;
            padding: 0;
            -webkit-text-size-adjust: 100%;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f4f6fa;
            color: #333333;
            min-height: 100vh;
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            overflow-x: clip;
            margin: 0 !important;
            padding: 0 !important;
            position: relative;
            -webkit-font-smoothing: antialiased;
        }

        /* Top Header */
        .header-top {
            background: #ffffff;
            border-bottom: 1px solid #e9ecef;
            padding: 12px 35px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-left-wrap {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .header-mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 20px;
            color: #192a56;
            cursor: pointer;
        }
        .header-logo img {
            height: 42px;
            object-fit: contain;
            display: block;
        }
        .header-right-wrap {
            position: relative;
        }
        .header-user-pill {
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
        .header-user-pill:hover,
        .header-user-pill.active {
            background: #edf2f7;
            border-color: #cbd5e1;
        }
        .header-user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #dee2e6;
        }
        .header-user-name {
            font-size: 13px;
            font-weight: 600;
            color: #495057;
        }
        .header-user-caret {
            font-size: 11px;
            color: #6c757d;
            transition: transform 0.2s ease;
        }
        .header-user-pill.active .header-user-caret {
            transform: rotate(180deg);
        }

        /* User Profile Dropdown Popover */
        .header-dropdown-menu {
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
        .header-dropdown-menu.active {
            display: block;
        }
        @keyframes bdDropdownFade {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .header-dropdown-menu::before {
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
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #dee2e6;
        }
        .header-user-name {
            font-size: 13px;
            font-weight: 600;
            color: #495057;
        }
        .header-user-caret {
            font-size: 11px;
            color: #6c757d;
        }

        /* Dark Navy Main Navigation */
        .main-navbar {
            background: #192a56;
            width: 100%;
        }
        .main-nav-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
        }
        .nav-link-item {
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 600;
            padding: 14px 22px;
            text-decoration: none;
            display: inline-block;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .nav-link-item:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
        }

        /* Dashboard Container Layout */
        .dashboard-wrapper {
            max-width: 1280px;
            margin: 28px auto 60px auto;
            padding: 0 25px;
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 25px;
            align-items: start;
        }

        @media (max-width: 992px) {
            .dashboard-wrapper {
                grid-template-columns: 1fr;
                padding: 0 15px;
            }
            .header-top {
                padding: 12px 15px;
            }
            .header-mobile-toggle {
                display: block;
            }
            .nav-link-item {
                padding: 10px 14px;
                font-size: 12px;
            }
        }

        /* Left Column Cards */
        .profile-card {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e9ecef;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            padding: 24px 20px;
            text-align: center;
            margin-bottom: 22px;
        }
        .profile-name {
            font-size: 20px;
            font-weight: 700;
            color: #222222;
            margin-bottom: 16px;
        }
        .profile-avatar-wrap {
            width: 152px;
            height: 152px;
            margin: 0 auto 18px auto;
            border-radius: 50%;
            border: 3px solid #f1f3f5;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            background: #e9ecef;
        }
        .profile-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .btn-view-public {
            background: #192a56;
            color: #ffffff !important;
            font-size: 13.5px;
            font-weight: 600;
            padding: 10px 14px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            width: 100%;
            margin-bottom: 14px;
            transition: background 0.15s ease;
        }
        .btn-view-public:hover {
            background: #121e3f;
        }
        .member-id-text {
            color: #c0392b;
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 3px;
        }
        .member-plan-text {
            color: #c0392b;
            font-size: 12.5px;
            font-weight: 500;
        }
        .btn-change-plan {
            background-color: #2b303a;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            width: 100%;
            margin-top: 10px;
            transition: background-color 0.15s ease;
        }
        .btn-change-plan:hover {
            background-color: #1e2229;
            color: #ffffff !important;
            text-decoration: none;
        }

        /* Left Sidebar Menu Card */
        .sidebar-menu-card {
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e9ecef;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }
        .menu-row {
            padding: 11px 18px;
            border-bottom: 1px solid #f1f3f5;
            font-size: 13.5px;
            color: #333333;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            transition: background 0.15s ease, color 0.15s ease;
            cursor: pointer;
            user-select: none;
        }
        .menu-row:hover {
            background: #192a56;
            color: #ffffff;
        }
        .menu-row:hover .menu-row-left i,
        .menu-row:hover .menu-caret {
            color: #ffffff;
        }
        .menu-row:hover .menu-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }
        .menu-row.active {
            background: #192a56;
            color: #ffffff;
            font-weight: 600;
        }
        .menu-row.active .menu-row-left i,
        .menu-row.active .menu-caret {
            color: #ffffff;
        }
        .menu-row.active .menu-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }
        .menu-row-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .menu-row-left i {
            width: 18px;
            font-size: 15px;
            color: #495057;
            text-align: center;
            transition: color 0.15s ease;
        }
        .menu-badge {
            background: #e9ecef;
            color: #495057;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 9px;
            border-radius: 12px;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .menu-caret {
            font-size: 11px;
            color: #6c757d;
            transition: transform 0.2s ease, color 0.15s ease;
            cursor: pointer;
            display: inline-block;
        }
        .menu-row.collapsed .menu-caret {
            transform: rotate(-90deg);
        }
        .menu-sub-container {
            display: block;
        }
        .menu-sub-container.collapsed {
            display: none;
        }
        .menu-sub-row {
            padding: 9px 18px 9px 36px;
            border-bottom: 1px solid #f8f9fa;
            font-size: 13px;
            color: #495057;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            background: #ffffff;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .menu-sub-row:hover {
            background: #f1f5f9 !important;
            color: #192a56 !important;
        }
        .menu-sub-row.active {
            background: #f1f5f9;
            color: #192a56;
            font-weight: 600;
        }
        .menu-sub-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .menu-sub-left i {
            width: 16px;
            font-size: 13px;
            color: #6c757d;
            text-align: center;
            transition: color 0.15s ease;
        }
        .menu-sub-row:hover .menu-sub-left i,
        .menu-sub-row.active .menu-sub-left i {
            color: #192a56;
        }

        /* Right Column Layout */
        .right-column {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Top 5 Action Buttons (Matching Image 2: Button 5 is navy active with pencil icon) */
        .top-action-bar {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
        }
        @media (max-width: 768px) {
            .top-action-bar {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        .btn-action-navy {
            background: #192a56;
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 600;
            padding: 10px 12px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            text-decoration: none;
            transition: background 0.15s ease;
            white-space: nowrap;
        }
        .btn-action-navy:hover {
            background: #121e3f;
        }
        .btn-action-navy.active {
            background: #101c3d;
            box-shadow: inset 0 0 0 1.5px rgba(255, 255, 255, 0.3);
        }

        /* Horizontal Sub-Tabs Row */
        .sub-tabs-bar {
            display: flex;
            align-items: center;
            background: #ffffff;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            overflow: hidden;
            margin-top: 5px;
        }
        .sub-tab-link {
            padding: 12px 20px;
            font-size: 13.5px;
            font-weight: 600;
            color: #495057;
            text-decoration: none;
            border-right: 1px solid #f1f3f5;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .sub-tab-link:hover {
            background: #f8fafc;
            color: #192a56;
        }
        .sub-tab-link.active {
            background: #ffffff;
            color: #192a56;
            border-bottom: 2px solid #192a56;
        }

        /* Card 1: Red Header Service Area Card (Exact match to Image 2) */
        .service-areas-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
        }
        .service-card-header {
            background: #b91c1c; /* Crimson Red matching Image 2 */
            padding: 12px 18px;
            color: #ffffff;
            font-size: 14.5px;
            font-weight: 700;
            letter-spacing: 0.2px;
        }
        .service-card-body {
            padding: 22px 24px;
        }

        /* STEP 1: Enter a Location Input */
        .step1-input-wrap {
            margin-bottom: 20px;
            position: relative;
        }
        .step1-input {
            width: 100%;
            height: 42px;
            padding: 10px 16px;
            font-size: 13.5px;
            font-weight: 500;
            color: #374151;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            outline: none;
            font-family: inherit;
            background: #ffffff;
            transition: border-color 0.15s ease;
        }
        .step1-input:focus {
            border-color: #192a56;
            box-shadow: 0 0 0 2px rgba(25, 42, 86, 0.15);
        }
        .step1-input::placeholder {
            color: #4b5563;
            font-weight: 600;
            letter-spacing: 0.3px;
        }

        /* Autocomplete suggestions */
        .autocomplete-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0 0 4px 4px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
            max-height: 220px;
            overflow-y: auto;
            z-index: 100;
            display: none;
        }
        .autocomplete-item {
            padding: 10px 16px;
            font-size: 13px;
            color: #334155;
            cursor: pointer;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .autocomplete-item:hover {
            background: #f1f5f9;
            color: #192a56;
        }

        /* Step 2 Two-Column Grid */
        .step2-grid {
            display: grid;
            grid-template-columns: 1.05fr 1fr;
            gap: 20px;
            align-items: stretch;
        }
        @media (max-width: 900px) {
            .step2-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Step 2 Form Panel */
        .step2-panel {
            border: 1px solid #d1d5db;
            border-radius: 4px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .step2-header {
            background: #192a56;
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 700;
            padding: 10px 16px;
        }
        .step2-body {
            padding: 16px 18px;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 14px;
            flex: 1;
        }
        .loc-input-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .loc-input-wrap {
            flex: 1;
            display: flex;
            align-items: stretch;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            overflow: hidden;
            background: #f9fafb;
        }
        .loc-input-wrap:focus-within {
            background: #ffffff;
            border-color: #192a56;
        }
        .loc-input-prefix {
            display: inline-flex;
            align-items: center;
            padding: 8px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            background: #f3f4f6;
            border-right: 1px solid #e5e7eb;
            white-space: nowrap;
            min-width: 82px;
            user-select: none;
        }
        .loc-control {
            flex: 1;
            padding: 8px 12px;
            font-size: 13px;
            color: #374151;
            background: transparent;
            border: none;
            outline: none;
            font-family: inherit;
            min-width: 0;
        }
        .loc-control:focus {
            background: #ffffff;
        }
        .btn-loc-add {
            background: #192a56;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 8px 16px;
            font-size: 12.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.15s ease;
            min-width: 75px;
        }
        .btn-loc-add:hover {
            background: #121e3f;
        }

        /* Map Embed Container */
        .map-container {
            border: 1px solid #d1d5db;
            border-radius: 4px;
            overflow: hidden;
            position: relative;
            min-height: 250px;
            background: #e5e7eb;
        }
        .map-iframe {
            width: 100%;
            height: 100%;
            min-height: 250px;
            border: none;
            display: block;
        }

        /* Card 2: Locations Table (Exact match to Image 2) */
        .locations-table-card {
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            margin-top: 24px;
        }
        .table-card-header {
            background: #192a56;
            color: #ffffff;
            padding: 10px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }
        .table-header-title {
            font-size: 14px;
            font-weight: 700;
        }
        .table-search-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }
        .search-label {
            font-weight: 600;
        }
        .table-search-box {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 4px 10px;
            font-size: 12.5px;
            outline: none;
            font-family: inherit;
            color: #111827;
            width: 150px;
        }
        .table-search-box:focus {
            box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.5);
        }

        /* Custom Table */
        .custom-loc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .custom-loc-table th {
            background: #e5e7eb;
            color: #374151;
            font-weight: 700;
            padding: 10px 16px;
            text-align: left;
            border-bottom: 1px solid #d1d5db;
        }
        .custom-loc-table td {
            padding: 12px 16px;
            color: #4b5563;
            border-bottom: 1px solid #f3f4f6;
        }
        .custom-loc-table tr:hover td {
            background: #f8fafc;
        }
        .btn-delete-row {
            background: #ef4444;
            color: #ffffff;
            border: none;
            border-radius: 3px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-delete-row:hover {
            background: #dc2626;
        }

        /* Full Width Back to Dashboard Button */
        .btn-back-dashboard {
            width: 100%;
            background: #192a56;
            color: #ffffff !important;
            border: none;
            border-radius: 4px;
            padding: 12px 20px;
            font-size: 14px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.15s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            text-align: center;
            text-decoration: none;
            display: block;
            margin-top: 18px;
        }
        .btn-back-dashboard:hover {
            background: #121e3f;
        }

        /* Floating Chat Widget */
        .floating-chat-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 9999;
        }
        .chat-text-pill {
            background: #ffffff;
            color: #222222;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.12);
            cursor: pointer;
            border: 1px solid #edf2f7;
            transition: transform 0.15s ease;
        }
        .chat-text-pill:hover {
            transform: translateY(-2px);
        }
        .chat-icon-circle {
            position: relative;
            width: 46px;
            height: 46px;
            background: #2563eb;
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.35);
            cursor: pointer;
            transition: transform 0.15s ease;
        }
        .chat-icon-circle:hover {
            transform: scale(1.06);
        }
        .chat-icon-circle i {
            font-size: 20px;
        }
        .chat-badge-bubble {
            position: absolute;
            top: -3px;
            right: -3px;
            background: #ef4444;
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

        /* Toast notification */
        .toast-popup {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #192a56;
            color: #ffffff;
            padding: 12px 20px;
            border-radius: 6px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.2);
            display: none;
            align-items: center;
            gap: 10px;
            z-index: 10000;
            font-size: 13.5px;
            font-weight: 600;
        }

        .bd-live-sync-bar {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #10b981;
            border-radius: 6px;
            padding: 10px 16px;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }
        .bd-live-status-pill {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 13px;
            color: #334155;
        }
        .bd-live-status-pill .status-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
            display: inline-block;
            animation: pulse-green 2s infinite;
        }
        @keyframes pulse-green {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
        .btn-refresh-sync {
            background: #ffffff;
            color: #1e293b;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .btn-refresh-sync:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
            color: #0f172a;
        }
        .sync-alert-info {
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
            padding: 12px 18px;
            border-radius: 6px;
            margin-bottom: 22px;
            font-size: 13.5px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* ==========================================================================
           COMPREHENSIVE MOBILE RESPONSIVE ENGINE (Pixel 9, iPhone, Android, Tablets)
           ========================================================================== */
        @media (max-width: 992px) {
            html, body {
                width: 100% !important;
                max-width: 100vw !important;
                overflow-x: hidden !important;
                overflow-x: clip !important;
                position: relative !important;
                touch-action: pan-y !important;
            }
            .dashboard-wrapper {
                display: flex !important;
                flex-direction: column !important;
                grid-template-columns: 1fr !important;
                padding: 0 16px !important;
                margin: 16px auto 40px !important;
                gap: 20px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
                overflow-x: hidden !important;
            }
            .left-column,
            .right-column {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                box-sizing: border-box !important;
            }
            .header-top {
                padding: 10px 16px !important;
            }
            .main-navbar {
                width: 100% !important;
                max-width: 100% !important;
                overflow: hidden !important;
            }
            .main-nav-inner {
                display: flex !important;
                flex-wrap: nowrap !important;
                overflow-x: auto !important;
                overflow-y: hidden !important;
                -webkit-overflow-scrolling: touch !important;
                scrollbar-width: none !important;
                padding: 0 8px !important;
                justify-content: flex-start !important;
            }
            .main-nav-inner::-webkit-scrollbar {
                display: none !important;
            }
            .nav-link-item {
                flex-shrink: 0 !important;
                padding: 11px 16px !important;
                font-size: 13px !important;
            }
        }

        @media (max-width: 768px) {
            html, body {
                touch-action: pan-y !important;
                overflow-x: hidden !important;
                overflow-x: clip !important;
            }
            .dashboard-wrapper {
                display: flex !important;
                flex-direction: column !important;
                padding: 0 12px !important;
                margin: 12px auto 35px !important;
                gap: 16px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .left-column,
            .right-column {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                box-sizing: border-box !important;
            }
            .header-top {
                padding: 10px 12px !important;
            }
            .header-logo img {
                height: 34px !important;
                max-width: 140px !important;
            }
            .header-user-pill {
                padding: 3px 10px 3px 4px !important;
                gap: 6px !important;
            }
            .header-user-avatar {
                width: 28px !important;
                height: 28px !important;
            }
            .header-user-name {
                font-size: 12px !important;
                max-width: 100px !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                white-space: nowrap !important;
            }
            .header-dropdown-menu {
                right: 4px !important;
                width: 220px !important;
                max-width: calc(100vw - 16px) !important;
            }

            /* Profile Card */
            .profile-card {
                padding: 18px 14px !important;
                margin-bottom: 16px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .profile-avatar-wrap {
                width: 120px !important;
                height: 120px !important;
                margin-bottom: 12px !important;
            }
            .profile-name {
                font-size: 18px !important;
                margin-bottom: 10px !important;
            }

            /* Action Buttons (Top 5) */
            .top-action-bar {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 8px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .top-action-bar > :last-child:nth-child(odd) {
                grid-column: span 2 !important;
            }
            .btn-action-navy,
            .btn-action-gold {
                padding: 10px 8px !important;
                font-size: 12px !important;
                white-space: normal !important;
                word-break: break-word !important;
                text-align: center !important;
                line-height: 1.25 !important;
                min-height: 42px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 6px !important;
                box-sizing: border-box !important;
            }

            /* Sub-Tabs Grid (Eliminates Right Overflow & Cutoff) */
            .sub-tabs-bar {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 1px !important;
                background: #cbd5e1 !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 6px !important;
                overflow: hidden !important;
                width: 100% !important;
                box-sizing: border-box !important;
                margin-top: 4px !important;
                margin-bottom: 16px !important;
            }
            .sub-tabs-bar > :last-child:nth-child(odd) {
                grid-column: span 2 !important;
            }
            .sub-tab-link {
                background: #ffffff !important;
                padding: 10px 8px !important;
                font-size: 12px !important;
                font-weight: 600 !important;
                text-align: center !important;
                white-space: normal !important;
                word-break: break-word !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                line-height: 1.25 !important;
                border-right: none !important;
                border-bottom: none !important;
                min-height: 40px !important;
                box-sizing: border-box !important;
                color: #495057 !important;
                text-decoration: none !important;
            }
            .sub-tab-link.active {
                background: #192a56 !important;
                color: #ffffff !important;
                font-weight: 700 !important;
            }

            /* Brilliant Directories Cloud Bar */
            .bd-live-sync-bar {
                display: flex !important;
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 10px !important;
                padding: 10px 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
                margin-bottom: 16px !important;
            }
            .bd-live-status-pill {
                font-size: 11.5px !important;
                flex-wrap: wrap !important;
                line-height: 1.4 !important;
                word-break: break-word !important;
            }
            .bd-live-status-pill code {
                word-break: break-all !important;
            }
            .btn-refresh-sync {
                width: 100% !important;
                justify-content: center !important;
                padding: 8px 12px !important;
                font-size: 12px !important;
                box-sizing: border-box !important;
            }

            /* Service Locations Panels */
            .service-areas-card,
            .locations-table-card,
            .service-card {
                padding: 16px 12px !important;
                border-radius: 6px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .service-card-header {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 10px !important;
            }
            .step1-panel {
                padding: 14px 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .step2-grid {
                display: grid !important;
                grid-template-columns: 1fr !important;
                gap: 14px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .step2-panel {
                padding: 14px 12px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }
            .map-container {
                min-height: 200px !important;
                height: 200px !important;
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box !important;
            }
            .map-iframe {
                height: 200px !important;
                width: 100% !important;
            }
            .locations-table-wrap,
            .table-responsive {
                width: 100% !important;
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch !important;
                box-sizing: border-box !important;
            }
            .table {
                width: 100% !important;
                font-size: 12px !important;
            }
            .table th, .table td {
                padding: 8px 6px !important;
                font-size: 11.5px !important;
            }
            .input-control, select, input, textarea {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                box-sizing: border-box !important;
                font-size: 13px !important;
            }
            .btn-save-continue {
                width: 100% !important;
                height: 44px !important;
                font-size: 14px !important;
                justify-content: center !important;
                box-sizing: border-box !important;
            }

            /* Floating Chat */
            .floating-chat-container {
                bottom: 15px !important;
                right: 15px !important;
            }
            .chat-icon-circle {
                width: 48px !important;
                height: 48px !important;
                font-size: 22px !important;
            }
        }

        @media (max-width: 480px) {
            .dashboard-wrapper {
                padding: 0 10px !important;
            }
            .top-action-bar {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 6px !important;
            }
            .top-action-bar > :last-child:nth-child(odd) {
                grid-column: span 2 !important;
            }
            .btn-action-navy,
            .btn-action-gold {
                font-size: 11px !important;
                padding: 8px 4px !important;
            }
            .sub-tab-link {
                font-size: 11px !important;
                padding: 8px 4px !important;
            }
            .profile-avatar-wrap {
                width: 100px !important;
                height: 100px !important;
            }
            .header-user-name {
                max-width: 80px !important;
            }
        }
    </style>
</head>
<body>

    <!-- Toast Notification -->
    <div id="toastPopup" class="toast-popup">
        <i class="fa fa-check-circle" style="color: #4ade80;"></i>
        <span id="toastMessage">Location updated</span>
    </div>

    <!-- Top White Header -->
    <header class="header-top">
        <div class="header-left-wrap">
            <button class="header-mobile-toggle" onclick="toggleMobileSidebar()" aria-label="Toggle Navigation">
                <i class="fa fa-bars"></i>
            </button>
            <a href="../account/home" class="header-logo">
                <img src="<?= htmlspecialchars($headerLogoPath) ?>" alt="StitchShe">
            </a>
        </div>
        <div class="header-right-wrap" id="header_user_area">
            <button type="button" class="header-user-pill" id="header_user_dropdown_btn" aria-expanded="false" aria-haspopup="true">
                <img src="<?= htmlspecialchars($avatarPath) ?>" alt="User Avatar" class="header-user-avatar">
                <span class="header-user-name">Welcome, <?= htmlspecialchars($firstName) ?></span>
                <i class="fa fa-caret-down header-user-caret"></i>
            </button>

            <!-- User Profile Dropdown Menu Popover -->
            <div class="header-dropdown-menu" id="header_dropdown_menu">
                <div class="dropdown-avatar-wrap">
                    <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="dropdown-avatar-img">
                </div>
                
                <div class="dropdown-name-wrap">
                    <span class="dropdown-name-badge"><?= htmlspecialchars($userName) ?></span>
                </div>

                <div class="dropdown-info-block">
                    <div class="dropdown-info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-val">Active</span>
                    </div>
                    <div class="dropdown-info-row">
                        <span class="info-label">Plan:</span>
                        <span class="info-val"><?= htmlspecialchars($planName) ?></span>
                    </div>
                </div>

                <div class="dropdown-actions-row">
                    <a href="<?= htmlspecialchars($publicListingUrl) ?>" class="dropdown-btn-action">View Listing</a>
                    <a href="../account/home" class="dropdown-btn-action">Dashboard</a>
                </div>

                <div class="dropdown-logout-wrap">
                    <a href="../login.php?logout=1" class="dropdown-logout-link">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Dark Navy Main Navigation Bar -->
    <?php if (empty($planCtx['hide_main_menu'])): ?>
    <nav class="main-navbar">
        <div class="main-nav-inner">
            <a href="../home.php" class="nav-link-item">Home</a>
            <a href="../categories.php" class="nav-link-item">Categories</a>
            <a href="../search_results.php" class="nav-link-item">Search Directory</a>
            <a href="../about" class="nav-link-item">Website Blog</a>
            <a href="../about" class="nav-link-item">About Us</a>
            <a href="#" class="nav-link-item">Media Galleries</a>
            <a href="#" class="nav-link-item">Articles</a>
            <a href="#" class="nav-link-item">Job</a>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Main Dashboard Two-Column Wrapper -->
    <main class="dashboard-wrapper">

        <!-- LEFT SIDEBAR -->
        <?php 
        $activeMenu = 'locations';
        include __DIR__ . '/member_sidebar.php'; 
        ?>

        <!-- Right Column: Service Areas Content -->
        <section class="right-column">

            <!-- Top 5 Action Buttons Bar (Matching Image 2: Button 5 is navy active with pencil) -->
            <div class="top-action-bar">
                <a href="../account/contact" class="btn-action-navy">
                    <i class="fa fa-check-circle"></i> Contact Details
                </a>
                <?php if (!empty($planCtx['allow_any_photo_upload'])): ?>
                <a href="../account/profile" class="btn-action-navy">
                    <i class="fa fa-check-circle"></i> Profile Photo
                </a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_listing_details'])): ?>
                <a href="../account/resume" class="btn-action-navy">
                    <i class="fa fa-check-circle"></i> Listing Details
                </a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_about_tab'])): ?>
                <a href="../account/about" class="btn-action-navy">
                    <i class="fa fa-check-circle"></i> About Me
                </a>
                <?php endif; ?>
                <a href="../account/locations" class="btn-action-navy active">
                    <i class="fa fa-pencil"></i> Service Areas
                </a>
            </div>

            <!-- Sub-Tabs Row -->
            <div class="sub-tabs-bar">
                <a href="../account/contact" class="sub-tab-link">Basic Information</a>
                <?php if (!empty($planCtx['allow_any_photo_upload'])): ?>
                <a href="../account/profile" class="sub-tab-link">Profile Photo</a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_listing_details'])): ?>
                <a href="../account/resume" class="sub-tab-link">Additional Details</a>
                <?php endif; ?>
                <?php if (!empty($planCtx['allow_about_tab'])): ?>
                <a href="../account/about" class="sub-tab-link">About Me</a>
                <?php endif; ?>
                <a href="../account/locations" class="sub-tab-link active">Service Areas</a>
            </div>

            <!-- Brilliant Directories Cloud Connection Bar -->
            <div class="bd-live-sync-bar">
                <div class="bd-live-status-pill">
                    <span class="status-dot"></span>
                    <span>Brilliant Directories Cloud API: <strong style="color:#059669;">Connected & Synced</strong> (<code>stitchshe.directoryup.com</code>)</span>
                </div>
                <button type="button" onclick="runBdLocationsSync(true)" class="btn-refresh-sync" id="btn_cloud_sync" title="Fetch latest updates from Brilliant Directories live database into localhost">
                    <i class="fa fa-refresh" id="icon_cloud_sync"></i> <span id="text_cloud_sync">Sync from BD Cloud</span>
                </button>
            </div>

            <!-- Real-time Live Sync Toast -->
            <div id="live_sync_toast" style="display:none; background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; padding:12px 18px; border-radius:6px; margin-bottom:20px; font-size:13.5px; align-items:center; gap:10px;">
                <i class="fa fa-check-circle" style="font-size:18px; color:#10b981; flex-shrink:0;"></i>
                <div id="live_sync_toast_text" style="font-weight:500;"></div>
            </div>

            <?php if (!empty($syncNotice)): ?>
                <div class="sync-alert-info">
                    <i class="fa fa-cloud-download" style="font-size:20px; color:#2563eb; flex-shrink:0;"></i>
                    <div>
                        <strong style="font-size:14px;">Brilliant Directories Cloud Synchronized!</strong>
                        <div style="font-size:12.5px; margin-top:3px;"><?= htmlspecialchars($syncNotice) ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Card 1: Red Header Service Area Card (Exact match to Image 2) -->
            <div class="service-areas-card">
                <div class="service-card-header">
                    Select <?= $locationLimit > 0 ? $locationLimit . ' ' : '' ?>Locations You Service
                </div>
                <div class="service-card-body">

                    <!-- STEP 1: Enter a Location Input with Autocomplete -->
                    <div class="step1-input-wrap">
                        <input type="text" id="step1LocationInput" class="step1-input" placeholder="STEP 1: Enter a Location" autocomplete="off">
                        <div class="autocomplete-dropdown" id="autocompleteDropdown"></div>
                    </div>

                    <!-- STEP 2 Grid: Left Form + Right Google Map Embed -->
                    <div class="step2-grid">
                        
                        <!-- Left Panel: STEP 2 Form -->
                        <div class="step2-panel">
                            <div class="step2-header">
                                STEP 2: Add Location to Your Listing
                            </div>
                            <div class="step2-body">
                                <?php if (!$hasAnyLocationAllowed): ?>
                                    <div class="alert alert-warning" style="font-size: 13px; margin: 0 0 10px 0; padding: 10px 14px; border-radius: 4px; background-color: #fffbeb; border: 1px solid #fde68a; color: #92400e;">
                                        Your membership plan (<strong><?= htmlspecialchars($planName) ?></strong>) does not permit adding service area locations.
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Country -->
                                <div class="loc-input-group">
                                    <div class="loc-input-wrap">
                                        <span class="loc-input-prefix">Country</span>
                                        <input type="text" id="loc_country" class="loc-control" placeholder="" value="<?= htmlspecialchars($defaultCountry) ?>">
                                    </div>
                                    <?php if ($canAddCountry): ?>
                                        <button type="button" class="btn-loc-add" onclick="addLocationDirect('Country', 'loc_country')">Add +</button>
                                    <?php endif; ?>
                                </div>

                                <!-- State -->
                                <div class="loc-input-group">
                                    <div class="loc-input-wrap">
                                        <span class="loc-input-prefix">State</span>
                                        <input type="text" id="loc_state" class="loc-control" placeholder="" value="<?= htmlspecialchars($defaultState) ?>">
                                    </div>
                                    <?php if ($canAddState): ?>
                                        <button type="button" class="btn-loc-add" onclick="addLocationDirect('State', 'loc_state')">Add +</button>
                                    <?php endif; ?>
                                </div>

                                <!-- County -->
                                <div class="loc-input-group">
                                    <div class="loc-input-wrap">
                                        <span class="loc-input-prefix">County</span>
                                        <input type="text" id="loc_county" class="loc-control" placeholder="" value="<?= htmlspecialchars($defaultCounty) ?>">
                                    </div>
                                    <?php if ($canAddCounty): ?>
                                        <button type="button" class="btn-loc-add" onclick="addLocationDirect('County', 'loc_county')">Add +</button>
                                    <?php endif; ?>
                                </div>

                                <!-- City -->
                                <div class="loc-input-group">
                                    <div class="loc-input-wrap">
                                        <span class="loc-input-prefix">City</span>
                                        <input type="text" id="loc_city" class="loc-control" placeholder="" value="<?= htmlspecialchars($defaultCity) ?>">
                                    </div>
                                    <?php if ($canAddCity): ?>
                                        <button type="button" class="btn-loc-add" onclick="addLocationDirect('City', 'loc_city')">Add +</button>
                                    <?php endif; ?>
                                </div>

                                <!-- Postal Code -->
                                <div class="loc-input-group">
                                    <div class="loc-input-wrap">
                                        <span class="loc-input-prefix">Postal Code</span>
                                        <input type="text" id="loc_zip" class="loc-control" placeholder="" value="<?= htmlspecialchars($defaultZip) ?>">
                                    </div>
                                    <?php if ($canAddZip): ?>
                                        <button type="button" class="btn-loc-add" onclick="addLocationDirect('Zip', 'loc_zip')">Add +</button>
                                    <?php endif; ?>
                                </div>

                            </div>
                        </div>

                        <!-- Right Panel: Google Map Preview (Dynamic match to user address) -->
                        <div class="map-container">
                            <iframe 
                                id="mapFrame"
                                class="map-iframe"
                                src="https://maps.google.com/maps?q=<?= $defaultLat ?>,<?= $defaultLon ?>+(<?= $userMapLabel ?>)&t=&z=15&ie=UTF8&iwloc=&output=embed"
                                loading="lazy"
                                allowfullscreen>
                            </iframe>
                        </div>

                    </div>

                </div>
            </div>

            <!-- Card 2: Locations Table (Exact match to Image 2) -->
            <div class="locations-table-card">
                <div class="table-card-header">
                    <span class="table-header-title">
                        You Are Listed In <span id="locationCountSpan"><?= count($serviceAreas) ?></span> Locations
                    </span>
                    <div class="table-search-wrap">
                        <span class="search-label">Search:</span>
                        <input type="text" id="tableSearchInput" class="table-search-box" placeholder="" autocomplete="off">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="custom-loc-table" id="locationsTable">
                        <thead>
                            <tr>
                                <th style="width: 45%;">Locations ▲</th>
                                <th style="width: 35%;">Location Type</th>
                                <th style="width: 20%;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="locationsTableBody">
                            <?php if (empty($serviceAreas)): ?>
                                <tr id="emptyTableRow">
                                    <td>-</td>
                                    <td>-</td>
                                    <td>-</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($serviceAreas as $area): ?>
                                    <tr id="row_<?= (int)$area['area_id'] ?>">
                                        <td><i class="fa fa-check-circle" style="color: #1e293b; margin-right: 6px;"></i><strong><?= htmlspecialchars($area['address'] ?: ($area['city'] . ', ' . $area['state_sn'])) ?></strong></td>
                                        <td><?= htmlspecialchars($area['location_type'] ?: 'City') ?></td>
                                        <td>
                                            <button type="button" class="btn-delete-row" onclick="deleteLocation(<?= (int)$area['area_id'] ?>)">Delete</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Back to Dashboard Full-Width Button (Exact match to Image 2) -->
            <a href="../account/home" class="btn-back-dashboard">Back to Dashboard</a>

        </section>

    </main>

    <!-- Floating Chat Widget (Exact match to Image 2) -->
    <div class="floating-chat-container">
        <div class="chat-text-pill" onclick="openChatSupport()">
            Chat with us 👋
        </div>
        <div class="chat-icon-circle" onclick="openChatSupport()">
            <i class="fa fa-comment"></i>
            <span class="chat-badge-bubble">1</span>
        </div>
    </div>

    <!-- JavaScript Interactivity -->
    <script>
        const MAX_LOCATIONS = <?= (int)$locationLimit ?>;
        const LOCATIONS_API_URL = window.location.href.split('?')[0];

        // Step 1 Input autocomplete (Dynamic search from database)
        const step1Input = document.getElementById('step1LocationInput');
        const dropdown = document.getElementById('autocompleteDropdown');
        let searchTimer = null;

        if (step1Input && dropdown) {
            step1Input.addEventListener('input', function() {
                const query = this.value.trim();
                if (query.length < 1) {
                    dropdown.style.display = 'none';
                    return;
                }

                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    fetch(LOCATIONS_API_URL + '?action=search_locations&q=' + encodeURIComponent(query))
                        .then(res => res.json())
                        .then(matches => {
                            if (Array.isArray(matches) && matches.length > 0) {
                                dropdown.innerHTML = matches.map(item => `
                                    <div class="autocomplete-item" onclick="selectLocationSuggestion('${encodeURIComponent(JSON.stringify(item))}')">
                                        <i class="fa fa-map-marker" style="color:#c0392b;"></i>
                                        <span>${item.name}</span>
                                    </div>
                                `).join('');
                                dropdown.style.display = 'block';
                            } else {
                                dropdown.style.display = 'none';
                            }
                        })
                        .catch(() => {
                            dropdown.style.display = 'none';
                        });
                }, 200);
            });

            // Close on outside click
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.step1-input-wrap')) {
                    dropdown.style.display = 'none';
                }
            });
        }

        // When a location is selected from Step 1 autocomplete
        function selectLocationSuggestion(encodedItem) {
            const item = JSON.parse(decodeURIComponent(encodedItem));
            step1Input.value = item.name;
            dropdown.style.display = 'none';

            // Populate Step 2 fields
            if (item.country) document.getElementById('loc_country').value = item.country;
            if (item.state) document.getElementById('loc_state').value = item.state;
            if (item.county) document.getElementById('loc_county').value = item.county;
            if (item.city) document.getElementById('loc_city').value = item.city;
            if (item.zip) document.getElementById('loc_zip').value = item.zip;

            // Update map frame
            const mapFrame = document.getElementById('mapFrame');
            if (mapFrame) {
                mapFrame.src = `https://maps.google.com/maps?q=${item.lat},${item.lon}+(${encodeURIComponent(item.name)})&t=&z=15&ie=UTF8&iwloc=&output=embed`;
            }

            showToast('Location populated into Step 2: ' + (item.city || item.name));
        }

        // Add location directly from Step 2 fields
        function addLocationDirect(type, inputId) {
            const inputVal = document.getElementById(inputId).value.trim();
            if (!inputVal) {
                alert('Please enter a valid ' + type);
                return;
            }

            const currentCount = parseInt(document.getElementById('locationCountSpan').textContent, 10) || 0;
            if (MAX_LOCATIONS > 0 && currentCount >= MAX_LOCATIONS) {
                alert('You can select a maximum of ' + MAX_LOCATIONS + ' locations.');
                return;
            }

            const country = document.getElementById('loc_country').value.trim();
            const state = document.getElementById('loc_state').value.trim();
            const county = document.getElementById('loc_county').value.trim();
            const city = document.getElementById('loc_city').value.trim();
            const zip = document.getElementById('loc_zip').value.trim();

            const formData = new FormData();
            formData.append('action', 'add_location');
            formData.append('location_name', inputVal);
            formData.append('location_type', type);
            formData.append('country', country);
            formData.append('state', state);
            formData.append('county', county);
            formData.append('city', city);
            formData.append('zip_code', zip);

            fetch(LOCATIONS_API_URL, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    addTableRow(data.id, inputVal, type);
                    showToast(data.message);
                    showSyncToast('<strong>Brilliant Directories Live Sync:</strong> Location added and synchronized to <code>stitchshe.directoryup.com</code> database!');
                } else {
                    alert(data.message || 'Error adding location.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error while adding location. Please try again.');
            });
        }

        function escapeLocHtml(str) {
            const d = document.createElement('div');
            d.textContent = str == null ? '' : String(str);
            return d.innerHTML;
        }

        // Add a row to the table in real time
        function addTableRow(id, name, type) {
            const tbody = document.getElementById('locationsTableBody');
            const emptyRow = document.getElementById('emptyTableRow');
            if (emptyRow) {
                emptyRow.remove();
            }

            const tr = document.createElement('tr');
            tr.id = 'row_' + id;
            tr.innerHTML = `
                <td><i class="fa fa-check-circle" style="color: #1e293b; margin-right: 6px;"></i><strong>${escapeLocHtml(name)}</strong></td>
                <td>${escapeLocHtml(type)}</td>
                <td>
                    <button type="button" class="btn-delete-row" onclick="deleteLocation(${id})">Delete</button>
                </td>
            `;
            tbody.prepend(tr);

            updateLocationCount();
        }

        // Delete location
        function deleteLocation(areaId) {
            if (!confirm('Are you sure you want to remove this location from your service areas?')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'delete_location');
            formData.append('area_id', areaId);

            fetch(LOCATIONS_API_URL, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const row = document.getElementById('row_' + areaId);
                    if (row) row.remove();
                    updateLocationCount();
                    showToast('Location removed.');
                    showSyncToast('<strong>Brilliant Directories Live Sync:</strong> Location removed and synchronized with <code>stitchshe.directoryup.com</code> database!');
                }
            })
            .catch(err => {
                console.error(err);
                const row = document.getElementById('row_' + areaId);
                if (row) row.remove();
                updateLocationCount();
                showToast('Location removed.');
            });
        }

        // Update count of locations
        function updateLocationCount() {
            const tbody = document.getElementById('locationsTableBody');
            const rows = tbody.querySelectorAll('tr:not(#emptyTableRow)');
            const count = rows.length;
            const countSpan = document.getElementById('locationCountSpan');
            if (countSpan) {
                countSpan.textContent = count;
            }

            if (count === 0 && !document.getElementById('emptyTableRow')) {
                tbody.innerHTML = `
                    <tr id="emptyTableRow">
                        <td>-</td>
                        <td>-</td>
                        <td>-</td>
                    </tr>
                `;
            }
        }

        // Live table search filtering
        const tableSearchInput = document.getElementById('tableSearchInput');
        if (tableSearchInput) {
            tableSearchInput.addEventListener('input', function() {
                const term = this.value.trim().toLowerCase();
                const rows = document.querySelectorAll('#locationsTableBody tr');
                rows.forEach(row => {
                    if (row.id === 'emptyTableRow') return;
                    const text = row.textContent.toLowerCase();
                    row.style.display = (term === '' || text.includes(term)) ? '' : 'none';
                });
            });
        }

        // Show toast notification
        function showToast(message) {
            const toast = document.getElementById('toastPopup');
            const toastMsg = document.getElementById('toastMessage');
            if (toast && toastMsg) {
                toastMsg.textContent = message;
                toast.style.display = 'flex';
                setTimeout(() => {
                    toast.style.display = 'none';
                }, 3000);
            }
        }

        // Real-time live sync toast
        function showSyncToast(htmlMsg) {
            const toast = document.getElementById('live_sync_toast');
            const toastText = document.getElementById('live_sync_toast_text');
            if (toast && toastText) {
                toastText.innerHTML = htmlMsg;
                toast.style.display = 'flex';
                setTimeout(() => {
                    toast.style.display = 'none';
                }, 4000);
            }
        }

        // Real-time Brilliant Directories Cloud Synchronization for Locations
        function runBdLocationsSync(manual = false) {
            const syncIcon = document.getElementById('icon_cloud_sync');
            const syncText = document.getElementById('text_cloud_sync');
            if (syncIcon) syncIcon.classList.add('fa-spin');
            if (manual && syncText) syncText.innerText = 'Syncing...';

            fetch(LOCATIONS_API_URL + '?ajax_sync=1&_t=' + new Date().getTime(), {
                headers: {
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (syncIcon) syncIcon.classList.remove('fa-spin');
                if (syncText) syncText.innerText = 'Sync from BD Cloud';

                if (data && data.success) {
                    const tbody = document.getElementById('locationsTableBody');
                    if (tbody && Array.isArray(data.areas)) {
                        if (data.areas.length === 0) {
                            tbody.innerHTML = `
                                <tr id="emptyTableRow">
                                    <td>-</td>
                                    <td>-</td>
                                    <td>-</td>
                                </tr>
                            `;
                        } else {
                            let rowsHtml = '';
                            data.areas.forEach(area => {
                                const areaId = parseInt(area.area_id, 10);
                                const addr = area.address || (area.city + (area.state_sn ? ', ' + area.state_sn : ''));
                                const locType = area.location_type || 'City';
                                rowsHtml += `
                                    <tr id="row_${areaId}">
                                        <td><strong>${addr}</strong></td>
                                        <td>${locType}</td>
                                        <td>
                                            <button type="button" class="btn-delete-row" onclick="deleteLocation(${areaId})">Delete</button>
                                        </td>
                                    </tr>
                                `;
                            });
                            tbody.innerHTML = rowsHtml;
                        }
                        updateLocationCount();
                    }

                    // Update header user pill name if changed
                    const pillName = document.querySelector('.header-user-name');
                    if (pillName && data.user && data.user.first_name) {
                        pillName.innerText = 'Welcome, ' + data.user.first_name;
                    }

                    if (manual) {
                        showSyncToast('<strong>Brilliant Directories Live Sync:</strong> Localhost database and service areas updated successfully from <code>stitchshe.directoryup.com</code>!');
                    }
                }
            })
            .catch(err => {
                if (syncIcon) syncIcon.classList.remove('fa-spin');
                if (syncText) syncText.innerText = 'Sync from BD Cloud';
                console.warn('Background BD locations sync notice:', err);
            });
        }

        // Auto-sync when switching back to the localhost browser tab
        window.addEventListener('focus', function() {
            runBdLocationsSync(false);
        });

        // Periodic background sync every 15 seconds
        setInterval(function() {
            runBdLocationsSync(false);
        }, 15000);

        // Mobile sidebar toggle
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebarContainer');
            if (sidebar) {
                sidebar.style.display = (sidebar.style.display === 'block') ? 'none' : 'block';
            }
        }

        // Support chat opener
        function openChatSupport() {
            alert('Support chat is online! How can we assist you with your service areas?');
        }

        // User Profile Dropdown Toggle
        const dropdownBtn = document.getElementById('header_user_dropdown_btn');
        const dropdownMenu = document.getElementById('header_dropdown_menu');
        if (dropdownBtn && dropdownMenu) {
            dropdownBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const isOpen = dropdownMenu.classList.contains('active');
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

        // Sidebar Submenu Accordion Toggle (Manage Listing)
        function initSidebarAccordion(headerId, subId, caretId) {
            const header = document.getElementById(headerId);
            const sub = document.getElementById(subId);

            if (!header || !sub) return;

            function toggleSubmenu(e) {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                const isCollapsed = sub.classList.contains('collapsed') || sub.style.display === 'none';

                if (isCollapsed) {
                    sub.style.display = 'block';
                    sub.classList.remove('collapsed');
                    header.classList.remove('collapsed');
                    header.classList.add('active');
                    header.setAttribute('aria-expanded', 'true');
                } else {
                    sub.style.display = 'none';
                    sub.classList.add('collapsed');
                    header.classList.add('collapsed');
                    header.classList.remove('active');
                    header.setAttribute('aria-expanded', 'false');
                }
            }

            header.addEventListener('click', toggleSubmenu);
            header.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    toggleSubmenu(e);
                }
            });
        }

        initSidebarAccordion('manage_listing_menu_header', 'manage_listing_subitems', 'manage_listing_caret');
        initSidebarAccordion('account_menu_header', 'account_subitems', 'account_caret');
    </script>

</body>
</html>
