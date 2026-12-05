<?php
function productFormEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
$value = static fn(string $key, mixed $fallback = ''): string => productFormEscape($old[$key] ?? $product[$key] ?? $fallback);
?>
<!DOCTYPE html>
<html lang="en"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $product ? 'Edit' : 'Create' ?> Product | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204"><link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205"><link rel="stylesheet" href="assets/css/policies.css?v=ui-20261204">
</head><body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="page-container">
    <header class="page-header"><div><h1><?= $product ? 'Edit' : 'Create' ?> Insurance Product</h1><p>Define the coverage and standard premium for a product.</p></div><a href="index.php?page=products" class="btn btn-secondary">Back to Products</a></header>
    <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $message): ?><li><?= productFormEscape($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <section class="content-card"><form class="client-form" method="post" action="index.php?page=<?= $product ? 'edit-product&amp;id=' . (int) $product['product_id'] : 'create-product' ?>">
        <?= csrfField() ?><div class="form-grid">
            <div class="form-group"><label for="product_name">Product name</label><input id="product_name" name="product_name" maxlength="100" required value="<?= $value('product_name') ?>"></div>
            <div class="form-group"><label for="status">Status</label><select id="status" name="status"><option value="active"<?= $value('status', 'active') === 'active' ? ' selected' : '' ?>>Active</option><option value="inactive"<?= $value('status') === 'inactive' ? ' selected' : '' ?>>Inactive</option></select></div>
            <div class="form-group full-width"><label for="description">Description</label><textarea id="description" name="description" rows="4" required><?= $value('description') ?></textarea></div>
            <div class="form-group"><label for="coverage_limit">Coverage limit (RWF)</label><input id="coverage_limit" name="coverage_limit" type="number" min="0.01" step="0.01" required value="<?= $value('coverage_limit') ?>"></div>
            <div class="form-group"><label for="base_premium">Base premium (RWF)</label><input id="base_premium" name="base_premium" type="number" min="0.01" step="0.01" required value="<?= $value('base_premium') ?>"></div>
            <div class="form-group"><label for="duration_months">Duration (months)</label><input id="duration_months" name="duration_months" type="number" min="1" max="120" step="1" required value="<?= $value('duration_months', '12') ?>"></div>
        </div><div class="form-actions"><a href="index.php?page=products" class="btn btn-secondary">Cancel</a><button type="submit" class="btn btn-primary">Save Product</button></div>
    </form></section>
</main>
</body></html>
