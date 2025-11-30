<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$fullname = $_SESSION['full_name'] ?? 'User';
$words = explode(' ', trim($fullname));
$initials = '';
foreach ($words as $w) if (strlen($w)) $initials .= strtoupper($w[0]);
$initials = $initials ?: 'U';

// Get application ID from URL
$appId = isset($_GET['app_id']) ? intval($_GET['app_id']) : 0;
if ($appId <= 0) {
    die("<p style='color:red;text-align:center;margin-top:50px;'>Invalid application ID. Please start from <a href='step1.php'>Step 1</a>.</p>");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Step 2 — Funding Needs | ELIDZ-STP SMME Funding</title>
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

    /* SAME PROFESSIONAL NAVBAR */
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

    /* MAIN CONTENT */
    .main {
        flex: 1; padding: 60px 20px; max-width: 900px; margin: 0 auto; width: 100%;
    }
    .page-title {
        font-size: 2.4rem; text-align: center; margin-bottom: 16px; color: #0a2f66;
    }
    .page-subtitle {
        text-align: center; color: #0a2f66cc; margin-bottom: 40px; font-size: 1.1rem;
    }

    .progress-bar {
        height: 8px; background: #e0e6ef; border-radius: 4px; margin-bottom: 40px; overflow: hidden;
    }
    .progress-fill {
        width: 66%; height: 100%; background: linear-gradient(90deg, #0a2f66, #ffd700);
        border-radius: 4px;
    }

    .form-container {
        background: white; padding: 40px; border-radius: 20px;
        box-shadow: 0 10px 40px rgba(10,47,102,0.1); border: 1px solid #e6f0ff;
    }

    .form-grid {
        display: grid; grid-template-columns: 1fr 1fr; gap: 28px;
    }
    .form-group {
        position: relative; margin-bottom: 28px;
    }
    .form-group.full { grid-column: 1 / -1; }
    label {
        position: absolute; top: 16px; left: 18px; font-size: 1rem;
        color: #0a2f66aa; pointer-events: none; transition: all 0.3s;
        font-weight: 500;
    }
    input, select, textarea {
        width: 100%; padding: 18px; border: 2px solid #e0e6ef;
        border-radius: 12px; font-size: 1rem; transition: all 0.3s;
        background: white;
    }
    textarea { resize: vertical; min-height: 120px; }
    input:focus, select:focus, textarea:focus {
        outline: none; border-color: #0a2f66; box-shadow: 0 0 0 4px rgba(10,47,102,0.1);
    }
    input:focus + label, input:valid + label,
    select:focus + label, select:valid + label,
    textarea:focus + label, textarea:valid + label {
        top: -10px; left: 14px; background: white; padding: 0 10px;
        font-size: 0.85rem; color: #0a2f66; font-weight: 600;
    }

    .submit-btn {
        background: #0a2f66; color: white; padding: 18px 32px;
        border: none; border-radius: 12px; font-size: 1.15rem; font-weight: 600;
        cursor: pointer; width: 100%; margin-top: 20px; transition: 0.3s;
    }
    .submit-btn:hover { background: #083d8a; }

    .back-btn {
        display: inline-block; margin-top: 20px; color: #0a2f66;
        text-decoration: none; font-weight: 600; font-size: 1rem;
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
    <h1 class="page-title">Step 2: Tell Us About Your Funding Need</h1>
    <p class="page-subtitle">Help us understand your goals so AI can find the best funding matches.</p>

    <!-- Progress Bar -->
    <div class="progress-bar">
        <div class="progress-fill"></div>
    </div>

    <div class="form-container">
        <form id="step2Form" action="save_step2.php" method="POST">
            <input type="hidden" name="application_id" value="<?php echo $appId; ?>">

            <div class="form-grid">
                <div class="form-group full">
                    <input type="number" name="fundingAmount" id="fundingAmount" min="10000" required>
                    <label for="fundingAmount">Funding Amount Needed (R) *</label>
                </div>

                <div class="form-group full">
                    <select name="fundPurpose" id="fundPurpose" required>
                        <option value=""></option>
                        <option>Working Capital</option>
                        <option>Equipment Purchase</option>
                        <option>Expansion / New Branch</option>
                        <option>Stock / Inventory</option>
                        <option>Marketing & Advertising</option>
                        <option>Vehicle Purchase</option>
                        <option>Property / Premises</option>
                        <option>Other</option>
                    </select>
                    <label for="fundPurpose">Purpose of Funding *</label>
                </div>

                <div class="form-group">
                    <input type="text" name="businessPeriod" id="businessPeriod" placeholder="e.g. 3 years" required>
                    <label for="businessPeriod">How long has your business been operating? *</label>
                </div>

                <div class="form-group">
                    <input type="number" name="annualRevenue" id="annualRevenue" min="0" required>
                    <label for="annualRevenue">Last financial year revenue (R) *</label>
                </div>

                <div class="form-group full">
                    <textarea name="additionalInfo" id="additionalInfo"></textarea>
                    <label for="additionalInfo">Anything else we should know? (optional)</label>
                </div>
            </div>

            <button type="submit" class="submit-btn">
                Continue to Upload Documents
            </button>
        </form>

        <a href="dashboard.php" class="back-btn">Back to Dashboard</a>
    </div>
</main>

<!-- Robot Head Chat -->
<div class="chat-float" title="AI Funding Assistant">
    Robot Head
</div>

<footer class="footer">
    © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
</footer>

</body>
</html>