# Project Setup & Installation Guide: CloneBD-Site-58413

> **Complete Beginner-Friendly Step-by-Step Setup Guide for Windows**  
> **Project:** StitchShe Directory (Brilliant Directories Clone)  
> **Target Local Path:** `C:\xampp\htdocs\CloneBD-Site-58413`  
> **Target Local URL:** `http://localhost/CloneBD-Site-58413/`  
> **Last Verified Date:** November 2026

---

## Table of Contents

1. [Project Overview & Architecture](#1-project-overview--architecture)
2. [Required Software & Tools Checklist](#2-required-software--tools-checklist)
3. [Software Installation Steps](#3-software-installation-steps)
4. [Project Placement & Directory Setup](#4-project-placement--directory-setup)
5. [Database Setup & Import](#5-database-setup--import)
6. [Apache & PHP Server Configuration](#6-apache--php-server-configuration)
7. [Environment & Project Configuration (`.env`)](#7-environment--project-configuration-env)
8. [File Storage & Upload Permissions](#8-file-storage--upload-permissions)
9. [Brilliant Directories (BD) API & 2-Way Sync Setup](#9-brilliant-directories-bd-api--2-way-sync-setup)
10. [Email & SMTP Configuration](#10-email--smtp-configuration)
11. [Running & Navigating the Project Locally](#11-running--navigating-the-project-locally)
12. [Comprehensive Test Users & Role Matrix](#12-comprehensive-test-users--role-matrix)
13. [Step-by-Step Use Cases for Each Module & Feature](#13-step-by-step-use-cases-for-each-module--feature)
    - [Module 1: Public Directory, Search & Discovery](#module-1-public-directory-search--discovery)
    - [Module 2: Member Authentication & Access Control](#module-2-member-authentication--access-control)
    - [Module 3: Member Portal & Profile Suite (`/account/`)](#module-3-member-portal--profile-suite-account)
    - [Module 4: Member Posts & Publishing Suite (14 Post Types)](#module-4-member-posts--publishing-suite-14-post-types)
    - [Module 5: Public Interactions, Leads & Reviews](#module-5-public-interactions-leads--reviews)
    - [Module 6: Administration & Content Control Suite](#module-6-administration--content-control-suite)
    - [Module 7: Brilliant Directories 2-Way Live Sync & Automation](#module-7-brilliant-directories-2-way-live-sync--automation)
14. [Post-Installation Verification Checklist](#14-post-installation-verification-checklist)
15. [Comprehensive Troubleshooting Guide](#15-comprehensive-troubleshooting-guide)
16. [Project File Map & Key Locations](#16-project-file-map--key-locations)

---

## 1. Project Overview & Architecture

### What is this project?
**CloneBD-Site-58413** is a full-featured local development clone and companion application for the **StitchShe** platform (`stitchshe.directoryup.com`), built on the **Brilliant Directories (BD)** architecture. It provides:
- A public-facing member directory, category system, member search, and responsive profile pages.
- A logged-in member portal (`/account/`) allowing members to manage contact info, profile photos, listing details, portfolios, and locations.
- An administrative suite (`dashboard.php`, `membershipLevels.php`, `postTypes.php`, `formBuilder.php`, `emailTemplates.php`, `websiteServices.php`).
- A **bidirectional live synchronization engine** linking the local MySQL database with the live Brilliant Directories Cloud API v2.

### Technology Stack & Verified Versions

| Component | Technology | Verified Requirement | Details from Project Source |
| :--- | :--- | :--- | :--- |
| **Backend Language** | PHP | **PHP 8.1 or 8.2** (PHP 8.2.12 recommended) | Uses PHP 8.2 typed parameters, `declare(strict_types=1);`, `Throwable` handling, and match statements. Compatible up to PHP 8.5. |
| **Database Server** | MySQL / MariaDB | **MySQL 5.7+ or MariaDB 10.4+** | InnoDB engine, `utf8mb4` character set, `utf8mb4_unicode_ci` collation. |
| **Web Server** | Apache | **Apache 2.4+** (via XAMPP) | Requires `mod_rewrite` for clean URL routing and `mod_headers`. |
| **Database Connector** | PDO MySQL | `pdo_mysql` PHP extension | Singleton connection pool with automatic fallback in `config.php`. |
| **External API** | Brilliant Directories API v2 | RESTful JSON API via cURL | Uses `X-Api-Key` authentication and custom JSON sync logic. |
| **Email Library** | PHPMailer | `phpmailer/phpmailer` ^6.9 | Required in `composer.json`; install via `composer install` (`vendor/` is gitignored). |
| **Optional Vendor Libs** | PhpSpreadsheet, Dompdf, PdfParser | Installed locally in reference `vendor/` | Not declared in `composer.json` (`composer.lock` absent); only `phpmailer/phpmailer` is installed by `composer install`. |
| **Frontend Framework** | Bootstrap 3.3.7 / 3.4.1 | Loaded via BD CDN (`optimizecdn.com`) | Integrated with custom styles (`shell.css`, `styles.css`, `membershipLevels.css`). |
| **Frontend Scripts** | jQuery 1.10.4–3.x, SheetJS | CDN + Local (`js/xlsx.full.min.js`) | Dynamic AJAX architecture (no hardcoded data). |
| **Node.js / npm** | Node.js | **NOT REQUIRED** for core website | The website requires no npm build step. (An optional subfolder `antigravity-plugin/` contains an IDE tool requiring Node >= 22, but the web application does not need it). |

---

## 2. Required Software & Tools Checklist

Before beginning, review the required software for a fresh Windows machine:

### A. Mandatory Software

1. **XAMPP for Windows (with PHP 8.2)**
   - **Why needed:** Provides Apache Web Server, PHP 8.2 runtime, MariaDB/MySQL database server, and phpMyAdmin GUI in a single installer.
   - **Compatible Version:** XAMPP 8.2.12 / PHP 8.2.x (64-bit).
   - **Status:** **Mandatory**.
   - **Official Download:** [https://www.apachefriends.org/download.html](https://www.apachefriends.org/download.html)

2. **Git for Windows**
   - **Why needed:** Used to clone the project repository, pull updates, and manage branches.
   - **Compatible Version:** Git 2.40+ (64-bit).
   - **Status:** **Mandatory**.
   - **Official Download:** [https://git-scm.com/download/win](https://git-scm.com/download/win)

3. **Composer for Windows (Optional for Part-B Review)**
   - **Why needed:** PHP dependency manager. Only required if you intend to test outbound SMTP email delivery (`phpmailer/phpmailer`). All Part-B modules, login, dashboards, forms, widgets, and media rendering work without `vendor/` or PHPMailer.
   - **Status:** **Optional / Outside Part-B Review Scope**.
   - **Official Download:** [https://getcomposer.org/download/](https://getcomposer.org/download/)

4. **Modern Web Browser**
   - **Why needed:** Used to access the website, member portal, admin panel, and phpMyAdmin.
   - **Compatible Version:** Google Chrome, Microsoft Edge, or Mozilla Firefox (latest).
   - **Status:** **Mandatory**.

### B. Optional / Supplementary Software

2. **Code Editor / IDE**
   - **Why needed:** To inspect or edit configuration files such as `.env`.
   - **Recommended:** Visual Studio Code or Notepad++.
   - **Status:** **Optional**.

3. **Node.js & npm**
   - **Status:** **Not Required for Website Runtime**. The core web application runs entirely on PHP and loads frontend libraries from CDN/local assets. No `npm run build` or webpack command exists for the site.

---

## 3. Software Installation Steps

### Step 3.1: Install XAMPP
1. Download the **XAMPP for Windows with PHP 8.2.x** installer from [Apache Friends](https://www.apachefriends.org/download.html).
2. Run the downloaded installer executable (e.g., `xampp-windows-x64-8.2.12-0-VS16-installer.exe`).
3. If prompted by Windows UAC (User Account Control) or Antivirus, click **OK** to proceed.
4. In the **Select Components** window, ensure the following are checked:
   - **Server:** Apache, MySQL
   - **Program Languages:** PHP
   - **Program Language Tools:** phpMyAdmin, Fake Sendmail
5. Choose the installation directory: **`C:\xampp`** (Do not change this path unless strictly necessary, as project configurations reference this root).
6. Complete the setup wizard and uncheck "Start the Control Panel now" or finish the installation.

### Step 3.2: Install Git for Windows
1. Download **Git for Windows 64-bit** from [git-scm.com](https://git-scm.com/download/win).
2. Run the installer with default settings:
   - Select **Git from the command line and also from 3rd-party software**.
   - Use default OpenSSH and OpenSSL options.
   - Select checkout Windows-style, commit Unix-style line endings (`core.autocrlf = true`).
3. Finish the installation.

### Step 3.3: (Optional) Install Composer
1. Download and run **Composer-Setup.exe** from [getcomposer.org](https://getcomposer.org/download/).
2. When prompted for the command-line PHP path, browse to:
   ```plaintext
   C:\xampp\php\php.exe
   ```
3. Complete the installation without checking Developer Mode.

---

## 4. Project Placement & Directory Setup

### Step 4.1: Clone or Copy the Repository
The project must reside inside Apache's document root directory (`<XAMPP_ROOT>\htdocs\`, such as `C:\xampp\htdocs\` or `D:\xampp\htdocs\` on any Windows drive). Keep the folder name **`CloneBD-Site-58413`** so `.htaccess` (`RewriteBase /CloneBD-Site-58413/`) works without modifying routing.

#### Option A: Clone using Git (Recommended)
Open **PowerShell** or **Command Prompt**:
```powershell
# Navigate to your XAMPP htdocs root on any drive (e.g. C:\xampp\htdocs or D:\xampp\htdocs)
cd <XAMPP_ROOT>\htdocs

# Clone the repository into the exact folder name
git clone https://github.com/lavanyaBlabs/CloneBD-Site-58413.git CloneBD-Site-58413

# Enter the project directory
cd CloneBD-Site-58413
# Note: config.php, .env, and db/launc58413_directory16-12-2026.sql are shared separately; uploads/ (389 files) is included in Git.
```

#### Option B: Manual Folder Extraction
If you received the project as a `.zip` archive:
1. Extract the archive contents into:
   ```plaintext
   C:\xampp\htdocs\CloneBD-Site-58413
   ```
2. Confirm that files like `config.php`, `home.php`, `login.php`, and `db/` are directly inside `C:\xampp\htdocs\CloneBD-Site-58413\`, not nested inside a duplicate folder.

---

## 5. Database Setup & Import

The project requires a MySQL database named **`launc58413_directory`**.

### Database Identification & Schema Details
- **Database Name:** `launc58413_directory`
- **Database Type:** MySQL / MariaDB (InnoDB engines)
- **Character Set / Collation:** `utf8mb4` / `utf8mb4_unicode_ci` (or `utf8mb4_general_ci`)
- **Total Tables:** 96 tables (including `users_data`, `users_meta`, `data_categories`, `data_posts`, `subscription_types`, `forms`, `form_fields`, `website_settings`, etc.)
- **Primary SQL Dump File (Provided Separately via Secure Sharing):**
  ```plaintext
  <XAMPP_ROOT>\htdocs\CloneBD-Site-58413\db\launc58413_directory16-12-2026.sql
  ```
  *(Excluded from Git via `.gitignore` (`*.sql`). Place the securely shared `.sql` dump inside `db/` before importing.)*

> [!IMPORTANT]
> Because the SQL file is approximately 36 MB, importing it via phpMyAdmin may encounter default file upload or packet size limits. **Option B (Command Line)** is the fastest and most reliable method.

---

### Step 5.1: Start XAMPP Services
1. Open the **XAMPP Control Panel** (`C:\xampp\xampp-control.exe`).
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.
4. Verify both display green indicators and ports are assigned (Apache: 80, 443; MySQL: 3306).

---

### Step 5.2: Create and Import Database

#### Option A: Using the Command Line (Fastest & Recommended)
Open **PowerShell** or **Command Prompt**:

```powershell
# 1. Navigate to the MySQL binary directory (replace <XAMPP_ROOT> with e.g. C:\xampp or D:\xampp)
cd <XAMPP_ROOT>\mysql\bin

# 2. Create the database
.\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS launc58413_directory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 3. Import the SQL dump (Takes ~30 to 60 seconds)
.\mysql.exe -u root launc58413_directory < "<XAMPP_ROOT>\htdocs\CloneBD-Site-58413\db\launc58413_directory16-12-2026.sql"
```

*Note: If your MySQL `root` account has a password, add `-p` (e.g., `.\mysql.exe -u root -p launc58413_directory < ...`).*

#### Option B: Using phpMyAdmin (Web Browser)
1. Open your browser and navigate to: [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/)
2. Click **New** in the left navigation sidebar.
3. In **Database name**, enter: `launc58413_directory`.
4. In **Collation**, select: `utf8mb4_unicode_ci`.
5. Click **Create**.
6. Select the newly created database `launc58413_directory` in the left sidebar.
7. Click the **Import** tab at the top.
8. Under **File to import**, click **Choose File** and select:
   ```plaintext
   <XAMPP_ROOT>\htdocs\CloneBD-Site-58413\db\launc58413_directory16-12-2026.sql
   ```
9. Leave other settings at their defaults and click **Import** at the bottom.
10. Wait for the green success alert ("Import has been successfully finished, X queries executed").

---

## 6. Apache & PHP Server Configuration

For the project routing and file uploads to work properly, configure Apache and PHP in XAMPP as follows:

### Step 6.1: Apache Configuration (`httpd.conf`)
Open `C:\xampp\apache\conf\httpd.conf` in your editor:

1. **Verify `mod_rewrite` is enabled:**
   Search for `rewrite_module`. Ensure the line does **NOT** have a `#` at the beginning:
   ```apache
   LoadModule rewrite_module modules/mod_rewrite.so
   ```
2. **Verify `mod_headers` is enabled:**
   ```apache
   LoadModule headers_module modules/mod_headers.so
   ```
3. **Verify `AllowOverride All` for DocumentRoot:**
   Find the `<Directory "C:/xampp/htdocs">` block and confirm:
   ```apache
   AllowOverride All
   Require all granted
   ```
4. Save the file.

---

### Step 6.2: PHP Configuration (`php.ini`)
Open `C:\xampp\php\php.ini` in your editor:

1. **Enable Required PHP Extensions:**
   Find the dynamic extensions section and ensure the following lines are **uncommented** (remove leading semicolon `;` if present):
   ```ini
   extension=curl
   extension=pdo_mysql
   extension=mbstring
   extension=openssl
   extension=fileinfo
   extension=exif
   extension=gd
   ```
   *(Note: `exif` must appear after `mbstring` as it depends on it).*

2. **Increase Upload and Execution Limits for Large Dumps & Images:**
   Update or verify these values:
   ```ini
   max_execution_time=300
   max_input_time=300
   memory_limit=512M
   post_max_size=160M
   upload_max_filesize=128M
   ```
3. Save the file.

---

### Step 6.3: MySQL Configuration (`my.ini`)
Open `C:\xampp\mysql\bin\my.ini` in your editor:

1. Under the `[mysqld]` section, update `max_allowed_packet` to prevent timeout or packet errors during large queries and JSON syncing:
   ```ini
   [mysqld]
   max_allowed_packet=64M
   ```
2. Save the file.

---

### Step 6.4: Restart Apache & MySQL
In the **XAMPP Control Panel**:
1. Click **Stop** on Apache, then click **Start**.
2. Click **Stop** on MySQL, then click **Start**.

---

## 7. Environment & Project Configuration (`.env`)

The project uses a root `.env` file that is read securely by `config.php` on every request.

### Step 7.1: Place Securely Shared `config.php` and `.env`
1. **Required:** Place both the actual `config.php` and `.env` files provided through secure sharing into `<XAMPP_ROOT>\htdocs\CloneBD-Site-58413\` before starting the application (both are excluded from Git via `.gitignore`; never commit them).
2. **Or create `.env` from `.env.example`:**
   ```powershell
   cd <XAMPP_ROOT>\htdocs\CloneBD-Site-58413
   Copy-Item .env.example .env
   ```
3. Open `<XAMPP_ROOT>\htdocs\CloneBD-Site-58413\.env` in an editor if customizing local values.

### Step 7.2: Configuration Template & Key Explanations
Configure `.env` using the template below:

```ini
# =========================================================
# LOCAL MYSQL DATABASE CONFIGURATION (XAMPP)
# =========================================================
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=launc58413_directory
DB_USER=root
DB_PASS=

# =========================================================
# BRILLIANT DIRECTORIES API & INTEGRATION CONFIGURATION
# =========================================================
BD_BASE_URL=https://stitchshe.directoryup.com/api/v2
BD_API_KEY=your_brilliant_directories_api_key_here
BD_WEBSITE_ID=58413
BD_PUBLIC_URL=https://stitchshe.directoryup.com
BD_UPLOAD_SECRET=your_bd_upload_secret_token_here

# =========================================================
# SMTP CREDENTIALS (PHPMailer Configuration)
# =========================================================
SMTP_HOST=email-smtp.us-west-2.amazonaws.com
SMTP_PORT=587
SMTP_SECURE=tls
SMTP_AUTH=true
SMTP_USERNAME=your_smtp_username_here
SMTP_PASSWORD=your_smtp_password_here
SMTP_FROM_EMAIL=noreply@yourdomain.com
SMTP_FROM_NAME="StitchShe Directory"
SMTP_DEBUG=0

# =========================================================
# ADMIN CREDENTIALS CONFIGURATION
# =========================================================
ADMIN_EMAIL=admin@yourdomain.com
ADMIN_PASSWORD=your_secure_admin_password_here

# =========================================================
# GOOGLE RECAPTCHA CONFIGURATION (OPTIONAL)
# =========================================================
TASK9_RECAPTCHA_SITE_KEY=your_recaptcha_site_key_here
TASK9_RECAPTCHA_SECRET_KEY=your_recaptcha_secret_key_here
```

### Parameter Explanations

| Variable | Description | Default / Example Value |
| :--- | :--- | :--- |
| `DB_HOST` | MySQL database host address | `127.0.0.1` |
| `DB_PORT` | MySQL listening port | `3306` |
| `DB_NAME` | Database schema name | `launc58413_directory` |
| `DB_USER` | MySQL username | `root` (default XAMPP user) |
| `DB_PASS` | MySQL password | *(blank by default in XAMPP)* |
| `BD_BASE_URL` | Upstream Brilliant Directories REST API v2 base endpoint | `https://stitchshe.directoryup.com/api/v2` |
| `BD_API_KEY` | 32-character hexadecimal Brilliant Directories API key | Provided by Brilliant Directories Admin |
| `BD_WEBSITE_ID`| Unique website ID on the Brilliant Directories platform | `58413` |
| `BD_PUBLIC_URL`| Public live site URL used for asset fallback and web links | `https://stitchshe.directoryup.com` |
| `BD_UPLOAD_SECRET`| Shared authentication secret for upload widgets and webhooks | Secure hash token |
| `SMTP_HOST` | Outgoing SMTP mail server | `email-smtp.us-west-2.amazonaws.com` |
| `SMTP_PORT` | SMTP port (`587` for STARTTLS, `465` for SMTPS) | `587` |
| `SMTP_SECURE` | Encryption protocol (`tls` or `ssl`) | `tls` |
| `SMTP_AUTH` | Whether SMTP authentication is required | `true` |
| `ADMIN_EMAIL` | Default administrator login email address | `admin@stitchshe.directoryup.com` |
| `ADMIN_PASSWORD`| Administrator login password | Custom admin password |

---

## 8. File Storage & Upload Permissions

The application stores user media, form uploads, and JSON cache data in designated local folders.

### Required Directories List

Verify that the following directories exist in `C:\xampp\htdocs\CloneBD-Site-58413\`:

```plaintext
CloneBD-Site-58413/
├── pictures/
│   ├── profile/            # Member profile photos and logos
│   ├── cover/              # Member profile cover photos
│   ├── events/             # Event photos
│   ├── portfolio/          # Portfolio albums
│   ├── post/               # General post attachments
│   └── properties/         # Property listings images
├── photos/
│   ├── display/            # Medium display gallery photos
│   ├── main/               # Original large photos
│   └── thumbnails/         # Scaled thumbnails
├── uploads/
│   ├── digital_products/   # Digital product downloadable files (2 files included in Git)
│   ├── forms/              # Submitted form files & resume / CV documents (2 files included in Git)
│   ├── news-pictures/      # Blog / Article / Event cover images (210 files included in Git)
│   ├── news-pictures-thumbnails/ # Scaled post thumbnails (173 files included in Git)
│   └── reviews/            # Review attachments (2 files included in Git)
├── images/
│   ├── badges/             # Membership level badges
│   └── member-categories/  # Category thumbnail icons
└── data/
    └── cache/              # Temporary JSON caches
```

### Windows File Permissions
On Windows under XAMPP, Apache runs under your local user account and has read/write permissions by default. If any upload errors occur:
1. Right-click the `pictures`, `photos`, `uploads`, and `data` folders in Windows Explorer.
2. Select **Properties** > **Security** tab.
3. Ensure your Windows user account has **Full control** / **Modify** permissions.

### Smart Remote Asset Fallback
You do **not** need to manually download gigabytes of live images. The included `.htaccess` contains rewrite rules that automatically check if a local image exists:
- If a local image exists in `pictures/profile/...`, it is served locally.
- If an image is missing locally, Apache issues an automatic 302 redirect to `https://stitchshe.directoryup.com/...` to load the live asset seamlessly.

---

## 9. Brilliant Directories (BD) API & 2-Way Sync Setup

The synchronization engine keeps data consistent between your local development database and the live BD site.

```
+---------------------------+                      +------------------------------------+
|   Localhost Environment   |                      |      Live Brilliant Directories    |
|  (C:\xampp\htdocs\...)    |                      |      (stitchshe.directoryup.com)   |
|                           |                      |                                    |
|   +-------------------+   |   cURL REST API      |   +----------------------------+   |
|   |  Local MySQL DB   | --+--------------------> |   |  Brilliant Directories DB  |   |
|   | launc58413_...    | < | (Automatic on Save)  |   |  Cloud API v2 Endpoints    |   |
|   +-------------------+   |                      |   +----------------------------+   |
|             ^             |                      |                 |                  |
|             |             |   Sync Button / Webhook                |                  |
|             +-------------+----------------------------------------+                  |
+---------------------------+                                                           
```

### How the Connection Works
1. **API Requests:** PHP functions in `config.php` (`callBdApi()`, `fetchBdApiPostType()`, `syncFetchBdUser()`, etc.) make outbound cURL requests to `BD_BASE_URL`.
2. **Authentication:** Every API request sends the header:
   ```http
   X-Api-Key: <your_bd_api_key>
   Accept: application/json
   ```
3. **SSL Verification:** `CURLOPT_SSL_VERIFYPEER` is explicitly set to `false` in development mode to prevent SSL certificate authority errors common on local Windows environments.
4. **Timeouts:** Optimized with lean connection timeouts (`4-5s`) to prevent UI hanging.

---

### Direction 1: Localhost → Live BD Cloud (Automatic)
When an administrator or member updates data on the local site:
1. **Member Updates:** Saving changes in `account/contact.php`, `account/about.php`, `account/resume.php`, or `account/locations.php` saves the record to local MySQL (`users_data` / `users_meta`) and immediately sends a POST request to `/user/update`.
2. **Profile Photos & Logos:** Uploading a photo in `account/profile.php` writes the image to `pictures/profile/` and triggers `syncSaveBdPhoto()` to update `/users_photo/create` or `/users_photo/update`.
3. **Service Areas:** Adding/removing locations in `account/locations.php` updates local `service_areas` and triggers `/service_areas/create` or `/service_areas/delete`.
4. **Post Types & Categories:** Saving changes in `postTypes.php` or `categories.php` updates local `data_categories` and calls `/data_categories/update`.

---

### Direction 2: Live BD Cloud → Localhost (On-Demand & Automatic)
1. **One-Click Dashboard Sync:** In any member portal page (`account/contact.php`, `account/about.php`, `account/resume.php`, `account/locations.php`), click the **Sync from BD Cloud** button. This sends an AJAX request (`?ajax_sync=1`) that calls `syncFetchBdUser()`, pulls the latest remote data from `/user/get?user_id=...`, and updates the local MySQL tables.
2. **Categories Sync:** Navigating to `categories.php?sync=1` triggers `syncBdCategoriesToLocalDb()` to refresh professions, services, and categories.
3. **Login Auto-Fetch:** If a member logs in at `login.php` with an email that exists on the live BD site but is missing from local MySQL, `login.php` queries `/user/get`, imports their profile data into `users_data`, and logs them in seamlessly.
4. **Automated Background Sync:** Running `cron-sync.php` via command line synchronizes categories, membership plans, email templates, events, and properties:
   ```powershell
   C:\xampp\php\php.exe C:\xampp\htdocs\CloneBD-Site-58413\cron-sync.php
   ```
5. **Inbound Webhooks:** The endpoint `api/webhook-receiver.php` can receive incoming event notifications (`user.update`, `plan.update`, `category.update`) when configured with a webhook forwarder or ngrok tunnel.

---

### Verifying API Connectivity
To confirm your computer can reach the Brilliant Directories API:
1. Open PowerShell and run the diagnostic test script:
   ```powershell
   C:\xampp\php\php.exe C:\xampp\htdocs\CloneBD-Site-58413\scratch\test_bd_conn.php
   ```
2. Or in your browser, visit:
   ```plaintext
   http://localhost/CloneBD-Site-58413/categories.php?sync=1
   ```
   A green notification confirming updated categories indicates full API connectivity.

---

## 10. Email & SMTP Configuration

The application uses **PHPMailer (v6.12.0)** to send lead notifications, contact form submissions, and system emails.

### Where Email Logic Lives
- `api-contact-form.php` (processes contact forms and sends notifications)
- `api-email-templates.php` (manages email layouts and triggers test emails)
- `emailTemplates.php` (admin visual email template editor)

### How to Test SMTP
1. In `.env`, ensure valid credentials are set for:
   - `SMTP_HOST`
   - `SMTP_PORT`
   - `SMTP_USERNAME`
   - `SMTP_PASSWORD`
   - `SMTP_FROM_EMAIL`
2. Test sending by submitting a contact inquiry on any public member profile:
   ```plaintext
   http://localhost/CloneBD-Site-58413/contact-us.php
   ```
3. If emails fail to send, set `SMTP_DEBUG=2` in `.env` to display detailed SMTP protocol communication logs in the browser console / response.

---

## 11. Running & Verifying the Project Locally

### Step 11.1: Start Services
Ensure **Apache** and **MySQL** are running in the XAMPP Control Panel.

### Step 11.2: Key Application URLs & Routes

Access the project using the verified local URLs:

| Page / Feature | Local URL | Description |
| :--- | :--- | :--- |
| **Public Homepage** | [`http://localhost/CloneBD-Site-58413/home.php`](http://localhost/CloneBD-Site-58413/home.php) | Directory homepage, featured categories, search bar |
| **Directory Search** | [`http://localhost/CloneBD-Site-58413/search_results.php`](http://localhost/CloneBD-Site-58413/search_results.php) | Member search directory, filters, radius search |
| **Category Explorer**| [`http://localhost/CloneBD-Site-58413/categories.php`](http://localhost/CloneBD-Site-58413/categories.php) | Category hierarchy cards and sync button |
| **Member Login** | [`http://localhost/CloneBD-Site-58413/login.php`](http://localhost/CloneBD-Site-58413/login.php) | Portal login for members and administrators |
| **Member Dashboard** | [`http://localhost/CloneBD-Site-58413/account/home.php`](http://localhost/CloneBD-Site-58413/account/home.php) | Logged-in member dashboard and overview |
| **Contact Form** | [`http://localhost/CloneBD-Site-58413/account/contact.php`](http://localhost/CloneBD-Site-58413/account/contact.php) | Member contact details and company information |
| **Profile Photo Upload**| [`http://localhost/CloneBD-Site-58413/account/profile.php`](http://localhost/CloneBD-Site-58413/account/profile.php) | Avatar, logo, and cover photo upload |
| **Listing Specialties**| [`http://localhost/CloneBD-Site-58413/account/resume.php`](http://localhost/CloneBD-Site-58413/account/resume.php) | Specialties selection and resume details |
| **About Me Editor** | [`http://localhost/CloneBD-Site-58413/account/about.php`](http://localhost/CloneBD-Site-58413/account/about.php) | Biography and rich-text company description |
| **Service Areas** | [`http://localhost/CloneBD-Site-58413/account/locations.php`](http://localhost/CloneBD-Site-58413/account/locations.php) | City, state, and postal code service radius |
| **Profile Stats** | [`http://localhost/CloneBD-Site-58413/account/stats.php`](http://localhost/CloneBD-Site-58413/account/stats.php) | Post and profile traffic views analytics |
| **Admin Dashboard** | [`http://localhost/CloneBD-Site-58413/dashboard.php`](http://localhost/CloneBD-Site-58413/dashboard.php) | Main administration console |
| **Membership Plans** | [`http://localhost/CloneBD-Site-58413/membershipLevels.php`](http://localhost/CloneBD-Site-58413/membershipLevels.php) | Membership tiers, badge sync, and pricing plans |
| **Post Types** | [`http://localhost/CloneBD-Site-58413/postTypes.php`](http://localhost/CloneBD-Site-58413/postTypes.php) | Post type manager & search loop template editor |
| **Form Builder** | [`http://localhost/CloneBD-Site-58413/formBuilder.php`](http://localhost/CloneBD-Site-58413/formBuilder.php) | Custom form fields and layout manager |
| **Email Templates** | [`http://localhost/CloneBD-Site-58413/emailTemplates.php`](http://localhost/CloneBD-Site-58413/emailTemplates.php) | System email designer and notification manager |
| **Website Services** | [`http://localhost/CloneBD-Site-58413/websiteServices.php`](http://localhost/CloneBD-Site-58413/websiteServices.php) | BD integration tools and diagnostic panel |

---

### Step 11.3: Verified Credentials Quick Reference

- **Administrator Login:** [`http://localhost/CloneBD-Site-58413/login.php`](http://localhost/CloneBD-Site-58413/login.php)  
  Email: `admin@stitchshe.directoryup.com` | Password: `Admin@123456` (or `.env` values).  
  *Note: Admin utility pages are also directly accessible on localhost without login prompt.*
- **Primary Test Member (#445 - Paid Tier):** `lavanya24.in@gmail.com` | Password: `12345678`
- **Secondary Test Member (#446 - Free Tier):** `meera@gmail.com` | Password: `123456`
- **See [Section 12](#12-comprehensive-test-users--role-matrix) for the complete multi-role user matrix.**

---

## 12. Comprehensive Test Users & Role Matrix

The imported database (`launc58413_directory`) includes pre-configured test accounts across different membership tiers, subscription types, and permissions:

### Test User Accounts Matrix

| Role / Plan Tier | Member ID | Full Name / Company | Email Address | Password | Profile URL Slug | Capabilities & Purpose |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **System Administrator** | *(ID: 1)* | Directory Administrator | `admin@stitchshe.directoryup.com` | `Admin@123456` | N/A (Admin Backoffice) | Full control over membership tiers, post types, forms, email templates, categories, webhooks, and BD synchronization. |
| **Paid Member** *(Guild Master Atelier - Plan #2)* | **#445** | Kavitha Mani S / *Silk & Thread Cloud Couture* | `lavanya24.in@gmail.com` | `12345678` | `/india/chennai/aari-zardozi-embroidery/kavitha-s` | Full paid privileges: verified badge, avatar photo & logo, unlimited service areas, all 14 post types allowed, lead notifications enabled. |
| **Free Member** *(Artisan Starter - Plan #3)* | **#446** | Meera S / *Royal Stitch Designer Studio* | `meera@gmail.com` | `123456` | `/india/bengaluru/bespoke-tailorings/meera-s` | Free tier limits: max 30 service locations, basic listing fields, upgrade prompt displayed in sidebar and member dashboard. |
| **Paid Member** *(Guild Master Atelier - Plan #2)* | **#447** | Nandhini Devi / *Nandhini Aari Art & Maggam Hub* | `nandhini@aariart.com` | `123456` | `/india/coimbatore/aari-zardozi-embroidery/nandhini-devi` | Full paid privileges: testing secondary atelier profile and review flows. |
| **Paid Member** *(Guild Master Atelier - Plan #2)* | **#448** | Farzana Begum / *Velvet Needle Haute Couture* | `farzana@velvetneedle.com` | `123456` | `/india/hyderabad/bridal-haute-couture/farzana-begum` | Full paid privileges: testing bridal couture specialties and location radius. |
| **Paid Member** *(Guild Master Atelier - Plan #2)* | **#449** | Sangeetha Nair / *QuickFit Alteration & Restyle Hub* | `sangeetha@quickfit.com` | `123456` | `/india/mumbai/express-alterations/sangeetha-nair` | Full paid privileges: testing express alterations specialty and lead inquiries. |
| **Free Member** *(Artisan Starter - Plan #3)* | **#475** | Abi Ramesh / *Dharini Bespoke Bridal Studio* | `abi@gmail.com` | `123456` | `/india/hyderabadtelangana/ready-made-boutique/abi-ramesh` | Free tier test account: testing plan upgrade checkout flows. |
| **Claim Listing** *(My claim Listing - Plan #6)* | **#528** | Suba / *Suba's Atelier* | `suba@gmail.com` | `123456` | `/india/bengaluru/suba` | Unverified claim tier: testing "Claim This Listing" flow and onboarding. |
| **Blog Author** *(Admin - Blog Contributor - Plan #4)* | **#5** | Admin User / *Blog Author* | `sample3@sample.com` | `123456` | `/united-states/new-york/admin-user-blog-author` | Content publishing author: testing site-wide blog articles and news releases. |
| **Live BD Cloud Auto-Sync** | *(Dynamic)* | Any Live BD Site Member | *(Any live BD email)* | *(Any password)* | *(Auto-generated)* | If an email exists on `stitchshe.directoryup.com` but not locally, logging in at `login.php` fetches and creates their record dynamically via API. |

---

## 13. Step-by-Step Use Cases for Each Module & Feature

Follow these structured test scenarios to verify every module, user action, and system integration.

---

### Module 1: Public Directory, Search & Discovery

#### Use Case 1.1: Homepage Search & Dynamic Autocomplete
- **Target URL:** `http://localhost/CloneBD-Site-58413/home.php`
- **User Role:** Public Guest Visitor
- **Preconditions:** Apache and MySQL running; `launc58413_directory` imported.
- **Step-by-Step Actions:**
  1. Open `http://localhost/CloneBD-Site-58413/home.php` in your browser.
  2. Locate the main search bar in the hero section.
  3. Type `Aari` into the search input.
  4. Observe the dynamic autosuggest dropdown populated via `api-suggest.php`.
  5. Click **Search Now** or select an autosuggest suggestion.
- **Expected Results:**
  - Search results page loads (`search_results.php?q=Aari`).
  - Matching member cards (such as *Kavitha Mani S* and *Nandhini Devi*) are rendered with ratings, specialties, and badges.

#### Use Case 1.2: Category Hierarchy & Profession Exploration
- **Target URL:** `http://localhost/CloneBD-Site-58413/categories.php`
- **User Role:** Public Guest Visitor
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/categories.php`.
  2. Browse top-level categories: *Bespoke Tailoring*, *Bridal Haute Couture*, *Aari & Zardozi Embroidery*, *Ready-Made Boutique*, *Express Alterations*.
  3. Click on **Aari & Zardozi Embroidery**.
- **Expected Results:**
  - Displays sub-services and child specialties.
  - Member count badges reflect the actual database counts from `rel_services` and `users_data`.

#### Use Case 1.3: Search Results Directory with Radius & Location Filters
- **Target URL:** `http://localhost/CloneBD-Site-58413/search_results.php`
- **User Role:** Public Guest Visitor
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/search_results.php`.
  2. In the left sidebar filter, select:
     - **Location:** Enter `Chennai`
     - **Category:** Select `Aari & Zardozi Embroidery`
     - **Sort by:** Select `Highest Rated` or `Alphabetical A-Z`
  3. Click **Update Search Results**.
- **Expected Results:**
  - Member listing refreshes asynchronously or reloads with filtered results.
  - Member cards show distance calculation, badges, phone reveal button, and "Send Message" modal.

#### Use Case 1.4: Universal Site Search
- **Target URL:** `http://localhost/CloneBD-Site-58413/sitesearch.php?q=Couture`
- **User Role:** Public Guest Visitor
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/sitesearch.php?q=Couture`.
- **Expected Results:**
  - Search returns blended results across members, blog posts, community articles, and classified items containing the keyword.

#### Use Case 1.5: Public Member Profile View & Remote Image Fallback
- **Target URL:** `http://localhost/CloneBD-Site-58413/india/chennai/aari-zardozi-embroidery/kavitha-s`
- **User Role:** Public Guest Visitor
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/india/chennai/aari-zardozi-embroidery/kavitha-s`.
- **Expected Results:**
  - Apache `.htaccess` routes clean SEO URL to `profile_view.php?filename=...`.
  - Profile loads pixel-perfect BD layout: avatar, banner, badges, specialties tags, "About Me" tab, "Write a Review" button, and contact form modal.
  - If avatar is missing from local disk, `.htaccess` seamlessly proxies or redirects to `stitchshe.directoryup.com` to render the photo without broken image icons.

---

### Module 2: Member Authentication & Access Control

#### Use Case 2.1: Member Authentication & Role Redirection
- **Target URL:** `http://localhost/CloneBD-Site-58413/login.php`
- **User Role:** Member
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/login.php`.
  2. Enter **Email:** `lavanya24.in@gmail.com` and **Password:** `12345678`.
  3. Click **Log In**.
- **Expected Results:**
  - `login.php` authenticates via bcrypt verification in `users_data`.
  - Sets `$_SESSION['member_logged_in'] = true` and `$_SESSION['user_id'] = 445`.
  - Redirects cleanly to `/account/home` (or membership plan custom `login_redirect`).

#### Use Case 2.2: Live BD Cloud Auto-Sync for New Users on Login
- **Target URL:** `http://localhost/CloneBD-Site-58413/login.php`
- **User Role:** Live BD Site User (Not yet in local MySQL)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/login.php`.
  2. Enter an email address that exists on the live BD site (`stitchshe.directoryup.com`).
  3. Enter any password and submit.
- **Expected Results:**
  - When user is not found locally, `login.php` calls `/user/get` on the Brilliant Directories Cloud API.
  - User details are inserted into local MySQL `users_data` with an active status (`active = 2`).
  - Session is established and user lands in their member dashboard.

#### Use Case 2.3: Session Destruction & Secure Logout
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/home.php`
- **User Role:** Logged-in Member
- **Step-by-Step Actions:**
  1. While logged in, click **Log Out** in the user menu or navigate to `http://localhost/CloneBD-Site-58413/account/logout`.
- **Expected Results:**
  - `logout.php` clears `$_SESSION`, destroys the session, expires session cookies, and redirects to `login.php` with a success notice: *"You have been logged out successfully."*
  - Re-navigating to `/account/home` immediately redirects back to `login.php`.

#### Use Case 2.4: Member Password Update & Hash Migration
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/password.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/password.php`.
  2. Enter Current Password (`12345678`), New Password, and Confirm New Password.
  3. Click **Save Changes**.
- **Expected Results:**
  - Password hash is updated securely in `users_data` using `password_hash(..., PASSWORD_DEFAULT)`.
  - Displays green alert: *"Password updated successfully."*

---

### Module 3: Member Portal & Profile Suite (`/account/`)

#### Use Case 3.1: Member Dashboard & Account Overview
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/home.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/home.php`.
- **Expected Results:**
  - Displays member name (*Kavitha Mani S*), company (*Silk & Thread Cloud Couture*), membership tier (*Guild Master Atelier*), and profile completion progress meter.
  - Left sidebar renders navigation items: *Contact Details*, *Profile Photo*, *Listing Details*, *About Me*, *Service Areas*, *Member Posts*, *Stats*, *Billing*, and *Account Settings*.

#### Use Case 3.2: Contact Details Form & BD Cloud Auto-Sync
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/contact.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/contact.php`.
  2. Update **Phone Number:** Enter `+91 98765 43210`.
  3. Update **Company:** Enter `Silk & Thread Bridal Atelier`.
  4. Click **Save Changes**.
- **Expected Results:**
  - Local database updates `users_data` (`phone_number`, `company`).
  - Application automatically sends cURL POST to live BD API endpoint `/user/update`.
  - Success message displays: *"Your contact details have been saved and synchronized with BD Cloud."*
  - Clicking the **Sync from BD Cloud** button at the top sends an AJAX request (`?ajax_sync=1`) that pulls the latest live data into local DB.

#### Use Case 3.3: Profile Photo & Logo Upload
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/profile.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/profile.php`.
  2. Under **Profile Photo**, upload an image (`.jpg`, `.png`, or `.webp`, < 5 MB).
  3. Under **Company Logo**, upload a logo image.
  4. Click **Upload & Save**.
- **Expected Results:**
  - Images are written to local disk in `pictures/profile/` (e.g., `pimage-445-photo.webp`).
  - Calls `syncSaveBdPhoto()` to push the photo to BD API `/users_photo/create` or `/users_photo/update`.
  - Preview thumbnail updates immediately on page.

#### Use Case 3.4: Listing Specialties & Sub-Services
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/resume.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/resume.php`.
  2. Select Primary Profession: *Aari & Zardozi Embroidery*.
  3. Check specialty checkboxes: *Maggam Blouse Work*, *Bridal Blouse Designing*, *Zari Handwork*.
  4. Click **Save & Continue**.
- **Expected Results:**
  - Updates local junction table `rel_services` and `users_data.profession_id`.
  - Synchronizes selected services with BD Cloud via `syncUpdateBdUserServices()`.

#### Use Case 3.5: About Me Biography Editor & Rich-Text
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/about.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/about.php`.
  2. In the rich-text biography editor, enter your studio background and specialties.
  3. Click **Save Changes**.
- **Expected Results:**
  - Saves HTML content to `users_data.about_me` and `users_meta` key `about_me`.
  - Updates BD Cloud via `/user/update`.
  - Content reflects immediately on the public profile tab.

#### Use Case 3.6: Multi-Location Service Areas & Radius
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/locations.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/locations.php`.
  2. Add new service location: Enter Country: *India*, State: *Tamil Nadu*, City: *Coimbatore*.
  3. Click **Add Location**.
- **Expected Results:**
  - Inserts record into local table `service_areas`.
  - Calls BD API `/service_areas/create` to persist the location on the live site.
  - Location appears in the active service areas list.

#### Use Case 3.7: Profile Views & Post Analytics Statistics
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/stats.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/stats.php`.
- **Expected Results:**
  - Displays monthly/yearly graph of profile views, phone number reveals, and post clicks.
  - Queries `users_clicks` and `users_data.view_count` without errors.

#### Use Case 3.8: Business Partner Toolkit Offers
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/business-toolkit.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/business-toolkit.php`.
- **Expected Results:**
  - Displays member partner perks, merchant discounts, and marketing tools populated from `marketing_offers`.

#### Use Case 3.9: Billing Information & Plan Upgrade
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/changelisting.php`
- **User Role:** Logged-in Member (#446 - Free Plan)
- **Step-by-Step Actions:**
  1. Log in as `meera@gmail.com` / `123456`.
  2. Navigate to `http://localhost/CloneBD-Site-58413/account/changelisting.php`.
  3. Select **Guild Master Atelier** ($29/month) and click **Upgrade Now**.
- **Expected Results:**
  - Routes to checkout upgrade page (`checkout.php?subscription_id=2`).
  - Displays tier perks comparison and secure card form.

---

### Module 4: Member Posts & Publishing Suite (14 Post Types)

#### Use Case 4.1: Community Events End-to-End Creation
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/events/add.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/events/add.php`.
  2. Enter:
     - **Title:** `Bridal Aari Masterclass 2026`
     - **Start Date:** Select upcoming date
     - **End Date:** Select upcoming date
     - **Start Time:** `10:00 AM`, **End Time:** `04:00 PM`
     - **Venue:** `Chennai Trade Centre, Hall 3`
     - **Description:** Comprehensive workshop on bridal blouse designing.
  3. Click **Save Event**.
- **Expected Results:**
  - Saves into `data_posts` with `data_id = 8` (Events), populating `post_venue`, `start_time`, and `end_time`.
  - Redirects without 404 to `/account/events/view` with green success notification.
  - Navigating to the public URL `http://localhost/CloneBD-Site-58413/events/bridal-aari-masterclass-2026` renders the event with formatted date, time, and `Venue: Chennai Trade Centre, Hall 3`.

#### Use Case 4.2: Real Estate & Property Group Listings with Multi-Photos
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/properties/newgroup.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/properties/newgroup.php`.
  2. Fill in Property Title, Price, Bedrooms, Bathrooms, and Address.
  3. Click **Save & Upload Photos**.
- **Expected Results:**
  - Record created in `users_portfolio_groups` and `data_posts` (`data_id = 12`).
  - Photo upload tab opens allowing multiple gallery image uploads.
  - Public property listing is accessible at `http://localhost/CloneBD-Site-58413/properties/<property-slug>`.

#### Use Case 4.3: Single-Item Post Types (Articles, Blog, Coupons, Jobs, Videos, Audio, Discussions)
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/posts/add.php?type=coupons`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/posts/add.php?type=coupons`.
  2. Enter Coupon Code: `BRIDAL20`, Discount: `20% Off Wedding Embroidery`, Expiry Date.
  3. Click **Save Changes**.
- **Expected Results:**
  - Record inserted into `data_posts` with `data_id = 7`.
  - Appears in member's active coupons list and on public `/coupons` page.

#### Use Case 4.4: Multi-Item Group Posts (Classifieds, Photo Albums, Products, Digital Products)
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/posts/newgroup.php?type=products`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/posts/newgroup.php?type=products`.
  2. Enter Product Title: *Handmade Maggam Blouse Pattern*, Price: *$85*, Description.
  3. Click **Save Product**.
- **Expected Results:**
  - Group created in `users_portfolio_groups` with multi-photo upload capability.
  - Public product card renders with price and inquiry button.

#### Use Case 4.5: Post Link Sanitization & Live Link Quotas
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/posts/add.php?type=articles`
- **User Role:** Logged-in Member (#446 - Free Plan)
- **Step-by-Step Actions:**
  1. Enter an article description containing external links (e.g., `<a href="https://externalsite.com">Link</a>`).
  2. Save the article.
- **Expected Results:**
  - If the membership plan has `allow_post_links = 0`, `bd_sanitize_post_content()` strips external anchors or adds `rel="nofollow"` according to plan settings.

---

### Module 5: Public Interactions, Leads & Reviews

#### Use Case 5.1: Member Contact Inquiries & Anti-Spam Honeypot
- **Target URL:** `http://localhost/CloneBD-Site-58413/contact-us.php`
- **User Role:** Public Guest Visitor
- **Step-by-Step Actions:**
  1. Open `http://localhost/CloneBD-Site-58413/contact-us.php`.
  2. Enter Name, Email, Phone, and Inquiry Message.
  3. Leave hidden honeypot field blank.
  4. Submit the form.
- **Expected Results:**
  - Form processes via `api-contact-form.php`.
  - Validates honeypot (bots that fill hidden fields are rejected silently).
  - Stores lead in `leads` table and triggers email notification via PHPMailer to `ADMIN_EMAIL`.
  - Displays green confirmation: *"Thank you! Your message has been sent successfully."*

#### Use Case 5.2: Member Review Submission & Rating Calculation
- **Target URL:** `http://localhost/CloneBD-Site-58413/writeareview.php?member_slug=india/chennai/aari-zardozi-embroidery/kavitha-s`
- **User Role:** Verified Client
- **Step-by-Step Actions:**
  1. Open review page for member #445.
  2. Select 5-Star Rating, enter Review Title, Description, and Reviewer Name.
  3. Submit review.
- **Expected Results:**
  - Review inserted into `users_reviews` table.
  - Member's average rating in `users_data` updates accordingly.
  - Review displays on member's public profile under the Reviews tab.

#### Use Case 5.3: "Get Matched" Multi-Step Lead Flow
- **Target URL:** `http://localhost/CloneBD-Site-58413/getmatched.php`
- **User Role:** Public Client Seeking a Tailor
- **Step-by-Step Actions:**
  1. Open `http://localhost/CloneBD-Site-58413/getmatched.php`.
  2. Step 1: Select Category (*Bridal Haute Couture*).
  3. Step 2: Enter Zip / City (*Chennai*).
  4. Step 3: Enter Budget and Project Timeline.
  5. Step 4: Enter Contact Info and submit.
- **Expected Results:**
  - Lead stored in `leads` table.
  - Match engine identifies matching members in Chennai with Plan #2 and generates match records in `lead_matches`.

#### Use Case 5.4: Member Lead Inbox & Status Management
- **Target URL:** `http://localhost/CloneBD-Site-58413/account/leads.php`
- **User Role:** Logged-in Member (#445)
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/account/leads.php`.
- **Expected Results:**
  - Displays list of inbound customer inquiries with date, inquirer name, message snippet, and status (New, Accepted, Declined).
  - Member can click **Accept Lead** to reveal customer phone number and email address.

---

### Module 6: Administration & Content Control Suite

#### Use Case 6.1: Admin Dashboard & Global KPI Overview
- **Target URL:** `http://localhost/CloneBD-Site-58413/dashboard.php`
- **User Role:** Administrator
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/dashboard.php`.
- **Expected Results:**
  - Loads administration console.
  - Displays global directory KPIs: Total Active Members, New Inquiries, Total Posts, and System Health status.
  - Top navigation bar provides links to all configuration tools.

#### Use Case 6.2: Membership Plans & Access Tier Management
- **Target URL:** `http://localhost/CloneBD-Site-58413/membershipLevels.php`
- **User Role:** Administrator
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/membershipLevels.php`.
  2. Inspect plans table: *Guild Master Atelier* (Plan 2), *Artisan Starter* (Plan 3), *Admin - Blog Contributor* (Plan 4).
  3. Click **Edit** on *Guild Master Atelier*.
  4. Update monthly price or badge label.
  5. Click **Save Changes**.
- **Expected Results:**
  - Updates `subscription_types` in local MySQL.
  - Pushes updated plan parameters to Brilliant Directories Cloud API (`/subscription_types/update`).
  - Displays green sync success confirmation.

#### Use Case 6.3: Post Types & Search Loop Code Manager
- **Target URL:** `http://localhost/CloneBD-Site-58413/postTypes.php`
- **User Role:** Administrator
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/postTypes.php`.
  2. Select **Member Listings** (`data_id = 1`).
  3. View the General tab (Members-Only Access, Display Map, Global Search toggle).
  4. Edit Search Results Loop code or Profile Header code.
  5. Click **Save Changes**.
- **Expected Results:**
  - `save-post-type.php` updates `data_categories` and `users_meta`.
  - Pushes changes to BD API `/data_categories/update`.
  - Creates revision entry in `post_type_revisions`.

#### Use Case 6.4: Dynamic Form Builder & Custom Field Manager
- **Target URL:** `http://localhost/CloneBD-Site-58413/formBuilder.php`
- **User Role:** Administrator
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/formBuilder.php`.
  2. Select form: `member_contact_details`.
  3. Reorder or edit field labels (e.g., Company, Phone).
  4. Click **Save Form**.
- **Expected Results:**
  - Updates `form_fields` table without breaking field IDs.
  - Changes immediately appear on the frontend member contact form.

#### Use Case 6.5: Email Template Designer & Notification Editor
- **Target URL:** `http://localhost/CloneBD-Site-58413/emailTemplates.php`
- **User Role:** Administrator
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/emailTemplates.php`.
  2. Switch between **Pre-Made Templates** (76 templates) and **Custom Templates** (12 templates) tabs.
  3. Click **Edit** on `welcome-paid-member`.
  4. Modify subject line or body text and click **Save Changes**.
- **Expected Results:**
  - Updates `email_templates` table via transactional upsert.
  - New welcome emails reflect the revised content.

#### Use Case 6.6: Website Services & Cloud BD Diagnostic Console
- **Target URL:** `http://localhost/CloneBD-Site-58413/websiteServices.php`
- **User Role:** Administrator
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/websiteServices.php`.
  2. Check the Brilliant Directories Cloud API Connection Status card.
  3. Click **Test API Connection**.
- **Expected Results:**
  - Displays API ping response, website ID (`58413`), active license status, and synced categories count.

---

### Module 7: Brilliant Directories 2-Way Live Sync & Automation

#### Use Case 7.1: Local-to-BD Real-Time Synchronization
- **Trigger:** Editing any member profile, post type, or category on localhost.
- **Expected Result:** Local MySQL updates immediately, and a synchronous cURL request transmits the update to `BD_BASE_URL` with `X-Api-Key`.

#### Use Case 7.2: One-Click BD Cloud-to-Localhost Pull Sync
- **Target URL:** `http://localhost/CloneBD-Site-58413/categories.php?sync=1`
- **Step-by-Step Actions:**
  1. Navigate to `http://localhost/CloneBD-Site-58413/categories.php?sync=1`.
- **Expected Results:**
  - Calls `syncBdCategoriesToLocalDb()`.
  - Queries `/data_categories/get` on BD Cloud API and updates local `list_professions` and `list_services`.
  - Displays green alert: *"Categories synchronized successfully from BD Cloud."*

#### Use Case 7.3: Scheduled Background Cron Synchronization
- **Trigger:** Running `cron-sync.php` via command line.
- **Command:**
  ```powershell
  C:\xampp\php\php.exe C:\xampp\htdocs\CloneBD-Site-58413\cron-sync.php
  ```
- **Expected Results:**
  - Executes headlessly in under 1 second.
  - Output confirms completion:
    ```json
    [2026-11-23 09:45:00] Background sync completed in 0.145s
    {
      "timestamp": "2026-11-23 09:45:00",
      "categories": "success",
      "membership_plans": "success",
      "email_templates": "success",
      "events": "success",
      "properties": "success"
    }
    ```

#### Use Case 7.4: Inbound Webhook Processing
- **Target URL:** `http://localhost/CloneBD-Site-58413/api/webhook-receiver.php`
- **Step-by-Step Actions:**
  1. Send a POST request with header `X-Webhook-Secret: <your_secret>` and JSON payload:
     ```json
     {
       "event": "member.update",
       "data": {
         "user_id": 445,
         "email": "lavanya24.in@gmail.com",
         "company": "Silk & Thread Cloud Atelier Updated"
       }
     }
     ```
- **Expected Results:**
  - Validates webhook secret against `BD_UPLOAD_SECRET` or `BD_API_KEY`.
  - Updates local `users_data` record.
  - Returns HTTP 200: `{"status":"success","event":"member.update","processed":true}`.

---

## 14. Post-Installation Verification Checklist

Complete this checklist to verify that your installation is healthy and fully functioning:

- [ ] **Apache Running:** XAMPP Control Panel shows green status on port 80/443.
- [ ] **MySQL Running:** XAMPP Control Panel shows green status on port 3306.
- [ ] **Database Imported:** phpMyAdmin shows database `launc58413_directory` containing 96 tables.
- [ ] **`.env` File Configured:** `.env` exists in project root with valid MySQL and BD API keys.
- [ ] **Homepage Accessible:** Opening `http://localhost/CloneBD-Site-58413/home.php` displays the StitchShe home page without PHP warnings.
- [ ] **Clean URLs Functioning:** Opening `http://localhost/CloneBD-Site-58413/account/home` loads the dashboard (verifying Apache `mod_rewrite`).
- [ ] **Member Login Tested:** Logging in as `lavanya24.in@gmail.com` / `12345678` successfully opens `account/home.php`.
- [ ] **Free Member Login Tested:** Logging in as `meera@gmail.com` / `123456` successfully opens `account/home.php`.
- [ ] **Member Save & Sync Tested:** Editing a field in `account/contact.php` and clicking Save displays a green confirmation.
- [ ] **Admin Console Accessible:** Opening `http://localhost/CloneBD-Site-58413/membershipLevels.php` loads the plan manager table.
- [ ] **Image Fallback Working:** Images load properly without broken icons (falling back to remote CDN when local files are absent).

---

## 15. Comprehensive Troubleshooting Guide

### 1. Apache Fails to Start (Port 80 / 443 in Use)
- **Symptom:** XAMPP Control Panel displays `Port 80 in use by "Unable to open process"` or `Apache shutdown unexpectedly`.
- **Cause:** Another program (such as Skype, VMware, IIS, or Windows World Wide Web Publishing Service) is bound to port 80 or 443.
- **Solution:**
  1. Open Services (`Win + R` > `services.msc`).
  2. Find **World Wide Web Publishing Service**, right-click it, click **Stop**, and set Startup type to **Disabled**.
  3. Alternatively, in XAMPP Control Panel, click **Config** > **Service and Port Settings** and change Apache main port to `8080`. (If you change the port to `8080`, your URL will be `http://localhost:8080/CloneBD-Site-58413/`).

---

### 2. MySQL Fails to Connect / "Could not connect to database" Warning
- **Symptom:** Website displays `DB Connection warning to launc58413_directory: Could not connect with any configured password`.
- **Cause:** MySQL is stopped, or the password in `.env` does not match your MySQL server password.
- **Solution:**
  1. Confirm MySQL is running in XAMPP Control Panel.
  2. Open `.env` and check `DB_USER` and `DB_PASS`. Default XAMPP MySQL has user `root` and **empty** password (`DB_PASS=`).
  3. Confirm the database `launc58413_directory` was created in MySQL.

---

### 3. Database Import Fails (`max_allowed_packet` or Size Limit Error)
- **Symptom:** phpMyAdmin displays `Script timeout passed` or `MySQL server has gone away` when importing the 36MB SQL file.
- **Cause:** MySQL default packet limit is too low (16M) or PHP upload limit is exceeded.
- **Solution:**
  1. Use the Command Line import method documented in [Step 5.2 (Option A)](#option-a-using-the-command-line-fastest).
  2. In `C:\xampp\mysql\bin\my.ini`, increase `max_allowed_packet=64M` under `[mysqld]`.
  3. In `C:\xampp\php\php.ini`, increase `upload_max_filesize=128M` and `post_max_size=160M`.
  4. Restart MySQL and Apache.

---

### 4. 404 Not Found on Clean URLs (e.g., `/account/home` or Member Profile Links)
- **Symptom:** Direct links like `http://localhost/CloneBD-Site-58413/account/home` return 404 Not Found.
- **Cause:** Apache `mod_rewrite` is disabled, or `AllowOverride` is not enabled in Apache configuration.
- **Solution:**
  1. Open `C:\xampp\apache\conf\httpd.conf`.
  2. Ensure `LoadModule rewrite_module modules/mod_rewrite.so` is uncommented.
  3. In `<Directory "C:/xampp/htdocs">`, set `AllowOverride All`.
  4. Verify that `.htaccess` exists directly inside `C:\xampp\htdocs\CloneBD-Site-58413\.htaccess` and contains `RewriteBase /CloneBD-Site-58413/`.
  5. Restart Apache.

---

### 5. Missing PHP Extensions (`curl`, `pdo_mysql`, `mbstring`, `fileinfo`)
- **Symptom:** PHP fatal error: `Call to undefined function curl_init()` or `could not find driver`.
- **Cause:** The required extension is commented out in `php.ini`.
- **Solution:**
  1. Open `C:\xampp\php\php.ini`.
  2. Uncomment the appropriate line:
     ```ini
     extension=curl
     extension=pdo_mysql
     extension=mbstring
     extension=fileinfo
     extension=openssl
     extension=exif
     extension=gd
     ```
  3. Restart Apache.

---

### 6. Brilliant Directories API Errors (HTTP 401 / 403 / "Empty response")
- **Symptom:** Synchronizing categories or members returns `{"status":"error","message":"Invalid API Key"}` or 403 Forbidden.
- **Cause:** `BD_API_KEY` in `.env` is invalid, expired, or missing.
- **Solution:**
  1. Confirm your computer is connected to the internet.
  2. Check `BD_API_KEY` in `.env`. Obtain a valid key from your Brilliant Directories Admin Panel (`Settings` > `API Keys`).
  3. Confirm `BD_BASE_URL` in `.env` is set to `https://stitchshe.directoryup.com/api/v2`.
  4. Run `scratch/test_bd_conn.php` to verify status.

---

### 7. Missing Images, Logos, or Avatars
- **Symptom:** Broken image placeholders appear on profile pages.
- **Cause:** The image has not been downloaded locally, and internet connection to the live site is blocked or offline.
- **Solution:**
  1. Ensure an active internet connection so `.htaccess` can fall back to `https://stitchshe.directoryup.com/`.
  2. For uploaded member photos, check that the files are present in `pictures/profile/`.

---

### 8. File Upload Permission Issues
- **Symptom:** Error `Failed to write uploaded file to local disk` when uploading member photos or CVs.
- **Cause:** Windows user permissions restricted Apache from writing to folders.
- **Solution:**
  1. In Windows Explorer, right-click `pictures/profile/` and `uploads/forms/`.
  2. Select **Properties** > **Security** > Click **Edit**.
  3. Grant **Full control** to `Everyone` or your current Windows user.
  4. Ensure `upload_tmp_dir` in `php.ini` points to a valid writable directory (default: `C:\xampp\tmp`).

---

### 9. PHPMailer / SMTP Failure ("Could not authenticate")
- **Symptom:** Sending messages or reviews displays `PHPMailer Error: SMTP Error: Could not authenticate`.
- **Cause:** Incorrect SMTP username/password, wrong port, or TLS protocol mismatch.
- **Solution:**
  1. Open `.env` and verify `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, and `SMTP_PASSWORD`.
  2. If using AWS SES, ensure your SES account is out of sandbox mode, or that the recipient address is verified.
  3. For TLS, use port `587` with `SMTP_SECURE=tls`. For SSL, use port `465` with `SMTP_SECURE=ssl`.
  4. Set `SMTP_DEBUG=2` in `.env` to inspect error output.

---

### 10. Blank White Page (WSOD - White Screen of Death)
- **Symptom:** Opening a page returns a completely blank white screen.
- **Cause:** A fatal PHP error occurred while error display is turned off in production mode (`display_errors = 0`).
- **Solution:**
  1. Append `?debug=1` to the URL in your browser (e.g., `http://localhost/CloneBD-Site-58413/home.php?debug=1`). The project's `config.php` automatically displays detailed error messages when `?debug=1` is provided.
  2. Check the Apache PHP error log: `C:\xampp\apache\logs\error.log`.

---

### 11. Composer / Vendor Autoload Issues
- **Symptom:** `Fatal error: Class 'PHPMailer\PHPMailer\PHPMailer' not found`.
- **Cause:** The `vendor/` directory or `vendor/autoload.php` is missing or corrupted.
- **Solution:**
  1. Verify `C:\xampp\htdocs\CloneBD-Site-58413\vendor\autoload.php` exists.
  2. If missing, open PowerShell, navigate to the project directory, and run:
     ```powershell
     cd C:\xampp\htdocs\CloneBD-Site-58413
     composer install
     ```

---

## 16. Project File Map & Key Locations

| File / Folder | Purpose |
| :--- | :--- |
| **`.env`** | Central configuration file for DB, BD API, SMTP, and Admin credentials |
| **`.htaccess`** | Apache URL rewrite rules, security guards, and remote CDN image fallbacks |
| **`config.php`** | Core configuration loader, DB connection pool, and BD sync functions (gitignored; provided separately) |
| **`bd_template_helpers.php`** | Brilliant Directories widget and shortcode rendering engine |
| **`home.php`** | Public directory homepage |
| **`search_results.php`**| Public member search results with radius and category filtering |
| **`categories.php`** | Category browser with live BD API sync button |
| **`profile_view.php`** | Dynamic public member profile viewer (renders `/india/...` URLs) |
| **`login.php`** | Universal authentication endpoint for members and administrators |
| **`logout.php`** | Session termination endpoint |
| **`dashboard.php`** | Administration control panel |
| **`membershipLevels.php`**| Admin membership plan configuration |
| **`postTypes.php`** | Admin post type & search loop layout manager |
| **`formBuilder.php`** | Admin form manager & custom field editor |
| **`emailTemplates.php`**| Admin email notifications & template designer |
| **`websiteServices.php`**| Admin BD integration status and diagnostics |
| **`cron-sync.php`** | Command-line background synchronization engine |
| **`account/`** | Logged-in member portal pages (`home.php`, `contact.php`, `about.php`, `resume.php`, `locations.php`, etc.) |
| **`api/`** | Specialized endpoints (`webhook-receiver.php`, `contact-form.php`, etc.) |
| **`db/`** | Place the securely shared MySQL dump (`launc58413_directory16-12-2026.sql`) here (gitignored) |
| **`pictures/` & `photos/`**| User avatars, logos, gallery images, and media uploads |
| **`uploads/`** | All 389 existing Part-B media/upload files are included in Git (future uploads remain gitignored) |
| **`vendor/`** | Optional Composer libraries (`phpmailer/phpmailer`), gitignored; outside Part-B review scope |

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

## Summary Confirmation

- **Analysis Complete:** All components, libraries, tables, credentials, and endpoints were verified directly against the project source code.
- **Zero Modifications:** No existing project PHP files, database records, JavaScript, CSS, or configurations were modified during this task.
- **Production Standard:** Follows all rules in [`.agents/skills/bug-prevention/SKILL.md`](.agents/skills/bug-prevention/SKILL.md) and [`GEMINI.md`](GEMINI.md).
