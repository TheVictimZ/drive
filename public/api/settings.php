<?php
session_start();

require_once __DIR__ . '/../../vendor/autoload.php';

use ChatApp\Database;
use ChatApp\Settings;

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
    $settings = new Settings($db);

    $result = [];

    switch ($action) {
        case 'update_theme':
            $theme = $_POST['theme'] ?? [];
            $result = $settings->updateTheme($user_id, $theme);
            break;
        case 'delete_account':
            $result = $settings->deleteAccount($user_id);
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
