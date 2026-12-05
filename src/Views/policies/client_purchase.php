<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Policy | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/policies.css?v=ui-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php
$success = $_SESSION['policy_success'] ?? '';
$error = $_SESSION['policy_error'] ?? '';
unset($_SESSION['policy_success'], $_SESSION['policy_error']);
?>
<main class="page-container">
    <header class="page-header">
        <div><h1>Available Insurance Products</h1><p>Choose a product to continue directly to payment. Coverage starts after an administrator verifies your first payment.</p></div>
        <a href="index.php?page=policies" class="btn btn-secondary">My Policies</a>
    </header>
    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <div class="dashboard-grid product-catalog-grid">
        <?php foreach ($plans as $plan): ?>
            <article class="dashboard-card">
                <h4><?= htmlspecialchars($plan['policy_type'], ENT_QUOTES, 'UTF-8') ?></h4>
                <p class="product-description"><?= htmlspecialchars($plan['description'], ENT_QUOTES, 'UTF-8') ?></p>
                <p class="product-coverage">Coverage limit: RWF <?= number_format((float) $plan['coverage_limit'], 2) ?></p>
                <p class="product-term">Policy term: <?= (int) $plan['duration_months'] ?> months</p>
                <strong>Estimated premium: RWF <?= number_format((float) $plan['premium'], 2) ?></strong>
                <form method="POST" action="index.php?page=purchase-policy" style="margin-top:16px">
                    <?= csrfField() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $plan['product_id'] ?>">
                    <button type="submit" class="btn btn-primary">Purchase and Continue to Payment</button>
                </form>
            </article>
        <?php endforeach; ?>
        <?php if (!$plans): ?><p>No insurance products are currently available. Please check again later.</p><?php endif; ?>
    </div>
</main>
</body>
</html>
