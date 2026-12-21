
<?php

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';

// Get the reset token from the URL
$token = $_GET['token'] ?? '';

$validToken = false;

// Check token format
if (
    is_string($token) &&
    preg_match('/^[a-f0-9]{64}$/', $token)
) {

    // Hash the submitted token
    $tokenHash = hash('sha256', $token);

    try {

        // Check whether the token exists, is unused and has not expired
        $stmt = $pdo->prepare(
            "SELECT Reset_ID, User_ID
             FROM password_resets
             WHERE Token_Hash = :token_hash
             AND Used_At IS NULL
           AND Expires_At > UTC_TIMESTAMP()
             LIMIT 1"
        );

        $stmt->execute([
            ':token_hash' => $tokenHash
        ]);

        $resetRecord = $stmt->fetch();

        if ($resetRecord) {
            $validToken = true;
        }

    } catch (PDOException $e) {

        error_log('Reset token validation failed: ' . $e->getMessage());

    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reset Password | Nadi Sarawak</title>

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

        <?php if ($validToken): ?>

            <div class="form-heading">

                <p class="small-heading">ACCOUNT RECOVERY</p>

                <h1>Reset Password</h1>

                <p>
                    Please create a new password for your account.
                </p>

            </div>

            <form method="POST" action="process_reset_password.php">

                <!-- CSRF protection -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escapeOutput(generateCsrfToken()) ?>"
                >

                <!-- Pass the original token to the processing page -->
                <input
                    type="hidden"
                    name="token"
                    value="<?= escapeOutput($token) ?>"
                >

                <div class="form-grid login-grid">

                    <div class="form-group">

                        <label for="password">New Password</label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter new password"
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="confirm_password">
                            Confirm New Password
                        </label>

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Confirm new password"
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            required
                        >

                    </div>

                </div>

                <button type="submit" class="register-button">
                    RESET PASSWORD
                </button>

            </form>

        <?php else: ?>

            <div class="form-heading">

                <p class="small-heading">ACCOUNT RECOVERY</p>

                <h1>Invalid Reset Link</h1>

                <p>
                    This password reset link is invalid, expired,
                    or has already been used.
                </p>

            </div>

            <p class="register-link">
                <a href="forgot_password.php">
                    Request a New Reset Link
                </a>
            </p>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
