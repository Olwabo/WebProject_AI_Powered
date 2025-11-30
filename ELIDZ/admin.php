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

// Handle Approve / Reject / Delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    $id = (int)$_POST['id'];
    $action = $_POST['action'];

    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE users SET status=1 WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE users SET status=2 WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: admin_users.php");
    exit();
}

// Fetch all users ordered by newest first
$users = [];
$res = $conn->query("SELECT id, full_name, email, role, status, created_at FROM users ORDER BY created_at DESC");
while ($row = $res->fetch_assoc()) {
    $users[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users</title>
<link rel="stylesheet" href="admin_styles.css">
<style>
table { width:100%; border-collapse:collapse; margin-top:20px; }
th, td { padding:10px; border:1px solid #ddd; text-align:left; }
th { background:#0a87ff; color:white; }
a.btn, button.btn { padding:5px 10px; border-radius:5px; margin-right:5px; color:white; font-weight:bold; border:none; cursor:pointer; }
button.btn { font-family:inherit; }
.btn.approve { background:green; }
.btn.reject { background:red; }
.btn.delete { background:#555; }
.status-pending { color:orange; font-weight:bold; }
.status-approved { color:green; font-weight:bold; }
.status-rejected { color:red; font-weight:bold; }
</style>
</head>
<body>
<div class="admin-app">
    <aside class="admin-sidebar">
        <h2>Admin Panel</h2>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_users.php" class="active">Manage Users</a>
        <a href="admin_applications.php">Manage Applications</a>
        <a href="admin_reports.php">Reports</a>
        <a href="logout.php">Logout</a>
    </aside>

    <main class="admin-main">
        <h2>Manage Users</h2>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Registered At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= htmlspecialchars($u['full_name']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><?= $u['role'] ?></td>
                        <td>
                            <?php
                                if ($u['status'] === NULL || $u['status'] == 0) {
                                    echo '<span class="status-pending">Pending</span>';
                                } elseif ($u['status'] == 1) {
                                    echo '<span class="status-approved">Approved</span>';
                                } else {
                                    echo '<span class="status-rejected">Rejected</span>';
                                }
                            ?>
                        </td>
                        <td><?= $u['created_at'] ?></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button type="submit" name="action" value="approve" class="btn approve">Approve</button>
                                <button type="submit" name="action" value="reject" class="btn reject">Reject</button>
                                <button type="submit" name="action" value="delete" class="btn delete" onclick="return confirm('Are you sure?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</div>
</body>
</html>
