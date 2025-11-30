<?php
session_start();
require_once 'config.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Check if user is approved
$user_id = $_SESSION['user_id'];
$status_check = $conn->prepare("SELECT status FROM users WHERE id = ?");
$status_check->bind_param('i', $user_id);
$status_check->execute();
$status_result = $status_check->get_result();
$user_data = $status_result->fetch_assoc();

if ($user_data['status'] !== 'approved' && $_SESSION['role'] !== "admin") {
    header("Location: not_approved.php");
    exit;
}

$search_results = [];
$error = "";
$search_query = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search'])) {
    $search_query = trim($_POST['search_query']);
    $industry = trim($_POST['industry'] ?? '');
    $funding_amount = trim($_POST['funding_amount'] ?? '');
    $province = trim($_POST['province'] ?? '');

    if (empty($search_query)) {
        $error = "Please enter a search term";
    } else {
        // Call AI search function
        $search_results = searchFundingCompaniesAI($search_query, $industry, $funding_amount, $province);
        
        if (empty($search_results)) {
            $error = "No funding companies found. Try different search terms.";
        }
    }
}

// AI-powered search function
function searchFundingCompaniesAI($query, $industry = '', $amount = '', $province = '') {
    $results = [];
    
    // Simulate AI search with predefined data based on keywords
    $all_companies = [
        [
            'name' => 'Small Enterprise Finance Agency (SEFA)',
            'description' => 'Provides financial support to small and medium enterprises',
            'focus' => 'All sectors, Black-owned, Youth-owned, Women-owned',
            'funding_range' => 'R50,000 - R10 million',
            'requirements' => 'Registered business, Business plan, 1+ years operation',
            'website' => 'https://www.sefa.org.za',
            'contact' => '0860 643 757',
            'type' => 'Government Agency'
        ],
        [
            'name' => 'National Empowerment Fund (NEF)',
            'description' => 'Promotes and facilitates black economic participation',
            'focus' => 'Black-owned businesses, Various sectors',
            'funding_range' => 'R250,000 - R75 million',
            'requirements' => '51% Black-owned, Viable business plan',
            'website' => 'https://www.nefcorp.co.za',
            'contact' => '0861 843 633',
            'type' => 'Development Fund'
        ],
        [
            'name' => 'Industrial Development Corporation (IDC)',
            'description' => 'Funds industrial development projects',
            'focus' => 'Manufacturing, Mining, Green Energy, Tourism',
            'funding_range' => 'R1 million - R1 billion+',
            'requirements' => 'Detailed business case, Collateral, Management experience',
            'website' => 'https://www.idc.co.za',
            'contact' => '0860 693 888',
            'type' => 'Development Finance'
        ],
        [
            'name' => 'Technology Innovation Agency (TIA)',
            'description' => 'Supports technology innovation and commercialization',
            'focus' => 'Technology, Innovation, R&D projects',
            'funding_range' => 'R500,000 - R20 million',
            'requirements' => 'Innovative technology, Commercial potential',
            'website' => 'https://www.tia.org.za',
            'contact' => '012 472 2700',
            'type' => 'Technology Fund'
        ],
        [
            'name' => 'Jobs Fund',
            'description' => 'Partnerships that create significant employment',
            'focus' => 'Job creation projects, All sectors',
            'funding_range' => 'R5 million - R200 million',
            'requirements' => 'Job creation plan, Co-funding, Sustainable model',
            'website' => 'https://www.jobsfund.org.za',
            'contact' => '012 406 9000',
            'type' => 'Government Fund'
        ],
        [
            'name' => 'AgriSA Development Trust',
            'description' => 'Supports agricultural development and transformation',
            'focus' => 'Agriculture, Agro-processing, Farming',
            'funding_range' => 'R100,000 - R5 million',
            'requirements' => 'Agricultural project, Land access, Market access',
            'website' => 'https://www.agrisa.co.za',
            'contact' => '012 643 3400',
            'type' => 'Sector Fund'
        ],
        [
            'name' => 'Tourism Transformation Fund',
            'description' => 'Funds tourism enterprises and infrastructure',
            'focus' => 'Tourism, Hospitality, Travel',
            'funding_range' => 'R250,000 - R10 million',
            'requirements' => 'Tourism business, B-BBEE compliant',
            'website' => 'https://www.tourismfund.co.za',
            'contact' => '0860 868 747',
            'type' => 'Sector Fund'
        ],
        [
            'name' => 'Green Fund',
            'description' => 'Supports green economy initiatives',
            'focus' => 'Renewable energy, Waste management, Water conservation',
            'funding_range' => 'R1 million - R50 million',
            'requirements' => 'Environmental benefits, Sustainability',
            'website' => 'https://www.environment.gov.za',
            'contact' => '012 399 9000',
            'type' => 'Environmental Fund'
        ]
    ];

    // Filter based on search query and filters
    $query = strtolower($query);
    $industry = strtolower($industry);
    $province = strtolower($province);

    foreach ($all_companies as $company) {
        $match = false;
        
        // Check search query match
        if (strpos(strtolower($company['name']), $query) !== false ||
            strpos(strtolower($company['description']), $query) !== false ||
            strpos(strtolower($company['focus']), $query) !== false) {
            $match = true;
        }
        
        // Apply filters
        if ($industry && strpos(strtolower($company['focus']), $industry) === false) {
            $match = false;
        }
        
        if ($province && $company['type'] === 'Government Agency') {
            // Government agencies work nationwide
            $match = $match && true;
        }

        if ($match) {
            $results[] = $company;
        }
    }

    // Limit results
    return array_slice($results, 0, 10);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Funding Companies - AI Search</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f9fa;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
        }
        .search-form {
            background: #e7f3ff;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #0a87ff;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        .search-button {
            background: #0a87ff;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
        }
        .search-button:hover {
            background: #0066cc;
        }
        .results-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        .company-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            background: white;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .company-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
        }
        .company-name {
            color: #0a87ff;
            font-size: 1.3em;
            margin-bottom: 10px;
            font-weight: bold;
        }
        .company-type {
            background: #e7f3ff;
            color: #0a87ff;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            display: inline-block;
            margin-bottom: 10px;
        }
        .company-description {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        .company-details {
            font-size: 0.9em;
            color: #555;
        }
        .company-details div {
            margin-bottom: 8px;
        }
        .company-contact {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-top: 15px;
            font-size: 0.9em;
        }
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .nav-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .nav-button {
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .nav-button:hover {
            background: #545b62;
        }
        .nav-button.primary {
            background: #0a87ff;
        }
        .nav-button.primary:hover {
            background: #0066cc;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav-buttons">
            <a href="dashboard.php" class="nav-button">← Dashboard</a>
            <a href="eligibility_check.php" class="nav-button primary">Check Eligibility</a>
        </div>

        <h1>🔍 AI-Powered Funding Company Search</h1>
        <p style="text-align: center; color: #666; margin-bottom: 30px;">
            Find the perfect funding partners for your business using our intelligent search
        </p>

        <div class="search-form">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="search_query">What type of funding are you looking for?</label>
                    <input type="text" id="search_query" name="search_query" 
                           placeholder="e.g., agriculture funding, technology startup, manufacturing loan..." 
                           value="<?php echo htmlspecialchars($search_query); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="industry">Industry/Sector</label>
                        <select id="industry" name="industry">
                            <option value="">Any Industry</option>
                            <option value="agriculture" <?php echo (isset($_POST['industry']) && $_POST['industry'] == 'agriculture') ? 'selected' : ''; ?>>Agriculture</option>
                            <option value="technology" <?php echo (isset($_POST['industry']) && $_POST['industry'] == 'technology') ? 'selected' : ''; ?>>Technology</option>
                            <option value="manufacturing" <?php echo (isset($_POST['industry']) && $_POST['industry'] == 'manufacturing') ? 'selected' : ''; ?>>Manufacturing</option>
                            <option value="tourism" <?php echo (isset($_POST['industry']) && $_POST['industry'] == 'tourism') ? 'selected' : ''; ?>>Tourism</option>
                            <option value="construction" <?php echo (isset($_POST['industry']) && $_POST['industry'] == 'construction') ? 'selected' : ''; ?>>Construction</option>
                            <option value="retail" <?php echo (isset($_POST['industry']) && $_POST['industry'] == 'retail') ? 'selected' : ''; ?>>Retail</option>
                            <option value="energy" <?php echo (isset($_POST['industry']) && $_POST['industry'] == 'energy') ? 'selected' : ''; ?>>Green Energy</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="funding_amount">Funding Amount Needed</label>
                        <select id="funding_amount" name="funding_amount">
                            <option value="">Any Amount</option>
                            <option value="small" <?php echo (isset($_POST['funding_amount']) && $_POST['funding_amount'] == 'small') ? 'selected' : ''; ?>>Under R500,000</option>
                            <option value="medium" <?php echo (isset($_POST['funding_amount']) && $_POST['funding_amount'] == 'medium') ? 'selected' : ''; ?>>R500,000 - R2 million</option>
                            <option value="large" <?php echo (isset($_POST['funding_amount']) && $_POST['funding_amount'] == 'large') ? 'selected' : ''; ?>>R2 million - R10 million</option>
                            <option value="enterprise" <?php echo (isset($_POST['funding_amount']) && $_POST['funding_amount'] == 'enterprise') ? 'selected' : ''; ?>>Over R10 million</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="province">Province</label>
                        <select id="province" name="province">
                            <option value="">All Provinces</option>
                            <option value="eastern cape" <?php echo (isset($_POST['province']) && $_POST['province'] == 'eastern cape') ? 'selected' : ''; ?>>Eastern Cape</option>
                            <option value="free state" <?php echo (isset($_POST['province']) && $_POST['province'] == 'free state') ? 'selected' : ''; ?>>Free State</option>
                            <option value="gauteng" <?php echo (isset($_POST['province']) && $_POST['province'] == 'gauteng') ? 'selected' : ''; ?>>Gauteng</option>
                            <option value="kwazulu-natal" <?php echo (isset($_POST['province']) && $_POST['province'] == 'kwazulu-natal') ? 'selected' : ''; ?>>KwaZulu-Natal</option>
                            <option value="limpopo" <?php echo (isset($_POST['province']) && $_POST['province'] == 'limpopo') ? 'selected' : ''; ?>>Limpopo</option>
                            <option value="mpumalanga" <?php echo (isset($_POST['province']) && $_POST['province'] == 'mpumalanga') ? 'selected' : ''; ?>>Mpumalanga</option>
                            <option value="northern cape" <?php echo (isset($_POST['province']) && $_POST['province'] == 'northern cape') ? 'selected' : ''; ?>>Northern Cape</option>
                            <option value="north west" <?php echo (isset($_POST['province']) && $_POST['province'] == 'north west') ? 'selected' : ''; ?>>North West</option>
                            <option value="western cape" <?php echo (isset($_POST['province']) && $_POST['province'] == 'western cape') ? 'selected' : ''; ?>>Western Cape</option>
                        </select>
                    </div>
                </div>

                <button type="submit" name="search" class="search-button">
                    🔍 Search Funding Companies
                </button>
            </form>
        </div>

        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (!empty($search_results)): ?>
            <h2>🎯 Found <?php echo count($search_results); ?> Funding Companies</h2>
            <div class="results-grid">
                <?php foreach ($search_results as $company): ?>
                    <div class="company-card">
                        <div class="company-name"><?php echo htmlspecialchars($company['name']); ?></div>
                        <div class="company-type"><?php echo htmlspecialchars($company['type']); ?></div>
                        <div class="company-description"><?php echo htmlspecialchars($company['description']); ?></div>
                        
                        <div class="company-details">
                            <div><strong>Focus Areas:</strong> <?php echo htmlspecialchars($company['focus']); ?></div>
                            <div><strong>Funding Range:</strong> <?php echo htmlspecialchars($company['funding_range']); ?></div>
                            <div><strong>Requirements:</strong> <?php echo htmlspecialchars($company['requirements']); ?></div>
                        </div>
                        
                        <div class="company-contact">
                            <div><strong>Website:</strong> <a href="<?php echo htmlspecialchars($company['website']); ?>" target="_blank">Visit Website</a></div>
                            <div><strong>Contact:</strong> <?php echo htmlspecialchars($company['contact']); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif ($_SERVER["REQUEST_METHOD"] == "POST" && empty($error)): ?>
            <div class="error-message">
                No funding companies found matching your criteria. Try broadening your search terms.
            </div>
        <?php endif; ?>
    </div>
</body>
</html>