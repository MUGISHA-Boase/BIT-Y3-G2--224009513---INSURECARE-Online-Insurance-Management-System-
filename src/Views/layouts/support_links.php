<section class="site-footer-support" aria-labelledby="footerSupportHeading">
    <h2 id="footerSupportHeading">Support</h2>
    <details>
        <summary>Coverage and policy help</summary>
        <p>Review your policies, coverage terms, payment status, and renewal options from your account.</p>
    </details>
    <details>
        <summary>Claims help</summary>
        <p>Use My Claims to submit or track a claim. Include relevant supporting documents to help with its review.</p>
    </details>
    <details>
        <summary>Account access</summary>
        <?php if (isset($_SESSION['user_id'])): ?>
            <p>Open My account from the page navigation to review your dashboard and profile.</p>
        <?php else: ?>
            <p>Select Sign in in the page header to access your policies, payments, and claims.</p>
        <?php endif; ?>
    </details>
</section>
