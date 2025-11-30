<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'config.php';
$user_id = $_SESSION['user_id'];
$status_check = $conn->prepare("SELECT status FROM users WHERE id = ?");
$status_check->bind_param('i', $user_id);
$status_check->execute();
$status_result = $status_check->get_result();
$user_data = $status_result->fetch_assoc();
$user_status = $user_data['status'] ?? 'unknown';
$status_check->close();

// Avatar initials (for navbar)
$full_name = $_SESSION['full_name'] ?? 'User';
$words = explode(' ', trim($full_name));
$initials = '';
foreach ($words as $w) if (strlen($w)) $initials .= strtoupper($w[0]);
$initials = $initials ?: 'U';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Account Status | ELIDZ-STP SMME Funding Assistant</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
    :root{--primary:#0a2f66;--accent:#ffd700;--light:#f7f9fc;--border:#e6f0ff;}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Segoe UI',sans-serif;background:var(--light);color:var(--primary);min-height:100vh;display:flex;flex-direction:column;}
    
    /* Navbar - same as all pages */
    .navbar{position:sticky;top:0;background:white;border-bottom:1px solid #e2e8f0;padding:18px 50px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 4px 20px rgba(10,47,102,0.06);z-index:1000;}
    .navbar .logo img{height:62px;transition:transform .3s;}
    .navbar .logo img:hover{transform:scale(1.05);}
    .user-area{display:flex;align-items:center;gap:24px;}
    .user-info{display:flex;align-items:center;gap:14px;padding:10px 16px;border-radius:14px;transition:background .3s;}
    .user-info:hover{background:#f0f7ff;}
    .user-name{font-weight:600;font-size:1.05rem;}
    .avatar{width:48px;height:48px;background:var(--primary);color:var(--accent);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:1.2rem;border:3px solid var(--accent);}
    .logout-btn{background:none;border:none;cursor:pointer;padding:12px 22px;border-radius:12px;font-weight:600;color:var(--primary);transition:all .3s;}
    .logout-btn:hover{background:#f0f7ff;}

    .main{flex:1;display:flex;align-items:center;justify-content:center;padding:40px 20px;}
    .container{max-width:620px;width:100%;background:white;border-radius:24px;overflow:hidden;box-shadow:0 20px 60px rgba(10,47,102,0.18);border:1px solid var(--border);}
    .header{background:linear-gradient(135deg,var(--primary),#083d8a);color:white;padding:50px 40px;text-align:center;}
    .header h1{font-size:2.8rem;margin-bottom:12px;}
    .header p{font-size:1.2rem;opacity:0.95;}
    .body{padding:50px 40px;text-align:center;}
    .status-box{padding:30px;border-radius:16px;margin:20px 0;font-size:1.1rem;}
    .status-pending{background:#fff8e1;color:#a16207;border:2px solid #ffda6a;}
    .status-rejected{background:#ffebee;color:#c62828;border:2px solid #ef9a9a;}
    .status-other{background:#e3f2fd;color:#1565c0;border:2px solid #90caf9;}
    .status-box h3{font-size:1.8rem;margin-bottom:16px;}
    .status-box p{margin:14px 0;line-height:1.7;color:#444;}
    .btn-group{margin-top:40px;display:flex;gap:16px;justify-content:center;flex-wrap:wrap;}
    .btn{display:inline-block;padding:16px 32px;border-radius:14px;font-weight:600;font-size:1.1rem;text-decoration:none;transition:all .3s;}
    .btn-primary{background:var(--primary);color:white;}
    .btn-primary:hover{background:#083d8a;transform:translateY(-3px);box-shadow:0 10px 25px rgba(10,47,102,0.3);}
    .btn-secondary{background:#6c757d;color:white;}
    .btn-secondary:hover{background:#5a6268;}

    .chat-float{position:fixed;bottom:30px;right:30px;width:68px;height:68px;background:var(--primary);color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:32px;box-shadow:0 10px 30px rgba(10,47,102,0.35);cursor:pointer;border:4px solid var(--accent);transition:all .3s;z-index:100;}
    .chat-float:hover{transform:scale(1.15);}
    footer{text-align:center;padding:40px;background:white;color:var(--primary);border-top:1px solid #e2e8f0;font-size:0.95rem;}

    @media(max-width:768px){
        .navbar{padding:14px 20px;}.user-name{display:none;}
        .header{padding:40px 25px;}.header h1{font-size:2.3rem;}
        .body{padding:40px 25px;}
        .btn-group{flex-direction:column;}
    }
</style>
</head>
<body>

<header class="navbar">
    <div class="logo"><img src="images/aidzLogo.jpg" alt="ELIDZ-STP Logo"></div>
    <div class="user-area">
        <div class="user-info">
            <span class="user-name"><?php echo htmlspecialchars($full_name); ?></span>
            <div class="avatar"><?php echo $initials; ?></div>
        </div>
        <form action="logout.php" method="post">
            <button type="submit" class="logout-btn">Logout</button>
        </form>
    </div>
</header>

<main class="main">
    <div class="container">
        <div class="header">
            <h1>Account Status</h1>
            <p>Please review the information below</p>
        </div>

        <div class="body">
            <?php if ($user_status === 'pending'): ?>
                <div class="status-box status-pending">
                    <h3>Account Pending Approval</h3>
                    <p>Your registration has been received and is currently under review by our team.</p>
                    <p>You will receive an email notification once your account is approved.</p>
                    <p><strong>This usually takes 1–3 business days.</strong></p>
                </div>
            <?php elseif ($user_status === 'rejected'): ?>
                <div class="status-box status-rejected">
                    <h3>Account Rejected</h3>
                    <p>Unfortunately, your account registration has been declined.</p>
                    <p>This may be due to incomplete information, verification issues, or eligibility requirements.</p>
                    <p>Please contact our support team at <strong>support@elidzstp.co.za</strong> for clarification and next steps.</p>
                </div>
            <?php else: ?>
                <div class="status-box status-other">
                    <h3>Account Status: <?php echo htmlspecialchars(ucfirst($user_status)); ?></h3>
                    <p>Your account is not yet approved for submitting funding applications.</p>
                    <p>Please wait for admin approval or contact support for assistance.</p>
                </div>
            <?php endif; ?>

            <div class="btn-group">
                <a href="landing.php" class="btn btn-primary">Return to Dashboard</a>
                <a href="mailto:support@elidzstp.co.za" class="btn btn-secondary">Contact Support</a>
            </div>
        </div>
    </div>
</main>

<div class="chat-float" title="AI Funding Assistant">Robot Head</div>

<footer>
    © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
</footer>

</body>
</html>