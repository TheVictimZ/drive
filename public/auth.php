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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }

    $action = $_POST['action'] ?? '';
    $db = Database::getInstance();
    $auth = new Auth($db);

    if ($action === 'register') {
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $result = $auth->register($username, $email, $password);

        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

    if ($action === 'login') {
        $username_or_email = $_POST['username_or_email'] ?? '';
        $password = $_POST['password'] ?? '';

        $result = $auth->login($username_or_email, $password);

        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

    if ($action === 'reset_request') {
        $email = $_POST['email'] ?? '';

        $result = $auth->requestPasswordReset($email);

        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authentication</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/style.css">
</head>
<script src="js/theme.js"></script>
<body class="bg-gray-100 dark:bg-gray-900">
    <div class="container mx-auto p-4 sm:p-10">
        <div id="login-form" class="w-full max-w-xs mx-auto">
            <form id="login-form-element" class="bg-white dark:bg-gray-800 shadow-md rounded px-8 pt-6 pb-8 mb-4">
                <h2 class="text-2xl font-bold mb-6 text-center text-gray-800 dark:text-gray-200">Login</h2>
                <div id="login-message" class="mb-4 text-center"></div>
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="mb-4">
                    <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="login-username">
                        Username or Email
                    </label>
                    <input name="username_or_email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 leading-tight focus:outline-none focus:shadow-outline" id="login-username" type="text" placeholder="Username or Email">
                </div>
                <div class="mb-6">
                    <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="login-password">
                        Password
                    </label>
                    <input name="password" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 mb-3 leading-tight focus:outline-none focus:shadow-outline" id="login-password" type="password" placeholder="******************">
                </div>
                <div class="flex items-center justify-between">
                    <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                        Sign In
                    </button>
                    <a class="inline-block align-baseline font-bold text-sm text-blue-500 hover:text-blue-800" href="#" onclick="toggleForm('reset')">
                        Forgot Password?
                    </a>
                </div>
                <p class="text-center text-gray-500 dark:text-gray-400 text-xs mt-4">
                    Don't have an account? <a href="#" class="text-blue-500 hover:text-blue-800" onclick="toggleForm('register')">Register</a>
                </p>
            </form>
        </div>

        <div id="register-form" class="w-full max-w-xs mx-auto hidden">
            <form id="register-form-element" method="POST" class="bg-white dark:bg-gray-800 shadow-md rounded px-8 pt-6 pb-8 mb-4">
                <h2 class="text-2xl font-bold mb-6 text-center text-gray-800 dark:text-gray-200">Register</h2>
                <div id="register-message" class="mb-4 text-center"></div>
                <input type="hidden" name="action" value="register">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="mb-4">
                    <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="register-username">
                        Username
                    </label>
                    <input name="username" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 leading-tight focus:outline-none focus:shadow-outline" id="register-username" type="text" placeholder="Username">
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="register-email">
                        Email
                    </label>
                    <input name="email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 leading-tight focus:outline-none focus:shadow-outline" id="register-email" type="email" placeholder="Email">
                </div>
                <div class="mb-6">
                    <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="register-password">
                        Password
                    </label>
                    <input name="password" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 mb-3 leading-tight focus:outline-none focus:shadow-outline" id="register-password" type="password" placeholder="******************">
                </div>
                <div class="flex items-center justify-between">
                    <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                        Register
                    </button>
                </div>
                <p class="text-center text-gray-500 dark:text-gray-400 text-xs mt-4">
                    Already have an account? <a href="#" class="text-blue-500 hover:text-blue-800" onclick="toggleForm('login')">Login</a>
                </p>
            </form>
        </div>

        <div id="reset-form" class="w-full max-w-xs mx-auto hidden">
            <form id="reset-form-element" class="bg-white dark:bg-gray-800 shadow-md rounded px-8 pt-6 pb-8 mb-4">
                <h2 class="text-2xl font-bold mb-6 text-center text-gray-800 dark:text-gray-200">Reset Password</h2>
                <div id="reset-message" class="mb-4 text-center"></div>
                <input type="hidden" name="action" value="reset_request">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="mb-4">
                    <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="reset-email">
                        Email
                    </label>
                    <input name="email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 leading-tight focus:outline-none focus:shadow-outline" id="reset-email" type="email" placeholder="Email">
                </div>
                <div class="flex items-center justify-between">
                    <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                        Send Reset Link
                    </button>
                </div>
                <p class="text-center text-gray-500 dark:text-gray-400 text-xs mt-4">
                    Remembered your password? <a href="#" class="text-blue-500 hover:text-blue-800" onclick="toggleForm('login')">Login</a>
                </p>
            </form>
        </div>
    </div>

    <script>
        function toggleForm(formName) {
            document.getElementById('login-form').classList.add('hidden');
            document.getElementById('register-form').classList.add('hidden');
            document.getElementById('reset-form').classList.add('hidden');

            document.getElementById(formName + '-form').classList.remove('hidden');
        }

        const registerForm = document.getElementById('register-form-element');
        const registerMessageDiv = document.getElementById('register-message');

        registerForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(registerForm);

            try {
                const response = await fetch('auth.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    registerMessageDiv.className = 'text-green-500';
                    registerMessageDiv.textContent = result.message;
                    setTimeout(() => {
                        toggleForm('login');
                        registerMessageDiv.textContent = '';
                    }, 2000);
                } else {
                    registerMessageDiv.className = 'text-red-500';
                    registerMessageDiv.textContent = result.message;
                }
            } catch (error) {
                registerMessageDiv.className = 'text-red-500';
                registerMessageDiv.textContent = 'An unexpected error occurred.';
            }
        });

        const loginForm = document.getElementById('login-form-element');
        const loginMessageDiv = document.getElementById('login-message');

        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(loginForm);

            try {
                const response = await fetch('auth.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    window.location.href = 'index.php';
                } else {
                    loginMessageDiv.className = 'text-red-500';
                    loginMessageDiv.textContent = result.message;
                }
            } catch (error) {
                loginMessageDiv.className = 'text-red-500';
                loginMessageDiv.textContent = 'An unexpected error occurred.';
            }
        });

        const resetForm = document.getElementById('reset-form-element');
        const resetMessageDiv = document.getElementById('reset-message');

        resetForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(resetForm);

            try {
                const response = await fetch('auth.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    resetMessageDiv.className = 'text-green-500';
                } else {
                    resetMessageDiv.className = 'text-red-500';
                }
                resetMessageDiv.textContent = result.message;
            } catch (error) {
                resetMessageDiv.className = 'text-red-500';
                resetMessageDiv.textContent = 'An unexpected error occurred.';
            }
        });
    </script>
</body>
</html>
