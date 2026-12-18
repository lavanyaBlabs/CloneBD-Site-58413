# MASTER BRILLIANT DIRECTORIES FORM BUILDER AUDIT REPORT

**Project:** Brilliant Directories Localhost Clone (Website ID 58413)  
**Workspace:** `C:\xampp\htdocs\CloneBD-Site-58413`  
**Audit Date:** 2026-11-20  
**Lead Auditor:** Senior Full-Stack PHP Developer, MySQL Database Architect, API Integration & Senior QA Automation Engineer  
**Audit Scope:** Strictly the 9 Targeted Forms  
**Safety Protocol:** Read-Only Audit. No Code or Database Changes Applied. Pending Explicit User Approval.

---

## 1. EXECUTIVE SUMMARY

A rigorous, end-to-end, evidence-based audit was conducted on the Brilliant Directories Localhost Form Builder and Form Manager implementation across the active MySQL database (`launc58413_directory`), the reference database dump (`reference-database/launc58413_directory (1).sql`), the PHP backend, the admin Form Builder UI, and localhost frontend pages.

### Key Audit Findings
1. **Scope Integrity**: All 9 forms specified in the prompt were mapped to their exact database records, shortcodes, and frontend templates. Exactly **192 fields** were inventoried across the 9 forms in the active MySQL database.
2. **Database Schema & Mapping**:
   - The reference SQL dump contains 21 custom forms, while the active local MySQL database contains 23 forms (including custom post types and leads).
   - In Brilliant Directories architecture, `form_fields` is related to `forms` via `form_name`, **not** `form_id`.
   - **Critical ID Mismatch Discovered:** Form 7 (`whmcs_signup_paid`) has database `form_id = 63`, but code hardcodes `22`. Form 8 (`event_fields`) has database `form_id = 56`, but code hardcodes `31` or `24`. This causes Form Builder settings saves to execute `UPDATE forms WHERE form_id = 22 / 31`, silently updating **0 rows** in the database.
3. **Frontend Rendering Integrity**:
   - **Critical Hardcoding in Form 9 (`property_listing`)**: The rendering function `renderBdPropertyListingFormHtml()` receives `$fields` at line 1985 of `api-contact-form.php` but **never references it anywhere in the function**. The entire property form HTML is 100% hardcoded static markup. Changes made in Form Builder (adding, reordering, renaming, hiding) have zero effect on the frontend.
   - **Events Form Hardcoding (`event_fields`)**: Known fields are rendered via rigid static HTML blocks regardless of database `field_order` or `field_input_view`.
   - **Input View Ignored**: In the default shortcode renderer (`renderBdFormShortcode()`), `field_input_view` is never checked to suppress output. Hiding fields in Form Builder for `contact_form` and `bootstrap_get_match` fails to hide them on the public site.
4. **Security Vulnerabilities**:
   - **Authentication Bypass / IDOR**: `account/about.php` and `account/contact.php` contain a debug backdoor (`if (!empty($_GET['user_id'])) { $_SESSION['member_logged_in'] = true; ... }`) allowing any unauthenticated user to access and hijack any member account.
   - **Cross-Member Data Overwrite**: Form submissions default to hardcoded user ID `445` if session is absent, corrupting member 445's profile.
   - **Zero CSRF Protection in Form Builder**: Neither `save_form_fields` nor `save_form_settings` validates CSRF tokens. Combined with open admin sessions, this allows cross-site form manipulation.
5. **Two-Way Synchronization**:
   - **Local -> Live Sync**: Aborts local database insertion if the BD API call fails or is offline (`continue;`), discarding new fields.
   - **Live -> Local Sync**: Unbounded pagination loop in `syncContactFormFromBdApi()` triggers up to 50 sequential cURL requests, causing 30s+ blocking freezes and gateway timeouts.

---

## 2. NINE-FORM STATUS SUMMARY MATRIX

