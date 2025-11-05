<?php
session_start();

require_once __DIR__ . '/../vendor/autoload.php';

use ChatApp\Database;
use ChatApp\Auth;

// Generate CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$message_type = '';
$token = $_GET['token'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        $message = 'Invalid CSRF token.';
        $message_type = 'error';
    } else {
        $token = $_POST['token'] ?? '';
        $new_password = $_POST['new_password'] ?? '';

        $db = Database::getInstance();
        $auth = new Auth($db);
        $result = $auth->resetPassword($token, $new_password);

        if ($result['success']) {
            $message = $result['message'];
            $message_type = 'success';
        } else {
            $message = $result['message'];
            $message_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/style.css">
</head>
<script src="js/theme.js"></script>
<body class="bg-gray-100 dark:bg-gray-900">
    <div class="container mx-auto p-4 sm:p-10">
        <div class="w-full max-w-xs mx-auto">
            <form method="POST" class="bg-white dark:bg-gray-800 shadow-md rounded px-8 pt-6 pb-8 mb-4">
                <h2 class="text-2xl font-bold mb-6 text-center text-gray-800 dark:text-gray-200">Reset Password</h2>
                <?php if ($message): ?>
                    <div class="mb-4 text-center <?php echo $message_type === 'success' ? 'text-green-500' : 'text-red-500'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="mb-6">
                    <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="new_password">
                        New Password
                    </label>
                    <input name="new_password" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 mb-3 leading-tight focus:outline-none focus:shadow-outline" id="new_password" type="password" placeholder="******************">
                </div>
                <div class="flex items-center justify-between">
                    <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                        Reset Password
                    </button>
                </div>
                <?php if ($message_type === 'success'): ?>
                    <p class="text-center text-gray-500 dark:text-gray-400 text-xs mt-4">
                        <a href="auth.php" class="text-blue-500 hover:text-blue-800">Return to Login</a>
                    </p>
                <?php endif; ?>
            </form>
        </div>
    </div>
</body>
</html>
