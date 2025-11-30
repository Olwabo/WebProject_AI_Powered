<?php
$conn = mysqli_connect("localhost", "root", "", "SMME");
if (!$conn) die("Database error.");

$id = intval($_GET['id']);

// Update opportunity match status
$conn->query("UPDATE opportunity_matches SET status='submitted' WHERE id=$id");

// Redirect back to dashboard
header("Location: dashboard_matches.php?submitted=1");
exit();
?>
