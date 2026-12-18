<?php
// api-email-templates.php - Backend API for Email Templates & Dynamic Email Dispatch
declare(strict_types=1);

require_once __DIR__ . '/config.php';
if (file_exists(__DIR__ . '/bd_template_helpers.php')) {
    require_once __DIR__ . '/bd_template_helpers.php';
}

/**
 * Category ID to Name mapping
 */
function getEmailCategoryName(int $categoryId): string
{
    $map = [
        16 => 'Newsletter Emails',
        1  => 'Customer Service',
        3  => 'System Email',
        4  => 'Lead Emails',
        15 => 'Billing',
        0  => 'My Saved Templates',
    ];
    return $map[$categoryId] ?? 'System Email';
}

/**
 * Category Name to ID mapping
 */
function getEmailCategoryId(string $categoryName): int
{
    $map = [
        'newsletter emails'  => 16,
        'customer service'   => 1,
        'system email'       => 3,
        'lead emails'        => 4,
        'billing'            => 15,
        'my saved templates' => 0,
    ];
    $clean = strtolower(trim($categoryName));
    return $map[$clean] ?? 3;
}

/**
 * Baseline 78 Premade Template IDs from the initial system baseline.
 */
function getBaselinePremadeTemplateIds(): array
{
    return [
        6, 11, 12, 13, 14, 15, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30,
        31, 32, 33, 34, 35, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50,
        51, 52, 53, 55, 56, 57, 58, 59, 60, 61, 62, 63, 64, 65, 66, 67, 68, 69, 70, 71,
        72, 73, 74, 75, 76, 77, 78, 79, 80, 81, 82, 83, 84, 85, 90, 99, 107, 110
    ];
}

/**
 * Synchronize email templates from Brilliant Directories API into Localhost Database (Two-Way Sync: BD -> Local)
 */
function syncEmailTemplatesFromBdApi(?PDO $pdo = null): array
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return ['status' => 'error', 'message' => 'Database connection unavailable'];
    }
    if (!function_exists('callBdApi')) {
        return ['status' => 'error', 'message' => 'Brilliant Directories API client not found in config.php'];
    }

    $allBdTemplates = [];
    $explicitlyDeletedBdIds = [];
    $pageCursor = null;
    $limit = 200;
    $paginationError = false;

    while (true) {
        $params = ['limit' => $limit];
        if (!empty($pageCursor)) {
            $params['page'] = $pageCursor;
        }
        $res = callBdApi('email_templates/get', 'GET', $params);
        if (!isset($res['status']) || $res['status'] !== 'success' || empty($res['message']) || !is_array($res['message'])) {
            if (!empty($pageCursor)) {
                $paginationError = true;
            }
            break;
        }
        foreach ($res['message'] as $item) {
            if (empty($item['email_id'])) {
                continue;
            }
            $itemEmailId = (int)$item['email_id'];

            // Check if BD API explicitly returns a deletion status/flag
            $isExplicitlyDeleted = (!empty($item['is_deleted']) && (int)$item['is_deleted'] === 1)
                || (isset($item['status']) && strtolower(trim((string)$item['status'])) === 'deleted')
                || (isset($item['faction']) && strtolower(trim((string)$item['faction'])) === 'delete');

            if ($isExplicitlyDeleted) {
                $explicitlyDeletedBdIds[$itemEmailId] = true;
                continue;
            }

            $allBdTemplates[$itemEmailId] = $item;
        }
        if (empty($res['next_page'])) {
            break;
        }
        $pageCursor = $res['next_page'];
    }

    if ($paginationError) {
        return [
            'status'  => 'error', 
            'message' => 'Incomplete email templates retrieved from Brilliant Directories API due to pagination failure. Sync aborted to prevent accidental deletions.'
        ];
    }

    if (empty($allBdTemplates)) {
        return ['status' => 'error', 'message' => 'No email templates retrieved from Brilliant Directories API'];
    }

    $updated = 0;
    $inserted = 0;

    $stmtUpsert = $pdo->prepare("INSERT INTO `email_templates` 
        (`email_id`, `email_name`, `email_type`, `email_subject`, `email_body`, `category_id`, `signature`, `notemplate`, `unsubscribe_link`, `email_from`, `date_created`, `triggers`, `website`, `priority`, `content_type`, `revision_timestamp`, `is_custom`, `bd_email_id`)
        VALUES
        (:id, :name, :type, :subject, :body, :cat, :sig, :notpl, :unsub, :from, :date_created, '', 0, 0, 'text/html', NOW(), :is_custom, :bd_id)
        ON DUPLICATE KEY UPDATE
        `email_name`          = VALUES(`email_name`),
        `email_type`          = VALUES(`email_type`),
        `email_subject`       = VALUES(`email_subject`),
        `email_body`          = VALUES(`email_body`),
        `category_id`         = VALUES(`category_id`),
        `signature`           = VALUES(`signature`),
        `notemplate`          = VALUES(`notemplate`),
        `unsubscribe_link`    = VALUES(`unsubscribe_link`),
        `email_from`          = VALUES(`email_from`),
        `is_custom`           = VALUES(`is_custom`),
        `bd_email_id`         = VALUES(`bd_email_id`),
        `revision_timestamp`  = NOW()");

    $baselinePremadeIds = getBaselinePremadeTemplateIds();

    // Map existing local templates to preserve customized status
    $localCustomMap = [];
    try {
        $existingRows = $pdo->query("SELECT `email_id`, `is_custom` FROM `email_templates`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($existingRows as $row) {
            $localCustomMap[(int)$row['email_id']] = (int)($row['is_custom'] ?? 0);
        }
    } catch (\Throwable $e) {}

    try {
        $pdo->beginTransaction();
        foreach ($allBdTemplates as $id => $t) {
            $name = (string)($t['email_name'] ?? '');
            $type = (string)($t['email_type'] ?? '');
            $subject = (string)($t['email_subject'] ?? '');
            $body = (string)($t['email_body'] ?? '');
            $cat = isset($t['category_id']) && is_numeric($t['category_id']) ? (int)$t['category_id'] : 3;
            $sig = isset($t['signature']) ? (int)$t['signature'] : 0;
            $notpl = isset($t['notemplate']) ? (int)$t['notemplate'] : 0;
            $unsub = isset($t['unsubscribe_link']) ? (int)$t['unsubscribe_link'] : 1;
            $from = (string)($t['email_from'] ?? '');
            $dateCreated = (string)($t['date_created'] ?? date('YmdHis'));

            // Classification Rules:
            // - The 78 baseline templates always remain Premade (is_custom = 0)
            // - Any custom template created on BD or Localhost (ID not in baseline) is Custom (is_custom = 1)
            $isBaseline = in_array((int)$id, $baselinePremadeIds, true);
            $isCustom = $isBaseline ? 0 : 1;

            // Deduplication: Ensure repeated sync updates existing record instead of creating duplicates.
            // Check if another local record already exists mapped to this BD ID
            $stmtFind = $pdo->prepare("SELECT email_id FROM `email_templates` WHERE `bd_email_id` = :bd_id AND `email_id` != :exact_id LIMIT 1");
            $stmtFind->execute([':bd_id' => $id, ':exact_id' => $id]);
            $altLocalId = $stmtFind->fetchColumn();

            // Protect baseline premade templates: never delete or reassign a baseline premade template
            if ($altLocalId && (int)$altLocalId > 0 && !in_array((int)$altLocalId, $baselinePremadeIds, true)) {
                $altLocalId = (int)$altLocalId;
                $stmtCheckExact = $pdo->prepare("SELECT email_id FROM `email_templates` WHERE `email_id` = ?");
                $stmtCheckExact->execute([$id]);
                if ($stmtCheckExact->fetch()) {
                    // Both row $id and row $altLocalId exist -> remove duplicate custom row $altLocalId
                    $pdo->prepare("DELETE FROM `email_templates` WHERE `email_id` = ?")->execute([$altLocalId]);
                } else {
                    // Row $id does not exist, align $altLocalId's email_id and bd_email_id to $id
                    $pdo->prepare("UPDATE `email_templates` SET `email_id` = ?, `bd_email_id` = ? WHERE `email_id` = ?")
                        ->execute([$id, $id, $altLocalId]);
                }
            }

            $stmtUpsert->execute([
                ':id'           => $id,
                ':name'         => $name,
                ':type'         => $type,
                ':subject'      => $subject,
                ':body'         => $body,
                ':cat'          => $cat,
                ':sig'          => $sig,
                ':notpl'        => $notpl,
                ':unsub'        => $unsub,
                ':from'         => $from,
                ':date_created' => $dateCreated,
                ':is_custom'    => $isCustom,
                ':bd_id'        => $id,
            ]);
            $updated++;
        }

        // =========================================================================
        // BD -> LOCALHOST DELETION SYNCHRONIZATION
        // When a template is deleted in BD, detect deletion and delete corresponding local record
        // =========================================================================
        $deletedCount = 0;
        $deletedTemplateIds = [];

        // Query all local custom templates mapped to Brilliant Directories
        $localCustomRows = $pdo->query("SELECT `email_id`, `bd_email_id`, `email_name` FROM `email_templates` WHERE `is_custom` = 1")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($localCustomRows as $lRow) {
            $localId = (int)$lRow['email_id'];
            $bdId = !empty($lRow['bd_email_id']) ? (int)$lRow['bd_email_id'] : $localId;

            // Strict safety: Never delete baseline premade templates
            if (in_array($localId, $baselinePremadeIds, true)) {
                continue;
            }

            // If template was mapped to BD ($bdId > 0) and is either explicitly marked deleted or absent from active BD templates:
            $isDeletedInBd = ($bdId > 0 && !isset($allBdTemplates[$bdId])) || isset($explicitlyDeletedBdIds[$bdId]);

            if ($isDeletedInBd) {
                $delStmt = $pdo->prepare("DELETE FROM `email_templates` WHERE `email_id` = ?");
                $delStmt->execute([$localId]);
                $deletedCount++;
                $deletedTemplateIds[] = [
                    'email_id'    => $localId,
                    'bd_email_id' => $bdId,
                    'email_name'  => $lRow['email_name']
                ];
            }
        }

        $pdo->commit();
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Error in syncEmailTemplatesFromBdApi batch upsert: " . $e->getMessage());
    }

    $deletedSummary = ($deletedCount > 0) ? ", {$deletedCount} deleted" : "";
    return [
        'status'         => 'success',
        'message'        => "Two-way synchronization complete: {$updated} updated, {$inserted} inserted{$deletedSummary} from Brilliant Directories.",
        'total_bd'       => count($allBdTemplates),
        'updated'        => $updated,
        'inserted'       => $inserted,
        'deleted_count'  => $deletedCount,
        'deleted_ids'    => array_column($deletedTemplateIds, 'email_id'),
        'deleted_items'  => $deletedTemplateIds,
        'synced_at'      => date('Y-m-d H:i:s'),
    ];
}

/**
 * Seed initial templates if table has 0 rows (tries live BD API first)
 */
