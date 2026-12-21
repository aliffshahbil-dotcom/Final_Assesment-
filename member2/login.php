```php
<?php

// Start secure session and load required files
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart_functions.php';

$error = "";
$email = "";
$infoNotice = "";

// Allowed pages for redirect after login
$allowedRedirectKeys = [
    'member5/checkout.php',
    'cart.php',
    'catalogue.php',
    'profile.php',
    'index.php'
];

// Save allowed redirect page if guest was sent here from another page
if (
    !empty($_GET['redirect']) &&
    in_array($_GET['redirect'], $allowedRedirectKeys, true)
) {
    $_SESSION['redirect_after_login'] = $_GET['redirect'];
}

// Determine the redirect page
$pendingRedirect = (string)(
    $_POST['redirect'] ??
    $_SESSION['redirect_after_login'] ??
    ''
);

// Validate redirect destination
if (!in_array($pendingRedirect, $allowedRedirectKeys, true)) {
    $pendingRedirect = '';
}

// Inform guest users when they are returning to checkout
if ($pendingRedirect === 'member5/checkout.php') {
    $infoNotice = "Please log in to complete your checkout. Any items in your guest shopping cart will be transferred to your account automatically.";
}

// Process login form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token first
    if (!verifyCsrfToken()) {

        http_response_code(403);
        $error = "Your session has expired or the security token is invalid. Please refresh the page and try again.";

    } else {

        // Validate input types
        $emailInput = $_POST["email"] ?? "";
        $passwordInput = $_POST["password"] ?? "";

        if (!is_string($emailInput) || !is_string($passwordInput)) {

            $error = "Invalid login information.";

        } else {

            $email = trim($emailInput);
            $password = $passwordInput;

            if (empty($email) || empty($password)) {

                $error = "Please enter your email and password.";

            } elseif (
                strlen($email) > 100 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL)
            ) {

                $error = "Please enter a valid email address.";

            } else {

                try {

                    // Find account using a prepared statement
                    $stmt = $pdo->prepare(
                        "SELECT User_ID, Full_name, Email, Password, Role
                         FROM user
                         WHERE Email = :email
                         LIMIT 1"
                    );

                    $stmt->execute([
                        ':email' => $email
                    ]);

                    $user = $stmt->fetch();

                    // Verify submitted password against stored password hash
                    if (
                        $user &&
                        password_verify($password, $user["Password"])
                    ) {

                        // Generate a new session ID after successful login
                        session_regenerate_id(true);

                        // Save authenticated user information
                        $_SESSION["User_ID"] = (int)$user["User_ID"];
                        $_SESSION["Full_name"] = $user["Full_name"];
                        $_SESSION["Email"] = $user["Email"];
                        $_SESSION["Role"] = $user["Role"];

                        // Maintain compatibility with other project modules
                        $_SESSION["user_id"] = (int)$user["User_ID"];
                        $_SESSION["user_name"] = $user["Full_name"];
                        $_SESSION["user_role"] = $user["Role"];
                        $_SESSION["role"] = $user["Role"];

                        // Remove the previous CSRF token
                        unset($_SESSION['csrf_token']);

                        // Transfer guest cart items into the member's database cart
                        mergeGuestCartToMember(
                            $pdo,
                            (int)$user["User_ID"]
                        );

                        // Redirect to the requested page,
                        // or index.php by default
                        $redirectUrl = getSafeLoginRedirect(
                            $pendingRedirect !== ''
                                ? $pendingRedirect
                                : 'index.php'
                        );

                        // Clear the saved redirect
                        unset($_SESSION['redirect_after_login']);

                        header("Location: " . $redirectUrl);
                        exit;

                    } else {

                        // Do not reveal whether the email or password was incorrect
                        $error = "Incorrect email or password.";

                    }

                } catch (PDOException $e) {

                    // Record technical details privately
                    error_log($e->getMessage());

                    // Show a general error to the user
                    $error = "Something went wrong. Please try again.";

                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Member Login | Nadi Sarawak</title>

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

            <p class="small-heading">MEMBER ACCESS</p>

            <h1>Member Login</h1>

            <p>Welcome back to Nadi Sarawak.</p>

        </div>

        <?php if (!empty($infoNotice)): ?>
            <div class="success-message">
                <?= escapeOutput($infoNotice) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="error-message">
                <?= escapeOutput($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <!-- CSRF protection -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeOutput(generateCsrfToken()) ?>"
            >

            <?php if ($pendingRedirect !== ''): ?>
                <input
                    type="hidden"
                    name="redirect"
                    value="<?= escapeOutput($pendingRedirect) ?>"
                >
            <?php endif; ?>

            <div class="form-grid login-grid">

                <!-- EMAIL -->
                <div class="form-group">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= escapeOutput($email) ?>"
                        placeholder="Enter your email"
                        maxlength="100"
                        autocomplete="email"
                        required
                    >

                </div>

                <!-- PASSWORD -->
                <div class="form-group">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                    <!-- FORGOT PASSWORD LINK -->
                    <div style="text-align: right; margin-top: 8px;">

                        <a
                            href="forgot_password.php"
                            style="color: #007bff; text-decoration: none;"
                        >
                            Forgot Password?
                        </a>

                    </div>

                </div>

            </div>

            <button type="submit" class="register-button">
                LOGIN
            </button>

        </form>

        <p class="register-link">
            Don't have an account?
            <a href="register.php">Register here</a>
        </p>

    </div>

</main>

</body>
</html>
```
