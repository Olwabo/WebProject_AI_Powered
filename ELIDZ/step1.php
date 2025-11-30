<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['full_name'] ?? 'User';
$words = explode(' ', trim($fullname));
$initials = '';
foreach ($words as $w) if (strlen($w)) $initials .= strtoupper($w[0]);
$initials = $initials ?: 'U';

// Get user status and phone number
$status_check = $conn->prepare("SELECT status, phone_number FROM users WHERE id = ?");
$status_check->bind_param('i', $user_id);
$status_check->execute();
$result = $status_check->get_result();
$user_data = $result->fetch_assoc();
$user_status = $user_data ? $user_data['status'] : 'pending';
$user_phone = $user_data ? $user_data['phone_number'] : '';
$status_check->close();

// Status styling
$status_config = [
    'approved' => ['msg' => 'Your account is fully approved', 'icon' => '✓', 'class' => 'approved'],
    'pending'  => ['msg' => 'Your account is pending approval', 'icon' => 'Pending', 'class' => 'pending'],
    'rejected' => ['msg' => 'Your account has been rejected — contact support', 'icon' => 'Warning', 'class' => 'rejected'],
];
$status = $status_config[$user_status] ?? $status_config['pending'];

// Split full name into first and last name
$firstName = '';
$lastName = '';

