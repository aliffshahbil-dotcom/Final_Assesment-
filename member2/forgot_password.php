
<?php

require_once __DIR__ . '/../includes/security.php';

$message = $_SESSION['forgot_password_message'] ?? '';
unset($_SESSION['forgot_password_message']);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Forgot Password | Nadi Sarawak</title>

    <link rel="stylesheet" href="assets/css/account.css">
</head>

<body>

<header class="site-header">
    <div class="logo-container">
        <p class="welcome-text">WELCOME TO:</p>
        <img
            src="assets/images/logo.png"
            alt="Nadi Sarawak Logo"
            class="site-logo"
        >
        <p class="site-tagline">
            Discover the Heritage of Sarawak
        </p>
    </div>

    <p class="member-nav-link">
        <a href="/index.php">Home</a>
        <a href="/catalogue.php">Catalogue</a>
        <a href="/cart.php">Cart</a>
    </p>
</header>

<main class="register-container">

    <div class="register-card">

        <div class="form-heading">

            <p class="small-heading">ACCOUNT RECOVERY</p>

            <h1>Forgot Password?</h1>

            <p>
                Don't worry! Enter your registered email address
                and we will send you a password reset link.
            </p>

        </div>

        <?php if (!empty($message)): ?>

            <div class="success-message">
                <?= escapeOutput($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="process_forgot_password.php">

            <!-- CSRF protection -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeOutput(generateCsrfToken()) ?>"
            >

            <div class="form-grid login-grid">

                <div class="form-group">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your registered email"
                        maxlength="100"
                        autocomplete="email"
                        required
                    >

                </div>

            </div>

            <button type="submit" class="register-button">
                SEND RESET LINK
            </button>

        </form>

        <p class="register-link">
            Remembered your password?
            <a href="login.php">Back to Login</a>
        </p>

    </div>

</main>

</body>
</html>
