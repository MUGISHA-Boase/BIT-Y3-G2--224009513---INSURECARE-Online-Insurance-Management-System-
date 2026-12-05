
<?php
$error = $_SESSION['login_error'] ?? '';
$selectedRole = $_SESSION['login_role'] ?? 'client';
if (!in_array($selectedRole, ['client', 'admin'], true)) {
    $selectedRole = 'client';
}
unset($_SESSION['login_error']);
unset($_SESSION['login_role']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | InsureCare</title>

    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/auth.css?v=ui-20261204">
</head>

<body>

    <main class="auth-wrapper">
        <div class="auth-login-layout">
            <aside class="auth-role-card" aria-labelledby="portalHeading">
                <fieldset class="auth-role-fieldset">
                    <legend id="portalHeading">Choose your portal</legend>
                    <p class="auth-role-intro">Select the account type you want to use.</p>

                    <div class="auth-role-toggle">
                        <label class="auth-role-choice" for="loginRoleClient">
                            <input
                                type="radio"
                                id="loginRoleClient"
                                name="login_role"
                                value="client"
                                form="loginForm"
                                required
                                <?= $selectedRole === 'client' ? 'checked' : '' ?>
                            >
                            <span class="auth-role-choice-label">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z"></path>
                                </svg>
                                <span>Client</span>
                            </span>
                        </label>

                        <label class="auth-role-choice" for="loginRoleAdmin">
                            <input
                                type="radio"
                                id="loginRoleAdmin"
                                name="login_role"
                                value="admin"
                                form="loginForm"
                                required
                                <?= $selectedRole === 'admin' ? 'checked' : '' ?>
                            >
                            <span class="auth-role-choice-label">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M3 21h18M5 21V5l7-3 7 3v16M9 9h.01M15 9h.01M9 13h.01M15 13h.01M10 21v-4h4v4"></path>
                                </svg>
                                <span>Administrator</span>
                            </span>
                        </label>
                    </div>

                    <p class="auth-role-help">Sign in with the account created for your selected portal.</p>
                </fieldset>
            </aside>

            <section class="auth-card auth-card-login">
                <?php if (!empty($_SESSION['login_success'])): ?>
                    <div class="success-message" role="status">
                        <?= htmlspecialchars($_SESSION['login_success'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <?php unset($_SESSION['login_success']); ?>
                <?php endif; ?>

                <form method="POST" action="index.php" id="loginForm">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="login">

                    <div class="brand">
                        <div class="brand-icon">IC</div>
                        <h1>InsureCare</h1>
                        <p>Insurance Management System</p>
                    </div>

                    <div class="auth-heading">
                        <h2>Welcome Back</h2>
                        <p>Sign in to access your account.</p>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="error-message" role="alert">
                            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                            <button
                                type="button"
                                id="togglePassword"
                                class="password-toggle"
                            >
                                Show
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="login-button">Sign In</button>
                </form>

                <div
                    class="auth-switch"
                    id="clientRegistrationLink"
                    <?= $selectedRole === 'admin' ? 'hidden' : '' ?>
                >
                    <p>New to InsureCare?</p>
                    <a href="register.php">Create a Client Account</a>
                </div>
                <p class="auth-footer">Secure access to InsureCare</p>
                <p class="auth-footer">
                    <a href="index.php?page=home">Back to home</a>
                </p>
            </section>
        </div>

    </main>

    <script src="assets/js/auth.js?v=20261124-5"></script>

</body>
</html>
