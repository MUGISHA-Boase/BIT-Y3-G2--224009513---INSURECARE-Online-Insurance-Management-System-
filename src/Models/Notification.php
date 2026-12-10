<?php

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/AuditLog.php';

class Notification
{
    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->connect();
    }

    public static function createForAdmins(
        PDO $db,
        string $eventType,
        string $title,
        string $message,
        string $link
    ): void {
        $stmt = $db->prepare(
            "INSERT INTO notifications
                (recipient_user_id, event_type, title, message, link)
             SELECT user_id, :event_type, :title, :message, :link
             FROM users
             WHERE role = 'admin'"
        );
        $stmt->execute([
            'event_type' => $eventType,
            'title' => $title,
            'message' => $message,
            'link' => $link
        ]);
        if ($stmt->rowCount() > 0) {
            AuditLog::record($db, 'notification.dispatched', 'notification', null, [
                'event_type' => $eventType,
                'recipient_count' => $stmt->rowCount(),
            ]);
        }
    }

    public static function createForUser(
        PDO $db,
        int $userId,
        string $eventType,
        string $title,
        string $message,
        string $link
    ): void {
        $stmt = $db->prepare(
            "INSERT INTO notifications
                (recipient_user_id, event_type, title, message, link)
             SELECT user_id, :event_type, :title, :message, :link
             FROM users
             WHERE user_id = :user_id AND role = 'client'"
        );
        $stmt->execute([
            'event_type' => $eventType,
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'user_id' => $userId
        ]);
        if ($stmt->rowCount() > 0) {
            AuditLog::record($db, 'notification.dispatched', 'notification', (int) $db->lastInsertId(), [
                'event_type' => $eventType,
            ]);
        }
    }

    public function getForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT notification_id, event_type, title, message, link,
                    created_at, read_at
             FROM notifications
             WHERE recipient_user_id = :user_id
             ORDER BY created_at DESC, notification_id DESC
             LIMIT 50'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countUnread(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM notifications
             WHERE recipient_user_id = :user_id AND read_at IS NULL'
        );
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    public function markRead(int $notificationId, int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE notifications
                 SET read_at = CURRENT_TIMESTAMP
                 WHERE notification_id = :notification_id
                   AND recipient_user_id = :user_id
                   AND read_at IS NULL'
            );
            $stmt->execute([
                'notification_id' => $notificationId,
                'user_id' => $userId
            ]);

            if ($stmt->rowCount() < 1) {
                $this->db->rollBack();
                return false;
            }
            AuditLog::record($this->db, 'notification.read', 'notification', $notificationId);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function markAllRead(int $userId): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE notifications
                 SET read_at = CURRENT_TIMESTAMP
                 WHERE recipient_user_id = :user_id AND read_at IS NULL'
            );
            $stmt->execute(['user_id' => $userId]);

            $count = $stmt->rowCount();
            if ($count > 0) {
                AuditLog::record($this->db, 'notification.read_all', 'notifications', null, [
                    'count' => $count,
                ]);
            }
            $this->db->commit();
            return $count;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
