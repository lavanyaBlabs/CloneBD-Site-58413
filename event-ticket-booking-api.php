<?php
/**
 * Localhost Visitor Ticket Booking API Proxy & Mirror
 * Routes visitor bookings through Main BD's authoritative event_bookings transaction
 * and mirrors inventory counters (sold_count, pending_count) + booking records locally.
 */
require_once __DIR__ . '/config.php';

if (!function_exists('etbLocalEnsureTable')) {
    function etbLocalEnsureTable(PDO $pdo): bool {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `event_bookings` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `booking_id` VARCHAR(40) NOT NULL,
                `post_id` INT NOT NULL,
                `bd_post_id` INT NOT NULL DEFAULT 0,
                `visitor_name` VARCHAR(150) NOT NULL,
                `visitor_email` VARCHAR(190) NOT NULL,
                `ticket_name` VARCHAR(150) NOT NULL,
                `ticket_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `quantity` INT NOT NULL DEFAULT 1,
                `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `booking_status` VARCHAR(30) NOT NULL DEFAULT 'booked',
                `payment_status` VARCHAR(40) NOT NULL DEFAULT 'free',
                `idempotency_key` VARCHAR(80) NOT NULL DEFAULT '',
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_booking_id` (`booking_id`),
                UNIQUE KEY `uniq_post_idem` (`post_id`, `idempotency_key`),
                KEY `idx_post_status` (`post_id`, `booking_status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('etbLocalUpsertMeta')) {
    function etbLocalUpsertMeta(PDO $pdo, int $postId, string $key, string $value): void {
        if ($postId <= 0) {
            return;
        }
        $chk = $pdo->prepare("SELECT `meta_id` FROM `users_meta` WHERE `database` = 'data_posts' AND `database_id` = ? AND `key` = ? LIMIT 1");
        $chk->execute([$postId, $key]);
        $row = $chk->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['meta_id'])) {
            $upd = $pdo->prepare("UPDATE `users_meta` SET `value` = ? WHERE `meta_id` = ? LIMIT 1");
            $upd->execute([$value, (int)$row['meta_id']]);
        } else {
            $ins = $pdo->prepare("INSERT INTO `users_meta` (`database`, `database_id`, `key`, `value`) VALUES ('data_posts', ?, ?, ?)");
            $ins->execute([$postId, $key, $value]);
        }
    }
}

if (!function_exists('etbResolveBdPostByLocalId')) {
    function etbResolveBdPostByLocalId(PDO $pdo, int $localPostId): ?array {
        $st = $pdo->prepare("SELECT `post_id`, `data_id`, `post_filename`, `post_token`, `post_title` FROM `data_posts` WHERE `post_id` = ? AND `data_id` = 8 LIMIT 1");
        $st->execute([$localPostId]);
        $local = $st->fetch(PDO::FETCH_ASSOC);
        if (!$local) {
            return null;
        }
        $filename = trim((string)($local['post_filename'] ?? ''));
        $bdPost = null;
        if ($filename !== '') {
            $res = callBdApi('data_posts/get', 'GET', [
                'property' => 'post_filename',
                'property_value' => $filename,
                'property_operator' => 'eq',
                'limit' => 1
            ], 8);
            if (!empty($res['message'][0]['post_id'])) {
                $bdPost = $res['message'][0];
            }
        }
        if (!$bdPost && !empty($local['post_token'])) {
            $res = callBdApi('data_posts/get', 'GET', [
                'property' => 'post_token',
                'property_value' => (string)$local['post_token'],
                'property_operator' => 'eq',
                'limit' => 1
            ], 8);
            if (!empty($res['message'][0]['post_id'])) {
                $bdPost = $res['message'][0];
            }
        }
        return [
            'local' => $local,
            'bd' => $bdPost
        ];
    }
}

if (!function_exists('etbFetchAuthoritativeBookingsFromBd')) {
    /**
     * Server-side only helper to retrieve bookings from Main BD's authenticated list_bookings endpoint.
     */
    function etbFetchAuthoritativeBookingsFromBd(int $bdPostId): array {
        if ($bdPostId <= 0 || !defined('BD_PUBLIC_URL') || !defined('BD_API_KEY')) {
            return [];
        }
        $ch = curl_init(rtrim(BD_PUBLIC_URL, '/') . '/api/widget/json/get/event-ticket-booking');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'etb_action' => 'list_bookings',
                'post_id' => $bdPostId,
                'api_key' => BD_API_KEY
            ]),
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code < 200 || $code >= 300 || !$body) {
            return [];
        }
        $json = json_decode((string)$body, true);
        return (is_array($json) && ($json['status'] ?? '') === 'success' && is_array($json['bookings'] ?? null))
            ? $json['bookings']
            : [];
    }
}

