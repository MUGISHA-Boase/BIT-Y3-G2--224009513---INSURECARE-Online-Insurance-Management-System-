<?php
$claims = $claims ?? [];
$success = $_SESSION['claim_success'] ?? '';
$error = $_SESSION['claim_error'] ?? '';
unset($_SESSION['claim_success'], $_SESSION['claim_error']);
function clientClaimEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Claims | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/claims.css?v=ui-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="claims-container client-claims-page">
    <header class="claims-header">
        <div><h1>My Claims</h1><p>Track submitted insurance claims.</p></div>
        <a href="index.php?page=create-claim" class="btn btn-primary">+ Submit Claim</a>
    </header>
    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= clientClaimEscape($success) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= clientClaimEscape($error) ?></div>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="claims-table">
            <thead><tr><th>No.</th><th>Policy</th><th>Date</th><th>Amount</th><th>Status</th><th>Details</th></tr></thead>
            <tbody>
            <?php if ($claims): ?>
                <?php foreach ($claims as $displayNumber => $claim): ?>
                    <?php
                    $status = strtolower(trim((string) $claim['status']));
                    $statusLabel = ucfirst(str_replace('_', ' ', $status));
                    $claimDate = date_create((string) $claim['claim_date']);
                    ?>
                    <tr>
                        <td><?= $displayNumber + 1 ?></td>
                        <td><?= clientClaimEscape($claim['policy_type']) ?></td>
                        <td><?= $claimDate ? $claimDate->format('Y-m-d') : clientClaimEscape($claim['claim_date']) ?></td>
                        <td><strong>RWF <?= number_format((float) $claim['amount'], 2) ?></strong></td>
                        <td>
                            <span class="claim-status status-<?= clientClaimEscape(str_replace('_', '-', $status)) ?>">
                                <?= clientClaimEscape($statusLabel) ?>
                            </span>
                        </td>
                        <td>
                            <a class="btn btn-view" href="index.php?page=view-claim&amp;id=<?= (int) $claim['claim_id'] ?>">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6">No claims have been submitted.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
