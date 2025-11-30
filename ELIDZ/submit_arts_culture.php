<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "SMME");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input data
    $business_name = mysqli_real_escape_string($conn, $_POST['business_name']);
    $business_address = mysqli_real_escape_string($conn, $_POST['business_address']);
    $business_type = mysqli_real_escape_string($conn, $_POST['business_type']);
    $registration_number = mysqli_real_escape_string($conn, $_POST['registration_number'] ?? '');
    $tax_number = mysqli_real_escape_string($conn, $_POST['tax_number'] ?? '');
    $has_tax_clearance = mysqli_real_escape_string($conn, $_POST['has_tax_clearance'] ?? '');
    $tax_clearance_explanation = mysqli_real_escape_string($conn, $_POST['tax_clearance_explanation'] ?? '');
    $vat_registration_number = mysqli_real_escape_string($conn, $_POST['vat_registration_number'] ?? '');
    $business_duration = mysqli_real_escape_string($conn, $_POST['business_duration']);
    $business_description = mysqli_real_escape_string($conn, $_POST['business_description'] ?? '');
    
    $funding_amount = floatval($_POST['funding_amount']);
    $project_costs = floatval($_POST['project_costs'] ?? 0);
    $equipment_costs = floatval($_POST['equipment_costs'] ?? 0);
    $venue_hire_costs = floatval($_POST['venue_hire_costs'] ?? 0);
    $working_capital = floatval($_POST['working_capital'] ?? 0);
    $funds_utilization = mysqli_real_escape_string($conn, $_POST['funds_utilization'] ?? '');
    $can_contribute_funds = mysqli_real_escape_string($conn, $_POST['can_contribute_funds']);
    $contribution_amount = floatval($_POST['contribution_amount'] ?? 0);
    $contribution_source = mysqli_real_escape_string($conn, $_POST['contribution_source'] ?? '');
    
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $date_of_birth = mysqli_real_escape_string($conn, $_POST['date_of_birth']);
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $id_passport_number = mysqli_real_escape_string($conn, $_POST['id_passport_number']);
    $nationality = mysqli_real_escape_string($conn, $_POST['nationality']);
    $ethnic_group = mysqli_real_escape_string($conn, $_POST['ethnic_group'] ?? '');
    $residential_address = mysqli_real_escape_string($conn, $_POST['residential_address']);
    $phone_number = mysqli_real_escape_string($conn, $_POST['phone_number']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $marital_status = mysqli_real_escape_string($conn, $_POST['marital_status']);
    $dependants_count = intval($_POST['dependants_count'] ?? 0);

    // Check if terms were agreed (from checkboxes)
    $agree_terms = isset($_POST['agreeTerms']) ? 1 : 0;
    $agree_contact = isset($_POST['agreeContact']) ? 1 : 0;

    if (!$agree_terms || !$agree_contact) {
        echo json_encode(['success' => false, 'message' => 'Please agree to all terms and conditions.']);
        exit();
    }

    // Insert into database
    $stmt = $conn->prepare("
        INSERT INTO arts_culture_applications (
            user_id, business_name, business_address, business_type, registration_number, 
            tax_number, has_tax_clearance, tax_clearance_explanation, vat_registration_number, 
            business_duration, business_description, funding_amount, project_costs, 
            equipment_costs, venue_hire_costs, working_capital, funds_utilization, 
            can_contribute_funds, contribution_amount, contribution_source, full_name, 
            date_of_birth, gender, id_passport_number, nationality, ethnic_group, 
            residential_address, phone_number, email, marital_status, dependants_count,
            agreed_terms, agreed_contact, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");

    $stmt->bind_param("issssssssssdddddsssdssssssssssiii",
        $user_id, $business_name, $business_address, $business_type, $registration_number,
        $tax_number, $has_tax_clearance, $tax_clearance_explanation, $vat_registration_number,
        $business_duration, $business_description, $funding_amount, $project_costs,
        $equipment_costs, $venue_hire_costs, $working_capital, $funds_utilization,
        $can_contribute_funds, $contribution_amount, $contribution_source, $full_name,
        $date_of_birth, $gender, $id_passport_number, $nationality, $ethnic_group,
        $residential_address, $phone_number, $email, $marital_status, $dependants_count,
        $agree_terms, $agree_contact
    );

    if ($stmt->execute()) {
        $application_id = $stmt->insert_id;
        
        // Handle file uploads
        if (!empty($_FILES['supporting_documents'])) {
            handleFileUploads($application_id, $conn);
        }
        
        // Return success response for AJAX
        echo json_encode([
            'success' => true, 
            'message' => 'Application submitted successfully!',
            'application_id' => $application_id
        ]);
        
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Error submitting application: ' . $stmt->error
        ]);
    }

    $stmt->close();
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid request method.'
    ]);
}

function handleFileUploads($application_id, $conn) {
    $uploadDir = "uploads/arts_culture/";
    
    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    foreach ($_FILES['supporting_documents']['tmp_name'] as $key => $tmp_name) {
        if ($_FILES['supporting_documents']['error'][$key] === UPLOAD_ERR_OK) {
            $fileName = basename($_FILES['supporting_documents']['name'][$key]);
            $filePath = $uploadDir . uniqid() . '_' . $fileName;
            
            if (move_uploaded_file($tmp_name, $filePath)) {
                $stmt = $conn->prepare("
                    INSERT INTO arts_culture_documents (application_id, document_type, file_name, file_path, file_size) 
                    VALUES (?, 'supporting_document', ?, ?, ?)
                ");
                $fileSize = $_FILES['supporting_documents']['size'][$key];
                $stmt->bind_param("issi", $application_id, $fileName, $filePath, $fileSize);
                $stmt->execute();
                $stmt->close();
            }
        }
    }
}

$conn->close();
?>