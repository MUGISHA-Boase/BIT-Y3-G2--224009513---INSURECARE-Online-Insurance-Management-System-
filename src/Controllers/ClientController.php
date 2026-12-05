<?php

require_once __DIR__ . '/../Models/Client.php';

class ClientController
{
    private Client $clientModel;

    public function __construct()
    {
        $this->clientModel = new Client();
    }

    // Display all clients
    public function index(): void
    {
        $keyword = trim($_GET['search'] ?? '');
        $clients = $this->clientModel->getAll();
        $initialSearchIds = $keyword === ''
            ? null
            : array_fill_keys(
                array_map('strval', $this->searchIds($keyword)),
                true
            );

        require __DIR__ . '/../Views/clients/index.php';
    }

    public function searchIds(string $keyword): array
    {
        $clients = $keyword === ''
            ? $this->clientModel->getAll()
            : $this->clientModel->search($keyword);

        return array_map(
            static fn(array $client): int => (int) $client['client_id'],
            $clients
        );
    }
    // Display registration form
    public function create(): void
    {
        require __DIR__ . '/../Views/clients/create.php';
    }

    // Save a new client
    public function store(): void
    {
        $data = $this->getFormData();
        $errors = $this->validate($data, true);

        if (!empty($errors)) {
            $_SESSION['client_errors'] = $errors;
            unset($data['password'], $data['confirm_password']);
            $_SESSION['client_old'] = $data;

            $this->redirect('index.php?page=create-client');
        }

        try {
            $this->clientModel->create($data);

            $_SESSION['client_success'] =
                'Client account and profile registered successfully.';

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $_SESSION['client_errors'] = [
                'database' =>
                    'Unable to register client. The email or National ID may already be in use.'
            ];

            unset($data['password'], $data['confirm_password']);
            $_SESSION['client_old'] = $data;

            $this->redirect('index.php?page=create-client');
        }

        $this->redirect('index.php?page=clients');
    }

    // Display individual client
    public function show(int $id): void
    {
        $client = $this->clientModel->getById($id);

        if (!$client) {
            $_SESSION['client_error'] = 'Client not found.';
            $this->redirect('index.php?page=clients');
        }

        require __DIR__ . '/../Views/clients/show.php';
    }

    // Display editing form
    public function edit(int $id): void
    {
        $client = $this->clientModel->getById($id);

        if (!$client) {
            $_SESSION['client_error'] = 'Client not found.';
            $this->redirect('index.php?page=clients');
        }

        require __DIR__ . '/../Views/clients/edit.php';
    }

    // Update client information
    public function update(int $id): void
    {
        $client = $this->clientModel->getById($id);

        if (!$client) {
            $_SESSION['client_error'] = 'Client not found.';
            $this->redirect('index.php?page=clients');
        }

        $data = $this->getFormData();
        $errors = $this->validate($data);

        if (!empty($errors)) {
            $_SESSION['client_errors'] = $errors;
            unset($data['password'], $data['confirm_password']);
            $_SESSION['client_old'] = $data;

            $this->redirect(
                'index.php?page=edit-client&id=' . $id
            );
        }

        try {
            if (!$this->clientModel->update($id, $data)) {
                $_SESSION['client_error'] = 'Client account not found or no longer linked.';
                $this->redirect('index.php?page=clients');
            }

            $_SESSION['client_success'] =
                'Client profile and login details updated successfully.';

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $_SESSION['client_error'] =
                'Unable to update client. The email or National ID may already be in use.';

            $this->redirect(
                'index.php?page=edit-client&id=' . $id
            );
        }

        $this->redirect('index.php?page=clients');
    }