// Handle direct HTTP requests to this endpoint
if (php_sapi_name() !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    header('Content-Type: application/json; charset=UTF-8');
    $action = trim((string)($_POST['etb_action'] ?? $_GET['etb_action'] ?? ''));

    if ($action !== 'book') {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Forbidden']);
        exit;
    }

    $localPostId  = (int)($_POST['post_id'] ?? 0);
    $visitorName  = trim((string)($_POST['visitor_name'] ?? ''));
    $visitorEmail = trim((string)($_POST['visitor_email'] ?? ''));
    $rawQty       = trim((string)($_POST['quantity'] ?? '1'));
    $idemKey      = trim((string)($_POST['idempotency_key'] ?? ''));

    if ($localPostId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid event.']);
        exit;
    }
    if ($visitorName === '' || strlen($visitorName) < 2) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter your full name.']);
        exit;
    }
    if (!filter_var($visitorEmail, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
        exit;
    }
    if ($rawQty === '' || !ctype_digit($rawQty) || (int)$rawQty < 1) {
        echo json_encode(['status' => 'error', 'message' => 'Quantity must be a positive integer.']);
        exit;
    }
    $reqQty = (int)$rawQty;
    if ($idemKey === '') {
        $idemKey = substr(md5($localPostId . '|' . strtolower($visitorEmail) . '|' . $reqQty . '|' . floor(time() / 5)), 0, 32);
    } else {
        $idemKey = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $idemKey), 0, 64);
    }

    try {
        $pdo = getDbConnection();
    } catch (\Throwable $e) {
        echo json_encode(['status' => 'error', 'message' => 'Local database unavailable.']);
        exit;
    }

    $resolved = etbResolveBdPostByLocalId($pdo, $localPostId);
    if (!$resolved) {
        echo json_encode(['status' => 'error', 'message' => 'Event not found.']);
        exit;
    }
    $bdPost = $resolved['bd'];
    $bdPostId = (int)($bdPost['post_id'] ?? 0);
    if ($bdPostId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Authoritative Main BD event record not found.']);
        exit;
    }

    // Forward transaction to Main BD's single authoritative booking endpoint
    $ch = curl_init(rtrim(BD_PUBLIC_URL, '/') . '/api/widget/json/get/event-ticket-booking');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'etb_action'      => 'book',
            'post_id'         => $bdPostId,
            'visitor_name'    => $visitorName,
            'visitor_email'   => $visitorEmail,
            'quantity'        => $reqQty,
            'idempotency_key' => $idemKey,
        ]),
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    $bdResp = curl_exec($ch);
    $bdHttp = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $bdJson = json_decode((string)$bdResp, true);
    if ($bdHttp < 200 || $bdHttp >= 300 || !is_array($bdJson)) {
        echo json_encode(['status' => 'error', 'message' => 'Authoritative booking service unavailable. Please try again.']);
        exit;
    }

    if (($bdJson['status'] ?? '') === 'success') {
        // Mirror authoritative counts & booking record locally
        if (isset($bdJson['sold_count'])) {
            etbLocalUpsertMeta($pdo, $localPostId, 'sold_count', (string)(int)$bdJson['sold_count']);
        }
        if (isset($bdJson['pending_count'])) {
            etbLocalUpsertMeta($pdo, $localPostId, 'pending_count', (string)(int)$bdJson['pending_count']);
        }

        if (etbLocalEnsureTable($pdo) && !empty($bdJson['booking_id'])) {
            $ticketName = trim((string)($bdPost['ticket_name'] ?? 'Event Ticket'));
            if ($ticketName === '') {
                $ticketName = 'Event Ticket';
            }
            $unitPrice = (isset($bdPost['ticket_price']) && is_numeric($bdPost['ticket_price']))
                ? max(0.0, round((float)$bdPost['ticket_price'], 2))
                : 0.0;
            $now = date('Y-m-d H:i:s');
            try {
                $ins = $pdo->prepare("INSERT INTO `event_bookings` (
                    `booking_id`, `post_id`, `bd_post_id`, `visitor_name`, `visitor_email`, `ticket_name`,
                    `ticket_price`, `quantity`, `total_amount`, `booking_status`, `payment_status`,
                    `idempotency_key`, `created_at`, `updated_at`
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    `booking_status` = VALUES(`booking_status`),
                    `payment_status` = VALUES(`payment_status`),
                    `updated_at` = VALUES(`updated_at`)");
                $ins->execute([
                    (string)$bdJson['booking_id'],
                    $localPostId,
                    $bdPostId,
                    $visitorName,
                    $visitorEmail,
                    $ticketName,
                    $unitPrice,
                    (int)($bdJson['quantity'] ?? $reqQty),
                    (float)($bdJson['total_amount'] ?? ($unitPrice * $reqQty)),
                    (string)($bdJson['booking_status'] ?? 'booked'),
                    (string)($bdJson['payment_status'] ?? 'free'),
                    $idemKey,
                    $now,
                    $now
                ]);
            } catch (\Throwable $e) {
                // Non-fatal local mirror failure; Main BD remains authoritative
            }
        }
    }

    echo json_encode($bdJson);
    exit;
}