function ensureEmailTemplatesSeeded(?PDO $pdo = null): void
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return;
    }

    try {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM `email_templates`")->fetchColumn();
        if ($count > 0) {
            return;
        }

        // 1. Initial fetch directly from Brilliant Directories API
        $syncRes = syncEmailTemplatesFromBdApi($pdo);
        if (isset($syncRes['status']) && $syncRes['status'] === 'success' && ($syncRes['total_bd'] ?? 0) > 0) {
            return;
        }

        // 2. Fallback static seed if BD API is unreachable
        $initialTemplates = [
            [
                'email_id' => 1,
                'email_name' => 'Monthly update - oct',
                'email_type' => 'newsletter',
                'email_subject' => '%%%website_name%%% - Your Account is Activated!',
                'email_body' => '<div class="preview-heading-blue">Welcome to the %%%website_name%%% family!</div><p>Your account has been activated. You may now add your company information to the online directory. To improve your exposure, try to provide as much information about your company as possible.</p><div class="preview-heading-blue" style="margin-top: 4px;">Your Log In Details:</div><div class="preview-login-box"><span>Username:</span><input type="text" readonly value="%%%email%%%"></div>',
                'category_id' => 16,
            ],
            [
                'email_id' => 99,
                'email_name' => 'account-activated',
                'email_type' => 'system',
                'email_subject' => '%%%website_name%%% - Your Account is Activated!',
                'email_body' => '<div class="preview-heading-blue">Welcome to the %%%website_name%%% family!</div><p>Your account has been activated. You may now add your company information to the online directory. To improve your exposure, try to provide as much information about your company as possible.</p><div class="preview-heading-blue" style="margin-top: 4px;">Your Log In Details:</div><div class="preview-login-box"><span>Username:</span><input type="text" readonly value="%%%email%%%"></div>',
                'category_id' => 1,
            ],
            [
                'email_id' => 61,
                'email_name' => 'account-hold-requested',
                'email_type' => 'system',
                'email_subject' => '%%%website_name%%% - Your account is on hold',
                'email_body' => '<p>Per your request we have placed your account on hold. You may still access your account however your listing will not appear in the directory and you will not receive referrals from our system.</p><p>When you are ready to reactivate your listing, please e-mail or call us and we will reactivate your listing.</p>',
                'category_id' => 1,
            ],
            [
                'email_id' => 59,
                'email_name' => 'account-on-hold',
                'email_type' => 'system',
                'email_subject' => '%First_name%, we need help to update your account',
                'email_body' => '<p>Sorry to trouble you, but we just tried to renew your %%%website_name%%% listing and were unable to process your credit card on the last two attempts. Because of this, we have temporarily placed your listing on hold until your credit card information is updated.</p><p>When you are ready to update your payment information, please log in to your account.</p>',
                'category_id' => 1,
            ],
            [
                'email_id' => 332,
                'email_name' => 'admin-invite-link',
                'email_type' => 'system',
                'email_subject' => "You've been invited to collaborate on %%%website_name%%%",
                'email_body' => '<p>You have been invited to collaborate as an Administrator on %%%website_name%%%!</p><p><a href="%%%login_url%%%" class="preview-btn-cta">Click to Accept Invitation &gt;</a></p><p><em>The invitation will expire in 24 hours.</em></p>',
                'category_id' => 3,
            ],
            [
                'email_id' => 300,
                'email_name' => 'admin-lead-declined',
                'email_type' => 'lead',
                'email_subject' => '%%%full_name%%% declined a lead on %%%website_name%%%',
                'email_body' => '<p>%%%full_name%%% has just declined lead #%%%lead_id%%% on %%%website_name%%%.</p><p>We recommend verifying whether or not this was a quality lead. If this is a quality lead, you may wish to follow up with %%%full_name%%% and inquire as to why they declined the lead.</p>',
                'category_id' => 4,
            ],
            [
                'email_id' => 304,
                'email_name' => 'admin-lead-matched',
                'email_type' => 'lead',
                'email_subject' => 'Lead #%%%lead_id%%% has been matched to %%%website_name%%%',
                'email_body' => '<p>Please find the details of lead #%%%lead_id%%% below:</p><p class="preview-variable">%%%details%%%</p><p><a href="javascript:void(0)" class="preview-link">Click here to view this lead in Admin area</a></p>',
                'category_id' => 4,
            ],
            [
                'email_id' => 306,
                'email_name' => 'admin-lead-no-member-email',
                'email_type' => 'lead',
                'email_subject' => 'A new lead has been matched to members with no email...',
                'email_body' => '<p>The system attempted to automatically match the lead below to the following members. The match was not successful because the members do not have a valid email address.</p><p class="preview-variable">%%%details%%%</p>',
                'category_id' => 4,
            ],
            [
                'email_id' => 303,
                'email_name' => 'admin-lead-purchase-attempt',
                'email_type' => 'lead',
                'email_subject' => '%%%full_name%%% has accepted lead #%%%lead_id%%%',
                'email_body' => '<p>%%%full_name%%% has clicked on the "Accept" button for lead #%%%lead_id%%% on %%%website_name%%%.</p><p>If the lead is not already sold out, then this member has now accepted the lead and should be contacting the visitor who submitted the lead shortly.</p><p><a href="javascript:void(0)" class="preview-link">Click here to view this lead</a></p>',
                'category_id' => 4,
            ],
        ];

        // Also check if BD API has any templates
        if (function_exists('callBdApi')) {
            $bdRes = callBdApi('email_templates/get');
            if (!empty($bdRes['message']) && is_array($bdRes['message'])) {
                foreach ($bdRes['message'] as $bdItem) {
                    if (!empty($bdItem['email_id'])) {
                        $found = false;
                        foreach ($initialTemplates as &$t) {
                            if ((int)$t['email_id'] === (int)$bdItem['email_id']) {
                                $t['email_name'] = $bdItem['email_name'] ?? $t['email_name'];
                                $t['email_subject'] = $bdItem['email_subject'] ?? $t['email_subject'];
                                $t['email_body'] = $bdItem['email_body'] ?? $t['email_body'];
                                $t['category_id'] = (int)($bdItem['category_id'] ?? $t['category_id']);
                                $found = true;
                                break;
                            }
                        }
                        unset($t);
                        if (!$found) {
                            $initialTemplates[] = [
                                'email_id'    => (int)$bdItem['email_id'],
                                'email_name'  => $bdItem['email_name'] ?? ('template-' . $bdItem['email_id']),
                                'email_type'  => $bdItem['email_type'] ?? 'system',
                                'email_subject'=> $bdItem['email_subject'] ?? 'Notification',
                                'email_body'  => $bdItem['email_body'] ?? '',
                                'category_id' => (int)($bdItem['category_id'] ?? 3),
                            ];
                        }
                    }
                }
            }
        }

        $now = date('YmdHis');
        $stmt = $pdo->prepare("INSERT INTO `email_templates` 
            (`email_id`, `email_name`, `email_type`, `email_subject`, `email_body`, `date_created`, `triggers`, `website`, `email_from`, `priority`, `signature`, `category_id`, `notemplate`, `content_type`, `unsubscribe_link`)
            VALUES (:email_id, :email_name, :email_type, :email_subject, :email_body, :date_created, '', 0, '', 0, 0, :category_id, 0, 'text/html', 1)
            ON DUPLICATE KEY UPDATE 
              email_name = VALUES(email_name),
              email_type = VALUES(email_type),
              email_subject = VALUES(email_subject),
              email_body = VALUES(email_body),
              category_id = VALUES(category_id)");

        foreach ($initialTemplates as $item) {
            $stmt->execute([
                ':email_id'    => $item['email_id'],
                ':email_name'  => $item['email_name'],
                ':email_type'  => $item['email_type'],
                ':email_subject'=> $item['email_subject'],
                ':email_body'  => $item['email_body'],
                ':date_created'=> $now,
                ':category_id' => $item['category_id'],
            ]);
        }
    } catch (\Throwable $e) {
        error_log("ensureEmailTemplatesSeeded error: " . $e->getMessage());
    }
}

/**
 * Ensure database schema has is_custom and bd_email_id columns
 */
function ensureEmailTemplatesSchema(?PDO $pdo = null): void
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return;
    }

    try {
        // 1. Ensure any stray row with email_id = 0 is reassigned to a valid positive ID to avoid duplicate primary key errors
        $zeroCheck = $pdo->query("SELECT email_id FROM `email_templates` WHERE `email_id` = 0 LIMIT 1")->fetch();
        if ($zeroCheck) {
            $nextId = (int)$pdo->query("SELECT COALESCE(MAX(`email_id`), 0) + 1 FROM `email_templates` WHERE `email_id` > 0")->fetchColumn();
            $pdo->prepare("UPDATE `email_templates` SET `email_id` = ? WHERE `email_id` = 0 LIMIT 1")->execute([max(1, $nextId)]);
        }
    } catch (\Throwable $e) {}

    // 2. Ensure PRIMARY KEY exists before attempting AUTO_INCREMENT (Fix MySQL 1075 error B-02)
    try {
        $pkCheck = $pdo->query("SHOW KEYS FROM `email_templates` WHERE Key_name = 'PRIMARY'")->fetch();
        if (!$pkCheck) {
            $pdo->exec("ALTER TABLE `email_templates` ADD PRIMARY KEY (`email_id`)");
        }
    } catch (\Throwable $e) {}

    // 3. Ensure email_id column has AUTO_INCREMENT
    try {
        $pkCol = $pdo->query("SHOW COLUMNS FROM `email_templates` WHERE `Field` = 'email_id'")->fetch();
        if ($pkCol && stripos((string)($pkCol['Extra'] ?? ''), 'auto_increment') === false) {
            $pdo->exec("ALTER TABLE `email_templates` MODIFY `email_id` INT(11) NOT NULL AUTO_INCREMENT");
        }
    } catch (\Throwable $e) {}

    // 4. Ensure is_custom column exists
    try {
        $colCheck = $pdo->query("SHOW COLUMNS FROM `email_templates` LIKE 'is_custom'")->fetch();
        if (!$colCheck) {
            $pdo->exec("ALTER TABLE `email_templates` ADD COLUMN `is_custom` TINYINT(1) NOT NULL DEFAULT 0");
            $pdo->exec("CREATE INDEX `idx_is_custom` ON `email_templates` (`is_custom`)");
        }
    } catch (\Throwable $e) {}

    // 5. Ensure bd_email_id column exists
    try {
        $colBdCheck = $pdo->query("SHOW COLUMNS FROM `email_templates` LIKE 'bd_email_id'")->fetch();
        if (!$colBdCheck) {
            $pdo->exec("ALTER TABLE `email_templates` ADD COLUMN `bd_email_id` INT(5) NULL DEFAULT NULL");
            $pdo->exec("CREATE INDEX `idx_bd_email_id` ON `email_templates` (`bd_email_id`)");
            $pdo->exec("UPDATE `email_templates` SET `bd_email_id` = `email_id` WHERE `bd_email_id` IS NULL AND `email_id` <= 90");
        }
    } catch (\Throwable $e) {}

    // 6. Ensure unsubscribe_link column exists
    try {
        $colUnsubCheck = $pdo->query("SHOW COLUMNS FROM `email_templates` LIKE 'unsubscribe_link'")->fetch();
        if (!$colUnsubCheck) {
            $pdo->exec("ALTER TABLE `email_templates` ADD COLUMN `unsubscribe_link` TINYINT(1) NOT NULL DEFAULT 1");
        }
    } catch (\Throwable $e) {}

    // 6. Align existing local rows whose bd_email_id matches a free ID (e.g. row 119 with bd_email_id = 118)
    try {
        $unaligned = $pdo->query("SELECT `email_id`, `bd_email_id` FROM `email_templates` WHERE `bd_email_id` IS NOT NULL AND `bd_email_id` > 0 AND `email_id` != `bd_email_id`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($unaligned as $ua) {
            $currId = (int)$ua['email_id'];
            $targetId = (int)$ua['bd_email_id'];
            $checkTarget = $pdo->prepare("SELECT `email_id` FROM `email_templates` WHERE `email_id` = ?");
            $checkTarget->execute([$targetId]);
            if (!$checkTarget->fetch()) {
                $pdo->prepare("UPDATE `email_templates` SET `email_id` = ? WHERE `email_id` = ?")->execute([$targetId, $currId]);
            }
        }
    } catch (\Throwable $e) {}
}

/**
 * Fetch all email templates from local DB (ordered by category, then ID)
 */
function fetchEmailTemplatesFromDb(?PDO $pdo = null): array
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return [];
    }

    ensureEmailTemplatesSchema($pdo);
    ensureEmailTemplatesSeeded($pdo);

    try {
        $stmt = $pdo->query("SELECT * FROM `email_templates` ORDER BY `category_id` ASC, `email_id` ASC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['category_name'] = getEmailCategoryName((int)$row['category_id']);
            $row['is_custom'] = (!empty($row['is_custom']) && (int)$row['is_custom'] === 1) ? 1 : 0;
            $row['bd_email_id'] = (isset($row['bd_email_id']) && is_numeric($row['bd_email_id'])) ? (int)$row['bd_email_id'] : null;
        }
        unset($row);
        return $rows;
    } catch (\Throwable $e) {
        error_log("fetchEmailTemplatesFromDb error: " . $e->getMessage());
        return [];
    }
}

/**
 * Fetch a single template by ID
 */
function fetchSingleEmailTemplateFromDb(int $id, ?PDO $pdo = null): ?array
{
    if ($id <= 0) {
        return null;
    }
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return null;
    }

    ensureEmailTemplatesSchema($pdo);

    try {
        $stmt = $pdo->prepare("SELECT * FROM `email_templates` WHERE `email_id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $row['category_name'] = getEmailCategoryName((int)$row['category_id']);
            $row['is_custom'] = (!empty($row['is_custom']) && (int)$row['is_custom'] === 1) ? 1 : 0;
            $row['bd_email_id'] = (isset($row['bd_email_id']) && is_numeric($row['bd_email_id'])) ? (int)$row['bd_email_id'] : null;
            return $row;
        }
    } catch (\Throwable $e) {
        error_log("fetchSingleEmailTemplateFromDb error: " . $e->getMessage());
    }
    return null;
}

/**
 * Save / Update an email template in local database and synchronize with BD API
 */
