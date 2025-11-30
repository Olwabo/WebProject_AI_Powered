<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Show success message if redirected from submission
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

// Fetch matched opportunities for logged-in user only, order by match_score DESC
$sql = "
    SELECT om.*, f.name AS funder_name
    FROM opportunity_matches om
    JOIN applications a ON a.id = om.application_id
    JOIN funders f ON f.id = om.funder_id
    WHERE a.user_id = ?
    ORDER BY om.match_score DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
$matches = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Funding Matches</title>
<style>
    body { font-family: Arial; background:#f8fbff; padding:20px; }
    table { width:100%; border-collapse: collapse; margin-top:20px; }
    th, td { border:1px solid #ccc; padding:10px; text-align:left; }
    th { background:#222; color:white; }
    .btn { padding:6px 12px; border-radius:4px; text-decoration:none; color:white; }
    .submit { background:#0a7bff; }
    .submitted { background:#777; cursor:not-allowed; }
    .approved { background:#28a745; }
    .rejected { background:#dc3545; }
    .pending { background:#ffc107; color:#222; position:relative; cursor:default; display:flex; align-items:center; gap:5px; }
    .spinner {
        width:16px; height:16px; border:3px solid #fff; border-top:3px solid #222;
        border-radius:50%; animation: spin 1s linear infinite;
    }
    @keyframes spin { 0% { transform:rotate(0deg);} 100% { transform:rotate(360deg);} }
    .tooltip {
        display:none;
        position:absolute;
        top:-5px;
        left:105%;
        background:#333;
        color:#fff;
        padding:8px;
        border-radius:5px;
        font-size:0.85em;
        width:250px;
        z-index:10;
    }
    .pending:hover .tooltip { display:block; }
    .countdown { font-weight:bold; font-size:0.9em; }
    .msg-success { background:#d4edda; color:#155724; padding:10px; border-radius:5px; border:1px solid #c3e6cb; margin-bottom:10px; }
</style>
</head>
<body>

<h1>🎯 My Matched Funding Opportunities</h1>

<?php if ($success): ?>
    <div class="msg-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<table>
    <tr>
        <th>Funder</th>
        <th>Match Score</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    <?php if ($matches): ?>
        <?php foreach ($matches as $m): ?>
            <tr>
                <td><?php echo htmlspecialchars($m['funder_name']); ?></td>
                <td><?php echo $m['match_score']; ?>%</td>
                <td>
                    <?php 
                        if ($m['status'] === 'pending') {
                            // Countdown timer in seconds (for demonstration, random between 30-90s)
                            $remaining = rand(30,90);
                            echo "<span class='pending'>
                                    <div class='spinner'></div>
                                    Pending AI Match
                                    <span class='tooltip'>The AI is processing your application to find suitable funders. Check back later.</span>
                                    <span class='countdown' data-seconds='{$remaining}'>".gmdate('i:s', $remaining)."</span>
                                  </span>";
                        } else {
                            echo ucfirst($m['status']); 
                            if ($m['status'] === 'submitted' && !empty($m['submitted_at'])) {
                                echo "<br><small>Submitted on: " . date('d M Y H:i', strtotime($m['submitted_at'])) . "</small>";
                            }
                        }
                    ?>
                </td>
                <td>
                    <?php if ($m['status'] === 'matched'): ?>
                        <a href="submit_to_funder.php?match_id=<?php echo $m['id']; ?>" class="btn submit">Submit</a>
                    <?php elseif ($m['status'] === 'submitted'): ?>
                        <span class="btn submitted">Submitted</span>
                    <?php elseif ($m['status'] === 'approved'): ?>
                        <span class="btn approved">Approved</span>
                    <?php elseif ($m['status'] === 'rejected'): ?>
                        <span class="btn rejected">Rejected</span>
                    <?php elseif ($m['status'] === 'pending'): ?>
                        <span class="btn pending">Pending</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="4">No matches found yet.</td></tr>
    <?php endif; ?>
</table>

<script>
// Countdown timer for pending matches
document.querySelectorAll('.countdown').forEach(function(span){
    let seconds = parseInt(span.getAttribute('data-seconds'));
    function tick() {
        if(seconds <= 0) return;
        seconds--;
        span.textContent = new Date(seconds * 1000).toISOString().substr(14,5);
        setTimeout(tick, 1000);
    }
    tick();
});
</script>

</body>
</html>
