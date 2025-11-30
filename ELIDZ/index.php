<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AI-Powered SMME Funding Assistant</title>

<style>
    /* Reset and general styles */
    * { margin:0; padding:0; box-sizing:border-box; }
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #e6f3ff; /* light navy background for body */
        color: #333;
    }

    /* Top Navigation Bar */
    .navbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #0a2f66; /* navy color */
        padding: 15px 40px;
        color: white;
    }

    .navbar .logo img {
        height: 55px;
    }

    .navbar nav a {
        margin-left: 25px;
        text-decoration: none;
        color: white;
        font-weight: 600;
        transition: all 0.3s;
    }

    .navbar nav a:hover {
        color: #ffd700; /* subtle accent on hover */
    }

    /* Hero Section */
    .hero {
        text-align: center;
        padding: 100px 20px;
        background: #cce0ff; /* lighter navy */
        border-radius: 0 0 30px 30px;
    }

    .hero h1 {
        font-size: 3rem;
        margin-bottom: 15px;
        color: #0a2f66; /* dark navy for heading */
    }

    .hero p {
        font-size: 1.2rem;
        max-width: 700px;
        margin: 0 auto;
        color: #0a2f66cc; /* semi-transparent navy */
    }

    /* Footer placeholder */
    .footer {
        text-align: center;
        padding: 30px 20px;
        color: #0a2f66;
        font-size: 0.9rem;
    }

    /* Responsive */
    @media(max-width: 768px){
        .navbar { flex-direction: column; gap: 10px; }
        .hero h1 { font-size: 2.2rem; }
    }
</style>

</head>
<body>

<!-- Navigation Bar -->
<header class="navbar">
    <div class="logo">
        <img src="images/aidzLogo.jpg" alt="ELIDZ-STP Logo">
    </div>
    <nav>
        <a href="#">Our Funding</a>
        <a href="#">About Us</a>
        <a href="#">Knowledge</a>
        <a href="login.php">Login</a>
        <a href="register.php" class="btn">Get Started</a>
    </nav>
</header>

<!-- Hero Section -->
<section class="hero">
    <h1>AI-Powered SMME Funding Assistant</h1>
    <p>Find funding opportunities, get AI-matched results, auto-filled applications, and submit with one click.</p>
</section>

<!-- Optional footer -->
<div class="footer">
    &copy; 2025 ELIDZ-STP SMME Funding. All rights reserved.
</div>

</body>
</html>
