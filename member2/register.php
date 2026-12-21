
<?php

// Load shared security functions and start session
require_once __DIR__ . '/../includes/security.php';

// Connect to database
require_once __DIR__ . '/../config/database.php';

// Form messages
$errors = [];
$success = "";

// Form values
$full_name = "";
$email = "";
$contact_number = "";
$delivery_address = "";
$postcode = "";
$city = "";
$state = "";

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

// Process registration form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 1. Verify CSRF token before processing form data
    if (!verifyCsrfToken()) {

        http_response_code(403);
        exit("Invalid security token. Please refresh the page and try again.");

    }

    // 2. Get submitted values
    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");

    $contact_number = preg_replace(
        '/[\s-]/',
        '',
        trim($_POST["contact_number"] ?? "")
    );

    $delivery_address = trim($_POST["delivery_address"] ?? "");
    $postcode = trim($_POST["postcode"] ?? "");
    $city = trim($_POST["city"] ?? "");
    $state = trim($_POST["state"] ?? "");

    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // 3. Validate full name
    if (strlen($full_name) < 3 || strlen($full_name) > 100) {
        $errors[] = "Full name must contain between 3 and 100 characters.";
    }

    // 4. Validate email
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100
    ) {
        $errors[] = "Please enter a valid email address.";
    }

    // 5. Validate contact number
    if (!preg_match('/^01[0-9]{8,9}$/', $contact_number)) {
        $errors[] = "Please enter a valid Malaysian mobile number.";
    }

    // 6. Validate delivery address
    if (
        strlen($delivery_address) < 10 ||
        strlen($delivery_address) > 200
    ) {
        $errors[] = "Delivery address must contain between 10 and 200 characters.";
    }

    // 7. Validate postcode
    if (!preg_match('/^[0-9]{5}$/', $postcode)) {
        $errors[] = "Postcode must contain exactly 5 digits.";
    }

    // 8. Validate city
    if (strlen($city) < 2 || strlen($city) > 50) {
        $errors[] = "Please enter a valid city.";
    }

    // 9. Validate state
    if (!in_array($state, $states, true)) {
        $errors[] = "Please select a valid state.";
    }

    // 10. Validate password
    if (
        strlen($password) < 10 ||
        strlen($password) > 64 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^A-Za-z0-9]/', $password)
    ) {
        $errors[] = "Password must contain 10-64 characters, including uppercase, lowercase, number and special character.";
    }

    // 11. Confirm password
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // 12. Check whether email already exists
    if (empty($errors)) {

        try {

            $checkEmail = $pdo->prepare(
                "SELECT User_ID FROM user WHERE Email = :email"
            );

            $checkEmail->execute([
                ":email" => $email
            ]);

            if ($checkEmail->fetch()) {
                $errors[] = "This email address is already registered.";
            }

        } catch (PDOException $e) {

            error_log("Registration email check error: " . $e->getMessage());

            $errors[] = "Unable to check your email. Please try again.";

        }
    }

    // 13. Register new member
    if (empty($errors)) {

        try {

            // Securely hash password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            if ($hashedPassword === false) {
                throw new RuntimeException("Password hashing failed.");
            }

            // Insert member into existing database table
            $sql = "INSERT INTO user
                    (
                        Full_name,
                        Email,
                        Contact_Number,
                        Delivery_Address,
                        Postcode,
                        City,
                        State,
                        Password
                    )
                    VALUES
                    (
                        :full_name,
                        :email,
                        :contact_number,
                        :delivery_address,
                        :postcode,
                        :city,
                        :state,
                        :password
                    )";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":full_name" => $full_name,
                ":email" => $email,
                ":contact_number" => $contact_number,
                ":delivery_address" => $delivery_address,
                ":postcode" => $postcode,
                ":city" => $city,
                ":state" => $state,
                ":password" => $hashedPassword
            ]);

            $success = "Registration successful! You can now log in.";

            // Clear form values after successful registration
            $full_name = "";
            $email = "";
            $contact_number = "";
            $delivery_address = "";
            $postcode = "";
            $city = "";
            $state = "";

            // Generate a new CSRF token for the next form submission
            unset($_SESSION["csrf_token"]);

        } catch (PDOException $e) {

            error_log("Registration database error: " . $e->getMessage());

            $errors[] = "Registration failed. Please try again.";

        } catch (RuntimeException $e) {

            error_log("Registration security error: " . $e->getMessage());

            $errors[] = "Registration failed. Please try again.";

        }
    }
}

// HTML escaping helper
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | Nadi Sarawak</title>

    <!-- Registration CSS -->
    <link rel="stylesheet" href="assets/css/account.css">

</head>

