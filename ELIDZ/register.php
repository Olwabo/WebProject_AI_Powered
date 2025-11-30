<?php
session_start();

// === CSRF Protection ===
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// DB connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "SMME";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = "Invalid request. Please try again.";
    } else {

        // Retrieve and sanitize inputs
        $full_name     = trim($_POST['full_name'] ?? '');
        $email         = trim(strtolower($_POST['email'] ?? ''));
        $password_raw  = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $phone_number  = preg_replace('/\D/', '', trim($_POST['phone_number'] ?? '')); // Remove non-digits
        
        // Optional fields - set to NULL if empty
        $address       = !empty(trim($_POST['address'] ?? '')) ? trim($_POST['address']) : NULL;

        $old = $_POST; // For repopulating form

        // === Required Field Checks ===
        if (empty($full_name))          $errors[] = "Full name is required.";
        if (empty($email))              $errors[] = "Email is required.";
        if (empty($password_raw))       $errors[] = "Password is required.";
        if (empty($confirm_password))   $errors[] = "Please confirm your password.";
        if (empty($phone_number))       $errors[] = "Phone number is required.";

        // === Email Validation ===
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }

        // === Password Strength & Match ===
        if (strlen($password_raw) < 8) {
            $errors[] = "Password must be at least 8 characters long.";
        } elseif (!preg_match('/[A-Z]/', $password_raw)) {
            $errors[] = "Password must contain at least one uppercase letter.";
        } elseif (!preg_match('/[a-z]/', $password_raw)) {
            $errors[] = "Password must contain at least one lowercase letter.";
        } elseif (!preg_match('/[0-9]/', $password_raw)) {
            $errors[] = "Password must contain at least one number.";
        } elseif (!preg_match('/[^A-Za-z0-9]/', $password_raw)) {
            $errors[] = "Password must contain at least one special character (e.g. !@#$%).";
        }

        if ($password_raw !== $confirm_password) {
            $errors[] = "Passwords do not match.";
        }

        // === Phone Number Validation (10–15 digits, supports international) ===
        if (!preg_match('/^[0-9]{10,15}$/', $phone_number)) {
            $errors[] = "Phone number must contain 10 digits only.";
        }

        // === Check if email already exists ===
        if (empty($errors)) {
            $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $errors[] = "This email is already registered. Please use a different email or login.";
            }
            $check->close();
        }

        // === If no errors, register user ===
        if (empty($errors)) {
            $password_hash = password_hash($password_raw, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO users 
                (full_name, email, password, phone_number, address) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sssss", $full_name, $email, $password_hash, $phone_number, $address);

            if ($stmt->execute()) {
                $user_id = $stmt->insert_id;
                
                // Send welcome email
                if (sendWelcomeEmail($email, $full_name)) {
                    $success_message = "Registration successful! A welcome email has been sent to your email address.";
                } else {
                    $success_message = "Registration successful!";
                    error_log("Welcome email failed to send for user: " . $email);
                }
                
                $old = []; // Clear form
                unset($_POST); // Prevent resubmission
            } else {
                $errors[] = "Registration failed. Please try again later.";
                error_log("Registration error: " . $stmt->error); // Log to server
            }
            $stmt->close();
        }
    }
}
$conn->close();

/**
 * Send welcome email to new user
 */
