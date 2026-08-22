<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rojgar Yuba - Professional Youth Community</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Styling */
        :root {
            --primary-color: #0a66c2;
            --text-dark: #333;
            --text-light: #666;
            --bg-gray: #f3f2ef;
            --white: #ffffff;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            color: var(--text-dark);
            background-color: var(--white);
        }

        a {
            text-decoration: none;
            color: var(--text-light);
        }

        a:hover {
            color: var(--primary-color);
        }

        /* 1. Navigation */
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 5%;
            background-color: var(--white);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary-color);
        }

        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            font-size: 14px;
        }

        .nav-item i {
            font-size: 18px;
            margin-bottom: 5px;
        }

        .auth-buttons button {
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: bold;
            cursor: pointer;
            border: 1px solid var(--primary-color);
        }

        .btn-join {
            background-color: transparent;
            color: var(--primary-color);
            margin-right: 10px;
        }

        .btn-join:hover {
            background-color: rgba(10, 102, 194, 0.1);
        }

        .btn-sign-in {
            background-color: var(--primary-color);
            color: var(--white);
        }

        .btn-sign-in:hover {
            background-color: #004182;
        }

        /* Sections General */
        section {
            padding: 60px 5%;
        }

        .bg-gray {
            background-color: var(--bg-gray);
        }

        h2 {
            font-size: 32px;
            font-weight: 300;
            margin-bottom: 20px;
        }

        /* Hero Section */
        .hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 40px;
        }

        .hero-content {
            flex: 1;
        }

        .hero h1 {
            font-size: 48px;
            font-weight: 200;
            color: #8f5849;
        }

        .auth-options {
            display: flex;
            flex-direction: column;
            gap: 15px;
            max-width: 350px;
            margin-top: 30px;
        }

        .auth-options button {
            padding: 15px;
            border-radius: 25px;
            border: 1px solid #ccc;
            background: var(--white);
            font-size: 16px;
            cursor: pointer;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            transition: background 0.3s;
        }

        .auth-options button:hover {
            background: var(--bg-gray);
        }

        .hero-image {
            flex: 1;
            text-align: center;
            font-size: 150px;
            color: var(--primary-color);
        }

        /* Tags/Pills for Categories */
        .tag-container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 20px;
        }

        .tag {
            padding: 15px 25px;
            border: 1px solid #ccc;
            border-radius: 30px;
            background: var(--white);
            font-weight: bold;
            color: var(--text-dark);
            cursor: pointer;
            transition: all 0.3s;
        }

        .tag:hover {
            border-color: var(--primary-color);
            box-shadow: 0 0 5px rgba(10, 102, 194, 0.3);
        }

        /* 5. Footer */
        footer {
            background-color: var(--white);
            padding: 40px 5%;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            border-top: 1px solid #ddd;
        }

        .footer-col {
            margin-bottom: 20px;
            min-width: 200px;
        }

        .footer-col h4 {
            font-size: 16px;
            margin-bottom: 15px;
        }

        .footer-col ul {
            list-style: none;
            padding: 0;
        }

        .footer-col ul li {
            margin-bottom: 10px;
        }

        .footer-col ul li a {
            font-size: 14px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero {
                flex-direction: column;
            }
            .nav-links {
                display: none; /* Mobile menu hidden for simplicity in this demo */
            }
        }
    </style>
