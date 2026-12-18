<?php
// devTools.php - StitchShe Administration Console - Developer Hub
declare(strict_types=1);

require_once __DIR__ . '/config.php';
requireAdminSession();

$current_page = 'devTools.php';
date_default_timezone_set('Asia/Kolkata');
$websiteTimeStr = date('D, M j Y h:i a') . ' UTC+05:30';
$localSiteBasePath = function_exists('bd_get_site_base_path') ? rtrim((string)bd_get_site_base_path(), '/') : '/CloneBD-Site-58413';
$phpMyAdminUrl = 'http://localhost/phpmyadmin/index.php?route=/database/structure&db=launc58413_directory';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    <title>StitchShe Administration Console - Developer Hub</title>

    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="shell.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap">

    <style>
        :root {
            --sidebar-bg: #1b1c1e;
            --bg-body: #ffffff;
        }

        html, body.body {
            background-color: var(--sidebar-bg) !important;
            font-family: 'Inter', "Inter Fallback", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            max-width: 100%;
            overflow-x: hidden;
        }

        .body_container.bd\:shell-main {
            background-color: #ffffff;
            min-height: calc(100vh - 42px);
            padding: 0 24px 48px 24px;
            border-top-left-radius: 12px;
        }

        .devhub-header-bar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 14px;
            padding: 10px 0 6px 0;
            font-size: 11.5px;
            color: #636f7c;
        }
        .devhub-header-bar .build-ver { font-weight: 600; color: #253342; }
        .devhub-header-bar .admin-refresh-cache {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #253342;
            color: #ffffff;
            padding: 5px 11px;
            border-radius: 4px;
            font-size: 11.5px;
            font-weight: 600;
            text-decoration: none;
        }
        .devhub-header-bar .admin-refresh-cache:hover {
            background: #1c2733;
            color: #ffffff;
            text-decoration: none;
        }

        .devhub-container {
            max-width: 960px;
            margin: 18px auto 0 auto;
        }

        .devhub-title {
            font-size: 22px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 5px 0;
            line-height: 1.25;
        }

        .devhub-subtitle {
            font-size: 13px;
            color: #4b5563;
            margin: 0 0 22px 0;
            line-height: 1.45;
        }

        .devhub-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        @media (max-width: 992px) {
            .devhub-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 640px) {
            .devhub-grid {
                grid-template-columns: 1fr;
            }
        }

        .devhub-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 158px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }

        .devhub-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .devhub-card-title {
            font-size: 14.5px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 6px 0;
            line-height: 1.3;
        }

        .devhub-card-desc {
            font-size: 12.5px;
            line-height: 1.5;
            color: #4b5563;
            margin: 0 0 16px 0;
        }

        .devhub-icon-badge {
            width: 38px;
            height: 38px;
            min-width: 38px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }
        .devhub-icon-badge.is-green {
            background: #ecfdf5;
            color: #15803d;
        }
        .devhub-icon-badge.is-amber {
            background: #fef9c3;
            color: #b45309;
        }
        .devhub-icon-badge.is-blue {
            background: #eff6ff;
            color: #2563eb;
        }

        .devhub-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ffffff;
            color: #111827;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            padding: 6px 13px;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.4;
            text-decoration: none;
            cursor: pointer;
            align-self: flex-start;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .devhub-btn:hover,
        .devhub-btn:focus {
            background: #f9fafb;
            border-color: #9ca3af;
            color: #111827;
            text-decoration: none;
            outline: none;
        }
        .devhub-btn i {
            font-size: 11.5px;
            color: #4b5563;
        }
    </style>
