<?php
require_once ROOT_PATH . '/core/Model.php';

class NotificationModel extends Model
{
    protected string $table = 'notifications';

    public function getForUser(int $userId, bool $unreadOnly = false): array
    {
        $sql = "SELECT * FROM notifications WHERE user_id = :id";
        if ($unreadOnly) $sql .= " AND is_read = 0";
        $sql .= " ORDER BY sent_at DESC";
        return $this->raw($sql, [':id' => $userId]);
    }

    public function markAsRead(int $notifId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid"
        );
        return $stmt->execute([':id' => $notifId, ':uid' => $userId]);
    }

    public function markAllAsRead(int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE notifications SET is_read = 1 WHERE user_id = :uid"
        );
        return $stmt->execute([':uid' => $userId]);
    }

    public function countUnread(int $userId): int
    {
        $rows = $this->raw(
            "SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = :id AND is_read = 0",
            [':id' => $userId]
        );
        return (int)($rows[0]['cnt'] ?? 0);
    }

    public function send(int $userId, string $title, string $message, string $type = 'info', string $priority = 'low'): int
    {
        return $this->insert([
            'user_id'  => $userId,
            'title'    => $title,
            'message'  => $message,
            'type'     => $type,
            'priority' => $priority,
        ]);
    }
}
