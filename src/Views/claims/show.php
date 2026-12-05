<?php
$success = $_SESSION['claim_success'] ?? '';
$error = $_SESSION['claim_error'] ?? '';
unset($_SESSION['claim_success'], $_SESSION['claim_error']);

function claimShowEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$statusLabel = ucfirst(str_replace('_', ' ', $claim['status']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Claim Details | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/claims.css?v=ui-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="claims-container">
    <header class="claims-header">
        <div>
            <h1>Claim <?= (int) $claim['claim_id'] ?></h1>
            <p><?= $isClient ? 'Track the claim status and review its decision.' : 'Review the claim details and supporting documents.' ?></p>
        </div>
        <a href="index.php?page=claims" class="btn btn-secondary">
            <?= $isClient ? 'Back to My Claims' : 'Back to Claims' ?>
        </a>
    </header>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success" role="status"><?= claimShowEscape($success) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><?= claimShowEscape($error) ?></div>
    <?php endif; ?>

    <section class="claims-table-section">
        <div class="claim-details-grid">
            <div class="detail-item">
                <span>Client</span>
                <strong><?= claimShowEscape($claim['full_name']) ?></strong>
            </div>
            <div class="detail-item">
                <span>Policy</span>
                <strong><?= claimShowEscape($claim['policy_type']) ?> - <?= (int) $claim['policy_id'] ?></strong>
            </div>
            <div class="detail-item">
                <span>Claim Date</span>
                <strong><?= claimShowEscape($claim['claim_date']) ?></strong>
            </div>
            <div class="detail-item">
                <span>Claimed Amount</span>
                <strong><?= number_format((float) $claim['amount'], 2) ?> RWF</strong>
            </div>
            <?php if ($claim['approved_amount'] !== null): ?>
                <div class="detail-item"><span>Approved Compensation</span><strong><?= number_format((float) $claim['approved_amount'], 2) ?> RWF</strong></div>
                <div class="detail-item"><span>Settled</span><strong><?= number_format((float) $claim['settled_amount'], 2) ?> RWF</strong></div>
                <div class="detail-item"><span>Remaining Settlement</span><strong><?= number_format((float) $claim['remaining_settlement'], 2) ?> RWF</strong></div>
                <div class="detail-item"><span>Settlement Status</span><strong><?= claimShowEscape(ucfirst(str_replace('_', ' ', $claim['settlement_status']))) ?></strong></div>
            <?php endif; ?>
            <div class="detail-item"><span>Submitted At</span><strong><?= claimShowEscape($claim['submitted_at']) ?></strong></div>
            <?php if (!empty($claim['decision_at'])): ?>
                <div class="detail-item"><span>Decision At</span><strong><?= claimShowEscape($claim['decision_at']) ?></strong></div>
            <?php endif; ?>
            <div class="detail-item">
                <span>Status</span>
                <strong><span class="status-badge status-<?= claimShowEscape($claim['status']) ?>"><?= claimShowEscape($statusLabel) ?></span></strong>
            </div>
            <div class="detail-item">
                <span>Policy Coverage</span>
                <strong><?= claimShowEscape($claim['start_date']) ?> to <?= claimShowEscape($claim['end_date']) ?></strong>
            </div>
            <?php if (!empty($claim['reviewer_name'])): ?>
                <div class="detail-item">
                    <span>Reviewed By</span>
                    <strong><?= claimShowEscape($claim['reviewer_name']) ?></strong>
                </div>
            <?php endif; ?>
        </div>
        <div class="claim-description">
            <h2>Incident Description</h2>
            <p><?= claimShowEscape($claim['description']) ?></p>
        </div>

        <?php if ($claim['status'] === 'rejected' && !empty($claim['rejection_reason'])): ?>
            <div class="claim-rejection-reason" role="note">
                <h2>Reason for Rejection</h2>
                <p><?= claimShowEscape($claim['rejection_reason']) ?></p>
            </div>
        <?php endif; ?>

        <section class="claim-documents">
            <h2>Supporting Documents</h2>
            <?php if ($documents): ?>
                <ul>
                    <?php foreach ($documents as $document): ?>
                        <li>
                            <a href="index.php?page=download-claim-document&amp;id=<?= (int) $document['document_id'] ?>">
                                <?= claimShowEscape($document['original_name']) ?>
                            </a>
                            <span><?= number_format((int) $document['file_size'] / 1024) ?> KB</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No supporting documents were attached to this claim.</p>
            <?php endif; ?>
        </section>

        <?php if ($claim['approved_amount'] !== null): ?>
            <section class="claim-documents" aria-labelledby="settlementHistoryHeading">
                <h2 id="settlementHistoryHeading">Settlement History</h2>
                <?php if ($settlements): ?>
                    <div class="table-responsive">
                        <table class="claims-table">
                            <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>Recorded by</th></tr></thead>
                            <tbody>
                                <?php foreach ($settlements as $settlement): ?>
                                    <tr>
                                        <td><?= claimShowEscape($settlement['payment_date']) ?></td>
                                        <td>RWF <?= number_format((float) $settlement['amount'], 2) ?></td>
                                        <td><?= claimShowEscape($settlement['method']) ?></td>
                                        <td><?= claimShowEscape($settlement['reference'] ?: 'N/A') ?></td>
                                        <td><?= claimShowEscape($settlement['recorded_by_name']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No settlement has been recorded.</p>
                <?php endif; ?>
                <?php if ($isAdmin && $canRecordSettlement): ?>
                    <form method="POST" action="index.php?page=settle-claim&amp;id=<?= (int) $claim['claim_id'] ?>" class="claim-settlement-form">
                        <?= csrfField() ?>
                        <h3>Record a partial or final settlement</h3>
                        <p>Remaining approved balance: RWF <?= number_format((float) $claim['remaining_settlement'], 2) ?></p>
                        <label for="settlement_amount">Amount paid (RWF)</label>
                        <input type="number" id="settlement_amount" name="settlement_amount" min="0.01" max="<?= htmlspecialchars((string) $claim['remaining_settlement'], ENT_QUOTES, 'UTF-8') ?>" step="0.01" required>
                        <label for="payment_date">Payment date</label>
                        <input type="date" id="payment_date" name="payment_date" max="<?= date('Y-m-d') ?>" required>
                        <label for="settlement_method">Method</label>
                        <select id="settlement_method" name="method" required>
                            <option value="">Select a method</option>
                            <option>Cash</option><option>Mobile Money</option><option>Bank Transfer</option><option>Card</option>
                        </select>
                        <label for="settlement_reference">Reference (optional)</label>
                        <input type="text" id="settlement_reference" name="reference" maxlength="100">
                        <button type="submit" class="btn btn-primary">Record Settlement</button>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <div class="form-actions">
            <?php if ($isAdmin && $claim['status'] === 'pending'): ?>
                <a href="index.php?page=edit-claim&amp;id=<?= (int) $claim['claim_id'] ?>"
                   class="btn btn-edit">Edit Claim</a>
            <?php endif; ?>
            <a href="index.php?page=claims" class="btn btn-secondary">Close</a>
        </div>

        <?php if ($isAdmin && in_array($claim['status'], ['pending', 'under_review'], true)): ?>
            <section class="claim-review-panel" aria-labelledby="claimReviewHeading">
                <h2 id="claimReviewHeading">Review Decision</h2>
                <div class="claim-review-actions">
                    <?php if ($claim['status'] === 'pending'): ?>
                        <form method="POST" action="index.php?page=process-claim&amp;id=<?= (int) $claim['claim_id'] ?>">
                            <?= csrfField() ?>
                            <input type="hidden" name="status" value="under_review">
                            <button type="submit" class="btn btn-secondary">Mark Under Review</button>
                        </form>
                    <?php endif; ?>
                    <form method="POST" action="index.php?page=process-claim&amp;id=<?= (int) $claim['claim_id'] ?>">
                        <?= csrfField() ?>
                        <input type="hidden" name="status" value="approved">
                        <label for="approved_amount">Approved compensation (RWF) *</label>
                        <input type="number" id="approved_amount" name="approved_amount" min="0.01" max="<?= htmlspecialchars((string) $claim['amount'], ENT_QUOTES, 'UTF-8') ?>" step="0.01" value="<?= htmlspecialchars((string) $claim['amount'], ENT_QUOTES, 'UTF-8') ?>" required>
                        <button type="submit" class="btn btn-primary">Approve Claim</button>
                    </form>
                </div>
                <form method="POST" action="index.php?page=process-claim&amp;id=<?= (int) $claim['claim_id'] ?>" class="claim-rejection-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="status" value="rejected">
                    <label for="rejection_reason">Reason for rejection *</label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="3" maxlength="2000" required></textarea>
                    <button type="submit" class="btn btn-delete">Reject Claim</button>
                </form>
            </section>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
