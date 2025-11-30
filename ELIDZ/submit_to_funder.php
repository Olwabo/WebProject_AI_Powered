<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$matchId = isset($_GET['match_id']) ? intval($_GET['match_id']) : 0;

if ($matchId <= 0) {
    $_SESSION['success'] = '';
    header("Location: match_results.php");
    exit;
}

// Verify that the match belongs to the logged-in user
$sql = "
    SELECT om.id, om.status, a.user_id
    FROM opportunity_matches om
    JOIN applications a ON a.id = om.application_id
    WHERE om.id = ? AND a.user_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $matchId, $userId);
$stmt->execute();
$result = $stmt->get_result();
$match = $result->fetch_assoc();
$stmt->close();

if (!$match) {
    $_SESSION['success'] = "Match not found or not authorized.";
    header("Location: match_results.php");
    exit;
}

if ($match['status'] !== 'matched') {
    $_SESSION['success'] = "You can only submit matches with status 'matched'.";
    header("Location: match_results.php");
    exit;
}

// Update match status to 'submitted' and set the timestamp
$stmt = $conn->prepare("UPDATE opportunity_matches SET status = ?, submitted_at = NOW() WHERE id = ?");
$newStatus = 'submitted';
$stmt->bind_param('si', $newStatus, $matchId);
$stmt->execute();
$stmt->close();

// Optional: Trigger AI process here (e.g., notify funder, call matching API, etc.)

$_SESSION['success'] = "Successfully submitted your application to the funder.";
header("Location: match_results.php");
exit;
?>
