
<?php

$policies = $policies ?? [];

$errors = $_SESSION['claim_errors'] ?? [];
$old = $_SESSION['claim_old'] ?? [];

unset(
    $_SESSION['claim_errors'],
    $_SESSION['claim_old']
);

function claimEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register Claim | INSURECARE</title>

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
                <a href="index.php">Dashboard</a> /
                <a href="index.php?page=claims">Claims</a> /
                Register Claim
            </span>

            <h1>Register New Claim</h1>

            <p>
                Submit a new insurance claim for an existing policy.
            </p>

        </div>

        <div class="claims-header-actions">

            <a href="index.php?page=claims"
               class="btn btn-secondary">
                ← Back to Claims
            </a>

        </div>

    </header>


    <!-- FORM SECTION -->

    <section class="claims-form-section">

        <div class="claims-form-heading">

            <h2>Claim Information</h2>

            <p>
                Complete all required fields to register an insurance claim.
            </p>

        </div>


        <!-- VALIDATION ERRORS -->

        <?php if (!empty($errors)): ?>

            <div class="alert alert-error">

                <strong>Please correct the following errors:</strong>

                <ul>
                    <?php foreach ($errors as $message): ?>

                        <li>
                            <?= claimEscape($message) ?>
                        </li>

                    <?php endforeach; ?>
                </ul>

            </div>

        <?php endif; ?>


        <!-- REGISTRATION FORM -->

        <form
            action="index.php?page=create-claim"
            method="POST"
            class="claims-form"
            enctype="multipart/form-data"
        >
            <?= csrfField() ?>

            <!-- POLICY SELECTION -->

            <div class="form-group">

                <label for="policy_id">
                    Insurance Policy <span>*</span>
                </label>

                <select
                    name="policy_id"
                    id="policy_id"
                    required
                >

                    <option value="">
                        Select an eligible policy
                    </option>

                    <?php foreach ($policies as $policy): ?>

                        <?php
                        $clientName = trim(
                            ($policy['full_name'] ?? '')
                        );
                        ?>

                        <option
                            value="<?= (int) $policy['policy_id'] ?>"
                            <?= (string) ($old['policy_id'] ?? '') ===
                                (string) $policy['policy_id'] ? 'selected' : '' ?>
                        >

                            <?= claimEscape($policy['policy_type']) ?>
                            (<?= claimEscape($clientName) ?>)

                        </option>

                    <?php endforeach; ?>

                </select>

                <?php if (empty($policies)): ?>

                    <small class="form-hint">
                        No eligible policies are available.
                        Claims must reference a policy that covered the incident date.
                    </small>

                <?php endif; ?>

            </div>


            <!-- CLAIM DATE AND AMOUNT -->

            <div class="form-row">

                <div class="form-group">

                    <label for="claim_date">
                        Claim Date <span>*</span>
                    </label>

                    <input
                        type="date"
                        name="claim_date"
                        id="claim_date"
                        value="<?= claimEscape($old['claim_date'] ?? date('Y-m-d')) ?>"
                        max="<?= date('Y-m-d') ?>"
                        required
                    >


                </div>


                <div class="form-group">

                    <label for="claimed_amount">
                        Amount (RWF) <span>*</span>
                    </label>

                    <input
                        type="number"
                        name="claimed_amount"
                        id="claimed_amount"
                        placeholder="e.g. 500000"
                        value="<?= claimEscape($old['claimed_amount'] ?? '') ?>"
                        min="0.01"
                        step="0.01"
                        required
                    >

                    <small class="form-hint">
                        Enter the amount being claimed.
                    </small>

                </div>

            </div>


            <!-- INCIDENT DESCRIPTION -->

            <div class="form-group">

                <label for="description">
                    Incident Description <span>*</span>
                </label>

                <textarea
                    name="description"
                    id="description"
                    rows="6"
                    placeholder="Describe the incident, what happened and the circumstances surrounding the claim..."
                    required
                ><?= claimEscape($old['description'] ?? '') ?></textarea>

                <small class="form-hint">
                    Provide clear and accurate information about the incident.
                </small>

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


            <!-- INFORMATION NOTICE -->

            <div class="claim-notice">

                <strong>Important Information</strong>

                <p>
                    Submitted claims will initially receive Pending status.
                    An authorised user must review the claim before an
                    approval or rejection decision is recorded.
                </p>

            </div>


            <!-- FORM ACTIONS -->

            <div class="form-actions">

                <a href="index.php?page=claims"
                   class="btn btn-secondary">
                    Cancel
                </a>

                <button
                    type="submit"
                    class="btn btn-primary"
                    <?= empty($policies) ? 'disabled' : '' ?>
                >
                    Submit Claim
                </button>

            </div>

        </form>

    </section>


    <!-- FOOTER -->

    <footer class="claims-footer">
        INSURECARE Insurance Management System
        &copy; <?= date('Y') ?>. All rights reserved.
    </footer>

</main>

</body>
</html>
