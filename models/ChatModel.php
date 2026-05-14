<?php
require_once ROOT_PATH . '/core/Model.php';

class ChatModel extends Model
{
    protected string $table = 'chat_sessions';

    public function __construct()
    {
        parent::__construct();
        $this->autoCloseExpiredSessions();
    }

    private function autoCloseExpiredSessions(): void
    {
        $expired = $this->raw("
            SELECT id, queue_entry_id FROM chat_sessions 
            WHERE status IN ('active', 'extended') 
              AND TIMESTAMPDIFF(MINUTE, started_at, NOW()) >= duration_minutes
        ");
        foreach ($expired as $session) {
            $this->update((int)$session['id'], ['status' => 'completed', 'ended_at' => date('Y-m-d H:i:s')]);
            $this->db->prepare("UPDATE queue_entries SET status='completed', completed_at=NOW() WHERE id=:qid")
                 ->execute([':qid' => $session['queue_entry_id']]);
        }
    }


    public function startSession(int $queueEntryId, int $studentId, int $recruiterId, int $boothId): int
    {
        return $this->insert([
            'queue_entry_id' => $queueEntryId,
            'student_id'     => $studentId,
            'recruiter_id'   => $recruiterId,
            'booth_id'       => $boothId,
            'duration_minutes' => DEFAULT_CHAT_MINUTES,
            'status'         => 'active',
        ]);
    }

    public function endSession(int $sessionId): bool
    {
        return $this->update($sessionId, ['status' => 'completed', 'ended_at' => date('Y-m-d H:i:s')]);
    }

    public function extendSession(int $sessionId): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare(
            "UPDATE chat_sessions SET duration_minutes = duration_minutes + :ext, status='extended' WHERE id=:id"
        );
        return $stmt->execute([':ext' => EXTENSION_MINUTES, ':id' => $sessionId]);
    }

    public function sendMessage(int $sessionId, int $senderId, string $message, string $type = 'text', ?string $filePath = null): int
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO chat_messages (session_id, sender_id, message, message_type, file_path)
            VALUES (:session_id, :sender_id, :message, :type, :file_path)
        ");
        $stmt->execute([
            ':session_id' => $sessionId,
            ':sender_id'  => $senderId,
            ':message'    => $message,
            ':type'       => $type,
            ':file_path'  => $filePath,
        ]);
        return (int) $db->lastInsertId();
    }

    public function getMessages(int $sessionId): array
    {
        return $this->raw("
            SELECT m.*, u.full_name, u.role
            FROM chat_messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.session_id = :sid
            ORDER BY m.sent_at ASC
        ", [':sid' => $sessionId]);
    }

    public function getActiveSession(int $boothId): ?array
    {
        $res = $this->raw("
            SELECT cs.*, u_s.full_name AS student_name, u_r.full_name AS recruiter_name,
                   TIMESTAMPDIFF(SECOND, cs.started_at, NOW()) AS elapsed_seconds,
                   (cs.duration_minutes * 60) AS total_seconds
            FROM chat_sessions cs
            JOIN students s ON cs.student_id = s.id
            JOIN users u_s ON s.user_id = u_s.id
            JOIN recruiters r ON cs.recruiter_id = r.id
            JOIN users u_r ON r.user_id = u_r.id
            WHERE cs.booth_id = :b AND cs.status IN ('active','extended')
            LIMIT 1
        ", [':b' => $boothId]);
        return $res[0] ?? null;
    }

    public function getSessionHistory(int $userId, string $role): array
    {
        $joinCol = $role === 'student' ? 's.user_id' : 'r.user_id';
        return $this->raw("
            SELECT cs.*, u_s.full_name AS student_name, c.name AS company_name,
                   cs.duration_minutes, cs.started_at, cs.ended_at
            FROM chat_sessions cs
            JOIN students s ON cs.student_id = s.id
            JOIN users u_s ON s.user_id = u_s.id
            JOIN recruiters r ON cs.recruiter_id = r.id
            JOIN companies c ON r.company_id = c.id
            WHERE {$joinCol} = :uid
            ORDER BY cs.started_at DESC
        ", [':uid' => $userId]);
    }

    public function rateCandidate(int $sessionId, int $recruiterId, int $studentId, array $scores, string $notes, bool $flagFollowup): int
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO candidate_ratings
            (session_id, recruiter_id, student_id, communication_score, technical_score, culture_fit_score, overall_score, notes, is_flagged_followup)
            VALUES (:sid, :rid, :stid, :comm, :tech, :cult, :overall, :notes, :flag)
        ");
        $stmt->execute([
            ':sid'     => $sessionId,
            ':rid'     => $recruiterId,
            ':stid'    => $studentId,
            ':comm'    => $scores['communication'],
            ':tech'    => $scores['technical'],
            ':cult'    => $scores['culture_fit'],
            ':overall' => $scores['overall'],
            ':notes'   => $notes,
            ':flag'    => $flagFollowup ? 1 : 0,
        ]);
        return (int) $db->lastInsertId();
    }

    public function getStudentRatings(int $studentId): array
    {
        return $this->raw("
            SELECT cr.*, u.full_name AS recruiter_name, c.name AS company_name
            FROM candidate_ratings cr
            JOIN recruiters r ON cr.recruiter_id = r.id
            JOIN users u ON r.user_id = u.id
            JOIN companies c ON r.company_id = c.id
            WHERE cr.student_id = :sid
        ", [':sid' => $studentId]);
    }
}
