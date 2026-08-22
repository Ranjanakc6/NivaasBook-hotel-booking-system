<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sessionRole = $_SESSION['role'] ?? null;
$isAdminLoggedIn = ($sessionRole === 'admin') || isset($_SESSION['admin_id']);
$isClientLoggedIn = !$isAdminLoggedIn && (($sessionRole === 'client') || isset($_SESSION['client_id']));
$loggedInName = trim((string) ($_SESSION['user_name'] ?? ''));
$loyaltyCtaHref = $isClientLoggedIn ? '../client/home.php' : '../auth/register.php';
$loyaltyCtaLabel = $isClientLoggedIn ? 'Go to My Home' : 'Create Free Account';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Services | NivaasBook</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../Style.css">
    <style>
        /* --- Root Variables & Resets --- */
:root {
    --primary-blue: #003580;
    --secondary-blue: #004fa3;
    --accent-gold: #ffc44e;
    --text-dark: #2d3436;
    --text-muted: #636e72;
    --bg-light: #f8f9fa;
    --white: #ffffff;
    --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    --transition: all 0.3s ease;
}

/* Ensure padding doesn't break width */
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    line-height: 1.6;
    color: var(--text-dark);
}

/* ================= NAVBAR ================= */
.navbar {
    position: fixed;
    top: 0;
    width: 100%;
    /* Changed to 100% for better fit */
    z-index: 1000;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(5px);
    padding: 1px 1px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-sizing: border-box;
}

.navbar .logo img {
    height: 70px;
    pointer-events: none;
}

.navbar ul {
    list-style: none;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    width: 100%;
    gap: 25px;
    margin: 0;
    padding: 0 0 0 24px;
}

.navbar a {
    color: white;
    text-decoration: none;
    font-weight: 500;
}

.navbar a:hover {
    color: var(--booking-yellow);
}

.user-menu-item {
    margin-right: 0;
    position: relative;
}

.auth-item {
    margin-right: 0;
}

.user-menu > summary {
    list-style: none;
}

.user-menu > summary::-webkit-details-marker {
    display: none;
}

/* --- Hero Section --- */
.services-hero {
    height: 60vh;
    min-height: 400px;
    background: linear-gradient(rgba(0, 53, 128, 0.7), rgba(0, 0, 0, 0.5)), 
                url('../admin/images/sarangkot-mountain-lodge.jpg') no-repeat center center/cover;
    margin-top: 2px; /* Space for navbar */
    display: flex;
    align-items: center;
}

.hero-overlay {
    width: 100%;
    padding: 0 5%;
    color: var(--white);
}

.hero-text-box h1 {
    font-size: clamp(2.2rem, 5vw, 3.5rem);
    font-weight: 800;
    margin-bottom: 15px;
}

.hero-text-box p {
    font-size: 1.2rem;
    max-width: 600px;
    margin-bottom: 30px;
    opacity: 0.9;
}

.hero-stats {
    display: flex;
    gap: 40px;
}

.stat span {
    display: block;
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--accent-gold);
}

.stat p { font-size: 0.9rem; margin: 0; }

/* --- Services Main Grid Section --- */
.services-main {
    padding: 80px 20px;
    background-color: var(--bg-light);
}

.container {
    max-width: 1200px;
    margin: 0 auto;
}

.section-header {
    text-align: center;
    margin-bottom: 60px;
}

.subtitle {
    color: var(--secondary-blue);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 2px;
    font-size: 0.85rem;
}

.section-header h2 {
    font-size: 2.2rem;
    color: var(--primary-blue);
    margin-top: 10px;
}

.divider {
    width: 50px;
    height: 4px;
    background: var(--accent-gold);
    margin: 15px auto;
}

/* Grid Layout Fix */
.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 30px;
}

.service-card {
    background: var(--white);
    padding: 40px 30px;
    border-radius: 15px;
    box-shadow: var(--card-shadow);
    transition: var(--transition);
    border: 1px solid transparent;
    display: flex;
    flex-direction: column;
    align-items: center; /* Center content for that "lodging" look */
    text-align: center;
}

.service-card:hover {
    transform: translateY(-10px);
    border-color: var(--primary-blue);
}

.icon-wrapper {
    width: 70px;
    height: 70px;
    background: #eef2f7;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    color: var(--primary-blue);
    margin-bottom: 20px;
}

.service-card:hover .icon-wrapper {
    background: var(--secondary-blue);
    color: var(--white);
}

.service-card h3 {
    margin-bottom: 12px;
    font-size: 1.4rem;
    color: var(--primary-blue);
}

.service-card p {
    color: var(--text-muted);
    font-size: 0.95rem;
    margin-bottom: 20px;
}

/* List Styling Fix */
.card-list {
    list-style: none;
    width: 100%;
    text-align: left; /* Align checkmarks to the left */
    padding-left: 20%; /* Optional: centers the block of text */
}

