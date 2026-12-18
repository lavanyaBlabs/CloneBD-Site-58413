# TWO-WAY SYNCHRONIZATION AUDIT REPORT

**Project:** Brilliant Directories Localhost Clone (Site 58413)  
**Workspace:** `C:\xampp\htdocs\CloneBD-Site-58413`  
**Date:** 2026-11-20  
**Target:** Local MySQL Database (`launc58413_directory`) <-----> Live Brilliant Directories API (`stitchshe.directoryup.com`)

---

## 1. ARCHITECTURAL OVERVIEW

The application specifies a bidirectional synchronization contract:
- **FLOW 1: LOCAL -> LIVE**: Changes made in the localhost admin panel or frontend must update local MySQL and propagate immediately to the Live Brilliant Directories API.
- **FLOW 2: LIVE -> LOCAL**: Changes made on the live Brilliant Directories platform must sync into the local database and reflect on the localhost frontend without manual SQL manipulation.

```
+-----------------------------------------------------------------------------------------+
|                                    TWO-WAY SYNC LIFECYCLE                               |
+-----------------------------------------------------------------------------------------+
|                                                                                         |
|   [FLOW 1: LOCAL -> LIVE]                                                               |
|   Local Admin / Frontend -> Local MySQL -> PHP Sync Helpers -> BD API -> BD Live Site  |
|                                                                                         |
|   [FLOW 2: LIVE -> LOCAL]                                                               |
|   BD Live Site -> BD API (form/get, form_fields/get) -> syncContactForm() -> Local MySQL|
|                                                                                         |
+-----------------------------------------------------------------------------------------+
```

---

## 2. DIRECTIONAL AUDIT: FLOW 1 (LOCAL -> LIVE)

### Current Implementation
In `formBuilder.php` and `api-contact-form.php`, four functions attempt to sync local form builder actions to BD:
1. `createFieldInBdApi(array $fieldData)` (`api-contact-form.php:10715`)
2. `syncFieldToBdApi(array $fieldData)` (`api-contact-form.php:10789`)
3. `deleteFieldFromBdApi(int $fieldId)` (`api-contact-form.php:10769`)
4. `syncFormSettingsToBdApi(array $settings)` (`api-contact-form.php:11005`)

### Confirmed Defect Analysis
1. **Target Form ID Mapping Error (`createFieldInBdApi`)**:
   - `api-contact-form.php:10722`:
     ```php
     $resolvedFormId = ($targetFormName === 'member_contact_details' ? 19 : ($targetFormName === 'member_listing_details' ? 20 : ($targetFormName === 'about' ? 18 : ($targetFormName === 'property_listing' ? 32 : ($targetFormName === 'event_fields' ? 31 : ($targetFormName === 'bootstrap_get_match' ? 33 : 6))))));
     ```
   - **Flaw A:** Forms `whmcs_signup_paid` and `signup_free` are missing from the mapping logic. They default to Form ID `6` (`contact_form`).
   - **Flaw B:** `event_fields` resolves to ID `31` instead of its real DB ID `56`.
2. **Local Write Abort on External Failure**:
   - In `formBuilder.php:1660-1665`, if a new field is added in Form Builder and `createFieldInBdApi()` fails or BD is offline, execution encounters `continue;`. The local database insert is **aborted**. The user's newly created field is discarded without persistence.
3. **Hardcoded Field ID Fallback Tables**:
   - `syncFieldToBdApi()` (`api-contact-form.php:10802-10850`) uses static hardcoded mapping arrays (`$bdEventFieldMap`, `$bdPropFieldMap`) containing static IDs from a previous site snapshot (e.g. 871-891). These do not correspond to the actual primary keys of the local database (1529-1549). Updates target nonexistent or mismatched BD field records.
4. **Variable Scoping Error**:
   - `api-contact-form.php:10748`: `if ($formName === 'event_fields')` causes an `Undefined variable: formName` notice because the parameter is `$fieldData['form_name']` or `$targetFormName`.

**Verdict on Flow 1: PARTIALLY FUNCTIONAL WITH CRITICAL MAPPING AND RELIABILITY DEFECTS.**

---

## 3. DIRECTIONAL AUDIT: FLOW 2 (LIVE -> LOCAL)

### Current Implementation
Live BD changes are ingested via two routines:
1. `syncFormsFromBrilliantDirectories($conn)` (`formBuilder.php:624`)
2. `syncContactFormFromBdApi($pdo, $formName)` (`api-contact-form.php:13`)

