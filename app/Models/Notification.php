<?php

namespace App\Models;

use App\Core\Model;
use PDOException;

class Notification extends Model
{
    protected string $table = 'notifications';

    public function createNotification(int $userId, string $type, string $title, string $message, ?string $referenceId = null, ?string $url = null): int
    {
        if ($userId <= 0 || trim($type) === '' || trim($title) === '') {
            return 0;
        }

        try {
            return $this->create([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'reference_id' => $referenceId,
                'url' => $url,
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (PDOException $e) {
            error_log('[Notification::createNotification] ' . $e->getMessage());
            return 0;
        }
    }

    public function getUnreadCount(int $userId): int
    {
        return $this->count('user_id = ? AND is_read = 0', [$userId]);
    }

    public function getForUser(int $userId, int $limit = 15, int $offset = 0): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $stmt = $this->db->prepare(
            "SELECT * FROM notifications
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT " . $limit . " OFFSET " . $offset
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function markAsRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE notifications
             SET is_read = 1, read_at = NOW()
             WHERE id = ? AND user_id = ? AND is_read = 0"
        );
        return $stmt->execute([$notificationId, $userId]);
    }

    public function markAllAsRead(int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE notifications
             SET is_read = 1, read_at = NOW()
             WHERE user_id = ? AND is_read = 0"
        );
        return $stmt->execute([$userId]);
    }
}
