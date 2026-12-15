
<?php
require_once 'config/database.php';

try {
    $pdo->query("SELECT 1");
    $dbStatus = "Database Connection Successful!";
} catch (PDOException $e) {
    $dbStatus = "Database Connection Failed!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>NadiSarawak</title>
</head>
<body>

    <h1>Welcome to NadiSarawak!</h1>
    <p>Nadi Sarawak Online Store</p>

    <h3><?php echo $dbStatus; ?></h3>

</body>
</html>
