<footer class="home-footer">
    <div class="home-footer-brand">
        <a class="home-brand" href="index.php?page=home">
            <span class="home-brand-mark">IC</span>
            <span>INSURECARE</span>
        </a>
        <p>Reliable insurance management for clients and teams.</p>
    </div>
    <nav class="home-footer-links" aria-label="Footer navigation">
        <a href="index.php?page=services">Services</a>
        <a href="index.php?page=coverage">Coverage</a>
        <a href="index.php?page=claims-info">Claims</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="index.php?page=dashboard">My account</a>
            <a href="logout.php">Sign out</a>
        <?php else: ?>
            <a href="index.php?page=login">Sign in</a>
            <a href="register.php">Create account</a>
        <?php endif; ?>
    </nav>
    <?php require __DIR__ . '/../../layouts/support_links.php'; ?>
    <p class="home-copyright">&copy; <?= date('Y') ?> InsureCare. All rights reserved.</p>
</footer>
