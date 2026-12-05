<?php

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/AuditLog.php';

class Client
{
    private PDO $db;

    public function __construct()
    {$database = new Database();
$this->db = $database->connect();
    }

    // Get all clients
    public function getAll(): array
    {
        $sql = "SELECT c.*, u.email AS email FROM clients c
                INNER JOIN users u ON u.user_id = c.user_id
                WHERE u.role = 'client'
                ORDER BY c.full_name ASC, c.client_id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get one client by ID
    public function getById(int $id): array|false
    {
        $sql = "SELECT c.*, u.email AS email FROM clients c
                INNER JOIN users u ON u.user_id = c.user_id
                WHERE c.client_id = :id
                  AND u.role = 'client'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Create a new client
    public function create(array $data): bool
    {
        $this->db->beginTransaction();
        try {
            $userStmt = $this->db->prepare(
                "INSERT INTO users (username, email, password_hash, role)
                 VALUES (:username, :email, :password_hash, 'client')"
            );
            $userStmt->execute([
                'username' => $data['full_name'],
                'email' => $data['email'],
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            ]);
            $userId = (int) $this->db->lastInsertId();

            $profileStmt = $this->db->prepare(
                'INSERT INTO clients
                (full_name, national_id, phone, user_id)
                 VALUES (:full_name, :national_id, :phone, :user_id)'
            );
            $profileStmt->execute([
                'full_name' => $data['full_name'],
                'national_id' => $data['national_id'],
                'phone' => $data['phone'],
                'user_id' => $userId,
            ]);

            $clientId = (int) $this->db->lastInsertId();
            AuditLog::record($this->db, 'client.account_created', 'user', $userId, [
                'role' => 'client',
            ]);
            AuditLog::record($this->db, 'client.created', 'client', $clientId, [
                'user_id' => $userId,
            ]);
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // Update an existing client
    public function update(int $id, array $data): bool
    {
        $this->db->beginTransaction();
        try {
            $accountStmt = $this->db->prepare(
                "SELECT c.user_id
                 FROM clients c
                 INNER JOIN users u ON u.user_id = c.user_id
                 WHERE c.client_id = :id AND u.role = 'client'
                 FOR UPDATE"
            );
            $accountStmt->execute(['id' => $id]);
            $userId = $accountStmt->fetchColumn();
            if ($userId === false) {
                $this->db->rollBack();
                return false;
            }

            $userStmt = $this->db->prepare(
                "UPDATE users SET username = :username, email = :email
                 WHERE user_id = :user_id AND role = 'client'"
            );
            $userStmt->execute([
                'username' => $data['full_name'],
                'email' => $data['email'],
                'user_id' => $userId,
            ]);

            $profileStmt = $this->db->prepare(
                'UPDATE clients SET full_name = :full_name,
                 national_id = :national_id, phone = :phone
                 WHERE client_id = :id AND user_id = :user_id'
            );
            $profileStmt->execute([
                'full_name' => $data['full_name'],
                'national_id' => $data['national_id'],
                'phone' => $data['phone'],
                'id' => $id,
                'user_id' => $userId,
            ]);

            AuditLog::record($this->db, 'client.updated', 'client', $id, [
                'user_id' => (int) $userId,
            ]);
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // Delete a client
    public function delete(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $accountStmt = $this->db->prepare(
                "SELECT c.user_id
                 FROM clients c
                 INNER JOIN users u ON u.user_id = c.user_id
                 WHERE c.client_id = :id AND u.role = 'client'
                 FOR UPDATE"
            );
            $accountStmt->execute(['id' => $id]);
            $userId = $accountStmt->fetchColumn();
            if ($userId === false) {
                $this->db->rollBack();
                return false;
            }

            AuditLog::record($this->db, 'client.deleted', 'client', $id, [
                'user_id' => (int) $userId,
            ]);
            $profileStmt = $this->db->prepare(
                'DELETE FROM clients WHERE client_id = :id AND user_id = :user_id'
            );
            $profileStmt->execute(['id' => $id, 'user_id' => $userId]);

            $userStmt = $this->db->prepare(
                "DELETE FROM users WHERE user_id = :user_id AND role = 'client'"
            );
            $userStmt->execute(['user_id' => $userId]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // Search clients
    public function search(string $keyword): array
    {
        $sql =         "SELECT c.*, u.email AS email FROM clients c
                INNER JOIN users u ON u.user_id = c.user_id
                WHERE u.role = 'client'
                  AND (c.full_name LIKE :keyword
                   OR c.national_id LIKE :keyword
                   OR u.email LIKE :keyword
                   OR c.phone LIKE :keyword)
                ORDER BY c.full_name ASC, c.client_id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'keyword' => '%' . $keyword . '%'
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByUserId(int $userId): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, u.username, u.email AS account_email
             FROM clients c
             INNER JOIN users u ON u.user_id = c.user_id
             WHERE c.user_id = :user_id AND u.role = \'client\'
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateProfile(int $userId, array $data): bool
    {
        $this->db->beginTransaction();
        try {
            $client = $this->getByUserId($userId);
            $clientId = 0;
            $auditAction = 'client.profile_created';
            if (!$client) {
                $profileStmt = $this->db->prepare(
                    'INSERT INTO clients (full_name, national_id, phone, date_of_birth, user_id)
                     VALUES (:full_name, :national_id, :phone, :date_of_birth, :user_id)'
                );
                $profileStmt->execute([
                    'full_name' => $data['full_name'],
                    'national_id' => $data['national_id'],
                    'phone' => $data['phone'],
                    'date_of_birth' => $data['date_of_birth'] !== '' ? $data['date_of_birth'] : null,
                    'user_id' => $userId
                ]);
                $clientId = (int) $this->db->lastInsertId();
            } else {
                $clientStmt = $this->db->prepare(
                    'UPDATE clients SET full_name = :full_name,
                     national_id = :national_id, phone = :phone,
                     date_of_birth = :date_of_birth
                     WHERE user_id = :user_id'
                );
                $clientStmt->execute([
                    'full_name' => $data['full_name'],
                    'national_id' => $data['national_id'],
                    'phone' => $data['phone'],
                    'date_of_birth' => $data['date_of_birth'] !== '' ? $data['date_of_birth'] : null,
                    'user_id' => $userId
                ]);
                $clientId = (int) $client['client_id'];
                $auditAction = 'client.profile_updated';
            }
            $userStmt = $this->db->prepare(
                'UPDATE users SET username = :username, email = :email
                 WHERE user_id = :user_id'
            );
            $userStmt->execute([
                'username' => $data['full_name'],
                'email' => $data['email'],
                'user_id' => $userId
            ]);

            $roleStmt = $this->db->prepare(
                'SELECT role FROM users WHERE user_id = :user_id'
            );
            $roleStmt->execute(['user_id' => $userId]);
            if ($roleStmt->fetchColumn() === 'client') {
                Notification::createForAdmins(
                    $this->db,
                    'client_profile_updated',
                    'Client profile updated',
                    $data['full_name'] . ' updated their profile.',
                    'index.php?page=admin-clients'
                );
            }

            AuditLog::record($this->db, $auditAction, 'client', $clientId, [
                'user_id' => $userId,
            ]);
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

}
