
<?php

// Load shared security functions and start session
require_once __DIR__ . '/../includes/security.php';

// Connect to database
require_once __DIR__ . '/../config/database.php';

// HTML escaping helper
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Only logged-in members can access this page
if (!isset($_SESSION["User_ID"])) {
    header("Location: login.php");
    exit;
}

$errors = [];
$success = "";

// Malaysian states
$states = [
    "Johor",
    "Kedah",
    "Kelantan",
    "Kuala Lumpur",
    "Labuan",
    "Melaka",
    "Negeri Sembilan",
    "Pahang",
    "Penang",
    "Perak",
    "Perlis",
    "Putrajaya",
    "Sabah",
    "Sarawak",
    "Selangor",
    "Terengganu"
];

// Get the current member's information
try {

    $stmt = $pdo->prepare(
        "SELECT User_ID, Full_name, Email, Contact_Number,
                Delivery_Address, Postcode, City, State
         FROM user
         WHERE User_ID = :user_id
         LIMIT 1"
    );

    $stmt->execute([
        ":user_id" => $_SESSION["User_ID"]
    ]);

    $user = $stmt->fetch();

    // If member no longer exists, destroy session
    if (!$user) {

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {

            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax'
                ]
            );

        }

        session_destroy();

        header("Location: login.php");
        exit;
    }

} catch (PDOException $e) {

    error_log("Profile loading error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to load your profile. Please try again later.");

}

// Set initial form values
$full_name = $user["Full_name"];
$contact_number = $user["Contact_Number"] ?? "";
$delivery_address = $user["Delivery_Address"] ?? "";
$postcode = $user["Postcode"] ?? "";
$city = $user["City"] ?? "";
$state = $user["State"] ?? "";

