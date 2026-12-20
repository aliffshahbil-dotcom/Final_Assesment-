<?php
// Copy this file to config/mail_config.php and fill in your local SMTP credentials.

$isLocal = in_array($_SERVER['HTTP_HOST'] ?? '', [
    'localhost',
    '127.0.0.1'
]);

if ($isLocal) {
    define('APP_URL', 'http://localhost/Nadi_Sarawak');
} else {
    define('APP_URL', 'https://nadisarawak.site.je');
}

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);

define('SMTP_USER', 'YOUR_EMAIL@gmail.com');
define('SMTP_PASS', 'YOUR_GOOGLE_APP_PASSWORD');

define('SMTP_FROM_NAME', 'Nadi Sarawak');
