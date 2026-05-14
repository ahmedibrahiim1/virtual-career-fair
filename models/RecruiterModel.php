<?php
require_once ROOT_PATH . '/core/Model.php';

class RecruiterModel extends Model
{
    protected string $table = 'recruiters';

    public function findByUserId(int $userId): ?array
    {
        return $this->firstWhere('user_id', $userId);
    }

    public function getWithCompany(int $recruiterId): ?array
    {
        $rows = $this->raw("
            SELECT r.*, u.full_name, u.email, c.name AS company_name, c.industry
            FROM recruiters r
            JOIN users u ON r.user_id = u.id
            LEFT JOIN companies c ON r.company_id = c.id
            WHERE r.id = :id LIMIT 1
        ", [':id' => $recruiterId]);
        return $rows[0] ?? null;
    }

    public function setAvailability(int $recruiterId, bool $available): bool
    {
        return $this->update($recruiterId, ['is_available' => $available]);
    }

    // Interview Invitations
    public function sendInvitation(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO interview_invitations (recruiter_id, student_id, proposed_datetime, location_or_link)
            VALUES (:recruiter_id, :student_id, :proposed_datetime, :location_or_link)
        ");
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function getInvitations(int $recruiterId): array
    {
        return $this->raw("
            SELECT ii.*, u.full_name AS student_name, s.major
            FROM interview_invitations ii
            JOIN students s ON ii.student_id = s.id
            JOIN users u ON s.user_id = u.id
            WHERE ii.recruiter_id = :id ORDER BY ii.created_at DESC
        ", [':id' => $recruiterId]);
    }

    public function updateInvitationStatus(int $invId, string $status): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE interview_invitations SET status = :status WHERE id = :id"
        );
        return $stmt->execute([':status' => $status, ':id' => $invId]);
    }

    // Recruiter Notes
    public function addNote(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO recruiter_notes (recruiter_id, student_id, company_id, note)
            VALUES (:recruiter_id, :student_id, :company_id, :note)
        ");
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function getNotes(int $recruiterId, int $studentId): array
    {
        return $this->raw("
            SELECT * FROM recruiter_notes
            WHERE recruiter_id = :r AND student_id = :s
            ORDER BY created_at DESC
        ", [':r' => $recruiterId, ':s' => $studentId]);
    }
}
