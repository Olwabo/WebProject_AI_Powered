<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Business Funding Application Form</title>
<style>
 body {font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 20px;}
 .container {max-width: 900px; margin: auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1);} 
 h2 {text-align:center; margin-bottom: 20px;} 
 label {display:block; margin-top: 15px; font-weight: bold;} 
 input, select, textarea {width:100%; padding:10px; margin-top:5px; border:1px solid #ccc; border-radius:5px;} 
 textarea {height:90px;} 
 .row {display:flex; gap:20px;} 
 .row div {flex:1;} 
 .radio-group {margin-top:10px;} 
 button {margin-top:20px; padding:12px 20px; border:none; background:#0073e6; color:#fff; font-size:16px; border-radius:5px; cursor:pointer;} 
 button:hover {background:#005bb5;} 
 table {width:100%; border-collapse: collapse; margin-top:15px;} 
 table, th, td {border:1px solid #ccc;} 
 th, td {padding:10px; text-align:left;} 
</style>
</head>
<body>
<div class="container">
<h2>Business Funding Application Form</h2>

<h3>Business Information</h3>
<label>Background of business</label>
<textarea></textarea>

<label>Name of the business</label>
<input type="text" />

<label>Address of business</label>
<textarea></textarea>

<div class="row">
<div>
<label>Business Type</label>
<select>
<option value="">Select</option>
<option>Sole Proprietor</option>
<option>Pty (Ltd)</option>
<option>CC</option>
<option>Other</option>
</select>
</div>
<div>
<label>Cell</label>
<input type="text" />
</div>
</div>

<label>Email</label>
<input type="email" />

<div class="row">
<div>
<label>Telephone</label>
<input type="text" />
</div>
<div>
<label>Fax</label>
<input type="text" />
</div>
</div>

<label>How long have you been in the business? (months/years)</label>
<input type="text" />

<label>Registration number of business</label>
<input type="text" />

<label>Tax number for the business</label>
<input type="text" />

<label>Do you have a tax clearance certificate?</label>
<div class="radio-group"><input type="radio" name="tax_clear" /> Yes <input type="radio" name="tax_clear" /> No</div>

<label>If No, please explain why not</label>
<textarea></textarea>

<label>VAT registration number</label>
<input type="text" />

<h3>Funding Requirements</h3>
<label>Amount of funding you require (R)</label>
<input type="number" />

<label>Breakdown of funding required:</label>
<div class="row">
<div>
<label>Bridging finance (Contract): R</label>
<input type="number" />
</div>
<div>
<label>Acquisition of Business Assets (R)</label>
<input type="number" />
</div>
<div>
<label>Working Capital (R)</label>
<input type="number" />
</div>
</div>

<div class="row">
<div>
<label>How long would you need to pay off this amount? (months)</label>
<input type="number" />
</div>
<div>
<label>How much can you contribute? (R)</label>
<input type="number" />
</div>
</div>

<h3>Detailed Utilisation of Funds</h3>
<table>
<tr><th>Item</th><th>Costs</th><th>Supplier(s)</th><th>Availability of goods/services</th></tr>
<tr>
<td><input type="text"></td>
<td><input type="number"></td>
<td><input type="text"></td>
<td>
<select>
<option>Good</option>
<option>Poor</option>
<option>Not sure</option>
</select>
</td>
</tr>
</table>

<label>Please provide quotes or other evidence for these expenses</label>
<input type="file" multiple />

<label>Are you able to contribute any of your own funds?</label>
<div class="radio-group"><input type="radio" name="own_funds" /> Yes <input type="radio" name="own_funds" /> No</div>

<label>Where will your contribution come from:</label>
<div class="radio-group">
<input type="checkbox"> Profit from previous contracts<br>
<input type="checkbox"> Borrowed from elsewhere<br>
<input type="checkbox"> Personal savings<br>
<input type="checkbox"> Other, please explain
</div>
<textarea></textarea>

<h3>Personal Details (per individual member/shareholder)</h3>
<label>Title</label>
<select>
<option>Mr</option><option>Mrs</option><option>Miss</option><option>Other</option>
</select>

<label>Gender</label>
<select><option>Male</option><option>Female</option></select>

<div class="row">
<div>
<label>Surname</label>
<input type="text" />
</div>
<div>
<label>First name(s)</label>
<input type="text" />
</div>
</div>

<label>Date of birth</label>
<input type="date" />

<label>ID Number</label>
<input type="text" />

<label>Nationality</label>
<input type="text" />

<label>Place of birth</label>
<input type="text" />

<label>Ethnic group</label>
<input type="text" />

<label>SA citizen</label>
<div class="radio-group"><input type="radio" name="citizen" /> Yes <input type="radio" name="citizen" /> No</div>

<label>Residential address</label>
<textarea></textarea>

<label>Residential property is</label>
<select>
<option>Owned</option>
<option>Rented</option>
<option>Tribal</option>
</select>

<label>Marital status</label>
<select>
<option>Single</option>
<option>Married COP</option>
<option>Married ANC with accrual</option>
<option>Married ANC without accrual</option>
<option>Widow(er)</option>
<option>Divorced</option>
</select>

<h3>Spouse Information (if married)</h3>
<label>First name(s)</label>
<input type="text" />
<label>Date of birth</label>
<input type="date" />
<label>ID number</label>
<input type="text" />
<label>Place of birth</label>
<input type="text" />
<label>Nationality</label>
<input type="text" />
<label>Name of employer</label>
<input type="text" />
<label>Employer’s address</label>
<textarea></textarea>
<label>Employer’s telephone</label>
<input type="text" />
<label>Annual income</label>
<input type="number" />
<label>Number of children</label>
<input type="number" />
<label>Number of dependants</label>
<input type="number" />
<label>Their ages</label>
<input type="text" />

<button type="submit">Submit Application</button>
</div>
</body>
</html>

Absa Application form