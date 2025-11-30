<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>AI‑Powered SMME Funding Assistant</title>

<style>
    /* RESET */
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html { scroll-behavior: smooth; }

    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #f7f9fc;
        color: #333;
        line-height: 1.6;
    }

    /* NAVBAR */
    .navbar {
        position: sticky;
        top: 0;
        background: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 40px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        z-index: 1000;
    }

    .navbar .logo img {
        height: 55px;
    }

    .navbar nav {
        display: flex;
        align-items: center;
    }

    .navbar nav a {
        margin-left: 30px;
        text-decoration: none;
        color: rgb(10, 47, 102);
        font-weight: 600;
        transition: color 0.3s;
        padding: 5px;
        font-size: 1rem; /* Added font size for nav links */
    }

    .navbar nav a:hover {
        color: #ffd700;
    }

    /* Dropdown menu for Get Started */
    .dropdown {
        position: relative;
        display: inline-block;
        margin-left: 30px;
    }

    .dropdown-toggle {
        color: rgb(10, 47, 102);
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        padding: 5px;
        transition: color 0.3s;
        font-size: 1rem; /* Added font size for dropdown */
    }

    .dropdown-toggle:hover {
        color: #ffd700;
    }

    .dropdown-menu {
        position: absolute;
        top: 40px;
        right: 0;
        background: white;
        min-width: 220px;
        border-radius: 8px;
        box-shadow: 0px 4px 15px rgba(0,0,0,0.15);
        padding: 15px 0;
        opacity: 0;
        transform: translateY(10px);
        pointer-events: none;
        transition: all 0.4s ease;
        z-index: 2000;
    }

    .dropdown-menu a {
        display: block;
        padding: 12px 20px;
        text-decoration: none;
        color: rgb(10, 47, 102);
        font-weight: 500;
        transition: background 0.2s;
        font-size: 0.95rem; /* Added font size for dropdown items */
    }

    .dropdown-menu a:hover {
        background: #e6f3ff;
    }

    /* Show on hover or when cursor is over dropdown menu */
    .dropdown:hover .dropdown-menu,
    .dropdown .dropdown-menu:hover {
        opacity: 1;
        transform: translateY(0px);
        pointer-events: auto;
    }

    /* HERO SECTION */
    .hero {
        position: relative;
        height: 60vh; /* Slightly reduced height */
        background-image: linear-gradient(rgba(10, 47, 102, 0.6), rgba(10, 47, 102, 0.6)),
                          url('images/meeting.jpg');
        background-size: cover;
        background-position: center;
        background-attachment: fixed;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: white;
        overflow: hidden;
    }

    .hero::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.3);
        z-index: 1;
    }

    .hero-content {
        position: relative;
        z-index: 2;
        max-width: 800px;
        padding: 0 20px;
        animation: fadeInUp 1s ease-out;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .hero h2 {
        font-size: 2.5rem; /* Reduced from 3.5rem */
        margin-bottom: 20px;
        font-weight: 700;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        line-height: 1.3;
        color: white;
    }

    .hero p {
        font-size: 1.2rem; /* Reduced from 1.4rem */
        margin-bottom: 30px;
        opacity: 0.95;
        text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
        color: white;
        line-height: 1.5;
    }

    .hero .cta-button {
        display: inline-block;
        background: #ffd700;
        color: #0a2f66;
        padding: 14px 28px; /* Slightly reduced padding */
        border-radius: 50px;
        text-decoration: none;
        font-weight: 600;
        font-size: 1rem; /* Reduced from 1.1rem */
        transition: transform 0.3s, box-shadow 0.3s;
    }

    .hero .cta-button:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(255, 215, 0, 0.3);
    }

    /* SECTIONS */
    section {
        padding: 60px 20px; /* Reduced padding */
    }
    .section-light {
        background: #ffffff;
    }
    .section-dark {
        background: #e6f3ff;
    }

    section h2 {
        font-size: 2rem; /* Reduced from 2.5rem */
        margin-bottom: 20px;
        color: #0a2f66;
        text-align: center;
        font-weight: 600;
    }

    section p {
        max-width: 800px;
        margin: 0 auto 20px auto;
        font-size: 1rem; /* Reduced from 1.1rem */
        color: #0a2f66;
        text-align: center;
        line-height: 1.6;
    }

    /* FOOTER */
    .footer {
        text-align: center;
        padding: 25px 20px; /* Reduced padding */
        color: #0a2f66;
        font-size: 0.85rem; /* Reduced from 0.9rem */
        margin-top: 40px; /* Reduced margin */
    }

    /* RESPONSIVE */
    @media (max-width: 768px) {
        .navbar { 
            flex-direction: column; 
            gap: 10px; 
            padding: 15px; 
        }
        .navbar nav { 
            flex-direction: column; 
            gap: 10px; 
        }
        .navbar nav a {
            margin-left: 0;
            font-size: 0.95rem;
        }
        .dropdown { 
            margin-left: 0; 
        }
        .hero { 
            height: 50vh; /* Further reduced for mobile */
            background-attachment: scroll; 
        }
        .hero h2 { 
            font-size: 2rem; /* Smaller for mobile */
        }
        .hero p { 
            font-size: 1.1rem; /* Smaller for mobile */
        }
        section {
            padding: 40px 20px; /* Reduced for mobile */
        }
        section h2 {
            font-size: 1.8rem; /* Smaller for mobile */
        }
        section p {
            font-size: 0.95rem; /* Smaller for mobile */
        }
    }

    @media (max-width: 480px) {
        .hero h2 { 
            font-size: 1.8rem; 
        }
        .hero p { 
            font-size: 1rem; 
        }
        .hero .cta-button {
            padding: 12px 24px;
            font-size: 0.95rem;
        }
    }