// Process profile update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 1. Verify CSRF token before processing form
    if (!verifyCsrfToken()) {

        http_response_code(403);
        exit("Invalid security token. Please refresh the page and try again.");

    }

    // 2. Get submitted values
    $full_name = trim($_POST["full_name"] ?? "");

    $contact_number = preg_replace(
        '/[\s-]/',
        '',
        trim($_POST["contact_number"] ?? "")
    );

    $delivery_address = trim($_POST["delivery_address"] ?? "");
    $postcode = trim($_POST["postcode"] ?? "");
    $city = trim($_POST["city"] ?? "");
    $state = trim($_POST["state"] ?? "");

    // 3. Validate full name
    if (strlen($full_name) < 3 || strlen($full_name) > 100) {
        $errors[] = "Full name must contain between 3 and 100 characters.";
    }

    // 4. Validate contact number
    if (!preg_match('/^01[0-9]{8,9}$/', $contact_number)) {
        $errors[] = "Please enter a valid Malaysian mobile number.";
    }

    // 5. Validate delivery address
    if (
        strlen($delivery_address) < 10 ||
        strlen($delivery_address) > 200
    ) {
        $errors[] = "Delivery address must contain between 10 and 200 characters.";
    }

    // 6. Validate postcode
    if (!preg_match('/^[0-9]{5}$/', $postcode)) {
        $errors[] = "Postcode must contain exactly 5 digits.";
    }

    // 7. Validate city
    if (strlen($city) < 2 || strlen($city) > 50) {
        $errors[] = "Please enter a valid city.";
    }

    // 8. Validate state
    if (!in_array($state, $states, true)) {
        $errors[] = "Please select a valid state.";
    }

    // 9. Update database if there are no errors
    if (empty($errors)) {

        try {

            $update = $pdo->prepare(
                "UPDATE user
                 SET Full_name = :full_name,
                     Contact_Number = :contact_number,
                     Delivery_Address = :delivery_address,
                     Postcode = :postcode,
                     City = :city,
                     State = :state
                 WHERE User_ID = :user_id"
            );

            $update->execute([
                ":full_name" => $full_name,
                ":contact_number" => $contact_number,
                ":delivery_address" => $delivery_address,
                ":postcode" => $postcode,
                ":city" => $city,
                ":state" => $state,
                ":user_id" => $_SESSION["User_ID"]
            ]);

            // Update session name
            $_SESSION["Full_name"] = $full_name;

            // Update local user information
            $user["Full_name"] = $full_name;
            $user["Contact_Number"] = $contact_number;
            $user["Delivery_Address"] = $delivery_address;
            $user["Postcode"] = $postcode;
            $user["City"] = $city;
            $user["State"] = $state;

            $success = "Your profile has been updated successfully!";

            // Generate a new CSRF token
            unset($_SESSION["csrf_token"]);

        } catch (PDOException $e) {

            error_log("Profile update error: " . $e->getMessage());

            $errors[] = "Unable to update your profile. Please try again.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Profile | Nadi Sarawak</title>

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

            <h1>Edit Profile</h1>

            <p>
                Update your personal information and delivery details.
            </p>

        </div>

        <!-- SUCCESS MESSAGE -->
        <?php if (!empty($success)): ?>

            <div class="success-message">
                <?= e($success) ?>
            </div>

        <?php endif; ?>

        <!-- ERROR MESSAGE -->
        <?php if (!empty($errors)): ?>

            <div class="error-message">

                <strong>Please correct the following errors:</strong>

                <ul>

                    <?php foreach ($errors as $error): ?>

                        <li><?= e($error) ?></li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <!-- EDIT PROFILE FORM -->
        <form method="POST" action="">

            <!-- CSRF SECURITY TOKEN -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(generateCsrfToken()) ?>"
            >

            <div class="form-grid">

                <!-- Full Name -->
                <div class="form-group full-width">

                    <label for="full_name">Full Name</label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        maxlength="100"
                        value="<?= e($full_name) ?>"
                        required
                    >

                </div>

                <!-- Email -->
                <div class="form-group full-width">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        value="<?= e($user["Email"]) ?>"
                        readonly
                    >

                </div>

                <!-- Contact Number -->
                <div class="form-group full-width">

                    <label for="contact_number">Contact Number</label>

                    <input
                        type="tel"
                        id="contact_number"
                        name="contact_number"
                        value="<?= e($contact_number) ?>"
                        placeholder="0123456789"
                        required
                    >

                </div>

                <!-- Delivery Address -->
                <div class="form-group full-width">

                    <label for="delivery_address">Delivery Address</label>

                    <textarea
                        id="delivery_address"
                        name="delivery_address"
                        maxlength="200"
                        required
                    ><?= e($delivery_address) ?></textarea>

                </div>

                <!-- Postcode -->
                <div class="form-group">

                    <label for="postcode">Postcode</label>

                    <input
                        type="text"
                        id="postcode"
                        name="postcode"
                        maxlength="5"
                        pattern="[0-9]{5}"
                        value="<?= e($postcode) ?>"
                        required
                    >

                </div>

                <!-- City -->
                <div class="form-group">

                    <label for="city">City</label>

                    <input
                        type="text"
                        id="city"
                        name="city"
                        maxlength="50"
                        value="<?= e($city) ?>"
                        required
                    >

                </div>

                <!-- State -->
                <div class="form-group full-width">

                    <label for="state">State</label>

                    <select id="state" name="state" required>

                        <option value="">Select your state</option>

                        <?php foreach ($states as $stateOption): ?>

                            <option
                                value="<?= e($stateOption) ?>"
                                <?= ($state === $stateOption) ? "selected" : "" ?>
                            >

                                <?= e($stateOption) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </div>

            <button type="submit" class="register-button">
                SAVE CHANGES
            </button>

            <p class="login-link">
                <a href="profile.php">Back to My Profile</a>
            </p>

        </form>

    </section>

</main>

<footer class="site-footer">

    <p>
        &copy; <?= date("Y") ?> Nadi Sarawak.
        Discover the Heritage of Sarawak.
    </p>

</footer>

</body>
</html>
