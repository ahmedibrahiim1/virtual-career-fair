<?php
require_once ROOT_PATH . '/core/Model.php';

class RatingModel extends Model
{
    protected string $table = 'candidate_ratings';

    // Candidate Ratings
    public function rateCandidate(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO candidate_ratings
            (session_id, recruiter_id, student_id, communication_score, technical_score, culture_fit_score, overall_score, notes, is_flagged_followup)
            VALUES (:session_id, :recruiter_id, :student_id, :communication_score, :technical_score, :culture_fit_score, :overall_score, :notes, :is_flagged_followup)
        ");
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function getBySession(int $sessionId): ?array
    {
        $rows = $this->raw(
            "SELECT * FROM candidate_ratings WHERE session_id = :id LIMIT 1",
            [':id' => $sessionId]
        );
        return $rows[0] ?? null;
    }

    public function getTopCandidates(int $companyId, int $limit = 10): array
    {
        return $this->raw("
            SELECT s.id AS student_id, u.full_name, s.major, s.gpa,
                   AVG(cr.overall_score) AS avg_score,
                   COUNT(cr.id) AS session_count,
                   MAX(cr.is_flagged_followup) AS flagged
            FROM candidate_ratings cr
            JOIN students s ON cr.student_id = s.id
            JOIN users u ON s.user_id = u.id
            JOIN chat_sessions cs ON cr.session_id = cs.id
            JOIN booths b ON cs.booth_id = b.id
            WHERE b.company_id = :company_id
            GROUP BY cr.student_id
            ORDER BY avg_score DESC LIMIT :lim
        ", [':company_id' => $companyId, ':lim' => $limit]);
    }

    // Student Feedback
    public function submitFeedback(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO student_feedback (session_id, student_id, rating, comments)
            VALUES (:session_id, :student_id, :rating, :comments)
        ");
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    public function getFeedbackBySession(int $sessionId): ?array
    {
        $rows = $this->raw(
            "SELECT * FROM student_feedback WHERE session_id = :id LIMIT 1",
            [':id' => $sessionId]
        );
        return $rows[0] ?? null;
    }
}
