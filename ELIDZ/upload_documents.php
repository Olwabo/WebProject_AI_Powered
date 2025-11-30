<?php
require_once 'config.php';

// Redirect if not POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: step1.html');
    exit;
}

$app_id = intval($_POST['application_id'] ?? 0);
if ($app_id <= 0) die("Missing application id.");

// --- 1. Create application folder ---
$uploadBase = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($uploadBase)) mkdir($uploadBase, 0755, true);

$appFolder = $uploadBase . DIRECTORY_SEPARATOR . 'application_' . $app_id;
if (!is_dir($appFolder)) mkdir($appFolder, 0755, true);

// --- 2. Upload documents ---
$allowedExt = ['pdf','jpg','jpeg','png'];
$maxFileSize = 5 * 1024 * 1024; // 5 MB

$documents = $_FILES['documents'] ?? null;
if (!$documents) die("No files uploaded.");

foreach ($_FILES['documents']['name'] as $docKey => $origName) {
    if (empty($origName)) continue;

    $tmpName = $_FILES['documents']['tmp_name'][$docKey];
    $size = $_FILES['documents']['size'][$docKey];
    $error = $_FILES['documents']['error'][$docKey];

    if ($error !== UPLOAD_ERR_OK || $size > $maxFileSize) continue;

    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt)) continue;

    $safeBase = preg_replace('/[^A-Za-z0-9_\-]/', '_', pathinfo($origName, PATHINFO_FILENAME));
    $newFileName = $docKey . '_' . time() . '_' . rand(1000,9999) . '_' . $safeBase . '.' . $ext;
    $destPath = $appFolder . DIRECTORY_SEPARATOR . $newFileName;

    if (!move_uploaded_file($tmpName, $destPath)) continue;

    // Store in DB
    $relativePath = 'uploads/application_' . $app_id . '/' . $newFileName;
    $stmt = $conn->prepare("
        INSERT INTO application_documents
        (application_id, document_type, file_name, file_path, file_size, file_extension, upload_status)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $status = 'uploaded';
    $stmt->bind_param('isssiss', $app_id, $docKey, $origName, $relativePath, $size, $ext, $status);
    $stmt->execute();
    $stmt->close();
}

// --- 3. Update application status ---
$stmt = $conn->prepare("UPDATE applications SET status = ?, updated_at = NOW() WHERE id = ?");
$new_status = 'documents_uploaded';
$stmt->bind_param('si', $new_status, $app_id);
$stmt->execute();
$stmt->close();

// --- 4. Trigger AI matching ---
require_once 'ai_match.php';  // make sure ai_match.php has function runAIMatching($appId)
runAIMatching($app_id);

// --- 5. Redirect to dashboard ---
header("Location: dashboard.php?app_id=" . urlencode($app_id));
exit;
?>
