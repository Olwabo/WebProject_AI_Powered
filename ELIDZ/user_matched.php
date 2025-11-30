<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Avatar initials
$full_name = $_SESSION['full_name'] ?? 'User';
$words = explode(' ', trim($full_name));
$initials = '';
foreach ($words as $w) if (strlen($w)) $initials .= strtoupper($w[0]);
$initials = $initials ?: 'U';

// Fetch matched opportunities - ORDER BY match_score DESC
$sql = "
    SELECT 
        m.*, 
        f.name AS funder_name
    FROM opportunity_matches m
    LEFT JOIN funders f ON f.id = m.funder_id
    LEFT JOIN applications a ON a.id = m.application_id
    WHERE a.user_id = ?
    ORDER BY m.match_score DESC, m.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Funding Matches | ELIDZ-STP SMME</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
    :root{--primary:#0a2f66;--accent:#ffd700;--light:#f7f9fc;--border:#e6f0ff;}
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Segoe UI',sans-serif;background:var(--light);color:var(--primary);min-height:100vh;display:flex;flex-direction:column;}
    
    /* Navbar */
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

    .main{flex:1;padding:60px 20px;max-width:1200px;margin:0 auto;width:100%;}
    .page-title{font-size:2.8rem;text-align:center;margin-bottom:12px;color:var(--primary);}
    .page-subtitle{text-align:center;color:#0a2f66cc;margin-bottom:50px;font-size:1.2rem;}

    .matches-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(380px,1fr));gap:30px;}
    .match-card{background:white;border-radius:20px;overflow:hidden;box-shadow:0 12px 40px rgba(10,47,102,0.12);border:1px solid var(--border);transition:transform .4s;}
    .match-card:hover{transform:translateY(-10px);}
    .card-header{background:linear-gradient(135deg,var(--primary),#083d8a);color:white;padding:32px;text-align:center;}
    .card-header .funder{font-size:1.8rem;font-weight:600;margin:0;}
    .card-body{padding:28px;}
    .match-info{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;}
    .match-info div strong{color:var(--primary);}
    .score-bar{height:14px;background:#e0e6ef;border-radius:7px;overflow:hidden;margin:16px 0;}
    .score-fill{height:100%;background:var(--accent);transition:width 1.2s ease;}
    .score-text{font-size:1.8rem;font-weight:bold;color:var(--primary);text-align:center;margin:10px 0;}
    .status-badge{padding:10px 20px;border-radius:50px;font-weight:600;display:inline-block;margin:10px 0;}
    .status-matched{background:#e3f2fd;color:#1565c0;}
    .status-submitted{background:#fff4e0;color:#e67e22;}
    .status-approved{background:#d4edda;color:#155724;}
    .status-rejected{background:#f8d7da;color:#721c24;}
    .action-btn{display:block;margin:20px auto 0;padding:14px 32px;border-radius:14px;font-weight:600;text-decoration:none;text-align:center;transition:.3s;}
    .btn-submit{background:var(--primary);color:white;}
    .btn-submit:hover{background:#083d8a;transform:translateY(-3px);}
    .btn-disabled{background:#6c757d;color:white;cursor:not-allowed;}
    .no-matches{text-align:center;padding:100px 20px;color:#0a2f66aa;font-size:1.4rem;}
    .no-matches p{margin:20px 0;}
    .no-matches a{display:inline-block;margin-top:20px;padding:16px 36px;background:var(--primary);color:white;border-radius:14px;text-decoration:none;font-weight:600;}

    .chat-float{position:fixed;bottom:30px;right:30px;width:68px;height:68px;background:var(--primary);color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:32px;box-shadow:0 10px 30px rgba(10,47,102,0.35);cursor:pointer;border:4px solid var(--accent);transition:all .3s;z-index:100;}
    .chat-float:hover{transform:scale(1.15);}
    footer{text-align:center;padding:40px;background:white;color:var(--primary);border-top:1px solid #e2e8f0;font-size:0.95rem;}

    @media(max-width:768px){
        .navbar{padding:14px 20px;}.user-name{display:none;}
        .matches-grid{grid-template-columns:1fr;}
        .match-info{grid-template-columns:1fr;}
        .card-header .funder{font-size:1.5rem;}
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
        <form action="home.php" method="post">
            <button type="submit" class="logout-btn">Logout</button>
        </form>
    </div>
</header>

<main class="main">
    <h1 class="page-title">My Funding Matches</h1>
    <p class="page-subtitle">AI-powered opportunities matched specifically to your business profile</p>

    <?php if ($result->num_rows === 0): ?>
        <div class="no-matches">
            <p>No funding matches found yet.</p>
            <p>Complete your application to unlock personalized opportunities.</p>
            <a href="step1.php">Complete Application Now</a>
        </div>
    <?php else: ?>
        <div class="matches-grid">
            <?php 
            $matches = [];
            while($row = $result->fetch_assoc()) {
                $matches[] = $row;
            }
            
            // Sort by match_score descending (already done in SQL, but double-check in PHP)
            usort($matches, function($a, $b) {
                return $b['match_score'] - $a['match_score'];
            });
            
            foreach($matches as $row): 
                $status = strtolower($row['status']);
                $score = (int)$row['match_score'];
                $funder_name = $row['funder_name'];
                
                // Determine which form to use based on funder name
                $apply_url = "submit_to_funder.php?id=" . $row['id'];
                if (strpos($funder_name, 'Eastern Cape Development Corporation') !== false || 
                    strpos($funder_name, 'ECDC') !== false) {
                    $apply_url = "ecdc_form.php?match_id=" . $row['id'];
                }
            ?>
            <div class="match-card">
                <div class="card-header">
                    <div class="funder"><?php echo htmlspecialchars($funder_name); ?></div>
                </div>
                <div class="card-body">
                    <div class="match-info">
                        <div><strong>Match Score:</strong> <?php echo $score; ?>%</div>
                        <div><strong>Status:</strong> 
                            <span class="status-badge status-<?php echo $status; ?>">
                                <?php echo ucfirst($status); ?>
                            </span>
                        </div>
                    </div>

                    <div class="score-text"><?php echo $score; ?>% Match</div>
                    <div class="score-bar">
                        <div class="score-fill" style="width:<?php echo $score; ?>%"></div>
                    </div>

                    <?php if ($status === "matched"): ?>
                        <a href="<?php echo $apply_url; ?>" class="action-btn btn-submit">
                            Apply Now
                        </a>
                    <?php elseif ($status === "submitted"): ?>
                        <div class="action-btn btn-disabled">Submitted - Under Review</div>
                    <?php elseif ($status === "approved"): ?>
                        <div class="action-btn" style="background:#28a745;color:white;">Approved!</div>
                    <?php elseif ($status === "rejected"): ?>
                        <div class="action-btn" style="background:#dc3545;color:white;">Not Selected</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<div class="chat-float" title="AI Funding Assistant">Robot Head</div>

<footer>
    © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
</footer>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>