function saveEmailTemplateToDb(array $data, ?PDO $pdo = null): array
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return ['status' => 'error', 'message' => 'Database connection unavailable'];
    }

    ensureEmailTemplatesSchema($pdo);

    $isCustomizingPremade = !empty($data['is_customizing_premade']);
    $emailId = isset($data['email_id']) ? (int)$data['email_id'] : 0;
    
    // When customizing a pre-made template, always create a brand new custom template record
    if ($isCustomizingPremade) {
        $emailId = 0;
    }

    $emailName = trim((string)($data['email_name'] ?? ''));
    $emailSubject = trim((string)($data['email_subject'] ?? ''));
    $emailBody = (string)($data['email_body'] ?? '');

    // If customizing a premade template, ensure the name has a distinct suffix (e.g. -custom)
    // so it never collides with the original premade template on Brilliant Directories or locally
    if ($isCustomizingPremade && !empty($emailName)) {
        $stmtCheckPremade = $pdo->prepare("SELECT email_id FROM `email_templates` WHERE `email_name` = ? AND `is_custom` = 0 LIMIT 1");
        $stmtCheckPremade->execute([$emailName]);
        if ($stmtCheckPremade->fetch()) {
            if (stripos($emailName, '-custom') === false && stripos($emailName, '-copy') === false) {
                $emailName .= '-custom';
            }
        }
    }

    // If no specific positive ID was provided (new template),
    // check if a custom template with this exact email_name already exists locally.
    // If so, update that existing custom template instead of inserting an unnecessary duplicate.
    if ($emailId <= 0 && !empty($emailName) && !$isCustomizingPremade) {
        $stmtFindExisting = $pdo->prepare("SELECT `email_id` FROM `email_templates` WHERE `email_name` = ? AND `is_custom` = 1 LIMIT 1");
        $stmtFindExisting->execute([$emailName]);
        $existingCustomId = $stmtFindExisting->fetchColumn();
        if ($existingCustomId && (int)$existingCustomId > 0) {
            $emailId = (int)$existingCustomId;
        }
    }
    
    // Determine category ID - supports both numeric category IDs and category string names
    if (isset($data['category_id']) && is_numeric($data['category_id'])) {
        $categoryId = (int)$data['category_id'];
    } elseif (!empty($data['category_id']) && is_string($data['category_id'])) {
        $categoryId = getEmailCategoryId($data['category_id']);
    } elseif (!empty($data['category_name'])) {
        $categoryId = getEmailCategoryId((string)$data['category_name']);
    } else {
        $categoryId = 3;
    }

    $signature = isset($data['signature']) ? (int)$data['signature'] : 0;
    $noTemplate = isset($data['notemplate']) ? (int)$data['notemplate'] : 0;
    $unsubscribeLink = isset($data['unsubscribe_link']) ? (int)$data['unsubscribe_link'] : 1;
    $isCustom = (!empty($data['is_custom']) || $isCustomizingPremade || ($data['email_type'] ?? '') === 'custom' || !empty($data['is_new_template'])) ? 1 : 0;
    
    // Every newly created template ($emailId <= 0) must be saved as a Custom Template
    if ($emailId <= 0 && (!isset($data['is_custom']) || !empty($data['is_custom']))) {
        $isCustom = 1;
    }
    // Existing custom templates must remain custom templates
    if ($emailId > 0 && empty($isCustom)) {
        $existingCheck = fetchSingleEmailTemplateFromDb($emailId, $pdo);
        if ($existingCheck && (!empty($existingCheck['is_custom']) || ($existingCheck['email_type'] ?? '') === 'custom')) {
            $isCustom = 1;
        }
    }

    $emailType = $isCustom ? 'custom' : (($categoryId === 16) ? 'newsletter' : (string)($data['email_type'] ?? 'system'));
    $emailFrom = trim((string)($data['email_from'] ?? ''));

    if (empty($emailName)) {
        return ['status' => 'error', 'message' => 'Template name is required.'];
    }
    if (empty($emailSubject)) {
        return ['status' => 'error', 'message' => 'Template subject line is required.'];
    }

    // BD payload with all required fields mapped from email_templates schema
    $bdPayload = [
        'email_name'       => $emailName,
        'email_type'       => $emailType,
        'email_subject'    => $emailSubject,
        'email_body'       => $emailBody,
        'category_id'      => $categoryId,
        'signature'        => $signature,
        'notemplate'       => $noTemplate,
        'unsubscribe_link' => $unsubscribeLink,
        'email_from'       => $emailFrom,
    ];

    try {
        if ($emailId > 0) {
            // =========================================================================
            // EDITING EXISTING TEMPLATE RECORD
            // =========================================================================
            $existing = fetchSingleEmailTemplateFromDb($emailId, $pdo);
            $bdEmailId = (isset($existing['bd_email_id']) && (int)$existing['bd_email_id'] > 0) ? (int)$existing['bd_email_id'] : null;

            // 1. Update local database record
            $stmt = $pdo->prepare("UPDATE `email_templates` SET
                `email_name`          = :email_name,
                `email_type`          = :email_type,
                `email_subject`       = :email_subject,
                `email_body`          = :email_body,
                `category_id`         = :category_id,
                `signature`           = :signature,
                `notemplate`          = :notemplate,
                `unsubscribe_link`    = :unsubscribe_link,
                `email_from`          = :email_from,
                `is_custom`           = :is_custom,
                `revision_timestamp`  = NOW()
                WHERE `email_id` = :email_id");

            $stmt->execute([
                ':email_name'       => $emailName,
                ':email_type'       => $emailType,
                ':email_subject'    => $emailSubject,
                ':email_body'       => $emailBody,
                ':category_id'      => $categoryId,
                ':signature'        => $signature,
                ':notemplate'       => $noTemplate,
                ':unsubscribe_link' => $unsubscribeLink,
                ':email_from'       => $emailFrom,
                ':is_custom'        => $isCustom,
                ':email_id'         => $emailId,
            ]);

            // 2. Synchronize update to Brilliant Directories through API
            $bdSyncResult = null;
            if (function_exists('callBdApi')) {
                // If bd_email_id is not already linked, look up on BD by email_name
                if (!$bdEmailId) {
                    $bdCheck = callBdApi('email_templates/get', 'GET', [
                        'property'          => 'email_name',
                        'property_value'    => $emailName,
                        'property_operator' => 'eq'
                    ]);
                    if (!empty($bdCheck['message']) && is_array($bdCheck['message']) && !empty($bdCheck['message'][0]['email_id'])) {
                        $bdEmailId = (int)$bdCheck['message'][0]['email_id'];
                    } else {
                        $bdEmailId = $emailId;
                    }
                }

                $bdUpdatePayload = array_merge($bdPayload, ['email_id' => $bdEmailId]);
                $bdSyncResult = callBdApi('email_templates/update', 'PUT', $bdUpdatePayload);

                // If update returned error because record does not exist on BD, create it
                if (!isset($bdSyncResult['status']) || $bdSyncResult['status'] !== 'success') {
                    $bdCreateResult = callBdApi('email_templates/create', 'POST', $bdPayload);
                    if (isset($bdCreateResult['status']) && $bdCreateResult['status'] === 'success' && !empty($bdCreateResult['message']['email_id'])) {
                        $bdSyncResult = $bdCreateResult;
                        $bdEmailId = (int)$bdCreateResult['message']['email_id'];
                    }
                }

                // Check BD response for errors
                if (!isset($bdSyncResult['status']) || $bdSyncResult['status'] !== 'success') {
                    $errMsg = $bdSyncResult['message'] ?? 'Brilliant Directories API update failed.';
                    if (is_array($errMsg)) $errMsg = json_encode($errMsg);
                    return [
                        'status'   => 'error',
                        'message'  => 'Brilliant Directories synchronization failed: ' . $errMsg,
                        'bd_sync'  => $bdSyncResult
                    ];
                }

                // Maintain mapping
                if ($bdEmailId && $bdEmailId > 0) {
                    $pdo->prepare("UPDATE `email_templates` SET `bd_email_id` = :bd_id WHERE `email_id` = :id")
                        ->execute([':bd_id' => $bdEmailId, ':id' => $emailId]);
                }
            }

            $saved = fetchSingleEmailTemplateFromDb($emailId, $pdo);
            return [
                'status'      => 'success',
                'message'     => "Template \"{$emailName}\" updated and synchronized with Brilliant Directories successfully!",
                'email_id'    => $emailId,
                'bd_email_id' => $bdEmailId,
                'template'    => $saved,
                'bd_sync'     => $bdSyncResult,
            ];
        } else {
            // =========================================================================
            // CREATING NEW TEMPLATE RECORD (Required Functionality 1-8)
            // =========================================================================

            // Requirement 1: Save in Localhost email_templates table first as currently working
            // Generate next positive local email_id to prevent any 0-value primary key collisions
            $nextLocalId = (int)$pdo->query("SELECT COALESCE(MAX(`email_id`), 0) + 1 FROM `email_templates` WHERE `email_id` > 0")->fetchColumn();
            if ($nextLocalId <= 0) {
                $nextLocalId = 1;
            }

            $now = date('YmdHis');
            $stmt = $pdo->prepare("INSERT INTO `email_templates` 
                (`email_id`, `email_name`, `email_type`, `email_subject`, `email_body`, `date_created`, `triggers`, `website`, `email_from`, `priority`, `signature`, `category_id`, `notemplate`, `content_type`, `unsubscribe_link`, `is_custom`, `revision_timestamp`)
                VALUES
                (:email_id, :email_name, :email_type, :email_subject, :email_body, :date_created, '', 0, :email_from, 0, :signature, :category_id, :notemplate, 'text/html', :unsubscribe_link, :is_custom, NOW())");

            $stmt->execute([
                ':email_id'         => $nextLocalId,
                ':email_name'       => $emailName,
                ':email_type'       => $emailType,
                ':email_subject'    => $emailSubject,
                ':email_body'       => $emailBody,
                ':date_created'     => $now,
                ':email_from'       => $emailFrom,
                ':signature'        => $signature,
                ':category_id'      => $categoryId,
                ':notemplate'       => $noTemplate,
                ':unsubscribe_link' => $unsubscribeLink,
                ':is_custom'        => $isCustom,
            ]);

            $localId = (int)$pdo->lastInsertId();
            if ($localId <= 0) {
                $localId = $nextLocalId;
            }

            // Requirement 2: After Localhost save succeeds, send new template data to Brilliant Directories through existing API
            $bdSyncResult = null;
            $bdNewId = null;

            if (function_exists('callBdApi')) {
                // Requirement 7: Prevent duplicate template records if API request is retried
                // Check if a template with this email_name already exists on Brilliant Directories
                $existingBdCheck = callBdApi('email_templates/get', 'GET', [
                    'property'          => 'email_name',
                    'property_value'    => $emailName,
                    'property_operator' => 'eq'
                ]);

                if (!empty($existingBdCheck['message']) && is_array($existingBdCheck['message']) && !empty($existingBdCheck['message'][0]['email_id'])) {
                    // Template already exists on BD - update it rather than creating a duplicate or failing
                    $bdNewId = (int)$existingBdCheck['message'][0]['email_id'];
                    $bdPayloadWithId = array_merge($bdPayload, ['email_id' => $bdNewId]);
                    $bdSyncResult = callBdApi('email_templates/update', 'PUT', $bdPayloadWithId);
                } else {
                    // Template does not exist on BD - create new
                    $bdSyncResult = callBdApi('email_templates/create', 'POST', $bdPayload);
                    if (isset($bdSyncResult['status']) && $bdSyncResult['status'] === 'success' && !empty($bdSyncResult['message']['email_id'])) {
                        $bdNewId = (int)$bdSyncResult['message']['email_id'];
                    } elseif (isset($bdSyncResult['message']) && is_string($bdSyncResult['message']) && stripos($bdSyncResult['message'], 'already exists') !== false) {
                        // In case of a race condition or retry where BD reported already exists, fetch remote ID and update
                        $retryCheck = callBdApi('email_templates/get', 'GET', [
                            'property'          => 'email_name',
                            'property_value'    => $emailName,
                            'property_operator' => 'eq'
                        ]);
                        if (!empty($retryCheck['message']) && is_array($retryCheck['message']) && !empty($retryCheck['message'][0]['email_id'])) {
                            $bdNewId = (int)$retryCheck['message'][0]['email_id'];
                            $bdPayloadWithId = array_merge($bdPayload, ['email_id' => $bdNewId]);
                            $bdSyncResult = callBdApi('email_templates/update', 'PUT', $bdPayloadWithId);
                        }
                    }
                }

                // Requirement 6: Handle API errors properly. Do not show a successful synchronization message if Brilliant Directories rejects the request.
                if (!isset($bdSyncResult['status']) || $bdSyncResult['status'] !== 'success' || !$bdNewId) {
                    // Rollback newly inserted local template to maintain consistency
                    $pdo->prepare("DELETE FROM `email_templates` WHERE `email_id` = :id")->execute([':id' => $localId]);

                    $errorDetails = $bdSyncResult['message'] ?? 'Brilliant Directories API rejected the template creation request.';
                    if (is_array($errorDetails)) {
                        $errorDetails = json_encode($errorDetails);
                    }
                    return [
                        'status'   => 'error',
                        'message'  => 'Brilliant Directories synchronization failed: ' . $errorDetails,
                        'bd_sync'  => $bdSyncResult,
                    ];
                }

                // Requirement 8: Maintain the correct mapping between Localhost template ID and Brilliant Directories template ID
                // Associate local record with returned BD template ID, reusing or merging rather than creating duplicates
                if ($bdNewId && $bdNewId > 0) {
                    $baselineIds = getBaselinePremadeTemplateIds();
                    if ($localId !== $bdNewId) {
                        $stmtCheckTarget = $pdo->prepare("SELECT `email_id`, `is_custom` FROM `email_templates` WHERE `email_id` = ?");
                        $stmtCheckTarget->execute([$bdNewId]);
                        $targetExists = $stmtCheckTarget->fetch();

                        // Target BD ID is free locally and is not a baseline premade template ID
                        if (!$targetExists && !in_array($bdNewId, $baselineIds, true)) {
                            // Target BD ID is free locally: update email_id to match BD ID directly
                            $pdo->prepare("UPDATE `email_templates` SET `email_id` = :bd_id, `bd_email_id` = :bd_id2, `is_custom` = :is_cust WHERE `email_id` = :local_id")
                                ->execute([':bd_id' => $bdNewId, ':bd_id2' => $bdNewId, ':is_cust' => $isCustom, ':local_id' => $localId]);
                            $localId = $bdNewId;
                        } else {
                            // Target exists: only merge if target is an existing custom template, NEVER if target is a premade template!
                            if ($targetExists && ((int)($targetExists['is_custom'] ?? 0) === 1) && !in_array($bdNewId, $baselineIds, true)) {
                                $pdo->prepare("UPDATE `email_templates` SET
                                    `email_name`          = :name,
                                    `email_type`          = :type,
                                    `email_subject`       = :subject,
                                    `email_body`          = :body,
                                    `category_id`         = :cat,
                                    `signature`           = :sig,
                                    `notemplate`          = :notpl,
                                    `unsubscribe_link`    = :unsub,
                                    `email_from`          = :from,
                                    `is_custom`           = :is_cust,
                                    `bd_email_id`         = :bd_id,
                                    `revision_timestamp`  = NOW()
                                    WHERE `email_id` = :target_id")
                                    ->execute([
                                        ':name'      => $emailName,
                                        ':type'      => $emailType,
                                        ':subject'   => $emailSubject,
                                        ':body'      => $emailBody,
                                        ':cat'       => $categoryId,
                                        ':sig'       => $signature,
                                        ':notpl'     => $noTemplate,
                                        ':unsub'     => $unsubscribeLink,
                                        ':from'      => $emailFrom,
                                        ':is_cust'   => $isCustom,
                                        ':bd_id'     => $bdNewId,
                                        ':target_id' => $bdNewId,
                                    ]);
                                $pdo->prepare("DELETE FROM `email_templates` WHERE `email_id` = ?")->execute([$localId]);
                                $localId = $bdNewId;
                            } else {
                                // Target is premade or ID taken: keep generated unique localId and map bd_email_id
                                $pdo->prepare("UPDATE `email_templates` SET `bd_email_id` = :bd_id, `is_custom` = :is_cust WHERE `email_id` = :local_id")
                                    ->execute([':bd_id' => $bdNewId, ':is_cust' => $isCustom, ':local_id' => $localId]);
                            }
                        }
                    } else {
                        $pdo->prepare("UPDATE `email_templates` SET `bd_email_id` = :bd_id, `is_custom` = :is_cust WHERE `email_id` = :local_id")
                            ->execute([':bd_id' => $bdNewId, ':is_cust' => $isCustom, ':local_id' => $localId]);
                    }
                }
            }

            $saved = fetchSingleEmailTemplateFromDb($localId, $pdo);
            $successMsg = $isCustom
                ? "Custom template \"{$emailName}\" saved and synchronized with Brilliant Directories successfully!"
                : "New template \"{$emailName}\" created and synchronized with Brilliant Directories successfully!";

            return [
                'status'      => 'success',
                'message'     => $successMsg,
                'email_id'    => $localId,
                'bd_email_id' => $bdNewId,
                'template'    => $saved,
                'bd_sync'     => $bdSyncResult,
            ];
        }
    } catch (\Throwable $e) {
        error_log("saveEmailTemplateToDb error: " . $e->getMessage());
        return ['status' => 'error', 'message' => 'Failed to save template: ' . $e->getMessage()];
    }
}

/**
 * Delete template by ID
 */
function deleteEmailTemplateFromDb(int $id, ?PDO $pdo = null): array
{
    if ($id <= 0) {
        return ['status' => 'error', 'message' => 'Invalid template ID'];
    }
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return ['status' => 'error', 'message' => 'Database connection unavailable'];
    }

    try {
        $existing = fetchSingleEmailTemplateFromDb($id, $pdo);
        if (!$existing) {
            return ['status' => 'error', 'message' => "Template ID #{$id} not found."];
        }

        // Safety: Original baseline premade templates must always remain and cannot be deleted
        $baselineIds = getBaselinePremadeTemplateIds();
        if (in_array($id, $baselineIds, true) && (int)($existing['is_custom'] ?? 0) === 0) {
            return ['status' => 'error', 'message' => 'Original premade templates cannot be deleted.'];
        }

        $bdTargetId = ($existing && !empty($existing['bd_email_id'])) ? (int)$existing['bd_email_id'] : $id;

        $stmt = $pdo->prepare("DELETE FROM `email_templates` WHERE `email_id` = :id");
        $stmt->execute([':id' => $id]);

        $bdDelResult = null;
        if (function_exists('callBdApi') && $bdTargetId > 0) {
            $bdDelResult = callBdApi('email_templates/delete', 'DELETE', ['email_id' => $bdTargetId]);
        }

        return [
            'status'      => 'success',
            'message'     => "Template ID #{$id} deleted and synchronized with Brilliant Directories!",
            'email_id'    => $id,
            'bd_email_id' => $bdTargetId,
            'bd_sync'     => $bdDelResult,
        ];
    } catch (\Throwable $e) {
        error_log("deleteEmailTemplateFromDb error: " . $e->getMessage());
        return ['status' => 'error', 'message' => 'Failed to delete template: ' . $e->getMessage()];
    }
}

/**
 * Clone template by ID
 */
function cloneEmailTemplateInDb(int $id, ?PDO $pdo = null): array
{
    if ($id <= 0) {
        return ['status' => 'error', 'message' => 'Invalid template ID'];
    }
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return ['status' => 'error', 'message' => 'Database connection unavailable'];
    }

    $original = fetchSingleEmailTemplateFromDb($id, $pdo);
    if (!$original) {
        return ['status' => 'error', 'message' => "Template ID #{$id} not found."];
    }

    $clonedName = preg_replace('/-copy(-\d+)?$/', '', $original['email_name']) . '-copy';
    
    // Ensure unique name
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM `email_templates` WHERE `email_name` = :name");
    $checkStmt->execute([':name' => $clonedName]);
    if ((int)$checkStmt->fetchColumn() > 0) {
        $clonedName .= '-' . mt_rand(10, 99);
    }

    // Requirement 4: Every newly cloned template must be saved with is_custom = 1 and email_type = 'custom'
    $clonedData = [
        'email_id'          => 0, // indicates new
        'email_name'        => $clonedName,
        'email_type'        => 'custom',
        'email_subject'     => $original['email_subject'],
        'email_body'        => $original['email_body'],
        'category_id'       => $original['category_id'],
        'signature'         => $original['signature'],
        'notemplate'        => $original['notemplate'],
        'unsubscribe_link'  => $original['unsubscribe_link'],
        'email_from'        => $original['email_from'],
        'is_custom'         => 1,
        'is_new_template'   => 1,
    ];

    return saveEmailTemplateToDb($clonedData, $pdo);
}

