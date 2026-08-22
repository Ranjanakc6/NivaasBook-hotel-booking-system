<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../admin/db-config.php';

$schemaErrors = ensureRequiredTables($conn, ['contact_messages']);
$sessionRole = $_SESSION['role'] ?? null;
$isAdminLoggedIn = ($sessionRole === 'admin') || isset($_SESSION['admin_id']);
$isClientLoggedIn = !$isAdminLoggedIn && (($sessionRole === 'client') || isset($_SESSION['client_id']));
$loggedInName = trim((string) ($_SESSION['user_name'] ?? ''));

// Handle form submission
$success_message = "";
$error_message = "";

if (!empty($schemaErrors)) {
    $error_message = implode(' | ', $schemaErrors);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($schemaErrors)) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($subject) || empty($message)) {
        $error_message = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address!";
    } elseif (strlen($message) < 10) {
        $error_message = "Message must be at least 10 characters long!";
    } else {
        // Insert into database
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, phone, subject, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        
        if ($stmt) {
            $stmt->bind_param("sssss", $name, $email, $phone, $subject, $message);
            
            if ($stmt->execute()) {
                $success_message = "Thank you! Your message has been sent successfully. We will contact you soon.";
                
                // Send email (optional)
                $to = "nivaasbook@gmail.com";
                $safeName = preg_replace('/[\r\n]+/', ' ', $name);
                $safeEmail = preg_replace('/[\r\n]+/', ' ', $email);
                $email_subject = "New Contact Message from $safeName";
                $email_body = "Name: $safeName\nEmail: $safeEmail\nPhone: $phone\n\nSubject: $subject\n\nMessage:\n$message";
                $headers = "From: $safeEmail\r\nReply-To: $safeEmail";
                
                // Uncomment to enable email sending
                // mail($to, $email_subject, $email_body, $headers);
                
            } else {
                $error_message = "Error submitting form. Please try again later.";
            }
            $stmt->close();
        } else {
            $error_message = "Database error. Please try again later.";
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - NivaasBook</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../Style.css">
    <link rel="stylesheet" href="contact-styles.css">
</head>

<body>

    <!-- Navigation Bar -->
    <nav class="navbar">
        <a href="../index.php" class="logo">
            <img src="../admin/images/logopic.png" alt="NivaasBook">
        </a>
        <ul>
            <li><a href="../index.php#home">Home</a></li>
            <li><a href="../index.php#Hotels">Hotels</a></li>
            <li><a href="../services/services.php">Services</a></li>
            <li><a href="contact.php" class="active">Contact Us</a></li>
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

    <!-- Hero Section -->
    <section class="contact-hero">
        <h3>Contact Us</h3>
        <p>We're here to help and answer any question you might have</p>
    </section>

    <!-- Main Contact Section -->
    <section class="contact-main">
        <div class="contact-container">
            <!-- Contact Information -->
            <div class="contact-info-section">
                <h2>Get in Touch</h2>
                <p>Have a question or feedback? We'd love to hear from you. Please feel free to contact us using the form or the information below.</p>
                
                <div class="info-cards">
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </div>
                        <div class="info-content">
                            <h3>Address</h3>
                            <p>Dang, Nepal</p>
                            <p class="text-muted">Head Office</p>
                        </div>
                    </div>

                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fa-solid fa-phone"></i>
                        </div>
                        <div class="info-content">
                            <h3>Phone</h3>
                            <p><a href="tel:+977-9800000000">+977-9800000000</a></p>
                            <p class="text-muted">Available 24/7</p>
                        </div>
                    </div>

                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <div class="info-content">
                            <h3>Email</h3>
                            <p><a href="mailto:nivaasbook@gmail.com">nivaasbook@gmail.com</a></p>
                            <p class="text-muted">We'll respond within 24 hours</p>
                        </div>
                    </div>

                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                        <div class="info-content">
                            <h3>Business Hours</h3>
                            <p>Mon - Fri: 9:00 AM - 6:00 PM</p>
                            <p class="text-muted">Sat - Sun: Closed</p>
                        </div>
                    </div>
                </div>

                <!-- Social Media -->
                <div class="social-section">
                    <h3>Follow Us</h3>
                    <div class="social-links">
                        <a href="#" target="_blank" title="Facebook">
                            <i class="fa-brands fa-facebook-f"></i>
                        </a>
                        <a href="#" target="_blank" title="Twitter">
                            <i class="fa-brands fa-twitter"></i>
                        </a>
                        <a href="#" target="_blank" title="Instagram">
                            <i class="fa-brands fa-instagram"></i>
                        </a>
                        <a href="#" target="_blank" title="LinkedIn">
                            <i class="fa-brands fa-linkedin-in"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Contact Form -->
            <div class="contact-form-section">
                <h2>Send us a Message</h2>
                
                <!-- Status Messages -->
                <?php if ($success_message): ?>
                    <div class="alert alert-success">
                        <i class="fa-solid fa-check-circle"></i>
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="alert alert-error">
                        <i class="fa-solid fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <!-- Contact Form -->
                <form id="contactForm" method="POST" action="contact.php">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" placeholder="Your full name" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" placeholder="your@email.com" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" placeholder="+977 ..." required>
                        </div>
                        <div class="form-group">
                            <label for="subject">Subject *</label>
                            <select id="subject" name="subject" required>
                                <option value="">Select Subject</option>
                                <option value="General Inquiry">General Inquiry</option>
                                <option value="Booking Issue">Booking Issue</option>
                                <option value="Feedback">Feedback</option>
                                <option value="Partnership">Partnership Inquiry</option>
                                <option value="Technical Support">Technical Support</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" placeholder="Your message here..." rows="6" required></textarea>
                    </div>

                    <div class="form-footer">
                        <p class="text-muted">* Required fields</p>
                        <button type="submit" class="btn-submit">
                            <i class="fa-solid fa-paper-plane"></i> Send Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section">
        <h2>Frequently Asked Questions</h2>
        <div class="faq-container">
            <div class="faq-item">
                <div class="faq-header">
                    <h3>How do I make a reservation?</h3>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="faq-body">
                    <p>Simply visit our homepage, select your desired location, check-in and check-out dates, then browse available hotels. Click "View Details" on any hotel to select your room and proceed with booking.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-header">
                    <h3>What payment methods do you accept?</h3>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="faq-body">
                    <p>We accept Credit Card, Debit Card, Net Banking, Digital Wallets, and Pay at Hotel options. All transactions are secure and encrypted.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-header">
                    <h3>Can I cancel or modify my booking?</h3>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="faq-body">
                    <p>Yes, you can cancel or modify your booking from "My Bookings" section. Free cancellation is available for most bookings up to 24 hours before check-in.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-header">
                    <h3>How long does it take to receive confirmation?</h3>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="faq-body">
                    <p>Confirmation is immediate upon successful booking. You will receive a confirmation email within minutes with your booking ID and all details.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-header">
                    <h3>What if I have special requests?</h3>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="faq-body">
                    <p>You can mention any special requests (e.g., high floor, non-smoking room) in the contact form or contact us directly. We'll do our best to accommodate them.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-header">
                    <h3>Is my payment information secure?</h3>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="faq-body">
                    <p>Yes, all payment information is encrypted and secure. We use industry-standard SSL encryption and follow PCI DSS compliance for data protection.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-column">
                <h3>Support</h3>
                <ul>
                    <li><a href="#">Manage your trips</a></li>
                    <li><a href="contact.php">Contact Customer Service</a></li>
                    <li><a href="#">Safety resource centre</a></li>
                    <li><a href="#">Accessibility</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Discover</h3>
                <ul>
                    <li><a href="#">Genius loyalty programme</a></li>
                    <li><a href="#">Seasonal and holiday deals</a></li>
                    <li><a href="#">Travel articles</a></li>
                    <li><a href="#">Traveller Reviews Awards</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Terms and settings</h3>
                <ul>
                    <li><a href="#">Privacy Notice</a></li>
                    <li><a href="#">Terms of Service</a></li>
                    <li><a href="#">Accessibility Statement</a></li>
                    <li><a href="#">Modern Slavery Statement</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Partners</h3>
                <ul>
                    <li><a href="#">About us</a></li>
                    <li><a href="#">How we work</a></li>
                    <li><a href="#">Sustainability</a></li>
                    <li><a href="#">Investor relations</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>About</h3>
                <ul>
                    <li><a href="#">Extranet login</a></li>
                    <li><a href="#">Partner Help</a></li>
                    <li><a href="#">Careers</a></li>
                    <li><a href="#">Report a problem</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-divider"></div>

        <div class="footer-container footer-mid">
            <div class="footer-settings">
                <div class="setting-item">
                    <img src="../admin/images/np.png" alt="Nepal Flag">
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
    </footer>

    <script src="../Script.js"></script>
    <script src="contact-script.js"></script>

</body>

</html>
