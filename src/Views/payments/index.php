<?php
$payments = $payments ?? [];
$paymentMethods = $paymentMethods ?? [];
$success = $_SESSION['payment_success'] ?? '';
$error = $_SESSION['payment_error'] ?? '';
$paymentClients = $paymentOverview['clients'] ?? [];
unset($_SESSION['payment_success'], $_SESSION['payment_error']);
function paymentEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function paymentInstallmentStatusLabel(string $status): string
{
    return [
        'paid' => 'Paid',
        'pending' => 'Awaiting review',
        'rejected' => 'Rejected',
        'due' => 'Due',
    ][$status] ?? ucfirst($status);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="clients-container payments-page">
    <header class="clients-header">
        <div>
            <h1><?= ($_SESSION['role'] ?? '') === 'admin' ? 'Payment Management' : 'My Payments' ?></h1>
            <p>Review insurance premium and payment records.</p>
        </div>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <div class="payments-header-actions">
                <a href="index.php?page=payment-report" class="btn btn-secondary">Download CSV Report</a>
                <a href="index.php?page=create-payment" class="btn btn-primary">+ Record Payment</a>
            </div>
        <?php else: ?>
            <a href="index.php?page=dashboard" class="btn btn-secondary">Dashboard</a>
        <?php endif; ?>
    </header>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?= paymentEscape($success) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-error"><?= paymentEscape($error) ?></div><?php endif; ?>
    <section class="payment-methods-card" aria-labelledby="paymentMethodsTitle">
        <div>
            <h2 id="paymentMethodsTitle">Accepted payment methods</h2>
            <p>Choose one of these methods when arranging a premium payment.</p>
        </div>
        <ul class="payment-methods-list">
            <?php foreach ($paymentMethods as $method): ?>
                <li><?= paymentEscape($method) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="payment-overview" aria-labelledby="paymentOverviewTitle">
        <div class="payment-overview-heading">
            <div>
                <h2 id="paymentOverviewTitle">Payment Overview</h2>
                <p>
                    <?= ($_SESSION['role'] ?? '') === 'admin'
                        ? 'Portfolio totals by client and policy. Only verified payments count as paid.'
                        : 'Your totals by policy. Only verified payments count as paid.' ?>
                </p>
            </div>
        </div>

        <div class="payment-summary-grid payment-overview-totals">
            <article class="payment-summary-card">
                <span>Total premiums</span>
                <strong>RWF <?= number_format((float) ($paymentOverview['total_premium'] ?? 0), 2) ?></strong>
            </article>
            <article class="payment-summary-card">
                <span>Amount paid</span>
                <strong>RWF <?= number_format((float) ($paymentOverview['total_paid'] ?? 0), 2) ?></strong>
            </article>
            <article class="payment-summary-card">
                <span>Amount due</span>
                <strong>RWF <?= number_format((float) ($paymentOverview['total_due'] ?? 0), 2) ?></strong>
            </article>
        </div>

        <?php if (!$paymentClients): ?>
            <div class="payment-overview-empty">No policy payment information is available yet.</div>
        <?php else: ?>
            <div class="payment-client-overview-list">
                <?php foreach ($paymentClients as $client): ?>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <details class="payment-client-overview">
                            <summary class="payment-client-overview-heading">
                                <div>
                                    <h3><?= paymentEscape($client['full_name']) ?></h3>
                                    <span><?= count($client['policies']) ?> polic<?= count($client['policies']) === 1 ? 'y' : 'ies' ?></span>
                                </div>
                                <div class="payment-client-total">
                                    <span>Client totals</span>
                                    <strong>Premium RWF <?= number_format((float) $client['total_premium'], 2) ?></strong>
                                    <strong>Paid RWF <?= number_format((float) $client['total_paid'], 2) ?></strong>
                                    <strong>Due RWF <?= number_format((float) $client['total_due'], 2) ?></strong>
                                </div>
                                <span class="payment-client-expander">View policies</span>
                            </summary>
                    <?php else: ?>
                        <section class="payment-client-overview">
                    <?php endif; ?>

                    <div class="payment-policy-overview-list">
                        <?php foreach ($client['policies'] as $policy): ?>
                                <article class="payment-policy-overview">
                                    <header class="payment-policy-overview-heading">
                                        <div>
                                            <h4><?= paymentEscape($policy['policy_type']) ?></h4>
                                            <span><?= paymentEscape($policy['policy_number']) ?></span>
                                        </div>
                                        <span class="payment-policy-status payment-policy-status-<?= paymentEscape(str_replace('_', '-', $policy['policy_status'])) ?>">
                                            <?= paymentEscape(ucwords(str_replace('_', ' ', $policy['policy_status']))) ?>
                                        </span>
                                    </header>

                                    <div class="payment-policy-metrics">
                                        <div><span>Premium</span><strong>RWF <?= number_format((float) $policy['premium'], 2) ?></strong></div>
                                        <div><span>Amount paid</span><strong>RWF <?= number_format((float) $policy['paid_amount'], 2) ?></strong></div>
                                        <div><span>Amount due</span><strong>RWF <?= number_format((float) $policy['outstanding_amount'], 2) ?></strong></div>
                                    </div>

                                    <?php if ($policy['installment_count'] > 0): ?>
                                        <div class="payment-installment-overview">
                                            <div class="payment-installment-summary">
                                                <strong><?= (int) $policy['installments_paid'] ?> of <?= (int) $policy['installment_count'] ?> installments paid</strong>
                                                <span><?= (int) $policy['installments_due'] ?> not yet verified</span>
                                            </div>
                                            <?php if ($policy['next_installment'] !== null): ?>
                                                <p>
                                                    Next installment <?= (int) $policy['next_installment']['number'] ?>:
                                                    RWF <?= number_format((float) $policy['next_installment']['amount'], 2) ?>
                                                    <?php if ($policy['next_installment']['due_date'] !== null): ?>
                                                        · due <?= paymentEscape($policy['next_installment']['due_date']) ?>
                                                    <?php endif; ?>
                                                    · <?= paymentEscape(paymentInstallmentStatusLabel($policy['next_installment']['status'])) ?>
                                                </p>
                                            <?php else: ?>
                                                <p>All scheduled installments have been paid.</p>
                                            <?php endif; ?>
                                        </div>

                                        <details class="payment-installment-details" <?= ($_SESSION['role'] ?? '') === 'client' ? 'open' : '' ?>>
                                            <summary>Installment schedule</summary>
                                            <div class="table-responsive">
                                                <table class="payment-installment-table">
                                                    <thead><tr><th>Installment</th><th>Amount</th><th>Due date</th><th>Status</th></tr></thead>
                                                    <tbody>
                                                        <?php foreach ($policy['installments'] as $installment): ?>
                                                            <tr>
                                                                <td><?= (int) $installment['number'] ?> of <?= (int) $policy['installment_count'] ?></td>
                                                                <td>RWF <?= number_format((float) $installment['amount'], 2) ?></td>
                                                                <td><?= paymentEscape($installment['due_date']) ?></td>
                                                                <td>
                                                                    <span class="payment-installment-status payment-installment-status-<?= paymentEscape($installment['status']) ?>">
                                                                        <?= paymentEscape(paymentInstallmentStatusLabel($installment['status'])) ?>
                                                                    </span>
                                                                    <?php if ($installment['rejection_reason'] !== ''): ?>
                                                                        <small class="payment-rejection-reason"><?= paymentEscape($installment['rejection_reason']) ?></small>
                                                                    <?php endif; ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </details>
                                    <?php else: ?>
                                        <p class="payment-no-installment-plan">
                                            No installment plan has been set. RWF <?= number_format((float) $policy['outstanding_amount'], 2) ?> remains due.
                                        </p>
                                        <?php if ($policy['next_installment'] !== null): ?>
                                            <p class="payment-next-installment-status">
                                                Latest submission: <?= paymentEscape(paymentInstallmentStatusLabel($policy['next_installment']['status'])) ?>
                                            </p>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if (($_SESSION['role'] ?? '') === 'client' && (float) $policy['outstanding_amount'] > 0): ?>
                                        <div class="payment-policy-action">
                                            <?php if ($policy['can_submit']): ?>
                                                <a href="index.php?page=make-payment&amp;id=<?= (int) $policy['policy_id'] ?>" class="btn btn-primary">
                                                    Pay / Submit Proof
                                                </a>
                                            <?php else: ?>
                                                <span>Online payment is unavailable for this policy status.</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </article>
                        <?php endforeach; ?>
                    </div>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        </details>
                    <?php else: ?>
                        </section>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <section class="clients-table-section">
        <div class="table-responsive">
            <table class="clients-table payments-records-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?><th>Client</th><?php endif; ?>
                        <th>Policy</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Installment</th>
                        <th>Payment details</th>
                        <th>Status</th>
                        <th>Documents &amp; Review</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($payments): ?>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?= paymentEscape($payment['reference'] ?: (string) $payment['payment_id']) ?></td>
                            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                                <td><?= paymentEscape($payment['full_name']) ?></td>
                            <?php endif; ?>
                            <td><?= paymentEscape($payment['policy_type']) ?></td>
                            <td><strong>RWF <?= number_format((float) $payment['amount'], 2) ?></strong></td>
                            <td><?= paymentEscape($payment['payment_date']) ?></td>
                            <td><?= paymentEscape($payment['method']) ?></td>
                            <td>
                                <?= !empty($payment['installment_number'])
                                    ? (int) $payment['installment_number'] . ' of ' . (int) $payment['installments_total']
                                    : '—' ?>
                            </td>
                            <td><?= paymentEscape($payment['payment_details'] ?? '—') ?></td>
                            <td>
                                <?= paymentEscape(ucfirst($payment['status'])) ?>
                                <?php if (!empty($payment['rejection_reason'])): ?>
                                    <small class="payment-rejection-reason"><?= paymentEscape($payment['rejection_reason']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="payment-row-actions">
                                    <?php if (!empty($payment['proof_stored_name']) || $payment['status'] === 'paid'): ?>
                                        <div class="payment-document-links" aria-label="Payment documents">
                                            <?php if (!empty($payment['proof_stored_name'])): ?>
                                                <a class="btn btn-view payment-file-link"
                                                   href="index.php?page=download-payment-proof&amp;id=<?= (int) $payment['payment_id'] ?>">
                                                    View proof
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($payment['status'] === 'paid'): ?>
                                                <a class="btn btn-view payment-file-link"
                                                   href="index.php?page=download-payment-receipt&amp;id=<?= (int) $payment['payment_id'] ?>">
                                                    Receipt
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (($_SESSION['role'] ?? '') === 'admin' && $payment['status'] === 'pending' && !empty($payment['proof_stored_name'])): ?>
                                        <section class="payment-review-panel" aria-label="Review payment">
                                            <h3>Review payment</h3>
                                            <form method="POST"
                                                  action="index.php?page=review-payment&amp;id=<?= (int) $payment['payment_id'] ?>"
                                                  class="payment-approve-form">
                                                <?= csrfField() ?>
                                                <button type="submit" name="decision" value="paid" class="btn btn-success">
                                                    Approve payment
                                                </button>
                                            </form>
                                            <form method="POST"
                                                  action="index.php?page=review-payment&amp;id=<?= (int) $payment['payment_id'] ?>"
                                                  class="payment-reject-form">
                                                <?= csrfField() ?>
                                                <label for="rejection-reason-<?= (int) $payment['payment_id'] ?>">
                                                    Reason if rejecting
                                                </label>
                                                <div class="payment-reject-controls">
                                                    <input id="rejection-reason-<?= (int) $payment['payment_id'] ?>"
                                                           type="text" name="rejection_reason" maxlength="500"
                                                           placeholder="Enter a reason" required>
                                                    <button type="submit" name="decision" value="rejected" class="btn btn-danger">
                                                        Reject
                                                    </button>
                                                </div>
                                            </form>
                                        </section>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?= ($_SESSION['role'] ?? '') === 'admin' ? '10' : '9' ?>">
                            No payment records found yet.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
