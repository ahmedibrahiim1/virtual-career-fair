<?php
require_once ROOT_PATH . '/core/Model.php';

class FairEventModel extends Model
{
    protected string $table = 'fair_events';

    public function getActive(): array
    {
        return $this->where('status', 'active');
    }

    public function getUpcoming(): array
    {
        return $this->where('status', 'upcoming');
    }

    public function getWithBooths(int $eventId): ?array
    {
        $event = $this->find($eventId);
        if (!$event) return null;
        $event['booths'] = $this->raw("
            SELECT b.*, c.name AS company_name, c.logo, c.industry, b.sponsorship_tier
            FROM booths b JOIN companies c ON b.company_id = c.id
            WHERE b.fair_event_id = :id ORDER BY b.sponsorship_tier ASC
        ", [':id' => $eventId]);
        return $event;
    }

    public function updateStatus(int $eventId, string $status): bool
    {
        return $this->update($eventId, ['status' => $status]);
    }
}
