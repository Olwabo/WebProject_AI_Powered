<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "SMME");
if (!$conn) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit();
}

$user_id = $_SESSION['user_id'];
$response = ['success' => true];

// Fetch user data
$stmt = $conn->prepare("SELECT full_name, gender, id_number, ethnicity, address, phone_number, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$response['user_data'] = $result->fetch_assoc();
$stmt->close();

// Fetch eligibility data
$stmt = $conn->prepare("SELECT business_name, legal_structure, business_reg_number, operating_years, funding_needed FROM eligibility_results WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$response['eligibility_data'] = $result->fetch_assoc();
$stmt->close();

$conn->close();
echo json_encode($response);
?>