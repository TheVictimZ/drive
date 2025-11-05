<?php

namespace ChatApp;

use PDO;

class User
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db->getConnection();
    }

    public function getProfile($user_id)
    {
        $stmt = $this->db->prepare("SELECT id, username, email, display_name, avatar_url, bio, theme, background_url FROM users WHERE id = :user_id");
        $stmt->execute(['user_id' => $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateProfile($user_id, $data)
    {
        // 1. Sanitize and validate input
        $display_name = htmlspecialchars(strip_tags($data['display_name'] ?? ''));
        $bio = htmlspecialchars(strip_tags($data['bio'] ?? ''));

        // 2. Handle file upload for avatar
        $avatar_url = $data['avatar_url'] ?? null;
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $avatar_url = $this->uploadFile($_FILES['avatar']);
            if (!$avatar_url) {
                return ['success' => false, 'message' => 'Error uploading avatar.'];
            }
        }

        // 3. Handle file upload for background
        $background_url = $data['background_url'] ?? null;
        if (isset($_FILES['background']) && $_FILES['background']['error'] === UPLOAD_ERR_OK) {
            $background_url = $this->uploadFile($_FILES['background']);
            if (!$background_url) {
                return ['success' => false, 'message' => 'Error uploading background.'];
            }
        }

        // 4. Update the user's profile
        $stmt = $this->db->prepare(
            "UPDATE users
            SET display_name = :display_name, bio = :bio, avatar_url = :avatar_url, background_url = :background_url
            WHERE id = :user_id"
        );
        $result = $stmt->execute([
            'display_name' => $display_name,
            'bio' => $bio,
            'avatar_url' => $avatar_url,
            'background_url' => $background_url,
            'user_id' => $user_id
        ]);

        if ($result) {
            return ['success' => true, 'message' => 'Profile updated successfully.'];
        } else {
            return ['success' => false, 'message' => 'An error occurred while updating your profile.'];
        }
    }

    private function uploadFile($file)
    {
        $target_dir = "../uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $target_file = $target_dir . basename($file["name"]);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Check if image file is a actual image or fake image
        $check = getimagesize($file["tmp_name"]);
        if ($check === false) {
            return false;
        }

        // Check file size
        if ($file["size"] > 500000) {
            return false;
        }

        // Allow certain file formats
        if (!in_array($imageFileType, ["jpg", "png", "jpeg", "gif"])) {
            return false;
        }

        if (move_uploaded_file($file["tmp_name"], $target_file)) {
            return $target_file;
        } else {
            return false;
        }
    }
}
