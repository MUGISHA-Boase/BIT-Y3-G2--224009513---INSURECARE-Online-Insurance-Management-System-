
<?php
$registerOld = $_SESSION['register_old'] ?? [];
unset($_SESSION['register_old']);

function registerEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/auth.css?v=ui-20261204">
</head>

<body class="auth-register-page">

<main class="auth-wrapper">

    <section class="auth-card auth-card-register">

        <div class="brand">
            <div class="brand-icon">IC</div>
            <h1>InsureCare</h1>
            <p>Insurance Management System</p>
        </div>

        <div class="auth-heading">
            <h2>Create Your Account</h2>
            <p>Register to access InsureCare services.</p>
        </div>

        <?php if (!empty($_SESSION['register_error'])): ?>
            <div class="error-message" role="alert" aria-live="assertive">
                <?= registerEscape($_SESSION['register_error']) ?>
            </div>
            <?php unset($_SESSION['register_error']); ?>
        <?php endif; ?>

        <form method="POST" action="register.php">

            <?= csrfField() ?>
            <input type="hidden" name="action" value="register">

            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text" id="first_name"
                       name="first_name" placeholder="Enter first name"
                       autocomplete="given-name" value="<?= registerEscape($registerOld['first_name'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name"
                       name="last_name" placeholder="Enter last name"
                       autocomplete="family-name" value="<?= registerEscape($registerOld['last_name'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email"
                       name="email" placeholder="name@example.com"
                       autocomplete="email" value="<?= registerEscape($registerOld['email'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone"
                       name="phone" placeholder="Enter phone number"
                       autocomplete="tel" value="<?= registerEscape($registerOld['phone'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="national_id">National ID</label>
                <input type="text" id="national_id"
                       name="national_id" placeholder="Enter national ID"
                       autocomplete="off" value="<?= registerEscape($registerOld['national_id'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password"
                       name="password" minlength="10" autocomplete="new-password"
                       aria-describedby="passwordHint" placeholder="Create a password" required>
                <small class="form-hint" id="passwordHint">Use at least 10 characters. Choose a password you do not use elsewhere.</small>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password"
                       name="confirm_password" minlength="10" autocomplete="new-password"
                       placeholder="Enter the same password again" required>
            </div>

            <button type="submit" class="login-button">
                Create my account
            </button>

        </form>

        <div class="auth-switch">
            <p>Already registered?</p>
            <a href="index.php?page=login">Sign In</a>
        </div>

    </section>

</main>

</body>
</html>
