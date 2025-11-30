<?php
session_start();
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit; 
}

$fullname = $_SESSION['full_name'] ?? 'User';
$words = explode(' ', trim($fullname));
$initials = '';
foreach ($words as $w) if (strlen($w)) $initials .= strtoupper($w[0]);
$initials = $initials ?: 'U';

// Database connection for chatbot
$pdo = null;
$db_connected = false;
try {
    $pdo = new PDO("mysql:host=localhost;dbname=SMME", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db_connected = true;
} catch(PDOException $e) {
    error_log("Chatbot database connection failed: " . $e->getMessage());
    $db_connected = false;
}

// Process chatbot form submission (QUICK FIX VERSION)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['chat_message'])) {
    $chat_message = trim($_POST['chat_message']);
    $user_id = $_SESSION['user_id'];
    
    if (!empty($chat_message) && strlen($chat_message) >= 3) {
        // Generate response based on common questions
        $response = generateChatResponse($chat_message);
        $timestamp = date('Y-m-d H:i:s');
        
        // Try to save to database if connected
        $saved_to_db = false;
        if ($db_connected && $pdo) {
            try {
                $stmt = $pdo->prepare("INSERT INTO chat_messages (user_id, message, response, created_at) VALUES (?, ?, ?, ?)");
                $result = $stmt->execute([$user_id, $chat_message, $response, $timestamp]);
                if ($result) {
                    $saved_to_db = true;
                }
            } catch(PDOException $e) {
                error_log("Chat save error: " . $e->getMessage());
            }
        }
        
        // Store in session
        $_SESSION['chat_messages'][] = [
            'message' => $chat_message,
            'response' => $response,
            'timestamp' => $timestamp,
            'saved_to_db' => $saved_to_db
        ];
        
        // Keep only last 20 messages
        if (isset($_SESSION['chat_messages']) && count($_SESSION['chat_messages']) > 20) {
            $_SESSION['chat_messages'] = array_slice($_SESSION['chat_messages'], -20);
        }
        
        // NO REDIRECT - STAY ON SAME PAGE
        // The page will refresh but stay on dashboard.php
    }
}

// Function to generate intelligent responses
function generateChatResponse($message) {
    $message = strtolower($message);
    
    if (strpos($message, 'startup') !== false || strpos($message, 'new business') !== false) {
        return "For startups, I recommend checking NYDA grants (R1,000-R200,000), SEFA startup loans, and ECDC business development funding. Most require business registration and a basic business plan. Would you like me to help you check your eligibility?";
    }
    elseif (strpos($message, 'time') !== false || strpos($message, 'how long') !== false || strpos($message, 'process') !== false) {
        return "Application processing times vary: NYDA (2-4 weeks), SEFA (4-6 weeks), NEF (6-8 weeks), IDC (8-12 weeks). Complete documentation speeds up the process significantly.";
    }
    elseif (strpos($message, 'document') !== false || strpos($message, 'need') !== false || strpos($message, 'require') !== false) {
        return "Typically required: ID copy, business registration (CIPC), 3-6 months bank statements, business plan, financial projections, tax clearance certificate, and proof of address.";
    }
    elseif (strpos($message, 'collateral') !== false || strpos($message, 'security') !== false) {
        return "It depends on the funder: NYDA grants require no collateral, SEFA may require partial collateral for larger amounts, while IDC and traditional banks usually require full collateral.";
    }
    elseif (strpos($message, 'grant') !== false || strpos($message, 'loan') !== false) {
        return "Grants (like NYDA) don't need repayment but have strict usage rules. Loans (SEFA, IDC) require repayment with interest but offer more flexibility. Some programs offer hybrid options.";
    }
    elseif (strpos($message, 'register') !== false || strpos($message, 'cipc') !== false) {
        return "Most funders require formal CIPC registration. However, some youth and women programs may accept proof of business activity while you complete registration. I recommend registering with CIPC first.";
    }
    elseif (strpos($message, 'interest') !== false || strpos($message, 'rate') !== false) {
        return "Interest rates vary: Government funds (5-9%), Development funds (7-12%), Commercial banks (prime + 2-6%). Grants have 0% interest but strict compliance requirements.";
    }
    elseif (strpos($message, 'eligibility') !== false || strpos($message, 'score') !== false || strpos($message, 'improve') !== false) {
        return "To improve eligibility: Register your business, maintain good financial records, ensure tax compliance, develop a solid business plan, and consider youth/women/black ownership which increases eligibility for specific funds.";
    }
    elseif (strpos($message, 'reject') !== false || strpos($message, 'denied') !== false) {
        return "If rejected, you'll receive feedback. Common reasons: incomplete documentation, poor credit history, weak business plan. You can reapply after 3-6 months with improvements.";
    }
    elseif (strpos($message, 'multiple') !== false || strpos($message, 'several') !== false) {
        return "You can apply for multiple funding sources, but must disclose all applications. Funders coordinate to avoid duplication. You cannot use the same collateral for multiple loans.";
    }
    elseif (strpos($message, 'thank') !== false || strpos($message, 'thanks') !== false) {
        return "You're welcome! Is there anything else I can help you with regarding funding opportunities?";
    }
    elseif (strpos($message, 'hello') !== false || strpos($message, 'hi ') !== false || strpos($message, 'hey') !== false) {
        return "Hello! I'm your AI Funding Assistant. How can I help you with funding questions today?";
    }
    else {
        return "Thank you for your question! I've noted your interest in: '" . htmlspecialchars(substr($message, 0, 50)) . "...'. Our team will review this and may contact you for more specific assistance. In the meantime, you might find helpful information in our Knowledge Hub or by using our Eligibility Checker.";
    }
}

