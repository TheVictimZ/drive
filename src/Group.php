<?php

namespace ChatApp;

use PDO;

class Group
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db->getConnection();
    }

    public function createGroup($owner_id, $name)
    {
        // 1. Insert the new group into the database
        $stmt = $this->db->prepare("INSERT INTO `groups` (owner_id, name) VALUES (:owner_id, :name)");
        $stmt->execute(['owner_id' => $owner_id, 'name' => $name]);
        $group_id = $this->db->lastInsertId();

        // 2. Add the owner as a member
        $stmt = $this->db->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (:group_id, :user_id, 'owner')");
        $stmt->execute(['group_id' => $group_id, 'user_id' => $owner_id]);

        return ['success' => true, 'message' => 'Group created successfully.', 'group_id' => $group_id];
    }

    public function inviteToGroup($inviter_id, $group_id, $username)
    {
        // 1. Find the user to invite by username
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return ['success' => false, 'message' => 'User not found.'];
        }

        $user_id = $user['id'];

        // 2. Check if the inviter is a member of the group
        $stmt = $this->db->prepare("SELECT id FROM group_members WHERE group_id = :group_id AND user_id = :user_id");
        $stmt->execute(['group_id' => $group_id, 'user_id' => $inviter_id]);

        if (!$stmt->fetch()) {
            return ['success' => false, 'message' => 'You are not a member of this group.'];
        }

        // 3. Check if the user is already a member
        $stmt = $this->db->prepare("SELECT id FROM group_members WHERE group_id = :group_id AND user_id = :user_id");
        $stmt->execute(['group_id' => $group_id, 'user_id' => $user_id]);

        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'User is already a member of this group.'];
        }

        // 4. Add the user to the group
        $stmt = $this->db->prepare("INSERT INTO group_members (group_id, user_id) VALUES (:group_id, :user_id)");
        $result = $stmt->execute(['group_id' => $group_id, 'user_id' => $user_id]);

        if ($result) {
            return ['success' => true, 'message' => 'User invited to the group.'];
        } else {
            return ['success' => false, 'message' => 'An error occurred while inviting the user.'];
        }
    }

    public function sendGroupMessage($sender_id, $group_id, $content)
    {
        // 1. Check if the sender is a member of the group
        $stmt = $this->db->prepare("SELECT id FROM group_members WHERE group_id = :group_id AND user_id = :sender_id");
        $stmt->execute(['group_id' => $group_id, 'sender_id' => $sender_id]);

        if (!$stmt->fetch()) {
            return ['success' => false, 'message' => 'You are not a member of this group.'];
        }

        // 2. Insert the message into the database
        $stmt = $this->db->prepare(
            "INSERT INTO messages (conversation_type, conversation_id, sender_id, content)
            VALUES ('group', :group_id, :sender_id, :content)"
        );
        $result = $stmt->execute([
            'group_id' => $group_id,
            'sender_id' => $sender_id,
            'content' => $content
        ]);

        if ($result) {
            return ['success' => true, 'message' => 'Message sent.'];
        } else {
            return ['success' => false, 'message' => 'An error occurred while sending the message.'];
        }
    }
}
