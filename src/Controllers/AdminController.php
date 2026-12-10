<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Models/AuditLog.php';

class AdminController
{
    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function isMainAdmin(): bool
    {
        $stmt = $this->db->query(
            "SELECT user_id
             FROM users
             WHERE role = 'admin'
             ORDER BY user_id ASC
             LIMIT 1"
        );
        $mainAdminId = $stmt->fetchColumn();

        return $mainAdminId !== false
            && (int) $mainAdminId === (int) ($_SESSION['user_id'] ?? 0);
    }

    private function requireMainAdmin(): void
    {
        if ($this->isMainAdmin()) {
            return;
        }

        http_response_code(403);
        require __DIR__ . '/../Views/auth/forbidden.php';
        exit;
    }

    public function users(): void
    {
        $search = trim($_GET['search'] ?? '');
        $users = $this->findUsers('');
        $initialSearchIds = $search === ''
            ? null
            : array_fill_keys(
                array_map('strval', $this->searchUserIds($search)),
                true
            );

        require __DIR__ . '/../Views/admin/users.php';
    }

    public function searchUserIds(string $keyword): array
    {
        return array_map(
            static fn(array $user): int => (int) $user['user_id'],
            $this->findUsers($keyword)
        );
    }

    private function findUsers(string $search): array
    {
        $sql = 'SELECT u.user_id, u.username, u.email, u.role, u.account_status, u.created_at,
                       c.national_id, c.phone
                FROM users u
                INNER JOIN clients c ON c.user_id = u.user_id
                WHERE u.role = :role';
        $params = ['role' => 'client'];

        if ($search !== '') {
            $sql .= ' AND (u.username LIKE :search OR u.email LIKE :search
                           OR c.national_id LIKE :search OR c.phone LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY u.user_id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createUser(): void
    {
        require __DIR__ . '/../Views/admin/user_create.php';
    }

    public function storeUser(): void
    {
        $data = $this->getFormData(true);
        $errors = $this->validateUser($data, true, true);

        if ($errors) {
            unset($data['password'], $data['confirm_password']);
            $_SESSION['admin_user_errors'] = $errors;
            $_SESSION['admin_user_old'] = $data;
            $this->redirect('index.php?page=admin-create-client');
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                'INSERT INTO users (username, email, password_hash, role)
                 VALUES (:username, :email, :password_hash, :role)'
            );
            $stmt->execute([
                'username' => $data['username'],
                'email' => $data['email'],
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'role' => 'client'
            ]);
            $userId = (int) $this->db->lastInsertId();
            $profile = $this->db->prepare(
                'INSERT INTO clients (full_name, national_id, phone, user_id)
                 VALUES (:full_name, :national_id, :phone, :user_id)'
            );
            $profile->execute([
                'full_name' => $data['username'],
                'national_id' => $data['national_id'],
                'phone' => $data['phone'],
                'user_id' => $userId
            ]);
            $clientId = (int) $this->db->lastInsertId();
            AuditLog::record($this->db, 'client.account_created', 'user', $userId, [
                'role' => 'client',
            ]);
            AuditLog::record($this->db, 'client.profile_created', 'client', $clientId, [
                'user_id' => $userId,
            ]);
            $this->db->commit();
            $_SESSION['admin_user_success'] = 'Client account created successfully.';
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($e->getMessage());
            unset($data['password'], $data['confirm_password']);
            $_SESSION['admin_user_errors'] = [
                'database' => 'Unable to create account. The email or National ID may already be in use.'
            ];
            $_SESSION['admin_user_old'] = $data;
            $this->redirect('index.php?page=admin-create-client');
        }

        $this->redirect('index.php?page=admin-clients');
    }

    public function editUser(int $id): void
    {
        $user = $this->getClientUser($id);
        if (!$user) {
            $_SESSION['admin_user_error'] = 'Client account not found.';
            $this->redirect('index.php?page=admin-clients');
        }
        require __DIR__ . '/../Views/admin/user_edit.php';
    }

    public function updateUser(int $id): void
    {
        $user = $this->getClientUser($id);
        if (!$user) {
            $_SESSION['admin_user_error'] = 'Client account not found.';
            $this->redirect('index.php?page=admin-clients');
        }

        $data = $this->getFormData(false);
        $errors = $this->validateUser($data, false);
        if ($errors) {
            unset($data['password'], $data['confirm_password']);
            $_SESSION['admin_user_errors'] = $errors;
            $_SESSION['admin_user_old'] = $data;
            $this->redirect('index.php?page=admin-edit-client&id=' . $id);
        }

        try {
            $this->db->beginTransaction();
            if ($data['password'] !== '') {
                $stmt = $this->db->prepare(
                    'UPDATE users SET username = :username, email = :email,
                     password_hash = :password_hash
                     WHERE user_id = :id AND role = :role'
                );
                $params = [
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                    'id' => $id,
                    'role' => 'client'
                ];
            } else {
                $stmt = $this->db->prepare(
                    'UPDATE users SET username = :username, email = :email
                     WHERE user_id = :id AND role = :role'
                );
                $params = [
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'id' => $id,
                    'role' => 'client'
                ];
            }
            $stmt->execute($params);
            $profile = $this->db->prepare(
                'UPDATE clients SET full_name = :full_name,
                 national_id = :national_id, phone = :phone
                 WHERE user_id = :user_id'
            );
            $profile->execute([
                'full_name' => $data['username'],
                'national_id' => $data['national_id'],
                'phone' => $data['phone'],
                'user_id' => $id
            ]);
            $checkProfile = $this->db->prepare(
                'SELECT client_id FROM clients WHERE user_id = :user_id LIMIT 1'
            );
            $checkProfile->execute(['user_id' => $id]);
            if (!$checkProfile->fetchColumn()) {
                $profile = $this->db->prepare(
                    'INSERT INTO clients (full_name, national_id, phone, user_id)
                     VALUES (:full_name, :national_id, :phone, :user_id)'
                );
                $profile->execute([
                    'full_name' => $data['username'],
                    'national_id' => $data['national_id'],
                    'phone' => $data['phone'],
                    'user_id' => $id
                ]);
            }
            AuditLog::record($this->db, 'client.account_updated', 'user', $id, [
                'role' => 'client',
                'password_changed' => $data['password'] !== '',
            ]);
            AuditLog::record($this->db, 'client.profile_updated', 'client', (int) $user['client_id'], [
                'user_id' => $id,
            ]);
            $this->db->commit();
            $_SESSION['admin_user_success'] = 'Client account updated successfully.';
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($e->getMessage());
            unset($data['password'], $data['confirm_password']);
            $_SESSION['admin_user_errors'] = [
                'database' => 'Unable to update account. The email may already be in use.'
            ];
            $_SESSION['admin_user_old'] = $data;
            $this->redirect('index.php?page=admin-edit-client&id=' . $id);
        }

        $this->redirect('index.php?page=admin-clients');
    }

    public function deleteUser(int $id): void
    {
        $user = $this->getClientUser($id);
        if (!$user) {
            $_SESSION['admin_user_error'] = 'Client account not found.';
            $this->redirect('index.php?page=admin-clients');
        }

        try {
            $this->db->beginTransaction();
            $profileStmt = $this->db->prepare(
                'DELETE FROM clients WHERE user_id = :id'
            );
            $profileStmt->execute(['id' => $id]);
            if ($profileStmt->rowCount() !== 1) {
                $this->db->rollBack();
                $_SESSION['admin_user_error'] = 'Client profile not found; account was not deleted.';
                $this->redirect('index.php?page=admin-clients');
            }

            AuditLog::record($this->db, 'client.account_deleted', 'user', $id, [
                'role' => 'client',
            ]);
            AuditLog::record($this->db, 'client.profile_deleted', 'client', $user['client_id'] ?? null, [
                'user_id' => $id,
            ]);
            $userStmt = $this->db->prepare(
                "DELETE FROM users WHERE user_id = :id AND role = 'client'"
            );
            $userStmt->execute(['id' => $id]);
            if ($userStmt->rowCount() !== 1) {
                $this->db->rollBack();
                $_SESSION['admin_user_error'] = 'Client account was not found; no records were deleted.';
                $this->redirect('index.php?page=admin-clients');
            }

            $this->db->commit();
            $_SESSION['admin_user_success'] = 'Client account deleted successfully.';
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($e->getMessage());
            $_SESSION['admin_user_error'] = 'Unable to delete the client account while related policies exist.';
        }
        $this->redirect('index.php?page=admin-clients');
    }

        public function admins(): void
        {
            $this->requireMainAdmin();
            $stmt = $this->db->query(
                "SELECT u.user_id, u.username, u.email, u.created_at,
                        ap.national_id, ap.phone
                 FROM users u
                 LEFT JOIN admin_profiles ap ON ap.user_id = u.user_id
                 WHERE u.role = 'admin'
                 ORDER BY u.user_id ASC"
            );
            $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
            require __DIR__ . '/../Views/admin/admins.php';
        }

        public function createAdmin(): void
        {
            $this->requireMainAdmin();
            $manager = false;
            require __DIR__ . '/../Views/admin/admin_form.php';
        }

        public function storeAdmin(): void
        {
            $this->requireMainAdmin();
            if (!verifyCsrfToken()) {
                $_SESSION['admin_user_error'] = 'Your session expired. Please try again.';
                $this->redirect('index.php?page=admin-create-manager');
            }

            $data = $this->getFormData(true);
            $errors = $this->validateUser($data, true);
            if ($errors) {
                $_SESSION['admin_user_errors'] = $errors;
                $_SESSION['admin_user_old'] = $data;
                $this->redirect('index.php?page=admin-create-manager');
            }

            try {
                $this->db->beginTransaction();
                $stmt = $this->db->prepare(
                    "INSERT INTO users (username, email, password_hash, role)
                     VALUES (:username, :email, :password_hash, 'admin')"
                );
                $stmt->execute([
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT)
                ]);
                $adminId = (int) $this->db->lastInsertId();
                $profile = $this->db->prepare(
                    'INSERT INTO admin_profiles (user_id, national_id, phone)
                     VALUES (:user_id, :national_id, :phone)'
                );
                $profile->execute([
                    'user_id' => $adminId,
                    'national_id' => $data['national_id'],
                    'phone' => $data['phone'],
                ]);
                AuditLog::record($this->db, 'admin.account_created', 'user', $adminId, [
                    'role' => 'admin',
                ]);
                AuditLog::record($this->db, 'admin.profile_created', 'admin_profile', $adminId);
                $this->db->commit();
                $_SESSION['admin_user_success'] = 'Administrator account created successfully.';
            } catch (PDOException $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                error_log($e->getMessage());
                $_SESSION['admin_user_errors'] = [
                    'database' => 'Unable to create administrator. The email may already be in use.'
                ];
                $_SESSION['admin_user_old'] = $data;
                $this->redirect('index.php?page=admin-create-manager');
            }

            $this->redirect('index.php?page=admin-managers');
        }

