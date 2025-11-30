<?php
require_once 'config.php';

// Get funder ID from URL
$funder_id = $_GET['funder_id'] ?? 0;
$smme_application_id = $_GET['app_id'] ?? 0;

if (!$funder_id || !$smme_application_id) {
    die("Invalid request");
}

// Get funder details and SMME application
$funder_sql = "SELECT * FROM funders WHERE id = ?";
$funder_stmt = $conn->prepare($funder_sql);
$funder_stmt->bind_param("i", $funder_id);
$funder_stmt->execute();
$funder = $funder_stmt->get_result()->fetch_assoc();

$app_sql = "SELECT * FROM smme_applications WHERE id = ?";
$app_stmt = $conn->prepare($app_sql);
$app_stmt->bind_param("i", $smme_application_id);
$app_stmt->execute();
$smme_application = $app_stmt->get_result()->fetch_assoc();

if (!$funder || !$smme_application) {
    die("Application or funder not found");
}

// Handle form submission based on funder type
if ($_POST) {
    $funder_name = strtolower(str_replace(' ', '_', preg_replace('/[^a-zA-Z0-9]/', '', $funder['name'])));
    
    switch($funder_name) {
        case 'sefa':
            submitSefaApplication($conn, $smme_application_id, $funder_id, $smme_application, $_POST);
            break;
        case 'nyda':
            submitNydaApplication($conn, $smme_application_id, $funder_id, $smme_application, $_POST);
            break;
        case 'idc':
            submitIdcApplication($conn, $smme_application_id, $funder_id, $smme_application, $_POST);
            break;
        case 'nef':
            submitNefApplication($conn, $smme_application_id, $funder_id, $smme_application, $_POST);
            break;
        default:
            submitGenericApplication($conn, $smme_application_id, $funder_id, $smme_application, $_POST);
    }
    
    header("Location: status.php?app_id=" . $smme_application_id);
    exit;
}

// Display the appropriate form based on funder
displayFunderForm($funder, $smme_application);

// Function to display appropriate form
function displayFunderForm($funder, $smme_application) {
    $funder_name = strtolower(str_replace(' ', '_', preg_replace('/[^a-zA-Z0-9]/', '', $funder['name'])));
    
    switch($funder_name) {
        case 'sefa':
            displaySefaForm($funder, $smme_application);
            break;
        case 'nyda':
            displayNydaForm($funder, $smme_application);
            break;
        case 'idc':
            displayIdcForm($funder, $smme_application);
            break;
        case 'nef':
            displayNefForm($funder, $smme_application);
            break;
        default:
            displayGenericForm($funder, $smme_application);
    }
}

