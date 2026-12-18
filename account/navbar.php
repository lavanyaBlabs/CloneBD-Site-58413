<?php
// account/navbar.php - Reusable Brilliant Directories Header Top and Main Navbar Component
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

require_once __DIR__ . '/../config.php';
if (file_exists(__DIR__ . '/../bd_template_helpers.php')) {
    require_once __DIR__ . '/../bd_template_helpers.php';
}

$siteBase = function_exists('bd_get_site_base_path') ? bd_get_site_base_path() : '/CloneBD-Site-58413';

// 1. Resolve User and Session Context if not already set by parent page
$userId = (int)($userId ?? $_SESSION['user_id'] ?? 0);
if ($userId <= 0 && !empty($_SESSION['member_logged_in'])) {
    $userId = (int)($_SESSION['user_id'] ?? 0);
}

if (!isset($pdo) || !$pdo) {
    $pdo = getDbConnection();
}

// 2. Resolve Plan Context
if (empty($planCtx) && $pdo && $userId > 0 && function_exists('bd_get_member_plan_context')) {
    $planCtx = bd_get_member_plan_context($userId, $pdo);
}

if (!isset($planName) || $planName === '') {
    $planName = $planCtx['plan_name'] ?? 'Standard Member';
}

// 3. Resolve User Names
if (!isset($firstName) || $firstName === '') {
    $firstName = $_SESSION['user_first_name'] ?? ($_SESSION['first_name'] ?? '');
}
if (!isset($userName) || $userName === '') {
    $userName = $_SESSION['user_name'] ?? '';
}

if (($userName === '' || $firstName === '') && $pdo && $userId > 0) {
    try {
        $stU = $pdo->prepare("SELECT first_name, last_name, company, filename FROM users_data WHERE user_id = ? LIMIT 1");
        $stU->execute([$userId]);
        $uRow = $stU->fetch(PDO::FETCH_ASSOC);
        if ($uRow) {
            if ($firstName === '') {
                $firstName = trim((string)($uRow['first_name'] ?? '')) ?: 'Member';
            }
            if ($userName === '') {
                $fullName = trim(($uRow['first_name'] ?? '') . ' ' . ($uRow['last_name'] ?? ''));
                $userName = $fullName ?: ($uRow['company'] ?? 'Member');
            }
            if (empty($userFilename) && !empty($uRow['filename'])) {
                $userFilename = $uRow['filename'];
            }
        }
    } catch (\Throwable $e) {}
}

if (empty($firstName)) {
    $firstName = 'Member';
}
if (empty($userName)) {
    $userName = 'Member';
}

// 4. Resolve Logo Path
if (!isset($logoPath) || empty($logoPath)) {
    $localLogo = __DIR__ . '/../images/logo-1790645318-9085.png';
    if (file_exists($localLogo)) {
        $logoPath = $siteBase . '/images/logo-1790645318-9085.png';
    } else {
        $logoPath = 'https://stitchshe.directoryup.com/images/logo-1790645318-9085.png';
    }
}

// 5. Resolve Avatar and Fallbacks
$defaultAvatarPlaceholder = 'https://stitchshe.directoryup.com/images/png-transparent-user-profile-computer-icons-avatar-profile-s-free-angle-rectangle-profile-cliparts-free-thumbnail.png';
if (!isset($avatarFallbackUrl) || empty($avatarFallbackUrl)) {
    $avatarFallbackUrl = $defaultAvatarPlaceholder;
}

