<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: step1.php');
    exit;
}

$app_id = intval($_POST['application_id'] ?? 0);
if ($app_id <= 0) {
    die('Missing application id.');
}

$fundingAmount = str_replace(',', '', trim($_POST['fundingAmount'] ?? '0'));
$fundingAmount = preg_replace('/[^0-9\.]/', '', $fundingAmount);
$fundingAmount = floatval($fundingAmount);

$fundPurpose = trim($_POST['fundPurpose'] ?? '');
$businessPeriod = trim($_POST['businessPeriod'] ?? '');
$annualRevenue = str_replace(',', '', trim($_POST['annualRevenue'] ?? '0'));
$annualRevenue = preg_replace('/[^0-9\.]/', '', $annualRevenue);
$annualRevenue = floatval($annualRevenue);
$additionalInfo = trim($_POST['additionalInfo'] ?? '');

// Basic validation
$errors = [];
if ($fundingAmount <= 0) $errors[] = "Enter a valid funding amount";
if ($fundPurpose === '') $errors[] = "Select funding purpose";
if ($businessPeriod === '') $errors[] = "Enter business operating period";
if ($annualRevenue <= 0) $errors[] = "Enter annual revenue";

if (!empty($errors)) {
    echo "Errors:<br>" . implode('<br>', $errors);
    exit;
}

// Insert into step2 table
$stmt = $conn->prepare("
  INSERT INTO applications_step2
  (application_id, funding_amount, funding_purpose, business_period, annual_revenue, additional_info, eligibility_status, readiness_score)
  VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$eligibility_status = 'pending';
$readiness_score = 0;

// types: i (app_id), d (fundingAmount), s (fundPurpose), s (businessPeriod), d (annualRevenue), s (additionalInfo), s (eligibility_status), i (readiness_score)
$stmt->bind_param('idssdsis', $app_id, $fundingAmount, $fundPurpose, $businessPeriod, $annualRevenue, $additionalInfo, $eligibility_status, $readiness_score);

if (!$stmt->execute()) {
    die("DB error (step2 insert): " . $stmt->error);
}
$stmt->close();

// Update applications status
$stmt = $conn->prepare("UPDATE applications SET status = ?, updated_at = NOW() WHERE id = ?");
if ($stmt) {
    $new_status = 'step2_complete';
    $stmt->bind_param('si', $new_status, $app_id);
    $stmt->execute();
    $stmt->close();
}

// Redirect to step3 (document upload)
header("Location: step3.php?app_id=" . urlencode($app_id));
exit;
?>
