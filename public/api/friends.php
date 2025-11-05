<?php
session_start();

require_once __DIR__ . '/../../vendor/autoload.php';

use ChatApp\Database;
use ChatApp\Friend;

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Generate CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }

    $action = $_POST['action'] ?? '';
    $user_id = $_SESSION['user_id'];

    $db = Database::getInstance();
    $friend = new Friend($db);

    $result = [];

    switch ($action) {
        case 'send_request':
            $receiver_username = $_POST['username'] ?? '';
            $result = $friend->sendFriendRequest($user_id, $receiver_username);
            break;
        case 'respond_request':
            $request_id = $_POST['request_id'] ?? '';
            $status = $_POST['status'] ?? '';
            $result = $friend->respondToFriendRequest($request_id, $status);
            break;
        case 'block_user':
            $blocked_username = $_POST['username'] ?? '';
            $result = $friend->blockUser($user_id, $blocked_username);
            break;
        default:
            http_response_code(400);
            $result = ['success' => false, 'message' => 'Invalid action'];
            break;
    }

    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}