// SEFA Form (Government funding - comprehensive)
function displaySefaForm($funder, $smme_application) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Apply to <?php echo $funder['name']; ?></title>
        <style><?php include 'styles.css'; ?></style>
    </head>
    <body>
        <div class="container">
            <h1>📨 Apply to <?php echo htmlspecialchars($funder['name']); ?></h1>
            <p class="funder-description"><?php echo htmlspecialchars($funder['description']); ?></p>
            
            <div class="auto-fill-note">
                ✅ <strong>Auto-filled fields:</strong> Some fields have been pre-filled with your previous application data.
            </div>
            
            <form method="POST">
                <h3>Business Information</h3>
                
                <div class="form-group">
                    <label>Business Name *</label>
                    <input type="text" name="business_name" value="<?php echo htmlspecialchars($smme_application['business_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Contact Person *</label>
                    <input type="text" name="contact_person" value="<?php echo htmlspecialchars($smme_application['contact_person'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($smme_application['contact_email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($smme_application['contact_phone']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Business Description *</label>
                    <textarea name="business_description" required><?php echo htmlspecialchars($smme_application['business_description']); ?></textarea>
                </div>
                
                <h3>Funding Request</h3>
                
                <div class="form-group">
                    <label>Funding Amount Requested (ZAR) *</label>
                    <input type="number" name="funding_amount" value="<?php echo htmlspecialchars($smme_application['funding_amount_needed']); ?>" 
                           min="5000" max="5000000" required>
                    <small>SEFA funding range: R5,000 - R5,000,000</small>
                </div>
                
                <div class="form-group">
                    <label>Purpose of Funding *</label>
                    <textarea name="funding_purpose" placeholder="Explain what you will use the funding for (working capital, equipment, expansion, etc.)..." required></textarea>
                </div>
                
                <h3>Business Details</h3>
                
                <div class="form-group">
                    <label>Business Age *</label>
                    <select name="business_age" required>
                        <option value="">Select business age</option>
                        <option value="6-12 months">6-12 months</option>
                        <option value="1-2 years">1-2 years</option>
                        <option value="2-5 years">2-5 years</option>
                        <option value="5+ years">5+ years</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Number of Employees *</label>
                    <select name="employees" required>
                        <option value="">Select number of employees</option>
                        <option value="1-5">1-5 employees</option>
                        <option value="6-10">6-10 employees</option>
                        <option value="11-50">11-50 employees</option>
                        <option value="51+">51+ employees</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Annual Turnover (ZAR) *</label>
                    <select name="annual_turnover" required>
                        <option value="">Select annual turnover</option>
                        <option value="0-500000">R0 - R500,000</option>
                        <option value="500001-1000000">R500,001 - R1,000,000</option>
                        <option value="1000001-5000000">R1,000,001 - R5,000,000</option>
                        <option value="5000001+">R5,000,001+</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Business Registration Number *</label>
                    <input type="text" name="business_registration" placeholder="e.g., 2023/123456/07" required>
                </div>
                
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" name="tax_compliant" required>
                        I confirm that my business is tax compliant with SARS
                    </label>
                </div>
                
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" name="bank_statements_provided" required>
                        I can provide 6 months of bank statements
                    </label>
                </div>
                
                <button type="submit">🚀 Submit to SEFA</button>
            </form>
        </div>
    </body>
    </html>
    <?php
}

