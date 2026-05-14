<?php
require_once ROOT_PATH . '/core/Model.php';

class ResumeModel extends Model
{
    protected string $table = 'resumes';

    public function getByStudent(int $studentId): array
    {
        return $this->raw(
            "SELECT * FROM resumes WHERE student_id = :id AND is_active = 1 ORDER BY created_at DESC",
            [':id' => $studentId]
        );
    }

    public function softDelete(int $resumeId): bool
    {
        return $this->update($resumeId, ['is_active' => false]);
    }

    // Booth Resume Assignments
    public function assignToBooth(int $studentId, int $boothId, int $resumeId): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO booth_resume_assignments (student_id, booth_id, resume_id)
            VALUES (:student_id, :booth_id, :resume_id)
            ON DUPLICATE KEY UPDATE resume_id = :resume_id2, assigned_at = NOW()
        ");
        return $stmt->execute([
            ':student_id' => $studentId,
            ':booth_id'   => $boothId,
            ':resume_id'  => $resumeId,
            ':resume_id2' => $resumeId,
        ]);
    }

    public function getAssignedResume(int $studentId, int $boothId): ?array
    {
        $rows = $this->raw("
            SELECT r.* FROM booth_resume_assignments bra
            JOIN resumes r ON bra.resume_id = r.id
            WHERE bra.student_id = :s AND bra.booth_id = :b LIMIT 1
        ", [':s' => $studentId, ':b' => $boothId]);
        return $rows[0] ?? null;
    }
}
