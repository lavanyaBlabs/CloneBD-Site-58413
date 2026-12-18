<?php
// navbar.php - Reusable Top Header and Navbar Component for StitchShe
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

require_once __DIR__ . '/config.php';
$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// 1. Resolve User and Session Context
$userId = (int)($userId ?? $_SESSION['user_id'] ?? 0);
if ($userId <= 0 && !empty($_SESSION['member_logged_in'])) {
    $userId = (int)($_SESSION['user_id'] ?? 0);
}
$isLoggedIn = ($userId > 0) || (!empty($_SESSION['member_logged_in']) && !empty($_SESSION['user_id']));

// 2. Page Detection: Check if current page is getmatched.php
$curScript = basename((string)($_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? '')));
$curUri = (string)($_SERVER['REQUEST_URI'] ?? '');
$isGetMatchedPage = ($curScript === 'getmatched.php' || strpos($curUri, 'getmatched') !== false || !empty($GLOBALS['is_getmatched_page']));

// 3. Logged-in visitors OR other pages: Strictly preserve existing standard account/member navbar
if (!$isGetMatchedPage || $isLoggedIn) {
    require __DIR__ . '/account/navbar.php';
    return;
}

// 4. Non-Logged-In Guest Visitor on getmatched.php: Pixel-perfect header matching screenshot
$localLogo = __DIR__ . '/images/logo-1790645318-9085.png';
if (file_exists($localLogo)) {
    $logoPath = $siteBase . '/images/logo-1790645318-9085.png';
} else {
    $logoPath = 'https://stitchshe.directoryup.com/images/logo-1790645318-9085.png';
}
?>

<style id="bd-guest-navbar-styles">
/* Top Header */
.header-top {
    background: #ffffff;
    border-bottom: 1px solid #e9ecef;
    padding: 12px 35px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-sizing: border-box;
    width: 100%;
}
.header-logo img {
    height: 42px;
    object-fit: contain;
    display: block;
}
.header-guest-actions {
    display: inline-flex;
    align-items: center;
    gap: 22px;
}
.header-guest-phone {
    font-size: 13.5px;
    font-weight: 600;
    color: #333333;
    letter-spacing: 0.2px;
    white-space: nowrap;
}
.header-guest-link {
    font-size: 13.5px;
    font-weight: 600;
    color: #333333;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: color 0.15s ease, opacity 0.15s ease;
    white-space: nowrap;
}
.header-guest-link i {
    font-size: 14px;
    color: #333333;
}
.header-guest-link:hover {
    color: #000000;
    text-decoration: none;
    opacity: 0.85;
}
.header-guest-btn-join {
    background: #212121;
    color: #ffffff !important;
    font-size: 13px;
    font-weight: 600;
    padding: 8px 18px;
    border-radius: 4px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: background 0.18s ease, transform 0.15s ease;
    white-space: nowrap;
    border: none;
    cursor: pointer;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}
.header-guest-btn-join i {
    font-size: 14px;
    color: #ffffff;
}
.header-guest-btn-join:hover {
    background: #0a0a0a;
    color: #ffffff !important;
    text-decoration: none;
    transform: translateY(-1px);
}

/* Dark Navy Main Navigation Bar */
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
.nav-link-item:hover, .nav-link-item.active {
    background: rgba(255, 255, 255, 0.12);
    color: #ffffff;
}

@media (max-width: 992px) {
    .header-top {
        padding: 12px 18px;
    }
    .header-guest-actions {
        gap: 14px;
    }
    .main-navbar {
        width: 100% !important;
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
    .header-top {
        flex-direction: column;
        gap: 12px;
        padding: 12px 15px !important;
    }
    .header-guest-actions {
        flex-wrap: wrap;
        justify-content: center;
        gap: 12px;
    }
    .header-logo img {
        height: 36px !important;
    }
    .header-guest-btn-join {
        padding: 7px 14px;
        font-size: 12px;
    }
}
</style>

<!-- Top Header with Logo and Non-Logged-In Guest Actions -->
<header class="header-top">
    <div class="header-logo">
        <a href="<?= htmlspecialchars($siteBase) ?>/home.php">
            <img src="<?= htmlspecialchars($logoPath) ?>" alt="StitchShe">
        </a>
    </div>
    <div class="header-guest-actions">
        <span class="header-guest-phone">0987654323</span>
        <a href="<?= htmlspecialchars($siteBase) ?>/contact-us.php" class="header-guest-link">
            <i class="fa fa-envelope-o"></i> <span>Contact</span>
        </a>
        <a href="<?= htmlspecialchars($siteBase) ?>/login.php" class="header-guest-link">
            <i class="fa fa-sign-in"></i> <span>Login</span>
        </a>
        <a href="<?= htmlspecialchars($siteBase) ?>/pricing.php" class="header-guest-btn-join">
            <i class="fa fa-plus-circle"></i> <span>Boutique &amp; Tailorls – Join Today</span>
        </a>
    </div>
</header>

<!-- Main Navigation Bar -->
<nav class="main-navbar">
    <div class="main-nav-inner">
        <a href="<?= htmlspecialchars($siteBase) ?>/home.php" class="nav-link-item">Home</a>
        <a href="<?= htmlspecialchars($siteBase) ?>/categories.php" class="nav-link-item">Categories</a>
        <a href="<?= htmlspecialchars($siteBase) ?>/search_results.php" class="nav-link-item">Search Directory</a>
        <a href="<?= htmlspecialchars($siteBase) ?>/home.php#blog" class="nav-link-item">Website Blog</a>
        <a href="<?= htmlspecialchars($siteBase) ?>/home.php#about" class="nav-link-item">About Us</a>
        <a href="<?= htmlspecialchars($siteBase) ?>/home.php#galleries" class="nav-link-item">Media Galleries</a>
        <a href="<?= htmlspecialchars($siteBase) ?>/home.php#articles" class="nav-link-item">Articles</a>
        <a href="<?= htmlspecialchars($siteBase) ?>/home.php#jobs" class="nav-link-item">Job</a>
    </div>
</nav>
