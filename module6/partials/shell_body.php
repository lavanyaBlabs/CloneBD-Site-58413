
    <!-- ==========================================================================
         TOP NAVIGATION BAR (HEIGHT: 42px, COLOR: #1b1c1e)
         ========================================================================== -->
    <div class="top_menu bd:shell-top">
        <div class="top_menu_left bd:shell-top-left">
            <button type="button" class="mobile-nav-toggle-btn" id="mobileNavToggleBtn" aria-label="Toggle Navigation">
                <i class="bi bi-list"></i>
            </button>
            <a class="m6-mobile-top-back" id="m6MobileTopBack" href="dashboard.php" hidden aria-hidden="true">
                <i class="fa fa-reply" aria-hidden="true"></i><span>Back</span>
            </a>
            <a class="switch-website-link bd:shell-top-link" href="dashboard.php" target="_self">
                <i class="bi bi-arrow-left-circle fa-fw"></i>
                <span class="switch-website-text">Switch Website</span>
            </a>
        </div>

        <!-- Universal Search -->
        <div class="bd-universal-search" id="universalSearchContainer">
            <div class="universal-search-filter-wrapper">
                <select class="universal-search-filter" id="universalSearchFilter" aria-label="Filter search">
                    <option value="all" selected>All</option>
                    <option value="Members">Members</option>
                    <option value="Post Settings">Post Settings</option>
                    <option value="Forms">Forms</option>
                </select>
                <i class="universal-search-filter-icon bi bi-chevron-down"></i>
            </div>
            <div class="universal-search-main" role="search">
                <input type="text" class="universal-search-input" id="universalSearchInput" placeholder="Search Website..." autocomplete="off">
                <i class="universal-search-icon bi bi-search"></i>
            </div>
        </div>

        <!-- Right Quick Actions -->
        <div class="top_menu_right bd:shell-top-right">
            <div class="quick_links bd:shell-top-links">
                <div class="action-links-container header-create-actions bd:shell-quick">
                    <span><i class="bi bi-stars"></i><span>Quick Create</span><i class="bi bi-chevron-down dropdown_toggle"></i></span>
                </div>
                <a class="header-button-link bd:shell-top-action" href="/CloneBD-Site-58413/home.php" target="_blank">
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

    <!-- MAIN CONTAINER WITH SIDEBAR & CONTENT -->
    <div class="layout-container">
        
        <!-- SIDEBAR -->
        <aside class="sidebar" id="mainSidebar">
            <!-- StitchShe Brand Logo Card -->
            <div class="sidebar-brand-box">
                <a href="dashboard.php" class="brand-logo-card">
                    <img src="https://stitchshe.directoryup.com/images/logo-1790645318-9085.png" alt="StitchShe">
                </a>
            </div>

            <ul class="sidebar-menu">
                <!-- Dashboard -->
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <div class="nav-link-left">
                            <i class="bi bi-house"></i>
                            <span>Dashboard</span>
                        </div>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>

                <!-- My Members -->
                <li class="nav-item">
                    <a class="nav-link" href="javascript:void(0)">
                        <div class="nav-link-left">
                            <i class="bi bi-people"></i>
                            <span>My Members</span>
                        </div>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>

                <!-- My Content (Open / Active Category) -->
                <li class="nav-item active">
                    <a class="nav-link" href="javascript:void(0)" id="myContentToggle">
                        <div class="nav-link-left">
                            <i class="bi bi-folder2-open"></i>
                            <span>My Content</span>
                        </div>
                        <i class="bi bi-chevron-down"></i>
                    </a>
                    <!-- Submenu -->
                    <ul class="submenu" id="myContentSubmenu">
                        <li class="submenu-item"><a href="javascript:void(0)">Web Page Builder</a></li>
                        <li class="submenu-item"><a href="javascript:void(0)">Manage Posts</a></li>
                        <li class="submenu-item selected"><a href="postTypes.php?form_name=data_categories&method=View">Edit Post Settings</a></li>
                        <li class="submenu-item"><a href="javascript:void(0)">SEO Templates</a></li>
                        <li class="submenu-item"><a href="javascript:void(0)">Media Manager</a></li>
                    </ul>
                </li>

                <!-- Interactions [3] -->
                <li class="nav-item">
                    <a class="nav-link" href="javascript:void(0)">
                        <div class="nav-link-left">
                            <i class="bi bi-chat-dots"></i>
                            <span>Interactions</span>
                        </div>
                        <span class="nav-badge-pill">3</span>
                    </a>
                </li>

                <!-- Finance -->
                <li class="nav-item">
                    <a class="nav-link" href="javascript:void(0)">
                        <div class="nav-link-left">
                            <i class="bi bi-bar-chart"></i>
                            <span>Finance</span>
                        </div>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>

                <!-- Emails [16] -->
                <li class="nav-item">
                    <a class="nav-link" href="javascript:void(0)">
                        <div class="nav-link-left">
                            <i class="bi bi-envelope-check"></i>
                            <span>Emails</span>
                        </div>
                        <span class="nav-badge-pill">16</span>
                    </a>
                </li>

                <!-- Toolbox -->
                <li class="nav-item">
                    <a class="nav-link" href="javascript:void(0)">
                        <div class="nav-link-left">
                            <i class="bi bi-tools"></i>
                            <span>Toolbox</span>
                        </div>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>

                <!-- Settings -->
                <li class="nav-item">
                    <a class="nav-link" href="javascript:void(0)">
                        <div class="nav-link-left">
                            <i class="bi bi-gear"></i>
                            <span>Settings</span>
                        </div>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>

                <!-- Plugins -->
                <li class="nav-item">
                    <a class="nav-link" href="javascript:void(0)">
                        <div class="nav-link-left">
                            <i class="bi bi-plugin"></i>
                            <span>Plugins</span>
                        </div>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>

                <!-- Developer Hub -->
                <li class="nav-item">
                    <a class="nav-link" href="javascript:void(0)">
                        <div class="nav-link-left">
                            <i class="bi bi-grid"></i>
                            <span>Developer Hub</span>
                        </div>
                    </a>
                </li>
            </ul>

            <div class="sidebar-collapse-btn" id="btnToggleSidebar">
                <i class="bi bi-layout-sidebar" style="font-size: 13px;"></i>
                <span>Collapse</span>
            </div>
        </aside>

        <!-- Backdrop Overlay for Mobile Off-Canvas Sidebar -->
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <!-- MAIN CONTENT -->
