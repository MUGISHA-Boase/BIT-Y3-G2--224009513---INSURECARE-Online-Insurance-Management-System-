
<?php

require_once __DIR__ . '/../config/session.php';
startSecureSession();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../src/Models/AuditLog.php';

$message = '';
$success = false;
$adminExists = false;
$setupCompleted = false;
$setupLockAcquired = false;
$setupLockName = 'insurecare_initial_admin_setup';
$db = null;

try {
    $database = new Database();
    $db = $database->connect();

    $lock = $db->prepare('SELECT GET_LOCK(:lock_name, 10)');
    $lock->execute(['lock_name' => $setupLockName]);
    if ((int) $lock->fetchColumn() !== 1) {
        throw new RuntimeException('Unable to acquire initial administrator setup lock.');
    }
    $setupLockAcquired = true;

    $check = $db->query(
        "SELECT COUNT(*) FROM users WHERE role = 'admin'"
    );

    $adminExists = (int) $check->fetchColumn() > 0;

    if ($adminExists) {
        $setupCompleted = true;

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (!verifyCsrfToken()) {
            $message = 'Your session expired. Reload the page and try again.';
        } else {
            $fullName = trim($_POST['full_name'] ?? '');
            $nationalId = trim($_POST['national_id'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';

            if (
                $fullName === '' || $nationalId === '' || $email === ''
                || $phone === '' || $password === ''
            ) {

                $message = 'All fields are required.';

            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

                $message = 'Please enter a valid email address.';

            } elseif (strlen($password) < 10) {

                $message = 'Password must contain at least 10 characters.';

            } else {

                try {
                    $db->beginTransaction();
                    $stmt = $db->prepare(
                        "INSERT INTO users (username, email, password_hash, role)
                         VALUES (:username, :email, :password_hash, 'admin')"
                    );
                    $stmt->execute([
                        'username' => $fullName,
                        'email' => $email,
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT)
                    ]);
                    $adminId = (int) $db->lastInsertId();
                    $profile = $db->prepare(
                        'INSERT INTO admin_profiles (user_id, national_id, phone)
                         VALUES (:user_id, :national_id, :phone)'
                    );
                    $profile->execute([
                        'user_id' => $adminId,
                        'national_id' => $nationalId,
                        'phone' => $phone,
                    ]);
                    AuditLog::record($db, 'admin.initial_account_created', 'user', $adminId, [
                        'role' => 'admin',
                    ]);
                    AuditLog::record($db, 'admin.profile_created', 'admin_profile', $adminId);
                    $db->commit();
                    $message = 'Initial administrator account created successfully. Sign in to manage the system.';
                    $success = true;
                } catch (PDOException $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    throw $e;
                }
            }
        }
    }

} catch (PDOException | RuntimeException $e) {
    error_log($e->getMessage());
    $message = 'Database error. Please check your database connection.';
} finally {
    if ($setupLockAcquired && $db instanceof PDO) {
        try {
            $release = $db->prepare('SELECT RELEASE_LOCK(:lock_name)');
            $release->execute(['lock_name' => $setupLockName]);
        } catch (PDOException $e) {
            error_log('Initial administrator setup lock release failed: ' . $e->getMessage());
        }
    }
}

if ($setupCompleted) {
    http_response_code(404);
    exit('Not Found');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Administrator | InsureCare</title>

    <link rel="stylesheet" href="assets/css/auth.css?v=ui-20261204">

</head>

<body>

    <main class="auth-wrapper">

        <section class="auth-card">

            <div class="brand">
                <h1>InsureCare</h1>
                <p>Initial Administrator Setup</p>
            </div>

            <h2>Create Administrator</h2>
            <p>Create the first administrator using your own name, email, and password. No default credentials are installed.</p>

            <?php if ($message !== ''): ?>

                <div class="<?= $success ? 'success-message' : 'error-message' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>

            <?php if (!$success && !$adminExists): ?>

                <form method="POST">

                    <?= csrfField() ?>

                    <div class="form-group">

                        <label for="full_name">Full Name</label>

                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="national_id">National ID</label>

                        <input
                            type="text"
                            id="national_id"
                            name="national_id"
                            maxlength="50"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="email">Email Address</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="phone">Phone Number</label>

                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            maxlength="20"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="password">Password</label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            minlength="10"
                            required
                        >

                    </div>

                    <button type="submit" class="login-button">
                        Create Administrator
                    </button>

                </form>

            <?php endif; ?>

            <p class="auth-footer">
                InsureCare Management System
            </p>

        </section>

    </main>

</body>

</html>
