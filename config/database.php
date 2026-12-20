
<?php

$host = "sql306.infinityfree.com";
$dbname = "if0_43709296_swkroots";
$username = "if0_43709296";
$password = "YOUR_DB_PASSWORD_HERE";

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

?>


