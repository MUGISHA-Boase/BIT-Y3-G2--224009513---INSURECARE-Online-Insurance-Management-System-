<?php
$errors = $_SESSION['admin_user_errors'] ?? [];
$old = $_SESSION['admin_user_old'] ?? [];
unset($_SESSION['admin_user_errors'], $_SESSION['admin_user_old']);
function adminFormEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Client Account | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="clients-container">
    <header class="clients-header">
        <div><h1>Create Client Account</h1><p>Create a client profile or link an existing one by National ID.</p></div>
        <a href="index.php?page=admin-clients" class="btn btn-secondary">Back</a>
    </header>
    <?php if (!empty($errors['database'])): ?>
        <div class="alert alert-error"><?= adminFormEscape($errors['database']) ?></div>
    <?php endif; ?>
    <section class="client-form-card">
        <form method="POST" action="index.php?page=admin-create-client">
            <?= csrfField() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="username">Full Name *</label>
                    <input type="text" id="username" name="username" maxlength="100"
                           value="<?= adminFormEscape($old['username'] ?? '') ?>" required>
                    <?php if (!empty($errors['username'])): ?><small class="field-error"><?= adminFormEscape($errors['username']) ?></small><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" maxlength="120"
                           value="<?= adminFormEscape($old['email'] ?? '') ?>" required>
                    <?php if (!empty($errors['email'])): ?><small class="field-error"><?= adminFormEscape($errors['email']) ?></small><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="national_id">National ID *</label>
                    <input type="text" id="national_id" name="national_id" maxlength="50"
                           value="<?= adminFormEscape($old['national_id'] ?? '') ?>" required>
                    <?php if (!empty($errors['national_id'])): ?><small class="field-error"><?= adminFormEscape($errors['national_id']) ?></small><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" maxlength="20"
                           value="<?= adminFormEscape($old['phone'] ?? '') ?>" required>
                    <?php if (!empty($errors['phone'])): ?><small class="field-error"><?= adminFormEscape($errors['phone']) ?></small><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" minlength="10"
                           autocomplete="new-password" required>
                    <?php if (!empty($errors['password'])): ?><small class="field-error"><?= adminFormEscape($errors['password']) ?></small><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           minlength="10" autocomplete="new-password" required>
                    <?php if (!empty($errors['confirm_password'])): ?><small class="field-error"><?= adminFormEscape($errors['confirm_password']) ?></small><?php endif; ?>
                </div>
            </div>
            <div class="form-actions">
                <a href="index.php?page=admin-clients" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Create Account</button>
            </div>
        </form>
    </section>
</main>
</body>
</html>
