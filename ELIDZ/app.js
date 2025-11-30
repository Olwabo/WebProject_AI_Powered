document.addEventListener("DOMContentLoaded", () => {

    // ======================
    // REGISTER USER
    // ======================
   document.getElementById("registerForm").addEventListener("submit", function(e){
    e.preventDefault();

    const role = document.getElementById("role").value;
    const fullName = document.getElementById("fullName").value.trim();
    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value.trim();
    const businessName = document.getElementById("businessName").value.trim();
    const businessType = document.getElementById("businessType").value.trim();
    const location = document.getElementById("location").value.trim();
    const fundingNeed = document.getElementById("fundingNeed").value.trim();
    const reasonForFunding = document.getElementById("reasonForFunding").value.trim();

    if(!role){
        alert("Please select a role!");
        return;
    }

    let users = JSON.parse(localStorage.getItem("registeredUsers")) || [];

    // Check if email already exists
    if(users.find(u => u.email === email)){
        alert("Email already registered!");
        return;
    }

    const newUser = {
        fullName,
        email,
        password,
        businessName: role === "user" ? businessName : "",
        businessType: role === "user" ? businessType : "",
        location: role === "user" ? location : "",
        fundingNeed: role === "user" ? fundingNeed : "",
        reasonForFunding: role === "user" ? reasonForFunding : "",
        role,
        approved: role === "admin" ? true : false, // admins auto-approved
        lastLoggedIn: null
    };

    users.push(newUser);
    localStorage.setItem("registeredUsers", JSON.stringify(users));

    alert("Registration successful! You can now login.");
    window.location.href = "login.html";
});


    // ======================
    // LOGIN USER
    // ======================
    if (document.getElementById("loginForm")) {
        document.getElementById("loginForm").addEventListener("submit", function(e){
            e.preventDefault();
            let stored = JSON.parse(localStorage.getItem("user"));

            if (!stored) {
                alert("No account found!");
                return;
            }

            if (stored.email === document.getElementById("loginEmail").value &&
                stored.password === document.getElementById("loginPassword").value) {

                localStorage.setItem("loggedIn", "true");
                window.location.href = "dashboard.html";
            } else {
                alert("Incorrect login details");
            }
        });
    }

    // ======================
    // LOAD PROFILE
    // ======================
    if (document.getElementById("profileDetails")) {
        let user = JSON.parse(localStorage.getItem("user"));
        let finance = JSON.parse(localStorage.getItem("finance")) || {};

        document.getElementById("profileDetails").innerHTML = `
            <h3>Personal & Business Info</h3>
            <p><strong>Full Name:</strong> ${user.fullName}</p>
            <p><strong>Email:</strong> ${user.email}</p>
            <p><strong>Business Name:</strong> ${user.businessName}</p>
            <p><strong>Business Type:</strong> ${user.businessType}</p>
            <p><strong>Location:</strong> ${user.location}</p>
            <p><strong>Funding Need:</strong> ${user.fundingNeed}</p>
            <p><strong>Reason for Funding:</strong> ${user.reasonForFunding}</p>

            <h3>Financial & Sales Info</h3>
            ${finance.dailySales ? `<p><strong>Daily Sales Count:</strong> ${finance.dailySales}</p>` : ''}
            ${finance.productPrice ? `<p><strong>Product Price:</strong> ${finance.productPrice}</p>` : ''}
            ${finance.daysOfOperation ? `<p><strong>Days of Operation:</strong> ${finance.daysOfOperation}</p>` : ''}
            ${finance.revenueFluctuation ? `<p><strong>Revenue Fluctuation:</strong> ${finance.revenueFluctuation}</p>` : ''}
            ${finance.monthlyIncome ? `<p><strong>Estimated Monthly Income:</strong> ${finance.monthlyIncome}</p>` : ''}
            ${finance.businessExpenses ? `<p><strong>Business Expenses:</strong> ${finance.businessExpenses}</p>` : ''}
            ${finance.transactionHistory ? `<p><strong>Transaction History:</strong> ${finance.transactionHistory}</p>` : ''}
            ${finance.businessEarnings ? `<p><strong>Business Earnings:</strong> ${finance.businessEarnings}</p>` : ''}
            ${finance.salesPerDay ? `<p><strong>Number of Sales Per Day:</strong> ${finance.salesPerDay}</p>` : ''}
            ${finance.pricePerProduct ? `<p><strong>Price Per Product:</strong> ${finance.pricePerProduct}</p>` : ''}
            ${finance.salesConsistency ? `<p><strong>Sales Consistency:</strong> ${finance.salesConsistency}</p>` : ''}
            ${finance.monthlyRevenuePatterns ? `<p><strong>Monthly Revenue Patterns:</strong> ${finance.monthlyRevenuePatterns}</p>` : ''}
        `;
    }

    // ======================
    // FINANCIAL INFO FORM
    // ======================
    if (document.getElementById("financeForm")) {
        document.getElementById("financeForm").addEventListener("submit", function(e){
            e.preventDefault();

            let finance = {
                dailySales: document.getElementById("dailySales").value,
                productPrice: document.getElementById("productPrice").value,
                daysOfOperation: document.getElementById("daysOperation").value,
                revenueFluctuation: document.getElementById("revenueFluctuation").value,
                monthlyIncome: document.getElementById("monthlyIncome").value,
                businessExpenses: document.getElementById("businessExpenses").value,
                transactionHistory: document.getElementById("transactionHistory").value,
                businessEarnings: document.getElementById("businessEarnings").value,
                salesPerDay: document.getElementById("salesPerDay").value,
                pricePerProduct: document.getElementById("pricePerProduct").value,
                salesConsistency: document.getElementById("salesConsistency").value,
                monthlyRevenuePatterns: document.getElementById("monthlyRevenuePatterns").value
            };

            localStorage.setItem("finance", JSON.stringify(finance));
            alert("Financial information saved successfully!");
            window.location.href = "dashboard.html";
        });
    }

    // ======================
    // MATCHES
    // ======================
    if (document.getElementById("matchesList")) {
        document.getElementById("matchesList").innerHTML = `
            <div class="card">
                <h3>Small Business Growth Grant</h3>
                <p>Funding up to R250,000 available.</p>
                <button class="btn">View Details</button>
            </div>
            <div class="card">
                <h3>Startup Seed Fund</h3>
                <p>Funding for new entrepreneurs.</p>
                <button class="btn">View Details</button>
            </div>
        `;
    }

    // ======================
    // SUBMITTED APPLICATIONS
    // ======================
    if (document.getElementById("submittedList")) {
        document.getElementById("submittedList").innerHTML = `<p>No submitted applications yet.</p>`;
    }

    // ======================
    // MESSAGES
    // ======================
    if (document.getElementById("messageBox")) {
        document.getElementById("messageBox").innerHTML = `<p>No new messages.</p>`;
    }

});

// ======================
// SUBMIT APPLICATION
// ======================
function submitApplication() {
    alert("Application submitted successfully!");
    window.location.href = "submitted.html";
}