if (!empty($fullname)) {
    $nameParts = explode(' ', trim($fullname));
    if (count($nameParts) >= 2) {
        // First name is the first part
        $firstName = $nameParts[0];
        // Last name is everything else
        $lastName = implode(' ', array_slice($nameParts, 1));
    } else {
        // If only one name, use it as first name
        $firstName = $fullname;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Step 1 — Business Details | ELIDZ-STP SMME Funding</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f7f9fc;
        color: #0a2f66;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    /* === SAME PROFESSIONAL NAVBAR === */
    .navbar {
        position: sticky; top: 0; background: white; border-bottom: 1px solid #e2e8f0;
        padding: 18px 50px; display: flex; justify-content: space-between; align-items: center;
        box-shadow: 0 4px 20px rgba(10,47,102,0.06); z-index: 1000;
    }
    .navbar .logo img { height: 62px; transition: transform .3s; }
    .navbar .logo img:hover { transform: scale(1.05); }

    .user-area { display: flex; align-items: center; gap: 24px; }
    .user-info {
        display: flex; align-items: center; gap: 14px; cursor: pointer;
        padding: 10px 16px; border-radius: 14px; transition: background 0.3s;
    }
    .user-info:hover { background: #f0f7ff; }
    .user-name { font-weight: 600; color: #0a2f66; font-size: 1.05rem; }
    .avatar {
        width: 48px; height: 48px; background: #0a2f66; color: #ffd700;
        border-radius: 50%; display: flex; align-items: center; justify-content: center;
        font-weight: bold; font-size: 1.2rem; border: 3px solid #ffd700;
    }

    .logout-btn {
        background: none; border: none; cursor: pointer;
        padding: 12px 22px; border-radius: 12px;
        font-weight: 600; color: #0a2f66; font-size: 1rem;
        transition: all 0.3s; display: flex; align-items: center; gap: 8px;
    }
    .logout-btn:hover { background: #f0f7ff; }

    /* === MAIN CONTENT === */
    .main {
        flex: 1; padding: 60px 20px; max-width: 900px; margin: 0 auto; width: 100%;
    }
    .page-title {
        font-size: 2.4rem; text-align: center; margin-bottom: 16px; color: #0a2f66;
    }
    .page-subtitle {
        text-align: center; color: #0a2f66cc; margin-bottom: 40px; font-size: 1.1rem;
    }

    /* Status Badge */
    .status-badge {
        padding: 18px 24px; border-radius: 16px; font-size: 1.1rem;
        font-weight: 600; text-align: center; margin-bottom: 40px;
        border-left: 6px solid;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    }
    .status-badge.approved  { background: #d4edda; color: #155724; border-color: #28a745; }
    .status-badge.pending   { background: #fff8e1; color: #856404; border-color: #ffc107; }
    .status-badge.rejected  { background: #f8d7da; color: #721c24; border-color: #dc3545; }

    /* Form Styling */
    .form-container {
        background: white; padding: 40px; border-radius: 20px;
        box-shadow: 0 10px 40px rgba(10,47,102,0.1); border: 1px solid #e6f0ff;
    }
    .form-grid {
        display: grid; grid-template-columns: 1fr 1fr; gap: 24px;
    }
    .form-group {
        position: relative; margin-bottom: 24px;
    }
    .form-group.full { grid-column: 1 / -1; }
    label {
        position: absolute; top: 14px; left: 16px; font-size: 1rem;
        color: #0a2f66aa; pointer-events: none; transition: all 0.3s;
        font-weight: 500;
    }
    input, select {
        width: 100%; padding: 16px; border: 2px solid #e0e6ef;
        border-radius: 12px; font-size: 1rem; transition: all 0.3s;
    }
    input:focus, select:focus {
        outline: none; border-color: #0a2f66; box-shadow: 0 0 0 4px rgba(10,47,102,0.1);
    }
    input:focus + label, input:valid + label,
    select:focus + label, select:valid + label {
        top: -10px; left: 12px; background: white; padding: 0 8px;
        font-size: 0.85rem; color: #0a2f66; font-weight: 600;
    }

    .help-text {
        font-size: 0.9rem; color: #666; margin-top: 8px; margin-left: 4px;
    }
    .help-text a { color: #0a2f66; text-decoration: underline; }

    .submit-btn {
        background: #0a2f66; color: white; padding: 16px 32px;
        border: none; border-radius: 12px; font-size: 1.1rem; font-weight: 600;
        cursor: pointer; width: 100%; margin-top: 20px; transition: 0.3s;
    }
    .submit-btn:hover { background: #083d8a; }

    .back-btn {
        display: inline-block; margin-top: 20px; color: #0a2f66; text-decoration: none;
        font-weight: 600; font-size: 1rem;
    }
    .back-btn:hover { text-decoration: underline; }

    .chat-float {
        position: fixed; bottom: 30px; right: 30px; width: 68px; height: 68px;
        background: #0a2f66; color: white; border-radius: 50%; display: flex;
        align-items: center; justify-content: center; font-size: 32px;
        box-shadow: 0 10px 30px rgba(10,47,102,0.35); cursor: pointer;
        border: 4px solid #ffd700; transition: all 0.3s; z-index: 100;
    }
    .chat-float:hover { transform: scale(1.15); }

    .footer {
        text-align: center; padding: 40px 20px; background: white;
        color: #0a2f66; font-size: 0.95rem; border-top: 1px solid #e2e8f0;
    }

    @media (max-width: 768px) {
        .navbar { padding: 14px 20px; }
        .user-name { display: none; }
        .form-grid { grid-template-columns: 1fr; }
        .main { padding: 40px 15px; }
        .page-title { font-size: 2rem; }
        .form-container { padding: 30px 20px; }
    }
</style>
</head>
<body>

<!-- SAME PROFESSIONAL NAVBAR -->
<header class="navbar">
    <div class="logo">
        <img src="images/aidzLogo.jpg" alt="ELIDZ-STP Logo">
    </div>
    <div class="user-area">
        <div class="user-info">
            <span class="user-name"><?php echo htmlspecialchars($fullname); ?></span>
            <div class="avatar"><?php echo $initials; ?></div>
        </div>
        <form action="home.php" method="post">
            <button type="submit" class="logout-btn">Logout</button>
        </form>
    </div>
</header>

<main class="main">
    <h1 class="page-title">Step 1: Business Details</h1>
    <p class="page-subtitle">Tell us about you and your business - we'll use AI to match you with funding.</p>
    </div>

    <div class="form-container">
        <form id="step1Form" action="save_step1.php" method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <input type="text" name="firstName" id="firstName" value="<?php echo htmlspecialchars($firstName); ?>" required>
                    <label for="firstName">First Name *</label>
                </div>
                <div class="form-group">
                    <input type="text" name="lastName" id="lastName" value="<?php echo htmlspecialchars($lastName); ?>" required>
                    <label for="lastName">Last Name *</label>
                </div>
                <div class="form-group full">
                    <input type="text" name="idNumber" id="idNumber" required>
                    <label for="idNumber">ID / Passport Number *</label>
                </div>
                <div class="form-group full">
                    <input type="tel" name="phone" id="phone" value="<?php echo htmlspecialchars($user_phone); ?>" required>
                    <label for="phone">Contact Number *</label>
                </div>
                <div class="form-group full">
                    <input type="text" name="businessName" id="businessName" required>
                    <label for="businessName">Business / Trading Name *</label>
                </div>
                <div class="form-group">
                    <input type="text" name="regNumber" id="regNumber">
                    <label for="regNumber">CIPC Registration Number</label>
                    <div class="help-text">
                        Not registered? <a href="https://www.cipc.co.za/" target="_blank">Register with CIPC here</a>
                    </div>
                </div>
                <div class="form-group">
                    <select name="businessType" id="businessType" required>
                        <option value=""></option>
                        <option>Pty Ltd</option>
                        <option>Sole Proprietor</option>
                        <option>Close Corporation</option>
                        <option>Co-operative</option>
                        <option>Non-profit organization or trust</option>
                        <option>Partnership</option>
                    </select>
                    <label for="businessType">Business Type *</label>
                </div>
                
                <div class="form-group">
                    <select name="province" id="province" required>
                        <option value=""></option>
                        <option>Eastern Cape</option>
                        <option>Free State</option>
                        <option>Gauteng</option>
                        <option>KwaZulu-Natal</option>
                        <option>Limpopo</option>
                        <option>Mpumalanga</option>
                        <option>Northern Cape</option>
                        <option>North West</option>
                        <option>Western Cape</option>
                    </select>
                    <label for="province">Province *</label>
                </div>
            </div>

            <button type="submit" class="submit-btn">
                Continue to Step 2
            </button>
        </form>

        <a href="landing.php" class="back-btn">Back to Dashboard</a>
    </div>
</main>


<footer class="footer">
    © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
</footer>

<script>
// JavaScript to ensure the floating labels work with pre-filled values
document.addEventListener('DOMContentLoaded', function() {
    // Trigger the label animation for pre-filled fields
    const firstNameInput = document.getElementById('firstName');
    const lastNameInput = document.getElementById('lastName');
    const phoneInput = document.getElementById('phone');
    
    if (firstNameInput.value) {
        firstNameInput.dispatchEvent(new Event('input'));
    }
    if (lastNameInput.value) {
        lastNameInput.dispatchEvent(new Event('input'));
    }
    if (phoneInput.value) {
        phoneInput.dispatchEvent(new Event('input'));
    }
});
</script>

</body>
</html>