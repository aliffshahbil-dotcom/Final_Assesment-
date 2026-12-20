
<?php

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/mail_config.php';
require_once __DIR__ . '/../includes/mailer.php';

// Generic response to prevent revealing registered email addresses
$successMessage = "If an account with that email exists, password reset instructions will be sent to your email.";

function redirectWithMessage(string $message): void
{
    $_SESSION['forgot_password_message'] = $message;

    header("Location: forgot_password.php");
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: forgot_password.php");
    exit;
}

// Verify CSRF token
if (!verifyCsrfToken()) {
    http_response_code(403);
    exit("Invalid or expired security token. Please go back and try again.");
}

// Validate email input
$email = $_POST['email'] ?? '';

if (!is_string($email)) {
    redirectWithMessage($successMessage);
}

$email = trim($email);

if (
    $email === '' ||
    strlen($email) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    redirectWithMessage($successMessage);
}

try {

    // Find the account associated with the submitted email
    $stmt = $pdo->prepare(
        "SELECT User_ID, Email
         FROM user
         WHERE Email = :email
         LIMIT 1"
    );

    $stmt->execute([
        ':email' => $email
    ]);

    $user = $stmt->fetch();

    // Use the same response whether the account exists or not
    if (!$user) {
        redirectWithMessage($successMessage);
    }

    // Generate a secure random reset token
    $token = bin2hex(random_bytes(32));

    // Store only the SHA-256 hash in the database
    $tokenHash = hash('sha256', $token);

    // Token expires after one hour
    $expiresAt = gmdate('Y-m-d H:i:s', time() + 3600);

    // Remove previous unused reset tokens for this account
    $deleteStmt = $pdo->prepare(
        "DELETE FROM password_resets
         WHERE User_ID = :user_id
         AND Used_At IS NULL"
    );

    $deleteStmt->execute([
        ':user_id' => $user['User_ID']
    ]);

    // Save the new reset token
    $insertStmt = $pdo->prepare(
        "INSERT INTO password_resets
         (User_ID, Token_Hash, Expires_At)
         VALUES
         (:user_id, :token_hash, :expires_at)"
    );

    $insertStmt->execute([
        ':user_id' => $user['User_ID'],
        ':token_hash' => $tokenHash,
        ':expires_at' => $expiresAt
    ]);

    // Construct the reset link
    $resetLink = rtrim(APP_URL, '/') .
        '/member2/reset_password.php?token=' .
        urlencode($token);

    // Send the reset email
    try {

        $mail = createMailer();

        $mail->addAddress($user['Email']);
        $mail->Subject = 'Reset Your Nadi Sarawak Password';

        $safeLink = htmlspecialchars(
            $resetLink,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $mail->Body = "
            <div style='font-family: Arial, sans-serif;'>
                <h2>Nadi Sarawak</h2>

                <p>We received a request to reset your password.</p>

                <p>Click the button below to create a new password:</p>

                <p>
                    <a href='{$safeLink}'
                       style='background-color:#285943;
                              color:white;
                              padding:12px 20px;
                              text-decoration:none;
                              border-radius:5px;
                              display:inline-block;'>
                        Reset My Password
                    </a>
                </p>

                <p>This link will expire in one hour.</p>

                <p>If you did not request a password reset,
                   you can safely ignore this email.</p>

                <p>Regards,<br>Nadi Sarawak Team</p>
            </div>
        ";

        $mail->AltBody =
            "We received a request to reset your Nadi Sarawak password.\n\n" .
            "Open this link to reset your password:\n" .
            $resetLink . "\n\n" .
            "This link expires in one hour.";

        $mail->send();

    } catch (Throwable $e) {

        // Log the technical error privately
        error_log('Password reset email failed: ' . $e->getMessage());

        // Remove the token if the email could not be sent
        $cleanupStmt = $pdo->prepare(
            "DELETE FROM password_resets
             WHERE Token_Hash = :token_hash"
        );

        $cleanupStmt->execute([
            ':token_hash' => $tokenHash
        ]);
    }

} catch (Throwable $e) {

    error_log('Forgot password processing failed: ' . $e->getMessage());
}

// Always show a generic response
redirectWithMessage($successMessage);

