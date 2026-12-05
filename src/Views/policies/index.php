
<?php

$success = $_SESSION['policy_success'] ?? null;
$error = $_SESSION['policy_error'] ?? null;
$initialSearchIds = $initialSearchIds ?? null;

unset($_SESSION['policy_success'], $_SESSION['policy_error']);

function policyStatusClass(string $status): string
{
    return match ($status) {
        'active' => 'status-active',
        'pending' => 'status-pending',
        'payment_pending' => 'status-pending',
        'expired' => 'status-expired',
        'cancelled' => 'status-cancelled',
        'suspended' => 'status-cancelled',
        default => ''
    };
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Policy Management | INSURECARE</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/policies.css?v=ui-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="page-container">

    <div class="page-header">
        <div>
            <h1>Policy Management</h1>
            <p>Manage insurance policies and their details.</p>
        </div>
        <div class="header-actions">
            <a href="index.php?page=renewals" class="btn btn-secondary">Renewal requests</a>
            <a href="index.php?page=create-policy" class="btn btn-primary">+ Create New Policy</a>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="content-card">

        <div class="card-header">
            <h2>All Insurance Policies</h2>

            <form method="GET" action="index.php" class="search-form"
                  data-search-url="index.php?page=api-search"
                  data-search-type="policies"
                  data-search-label="policies"
                  data-search-empty-message="No insurance policies found.">
                <input type="hidden" name="page" value="policies">

                <input
                    type="search"
                    name="search"
                    placeholder="Search policies..."
                    value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                >

                <button type="submit" class="btn btn-secondary">
                    Search
                </button>
                <span data-search-status role="status" aria-live="polite"></span>
            </form>
        </div>

        <div class="table-responsive">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>Policy Number</th>
                        <th>Client</th>
                        <th>Policy Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Premium</th>
                        <th>Coverage</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($policies)): ?>

                        <?php foreach ($policies as $policy): ?>

                            <tr
                                data-search-id="<?= (int) $policy['policy_id'] ?>"
                                <?= $initialSearchIds !== null && !isset($initialSearchIds[(string) $policy['policy_id']]) ? 'hidden' : '' ?>
                            >
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($policy['policy_number'], ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $policy['full_name']
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($policy['policy_type']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars((string) ($policy['start_date'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars((string) ($policy['end_date'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                </td>

                                <td>
                                    <?= number_format((float) $policy['premium'], 2) ?>
                                </td>

                                <td><?= $policy['coverage_amount'] !== null
                                    ? 'RWF ' . number_format((float) $policy['coverage_amount'], 2)
                                    : 'Not specified' ?></td>

                                <td>
                                    <span class="status-badge <?= policyStatusClass($policy['status']) ?>">
                                        <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $policy['status'])), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>

                                
<td class="action-buttons">

    <?php if ($policy['status'] === 'pending'): ?>
        <form method="POST" action="index.php?page=review-policy-purchase&amp;id=<?= (int) $policy['policy_id'] ?>" class="policy-review-actions">
            <?= csrfField() ?>
            <button type="submit" name="decision" value="approve" class="btn btn-success">Approve request</button>
            <button type="submit" name="decision" value="reject" class="btn btn-danger">Reject</button>
        </form>
    <?php endif; ?>

    <a
        href="index.php?page=view-policy&id=<?= (int) $policy['policy_id'] ?>"
        class="action-link view-link"
    >
        View
    </a>

    <?php if (!empty($policy['can_edit'])): ?>
        <a href="index.php?page=edit-policy&id=<?= (int) $policy['policy_id'] ?>" class="action-link edit-link">Edit</a>
    <?php endif; ?>

    <form
        method="POST"
        action="index.php?page=delete-policy&id=<?= (int) $policy['policy_id'] ?>"
        onsubmit="return confirm('Delete this policy only if it has no claims, payments, or renewal history?');"
    >
        <?= csrfField() ?>

        <button type="submit" class="action-link delete-link">
            Delete
        </button>
    </form>

</td>

                            </tr>

                        <?php endforeach; ?>

                        <tr data-search-empty <?= $initialSearchIds !== null && $initialSearchIds === [] ? '' : 'hidden' ?>>
                            <td colspan="9" class="empty-state">No insurance policies found.</td>
                        </tr>

                    <?php else: ?>
                        <tr data-search-empty>
                            <td colspan="9" class="empty-state">
                                No insurance policies found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</main>
<script src="assets/js/live-search.js?v=20261203-api-search" defer></script>
</body>
</html>
