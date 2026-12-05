
<?php
/** @var array $policy */
/** @var array $clients */

$errors = $_SESSION['policy_errors'] ?? [];
$old = $_SESSION['policy_old'] ?? [];

unset($_SESSION['policy_errors'], $_SESSION['policy_old']);

$currentClientId = $old['client_id'] ?? $policy['client_id'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Policy | INSURECARE</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/policies.css?v=ui-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="page-container">

    <div class="page-header">
        <div>
            <h1>Edit Insurance Policy</h1>
            <p>Only policies without payment history can be changed. Policy terms are copied from the catalogue.</p>
        </div>

        <a href="index.php?page=policies" class="btn btn-secondary">
            Back to Policies
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <strong>Please correct the following errors:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="content-card">

        <div class="card-header">
            <h2>Policy Information</h2>
        </div>

        <form
            method="POST"
            action="index.php?page=edit-policy&id=<?= (int) $policy['policy_id'] ?>"
            class="client-form"
        >
            <?= csrfField() ?>
            <div class="form-grid">

                <div class="form-group">
                    <label for="client_id">Select Client *</label>

                    <select name="client_id" id="client_id" required>
                        <option value="">Choose a client</option>

                        <?php foreach ($clients as $client): ?>
                            <option
                                value="<?= (int) $client['client_id'] ?>"
                                <?= (string) $currentClientId === (string) $client['client_id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars(
                                    $client['full_name']
                                ) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="product_id">Insurance Product *</label>
                    <select name="product_id" id="product_id" required>
                        <option value="">Choose an active product</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?= (int) $product['product_id'] ?>"
                                <?= (string) ($old['product_id'] ?? $policy['product_id'] ?? '') === (string) $product['product_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8') ?>
                                · RWF <?= number_format((float) $product['base_premium'], 2) ?>
                                · RWF <?= number_format((float) $product['coverage_limit'], 2) ?> coverage
                                · <?= (int) $product['duration_months'] ?> months
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>


            </div>

            <div class="form-actions">

                <a href="index.php?page=policies" class="btn btn-secondary">
                    Cancel
                </a>

                <button type="submit" class="btn btn-primary">
                    Update Policy
                </button>

            </div>

        </form>

    </div>

</main>
</body>
</html>