        public function editAdmin(int $id): void
        {
            $this->requireMainAdmin();
            $manager = $this->getAdminUser($id);
            if (!$manager) {
                $_SESSION['admin_user_error'] = 'Administrator account not found.';
                $this->redirect('index.php?page=admin-managers');
            }
            require __DIR__ . '/../Views/admin/admin_form.php';
        }

        public function updateAdmin(int $id): void
        {
            $this->requireMainAdmin();
            if (!verifyCsrfToken()) {
                $_SESSION['admin_user_error'] = 'Your session expired. Please try again.';
                $this->redirect('index.php?page=admin-edit-manager&id=' . $id);
            }

            $manager = $this->getAdminUser($id);
            if (!$manager) {
                $_SESSION['admin_user_error'] = 'Administrator account not found.';
                $this->redirect('index.php?page=admin-managers');
            }

            $data = $this->getFormData(false);
            $errors = $this->validateUser($data, false);
            if ($errors) {
                $_SESSION['admin_user_errors'] = $errors;
                $_SESSION['admin_user_old'] = $data;
                $this->redirect('index.php?page=admin-edit-manager&id=' . $id);
            }

            try {
                $this->db->beginTransaction();
                if ($data['password'] !== '') {
                    $stmt = $this->db->prepare(
                        "UPDATE users
                         SET username = :username, email = :email, password_hash = :password_hash
                         WHERE user_id = :id AND role = 'admin'"
                    );
                    $params = [
                        'username' => $data['username'],
                        'email' => $data['email'],
                        'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                        'id' => $id
                    ];
                } else {
                    $stmt = $this->db->prepare(
                        "UPDATE users SET username = :username, email = :email
                         WHERE user_id = :id AND role = 'admin'"
                    );
                    $params = [
                        'username' => $data['username'],
                        'email' => $data['email'],
                        'id' => $id
                    ];
                }
                $stmt->execute($params);
                $profile = $this->db->prepare(
                    'INSERT INTO admin_profiles (user_id, national_id, phone)
                     VALUES (:user_id, :national_id, :phone)
                     ON DUPLICATE KEY UPDATE
                        national_id = VALUES(national_id),
                        phone = VALUES(phone)'
                );
                $profile->execute([
                    'user_id' => $id,
                    'national_id' => $data['national_id'],
                    'phone' => $data['phone'],
                ]);
                AuditLog::record($this->db, 'admin.account_updated', 'user', $id, [
                    'role' => 'admin',
                    'password_changed' => $data['password'] !== '',
                ]);
                AuditLog::record($this->db, 'admin.profile_updated', 'admin_profile', $id);
                $this->db->commit();
                if ((int) $_SESSION['user_id'] === $id) {
                    $_SESSION['full_name'] = $data['username'];
                    $_SESSION['email'] = $data['email'];
                }
                $_SESSION['admin_user_success'] = 'Administrator account updated successfully.';
            } catch (PDOException $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                error_log($e->getMessage());
                $_SESSION['admin_user_errors'] = [
                    'database' => 'Unable to update administrator. The email may already be in use.'
                ];
                $_SESSION['admin_user_old'] = $data;
                $this->redirect('index.php?page=admin-edit-manager&id=' . $id);
            }

            $this->redirect('index.php?page=admin-managers');
        }

