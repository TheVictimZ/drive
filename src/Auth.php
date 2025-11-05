<?php

namespace ChatApp;

use PDO;

class Auth
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db->getConnection();
    }

    public function register($username, $email, $password)
    {
        // 1. Validate input
        if (empty($username) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Please fill in all fields.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format.'];
        }

        // 2. Check if username or email already exists
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = :username OR email = :email");
        $stmt->execute(['username' => $username, 'email' => $email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username or email already exists.'];
        }

        // 3. Hash the password
        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        // 4. Insert the new user into the database
        $stmt = $this->db->prepare("INSERT INTO users (username, email, password_hash) VALUES (:username, :email, :password_hash)");
        $result = $stmt->execute(['username' => $username, 'email' => $email, 'password_hash' => $password_hash]);

        if ($result) {
            return ['success' => true, 'message' => 'Registration successful. You can now log in.'];
        } else {
            return ['success' => false, 'message' => 'An error occurred during registration.'];
        }
    }

    public function login($username_or_email, $password)
    {
        // 1. Validate input
        if (empty($username_or_email) || empty($password)) {
            return ['success' => false, 'message' => 'Please fill in all fields.'];
        }

        // 2. Find the user by username or email
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = :username_or_email OR email = :username_or_email");
        $stmt->execute(['username_or_email' => $username_or_email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            // 3. Start a new session
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];

            return ['success' => true];
        } else {
            return ['success' => false, 'message' => 'Invalid username or password.'];
        }
    }

    public function requestPasswordReset($email)
    {
        // 1. Validate input
        if (empty($email)) {
            return ['success' => false, 'message' => 'Please enter your email address.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format.'];
        }

        // 2. Find the user by email
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // 3. Generate a unique token
            $token = bin2hex(random_bytes(32));

            // 4. Set an expiration date (e.g., 1 hour from now)
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // 5. Store the token in the database
            $stmt = $this->db->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)");
            $stmt->execute(['user_id' => $user['id'], 'token' => $token, 'expires_at' => $expires_at]);

            // Send the password reset email
            $email_sender = new Email();
            $email_result = $email_sender->sendPasswordResetEmail($email, $token);

            if ($email_result['success']) {
                return ['success' => true, 'message' => 'If an account with that email exists, a password reset link has been sent.'];
            } else {
                return ['success' => false, 'message' => 'An error occurred while sending the email. Please try again later.'];
            }
        } else {
            // Even if the user doesn't exist, we'll return a success message to prevent user enumeration.
            return ['success' => true, 'message' => 'If an account with that email exists, a password reset link has been sent.'];
        }
    }

    public function resetPassword($token, $new_password)
    {
        // 1. Validate input
        if (empty($token) || empty($new_password)) {
            return ['success' => false, 'message' => 'Please provide a valid token and new password.'];
        }

        // 2. Find the token in the database
        $stmt = $this->db->prepare("SELECT * FROM password_resets WHERE token = :token AND used = 0 AND expires_at > NOW()");
        $stmt->execute(['token' => $token]);
        $reset_request = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($reset_request) {
            // 3. Hash the new password
            $password_hash = password_hash($new_password, PASSWORD_BCRYPT);

            // 4. Update the user's password
            $stmt = $this->db->prepare("UPDATE users SET password_hash = :password_hash WHERE id = :user_id");
            $stmt->execute(['password_hash' => $password_hash, 'user_id' => $reset_request['user_id']]);

            // 5. Mark the token as used
            $stmt = $this->db->prepare("UPDATE password_resets SET used = 1 WHERE id = :id");
            $stmt->execute(['id' => $reset_request['id']]);

            return ['success' => true, 'message' => 'Your password has been successfully reset. You can now log in with your new password.'];
        } else {
            return ['success' => false, 'message' => 'Invalid or expired token.'];
        }
    }
}