    // Delete a client
    public function destroy(int $id): void
    {
        $client = $this->clientModel->getById($id);

        if (!$client) {
            $_SESSION['client_error'] = 'Client not found.';
            $this->redirect('index.php?page=clients');
        }

        try {
            if ($this->clientModel->delete($id)) {
                $_SESSION['client_success'] =
                    'Client profile and login account deleted successfully.';
            } else {
                $_SESSION['client_error'] = 'Client account not found or no longer linked.';
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $_SESSION['client_error'] =
                'Unable to delete this client while related policies exist.';
        }

        $this->redirect('index.php?page=clients');
    }

    // Collect submitted form data
    private function getFormData(): array
    {
        return [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'national_id' => trim($_POST['national_id'] ?? ''),
            'email'      => trim($_POST['email'] ?? ''),
            'phone'      => trim($_POST['phone'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'confirm_password' => $_POST['confirm_password'] ?? '',
        ];
    }

    // Validate client information
    private function validate(array $data, bool $credentialsRequired = false): array
    {
        $errors = [];

        if ($data['full_name'] === '') {
            $errors['full_name'] = 'Full name is required.';
        }

        if ($data['national_id'] === '') {
            $errors['national_id'] = 'National ID is required.';
        }

        if ($data['phone'] === '') {
            $errors['phone'] = 'Phone number is required.';
        }

        if ($data['email'] === '') {
            $errors['email'] = 'Email address is required for client login.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }

        if ($credentialsRequired) {
            if ($data['password'] === '') {
                $errors['password'] = 'A login password is required.';
            } elseif (strlen($data['password']) < 10) {
                $errors['password'] = 'Password must contain at least 10 characters.';
            }
            if ($data['password'] !== $data['confirm_password']) {
                $errors['confirm_password'] = 'Passwords do not match.';
            }
        }

        return $errors;
    }

    public function profile(): void
    {
        AuthMiddleware::requireRole(['client']);
        $client = $this->clientModel->getByUserId((int) $_SESSION['user_id']);
        require __DIR__ . '/../Views/client/profile.php';
    }

    public function updateProfile(): void
    {
        AuthMiddleware::requireRole(['client']);
        $data = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'national_id' => trim($_POST['national_id'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'date_of_birth' => trim($_POST['date_of_birth'] ?? '')
        ];
        $errors = $this->validate($data);
        if ($data['email'] === '') {
            $errors['email'] = 'Email address is required.';
        }
        if ($errors) {
            $_SESSION['profile_errors'] = $errors;
            $_SESSION['profile_old'] = $data;
            $this->redirect('index.php?page=profile');
        }
        try {
            $this->clientModel->updateProfile((int) $_SESSION['user_id'], $data);
            $_SESSION['full_name'] = $data['full_name'];
            $_SESSION['email'] = $data['email'];
            $_SESSION['profile_success'] = 'Profile updated successfully.';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $_SESSION['profile_errors'] = ['database' => 'Unable to update profile. The email or national ID may already be in use.'];
        }
        $this->redirect('index.php?page=profile');
    }

    public function changePassword(): void
    {
        AuthMiddleware::requireRole(['client']);
        $currentPassword = is_string($_POST['current_password'] ?? null)
            ? $_POST['current_password']
            : '';
        $newPassword = is_string($_POST['new_password'] ?? null)
            ? $_POST['new_password']
            : '';
        $confirmPassword = is_string($_POST['confirm_password'] ?? null)
            ? $_POST['confirm_password']
            : '';
        $errors = [];

        if ($currentPassword === '') {
            $errors['current_password'] = 'Enter your current password.';
        }
        if (strlen($newPassword) < 10) {
            $errors['new_password'] = 'Password must contain at least 10 characters.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        if ($errors) {
            $_SESSION['password_errors'] = $errors;
            $this->redirect('index.php?page=profile');
        }

        try {
            $auth = new AuthController();
            if (!$auth->changePassword(
                (int) $_SESSION['user_id'],
                $currentPassword,
                $newPassword
            )) {
                $_SESSION['password_errors'] = [
                    'current_password' => 'The current password is incorrect. No changes were made.'
                ];
                $this->redirect('index.php?page=profile');
            }

            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['password_success'] = 'Your password has been updated.';
        } catch (PDOException | RuntimeException $e) {
            error_log('Client password change failed: ' . $e->getMessage());
            $_SESSION['password_errors'] = [
                'database' => 'Unable to update your password right now. Please try again later.'
            ];
        }

        $this->redirect('index.php?page=profile');
    }

    // Redirect helper
    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
