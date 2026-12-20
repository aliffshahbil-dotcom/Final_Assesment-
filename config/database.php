
<?php

// Load private database credentials
$configFile = __DIR__ . '/database.credentials.php';

if (!file_exists($configFile)) {
    error_log('Database credentials file is missing.');
    http_response_code(500);
    die("A system error occurred. Please try again later.");
}

$config = require $configFile;

$host = $config['host'];
$dbname = $config['dbname'];
$username = $config['username'];
$password = $config['password'];

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('DB connection failed: ' . $e->getMessage());

    http_response_code(500);
    die("A system error occurred. Please try again later.");
}
