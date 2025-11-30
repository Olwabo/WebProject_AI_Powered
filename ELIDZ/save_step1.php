<?php
session_start();
require_once 'config.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    die("User not logged in.");
}
$user_id = $_SESSION['user_id'];

// Basic POST existence check
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: step1.php');
    exit;
}

// sanitize and collect
$firstName = trim($_POST['firstName'] ?? '');
$lastName  = trim($_POST['lastName'] ?? '');
$idNumber  = trim($_POST['idNumber'] ?? '');
$phone     = trim($_POST['phone'] ?? '');
$businessName = trim($_POST['businessName'] ?? '');
$regNumber = trim($_POST['regNumber'] ?? '');
$businessType = trim($_POST['businessType'] ?? '');
$province  = trim($_POST['province'] ?? '');

// basic server-side validation
$errors = [];
if ($firstName === '' || $lastName === '') $errors[] = "Name required";
if ($idNumber === '') $errors[] = "ID/Passport required";
if ($phone === '') $errors[] = "Phone required";
if ($businessName === '') $errors[] = "Business name required";
if ($regNumber === '') $errors[] = "Registration number required";
if ($businessType === '') $errors[] = "Business type required";
if ($province === '') $errors[] = "Province required";

if (!empty($errors)) {
    echo "Errors: <br>" . implode('<br>', $errors);
    exit;
}

// 1) create master application row WITH user_id (using your original structure)
$stmt = $conn->prepare("INSERT INTO applications (user_id, status) VALUES (?, ?)");
$init_status = 'step1_complete';
$stmt->bind_param('is', $user_id, $init_status);

if (!$stmt->execute()) {
    die("DB error (applications): " . $stmt->error);
}

$application_id = $stmt->insert_id;
$stmt->close();

// 2) insert into step1 table
$fullName = $firstName . ' ' . $lastName;

$stmt = $conn->prepare("INSERT INTO applications_step1 
(application_id, first_name, last_name, full_name, id_number, phone, business_name, reg_number, business_type, province)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param(
    'isssssssss',
    $application_id,
    $firstName,
    $lastName,
    $fullName,
    $idNumber,
    $phone,
    $businessName,
    $regNumber,
    $businessType,
    $province
);

if (!$stmt->execute()) {
    // rollback: delete master app
    $conn->query("DELETE FROM applications WHERE id = " . intval($application_id));
    die("DB error (step1): " . $stmt->error);
}

$stmt->close();

// Track application submission activity
if (function_exists('trackUserActivity')) {
    trackUserActivity($user_id, 'application_submit', 'save_step1.php');
}

// redirect to step2 and pass application_id
header("Location: step2.php?app_id=" . urlencode($application_id));
exit;
?>