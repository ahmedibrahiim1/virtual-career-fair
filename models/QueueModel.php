<?php
require_once ROOT_PATH . '/core/Model.php';

class QueueModel extends Model
{
    protected string $table = 'queue_entries';

    public function joinQueue(int $boothId, int $studentId): array
    {
        // Check if already in queue
        $existing = $this->raw(
            "SELECT * FROM queue_entries WHERE booth_id=:b AND student_id=:s AND status IN ('waiting','in_session')",
            [':b' => $boothId, ':s' => $studentId]
        );
        if ($existing) return ['success' => false, 'message' => 'You are already in this queue.'];

        // Check capacity
        $booth = $this->raw("SELECT * FROM booths WHERE id=:id", [':id' => $boothId])[0] ?? null;
        if (!$booth || $booth['queue_status'] !== 'open') {
            return ['success' => false, 'message' => 'Queue is not accepting entries right now.'];
        }
        $count = $this->getQueueCount($boothId);
        if ($count >= $booth['max_queue_capacity']) {
            return ['success' => false, 'message' => 'Queue is full. Please try again later.'];
        }

        $position = $count + 1;
        $id = $this->insert([
            'booth_id'   => $boothId,
            'student_id' => $studentId,
            'position'   => $position,
            'status'     => 'waiting',
        ]);
        return ['success' => true, 'position' => $position, 'entry_id' => $id];
    }

    public function leaveQueue(int $boothId, int $studentId): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare(
            "UPDATE queue_entries SET status='left' WHERE booth_id=:b AND student_id=:s AND status='waiting'"
        );
        $stmt->execute([':b' => $boothId, ':s' => $studentId]);
        $this->reorderQueue($boothId);
        return $stmt->rowCount() > 0;
    }

    public function getQueueCount(int $boothId): int
    {
        $res = $this->raw(
            "SELECT COUNT(*) AS cnt FROM queue_entries WHERE booth_id=:b AND status='waiting'",
            [':b' => $boothId]
        );
        return (int)($res[0]['cnt'] ?? 0);
    }

    public function getQueue(int $boothId): array
    {
        return $this->raw("
            SELECT q.*, u.full_name, s.university_id, s.major, s.gpa
            FROM queue_entries q
            JOIN students s ON q.student_id = s.id
            JOIN users u ON s.user_id = u.id
            WHERE q.booth_id = :b AND q.status = 'waiting'
            ORDER BY q.position ASC
        ", [':b' => $boothId]);
    }

    public function getNextInQueue(int $boothId): ?array
    {
        $res = $this->raw("
            SELECT q.*, u.full_name, s.university_id
            FROM queue_entries q
            JOIN students s ON q.student_id = s.id
            JOIN users u ON s.user_id = u.id
            WHERE q.booth_id = :b AND q.status = 'waiting'
            ORDER BY q.position ASC LIMIT 1
        ", [':b' => $boothId]);
        return $res[0] ?? null;
    }

    public function startSession(int $queueEntryId): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare(
            "UPDATE queue_entries SET status='in_session', session_started_at=NOW() WHERE id=:id"
        );
        return $stmt->execute([':id' => $queueEntryId]);
    }

    public function completeSession(int $queueEntryId): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare(
            "UPDATE queue_entries SET status='completed', completed_at=NOW() WHERE id=:id"
        );
        $ok = $stmt->execute([':id' => $queueEntryId]);
        // Reorder queue
        $entry = $this->find($queueEntryId);
        if ($entry) $this->reorderQueue($entry['booth_id']);
        return $ok;
    }

    public function promoteToPriority(int $queueEntryId): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE queue_entries SET status='priority', position=0 WHERE id=:id");
        return $stmt->execute([':id' => $queueEntryId]);
    }

    private function reorderQueue(int $boothId): void
    {
        $db = Database::getInstance()->getConnection();
        $entries = $this->raw(
            "SELECT id FROM queue_entries WHERE booth_id=:b AND status='waiting' ORDER BY position ASC",
            [':b' => $boothId]
        );
        foreach ($entries as $i => $entry) {
            $db->prepare("UPDATE queue_entries SET position=:pos WHERE id=:id")
                ->execute([':pos' => $i + 1, ':id' => $entry['id']]);
        }
    }

    public function getStudentPosition(int $boothId, int $studentId): int
    {
        $res = $this->raw(
            "SELECT position FROM queue_entries WHERE booth_id=:b AND student_id=:s AND status='waiting'",
            [':b' => $boothId, ':s' => $studentId]
        );
        return (int)($res[0]['position'] ?? 0);
    }

    public function getStudentQueues(int $studentId): array
    {
        return $this->raw("
            SELECT q.*, b.queue_status, c.name AS company_name, fe.title AS fair_title
            FROM queue_entries q
            JOIN booths b ON q.booth_id = b.id
            JOIN companies c ON b.company_id = c.id
            JOIN fair_events fe ON b.fair_event_id = fe.id
            WHERE q.student_id = :s AND q.status IN ('waiting','in_session')
            ORDER BY q.joined_at DESC
        ", [':s' => $studentId]);
    }
}