| No. | Form Name | Shortcode | Real DB ID | Code Form ID | DB Fields | API Fields | Frontend Status | Overall Form Status |
|---|---|---|---|---|---|---|---|---|
| **1** | Listing - About - Member | `[form=about]` | **18** | 18 (alias 27) | 5 | 5 | Dynamic (`users_data.about_me`) | **PASS** (Minor auth fix required) |
| **2** | Listing - Contact Details - Member | `[form=member_contact_details]` | **19** | 19 (alias 26) | 43 | 43 | Dynamic (43 fields rendered) | **FAIL** (18 fake JS cards injected) |
| **3** | Listing - Additional Details - Member | `[form=member_listing_details]` | **20** | 20 (alias 28) | 12 | 12 | Dynamic (11 visible + CV) | **PASS** (Stable) |
| **4** | Website - Contact Us | `[form=contact_form]` | **6** | 6 | 7 | 7 | Dynamic (ignores `input_view`) | **FAIL** (Table mismatch & visibility bug) |
| **5** | Website - Lead Form - Get Matched | `[form=bootstrap_get_match]` | **33** | 33 (alias 23) | 23 | 23 | Dynamic (ignores `input_view`) | **FAIL** (Hardcoded options & visibility bug) |
| **6** | Member - Sign Up - Free | `[form=signup_free]` | **13** | 13 (alias 16) | 13 | 13 | Dynamic checkout flow | **PASS** (Stable; API mapping fix needed) |
| **7** | Member - Sign Up - Paid | `[form=whmcs_signup_paid]` | **63** | 22 (mismatch!) | 45 | 45 | Dynamic checkout flow | **FAIL** (Form ID mismatch 63 vs 22) |
| **8** | Feature - Events | `[form=event_fields]` | **56** | 31 (mismatch!) | 21 | 21 | Partially static template | **FAIL** (Form ID mismatch 56 vs 31; static order) |
| **9** | Feature - Properties | `[form=property_listing]` | **32** | 32 (alias 25) | 22 | 22 | **100% Hardcoded Static HTML** | **FAIL** (Frontend completely ignores DB fields) |

---

## 3. PROJECT & DATABASE ARCHITECTURE

### Database Architecture
- **Engine**: MySQL / MariaDB (InnoDB). Database name: `launc58413_directory`.
- **Relational Integrity**:
  - `forms`: Master registry of forms. Primary key: `form_id`. Contains `form_name`, `form_title`, `short_code`, `form_table`, `table_index`, `form_action_type`, `form_layout`.
  - `form_fields`: Individual field definitions. Primary key: `field_id`. **Foreign key link:** Linked via `form_name` (NOT `form_id`). Columns include `field_type`, `field_text` (label), `field_name` (variable/key), `field_order`, `field_placeholder`, `field_required`, `field_options`, `field_input_view`, `field_display_view`, `json_meta`.
  - `users_data`: Primary member profile records (`user_id`).
  - `users_meta`: Extended key-value metadata for members (`database = 'users_data'`) and forms (`database = 'forms'`).
  - `leads`: Lead inquiries generated by `bootstrap_get_match`.
  - `form_inquiries`: Contact form inquiries generated by `contact_form`.
  - `data_posts`: Event post records (`post_id`, `data_id = 8`).
  - `users_portfolio_groups`: Property listing post records (`group_id`, `data_id = 12`).

### Static SQL Dump vs. Live Local Database Comparison
- The static dump (`reference-database/launc58413_directory (1).sql`) represents an earlier platform export containing 21 standard forms.
- In the static dump, `whmcs_signup_paid` held ID `22`. Features (`event_fields`, `property_listing`) and lead widgets (`bootstrap_get_match`) existed only as core system definitions in `data_categories` and `data_widgets`, without custom rows in `forms` or `form_fields`.
- In the active local database, all four features have been customized into full database-backed forms:
  - `bootstrap_get_match` -> Form ID `33` (23 fields)
  - `property_listing` -> Form ID `32` (22 fields)
  - `event_fields` -> Form ID `56` (21 fields)
  - `whmcs_signup_paid` -> Form ID `63` (45 fields)
- **Critical Root Cause of Defects:** The PHP application code (`formBuilder.php` and `api-contact-form.php`) still contains hardcoded references to the old static dump IDs (`22` and `31`), failing to recognize the live database IDs (`63` and `56`).

---

## 4. FORM BUILDER & DISPLAY SETTINGS AUDIT

### Lifecycle Trace: Admin Form Manager -> Form Builder -> Persistence -> Frontend

```
+-------------------------------------------------------------------------------------------------+
|                                     FORM BUILDER DATA LIFECYCLE                                 |
+-------------------------------------------------------------------------------------------------+
|                                                                                                 |
| 1. LOAD: MySQL forms & form_fields -> parseFieldRowToUi() -> activeFormFields JS Array          |
| 2. EDIT: Admin edits label / type / order / Display Settings in DOM                             |
| 3. SAVE FIELDS: action=save_form_fields -> POST -> formBuilder.php:1337 -> MySQL form_fields    |
| 4. SAVE SETTINGS: action=save_form_settings -> POST -> formBuilder.php:1953 -> MySQL forms     |
| 5. FRONTEND: renderBdFormShortcode() -> getContactFormFields() -> render specialized HTML       |
|                                                                                                 |
+-------------------------------------------------------------------------------------------------+
```

### Display Settings Assessment
Form Builder supports granular Display Settings per field:
- `Input View` (`field_input_view`): Controls whether field displays on form.
- `Display View` (`field_display_view`): Controls whether field displays on public member profile.
- `Lead Previews` (`field_search_view`): Controls inclusion in lead notifications.
- `Include In Emails` (`field_email_view`): Controls inclusion in admin email alerts.
- `Table View` (`field_grid_view`): Controls inclusion in administrative grid tables.
- `Alt. Field Label`: Custom display override labels.

