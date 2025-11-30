<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Eastern Cape Investment Film Fund Application</title>
<style>
 body { font-family: Arial, sans-serif; background:#f5f5f5; padding:20px; }
 h2 { background:#003366; color:white; padding:10px; border-radius:6px; }
 form { background:white; padding:20px; border-radius:10px; box-shadow:0 2px 5px rgba(0,0,0,0.2); }
 label { font-weight:bold; margin-top:12px; display:block; }
 input, select, textarea { width:100%; padding:10px; margin-top:5px; border:1px solid #ccc; border-radius:5px; }
 textarea { resize:vertical; }
 .section { margin-bottom:25px; }
 .row { display:flex; gap:20px; }
 .row div { flex:1; }
 .submit-btn { background:#003366; color:white; padding:12px 18px; border:none; cursor:pointer; border-radius:6px; font-size:16px; }
 .submit-btn:hover { background:#002244; }
 .checkbox-group { display:flex; gap:10px; align-items:center; margin-top:10px; }
</style>
</head>
<body>
<h1>Eastern Cape Investment Film Fund Application Form</h1>
<form id="filmFundForm">

<!-- COMPANY PROFILE -->
<h2>Company Profile Information</h2>
<div class="section">
<label>Registered Special Purpose Corporate Vehicle (SPCV)</label>
<input type="text" name="spcv" required />

<label>Registration Number</label>
<input type="text" name="registration_no" required />

<h3>Physical Address</h3>
<label>Street Address</label>
<input type="text" name="street" required />

<div class="row">
<div>
<label>City/Town</label>
<input type="text" name="city" required />
</div>
<div>
<label>Postal Code</label>
<input type="text" name="postal" required />
</div>
</div>

<div class="row">
<div>
<label>Telephone</label>
<input type="text" name="telephone" />
</div>
<div>
<label>Cell No</label>
<input type="text" name="cell" required />
</div>
</div>

<label>Fax</label>
<input type="text" name="fax" />

<label>Alternative Numbers</label>
<input type="text" name="alt_numbers" />

<label>Email</label>
<input type="email" name="email" required />

<label>Website</label>
<input type="text" name="website" />
</div>

<!-- CONTACT PERSON -->
<h2>Contact Person</h2>
<div class="section">
<label>Title</label>
<select name="title" required>
<option value="Mr">Mr</option>
<option value="Mrs">Mrs</option>
<option value="Ms">Ms</option>
</select>

<label>Name and Surname</label>
<input type="text" name="contact_name" required />
</div>

<!-- PRODUCTION DETAILS -->
<h2>Production Details</h2>
<div class="section">
<label>Genre (Select One)</label>
<select name="genre" required>
<option value="Feature Film">Feature Film</option>
<option value="Drama/TV Series">Drama/TV Series</option>
<option value="Reality Show">Reality Show</option>
<option value="Telenovela">Telenovela</option>
<option value="Documentary">Documentary</option>
<option value="Animation">Animation</option>
</select>

<label>Project Title</label>
<input type="text" name="project_title" required />

<label>Locations for Shoot</label>
<input type="text" name="locations" required />

<div class="row">
<div>
<label>Shooting Start Date</label>
<input type="date" name="shoot_start" required />
</div>
<div>
<label>Shooting End Date</label>
<input type="date" name="shoot_end" required />
</div>
</div>

<label>Total Shooting Days in Eastern Cape</label>
<input type="number" name="shoot_days_ec" required />

<label>Project Synopsis (one paragraph)</label>
<textarea name="synopsis" rows="4" required></textarea>

<label>Key Leading Actors</label>
<textarea name="actors" rows="3"></textarea>

<label>Anticipated Release Date</label>
<input type="date" name="release_date" />
</div>

<!-- ECONOMIC IMPACT -->
<h2>Economic Impact</h2>
<div class="section">
<label>Jobs for Eastern Cape based people</label>
<input type="number" name="jobs_ec" />

<label>Locals for job shadowing (Heads of Departments)</label>
<input type="number" name="shadow_locals" />

<label>Eastern Cape based suppliers to be contracted</label>
<input type="number" name="suppliers" />

<label>Estimated Eastern Cape Expenditure (R)</label>
<input type="number" name="ec_expenditure" />
</div>

<!-- FINANCE PLAN -->
<h2>Finance Plan</h2>
<div class="section">
<label>Funding Requested from ECDC (R)</label>
<input type="number" name="funding_ecdc" required />

<h3>Funding Secured from Other Investors</h3>
<div id="investorList"></div>
<button type="button" onclick="addInvestor()">Add Investor</button>
</div>

<!-- SUPPORTING DOCUMENTS -->
<h2>Mandatory Supporting Documents</h2>
<div class="section">
<label>Signed Funding Agreements</label>
<input type="file" name="funding_agreements" required />

<label>Pre-sale / Commission / Distribution Agreements</label>
<input type="file" name="distribution_docs" required />

<label>Procurement Plan (EC suppliers)</label>
<input type="file" name="procurement_plan" required />

<label>Valid Tax Clearance</label>
<input type="file" name="tax_clearance" required />
</div>

<br />
<button class="submit-btn" type="submit">Submit Application</button>
</form>

<script>
let investorCount = 0;
function addInvestor() {
    investorCount++;
    const div = document.createElement('div');
    div.innerHTML = `
        <label>Investor ${investorCount} - Name</label>
        <input type='text' name='investor_name_${investorCount}' />
        <label>Type of Investment</label>
        <input type='text' name='investor_type_${investorCount}' />
        <label>Rand Value (R)</label>
        <input type='number' name='investor_value_${investorCount}' />
        <label>Status</label>
        <input type='text' name='investor_status_${investorCount}' />
        <hr />
    `;
    document.getElementById('investorList').appendChild(div);
}

document.getElementById('filmFundForm').addEventListener('submit', function(e) {
    e.preventDefault();
    alert("Application Submitted Successfully!");
});
</script>
</body>
</html>