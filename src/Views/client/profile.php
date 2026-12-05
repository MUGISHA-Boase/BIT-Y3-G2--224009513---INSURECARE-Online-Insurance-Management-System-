<?php
$client = $client ?? [];
$errors = $_SESSION['profile_errors'] ?? [];
$old = $_SESSION['profile_old'] ?? [];
$success = $_SESSION['profile_success'] ?? '';
$passwordErrors = $_SESSION['password_errors'] ?? [];
$passwordSuccess = $_SESSION['password_success'] ?? '';
unset(
    $_SESSION['profile_errors'],
    $_SESSION['profile_old'],
    $_SESSION['profile_success'],
    $_SESSION['password_errors'],
    $_SESSION['password_success']
);
function profileEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
    <link rel="stylesheet" href="assets/css/profile.css?v=ui-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="profile-container">
    <header class="profile-header">
        <div><h1>My Profile</h1><p>Manage your personal and contact information.</p></div>
        <a href="index.php?page=dashboard" class="btn btn-secondary">Dashboard</a>
    </header>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?= profileEscape($success) ?></div><?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?><div><?= profileEscape($error) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <section class="profile-layout">
        <aside class="profile-summary" aria-label="Profile summary">
            <?php
            $profileName = $old['full_name'] ?? $client['full_name'] ?? 'Client';
            $profileEmail = $old['email'] ?? $client['account_email'] ?? $client['email'] ?? '';
            $initials = '';
            foreach (preg_split('/\s+/', trim((string) $profileName)) ?: [] as $namePart) {
                if ($namePart !== '') {
                    $initials .= strtoupper(substr($namePart, 0, 1));
                }
                if (strlen($initials) >= 2) {
                    break;
                }
            }
            ?>
            <div class="profile-avatar"><?= profileEscape($initials ?: 'C') ?></div>
            <h2><?= profileEscape($profileName) ?></h2>
            <p><?= profileEscape($profileEmail) ?></p>
            <span class="profile-role">Client account</span>
        </aside>

        <section class="profile-form-card">
            <div class="profile-form-heading">
                <h2>Personal Information</h2>
                <p>Keep your contact details up to date.</p>
            </div>
            <form method="POST" action="index.php?page=profile">
                <?= csrfField() ?>
                <div class="profile-form-grid">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" maxlength="100"
                           value="<?= profileEscape($old['full_name'] ?? $client['full_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="date_of_birth">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth"
                           value="<?= profileEscape($old['date_of_birth'] ?? $client['date_of_birth'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="national_id">National ID *</label>
                    <input type="text" id="national_id" name="national_id" maxlength="50"
                           value="<?= profileEscape($old['national_id'] ?? $client['national_id'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" maxlength="120"
                           value="<?= profileEscape($old['email'] ?? $client['account_email'] ?? $client['email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" maxlength="20"
                           value="<?= profileEscape($old['phone'] ?? $client['phone'] ?? '') ?>" required>
                </div>
                </div>
                <div class="profile-form-actions">
                    <a href="index.php?page=dashboard" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </section>
    </section>
    <section class="profile-form-card profile-password-card">
        <div class="profile-form-heading">
            <h2>Change Password</h2>
            <p>Confirm your current password before choosing a new one.</p>
        </div>
        <?php if ($passwordSuccess !== ''): ?><div class="alert alert-success"><?= profileEscape($passwordSuccess) ?></div><?php endif; ?>
        <?php if (!empty($passwordErrors)): ?>
            <div class="alert alert-error">
                <?php foreach ($passwordErrors as $error): ?><div><?= profileEscape($error) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="POST" action="index.php?page=change-password">
            <?= csrfField() ?>
            <div class="profile-form-grid">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password"
                           autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password"
                           minlength="10" autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           minlength="10" autocomplete="new-password" required>
                </div>
            </div>
            <div class="profile-form-actions">
                <button type="submit" class="btn btn-primary">Update Password</button>
            </div>
        </form>
    </section>
</main>
</body>
</html>
