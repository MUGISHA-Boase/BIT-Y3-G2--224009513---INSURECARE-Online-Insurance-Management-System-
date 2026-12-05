<?php
function productEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insurance Products | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head><body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="clients-container">
    <header class="clients-header"><div><h1>Insurance Products</h1><p>Manage the products offered in the client portal.</p></div><a class="btn btn-primary" href="index.php?page=create-product">Create Product</a></header>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?= productEscape($success) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-error"><?= productEscape($error) ?></div><?php endif; ?>
    <section class="clients-table-section"><div class="table-responsive"><table class="clients-table">
        <thead><tr><th>Product</th><th>Coverage</th><th>Base premium</th><th>Duration</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody><?php if (!$products): ?><tr><td colspan="6">No products are configured.</td></tr><?php endif; ?>
        <?php foreach ($products as $product): ?><tr>
            <td><strong><?= productEscape($product['product_name']) ?></strong><br><small><?= productEscape($product['description']) ?></small></td>
            <td>RWF <?= number_format((float) $product['coverage_limit'], 2) ?></td>
            <td>RWF <?= number_format((float) $product['base_premium'], 2) ?></td>
            <td><?= (int) $product['duration_months'] ?> months</td>
            <td><?= productEscape(ucfirst($product['status'])) ?></td>
            <td class="action-buttons product-actions"><a class="btn btn-edit" href="index.php?page=edit-product&amp;id=<?= (int) $product['product_id'] ?>">Edit</a>
                <form method="post" action="index.php?page=<?= $product['status'] === 'active' ? 'deactivate-product' : 'activate-product' ?>&amp;id=<?= (int) $product['product_id'] ?>">
                    <?= csrfField() ?><button class="btn <?= $product['status'] === 'active' ? 'btn-product-deactivate' : 'btn-product-activate' ?>" type="submit"><?= $product['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                </form>
            </td>
        </tr><?php endforeach; ?></tbody>
    </table></div></section>
</main>
</body></html>
