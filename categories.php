<?php
// categories.php - Boutique & Tailorls by Category
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

require_once __DIR__ . '/config.php';

// Direct sync parameter check (e.g. ?sync=1)
if (isset($_GET['sync']) && ($_GET['sync'] === '1' || $_GET['sync'] === 'true')) {
    syncBdCategoriesToLocalDb();
}

// Fetch live category data from local database (synced with Brilliant Directories)
$catData = getLocalCategoriesData();
$topCategories = $catData['top'] ?? [];
$subCategories = $catData['sub'] ?? [];
$subsubCategories = $catData['subsub'] ?? [];

// Auto fallback: if local database has 0 categories, fetch from BD API once
if (empty($topCategories)) {
    syncBdCategoriesToLocalDb();
    $catData = getLocalCategoriesData();
    $topCategories = $catData['top'] ?? [];
    $subCategories = $catData['sub'] ?? [];
    $subsubCategories = $catData['subsub'] ?? [];
}

// Sort top categories alphabetically by name (matches live site screenshot: Aari -> Bespoke -> Bridal -> Express -> Ready-Made)
usort($topCategories, function ($a, $b) {
    return strcasecmp($a['name'], $b['name']);
});

// Check logged-in member session dynamically
$isMemberLoggedIn = false;
$loggedInUserId = 0;
if (!empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0) {
    $loggedInUserId = (int)$_SESSION['user_id'];
    $isMemberLoggedIn = true;
} elseif (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0 && !isset($_SESSION['member_logged_in'])) {
    $loggedInUserId = (int)$_SESSION['user_id'];
    $isMemberLoggedIn = true;
}

$loggedInUserName = '';
$loggedInUserPhoto = '';

