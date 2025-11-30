<?php 
session_start(); 
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header("Location: login.php"); 
    exit(); 
} 

$conn = mysqli_connect("localhost", "root", "", "SMME"); 
if (!$conn) { 
    die("Connection failed: " . mysqli_connect_error()); 
} 

// === SAME PHP LOGIC AS BEFORE (unchanged) ===
$totalUsers = $pendingUsers = $approvedUsers = $rejectedUsers = 0;
$users = []; 
$res = $conn->query("SELECT id, full_name, email, role, status, created_at FROM users ORDER BY created_at DESC"); 
if ($res) { 
    while ($row = $res->fetch_assoc()) { 
        $users[] = $row; 
        $totalUsers++; 
        if ($row['status'] === 'pending') $pendingUsers++;
        elseif ($row['status'] === 'approved') $approvedUsers++;
        elseif ($row['status'] === 'rejected') $rejectedUsers++;
        else $pendingUsers++;
    } 
}

// Applications
$totalApplications = $approvedCount = $rejectedCount = 0;
$apps = [];
$res = $conn->query("SELECT a.id, a.status, a.created_at, a.user_id, u.full_name FROM applications a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC");
if ($res) { 
    while ($row = $res->fetch_assoc()) { 
        $apps[] = $row; 
        $totalApplications++; 
        if ($row['status'] === 'approved') $approvedCount++; 
        if ($row['status'] === 'rejected') $rejectedCount++; 
    } 
}

// Activity Log (mixed)
$activityLog = [];
$recentUsers = array_slice($users, 0, 6);
foreach ($recentUsers as $u) { 
    $activityLog[] = ['text' => ($u['full_name'] ?: 'New User') . " registered", 'time' => $u['created_at'], 'type' => 'user'];
}
$recentApps = array_slice($apps, 0, 6);
foreach ($recentApps as $a) { 
    $who = $a['full_name'] ?: 'User ID ' . $a['user_id'];
    $activityLog[] = ['text' => "$who submitted an application", 'time' => $a['created_at'], 'type' => 'app'];
}
usort($activityLog, function($a,$b){ return strtotime($b['time']) - strtotime($a['time']); });
$activityLog = array_slice($activityLog, 0, 10);

$conn->close(); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | AI-Powered SMME Funding</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f7f9fc;
            color: #333;
            line-height: 1.6;
        }

        /* Navbar - Same as landing page */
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

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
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

        /* Flex Row for Charts & Activity */
        .dashboard-row {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
            margin-bottom: 40px;
        }
        .dashboard-col {
            flex: 1;
            min-width: 320px;
        }
        .card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        .card h3 {
            font-size: 1.3rem;
            color: #0a2f66;
            margin-bottom: 20px;
        }

        /* Activity Log */
        .activity-item {
            padding: 12px 0;
            border-bottom: 1px dashed #eee;
            font-size: 0.95rem;
            display: flex;
            justify-content: space-between;
            color: #555;
        }
        .activity-item:last-child { border-bottom: none; }
        .activity-type-user { color: #0a87ff; }
        .activity-type-app { color: #28a745; }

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
        }
    </style>
</head>
<body>

    <!-- Navbar - Identical to landing page -->
    <header class="navbar">
        <div class="logo">
            <img src="images/aidzLogo.jpg" alt="AIDZ Logo">
        </div>
        <nav>
            <a href="admin_dashboard.php" class="active">Dashboard</a>
            <a href="admin_users.php">Manage Users</a>
            <a href="admin_reports.php">Reports</a>
            <a href="login.php">Logout</a>
        </nav>
    </header>

    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <h3>Admin Panel</h3>
            <a href="admin_dashboard.php" class="active">Dashboard</a>
            <a href="admin_users.php">Users</a>
            <a href="admin_reports.php">Reports</a>
            <a href="home.php">Logout</a>
        </aside>

        <!-- Main Content -->
        <section class="main-content">
            <h1 class="page-title">Admin Dashboard</h1>

            <!-- Stats Cards - Only Total Registered Users and Submitted Applications -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Registered Users</h3>
                    <div class="stat-value"><?= $totalUsers ?></div>
                </div>
                <div class="stat-card">
                    <h3>Submitted Applications</h3>
                    <div class="stat-value"><?= $totalApplications ?></div>
                </div>
            </div>

            <!-- Recent Activity Only -->
            <div class="dashboard-row">
                <div class="dashboard-col">
                    <div class="card">
                        <h3>Recent Activity</h3>
                        <div style="max-height: 360px; overflow-y: auto;">
                            <?php foreach ($activityLog as $item): ?>
                                <div class="activity-item">
                                    <span><?= htmlspecialchars($item['text']) ?></span>
                                    <small style="color:#888;">
                                        <?= date('d M, H:i', strtotime($item['time'])) ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($activityLog)): ?>
                                <p style="color:#999; text-align:center; padding:20px;">No recent activity</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </section>
    </div>

    <div class="footer">
        © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
    </div>

</body>
</html>