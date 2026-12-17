<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cart_functions.php';

$error = "";
$email = "";
$infoNotice = "";

// Save allowed redirect page if guest was sent here from checkout
$allowedRedirectKeys = ['checkout.php', 'cart.php', 'catalogue.php', 'profile.php'];
if (!empty($_GET['redirect']) && in_array($_GET['redirect'], $allowedRedirectKeys, true)) {
    $_SESSION['redirect_after_login'] = $_GET['redirect'];
}

$pendingRedirect = (string)($_POST['redirect'] ?? $_SESSION['redirect_after_login'] ?? '');
if (!in_array($pendingRedirect, $allowedRedirectKeys, true)) {
    $pendingRedirect = '';
}

if ($pendingRedirect === 'checkout.php') {
    $infoNotice = "Please log in to complete your checkout. Any items in your guest shopping cart will be transferred to your account automatically.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {

        $error = "Please enter your email and password.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } else {

        try {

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

            if ($user && password_verify($password, $user["Password"])) {

                session_regenerate_id(true);

                // Save user details in session
                $_SESSION["User_ID"] = (int)$user["User_ID"];
                $_SESSION["Full_name"] = $user["Full_name"];
                $_SESSION["Email"] = $user["Email"];
                $_SESSION["Role"] = $user["Role"];
                $_SESSION["user_id"] = (int)$user["User_ID"];
                $_SESSION["user_name"] = $user["Full_name"];
                $_SESSION["user_role"] = $user["Role"];
                $_SESSION["role"] = $user["Role"];

                // Transfer guest session cart items into member's database cart
                mergeGuestCartToMember($pdo, (int)$user["User_ID"]);

                // Redirect back to checkout if the guest came from checkout
                $redirectUrl = getSafeLoginRedirect($pendingRedirect);
                unset($_SESSION['redirect_after_login']);

                header("Location: " . $redirectUrl);
                exit;
            } else {

                $error = "Incorrect email or password.";

            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $error = "Something went wrong. Please try again.";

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
                <?= htmlspecialchars($infoNotice, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="success-message">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?php if ($pendingRedirect !== ''): ?>
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($pendingRedirect, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>

    <div class="form-grid login-grid">

        <!-- EMAIL -->
        <div class="form-group">

            <label for="email">Email Address</label>

            <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars($email) ?>"
                placeholder="Enter your email"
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
                required
            >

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
