<?php
$policies = $policies ?? [];
$old = $_SESSION['claim_old'] ?? [];
$errors = $_SESSION['claim_errors'] ?? [];
unset($_SESSION['claim_old'], $_SESSION['claim_errors']);
function clientClaimFormEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Claim | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/claims.css?v=ui-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="claims-container">
    <header class="claims-header">
        <div><h1>Submit Insurance Claim</h1><p>Provide the claim date, amount, and incident details.</p></div>
        <a href="index.php?page=claims" class="btn btn-secondary">My Claims</a>
    </header>
    <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?><div><?= clientClaimFormEscape($error) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="claims-form-card">
        <form method="POST" action="index.php?page=create-claim" enctype="multipart/form-data">
            <?= csrfField() ?>
            <div class="form-row">
                <div class="form-group">
                    <label for="policy_id">Policy Covering the Incident *</label>
                    <select id="policy_id" name="policy_id" required>
                        <option value="">Select a policy that covered the incident date</option>
                        <?php foreach ($policies as $policy): ?>
                            <option value="<?= (int) $policy['policy_id'] ?>" <?= (int) ($old['policy_id'] ?? 0) === (int) $policy['policy_id'] ? 'selected' : '' ?>>
                                <?= clientClaimFormEscape($policy['policy_type']) ?> - <?= (int) $policy['policy_id'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!$policies): ?>
                        <small class="form-hint">No eligible policies are linked to your account.</small>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="claim_date">Claim Date *</label>
                    <input type="date" id="claim_date" name="claim_date"
                           value="<?= clientClaimFormEscape($old['claim_date'] ?? date('Y-m-d')) ?>"
                           max="<?= date('Y-m-d') ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label for="claimed_amount">Claimed Amount (RWF) *</label>
                <input type="number" id="claimed_amount" name="claimed_amount" min="0.01" step="0.01"
                       value="<?= clientClaimFormEscape($old['claimed_amount'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="description">Incident Description *</label>
                <textarea id="description" name="description" rows="5" required><?= clientClaimFormEscape($old['description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label for="supporting_documents">Supporting Documents</label>
                <input
                    type="file"
                    id="supporting_documents"
                    name="supporting_documents[]"
                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                    multiple
                >
                <small class="form-hint">Optional: attach up to five PDF, JPG, or PNG files, each up to 5 MB.</small>
            </div>
            <div class="form-actions">
                <a href="index.php?page=claims" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" <?= !$policies ? 'disabled' : '' ?>>Submit Claim</button>
            </div>
        </form>
    </div>
</main>
</body>
</html>
