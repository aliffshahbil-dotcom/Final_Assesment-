
<?php

// Configure session security before starting the session
if (session_status() === PHP_SESSION_NONE) {

    // Prevent PHP from accepting uninitialized session IDs
    ini_set('session.use_strict_mode', '1');

    // Prevent JavaScript from accessing the session cookie
    ini_set('session.cookie_httponly', '1');

    // Send cookies only over HTTPS when HTTPS is active
    $isHttps = (
        isset($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Generate a CSRF token
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Verify submitted CSRF token
function verifyCsrfToken(): bool
{
    if (
        empty($_SESSION['csrf_token']) ||
        empty($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token'])
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token']
    );
}

// Escape output to prevent XSS
function escapeOutput($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
