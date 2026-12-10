<?php
$reportTotal = max(0, (int) ($report['total'] ?? 0));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($report['title'], ENT_QUOTES, 'UTF-8') ?> | INSURECARE</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/reports.css?v=ui-20261204">
</head>
<body class="dashboard-page">
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="dashboard-container">
    <section class="reports-welcome">
        <div>
            <span class="reports-breadcrumb">
                <a href="index.php?page=reports">Reports</a> /
                <?= htmlspecialchars($report['title'], ENT_QUOTES, 'UTF-8') ?>
            </span>
            <h2><?= htmlspecialchars($report['title'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars($report['description'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <a href="index.php?page=reports" class="reports-back-btn">← All Reports</a>
    </section>

    <section class="reports-section" aria-labelledby="report-summary-heading">
        <div class="reports-section-heading">
            <div>
                <h3 id="report-summary-heading">Report Summary</h3>
                <p>Current overview of <?= htmlspecialchars(strtolower($report['title']), ENT_QUOTES, 'UTF-8') ?>.</p>
            </div>
            <span class="reports-period">Overall Statistics</span>
        </div>

        <div class="reports-detail-metrics">
            <?php foreach ($report['metrics'] as $metric): ?>
                <article class="reports-stat-card">
                    <div class="reports-stat-icon" aria-hidden="true">
                        <?= htmlspecialchars($report['icon'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <div>
                        <span><?= htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <h3><?= !empty($metric['currency']) ? 'RWF ' . number_format((float) $metric['value'], 2) : number_format((int) $metric['value']) ?></h3>
                        <small><?= htmlspecialchars($metric['note'], ENT_QUOTES, 'UTF-8') ?></small>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if (!empty($report['breakdown'])): ?>
        <section class="reports-section" aria-labelledby="report-breakdown-heading">
            <div class="reports-section-heading">
                <div>
                    <h3 id="report-breakdown-heading">Claims by Status</h3>
                    <p>Distribution of claims currently recorded in the system.</p>
                </div>
            </div>

            <div class="reports-breakdown-grid">
                <?php foreach ($report['breakdown'] as $item): ?>
                    <?php
                    $value = max(0, (int) $item['value']);
                    $percentage = $reportTotal > 0
                        ? min(100, ($value / $reportTotal) * 100)
                        : 0;
                    ?>
                    <article class="reports-breakdown-card">
                        <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?> Claims</span>
                        <h3><?= number_format($value) ?></h3>
                        <div
                            class="reports-progress"
                            role="img"
                            aria-label="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>: <?= number_format($value) ?> of <?= number_format($reportTotal) ?> claims"
                        >
                            <div
                                class="reports-progress-<?= htmlspecialchars($item['class'], ENT_QUOTES, 'UTF-8') ?>"
                                style="width: <?= $percentage ?>%"
                            ></div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <div class="reports-detail-actions">
        <a href="<?= htmlspecialchars($report['records_url'], ENT_QUOTES, 'UTF-8') ?>" class="reports-records-btn">
            <?= htmlspecialchars($report['records_label'], ENT_QUOTES, 'UTF-8') ?>
        </a>
        <a href="index.php?page=reports" class="reports-back-btn">Back to Reports</a>
    </div>

    <footer class="dashboard-footer">
        <?php require __DIR__ . '/../layouts/support_links.php'; ?>
        <p class="dashboard-footer-copyright">
            &copy; <?= date('Y') ?> INSURECARE Insurance Management System. All rights reserved.
        </p>
    </footer>
</main>
</body>
</html>
