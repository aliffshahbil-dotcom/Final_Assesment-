
<?php

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';

// Display a message and stop execution
function showMessage(string $title, string $message): void
{
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | Nadi Sarawak</title>
        <link rel="stylesheet" href="assets/css/account.css">
    </head>
    <body>
        <main class="register-container">
            <div class="register-card">
                <div class="form-heading">
                    <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                    <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <p class="register-link">
                    <a href="login.php">Back to Login</a>
                </p>
            </div>
        </main>
    </body>
    </html>
    <?php
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgot_password.php');
    exit;
}

// Verify CSRF token
if (!verifyCsrfToken()) {
    http_response_code(403);
    showMessage(
        'Request Failed',
        'Your session has expired. Please try again.'
    );
}

// Validate submitted fields and their data types
if (
    !isset($_POST['token'], $_POST['password'], $_POST['confirm_password']) ||
    !is_string($_POST['token']) ||
    !is_string($_POST['password']) ||
    !is_string($_POST['confirm_password'])
) {
    showMessage(
        'Invalid Request',
        'Please submit valid information.'
    );
}

// Retrieve submitted values
$token = trim($_POST['token']);
$password = $_POST['password'];
$confirmPassword = $_POST['confirm_password'];

// Check for empty values
if (
    $token === '' ||
    $password === '' ||
    $confirmPassword === ''
) {
    showMessage(
        'Invalid Request',
        'Please complete all required fields.'
    );
}

// Validate token format
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    showMessage(
        'Invalid Link',
        'Please request a new password reset link.'
    );
}

// Check whether passwords match
if ($password !== $confirmPassword) {
    showMessage(
        'Password Mismatch',
        'The passwords you entered do not match.'
    );
}

// Validate password length
if (strlen($password) < 8 || strlen($password) > 72) {
    showMessage(
        'Invalid Password',
        'Your password must be between 8 and 72 characters.'
    );
}

try {

    // Start database transaction
    $pdo->beginTransaction();

    // Hash the original reset token
    $tokenHash = hash('sha256', $token);

    // Find a valid, unused and unexpired reset token
    $stmt = $pdo->prepare("
        SELECT Reset_ID, User_ID
        FROM password_resets
        WHERE Token_Hash = :token_hash
          AND Used_At IS NULL
          AND Expires_At > UTC_TIMESTAMP()
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([
        'token_hash' => $tokenHash
    ]);

    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    // Reject invalid or expired tokens
    if (!$reset) {
        $pdo->rollBack();

        showMessage(
            'Invalid or Expired Link',
            'Please request a new password reset link.'
        );
    }

    // Hash the new password
    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    if ($hashedPassword === false) {
        throw new RuntimeException('Password hashing failed.');
    }

    // Update the user's password
    $updateUser = $pdo->prepare("
        UPDATE user
        SET Password = :password
        WHERE User_ID = :user_id
    ");

    $updateUser->execute([
        'password' => $hashedPassword,
        'user_id' => $reset['User_ID']
    ]);

    // Mark the current reset token as used
    $markUsed = $pdo->prepare("
        UPDATE password_resets
        SET Used_At = UTC_TIMESTAMP()
        WHERE Reset_ID = :reset_id
    ");

    $markUsed->execute([
        'reset_id' => $reset['Reset_ID']
    ]);

    // Delete any other unused reset links for this account
    $deleteOthers = $pdo->prepare("
        DELETE FROM password_resets
        WHERE User_ID = :user_id
          AND Used_At IS NULL
    ");

    $deleteOthers->execute([
        'user_id' => $reset['User_ID']
    ]);

    // Save all database changes
    $pdo->commit();

    // Display success message
    showMessage(
        'Password Reset Successful',
        'Your password has been changed. You can now log in using your new password.'
    );

} catch (Throwable $e) {

    // Roll back if a transaction is still active
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Log technical details privately
    error_log('Password reset error: ' . $e->getMessage());

    showMessage(
        'Something Went Wrong',
        'We could not reset your password. Please try again or request a new reset link.'
    );
}
