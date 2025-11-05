<?php
session_start();

require_once __DIR__ . '/../../vendor/autoload.php';

use ChatApp\Database;
use ChatApp\Chat;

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
    $chat = new Chat($db);

    $result = [];

    switch ($action) {
        case 'send_message':
            $receiver_id = $_POST['receiver_id'] ?? '';
            $content = $_POST['content'] ?? '';
            $result = $chat->sendMessage($user_id, $receiver_id, $content);
            break;
        case 'update_message_status':
            $message_id = $_POST['message_id'] ?? '';
            $status = $_POST['status'] ?? '';
            $result = $chat->updateMessageStatus($message_id, $status);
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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    $user_id = $_SESSION['user_id'];

    $db = Database::getInstance();
    $chat = new Chat($db);

    $result = [];

    switch ($action) {
        case 'get_messages':
            $user2_id = $_GET['user2_id'] ?? '';
            $limit = $_GET['limit'] ?? 50;
            $offset = $_GET['offset'] ?? 0;
            $result = $chat->getMessages($user_id, $user2_id, $limit, $offset);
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
