<?php
$policy = $context['policy'];
$plan = $context['plan'];
$renewalId = $context['renewal_id'] ?? null;
function clientPaymentEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Payment | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="clients-container payment-workflow-page">
    <header class="clients-header">
        <div>
            <h1>
                <?php if ($context['pending']): ?>
                    Payment Under Review
                <?php elseif ($context['completed']): ?>
                    Premium Paid
                <?php else: ?>
                    <?= $renewalId ? 'Submit Renewal Payment' : 'Submit Premium Payment' ?>
                <?php endif; ?>
            </h1>
            <p><?= clientPaymentEscape($policy['policy_type']) ?> policy <?= (int) $policy['policy_id'] ?></p>
        </div>
        <div class="payment-page-header-actions">
            <?php if (!$renewalId && !empty($policy['can_delete'])): ?>
                <form method="POST"
                      action="index.php?page=delete-policy&amp;id=<?= (int) $policy['policy_id'] ?>"
                      class="payment-cancel-purchase-form"
                      onsubmit="return confirm('Remove this policy purchase? This is only allowed before payment or related activity.');">
                    <?= csrfField() ?>
                    <button type="submit" class="btn btn-danger">Remove mistaken purchase</button>
                </form>
            <?php endif; ?>
            <a href="index.php?page=payments" class="btn btn-secondary">Back to Payments</a>
        </div>
    </header>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= clientPaymentEscape($success) ?>
            <?php if ($successPaymentId > 0): ?> Payment reference: <?= $successPaymentId ?>.<?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= clientPaymentEscape($error) ?></div>
    <?php endif; ?>
    <?php if ($context['rejection_reason'] !== ''): ?>
        <div class="alert alert-error">
            Previous proof was rejected: <?= clientPaymentEscape($context['rejection_reason']) ?> You may upload corrected proof for this installment.
        </div>
    <?php endif; ?>
    <?php if (!$renewalId && $policy['status'] === 'payment_pending'): ?>
        <section class="client-form-card payment-state-card">
            <h2>Coverage is not active yet</h2>
            <p>Your policy will start only after an administrator verifies the first installment.</p>
        </section>
    <?php endif; ?>

    <section class="payment-summary-grid">
        <div class="payment-summary-card">
            <span><?= $renewalId ? 'Renewal premium' : 'Policy premium' ?></span>
            <strong>RWF <?= number_format((float) $policy['premium'], 2) ?></strong>
        </div>
        <div class="payment-summary-card">
            <span>Paid so far</span>
            <strong>RWF <?= number_format((float) $policy['paid_amount'], 2) ?></strong>
        </div>
        <div class="payment-summary-card">
            <span>Outstanding balance</span>
            <strong>RWF <?= number_format((float) $policy['outstanding_amount'], 2) ?></strong>
        </div>
    </section>

    <?php if ($context['pending']): ?>
        <section class="client-form-card payment-state-card payment-status-review">
            <div class="payment-status-heading">
                <h2>Payment proof under review</h2>
                <span class="payment-status-pill">Awaiting administrator</span>
            </div>
            <p>Your installment is awaiting administrator verification. You can submit the next installment after this one is reviewed.</p>
        </section>
    <?php elseif ($context['completed']): ?>
        <section class="client-form-card payment-state-card">
            <h2>Premium paid</h2>
            <p>There is no outstanding premium balance for this <?= $renewalId ? 'renewal' : 'policy' ?>.</p>
            <a href="index.php?page=payments" class="btn btn-primary">View payment receipts</a>
        </section>
    <?php elseif (!$context['can_submit']): ?>
        <section class="client-form-card payment-state-card">
            <h2>Payment cannot be submitted yet</h2>
            <p>Resolve any pending payment record with the administrator before submitting more payment proof.</p>
        </section>
    <?php else: ?>
        <section class="client-form-card payment-submit-card">
            <div class="payment-submit-heading">
                <h2><?= $renewalId ? 'Renewal installment' : 'Installment' ?> <?= (int) $context['installment_number'] ?>
                    <?php if ($plan): ?> of <?= (int) $plan['installment_count'] ?><?php endif; ?>
                </h2>
                <p>
                    Due <?= clientPaymentEscape($context['due_date']) ?> ·
                    <span
                        id="installmentAmount"
                        data-total="<?= number_format((float) $policy['outstanding_amount'], 2, '.', '') ?>"
                    >RWF <?= number_format((float) $context['installment_amount'], 2) ?></span>
                </p>
            </div>

            <form method="POST" action="index.php?page=submit-payment" enctype="multipart/form-data">
                <?= csrfField() ?>
                <input type="hidden" name="policy_id" value="<?= (int) $policy['policy_id'] ?>">
                <?php if ($renewalId): ?>
                    <input type="hidden" name="renewal_id" value="<?= (int) $renewalId ?>">
                <?php endif; ?>
                <?php if ($plan): ?>
                    <input type="hidden" name="installment_count" value="<?= (int) $plan['installment_count'] ?>">
                    <div class="form-group">
                        <label>Installment plan</label>
                        <input type="text" value="<?= (int) $plan['installment_count'] ?> equal monthly installments (up to 4 months)" readonly>
                    </div>
                <?php else: ?>
                    <div class="form-group">
                        <label for="installment_count">Installment period *</label>
                        <select id="installment_count" name="installment_count" required>
                            <?php for ($count = 1; $count <= $maxInstallments; $count++): ?>
                                <option value="<?= $count ?>" <?= $count === (int) ($old['installment_count'] ?? $maxInstallments) ? 'selected' : '' ?>>
                                    <?= $count ?> <?= $count === 1 ? 'month' : 'months' ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                        <small>Equal monthly installments; the final installment is adjusted for rounding. This plan cannot exceed 4 months.</small>
                    </div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="method">Payment method *</label>
                    <select id="method" name="method" required>
                        <option value="">Choose how you paid</option>
                        <?php foreach ($paymentMethods as $method): ?>
                            <option value="<?= clientPaymentEscape($method) ?>" <?= ($old['method'] ?? '') === $method ? 'selected' : '' ?>>
                                <?= clientPaymentEscape($method) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="payment_details">Payment details *</label>
                    <textarea id="payment_details" name="payment_details" rows="3" maxlength="500" required
                              placeholder="Provide the transaction ID, transfer details, or other payment information."><?= clientPaymentEscape($old['payment_details'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="reference">Payment reference</label>
                    <input type="text" id="reference" name="reference" maxlength="100"
                           value="<?= clientPaymentEscape($old['reference'] ?? '') ?>"
                           placeholder="Optional bank or mobile-money reference">
                </div>
                <div class="form-group">
                    <label for="proof">Proof of payment (PDF, JPG, or PNG; max 5 MB) *</label>
                    <input type="file" id="proof" name="proof" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                </div>
                <div class="form-actions">
                    <a href="index.php?page=payments" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Submit for Verification</button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</main>
<?php if (!$plan && $context['can_submit']): ?>
<script>
    const installmentCount = document.getElementById('installment_count');
    const installmentAmount = document.getElementById('installmentAmount');
    const totalCents = Math.round(Number(installmentAmount.dataset.total) * 100);
    const updateInstallmentAmount = () => {
        const count = Number(installmentCount.value);
        const amountCents = count === 1 ? totalCents : Math.floor(totalCents / count);
        installmentAmount.textContent = 'RWF ' + (amountCents / 100).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };
    installmentCount.addEventListener('change', updateInstallmentAmount);
    updateInstallmentAmount();
</script>
<?php endif; ?>
</body>
</html>
