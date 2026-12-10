<?php

require_once dirname(__DIR__, 2) . '/config/database.php';

class AuditLog
{
    public static function record(
        PDO $db,
        string $action,
        string $entityType,
        int|string|null $entityId = null,
        array $details = []
    ): void {
        $actorId = filter_var(
            $_SESSION['user_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $role = is_string($_SESSION['role'] ?? null)
            ? $_SESSION['role']
            : 'system';
        $remoteIp = filter_var(
            $_SERVER['REMOTE_ADDR'] ?? '',
            FILTER_VALIDATE_IP
        );
        $json = $details === []
            ? null
            : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($details !== [] && $json === false) {
            throw new RuntimeException('Unable to encode audit details.');
        }

        $stmt = $db->prepare(
            'INSERT INTO audit_logs
                (actor_user_id, actor_role, action, entity_type, entity_id, details, ip_address)
             VALUES
                (:actor_user_id, :actor_role, :action, :entity_type, :entity_id, :details, :ip_address)'
        );
        $stmt->execute([
            'actor_user_id' => $actorId === false ? null : $actorId,
            'actor_role' => $role,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId === null ? null : (string) $entityId,
            'details' => $json,
            'ip_address' => $remoteIp === false ? null : $remoteIp,
        ]);
    }

    public function recent(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $stmt = $this->db()->query(
            'SELECT al.audit_id, al.actor_user_id, al.actor_role, al.action,
                    al.entity_type, al.entity_id, al.details, al.ip_address,
                    al.created_at, u.username AS actor_name
             FROM audit_logs al
             LEFT JOIN users u ON u.user_id = al.actor_user_id
             ORDER BY al.audit_id DESC
             LIMIT ' . $limit
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function db(): PDO
    {
        return (new Database())->connect();
    }
}
