<?php
$host = "sql306.infinityfree.com";
$dbname = "if0_43709296_swkroots";
$username = "if0_43709296";
$password = "YOUR_DB_PASSWORD_HERE";

//create connection
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    error_log('MySQLi connection failed: ' . $conn->connect_error);
    die("A system error occurred. Please try again later.");
}
global $conn;
?>
