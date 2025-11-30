<?php
require_once 'config.php';

function checkEligibility($applicationId, $conn) 
{
    // Fetch the user's application data (Step 2 responses)
    $sql = "SELECT 
                businessType,
                years_operating,
                annual_revenue,
                sector,
                province
            FROM applications
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $applicationId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        return ["error" => "Application not found."];
    }

    // Fetch all funders
    $funders = $conn->query("SELECT * FROM funders");

    $eligibleFunders = [];

    while ($f = $funders->fetch_assoc()) {

        $eligible = true;
        $reasons = [];

        // REQUIRED BUSINESS PERIOD CHECK
        if (!empty($f['required_business_period'])) {
            $requiredYears = intval($f['required_business_period']);
            if ($user['years_operating'] < $requiredYears) {
                $eligible = false;
                $reasons[] = "Requires at least $requiredYears years in operation.";
            }
        }

        // REQUIRED REVENUE CHECK
        if (!empty($f['required_revenue'])) {
            if ($user['annual_revenue'] < $f['required_revenue']) {
                $eligible = false;
                $reasons[] = "Minimum revenue required: " . number_format($f['required_revenue']);
            }
        }

        // REQUIRED BUSINESS TYPE CHECK
        if (!empty($f['required_business_type']) && $f['required_business_type'] != "Any") {
            if (strtolower($user['businessType']) !== strtolower($f['required_business_type'])) {
                $eligible = false;
                $reasons[] = "Business type must be: " . $f['required_business_type'];
            }
        }

        // PROVINCE CHECK
        if (!empty($f['province']) && $f['province'] != "Any") {
            if ($user['province'] !== $f['province']) {
                $eligible = false;
                $reasons[] = "Only for businesses in: " . $f['province'];
            }
        }

        // SECTOR CHECK
        if (!empty($f['sector']) && $f['sector'] != "Any") {
            if (strtolower($user['sector']) !== strtolower($f['sector'])) {
                $eligible = false;
                $reasons[] = "Only for sector: " . $f['sector'];
            }
        }

        // If eligible, include in results
        if ($eligible) {
            $eligibleFunders[] = [
                "id" => $f['id'],
                "name" => $f['name'],
                "description" => $f['description'],
                "min_amount" => $f['min_amount'],
                "max_amount" => $f['max_amount'],
                "match_score" => calculateMatchScore($user, $f),
                "reason" => "Eligible"
            ];
        }
    }

    // SORT by match score descending
    usort($eligibleFunders, function($a, $b) {
        return $b['match_score'] - $a['match_score'];
    });

    return $eligibleFunders;
}


// Calculate MATCH SCORE out of 100
function calculateMatchScore($user, $f) 
{
    $score = 0;

    if (!empty($f['required_business_period'])) {
        if ($user['years_operating'] >= intval($f['required_business_period'])) {
            $score += 20;
        }
    }

    if (!empty($f['required_revenue'])) {
        if ($user['annual_revenue'] >= $f['required_revenue']) {
            $score += 20;
        }
    }

    if (!empty($f['required_business_type']) && strtolower($f['required_business_type']) != "any") {
        if (strtolower($user['businessType']) === strtolower($f['required_business_type'])) {
            $score += 20;
        }
    }

    if (!empty($f['province']) && strtolower($f['province']) != "any") {
        if ($user['province'] === $f['province']) {
            $score += 20;
        }
    }

    if (!empty($f['sector']) && strtolower($f['sector']) != "any") {
        if (strtolower($user['sector']) === strtolower($f['sector'])) {
            $score += 20;
        }
    }

    return $score;
}
?>