// Get chat history
$chat_history = [];
if ($db_connected && $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT message, response, created_at FROM chat_messages WHERE user_id = ? ORDER BY created_at ASC LIMIT 20");
        $stmt->execute([$_SESSION['user_id']]);
        $chat_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Chat history error: " . $e->getMessage());
    }
}

// If no database history, use session data
if (empty($chat_history) && isset($_SESSION['chat_messages'])) {
    $chat_history = $_SESSION['chat_messages'];
}

// FAQ Data
$faqData = [
    [
        'question' => 'What funding options are available for startups?',
        'answer' => 'Startups can access various funding including NYDA grants (R1,000-R200,000), SEFA startup loans (R5,000+), and ECDC business development funding. Most require business registration and a basic business plan.'
    ],
    [
        'question' => 'How long does the application process take?',
        'answer' => 'Application processing times vary: NYDA (2-4 weeks), SEFA (4-6 weeks), NEF (6-8 weeks), IDC (8-12 weeks). Complete documentation speeds up the process significantly.'
    ],
    [
        'question' => 'What documents do I need to apply?',
        'answer' => 'Typically required: ID copy, business registration documents (CIPC), 3-6 months bank statements, business plan, financial projections, tax clearance certificate, and proof of address.'
    ]
];

// Funders Data
$funders = [
    [
        'name' => 'SEFA (Small Enterprise Finance Agency)',
        'min_amount' => 5000,
        'max_amount' => 5000000,
        'business_period' => '6 months+',
        'revenue' => 0,
        'business_type' => 'Any',
        'province' => 'All',
        'sector' => 'All',
        'description' => 'Government funding for SMMEs including loans, working capital, equipment finance and expansion.'
    ],
    [
        'name' => 'NYDA (National Youth Development Agency)',
        'min_amount' => 1000,
        'max_amount' => 200000,
        'business_period' => '0 months+',
        'revenue' => 0,
        'business_type' => 'Youth-Owned',
        'province' => 'All',
        'sector' => 'All',
        'description' => 'Grants and business support for entrepreneurs aged 18–35.'
    ],
    [
        'name' => 'IDC (Industrial Development Corporation)',
        'min_amount' => 100000,
        'max_amount' => 50000000,
        'business_period' => '1 year+',
        'revenue' => 500000,
        'business_type' => 'Registered Business',
        'province' => 'All',
        'sector' => 'Manufacturing, Industrial, Agro-processing',
        'description' => 'Funding for industrial and manufacturing businesses looking to scale.'
    ],
    [
        'name' => 'NEF (National Empowerment Fund)',
        'min_amount' => 50000,
        'max_amount' => 7500000,
        'business_period' => '1 year+',
        'revenue' => 250000,
        'business_type' => 'Black-Owned',
        'province' => 'All',
        'sector' => 'All',
        'description' => 'Supports black-owned businesses through financial and non-financial assistance.'
    ],
    [
        'name' => 'DTIC – Black Industrialist Scheme',
        'min_amount' => 1000000,
        'max_amount' => 50000000,
        'business_period' => '2 years+',
        'revenue' => 2000000,
        'business_type' => 'Registered Business',
        'province' => 'All',
        'sector' => 'Industrial, Manufacturing',
        'description' => 'Capital support and incentives for black industrialists.'
    ],
    [
        'name' => 'Standard Bank Business Loan',
        'min_amount' => 50000,
        'max_amount' => 5000000,
        'business_period' => '1 year+',
        'revenue' => 300000,
        'business_type' => 'Registered Business',
        'province' => 'All',
        'sector' => 'All',
        'description' => 'Flexible business financing for established SMMEs.'
    ],
    [
        'name' => 'FNB – SME Business Loan',
        'min_amount' => 10000,
        'max_amount' => 3000000,
        'business_period' => '6 months+',
        'revenue' => 150000,
        'business_type' => 'Registered Business',
        'province' => 'All',
        'sector' => 'All',
        'description' => 'Working capital loans, equipment finance, and growth finance for small businesses.'
    ],
    [
        'name' => 'ABSA Supplier Development Fund',
        'min_amount' => 25000,
        'max_amount' => 5000000,
        'business_period' => '1 year+',
        'revenue' => 500000,
        'business_type' => 'Registered Business',
        'province' => 'All',
        'sector' => 'Manufacturing, Supply Chain',
        'description' => 'Funding and development for SMMEs in supply chains and procurement.'
    ],
    [
        'name' => 'Old Mutual Masisizane Fund',
        'min_amount' => 50000,
        'max_amount' => 2000000,
        'business_period' => '1 year+',
        'revenue' => 200000,
        'business_type' => 'Registered Business',
        'province' => 'All',
        'sector' => 'Agriculture, Manufacturing, Franchising',
        'description' => 'Loans and grants aimed at job creation and enterprise development.'
    ],
    [
        'name' => 'Small Enterprise Manufacturing Support Fund',
        'min_amount' => 20000,
        'max_amount' => 1500000,
        'business_period' => '6 months+',
        'revenue' => 100000,
        'business_type' => 'Registered Business',
        'province' => 'All',
        'sector' => 'Manufacturing',
        'description' => 'Assists manufacturing startups and expansions through affordable finance.'
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Dashboard | ELIDZ-STP SMME Funding Assistant</title>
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

    /* Professional Navbar */
    .navbar {
        position: sticky; top: 0; background: white; border-bottom: 1px solid #e2e8f0;
        padding: 18px 50px; display: flex; justify-content: space-between; align-items: center;
        box-shadow: 0 4px 20px rgba(10,47,102,0.06); z-index: 1000;
    }
    .navbar .logo img { height: 62px; transition: transform .3s; }
    .navbar .logo img:hover { transform: scale(1.05); }

    .user-area {
        display: flex; align-items: center; gap: 24px;
    }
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

    /* Dropdown */
    .dropdown {
        position: absolute; top: 78px; right: 50px; background: white;
        min-width: 220px; border-radius: 14px; overflow: hidden;
        box-shadow: 0 14px 40px rgba(10,47,102,0.16); border: 1px solid #e6f0ff;
        opacity: 0; visibility: hidden; transform: translateY(-12px);
        transition: all 0.35s ease; z-index: 1000;
    }
    .dropdown a, .dropdown button {
        display: block; width: 100%; padding: 16px 22px;
        text-align: left; background: none; border: none;
        color: #0a2f66; font-weight: 500; font-size: 1rem;
        text-decoration: none; cursor: pointer; transition: background 0.25s;
    }
    .dropdown a:hover, .dropdown button:hover { background: #e6f3ff; }
    .dropdown hr { margin: 6px 0; border: none; border-top: 1px solid #eee; }

    .user-info:hover ~ .dropdown,
    .dropdown:hover { opacity: 1; visibility: visible; transform: translateY(0); }

    /* Logout Button – Clean & Professional (far right) */
    .logout-btn {
        background: none; border: none; cursor: pointer;
        padding: 12px 22px; border-radius: 12px;
        font-weight: 600; color: #0a2f66; font-size: 1rem;
        transition: all 0.3s;
        display: flex; align-items: center; gap: 8px;
    }
    .logout-btn:hover {
        background: #f0f7ff;
    }
    .logout-btn i { font-size: 1.1rem; }

    /* Main Content & Cards */
    .main { flex: 1; padding: 90px 20px 70px; max-width: 1400px; margin: 0 auto; width: 100%; }
    .welcome h1 { font-size: 2.8rem; text-align: center; margin-bottom: 12px; color: #0a2f66; }
    .welcome p { text-align: center; color: #0a2f66cc; font-size: 1.25rem; margin-bottom: 70px; }
    
    /* Eligibility Checker Section */
    .eligibility-section {
        background: linear-gradient(135deg, #0a2f66, #083d8a);
        border-radius: 20px;
        padding: 50px;
        margin-bottom: 50px;
        color: white;
        text-align: center;
        box-shadow: 0 15px 40px rgba(10,47,102,0.2);
        position: relative;
        overflow: hidden;
    }
    
    .eligibility-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" fill="%23ffffff" opacity="0.05"><circle cx="20" cy="20" r="8"/><circle cx="80" cy="80" r="12"/><circle cx="40" cy="70" r="6"/><circle cx="70" cy="30" r="10"/></svg>');
    }
    
    .eligibility-content {
        position: relative;
        z-index: 2;
    }
    
    .eligibility-icon {
        font-size: 4rem;
        margin-bottom: 20px;
        color: #ffd700;
    }
    
    .eligibility-section h2 {
        font-size: 2.5rem;
        margin-bottom: 15px;
        font-weight: 700;
    }
    
    .eligibility-section p {
        font-size: 1.2rem;
        margin-bottom: 30px;
        opacity: 0.9;
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
    }
    
    .eligibility-btn {
        display: inline-block;
        background: #ffd700;
        color: #0a2f66;
        padding: 18px 40px;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 700;
        font-size: 1.2rem;
        transition: all 0.3s;
        box-shadow: 0 8px 25px rgba(255,215,0,0.3);
    }
    
    .eligibility-btn:hover {
        background: #ffffff;
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(255,215,0,0.4);
    }
    
    /* Funders Grid */
    .funders-grid { 
        display: grid; 
        grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); 
        gap: 30px; 
        margin-bottom: 50px;
    }
    
    /* Funder Card Styles */
    .funder-card {
        background: white;
        border-radius: 16px;
        padding: 30px;
        box-shadow: 0 8px 30px rgba(10,47,102,0.08);
        border: 1px solid #e6f0ff;
        transition: all 0.4s ease;
        position: relative;
        overflow: hidden;
    }
    
    .funder-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 6px;
        background: linear-gradient(90deg, #0a2f66, #ffd700);
        border-radius: 16px 16px 0 0;
    }
    
    .funder-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 50px rgba(10,47,102,0.15);
    }
    
    .funder-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 20px;
    }
    
    .funder-name {
        font-size: 1.4rem;
        font-weight: 700;
        color: #0a2f66;
        line-height: 1.3;
        flex: 1;
    }
    
    .funder-badge {
        background: #e6f3ff;
        color: #0a2f66;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        margin-left: 15px;
        white-space: nowrap;
    }
    
    .funding-range {
        font-size: 1.1rem;
        font-weight: 600;
        color: #28a745;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .funding-range::before {
        content: '💰';
        font-size: 1.2rem;
    }
    
    .funder-description {
        color: #0a2f66cc;
        line-height: 1.6;
        margin-bottom: 20px;
        font-size: 0.95rem;
    }
    
    .funder-details {
        background: #f8fbff;
        padding: 15px;
        border-radius: 12px;
        margin-bottom: 20px;
    }
    
    .detail-item {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        font-size: 0.9rem;
    }
    
    .detail-label {
        color: #0a2f66;
        font-weight: 500;
    }
    
    .detail-value {
        color: #0a2f66cc;
        font-weight: 400;
    }
    
    .funder-actions {
        display: flex;
        gap: 12px;
    }
    
    .btn-check {
        background: #0a2f66;
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        flex: 1;
        text-decoration: none;
        text-align: center;
        font-size: 0.95rem;
    }
    
    .btn-check:hover {
        background: #083d8a;
        transform: translateY(-2px);
    }
    
    .btn-info {
        background: transparent;
        color: #0a2f66;
        border: 2px solid #0a2f66;
        padding: 12px 20px;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
        text-align: center;
        font-size: 0.95rem;
    }
    
    .btn-info:hover {
        background: #0a2f66;
        color: white;
        transform: translateY(-2px);
    }

    /* Quick Actions Section */
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 25px;
        margin-top: 50px;
    }
    
    .action-card {
        background: white;
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 8px 30px rgba(10,47,102,0.08);
        border: 1px solid #e6f0ff;
        transition: all 0.3s ease;
        text-align: center;
    }
    
    .action-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 40px rgba(10,47,102,0.12);
    }
    
    .action-icon {
        width: 70px;
        height: 70px;
        background: #e6f3ff;
        color: #0a2f66;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin: 0 auto 20px;
        transition: 0.3s;
    }
    
    .action-card:hover .action-icon {
        background: #0a2f66;
        color: #ffd700;
        transform: scale(1.1);
    }
    
    .action-card h3 {
        font-size: 1.3rem;
        margin-bottom: 12px;
        color: #0a2f66;
    }
    
    .action-card p {
        color: #0a2f66cc;
        line-height: 1.5;
        margin-bottom: 20px;
        font-size: 0.95rem;
    }
    
    .action-btn {
        display: inline-block;
        background: #0a2f66;
        color: white;
        padding: 12px 25px;
        border-radius: 10px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s;
        width: 100%;
    }
    
    .action-btn:hover {
        background: #083d8a;
        transform: translateY(-2px);
    }

    /* Chatbot Styles */
    .chat-float {
        position: fixed; bottom: 30px; right: 30px; width: 68px; height: 68px; background: #0a2f66;
        color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center;
        font-size: 32px; box-shadow: 0 10px 30px rgba(10,47,102,0.35); cursor: pointer;
        border: 4px solid #ffd700; transition: all 0.3s; z-index: 1000;
    }
    .chat-float:hover { transform: scale(1.15); }

    .chat-container {
        position: fixed; bottom: 110px; right: 30px; width: 380px; height: 600px;
        background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(10,47,102,0.3);
        display: none; flex-direction: column; z-index: 1001; border: 2px solid #0a2f66;
        overflow: hidden;
    }

    .chat-header {
        background: linear-gradient(135deg, #0a2f66, #083d8a);
        color: white; padding: 20px; text-align: center;
        border-radius: 20px 20px 0 0;
        position: relative;
    }

    .chat-header h3 {
        margin: 0; font-size: 1.3rem; font-weight: 600;
    }

    .chat-header p {
        margin: 5px 0 0 0; opacity: 0.9; font-size: 0.9rem;
    }

    .chat-messages {
        flex: 1; padding: 20px; overflow-y: auto; background: #f8fbff;
        display: flex; flex-direction: column;
    }

    .message {
        margin-bottom: 15px; padding: 12px 16px; border-radius: 18px;
        max-width: 85%; line-height: 1.4; word-wrap: break-word;
    }

    .bot-message {
        background: #e6f3ff; color: #0a2f66; border-bottom-left-radius: 5px;
        align-self: flex-start;
    }

    .user-message {
        background: #0a2f66; color: white; border-bottom-right-radius: 5px;
        align-self: flex-end; margin-left: auto;
    }

    .message-time {
        font-size: 0.7rem; opacity: 0.7; margin-top: 5px; text-align: right;
    }

    .faq-questions {
        padding: 15px; background: white; border-top: 1px solid #e6f0ff;
        max-height: 120px; overflow-y: auto;
    }

    .faq-item {
        background: #f0f7ff; border: 1px solid #d1e3ff; border-radius: 10px;
        padding: 10px 12px; margin-bottom: 6px; cursor: pointer;
        transition: all 0.3s; font-size: 0.85rem; color: #0a2f66;
    }

    .faq-item:hover {
        background: #0a2f66; color: white; transform: translateX(3px);
    }

    .chat-input {
        display: flex; padding: 15px; background: white; border-top: 1px solid #e6f0ff;
    }

    .chat-input input {
        flex: 1; padding: 12px 15px; border: 2px solid #e6f0ff; border-radius: 25px;
        outline: none; font-size: 0.95rem;
    }

    .chat-input input:focus {
        border-color: #0a2f66;
    }

    .chat-input button {
        background: #0a2f66; color: white; border: none; border-radius: 50%;
        width: 45px; height: 45px; margin-left: 10px; cursor: pointer;
        transition: all 0.3s;
    }

    .chat-input button:hover {
        background: #083d8a; transform: scale(1.05);
    }

    .close-chat {
        position: absolute; top: 15px; right: 15px; background: none;
        border: none; color: white; font-size: 1.5rem; cursor: pointer;
        width: 30px; height: 30px; border-radius: 50%; display: flex;
        align-items: center; justify-content: center;
    }

    .close-chat:hover {
        background: rgba(255,255,255,0.2);
    }

    .chat-notification {
        position: absolute; top: -5px; right: -5px; background: #ff4444;
        color: white; border-radius: 50%; width: 20px; height: 20px;
        font-size: 0.8rem; display: flex; align-items: center;
        justify-content: center; font-weight: bold;
    }

    .footer { text-align: center; padding: 40px 20px; background: white; color: #0a2f66; font-size: 0.95rem; border-top: 1px solid #e2e8f0; }

    @media (max-width: 768px) {
        .navbar { padding: 14px 20px; }
        .user-name { display: none; }
        .logout-btn { padding: 10px 16px; }
        .dropdown { right: 20px; }
        .main { padding: 60px 15px 50px; }
        .welcome h1 { font-size: 2.3rem; }
        .eligibility-section { padding: 30px 20px; }
        .eligibility-section h2 { font-size: 2rem; }
        .funders-grid { grid-template-columns: 1fr; }
        .funder-card { padding: 20px; }
        .funder-header { flex-direction: column; gap: 10px; }
        .funder-badge { margin-left: 0; align-self: flex-start; }
        .quick-actions { grid-template-columns: 1fr; }
        .chat-container {
            width: 95%; right: 2.5%; bottom: 100px; height: 500px;
        }
    }
</style>
</head>
<body>

<!-- Professional Navbar -->
<header class="navbar">
    <div class="logo">
        <img src="images/aidzLogo.jpg" alt="ELIDZ-STP Logo">
    </div>

    <div class="user-area">
        <!-- User Info + Dropdown -->
        <div class="user-info">
            <span class="user-name"><?php echo htmlspecialchars($fullname); ?></span>
            <div class="avatar"><?php echo $initials; ?></div>
        </div>

        <div class="dropdown">
            <a href="profile.php">My Profile</a>
            <a href="knowledge_hub.php">Knowledge Hub</a>
            <a href="settings.php">Account Settings</a>
            <hr>
            <form action="home.php" method="post" style="margin:0;">
                <button type="submit">Logout</button>
            </form>
        </div>

        <!-- Clean Logout Button -->
        
    </div>
</header>

<main class="main">
    <div class="welcome">
        <h1>Welcome back, <strong><?php echo htmlspecialchars($fullname); ?>!</strong></h1>
        <p>Explore available funding opportunities for your business</p>
    </div>

    <!-- Eligibility Checker Section - Placed ABOVE funders -->
    <div class="eligibility-section">
        <div class="eligibility-content">
            <div class="eligibility-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>Check Your Eligibility</h2>
            <p>Find out which funding programs you qualify for with our instant AI-powered eligibility checker. Get personalized matches based on your business profile.</p>
            <a href="eligibility_checks.php" class="eligibility-btn">Check Eligibility Now</a>
        </div>
    </div>

    <!-- Funders Section -->
    <h2 style="text-align: center; margin-bottom: 40px; color: #0a2f66; font-size: 2.2rem;">Available Funders</h2>
    
    <div class="funders-grid">
        <?php foreach($funders as $funder): ?>
            <div class="funder-card">
                <div class="funder-header">
                    <h3 class="funder-name"><?php echo htmlspecialchars($funder['name']); ?></h3>
                    <span class="funder-badge"><?php echo htmlspecialchars($funder['business_type']); ?></span>
                </div>
                
                <div class="funding-range">
                    R<?php echo number_format($funder['min_amount']); ?> - R<?php echo number_format($funder['max_amount']); ?>
                </div>
                
                <p class="funder-description"><?php echo htmlspecialchars($funder['description']); ?></p>
                
                <div class="funder-details">
                    <div class="detail-item">
                        <span class="detail-label">Business Period:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($funder['business_period']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Minimum Revenue:</span>
                        <span class="detail-value">R<?php echo number_format($funder['revenue']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Sector Focus:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($funder['sector']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Province:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($funder['province']); ?></span>
                    </div>
                </div>
            
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Quick Actions Section -->
    <div class="quick-actions">
        <div class="action-card">
            <div class="action-icon">
                <i class="fas fa-file-alt"></i>
            </div>
            <h3>Start New Application</h3>
            <p>Begin your funding application with AI-guided assistance and smart matching</p>
            <a href="step1.php" class="action-btn">Start Application</a>
        </div>
        
        <div class="action-card">
            <div class="action-icon">
                <i class="fas fa-book-open"></i>
            </div>
            <h3>Knowledge Hub</h3>
            <p>Access guides, templates, policies, and success stories updated weekly</p>
            <a href="knowledge_hub.php" class="action-btn">Browse Resources</a>
        </div>
    </div>
</main>

<!-- Chatbot -->
<div class="chat-float" onclick="toggleChat()" title="AI Funding Assistant">
    <i class="fas fa-robot"></i>
    <?php if (!empty($chat_history)): ?>
        <div class="chat-notification"><?php echo count($chat_history); ?></div>
    <?php endif; ?>
</div>

<div class="chat-container" id="chatContainer">
    <div class="chat-header">
        <button class="close-chat" onclick="toggleChat()">×</button>
        <h3>AI Funding Assistant</h3>
        <p>Ask me anything about funding programs</p>
    </div>
    
    <div class="chat-messages" id="chatMessages">
        <!-- Messages will be loaded here -->
    </div>
    
    <div class="faq-questions">
        <strong>Quick Questions:</strong>
        <?php foreach($faqData as $index => $faq): ?>
            <div class="faq-item" onclick="askQuestion('<?php echo addslashes($faq['question']); ?>')">
                <?php echo $faq['question']; ?>
            </div>
        <?php endforeach; ?>
    </div>
    
    <div class="chat-input">
        <!-- QUICK FIX: Regular form submission -->
        <form method="POST" action="" id="chatForm">
            <input type="text" name="chat_message" id="chatInput" 
                   placeholder="Type your question about funding..." 
                   required minlength="3" maxlength="500">
            <button type="submit"><i class="fas fa-paper-plane"></i></button>
        </form>
    </div>
</div>

<footer class="footer">
    © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
</footer>

<script>
let chatOpen = false;

function toggleChat() {
    const chatContainer = document.getElementById('chatContainer');
    chatOpen = !chatOpen;
    chatContainer.style.display = chatOpen ? 'flex' : 'none';
    
    if (chatOpen) {
        loadChatHistory();
        document.getElementById('chatInput').focus();
    }
}

function loadChatHistory() {
    const messagesContainer = document.getElementById('chatMessages');
    messagesContainer.innerHTML = '';
    
    // Add welcome message if no history
    if (<?php echo empty($chat_history) ? 'true' : 'false'; ?>) {
        addMessage("Hi <?php echo explode(' ', $fullname)[0]; ?>! 👋 I'm your AI Funding Assistant. I can help you with funding questions, eligibility, documentation, and more. Ask me anything or click the quick questions below!", 'bot');
    }
    
    // Load existing chat history
    <?php if (!empty($chat_history)): ?>
        <?php foreach($chat_history as $chat): ?>
            addMessage("<?php echo addslashes($chat['message']); ?>", 'user');
            addMessage("<?php echo addslashes($chat['response']); ?>", 'bot');
        <?php endforeach; ?>
    <?php endif; ?>
}

function askQuestion(question) {
    // Set the question and submit form
    document.getElementById('chatInput').value = question;
    document.getElementById('chatForm').submit();
}

function addMessage(text, sender) {
    const messagesContainer = document.getElementById('chatMessages');
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${sender}-message`;
    messageDiv.textContent = text;
    messagesContainer.appendChild(messageDiv);
    messagesContainer.scrollTop = messagesContainer.scrollHeight;
}

// Auto-open chat if there are messages
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($chat_history)): ?>
        setTimeout(() => {
            toggleChat();
        }, 1000);
    <?php endif; ?>
});
</script>
</body>
</html>