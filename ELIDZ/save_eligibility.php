<?php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'SMME';
$username = 'root';
$password = '';

// Create connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Debug: Log received POST data
error_log("POST Data: " . print_r($_POST, true));

// Get form data
$user_id = $_POST['user_id'] ?? $_SESSION['user_id'] ?? null;
$business_name = $_POST['business_name'] ?? '';
$regNumber = $_POST['regNumber'] ?? '';
$cipc = isset($_POST['cipc']) && $_POST['cipc'] === 'yes' ? 1 : 0;
$legalStructure = $_POST['legalStructure'] ?? '';
$operatingYears = intval($_POST['operatingYears'] ?? 0);
$industry = $_POST['industry'] ?? '';
$province = $_POST['province'] ?? '';
$youth = isset($_POST['youth']) ? 1 : 0;
$women = isset($_POST['women']) ? 1 : 0;
$black = isset($_POST['black']) ? 1 : 0;
$disabled = isset($_POST['disabled']) ? 1 : 0;
$turnover = $_POST['turnover'] ?? '';
$fundingNeeded = $_POST['fundingNeeded'] ?? '';
$bank = isset($_POST['bank']) && $_POST['bank'] === 'yes' ? 1 : 0;
$taxes = isset($_POST['taxes']) && $_POST['taxes'] === 'yes' ? 1 : 0;
$eligibilityScore = intval($_POST['eligibilityScore'] ?? 0);

// Debug: Check required fields
if (empty($user_id)) {
    error_log("Error: user_id is empty");
    header('Location: eligibility_checks.php?error=missing_user_id');
    exit();
}

if (empty($business_name)) {
    error_log("Error: business_name is empty");
    header('Location: eligibility_checks.php?error=missing_business_name');
    exit();
}

// Prepare funding purpose JSON
$fundingPurpose = json_encode([
    'working_capital' => isset($_POST['workingCap']) ? 1 : 0,
    'equipment' => isset($_POST['equipment']) ? 1 : 0,
    'expansion' => isset($_POST['expansion']) ? 1 : 0,
    'stock' => isset($_POST['stock']) ? 1 : 0
]);

try {
    // First, let's check if the table exists and has the right structure
    $checkTable = $pdo->query("SHOW TABLES LIKE 'eligibility_results'");
    if ($checkTable->rowCount() == 0) {
        error_log("Error: eligibility_results table does not exist");
        header('Location: eligibility_checks.php?error=table_not_found');
        exit();
    }

    // Check table structure
    $tableInfo = $pdo->query("DESCRIBE eligibility_results");
    $columns = $tableInfo->fetchAll(PDO::FETCH_COLUMN);
    error_log("Table columns: " . print_r($columns, true));

    // Insert into database with corrected structure
    $sql = "INSERT INTO eligibility_results (
        user_id, session_id, business_name, business_reg_number, cipc_registered, 
        legal_structure, operating_years, industry, province, is_youth_owned, 
        is_women_owned, is_black_owned, is_disabled_owned, turnover, funding_needed, 
        has_bank_account, taxes_compliant, funding_purpose, eligibility_score, created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $pdo->prepare($sql);
    
    $params = [
        $user_id,
        session_id(),
        $business_name,
        $regNumber,
        $cipc,
        $legalStructure,
        $operatingYears,
        $industry,
        $province,
        $youth,
        $women,
        $black,
        $disabled,
        $turnover,
        $fundingNeeded,
        $bank,
        $taxes,
        $fundingPurpose,
        $eligibilityScore
    ];

    // Debug: Log the SQL and parameters
    error_log("SQL: " . $sql);
    error_log("Params: " . print_r($params, true));

    $result = $stmt->execute($params);
    
    if ($result) {
        $eligibility_id = $pdo->lastInsertId();
        error_log("Success: Record inserted with ID: " . $eligibility_id);
        
        // Store eligibility ID in session for results display
        $_SESSION['last_eligibility_id'] = $eligibility_id;

        // Success - redirect back to form with success message
        header('Location: eligibility_checks.php?success=1&eligibility_id=' . $eligibility_id);
        exit();
    } else {
        error_log("Error: Execute returned false");
        header('Location: eligibility_checks.php?error=execute_failed');
        exit();
    }

} catch(PDOException $e) {
    // Error handling
    error_log("Database error: " . $e->getMessage());
    error_log("Error Code: " . $e->getCode());
    header('Location: eligibility_checks.php?error=database_error');
    exit();
}
?>