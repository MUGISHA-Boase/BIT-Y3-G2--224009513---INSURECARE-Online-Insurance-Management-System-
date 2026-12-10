<?php
$users = $users ?? [];
$initialSearchIds = $initialSearchIds ?? null;
$success = $_SESSION['admin_user_success'] ?? '';
$error = $_SESSION['admin_user_error'] ?? '';
unset($_SESSION['admin_user_success'], $_SESSION['admin_user_error']);

function adminEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Accounts | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="clients-container">
    <header class="clients-header">
        <div>
            <h1>Client Accounts</h1>
            <p>Create and manage client login accounts.</p>
        </div>
        <a href="index.php" class="btn btn-secondary">Dashboard</a>
    </header>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= adminEscape($success) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= adminEscape($error) ?></div>
    <?php endif; ?>

    <section class="clients-toolbar">
        <form method="GET" action="index.php" class="search-form"
              data-search-url="index.php?page=api-search"
              data-search-type="accounts"
              data-search-label="accounts"
              data-search-empty-message="No client accounts found.">
            <input type="hidden" name="page" value="admin-clients">
            <input type="search" name="search" placeholder="Search accounts..."
                   value="<?= adminEscape($_GET['search'] ?? '') ?>">
            <button type="submit" class="btn btn-primary">Search</button>
            <span data-search-status role="status" aria-live="polite"></span>
        </form>
        <a href="index.php?page=admin-create-client" class="btn btn-primary">
            + Create Client Account
        </a>
    </section>

    <section class="clients-table-section">
        <div class="table-responsive">
            <table class="clients-table">
                <thead>
                    <tr><th>ID</th><th>Full Name</th><th>National ID</th><th>Email</th><th>Phone</th><th>Created</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if ($users): ?>
                    <?php foreach ($users as $user): ?>
                        <tr
                            data-search-id="<?= (int) $user['user_id'] ?>"
                            <?= $initialSearchIds !== null && !isset($initialSearchIds[(string) $user['user_id']]) ? 'hidden' : '' ?>
                        >
                            <td><?= (int) $user['user_id'] ?></td>
                            <td><?= adminEscape($user['username']) ?></td>
                            <td><?= adminEscape($user['national_id'] ?? '') ?></td>
                            <td><?= adminEscape($user['email']) ?></td>
                            <td><?= adminEscape($user['phone'] ?? '') ?></td>
                            <td><?= adminEscape($user['created_at']) ?></td>
                            <td class="action-buttons">
                                <a href="index.php?page=admin-edit-client&amp;id=<?= (int) $user['user_id'] ?>"
                                   class="btn btn-edit">Edit</a>
                                <form method="POST" action="index.php?page=admin-delete-client"
                                      class="delete-form"
                                      onsubmit="return confirm('Delete this client account?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $user['user_id'] ?>">
                                    <button type="submit" class="btn btn-delete">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr data-search-empty <?= $initialSearchIds !== null && $initialSearchIds === [] ? '' : 'hidden' ?>>
                        <td colspan="7">No client accounts found.</td>
                    </tr>
                <?php else: ?>
                    <tr data-search-empty><td colspan="7">No client accounts found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<script src="assets/js/live-search.js?v=20261203-api-search" defer></script>
</body>
</html>