function sendWelcomeEmail($to_email, $full_name) {
    $subject = "Welcome to ELIDZ-STP SMME Funding Assistant";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .header { background: #0a2f66; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .footer { background: #f7f9fc; padding: 15px; text-align: center; font-size: 12px; color: #666; }
            .button { background: #0a2f66; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>Welcome to ELIDZ-STP SMME Funding Assistant</h1>
        </div>
        <div class='content'>
            <h2>Dear " . htmlspecialchars($full_name) . ",</h2>
            <p>Thank you for registering with the ELIDZ-STP SMME Funding Assistant!</p>
            <p>Your account has been successfully created and you can now:</p>
            <ul>
                <li>Access AI-powered funding opportunity matching</li>
                <li>Get personalized application assistance</li>
                <li>Track your funding applications</li>
                <li>Receive notifications about new opportunities</li>
            </ul>
            <p style='text-align: center;'>
                <a href='http://localhost/login.php' class='button'>Login to Your Account</a>
            </p>
            <p>If you have any questions, please don't hesitate to contact our support team.</p>
        </div>
        <div class='footer'>
            <p>ELIDZ-STP SMME Funding Assistant<br>
            Coega, Eastern Cape, South Africa</p>
        </div>
    </body>
    </html>
    ";
    
    // Headers for HTML email
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: ELIDZ-STP SMME Funding Assistant <noreply@elidz-stp.co.za>" . "\r\n";
    $headers .= "Reply-To: support@elidz-stp.co.za" . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Send email
    return mail($to_email, $subject, $message, $headers);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | ELIDZ-STP SMME Funding Assistant</title>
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

        /* NAVBAR - Same as login.php */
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

        /* Register Container */
        .container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        .register-card {
            background: white;
            padding: 50px 60px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(10, 47, 102, 0.1);
            width: 100%;
            max-width: 700px;
        }
        .register-card h1 {
            font-size: 2.4rem;
            color: #0a2f66;
            margin-bottom: 10px;
            text-align: center;
        }
        .register-card p {
            color: #0a2f66cc;
            margin-bottom: 30px;
            text-align: center;
        }

        /* Form Styles */
        .form-row { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 24px; 
            margin-bottom: 24px; 
        }
        .form-group { 
            position: relative; 
            margin-bottom: 0; 
        }
        .form-group.full-width { 
            grid-column: 1 / -1; 
        }
        label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 500; 
            color: #0a2f66; 
            font-size: 0.95rem; 
        }
        input, select { 
            width: 100%; 
            padding: 14px 16px; 
            border: 1px solid #bcd8ff; 
            border-radius: 8px; 
            font-size: 1rem; 
            transition: all 0.3s; 
        }
        input:focus, select:focus { 
            outline: none; 
            border-color: #ffd700; 
            box-shadow: 0 0 0 3px rgba(255, 215, 0, 0.2); 
        }

        /* Password Strength */
        .password-strength-container { 
            margin-top: 12px; 
        }
        .password-strength-bar { 
            height: 6px; 
            border-radius: 3px; 
            margin: 8px 0; 
            transition: all 0.3s ease; 
            width: 0%; 
        }
        .password-weak { 
            background: #dc3545; 
            width: 33%; 
        }
        .password-medium { 
            background: #ffc107; 
            width: 66%; 
        }
        .password-strong { 
            background: #28a745; 
            width: 100%; 
        }
        .password-hints, .password-match { 
            font-size: 0.85rem; 
            margin-top: 6px; 
            min-height: 20px; 
        }

        /* Messages */
        .msg-error { 
            background: #f8d7da; 
            color: #721c24; 
            padding: 12px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            border: 1px solid #f5c6cb; 
        }
        .msg-success { 
            background: #d4edda; 
            color: #155724; 
            padding: 12px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            border: 1px solid #c3e6cb; 
            text-align: center;
        }
        .error-list { 
            list-style: none; 
            padding: 0; 
            margin: 10px 0 0 0; 
        }
        .error-list li { 
            margin-bottom: 6px; 
            padding-left: 20px; 
            position: relative; 
        }
        .error-list li:before { 
            content: "•"; 
            color: #dc3545; 
            font-weight: bold; 
            position: absolute; 
            left: 0; 
        }

        /* Submit Button */
        .submit-button { 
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
            margin-top: 10px; 
        }
        .submit-button:hover { 
            background: #083d8a; 
        }

        /* Links */
        .links {
            margin-top: 25px;
            font-size: 0.95rem;
            text-align: center;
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
            .register-card { padding: 40px 30px; }
            .register-card h1 { font-size: 2rem; }
            .form-row { grid-template-columns: 1fr; gap: 20px; }
        }
    </style>
</head>
<body>

<!-- NAVBAR (Same as login.php) -->
<header class="navbar">
    <div class="logo">
        <img src="images/aidzLogo.jpg" alt="AIDZ Logo" />
    </div>
    <nav>
        <a href="home.php">Home</a>
        <a href="home.php#funding">Our Funding</a>
        <a href="home.php#knowledge">Knowledge Hub</a>
        <a href="home.php#about">About Us</a>
        <a href="login.php">Login</a>
    </nav>
</header>

<!-- Register Form -->
<div class="container">
    <div class="register-card">
        <h1>Create Your Account</h1>
        <p>Register to access our AI-powered funding opportunities and application assistance</p>

        <?php if (!empty($errors)): ?>
            <div class="msg-error">
                <strong>Please fix the following errors:</strong>
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (isset($success_message)): ?>
            <div class="msg-success">
                <?php echo htmlspecialchars($success_message); ?> <a href="login.php">Click here to login</a>
            </div>
        <?php endif; ?>

        <?php if (!isset($success_message)): ?>
            <form action="" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($old['full_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group full-width">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" required minlength="8">
                        <div class="password-strength-container">
                            <div class="password-strength-bar" id="passwordStrengthBar"></div>
                            <div class="password-hints" id="passwordHints">Use 8+ chars with uppercase, lowercase, number & symbol</div>
                        </div>
                    </div>
                    <div class="form-group full-width">
                        <label for="confirm_password">Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
                        <div class="password-match" id="passwordMatch"></div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="phone_number">Phone Number *</label>
                        <input type="tel" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($old['phone_number'] ?? ''); ?>" placeholder="e.g. 0821234567" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Business Address (Optional)</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($old['address'] ?? ''); ?>" placeholder="Enter your business address">
                    </div>
                </div>

                <button type="submit" class="submit-button">Create Account</button>
            </form>
        <?php endif; ?>

        <div class="links">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
</div>

<!-- Footer -->
<div class="footer">
    © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
</div>

<script>
    const password = document.getElementById('password');
    const confirm = document.getElementById('confirm_password');
    const bar = document.getElementById('passwordStrengthBar');
    const hints = document.getElementById('passwordHints');
    const match = document.getElementById('passwordMatch');

    password.addEventListener('input', function() {
        const val = password.value;
        let strength = 0;
        if (val.length >= 8) strength++;
        if (/[a-z]/.test(val)) strength++;
        if (/[A-Z]/.test(val)) strength++;
        if (/[0-9]/.test(val)) strength++;
        if (/[^A-Za-z0-9]/.test(val)) strength++;

        bar.className = 'password-strength-bar';
        if (strength <= 2) bar.classList.add('password-weak');
        else if (strength <= 4) bar.classList.add('password-medium');
        else bar.classList.add('password-strong');
    });

    confirm.addEventListener('input', function() {
        if (confirm.value && password.value !== confirm.value) {
            match.textContent = "Passwords do not match";
            match.style.color = '#dc3545';
        } else if (confirm.value) {
            match.textContent = "Passwords match";
            match.style.color = '#28a745';
        } else {
            match.textContent = "";
        }
    });
</script>

</body>
</html>