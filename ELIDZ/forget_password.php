<?php
session_start();
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

$conn = mysqli_connect("localhost", "root", "", "SMME");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

$error = "";
$success = "";
$step = 1;
$email = "";

function sendOTPEmail($toEmail, $otp) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'saleloolwabo99@gmail.com';
        $mail->Password   = 'vscgfedlhlnvgsfg'; // Use App Password in production
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('noreply@elidz-stp.co.za', 'ELIDZ-STP SMME');
        $mail->addAddress($toEmail);
        $mail->isHTML(true);
        $mail->Subject = 'Your Password Reset OTP';
        $mail->Body    = "<h2>Password Reset Request</h2>
                          <p>Your OTP code is: <strong style='font-size:1.4em;color:#0a2f66;'>$otp</strong></p>
                          <p>It will expire in <strong>10 minutes</strong>.</p>
                          <p>If you didn't request this, please ignore this email.</p>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['email']) && !isset($_POST['otp'])) {
        $email = trim($_POST['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows === 1) {
                $stmt->bind_result($user_id);
                $stmt->fetch();

                $otp = rand(100000, 999999);
                $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

                $stmt2 = $conn->prepare("UPDATE users SET reset_otp=?, reset_expiry=? WHERE id=?");
                $stmt2->bind_param("ssi", $otp, $expiry, $user_id);
                $stmt2->execute();
                $stmt2->close();

                if (sendOTPEmail($email, $otp)) {
                    $success = "OTP sent successfully! Check your email.";
                    $step = 2;
                } else {
                    $error = "Failed to send OTP. Please try again later.";
                }
            } else {
                $error = "If your email is registered, an OTP has been sent.";
            }
            $stmt->close();
        }
    }

    if (isset($_POST['otp'])) {
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $otp = mysqli_real_escape_string($conn, $_POST['otp']);
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($new_password !== $confirm_password) {
            $error = "Passwords do not match.";
            $step = 2;
        } elseif (strlen($new_password) < 8) {
            $error = "Password must be at least 8 characters long.";
            $step = 2;
        } else {
            $stmt = $conn->prepare("SELECT id, reset_expiry FROM users WHERE email=? AND reset_otp=?");
            $stmt->bind_param("ss", $email, $otp);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                if (strtotime($row['reset_expiry']) < time()) {
                    $error = "OTP has expired. Please request a new one.";
                    $step = 1;
                } else {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt2 = $conn->prepare("UPDATE users SET password=?, reset_otp=NULL, reset_expiry=NULL WHERE id=?");
                    $stmt2->bind_param("si", $hashed, $row['id']);
                    if ($stmt2->execute()) {
                        $success = "Password reset successful! You can now <a href='login.php' style='color:#ffd700;font-weight:600;'>login here</a>.";
                        $step = 1;
                    }
                    $stmt2->close();
                }
            } else {
                $error = "Invalid OTP. Please try again.";
                $step = 2;
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Reset Password | ELIDZ-STP SMME Funding</title>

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

    /* NAVBAR */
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

    /* Main Card */
    .container {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
    }
    .card {
        background: white;
        padding: 50px 60px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(10, 47, 102, 0.1);
        width: 100%;
        max-width: 500px;
        text-align: center;
    }
    .card h1 {
        font-size: 2.4rem;
        color: #0a2f66;
        margin-bottom: 12px;
    }
    .card p {
        color: #0a2f66cc;
        margin-bottom: 30px;
        font-size: 1.05rem;
    }

    .msg-success, .msg-error {
        padding: 14px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 0.95rem;
    }
    .msg-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .msg-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

    form { margin-top: 20px; }
    .input-group {
        position: relative;
        margin-bottom: 20px;
    }
    input {
        width: 100%;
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
    .toggle-pass {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        width: 22px;
        height: 22px;
        fill: #666;
    }
    .toggle-pass:hover { fill: #0a2f66; }

    button {
        width: 100%;
        background: #0a2f66;
        color: white;
        padding: 14px;
        border: none;
        border-radius: 8px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s;
    }
    button:hover { background: #083d8a; }

    .back-link {
        margin-top: 25px;
        font-size: 0.95rem;
    }
    .back-link a {
        color: #0a2f66;
        text-decoration: none;
        font-weight: 600;
    }
    .back-link a:hover { color: #ffd700; }

    /* Footer */
    .footer {
        text-align: center;
        padding: 30px 20px;
        color: #0a2f66;
        font-size: 0.9rem;
        background: white;
    }

    @media (max-width: 768px) {
        . nnavbar { flex-direction: column; gap: 15px; padding: 15px; }
        .navbar nav { flex-direction: column; gap: 12px; }
        .card { padding: 40px 30px; }
        .card h1 { font-size: 2rem; }
    }
</style>
</head>
<body>

<!-- NAVBAR -->
<header class="navbar">
    <div class="logo">
        <img src="images/aidzLogo.jpg" alt="AIDZ Logo" />
    </div>
    <nav>
        <a href="index.html">Home</a>
        <a href="index.html#funding">Our Funding</a>
        <a href="index.html#knowledge">Knowledge Hub</a>
        <a href="index.html#about">About Us</a>
        <a href="login.php">Login</a>
    </nav>
</header>

<!-- Reset Password Card -->
<div class="container">
    <div class="card">
        <h1><?php echo $step === 1 ? 'Forgot Password?' : 'Verify & Reset'; ?></h1>
        <p><?php echo $step === 1 ? 'Enter your email to receive a one-time password (OTP).' : 'Check your email for the OTP code.'; ?></p>

        <?php if ($success): ?>
            <div class="msg-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <form method="POST">
                <input type="email" name="email" placeholder="your@email.co.za" value="<?php echo htmlspecialchars($email); ?>" required />
                <button type="submit">Send OTP</button>
            </form>
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                <div class="input-group">
                    <input type="text" name="otp" placeholder="Enter 6-digit OTP" maxlength="6" required />
                </div>
                <div class="input-group">
                    <input type="password" name="new_password" id="newpass" placeholder="New Password" required />
                    <svg class="toggle-pass" onclick="togglePass(this)" viewBox="0 0 24 24">
                        <path d="M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm0 8a3 3 0 1 1 0-6 3 3 0 0 1 0 6z"/>
                        <path d="M12 4C7 4 2.7 7.5 1 12c1.7 4.5 6 8 11 8s9.3-3.5 11-8c-1.7-4.5-6-8-11-8z"/>
                    </svg>
                </div>
                <div class="input-group">
                    <input type="password" name="confirm_password" id="confirmpass" placeholder="Confirm New Password" required />
                    <svg class="toggle-pass" onclick="togglePass(this)" viewBox="0 0 24 24">
                        <path d="M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm0 8a3 3 0 1 1 0-6 3 3 0 0 1 0 6z"/>
                        <path d="M12 4C7 4 2.7 7.5 1 12c1.7 4.5 6 8 11 8s9.3-3.5 11-8c-1.7-4.5-6-8-11-8z"/>
                    </svg>
                </div>
                <button type="submit">Reset Password</button>
            </form>
        <?php endif; ?>

        <div class="back-link">
            <a href="login.php">Back to Login</a>
        </div>
    </div>
</div>

<!-- Footer -->
<div class="footer">
    © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
</div>

<script>
function togglePass(icon) {
    const input = icon.previousElementSibling;
    if (input.type === "password") {
        input.type = "text";
        icon.innerHTML = `<path d="M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm0 8a3 3 0 1 1 0-6 3 3 0 0 1 0 6z"/><path d="M12 4C7 4 2.7 7.5 1 12c1.7 4.5 6 8 11 8s9.3-3.5 11-8c-1.7-4.5-6-8-11-8z"/>`;
    } else {
        input.type = "password";
        icon.innerHTML = `<path d="M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm0 8a3 3 0 1 1 0-6 3 3 0 0 1 0 6z"/><path d="M12 4C7 4 2.7 7.5 1 12c1.7 4.5 6 8 11 8s9.3-3.5 11-8c-1.7-4.5-6-8-11-8z"/>`;
    }
}
</script>

</body>
</html>