<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "SMME");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";
$active_tab = "personal"; // default tab

// Fetch user info including demographic data
$stmt = $conn->prepare("SELECT full_name, id_number, phone_number, email, password, gender, disability, age, ethnicity, address FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$full_name = $user['full_name'];
$email = $user['email'];
$id_number = $user['id_number'] ?? '';
$phone_number = $user['phone_number'] ?? '';
$hashed_password = $user['password'];
$gender = $user['gender'] ?? '';
$disability = $user['disability'] ?? '';
$age = $user['age'] ?? '';
$ethnicity = $user['ethnicity'] ?? '';
$physical_address = $user['address'] ?? '';

// Split full name into first and last name for the currently logged-in user
$firstName = '';
$lastName = '';

if (!empty($full_name)) {
    $nameParts = explode(' ', trim($full_name));
    if (count($nameParts) >= 2) {
        // First name is the first part
        $firstName = $nameParts[0];
        // Last name is everything else
        $lastName = implode(' ', array_slice($nameParts, 1));
    } else {
        // If only one name, use it as first name
        $firstName = $full_name;
    }
}

// Fetch latest eligibility data from eligibility_results table
$eligibility_data = [];
$stmt = $conn->prepare("
    SELECT business_name, business_reg_number, province, legal_structure, industry,
           funding_needed, funding_purpose, operating_years, turnover
    FROM eligibility_results 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $eligibility_data = $result->fetch_assoc();
}
$stmt->close();

// Handle updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Update personal/business info including demographic data
    if (isset($_POST['update_profile'])) {
        $first_name = $_POST['first_name'] ?? '';
        $last_name = $_POST['last_name'] ?? '';
        $id_number = $_POST['id_number'] ?? '';
        $phone_number = $_POST['phone_number'] ?? '';
        
        // Demographic fields
        $gender = $_POST['gender'] ?? '';
        $disability = $_POST['disability'] ?? '';
        $age = $_POST['age'] ?? '';
        $ethnicity = $_POST['ethnicity'] ?? '';
        $physical_address = $_POST['physical_address'] ?? '';

        // Update users table with demographic data
        $stmt = $conn->prepare("UPDATE users SET full_name=?, id_number=?, phone_number=?, gender=?, disability=?, age=?, ethnicity=?, address=? WHERE id=?");
        $full_name_combined = $first_name . ' ' . $last_name;
        $stmt->bind_param("ssssssssi", $full_name_combined, $id_number, $phone_number, $gender, $disability, $age, $ethnicity, $physical_address, $user_id);
        if ($stmt->execute()) {
            $success = "Profile updated successfully!";
            $active_tab = "personal";
        } else {
            $error = "Error updating profile: " . $stmt->error;
        }
        $stmt->close();
    }

    // Update business info (from eligibility_results)
    if (isset($_POST['update_business'])) {
        $business_name = $_POST['business_name'] ?? '';
        $business_reg_number = $_POST['business_reg_number'] ?? '';
        $province = $_POST['province'] ?? '';
        $legal_structure = $_POST['legal_structure'] ?? '';
        $industry = $_POST['industry'] ?? '';

        // Check if eligibility record exists for this user
        $check_stmt = $conn->prepare("SELECT id FROM eligibility_results WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
        $check_stmt->bind_param("i", $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update existing record
            $stmt = $conn->prepare("
                UPDATE eligibility_results 
                SET business_name = ?, business_reg_number = ?, province = ?, legal_structure = ?, industry = ?
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT 1
            ");
            $stmt->bind_param("sssssi", $business_name, $business_reg_number, $province, $legal_structure, $industry, $user_id);
        } else {
            // Insert new record (though this shouldn't normally happen if they completed eligibility check)
            $stmt = $conn->prepare("
                INSERT INTO eligibility_results 
                (user_id, business_name, business_reg_number, province, legal_structure, industry) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("isssss", $user_id, $business_name, $business_reg_number, $province, $legal_structure, $industry);
        }
        
        if ($stmt->execute()) {
            $success = "Business information updated successfully!";
            $active_tab = "business";
        } else {
            $error = "Error updating business information: " . $stmt->error;
        }
        $stmt->close();
        $check_stmt->close();
    }

    // Update funding info (from eligibility_results)
    if (isset($_POST['update_funding'])) {
        $funding_needed = $_POST['funding_needed'] ?? '';
        $funding_purpose = $_POST['funding_purpose'] ?? '';
        $operating_years = $_POST['operating_years'] ?? '';
        $turnover = $_POST['turnover'] ?? '';

        // Check if eligibility record exists for this user
        $check_stmt = $conn->prepare("SELECT id FROM eligibility_results WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
        $check_stmt->bind_param("i", $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update existing record
            $stmt = $conn->prepare("
                UPDATE eligibility_results 
                SET funding_needed = ?, funding_purpose = ?, operating_years = ?, turnover = ?
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT 1
            ");
            $stmt->bind_param("ssisi", $funding_needed, $funding_purpose, $operating_years, $turnover, $user_id);
        } else {
            // Insert new record
            $stmt = $conn->prepare("
                INSERT INTO eligibility_results 
                (user_id, funding_needed, funding_purpose, operating_years, turnover) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("issis", $user_id, $funding_needed, $funding_purpose, $operating_years, $turnover);
        }
        
        if ($stmt->execute()) {
            $success = "Funding information updated successfully!";
            $active_tab = "funding";
        } else {
            $error = "Error updating funding information: " . $stmt->error;
        }
        $stmt->close();
        $check_stmt->close();
    }

    // Update password
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (!password_verify($current_password, $hashed_password)) $error = "Current password incorrect.";
        elseif ($new_password !== $confirm_password) $error = "Passwords do not match.";
        elseif (strlen($new_password) < 8) $error = "New password must be at least 8 characters.";
        else {
            $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt->bind_param("si",$new_hashed,$user_id);
            if ($stmt->execute()) {
                $success = "Password updated successfully!";
                $active_tab = "password";
            } else $error = "Error: ".$stmt->error;
            $stmt->close();
        }
    }

    // Refresh user data
    $stmt = $conn->prepare("SELECT full_name, id_number, phone_number, email, password, gender, disability, age, ethnicity, address FROM users WHERE id=? LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    $full_name = $user['full_name'];
    $email = $user['email'];
    $id_number = $user['id_number'] ?? '';
    $phone_number = $user['phone_number'] ?? '';
    $gender = $user['gender'] ?? '';
    $disability = $user['disability'] ?? '';
    $age = $user['age'] ?? '';
    $ethnicity = $user['ethnicity'] ?? '';
    $physical_address = $user['address'] ?? '';
    
    // Update the split names after refresh
    if (!empty($full_name)) {
        $nameParts = explode(' ', trim($full_name));
        if (count($nameParts) >= 2) {
            $firstName = $nameParts[0];
            $lastName = implode(' ', array_slice($nameParts, 1));
        } else {
            $firstName = $full_name;
        }
    }

    // Refresh eligibility data
    $stmt = $conn->prepare("
        SELECT business_name, business_reg_number, province, legal_structure, industry,
               funding_needed, funding_purpose, operating_years, turnover
        FROM eligibility_results 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $eligibility_data = $result->fetch_assoc();
    }
    $stmt->close();
}

// === Extract initials for avatar ===
$words = explode(' ', trim($full_name));
$initials = '';
foreach ($words as $w) if (strlen($w)) $initials .= strtoupper($w[0]);
$initials = $initials ?: 'U';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile | ELIDZ-STP SMME Funding Assistant</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
    :root {
        --primary: #0a2f66;
        --accent: #ffd700;
        --light: #f7f9fc;
        --border: #e6f0ff;
    }
    * { margin:0; padding:0; box-sizing:border-box; }
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: var(--light);
        color: var(--primary);
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    /* Navbar - Same as dashboard */
    .navbar {
        position: sticky; top:0; background:white; border-bottom:1px solid #e2e8f0;
        padding:18px 50px; display:flex; justify-content:space-between; align-items:center;
        box-shadow:0 4px 20px rgba(10,47,102,0.06); z-index:1000;
    }
    .navbar .logo img { height:62px; transition:transform .3s; }
    .navbar .logo img:hover { transform:scale(1.05); }
    .user-area { display:flex; align-items:center; gap:24px; }
    .user-info { display:flex; align-items:center; gap:14px; cursor:pointer; padding:10px 16px; border-radius:14px; transition:background .3s; }
    .user-info:hover { background:#f0f7ff; }
    .user-name { font-weight:600; font-size:1.05rem; }
    .avatar {
        width:48px; height:48px; background:var(--primary); color:var(--accent);
        border-radius:50%; display:flex; align-items:center; justify-content:center;
        font-weight:bold; font-size:1.2rem; border:3px solid var(--accent);
    }
    .logout-btn {
        background:none; border:none; cursor:pointer; padding:12px 22px; border-radius:12px;
        font-weight:600; color:var(--primary); transition:all .3s;
    }
    .logout-btn:hover { background:#f0f7ff; }

    /* Main */
    .main { flex:1; padding:60px 20px; max-width:1100px; margin:0 auto; width:100%; }
    .page-title { font-size:2.6rem; text-align:center; margin-bottom:12px; }
    .page-subtitle { text-align:center; color:#0a2f66cc; margin-bottom:40px; font-size:1.15rem; }

    .container {
        background:white; border-radius:20px; overflow:hidden;
        box-shadow:0 12px 45px rgba(10,47,102,0.12); border:1px solid var(--border);
    }

    /* Messages */
    .msg-success, .msg-error {
        padding:16px 20px; border-radius:12px; margin:20px; font-weight:600; text-align:center;
    }
    .msg-success { background:#d4edda; color:#155724; border-left:5px solid #28a745; }
    .msg-error { background:#f8d7da; color:#721c24; border-left:5px solid #dc3545; }

    /* Tabs */
    .nav {
        display:flex; background:var(--primary); overflow:hidden;
    }
    .tab-btn {
        flex:1; padding:18px; background:none; border:none; color:white;
        font-weight:600; font-size:1rem; cursor:pointer; transition:all .3s;
        position:relative;
    }
    .tab-btn::after {
        content:''; position:absolute; bottom:0; left:0; width:0; height:4px;
        background:var(--accent); transition:width .4s ease;
    }
    .tab-btn:hover, .tab-btn.active { background:rgba(255,215,0,0.15); }
    .tab-btn.active::after { width:100%; }

    section { display:none; padding:40px; animation:fadeIn .5s; }
    section.active { display:block; }
    @keyframes fadeIn { from{opacity:0; transform:translateY(10px);} to{opacity:1; transform:none;} }

    h3 { font-size:1.8rem; margin-bottom:30px; color:var(--primary); }

    .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:28px; margin-bottom:30px; }
    .form-group { position:relative; }
    .form-group.full { grid-column:1/-1; }
    label {
        position:absolute; top:16px; left:18px; font-size:1rem; color:#0a2f66aa;
        pointer-events:none; transition:all .3s; font-weight:500;
    }
    input, select, textarea {
        width:100%; padding:18px; border:2px solid #e0e6ef; border-radius:12px;
        font-size:1rem; transition:all .3s;
    }
    input:focus, select:focus, textarea:focus {
        outline:none; border-color:var(--primary); box-shadow:0 0 0 4px rgba(10,47,102,0.1);
    }
    input:focus + label, input:not(:placeholder-shown) + label,
    select:focus + label, select:valid + label,
    textarea:focus + label, textarea:not(:placeholder-shown) + label {
        top:-10px; left:14px; background:white; padding:0 10px;
        font-size:0.85rem; color:var(--primary); font-weight:600;
    }

    .btn {
        background:var(--primary); color:white; padding:16px 32px; border:none;
        border-radius:12px; font-size:1.1rem; font-weight:600; cursor:pointer;
        transition:.3s;
    }
    .btn:hover { background:#083d8a; }

    .info-note {
        background: #e6f3ff;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 20px;
        border-left: 4px solid var(--primary);
    }

    .chat-float {
        position:fixed; bottom:30px; right:30px; width:68px; height:68px;
        background:var(--primary); color:white; border-radius:50%; display:flex;
        align-items:center; justify-content:center; font-size:32px;
        box-shadow:0 10px 30px rgba(10,47,102,0.35); cursor:pointer;
        border:4px solid var(--accent); transition:all .3s; z-index:100;
    }
    .chat-float:hover { transform:scale(1.15); }

    .footer {
        text-align:center; padding:40px 20px; background:white;
        color:var(--primary); font-size:0.95rem; border-top:1px solid #e2e8f0;
    }

    @media (max-width:768px) {
        .navbar { padding:14px 20px; }
        .user-name { display:none; }
        .nav { flex-direction:column; }
        .form-grid { grid-template-columns:1fr; }
        .main { padding:40px 15px; }
    }
</style>
</head>
<body>

<!-- Premium Navbar -->
<header class="navbar">
    <div class="logo"><img src="images/aidzLogo.jpg" alt="Logo"></div>
    <div class="user-area">
        <div class="user-info">
            <span class="user-name"><?php echo htmlspecialchars($full_name); ?></span>
            <div class="avatar"><?php echo $initials; ?></div>
        </div>
        <form action="logout.php" method="post">
            <button type="submit" class="logout-btn">Logout</button>
        </form>
    </div>
</header>

<main class="main">
    <h1 class="page-title">My Profile</h1>
    <p class="page-subtitle">Keep your information up to date for the best funding matches</p>

    <?php if($success):?><div class="msg-success"><?php echo $success;?></div><?php endif;?>
    <?php if($error):?><div class="msg-error"><?php echo $error;?></div><?php endif;?>

    <div class="container">

        <div class="nav">
            <button class="tab-btn active" data-target="personal">Personal Info</button>
            <button class="tab-btn" data-target="business">Business Info</button>
            <button class="tab-btn" data-target="funding">Funding</button>
            <button class="tab-btn" data-target="password">Change Password</button>
        </div>

        <!-- Personal Info - UPDATED with new database fields -->
        <section id="personal" class="active">
            <h3>Personal Information</h3>
            <form method="POST">
                <input type="hidden" name="update_profile" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($firstName); ?>" required placeholder=" ">
                        <label>First Name *</label>
                    </div>
                    <div class="form-group">
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($lastName); ?>" required placeholder=" ">
                        <label>Last Name *</label>
                    </div>
                    <div class="form-group full">
                        <input type="text" name="id_number" value="<?php echo htmlspecialchars($id_number); ?>" required placeholder=" ">
                        <label>ID Number *</label>
                    </div>
                    <div class="form-group full">
                        <input type="text" name="phone_number" value="<?php echo htmlspecialchars($phone_number); ?>" required placeholder=" ">
                        <label>Phone Number *</label>
                    </div>
                    
                    <!-- Demographic Fields -->
                    <div class="form-group">
                        <select name="gender" id="gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo ($gender == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($gender == 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo ($gender == 'Other') ? 'selected' : ''; ?>>Other</option>
                            <option value="Prefer not to say" <?php echo ($gender == 'Prefer not to say') ? 'selected' : ''; ?>>Prefer not to say</option>
                        </select>
                        <label for="gender">Gender *</label>
                    </div>
                    
                    <div class="form-group">
                        <select name="disability" id="disability" required>
                            <option value="">Select Option</option>
                            <option value="Yes" <?php echo ($disability == 'Yes') ? 'selected' : ''; ?>>Yes</option>
                            <option value="No" <?php echo ($disability == 'No') ? 'selected' : ''; ?>>No</option>
                        </select>
                        <label for="disability">Do you have a disability? *</label>
                    </div>
                    
                    <div class="form-group">
                        <input type="number" name="age" id="age" min="18" max="100" value="<?php echo htmlspecialchars($age); ?>" required placeholder=" ">
                        <label for="age">Age *</label>
                    </div>
                    
                    <div class="form-group">
                        <select name="ethnicity" id="ethnicity" required>
                            <option value="">Select Ethnicity</option>
                            <option value="Black" <?php echo ($ethnicity == 'Black') ? 'selected' : ''; ?>>Black</option>
                            <option value="Coloured" <?php echo ($ethnicity == 'Coloured') ? 'selected' : ''; ?>>Coloured</option>
                            <option value="Indian" <?php echo ($ethnicity == 'Indian') ? 'selected' : ''; ?>>Indian</option>
                            <option value="White" <?php echo ($ethnicity == 'White') ? 'selected' : ''; ?>>White</option>
                            <option value="Other" <?php echo ($ethnicity == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                        <label for="ethnicity">Ethnicity *</label>
                    </div>
                    
                    <div class="form-group full">
                        <textarea name="physical_address" id="physical_address" required placeholder=" "><?php echo htmlspecialchars($physical_address); ?></textarea>
                        <label for="physical_address">Physical Address *</label>
                    </div>
                </div>
                <button type="submit" class="btn">Update Personal Info</button>
            </form>
        </section>

        <!-- Business Info - UPDATED to use eligibility_results -->
        <section id="business">
            <h3>Business Information</h3>
            <?php if(empty($eligibility_data)): ?>
                <div class="info-note">
                    <p><strong>No business information found.</strong> Complete the eligibility check to automatically populate this section, or enter your business details below.</p>
                </div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="update_business" value="1">
                <div class="form-grid">
                    <div class="form-group full">
                        <input type="text" name="business_name" value="<?php echo htmlspecialchars($eligibility_data['business_name'] ?? ''); ?>" required placeholder=" ">
                        <label>Business Name *</label>
                    </div>
                    <div class="form-group">
                        <input type="text" name="business_reg_number" value="<?php echo htmlspecialchars($eligibility_data['business_reg_number'] ?? ''); ?>" placeholder=" ">
                        <label>Business Registration Number</label>
                    </div>
                    <div class="form-group">
                        <input type="text" name="province" value="<?php echo htmlspecialchars($eligibility_data['province'] ?? ''); ?>" required placeholder=" ">
                        <label>Province *</label>
                    </div>
                    <div class="form-group">
                        <select name="legal_structure" required>
                            <option value="">Select Legal Structure</option>
                            <option value="Private Company (Pty) Ltd" <?php echo ($eligibility_data['legal_structure'] ?? '') == 'Private Company (Pty) Ltd' ? 'selected' : ''; ?>>Private Company (Pty) Ltd</option>
                            <option value="Sole Proprietor" <?php echo ($eligibility_data['legal_structure'] ?? '') == 'Sole Proprietor' ? 'selected' : ''; ?>>Sole Proprietor</option>
                            <option value="Close Corporation (CC)" <?php echo ($eligibility_data['legal_structure'] ?? '') == 'Close Corporation (CC)' ? 'selected' : ''; ?>>Close Corporation (CC)</option>
                            <option value="Cooperative" <?php echo ($eligibility_data['legal_structure'] ?? '') == 'Cooperative' ? 'selected' : ''; ?>>Cooperative</option>
                        </select>
                        <label>Legal Structure *</label>
                    </div>
                    <div class="form-group full">
                        <select name="industry" required>
                            <option value="">Select Industry</option>
                            <option value="Agriculture & Agro-processing" <?php echo ($eligibility_data['industry'] ?? '') == 'Agriculture & Agro-processing' ? 'selected' : ''; ?>>Agriculture & Agro-processing</option>
                            <option value="Manufacturing" <?php echo ($eligibility_data['industry'] ?? '') == 'Manufacturing' ? 'selected' : ''; ?>>Manufacturing</option>
                            <option value="Retail & E-commerce" <?php echo ($eligibility_data['industry'] ?? '') == 'Retail & E-commerce' ? 'selected' : ''; ?>>Retail & E-commerce</option>
                            <option value="Food & Beverage" <?php echo ($eligibility_data['industry'] ?? '') == 'Food & Beverage' ? 'selected' : ''; ?>>Food & Beverage</option>
                            <option value="Technology & Innovation" <?php echo ($eligibility_data['industry'] ?? '') == 'Technology & Innovation' ? 'selected' : ''; ?>>Technology & Innovation</option>
                            <option value="Tourism & Hospitality" <?php echo ($eligibility_data['industry'] ?? '') == 'Tourism & Hospitality' ? 'selected' : ''; ?>>Tourism & Hospitality</option>
                            <option value="Construction" <?php echo ($eligibility_data['industry'] ?? '') == 'Construction' ? 'selected' : ''; ?>>Construction</option>
                            <option value="Green Energy" <?php echo ($eligibility_data['industry'] ?? '') == 'Green Energy' ? 'selected' : ''; ?>>Green Energy</option>
                            <option value="Other" <?php echo ($eligibility_data['industry'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                        <label>Industry *</label>
                    </div>
                </div>
                <button type="submit" class="btn">Update Business Info</button>
            </form>
        </section>

        <!-- Funding - UPDATED to use eligibility_results -->
        <section id="funding">
            <h3>Funding Information</h3>
            <?php if(empty($eligibility_data)): ?>
                <div class="info-note">
                    <p><strong>No funding information found.</strong> Complete the eligibility check to automatically populate this section, or enter your funding details below.</p>
                </div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="update_funding" value="1">
                <div class="form-grid">
                    <div class="form-group full">
                        <input type="text" name="funding_needed" value="<?php echo htmlspecialchars($eligibility_data['funding_needed'] ?? ''); ?>" required placeholder=" ">
                        <label>Funding Needed *</label>
                    </div>
                    <div class="form-group">
                        <select name="operating_years" required>
                            <option value="">Select Operating Years</option>
                            <option value="0" <?php echo ($eligibility_data['operating_years'] ?? '') == '0' ? 'selected' : ''; ?>>Less than 1 year</option>
                            <option value="1" <?php echo ($eligibility_data['operating_years'] ?? '') == '1' ? 'selected' : ''; ?>>1–2 years</option>
                            <option value="3" <?php echo ($eligibility_data['operating_years'] ?? '') == '3' ? 'selected' : ''; ?>>2–5 years</option>
                            <option value="6" <?php echo ($eligibility_data['operating_years'] ?? '') == '6' ? 'selected' : ''; ?>>More than 5 years</option>
                        </select>
                        <label>Operating Years *</label>
                    </div>
                    <div class="form-group">
                        <select name="turnover" required>
                            <option value="">Select Turnover</option>
                            <option value="1" <?php echo ($eligibility_data['turnover'] ?? '') == '1' ? 'selected' : ''; ?>>&lt; R500k</option>
                            <option value="2" <?php echo ($eligibility_data['turnover'] ?? '') == '2' ? 'selected' : ''; ?>>R500k – R2m</option>
                            <option value="3" <?php echo ($eligibility_data['turnover'] ?? '') == '3' ? 'selected' : ''; ?>>R2m – R10m</option>
                            <option value="4" <?php echo ($eligibility_data['turnover'] ?? '') == '4' ? 'selected' : ''; ?>>&gt; R10m</option>
                        </select>
                        <label>Annual Turnover *</label>
                    </div>
                </div>
                <button type="submit" class="btn">Update Funding Info</button>
            </form>
        </section>

        <!-- Change Password - UNCHANGED -->
        <section id="password">
            <h3>Change Password</h3>
            <form method="POST">
                <input type="hidden" name="change_password" value="1">
                <div class="form-grid">
                    <div class="form-group full">
                        <input type="password" name="current_password" required placeholder=" ">
                        <label>Current Password *</label>
                    </div>
                    <div class="form-group full">
                        <input type="password" name="new_password" required placeholder=" ">
                        <label>New Password *</label>
                    </div>
                    <div class="form-group full">
                        <input type="password" name="confirm_password" required placeholder=" ">
                        <label>Confirm New Password *</label>
                    </div>
                </div>
                <button type="submit" class="btn">Update Password</button>
            </form>
        </section>

    </div>
</main>


<footer class="footer">
    © 2025 ELIDZ-STP SMME Funding Assistant. All rights reserved.
</footer>

<script>
const tabs = document.querySelectorAll('.tab-btn');
const sections = document.querySelectorAll('section');

function activateTab(tabName) {
    tabs.forEach(t => t.classList.remove('active'));
    sections.forEach(s => s.classList.remove('active'));
    document.querySelector(`.tab-btn[data-target="${tabName}"]`).classList.add('active');
    document.getElementById(tabName).classList.add('active');
}

tabs.forEach(tab => {
    tab.addEventListener('click', () => activateTab(tab.dataset.target));
});

// Activate correct tab after form submission
activateTab("<?php echo $active_tab; ?>");

// Ensure floating labels work for textarea
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.getElementById('physical_address');
    if (textarea && textarea.value) {
        textarea.dispatchEvent(new Event('input'));
    }
});
</script>
</body>
</html>