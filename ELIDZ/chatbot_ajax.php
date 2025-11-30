<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['message'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$message = trim($_POST['message']);
$user_id = $_SESSION['user_id'];

if (empty($message) || strlen($message) < 3) {
    echo json_encode(['success' => false, 'error' => 'Message too short']);
    exit;
}

// Database connection
try {
    $pdo = new PDO("mysql:host=localhost;dbname=SMME", 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    $pdo = null;
}

// Generate response using the same function
function generateChatResponse($message) {
    $message = strtolower($message);
    
    if (strpos($message, 'startup') !== false || strpos($message, 'new business') !== false) {
        return "For startups, I recommend checking NYDA grants (R1,000-R200,000), SEFA startup loans, and ECDC business development funding. Most require business registration and a basic business plan. Would you like me to help you check your eligibility?";
    }
    elseif (strpos($message, 'time') !== false || strpos($message, 'how long') !== false || strpos($message, 'process') !== false) {
        return "Application processing times vary: NYDA (2-4 weeks), SEFA (4-6 weeks), NEF (6-8 weeks), IDC (8-12 weeks). Complete documentation speeds up the process significantly.";
    }
    // ... include all your response conditions from above ...
    else {
        return "Thank you for your question! I've noted your interest in: '" . htmlspecialchars(substr($message, 0, 50)) . "...'. Our team will review this and may contact you for more specific assistance. In the meantime, you might find helpful information in our Knowledge Hub or by using our Eligibility Checker.";
    }
}

$response = generateChatResponse($message);
$timestamp = date('Y-m-d H:i:s');

// Save to database if connected
if ($pdo) {
    try {
        $stmt = $pdo->prepare("INSERT INTO chat_messages (user_id, message, response, created_at) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $message, $response, $timestamp]);
    } catch(PDOException $e) {
        error_log("Chat save error: " . $e->getMessage());
    }
}

// Store in session
if (!isset($_SESSION['chat_messages'])) {
    $_SESSION['chat_messages'] = [];
}

$_SESSION['chat_messages'][] = [
    'message' => $message,
    'response' => $response,
    'timestamp' => $timestamp
];

// Keep only last 20 messages
if (count($_SESSION['chat_messages']) > 20) {
    $_SESSION['chat_messages'] = array_slice($_SESSION['chat_messages'], -20);
}

echo json_encode(['success' => true, 'response' => $response]);
?>