
<?php

/** @var array $policy */

$statusClasses = [
    'active' => 'status-active',
    'pending' => 'status-pending',
    'payment_pending' => 'status-pending',
    'expired' => 'status-expired',
    'cancelled' => 'status-cancelled',
    'suspended' => 'status-cancelled'
];

$statusClass = $statusClasses[$policy['status']] ?? '';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Policy Details | INSURECARE</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/policies.css?v=ui-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="page-container">

    <div class="page-header">
        <div>
            <h1>Policy Details</h1>
            <p>View complete insurance policy information.</p>
        </div>
        <div class="header-actions">
            <?php if (!empty($policy['can_edit'])): ?>
                <a href="index.php?page=edit-policy&id=<?= (int) $policy['policy_id'] ?>" class="btn btn-primary">Edit Policy</a>
            <?php endif; ?>

            <a href="index.php?page=policies" class="btn btn-secondary">
                Back to Policies
            </a>
        </div>
    </div>

    <div class="content-card">

        <div class="card-header">
            <div>
                <h2>
                    <?= htmlspecialchars($policy['policy_number'], ENT_QUOTES, 'UTF-8') ?>
                </h2>

                <p>Insurance policy record</p>
            </div>

            <span class="status-badge <?= $statusClass ?>">
                <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $policy['status'])), ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>

        <div class="details-grid">

            <div class="detail-item">
                <span class="detail-label">Policy Number</span>
                <strong>
                    <?= htmlspecialchars($policy['policy_number'], ENT_QUOTES, 'UTF-8') ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Policy Type</span>
                <strong>
                    <?= htmlspecialchars($policy['policy_type']) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Client Name</span>
                <strong>
                    <?= htmlspecialchars(
                        $policy['full_name']
                    ) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Policy Status</span>
                <strong>
                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $policy['status'])), ENT_QUOTES, 'UTF-8') ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Start Date</span>
                <strong>
                    <?= htmlspecialchars((string) ($policy['start_date'] ?? 'Not active'), ENT_QUOTES, 'UTF-8') ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">End Date</span>
                <strong>
                    <?= htmlspecialchars((string) ($policy['end_date'] ?? 'Not active'), ENT_QUOTES, 'UTF-8') ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Premium Amount</span>
                <strong>
                    <?= number_format((float) $policy['premium'], 2) ?>
                </strong>
            </div>

            <div class="detail-item">
                <span class="detail-label">Coverage Amount</span>
                <strong><?= $policy['coverage_amount'] !== null ? 'RWF ' . number_format((float) $policy['coverage_amount'], 2) : 'Not specified' ?></strong>
            </div>


        </div>

        <div class="description-section">

            <h3>Policy Description</h3>

            <p>
                <?= !empty($policy['description'])
                    ? nl2br(htmlspecialchars($policy['description']))
                    : 'No description provided.' ?>
            </p>

        </div>

    </div>

</main>
</body>
</html>
