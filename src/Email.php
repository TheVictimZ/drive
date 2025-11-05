<?php

namespace ChatApp;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Email
{
    private $smtp_pools;

    public function __construct()
    {
        // Load SMTP pools from environment variable
        $this->smtp_pools = json_decode(getenv('SMTP_POOLS'), true);
    }

    public function sendPasswordResetEmail($to, $token)
    {
        $reset_link = "http://{$_SERVER['HTTP_HOST']}/reset_password.php?token={$token}";

        foreach ($this->smtp_pools as $smtp_config) {
            try {
                $mail = new PHPMailer(true);

                // Server settings
                $mail->isSMTP();
                $mail->Host       = $smtp_config['host'];
                $mail->SMTPAuth   = true;
                $mail->Username   = $smtp_config['user'];
                $mail->Password   = $smtp_config['pass'];
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = $smtp_config['port'];

                // Recipients
                $mail->setFrom($smtp_config['user'], 'Chat App');
                $mail->addAddress($to);

                // Content
                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Request';
                $mail->Body    = "Hello,<br><br>You have requested a password reset. Please click the following link to reset your password:<br><br><a href='{$reset_link}'>{$reset_link}</a><br><br>If you did not request this, please ignore this email.<br><br>Thanks,<br>The Chat App Team";
                $mail->AltBody = "Hello,\n\nYou have requested a password reset. Please use the following link to reset your password:\n\n{$reset_link}\n\nIf you did not request this, please ignore this email.\n\nThanks,\nThe Chat App Team";

                $mail->send();
                return ['success' => true, 'message' => 'Email sent successfully.'];
            } catch (Exception $e) {
                // Log the error
                error_log("PHPMailer Error: {$mail->ErrorInfo}");

                // Check for rate-limit or quota errors
                if (stripos($mail->ErrorInfo, 'quota') !== false || stripos($mail->ErrorInfo, 'limit') !== false) {
                    // Try the next SMTP server
                    continue;
                } else {
                    // For other errors, don't try the next server
                    break;
                }
            }
        }

        return ['success' => false, 'message' => 'Unable to send email. Please try again later.'];
    }
}
