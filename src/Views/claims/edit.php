<?php
$errors = $_SESSION['claim_errors'] ?? [];
$old = $_SESSION['claim_old'] ?? [];
unset($_SESSION['claim_errors'], $_SESSION['claim_old']);

function claimEditEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Claim | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/claims.css?v=ui-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="claims-container">
    <header class="claims-header">
        <div>
            <h1>Edit Claim <?= (int) $claim['claim_id'] ?></h1>
            <p>Update the pending claim details.</p>
        </div>
        <a href="index.php?page=claims" class="btn btn-secondary">Back to Claims</a>
    </header>

    <?php if ($errors): ?>
        <div class="alert alert-error" role="alert">
            <?php foreach ($errors as $error): ?>
                <div><?= claimEditEscape($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="claims-form-section">
        <form class="claims-form" method="POST" action="index.php?page=edit-claim&amp;id=<?= (int) $claim['claim_id'] ?>">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="policy_id">Active Policy *</label>
                <select id="policy_id" name="policy_id" required>
                    <option value="">Select an active policy</option>
                    <?php foreach ($policies as $policy): ?>
                        <?php $selectedPolicy = $old['policy_id'] ?? $claim['policy_id']; ?>
                        <option value="<?= (int) $policy['policy_id'] ?>"
                            <?= (int) $selectedPolicy === (int) $policy['policy_id'] ? 'selected' : '' ?>>
                            <?= claimEditEscape($policy['policy_type']) ?> - <?= (int) $policy['policy_id'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!$policies): ?>
                    <small class="form-hint">No active policies are available.</small>
                <?php endif; ?>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="claim_date">Claim Date *</label>
                    <input type="date" id="claim_date" name="claim_date"
                           value="<?= claimEditEscape($old['claim_date'] ?? $claim['claim_date']) ?>"
                           max="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label for="claimed_amount">Claimed Amount (RWF) *</label>
                    <input type="number" id="claimed_amount" name="claimed_amount" min="0.01" step="0.01"
                           value="<?= claimEditEscape($old['claimed_amount'] ?? $claim['amount']) ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label for="description">Incident Description *</label>
                <textarea id="description" name="description" rows="5" required><?= claimEditEscape($old['description'] ?? $claim['description']) ?></textarea>
            </div>
            <div class="form-actions">
                <a href="index.php?page=claims" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </section>
</main>
</body>
</html>
