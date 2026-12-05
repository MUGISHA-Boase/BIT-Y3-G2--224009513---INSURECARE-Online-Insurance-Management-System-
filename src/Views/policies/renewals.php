<?php
$renewals = $renewals ?? [];
$success = $_SESSION['policy_success'] ?? '';
$error = $_SESSION['policy_error'] ?? '';
unset($_SESSION['policy_success'], $_SESSION['policy_error']);
function renewalEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Policy Renewals | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/policies.css?v=ui-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="page-container">
    <header class="page-header">
        <div><h1>Policy Renewals</h1><p>Review renewal requests and monitor payment activation.</p></div>
        <a href="index.php?page=policies" class="btn btn-secondary">Policies</a>
    </header>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?= renewalEscape($success) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-error"><?= renewalEscape($error) ?></div><?php endif; ?>
    <div class="content-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr><th>Client</th><th>Policy</th><th>Requested</th><th>Premium</th><th>Coverage</th><th>Term</th><th>Dates</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php if ($renewals): ?>
                    <?php foreach ($renewals as $renewal): ?>
                        <tr>
                            <td><?= renewalEscape($renewal['full_name']) ?></td>
                            <td><?= renewalEscape($renewal['policy_type']) ?> · <?= renewalEscape($renewal['policy_number']) ?></td>
                            <td><?= renewalEscape($renewal['requested_at']) ?></td>
                            <td>RWF <?= number_format((float) $renewal['renewal_premium'], 2) ?></td>
                            <td>RWF <?= number_format((float) $renewal['coverage_amount'], 2) ?></td>
                            <td><?= (int) $renewal['duration_months'] ?> months</td>
                            <td><?= renewalEscape($renewal['new_start_date'] ?? 'Pending first verified installment') ?>
                                <?= !empty($renewal['new_end_date']) ? ' – ' . renewalEscape($renewal['new_end_date']) : '' ?></td>
                            <td>
                                <?= renewalEscape(ucfirst(str_replace('_', ' ', $renewal['status']))) ?>
                                <?php if (!empty($renewal['rejection_reason'])): ?>
                                    <small><?= renewalEscape($renewal['rejection_reason']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($renewal['status'] === 'pending'): ?>
                                    <form method="POST" action="index.php?page=review-renewal&amp;id=<?= (int) $renewal['renewal_id'] ?>">
                                        <?= csrfField() ?>
                                        <input type="text" name="rejection_reason" maxlength="500" placeholder="Reason if rejecting">
                                        <button class="btn btn-success" type="submit" name="decision" value="approve">Approve</button>
                                        <button class="btn btn-danger" type="submit" name="decision" value="reject" required>Reject</button>
                                    </form>
                                <?php elseif (!empty($renewal['can_pay'])): ?>
                                    Awaiting client payment.
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9">No renewal requests found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</body>
</html>
