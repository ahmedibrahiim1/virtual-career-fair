<?php

/**
 * Design Pattern #3: OBSERVER
 * When a queue/session event happens, all registered observers
 * (EmailNotifier, WebNotifier, SMSNotifier) get notified automatically.
 */

// Observer Interface
interface Observer
{
    public function update(string $event, array $data): void;
}

// Subject Interface
interface Subject
{
    public function attach(Observer $observer): void;
    public function detach(Observer $observer): void;
    public function notify(string $event, array $data): void;
}

// ---------------------------------------------------------------
// Concrete Observers
// ---------------------------------------------------------------

class WebNotifier implements Observer
{
    public function update(string $event, array $data): void
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, title, message, type, priority, channel)
            VALUES (:user_id, :title, :message, :type, :priority, 'web')
        ");
        [$title, $message, $type, $priority] = self::buildContent($event, $data);
        $stmt->execute([
            ':user_id'  => $data['user_id'],
            ':title'    => $title,
            ':message'  => $message,
            ':type'     => $type,
            ':priority' => $priority,
        ]);
    }

    private static function buildContent(string $event, array $data): array
    {
        return match ($event) {
            'queue_joined'    => ['Queue Joined',       "You joined the queue for {$data['company']}. Position: #{$data['position']}", 'info',    'medium'],
            'session_started' => ['Session Started',    "Your session with {$data['company']} has started! You have " . DEFAULT_CHAT_MINUTES . " minutes.", 'success', 'high'],
            'session_warning' => ['Session Ending Soon', "Your session ends in 1 minute.", 'warning', 'high'],
            'session_ended'   => ['Session Ended',      "Your session with {$data['company']} has ended.", 'info',    'low'],
            'queue_updated'   => ['Queue Update',       "You are now #{$data['position']} in the queue for {$data['company']}.", 'info',    'low'],
            'interview_invite' => ['Interview Invitation', "You received an interview invitation from {$data['company']}.", 'success', 'high'],
            'blacklisted'     => ['Account Suspended',  "Your account has been suspended. Contact admin for details.", 'error',   'high'],
            default           => ['Notification',        $data['message'] ?? 'You have a new notification.', 'info', 'low'],
        };
    }
}

class EmailNotifier implements Observer
{
    public function update(string $event, array $data): void
    {
        // In production: use PHPMailer or SMTP
        // Here we log to DB for demo purposes
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, title, message, type, priority, channel)
            VALUES (:user_id, :title, :message, 'info', 'medium', 'email')
        ");
        $stmt->execute([
            ':user_id' => $data['user_id'],
            ':title'   => "[Email] " . ucfirst(str_replace('_', ' ', $event)),
            ':message' => $data['email_body'] ?? "Event: {$event}",
        ]);
        // TODO: mail($data['email'], $subject, $body);
    }
}

class AuditLogger implements Observer
{
    public function update(string $event, array $data): void
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address)
            VALUES (:user_id, :action, :entity_type, :entity_id, :ip)
        ");
        $stmt->execute([
            ':user_id'     => $data['user_id']     ?? null,
            ':action'      => $event,
            ':entity_type' => $data['entity_type'] ?? null,
            ':entity_id'   => $data['entity_id']   ?? null,
            ':ip'          => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);
    }
}

// ---------------------------------------------------------------
// Concrete Subject: EventDispatcher
// ---------------------------------------------------------------

class EventDispatcher implements Subject
{
    private static ?EventDispatcher $instance = null;
    private array $observers = [];

    private function __construct()
    {
        // Auto-attach default observers
        $this->attach(new WebNotifier());
        $this->attach(new EmailNotifier());
        $this->attach(new AuditLogger());
    }

    public static function getInstance(): EventDispatcher
    {
        if (self::$instance === null) {
            self::$instance = new EventDispatcher();
        }
        return self::$instance;
    }

    public function attach(Observer $observer): void
    {
        $this->observers[] = $observer;
    }

    public function detach(Observer $observer): void
    {
        $this->observers = array_filter(
            $this->observers,
            fn($o) => $o !== $observer
        );
    }

    public function notify(string $event, array $data): void
    {
        foreach ($this->observers as $observer) {
            try {
                $observer->update($event, $data);
            } catch (Exception $e) {
                error_log("Observer error [{$event}]: " . $e->getMessage());
            }
        }
    }
}
