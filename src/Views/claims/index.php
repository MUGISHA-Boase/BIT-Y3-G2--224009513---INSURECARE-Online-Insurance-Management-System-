
<?php

$claims = $claims ?? [];
$initialSearchIds = $initialSearchIds ?? null;

$success = $_SESSION['claim_success'] ?? '';
$error = $_SESSION['claim_error'] ?? '';
$errors = $_SESSION['claim_errors'] ?? [];

unset(
    $_SESSION['claim_success'],
    $_SESSION['claim_error'],
    $_SESSION['claim_errors'],
    $_SESSION['claim_old']
);

// Calculate claim statistics
$totalClaims = count($claims);
$pendingClaims = 0;
$underReviewClaims = 0;
$approvedClaims = 0;
$rejectedClaims = 0;

foreach ($claims as $item) {
    switch ($item['status']) {
        case 'pending':
            $pendingClaims++;
            break;

        case 'under_review':
            $underReviewClaims++;
            break;

        case 'approved':
            $approvedClaims++;
            break;

        case 'rejected':
            $rejectedClaims++;
            break;
    }
}

// Search claims
$search = trim($_GET['search'] ?? '');

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Claims Management | INSURECARE</title>

    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/claims.css?v=ui-20261204">
</head>

<body>

<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="claims-container">

    <!-- PAGE HEADER -->
    <header class="claims-header">

        <div>
            <span class="page-breadcrumb">
                <a href="index.php">Dashboard</a> / Claims
            </span>

            <h1>Claims Management</h1>

            <p>
                Monitor, review and manage insurance claims.
            </p>
        </div>

        <div class="claims-header-actions">

            <a href="index.php" class="btn btn-secondary">
                ← Dashboard
            </a>

            <a href="index.php?page=create-claim"
               class="btn btn-primary">
                + Register Claim
            </a>

        </div>

    </header>


    <!-- FLASH MESSAGES -->

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $message): ?>
                    <li>
                        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>


    <!-- CLAIM STATISTICS -->

    <section class="claims-stats">

        <article class="stat-card total">
            <div class="stat-icon">📋</div>

            <div>
                <span>Total Claims</span>
                <h2><?= $totalClaims ?></h2>
            </div>
        </article>


        <article class="stat-card pending">
            <div class="stat-icon">⏳</div>

            <div>
                <span>Pending Claims</span>
                <h2><?= $pendingClaims ?></h2>
            </div>
        </article>

        <article class="stat-card review">
            <div class="stat-icon">🔎</div>

            <div>
                <span>Under Review</span>
                <h2><?= $underReviewClaims ?></h2>
            </div>
        </article>


        <article class="stat-card approved">
            <div class="stat-icon">✓</div>

            <div>
                <span>Approved Claims</span>
                <h2><?= $approvedClaims ?></h2>
            </div>
        </article>


        <article class="stat-card rejected">
            <div class="stat-icon">✕</div>

            <div>
                <span>Rejected Claims</span>
                <h2><?= $rejectedClaims ?></h2>
            </div>
        </article>

    </section>


    <!-- CLAIMS TABLE -->

    <section class="claims-table-section">

        <div class="section-heading">

            <div>
                <h2>Insurance Claims</h2>

                <p>
                    View and manage submitted insurance claims.
                </p>
            </div>

            <span class="records-count">
                <?= count($claims) ?> records found
            </span>

        </div>


        <!-- SEARCH TOOLBAR -->

        <div class="claims-toolbar">

            <form method="GET" action="index.php" class="search-form"
                  data-search-url="index.php?page=api-search"
                  data-search-type="claims"
                  data-search-label="claims"
                  data-search-empty-message="No matching claims found.">

                <input type="hidden" name="page" value="claims">

                <input
                    type="search"
                    name="search"
                    placeholder="Search claim number, client or policy..."
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                >

                <button type="submit" class="btn btn-primary">
                    Search
                </button>
                <span data-search-status role="status" aria-live="polite"></span>

                <?php if ($search !== ''): ?>
                    <a href="index.php?page=claims"
                       class="btn btn-secondary">
                        Clear
                    </a>
                <?php endif; ?>

            </form>

        </div>


        <!-- TABLE -->

        <div class="table-responsive">

            <table class="claims-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Claim Number</th>
                        <th>Client</th>
                        <th>Policy Number</th>
                        <th>Incident Date</th>
                        <th>Claimed Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>


                <tbody>

                <?php if (!empty($claims)): ?>

                    <?php foreach ($claims as $index => $claim): ?>

                        <?php
                        $clientName = trim(
                            ($claim['full_name'] ?? '')
                        );

                        $status = $claim['status'] ?? 'pending';
                        $statusLabel = ucfirst(str_replace('_', ' ', $status));
                        ?>

                        <tr
                            data-search-id="<?= (int) $claim['claim_id'] ?>"
                            <?= $initialSearchIds !== null && !isset($initialSearchIds[(string) $claim['claim_id']]) ? 'hidden' : '' ?>
                        >

                            <td><?= $index + 1 ?></td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars(
                                        (string) $claim['claim_id'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $clientName,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    (string) ($claim['policy_id'] ?? ''),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $claim['claim_date'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= number_format(
                                        (float) $claim['amount'],
                                        2
                                    ) ?> RWF
                                </strong>
                            </td>

                            <td>
                                <span class="status-badge status-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>

                            <td>

                                <div class="action-buttons">

                                    <a
                                        href="index.php?page=view-claim&id=<?= (int) $claim['claim_id'] ?>"
                                        class="btn btn-view"
                                    >
                                        View
                                    </a>

                                    <?php if ($status === 'pending'): ?>

                                        <a
                                            href="index.php?page=edit-claim&id=<?= (int) $claim['claim_id'] ?>"
                                            class="btn btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            action="index.php?page=delete-claim&id=<?= (int) $claim['claim_id'] ?>"
                                            method="POST"
                                            class="delete-form"
                                            onsubmit="return confirm('Are you sure you want to delete this claim?');"
                                        >
                                            <?= csrfField() ?>

                                            <button
                                                type="submit"
                                                class="btn btn-delete"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <tr data-search-empty <?= $initialSearchIds !== null && $initialSearchIds === [] ? '' : 'hidden' ?>>
                        <td colspan="8">
                            <div class="empty-state">
                                <h3>No matching claims found</h3>
                                <p>Try another search term.</p>
                            </div>
                        </td>
                    </tr>

                <?php else: ?>

                    <tr data-search-empty>
                        <td colspan="8">

                            <div class="empty-state">

                                <div class="empty-icon">📋</div>

                                <h3>
                                    <?= $search !== ''
                                        ? 'No matching claims found'
                                        : 'No claims registered yet' ?>
                                </h3>

                                <p>
                                    <?= $search !== ''
                                        ? 'Try another search term.'
                                        : 'Start by registering your first insurance claim.' ?>
                                </p>

                                <?php if ($search === ''): ?>
                                    <a href="index.php?page=create-claim"
                                       class="btn btn-primary">
                                        Register First Claim
                                    </a>
                                <?php endif; ?>

                            </div>

                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- FOOTER -->

    <footer class="claims-footer">
        INSURECARE Insurance Management System
        &copy; <?= date('Y') ?>. All rights reserved.
    </footer>

</main>
<script src="assets/js/live-search.js?v=20261203-api-search" defer></script>
</body>
</html>
