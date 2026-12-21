
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Check whether the member is logged in
if (!isset($_SESSION["User_ID"])) {
    header("Location: login.php");
    exit;
}

try {

    // Retrieve the member's information from the database
    $stmt = $pdo->prepare(
        "SELECT User_ID, Full_name, Email, Contact_Number,
                Delivery_Address, Postcode, City, State
         FROM user
         WHERE User_ID = :user_id
         LIMIT 1"
    );

    $stmt->execute([
        ':user_id' => $_SESSION["User_ID"]
    ]);

    $user = $stmt->fetch();

    // If the account no longer exists, end the session
    if (!$user) {
        $_SESSION = [];
        session_destroy();

        header("Location: member2/login.php");
        exit;
    }

} catch (PDOException $e) {

    error_log($e->getMessage());
    die("Unable to load your profile. Please try again later.");

}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | Nadi Sarawak</title>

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

    <section class="register-card">

        <div class="form-heading">
            <p class="small-heading">MEMBER ACCOUNT</p>

            <h1>My Profile</h1>

            <p>
                Welcome back,
                <?= htmlspecialchars($user["Full_name"]) ?>.
                Here are your account details.
            </p>
        </div>

        <div class="profile-details">

            <div class="form-group">
                <label>Full Name</label>
                <p><?= htmlspecialchars($user["Full_name"]) ?></p>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <p><?= htmlspecialchars($user["Email"]) ?></p>
            </div>

            <div class="form-group">
                <label>Contact Number</label>
                <p><?= htmlspecialchars($user["Contact_Number"] ?? "") ?></p>
            </div>

            <div class="form-group">
                <label>Delivery Address</label>
                <p><?= htmlspecialchars($user["Delivery_Address"] ?? "") ?></p>
            </div>

            <div class="form-group">
                <label>Postcode</label>
                <p><?= htmlspecialchars($user["Postcode"] ?? "") ?></p>
            </div>

            <div class="form-group">
                <label>City</label>
                <p><?= htmlspecialchars($user["City"] ?? "") ?></p>
            </div>

            <div class="form-group">
                <label>State</label>
                <p><?= htmlspecialchars($user["State"] ?? "") ?></p>
            </div>

        </div>

        <a href="edit_profile.php" class="register-button profile-button">
            EDIT PROFILE
        </a>

        <a href="order_history.php" class="register-button profile-button">
            MY ORDER HISTORY
         </a>

        <a href="logout.php" class="logout-link">
            LOG OUT
        </a>

    </section>

</main>

</body>
</html>
