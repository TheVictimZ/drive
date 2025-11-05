<?php

namespace ChatApp;

use PDO;

class Chat
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db->getConnection();
    }

    public function sendMessage($sender_id, $receiver_id, $content)
    {
        // 1. Validate input
        if (empty($sender_id) || empty($receiver_id) || empty($content)) {
            return ['success' => false, 'message' => 'Invalid input.'];
        }

        // Ensure conversation_id is consistent between two users
        $conversation_id = min($sender_id, $receiver_id) . '_' . max($sender_id, $receiver_id);

        // 2. Insert the message into the database
        $stmt = $this->db->prepare(
            "INSERT INTO messages (conversation_type, conversation_id, sender_id, content)
            VALUES ('private', :conversation_id, :sender_id, :content)"
        );
        $result = $stmt->execute([
            'conversation_id' => $conversation_id,
            'sender_id' => $sender_id,
            'content' => $content
        ]);

        if ($result) {
            return ['success' => true, 'message' => 'Message sent.'];
        } else {
            return ['success' => false, 'message' => 'An error occurred while sending the message.'];
        }
    }

    public function getMessages($user1_id, $user2_id, $limit = 50, $offset = 0)
    {
        // Ensure conversation_id is consistent between two users
        $conversation_id = min($user1_id, $user2_id) . '_' . max($user1_id, $user2_id);

        // Retrieve messages
        $stmt = $this->db->prepare(
            "SELECT * FROM messages
            WHERE conversation_type = 'private' AND conversation_id = :conversation_id
            ORDER BY created_at DESC
            LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':conversation_id', $conversation_id, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateMessageStatus($message_id, $status)
    {
        $stmt = $this->db->prepare("UPDATE messages SET status = :status WHERE id = :message_id");
        $result = $stmt->execute(['status' => $status, 'message_id' => $message_id]);

        if ($result) {
            return ['success' => true, 'message' => 'Message status updated.'];
        } else {
            return ['success' => false, 'message' => 'An error occurred while updating the message status.'];
        }
    }
}
