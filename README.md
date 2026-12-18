# StitchShe Directory (CloneBD-Site-58413)

A local development clone and companion application for the **StitchShe** Brilliant Directories (BD) platform (`stitchshe.directoryup.com`). It includes a public member directory, category browser, member portal (`/account/`), administrative management suite, and bidirectional synchronization between local MySQL/MariaDB and the Brilliant Directories API v2.

> [!NOTE]
> For a full walkthrough of all modules and troubleshooting, see [`PROJECT_SETUP_GUIDE.md`](PROJECT_SETUP_GUIDE.md).

---

## Table of Contents

1. [Verified Environment & Prerequisites](#1-verified-environment--prerequisites)
2. [Project Structure](#2-project-structure)
3. [Step-by-Step Windows XAMPP Setup](#3-step-by-step-windows-xampp-setup)
4. [Startup URLs & Post-Install Verification](#4-startup-urls--post-install-verification)
5. [Two-Way Synchronization (Local <-> BD Cloud)](#5-two-way-synchronization-local---bd-cloud)
6. [Development Standards](#6-development-standards)

---

## 1. Verified Environment & Prerequisites

Tested on the reference Windows XAMPP stack:
- **PHP:** `8.2.12` (CLI/Apache module)
- **Apache:** `2.4.58` (Win64) with `mod_rewrite` and `mod_headers` enabled
- **Database:** MariaDB `10.4.32` (or MySQL `5.7+` / `8.0+`)
- **Required PHP Extensions:** `pdo_mysql`, `mysqli`, `curl`, `mbstring`, `openssl`, `json`, `fileinfo`, `gd`, `exif`
- **Composer (Optional for Part-B Review):** Only needed if testing outbound SMTP email delivery (`phpmailer/phpmailer`). All Part-B modules, login, dashboards, and media flows work without `vendor/` or PHPMailer.
- **Git for Windows:** To clone the repository

> [!IMPORTANT]
> **Securely Shared Files (Not in Git):**  
> `config.php`, the active `.env` configuration file, and the database SQL dump (`db/launc58413_directory16-12-2026.sql`) are excluded from Git and shared separately via secure sharing. Place `config.php` and `.env` in the project root and the `.sql` dump in `db/` before starting the application. All `uploads/` media assets (**389 files**) are included in the repository.

---

## 2. Project Structure

```plaintext
CloneBD-Site-58413/
├── account/                    # Logged-in member portal pages
├── admin/                      # Admin helper endpoints
├── api/                        # Webhook and API integration endpoints
├── db/                         # Place shared SQL dump here (gitignored)
├── directory/                  # Directory listing components
├── images/, logos/, photos/, pictures/, covers/  # Static & member media assets
├── member-posts/               # 14 post-type templates & modules
├── module6/                    # Admin content/widget helpers
├── uploads/                    # 389 existing Part-B media/upload files included in Git (future uploads gitignored)
├── vendor/                     # Optional Composer dependencies (gitignored; only needed for SMTP email delivery)
├── .env.example                # Environment template (copy to .env if not provided)
├── .htaccess                   # Apache rewrite rules (RewriteBase /CloneBD-Site-58413/)
├── composer.json               # PHP dependency manifest
├── config.php                  # Env loader, DB connection, and BD API sync helpers (gitignored; provided separately)
├── bd_template_helpers.php     # Core BD template & base-path helpers
├── home.php                    # Public directory homepage
├── categories.php              # Category browsing & sync
├── search_results.php          # Member search directory
├── profile_view.php            # Dynamic public member profile viewer
├── login.php                   # Member/admin login
├── dashboard.php               # Admin dashboard
├── membershipLevels.php        # Membership plan manager
├── postTypes.php               # Post types & data categories manager
├── formBuilder.php             # Form manager & field editor
├── emailTemplates.php          # Email template designer
└── websiteServices.php         # BD website services & diagnostics
```

---

## 3. Step-by-Step Windows XAMPP Setup

Replace `<XAMPP_ROOT>` below with your actual XAMPP installation path on any Windows drive (for example, `C:\xampp`, `D:\xampp`, or `E:\tools\xampp`).

### Step 1: Clone the Repository
Keep the cloned folder name `CloneBD-Site-58413` inside `<XAMPP_ROOT>\htdocs\` so the existing `.htaccess` `RewriteBase /CloneBD-Site-58413/` works without modifying routing:

```powershell
cd <XAMPP_ROOT>\htdocs
git clone https://github.com/lavanyaBlabs/CloneBD-Site-58413.git CloneBD-Site-58413
cd CloneBD-Site-58413
```

### Step 2: Composer Dependencies (Optional / Outside Part-B Scope)
Part-B modules, login, dashboards, forms, widgets, and media rendering **do not require** `vendor/` or PHPMailer. Only run `composer install` if you explicitly need to test outbound SMTP email delivery.

### Step 3: Place Securely Shared `config.php` and `.env`
- **Required:** Place both the securely shared `config.php` and `.env` files directly in `<XAMPP_ROOT>\htdocs\CloneBD-Site-58413\` before starting the application (both are excluded from Git via `.gitignore`).
- **Or if creating `.env` from template:** Copy `.env.example` to `.env` and fill in your local DB, BD API, SMTP, and admin values:
  ```powershell
  Copy-Item .env.example .env
  ```
- **Note on `DB_NAME`:** `config.php` defaults `DB_NAME` to `launc58413_directory`. Keep that database name when importing the dump.

### Step 4: Configure Apache & PHP in XAMPP
1. Open `<XAMPP_ROOT>\apache\conf\httpd.conf` and verify:
   - `LoadModule rewrite_module modules/mod_rewrite.so` is uncommented.
   - `LoadModule headers_module modules/mod_headers.so` is uncommented.
   - Your `<Directory "<XAMPP_ROOT>/htdocs">` block has `AllowOverride All` and `Require all granted`.
2. Open `<XAMPP_ROOT>\php\php.ini` and verify these extensions are enabled:
   `curl`, `pdo_mysql`, `mysqli`, `mbstring`, `openssl`, `fileinfo`, `gd`, `exif`.
3. Open `<XAMPP_ROOT>\mysql\bin\my.ini` and ensure `max_allowed_packet=64M` under `[mysqld]` for large SQL imports.
4. Start (or restart) **Apache** and **MySQL** in the XAMPP Control Panel.

### Step 5: Create & Import the Local Database
Place the securely shared SQL dump (e.g., `launc58413_directory16-12-2026.sql`) into `<XAMPP_ROOT>\htdocs\CloneBD-Site-58413\db\`, then import via CLI (recommended for ~36 MB dumps):

```powershell
cd <XAMPP_ROOT>\mysql\bin
.\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS launc58413_directory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
.\mysql.exe -u root launc58413_directory < "<XAMPP_ROOT>\htdocs\CloneBD-Site-58413\db\launc58413_directory16-12-2026.sql"
```
*(Add `-p` after `-u root` if your MySQL `root` user has a password.)*

### Step 6: Verify Included Upload Directories & Media
All 5 required `uploads/` subdirectories (`digital_products`, `forms`, `news-pictures`, `news-pictures-thumbnails`, `reviews`) and **389 existing media files** (including `uploads/news-pictures/445-chennai-blog-post-image-20261003120420.webp`) are already included in the repository. Future uploads remain ignored via `.gitignore`.

---

## 4. Startup URLs & Post-Install Verification

### Key URLs
| Area | Local URL |
| :--- | :--- |
| **Home Page** | `http://localhost/CloneBD-Site-58413/home.php` |
| **Search Directory** | `http://localhost/CloneBD-Site-58413/search_results.php` |
| **Categories** | `http://localhost/CloneBD-Site-58413/categories.php` |
| **Member Login** | `http://localhost/CloneBD-Site-58413/login.php` |
| **Member Dashboard** | `http://localhost/CloneBD-Site-58413/account/home.php` |
| **Admin Dashboard** | `http://localhost/CloneBD-Site-58413/dashboard.php` |
| **Membership Plans** | `http://localhost/CloneBD-Site-58413/membershipLevels.php` |

*(If Apache is configured on a custom port such as `8080`, use `http://localhost:8080/CloneBD-Site-58413/...`.)*

### Quick Verification Checklist
1. Open `http://localhost/CloneBD-Site-58413/home.php` — verify `HTTP 200` and that homepage sections render without fatal PHP errors.
2. Open `http://localhost/CloneBD-Site-58413/search_results.php` and `categories.php` — verify member listings and categories load from `launc58413_directory`.
3. Open `http://localhost/CloneBD-Site-58413/login.php` — verify login works using test account credentials provided with the shared database/configuration.
4. Open `http://localhost/CloneBD-Site-58413/dashboard.php` — verify the admin dashboard loads.
5. Verify clean URL rewriting (e.g., `/CloneBD-Site-58413/login` or `/CloneBD-Site-58413/pricing`) works via `.htaccess`.

---

## Part-B Review - Single IDE Setup Prompt

Copy and paste the prompt below into **Antigravity**, **Cursor**, or **Codex** immediately after cloning the GitHub repository:

```text
Set up and verify the CloneBD-Site-58413 project locally on this Windows machine for a Part-B review. Follow these instructions strictly:

1. Read `README.md` and `PROJECT_SETUP_GUIDE.md` in the repository root first.
2. Auto-detect the installed XAMPP path on any Windows drive (e.g., `C:\xampp`, `D:\xampp`, `E:\tools\xampp`) and verify PHP (8.1/8.2+), Apache (with `mod_rewrite` and `mod_headers` + `AllowOverride All`), MySQL/MariaDB, and required PHP extensions (`pdo_mysql`, `mysqli`, `curl`, `mbstring`, `openssl`, `json`, `fileinfo`, `gd`, `exif`).
3. Preserve the exact `CloneBD-Site-58413` project folder name and all existing `.htaccess` / application routing without modifying routing or source files.
4. Place the securely provided `config.php` and `.env` files in the project root (`CloneBD-Site-58413\`) before starting the application. Never print, log, or expose any credentials, API keys, passwords, or secrets.
5. Locate the separately provided `launc58413_directory16-12-2026.sql` dump (expected in `db/`), and import it into the `launc58413_directory` database (`utf8mb4_unicode_ci`). Before overwriting or dropping any existing database or tables with the same name, STOP and ask me for confirmation.
6. Verify that all required `uploads/` subdirectories (`digital_products`, `forms`, `news-pictures`, `news-pictures-thumbnails`, `reviews`) and all 389 existing media files included in the repository (including `uploads/news-pictures/445-chennai-blog-post-image-20261003120420.webp`) are present.
7. Treat Composer (`composer install`), `vendor/`, and PHPMailer / SMTP email delivery as outside the current Part-B review scope (do not install Composer or send emails).
8. Start Apache and MySQL in XAMPP and verify the localhost application URL (`http://localhost/CloneBD-Site-58413/home.php` or the active Apache port).
9. Using safe local review data only (and without sending emails or performing any production/Main BD writes), test and verify:
   - Member login (`login.php`) and Member Portal (`account/home.php`)
   - Admin dashboard (`dashboard.php`), Post Types (`postTypes.php`), Form Builder (`formBuilder.php`), and Widgets (`api-widgets.php`)
   - Member profiles (`profile_view.php`)
   - Part-B modules: Post Types (`member-posts.php`), Photo Albums, Events (`my-tickets.php`, `my-event-bookings.php`), Properties, Digital Products, Forms, and Reviews
10. Report a concise summary covering: setup result, working localhost URL, tested Part-B modules, any missing requirements, and any errors encountered. If any error or missing requirement occurs, STOP and report it instead of blindly modifying application code.
```

---

## 5. Two-Way Synchronization (Local <-> BD Cloud)

- **Localhost -> Live BD Cloud:** Profile/listing updates made locally save to local MySQL and sync via BD API v2 when `BD_API_KEY` is configured in `.env`.
- **Live BD Cloud -> Localhost:** Trigger **Sync from BD Cloud** in member portal pages or **API Sync** in `categories.php` / admin tools.

---

## 6. Development Standards

Follow [`.agents/skills/bug-prevention/SKILL.md`](.agents/skills/bug-prevention/SKILL.md) and [`GEMINI.md`](GEMINI.md):
- Maintain two-way sync between Local DB and Live BD API.
- Fetch UI data dynamically from PHP/MySQL endpoints (no hardcoded mock data in JS).
- Keep cURL timeouts lean and avoid blocking sequential loops.
