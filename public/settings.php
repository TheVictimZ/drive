<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: auth.php');
    exit;
}

// Generate CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/style.css">
</head>
<script src="js/theme.js"></script>
<body class="bg-gray-100 dark:bg-gray-900">
    <div class="container mx-auto p-4 sm:p-10">
        <div class="w-full max-w-lg mx-auto">
            <h2 class="text-2xl font-bold mb-6 text-center text-gray-800 dark:text-gray-200">Settings</h2>

            <!-- Theme Settings -->
            <div class="bg-white dark:bg-gray-800 shadow-md rounded px-8 pt-6 pb-8 mb-4">
                <h3 class="text-xl font-bold mb-4 text-gray-800 dark:text-gray-200">Theme</h3>
                <div id="theme-message" class="mb-4 text-center"></div>
                <form id="theme-form">
                    <input type="hidden" name="action" value="update_theme">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="mb-4">
                        <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="primary_color">
                            Primary Color
                        </label>
                        <input name="theme[primary_color]" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 leading-tight focus:outline-none focus:shadow-outline" id="primary_color" type="color" value="#4F46E5">
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="dark_mode">
                            Dark Mode
                        </label>
                        <input name="theme[dark_mode]" class="mr-2 leading-tight" id="dark_mode" type="checkbox">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Enable Dark Mode</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                            Save Theme
                        </button>
                    </div>
                </form>
            </div>

            <!-- Account Settings -->
            <div class="bg-white dark:bg-gray-800 shadow-md rounded px-8 pt-6 pb-8 mb-4">
                <h3 class="text-xl font-bold mb-4 text-gray-800 dark:text-gray-200">Account</h3>
                <div id="account-message" class="mb-4 text-center"></div>
                <form id="delete-account-form">
                    <input type="hidden" name="action" value="delete_account">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <p class="text-gray-700 dark:text-gray-300 mb-4">
                        This action is irreversible and will permanently delete your account.
                    </p>
                    <div class="flex items-center justify-between">
                        <button class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                            Delete Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const themeForm = document.getElementById('theme-form');
        const themeMessageDiv = document.getElementById('theme-message');

        // Populate theme form with data from local storage
        const currentTheme = JSON.parse(localStorage.getItem('theme')) || {};
        if (currentTheme.primary_color) {
            document.getElementById('primary_color').value = currentTheme.primary_color;
        }
        if (currentTheme.dark_mode) {
            document.getElementById('dark_mode').checked = true;
        }

        themeForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(themeForm);
            const theme = {
                primary_color: formData.get('theme[primary_color]'),
                dark_mode: formData.get('theme[dark_mode]') === 'on'
            };

            saveTheme(theme);

            try {
                const response = await fetch('api/settings.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    themeMessageDiv.className = 'text-green-500';
                } else {
                    themeMessageDiv.className = 'text-red-500';
                }
                themeMessageDiv.textContent = result.message;
            } catch (error) {
                themeMessageDiv.className = 'text-red-500';
                themeMessageDiv.textContent = 'An unexpected error occurred.';
            }
        });

        const deleteAccountForm = document.getElementById('delete-account-form');
        const accountMessageDiv = document.getElementById('account-message');

        deleteAccountForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            if (!confirm('Are you sure you want to delete your account? This action cannot be undone.')) {
                return;
            }

            const formData = new FormData(deleteAccountForm);

            try {
                const response = await fetch('api/settings.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    accountMessageDiv.className = 'text-green-500';
                    accountMessageDiv.textContent = result.message;
                    setTimeout(() => {
                        window.location.href = 'auth.php';
                    }, 2000);
                } else {
                    accountMessageDiv.className = 'text-red-500';
                    accountMessageDiv.textContent = result.message;
                }
            } catch (error) {
                accountMessageDiv.className = 'text-red-500';
                accountMessageDiv.textContent = 'An unexpected error occurred.';
            }
        });
    </script>
</body>
</html>
