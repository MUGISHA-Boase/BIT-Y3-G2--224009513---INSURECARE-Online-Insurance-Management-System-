<?php
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$errors = $_SESSION['client_errors'] ?? [];
$old = $_SESSION['client_old'] ?? [];
unset($_SESSION['client_errors'], $_SESSION['client_old']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Client | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="clients-container">
    <header class="clients-header">
        <div>
            <h1>Register New Client</h1>
            <p>Client registration creates both a profile and a portal login account.</p>
        </div>
        <a href="index.php?page=clients" class="btn btn-secondary">Back to Clients</a>
    </header>

    <?php if (!empty($errors['database'])): ?>
        <div class="alert alert-error"><?= e($errors['database']) ?></div>
    <?php endif; ?>

    <section class="client-form-card">
        <form method="POST" action="index.php?page=create-client">
            <?= csrfField() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" maxlength="100"
                           value="<?= e($old['full_name'] ?? '') ?>" required>
                    <?php if (!empty($errors['full_name'])): ?>
                        <small class="field-error"><?= e($errors['full_name']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="national_id">National ID *</label>
                    <input type="text" id="national_id" name="national_id" maxlength="50"
                           value="<?= e($old['national_id'] ?? '') ?>" required>
                    <?php if (!empty($errors['national_id'])): ?>
                        <small class="field-error"><?= e($errors['national_id']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email">Login Email Address *</label>
                    <input type="email" id="email" name="email" maxlength="120"
                           value="<?= e($old['email'] ?? '') ?>" required autocomplete="email">
                    <?php if (!empty($errors['email'])): ?>
                        <small class="field-error"><?= e($errors['email']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" maxlength="20"
                           value="<?= e($old['phone'] ?? '') ?>" required>
                    <?php if (!empty($errors['phone'])): ?>
                        <small class="field-error"><?= e($errors['phone']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password">Login Password *</label>
                    <input type="password" id="password" name="password" minlength="10"
                           required autocomplete="new-password">
                    <?php if (!empty($errors['password'])): ?>
                        <small class="field-error"><?= e($errors['password']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           minlength="10" required autocomplete="new-password">
                    <?php if (!empty($errors['confirm_password'])): ?>
                        <small class="field-error"><?= e($errors['confirm_password']) ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-actions">
                <a href="index.php?page=clients" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Register Client</button>
            </div>
        </form>
    </section>
</main>
</body>
</html>