<body>

    <!-- HEADER -->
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

    <!-- REGISTRATION CONTENT -->
    <main class="register-container">

        <section class="register-card">

            <div class="form-heading">

                <p class="small-heading">
                    JOIN OUR COMMUNITY
                </p>

                <h1>Create Your Account</h1>

                <p>
                    Become a member of Nadi Sarawak and explore
                    the beauty of Sarawakian heritage and craftsmanship.
                </p>

            </div>

            <!-- SUCCESS MESSAGE -->
            <?php if (!empty($success)): ?>

                <div class="success-message">

                    <?= e($success) ?>

                    <br>

                    <a href="login.php">
                        Proceed to Login
                    </a>

                </div>

            <?php endif; ?>

            <!-- ERROR MESSAGE -->
            <?php if (!empty($errors)): ?>

                <div class="error-message">

                    <strong>Please correct the following errors:</strong>

                    <ul>

                        <?php foreach ($errors as $error): ?>

                            <li>
                                <?= e($error) ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>

            <!-- REGISTRATION FORM -->
            <form method="POST" action="" id="registerForm">

                <!-- CSRF SECURITY TOKEN -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(generateCsrfToken()) ?>"
                >

                <div class="form-grid">

                    <!-- FULL NAME -->
                    <div class="form-group full-width">

                        <label for="full_name">
                            Full Name
                        </label>

                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            placeholder="Enter your full name"
                            maxlength="100"
                            value="<?= e($full_name) ?>"
                            required
                        >

                    </div>

                    <!-- EMAIL -->
                    <div class="form-group">

                        <label for="email">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="example@email.com"
                            maxlength="100"
                            value="<?= e($email) ?>"
                            required
                        >

                    </div>

                    <!-- CONTACT NUMBER -->
                    <div class="form-group">

                        <label for="contact_number">
                            Contact Number
                        </label>

                        <input
                            type="tel"
                            id="contact_number"
                            name="contact_number"
                            placeholder="0123456789"
                            value="<?= e($contact_number) ?>"
                            required
                        >

                    </div>

                    <!-- DELIVERY ADDRESS -->
                    <div class="form-group full-width">

                        <label for="delivery_address">
                            Delivery Address
                        </label>

                        <textarea
                            id="delivery_address"
                            name="delivery_address"
                            placeholder="Enter your complete delivery address"
                            maxlength="200"
                            required
                        ><?= e($delivery_address) ?></textarea>

                    </div>

                    <!-- POSTCODE -->
                    <div class="form-group">

                        <label for="postcode">
                            Postcode
                        </label>

                        <input
                            type="text"
                            id="postcode"
                            name="postcode"
                            placeholder="93000"
                            maxlength="5"
                            pattern="[0-9]{5}"
                            value="<?= e($postcode) ?>"
                            required
                        >

                    </div>

                    <!-- CITY -->
                    <div class="form-group">

                        <label for="city">
                            City
                        </label>

                        <input
                            type="text"
                            id="city"
                            name="city"
                            placeholder="Kuching"
                            maxlength="50"
                            value="<?= e($city) ?>"
                            required
                        >

                    </div>

                    <!-- STATE -->
                    <div class="form-group full-width">

                        <label for="state">
                            State
                        </label>

                        <select id="state" name="state" required>

                            <option value="">
                                Select your state
                            </option>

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

                    <!-- PASSWORD -->
                    <div class="form-group">

                        <label for="password">
                            Password
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create a password"
                            minlength="10"
                            maxlength="64"
                            required
                        >

                    </div>

                    <!-- CONFIRM PASSWORD -->
                    <div class="form-group">

                        <label for="confirm_password">
                            Confirm Password
                        </label>

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Confirm your password"
                            minlength="10"
                            maxlength="64"
                            required
                        >

                    </div>

                </div>

                <!-- PASSWORD REQUIREMENTS -->
                <p class="password-hint">

                    Password must contain at least 10 characters,
                    including uppercase, lowercase, a number and
                    a special character.

                </p>

                <!-- SUBMIT BUTTON -->
                <button type="submit" class="register-button">

                    CREATE ACCOUNT

                </button>

                <!-- LOGIN LINK -->
                <p class="login-link">

                    Already have an account?

                    <a href="login.php">
                        Log In
                    </a>

                </p>

            </form>

        </section>

    </main>

    <!-- FOOTER -->
    <footer class="site-footer">

        <p>
            &copy; <?= date("Y") ?> Nadi Sarawak.
            Discover the Heritage of Sarawak.
        </p>

    </footer>

    <!-- JAVASCRIPT -->
    <script src="assets/js/validation.js"></script>

</body>

</html>
