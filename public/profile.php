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
    <title>Profile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/style.css">
</head>
<script src="js/theme.js"></script>
<body class="bg-gray-100 dark:bg-gray-900">
    <div class="container mx-auto p-4 sm:p-10">
        <div class="w-full max-w-lg mx-auto">
            <form id="profile-form" class="bg-white dark:bg-gray-800 shadow-md rounded px-8 pt-6 pb-8 mb-4">
                <h2 class="text-2xl font-bold mb-6 text-center text-gray-800 dark:text-gray-200">Profile</h2>
                <div id="profile-message" class="mb-4 text-center"></div>
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="mb-4">
                    <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="display_name">
                        Display Name
                    </label>
                    <input name="display_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 leading-tight focus:outline-none focus:shadow-outline" id="display_name" type="text" placeholder="Display Name">
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="bio">
                        Bio
                    </label>
                    <textarea name="bio" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 leading-tight focus:outline-none focus:shadow-outline" id="bio" placeholder="Bio"></textarea>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="avatar">
                        Avatar
                    </label>
                    <input name="avatar" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 leading-tight focus:outline-none focus:shadow-outline" id="avatar" type="file">
                </div>
                <div class="mb-6">
                    <label class="block text-gray-700 dark:text-gray-300 text-sm font-bold mb-2" for="background">
                        Background Image
                    </label>
                    <input name="background" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 dark:text-gray-300 mb-3 leading-tight focus:outline-none focus:shadow-outline" id="background" type="file">
                </div>
                <div class="flex items-center justify-between">
                    <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                        Update Profile
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const profileForm = document.getElementById('profile-form');
        const profileMessageDiv = document.getElementById('profile-message');

        // Fetch and populate profile data on page load
        (async () => {
            try {
                const response = await fetch('api/profile.php');
                const data = await response.json();

                if (data) {
                    document.getElementById('display_name').value = data.display_name || '';
                    document.getElementById('bio').value = data.bio || '';
                }
            } catch (error) {
                console.error('Error fetching profile data:', error);
            }
        })();

        profileForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(profileForm);

            try {
                const response = await fetch('api/profile.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    profileMessageDiv.className = 'text-green-500';
                } else {
                    profileMessageDiv.className = 'text-red-500';
                }
                profileMessageDiv.textContent = result.message;
            } catch (error) {
                profileMessageDiv.className = 'text-red-500';
                profileMessageDiv.textContent = 'An unexpected error occurred.';
            }
        });
    </script>
</body>
</html>