        public function deleteAdmin(int $id): void
        {
            $this->requireMainAdmin();
            if (!verifyCsrfToken()) {
                $_SESSION['admin_user_error'] = 'Your session expired. Please try again.';
                $this->redirect('index.php?page=admin-managers');
            }
            if ((int) $_SESSION['user_id'] === $id) {
                $_SESSION['admin_user_error'] = 'You cannot delete your own administrator account.';
                $this->redirect('index.php?page=admin-managers');
            }

            try {
                $this->db->beginTransaction();
                $count = (int) $this->db->query(
                    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
                )->fetchColumn();
                if ($count <= 1) {
                    $this->db->rollBack();
                    $_SESSION['admin_user_error'] = 'The final administrator account cannot be deleted.';
                    $this->redirect('index.php?page=admin-managers');
                }

                $policyCheck = $this->db->prepare(
                    'SELECT COUNT(*)
                     FROM clients c
                     INNER JOIN policies p ON p.client_id = c.client_id
                     WHERE c.user_id = :id'
                );
                $policyCheck->execute(['id' => $id]);
                if ((int) $policyCheck->fetchColumn() > 0) {
                    $this->db->rollBack();
                    $_SESSION['admin_user_error'] =
                        'This administrator has legacy customer records linked to policies and cannot be deleted.';
                    $this->redirect('index.php?page=admin-managers');
                }

                $profileStmt = $this->db->prepare(
                    'DELETE c FROM clients c
                     INNER JOIN users u ON u.user_id = c.user_id
                     WHERE c.user_id = :id AND u.role = \'admin\''
                );
                $profileStmt->execute(['id' => $id]);
                AuditLog::record($this->db, 'admin.account_deleted', 'user', $id, [
                    'role' => 'admin',
                ]);
                AuditLog::record($this->db, 'admin.profile_deleted', 'admin_profile', $id);
                $stmt = $this->db->prepare(
                    "DELETE FROM users WHERE user_id = :id AND role = 'admin'"
                );
                $stmt->execute(['id' => $id]);
                $this->db->commit();
                $_SESSION['admin_user_success'] = 'Administrator account deleted successfully.';
            } catch (PDOException $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                error_log($e->getMessage());
                $_SESSION['admin_user_error'] = 'Unable to delete administrator account.';
            }
            $this->redirect('index.php?page=admin-managers');
        }

