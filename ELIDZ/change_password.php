<?php
session_start();

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "SMME");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$success = "";
$error = "";

// Fetch user data from DB
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT email, full_name, password FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $email = $row['email'];
    $full_name = $row['full_name'];
    $hashed_password = $row['password'];
} else {
    // User not found, log out
    header("Location: login.php");
    exit();
}
$stmt->close();

// Handle password update
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate current password
    if (!password_verify($current_password, $hashed_password)) {
        $error = "Current password is incorrect.";
    }
    // Validate new password length
    elseif (strlen($new_password) < 8) {
        $error = "New password must be at least 8 characters.";
    }
    // Validate password match
    elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match.";
    }
    else {
        // Hash new password
        $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);

        // Update in DB
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param("si", $new_hashed, $user_id);
        if ($stmt->execute()) {
            $success = "Password updated successfully!";
        } else {
            $error = "Failed to update password: " . $stmt->error;
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Change Password</title>
<style>
    body { font-family: Arial; background:#f8fbff; display:flex; justify-content:center; align-items:center; min-height:100vh; margin:0; }
    .container { background:white; padding:40px; border-radius:12px; box-shadow:0 10px 25px rgba(0,0,0,0.1); width:100%; max-width:400px; }
    h2 { text-align:center; margin-bottom:30px; color:#0a87ff; }
    .form-group { margin-bottom:20px; position:relative; }
    label { display:block; margin-bottom:6px; font-weight:600; color:#333; }
    input { width:100%; padding:12px 40px 12px 12px; border:2px solid #e0e0e0; border-radius:8px; font-size:1rem; transition:border 0.3s; }
    input:focus { border-color:#0a87ff; outline:none; }
    input[readonly] { background:#f0f0f0; }
    .toggle-password { position:absolute; right:12px; top:50%; transform:translateY(-50%); cursor:pointer; width:20px; height:20px; fill:#666; }
    .toggle-password:hover { fill:#0a87ff; }
    .btn { width:100%; padding:12px; background:#0a87ff; color:white; border:none; border-radius:8px; font-size:1.1rem; font-weight:600; cursor:pointer; transition:background 0.3s; }
    .btn:hover { background:#0066cc; }
    .error { color:red; font-size:0.9rem; margin-top:5px; }
    .success { color:green; font-size:0.95rem; margin-bottom:15px; text-align:center; }
    .msg-error { background:#f8d7da; color:#721c24; padding:10px; border-radius:5px; margin-bottom:10px; border:1px solid #f5c6cb; text-align:center; }
</style>
</head>
<body>

<div class="container">
    <h2>Change Password</h2>

    <?php if($success): ?>
        <div class="success"><?php echo $success; ?></div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="msg-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <form id="changePasswordForm" method="POST">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" readonly>
        </div>

        <div class="form-group">
            <label for="current_password">Current Password *</label>
            <input type="password" id="current_password" name="current_password" required>
            <svg class="toggle-password" onclick="togglePassword(this)" viewBox="0 0 24 24">
                <path d="M12 5c-7 0-10 7-10 7s3 7 10 7 10-7 10-7-3-7-10-7zm0 12a5 5 0 1 1 0-10 5 5 0 0 1 0 10z"/>
                <circle cx="12" cy="12" r="2.5"/>
            </svg>
        </div>

        <div class="form-group">
            <label for="new_password">New Password *</label>
            <input type="password" id="new_password" name="new_password" required>
            <svg class="toggle-password" onclick="togglePassword(this)" viewBox="0 0 24 24">
                <path d="M12 5c-7 0-10 7-10 7s3 7 10 7 10-7 10-7-3-7-10-7zm0 12a5 5 0 1 1 0-10 5 5 0 0 1 0 10z"/>
                <circle cx="12" cy="12" r="2.5"/>
            </svg>
            <div class="error" id="passwordError"></div>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm New Password *</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
            <svg class="toggle-password" onclick="togglePassword(this)" viewBox="0 0 24 24">
                <path d="M12 5c-7 0-10 7-10 7s3 7 10 7 10-7 10-7-3-7-10-7zm0 12a5 5 0 1 1 0-10 5 5 0 0 1 0 10z"/>
                <circle cx="12" cy="12" r="2.5"/>
            </svg>
        </div>

        <button type="submit" class="btn">Update Password</button>
    </form>
</div>

<script>
function togglePassword(el) {
    const input = el.previousElementSibling;
    input.type = input.type === 'password' ? 'text' : 'password';
}

document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
    const newPassword = document.getElementById('new_password').value.trim();
    const confirmPassword = document.getElementById('confirm_password').value.trim();
    const errorDiv = document.getElementById('passwordError');

    if (newPassword.length < 8) {
        e.preventDefault();
        errorDiv.textContent = "Password must be at least 8 characters.";
        return;
    }
    if (newPassword !== confirmPassword) {
        e.preventDefault();
        errorDiv.textContent = "Passwords do not match.";
        return;
    }
    errorDiv.textContent = "";
});
</script>

</body>
</html>
