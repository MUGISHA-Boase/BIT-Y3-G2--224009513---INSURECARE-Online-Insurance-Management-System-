<?php
function auditEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="clients-container">
    <header class="clients-header">
        <div>
            <h1>Audit Log</h1>
            <p>Recent account and insurance record changes. Passwords and uploaded file contents are never recorded.</p>
        </div>
    </header>
    <section class="clients-table-section">
        <div class="table-responsive">
            <table class="clients-table">
                <thead>
                    <tr><th>Time</th><th>Actor</th><th>Action</th><th>Record</th><th>Details</th><th>IP</th></tr>
                </thead>
                <tbody>
                    <?php if (!$entries): ?>
                        <tr><td colspan="6">No audit entries have been recorded.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($entries as $entry): ?>
                        <tr>
                            <td><?= auditEscape($entry['created_at']) ?></td>
                            <td><?= auditEscape($entry['actor_name'] ?: $entry['actor_role']) ?></td>
                            <td><?= auditEscape($entry['action']) ?></td>
                            <td><?= auditEscape($entry['entity_type']) ?><?= $entry['entity_id'] !== null ? ' ' . auditEscape($entry['entity_id']) : '' ?></td>
                            <td><code><?= auditEscape($entry['details'] ?: '') ?></code></td>
                            <td><?= auditEscape($entry['ip_address'] ?: 'N/A') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
