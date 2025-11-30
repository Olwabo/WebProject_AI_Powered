<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Arts & Culture Enterprise Fund - Application Form</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f0f4ff; padding: 20px; }
    .container { max-width: 900px; margin: auto; background: #ffffff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border-top: 6px solid #4a6cf7; }
    h2 { margin-bottom: 10px; color: #233a7a; }
    h3 { color: #4a6cf7; border-left: 4px solid #4a6cf7; padding-left: 10px; }
    .section { margin-bottom: 35px; border-bottom: 1px solid #dbe1ff; padding-bottom: 25px; }
    label { display: block; margin-top: 15px; font-weight: bold; color: #233a7a; }
    input, select, textarea { width: 100%; padding: 10px; margin-top: 6px; border-radius: 5px; border: 1px solid #b5c2ff; background: #f8faff; }
    input:focus, select:focus, textarea:focus { outline: none; border-color: #4a6cf7; background: #ffffff; }
    textarea { height: 120px; }
    .row { display: flex; gap: 20px; }
    .row > div { flex: 1; }
    .btn { margin-top: 25px; padding: 14px 22px; background: #4a6cf7; color: #fff; border: none; cursor: pointer; border-radius: 8px; font-size: 16px; font-weight: bold; transition: 0.2s ease; }
    .btn:hover { background: #334ec9; }
    .btn-secondary { background: #6c757d; }
    .btn-secondary:hover { background: #545b62; }
    .btn-success { background: #28a745; }
    .btn-success:hover { background: #218838; }
    .required::after { content: " *"; color: red; }
    .auto-filled { background-color: #f0f8ff; border-color: #4a6cf7; }
    
    /* Review Section Styles */
    #reviewSection { display: none; }
    .review-summary { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
    .review-item { margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #dee2e6; }
    .review-label { font-weight: bold; color: #495057; margin-bottom: 5px; }
    .review-value { color: #6c757d; }
    
    /* Confirmation Section */
    #confirmationSection { display: none; background: #e8f5e8; padding: 25px; border-radius: 8px; margin-top: 20px; }
    .checkbox-group { display: flex; align-items: flex-start; gap: 10px; margin: 15px 0; }
    .checkbox-group input[type="checkbox"] { margin-top: 3px; }
    .terms-text { font-size: 0.9rem; color: #555; line-height: 1.4; }
    
    /* Success Message */
    .success-message { 
        display: none; 
        background: #d4edda; 
        color: #155724; 
        padding: 30px; 
        border-radius: 8px; 
        text-align: center; 
        margin-top: 20px;
        border: 1px solid #c3e6cb;
    }
    .success-icon { 
        font-size: 3rem; 
        margin-bottom: 15px; 
        color: #28a745; 
    }
    
    /* Form Steps */
    .form-steps { 
        display: flex; 
        justify-content: space-between; 
        margin-bottom: 30px; 
        position: relative;
    }
    .form-steps::before {
        content: '';
        position: absolute;
        top: 15px;
        left: 0;
        right: 0;
        height: 2px;
        background: #dee2e6;
        z-index: 1;
    }
    .step { 
        text-align: center; 
        position: relative; 
        z-index: 2;
        flex: 1;
    }
    .step-number {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #6c757d;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 8px;
        font-weight: bold;
    }
    .step.active .step-number {
        background: #4a6cf7;
    }
    .step.completed .step-number {
        background: #28a745;
    }
    .step-label {
        font-size: 0.85rem;
        color: #6c757d;
        font-weight: 500;
    }
    .step.active .step-label {
        color: #4a6cf7;
        font-weight: bold;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2>Eastern Cape Development Corporation (ECDC) Application Form</h2>

    <!-- Form Steps -->
    <div class="form-steps">
        <div class="step active" id="step1">
            <div class="step-number">1</div>
            <div class="step-label">Fill Application</div>
        </div>
        <div class="step" id="step2">
            <div class="step-number">2</div>
            <div class="step-label">Review & Edit</div>
        </div>
        <div class="step" id="step3">
            <div class="step-number">3</div>
            <div class="step-label">Sign & Submit</div>
        </div>
    </div>

    <!-- Main Application Form -->
    <form id="applicationForm" action="submit_arts_culture.php" method="POST" enctype="multipart/form-data">
      <div id="formSection">
        <!-- SECTION 1: BUSINESS DETAILS -->
        <div class="section">
          <h3>1. Business Details</h3>
          
          <label class="required">Business Name</label>
          <input type="text" name="business_name" id="business_name" required class="auto-filled" />

          <label class="required">Business Address</label>
          <input type="text" name="business_address" id="business_address" required />

          <label class="required">Type of Business</label>
          <input type="text" name="business_type" id="business_type" required class="auto-filled" />

          <label>Registration Number (if applicable)</label>
          <input type="text" name="registration_number" id="registration_number" class="auto-filled" />

          <div class="row">
            <div>
              <label>Tax Number</label>
              <input type="text" name="tax_number" id="tax_number" />
            </div>
            <div>
              <label>Do you have a tax clearance certificate?</label>
              <select name="has_tax_clearance" id="has_tax_clearance">
                <option value="">Select Option</option>
                <option value="Yes">Yes</option>
                <option value="No">No</option>
              </select>
            </div>
          </div>

          <label>If No, explain:</label>
          <textarea name="tax_clearance_explanation" id="tax_clearance_explanation"></textarea>

          <label>VAT Registration Number (if applicable)</label>
          <input type="text" name="vat_registration_number" id="vat_registration_number" />

          <label class="required">How long have you been in business? (Months/Years)</label>
          <input type="text" name="business_duration" id="business_duration" required class="auto-filled" />

          <label>Brief Description of Business</label>
          <textarea name="business_description" id="business_description"></textarea>
        </div>

        <!-- SECTION 2: FUNDING DETAILS -->
        <div class="section">
          <h3>2. Funding Requirements</h3>

          <label class="required">Amount of Funding Required (R)</label>
          <input type="number" name="funding_amount" id="funding_amount" step="0.01" required class="auto-filled" />

          <label>Breakdown of Funds Required</label>
          <div class="row">
            <div>
              <label>Project / Production Costs (R)</label>
              <input type="number" name="project_costs" id="project_costs" step="0.01" />
            </div>
            <div>
              <label>Equipment / Instruments (R)</label>
              <input type="number" name="equipment_costs" id="equipment_costs" step="0.01" />
            </div>
          </div>
          <div class="row">
            <div>
              <label>Studio / Venue Hire (R)</label>
              <input type="number" name="venue_hire_costs" id="venue_hire_costs" step="0.01" />
            </div>
            <div>
              <label>Working Capital (R)</label>
              <input type="number" name="working_capital" id="working_capital" step="0.01" />
            </div>
          </div>

          <label>Provide Detailed Utilisation of Funds</label>
          <textarea name="funds_utilization" id="funds_utilization"></textarea>

          <label>Upload Quotes or Supporting Documents</label>
          <input type="file" name="supporting_documents[]" multiple />

          <label>Can you contribute your own funds?</label>
          <select name="can_contribute_funds" id="ownContribution">
            <option value="No">No</option>
            <option value="Yes">Yes</option>
          </select>

          <div id="contributionDetails" style="display:none;">
            <label>How much can you contribute? (R)</label>
            <input type="number" name="contribution_amount" id="contribution_amount" step="0.01" />

            <label>Source of Contribution</label>
            <select name="contribution_source" id="contribution_source">
              <option value="">Select Source</option>
              <option value="Profit from previous projects">Profit from previous projects</option>
              <option value="Borrowed from elsewhere">Borrowed from elsewhere</option>
              <option value="Personal savings">Personal savings</option>
              <option value="Other">Other</option>
            </select>
          </div>
        </div>

        <!-- SECTION 3: PERSONAL DETAILS -->
        <div class="section">
          <h3>3. Personal Details (Owner / Director)</h3>

          <label class="required">Full Name</label>
          <input type="text" name="full_name" id="full_name" required class="auto-filled" />

          <label class="required">Date of Birth</label>
          <input type="date" name="date_of_birth" id="date_of_birth" required />

          <label class="required">Gender</label>
          <input type="text" name="gender" id="gender" required class="auto-filled" />

          <label class="required">ID / Passport Number</label>
          <input type="text" name="id_passport_number" id="id_passport_number" required class="auto-filled" />

          <label class="required">Nationality</label>
          <input type="text" name="nationality" id="nationality" required />

          <label>Ethnic Group (Optional)</label>
          <input type="text" name="ethnic_group" id="ethnic_group" class="auto-filled" />

          <label class="required">Residential Address</label>
          <input type="text" name="residential_address" id="residential_address" required class="auto-filled" />

          <label class="required">Phone (Cell)</label>
          <input type="text" name="phone_number" id="phone_number" required class="auto-filled" />

          <label class="required">Email</label>
          <input type="email" name="email" id="email" required class="auto-filled" />

          <label class="required">Marital Status</label>
          <select name="marital_status" id="marital_status" required>
            <option value="">Select Status</option>
            <option value="Single">Single</option>
            <option value="Married">Married</option>
            <option value="Divorced">Divorced</option>
            <option value="Widowed">Widowed</option>
          </select>

          <label>Number of Dependants</label>
          <input type="number" name="dependants_count" id="dependants_count" min="0" />
        </div>

        <!-- Review Button -->
        <button type="button" class="btn" onclick="showReviewSection()">Review Application</button>
      </div>

      <!-- Review Section -->
      <div id="reviewSection">
        <h3>Review Your Application</h3>
        <p>Please review all the information below before submitting your application.</p>
        
        <div class="review-summary">
          <h4>Business Details</h4>
          <div class="review-item">
            <div class="review-label">Business Name:</div>
            <div class="review-value" id="review_business_name"></div>
          </div>
          <div class="review-item">
            <div class="review-label">Business Address:</div>
            <div class="review-value" id="review_business_address"></div>
          </div>
          <div class="review-item">
            <div class="review-label">Business Type:</div>
            <div class="review-value" id="review_business_type"></div>
          </div>
          <div class="review-item">
            <div class="review-label">Funding Required:</div>
            <div class="review-value" id="review_funding_amount"></div>
          </div>
          
          <h4>Personal Details</h4>
          <div class="review-item">
            <div class="review-label">Full Name:</div>
            <div class="review-value" id="review_full_name"></div>
          </div>
          <div class="review-item">
            <div class="review-label">Email:</div>
            <div class="review-value" id="review_email"></div>
          </div>
          <div class="review-item">
            <div class="review-label">Phone:</div>
            <div class="review-value" id="review_phone"></div>
          </div>
        </div>

        <div class="checkbox-group">
          <input type="checkbox" id="wantToEdit" name="wantToEdit">
          <label for="wantToEdit" class="terms-text">
            I want to edit my application before submitting
          </label>
        </div>

        <button type="button" class="btn btn-secondary" onclick="showFormSection()">Back to Edit</button>
        <button type="button" class="btn" onclick="showConfirmationSection()">Continue to Submit</button>
      </div>

      <!-- Confirmation Section -->
      <div id="confirmationSection">
        <h3>Final Confirmation & Signature</h3>
        
        <div class="checkbox-group">
          <input type="checkbox" id="agreeTerms" name="agreeTerms" required>
          <label for="agreeTerms" class="terms-text">
            <strong>I hereby declare that:</strong><br>
            1. The information provided in this application is true and correct to the best of my knowledge.<br>
            2. I understand that any false information may lead to disqualification.<br>
            3. I agree to the terms and conditions of the Eastern Cape Development Corporation funding program.<br>
            4. I authorize ECDC to verify the information provided in this application.
          </label>
        </div>

        <div class="checkbox-group">
          <input type="checkbox" id="agreeContact" name="agreeContact" required>
          <label for="agreeContact" class="terms-text">
            I agree to be contacted by ECDC representatives for further information and updates regarding my application.
          </label>
        </div>

        <div class="row">
          <div>
            <button type="button" class="btn btn-secondary" onclick="showReviewSection()">Back to Review</button>
          </div>
          <div>
            <button type="submit" class="btn btn-success" id="submitBtn">Submit Application</button>
          </div>
        </div>
      </div>
    </form>

    <!-- Success Message -->
    <div class="success-message" id="successMessage">
      <div class="success-icon">✓</div>
      <h3>Application Submitted Successfully!</h3>
      <p>You have successfully submitted your application to Eastern Cape Development Corporation (ECDC).</p>
      <p><strong>We will send an email confirmation with more information and next steps.</strong></p>
      <p>Application Reference: <span id="applicationRef"></span></p>
      <button type="button" class="btn" onclick="window.location.href='landing.php'">Return to Dashboard</button>
    </div>
  </div>

  <script>
    // Show/hide contribution fields
    document.getElementById('ownContribution').addEventListener('change', function() {
      const details = document.getElementById('contributionDetails');
      details.style.display = this.value === 'Yes' ? 'block' : 'none';
    });

    // Form navigation functions
    function showReviewSection() {
      if (!validateForm()) {
        alert('Please fill in all required fields before reviewing.');
        return;
      }
      
      updateReviewSection();
      document.getElementById('formSection').style.display = 'none';
      document.getElementById('reviewSection').style.display = 'block';
      document.getElementById('confirmationSection').style.display = 'none';
      
      updateSteps(2);
    }

    function showFormSection() {
      document.getElementById('formSection').style.display = 'block';
      document.getElementById('reviewSection').style.display = 'none';
      document.getElementById('confirmationSection').style.display = 'none';
      
      updateSteps(1);
    }

    function showConfirmationSection() {
      const wantToEdit = document.getElementById('wantToEdit').checked;
      if (wantToEdit) {
        showFormSection();
        return;
      }
      
      document.getElementById('formSection').style.display = 'none';
      document.getElementById('reviewSection').style.display = 'none';
      document.getElementById('confirmationSection').style.display = 'block';
      
      updateSteps(3);
    }

    function updateSteps(activeStep) {
      // Reset all steps
      document.querySelectorAll('.step').forEach(step => {
        step.classList.remove('active', 'completed');
      });
      
      // Set active and completed steps
      for (let i = 1; i <= 3; i++) {
        const step = document.getElementById('step' + i);
        if (i < activeStep) {
          step.classList.add('completed');
        } else if (i === activeStep) {
          step.classList.add('active');
        }
      }
    }

    function validateForm() {
      const requiredFields = document.querySelectorAll('[required]');
      for (let field of requiredFields) {
        if (!field.value.trim()) {
          field.focus();
          return false;
        }
      }
      return true;
    }

    function updateReviewSection() {
      // Business Details
      document.getElementById('review_business_name').textContent = document.getElementById('business_name').value;
      document.getElementById('review_business_address').textContent = document.getElementById('business_address').value;
      document.getElementById('review_business_type').textContent = document.getElementById('business_type').value;
      document.getElementById('review_funding_amount').textContent = 'R ' + Number(document.getElementById('funding_amount').value).toLocaleString();
      
      // Personal Details
      document.getElementById('review_full_name').textContent = document.getElementById('full_name').value;
      document.getElementById('review_email').textContent = document.getElementById('email').value;
      document.getElementById('review_phone').textContent = document.getElementById('phone_number').value;
    }

    // Auto-fill form data from previous entries
    document.addEventListener('DOMContentLoaded', function() {
      // Fetch user data and eligibility data via AJAX
      fetch('get_user_eligibility_data.php')
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            // Fill business details from eligibility_results
            if (data.eligibility_data) {
              document.getElementById('business_name').value = data.eligibility_data.business_name || '';
              document.getElementById('business_type').value = data.eligibility_data.legal_structure || '';
              document.getElementById('registration_number').value = data.eligibility_data.business_reg_number || '';
              document.getElementById('business_duration').value = formatBusinessDuration(data.eligibility_data.operating_years) || '';
              document.getElementById('funding_amount').value = data.eligibility_data.funding_needed || '';
            }
            
            // Fill personal details from users table
            if (data.user_data) {
              document.getElementById('full_name').value = data.user_data.full_name || '';
              document.getElementById('gender').value = data.user_data.gender || '';
              document.getElementById('id_passport_number').value = data.user_data.id_number || '';
              document.getElementById('ethnic_group').value = data.user_data.ethnicity || '';
              document.getElementById('residential_address').value = data.user_data.address || '';
              document.getElementById('phone_number').value = data.user_data.phone_number || '';
              document.getElementById('email').value = data.user_data.email || '';
            }
          }
        })
        .catch(error => console.error('Error fetching data:', error));
      
      // Initialize steps
      updateSteps(1);
    });

    function formatBusinessDuration(operatingYears) {
      if (!operatingYears) return '';
      
      if (operatingYears === 0) return 'Less than 1 year';
      if (operatingYears === 1) return '1–2 years';
      if (operatingYears === 3) return '2–5 years';
      if (operatingYears === 6) return 'More than 5 years';
      
      return operatingYears + ' years';
    }

    // Handle form submission
    document.getElementById('applicationForm').addEventListener('submit', function(e) {
      e.preventDefault();
      
      // Check if terms are agreed
      if (!document.getElementById('agreeTerms').checked || !document.getElementById('agreeContact').checked) {
        alert('Please agree to all terms and conditions before submitting.');
        return;
      }
      
      // Submit form via AJAX to show success message
      const formData = new FormData(this);
      
      fetch('submit_arts_culture.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.text())
      .then(data => {
        // Hide form and show success message
        document.getElementById('confirmationSection').style.display = 'none';
        document.getElementById('successMessage').style.display = 'block';
        
        // Generate a simple reference number (in real app, this would come from server)
        const ref = 'ECDC-' + Date.now().toString().slice(-6);
        document.getElementById('applicationRef').textContent = ref;
      })
      .catch(error => {
        console.error('Error:', error);
        alert('There was an error submitting your application. Please try again.');
      });
    });
  </script>
</body>
</html>