    private function getClientUser(int $id): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT u.user_id, u.username, u.email, u.role, u.created_at, c.client_id,
                    c.national_id, c.phone
             FROM users u
             INNER JOIN clients c ON c.user_id = u.user_id
             WHERE u.user_id = :id AND u.role = :role
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'role' => 'client']);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getAdminUser(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT u.user_id, u.username, u.email, u.role, u.created_at,
                    ap.national_id, ap.phone
             FROM users u
             LEFT JOIN admin_profiles ap ON ap.user_id = u.user_id
             WHERE u.user_id = :id AND u.role = 'admin'
             LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getFormData(bool $includePassword): array
    {
        return [
            'username' => trim($_POST['username'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'national_id' => trim($_POST['national_id'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'confirm_password' => $includePassword
                ? ($_POST['confirm_password'] ?? '')
                : ''
        ];
    }

    private function validateUser(
        array $data,
        bool $passwordRequired,
        bool $confirmPassword = false
    ): array
    {
        $errors = [];
        if ($data['username'] === '') {
            $errors['username'] = 'Username is required.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($data['national_id'] === '') {
            $errors['national_id'] = 'National ID is required.';
        }
        if ($data['phone'] === '') {
            $errors['phone'] = 'Phone number is required.';
        }
        if ($passwordRequired && strlen($data['password']) < 10) {
            $errors['password'] = 'Password must contain at least 10 characters.';
        }
        if (!$passwordRequired && $data['password'] !== '' && strlen($data['password']) < 10) {
            $errors['password'] = 'Password must contain at least 10 characters.';
        }
        if ($confirmPassword && $data['password'] !== $data['confirm_password']) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }
        return $errors;
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