</style>
</head>

<body>

<!-- NAVBAR -->
<header class="navbar">
    <div class="logo">
        <img src="images/aidzLogo.jpg" alt="Logo" />
    </div>
    <nav>
        <a href="#funding">Our Funding</a>
        <a href="#about">About Us</a>
        <a href="#knowledge">Knowledge</a>

        <!-- Dropdown Get Started -->
        <div class="dropdown">
            <a href="#" class="dropdown-toggle">Get Started ▾</a>
            <div class="dropdown-menu">
                <a href="register.php">Create Account</a>
                <a href="login.php">Login</a>
            </div>
        </div>
    </nav>
</header>

<!-- HERO -->
<section class="hero">
    <div class="hero-content">
        <h2>Empowering SMMEs With Easy, Fair, and Accessible Funding</h2>
        <p>A smart, simplified platform that helps entrepreneurs discover, apply for, and track funding opportunities powered by ELIDZ. Start your funding journey today — simple, guided, and stress-free.</p>
        <a href="register.php" class="cta-button">Get Started Today</a>
    </div>
</section>

<!-- ABOUT US -->
<section id="about" class="section-light">
    <h2>About Us</h2>
    <p>
        We are dedicated to supporting small and medium enterprises (SMMEs) by offering a powerful AI‑driven funding platform. Our mission is to bridge the gap between SMMEs and the financial tools they need to grow.
    </p>
    <p>
        By combining traditional financial insights with innovation, we make funding accessible, transparent, and efficient.
    </p>
</section>

<!-- OUR FUNDING -->
<section id="funding" class="section-dark">
    <h2>Our Funding</h2>
    <p>
        Explore a variety of funding options tailored to SMMEs: from growth capital, working capital, to special incentive-based programs. Our AI matches you to the best-fit funding opportunities.
    </p>
    <p>
        Apply easily, and let us help you structure your application for maximum success.
    </p>
</section>

<!-- KNOWLEDGE HUB -->
<section id="knowledge" class="section-light">
    <h2>Knowledge Hub</h2>
    <p>
        Dive into our library of articles, guides, and tools. Whether you're new to business funding or experienced, you'll find tips, best practices, and insights to navigate the funding landscape.
    </p>
    <p>
        We keep our content up-to-date with the latest market trends, funding regulations, and business strategies.
    </p>
</section>

<!-- FOOTER -->
<div class="footer">
    &copy; 2025 ELIDZ‑STP SMME Funding Assistant. All rights reserved.
</div>

</body>
</html>