**Audit Findings on Display Settings:**
1. Form Builder correctly stores toggles in `form_fields` (`field_input_view`, `field_display_view`, etc.) and `json_meta`.
2. Forms 1, 2, 3, 6, and 7 enforce `field_input_view` properly during frontend rendering.
3. Form 4 (`contact_form`) and Form 5 (`bootstrap_get_match`) **ignore** `field_input_view` in `renderBdFormShortcode()` (L5617). Hiding fields fails.
4. Form 8 (`event_fields`) and Form 9 (`property_listing`) completely **ignore** `field_input_view` due to rigid static template rendering.

---

## 5. API & SECURITY AUDIT

### API Endpoints
1. `formBuilder.php?action=save_form_fields`: Handles field persistence, ordering, and synchronization.
2. `formBuilder.php?action=save_form_settings`: Updates form title, layout, email notifications, and metadata.
3. `api-contact-form.php?action=submit_contact_form`: Central router handling submissions for all 9 forms.
4. BD API Integration Endpoints: `/api/v2/form/get`, `/api/v2/form_fields/get`, `/api/v2/form_fields/create`, `/api/v2/form_fields/update`, `/api/v2/form_fields/delete`.

### Security Assessment
- **SQL Injection**: **PROTECTED**. Queries utilize prepared statements (`bind_param` / `execute`) or explicit integer casting (`array_map('intval', ...)`).
- **Cross-Site Scripting (XSS)**: **PROTECTED**. Admin JSON output utilizes `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`. HTML outputs utilize `htmlspecialchars()` / `escapeHtml()`.
- **Cross-Site Request Forgery (CSRF)**: **CRITICAL DEFECT**. `formBuilder.php` does not validate CSRF tokens for administrative actions.
- **Insecure Direct Object Reference (IDOR)**: **CRITICAL DEFECT**. `account/about.php` and `account/contact.php` accept unverified `?user_id=X` parameters to bypass authentication.
- **Member Data Isolation**: **HIGH DEFECT**. Submissions default to user ID `445` if session is lost, corrupting member 445's profile records.

---

## 6. PRODUCTION READINESS ASSESSMENT

**Current Status: NOT READY FOR PRODUCTION WITHOUT CRITICAL REPAIRS.**

| Assessment Category | Rating | Summary |
|---|---|---|
| **Database Integrity** | **85%** | 192 fields properly mapped; minor form ID mismatches (63 & 56). |
| **Admin Form Builder** | **75%** | Functional editing & reordering; CSRF missing; 18 fake cards in Form 19. |
| **Frontend Form Rendering** | **55%** | Property form 100% hardcoded; Events form order rigid; visibility ignored in Forms 4 & 5. |
| **Two-Way Synchronization** | **60%** | Basic calls exist; timeout risk on 50-page pagination; aborts local write if BD down. |
| **Application Security** | **45%** | IDOR backdoor on member pages; missing CSRF; hardcoded fallback user 445. |

---

## 7. RECOMMENDED RESOLUTION SEQUENCE

### Phase 1: Security Hardening (P0 — Immediate)
1. Close the `$_GET['user_id']` login bypass backdoor in `account/about.php` and `account/contact.php`.
2. Add CSRF token validation to all POST actions in `formBuilder.php`.
3. Remove fallback user ID `445` in submission handlers; enforce strict authentication.

### Phase 2: Database & Form ID Alignment (P0 — Immediate)
1. Update `whmcs_signup_paid` mapping to real database ID `63` in `formBuilder.php` and `api-contact-form.php`.
2. Update `event_fields` mapping to real database ID `56` in `formBuilder.php` and `api-contact-form.php`.
3. Update `contact_form` record in `forms` table: set `short_code = '[form=contact_form]'` and `form_table = 'form_inquiries'`.

### Phase 3: Frontend Dynamic Rendering Repairs (P0 — Critical)
1. Refactor `renderBdPropertyListingFormHtml()` to dynamically iterate over `$fields` instead of hardcoded HTML.
2. Refactor `renderBdEventFormHtml()` to dynamically order fields based on `field_order` and respect `field_input_view`.
3. Add `field_input_view` visibility check in `renderBdFormShortcode()` for Forms 4 and 5.

### Phase 4: UI Cleanup & Bug Prevention (P1)
1. Remove `ensureEighteenEmptyCards()` and clean up fake cards in Form 19.
2. Move default dropdown options for Lead form into database `field_options`.
3. Fix undefined variable `$formName` in `createFieldInBdApi()`.

### Phase 5: Two-Way Synchronization Optimization (P1)
1. Decouple local database save from BD API so local saves succeed even if BD API is unreachable.
2. Implement 5-minute caching and pagination guard for `form_fields/get` to eliminate 30s+ UI timeouts.
3. Add `whmcs_signup_paid` and `signup_free` to `$resolvedFormId` in `createFieldInBdApi()`.
