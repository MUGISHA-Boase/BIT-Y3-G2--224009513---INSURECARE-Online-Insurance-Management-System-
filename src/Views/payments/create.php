<?php
$policies = $policies ?? [];
$paymentMethods = $paymentMethods ?? [];
$errors = $_SESSION['payment_errors'] ?? [];
$old = $_SESSION['payment_old'] ?? [];
unset($_SESSION['payment_errors'], $_SESSION['payment_old']);
function paymentFormEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Payment | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="clients-container">
    <header class="clients-header">
        <div><h1>Record Payment</h1><p>Record an offline payment for an active policy without an installment plan.</p></div>
        <a href="index.php?page=payments" class="btn btn-secondary">Back</a>
    </header>
    <?php if (!$policies): ?>
        <div class="alert alert-error">No policies are available yet. Create a policy before recording a payment.</div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?><div><?= paymentFormEscape($error) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <section class="client-form-card">
        <form method="POST" action="index.php?page=create-payment">
            <?= csrfField() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="policy_id">Policy *</label>
                    <select id="policy_id" name="policy_id" required>
                        <option value="">Select a policy</option>
                        <?php foreach ($policies as $policy): ?>
                            <option value="<?= (int) $policy['policy_id'] ?>" <?= (int) ($old['policy_id'] ?? 0) === (int) $policy['policy_id'] ? 'selected' : '' ?>>
                                <?= paymentFormEscape($policy['full_name']) ?> - <?= paymentFormEscape($policy['policy_type']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="amount">Amount (RWF) *</label>
                    <input type="number" id="amount" name="amount" min="0.01" step="0.01"
                           value="<?= paymentFormEscape($old['amount'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="payment_date">Payment Date *</label>
                    <input type="date" id="payment_date" name="payment_date"
                           value="<?= paymentFormEscape($old['payment_date'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="form-group">
                    <label for="method">Payment Method *</label>
                    <select id="method" name="method" required>
                        <?php foreach ($paymentMethods as $method): ?>
                            <option value="<?= $method ?>" <?= ($old['method'] ?? '') === $method ? 'selected' : '' ?>><?= $method ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="reference">Reference</label>
                    <input type="text" id="reference" name="reference" maxlength="100"
                           value="<?= paymentFormEscape($old['reference'] ?? '') ?>">
                </div>
            </div>
            <div class="form-actions">
                <a href="index.php?page=payments" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" <?= !$policies ? 'disabled' : '' ?>>Record Payment</button>
            </div>
        </form>
    </section>
</main>
</body>
</html>
