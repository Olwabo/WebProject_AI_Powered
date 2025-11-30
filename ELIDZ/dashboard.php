<?php
session_start();
require_once 'config.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$loggedUserId = $_SESSION['user_id'];
$app_id = isset($_GET['app_id']) ? intval($_GET['app_id']) : 0;

// Avatar initials
$full_name = $_SESSION['full_name'] ?? 'User';
$words = explode(' ', trim($full_name));
$initials = '';
foreach ($words as $w) if (strlen($w)) $initials .= strtoupper($w[0]);
$initials = $initials ?: 'U';

// --------------------------------------------
// VIEW ONE APPLICATION (ONLY IF THEIRS)
// --------------------------------------------
if ($app_id > 0) {

    $stmt = $conn->prepare("
        SELECT a.*, s1.first_name, s1.last_name, s1.full_name, s1.business_name,
               s1.reg_number, s1.business_type, s1.province
        FROM applications a
        LEFT JOIN applications_step1 s1 ON s1.application_id = a.id
        WHERE a.id = ? AND a.user_id = ?
    ");
    $stmt->bind_param('ii', $app_id, $loggedUserId);
    $stmt->execute();
    $res = $stmt->get_result();
    $app = $res->fetch_assoc();
    $stmt->close();

    if (!$app) {
        die("<h2 style='text-align:center;color:#dc3545;margin:100px;'>Access Denied: This application does not belong to you.</h2>");
    }

    $stmt = $conn->prepare("SELECT * FROM applications_step2 WHERE application_id = ?");
    $stmt->bind_param('i', $app_id);
    $stmt->execute();
    $step2 = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare("SELECT * FROM application_documents WHERE application_id = ?");
    $stmt->bind_param('i', $app_id);
    $stmt->execute();
    $docs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application #<?php echo $app_id; ?> | ELIDZ-STP SMME</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root{--primary:#0a2f66;--accent:#ffd700;--light:#f7f9fc;--border:#e6f0ff;}
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:var(--light);color:var(--primary);min-height:100vh;display:flex;flex-direction:column;}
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
        .main{flex:1;padding:60px 20px;max-width:1000px;margin:0 auto;width:100%;}
        .page-title{font-size:2.6rem;text-align:center;margin-bottom:12px;color:var(--primary);}
        .page-subtitle{text-align:center;color:#0a2f66cc;margin-bottom:40px;font-size:1.15rem;}
        .app-container{background:white;border-radius:20px;padding:40px;box-shadow:0 12px 45px rgba(10,47,102,0.12);border:1px solid var(--border);}
        h2{font-size:1.8rem;margin:40px 0 20px;color:var(--primary);border-bottom:2px solid var(--accent);padding-bottom:10px;}
        .info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;margin:20px 0;}
        .info-item strong{color:var(--primary);}
        .doc-list{list-style:none;}
        .doc-list li{padding:14px 0;border-bottom:1px solid #eee;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;}
        .doc-list a{color:var(--primary);font-weight:600;text-decoration:underline;}
        .doc-list a:hover{color:var(--accent);}
        .status-badge{padding:8px 16px;border-radius:50px;font-size:0.9rem;font-weight:600;}
        .status-pending{background:#fff4e0;color:#e67e22;}
        .status-approved{background:#d4edda;color:#155724;}
        .status-rejected{background:#f8d7da;color:#721c24;}
        .back-btn{display:inline-block;margin-top:30px;padding:14px 32px;background:var(--primary);color:white;border-radius:12px;text-decoration:none;font-weight:600;transition:.3s;}
        .back-btn:hover{background:#083d8a;transform:translateY(-2px);}
        .chat-float{position:fixed;bottom:30px;right:30px;width:68px;height:68px;background:var(--primary);color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:32px;box-shadow:0 10px 30px rgba(10,47,102,0.35);cursor:pointer;border:4px solid var(--accent);transition:all .3s;z-index:100;}
        .chat-float:hover{transform:scale(1.15);}
        footer{text-align:center;padding:40px;background:white;color:var(--primary);border-top:1px solid #e2e8f0;font-size:0.95rem;}
        @media(max-width:768px){.navbar{padding:14px 20px;}.user-name{display:none;}.info-grid{grid-template-columns:1fr;}}
    </style>
    </head>
    <body>

    <header class="navbar">
        <div class="logo"><img src="images/aidzLogo.jpg" alt="ELIDZ-STP"></div>
        <div class="user-area">
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($full_name); ?></span>
                <div class="avatar"><?php echo $initials; ?></div>
            </div>
            <form action="logout.php" method="post"><button type="submit" class="logout-btn">Logout</button></form>
        </div>
    </header>

    <main class="main">
        <h1 class="page-title">Application #<?php echo $app_id; ?></h1>
        <p class="page-subtitle">Complete details of your funding application</p>

        <div class="app-container">
            <h2>Applicant & Business Information</h2>
            <div class="info-grid">
                <div><strong>Full Name:</strong> <?php echo htmlspecialchars($app['full_name']); ?></div>
                <div><strong>Business Name:</strong> <?php echo htmlspecialchars($app['business_name']); ?></div>
                <div><strong>Registration No:</strong> <?php echo htmlspecialchars($app['reg_number']); ?></div>
                <div><strong>Business Type:</strong> <?php echo htmlspecialchars($app['business_type']); ?></div>
                <div><strong>Province:</strong> <?php echo htmlspecialchars($app['province']); ?></div>
                <div><strong>Status:</strong> <span class="status-badge status-<?php echo strtolower($app['status']); ?>">
                    <?php echo htmlspecialchars(ucfirst($app['status'])); ?>
                </span></div>
            </div>

            <h2>Funding Request Details</h2>
            <?php if ($step2): ?>
            <div class="info-grid">
                <div><strong>Amount Requested:</strong> R<?php echo number_format($step2['funding_amount'], 2); ?></div>
                <div><strong>Purpose:</strong> <?php echo htmlspecialchars($step2['funding_purpose']); ?></div>
                <div><strong>Operating Period:</strong> <?php echo htmlspecialchars($step2['business_period']); ?></div>
                <div><strong>Annual Revenue:</strong> R<?php echo number_format($step2['annual_revenue'], 2); ?></div>
            </div>
            <?php else: ?>
            <p><em>Funding information not yet completed.</em></p>
            <?php endif; ?>

            <h2>Uploaded Documents</h2>
            <?php if ($docs): ?>
            <ul class="doc-list">
                <?php foreach ($docs as $d): ?>
                <li>
                    <div>
                        <strong><?php echo htmlspecialchars($d['document_type']); ?>:</strong><br>
                        <?php echo htmlspecialchars($d['file_name']); ?> (<?php echo round($d['file_size']/1024, 2); ?> KB)
                        <em>— <?php echo htmlspecialchars($d['upload_status']); ?></em>
                    </div>
                    <a href="<?php echo htmlspecialchars($d['file_path']); ?>" target="_blank">Download</a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php else: ?>
            <p>No documents uploaded yet.</p>
            <?php endif; ?>

            <a href="dashboard.php" class="back-btn">Back to My Applications</a>
        </div>
    </main>

    <div class="chat-float" title="AI Funding Assistant">Robot Head</div>
    <footer>© 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.</footer>
    </body>
    </html>
    <?php
    exit;
}

// --------------------------------------------------
// LIST ALL USER'S APPLICATIONS
// --------------------------------------------------
$stmt = $conn->prepare("
    SELECT a.id, a.status, a.created_at, s1.full_name, s1.business_name
    FROM applications a
    LEFT JOIN applications_step1 s1 ON s1.application_id = a.id
    WHERE a.user_id = ?
    ORDER BY a.created_at DESC
");
$stmt->bind_param('i', $loggedUserId);
$stmt->execute();
$res = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Applications | ELIDZ-STP SMME</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
    :root{--primary:#0a2f66;--accent:#ffd700;--light:#f7f9fc;--border:#e6f0ff;}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Segoe UI',sans-serif;background:var(--light);color:var(--primary);min-height:100vh;display:flex;flex-direction:column;}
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
    .main{flex:1;padding:60px 20px;max-width:1100px;margin:0 auto;width:100%;}
    .page-title{font-size:2.6rem;text-align:center;margin-bottom:12px;color:var(--primary);}
    .page-subtitle{text-align:center;color:#0a2f66cc;margin-bottom:40px;font-size:1.15rem;}
    .new-app-btn{display:inline-block;background:var(--primary);color:white;padding:16px 36px;border-radius:14px;text-decoration:none;font-weight:600;font-size:1.1rem;transition:.3s;box-shadow:0 8px 20px rgba(10,47,102,0.2);}
    .new-app-btn:hover{background:#083d8a;transform:translateY(-3px);}
    .apps-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:30px;margin-top:50px;}
    .app-card{background:white;border-radius:20px;overflow:hidden;box-shadow:0 12px 40px rgba(10,47,102,0.12);border:1px solid var(--border);transition:transform .4s;}
    .app-card:hover{transform:translateY(-10px);}
    .card-header{background:var(--primary);color:white;padding:24px;text-align:center;}
    .card-header h3{font-size:1.5rem;margin-bottom:6px;}
    .card-body{padding:28px;}
    .card-body p{margin:14px 0;font-size:1rem;}
    .status-badge{padding:8px 18px;border-radius:50px;font-size:0.9rem;font-weight:600;display:inline-block;margin-top:12px;}
    .status-pending{background:#fff4e0;color:#e67e22;}
    .status-approved{background:#d4edda;color:#155724;}
    .status-rejected{background:#f8d7da;color:#721c24;}
    .view-btn{display:block;margin-top:24px;padding:14px;background:var(--primary);color:white;text-align:center;border-radius:12px;text-decoration:none;font-weight:600;transition:.3s;}
    .view-btn:hover{background:#083d8a;}
    .no-apps{text-align:center;padding:100px 20px;color:#0a2f66aa;font-size:1.4rem;}
    .no-apps a{margin-top:20px;}
    .chat-float{position:fixed;bottom:30px;right:30px;width:68px;height:68px;background:var(--primary);color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:32px;box-shadow:0 10px 30px rgba(10,47,102,0.35);cursor:pointer;border:4px solid var(--accent);transition:all .3s;z-index:100;}
    .chat-float:hover{transform:scale(1.15);}
    footer{text-align:center;padding:40px;background:white;color:var(--primary);border-top:1px solid #e2e8f0;font-size:0.95rem;}
    @media(max-width:768px){.navbar{padding:14px 20px;}.user-name{display:none;}.apps-grid{grid-template-columns:1fr;}}
</style>
</head>
<body>

<header class="navbar">
    <div class="logo"><img src="images/aidzLogo.jpg" alt="ELIDZ-STP"></div>
    <div class="user-area">
        <div class="user-info">
            <span class="user-name"><?php echo htmlspecialchars($full_name); ?></span>
            <div class="avatar"><?php echo $initials; ?></div>
        </div>
        <form action="home.php" method="post"><button type="submit" class="logout-btn">Logout</button></form>
    </div>
</header>

<main class="main">
    <h1 class="page-title">My Applications</h1>
    <p class="page-subtitle">View and manage all your SMME funding applications</p>

    <div style="text-align:center;margin-bottom:40px;">
        <a href="step1.php" class="new-app-btn">Start New Application</a>
    </div>

    <?php if (empty($rows)): ?>
        <div class="no-apps">
            <p>You haven't submitted any applications yet.</p>
            <a href="step1.php" class="new-app-btn">Start Your First Application Now</a>
        </div>
    <?php else: ?>
        <div class="apps-grid">
            <?php foreach ($rows as $r): ?>
            <div class="app-card">
                <div class="card-header">
                    <h3>Application</h3>
                </div>
                <div class="card-body">
                    <p><strong>Applicant:</strong> <?php echo htmlspecialchars($r['full_name'] ?: 'Not completed'); ?></p>
                    <p><strong>Business:</strong> <?php echo htmlspecialchars($r['business_name'] ?: 'Not completed'); ?></p>
                    <p><strong>Submitted:</strong> <?php echo date('d M Y', strtotime($r['created_at'])); ?></p>
                    <span class="status-badge status-<?php echo strtolower($r['status']); ?>">
                        <?php echo htmlspecialchars(ucfirst($r['status'])); ?>
                    </span>
                    <a href="dashboard.php?app_id=<?php echo $r['id']; ?>" class="view-btn">View Full Details</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<div class="chat-float" title="AI Funding Assistant">Robot Head</div>
<footer>© 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.</footer>
</body>
</html>