### Confirmed Defect Analysis
1. **Unbounded Sequential Pagination Loop (Timeout & Hang)**:
   - In `syncContactFormFromBdApi()` (`api-contact-form.php:159-175`), the code executes:
     ```php
     do {
         $params = ['limit' => 100];
         if ($page !== null) $params['page'] = $page;
         $res = callBdApi('form_fields/get', 'GET', $params);
         ...
         $pagesFetched++;
     } while ($page !== null && $page !== '' && $pagesFetched < 50);
     ```
   - Because `form_fields/get` in Brilliant Directories API returns all site fields globally, the loop iterates up to 50 sequential cURL requests.
   - If each request takes 0.6 seconds, the total blocking delay is 30+ seconds, causing local Apache / PHP gateway timeouts and UI freezes.
2. **Aggressive Form Pruning (`formBuilder.php:650-655`)**:
   - `formBuilder.php:650`:
     ```sql
     DELETE FROM forms WHERE form_id >= 60 AND form_name IN ('profile', 'verify_business', ...);
     ```
   - This arbitrary ID filter creates severe risks for custom forms assigned IDs `>= 60` (such as `whmcs_signup_paid` at local ID `63`).
3. **No Dedicated Field Mapping Table**:
   - The system assumes `field_id` in local MySQL matches `field_id` in Live BD. In reality, local auto-increment IDs diverge from live BD auto-increments. Without a dedicated `sync_field_mapping` table (`local_field_id <-> bd_field_id`), updates trigger ID collisions or overwrites.
4. **Trigger on Every Page Load**:
   - In `renderBdFormShortcode()` (`api-contact-form.php:5519`), if `$_GET['sync'] === '1'` is present or if `getContactFormFields()` returns empty, it triggers full synchronous sync during public page rendering, degrading frontend response times.

**Verdict on Flow 2: HIGH-RISK IMPLEMENTATION REQUIRING OPTIMIZATION AND RESILIENCE GUARDS.**

---

## 4. DETAILED SYNCHRONIZATION CAPABILITY MATRIX

| Capability | Requirement | Current Status | Risk / Gap |
|---|---|---|---|
| **Initial Full Import** | Pull all 9 form definitions & fields from BD into clean local DB. | **PARTIAL** | Core forms import, but pagination loop is prone to timeouts. |
| **New Field Sync (Local -> BD)** | Adding a field in localhost admin creates the field in Live BD. | **FAIL** | Aborts local save if API call fails; wrong form ID sent for signup forms. |
| **Field Modification Sync** | Changing label/order/required updates both ends. | **PARTIAL** | Works for matching IDs; fails when local and BD field IDs diverge. |
| **Field Visibility Sync** | Toggling `Input View` reflects on both ends. | **FAIL** | Frontend rendering ignores `field_input_view` in multiple forms. |
| **Required Flag Sync** | Toggling required enforces validation both ends. | **PASS** | `field_required` column is updated and validated in DB and API. |
| **Option List Sync** | Editing dropdown/radio options syncs both ends. | **FAIL** | Certain options (e.g. Lead days/times) are hardcoded in PHP parser. |
| **Field Reordering** | Drag-and-drop reorder updates `field_order`. | **PARTIAL** | Saved to DB, but ignored by hardcoded frontend templates (Properties & Events). |
| **Field Deletion Sync** | Deleting a field locally deletes in BD. | **PASS** | `deleteFieldFromBdApi()` is invoked, but lacks rollback if DB fails. |
| **Duplicate Prevention** | Prevent duplicate records when syncing. | **PASS** | Deduplication query (`formBuilder.php:658`) removes duplicate names. |
| **Interrupted Sync Recovery** | Safe resume if network drops during sync. | **FAIL** | No idempotency log or transactional state; partial sync leaves orphaned records. |
| **Infinite Loop Prevention** | Prevent Local -> Live -> Local ping-pong loops. | **PASS** | Sync is triggered on explicit action or manual flag, not on DB triggers. |
| **Logging & Tracking** | Audit trail of sync operations. | **PASS** | `logBdApiAction()` records API payloads and responses to local logs. |

---

## 5. RECOMMENDED REPAIRS FOR TWO-WAY SYNCHRONIZATION

1. **Decouple Local Persistence from Live Sync**:
   - Save local database records first.
   - Queue external BD API calls asynchronously or handle failure gracefully: never abort local database writes when external APIs are unreachable.
2. **Implement Persistent ID Mapping Table (`bd_field_id_map`)**:
   - Schema: `(local_field_id INT, bd_field_id INT, form_name VARCHAR(100), last_synced DATETIME)`.
   - Resolves ID divergence between environments cleanly without hardcoded ID arrays.
3. **Optimize BD API Pagination**:
   - Filter by `form_name` if supported by BD API, or cache the global `form_fields/get` response for 300 seconds to prevent repetitive 50-request sequential loops.
4. **Fix Scoping and Mapping Variables in `api-contact-form.php`**:
   - Include `whmcs_signup_paid` (63) and `signup_free` (13) in `$resolvedFormId`.
   - Update `event_fields` to 56.
   - Correct `$formName` variable name to `$targetFormName` at line 10748.