.card-list li {
    font-size: 0.9rem;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-list i {
    color: #2ecc71;
    font-size: 1rem;
}

/* --- Loyalty Banner --- */
.loyalty-banner {
    background: var(--primary-blue);
    color: var(--white);
    padding: 65px 20px;
    text-align: center;
}

.btn-loyalty {
    background: var(--accent-gold);
    color: var(--primary-blue);
    padding: 12px 35px;
    text-decoration: none;
    font-weight: 700;
    border-radius: 5px;
    display: inline-block;
    margin-top: 20px;
    transition: var(--transition);
}

.btn-loyalty:hover {
    background: var(--white);
}

/* --- Mobile Fixes --- */
@media (max-width: 768px) {
    .navbar {
        padding: 10px 14px;
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }

    .navbar .logo img {
        height: 54px;
    }

    .navbar ul {
        width: 100%;
        padding: 0;
        gap: 10px;
        justify-content: flex-start;
        flex-wrap: wrap;
    }

    .services-hero {
        min-height: 300px;
    }

    .hero-overlay {
        padding: 0 16px;
    }

    .hero-text-box p {
        font-size: 1rem;
    }

    .hero-stats {
        gap: 20px;
        flex-wrap: wrap;
    }
    
    .card-list {
        padding-left: 0;
    }

    .services-main {
        padding: 52px 14px;
    }

    .services-grid {
        grid-template-columns: 1fr;
        gap: 18px;
    }

    .service-card {
        padding: 24px 18px;
    }
}

@media (max-width: 480px) {
    .hero-text-box h1 {
        font-size: 1.9rem;
    }

    .hero-stats {
        gap: 14px;
    }
}
    </style>
</head>

<body>

    <nav class="navbar">
        <a href="../index.php" class="logo">
            <img src="../admin/images/logopic.png.png" alt="NivaasBook Logo">
        </a>
        <ul>
            <li><a href="../index.php">Home</a></li>
            <li><a href="../index.php#Hotels">Hotels</a></li>
            <li><a href="services.php" class="active">Services</a></li>
            <li><a href="../contact/contact.php">Contact Us</a></li>
            <?php if ($isAdminLoggedIn): ?>
                <li class="user-menu-item">
                    <details class="user-menu">
                        <summary class="user-trigger">
                            <i class="fa-solid fa-circle-user"></i>
                            <span class="user-name">Hi, <?php echo htmlspecialchars($loggedInName !== '' ? $loggedInName : 'Admin'); ?></span>
                            <i class="fa-solid fa-chevron-down user-caret"></i>
                        </summary>
                        <div class="user-dropdown">
                            <a href="../admin/dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
                            <a href="../admin/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                        </div>
                    </details>
                </li>
            <?php elseif ($isClientLoggedIn): ?>
                <li class="user-menu-item">
                    <details class="user-menu">
                        <summary class="user-trigger">
                            <i class="fa-solid fa-circle-user"></i>
                            <span class="user-name">Hi, <?php echo htmlspecialchars($loggedInName !== '' ? $loggedInName : 'User'); ?></span>
                            <i class="fa-solid fa-chevron-down user-caret"></i>
                        </summary>
                        <div class="user-dropdown">
                            <a href="../client/home.php"><i class="fa-solid fa-house-user"></i> My Home</a>
                            <a href="../admin/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                        </div>
                    </details>
                </li>
            <?php else: ?>
                <li class="auth-item"><a href="../auth/login.php" class="login-btn"><i class="fa-solid fa-user"></i> Login</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <section class="services-hero">
        <div class="hero-overlay">
            <div class="hero-text-box">
                <h1>Our Premium Services</h1>
                <p>Beyond just a room—we provide a complete Nepalese hospitality experience.</p>
                <div class="hero-stats">
                    <div class="stat"><span>20k+</span>
                        <p>Properties</p>
                    </div>
                    <div class="stat"><span>24/7</span>
                        <p>Support</p>
                    </div>
                    <div class="stat"><span>100%</span>
                        <p>Secure</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="services-main">
        <div class="container">
            <div class="section-header">
                <span class="subtitle">Experience Excellence</span>
                <h2>What We Provide</h2>
                <div class="divider"></div>
            </div>

            <div class="services-grid">
                <div class="service-card">
                    <div class="icon-wrapper">
                        <i class="fa-solid fa-hotel"></i>
                    </div>
                    <h3>Luxury Lodging</h3>
                    <p>Access exclusive deals on 5-star hotels and boutique resorts across Kathmandu, Pokhara, and
                        beyond.</p>
                    <ul class="card-list">
                        <li><i class="fa-solid fa-circle-check"></i> Best Price Guarantee</li>
                        <li><i class="fa-solid fa-circle-check"></i> Verified Hygiene</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="icon-wrapper">
                        <i class="fa-solid fa-plane-arrival"></i>
                    </div>
                    <h3>Airport Transfers</h3>
                    <p>Pre-book reliable airport pickups. Our drivers wait for you even if your flight is delayed.</p>
                    <ul class="card-list">
                        <li><i class="fa-solid fa-circle-check"></i> Private Vehicles</li>
                        <li><i class="fa-solid fa-circle-check"></i> Fixed Pricing</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="icon-wrapper">
                        <i class="fa-solid fa-utensils"></i>
                    </div>
                    <h3>Gourmet Dining</h3>
                    <p>Book tables at top-rated hotel restaurants. Enjoy authentic Newari, Thakali, and International
                        cuisines.</p>
                    <ul class="card-list">
                        <li><i class="fa-solid fa-circle-check"></i> Complimentary Drinks</li>
                        <li><i class="fa-solid fa-circle-check"></i> Table Reservations</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="icon-wrapper">
                        <i class="fa-solid fa-mountain-sun"></i>
                    </div>
                    <h3>Guided Tours</h3>
                    <p>Customized trekking and sightseeing packages curated by local experts specifically for our
                        guests.</p>
                    <ul class="card-list">
                        <li><i class="fa-solid fa-circle-check"></i> Certified Guides</li>
                        <li><i class="fa-solid fa-circle-check"></i> Safety First</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="icon-wrapper">
                        <i class="fa-solid fa-vault"></i>
                    </div>
                    <h3>Secure Payments</h3>
                    <p>Safe and encrypted transactions via eSewa, Khalti, and major International Credit Cards.</p>
                    <ul class="card-list">
                        <li><i class="fa-solid fa-circle-check"></i> Instant Invoices</li>
                        <li><i class="fa-solid fa-circle-check"></i> Refund Policy</li>
                    </ul>
                </div>

                <div class="service-card">
                    <div class="icon-wrapper">
                        <i class="fa-solid fa-briefcase"></i>
                    </div>
                    <h3>Business Events</h3>
                    <p>Comprehensive MICE (Meetings, Incentives, Conferences, Exhibitions) support for corporate
                        clients.</p>
                    <ul class="card-list">
                        <li><i class="fa-solid fa-circle-check"></i> Tech Equipment</li>
                        <li><i class="fa-solid fa-circle-check"></i> High-speed WiFi</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="loyalty-banner">
        <div class="loyalty-content">
            <h2>Join NivaasBook Rewards</h2>
            <p>Become a member today and unlock "Genius" discounts of up to 15% on your next booking.</p>
            <a href="<?php echo htmlspecialchars($loyaltyCtaHref); ?>" class="btn-loyalty"><?php echo htmlspecialchars($loyaltyCtaLabel); ?></a>
        </div>
    </section>

     <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-column">
                <h3>Support</h3>
                <ul>
                    <li><a href="#">Manage your trips</a></li>
                    <li><a href="#">Contact Customer Service</a></li>
                    <li><a href="#">Safety resource centre</a></li>
                    <li><a href="#">Double meal</a></li>
                    <li><a href="#">Safety resource centre</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Discover</h3>
                <ul>
                    <li><a href="#">Genius loyalty programme</a></li>
                    <li><a href="#">Seasonal and holiday deals</a></li>
                    <li><a href="#">Travel articles</a></li>
                    <li><a href="#">Traveller Reviews Awards</a></li>
                    <li><a href="#">NivaasBook for Travel Agents</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Terms and settings</h3>
                <ul>
                    <li><a href="privacy/privacy.php">Privacy Notice</a></li>
                    <li><a href="#">Terms of Service</a></li>
                    <li><a href="#">Accessibility Statement</a></li>
                    <li><a href="#">Modern Slavery Statement</a></li>
                    <li><a href="#">Human Rights Statement</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Partners</h3>
                <ul>
                    <li><a href="#">About us</a></li>
                    <li><a href="#">How we work</a></li>
                    <li><a href="#">Sustainability</a></li>
                    <li><a href="#">Investor relations</a></li>
                    <li><a href="#">Corporate contact</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>About</h3>
                <ul>
                    <li><a href="#">Extranet login</a></li>
                    <li><a href="#">Partner Help</a></li>
                    <li><a href="#">Careers</a></li>
                    <li><a href="#">Investor relations</a></li>
                    <li><a href="#">Content guidelines and reporting</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-divider"></div>

        <div class="footer-container footer-mid">
            <div class="footer-settings">
                <div class="setting-item">
                    <img src="../admin/images/Nepal Flag.jpeg" alt="Nepal Flag">
                    <span>NPR</span>
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
            </div>
            <div class="social-icons">
                <a href="#" target="_blank"><i class="fa-brands fa-facebook"></i></a>
                <a href="#" target="_blank"><i class="fa-brands fa-instagram"></i></a>
                <a href="#" target="_blank"><i class="fa-brands fa-twitter"></i></a>
            </div>
        </div>

        <div class="footer-copy-text">
            <p>NivaasBook is the leading provider of online travel and related services, operating all over Nepal only.</p>
            <p>&copy; 2025 - <?php echo date('Y'); ?> NivaasBook. All Rights Reserved.</p>
        </div>


</body>

</html>