if (!isset($avatarPath) || empty($avatarPath)) {
    $avatarPath = $defaultAvatarPlaceholder;
    if ($pdo && $userId > 0) {
        try {
            $stPhoto = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'photo' ORDER BY photo_id DESC LIMIT 1");
            $stPhoto->execute([$userId]);
            $avatarFile = $stPhoto->fetchColumn();
            if ($avatarFile) {
                $cleanAv = ltrim((string)$avatarFile, '/');
                if (file_exists(__DIR__ . '/../pictures/profile/' . $cleanAv)) {
                    $avatarPath = $siteBase . '/pictures/profile/' . $cleanAv . '?v=' . filemtime(__DIR__ . '/../pictures/profile/' . $cleanAv);
                } else {
                    $avatarPath = 'https://stitchshe.directoryup.com/pictures/profile/' . $cleanAv;
                }
            } else {
                $stLogo = $pdo->prepare("SELECT file FROM users_photo WHERE user_id = ? AND type = 'logo' ORDER BY photo_id DESC LIMIT 1");
                $stLogo->execute([$userId]);
                $logoFile = $stLogo->fetchColumn();
                if ($logoFile) {
                    $cleanLg = ltrim((string)$logoFile, '/');
                    if (file_exists(__DIR__ . '/../logos/profile/' . $cleanLg)) {
                        $avatarPath = $siteBase . '/logos/profile/' . $cleanLg . '?v=' . filemtime(__DIR__ . '/../logos/profile/' . $cleanLg);
                    } else {
                        $avatarPath = 'https://stitchshe.directoryup.com/logos/profile/' . $cleanLg;
                    }
                }
            }
        } catch (\Throwable $e) {}
    }
}

// 6. Resolve Public Listing URL
if (!isset($publicListingUrl) || empty($publicListingUrl)) {
    if (!empty($userFilename)) {
        $publicListingUrl = $siteBase . '/' . ltrim((string)$userFilename, '/');
    } else {
        $publicListingUrl = $siteBase . '/account/home';
    }
}
?>

<style id="bd-navbar-styles">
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
.header-user-area {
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
.nav-link-item:hover, .nav-link-item.active {
    background: rgba(255, 255, 255, 0.12);
    color: #ffffff;
}

@media (max-width: 992px) {
    .header-top {
        padding: 12px 15px;
    }
    .nav-link-item {
        padding: 10px 14px;
        font-size: 12px;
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
    }
}
</style>

<!-- Top Bar with Logo and User Pill -->
<header class="header-top">
    <div class="header-logo">
        <a href="<?= htmlspecialchars($siteBase) ?>/home.php">
            <img src="<?= htmlspecialchars($logoPath) ?>" alt="StitchShe">
        </a>
    </div>
    <div class="header-user-area" id="header_user_area">
        <button type="button" class="header-user-pill" id="header_user_dropdown_btn" aria-expanded="false" aria-haspopup="true">
            <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="header-user-avatar" onerror="if(this.src.indexOf('stitchshe.directoryup.com')===-1 && '<?= htmlspecialchars($avatarFallbackUrl) ?>'){this.src='<?= htmlspecialchars($avatarFallbackUrl) ?>';}">
            <span class="header-user-name">Welcome, <?= htmlspecialchars($firstName) ?></span>
            <i class="fa fa-caret-down header-user-caret"></i>
        </button>

        <!-- User Profile Dropdown Menu Popover -->
        <div class="header-dropdown-menu" id="header_dropdown_menu">
            <div class="dropdown-avatar-wrap">
                <img src="<?= htmlspecialchars($avatarPath) ?>" alt="<?= htmlspecialchars($userName) ?>" class="dropdown-avatar-img" onerror="if(this.src.indexOf('stitchshe.directoryup.com')===-1 && '<?= htmlspecialchars($avatarFallbackUrl) ?>'){this.src='<?= htmlspecialchars($avatarFallbackUrl) ?>';}">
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
                <a href="<?= htmlspecialchars($siteBase) ?>/account/home" class="dropdown-btn-action">Dashboard</a>
            </div>

            <div class="dropdown-logout-wrap">
                <a href="<?= htmlspecialchars($siteBase) ?>/login.php?logout=1" class="dropdown-logout-link">Logout</a>
            </div>
        </div>
    </div>
</header>

<!-- Main Navigation Bar -->
<?php if (empty($planCtx['hide_main_menu'])): ?>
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
<?php endif; ?>

<script>
(function() {
    function initHeaderDropdown() {
        var dropdownBtn = document.getElementById('header_user_dropdown_btn');
        var dropdownMenu = document.getElementById('header_dropdown_menu');
        if (!dropdownBtn || !dropdownMenu || dropdownBtn.dataset.bound) return;
        dropdownBtn.dataset.bound = '1';
        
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
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHeaderDropdown);
    } else {
        initHeaderDropdown();
    }
})();
</script>
