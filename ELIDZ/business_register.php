<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Business Funding Application</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
    body {
        font-family: Arial, sans-serif;
        background: #f3f6fa;
        margin: 0;
        padding: 0;
    }
    .container {
        width: 60%;
        margin: 30px auto;
        background: #fff;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0px 4px 12px rgba(0,0,0,0.1);
    }
    h2 {
        text-align: center;
        color: #1a73e8;
    }
    label {
        font-weight: bold;
        display: block;
        margin-top: 15px;
    }
    input, select, textarea {
        width: 100%;
        padding: 12px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        margin-top: 5px;
    }
    button {
        width: 100%;
        padding: 15px;
        background: #1a73e8;
        border: none;
        color: #fff;
        font-size: 18px;
        border-radius: 6px;
        cursor: pointer;
        margin-top: 20px;
    }
    button:hover {
        opacity: 0.9;
    }
</style>
</head>

<body>

<div class="container">
    <h2>Business Funding Application</h2>

    <form>

        <!-- BASIC BUSINESS INFO -->
        <label>Business Name</label>
        <input type="text" name="businessName" required>

        <label>Business Type</label>
        <input type="text" name="businessType" required>

        <label>Business Location</label>
        <input type="text" name="businessLocation" required>


        <!-- FUNDING PURPOSE -->
        <label>Why Are You Applying for Funding?</label>
        <select name="fundingReason" required>
            <option value="">-- Select Reason --</option>
            <option value="Start-up Capital">Start-up Capital</option>
            <option value="Business Expansion">Business Expansion</option>
            <option value="Equipment Purchase">Equipment Purchase</option>
            <option value="Improve Cash Flow">Improve Cash Flow</option>
            <option value="Marketing & Branding">Marketing & Branding</option>
            <option value="Operational Costs">Operational Costs</option>
            <option value="Research & Development">Research & Development</option>
        </select>

        <label>Explain Your Funding Needs</label>
        <textarea name="fundingExplain" rows="4" required></textarea>


        <!-- BUSINESS SALES & FINANCIALS -->
        <h3 style="color:#1a73e8; margin-top:20px;">Business Financial Information</h3>

        <label>Daily Sales Count</label>
        <input type="number" name="dailySales" required>

        <label>Price Per Product (Average)</label>
        <input type="number" name="productPrice" required>

        <label>Days of Operation (Per Month)</label>
        <input type="number" name="operationDays" required>

        <label>Revenue Fluctuations (Explain)</label>
        <textarea name="revenueFluctuations" rows="3"></textarea>

        <label>Estimated Monthly Income</label>
        <input type="number" name="monthlyIncome" required>

        <label>Business Expenses (Monthly)</label>
        <input type="number" name="businessExpenses" required>

        <label>Transaction History (Summary)</label>
        <textarea name="transactionHistory" rows="3"></textarea>

        <label>Business Earnings (Average Monthly)</label>
        <input type="number" name="businessEarnings" required>

        <label>Number of Sales Per Day</label>
        <input type="number" name="salesPerDay" required>

        <label>Price Per Product</label>
        <input type="number" name="pricePerProduct" required>

        <label>Sales Consistency (Explain)</label>
        <textarea name="salesConsistency" rows="3"></textarea>

        <label>Monthly Revenue Patterns (Explain)</label>
        <textarea name="revenuePatterns" rows="3"></textarea>


        <button type="submit">Submit Application</button>
    </form>
</div>

</body>
</html>
