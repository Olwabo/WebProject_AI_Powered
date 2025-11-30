<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';

// Check if this is a form submission redirect
$showResults = isset($_GET['success']) && $_GET['success'] == 1;

// Get the eligibility ID from session or URL
$eligibility_id = $_SESSION['last_eligibility_id'] ?? $_GET['eligibility_id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Your Funding Eligibility | Instant AI Scan</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Your existing CSS styles remain the same */
        :root {
            --primary: #0a87ff;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --light: #f8fbff;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #f0f7ff 0%, #e6f3ff 100%);
            min-height: 100vh;
            color: #222;
            position: relative;
        }
        
        /* User Info Styles */
        .user-info {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255,255,255,0.95);
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            color: var(--primary);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            z-index: 1000;
            border: 2px solid var(--primary);
        }
        .user-info a {
            color: var(--primary);
            text-decoration: none;
            margin-left: 10px;
            padding: 4px 8px;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .user-info a:hover {
            background: var(--primary);
            color: white;
        }

        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        h1 {
            font-size: 2.4rem;
            color: #1a1a1a;
            margin-bottom: 12px;
        }
        .subtitle {
            color: #555;
            font-size: 1.1rem;
        }

        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .top-section {
            background: linear-gradient(120deg, var(--primary), #0066cc);
            color: white;
            padding: 40px;
            text-align: center;
            position: relative;
        }
        .pie-container {
            width: 220px;
            height: 220px;
            margin: 0 auto 20px;
        }
        .score {
            font-size: 3.5rem;
            font-weight: bold;
        }
        .score-label {
            font-size: 1.3rem;
            opacity: 0.9;
        }

        .form-section {
            padding: 40px;
        }
        .question-group {
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 1px solid #eee;
        }
        .question-group:last-child { border-bottom: none; }
        .group-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .group-title::before {
            content: "";
            width: 8px;
            height: 8px;
            background: var(--primary);
            border-radius: 50%;
        }

        label {
            display: block;
            margin: 14px 0 8px;
            font-weight: 600;
            color: #333;
        }
        input[type="text"], input[type="number"], select {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #ddd;
            border-radius: 12px;
            font-size: 1rem;
            transition: border 0.3s;
        }
        input:focus, select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(10,135,255,0.15);
        }
        .radio-group, .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-top: 10px;
        }
        .radio-item, .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
        }

        .btn {
            background: var(--primary);
            color: white;
            padding: 16px 40px;
            border: none;
            border-radius: 12px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        .btn:hover { background: #0066cc; transform: translateY(-2px); }

        .result {
            margin-top: 30px;
            padding: 25px;
            border-radius: 16px;
            text-align: center;
            font-size: 1.3rem;
            font-weight: 600;
            display: none;
        }
        .eligible { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
        .borderline { background: #fff3cd; color: #856404; border: 2px solid #ffeaa7; }
        .not-eligible { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }

        /* Results Section */
        #resultsSection {
            display: none;
            margin-top: 40px;
        }
        .matches-container {
            display: grid;
            gap: 20px;
            margin-top: 20px;
        }
        .funder-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border-left: 5px solid var(--primary);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .funder-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        .funder-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .funder-name {
            font-size: 1.4rem;
            font-weight: 700;
            color: #1a1a1a;
        }
        .match-score {
            background: var(--primary);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
        }
        .funder-details {
            margin-bottom: 15px;
        }
        .funding-range {
            font-weight: 600;
            color: #555;
            margin-bottom: 10px;
        }
        .description {
            color: #666;
            line-height: 1.5;
            margin-bottom: 15px;
        }
        .match-reasons {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-top: 15px;
        }
        .match-reasons h4 {
            margin-bottom: 10px;
            color: #333;
        }
        .reason-list {
            list-style: none;
        }
        .reason-list li {
            padding: 5px 0;
            display: flex;
            align-items: center;
        }
        .reason-list li:before {
            content: "✓";
            color: var(--success);
            font-weight: bold;
            margin-right: 10px;
        }

        /* Apply Button Styles */
        .apply-btn {
            background: var(--success);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 15px;
            transition: all 0.3s;
            font-size: 1rem;
        }
        .apply-btn:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }
        .applied-badge {
            background: var(--warning);
            color: white;
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 15px;
            display: inline-block;
        }

        /* Match level colors */
        .high-match { border-left-color: var(--success); }
        .medium-match { border-left-color: var(--warning); }
        .low-match { border-left-color: var(--danger); }

        @media (max-width: 768px) {
            h1 { font-size: 2rem; }
            .top-section { padding: 30px 20px; }
            .form-section { padding: 30px 20px; }
            .pie-container { width: 180px; height: 180px; }
            .score { font-size: 2.8rem; }
            .user-info {
                position: relative;
                top: 0;
                right: 0;
                margin-bottom: 20px;
                text-align: center;
            }
            .funder-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>
<body>



<div class="container">
    <div class="header">
        <h1>Check Your Funding Eligibility</h1>
        <p class="subtitle">Answer a few quick questions - our AI instantly calculates your chances</p>
    </div>

    <!-- Form Section - Always shown first -->
    <div id="formSection">
        <div class="card">
            <!-- Top: Live Pie Chart -->
            <div class="top-section">
                <div class="pie-container">
                    <canvas id="eligibilityChart"></canvas>
                </div>
                <div class="score" id="scoreDisplay">0%</div>
                <div class="score-label">Eligibility Score</div>
            </div>

            <!-- Form -->
            <div class="form-section">
                <form id="eligibilityForm" method="POST" action="save_eligibility.php">
                    <!-- Hidden user_id field -->
                    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">

                    <!-- 1. Business Identity -->
                    <div class="question-group">
                        <div class="group-title">1. Business Identity & Legal Status</div>
                        
                        <label>1. Business Name</label>
                        <input type="text" id="business_name" name="business_name" placeholder="e.g. ABC Enterprises Pty Ltd" required>
                        
                        <label>2. Business Registration Number (CIPC / CK)</label>
                        <input type="text" id="regNumber" name="regNumber" placeholder="e.g. 2015/123456/07">

                        <label>3. Registered with CIPC?</label>
                        <div class="radio-group">
                            <div class="radio-item"><input type="radio" name="cipc" value="yes"> Yes</div>
                            <div class="radio-item"><input type="radio" name="cipc" value="no"> No</div>
                        </div>

                        <label>4. Legal Structure</label>
                        <select id="legalStructure" name="legalStructure">
                            <option value="">Select...</option>
                            <option>Private Company (Pty) Ltd</option>
                            <option>Sole Proprietor</option>
                            <option>Close Corporation (CC)</option>
                            <option>Cooperative</option>
                        </select>

                        <label>5. How long operational?</label>
                        <select id="operatingYears" name="operatingYears">
                            <option value="">Select...</option>
                            <option value="0">Less than 1 year</option>
                            <option value="1">1–2 years</option>
                            <option value="3">2–5 years</option>
                            <option value="6">More than 5 years</option>
                        </select>
                    </div>

                    <!-- 2. Sector -->
                    <div class="question-group">
                        <div class="group-title">2. Sector & Location</div>
                        <label>6. Primary Industry</label>
                        <select id="industry" name="industry">
                            <option value="">Select industry...</option>
                            <option>Agriculture & Agro-processing</option>
                            <option>Manufacturing</option>
                            <option>Retail & E-commerce</option>
                            <option>Food & Beverage</option>
                            <option>Technology & Innovation</option>
                            <option>Tourism & Hospitality</option>
                            <option>Construction</option>
                            <option>Green Energy</option>
                            <option>Other</option>
                        </select>

                        <label>7. Province</label>
                        <select id="province" name="province">
                            <option value="">Select province...</option>
                            <option>Gauteng</option><option>Western Cape</option><option>KwaZulu-Natal</option>
                            <option>Eastern Cape</option><option>Free State</option><option>Limpopo</option>
                            <option>Mpumalanga</option><option>Northern Cape</option><option>North West</option>
                        </select>
                    </div>

                    <!-- 3. Ownership -->
                    <div class="question-group">
                        <div class="group-title">3. Ownership & Demographics (Boosts Score)</div>
                        <label>8. Who owns the business? (Select all that apply)</label>
                        <div class="checkbox-group">
                            <div class="checkbox-item"><input type="checkbox" id="youth" name="youth"> Youth-owned (&lt;35)</div>
                            <div class="checkbox-item"><input type="checkbox" id="women" name="women"> Women-owned</div>
                            <div class="checkbox-item"><input type="checkbox" id="black" name="black"> Black-owned</div>
                            <div class="checkbox-item"><input type="checkbox" id="disabled" name="disabled"> Disabled-owned</div>
                        </div>
                    </div>

                    <!-- 4. Financials -->
                    <div class="question-group">
                        <div class="group-title">4. Financial Information</div>
                        <label>9. Annual Turnover (last 12 months)</label>
                        <select id="turnover" name="turnover">
                            <option value="0">Select...</option>
                            <option value="1">&lt; R500k</option>
                            <option value="2">R500k – R2m</option>
                            <option value="3">R2m – R10m</option>
                            <option value="4">&gt; R10m</option>
                        </select>

                        <label>10. Funding Needed</label>
                        <input type="text" id="fundingNeeded" name="fundingNeeded" placeholder="e.g. R250,000">

                        <label>11. Business bank account?</label>
                        <div class="radio-group">
                            <div class="radio-item"><input type="radio" name="bank" value="yes"> Yes</div>
                            <div class="radio-item"><input type="radio" name="bank" value="no"> No</div>
                        </div>
                    </div>

                    <!-- 5. Operations -->
                    <div class="question-group">
                        <div class="group-title">5. Operations & Compliance</div>
                        
                        <label>12. Taxes up to date with SARS?</label>
                        <div class="radio-group">
                            <div class="radio-item"><input type="radio" name="taxes" value="yes"> Yes</div>
                            <div class="radio-item"><input type="radio" name="taxes" value="no"> No</div>
                        </div>
                    </div>

                    <!-- 6. Purpose -->
                    <div class="question-group">
                        <div class="group-title">6. Funding Purpose</div>
                        <label>13. What will the funds be used for?</label>
                        <div class="checkbox-group">
                            <div class="checkbox-item"><input type="checkbox" id="workingCap" name="workingCap"> Working Capital</div>
                            <div class="checkbox-item"><input type="checkbox" id="equipment" name="equipment"> Equipment</div>
                            <div class="checkbox-item"><input type="checkbox" id="expansion" name="expansion"> Expansion</div>
                            <div class="checkbox-item"><input type="checkbox" id="stock" name="stock"> Stock</div>
                        </div>
                    </div>

                    <!-- Hidden field for score -->
                    <input type="hidden" id="eligibilityScore" name="eligibilityScore" value="0">

                    <button type="button" class="btn" onclick="submitForm()">
                        Check Funding Matches
                    </button>

                    <div id="result" class="result"></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Results Section - Hidden by default -->
    <div id="resultsSection">
        <div class="card">
            <div class="form-section">
                <h2 style="text-align: center; margin-bottom: 30px; color: var(--primary);">Your Funding Matches</h2>
                <div id="overallScore" style="text-align: center; font-size: 1.2rem; margin-bottom: 30px;"></div>
                <div class="matches-container" id="matchesContainer">
                    <!-- Funder matches will be displayed here -->
                </div>
                <button type="button" class="btn" onclick="showForm()" style="background: #6c757d; margin-top: 30px;">
                    Check Another Business
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Pass PHP data to JavaScript
const ELIGIBILITY_ID = <?php echo $eligibility_id; ?>;
const USER_ID = <?php echo $user_id; ?>;

const ctx = document.getElementById('eligibilityChart').getContext('2d');
let chart = new Chart(ctx, {
    type: 'doughnut',
    data: {
        datasets: [{
            data: [0, 100],
            backgroundColor: ['#0a87ff', '#e0e0e0'],
            borderWidth: 0,
            cutout: '80%'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        animation: { duration: 1200 }
    }
});

let currentScore = 0;
let appliedFunders = new Set();
let userFormData = null;

function calculateEligibility() {
    let score = 0;
    const maxScore = 100;

    // 1. Registration & Structure
    if (document.querySelector('input[name="cipc"]:checked')?.value === "yes") score += 15;
    if (document.getElementById('regNumber').value.trim() !== '') score += 10;
    if (document.getElementById('legalStructure').value) score += 10;
    if (parseInt(document.getElementById('operatingYears').value || 0) >= 1) score += 15;

    // 2. Demographics (big boost)
    if (document.getElementById('youth').checked) score += 12;
    if (document.getElementById('women').checked) score += 15;
    if (document.getElementById('black').checked) score += 18;

    // 3. Financials
    const turnoverVal = parseInt(document.getElementById('turnover').value || 0);
    if (turnoverVal >= 2) score += 12;
    if (document.querySelector('input[name="bank"]:checked')?.value === "yes") score += 10;

    // 4. Compliance
    if (document.querySelector('input[name="taxes"]:checked')?.value === "yes") score += 15;

    // 5. Purpose & Impact
    const purposeChecks = ['workingCap','equipment','expansion','stock'].filter(id => document.getElementById(id).checked);
    if (purposeChecks.length > 0) score += 8;

    // Cap at 100
    score = Math.min(score, 100);
    currentScore = score;

    // Update chart
    chart.data.datasets[0].data = [score, 100 - score];
    chart.data.datasets[0].backgroundColor = score >= 80 ? ['#28a745', '#eee'] :
                                              score >= 50 ? ['#ffc107', '#eee'] : ['#dc3545', '#eee'];
    chart.update();

    document.getElementById('scoreDisplay').textContent = score + '%';
    document.getElementById('eligibilityScore').value = score;

    // Result message
    const result = document.getElementById('result');
    result.style.display = 'block';
    if (score >= 80) {
        result.textContent = 'Excellent! You are HIGHLY ELIGIBLE for multiple funding programs';
        result.className = 'result eligible';
    } else if (score >= 50) {
        result.textContent = 'Good chance! You qualify for several programs — apply now';
        result.className = 'result borderline';
    } else {
        result.textContent = 'Low eligibility right now — but we can help you improve your score!';
        result.className = 'result not-eligible';
    }

    return score;
}

function submitForm() {
    // Validate required fields first
    const businessName = document.getElementById('business_name').value.trim();
    if (!businessName) {
        alert('Please enter your business name');
        document.getElementById('business_name').focus();
        return;
    }

    const score = calculateEligibility();
    
    // Collect form data
    userFormData = {
        score: score,
        business_name: businessName,
        regNumber: document.getElementById('regNumber').value,
        cipc: document.querySelector('input[name="cipc"]:checked')?.value === 'yes',
        legalStructure: document.getElementById('legalStructure').value,
        operatingYears: parseInt(document.getElementById('operatingYears').value) || 0,
        industry: document.getElementById('industry').value,
        province: document.getElementById('province').value,
        youth: document.getElementById('youth').checked,
        women: document.getElementById('women').checked,
        black: document.getElementById('black').checked,
        disabled: document.getElementById('disabled').checked,
        turnover: document.getElementById('turnover').value,
        fundingNeeded: document.getElementById('fundingNeeded').value,
        bank: document.querySelector('input[name="bank"]:checked')?.value === 'yes',
        taxes: document.querySelector('input[name="taxes"]:checked')?.value === 'yes',
        workingCap: document.getElementById('workingCap').checked,
        equipment: document.getElementById('equipment').checked,
        expansion: document.getElementById('expansion').checked,
        stock: document.getElementById('stock').checked
    };

    // Show results immediately (before form submission)
    showResultsImmediately();
    
    // Then submit form to PHP in background
    setTimeout(() => {
        document.getElementById('eligibilityForm').submit();
    }, 100);
}

function showResultsImmediately() {
    if (!userFormData) return;

    document.getElementById('formSection').style.display = 'none';
    document.getElementById('resultsSection').style.display = 'block';
    
    document.getElementById('overallScore').textContent = 
        `Overall Eligibility Score: ${userFormData.score}% - Based on your business: ${userFormData.business_name}`;

    displayFunderMatches(userFormData);
}

function showResults() {
    // This function is now only called when explicitly clicking "Check Funding Matches"
    if (!userFormData) {
        // If no form data, show the form
        document.getElementById('formSection').style.display = 'block';
        document.getElementById('resultsSection').style.display = 'none';
        return;
    }

    document.getElementById('formSection').style.display = 'none';
    document.getElementById('resultsSection').style.display = 'block';
    
    document.getElementById('overallScore').textContent = 
        `Overall Eligibility Score: ${userFormData.score}% - Based on your business: ${userFormData.business_name}`;

    displayFunderMatches(userFormData);
}

function showForm() {
    document.getElementById('resultsSection').style.display = 'none';
    document.getElementById('formSection').style.display = 'block';
    document.getElementById('eligibilityForm').reset();
    calculateEligibility();
    userFormData = null; // Clear previous form data
}

function displayFunderMatches(userData) {
    const matchesContainer = document.getElementById('matchesContainer');
    matchesContainer.innerHTML = '';

    if (!userData || Object.keys(userData).length === 0) {
        matchesContainer.innerHTML = `
            <div class="funder-card" style="text-align: center; padding: 40px;">
                <h3 style="color: #666; margin-bottom: 15px;">Complete Eligibility Check First</h3>
                <p style="color: #888;">Please complete the eligibility form above to see your personalized funding matches.</p>
            </div>
        `;
        return;
    }

    const funders = [
        {
            id: 1,
            name: 'NYDA (National Youth Development Agency)',
            min_amount: 1000,
            max_amount: 200000,
            required_business_period: '0 months+',
            required_revenue: 0,
            required_business_type: 'Youth-Owned',
            province: 'All',
            sector: 'All',
            description: 'Grants and business support for entrepreneurs aged 18–35.',
            application_url: 'nyda_apply.php'
        },
        {
            id: 2,
            name: 'Women Empowerment Business Fund',
            min_amount: 5000,
            max_amount: 500000,
            required_business_period: '3 months+',
            required_revenue: 0,
            required_business_type: 'Women-Owned',
            province: 'All',
            sector: 'All',
            description: 'Supports women-owned SMEs with micro-loans and business development support.',
            application_url: 'woman_empFund.php'
        },
        {
            id: 3,
            name: 'NEF (National Empowerment Fund)',
            min_amount: 50000,
            max_amount: 7500000,
            required_business_period: '1 year+',
            required_revenue: 250000,
            required_business_type: 'Black-Owned',
            province: 'All',
            sector: 'All',
            description: 'Supports black-owned businesses through financial and non-financial assistance.',
            application_url: 'apply_nef.php'
        },
        {
            id: 4,
            name: 'SEFA (Small Enterprise Finance Agency)',
            min_amount: 5000,
            max_amount: 5000000,
            required_business_period: '6 months+',
            required_revenue: 0,
            required_business_type: 'Any',
            province: 'All',
            sector: 'All',
            description: 'Government funding for SMMEs including loans, working capital, equipment finance and expansion.',
            application_url: 'apply_to_sefa.php'
        },
        {
            id: 5,
            name: 'IDC (Industrial Development Corporation)',
            min_amount: 100000,
            max_amount: 50000000,
            required_business_period: '1 year+',
            required_revenue: 500000,
            required_business_type: 'Registered Business',
            province: 'All',
            sector: 'Manufacturing, Industrial, Agro-processing',
            description: 'Funding for industrial and manufacturing businesses looking to scale.',
            application_url: 'apply_idc.php'
        },
        {
            id: 6,
            name: 'Eastern Cape Development Corporation (ECDC)',
            min_amount: 20000,
            max_amount: 3000000,
            required_business_period: '6 months+',
            required_revenue: 100000,
            required_business_type: 'Registered Business',
            province: 'Eastern Cape',
            sector: 'All',
            description: 'Loans and grants for Eastern Cape businesses and startups.',
            application_url: 'ecdc_form.php'
        }
    ];

    const funderMatches = funders.map(funder => {
        const match = calculateFunderMatch(userData, funder);
        return { funder, match };
    });

    funderMatches.sort((a, b) => b.match.score - a.match.score);

    let hasMatches = false;
    funderMatches.forEach(({ funder, match }) => {
        if (match.score > 0) {
            hasMatches = true;
            const card = document.createElement('div');
            
            let matchClass = '';
            if (match.score >= 80) matchClass = 'high-match';
            else if (match.score >= 50) matchClass = 'medium-match';
            else matchClass = 'low-match';
            
            card.className = `funder-card ${matchClass}`;
            
            const isApplied = appliedFunders.has(funder.id);
            
            // Determine the correct application URL
            let applyUrl;
            if (funder.name.includes('Eastern Cape Development Corporation') || 
                funder.name.includes('ECDC')) {
                applyUrl = `apply_to_sefa.php?match_id=${funder.id}&eligibility_id=${ELIGIBILITY_ID}`;
            } else {
                applyUrl = `submit_to_funder.php?id=${funder.id}&eligibility_id=${ELIGIBILITY_ID}`;
            }
            
            card.innerHTML = `
                <div class="funder-header">
                    <div class="funder-name">${funder.name}</div>
                    <div class="match-score">${match.score}% Match</div>
                </div>
                <div class="funder-details">
                    <div class="funding-range">Funding Range: R${funder.min_amount.toLocaleString()} - R${funder.max_amount.toLocaleString()}</div>
                    <div class="description">${funder.description}</div>
                </div>
                <div class="match-reasons">
                    <h4>Why this funder matches your business:</h4>
                    <ul class="reason-list">
                        ${match.reasons.map(reason => `<li>${reason}</li>`).join('')}
                    </ul>
                </div>
                ${isApplied ? 
                    '<div class="applied-badge">✓ Application Submitted</div>' :
                    `<button class="apply-btn" onclick="applyForFunding(${funder.id}, '${funder.name.replace(/'/g, "\\'")}', '${applyUrl}')">
                        Apply Now
                     </button>`
                }
            `;
            matchesContainer.appendChild(card);
        }
    });

    if (!hasMatches) {
        matchesContainer.innerHTML = `
            <div class="funder-card" style="text-align: center; padding: 40px;">
                <h3 style="color: #666; margin-bottom: 15px;">No Funding Matches Found</h3>
                <p style="color: #888;">Based on your current business profile for "${userData.business_name}", we couldn't find immediate funding matches. Consider improving your eligibility score or adjusting your criteria.</p>
            </div>
        `;
    }
}

function calculateFunderMatch(userData, funder) {
    let reasons = [];
    let score = 0;
    
    const userOperatingMonths = userData.operatingYears * 12;
    if (funder.required_business_period.includes('0 months')) {
        reasons.push('No minimum business period required');
        score += 25;
    } else if (funder.required_business_period.includes('6 months') && userOperatingMonths >= 6) {
        reasons.push('Meets minimum business period requirement (' + funder.required_business_period + ')');
        score += 25;
    } else if (funder.required_business_period.includes('1 year') && userOperatingMonths >= 12) {
        reasons.push('Meets minimum business period requirement (' + funder.required_business_period + ')');
        score += 25;
    }

    if (funder.required_business_type === 'Youth-Owned' && userData.youth) {
        reasons.push('Matches youth-owned business requirement');
        score += 30;
    } else if (funder.required_business_type === 'Women-Owned' && userData.women) {
        reasons.push('Matches women-owned business requirement');
        score += 30;
    } else if (funder.required_business_type === 'Black-Owned' && userData.black) {
        reasons.push('Matches black-owned business requirement');
        score += 30;
    } else if (funder.required_business_type === 'Any') {
        reasons.push('No specific ownership requirements');
        score += 20;
    } else if (funder.required_business_type === 'Registered Business' && userData.cipc) {
        reasons.push('Registered business requirement met');
        score += 25;
    }

    if (funder.province === 'All' || funder.province === userData.province) {
        reasons.push('Operating in eligible province');
        score += 15;
    }

    if (funder.sector === 'All' || funder.sector.toLowerCase().includes(userData.industry.toLowerCase()) || 
        userData.industry.toLowerCase().includes(funder.sector.toLowerCase())) {
        reasons.push('Business sector matches funder focus');
        score += 20;
    }

    const userRevenue = parseInt(userData.turnover) * 250000;
    if (userRevenue >= funder.required_revenue) {
        reasons.push('Meets minimum revenue requirements');
        score += 10;
    }

    return {
        score: Math.min(score, 100),
        reasons: reasons
    };
}

function applyForFunding(funderId, funderName, applyUrl) {
    if (confirm(`Are you sure you want to apply for funding with ${funderName}?`)) {
        // Redirect to the application form
        window.location.href = applyUrl;
    }
}

// Recalculate on any change
document.querySelectorAll('input, select').forEach(el => {
    el.addEventListener('change', calculateEligibility);
    el.addEventListener('input', calculateEligibility);
});

// Initial calculation
calculateEligibility();

// Always show form first when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Clear any stored data to ensure form is shown first
    userFormData = null;
    document.getElementById('formSection').style.display = 'block';
    document.getElementById('resultsSection').style.display = 'none';
});
</script>
</body>
</html>