<?php

class AuthController
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const MAX_IP_LOGIN_ATTEMPTS = 20;

    private PDO $db;

    public function __construct()
    {
        require_once __DIR__ . '/../../config/database.php';

        $database = new Database();
        $this->db = $database->connect();
    }

    public function login(string $email, string $password, string $expectedRole): bool
    {
        if (
            !in_array($expectedRole, ['client', 'admin'], true)
            || $this->isLoginRateLimited($email)
        ) {
            return false;
        }

        $sql = "SELECT user_id, username, email, password_hash, role, account_status
                FROM users
                WHERE email = :email
                LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'email' => trim($email)
        ]);

        $user = $stmt->fetch();

        if (
            !$user
            || !password_verify($password, $user['password_hash'])
            || $user['role'] !== $expectedRole
            || $user['account_status'] !== 'active'
        ) {
            $this->recordFailedLoginAttempt($email);
            return false;
        }

        $this->clearAccountRateLimit($email);

        session_regenerate_id(true);

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['full_name'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['account_status_checked_at'] = time();

        return true;
    }

    public function changePassword(
        int $userId,
        string $currentPassword,
        string $newPassword
    ): bool {
        $stmt = $this->db->prepare(
            "SELECT password_hash FROM users
             WHERE user_id = :user_id AND role = 'client'
               AND account_status = 'active'
             LIMIT 1"
        );
        $stmt->execute(['user_id' => $userId]);
        $currentHash = $stmt->fetchColumn();

        if (!is_string($currentHash) || !password_verify($currentPassword, $currentHash)) {
            return false;
        }

        require_once __DIR__ . '/../Models/AuditLog.php';
        $this->db->beginTransaction();
        try {
            $update = $this->db->prepare(
                "UPDATE users SET password_hash = :new_hash
                 WHERE user_id = :user_id AND role = 'client'
                   AND account_status = 'active' AND password_hash = :current_hash"
            );
            $update->execute([
                'new_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                'user_id' => $userId,
                'current_hash' => $currentHash,
            ]);
            if ($update->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            AuditLog::record($this->db, 'account.password_changed', 'user', $userId);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function isLoginRateLimited(string $email): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM login_rate_limits
             WHERE bucket_type = :bucket_type
               AND identifier_hash = :identifier_hash
               AND locked_until > CURRENT_TIMESTAMP
             LIMIT 1'
        );
        foreach ($this->loginRateLimitBuckets($email) as $bucket) {
            $stmt->execute([
                'bucket_type' => $bucket['type'],
                'identifier_hash' => $bucket['hash'],
            ]);
            if ($stmt->fetchColumn()) {
                return true;
            }
        }

        return false;
    }

    private function recordFailedLoginAttempt(string $email): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO login_rate_limits
                    (bucket_type, identifier_hash, attempt_count, window_started_at, locked_until)
                 VALUES
                    (:bucket_type, :identifier_hash, 1, CURRENT_TIMESTAMP, NULL)
                 ON DUPLICATE KEY UPDATE
                    locked_until = CASE
                        WHEN window_started_at <= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE)
                            THEN NULL
                        WHEN attempt_count + 1 >= :max_attempts
                            THEN DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE)
                        ELSE locked_until
                    END,
                    attempt_count = CASE
                        WHEN window_started_at <= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE)
                            THEN 1
                        ELSE attempt_count + 1
                    END,
                    window_started_at = CASE
                        WHEN window_started_at <= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE)
                            THEN CURRENT_TIMESTAMP
                        ELSE window_started_at
                    END'
            );

            foreach ($this->loginRateLimitBuckets($email) as $bucket) {
                $stmt->execute([
                    'bucket_type' => $bucket['type'],
                    'identifier_hash' => $bucket['hash'],
                    'max_attempts' => $bucket['max_attempts'],
                ]);
            }

            $this->db->commit();
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        if (random_int(1, 100) === 1) {
            $this->db->exec(
                'DELETE FROM login_rate_limits
                 WHERE window_started_at < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 1 DAY)'
            );
        }
    }

    private function clearAccountRateLimit(string $email): void
    {
        $buckets = $this->loginRateLimitBuckets($email);
        $stmt = $this->db->prepare(
            "DELETE FROM login_rate_limits
             WHERE bucket_type = 'account_ip' AND identifier_hash = :identifier_hash"
        );
        $stmt->execute(['identifier_hash' => $buckets[0]['hash']]);
    }

    private function loginRateLimitBuckets(string $email): array
    {
        $remoteIp = filter_var(
            $_SERVER['REMOTE_ADDR'] ?? '',
            FILTER_VALIDATE_IP
        );
        $ip = $remoteIp === false ? 'unknown' : $remoteIp;
        $normalizedEmail = strtolower(trim($email));

        return [
            [
                'type' => 'account_ip',
                'hash' => hash('sha256', "account_ip\0" . $normalizedEmail . "\0" . $ip),
                'max_attempts' => self::MAX_LOGIN_ATTEMPTS,
            ],
            [
                'type' => 'ip',
                'hash' => hash('sha256', "ip\0" . $ip),
                'max_attempts' => self::MAX_IP_LOGIN_ATTEMPTS,
            ],
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }
}
