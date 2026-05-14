<?php
require_once ROOT_PATH . '/core/Model.php';

class BoothModel extends Model
{
    protected string $table = 'booths';

    public function getBoothsWithDetails(int $fairEventId): array
    {
        $sql = "
            SELECT b.*, c.name AS company_name, c.logo, c.industry, b.sponsorship_tier, c.description AS company_desc,
                   (SELECT COUNT(*) FROM queue_entries q WHERE q.booth_id = b.id AND q.status = 'waiting') AS queue_count,
                   (SELECT COUNT(*) FROM recruiters r WHERE r.company_id = b.company_id) AS recruiter_count
            FROM booths b
            JOIN companies c ON b.company_id = c.id
            WHERE b.fair_event_id = :fair_event_id
            ORDER BY FIELD(b.sponsorship_tier,'gold','silver','bronze','none'), c.name
        ";
        return $this->raw($sql, [':fair_event_id' => $fairEventId]);
    }

    public function getBoothDetail(int $boothId): ?array
    {
        $sql = "
            SELECT b.*, c.name AS company_name, c.logo, c.industry,
                   b.sponsorship_tier, c.description AS company_desc, c.website,
                   fe.title AS fair_title, fe.start_datetime, fe.end_datetime
            FROM booths b
            JOIN companies c ON b.company_id = c.id
            JOIN fair_events fe ON b.fair_event_id = fe.id
            WHERE b.id = :id AND fe.is_deleted = 0 LIMIT 1
        ";
        $rows = $this->raw($sql, [':id' => $boothId]);
        return $rows[0] ?? null;
    }

    public function updateQueueStatus(int $boothId, string $status): bool
    {
        return $this->update($boothId, ['queue_status' => $status]);
    }

    public function getRecruiters(int $boothId): array
    {
        $sql = "
            SELECT u.id, u.full_name, u.email, r.is_available, r.booth_role
            FROM recruiters r
            JOIN users u ON r.user_id = u.id
            JOIN booths b ON r.company_id = b.company_id
            WHERE b.id = :booth_id
        ";
        return $this->raw($sql, [':booth_id' => $boothId]);
    }

    public function getHandouts(int $boothId): array
    {
        return $this->raw("SELECT * FROM booth_handouts WHERE booth_id = :id", [':id' => $boothId]);
    }

    public function addHandout(int $boothId, string $fileName, string $filePath): int
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("INSERT INTO booth_handouts (booth_id, file_name, file_path) VALUES (:booth_id,:file_name,:file_path)");
        $stmt->execute([':booth_id' => $boothId, ':file_name' => $fileName, ':file_path' => $filePath]);
        return (int)$db->lastInsertId();
    }
}
