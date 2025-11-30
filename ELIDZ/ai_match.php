<?php
// ai_match.php
require_once 'config.php';

function runAIMatching($appId) {
    global $conn;

    // Fetch Step1 + Step2 info for this application
    $stmt = $conn->prepare("
        SELECT s1.business_type, s1.province, s2.funding_amount, s2.business_period, s2.annual_revenue
        FROM applications_step1 s1
        JOIN applications_step2 s2 ON s2.application_id = s1.application_id
        WHERE s1.application_id = ?
    ");
    $stmt->bind_param('i', $appId);
    $stmt->execute();
    $res = $stmt->get_result();
    $app = $res->fetch_assoc();
    $stmt->close();

    if (!$app) return;

    // Fetch all funders
    $res = $conn->query("SELECT * FROM funders");
    if (!$res) return;
    $funders = $res->fetch_all(MYSQLI_ASSOC);

    foreach ($funders as $f) {
        $score = 0;

        // Match funding amount
        if ($app['funding_amount'] >= $f['min_amount'] && $app['funding_amount'] <= $f['max_amount']) {
            $score += 30; // weight
        }

        // Match business type
        if ($app['business_type'] === $f['required_business_type']) {
            $score += 25;
        }

        // Match province
        if ($app['province'] === $f['province']) {
            $score += 20;
        }

        // Match revenue
        if ($app['annual_revenue'] >= $f['required_revenue']) {
            $score += 15;
        }

        // Match business period
        if ($app['business_period'] >= $f['required_business_period']) {
            $score += 10;
        }

        // Insert match record into opportunity_matches
        $stmt2 = $conn->prepare("
            INSERT INTO opportunity_matches
            (application_id, funder_id, match_score, status)
            VALUES (?, ?, ?, 'matched')
        ");
        $stmt2->bind_param('iii', $appId, $f['id'], $score);
        $stmt2->execute();
        $stmt2->close();
    }
}