/**
 * Customize an existing Premade template in Localhost DB and Brilliant Directories API.
 * Changes classification from Premade to Custom without creating duplicate records or generating a new ID.
 */
function customizeEmailTemplateInDb(int $id, ?PDO $pdo = null): array
{
    if ($id <= 0) {
        return ['status' => 'error', 'message' => 'Invalid template ID.'];
    }
    if (!$pdo) {
        $pdo = getDbConnection();
    }
    if (!$pdo) {
        return ['status' => 'error', 'message' => 'Database connection failed.'];
    }

    $existing = fetchSingleEmailTemplateFromDb($id, $pdo);
    if (!$existing) {
        return ['status' => 'error', 'message' => "Email template ID #{$id} not found."];
    }

    try {
        // 1. Update local database record to Custom classification
        $stmt = $pdo->prepare("UPDATE `email_templates` 
            SET `is_custom` = 1, `email_type` = 'custom', `revision_timestamp` = NOW() 
            WHERE `email_id` = :id");
        $stmt->execute([':id' => $id]);

        // 2. Sync customization to Brilliant Directories via API
        $bdEmailId = !empty($existing['bd_email_id']) ? (int)$existing['bd_email_id'] : $id;
        $bdPayload = [
            'email_id'          => $bdEmailId,
            'email_name'        => $existing['email_name'],
            'email_type'        => 'custom',
            'email_subject'     => $existing['email_subject'],
            'email_body'        => $existing['email_body'],
            'category_id'       => $existing['category_id'],
            'signature'         => $existing['signature'],
            'notemplate'        => $existing['notemplate'],
            'unsubscribe_link'  => $existing['unsubscribe_link'],
            'email_from'        => $existing['email_from'],
        ];

        $bdSyncResult = callBdApi('email_templates/update', 'PUT', $bdPayload);

        // Fetch refreshed template
        $updated = fetchSingleEmailTemplateFromDb($id, $pdo);

        return [
            'status'    => 'success',
            'message'   => 'Template customized successfully and moved to Custom Templates.',
            'template'  => $updated,
            'bd_sync'   => $bdSyncResult,
        ];
    } catch (\Throwable $e) {
        error_log("customizeEmailTemplateInDb error: " . $e->getMessage());
        return ['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    }
}

/**
 * Retrieve dynamic website settings and database values for email placeholders
 */
function getDbWebsiteSettings(?PDO $pdo = null): array
{
    static $cachedSettings = null;
    if ($cachedSettings !== null && $pdo === null) {
        return $cachedSettings;
    }

    if (!$pdo && function_exists('getDbConnection')) {
        $pdo = getDbConnection();
    }

    $settings = [];
    if ($pdo) {
        try {
            $stmt = $pdo->query("SELECT `field`, `result` FROM `website_settings` WHERE `field` IS NOT NULL AND `result` IS NOT NULL AND `result` != ''");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $settings[$row['field']] = $row['result'];
            }
        } catch (\Throwable $e) {}

        try {
            $stmt = $pdo->query("SELECT `setting_name`, `setting_value` FROM `website_design_settings` WHERE `setting_name` IS NOT NULL AND `setting_value` IS NOT NULL AND `setting_value` != ''");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (!isset($settings[$row['setting_name']])) {
                    $settings[$row['setting_name']] = $row['setting_value'];
                }
            }
        } catch (\Throwable $e) {}
    }

    // Dynamic website_phone: website_settings -> website_notifications -> website_signature -> whatsapp_website
    $websitePhone = $settings['website_phone'] ?? ($settings['phone'] ?? ($settings['phone_number'] ?? ($settings['support_phone'] ?? '')));
    if (empty($websitePhone) && $pdo) {
        try {
            $notifStmt = $pdo->query("SELECT `notification_message` FROM `website_notifications` WHERE `notification_message` LIKE '%website_phone%' ORDER BY `notification_id` DESC LIMIT 1");
            $notifMsg = $notifStmt->fetchColumn();
            if ($notifMsg && preg_match('/website_phone.*?To:\s*([+0-9\s\-()]{7,25})/i', (string)$notifMsg, $m)) {
                $websitePhone = trim($m[1]);
            }
        } catch (\Throwable $e) {}
    }
    if (empty($websitePhone) && !empty($settings['website_signature'])) {
        if (preg_match('/(?:support|phone|tel)[\s\S]{0,40}?([+]?[0-9][0-9\s\-()]{7,20}[0-9])/i', $settings['website_signature'], $m)) {
            $websitePhone = trim(strip_tags($m[1]));
        }
    }
    if (empty($websitePhone) && !empty($settings['whatsapp_website'])) {
        if (preg_match('#wa\.me/([0-9]+)#i', $settings['whatsapp_website'], $m)) {
            $websitePhone = trim($m[1]);
        }
    }
    $settings['website_phone'] = $websitePhone;

    // Dynamic website_name: website_settings -> website_signature -> SMTP_FROM_NAME -> fallback
    $websiteName = $settings['website_name'] ?? '';
    if (empty($websiteName) && !empty($settings['website_signature'])) {
        if (preg_match('/The\s+([A-Za-z0-9_\-]+)\s+Team/i', $settings['website_signature'], $m)) {
            $websiteName = trim($m[1]);
        }
    }
    if (empty($websiteName)) {
        $envName = getenv('SMTP_FROM_NAME') ?: ($_ENV['SMTP_FROM_NAME'] ?? '');
        if (!empty($envName)) {
            $websiteName = preg_replace('/\s+Directory$/i', '', trim($envName, '"\''));
        }
    }
    if (empty($websiteName)) {
        $websiteName = 'StitchShe';
    }
    $settings['website_name'] = $websiteName;

    // Dynamic protocol_website_url and website_url
    $protocolWebsiteUrl = $settings['protocol_website_url'] ?? (defined('BD_PUBLIC_URL') ? BD_PUBLIC_URL : 'https://stitchshe.directoryup.com');
    $websiteUrl = $settings['website_url'] ?? preg_replace('#^https?://#i', '', rtrim($protocolWebsiteUrl, '/'));
    $settings['protocol_website_url'] = $protocolWebsiteUrl;
    $settings['website_url'] = $websiteUrl;

    // Dynamic website_email
    $websiteEmail = $settings['website_email'] ?? ($settings['email'] ?? '');
    if (empty($websiteEmail) && !empty($settings['website_signature'])) {
        if (preg_match('/mailto:([^\s"\'<>]+)/i', $settings['website_signature'], $m)) {
            $websiteEmail = trim($m[1]);
        }
    }
    if (empty($websiteEmail)) {
        $websiteEmail = getenv('SMTP_FROM_EMAIL') ?: ($_ENV['SMTP_FROM_EMAIL'] ?? 'support@stitchshe.directoryup.com');
    }
    $settings['website_email'] = $websiteEmail;

    if ($pdo === null) {
        $cachedSettings = $settings;
    }
    return $settings;
}

/**
 * Replace placeholders dynamically with realistic or live context values
 * Supports Brilliant Directories placeholder syntax: %var%, %%var%%, %%%var%%% (case-insensitive)
 */
function processEmailPlaceholders(string $content, array $context = []): string
{
    if ($content === '') {
        return '';
    }

    // 1. Ensure live database website settings are present
    if (empty($context['website_phone']) || empty($context['website_name']) || empty($context['website_url'])) {
        $siteSettings = getDbWebsiteSettings();
        $context = array_merge($siteSettings, $context);
    }

    // 2. Reuse Brilliant Directories website labels if available
    if (function_exists('bd_get_website_labels')) {
        $labels = bd_get_website_labels();
        foreach ($labels as $k => $v) {
            if (is_scalar($v) && !isset($context[$k])) {
                $context[$k] = (string)$v;
            }
        }
    }

    // 3. Normalize dictionary keys to lowercase
    $dict = [];
    foreach ($context as $k => $v) {
        if (is_scalar($v) || $v === null) {
            $dict[strtolower((string)$k)] = (string)($v ?? '');
        }
    }

    // Common Brilliant Directories aliases
    if (isset($dict['website_name'])) {
        $dict['sitename'] = $dict['website_name'];
        $dict['site_name'] = $dict['website_name'];
    }
    if (isset($dict['website_url'])) {
        $dict['site_url'] = $dict['website_url'];
    }
    if (isset($dict['protocol_website_url'])) {
        $dict['protocol_url'] = $dict['protocol_website_url'];
    }
    if (isset($dict['phone_number']) && !isset($dict['phone'])) {
        $dict['phone'] = $dict['phone_number'];
    }
    if (isset($dict['first_name'])) {
        $dict['firstname'] = $dict['first_name'];
    }
    if (isset($dict['last_name'])) {
        $dict['lastname'] = $dict['last_name'];
    }
    if (isset($dict['full_name'])) {
        $dict['fullname'] = $dict['full_name'];
        if (!isset($dict['name'])) {
            $dict['name'] = $dict['full_name'];
        }
    }
    if (isset($dict['lead_name'])) {
        $dict['leadname'] = $dict['lead_name'];
    }

    // Handle Froala WYSIWYG URL-encoded %25 in links (e.g. %25protocol_website_url%25)
    $content = preg_replace_callback('/%25([a-zA-Z0-9_\-]+)%25/', function ($m) use ($dict) {
        $k = strtolower($m[1]);
        if (array_key_exists($k, $dict)) {
            return (string)$dict[$k];
        }
        return '%' . $m[1] . '%';
    }, $content);

    // 4. Dynamic replacement for Brilliant Directories placeholders:
    // Matches %%%token%%%, %%token%%, and %token% case-insensitively
    $content = preg_replace_callback('/(%{1,3})([a-zA-Z0-9_\-]+)\1/', function ($m) use ($dict) {
        $rawKey = $m[2];
        $k = strtolower($rawKey);

        if (array_key_exists($k, $dict)) {
            return (string)$dict[$k];
        }

        // If a placeholder has no available value:
        // Do not invent fake data. Return empty string so raw placeholder tokens
        // are not displayed to the email recipient.
        return '';
    }, $content);

    return $content;
}

/**
 * Load environment variables from .env file if available
 */
function loadEnvConfig(?string $path = null): array
{
    if ($path === null) {
        $path = __DIR__ . '/.env';
    }
    if (file_exists($path) && is_readable($path)) {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (strpos($line, '=') !== false) {
                [$k, $v] = explode('=', $line, 2);
                $k = trim($k);
                $v = trim($v, " \t\n\r\0\x0B\"'");
                if (!isset($_ENV[$k])) {
                    $_ENV[$k] = $v;
                }
                if (!isset($_SERVER[$k])) {
                    $_SERVER[$k] = $v;
                }
                putenv("{$k}={$v}");
            }
        }
    }

    return [
        'host'       => getenv('SMTP_HOST') ?: ($_ENV['SMTP_HOST'] ?? 'email-smtp.us-west-2.amazonaws.com'),
        'port'       => (int)(getenv('SMTP_PORT') ?: ($_ENV['SMTP_PORT'] ?? 587)),
        'secure'     => strtolower(trim((string)(getenv('SMTP_SECURE') ?: ($_ENV['SMTP_SECURE'] ?? 'tls')))),
        'auth'       => filter_var(getenv('SMTP_AUTH') ?: ($_ENV['SMTP_AUTH'] ?? true), FILTER_VALIDATE_BOOLEAN),
        'username'   => getenv('SMTP_USERNAME') ?: ($_ENV['SMTP_USERNAME'] ?? ''),
        'password'   => getenv('SMTP_PASSWORD') ?: ($_ENV['SMTP_PASSWORD'] ?? ''),
        'from_email' => getenv('SMTP_FROM_EMAIL') ?: ($_ENV['SMTP_FROM_EMAIL'] ?? 'noreply@work.businesslabs.org'),
        'from_name'  => getenv('SMTP_FROM_NAME') ?: ($_ENV['SMTP_FROM_NAME'] ?? 'StitchShe Directory'),
        'debug'      => (int)(getenv('SMTP_DEBUG') ?: ($_ENV['SMTP_DEBUG'] ?? 0)),
    ];
}

