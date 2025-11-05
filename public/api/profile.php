<?php
session_start();

require_once __DIR__ . '/../../vendor/autoload.php';

use ChatApp\Database;
use ChatApp\User;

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

    $user_id = $_SESSION['user_id'];

    $db = Database::getInstance();
    $user = new User($db);

    $result = $user->updateProfile($user_id, $_POST);

    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = $_SESSION['user_id'];

    $db = Database::getInstance();
    $user = new User($db);

    $result = $user->getProfile($user_id);

    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}
