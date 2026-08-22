<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$sessionRole = $_SESSION['role'] ?? null;
$isAdminLoggedIn = ($sessionRole === 'admin') || isset($_SESSION['admin_id']);
$isClientLoggedIn = !$isAdminLoggedIn && (($sessionRole === 'client') || isset($_SESSION['client_id']));
$loggedInName = trim((string) ($_SESSION['user_name'] ?? ''));
$loggedInEmail = trim((string) ($_SESSION['user_email'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NivaasBook</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="Style.css">
</head>

<body>

    <nav class="navbar">
        <a href="#home" class="logo">
            <img src="admin/images/logopic.png.png" alt="NivaasBook book">
        </a>
        <ul>
            <li><a href="#home">Home</a></li>
            <li><a href="#Hotels">Hotels</a></li>
            <li><a href="services/services.php">Services</a></li>
            <!-- <li><a href="javascript:void(0);" onclick="viewMyBookings()" class="login-btn"><i class="fa-solid fa-list-check"></i> My Bookings</a></li> -->
            <li><a href="contact/contact.php">Contact Us</a></li>
            <?php if ($isAdminLoggedIn): ?>
                <li class="user-menu-item">
                    <details class="user-menu">
                        <summary class="user-trigger">
                            <i class="fa-solid fa-circle-user"></i>
                            <span class="user-name">Hi, <?php echo htmlspecialchars($loggedInName !== '' ? $loggedInName : 'Admin'); ?></span>
                            <i class="fa-solid fa-chevron-down user-caret"></i>
                        </summary>
                        <div class="user-dropdown">
                            <a href="admin/dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
                            <a href="admin/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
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
                            <a href="client/home.php"><i class="fa-solid fa-house-user"></i> My Home</a>
                            <a href="admin/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                        </div>
                    </details>
                </li>
            <?php else: ?>
                <li class="auth-item"><a href="auth/login.php" class="login-btn"><i class="fa-solid fa-user"></i> Login</a></li>
            <?php endif; ?>
            <!-- onclick="openLoginModal()" -->
        </ul>
    </nav>

    <section id="loginModal" class="modal-overlay">
        <div class="form-container">
            <span class="close-btn" onclick="closeLoginModal()">&times;</span>

            <h2 style="margin-top: 0; text-align: center;">Welcome Back</h2>
            <p style="text-align: center; color: #666; margin-bottom: 20px;">Login to manage your bookings</p>

            <form id="loginForm" onsubmit="submitLogin(event)">

                <div class="input-group">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" id="loginEmail" class="icon-input" placeholder="Email Address" required>
                </div>

                <div class="input-group">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="loginPassword" class="icon-input" placeholder="Password" required>
                </div>

                <button type="submit">Login</button>

                <p class="signup-link">Don't have an account? <a href="#">Sign up</a></p>
            </form>
            <div id="loginConfirmation" style="color: green; text-align: center; margin-top: 10px;"></div>
        </div>
    </section>

    <section class="hero" id="home">
        <h1>Welcome to NivaasBook</h1>
        <!-- <p>Luxury • Comfort • Affordable</p> -->

        <!-- <div class="search-wrapper">
        <div class="search-box">
            <span class="icon">🏨</span>
            <input type="text" id="searchInput" placeholder="Search city, landmark or address">
            <span class="clear" id="clearBtn">✕</span>
        </div>
        <div id="suggestions"></div>

        <div id="hotelSuggestions"></div>
    </div> -->
        <div class="container">
            <h3>Find your next stay</h3>
            <p>Search low prices on hotels, homes and much more...</p>
            <div class="search-container">
                <!-- Hotel & Location Search -->
                <div class="search-input-group">
                    <i class="fa-solid fa-location-dot"></i>
                    <input type="text" id="locationSearch" placeholder="Where in Nepal?" list="nepalCities">
                    <datalist id="nepalCities">
                        <option value="Kathmandu"></option>
                        <option value="Pokhara"></option>
                        <option value="Lalitpur"></option>
                        <option value="Bhaktapur"></option>
                        <option value="Dang"></option>
                        <option value="Nepalgunj"></option>
                        <option value="Janakpur"></option>
                        <option value="Chitwan"></option>
                        <option value="Nagarkot"></option>
                        <option value="Ilam"></option>
                    </datalist>
                </div>

                <!-- Check-in Date -->
                <div class="search-input-group">
                    <i class="fa-regular fa-calendar-days"></i>
                    <input type="date" id="checkinDate" placeholder="Check-in">
                </div>

                <!-- Check-out Date -->
                <div class="search-input-group">
                    <i class="fa-regular fa-calendar-days"></i>
                    <input type="date" id="checkoutDate" placeholder="Check-out">
                </div>

                <div class="search-input-group occupancy-box" id="occupancyWrapper">
                    <i class="fa-regular fa-user"></i>
                    <div class="occupancy-display" onclick="toggleOccupancyDropdown()">
                        <span id="summaryText">1 Room, 2 Adults, 0 Children</span>
                        <i class="fa-solid fa-chevron-down"></i>
                    </div>

                    <div class="occupancy-dropdown" id="occupancyDropdown">
                        <div class="counter-row">
                            <span class="label">Rooms</span>
                            <div class="controls">
                                <button type="button" class="btn-minus" onclick="updateCount('rooms', -1)">−</button>
                                <span id="count-rooms" class="count-val">1</span>
                                <button type="button" class="btn-plus" onclick="updateCount('rooms', 1)">+</button>
                            </div>
                        </div>
                        <div class="counter-row">
                            <span class="label">Adults</span>
                            <div class="controls">
                                <button type="button" class="btn-minus" onclick="updateCount('adults', -1)">−</button>
                                <span id="count-adults" class="count-val">2</span>
                                <button type="button" class="btn-plus" onclick="updateCount('adults', 1)">+</button>
                            </div>
                        </div>
                        <div class="counter-row">
                            <span class="label">Children</span>
                            <div class="controls">
                                <button type="button" class="btn-minus" onclick="updateCount('children', -1)">−</button>
                                <span id="count-children" class="count-val">0</span>
                                <button type="button" class="btn-plus" onclick="updateCount('children', 1)">+</button>
                            </div>
                        </div>

                        <div class="done-container">
                            <button type="button" class="done-btn" onclick="toggleOccupancyDropdown()">Done</button>
                        </div>
                    </div>
                </div>
                <!-- Room Type Dropdown -->
                <div class="search-input-group dropdown-group">
                    <i class="fa-solid fa-bed"></i>
                    <select id="roomType" class="search-select">
                        <option value="">Select Room</option>
                        <option value="Standard">Standard</option>
                        <option value="Deluxe">Deluxe</option>
                        <option value="Suite">Suite</option>
                    </select>
                </div>

                <a href="javascript:void(0);" onclick="searchHotels()" class="btn-search">Search</a>
            </div>

            <!-- class="btn" -->
            <!-- <button class="btn-search">Search</button> -->
            <!-- </div>
            <a href="javascript:void(0);" onclick="openModal('')" class="btn-search">Book Now</a>
        </div> -->

    </section>

    <section class="features-section">
        <h2 class="section-title">Why NivaasBook?</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">📋✏️</div>
                <div class="feature-content">
                    <h4 class="feature-heading">Book now, pay at the property</h4>
                    <p class="feature-text">FREE cancellation on most rooms</p>
                </div>
            </div>

            <div class="feature-card">
                <div class="feature-icon">👍✨</div>
                <div class="feature-content">
                    <h4 class="feature-heading">10k reviews from fellow travellers</h4>
                    <p class="feature-text">Get trusted information from guests like you</p>
                </div>
            </div>

            <div class="feature-card">
                <div class="feature-icon">🌍📍</div>
                <div class="feature-content">
                    <h4 class="feature-heading">20k properties All over the Nepal</h4>
                    <p class="feature-text">Hotels, guest houses, apartments, and more...</p>
                </div>
            </div>

            <div class="feature-card">
                <div class="feature-icon">🎧💬</div>
                <div class="feature-content">
                    <h4 class="feature-heading">Trusted customer service you can rely on, 24/7</h4>
                    <p class="feature-text">We're always here to help</p>
                </div>
            </div>
        </div>
    </section>



    <section id="Hotels">
        <h2 class="section-title">Looking for the perfect stay?</h2>
        <div class="hotel-list">

            <div class="hotel-card">
                <img src="admin/images/vigreli.jpeg" alt="vingreli village resort">
                <div class="hotel-info">
                    <h3>Vingreli village resort</h3>
                    <p class="rating">⭐⭐⭐⭐☆ (4.5)</p>
                    <p class="price">Rs.1500-4500 / night</p>
                    <span class="available">Available</span>
                    <button onclick="showHotelDetails('Vingreli village resort')">View Details</button>
                </div>
            </div>

            <div class="hotel-card">
                <img src="admin/images/malaan.jpeg" alt="Hotel Mala Inn">
                <div class="hotel-info">
                    <h3>Hotel Mala Inn</h3>
                    <p class="rating">⭐⭐⭐⭐ (3.5)</p>
                    <p class="price">Rs.5000-6500 / night</p>
                    <span class="available">Available</span>
                    <button onclick="showHotelDetails('Hotel Mala Inn')">View Details</button>
                </div>
            </div>

            <div class="hotel-card">
                <img src="admin/images/Aloft.jpeg" alt="Aloft Hotel">
                <div class="hotel-info">
                    <h3>Aloft Hotel</h3>
                    <p class="rating">⭐⭐⭐⭐ (4.0)</p>
                    <p class="price">Rs.20,000+ / night</p>
                    <span class="available">Available</span>
                    <button onclick="showHotelDetails('Aloft Hotel')">View Details</button>
                </div>
            </div>

            <div class="hotel-card">
                <img src="admin/images/Pokhara Grande.jpeg" alt="Pokhara Grande Hotel">
                <div class="hotel-info">
                    <h3>Pokhara Grande Hotel</h3>
                    <p class="rating">⭐⭐⭐⭐ (4.6)</p>
                    <p class="price">Rs.9000+ / night</p>
                    <span class="available">Available</span>
                    <button onclick="showHotelDetails('Pokhara Grande Hotel')">View Details</button>
                </div>
            </div>

            <div class="hotel-card">
                <img src="admin/images/Mystic.jpeg" alt="Mystic Hotel">
                <div class="hotel-info">
                    <h3>Hotel Mystic Mountain</h3>
                    <p class="rating">⭐⭐⭐⭐ (4.0)</p>
                    <p class="price">Rs.13000+ / night</p>
                    <span class="available">Available</span>
                    <button onclick="showHotelDetails('Hotel Mystic Mountain')">View Details</button>
                </div>
            </div>

            <div class="hotel-card">
                <img src="admin/images/pauwa.jpeg" alt="Pauwa hotel">
                <div class="hotel-info">
                    <h3>Pauwa hotel</h3>
                    <p class="rating">⭐⭐⭐☆ (3.8)</p>
                    <p class="price">Rs. 1500-2000 / night</p>
                    <span class="available">Available</span>
                    <button onclick="showHotelDetails('Pauwa hotel')">View Details</button>
                </div>
            </div>

            <div class="hotel-card">
                <img src="admin/images/lumbini.jpeg" alt="Lumbini green hotel">
                <div class="hotel-info">
                    <h3>Lumbini green hotel</h3>
                    <p class="rating">⭐⭐⭐⭐⭐ (5.0)</p>
                    <p class="price">Rs. 5000-7000/ night</p>
                    <span class="available">Available</span>
                    <button onclick="showHotelDetails('Lumbini green hotel')">View Details</button>
                </div>
            </div>

            <div class="hotel-card">
                <img src="admin/images/Sarangkot Mountain Lodge.jpeg" alt="Sarangkot Mountain Lodge">
                <div class="hotel-info">
                    <h3>Sarangkot Mountain Lodge</h3>
                    <p class="rating">⭐⭐⭐⭐⭐ (5.0)</p>
                    <p class="price">Rs. 28000+/ night</p>
                    <span class="available">Available</span>
                    <button onclick="showHotelDetails('Sarangkot Mountain Lodge')">View Details</button>
                </div>
            </div>

        </div>
    </section>

    <!-- <div class="section-heading">
        <h2>Our Services</h2>
    </div>
    <section class="services" id="Services">
        <div class="service-card">
            <i class="fa-solid fa-spa"></i>
            <h3>Spa & Wellness</h3>
            <p>Relaxing spa and wellness therapy</p>
        </div>
        <div class="service-card">
            <i class="fa-solid fa-bed"></i>
            <h3>Comfortable Stay</h3>
            <p>Peaceful and comfortable rooms</p>
        </div>
        <div class="service-card">
            <i class="fa-solid fa-car"></i>
            <h3>Travel Support</h3>
            <p>Pickup, drop & travel assistance</p>
        </div>
        <div class="service-card">
            <i class="fa-solid fa-calendar-check"></i>
            <h3>Events</h3>
            <p>Events, meetings & celebrations</p>
        </div>
        <div class="service-card">
            <i class="fa-solid fa-utensils"></i>
            <h3>Restaurant</h3>
            <p>Delicious local & international food</p>
        </div>
        <div class="service-card">
            <i class="fa-solid fa-wifi"></i>
            <h3>Free Wi-Fi</h3>
            <p>High-speed internet throughout the hotel</p>
        </div>
    </section> -->

    <!-- <section id="rooms">
        <h2 class="section-title">Our Rooms</h2>
        <div class="rooms">
            <div class="room-card">
                <img src="admin/images/mini.photo.avif">
                <h3>Standard Room</h3>
                <p>Rs.2500 / night</p>
            </div>
            <div class="room-card">
                <img src="admin/images/mini2photo.jpg">
                <h3>Deluxe Room</h3>
                <p>Rs.3500 / night</p>
            </div>
            <div class="room-card">
                <img src="admin/images/mini3photo.webp">
                <h3>Suite</h3>
                <p>Rs.4000 / night</p>
            </div>
        </div>
    </section> -->

    <section id="reservation">
        <div class="form-container">
            <span class="close-btn" onclick="closeModal()">&times;</span>

            <h2 style="margin-top: 0; text-align: center;">Complete Your Booking</h2>

            <form id="reservationForm" onsubmit="submitForm(event)">
                <label>Hotel Name</label>
                <input type="text" id="hotelName" placeholder="Hotel Name" readonly required>

                <label>Guest Information</label>
                <input type="text" id="name" placeholder="Full Name" required value="<?php echo htmlspecialchars($isClientLoggedIn ? $loggedInName : ''); ?>">
                <input type="email" id="email" placeholder="Email Address" required value="<?php echo htmlspecialchars($isClientLoggedIn ? $loggedInEmail : ''); ?>" <?php echo ($isClientLoggedIn && $loggedInEmail !== '') ? 'readonly' : ''; ?>>
                <input type="tel" id="phone" placeholder="Phone Number" required>

                <label>Booking Details</label>
                <input type="text" id="checkinInput" placeholder="Check-in Date" readonly required>
                <input type="text" id="checkoutInput" placeholder="Check-out Date" readonly required>
                <input type="text" id="roomTypeInput" placeholder="Room Type" readonly required>

                <label>Payment Method</label>
                <select id="paymentMethod" required>
                    <option value="">Select Payment Method</option>
                    <option value="Credit Card">Credit Card</option>
                    <option value="Debit Card">Debit Card</option>
                    <option value="Net Banking">Net Banking</option>
                    <option value="Pay at Hotel">Pay at Hotel</option>
                    <option value="Digital Wallet">Digital Wallet</option>
                </select>

                <button type="submit">Confirm Booking</button>
            </form>
            <div id="confirmation" style="color: green; text-align: center; margin-top: 10px;"></div>
        </div>
    </section>
    <!-- 
    <section id="contact">
        <h2 class="section-title">Contact Us</h2>
        <p style="text-align:center;">
            📧 nivaasbook@gmail.com <br>
            📞 +977-9800000000 <br>
            📍 Dang, Nepal
        </p>
    </section> -->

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
                    <li><a href="#">Privacy Notice</a></li>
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
                    <img src="admin/images/Nepal Flag.jpeg" alt="Nepal Flag">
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

        <!-- <div class="footer-container footer-bottom">
            <div class="payment-icons">
                <i class="fa-brands fa-cc-visa"></i>
                <i class="fa-brands fa-cc-mastercard"></i>
                <i class="fa-brands fa-cc-amex"></i>
                <i class="fa-brands fa-cc-paypal"></i>
            </div>
        </div> -->
        <div class="footer-copy-text">
            <p>NivaasBook is the leading provider of online travel and related services, operating all over Nepal only.</p>
            <p>&copy; 2025 - <?php echo date('Y'); ?> NivaasBook. All Rights Reserved.</p>
        </div>

    </footer>
    <script src="Script.js"></script>

</body>

</html>