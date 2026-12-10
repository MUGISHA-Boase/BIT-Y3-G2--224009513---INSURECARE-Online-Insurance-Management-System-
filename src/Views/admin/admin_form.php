<?php
$errors = $_SESSION['admin_user_errors'] ?? [];
$old = $_SESSION['admin_user_old'] ?? [];
unset($_SESSION['admin_user_errors'], $_SESSION['admin_user_old']);
$isEdit = is_array($manager);
function adminFormTeamEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
$action = $isEdit
    ? 'index.php?page=admin-edit-manager&id=' . (int) $manager['user_id']
    : 'index.php?page=admin-create-manager';
$heading = $isEdit ? 'Edit Administrator' : 'Create Administrator';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $heading ?> | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="clients-container">
    <header class="clients-header">
        <div><h1><?= $heading ?></h1><p>Set the administrator's login email and initial password, then share the credentials securely.</p></div>
        <a href="index.php?page=admin-managers" class="btn btn-secondary">Back to Admin Team</a>
    </header>
    <?php if (!empty($errors['database'])): ?><div class="alert alert-error"><?= adminFormTeamEscape($errors['database']) ?></div><?php endif; ?>
    <section class="client-form-card">
        <form method="POST" action="<?= adminFormTeamEscape($action) ?>">
            <?= csrfField() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="username">Name *</label>
                    <input type="text" id="username" name="username" maxlength="100"
                           value="<?= adminFormTeamEscape($old['username'] ?? ($manager['username'] ?? '')) ?>" required>
                    <?php if (!empty($errors['username'])): ?><small class="field-error"><?= adminFormTeamEscape($errors['username']) ?></small><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" maxlength="120"
                           value="<?= adminFormTeamEscape($old['email'] ?? ($manager['email'] ?? '')) ?>" required>
                    <?php if (!empty($errors['email'])): ?><small class="field-error"><?= adminFormTeamEscape($errors['email']) ?></small><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="national_id">National ID *</label>
                    <input type="text" id="national_id" name="national_id" maxlength="50"
                           value="<?= adminFormTeamEscape($old['national_id'] ?? ($manager['national_id'] ?? '')) ?>" required>
                    <?php if (!empty($errors['national_id'])): ?><small class="field-error"><?= adminFormTeamEscape($errors['national_id']) ?></small><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" maxlength="20"
                           value="<?= adminFormTeamEscape($old['phone'] ?? ($manager['phone'] ?? '')) ?>" required>
                    <?php if (!empty($errors['phone'])): ?><small class="field-error"><?= adminFormTeamEscape($errors['phone']) ?></small><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="password"><?= $isEdit ? 'New password' : 'Password *' ?></label>
                    <input type="password" id="password" name="password" minlength="10" <?= $isEdit ? '' : 'required' ?>
                           autocomplete="new-password" placeholder="<?= $isEdit ? 'Leave blank to keep current password' : 'At least 10 characters' ?>">
                    <?php if (!empty($errors['password'])): ?><small class="field-error"><?= adminFormTeamEscape($errors['password']) ?></small><?php endif; ?>
                </div>
            </div>
            <div class="form-actions">
                <a href="index.php?page=admin-managers" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Create Administrator' ?></button>
            </div>
        </form>
    </section>
</main>
</body>
</html>
