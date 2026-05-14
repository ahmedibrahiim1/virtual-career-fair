<?php
require_once ROOT_PATH . '/core/Model.php';

class StudentModel extends Model
{
    protected string $table = 'students';

    public function findByUserId(int $userId): ?array
    {
        return $this->firstWhere('user_id', $userId);
    }

    public function getWithUser(int $studentId): ?array
    {
        $rows = $this->raw("
            SELECT s.*, u.email, u.full_name, u.status, u.created_at AS user_created_at
            FROM students s
            JOIN users u ON s.user_id = u.id
            WHERE s.id = :id LIMIT 1
        ", [':id' => $studentId]);
        return $rows[0] ?? null;
    }

    public function updateAvailability(int $studentId, string $status): bool
    {
        return $this->update($studentId, ['availability_status' => $status]);
    }

    // Portfolio
    public function getPortfolio(int $studentId): array
    {
        return $this->raw(
            "SELECT * FROM portfolio_items WHERE student_id = :id ORDER BY created_at DESC",
            [':id' => $studentId]
        );
    }

    public function addPortfolioItem(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO portfolio_items (student_id, item_type, title, content)
            VALUES (:student_id, :item_type, :title, :content)
        ");
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function deletePortfolioItem(int $itemId, int $studentId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM portfolio_items WHERE id = :id AND student_id = :student_id"
        );
        return $stmt->execute([':id' => $itemId, ':student_id' => $studentId]);
    }
}
