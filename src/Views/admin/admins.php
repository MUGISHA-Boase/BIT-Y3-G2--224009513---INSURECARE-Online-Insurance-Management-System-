<?php
$admins = $admins ?? [];
$success = $_SESSION['admin_user_success'] ?? '';
$error = $_SESSION['admin_user_error'] ?? '';
unset($_SESSION['admin_user_success'], $_SESSION['admin_user_error']);
function adminTeamEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Team | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="clients-container">
    <header class="clients-header">
        <div>
            <h1>Administrator Team</h1>
            <p>The main administrator manages staff access to insurance operations.</p>
        </div>
        <a href="index.php?page=admin-create-manager" class="btn btn-primary">+ Add Administrator</a>
    </header>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?= adminTeamEscape($success) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-error"><?= adminTeamEscape($error) ?></div><?php endif; ?>
    <section class="clients-table-section">
        <div class="table-responsive">
            <table class="clients-table">
                <thead><tr><th>ID</th><th>Name</th><th>National ID</th><th>Email</th><th>Phone</th><th>Created</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td><?= (int) $admin['user_id'] ?></td>
                        <td><?= adminTeamEscape($admin['username']) ?></td>
                        <td><?= adminTeamEscape($admin['national_id'] ?? '') ?></td>
                        <td><?= adminTeamEscape($admin['email']) ?></td>
                        <td><?= adminTeamEscape($admin['phone'] ?? '') ?></td>
                        <td><?= adminTeamEscape($admin['created_at']) ?></td>
                        <td class="action-buttons">
                            <a class="btn btn-edit" href="index.php?page=admin-edit-manager&amp;id=<?= (int) $admin['user_id'] ?>">Edit</a>
                            <?php if ((int) $_SESSION['user_id'] !== (int) $admin['user_id']): ?>
                                <form method="POST" action="index.php?page=admin-delete-manager"
                                      class="delete-form"
                                      onsubmit="return confirm('Delete this administrator account?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $admin['user_id'] ?>">
                                    <button type="submit" class="btn btn-delete">Delete</button>
                                </form>
                            <?php else: ?>
                                <span>Current account</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
