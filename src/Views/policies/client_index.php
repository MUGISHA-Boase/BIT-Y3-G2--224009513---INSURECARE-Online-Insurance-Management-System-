<?php
$policies = $policies ?? [];
$renewals = $renewals ?? [];
$success = $_SESSION['policy_success'] ?? '';
$error = $_SESSION['policy_error'] ?? '';
$policyGroups = [
    'active' => [
        'title' => 'Active Policies',
        'description' => 'Coverage is currently in force.',
        'policies' => [],
    ],
    'payment_pending' => [
        'title' => 'Awaiting Payment',
        'description' => 'Coverage begins after the first payment is verified.',
        'policies' => [],
    ],
    'pending' => [
        'title' => 'Awaiting Review',
        'description' => 'These requests are waiting for an administrator decision.',
        'policies' => [],
    ],
    'other' => [
        'title' => 'Past or Inactive Policies',
        'description' => 'Expired, cancelled, or otherwise inactive policies.',
        'policies' => [],
    ],
];
foreach ($policies as $policy) {
    $status = strtolower(trim((string) $policy['status']));
    $group = in_array($status, ['active', 'payment_pending', 'pending'], true)
        ? $status
        : 'other';
    $policyGroups[$group]['policies'][] = $policy;
}
unset($_SESSION['policy_success'], $_SESSION['policy_error']);
function clientPolicyEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Policies | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/policies.css?v=client-policy-surfaces-20261205">
</head>
<body class="client-policies-page">
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="page-container">
    <header class="page-header">
        <div><h1>My Policies</h1><p>Review and purchase insurance coverage.</p></div>
        <a href="index.php?page=purchase-policy" class="btn btn-primary">+ Purchase Policy</a>
    </header>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?= clientPolicyEscape($success) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-error"><?= clientPolicyEscape($error) ?></div><?php endif; ?>
    <div class="content-card policy-groups-card">
        <div class="policy-groups-header">
            <div>
                <h2>Your Policies</h2>
                <p><?= count($policies) ?> <?= count($policies) === 1 ? 'policy' : 'policies' ?> linked to your account</p>
            </div>
        </div>
        <?php if ($policies): ?>
            <div class="policy-status-groups">
                <?php foreach ($policyGroups as $groupKey => $group): ?>
                    <?php if ($group['policies']): ?>
                        <section class="policy-status-group policy-status-group-<?= clientPolicyEscape($groupKey) ?>">
                            <header class="policy-status-group-heading">
                                <div>
                                    <h3><?= clientPolicyEscape($group['title']) ?></h3>
                                    <p><?= clientPolicyEscape($group['description']) ?></p>
                                </div>
                                <span class="policy-group-count"><?= count($group['policies']) ?></span>
                            </header>
                            <div class="client-policy-card-grid">
                                <?php foreach ($group['policies'] as $policy): ?>
                                    <?php
                                    $status = strtolower(trim((string) $policy['status']));
                                    $statusClass = $status === 'payment_pending'
                                        ? 'status-pending'
                                        : (in_array($status, ['active', 'pending', 'expired', 'cancelled', 'suspended'], true)
                                            ? 'status-' . $status
                                            : 'status-pending');
                                    $startDate = !empty($policy['start_date']) ? date_create((string) $policy['start_date']) : false;
                                    $endDate = !empty($policy['end_date']) ? date_create((string) $policy['end_date']) : false;
                                    $startLabel = $startDate
                                        ? $startDate->format('M d, Y')
                                        : ($status === 'pending'
                                            ? 'After approval and payment'
                                            : ($status === 'payment_pending' ? 'After payment verification' : 'Not active'));
                                    ?>
                                    <article class="client-policy-card">
                                        <header class="client-policy-card-header">
                                            <div class="client-policy-identity">
                                                <span class="policy-avatar"><?= strtoupper(substr(trim((string) $policy['policy_type']), 0, 1)) ?></span>
                                                <div>
                                                    <span class="client-policy-number"><?= clientPolicyEscape($policy['policy_number']) ?></span>
                                                    <h4><?= clientPolicyEscape($policy['policy_type']) ?></h4>
                                                </div>
                                            </div>
                                            <span class="policy-status <?= $statusClass ?>">
                                                <?= clientPolicyEscape(ucfirst(str_replace('_', ' ', $status))) ?>
                                            </span>
                                        </header>

                                        <div class="client-policy-financials">
                                            <div>
                                                <span>Premium</span>
                                                <strong>RWF <?= number_format((float) $policy['premium'], 2) ?></strong>
                                            </div>
                                            <div>
                                                <span>Coverage limit</span>
                                                <strong><?= $policy['coverage_amount'] !== null
                                                    ? 'RWF ' . number_format((float) $policy['coverage_amount'], 2)
                                                    : 'Not specified' ?></strong>
                                            </div>
                                        </div>

                                        <div class="client-policy-dates">
                                            <div>
                                                <span>Coverage starts</span>
                                                <strong><?= clientPolicyEscape($startLabel) ?></strong>
                                            </div>
                                            <div>
                                                <span>Coverage ends</span>
                                                <strong><?= $endDate ? $endDate->format('M d, Y') : 'Not active yet' ?></strong>
                                            </div>
                                        </div>

                                        <?php if (!empty($policy['can_delete'])
                                            || !empty($policy['can_request_renewal'])
                                            || $status === 'payment_pending'): ?>
                                            <footer class="client-policy-card-actions">
                                                <?php if ($status === 'payment_pending'): ?>
                                                    <a href="index.php?page=make-payment&amp;id=<?= (int) $policy['policy_id'] ?>"
                                                       class="btn btn-primary">
                                                        Continue to payment
                                                    </a>
                                                <?php elseif (!empty($policy['can_request_renewal'])): ?>
                                                    <form method="POST" action="index.php?page=request-renewal&amp;id=<?= (int) $policy['policy_id'] ?>">
                                                        <?= csrfField() ?>
                                                        <button type="submit" class="btn btn-secondary">Request renewal</button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if (!empty($policy['can_delete'])): ?>
                                                    <form method="POST"
                                                          action="index.php?page=delete-policy&amp;id=<?= (int) $policy['policy_id'] ?>"
                                                          class="policy-cancel-purchase-form"
                                                          onsubmit="return confirm('Remove this policy purchase? This is only allowed before payment or related activity.');">
                                                        <?= csrfField() ?>
                                                        <button type="submit" class="btn btn-danger">Remove purchase</button>
                                                    </form>
                                                <?php endif; ?>
                                            </footer>
                                        <?php endif; ?>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="policy-empty-state">
                <h3>No policies yet</h3>
                <p>Choose an insurance product to get started.</p>
                <a href="index.php?page=purchase-policy" class="btn btn-primary">Browse insurance products</a>
            </div>
        <?php endif; ?>
    </div>
    <div class="content-card policy-table-card">
        <h2>Renewal requests</h2>
        <?php if ($renewals): ?>
            <div class="table-responsive">
                <table class="policy-table">
                    <thead>
                        <tr><th>Policy</th><th>Requested</th><th>Renewal premium</th><th>Term</th><th>Coverage dates</th><th>Status / action</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($renewals as $renewal): ?>
                        <tr>
                            <td><?= clientPolicyEscape($renewal['policy_type']) ?> · <?= clientPolicyEscape($renewal['policy_number']) ?></td>
                            <td><?= clientPolicyEscape($renewal['requested_at']) ?></td>
                            <td>RWF <?= number_format((float) $renewal['renewal_premium'], 2) ?></td>
                            <td><?= (int) $renewal['duration_months'] ?> months</td>
                            <td><?= clientPolicyEscape($renewal['new_start_date'] ?? 'After payment verification') ?>
                                <?= !empty($renewal['new_end_date']) ? ' – ' . clientPolicyEscape($renewal['new_end_date']) : '' ?></td>
                            <td>
                                <?= clientPolicyEscape(ucfirst(str_replace('_', ' ', $renewal['status']))) ?>
                                <?php if (!empty($renewal['can_pay'])): ?>
                                    <a class="btn btn-primary" href="index.php?page=make-renewal-payment&amp;id=<?= (int) $renewal['renewal_id'] ?>">Pay / submit proof</a>
                                <?php endif; ?>
                                <?php if (!empty($renewal['rejection_reason'])): ?>
                                    <small><?= clientPolicyEscape($renewal['rejection_reason']) ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No renewal requests yet. You can request renewal within 60 days of an eligible policy's expiry.</p>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
