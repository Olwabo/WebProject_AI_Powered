<?php
$conn = mysqli_connect("localhost", "root", "", "SMME");

$id = intval($_GET['id']);
$status = $_GET['s'];

if (!in_array($status, ['approved', 'rejected'])) {
    die("Invalid status.");
}

$conn->query("UPDATE opportunity_matches SET status='$status' WHERE id=$id");

header("Location: admin_funding_reviews.php?updated=1");
exit();
?>
