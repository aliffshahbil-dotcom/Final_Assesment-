
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

$error = "";
$email = "";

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

                $_SESSION["User_ID"] = $user["User_ID"];
                $_SESSION["Full_name"] = $user["Full_name"];
                $_SESSION["Email"] = $user["Email"];
                $_SESSION["Role"] = $user["Role"];

                header("Location: profile.php");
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

         <form method="POST" action="">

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
