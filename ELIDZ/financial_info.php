<?php
session_start(); // <--- MUST be at the very top of the file, before any output

$conn = mysqli_connect("localhost", "root", "", "SMME");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_fullname = $_SESSION['full_name'] ?? '';


// Initialize messages
$error = "";
$success = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $business_name       = mysqli_real_escape_string($conn, $_POST['businessName']);
    $business_number     = mysqli_real_escape_string($conn, $_POST['businessNumber']);
    $business_email      = mysqli_real_escape_string($conn, $_POST['businessEmail']);
    $business_type       = mysqli_real_escape_string($conn, $_POST['businessType']);
    $business_location   = mysqli_real_escape_string($conn, $_POST['businessLocation']);
    $funding_explain     = mysqli_real_escape_string($conn, $_POST['fundingExplain']);
    $funding_reason      = mysqli_real_escape_string($conn, $_POST['fundingReason']);
    $product_price       = floatval($_POST['productPrice']);
    $operation_days      = intval($_POST['operationDays']);
    $revenue_fluctuations= mysqli_real_escape_string($conn, $_POST['revenueFluctuations']);
    $monthly_income      = floatval($_POST['monthlyIncome']);
    $business_expenses   = floatval($_POST['businessExpenses']);
    $sales_per_day       = intval($_POST['salesPerDay']);
    $sales_consistency   = mysqli_real_escape_string($conn, $_POST['salesConsistency']);
    $digital_signature   = mysqli_real_escape_string($conn, $_POST['signature']);

    // Handle file uploads
    $upload_dir = "uploads/";
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

    $business_plan_file = $upload_dir . basename($_FILES['businessPlan']['name']);
    $financial_doc_file = $upload_dir . basename($_FILES['businessFancialDocuments']['name']);

    if (move_uploaded_file($_FILES['businessPlan']['tmp_name'], $business_plan_file) &&
        move_uploaded_file($_FILES['businessFancialDocuments']['tmp_name'], $financial_doc_file)) {

        $sql = "INSERT INTO business_info (
                    user_id, business_name, business_number, business_email, business_type, business_location,
                    funding_explain, funding_reason, product_price, operation_days, revenue_fluctuations,
                    monthly_income, business_expenses, business_plan, financial_documents,
                    sales_per_day, sales_consistency, digital_signature
                ) VALUES (
                    '$user_id', '$business_name', '$business_number', '$business_email', '$business_type', '$business_location',
                    '$funding_explain', '$funding_reason', '$product_price', '$operation_days', '$revenue_fluctuations',
                    '$monthly_income', '$business_expenses', '$business_plan_file', '$financial_doc_file',
                    '$sales_per_day', '$sales_consistency', '$digital_signature'
                )";

        if (mysqli_query($conn, $sql)) {
            $success = "Business information submitted successfully!";
        } else {
            $error = "Database error: " . mysqli_error($conn);
        }

    } else {
        $error = "Failed to upload files. Make sure file types are correct.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Information</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .section-title { margin-top: 25px; font-weight: bold; font-size: 18px; border-left: 5px solid #007BFF; padding-left: 10px; }
        form input, form select, form textarea { width: 90%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 6px; }
        form textarea { height: 100px; }
        button { padding: 10px 20px; border-radius: 6px; }
        .message { margin:10px 0; padding:10px; border-radius:5px; }
        .success { background:#d4edda; color:#155724; }
        .error { background:#f8d7da; color:#721c24; }
    </style>
</head>
<body>

<div class="dashboard">
    <aside>
        <h2>Dashboard</h2>
        <a href="dashboard.php">Home</a>
        <a href="financial_info.php" class="active">Financial Info</a>
        <a href="matches.php">Matched Funding</a>
        <a href="review_application.php">Review Application</a>
        <a href="submitted.php">Submitted</a>
        <a href="messages.html">Messages</a>
        <a href="profile.html">Profile</a>
        <a href="index.html">Logout</a>
    </aside>

    <main>
        <h1>Business Financial Information</h1>

        <?php if($success) echo "<div class='message success'>$success</div>"; ?>
        <?php if($error) echo "<div class='message error'>$error</div>"; ?>

        <form id="financeForm" method="POST" action="" enctype="multipart/form-data">

            <div class="section-title">Business Information</div>
            <input type="text" name="fullName" value="<?= htmlspecialchars($user_fullname) ?>" readonly>
            <input type="text" name="businessName" placeholder="Business Name" required>
            <input type="text" name="businessNumber" placeholder="Business Phone Number" required>
            <input type="email" name="businessEmail" placeholder="Business Email" required>
            <input type="text" name="businessType" placeholder="Business Type" required>
            <input type="text" name="businessLocation" placeholder="Business Location" required>

            <div class="section-title">Funding Requirements</div>
            <textarea name="fundingExplain" placeholder="Explain your funding needs..." required></textarea>
            <select name="fundingReason" required>
                <option value="">-- Why are you applying for funding? --</option>
                <option value="Start-up capital">Start-up Capital</option>
                <option value="Business expansion">Business Expansion</option>
                <option value="Equipment purchase">Equipment Purchase</option>
                <option value="Hiring employees">Hiring Employees</option>
                <option value="Cash flow support">Cash Flow Support</option>
                <option value="Debt repayment">Debt Repayment</option>
                <option value="Marketing and branding">Marketing & Branding</option>
                <option value="Other">Other</option>
            </select>

            <div class="section-title">Financial Information</div>
            <input type="number" name="productPrice" placeholder="Product Price" required>
            <input type="number" name="operationDays" placeholder="Days of Operation" required>
            <input type="text" name="revenueFluctuations" placeholder="Revenue Fluctuations" required>
            <input type="number" name="monthlyIncome" placeholder="Estimated Monthly Income" required>
            <input type="number" name="businessExpenses" placeholder="Business Expenses" required><br>
            <label>Upload Business Plan:</label>
            <input type="file" name="businessPlan" accept=".pdf,.doc,.docx,.xls,.xlsx" required><br>
            <label>Upload Financial Statement:</label>
            <input type="file" name="businessFancialDocuments" accept=".pdf,.doc,.docx,.xls,.xlsx" required>
            <input type="number" name="salesPerDay" placeholder="Number of Sales Per Day" required>
            <input type="text" name="salesConsistency" placeholder="Sales Consistency" required>

            <div>
                <label>
                  <input type="checkbox" required> I confirm that the information provided is accurate and complete.
                </label>
            </div>
            <div>
                <label>Digital Signature</label>
                <input type="text" name="signature" placeholder="Type your full name" required>
            </div>

            <button type="submit" class="btn">Save Financial Info</button>
        </form>
    </main>
</div>
</body>
</html>
