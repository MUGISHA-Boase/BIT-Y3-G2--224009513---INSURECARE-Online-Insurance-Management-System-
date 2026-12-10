<?php
$reportTypes = [
    'clients' => 'Clients',
    'policies' => 'Policies',
    'claims' => 'Claims',
    'financials' => 'Financials'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | INSURECARE</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/reports.css?v=ui-20261204">
</head>
<body class="dashboard-page">
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="dashboard-container">
    <section class="reports-welcome">
        <div>
            <span class="reports-breadcrumb">Dashboard / Reports</span>
            <h2>Reports</h2>
            <p>Choose a report to view its summary and related records.</p>
        </div>
        <a href="index.php" class="reports-back-btn">← Back to Dashboard</a>
    </section>

    <section class="reports-section" aria-labelledby="available-reports-heading">
        <div class="reports-section-heading">
            <div>
                <h3 id="available-reports-heading">Available Reports</h3>
                <p>Each report opens on its own page.</p>
            </div>
        </div>

        <div class="reports-categories-grid">
            <?php foreach ($reports as $type => $report): ?>
                <article class="reports-category-card">
                    <div class="reports-category-icon" aria-hidden="true">
                        <?= htmlspecialchars($report['icon'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <h4><?= htmlspecialchars($report['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                    <p><?= htmlspecialchars($report['description'], ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="index.php?page=report-<?= urlencode($type) ?>">
                        View <?= htmlspecialchars($reportTypes[$type], ENT_QUOTES, 'UTF-8') ?> Report →
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <footer class="dashboard-footer">
        <?php require __DIR__ . '/../layouts/support_links.php'; ?>
        <p class="dashboard-footer-copyright">
            &copy; <?= date('Y') ?> INSURECARE Insurance Management System. All rights reserved.
        </p>
    </footer>
</main>
</body>
</html>