</head>
<body id="body" class="body">

    <!-- TOP NAVIGATION BAR -->
    <div class="top_menu bd:shell-top">
        <div class="top_menu_left bd:shell-top-left">
            <a class="switch-website-link bd:shell-top-link" href="dashboard.php" target="_self">
                <i class="bi bi-arrow-left-circle fa-fw"></i>
                <span class="switch-website-text">Switch Website</span>
            </a>
        </div>

        <div class="bd-universal-search" id="universalSearchContainer">
            <div class="universal-search-filter-wrapper">
                <select class="universal-search-filter" id="universalSearchFilter" aria-label="Filter search">
                    <option value="all" selected>All</option>
                    <option value="Members">Members</option>
                    <option value="Web Pages">Web Pages</option>
                    <option value="Forms">Forms</option>
                </select>
                <i class="universal-search-filter-icon bi bi-chevron-down"></i>
            </div>
            <div class="universal-search-main" role="search">
                <input type="text" class="universal-search-input" id="universalSearchInput" placeholder="Search Website..." autocomplete="off">
                <i class="universal-search-icon bi bi-search"></i>
            </div>
        </div>

        <div class="top_menu_right bd:shell-top-right">
            <div class="quick_links bd:shell-top-links">
                <div class="action-links-container header-create-actions bd:shell-quick">
                    <span><i class="bi bi-stars"></i><span>Quick Create</span><i class="bi bi-chevron-down dropdown_toggle"></i></span>
                </div>
                <a class="header-button-link bd:shell-top-action" href="<?php echo htmlspecialchars($localSiteBasePath); ?>/home.php" target="_blank">
                    <span>Visit Website <i class="bi bi-box-arrow-up-right"></i></span>
                </a>
                <div class="bdx bd:shell-account">
                    <button type="button">
                        <i class="bi bi-person-circle"></i><span>My Account</span><i class="bi bi-chevron-down bd:menu-caret"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- REUSED ADMIN SIDEBAR -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- MAIN CONTENT AREA -->
    <div class="body_container bd:shell-main menu_open" data-shell-main="">
        <div class="devhub-header-bar">
            <span class="build-ver">Build Version: 4.0</span>
            <span class="site-time">Website Time: <?php echo htmlspecialchars($websiteTimeStr); ?></span>
            <a href="javascript:location.reload();" class="admin-refresh-cache">
                <i class="fa fa-refresh"></i> Refresh Live Site
            </a>
        </div>

        <div class="devhub-container">
            <h1 class="devhub-title">Developer Hub</h1>
            <p class="devhub-subtitle">Advanced tools for your website and integrations.</p>

            <div class="devhub-grid">
                <!-- 1. Manage API Keys -->
                <div class="devhub-card">
                    <div class="devhub-card-head">
                        <div>
                            <h2 class="devhub-card-title">Manage API Keys</h2>
                            <p class="devhub-card-desc">Activate API credentials so other apps can connect to your website.</p>
                        </div>
                        <div class="devhub-icon-badge is-green" aria-hidden="true">
                            <i class="fa-solid fa-key"></i>
                        </div>
                    </div>
                    <button type="button" class="devhub-btn">Manage API Keys</button>
                </div>

                <!-- 2. Manage Webhooks -->
                <div class="devhub-card">
                    <div class="devhub-card-head">
                        <div>
                            <h2 class="devhub-card-title">Manage Webhooks</h2>
                            <p class="devhub-card-desc">Activate and edit webhook links that send website events to other apps.</p>
                        </div>
                        <div class="devhub-icon-badge is-green" aria-hidden="true">
                            <i class="fa-solid fa-link"></i>
                        </div>
                    </div>
                    <button type="button" class="devhub-btn">Manage Webhooks</button>
                </div>

                <!-- 3. 301 Redirect Rules -->
                <div class="devhub-card">
                    <div class="devhub-card-head">
                        <div>
                            <h2 class="devhub-card-title">301 Redirect Rules</h2>
                            <p class="devhub-card-desc">Create and manage 301 redirect rules for web pages.</p>
                        </div>
                        <div class="devhub-icon-badge is-green" aria-hidden="true">
                            <i class="fa-solid fa-shuffle"></i>
                        </div>
                    </div>
                    <button type="button" class="devhub-btn">Manage Redirects</button>
                </div>

                <!-- 4. Image Settings -->
                <div class="devhub-card">
                    <div class="devhub-card-head">
                        <div>
                            <h2 class="devhub-card-title">Image Settings</h2>
                            <p class="devhub-card-desc">Set the maximum dimensions for member image uploads.</p>
                        </div>
                        <div class="devhub-icon-badge is-amber" aria-hidden="true">
                            <i class="fa-regular fa-image"></i>
                        </div>
                    </div>
                    <button type="button" class="devhub-btn">Edit Image Sizes</button>
                </div>

                <!-- 5. Autosuggest Settings -->
                <div class="devhub-card">
                    <div class="devhub-card-head">
                        <div>
                            <h2 class="devhub-card-title">Autosuggest Settings</h2>
                            <p class="devhub-card-desc">Manage predictive keyword settings as visitors type in the search bar.</p>
                        </div>
                        <div class="devhub-icon-badge is-amber" aria-hidden="true">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </div>
                    </div>
                    <button type="button" class="devhub-btn">Manage Autosuggest</button>
                </div>

                <!-- 6. Robots.txt File -->
                <div class="devhub-card">
                    <div class="devhub-card-head">
                        <div>
                            <h2 class="devhub-card-title">Robots.txt File</h2>
                            <p class="devhub-card-desc">Customize or reset the website's Robots.txt file.</p>
                        </div>
                        <div class="devhub-icon-badge is-amber" aria-hidden="true">
                            <i class="fa-regular fa-file-lines"></i>
                        </div>
                    </div>
                    <button type="button" class="devhub-btn">Edit Robots.txt</button>
                </div>

                <!-- 7. HTACCESS File -->
                <div class="devhub-card">
                    <div class="devhub-card-head">
                        <div>
                            <h2 class="devhub-card-title">HTACCESS File</h2>
                            <p class="devhub-card-desc">Customize or reset the website's HTACCESS file.</p>
                        </div>
                        <div class="devhub-icon-badge is-blue" aria-hidden="true">
                            <i class="fa-solid fa-terminal"></i>
                        </div>
                    </div>
                    <button type="button" class="devhub-btn">Edit HTACCESS</button>
                </div>

                <!-- 8. MySQL Database -->
                <div class="devhub-card">
                    <div class="devhub-card-head">
                        <div>
                            <h2 class="devhub-card-title">MySQL Database</h2>
                            <p class="devhub-card-desc">Access and manage the website's MySQL database.</p>
                        </div>
                        <div class="devhub-icon-badge is-blue" aria-hidden="true">
                            <i class="fa-solid fa-database"></i>
                        </div>
                    </div>
                    <a href="<?php echo htmlspecialchars($phpMyAdminUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="devhub-btn">
                        Open Database <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                    </a>
                </div>

                <!-- 9. cPanel Dashboard -->
                <div class="devhub-card">
                    <div class="devhub-card-head">
                        <div>
                            <h2 class="devhub-card-title">cPanel Dashboard</h2>
                            <p class="devhub-card-desc">Access the website's cPanel dashboard and tools.</p>
                        </div>
                        <div class="devhub-icon-badge is-blue" aria-hidden="true">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>
                    </div>
                    <button type="button" class="devhub-btn">
                        Open cPanel <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://www.optimizecdn.com/directory/cdn/assets/bootstrap/js/jquery.min.js"></script>
    <script src="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/js/bootstrap.min.js"></script>
</body>
</html>
