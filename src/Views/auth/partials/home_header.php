<?php $marketingActivePage = $_GET['page'] ?? 'home'; ?>
<header class="home-header">
    <div class="home-nav">
        <a class="home-brand" href="index.php?page=home" aria-label="InsureCare home">
            <span class="home-brand-mark">IC</span>
            <span>INSURECARE</span>
        </a>
        <nav class="home-links" aria-label="Primary navigation">
            <a href="index.php?page=services" <?= $marketingActivePage === 'services' ? 'aria-current="page"' : '' ?>>Services</a>
            <a href="index.php?page=coverage" <?= $marketingActivePage === 'coverage' ? 'aria-current="page"' : '' ?>>Coverage</a>
            <a href="index.php?page=claims-info" <?= $marketingActivePage === 'claims-info' ? 'aria-current="page"' : '' ?>>Claims</a>
        </nav>
        <div class="home-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a class="home-link-button" href="index.php?page=dashboard">My account</a>
                <a class="home-primary-button" href="logout.php">Sign out</a>
            <?php else: ?>
                <a class="home-link-button" href="index.php?page=login">Sign in</a>
                <a class="home-primary-button home-register-button" href="register.php">Create account</a>
            <?php endif; ?>
        </div>
    </div>
</header>