</head>
<body>

    <nav>
        <div class="logo">Rojgar Yuba</div>
        <div class="nav-links">
            <a href="#" class="nav-item"><i class="fa-solid fa-newspaper"></i>Articles</a>
            <a href="#" class="nav-item"><i class="fa-solid fa-user-group"></i>People</a>
            <a href="#" class="nav-item"><i class="fa-solid fa-book-open"></i>Learning</a>
            <a href="#" class="nav-item"><i class="fa-solid fa-briefcase"></i>Jobs</a>
            <a href="#" class="nav-item"><i class="fa-solid fa-gamepad"></i>Games</a>
        </div>
        <div class="auth-buttons">
            <button class="btn-join" onclick="showAlert('Join Now clicked')">Join now</button>
            <button class="btn-sign-in" onclick="showAlert('Sign In clicked')">Sign in</button>
        </div>
    </nav>

    <header class="hero">
        <div class="hero-content">
            <h1>Welcome to your professional youth community</h1>
            <div class="auth-options">
                <button onclick="showAlert('Google Login')"><i class="fa-brands fa-google" style="color: #DB4437;"></i> Continue with Google</button>
                <button onclick="showAlert('Microsoft Login')"><i class="fa-brands fa-microsoft" style="color: #F25022;"></i> Continue with Microsoft</button>
                <button onclick="showAlert('Email Login')"><i class="fa-solid fa-envelope"></i> Sign in with email</button>
            </div>
        </div>
        <div class="hero-image">
            <i class="fa-solid fa-laptop-code"></i>
        </div>
    </header>

    <section class="bg-gray explore">
        <h2>Explore collaborative articles & industries</h2>
        <p>Experts add insights directly into articles to unlock community knowledge.</p>
        <div class="tag-container">
            <div class="tag">Marketing</div>
            <div class="tag">Public Administration</div>
            <div class="tag">Healthcare</div>
            <div class="tag">Engineering</div>
            <div class="tag">IT Services</div>
        </div>
        <br>
        <h2>Learn the skills you need to succeed</h2>
        <p>Choose specific topics to learn about and grow your career.</p>
    </section>

    <section class="jobs">
        <h2>Find the right job or internship for you</h2>
        <div class="tag-container">
            <div class="tag">Administrative Assistant</div>
            <div class="tag">Retail Associate</div>
            <div class="tag">Customer Service</div>
            <div class="tag">Operations</div>
        </div>
        <br><br>
        <h2>Connecting Talent with Opportunity</h2>
        <div class="tag-container">
            <button class="tag" style="background-color: var(--primary-color); color: white;" onclick="showAlert('Post a Job form opening...')">
                <i class="fa-solid fa-plus"></i> Post your job for millions to see
            </button>
            <button class="tag" onclick="showAlert('Open to Work enabled!')">
                <i class="fa-solid fa-bullhorn"></i> Open To Work
            </button>
        </div>
    </section>

    <section class="bg-gray tools">
        <h2>Discover the best software tools</h2>
        <p>Help young professionals or small businesses grow.</p>
        <div class="tag-container">
            <div class="tag"><i class="fa-solid fa-users-gear"></i> CRM Software</div>
            <div class="tag"><i class="fa-solid fa-list-check"></i> Project Management Software</div>
            <div class="tag"><i class="fa-solid fa-cart-shopping"></i> E-Commerce Platforms</div>
        </div>
    </section>

    <footer>
        <div class="footer-col">
            <div class="logo" style="font-size: 20px; margin-bottom: 10px;">Rojgar Yuba</div>
            <p style="font-size: 14px; color: var(--text-light);">Empowering the next generation of professionals.</p>
        </div>
        <div class="footer-col">
            <h4>Directories</h4>
            <ul>
                <li><a href="#">Members</a></li>
                <li><a href="#">Jobs</a></li>
                <li><a href="#">Companies</a></li>
                <li><a href="#">Schools</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Business Solutions</h4>
            <ul>
                <li><a href="#">Talent</a></li>
                <li><a href="#">Marketing</a></li>
                <li><a href="#">Sales</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Legal</h4>
            <ul>
                <li><a href="#">Privacy Policy</a></li>
                <li><a href="#">User Agreement</a></li>
                <li><a href="#">Cookie Policy</a></li>
                <li><a href="#">Community Guidelines</a></li>
            </ul>
        </div>
    </footer>

    <script>
        // Simple function to demonstrate JS functionality
        function showAlert(message) {
            alert(message);
        }

        // Add simple hover effects via JS (optional, as CSS does this well, but demonstrates JS usage)
        const tags = document.querySelectorAll('.tag');
        tags.forEach(tag => {
            tag.addEventListener('click', function() {
                // Ignore clicks on buttons that already have inline onclick events in this demo
                if(this.tagName.toLowerCase() !== 'button') {
                    console.log('User explored category: ' + this.innerText);
                }
            });
        });
    </script>
</body>
</html>