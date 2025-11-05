<?php

namespace ChatApp;

use PDO;

class Friend
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db->getConnection();
    }

    public function sendFriendRequest($sender_id, $receiver_username)
    {
        // 1. Find the receiver by username
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->execute(['username' => $receiver_username]);
        $receiver = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$receiver) {
            return ['success' => false, 'message' => 'User not found.'];
        }

        $receiver_id = $receiver['id'];

        // 2. Check if a request already exists
        $stmt = $this->db->prepare("SELECT id FROM friend_requests WHERE (sender_id = :sender_id AND receiver_id = :receiver_id) OR (sender_id = :receiver_id AND receiver_id = :sender_id)");
        $stmt->execute(['sender_id' => $sender_id, 'receiver_id' => $receiver_id]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'A friend request has already been sent.'];
        }

        // 3. Check if they are already friends
        $stmt = $this->db->prepare("SELECT id FROM friendships WHERE (user_a = :sender_id AND user_b = :receiver_id) OR (user_a = :receiver_id AND user_b = :sender_id)");
        $stmt->execute(['sender_id' => $sender_id, 'receiver_id' => $receiver_id]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'You are already friends with this user.'];
        }


        // 4. Insert the friend request
        $stmt = $this->db->prepare("INSERT INTO friend_requests (sender_id, receiver_id) VALUES (:sender_id, :receiver_id)");
        $result = $stmt->execute(['sender_id' => $sender_id, 'receiver_id' => $receiver_id]);

        if ($result) {
            return ['success' => true, 'message' => 'Friend request sent.'];
        } else {
            return ['success' => false, 'message' => 'An error occurred while sending the friend request.'];
        }
    }

    public function respondToFriendRequest($request_id, $status)
    {
        // 1. Update the friend request status
        $stmt = $this->db->prepare("UPDATE friend_requests SET status = :status WHERE id = :request_id");
        $result = $stmt->execute(['status' => $status, 'request_id' => $request_id]);

        if (!$result) {
            return ['success' => false, 'message' => 'An error occurred while responding to the friend request.'];
        }

        // 2. If accepted, create a friendship
        if ($status === 'accepted') {
            $stmt = $this->db->prepare("SELECT sender_id, receiver_id FROM friend_requests WHERE id = :request_id");
            $stmt->execute(['request_id' => $request_id]);
            $request = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($request) {
                $stmt = $this->db->prepare("INSERT INTO friendships (user_a, user_b) VALUES (:user_a, :user_b)");
                $stmt->execute(['user_a' => $request['sender_id'], 'user_b' => $request['receiver_id']]);
            }
        }

        return ['success' => true, 'message' => 'Friend request ' . $status . '.'];
    }

    public function blockUser($blocker_id, $blocked_username)
    {
        // 1. Find the user to block by username
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->execute(['username' => $blocked_username]);
        $blocked_user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$blocked_user) {
            return ['success' => false, 'message' => 'User not found.'];
        }

        $blocked_id = $blocked_user['id'];

        // 2. Insert the block record
        $stmt = $this->db->prepare("INSERT INTO blocks (blocker_id, blocked_id) VALUES (:blocker_id, :blocked_id)");
        $result = $stmt->execute(['blocker_id' => $blocker_id, 'blocked_id' => $blocked_id]);

        if ($result) {
            // 3. Remove any existing friendship
            $stmt = $this->db->prepare("DELETE FROM friendships WHERE (user_a = :blocker_id AND user_b = :blocked_id) OR (user_a = :blocked_id AND user_b = :blocker_id)");
            $stmt->execute(['blocker_id' => $blocker_id, 'blocked_id' => $blocked_id]);

            return ['success' => true, 'message' => 'User blocked.'];
        } else {
            return ['success' => false, 'message' => 'An error occurred while blocking the user.'];
        }
    }
}