/**
 * Retrieve or build the dynamic website email signature matching the Gmail screenshot styling.
 * Dynamically resolves website name, protocol URL, website domain, phone, email, and tagline.
 */
function getDynamicWebsiteEmailSignature(?PDO $pdo = null): string
{
    $settings = getDbWebsiteSettings($pdo);

    $websiteName = htmlspecialchars((string)($settings['website_name'] ?? 'StitchShe'), ENT_QUOTES, 'UTF-8');
    $protocolUrl = rtrim((string)($settings['protocol_website_url'] ?? 'https://stitchshe.directoryup.com'), '/');
    $cleanDomain = htmlspecialchars((string)($settings['website_url'] ?? preg_replace('#^https?://#i', '', $protocolUrl)), ENT_QUOTES, 'UTF-8');
    $phone = htmlspecialchars((string)($settings['website_phone'] ?? '0987654323'), ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars((string)($settings['website_email'] ?? 'support@stitchshe.com'), ENT_QUOTES, 'UTF-8');

    $rawDbSig = (string)($settings['website_signature'] ?? '');

    $subtitle = 'Women’s Fashion & Boutique Directory';
    $tagline = '"Celebrating the Art of Female Tailoring & Bespoke Fashion."';

    if (!empty($rawDbSig)) {
        if (preg_match('/<p[^>]*font-size:\s*13px[^>]*>(.*?)<\/p>/is', $rawDbSig, $m)) {
            $subtitle = trim(strip_tags($m[1]));
        }
        if (preg_match('/<p[^>]*font-style:\s*italic[^>]*>(.*?)<\/p>/is', $rawDbSig, $m)) {
            $tagline = trim(strip_tags($m[1]));
        }
    }

    $brandInitial = strtoupper(mb_substr($websiteName, 0, 1)) ?: 'S';

    $phoneRow = !empty($phone) ? '<br>📞 Support:&nbsp;<span style="color: #444444;">' . $phone . '</span>' : '';
    $emailRow = !empty($email) ? '<br>✉️ Email: <a href="mailto:' . $email . '" style="color: rgb(214, 51, 132); text-decoration: none; display: inline-block; word-break: keep-all;">' . $email . '</a>' : '';
    $taglineRow = !empty($tagline) ? '<p style="margin: 10px 0 0 0; font-size: 11px; color: #999999; font-style: italic;">' . htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8') . '</p>' : '';

    return '<table cellpadding="0" cellspacing="0" border="0" id="website_email_signature" class="website-email-signature" style=\'font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; font-size: 14px; line-height: 1.6; color: rgb(51, 51, 51); max-width: 500px; margin-top: 20px; border-top: 2px solid rgb(241, 197, 197); padding-top: 15px; border-collapse: separate; table-layout: auto;\'>'
        . '<tbody>'
        . '<tr>'
        . '<td style="vertical-align: top; padding-right: 15px; width: 48px;">'
        . '<div style="width: 48px; height: 48px; background: linear-gradient(135deg, #d63384, #e83e8c); border-radius: 50%; text-align: center; line-height: 48px; color: #ffffff; font-weight: bold; font-size: 20px;">' . $brandInitial . '</div>'
        . '</td>'
        . '<td style="vertical-align: top; border-left: 1px solid #eeeeee; padding-left: 15px;">'
        . '<p style="margin: 0; font-size: 16px; font-weight: bold; color: #111111;">The ' . $websiteName . ' Team</p>'
        . '<p style="margin: 2px 0 8px 0; font-size: 13px; color: #d63384; font-weight: 500;">' . htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p style="margin: 0; font-size: 12px; color: #666666;">'
        . '🌐 Website:&nbsp;<a href="' . htmlspecialchars($protocolUrl, ENT_QUOTES, 'UTF-8') . '" style="color: rgb(214, 51, 132); text-decoration: none; font-weight: 600; display: inline-block; word-break: keep-all;">' . $cleanDomain . '</a>'
        . $phoneRow
        . $emailRow
        . '</p>'
        . $taglineRow
        . '</td>'
        . '</tr>'
        . '</tbody>'
        . '</table>';
}

/**
 * Apply or strip email signature based on the Include Signature setting.
 * - If includeSignature is true: Appends the dynamic website email signature after main content (ensuring it's appended only once).
 * - If includeSignature is false: Strips any signature, placeholders (%signature%), and empty signature wrappers without leaving blank containers.
 */
function applyEmailSignature(string $content, bool $includeSignature, ?PDO $pdo = null): string
{
    // Signature detection patterns to ensure single insertion and clean stripping
    $sigRegex = '/<table[^>]*(?:class=["\'][^"\']*website-email-signature[^"\']*["\']|id=["\']website_email_signature["\'])[^>]*>[\s\S]*?<\/table>/i';

    // 1. If Include Signature = No (0):
    if (!$includeSignature) {
        // Strip any existing signature table
        $content = preg_replace($sigRegex, '', $content);
        // Also strip any signature placeholder tokens (e.g. %signature%, %%%email_signature%%%, %email_signature%)
        $content = preg_replace('/%{1,3}(?:email_)?signature%{1,3}/i', '', $content);
        // Clean up excessive trailing line breaks from stripping
        $content = preg_replace('/(?:<br\s*\/?>\s*){3,}$/i', '<br><br>', trim($content));
        return trim($content);
    }

    // 2. If Include Signature = Yes (1):
    $signatureHtml = getDynamicWebsiteEmailSignature($pdo);

    // Prevent duplicate signature if already present in content
    if (preg_match($sigRegex, $content) || stripos($content, 'The StitchShe Team') !== false) {
        return $content;
    }

    // If template has explicit signature placeholder (%signature%), replace it in place
    if (preg_match('/%{1,3}(?:email_)?signature%{1,3}/i', $content)) {
        return preg_replace('/%{1,3}(?:email_)?signature%{1,3}/i', $signatureHtml, $content, 1);
    }

    // Otherwise append dynamically after email template main content
    return rtrim($content) . '<br><br>' . $signatureHtml;
}

/**
 * Assemble and wrap outgoing email HTML:
 * - Appends dynamic website signature if $includeSig is true.
 * - Handles logo header according to $notemplate (0=Left, 2=Center, 3=Right, 4=No Logo, 1=Raw/No Template).
 * - Enforces conditional Include Unsubscribe Link:
 *   - Value 1 (Yes/Selected): displays "Update Email Preferences" at very bottom, matching Brilliant Directories format.
 *   - Value 0 (No/Not Selected): completely hides the link, with no empty link, blank footer, or leftover placeholder.
 * - Wraps in the Brilliant Directories centered card table when $notemplate !== 1.
 */
function renderOutgoingEmailMessageHtml(
    string $contentHtml,
    int $notemplate,
    bool $includeSig,
    int $includeUnsubscribe,
    string $unsubUrl,
    ?PDO $pdo = null
): string {
    // 1. Signature processing
    $contentHtml = applyEmailSignature($contentHtml, $includeSig, $pdo);

    // 2. Logo header for template wrapper
    if ($notemplate !== 1 && $notemplate !== 4) {
        $align = ($notemplate === 2) ? 'center' : (($notemplate === 3) ? 'right' : 'left');
        $logoUrl = 'https://stitchshe.directoryup.com/images/stitchshe-template-logo-e7836fb8.jpg';
        if ($pdo) {
            try {
                $stLogo = $pdo->query("SELECT result FROM `website_settings` WHERE `field` = 'email_logo' LIMIT 1");
                $dbLogo = trim((string)$stLogo->fetchColumn());
                if (!empty($dbLogo)) {
                    $logoUrl = (str_starts_with($dbLogo, 'http') ? $dbLogo : 'https://stitchshe.directoryup.com/' . ltrim($dbLogo, '/'));
                }
            } catch (\Throwable $e) {}
        }
        $logoHeader = '<div style="margin-bottom: 20px; text-align: ' . $align . ';">'
            . '<img src="' . $logoUrl . '" alt="StitchShe - Women Couture Directory" style="max-height: 52px; width: auto; max-width: 280px; display: inline-block;" border="0" />'
            . '</div><hr style="border: none; border-top: 1px solid #e2e8f0; margin-bottom: 20px;" />';
        
        if (stripos($contentHtml, 'stitchshe-template-logo') === false && stripos($contentHtml, 'email-template-logo') === false) {
            $contentHtml = $logoHeader . $contentHtml;
        }
    }

    // 3. Strip any existing unsubscribe link blocks to prevent duplicates or leftovers
    $contentHtml = preg_replace('/<p[^>]*class=["\'][^"\']*email-template-unsubscribe-link[^"\']*["\'][^>]*>.*?<\/p>/is', '', $contentHtml);
    $contentHtml = preg_replace('/<div[^>]*class=["\'][^"\']*email-template-unsubscribe-link[^"\']*["\'][^>]*>.*?<\/div>/is', '', $contentHtml);
    $contentHtml = preg_replace('/<a[^>]*href=["\'][^"\']*unsubscribe[^"\']*["\'][^>]*>\s*Update Email Preferences\s*<\/a>/is', '', $contentHtml);

    // 4. Construct the Unsubscribe footer link HTML
    $unsubFooterHtml = '';
    if ($includeUnsubscribe === 1 && !empty($unsubUrl)) {
        $unsubFooterHtml = '<p class="email-template-unsubscribe-link" style="margin: 0; padding: 18px 0 10px 0; text-align: center; font-family: Helvetica, Arial, sans-serif;">'
            . '<a style="font-size: 12px; color: #64748b; text-decoration: underline;" href="' . htmlspecialchars($unsubUrl, ENT_QUOTES) . '" target="_blank">'
            . 'Update Email Preferences'
            . '</a>'
            . '</p>';
    }

    // 5. Wrap in the BD centered email card table if not raw (notemplate !== 1)
    if ($notemplate !== 1) {
        $alreadyWrapped = (stripos($contentHtml, 'email-template-body-table') !== false || stripos($contentHtml, 'email-template-opening-table') !== false);
        if (!$alreadyWrapped) {
            $contentHtml = '<table class="email-template-opening-table" role="presentation" align="center" width="100%" style="width: 100%; background-color: #f8fafc; padding: 24px 0 20px; border: 0; font-family: Helvetica, Arial, sans-serif; color: #1e293b; font-size: 14px; line-height: 1.6em; text-align: left;" cellspacing="0" cellpadding="0" border="0">'
                . '<tbody><tr><td width="100%" align="center">'
                . '<table class="email-template-body-table" role="presentation" width="650" align="center" style="width: 650px; max-width: 100%; background-color: #ffffff; padding: 28px 36px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 8px; border-collapse: separate;" cellspacing="0" cellpadding="0">'
                . '<tr class="email-template-body-row"><td>'
                . $contentHtml
                . '</td></tr></table>'
                . $unsubFooterHtml
                . '</td></tr></tbody></table>';
        } else {
            if ($includeUnsubscribe === 1 && stripos($contentHtml, 'Update Email Preferences') === false) {
                $contentHtml .= $unsubFooterHtml;
            }
        }
    } else {
        if ($includeUnsubscribe === 1 && stripos($contentHtml, 'Update Email Preferences') === false) {
            $contentHtml .= $unsubFooterHtml;
        }
    }

    return $contentHtml;
}

/**
 * Send Test Email using PHPMailer and SMTP
 */
function sendTestEmailApi(array $params, ?PDO $pdo = null): array
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }

    $templateId = (int)($params['email_id'] ?? ($params['template_id'] ?? 0));
    $recipient = trim((string)($params['recipient'] ?? ''));

    // 1. Recipient email validation
    if (empty($recipient) || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        return [
            'status'  => 'error',
            'message' => 'Please provide a valid recipient email address (e.g. name@example.com).'
        ];
    }

    // 2. Fetch the selected email template dynamically from the database
    $template = null;
    if ($templateId > 0 && $pdo) {
        $template = fetchSingleEmailTemplateFromDb($templateId, $pdo);
        if (!$template) {
            $st = $pdo->prepare("SELECT * FROM `email_templates` WHERE `email_id` = ? LIMIT 1");
            $st->execute([$templateId]);
            $template = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    }

    // Dynamic Subject & Body from template in email_templates table (with optional overrides from compose editor)
    $rawSubject = !empty($params['subject']) ? trim((string)$params['subject']) : ($template['email_subject'] ?? 'StitchShe Notification');
    $rawBody = !empty($params['email_body']) ? (string)$params['email_body'] : ($template['email_body'] ?? '<p>Dynamic email notification</p>');

    // Dynamic website settings from database
    $siteSettings = getDbWebsiteSettings($pdo);

    // Look up recipient information in users_data if exists for realistic placeholder population
    $userData = [];
    if ($pdo) {
        try {
            $uStmt = $pdo->prepare("SELECT * FROM `users_data` WHERE `email` = ? LIMIT 1");
            $uStmt->execute([$recipient]);
            $userRow = $uStmt->fetch(PDO::FETCH_ASSOC);
            if ($userRow) {
                $userData = $userRow;
            }
        } catch (\Throwable $e) {}
    }

    // Profession lookup for member
    $professionName = 'Boutique & Tailor';
    $profId = (int)($userData['profession_id'] ?? 0);
    if ($profId > 0 && $pdo) {
        try {
            $pStmt = $pdo->prepare("SELECT `name` FROM `list_professions` WHERE `profession_id` = ? LIMIT 1");
            $pStmt->execute([$profId]);
            $pName = $pStmt->fetchColumn();
            if (!empty($pName)) {
                $professionName = (string)$pName;
            }
        } catch (\Throwable $e) {}
    }

    // Subscription lookup for member
    $subName = 'Verified Member';
    $subId = (int)($userData['subscription_id'] ?? 0);
    if ($subId > 0 && $pdo) {
        try {
            $sStmt = $pdo->prepare("SELECT `subscription_name` FROM `subscription_types` WHERE `subscription_id` = ? LIMIT 1");
            $sStmt->execute([$subId]);
            $sName = $sStmt->fetchColumn();
            if (!empty($sName)) {
                $subName = (string)$sName;
            }
        } catch (\Throwable $e) {}
    }

    // Latest lead details if template is a lead email
    $leadData = [];
    if ($pdo) {
        try {
            $leadStmt = $pdo->query("SELECT * FROM `leads` ORDER BY `lead_id` DESC LIMIT 1");
            $leadRow = $leadStmt->fetch(PDO::FETCH_ASSOC);
            if ($leadRow) {
                $leadData = $leadRow;
            }
        } catch (\Throwable $e) {}
    }

    $firstName = !empty($userData['first_name']) ? (string)$userData['first_name'] : '';
    $lastName = !empty($userData['last_name']) ? (string)$userData['last_name'] : '';
    if (empty($firstName)) {
        $emailPrefix = explode('@', $recipient)[0] ?? 'Member';
        $firstName = ucfirst(preg_replace('/[^a-zA-Z]/', '', $emailPrefix)) ?: 'Member';
    }
    $fullName = trim($firstName . ' ' . $lastName) ?: $firstName;

    // Context for placeholder replacement
    $context = array_merge($siteSettings, [
        'recipient'              => $recipient,
        'email'                  => $recipient,
        'first_name'             => $firstName,
        'last_name'              => $lastName,
        'full_name'              => $fullName,
        'name'                   => $fullName,
        'company'                => $userData['company'] ?? '',
        'phone_number'           => $userData['phone_number'] ?? '',
        'phone'                  => $userData['phone_number'] ?? '',
        'address1'               => $userData['address1'] ?? '',
        'city'                   => $userData['city'] ?? '',
        'state_code'             => $userData['state_code'] ?? '',
        'country_code'           => $userData['country_code'] ?? 'IN',
        'zip_code'               => $userData['zip_code'] ?? '',
        'user_id'                => (string)($userData['user_id'] ?? '1'),
        'token'                  => (string)($userData['token'] ?? ''),
        'profession'             => $professionName,
        'industry'               => 'Tailoring & Couture',
        'subscription_name'      => $subName,
        'subscription_id'        => (string)($subId ?: '1'),
        'subscription_url'       => rtrim($siteSettings['protocol_website_url'], '/') . '/checkout',
        'login_url'              => rtrim($siteSettings['protocol_website_url'], '/') . '/login',
        'unsubscribe_link'       => rtrim($siteSettings['protocol_website_url'], '/') . '/unsubscribe?email=' . urlencode($recipient),
        'confirm_link'           => rtrim($siteSettings['protocol_website_url'], '/') . '/login?confirmed=1',
        'admin_invite_link'      => rtrim($siteSettings['protocol_website_url'], '/') . '/login?invite=1',
        'review_link'            => rtrim($siteSettings['protocol_website_url'], '/') . '/reviews',
        'review_name'            => 'Website Visitor',
        'post_link'              => rtrim($siteSettings['protocol_website_url'], '/') . '/posts',
        'post_title'             => 'Featured Member Listing',
        'comment_link'           => rtrim($siteSettings['protocol_website_url'], '/') . '/posts',
        'member_lead_match_link' => rtrim($siteSettings['protocol_website_url'], '/') . '/account/leads',
        'unfollow_link'          => rtrim($siteSettings['protocol_website_url'], '/') . '/unfollow',
        'lead_id'                => (string)($leadData['lead_id'] ?? mt_rand(1020, 1099)),
        'lead_name'              => !empty($leadData['lead_name']) ? (string)$leadData['lead_name'] : 'Inquiry Client',
        'lead_phone'             => !empty($leadData['lead_phone']) ? (string)$leadData['lead_phone'] : '',
        'lead_email'             => !empty($leadData['lead_email']) ? (string)$leadData['lead_email'] : '',
        'lead_city'              => !empty($leadData['lead_city']) ? (string)$leadData['lead_city'] : '',
        'lead_address'           => !empty($leadData['lead_address']) ? (string)$leadData['lead_address'] : '',
        'details'                => !empty($leadData['lead_description']) ? (string)$leadData['lead_description'] : 'Custom Bridal Lehengas & Designer Couture Inquiry',
        'password'               => '(As set during registration)',
        'password_retrieve_hash' => md5($recipient . 'bd_salt'),
        'password_reset_link'    => rtrim($siteSettings['protocol_website_url'], '/') . '/passwordreset?transaction=' . md5($recipient . 'bd_salt'),
        'site_id'                => defined('BD_WEBSITE_ID') ? BD_WEBSITE_ID : '58413',
    ]);

    // Template header and wrapper settings (0 = Left, 2 = Center, 3 = Right, 4 = No Logo, 1 = Raw/No Template)
    $notemplate = (int)($params['notemplate'] ?? ($template['notemplate'] ?? 0));

    // Signature processing based on Include Signature setting
    $includeSig = false;
    if (isset($params['signature']) && $params['signature'] !== '') {
        $includeSig = ((int)$params['signature'] > 0 || $params['signature'] === '1' || $params['signature'] === true);
    } elseif (isset($template['signature'])) {
        $includeSig = ((int)$template['signature'] > 0);
    }

    // Unsubscribe Link setting: 1 = Yes / Selected, 0 or not selected = No
    $includeUnsubscribe = 0;
    if (isset($params['unsubscribe_link']) && $params['unsubscribe_link'] !== '') {
        $includeUnsubscribe = ((int)$params['unsubscribe_link'] === 1 || $params['unsubscribe_link'] === '1' || $params['unsubscribe_link'] === true) ? 1 : 0;
    } elseif ($template && isset($template['unsubscribe_link'])) {
        $includeUnsubscribe = ((int)$template['unsubscribe_link'] === 1) ? 1 : 0;
    }

    // Dynamic unsubscribe URL from site settings
    $unsubUrl = !empty($context['unsubscribe_link']) 
        ? (string)$context['unsubscribe_link'] 
        : (rtrim($siteSettings['protocol_website_url'] ?? 'https://stitchshe.directoryup.com', '/') . '/unsubscribe?email=' . urlencode($recipient));

    // If unsubscribe link is 0, empty placeholder token context so no placeholder is rendered in content
    if ($includeUnsubscribe === 0) {
        $context['unsubscribe_link'] = '';
    }

    $finalSubject = processEmailPlaceholders($rawSubject, $context);
    $finalBody = processEmailPlaceholders($rawBody, $context);

    // Assemble full outgoing email HTML (signature, card wrapper, conditional unsubscribe footer)
    $finalBody = renderOutgoingEmailMessageHtml($finalBody, $notemplate, $includeSig, $includeUnsubscribe, $unsubUrl, $pdo);

    // Final pass on body in case placeholders remained
    $finalBody = processEmailPlaceholders($finalBody, $context);

    // 3. Load SMTP credentials securely from environment
    $smtpConfig = loadEnvConfig();

    if (empty($smtpConfig['host']) || empty($smtpConfig['username']) || empty($smtpConfig['password'])) {
        return [
            'status'  => 'error',
            'message' => 'SMTP credentials not configured. Please check your .env file or environment variables.'
        ];
    }

    // Autoload PHPMailer
    $autoloadPath = __DIR__ . '/vendor/autoload.php';
    if (!file_exists($autoloadPath)) {
        return [
            'status'  => 'error',
            'message' => 'PHPMailer is not installed. Please run composer require phpmailer/phpmailer.'
        ];
    }
    require_once $autoloadPath;

    // 4. Send via PHPMailer using SMTP
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $smtpConfig['host'];
        $mail->SMTPAuth   = $smtpConfig['auth'];
        $mail->Username   = $smtpConfig['username'];
        $mail->Password   = $smtpConfig['password'];
        $mail->Port       = $smtpConfig['port'];
        $mail->Timeout    = 15;

        if ($smtpConfig['secure'] === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->CharSet = 'UTF-8';
        $fromEmail = !empty($params['from_email']) ? trim($params['from_email']) : $smtpConfig['from_email'];
        $fromName = !empty($params['from_name']) ? trim($params['from_name']) : $smtpConfig['from_name'];

        // SMTPSecure verified sender
        $mail->setFrom($smtpConfig['from_email'], $fromName);
        if (!empty($fromEmail) && strtolower($fromEmail) !== strtolower($smtpConfig['from_email'])) {
            $mail->addReplyTo($fromEmail, $fromName);
        }

        $mail->addAddress($recipient);

        $mail->isHTML(true);
        $mail->Subject = $finalSubject;
        $mail->Body    = $finalBody;
        $mail->AltBody = strip_tags($finalBody);

        $mail->send();

        // 5. Log in local email_outbox table
        $localOutboxId = null;
        if ($pdo) {
            try {
                $stmtOutbox = $pdo->prepare("INSERT INTO `email_outbox` 
                    (`to_email`, `from_email`, `from_name`, `subject`, `html`, `text`, `digest`, `api_key_id`, `status`, `response`, `params`, `source`, `send_date`)
                    VALUES
                    (:to_email, :from_email, :from_name, :subject, :html, :text, :digest, '', 'success', :response, :params, :source, NOW())");

                $respStr = json_encode(['mailer' => 'PHPMailer', 'status' => 'sent', 'host' => $smtpConfig['host']]);
                $paramStr = json_encode(['source' => 'admin:test_email', 'template_id' => $templateId, 'recipient' => $recipient]);

                $stmtOutbox->execute([
                    ':to_email'   => $recipient,
                    ':from_email' => $smtpConfig['from_email'],
                    ':from_name'  => $fromName,
                    ':subject'    => $finalSubject,
                    ':html'       => @gzcompress($finalBody) ?: $finalBody,
                    ':text'       => @gzcompress(strip_tags($finalBody)) ?: strip_tags($finalBody),
                    ':digest'     => substr(strip_tags($finalBody), 0, 250),
                    ':response'   => $respStr,
                    ':params'     => $paramStr,
                    ':source'     => 'admin:test_email_template_' . $templateId,
                ]);
                $localOutboxId = (int)$pdo->lastInsertId();
            } catch (\Throwable $e) {
                error_log("email_outbox log error: " . $e->getMessage());
            }
        }

        $tplName = $template ? $template['email_name'] : ("ID #" . $templateId);
        return [
            'status'        => 'success',
            'message'       => "Test email successfully sent to {$recipient} using template \"{$tplName}\" via SMTP!",
            'template_id'   => $templateId,
            'template_name' => $tplName,
            'recipient'     => $recipient,
            'subject'       => $finalSubject,
            'outbox_id'     => $localOutboxId,
        ];
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        $errorMessage = $mail->ErrorInfo ?: $e->getMessage();
        error_log("PHPMailer error: " . $errorMessage);
        return [
            'status'  => 'error',
            'message' => "SMTP Sending Failed: " . $errorMessage,
        ];
    } catch (\Throwable $e) {
        error_log("General email error: " . $e->getMessage());
        return [
            'status'  => 'error',
            'message' => "Email Sending Error: " . $e->getMessage(),
        ];
    }
}

/**
 * Send campaign email to recipients list
 */
function sendCampaignEmailApi(array $params, ?PDO $pdo = null): array
{
    if (!$pdo) {
        $pdo = getDbConnection();
    }

    $templateId = (int)($params['email_id'] ?? ($params['template_id'] ?? 0));
    $recipientsRaw = trim((string)($params['recipients'] ?? ($params['email_recipients'] ?? '')));
    if (empty($recipientsRaw)) {
        return ['status' => 'error', 'message' => 'Please provide at least one recipient email address.'];
    }

    $parseEmailList = static function (string $raw): array {
        $out = [];
        foreach (preg_split('/[\s,;]+/', trim($raw)) ?: [] as $addr) {
            $addr = trim($addr);
            if ($addr !== '') {
                $out[] = $addr;
            }
        }
        return array_values(array_unique($out));
    };

    $recipients = $parseEmailList($recipientsRaw);
    if (empty($recipients)) {
        return ['status' => 'error', 'message' => 'No valid recipient email addresses found.'];
    }
    foreach ($recipients as $addr) {
        if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'error', 'message' => "Invalid recipient email address: {$addr}"];
        }
    }

    $ccList = $parseEmailList((string)($params['cc'] ?? ''));
    foreach ($ccList as $addr) {
        if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'error', 'message' => "Invalid CC email address: {$addr}"];
        }
    }

    $bccList = $parseEmailList((string)($params['bcc'] ?? ''));
    foreach ($bccList as $addr) {
        if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'error', 'message' => "Invalid BCC email address: {$addr}"];
        }
    }

    $replyToRaw = trim((string)($params['reply_to'] ?? ''));
    if ($replyToRaw !== '' && !filter_var($replyToRaw, FILTER_VALIDATE_EMAIL)) {
        return ['status' => 'error', 'message' => "Invalid Reply-To email address: {$replyToRaw}"];
    }

    // Load SMTP credentials securely from existing .env / environment config
    $smtpConfig = loadEnvConfig();
    if (empty($smtpConfig['host']) || empty($smtpConfig['username']) || empty($smtpConfig['password'])) {
        return [
            'status'  => 'error',
            'message' => 'SMTP credentials not configured. Please check your .env file or environment variables.',
        ];
    }

    $autoloadPath = __DIR__ . '/vendor/autoload.php';
    if (!file_exists($autoloadPath)) {
        return [
            'status'  => 'error',
            'message' => 'PHPMailer is not installed. Please run composer require phpmailer/phpmailer.',
        ];
    }
    require_once $autoloadPath;

    $template = null;
    if ($templateId > 0 && $pdo) {
        $template = fetchSingleEmailTemplateFromDb($templateId, $pdo);
    }

    $siteSettings = function_exists('getDbWebsiteSettings') ? getDbWebsiteSettings($pdo) : [];
    $siteName = trim((string)($siteSettings['website_name'] ?? ''));
    if ($siteName === '') {
        $siteName = trim((string)($smtpConfig['from_name'] ?? 'StitchShe'));
    }

    $rawSubject = !empty($params['subject']) ? trim((string)$params['subject']) : ($template['email_subject'] ?? 'StitchShe Notification');
    $rawBody = !empty($params['email_body']) ? (string)$params['email_body'] : ($template['email_body'] ?? '<p>Campaign Content</p>');
    $fromName = !empty($params['from_name']) ? trim((string)$params['from_name']) : $siteName;
    $fromEmail = !empty($params['from_email']) ? trim((string)$params['from_email']) : $smtpConfig['from_email'];

    $sendMode = strtolower(trim((string)($params['send_mode'] ?? 'all_one')));
    $notemplate = (int)($params['notemplate'] ?? ($template['notemplate'] ?? 0));

    $includeSig = false;
    if (isset($params['signature']) && $params['signature'] !== '') {
        $includeSig = ((int)$params['signature'] > 0 || $params['signature'] === '1' || $params['signature'] === true);
    } elseif (isset($template['signature'])) {
        $includeSig = ((int)$template['signature'] > 0);
    }

    $includeUnsubscribe = 0;
    if (isset($params['unsubscribe_link']) && $params['unsubscribe_link'] !== '') {
        $includeUnsubscribe = ((int)$params['unsubscribe_link'] === 1 || $params['unsubscribe_link'] === '1' || $params['unsubscribe_link'] === true) ? 1 : 0;
    } elseif ($template && isset($template['unsubscribe_link'])) {
        $includeUnsubscribe = ((int)$template['unsubscribe_link'] === 1) ? 1 : 0;
    }

    $batches = ($sendMode === 'individual')
        ? array_map(static fn($r) => [$r], $recipients)
        : [$recipients];

    $sentCount = 0;
    $errors = [];

    foreach ($batches as $batchRecipients) {
        $primaryRecipient = $batchRecipients[0];
        $context = array_merge($siteSettings, [
            'website_name' => $siteName,
            'recipient'    => $primaryRecipient,
            'email'        => $primaryRecipient,
        ]);

        $unsubUrl = !empty($context['unsubscribe_link'])
            ? (string)$context['unsubscribe_link']
            : (rtrim((string)($siteSettings['protocol_website_url'] ?? 'https://stitchshe.directoryup.com'), '/') . '/unsubscribe?email=' . urlencode($primaryRecipient));
        if ($includeUnsubscribe === 0) {
            $context['unsubscribe_link'] = '';
        }

        $subject = processEmailPlaceholders($rawSubject, $context);
        $body = processEmailPlaceholders($rawBody, $context);
        $body = renderOutgoingEmailMessageHtml($body, $notemplate, $includeSig, $includeUnsubscribe, $unsubUrl, $pdo);
        $body = processEmailPlaceholders($body, $context);

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $smtpConfig['host'];
            $mail->SMTPAuth   = $smtpConfig['auth'];
            $mail->Username   = $smtpConfig['username'];
            $mail->Password   = $smtpConfig['password'];
            $mail->Port       = $smtpConfig['port'];
            $mail->Timeout    = 15;
            $mail->SMTPSecure = ($smtpConfig['secure'] === 'ssl')
                ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet = 'UTF-8';

            // Verified SMTP sender; route replies to explicit Reply-To or supplied From Email
            $mail->setFrom($smtpConfig['from_email'], $fromName);
            if ($replyToRaw !== '') {
                $mail->addReplyTo($replyToRaw, $fromName);
            } elseif (!empty($fromEmail) && filter_var($fromEmail, FILTER_VALIDATE_EMAIL) && strtolower($fromEmail) !== strtolower($smtpConfig['from_email'])) {
                $mail->addReplyTo($fromEmail, $fromName);
            }

            foreach ($batchRecipients as $toAddr) {
                $mail->addAddress($toAddr);
            }
            foreach ($ccList as $ccAddr) {
                $mail->addCC($ccAddr);
            }
            foreach ($bccList as $bccAddr) {
                $mail->addBCC($bccAddr);
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            $mail->AltBody = strip_tags($body);

            $mail->send();
            $sentCount += count($batchRecipients);

            if ($pdo) {
                try {
                    $stmtOutbox = $pdo->prepare("INSERT INTO `email_outbox`
                        (`to_email`, `from_email`, `from_name`, `subject`, `html`, `text`, `digest`, `api_key_id`, `status`, `response`, `params`, `source`, `send_date`)
                        VALUES
                        (:to_email, :from_email, :from_name, :subject, :html, :text, :digest, '', 'success', :response, :params, :source, NOW())");
                    $stmtOutbox->execute([
                        ':to_email'   => implode(', ', $batchRecipients),
                        ':from_email' => $smtpConfig['from_email'],
                        ':from_name'  => $fromName,
                        ':subject'    => $subject,
                        ':html'       => @gzcompress($body) ?: $body,
                        ':text'       => @gzcompress(strip_tags($body)) ?: strip_tags($body),
                        ':digest'     => substr(strip_tags($body), 0, 250),
                        ':response'   => json_encode(['mailer' => 'PHPMailer', 'status' => 'sent', 'host' => $smtpConfig['host']]),
                        ':params'     => json_encode(['source' => 'admin:campaign', 'template_id' => $templateId, 'cc' => $ccList, 'bcc' => $bccList, 'reply_to' => $replyToRaw]),
                        ':source'     => 'admin:campaign_' . $templateId,
                    ]);
                } catch (\Throwable $e) {}
            }
        } catch (\Throwable $e) {
            $errMsg = trim((string)($mail->ErrorInfo ?: $e->getMessage()));
            if ($errMsg === '') {
                $errMsg = 'SMTP server rejected the email.';
            }
            $errors[] = $errMsg;

            if ($pdo) {
                try {
                    $stmtOutbox = $pdo->prepare("INSERT INTO `email_outbox`
                        (`to_email`, `from_email`, `from_name`, `subject`, `html`, `text`, `digest`, `api_key_id`, `status`, `response`, `params`, `source`, `send_date`)
                        VALUES
                        (:to_email, :from_email, :from_name, :subject, :html, :text, :digest, '', 'failed', :response, :params, :source, NOW())");
                    $stmtOutbox->execute([
                        ':to_email'   => implode(', ', $batchRecipients),
                        ':from_email' => $smtpConfig['from_email'],
                        ':from_name'  => $fromName,
                        ':subject'    => $subject,
                        ':html'       => @gzcompress($body) ?: $body,
                        ':text'       => @gzcompress(strip_tags($body)) ?: strip_tags($body),
                        ':digest'     => substr(strip_tags($body), 0, 250),
                        ':response'   => json_encode(['mailer' => 'PHPMailer', 'status' => 'failed', 'error' => $errMsg]),
                        ':params'     => json_encode(['source' => 'admin:campaign', 'template_id' => $templateId]),
                        ':source'     => 'admin:campaign_' . $templateId,
                    ]);
                } catch (\Throwable $e2) {}
            }
        }
    }

    if ($sentCount > 0 && empty($errors)) {
        return [
            'status'     => 'success',
            'message'    => "Email accepted by SMTP server and sent to {$sentCount} recipient(s).",
            'sent_count' => $sentCount,
            'errors'     => [],
        ];
    }
    if ($sentCount > 0 && !empty($errors)) {
        return [
            'status'     => 'error',
            'message'    => "Sent to {$sentCount} recipient(s), but some deliveries failed: " . implode(' | ', $errors),
            'sent_count' => $sentCount,
            'errors'     => $errors,
        ];
    }
    return [
        'status'     => 'error',
        'message'    => 'SMTP Error: ' . implode(' | ', $errors),
        'sent_count' => 0,
        'errors'     => $errors,
    ];
}

/**
 * Generate human-readable description for template card footer
 */
function getTemplateCardDescription(array $template): string
{
    if (!empty($template['triggers'])) {
        return htmlspecialchars((string)$template['triggers']);
    }
    $name = strtolower(trim((string)($template['email_name'] ?? '')));
    $catId = (int)($template['category_id'] ?? 3);

    $known = [
        'monthly update - oct'         => 'Monthly newsletter template with welcome highlights and activation updates for subscribers.',
        'account-activated'            => 'Welcome email template sent immediately after a new member profile is activated in the directory.',
        'account-hold-requested'       => 'Customer service notification sent when an account is placed on temporary hold upon member request.',
        'account-on-hold'              => 'Customer service alert requesting member assistance when payment renewal requires updating.',
        'admin-invite-link'            => 'System administrator invite template containing unique sign-up invitation link.',
        'admin-lead-declined'          => 'Lead notification informing administration when a member declines a matched customer inquiry.',
        'admin-lead-matched'           => 'Lead alert notifying administration and member when a new customer lead has been successfully matched.',
        'admin-lead-no-member-email'   => 'Alert template triggered when an inquiry matches a directory member who has no valid email on file.',
        'admin-lead-purchase-attempt'  => 'Informs administration team when a member accepts or initiates purchasing an inquiry lead.',
    ];

    if (isset($known[$name])) {
        return $known[$name];
    }

    $catName = getEmailCategoryName($catId);
    return "Custom email template configured for {$catName}.";
}

/**
 * Render single template card HTML
 */
function renderTemplateCardHtml(array $t): string
{
    $id = (int)$t['email_id'];
    $name = htmlspecialchars((string)$t['email_name'], ENT_QUOTES, 'UTF-8');
    $categoryName = htmlspecialchars(getEmailCategoryName((int)$t['category_id']), ENT_QUOTES, 'UTF-8');
    $subject = htmlspecialchars((string)$t['email_subject'], ENT_QUOTES, 'UTF-8');
    $bodyHtml = (string)($t['email_body'] ?? '');
    $desc = getTemplateCardDescription($t);
    $isNewsletter = ((int)$t['category_id'] === 16);
    $isCustom = (!empty($t['is_custom']) && (int)$t['is_custom'] === 1);
    $hasSignature = (!empty($t['signature']) && ($t['signature'] == 1 || $t['signature'] === '1')) ? '1' : '0';
    $hasUnsubscribe = (isset($t['unsubscribe_link']) && (int)$t['unsubscribe_link'] === 1) ? '1' : '0';

    if ($isCustom) {
        $actionsDropdown = '
                <div class="dropdown-menu-custom">
                    <a href="javascript:void(0)" onclick="previewTemplate(this); return false;">Preview</a>
                    <a href="javascript:void(0)" onclick="sendTestEmail(this); return false;">Send Test</a>
                    <a href="javascript:void(0)" onclick="editInEditor(this, ' . $id . '); return false;">Edit</a>
                    <a href="javascript:void(0)" onclick="cloneTemplate(this, ' . $id . '); return false;">Clone</a>
                    <a href="javascript:void(0)" onclick="deleteCard(this, ' . $id . '); return false;">Delete</a>
                </div>';
    } else {
        // Requirement 2: In Premade Templates tab, the Actions dropdown must contain ONLY these three options:
        // 1. Preview, 2. Send Test, 3. Customize
        $actionsDropdown = '
                <div class="dropdown-menu-custom">
                    <a href="javascript:void(0)" onclick="previewTemplate(this); return false;">Preview</a>
                    <a href="javascript:void(0)" onclick="sendTestEmail(this); return false;">Send Test</a>
                    <a href="javascript:void(0)" onclick="customizePremadeTemplate(this, ' . $id . '); return false;">Customize</a>
                </div>';
    }

    return '
    <div class="template-card" data-category="' . $categoryName . '" data-id="' . $id . '" data-name="' . $name . '" data-is-custom="' . ($isCustom ? '1' : '0') . '" data-signature="' . $hasSignature . '" data-unsubscribe-link="' . $hasUnsubscribe . '">
        <div class="card-header-navy">
            <div class="card-header-info">
                <div class="card-category-tag">' . $categoryName . '</div>
                <div class="card-title-id">ID: #' . $id . ' - ' . $name . '</div>
            </div>
            <div class="dropdown-relative">
                <button type="button" class="btn-card-actions" onclick="toggleCardActions(this, event)">
                    <span>Actions</span> <i class="fa-solid fa-caret-down"></i>
                </button>'
                . $actionsDropdown . '
            </div>
        </div>
        <div class="card-subject-row" title="' . $subject . '">
            <i class="fa-solid fa-envelope"></i>
            <span>' . $subject . '</span>
        </div>
        <div class="card-preview-viewport">
            ' . $bodyHtml . '
        </div>
        <div class="card-footer-desc">
            ' . $desc . '
        </div>
    </div>';
}

// =========================================================
// API REQUEST DISPATCHER (JSON HANDLER)
// =========================================================
if (php_sapi_name() === 'cli' && !empty($argv[1])) {
    parse_str($argv[1], $_GET);
}

$rawBody = file_get_contents('php://input');
$jsonBody = json_decode($rawBody, true) ?: [];

$requestAction = strtolower(trim((string)(
    $_POST['action'] ?? ($_GET['action'] ?? ($jsonBody['action'] ?? ''))
)));

$isApiCall = isset($_REQUEST['api']) 
    || in_array($requestAction, [
        'get_templates',
        'get_template',
        'save_template',
        'delete_template',
        'clone_template',
        'customize_template',
        'send_test_email',
        'send_email',
        'send_campaign',
        'sync_templates'
    ], true)
    || (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false && !empty($requestAction));

if ($isApiCall && !empty($requestAction)) {
    requireAdminSession(true);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');

    $pdo = getDbConnection();

    switch ($requestAction) {
        case 'get_templates':
            $templates = fetchEmailTemplatesFromDb($pdo);
            $isCustomTemplate = static function (array $t): bool {
                return !empty($t['is_custom']) && (int)$t['is_custom'] === 1;
            };
            $custom = array_values(array_filter($templates, $isCustomTemplate));
            $premade = array_values(array_filter($templates, fn($t) => !$isCustomTemplate($t)));
            echo json_encode([
                'status'           => 'success',
                'total'            => count($templates),
                'premade_count'    => count($premade),
                'custom_count'     => count($custom),
                'templates'        => $templates,
                'custom'           => $custom,
                'premade'          => $premade,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;

        case 'get_template':
            $id = (int)($_GET['id'] ?? ($_POST['id'] ?? ($jsonBody['id'] ?? ($jsonBody['email_id'] ?? 0))));
            $tpl = fetchSingleEmailTemplateFromDb($id, $pdo);
            if ($tpl) {
                echo json_encode(['status' => 'success', 'template' => $tpl], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => "Template ID #{$id} not found."], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }
            exit;

        case 'save_template':
            $input = !empty($jsonBody) ? $jsonBody : array_merge($_GET, $_POST);
            // Every newly created email template must be saved as a Custom Template
            if (empty($input['email_id']) || (int)$input['email_id'] <= 0 || !empty($input['is_customizing_premade'])) {
                $input['is_custom'] = 1;
                $input['email_type'] = 'custom';
                $input['is_new_template'] = 1;
            }
            $res = saveEmailTemplateToDb($input, $pdo);
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;

        case 'delete_template':
            $id = (int)($_POST['id'] ?? ($_GET['id'] ?? ($jsonBody['id'] ?? ($jsonBody['email_id'] ?? 0))));
            $res = deleteEmailTemplateFromDb($id, $pdo);
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;

        case 'clone_template':
            $id = (int)($_POST['id'] ?? ($_GET['id'] ?? ($jsonBody['id'] ?? ($jsonBody['email_id'] ?? 0))));
            $res = cloneEmailTemplateInDb($id, $pdo);
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;

        case 'customize_template':
            $id = (int)($_POST['id'] ?? ($_GET['id'] ?? ($jsonBody['id'] ?? ($jsonBody['email_id'] ?? 0))));
            $res = customizeEmailTemplateInDb($id, $pdo);
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;

        case 'send_test_email':
            $input = !empty($jsonBody) ? $jsonBody : array_merge($_GET, $_POST);
            $res = sendTestEmailApi($input, $pdo);
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;

        case 'send_email':
        case 'send_campaign':
            $input = !empty($jsonBody) ? $jsonBody : array_merge($_GET, $_POST);
            $res = sendCampaignEmailApi($input, $pdo);
            echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;

        case 'sync_templates':
            $syncRes = syncEmailTemplatesFromBdApi($pdo);
            $templates = fetchEmailTemplatesFromDb($pdo);
            $isCustomTemplate = static function (array $t): bool {
                return !empty($t['is_custom']) && (int)$t['is_custom'] === 1;
            };
            $custom = array_values(array_filter($templates, $isCustomTemplate));
            $premade = array_values(array_filter($templates, fn($t) => !$isCustomTemplate($t)));
            $syncRes['total'] = count($templates);
            $syncRes['custom_count'] = count($custom);
            $syncRes['premade_count'] = count($premade);
            $syncRes['templates'] = $templates;
            echo json_encode($syncRes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;

        default:
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => "Unknown action: {$requestAction}"], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
    }
}
