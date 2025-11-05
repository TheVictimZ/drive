<?php

namespace ChatApp;

use PDO;

class Settings
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db->getConnection();
    }

    public function updateTheme($user_id, $theme)
    {
        $stmt = $this->db->prepare("UPDATE users SET theme = :theme WHERE id = :user_id");
        $result = $stmt->execute(['theme' => json_encode($theme), 'user_id' => $user_id]);

        if ($result) {
            return ['success' => true, 'message' => 'Theme updated successfully.'];
        } else {
            return ['success' => false, 'message' => 'An error occurred while updating your theme.'];
        }
    }

    public function deleteAccount($user_id)
    {
        // This is a destructive action and should be handled with care.
        // For this example, we'll just deactivate the user.
        // In a real application, you might want to delete all their data.
        $stmt = $this->db->prepare("UPDATE users SET is_active = 0 WHERE id = :user_id");
        $result = $stmt->execute(['user_id' => $user_id]);

        if ($result) {
            // Log the user out
            session_destroy();
            return ['success' => true, 'message' => 'Your account has been deactivated.'];
        } else {
            return ['success' => false, 'message' => 'An error occurred while deactivating your account.'];
        }
    }
}