// NYDA Form (Youth-focused)
function displayNydaForm($funder, $smme_application) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Apply to <?php echo $funder['name']; ?></title>
        <style><?php include 'styles.css'; ?></style>
    </head>
    <body>
        <div class="container">
            <h1>🎓 Apply to <?php echo htmlspecialchars($funder['name']); ?></h1>
            <p class="funder-description"><?php echo htmlspecialchars($funder['description']); ?></p>
            
            <div class="auto-fill-note">
                ✅ <strong>Youth Opportunity:</strong> NYDA specifically supports entrepreneurs aged 18-35.
            </div>
            
            <form method="POST">
                <h3>Personal Information</h3>
                
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="contact_person" value="<?php echo htmlspecialchars($smme_application['contact_person'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Age *</label>
                    <input type="number" name="age" min="18" max="35" required>
                    <small>Must be between 18-35 years old</small>
                </div>
                
                <div class="form-group">
                    <label>ID Number *</label>
                    <input type="text" name="id_number" pattern="[0-9]{13}" required>
                </div>
                
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($smme_application['contact_email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($smme_application['contact_phone']); ?>" required>
                </div>
                
                <h3>Business Information</h3>
                
                <div class="form-group">
                    <label>Business Name *</label>
                    <input type="text" name="business_name" value="<?php echo htmlspecialchars($smme_application['business_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Business Description *</label>
                    <textarea name="business_description" required><?php echo htmlspecialchars($smme_application['business_description']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Your Business Idea *</label>
                    <textarea name="business_idea" placeholder="Describe your business idea and why it's innovative..." required></textarea>
                </div>
                
                <h3>Funding Request</h3>
                
                <div class="form-group">
                    <label>Funding Amount Needed (ZAR) *</label>
                    <input type="number" name="funding_amount" value="<?php echo htmlspecialchars($smme_application['funding_amount_needed']); ?>" 
                           min="1000" max="200000" required>
                    <small>NYDA funding range: R1,000 - R200,000</small>
                </div>
                
                <div class="form-group">
                    <label>How will you use the funding? *</label>
                    <textarea name="funding_purpose" placeholder="Be specific about how the funds will help your business..." required></textarea>
                </div>
                
                <h3>Education & Experience</h3>
                
                <div class="form-group">
                    <label>Education Background</label>
                    <input type="text" name="education_background" placeholder="e.g., Matric, Diploma in Business, etc.">
                </div>
                
                <div class="form-group">
                    <label>Previous Business Experience</label>
                    <textarea name="previous_business_experience" placeholder="Describe any previous business experience or training..."></textarea>
                </div>
                
                <button type="submit">🎓 Submit to NYDA</button>
            </form>
        </div>
    </body>
    </html>
    <?php
}

// IDC Form (Industrial/Manufacturing focused)
function displayIdcForm($funder, $smme_application) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Apply to <?php echo $funder['name']; ?></title>
        <style><?php include 'styles.css'; ?></style>
    </head>
    <body>
        <div class="container">
            <h1>🏭 Apply to <?php echo htmlspecialchars($funder['name']); ?></h1>
            <p class="funder-description"><?php echo htmlspecialchars($funder['description']); ?></p>
            
            <div class="auto-fill-note">
                🏭 <strong>Industrial Focus:</strong> IDC supports manufacturing, industrial, and agro-processing businesses.
            </div>
            
            <form method="POST">
                <h3>Business Information</h3>
                
                <div class="form-group">
                    <label>Business Name *</label>
                    <input type="text" name="business_name" value="<?php echo htmlspecialchars($smme_application['business_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Contact Person *</label>
                    <input type="text" name="contact_person" value="<?php echo htmlspecialchars($smme_application['contact_person'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($smme_application['contact_email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($smme_application['contact_phone']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Business Description *</label>
                    <textarea name="business_description" required><?php echo htmlspecialchars($smme_application['business_description']); ?></textarea>
                </div>
                
                <h3>Project Details</h3>
                
                <div class="form-group">
                    <label>Funding Amount Requested (ZAR) *</label>
                    <input type="number" name="funding_amount" value="<?php echo htmlspecialchars($smme_application['funding_amount_needed']); ?>" 
                           min="100000" max="50000000" required>
                    <small>IDC funding range: R100,000 - R50,000,000</small>
                </div>
                
                <div class="form-group">
                    <label>Project Description *</label>
                    <textarea name="project_description" placeholder="Detailed description of your industrial/manufacturing project..." required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Industry Sector *</label>
                    <select name="industry_sector" required>
                        <option value="">Select sector</option>
                        <option value="manufacturing">Manufacturing</option>
                        <option value="agro_processing">Agro-processing</option>
                        <option value="industrial">Industrial</option>
                        <option value="mining">Mining</option>
                        <option value="chemicals">Chemicals</option>
                        <option value="renewable_energy">Renewable Energy</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Manufacturing Capacity</label>
                    <textarea name="manufacturing_capacity" placeholder="Describe your manufacturing capacity, equipment, and facilities..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Export Potential</label>
                    <textarea name="export_potential" placeholder="Describe any export opportunities or international market potential..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Estimated Job Creation *</label>
                    <input type="number" name="job_creation_estimate" min="1" required>
                </div>
                
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" name="financial_statements_provided" required>
                        I can provide audited financial statements
                    </label>
                </div>
                
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" name="business_plan_provided" required>
                        I have a comprehensive business plan
                    </label>
                </div>
                
                <button type="submit">🏭 Submit to IDC</button>
            </form>
        </div>
    </body>
    </html>
    <?php
}

// NEF Form (Black-owned business focus)
function displayNefForm($funder, $smme_application) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Apply to <?php echo $funder['name']; ?></title>
        <style><?php include 'styles.css'; ?></style>
    </head>
    <body>
        <div class="container">
            <h1>⚫ Apply to <?php echo htmlspecialchars($funder['name']); ?></h1>
            <p class="funder-description"><?php echo htmlspecialchars($funder['description']); ?></p>
            
            <div class="auto-fill-note">
                ⚫ <strong>Black Empowerment:</strong> NEF supports black-owned businesses and promotes economic transformation.
            </div>
            
            <form method="POST">
                <h3>Personal & Business Information</h3>
                
                <div class="form-group">
                    <label>Business Name *</label>
                    <input type="text" name="business_name" value="<?php echo htmlspecialchars($smme_application['business_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Contact Person *</label>
                    <input type="text" name="contact_person" value="<?php echo htmlspecialchars($smme_application['contact_person'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>ID Number *</label>
                    <input type="text" name="id_number" pattern="[0-9]{13}" required>
                </div>
                
                <div class="form-group">
                    <label>Black Ownership Percentage *</label>
                    <input type="number" name="black_ownership_percentage" min="51" max="100" required>
                    <small>Must be at least 51% black-owned</small>
                </div>
                
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($smme_application['contact_email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($smme_application['contact_phone']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Business Description *</label>
                    <textarea name="business_description" required><?php echo htmlspecialchars($smme_application['business_description']); ?></textarea>
                </div>
                
                <h3>Funding Request</h3>
                
                <div class="form-group">
                    <label>Funding Amount Requested (ZAR) *</label>
                    <input type="number" name="funding_amount" value="<?php echo htmlspecialchars($smme_application['funding_amount_needed']); ?>" 
                           min="50000" max="7500000" required>
                    <small>NEF funding range: R50,000 - R7,500,000</small>
                </div>
                
                <div class="form-group">
                    <label>Purpose of Funding *</label>
                    <textarea name="funding_purpose" placeholder="How will this funding support your business growth and black economic empowerment?" required></textarea>
                </div>
                
                <h3>Empowerment Information</h3>
                
                <div class="form-group">
                    <label>B-BBEE Level</label>
                    <select name="bbbee_level">
                        <option value="">Select B-BBEE level</option>
                        <option value="1">Level 1</option>
                        <option value="2">Level 2</option>
                        <option value="3">Level 3</option>
                        <option value="4">Level 4</option>
                        <option value="5">Level 5</option>
                        <option value="6">Level 6</option>
                        <option value="7">Level 7</option>
                        <option value="8">Level 8</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Empowerment Impact *</label>
                    <textarea name="empowerment_impact" placeholder="How does your business contribute to black economic empowerment and transformation?" required></textarea>
                </div>
                
                <button type="submit">⚫ Submit to NEF</button>
            </form>
        </div>
    </body>
    </html>
    <?php
}

// Add similar functions for other funders...

// Submission functions
function submitSefaApplication($conn, $smme_application_id, $funder_id, $smme_application, $post) {
    $sql = "INSERT INTO sefa_applications 
            (smme_application_id, business_name, contact_person, email, phone, business_description, 
             funding_amount, funding_purpose, business_age, employees, annual_turnover, 
             business_registration, tax_compliant, bank_statements_provided, status, submitted_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted', NOW())";
    
    $stmt = $conn->prepare($sql);
    $tax_compliant = isset($post['tax_compliant']) ? 1 : 0;
    $bank_statements = isset($post['bank_statements_provided']) ? 1 : 0;
    
    $stmt->bind_param("isssssdsssssii", 
        $smme_application_id,
        $post['business_name'],
        $post['contact_person'],
        $post['email'],
        $post['phone'],
        $post['business_description'],
        $post['funding_amount'],
        $post['funding_purpose'],
        $post['business_age'],
        $post['employees'],
        $post['annual_turnover'],
        $post['business_registration'],
        $tax_compliant,
        $bank_statements
    );
    
    return $stmt->execute();
}

function submitNydaApplication($conn, $smme_application_id, $funder_id, $smme_application, $post) {
    $sql = "INSERT INTO nyda_applications 
            (smme_application_id, business_name, contact_person, email, phone, age, id_number,
             business_description, funding_amount, funding_purpose, business_idea,
             education_background, previous_business_experience, status, submitted_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted', NOW())";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssisssdssss", 
        $smme_application_id,
        $post['business_name'],
        $post['contact_person'],
        $post['email'],
        $post['phone'],
        $post['age'],
        $post['id_number'],
        $post['business_description'],
        $post['funding_amount'],
        $post['funding_purpose'],
        $post['business_idea'],
        $post['education_background'],
        $post['previous_business_experience']
    );
    
    return $stmt->execute();
}

// Add similar submission functions for other funders...
?>