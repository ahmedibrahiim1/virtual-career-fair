<?php
require_once ROOT_PATH . '/core/Model.php';

class AuditModel extends Model
{
    protected string $table = 'audit_logs';

    public function log(array $data): int
    {
        return $this->insert([
            'user_id'     => $data['user_id']     ?? null,
            'action'      => $data['action'],
            'entity_type' => $data['entity_type'] ?? null,
            'entity_id'   => $data['entity_id']   ?? null,
            'old_value'   => isset($data['old_value']) ? json_encode($data['old_value']) : null,
            'new_value'   => isset($data['new_value']) ? json_encode($data['new_value']) : null,
            'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    public function getRecent(int $limit = 50): array
    {
        return $this->raw("
            SELECT a.*, u.full_name, u.email
            FROM audit_logs a
            LEFT JOIN users u ON a.user_id = u.id
            ORDER BY a.logged_at DESC LIMIT :lim
        ", [':lim' => $limit]);
    }

    public function getForUser(int $userId): array
    {
        return $this->raw(
            "SELECT * FROM audit_logs WHERE user_id = :id ORDER BY logged_at DESC",
            [':id' => $userId]
        );
    }

    public function getForEntity(string $entityType, int $entityId): array
    {
        return $this->raw("
            SELECT a.*, u.full_name FROM audit_logs a
            LEFT JOIN users u ON a.user_id = u.id
            WHERE a.entity_type = :type AND a.entity_id = :id
            ORDER BY a.logged_at DESC
        ", [':type' => $entityType, ':id' => $entityId]);
    }
}
