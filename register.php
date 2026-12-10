
<?php
session_start();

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

    // Get submitted values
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

    // 1. Validate full name
    if (strlen($full_name) < 3 || strlen($full_name) > 100) {
        $errors[] = "Full name must contain between 3 and 100 characters.";
    }

    // 2. Validate email
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100
    ) {
        $errors[] = "Please enter a valid email address.";
    }

    // 3. Validate contact number
    if (!preg_match('/^01[0-9]{8,9}$/', $contact_number)) {
        $errors[] = "Please enter a valid Malaysian mobile number.";
    }

    // 4. Validate delivery address
    if (
        strlen($delivery_address) < 10 ||
        strlen($delivery_address) > 200
    ) {
        $errors[] = "Delivery address must contain between 10 and 200 characters.";
    }

    // 5. Validate postcode
    if (!preg_match('/^[0-9]{5}$/', $postcode)) {
        $errors[] = "Postcode must contain exactly 5 digits.";
    }

    // 6. Validate city
    if (strlen($city) < 2 || strlen($city) > 50) {
        $errors[] = "Please enter a valid city.";
    }

    // 7. Validate state
    if (!in_array($state, $states, true)) {
        $errors[] = "Please select a valid state.";
    }

    // 8. Validate password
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

    // 9. Confirm password
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Check whether email already exists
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

            error_log($e->getMessage());
            $errors[] = "Unable to check your email. Please try again.";

        }
    }

    // Register new member
    if (empty($errors)) {

        try {

            // Securely hash password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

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

            // Clear form after successful registration
            $full_name = "";
            $email = "";
            $contact_number = "";
            $delivery_address = "";
            $postcode = "";
            $city = "";
            $state = "";

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $errors[] = "Registration failed. Please try again.";

        }
    }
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

                    <?= htmlspecialchars($success) ?>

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
                                <?= htmlspecialchars($error) ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>


            <!-- REGISTRATION FORM -->
            <form method="POST" action="" id="registerForm">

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
                            value="<?= htmlspecialchars($full_name) ?>"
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
                            value="<?= htmlspecialchars($email) ?>"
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
                            value="<?= htmlspecialchars($contact_number) ?>"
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
                        ><?= htmlspecialchars($delivery_address) ?></textarea>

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
                            value="<?= htmlspecialchars($postcode) ?>"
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
                            value="<?= htmlspecialchars($city) ?>"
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
                                    value="<?= htmlspecialchars($stateOption) ?>"
                                    <?= ($state === $stateOption) ? "selected" : "" ?>
                                >

                                    <?= htmlspecialchars($stateOption) ?>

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
