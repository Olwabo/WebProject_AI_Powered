<?php
session_start();

// Connect to DB
$conn = mysqli_connect("localhost", "root", "", "SMME");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Activity tracking function
function trackUserActivity($userId, $activityType, $pageVisited = '') {
    if (empty($userId)) return false;
    $conn = mysqli_connect("localhost", "root", "", "SMME");
    if (!$conn) return false;

    $stmt = $conn->prepare("
        INSERT INTO user_activities (user_id, activity_type, page_visited, ip_address, user_agent) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $stmt->bind_param("issss", $userId, $activityType, $pageVisited, $ipAddress, $userAgent);
    $result = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $result;
}

$error = "";
$success = "";

if (isset($_SESSION['registration_success'])) {
    $success = $_SESSION['registration_success'];
    unset($_SESSION['registration_success']);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email='$email' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {
            try {
                $update_sql = "UPDATE users SET last_login = NOW() WHERE id = " . $user['id'];
                mysqli_query($conn, $update_sql);
            } catch (Exception $e) {
                error_log("last_login column not found: " . $e->getMessage());
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['status'] = $user['status'];

            trackUserActivity($user['id'], 'login', 'login.php');

            if ($user['role'] === "admin") {
                header("Location: admin_dashboard.php");
                exit();
            } else {
                header("Location: landing.php");
                exit();
            }
        } else {
            $error = "Incorrect password!";
        }
    } else {
        $error = "Email not found!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Login | AI-Powered SMME Funding Assistant</title>

<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #f7f9fc;
        color: #333;
        line-height: 1.6;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    /* NAVBAR - Same as register.html */
    .navbar {
        position: sticky;
        top: 0;
        background: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 40px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        z-index: 1000;
    }
    .navbar .logo img { height: 55px; }
    .navbar nav { display: flex; align-items: center; gap: 30px; }
    .navbar nav a {
        text-decoration: none;
        color: rgb(10, 47, 102);
        font-weight: 600;
        transition: color 0.3s;
        padding: 5px;
    }
    .navbar nav a:hover { color: #ffd700; }

    /* Login Container */
    .container {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
    }
    .login-card {
        background: white;
        padding: 50px 60px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(10, 47, 102, 0.1);
        width: 100%;
        max-width: 440px;
        text-align: center;
    }
    .login-card h1 {
        font-size: 2.4rem;
        color: #0a2f66;
        margin-bottom: 10px;
    }
    .login-card p {
        color: #0a2f66cc;
        margin-bottom: 30px;
    }

    /* Messages */
    .msg-success {
        background: #d4edda;
        color: #155724;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        border: 1px solid #c3e6cb;
    }
    .msg-error {
        background: #f8d7da;
        color: #721c24;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        border: 1px solid #f5c6cb;
    }

    form { display: flex; flex-direction: column; gap: 18px; margin-top: 10px; }
    input {
        padding: 14px 16px;
        border: 1px solid #bcd8ff;
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s;
    }
    input:focus {
        outline: none;
        border-color: #ffd700;
        box-shadow: 0 0 0 3px rgba(255, 215, 0, 0.2);
    }
    button {
        background: #0a2f66;
        color: white;
        padding: 14px;
        border: none;
        border-radius: 8px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s;
        margin-top: 10px;
    }
    button:hover { background: #083d8a; }

    .links {
        margin-top: 25px;
        font-size: 0.95rem;
    }
    .links a {
        color: #0a2f66;
        text-decoration: none;
        font-weight: 600;
    }
    .links a:hover { color: #ffd700; }
    .links .separator {
        color: #aaa;
        margin: 0 8px;
    }

    /* Footer */
    .footer {
        text-align: center;
        padding: 30px 20px;
        color: #0a2f66;
        font-size: 0.9rem;
        background: white;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .navbar { flex-direction: column; gap: 15px; padding: 15px; }
        .navbar nav { flex-direction: column; gap: 12px; }
        .login-card { padding: 40px 30px; }
        .login-card h1 { font-size: 2rem; }
    }
</style>
</head>
<body>

<!-- NAVBAR (No Get Started menu) -->
<header class="navbar">
    <div class="logo">
        <img src="images/aidzLogo.jpg" alt="AIDZ Logo" />
    </div>
    <nav>
        <a href="home.php">Home</a>
        <a href="home.php#funding">Our Funding</a>
        <a href="home.php#knowledge">Knowledge Hub</a>
        <a href="home.php#about">About Us</a>
        <a href="register.php">Register</a>
    </nav>
</header>

<!-- Login Form -->
<div class="container">
    <div class="login-card">
        <h1>Welcome Back</h1>
        <p>Log in to access your SMME funding dashboard</p>

        <?php if ($success != ""): ?>
            <div class="msg-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if ($error != ""): ?>
            <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="email" name="email" placeholder="Email Address" required />
            <input type="password" name="password" placeholder="Password" required />
            <button type="submit">Login</button>
        </form>

        <div class="links">
            <a href="forget_password.php">Forgot Password?</a>
            <span class="separator">•</span>
            <a href="register.php">Create Account</a>
        </div>
    </div>
</div>

<!-- Footer -->
<div class="footer">
    © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
</div>

</body>
</html>