if ($isMemberLoggedIn && $loggedInUserId > 0) {
    $pdoMember = getDbConnection();
    if ($pdoMember) {
        try {
            $stmtMember = $pdoMember->prepare("SELECT u.user_id, u.first_name, u.last_name, u.company,
                (SELECT ph.file FROM users_photo ph WHERE ph.user_id = u.user_id AND ph.type = 'photo' ORDER BY ph.photo_id DESC LIMIT 1) AS photo_file
                FROM users_data u
                WHERE u.user_id = ? LIMIT 1");
            $stmtMember->execute([$loggedInUserId]);
            $userData = $stmtMember->fetch(PDO::FETCH_ASSOC);
            if ($userData) {
                // Dynamically resolve member first name
                $firstName = trim((string)($userData['first_name'] ?? ''));
                if (!empty($firstName)) {
                    $parts = preg_split('/\s+/', $firstName);
                    $loggedInUserName = !empty($parts[0]) ? $parts[0] : $firstName;
                } elseif (!empty($userData['last_name'])) {
                    $loggedInUserName = trim((string)$userData['last_name']);
                } elseif (!empty($userData['company'])) {
                    $loggedInUserName = trim((string)$userData['company']);
                }

                // Dynamically resolve actual profile photo (never a dummy or fallback image)
                $photoFile = trim((string)($userData['photo_file'] ?? ''));
                if (!empty($photoFile) && !preg_match('/(noun-|default|placeholder|avatar|dummy)/i', $photoFile)) {
                    if (str_starts_with($photoFile, 'http://') || str_starts_with($photoFile, 'https://')) {
                        $loggedInUserPhoto = $photoFile;
                    } else {
                        $cleanPhoto = ltrim($photoFile, '/');
                        if (file_exists(__DIR__ . '/pictures/profile/' . $cleanPhoto)) {
                            $loggedInUserPhoto = 'pictures/profile/' . $cleanPhoto;
                        } else {
                            $loggedInUserPhoto = 'https://stitchshe.directoryup.com/pictures/profile/' . $cleanPhoto;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log("Error resolving logged-in user in categories.php: " . $e->getMessage());
        }
    }

    // Fallback name from session user_data if database returned no name
    if (empty($loggedInUserName)) {
        if (!empty($_SESSION['user_data']['first_name'])) {
            $parts = preg_split('/\s+/', trim((string)$_SESSION['user_data']['first_name']));
            $loggedInUserName = !empty($parts[0]) ? $parts[0] : trim((string)$_SESSION['user_data']['first_name']);
        } elseif (!empty($_SESSION['user_name'])) {
            $parts = preg_split('/\s+/', trim((string)$_SESSION['user_name']));
            $loggedInUserName = !empty($parts[0]) ? $parts[0] : trim((string)$_SESSION['user_name']);
        } elseif (!empty($_SESSION['user_data']['company'])) {
            $loggedInUserName = trim((string)$_SESSION['user_data']['company']);
        }
    }

    // Fallback photo from session ONLY if present (never a placeholder/dummy image)
    if (empty($loggedInUserPhoto) && !empty($_SESSION['user_data']['photo_file'])) {
        $sessPhoto = trim((string)$_SESSION['user_data']['photo_file']);
        if (!empty($sessPhoto) && !preg_match('/(noun-|default|placeholder|avatar|dummy)/i', $sessPhoto)) {
            $cleanPhoto = ltrim($sessPhoto, '/');
            if (file_exists(__DIR__ . '/pictures/profile/' . $cleanPhoto)) {
                $loggedInUserPhoto = 'pictures/profile/' . $cleanPhoto;
            } else {
                $loggedInUserPhoto = 'https://stitchshe.directoryup.com/pictures/profile/' . $cleanPhoto;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Boutique &amp; Tailorls by Category - StitchShe</title>
  <link rel="icon" type="image/webp" href="https://stitchshe.directoryup.com/images/noun-de6eae-photo-9886-small.webp">
  
  <!-- Google Fonts: Inter, Open Sans, Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  
  <!-- FontAwesome & Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  
  <!-- jQuery -->
  <script src="https://www.optimizecdn.com/admin/jquery.min.js"></script>

  <style>
    /* ==========================================================================
       StitchShe - Boutique & Tailorls by Category Stylesheet
       Exact pixel-accurate reproduction of reference image with White Background
       ========================================================================== */

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      background-color: #ffffff !important; /* Explicit white background as requested */
      color: #1e293b;
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      font-size: 14px;
      line-height: 1.5;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      overflow-x: hidden;
    }

    /* --- TOP HEADER BAR --- */
    .site-header {
      background-color: #ffffff;
      border-bottom: 1px solid #eaeaea;
      height: 64px;
      padding: 0 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .header-left-area {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .site-brand-logo-img {
      height: 40px;
      width: auto;
      object-fit: contain;
      display: block;
    }

    .header-right-area {
      display: flex;
      align-items: center;
      justify-content: flex-end;
    }

    .user-profile-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 4px 12px 4px 6px;
      background-color: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 20px;
      cursor: pointer;
      text-decoration: none;
      color: #334155;
      font-size: 13px;
      font-weight: 500;
      transition: background-color 0.2s, border-color 0.2s;
    }

    .user-profile-badge:hover {
      background-color: #f1f5f9;
      color: #1e293b;
      text-decoration: none;
    }

    .user-profile-avatar-container {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      line-height: 0;
    }

    .user-profile-avatar-container:empty {
      display: none;
    }

    .user-profile-avatar {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      object-fit: cover;
      display: block;
    }

    .user-profile-name {
      font-weight: 500;
      color: #334155;
      white-space: nowrap;
    }

    .user-profile-chevron {
      font-size: 10px;
      color: #94a3b8;
      margin-left: 2px;
    }

    /* --- NAV BAR --- */
    .main-navigation-bar {
      background-color: #192a56; /* Exact dark navy color from reference */
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
      position: relative;
      z-index: 900;
    }

    .nav-items-list {
      display: flex;
      align-items: center;
      justify-content: center;
      list-style: none;
      margin: 0;
      padding: 0;
      height: 100%;
    }

    .nav-item {
      height: 100%;
      display: flex;
      align-items: center;
    }

    .nav-link {
      display: inline-flex;
      align-items: center;
      height: 100%;
      padding: 0 18px;
      color: #ffffff;
      text-decoration: none;
      font-size: 13px;
      font-weight: 500;
      letter-spacing: 0.2px;
      transition: background-color 0.2s;
    }

    .nav-link:hover,
    .nav-item.active .nav-link {
      background-color: rgba(255, 255, 255, 0.12);
      color: #ffffff;
      text-decoration: none;
    }

    /* --- PAGE CONTENT CONTAINER --- */
    .page-main-container {
      max-width: 1140px;
      width: 100%;
      margin: 0 auto;
      padding: 30px 20px 80px 20px;
      flex: 1;
    }

    /* Main Page Header Title */
    .categories-main-title {
      color: #4fc3b6; /* Exact vibrant teal / cyan title color from reference */
      font-size: 32px;
      font-weight: 800;
      letter-spacing: -0.3px;
      margin-bottom: 24px;
      text-align: left;
    }

    /* 2-Column Layout */
    .categories-layout-grid {
      display: grid;
      grid-template-columns: 1fr 280px;
      gap: 28px;
      align-items: start;
    }

    /* --- LEFT COLUMN: SEARCH & CATEGORY CARDS --- */
    .categories-left-column {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }

    /* Filter Input Box */
    .category-filter-search-box {
      position: relative;
      width: 100%;
    }

    .category-filter-input {
      width: 100%;
      height: 42px;
      background-color: #ffffff;
      border: 1px solid #d1d5db;
      border-radius: 4px;
      padding: 0 70px 0 16px;
      font-size: 14px;
      color: #1f2937;
      text-align: center;
      outline: none;
      box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
      transition: all 0.2s;
    }

    .category-filter-input::placeholder {
      color: #6b7280;
      font-size: 13.5px;
    }

    .category-filter-input:focus {
      border-color: #4fc3b6;
      box-shadow: 0 0 0 3px rgba(79, 195, 182, 0.2);
    }

    .btn-clear-filter {
      position: absolute;
      right: 42px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: #94a3b8;
      font-size: 16px;
      cursor: pointer;
      display: none;
      padding: 4px;
    }

    .btn-clear-filter:hover {
      color: #475569;
    }

    .btn-api-sync {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: #94a3b8;
      font-size: 15px;
      cursor: pointer;
      padding: 6px;
      border-radius: 4px;
      transition: all 0.2s;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .btn-api-sync:hover {
      color: #4fc3b6;
      background-color: #f1f5f9;
    }

    .btn-api-sync.syncing {
      color: #4fc3b6;
    }

    .btn-api-sync:hover .sync-tooltip {
      visibility: visible;
      opacity: 1;
    }

    .sync-tooltip {
      visibility: hidden;
      opacity: 0;
      position: absolute;
      bottom: calc(100% + 6px);
      right: 0;
      background-color: #1e293b;
      color: #ffffff;
      font-size: 11px;
      font-weight: 500;
      white-space: nowrap;
      padding: 4px 8px;
      border-radius: 4px;
      transition: opacity 0.2s, visibility 0.2s;
      pointer-events: none;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
      z-index: 50;
    }

    .api-sync-indicator {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 11.5px;
      color: #64748b;
      padding: 0 4px;
      transition: opacity 0.2s;
    }

    .sync-dot {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background-color: #10b981;
      display: inline-block;
    }

    #categoriesListContainer {
      display: flex;
      flex-direction: column;
      gap: 16px;
      width: 100%;
    }

    /* --- TOP-LEVEL CATEGORY CARDS --- */
    .category-card {
      border-radius: 4px;
      border: 1px solid #cbd5e1;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
      background-color: #ffffff;
      transition: box-shadow 0.2s;
    }

    .category-card:hover {
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.09);
    }

    /* Category Card Top Header Bar */
    .category-card-header {
      background-color: #dddddd; /* Exact silver/light gray from reference image */
      border-bottom: 1px solid #cccccc;
      border-radius: 4px 4px 0 0;
      height: 38px;
      padding: 0 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      user-select: none;
    }

    .category-card-title-wrap {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      color: #1e293b;
      font-size: 13.5px;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
    }

    .category-card-title-wrap:hover {
      color: #0f172a;
    }

    .category-card-chevron {
      font-size: 11px;
      color: #475569;
      transition: transform 0.25s ease;
    }

    .category-card.collapsed .category-card-chevron {
      transform: rotate(-90deg);
    }

    .category-card-view-all {
      color: #334155;
      font-size: 12px;
      font-weight: 600;
      text-decoration: none;
      transition: color 0.2s;
    }

    .category-card-view-all:hover {
      color: #0f172a;
      text-decoration: underline;
    }

    /* Category Card Body (White Box) */
    .category-card-body {
      background-color: #ffffff; /* Changed to white as requested */
      padding: 16px 20px;
      display: flex;
      flex-wrap: wrap;
      column-gap: 32px;
      row-gap: 14px;
      align-items: flex-start;
      border-radius: 0 0 4px 4px;
      transition: max-height 0.3s ease, opacity 0.3s ease, padding 0.3s ease;
    }

    .category-card.collapsed .category-card-body {
      display: none;
    }

    /* Subcategory Item */
    .subcategory-item {
      display: inline-flex;
      flex-direction: column;
      align-items: flex-start;
      min-width: 180px;
    }

    .subcategory-header-line {
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .subcategory-link {
      display: inline-flex;
      align-items: center;
      color: #192a56; /* Navy Blue link */
      text-decoration: none;
      font-size: 13.5px;
      font-weight: 600;
      transition: color 0.2s;
      cursor: pointer;
    }

    .subcategory-link:hover {
      color: #2b458b;
      text-decoration: underline;
    }

    .subsub-caret-btn {
      background: none;
      border: none;
      padding: 3px 5px;
      cursor: pointer;
      color: #192a56;
      font-size: 11px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 3px;
      transition: background-color 0.2s, color 0.2s;
      line-height: 1;
    }

    .subsub-caret-btn:hover {
      background-color: #f1f5f9;
      color: #2563eb;
    }

    .subsub-caret-btn .subcategory-chevron {
      font-size: 10px;
      color: #192a56;
      transition: transform 0.25s ease;
      display: inline-block;
    }

    .subcategory-item.open .subsub-caret-btn .subcategory-chevron {
      transform: rotate(180deg);
    }

    /* Sub-Sub Collapsible Section */
    .subsub-collapse {
      display: none;
      width: 100%;
      padding-left: 10px;
      margin-top: 6px;
      margin-bottom: 2px;
      border-left: 2px solid #cbd5e1;
    }

    .subcategory-item.open .subsub-collapse {
      display: flex;
      flex-direction: column;
      gap: 3px;
    }

    .subsub-link {
      display: block;
      padding: 2px 4px;
      color: #475569;
      text-decoration: none;
      font-size: 12.5px;
      font-weight: 500;
      line-height: 1.4;
      border-radius: 3px;
      transition: all 0.15s ease;
    }

    .subsub-link:hover {
      color: #192a56;
      background-color: #f1f5f9;
      padding-left: 8px;
    }

    /* No Results Message */
    .no-categories-message {
      display: none;
      text-align: center;
      padding: 40px 20px;
      background-color: #f8fafc;
      border: 1px dashed #cbd5e1;
      border-radius: 6px;
      color: #64748b;
      font-size: 15px;
    }

    /* --- RIGHT COLUMN: NEWSLETTER CARD --- */
    .newsletter-card {
      background-color: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 6px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.07);
      padding: 22px 18px;
      text-align: center;
      position: sticky;
      top: 80px;
    }

    .newsletter-card-title {
      font-size: 15.5px;
      font-weight: 700;
      color: #1e293b;
      margin-bottom: 16px;
      line-height: 1.3;
    }

    .btn-newsletter-subscribe {
      display: block;
      width: 100%;
      background-color: #192a56; /* Exact dark navy color matching navigation */
      color: #ffffff;
      border: none;
      border-radius: 4px;
      padding: 10px 16px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.2s;
      text-align: center;
    }

    .btn-newsletter-subscribe:hover {
      background-color: #121e3f;
    }

    /* --- FLOATING CHAT WIDGET (Bottom Right) --- */
    .floating-chat-widget {
      position: fixed;
      bottom: 24px;
      right: 24px;
      display: flex;
      align-items: center;
      gap: 8px;
      z-index: 1000;
      cursor: pointer;
      text-decoration: none;
    }

    .chat-pill-box {
      background-color: #ffffff;
      color: #1e293b;
      padding: 8px 14px;
      border-radius: 20px;
      font-size: 13px;
      font-weight: 600;
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.16);
      border: 1px solid #e2e8f0;
      display: flex;
      align-items: center;
      gap: 6px;
      transition: transform 0.2s;
    }

    .floating-chat-widget:hover .chat-pill-box {
      transform: translateY(-2px);
    }

    .chat-bubble-icon-wrap {
      position: relative;
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background-color: #2563eb;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #ffffff;
      font-size: 16px;
      box-shadow: 0 4px 12px rgba(37, 99, 235, 0.4);
    }

    .chat-notification-badge {
      position: absolute;
      top: -2px;
      right: -2px;
      background-color: #dc2626;
      color: #ffffff;
      width: 16px;
      height: 16px;
      border-radius: 50%;
      font-size: 10px;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: center;
      border: 2px solid #ffffff;
    }

    /* --- NEWSLETTER MODAL --- */
    .newsletter-modal-backdrop {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100vw;
      height: 100vh;
      background-color: rgba(0, 0, 0, 0.5);
      z-index: 10000;
      align-items: center;
      justify-content: center;
      backdrop-filter: blur(2px);
    }

    .newsletter-modal-backdrop.show {
      display: flex;
    }

    .newsletter-modal-box {
      background-color: #ffffff;
      border-radius: 8px;
      width: 90%;
      max-width: 440px;
      padding: 28px;
      box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);
      position: relative;
      animation: modalFadeIn 0.2s ease-out;
    }

    @keyframes modalFadeIn {
      from { transform: scale(0.95); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
    }

    .modal-close-btn {
      position: absolute;
      top: 14px;
      right: 14px;
      background: none;
      border: none;
      color: #94a3b8;
      font-size: 20px;
      cursor: pointer;
      line-height: 1;
    }

    .modal-close-btn:hover {
      color: #334155;
    }

    .modal-newsletter-title {
      font-size: 20px;
      font-weight: 700;
      color: #0f172a;
      margin-bottom: 8px;
    }

    .modal-newsletter-subtitle {
      font-size: 13.5px;
      color: #64748b;
      margin-bottom: 20px;
    }

    .modal-input-field {
      width: 100%;
      height: 44px;
      padding: 0 14px;
      border: 1px solid #cbd5e1;
      border-radius: 4px;
      font-size: 14px;
      margin-bottom: 14px;
      outline: none;
    }

    .modal-input-field:focus {
      border-color: #2563eb;
    }

    .modal-btn-submit {
      width: 100%;
      height: 44px;
      background-color: #192a56;
      color: #ffffff;
      border: none;
      border-radius: 4px;
      font-weight: 600;
      font-size: 14px;
      cursor: pointer;
      transition: background-color 0.2s;
    }

    .modal-btn-submit:hover {
      background-color: #121e3f;
    }

    /* Toast Notification */
    .toast-popup {
      position: fixed;
      bottom: 28px;
      left: 50%;
      transform: translateX(-50%) translateY(100px);
      background-color: #0f172a;
      color: #ffffff;
      padding: 12px 24px;
      border-radius: 30px;
      font-size: 13.5px;
      font-weight: 500;
      box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.2);
      z-index: 11000;
      opacity: 0;
      transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .toast-popup.show {
      transform: translateX(-50%) translateY(0);
      opacity: 1;
    }

    /* Responsive Adjustments */
    @media (max-width: 900px) {
      .categories-layout-grid {
        grid-template-columns: 1fr;
      }
      .newsletter-card {
        position: static;
        max-width: 100%;
      }
      .main-navigation-bar {
        overflow-x: auto;
        justify-content: flex-start;
      }
      .nav-items-list {
        justify-content: flex-start;
        padding: 0 10px;
      }
    }

    @media (max-width: 768px) {
      .site-header {
        padding: 0 16px;
      }
      .site-brand-logo-img {
        height: 34px;
      }
      .user-profile-badge {
        padding: 3px 8px;
        gap: 6px;
      }
      .user-profile-avatar {
        width: 24px;
        height: 24px;
      }
      .user-profile-name {
        font-size: 12px;
      }
    }
  </style>
</head>
<body>

  <!-- Top Site Header -->
  <header class="site-header">
    <div class="header-left-area">
      <a href="home.php" title="StitchShe">
        <img class="site-brand-logo-img" src="images/logo-1790645318-9085.png" alt="StitchShe" onerror="this.onerror=null; this.src='https://stitchshe.directoryup.com/images/logo-1790645318-9085.png';">
      </a>
    </div>

    <div class="header-right-area">
      <?php if (!empty($isMemberLoggedIn) && $loggedInUserId > 0): ?>
      <a href="account/home.php" class="user-profile-badge" title="Manage Account">
        <span class="user-profile-avatar-container"><?php if (!empty($loggedInUserPhoto)): ?><img src="<?= htmlspecialchars($loggedInUserPhoto) ?>" alt="<?= htmlspecialchars($loggedInUserName) ?>" class="user-profile-avatar" onerror="this.style.display='none';"><?php endif; ?></span>
        <span class="user-profile-name">Welcome, <?= htmlspecialchars($loggedInUserName) ?></span>
        <i class="fa-solid fa-chevron-down user-profile-chevron"></i>
      </a>
      <?php endif; ?>
    </div>
  </header>

  <!-- Dark Navy Navigation Bar -->
  <nav class="main-navigation-bar" aria-label="Main Navigation">
    <ul class="nav-items-list">
      <li class="nav-item"><a href="home.php" class="nav-link">Home</a></li>
      <li class="nav-item active"><a href="categories.php" class="nav-link">Categories</a></li>
      <li class="nav-item"><a href="search_results.php" class="nav-link">Search Directory</a></li>
      <li class="nav-item"><a href="postTypes.php" class="nav-link">Website Blog</a></li>
      <li class="nav-item"><a href="about.php" class="nav-link">About Us</a></li>
      <li class="nav-item"><a href="galleries.php" class="nav-link">Media Galleries</a></li>
      <li class="nav-item"><a href="articles.php" class="nav-link">Articles</a></li>
      <li class="nav-item"><a href="jobs.php" class="nav-link">Job</a></li>
    </ul>
  </nav>

  <!-- Page Main Content Area -->
  <main class="page-main-container">
    <!-- Main Turquoise Heading matching screenshot exactly -->
    <h1 class="categories-main-title">Boutique &amp; Tailorls by Category</h1>

    <!-- 2-Column Content Grid -->
    <div class="categories-layout-grid">
      
      <!-- Left Column: Filter Search Box + Category Cards -->
      <section class="categories-left-column" aria-label="Categories List">
        
        <!-- Filter Search Box -->
        <div class="category-filter-search-box">
          <input 
            type="text" 
            class="category-filter-input" 
            id="categoryFilterInput" 
            placeholder="Type to Filter Categories" 
            oninput="handleCategoryFilter(this.value)" 
            autocomplete="off"
            spellcheck="false"
          >
          <button type="button" class="btn-clear-filter" id="clearFilterBtn" onclick="clearCategoryFilter()" title="Clear Search">
            <i class="fa-solid fa-xmark"></i>
          </button>
          <button type="button" class="btn-api-sync" id="apiSyncBtn" onclick="syncCategoriesFromApi(true, true)" title="Sync categories with Brilliant Directories API">
            <i class="fa-solid fa-arrows-rotate" id="apiSyncIcon"></i>
            <span class="sync-tooltip">Sync with API</span>
          </button>
        </div>

        <!-- Sync Indicator -->
        <div class="api-sync-indicator" id="apiSyncIndicator" style="display: none;">
          <span class="sync-dot"></span>
          <span id="apiSyncStatusText">Updated from Local Database</span>
        </div>

        <!-- No Matching Categories Message -->
        <div class="no-categories-message" id="noCategoriesMessage">
          <i class="fa-solid fa-magnifying-glass" style="font-size: 24px; margin-bottom: 8px; display: block; color: #94a3b8;"></i>
          No categories found matching "<span id="noMatchQuery"></span>".
        </div>

        <!-- Dynamic Category Cards List (Organized exactly as in reference screenshot) -->
        <div id="categoriesListContainer">
        <?php foreach ($topCategories as $top): 
          $topId = (int)$top['id'];
          // Filter matching direct child sub-categories
          $childSubs = array_filter($subCategories, function ($sub) use ($topId) {
              return (int)($sub['parentId'] ?? $sub['profession_id'] ?? 0) === $topId;
          });
          // Sort sub-categories alphabetically
          usort($childSubs, function ($a, $b) {
              return strcasecmp($a['name'], $b['name']);
          });
          $topSlug = !empty($top['slug']) ? $top['slug'] : 'category-' . $topId;
        ?>
          <article class="category-card" id="card_top_<?php echo $topId; ?>" data-name="<?php echo htmlspecialchars(strtolower($top['name'])); ?>">
            <!-- Light Silver Header Bar -->
            <div class="category-card-header">
              <div class="category-card-title-wrap" onclick="toggleCardAccordion(event, 'card_top_<?php echo $topId; ?>')">
                <span><?php echo htmlspecialchars($top['name']); ?></span>
                <i class="fa-solid fa-chevron-down category-card-chevron"></i>
              </div>
              <a href="search_results.php?category=<?php echo htmlspecialchars($topSlug); ?>" target="_blank" class="category-card-view-all" title="View <?php echo htmlspecialchars($top['name']); ?> in new tab">View All <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 10px; margin-left: 3px;"></i></a>
            </div>

            <!-- Dark Charcoal Body with Green Sub-category Links -->
            <div class="category-card-body">
              <?php if (empty($childSubs)): ?>
                <span style="color: #94a3b8; font-size: 12px; font-style: italic;">No sub-categories listed</span>
              <?php else: ?>
                <?php foreach ($childSubs as $sub): 
                  $subId = (int)$sub['id'];
                  // Filter matching child sub-sub categories
                  $childSubSubs = array_filter($subsubCategories, function ($ss) use ($subId) {
                      return (int)($ss['parentId'] ?? $ss['master_id'] ?? 0) === $subId;
                  });
                  usort($childSubSubs, function ($a, $b) {
                      return strcasecmp($a['name'], $b['name']);
                  });
                  $subSlug = !empty($sub['slug']) ? $sub['slug'] : 'service-' . $subId;
                  $hasChildren = !empty($childSubSubs);
                ?>
                  <div class="subcategory-item" id="item_sub_<?php echo $subId; ?>" data-name="<?php echo htmlspecialchars(strtolower($sub['name'])); ?>">
                    <div class="subcategory-header-line">
                      <a 
                        href="search_results.php?category=<?php echo htmlspecialchars($subSlug); ?>" 
                        target="_blank"
                        class="subcategory-link" 
                        title="View <?php echo htmlspecialchars($sub['name']); ?> in new tab"
                      >
                        <span class="subcat-text"><?php echo htmlspecialchars($sub['name']); ?></span>
                        <i class="fa-solid fa-arrow-up-right-from-square url-ext-icon" style="font-size: 10px; margin-left: 4px; opacity: 0.7;"></i>
                      </a>
                      <?php if ($hasChildren): ?>
                        <button 
                          type="button" 
                          class="subsub-caret-btn" 
                          onclick="toggleSubSub(event, 'sub_<?php echo $subId; ?>')" 
                          title="Toggle Sub-Categories"
                          aria-label="Toggle Sub-Categories"
                        >
                          <i class="fa-solid fa-chevron-down subcategory-chevron"></i>
                        </button>
                      <?php endif; ?>
                    </div>

                    <!-- Sub-Sub Collapsible Section if child sub-subs exist -->
                    <?php if ($hasChildren): ?>
                      <div class="subsub-collapse" id="sub_<?php echo $subId; ?>">
                        <?php foreach ($childSubSubs as $ss): 
                          $ssSlug = !empty($ss['slug']) ? $ss['slug'] : 'service-' . $ss['id'];
                        ?>
                          <a href="search_results.php?category=<?php echo htmlspecialchars($ssSlug); ?>" target="_blank" class="subsub-link" title="View <?php echo htmlspecialchars($ss['name']); ?> in new tab">
                            <span><?php echo htmlspecialchars($ss['name']); ?></span>
                            <i class="fa-solid fa-arrow-up-right-from-square url-ext-icon" style="font-size: 9px; margin-left: 4px; opacity: 0.6;"></i>
                          </a>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
        </div>

      </section>

      <!-- Right Column: Join Our Newsletter Card -->
      <aside class="categories-right-column">
        <div class="newsletter-card">
          <h2 class="newsletter-card-title">Join Our Newsletter</h2>
          <button type="button" class="btn-newsletter-subscribe" onclick="openNewsletterModal()">
            Click to Subscribe
          </button>
        </div>
      </aside>

    </div>
  </main>

  <!-- Floating Chat Widget (Bottom Right) -->
  <div class="floating-chat-widget" onclick="openChatDrawer()" title="Chat with us">
    <div class="chat-pill-box">
      <span>Chat with us</span>
      <span style="font-size: 15px;">👋</span>
    </div>
    <div class="chat-bubble-icon-wrap">
      <i class="fa-solid fa-comment-dots"></i>
      <span class="chat-notification-badge">1</span>
    </div>
  </div>

  <!-- Newsletter Subscription Modal -->
  <div class="newsletter-modal-backdrop" id="newsletterModal" onclick="handleBackdropClick(event)">
    <div class="newsletter-modal-box">
      <button type="button" class="modal-close-btn" onclick="closeNewsletterModal()">&times;</button>
      <h3 class="modal-newsletter-title">Subscribe to StitchShe</h3>
      <p class="modal-newsletter-subtitle">Get the latest women's fashion trends, tailoring updates &amp; exclusive boutique promotions directly to your inbox.</p>
      
      <form onsubmit="handleNewsletterSubmit(event)">
        <input type="text" class="modal-input-field" id="newsletterName" placeholder="Your Full Name" required>
        <input type="email" class="modal-input-field" id="newsletterEmail" placeholder="Your Email Address" required>
        <button type="submit" class="modal-btn-submit" id="newsletterSubmitBtn">Subscribe Now</button>
      </form>
    </div>
  </div>

  <!-- Toast Notification Message -->
  <div class="toast-popup" id="siteToast">
    <i class="fa-solid fa-circle-check" style="color: #4fc3b6;"></i>
    <span id="toastMessage">Action completed</span>
  </div>

  <!-- ==================== JAVASCRIPT INTERACTIONS ==================== -->
  <script>
    /**
     * Live Category Filtering Functionality
     */
    function handleCategoryFilter(query) {
      const q = query.trim().toLowerCase();
      const clearBtn = document.getElementById("clearFilterBtn");
      if (clearBtn) {
        clearBtn.style.display = q ? "block" : "none";
      }

      const cards = document.querySelectorAll(".category-card");
      let visibleCardCount = 0;

      cards.forEach(card => {
        const topName = card.getAttribute("data-name") || "";
        const subItems = card.querySelectorAll(".subcategory-item");
        let hasMatchingSub = false;

        subItems.forEach(item => {
          const subName = item.getAttribute("data-name") || "";
          const subsubLinks = item.querySelectorAll(".subsub-link");
          let hasMatchingSubSub = false;

          subsubLinks.forEach(ss => {
            const ssName = (ss.textContent || "").toLowerCase();
            if (ssName.includes(q)) {
              hasMatchingSubSub = true;
            }
          });

          if (!q || subName.includes(q) || hasMatchingSubSub || topName.includes(q)) {
            item.style.display = "";
            hasMatchingSub = true;
            // Auto-expand matched subcategory when filtering
            if (q && hasMatchingSubSub) {
              item.classList.add("open");
            } else if (!q) {
              item.classList.remove("open");
            }
          } else {
            item.style.display = "none";
          }
        });

        if (!q || topName.includes(q) || hasMatchingSub) {
          card.style.display = "";
          visibleCardCount++;
        } else {
          card.style.display = "none";
        }
      });

      const noMsg = document.getElementById("noCategoriesMessage");
      const noQuery = document.getElementById("noMatchQuery");
      if (noMsg && noQuery) {
        if (visibleCardCount === 0 && q) {
          noQuery.textContent = query;
          noMsg.style.display = "block";
        } else {
          noMsg.style.display = "none";
        }
      }
    }

    function clearCategoryFilter() {
      const input = document.getElementById("categoryFilterInput");
      if (input) {
        input.value = "";
        handleCategoryFilter("");
        input.focus();
      }
    }

    /**
     * Card Accordion Collapse / Expand Toggle
     */
    function toggleCardAccordion(event, cardId) {
      // Prevent default navigation if user clicked directly on the title or chevron
      if (event.target.closest(".category-card-title-wrap")) {
        event.preventDefault();
      }
      const card = document.getElementById(cardId);
      if (card) {
        card.classList.toggle("collapsed");
      }
    }

    /**
     * Sub-Sub Category Collapse Toggle Handler
     * When user clicks the chevron arrow button, toggle the sub-sub list open/closed
     */
    function toggleSubSub(event, collapseId) {
      if (event) {
        event.preventDefault();
        event.stopPropagation();
      }
      const collapseEl = document.getElementById(collapseId);
      if (!collapseEl) return;
      const parentItem = collapseEl.closest(".subcategory-item");
      if (parentItem) {
        parentItem.classList.toggle("open");
      }
    }

    /**
     * Newsletter Modal Handlers
     */
    function openNewsletterModal() {
      const modal = document.getElementById("newsletterModal");
      if (modal) {
        modal.classList.add("show");
        document.body.style.overflow = "hidden";
        setTimeout(() => document.getElementById("newsletterEmail")?.focus(), 150);
      }
    }

    function closeNewsletterModal() {
      const modal = document.getElementById("newsletterModal");
      if (modal) {
        modal.classList.remove("show");
        document.body.style.overflow = "";
      }
    }

    function handleBackdropClick(event) {
      if (event.target.id === "newsletterModal") {
        closeNewsletterModal();
      }
    }

    function handleNewsletterSubmit(event) {
      event.preventDefault();
      const email = document.getElementById("newsletterEmail")?.value || "";
      const btn = document.getElementById("newsletterSubmitBtn");
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Subscribing...';
      }

      setTimeout(() => {
        closeNewsletterModal();
        showToast("Thank you for subscribing! A confirmation has been sent to " + email);
        if (btn) {
          btn.disabled = false;
          btn.textContent = "Subscribe Now";
        }
        document.getElementById("newsletterEmail").value = "";
        document.getElementById("newsletterName").value = "";
      }, 700);
    }

    /**
     * Floating Chat Drawer / Toast
     */
    function openChatDrawer() {
      showToast("Live chat assistance is available! Connecting you with StitchShe Support...");
    }

    function toggleMobileNav() {
      showToast("Mobile navigation menu toggled.");
    }

    /**
     * Toast Notification Helper
     */
    let toastTimeout = null;
    function showToast(message) {
      const toast = document.getElementById("siteToast");
      const msgElem = document.getElementById("toastMessage");
      if (!toast || !msgElem) return;

      msgElem.textContent = message;
      toast.classList.add("show");

      if (toastTimeout) clearTimeout(toastTimeout);
      toastTimeout = setTimeout(() => {
        toast.classList.remove("show");
      }, 4000);
    }

    // Keyboard accessibility: Escape key closes modals and dropdowns
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        closeNewsletterModal();
        document.querySelectorAll(".subcategory-item.open").forEach(item => {
          item.classList.remove("open");
        });
      }
    });

    /**
     * Escape HTML string helper
     */
    function escapeHtml(str) {
      if (!str) return '';
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    }

    /**
     * Dynamically re-render Category Cards from fresh API / Local DB data
     */
    function renderCategoryCards(catData) {
      const container = document.getElementById("categoriesListContainer");
      if (!container || !catData) return;

      // Extract top categories robustly from any response shape
      let topCategories = [];
      if (Array.isArray(catData.top)) {
        topCategories = [...catData.top];
      } else if (Array.isArray(catData.categories)) {
        topCategories = [...catData.categories];
      } else if (Array.isArray(catData)) {
        topCategories = [...catData];
      }

      // Extract sub categories robustly
      let subCategories = [];
      if (Array.isArray(catData.sub)) {
        subCategories = [...catData.sub];
      } else if (Array.isArray(catData.subcategories)) {
        subCategories = [...catData.subcategories];
      } else if (catData.categories && Array.isArray(catData.categories.sub)) {
        subCategories = [...catData.categories.sub];
      }

      // Extract sub-sub categories robustly
      let subsubCategories = [];
      if (Array.isArray(catData.subsub)) {
        subsubCategories = [...catData.subsub];
      } else if (Array.isArray(catData.subsubcategories)) {
        subsubCategories = [...catData.subsubcategories];
      } else if (catData.categories && Array.isArray(catData.categories.subsub)) {
        subsubCategories = [...catData.categories.subsub];
      }

      // Sort top categories alphabetically
      topCategories.sort((a, b) => (a.name || '').localeCompare(b.name || '', undefined, { sensitivity: 'base' }));

      if (topCategories.length === 0) {
        container.innerHTML = '<div style="color: #64748b; padding: 24px; text-align: center; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 4px;">No categories found. Click the sync icon to fetch categories from Brilliant Directories.</div>';
        return;
      }

      let html = '';

      topCategories.forEach(top => {
        const topId = parseInt(top.id !== undefined ? top.id : (top.profession_id || 0), 10);
        const topName = top.name || '';

        // Filter direct child subcategories
        const childSubs = subCategories.filter(sub => {
          const pId = parseInt(sub.parentId !== undefined ? sub.parentId : (sub.profession_id || 0), 10);
          return pId === topId;
        });
        childSubs.sort((a, b) => (a.name || '').localeCompare(b.name || '', undefined, { sensitivity: 'base' }));

        const topSlug = top.slug || ('category-' + topId);

        html += `
          <article class="category-card" id="card_top_${topId}" data-name="${escapeHtml(topName.toLowerCase())}">
            <div class="category-card-header">
              <div class="category-card-title-wrap" onclick="toggleCardAccordion(event, 'card_top_${topId}')">
                <span>${escapeHtml(topName)}</span>
                <i class="fa-solid fa-chevron-down category-card-chevron"></i>
              </div>
              <a href="search_results.php?category=${encodeURIComponent(topSlug)}" target="_blank" class="category-card-view-all" title="View ${escapeHtml(topName)} in new tab">View All <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 10px; margin-left: 3px;"></i></a>
            </div>

            <div class="category-card-body">
        `;

        if (childSubs.length === 0) {
          html += '<span style="color: #94a3b8; font-size: 12px; font-style: italic;">No sub-categories listed</span>';
        } else {
          childSubs.forEach(sub => {
            const subId = parseInt(sub.id !== undefined ? sub.id : (sub.service_id || 0), 10);
            const subName = sub.name || '';
            const subSlug = sub.slug || ('service-' + subId);

            // Filter child sub-sub categories
            const childSubSubs = subsubCategories.filter(ss => {
              const mId = parseInt(ss.parentId !== undefined ? ss.parentId : (ss.master_id || 0), 10);
              return mId === subId;
            });
            childSubSubs.sort((a, b) => (a.name || '').localeCompare(b.name || '', undefined, { sensitivity: 'base' }));
            const hasChildren = childSubSubs.length > 0;

            html += `
              <div class="subcategory-item" id="item_sub_${subId}" data-name="${escapeHtml(subName.toLowerCase())}">
                <div class="subcategory-header-line">
                  <a 
                    href="search_results.php?category=${encodeURIComponent(subSlug)}" 
                    target="_blank"
                    class="subcategory-link" 
                    title="View ${escapeHtml(subName)} in new tab"
                  >
                    <span class="subcat-text">${escapeHtml(subName)}</span>
                    <i class="fa-solid fa-arrow-up-right-from-square url-ext-icon" style="font-size: 10px; margin-left: 4px; opacity: 0.7;"></i>
                  </a>
            `;

            if (hasChildren) {
              html += `
                  <button 
                    type="button" 
                    class="subsub-caret-btn" 
                    onclick="toggleSubSub(event, 'sub_${subId}')" 
                    title="Toggle Sub-Categories" 
                    aria-label="Toggle Sub-Categories"
                  >
                    <i class="fa-solid fa-chevron-down subcategory-chevron"></i>
                  </button>
                </div>
                <div class="subsub-collapse" id="sub_${subId}">
              `;
              childSubSubs.forEach(ss => {
                const ssId = parseInt(ss.id !== undefined ? ss.id : (ss.service_id || 0), 10);
                const ssName = ss.name || '';
                const ssSlug = ss.slug || ('service-' + ssId);
                html += `
                  <a href="search_results.php?category=${encodeURIComponent(ssSlug)}" target="_blank" class="subsub-link" title="View ${escapeHtml(ssName)} in new tab">
                    <span>${escapeHtml(ssName)}</span>
                    <i class="fa-solid fa-arrow-up-right-from-square url-ext-icon" style="font-size: 9px; margin-left: 4px; opacity: 0.6;"></i>
                  </a>
                `;
              });
              html += `</div>`;
            } else {
              html += `</div>`;
            }

            html += `</div>`;
          });
        }

        html += `
            </div>
          </article>
        `;
      });

      container.innerHTML = html;

      // Maintain any active filter query or ensure no-match message is hidden
      const searchInput = document.getElementById("categoryFilterInput");
      if (searchInput && searchInput.value.trim() !== "") {
        handleCategoryFilter(searchInput.value);
      } else {
        const noMsg = document.getElementById("noCategoriesMessage");
        if (noMsg) noMsg.style.display = "none";
      }
    }

    /**
     * API Category Sync Function:
     * - syncWithBd = false: Quick fetch from localhost MySQL database via api-categories.php
     * - syncWithBd = true:  Triggers Brilliant Directories API sync, updates localhost MySQL, then updates UI
     */
    let isSyncingApi = false;
    async function syncCategoriesFromApi(syncWithBd = false, showFeedback = true) {
      if (isSyncingApi) return;
      isSyncingApi = true;

      const syncBtn = document.getElementById("apiSyncBtn");
      const syncIcon = document.getElementById("apiSyncIcon");
      if (syncIcon) syncIcon.classList.add("fa-spin");
      if (syncBtn) syncBtn.classList.add("syncing");

      const apiUrl = 'api-categories.php' + (syncWithBd ? '?sync=1' : '');

      try {
        const response = await fetch(apiUrl, {
          method: 'GET',
          headers: {
            'Accept': 'application/json'
          },
          cache: 'no-cache'
        });

        if (!response.ok) {
          throw new Error('API server returned status ' + response.status);
        }

        const data = await response.json();

        if (data && data.status === 'success') {
          // Pass full data object or categories
          const payload = (data.categories && typeof data.categories === 'object' && !Array.isArray(data.categories))
            ? data.categories
            : data;
          renderCategoryCards(payload);

          const now = new Date();
          const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
          const statusMsg = syncWithBd 
            ? `Synced with Brilliant Directories API & Localhost DB at ${timeStr}`
            : `Updated from Localhost DB at ${timeStr}`;

          const indicator = document.getElementById("apiSyncIndicator");
          const statusText = document.getElementById("apiSyncStatusText");
          if (indicator && statusText) {
            statusText.textContent = statusMsg;
            indicator.style.display = "inline-flex";
          }

          if (showFeedback) {
            showToast(statusMsg);
          }
        } else if (showFeedback) {
          showToast("API Notice: " + (data.message || "Failed to update categories"));
        }
      } catch (err) {
        console.warn("API categories fetch error:", err);
        if (showFeedback) {
          showToast("Could not contact categories API. Local database cache active.");
        }
      } finally {
        isSyncingApi = false;
        if (syncIcon) syncIcon.classList.remove("fa-spin");
        if (syncBtn) syncBtn.classList.remove("syncing");
      }
    }

    // Auto-update from API when returning to this browser tab (seamless sync)
    window.addEventListener("focus", () => {
      syncCategoriesFromApi(false, false);
    });

    // Check if ?sync=1 in URL
    if (window.location.search.includes("sync=1") || window.location.search.includes("sync=true")) {
      setTimeout(() => {
        syncCategoriesFromApi(true, true);
        if (window.history.replaceState) {
          window.history.replaceState({}, document.title, window.location.pathname);
        }
      }, 200);
    }
  </script>
</body>
</html>

