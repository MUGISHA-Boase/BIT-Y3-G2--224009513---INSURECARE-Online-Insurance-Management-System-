<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InsureCare | Insurance Management</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/home.css?v=inline-support-20261204">
</head>
<body class="home-page">
    <?php require __DIR__ . '/partials/home_header.php'; ?>

    <main>
        <section class="home-hero">
            <div class="home-hero-copy">
                <span class="home-eyebrow">Protection for every stage of life</span>
                <h1>Insurance coverage you can understand and trust.</h1>
                <p>
                    InsureCare brings policies, clients, claims, and payments into one secure
                    management platform designed for insurance teams and policyholders.
                </p>
                <div class="home-hero-actions">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a class="home-primary-button home-primary-button-large" href="index.php?page=dashboard">
                            Go to my account
                        </a>
                    <?php else: ?>
                    <a class="home-primary-button home-primary-button-large" href="register.php">
                        Get covered
                    </a>
                    <?php endif; ?>
                    <a class="home-secondary-button" href="index.php?page=services">Explore services</a>
                </div>
                <div class="home-trust-row" aria-label="InsureCare highlights">
                    <span><strong>24/7</strong> digital access</span>
                    <span><strong>Fast</strong> claim tracking</span>
                    <span><strong>Secure</strong> customer records</span>
                </div>
            </div>

            <div class="home-hero-panel" aria-label="Policy coverage summary">
                <div class="home-policy-card">
                    <div class="home-policy-heading">
                        <div>
                            <span>My insurance</span>
                            <strong>Policy overview</strong>
                        </div>
                        <span class="home-status">Active</span>
                    </div>
                    <div class="home-policy-number">
                        <span>Policy type</span>
                        <strong>Comprehensive cover</strong>
                    </div>
                    <div class="home-policy-meta">
                        <div>
                            <span>Coverage</span>
                            <strong>RWF 25,000,000</strong>
                        </div>
                        <div>
                            <span>Renewal</span>
                            <strong>12 months</strong>
                        </div>
                    </div>
                    <div class="home-coverage-bar">
                        <span></span>
                    </div>
                    <a href="index.php?page=login">View policy details <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </section>

    </main>

    <?php require __DIR__ . '/partials/home_footer.php'; ?>
</body>
</html>
