<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Funding Matches</title>
    <style>
        :root {
            --primary: #0a87ff;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #f0f7ff 0%, #e6f3ff 100%);
            min-height: 100vh;
            color: #222;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 20px;
        }
        h1 {
            font-size: 2.4rem;
            color: #1a1a1a;
            margin-bottom: 12px;
        }
        .score-display {
            font-size: 1.2rem;
            color: #555;
            margin-bottom: 20px;
        }
        .matches-container {
            display: grid;
            gap: 20px;
            margin-bottom: 40px;
        }
        .funder-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border-left: 5px solid var(--primary);
        }
        .funder-header {
            display: flex;
            justify-content: between;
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
        .high-match { border-left-color: var(--success); }
        .medium-match { border-left-color: var(--warning); }
        .low-match { border-left-color: var(--danger); }
        .back-btn {
            background: var(--primary);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Your Funding Matches</h1>
            <div class="score-display" id="overallScore"></div>
        </div>
        
        <div class="matches-container" id="matchesContainer">
            <!-- Funder matches will be populated here -->
        </div>
        
        <button class="back-btn" onclick="window.location.href='eligibility_checks.html'">
            Check Another Business
        </button>
    </div>

    <script>
        // This would typically be fetched from your backend
        const funders = [
            {
                id: 1,
                name: 'SEFA (Small Enterprise Finance Agency)',
                min_amount: 5000,
                max_amount: 5000000,
                required_business_period: '6 months+',
                required_revenue: 0,
                required_business_type: 'Any',
                province: 'All',
                sector: 'All',
                description: 'Government funding for SMMEs including loans, working capital, equipment finance and expansion.'
            },
            {
                id: 2,
                name: 'NYDA (National Youth Development Agency)',
                min_amount: 1000,
                max_amount: 200000,
                required_business_period: '0 months+',
                required_revenue: 0,
                required_business_type: 'Youth-Owned',
                province: 'All',
                sector: 'All',
                description: 'Grants and business support for entrepreneurs aged 18–35.'
            },
            {
                id: 3,
                name: 'IDC (Industrial Development Corporation)',
                min_amount: 100000,
                max_amount: 50000000,
                required_business_period: '1 year+',
                required_revenue: 500000,
                required_business_type: 'Registered Business',
                province: 'All',
                sector: 'Manufacturing, Industrial, Agro-processing',
                description: 'Funding for industrial and manufacturing businesses looking to scale.'
            },
            {
                id: 4,
                name: 'NEF (National Empowerment Fund)',
                min_amount: 50000,
                max_amount: 7500000,
                required_business_period: '1 year+',
                required_revenue: 250000,
                required_business_type: 'Black-Owned',
                province: 'All',
                sector: 'All',
                description: 'Supports black-owned businesses through financial and non-financial assistance.'
            }
            // Add more funders as needed
        ];

        function calculateFunderMatch(userData, funder) {
            let matchScore = 0;
            let reasons = [];
            let maxPossible = 0;

            // Business period matching
            const userOperatingMonths = userData.operatingYears * 12;
            if (funder.required_business_period.includes('6 months') && userOperatingMonths >= 6) {
                matchScore += 20;
                reasons.push(`Meets minimum business period requirement (${funder.required_business_period})`);
                maxPossible += 20;
            } else if (funder.required_business_period.includes('1 year') && userOperatingMonths >= 12) {
                matchScore += 20;
                reasons.push(`Meets minimum business period requirement (${funder.required_business_period})`);
                maxPossible += 20;
            } else if (funder.required_business_period.includes('0 months')) {
                matchScore += 20;
                reasons.push(`No minimum business period required`);
                maxPossible += 20;
            }

            // Business type matching
            if (funder.required_business_type === 'Youth-Owned' && userData.isYouthOwned) {
                matchScore += 25;
                reasons.push(`Matches youth-owned business requirement`);
                maxPossible += 25;
            } else if (funder.required_business_type === 'Black-Owned' && userData.isBlackOwned) {
                matchScore += 25;
                reasons.push(`Matches black-owned business requirement`);
                maxPossible += 25;
            } else if (funder.required_business_type === 'Women-Owned' && userData.isWomenOwned) {
                matchScore += 25;
                reasons.push(`Matches women-owned business requirement`);
                maxPossible += 25;
            } else if (funder.required_business_type === 'Any') {
                matchScore += 25;
                reasons.push(`No specific ownership requirements`);
                maxPossible += 25;
            }

            // Sector matching
            if (funder.sector === 'All' || funder.sector.toLowerCase().includes(userData.industry.toLowerCase())) {
                matchScore += 20;
                reasons.push(`Business sector matches funder focus`);
                maxPossible += 20;
            }

            // Province matching
            if (funder.province === 'All' || funder.province === userData.province) {
                matchScore += 15;
                reasons.push(`Operating in eligible province`);
                maxPossible += 15;
            }

            // Revenue matching (simplified)
            const userRevenue = parseInt(userData.turnoverRange) * 250000; // Approximate
            if (userRevenue >= funder.required_revenue) {
                matchScore += 20;
                reasons.push(`Meets minimum revenue requirements`);
                maxPossible += 20;
            }

            // Calculate percentage match
            const percentageMatch = maxPossible > 0 ? Math.round((matchScore / maxPossible) * 100) : 0;

            return {
                score: percentageMatch,
                reasons: reasons
            };
        }

        function displayMatches() {
            const userData = JSON.parse(localStorage.getItem('eligibilityData'));
            if (!userData) {
                window.location.href = 'eligibility_checks.html';
                return;
            }

            document.getElementById('overallScore').textContent = 
                `Overall Eligibility Score: ${userData.score}%`;

            const matchesContainer = document.getElementById('matchesContainer');
            matchesContainer.innerHTML = '';

            // Calculate matches for each funder
            const funderMatches = funders.map(funder => {
                const match = calculateFunderMatch(userData, funder);
                return { funder, match };
            });

            // Sort by match score (highest first)
            funderMatches.sort((a, b) => b.match.score - a.match.score);

            // Display matches
            funderMatches.forEach(({ funder, match }) => {
                if (match.score > 0) { // Only show funders with some match
                    const card = document.createElement('div');
                    card.className = `funder-card ${match.score >= 80 ? 'high-match' : match.score >= 50 ? 'medium-match' : 'low-match'}`;
                    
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
                    `;
                    
                    matchesContainer.appendChild(card);
                }
            });

            if (matchesContainer.children.length === 0) {
                matchesContainer.innerHTML = `
                    <div class="funder-card">
                        <h3>No matches found</h3>
                        <p>Based on your current business profile, we couldn't find immediate funding matches. Consider improving your eligibility score.</p>
                    </div>
                `;
            }
        }

        // Display matches when page loads
        displayMatches();
    </script>
</body>
</html>