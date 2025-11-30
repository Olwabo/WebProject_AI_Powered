<?php
// config.php
// Put secure credentials here and do not commit to public repos.
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = ''; // set your mysql root / user password
$DB_NAME = 'SMME';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
// Set charset
$conn->set_charset("utf8mb4");
?>
