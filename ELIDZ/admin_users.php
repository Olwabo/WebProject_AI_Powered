<?php
session_start();

// Only admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "SMME");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Fetch users with usage frequency data AND last login
$users = [];
$res = $conn->query("
    SELECT 
        u.id, 
        u.full_name, 
        u.email, 
        u.phone_number, 
        u.address, 
        u.gender, 
        u.role, 
        u.status,
        u.created_at,
        u.last_login,
        COUNT(ua.id) as total_activities,
        MAX(ua.created_at) as last_activity,
        COUNT(DISTINCT DATE(ua.created_at)) as active_days
    FROM users u
    LEFT JOIN user_activities ua ON u.id = ua.user_id
    WHERE u.role != 'admin'
    GROUP BY u.id
    ORDER BY u.last_login DESC, total_activities DESC, u.created_at DESC
");

while ($row = $res->fetch_assoc()) {
    $users[] = $row;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | Admin Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f7f9fc;
            color: #333;
            line-height: 1.6;
        }

        /* Navbar - Same as dashboard */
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

        /* Main Layout */
        .dashboard {
            display: flex;
            min-height: calc(100vh - 90px);
        }

        /* Sidebar */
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

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 40px;
        }
        .page-title {
            font-size: 2.4rem;
            color: #0a2f66;
            margin-bottom: 30px;
        }

        /* Stats Summary */
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            text-align: center;
        }
        .stat-box h4 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .stat-box .number {
            font-size: 2rem;
            font-weight: 700;
            color: #0a2f66;
        }

        /* Legend */
        .legend-box {
            background: #e7f3ff;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #0a87ff;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .legend-box h4 {
            color: #0a87ff;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }
        .legend-items {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
        }
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Table Styling */
        .table-container {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th {
            background: #0a2f66;
            color: white;
            padding: 16px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
        }
        td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }
        tr:hover {
            background: #f8f9fa;
        }
        tr:last-child td {
            border-bottom: none;
        }

        /* Status and Usage Classes */
        .usage-low { color: #dc3545; font-weight: 600; }
        .usage-medium { color: #ffc107; font-weight: 600; }
        .usage-high { color: #28a745; font-weight: 600; }
        .usage-very-high { color: #007bff; font-weight: 600; }
        
        .last-login-recent { color: #28a745; font-weight: 600; }
        .last-login-old { color: #dc3545; font-weight: 600; }
        .last-login-never { color: #999; font-style: italic; }
        
        .status-pending { color: #ffc107; font-weight: 600; }
        .status-approved { color: #28a745; font-weight: 600; }
        .status-rejected { color: #dc3545; font-weight: 600; }

        .user-role {
            font-size: 0.8rem;
            color: #666;
            margin-top: 4px;
        }
        .user-name {
            font-weight: 600;
            color: #0a2f66;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 30px;
            color: #0a2f66aa;
            font-size: 0.9rem;
            margin-top: 50px;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .dashboard { flex-direction: column; }
            .sidebar { width: 100%; padding: 20px; }
            .navbar { padding: 15px; flex-direction: column; gap: 15px; }
            .legend-items { flex-direction: column; gap: 10px; }
        }
    </style>
</head>
<body>

    <!-- Navbar - Identical to dashboard -->
    <header class="navbar">
        <div class="logo">
            <img src="images/aidzLogo.jpg" alt="AIDZ Logo">
        </div>
        <nav>
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_users.php" class="active">Manage Users</a>
            <a href="admin_reports.php">Reports</a>
            <a href="login.php">Logout</a>
        </nav>
    </header>

    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <h3>Admin Panel</h3>
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_users.php" class="active">Users</a>
            <a href="admin_reports.php">Reports</a>
            <a href="login.php">Logout</a>
        </aside>

        <!-- Main Content -->
        <section class="main-content">
            <h1 class="page-title">Manage Users</h1>

            <!-- Quick Stats -->
            <div class="stats-summary">
                <div class="stat-box">
                    <h4>Total Users</h4>
                    <div class="number"><?= count($users) ?></div>
                </div>
                <div class="stat-box">
                    <h4>Active Users</h4>
                    <div class="number">
                        <?= count(array_filter($users, function($u) { 
                            return !empty($u['last_login']); 
                        })) ?>
                    </div>
                </div>
                <div class="stat-box">
                    <h4>High Usage</h4>
                    <div class="number">
                        <?= count(array_filter($users, function($u) { 
                            return ($u['total_activities'] ?? 0) >= 20; 
                        })) ?>
                    </div>
                </div>
            </div>

            <!-- Usage Legend -->
            <div class="legend-box">
                <h4>Usage Frequency Legend</h4>
                <div class="legend-items">
                    <div class="legend-item">
                        <span class="usage-very-high">●</span> Very High (50+ activities)
                    </div>
                    <div class="legend-item">
                        <span class="usage-high">●</span> High (20-49 activities)
                    </div>
                    <div class="legend-item">
                        <span class="usage-medium">●</span> Medium (5-19 activities)
                    </div>
                    <div class="legend-item">
                        <span class="usage-low">●</span> Low (0-4 activities)
                    </div>
                </div>
            </div>

            <!-- Users Table -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>User Details</th>
                            <th>Contact Info</th>
                            <th>Activities</th>
                            <th>Active Days</th>
                            <th>Last Activity</th>
                            <th>Last Login</th>
                            <th>Usage Frequency</th>
                            <th>Registered</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 40px; color: #666;">
                                    No regular users found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): ?>
                                <?php
                                // Determine usage frequency
                                $totalActivities = $u['total_activities'] ?? 0;
                                if ($totalActivities >= 50) {
                                    $usageClass = 'usage-very-high';
                                    $usageText = 'Very High';
                                } elseif ($totalActivities >= 20) {
                                    $usageClass = 'usage-high';
                                    $usageText = 'High';
                                } elseif ($totalActivities >= 5) {
                                    $usageClass = 'usage-medium';
                                    $usageText = 'Medium';
                                } else {
                                    $usageClass = 'usage-low';
                                    $usageText = 'Low';
                                }

                                // Determine last login status
                                $lastLogin = $u['last_login'];
                                if (empty($lastLogin)) {
                                    $lastLoginClass = 'last-login-never';
                                    $lastLoginText = 'Never';
                                } else {
                                    $lastLoginTime = new DateTime($lastLogin);
                                    $currentTime = new DateTime();
                    
                                    if ($lastLoginTime > $currentTime) {
                                        $lastLoginClass = 'last-login-old';
                                        $lastLoginText = 'Recently';
                                    } else {
                                        $interval = $lastLoginTime->diff($currentTime);
                                        $daysAgo = $interval->days;
                                    
                                        if ($daysAgo <= 7) {
                                            $lastLoginClass = 'last-login-recent';
                                        } else {
                                            $lastLoginClass = 'last-login-old';
                                        }
                                    
                                        if ($daysAgo == 0) {
                                            $lastLoginText = 'Today';
                                        } elseif ($daysAgo == 1) {
                                            $lastLoginText = 'Yesterday';
                                        } elseif ($daysAgo < 7) {
                                            $lastLoginText = $daysAgo . ' days ago';
                                        } elseif ($daysAgo < 30) {
                                            $weeks = floor($daysAgo / 7);
                                            $lastLoginText = $weeks . ($weeks == 1 ? ' week ago' : ' weeks ago');
                                        } else {
                                            $months = floor($daysAgo / 30);
                                            $lastLoginText = $months . ($months == 1 ? ' month ago' : ' months ago');
                                        }
                                    }
                                }

                                // Determine status class
                                $statusClass = 'status-' . ($u['status'] ?? 'pending');
                                ?>
                                <tr>
                                    <td>
                                        <div class="user-name"><?= htmlspecialchars($u['full_name']) ?></div>
                                        <div class="user-role"><?= ucfirst($u['role']) ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 500;"><?= htmlspecialchars($u['email']) ?></div>
                                        <div style="font-size: 0.85rem; color: #666; margin-top: 4px;">
                                            <?= !empty($u['phone_number']) ? htmlspecialchars($u['phone_number']) : 'N/A' ?>
                                        </div>
                                    </td>
                                    <td style="text-align: center; font-weight: 600;">
                                        <?= $totalActivities ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <?= $u['active_days'] ?? 0 ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($u['last_activity'])): ?>
                                            <?= date('M j, Y', strtotime($u['last_activity'])) ?>
                                            <br><small style="color: #666;"><?= date('g:i A', strtotime($u['last_activity'])) ?></small>
                                        <?php else: ?>
                                            <span style="color: #999;">Never</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="<?= $lastLoginClass ?>">
                                        <?= $lastLoginText ?>
                                        <?php if (!empty($lastLogin)): ?>
                                            <br><small style="font-weight: normal;"><?= date('M j, Y', strtotime($lastLogin)) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="<?= $usageClass ?>">
                                        <?= $usageText ?>
                                    </td>
                                    <td>
                                        <?= date('M j, Y', strtotime($u['created_at'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="footer">
        © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
    </div>
</body>
</html>