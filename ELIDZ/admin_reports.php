<?php
session_start();

// Only admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "SMME");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

// Fetch opportunity matches (eligibility results with high scores)
$matchesSql = "SELECT er.*, er.business_name,
               er.eligibility_score, er.industry, er.province, er.created_at
               FROM eligibility_results er
               WHERE er.eligibility_score >= 75
               ORDER BY er.eligibility_score DESC, er.created_at DESC
               LIMIT 100";
$matchesResult = $conn->query($matchesSql);
$opportunityMatches = [];
while ($row = $matchesResult->fetch_assoc()) {
    $opportunityMatches[] = $row;
}

// High match opportunities count
$highMatchesSql = "SELECT COUNT(*) as count FROM eligibility_results WHERE eligibility_score >= 75";
$highMatchesResult = $conn->query($highMatchesSql);
$highMatchesCount = $highMatchesResult->fetch_assoc()['count'];

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>High Match Opportunities | Admin Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f7f9fc;
            color: #333;
            line-height: 1.6;
        }

        .navbar {
            position: sticky;
            top: 0;
            background: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 40px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .navbar .logo img { height: 55px; }
        .navbar nav a {
            margin-left: 30px;
            text-decoration: none;
            color: #0a2f66;
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 6px;
            transition: all 0.3s;
        }
        .navbar nav a:hover, .navbar nav a.active {
            background: #e6f3ff;
            color: #0a2f66;
        }

        .dashboard {
            display: flex;
            min-height: calc(100vh - 90px);
        }

        .sidebar {
            width: 260px;
            background: #0a2f66;
            color: white;
            padding: 30px 20px;
        }
        .sidebar h3 {
            font-size: 1.4rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        .sidebar a {
            display: block;
            color: #ccdfff;
            padding: 12px 16px;
            margin: 8px 0;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #ffd700;
            color: #0a2f66;
            font-weight: 600;
        }

        .main-content {
            flex: 1;
            padding: 40px;
        }
        .page-title {
            font-size: 2.4rem;
            color: #0a2f66;
            margin-bottom: 30px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 {
            font-size: 1rem;
            color: #666;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stat-value {
            font-size: 2.6rem;
            font-weight: 700;
            color: #0a2f66;
        }
        .stat-matches { color: #8e44ad; }

        /* Data Tables */
        .data-section {
            margin-bottom: 40px;
        }
        .section-title {
            font-size: 1.5rem;
            color: #0a2f66;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e6f3ff;
        }
        .data-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .data-table table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            background: #0a2f66;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        .data-table tr:hover {
            background: #f8fbff;
        }

        .match-score {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
        }
        .match-high { background: #d4edda; color: #155724; }
        .match-very-high { background: #28a745; color: white; }

        .footer {
            text-align: center;
            padding: 30px;
            color: #0a2f66aa;
            font-size: 0.9rem;
            margin-top: 50px;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        @media (max-width: 992px) {
            .dashboard { flex-direction: column; }
            .sidebar { width: 100%; padding: 20px; }
            .navbar { padding: 15px; flex-direction: column; gap: 15px; }
            .data-table { overflow-x: auto; }
        }
    </style>
</head>
<body>

    <header class="navbar">
        <div class="logo">
            <img src="images/aidzLogo.jpg" alt="AIDZ Logo">
        </div>
        <nav>
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_users.php">Manage Users</a>
            <a href="admin_reports.php" class="active">Reports</a>
            <a href="login.php">Logout</a>
        </nav>
    </header>

    <div class="dashboard">
        <aside class="sidebar">
            <h3>Admin Panel</h3>
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_users.php">Users</a>
            <a href="admin_reports.php" class="active">Reports</a>
            <a href="login.php">Logout</a>
        </aside>

        <section class="main-content">
            <h1 class="page-title">High Match Opportunities</h1>

            <!-- Quick Stats - Only High Matches -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>High Match Opportunities</h3>
                    <div class="stat-value stat-matches"><?= $highMatchesCount ?></div>
                </div>
            </div>

            <!-- Opportunities Matched -->
            <div class="data-section">
                <h2 class="section-title">High Match Opportunities (75%+ Score)</h2>
                <div class="data-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Business Name</th>
                                <th>Match Score</th>
                                <th>Industry</th>
                                <th>Province</th>
                                <th>Date Checked</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($opportunityMatches)): ?>
                                <tr>
                                    <td colspan="5" class="empty-state">
                                        <div>🎯</div>
                                        <div>No high match opportunities found.</div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($opportunityMatches as $match): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($match['business_name']) ?></strong></td>
                                        <td>
                                            <span class="match-score <?= $match['eligibility_score'] >= 90 ? 'match-very-high' : 'match-high' ?>">
                                                <?= $match['eligibility_score'] ?>%
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($match['industry'] ?? 'Not specified') ?></td>
                                        <td><?= htmlspecialchars($match['province'] ?? 'Not specified') ?></td>
                                        <td><?= date('M j, Y g:i A', strtotime($match['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </section>
    </div>

    <div class="footer">
        © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
    </div>

</body>
</html>