<?php
// inside dashboard.php
$appId = intval($_GET['app_id'] ?? 0);
if ($appId > 0) {
    $stmt = $conn->prepare("
      SELECT m.score, m.reason, f.name, f.description, f.province, f.sector
      FROM application_matches m
      JOIN funders f ON f.id = m.funder_id
      WHERE m.application_id = ?
      ORDER BY m.score DESC
      LIMIT 10
    ");
    $stmt->bind_param('i', $appId);
    $stmt->execute();
    $res = $stmt->get_result();
    echo '<h2>AI Suggested Matches</h2><div class="matches">';
    while ($r = $res->fetch_assoc()) {
        echo '<div class="match-card">';
        echo '<h3>' . htmlspecialchars($r['name']) . ' — ' . round($r['score'],1) . '%</h3>';
        echo '<p>' . htmlspecialchars(mb_substr($r['reason'],0,300)) . '</p>';
        echo '<p><small>' . htmlspecialchars($r['sector'] . ' • ' . $r['province']) . '</small></p>';
        echo '</div>';
    }
    echo '</div>';
}
?>
