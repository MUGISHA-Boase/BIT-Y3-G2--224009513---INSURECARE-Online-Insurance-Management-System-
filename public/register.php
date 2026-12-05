
<?php

require_once __DIR__ . '/../config/session.php';
startSecureSession();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../src/Models/Notification.php';
require_once __DIR__ . '/../src/Models/AuditLog.php';
require_once __DIR__ . '/../src/Models/DatabaseSchema.php';

function registrationPostValue(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ======================================
// PROCESS REGISTRATION
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = registrationPostValue('first_name');
    $lastName = registrationPostValue('last_name');
    $email = registrationPostValue('email');
    $phone = registrationPostValue('phone');
    $nationalId = registrationPostValue('national_id');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmPassword = is_string($_POST['confirm_password'] ?? null)
        ? $_POST['confirm_password']
        : '';
    $_SESSION['register_old'] = [
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email,
        'phone' => $phone,
        'national_id' => $nationalId,
    ];

    if (!verifyCsrfToken()) {
        $_SESSION['register_error'] = 'Your session expired. Reload the page and try again.';
        header('Location: register.php');
        exit;
    }

    // Validate required fields
    if (
        $firstName === '' ||
        $lastName === '' ||
        $email === '' ||
        $phone === '' ||
        $nationalId === '' ||
        $password === '' ||
        $confirmPassword === ''
    ) {
        $_SESSION['register_error'] = 'Please complete all fields.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $_SESSION['register_error'] = 'Please enter a valid email address.';

    } elseif (strlen($password) < 10) {

        $_SESSION['register_error'] =
            'Password must contain at least 10 characters.';

    } elseif ($password !== $confirmPassword) {

        $_SESSION['register_error'] = 'Passwords do not match.';

    } else {

        $db = null;

        try {

            $database = new Database();
            $db = $database->connect();

            if (DatabaseSchema::missingRequirements($db) !== []) {
                $_SESSION['register_error'] =
                    'Registration is temporarily unavailable while the system database is being updated. '
                    . 'Your information has not been submitted; please contact the administrator.';
                header('Location: register.php');
                exit;
            }

            // Check whether email already exists in users
            $checkUser = $db->prepare(
                "SELECT user_id FROM users WHERE email = :email LIMIT 1"
            );

            $checkUser->execute(['email' => $email]);

            if ($checkUser->fetch()) {

                $_SESSION['register_error'] =
                    'An account with this email already exists.';

            } else {

                $db->beginTransaction();

                // Hash password
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Create user account
                $userSql = "INSERT INTO users
                    (username, email, password_hash, role)
                    VALUES
                    (:username, :email, :password_hash, 'client')";

                $userStmt = $db->prepare($userSql);

                $userStmt->execute([
                    'username' => $firstName . ' ' . $lastName,
                    'email' => $email,
                    'password_hash' => $hashedPassword
                ]);
                $newUserId = (int) $db->lastInsertId();

                // Create client profile
                $clientSql = "INSERT INTO clients
                    (full_name, national_id, phone, user_id)
                    VALUES
                    (:full_name, :national_id, :phone, :user_id)";

                $clientStmt = $db->prepare($clientSql);

                $clientStmt->execute([
                    'full_name' => $firstName . ' ' . $lastName,
                    'national_id' => $nationalId,
                    'phone' => $phone,
                    'user_id' => $newUserId
                ]);
                $clientId = (int) $db->lastInsertId();
                AuditLog::record($db, 'client.account_created', 'user', $newUserId, [
                    'role' => 'client',
                ]);
                AuditLog::record($db, 'client.registered', 'client', $clientId, [
                    'user_id' => $newUserId,
                ]);

                Notification::createForAdmins(
                    $db,
                    'client_registered',
                    'New client registered',
                    $firstName . ' ' . $lastName . ' created a client account.',
                    'index.php?page=admin-clients'
                );

                // Save both records
                $db->commit();
                unset($_SESSION['register_old']);
                // Sign the new client in immediately so registration leads to
                // the same protected portal as a successful login.
                session_regenerate_id(true);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['user_id'] = $newUserId;
                $_SESSION['full_name'] = $firstName . ' ' . $lastName;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = 'client';
                header('Location: index.php?page=dashboard');
                exit;
            }

        } catch (PDOException | RuntimeException $e) {

            if ($db && $db->inTransaction()) {
                $db->rollBack();
            }

            error_log('Registration error: ' . $e->getMessage());

            $_SESSION['register_error'] =
                'Registration failed. Please check your details and try again.';
        }
    }

    header('Location: register.php');
    exit;
}


// ======================================
// DISPLAY REGISTRATION FORM
// ======================================

require_once __DIR__ . '/../src/Views/auth/register.php';

