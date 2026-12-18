<?php
// api/webhook-receiver.php - Secure Webhook Receiver for Inbound BD and External Notifications
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../api-membership-plans.php';
require_once __DIR__ . '/../api-contact-form.php';

header('Content-Type: application/json; charset=utf-8');

// 1. Authenticate Inbound Webhook
$secret = $_GET['secret'] ?? ($_GET['token'] ?? ($_SERVER['HTTP_X_WEBHOOK_SECRET'] ?? ($_SERVER['HTTP_X_API_KEY'] ?? '')));
$validSecret = getenv('BD_UPLOAD_SECRET') ?: 'bdforge-8976bfccd0d479204fa996dca79b54b871e01cfce2c96c61';
$apiKey = defined('BD_API_KEY') ? BD_API_KEY : '';

$authorized = false;
if (!empty($secret)) {
    if (hash_equals($validSecret, (string)$secret) || (!empty($apiKey) && hash_equals($apiKey, (string)$secret))) {
        $authorized = true;
    }
}

if (!$authorized && empty($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Invalid webhook secret token.']);
    exit;
}

$rawBody = file_get_contents('php://input');
$payload = !empty($rawBody) ? json_decode($rawBody, true) : $_POST;

if (empty($payload)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Empty webhook payload.']);
    exit;
}

$event = strtolower(trim((string)($payload['event'] ?? ($payload['topic'] ?? ($payload['action'] ?? 'sync')))));
$pdo = getDbConnection();

$response = [
    'status' => 'success',
    'event' => $event,
    'timestamp' => date('Y-m-d H:i:s'),
    'processed' => false
];

try {
    switch ($event) {
        case 'user.create':
        case 'user.update':
        case 'member.create':
        case 'member.update':
            $userData = $payload['data'] ?? $payload['user'] ?? $payload;
            $email = trim((string)($userData['email'] ?? ''));
            if (!empty($email) && $pdo) {
                $stmt = $pdo->prepare("
                    INSERT INTO `users_data` (`user_id`, `email`, `first_name`, `last_name`, `company`, `active`)
                    VALUES (?, ?, ?, ?, ?, 2)
                    ON DUPLICATE KEY UPDATE
                        `email` = VALUES(`email`),
                        `first_name` = VALUES(`first_name`),
                        `last_name` = VALUES(`last_name`),
                        `company` = VALUES(`company`)
                ");
                $stmt->execute([
                    $userData['user_id'] ?? null,
                    $email,
                    $userData['first_name'] ?? '',
                    $userData['last_name'] ?? '',
                    $userData['company'] ?? ''
                ]);
                $response['processed'] = true;
                $response['message'] = "Member {$email} synchronized successfully.";
            }
            break;

        case 'plan.update':
        case 'plan.create':
        case 'subscription.update':
            if ($pdo && function_exists('mp_sync_plans_from_bd')) {
                mp_sync_plans_from_bd($pdo);
                $response['processed'] = true;
                $response['message'] = 'Membership plans synchronized from BD.';
            }
            break;

        case 'category.create':
        case 'category.update':
            if (function_exists('syncBdCategoriesToLocalDb')) {
                syncBdCategoriesToLocalDb();
                $response['processed'] = true;
                $response['message'] = 'Categories synchronized from BD.';
            }
            break;

        case 'post.create':
        case 'post.update':
        case 'event.create':
        case 'event.update':
            if ($pdo && function_exists('syncEventsWithBdApi')) {
                syncEventsWithBdApi($pdo, 0);
                $response['processed'] = true;
                $response['message'] = 'Posts synchronized from BD.';
            }
            break;

        default:
            $response['processed'] = true;
            $response['message'] = "Event '{$event}' acknowledged.";
            break;
    }
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Webhook processing failed: ' . $e->getMessage()]);
    exit;
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
