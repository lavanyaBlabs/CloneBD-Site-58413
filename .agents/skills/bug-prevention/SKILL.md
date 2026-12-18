---
name: bd-pixel-perfect-development
description: >-
  Enforces pixel-perfect UI development, PHP backend standards, MySQL database integrity, and Brilliant Directories API integration. Ensures automatic Localhost-to-BD synchronization and manual BD-to-Localhost synchronization only through the BD Sync button. Prevents JavaScript hardcoding, fetch() usage, repeated bugs, and existing functionality breakage. Always follow these rules before writing, modifying, or refactoring project code.
---

# Learned Lessons & Bug Prevention Guidelines

This document tracks mistakes, bugs, and specific project constraints discovered during development. The agent must strictly follow these rules to avoid repeating past errors.

---

## 🚫 Critical Rules & Bugs to NEVER Repeat

### 1. Two-Way Data Synchronization (Local <-> Live Brilliant Directories)
* **Bug / Problem**: Backend implementations failing to properly sync both ways, resulting in mismatched data between Local and BD Live site.
* **Mandatory Architecture Rules**:
  - **Local to Live BD**: Any change made on the Local site MUST immediately:
    1. Update the Local Database (`launc58413_directory`).
    2. Automatically call the Brilliant Directories (BD) API to reflect changes on the live BD site.
  - **Live BD to Local**: Any change made on the Live BD site MUST:
    1. Update the Live site database.
    2. Automatically sync and reflect in the Local site and Local Database.
  - **Zero One-Sided Updates**: NEVER write backend endpoints that update only the local database or only the BD API. Both sides must always remain synchronized.
  - **Transaction & Consistency**: If one side fails, log the error clearly, alert the user/frontend, and ensure data integrity is not silently corrupted.

---

### 2. Response Time & Latency Optimization (Eliminate Long Delays)
* **Bug / Problem**: Backend takes too long to respond, causing the UI to hang, freeze, or timeout during sync / save operations.
* **Mandatory Optimization Rules**:
  - **Lean cURL Timeouts**: Set reasonable timeouts for external BD API calls (e.g., `CURLOPT_CONNECTTIMEOUT = 4`, `CURLOPT_TIMEOUT = 8`). Avoid 20s+ blocking calls.
  - **No Sequential Blocking Loops**: Never perform sequential, single-item cURL calls inside unbounded `foreach` loops (e.g., updating 50 categories one by one). Use batch payloads or asynchronous/multi-curl where possible.
  - **Efficient SQL Queries**: Avoid N+1 queries. Use batch `INSERT ... ON DUPLICATE KEY UPDATE` or single prepared statements rather than querying inside loops.
  - **Fast JSON Output**: Always flush output buffers properly (`ob_clean()`), return compact JSON immediately, and do not make the user wait indefinitely for non-essential background tasks.

---

### 3. No Hardcoding in JavaScript (Strictly Dynamic API Data)
* **Bug / Problem**: Hardcoding mock data, fake arrays, static table rows, hardcoded IDs, or dummy dropdown values inside JavaScript files or `<script>` tags.
* **Mandatory Frontend Rules**:
  - **Strictly Dynamic**: ALL data displayed on UI (categories, dropdown lists, table rows, user profiles, status badges, counters, settings) MUST be fetched dynamically from the backend API/Database.
  - **No Fake / Static Fallback Arrays**: Never write hardcoded arrays (e.g., `const categories = [{id: 1, name: 'Plumber'}, ...]`) in JS. Always execute an asynchronous API request (`fetch()` or AJAX) to get the real, up-to-date database values.
  - **API-First Architecture**: If an endpoint is missing for a frontend component, create or extend the backend PHP API endpoint to serve live data from MySQL / BD rather than hardcoding values in JavaScript.
  - **Dynamic Selectors & URLs**: Never hardcode localhost ports or static server paths; use dynamic root URLs or standard relative API paths (e.g., `/api-categories.php`).

---

### 4. General & Code Integrity
- [ ] Do not overwrite or delete existing code/logic without verifying what it does.
- [ ] Preserve existing comments, configurations, and function signatures.
- [ ] Always check for undefined variables, array keys (`isset()`, `?? null`), and strict types (`declare(strict_types=1);`).

---

## 📋 Pre-Completion Checklist (Agent Verification)
Before finalizing any backend or frontend code:
1. [ ] **2-Way Sync Verified**: Does this change maintain sync between Local DB and Live BD API?
2. [ ] **Response Time Checked**: Does this endpoint return quickly without hanging on slow external loops?
3. [ ] **No JS Hardcoding**: Is all frontend data fetched dynamically via API rather than hardcoded in JS?
4. [ ] **Syntax & Error Check**: No syntax errors, no PHP warnings/notices, no broken JSON outputs.
5. [ ] **No Regressions**: Existing functionality and working features remain intact.
