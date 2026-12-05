<?php
/** @var array<string, mixed> $client */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Details | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="clients-container">
    <header class="clients-header">
        <div>
            <h1>Client Details</h1>
            <p>Complete information about the selected client.</p>
        </div>
        <a href="index.php?page=clients" class="btn btn-secondary">Back to Clients</a>
    </header>

    <section class="client-details-card">
        <div class="client-details-heading">
            <div>
                <h2><?= e($client['full_name'] ?? '') ?></h2>
                <span class="client-id">Client ID: <?= (int) ($client['client_id'] ?? 0) ?></span>
            </div>
        </div>

        <div class="client-details-grid">
            <div class="detail-item">
                <span>Full Name</span>
                <strong><?= e($client['full_name'] ?? '') ?></strong>
            </div>
            <div class="detail-item">
                <span>National ID</span>
                <strong><?= e($client['national_id'] ?? '') ?></strong>
            </div>
            <div class="detail-item">
                <span>Email Address</span>
                <strong><?= e($client['email'] ?? 'Not provided') ?></strong>
            </div>
            <div class="detail-item">
                <span>Phone Number</span>
                <strong><?= e($client['phone'] ?? '') ?></strong>
            </div>
        </div>

        <div class="form-actions">
            <a href="index.php?page=edit-client&amp;id=<?= (int) ($client['client_id'] ?? 0) ?>"
               class="btn btn-edit">Edit Client</a>
            <a href="index.php?page=clients" class="btn btn-secondary">Close</a>
        </div>
    </section>
</main>
</body>
</html>
