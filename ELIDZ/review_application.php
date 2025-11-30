<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "SMME");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = $error = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $business_name        = mysqli_real_escape_string($conn, $_POST['business_name']);
    $business_number      = mysqli_real_escape_string($conn, $_POST['business_number']);
    $business_email       = mysqli_real_escape_string($conn, $_POST['business_email']);
    $business_type        = mysqli_real_escape_string($conn, $_POST['business_type']);
    $business_location    = mysqli_real_escape_string($conn, $_POST['business_location']);
    $funding_explain      = mysqli_real_escape_string($conn, $_POST['funding_explain']);
    $funding_reason       = mysqli_real_escape_string($conn, $_POST['funding_reason']);
    $product_price        = floatval($_POST['product_price']);
    $operation_days       = intval($_POST['operation_days']);
    $revenue_fluctuations = mysqli_real_escape_string($conn, $_POST['revenue_fluctuations']);
    $monthly_income       = floatval($_POST['monthly_income']);
    $business_expenses    = floatval($_POST['business_expenses']);
    $sales_per_day        = intval($_POST['sales_per_day']);
    $sales_consistency    = mysqli_real_escape_string($conn, $_POST['sales_consistency']);
    $digital_signature    = mysqli_real_escape_string($conn, $_POST['digital_signature']);

    // Update latest submission for this user
    $sql = "UPDATE business_info SET 
                business_name='$business_name',
                business_number='$business_number',
                business_email='$business_email',
                business_type='$business_type',
                business_location='$business_location',
                funding_explain='$funding_explain',
                funding_reason='$funding_reason',
                product_price='$product_price',
                operation_days='$operation_days',
                revenue_fluctuations='$revenue_fluctuations',
                monthly_income='$monthly_income',
                business_expenses='$business_expenses',
                sales_per_day='$sales_per_day',
                sales_consistency='$sales_consistency',
                digital_signature='$digital_signature'
            WHERE user_id='$user_id' ORDER BY id DESC LIMIT 1";

    if (mysqli_query($conn, $sql)) {
        $success = "Application updated successfully!";
    } else {
        $error = "Database error: " . mysqli_error($conn);
    }
}

// Fetch the latest submission by this user
$sql = "SELECT * FROM business_info WHERE user_id='$user_id' ORDER BY id DESC LIMIT 1";
$result = mysqli_query($conn, $sql);
$business = mysqli_fetch_assoc($result);

if (!$business) {
    $no_data = "You have not submitted any financial information yet.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Review Application</title>
<link rel="stylesheet" href="style.css">
<style>
    input, textarea { width:90%; padding:10px; margin:10px 0; border:1px solid #ccc; border-radius:5px; }
    h3 { margin-top:20px; }
    .success { background:#d4edda; color:#155724; padding:10px; border-radius:5px; }
    .error { background:#f8d7da; color:#721c24; padding:10px; border-radius:5px; }
    button { padding:10px 20px; border-radius:5px; background:#007BFF; color:white; border:none; cursor:pointer; }
</style>
</head>
<body>

<div class="dashboard">
<aside>
    <h2>Dashboard</h2>
    <a href="dashboard.php">Home</a>
    <a href="financial_info.php">Financial Info</a>
    <a href="matches.html">Matched Funding</a>
    <a href="review_application.php" class="active">Review Application</a>
    <a href="submitted.php">Submitted</a>
    <a href="messages.html">Messages</a>
    <a href="profile.html">Profile</a>
    <a href="index.html">Logout</a>
</aside>

<main>
<h1>Review Application</h1>

<?php
if(isset($success)) echo "<div class='success'>$success</div>";
if(isset($error)) echo "<div class='error'>$error</div>";
if(isset($no_data)) { echo "<p>$no_data</p>"; exit; }
?>

<form method="POST">
    <h3>Business Information</h3>
    <input type="text" name="business_name" value="<?= htmlspecialchars($business['business_name']) ?>" required>
    <input type="text" name="business_number" value="<?= htmlspecialchars($business['business_number']) ?>" required>
    <input type="email" name="business_email" value="<?= htmlspecialchars($business['business_email']) ?>" required>
    <input type="text" name="business_type" value="<?= htmlspecialchars($business['business_type']) ?>" required>
    <input type="text" name="business_location" value="<?= htmlspecialchars($business['business_location']) ?>" required>

    <h3>Funding Requirements</h3>
    <textarea name="funding_explain" required><?= htmlspecialchars($business['funding_explain']) ?></textarea>
    <input type="text" name="funding_reason" value="<?= htmlspecialchars($business['funding_reason']) ?>" required>

    <h3>Financial & Sales Information</h3>
    <input type="number" name="product_price" value="<?= $business['product_price'] ?>" required>
    <input type="number" name="operation_days" value="<?= $business['operation_days'] ?>" required>
    <input type="text" name="revenue_fluctuations" value="<?= htmlspecialchars($business['revenue_fluctuations']) ?>" required>
    <input type="number" name="monthly_income" value="<?= $business['monthly_income'] ?>" required>
    <input type="number" name="business_expenses" value="<?= $business['business_expenses'] ?>" required>
    <input type="number" name="sales_per_day" value="<?= $business['sales_per_day'] ?>" required>
    <input type="text" name="sales_consistency" value="<?= htmlspecialchars($business['sales_consistency']) ?>" required>
    <input type="text" name="digital_signature" value="<?= htmlspecialchars($business['digital_signature']) ?>" required>

    <button type="submit">Update Application</button>
</form>

</main>
</div>
</body>
</html>
