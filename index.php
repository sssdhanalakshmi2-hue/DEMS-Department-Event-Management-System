<?php
// DEMS - Department Event Management System
session_start();

$is_logged_in = isset($_SESSION["student_id"]);
$student_name = $is_logged_in
    ? htmlspecialchars($_SESSION["student_name"] ?? "Student")
    : "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>DEMS | Department Event Management System</title>

    <meta name="description"
          content="Discover college events, explore competitions and register online.">

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        /* Student Account Menu */
        .account-menu {
            position: relative;
            margin-left: 15px;
        }

        .account-menu summary {
            list-style: none;
            cursor: pointer;
            width: 43px;
            height: 43px;
            border-radius: 50%;
            background: #7653ed;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.3s ease;
        }

        .account-menu summary::-webkit-details-marker {
            display: none;
        }

        .account-menu summary:hover {
            background: #5d3bd1;
            transform: translateY(-2px);
        }

        .account-menu summary svg {
            width: 22px;
            height: 22px;
        }

        .account-dropdown {
            position: absolute;
            top: 55px;
            right: 0;
            width: 190px;
            padding: 10px;
            background: white;
            border: 1px solid #eeeaf7;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(35, 25, 75, 0.13);
            z-index: 1000;
        }

        .account-name {
            padding: 10px;
            color: #312e81;
            font-size: 13px;
            font-weight: 600;
            border-bottom: 1px solid #eeeaf7;
            margin-bottom: 6px;
        }

        .account-dropdown a {
            display: block;
            padding: 11px 10px;
            border-radius: 7px;
            text-decoration: none;
            color: #39334f;
            font-size: 13px;
            transition: 0.2s;
        }

        .account-dropdown a:hover {
            background: #f3efff;
            color: #7653ed;
        }

        .account-dropdown .logout-link {
            color: #dc3545;
        }

        /* Role Selection Section */
        .role-section {
            padding: 40px 7%;
            background: linear-gradient(135deg, #faf9ff, #f1edff);
            text-align: center;
        }

        .role-heading {
            max-width: 650px;
            margin: 0 auto 25px;
        }

        .role-heading .section-tag {
            display: inline-block;
            margin-bottom: 12px;
        }

        .role-heading h2 {
            color: #30294e;
            font-size: clamp(26px, 4vw, 36px);
            margin-bottom: 12px;
        }

        .role-heading h2 span {
            color: #7653ed;
        }

        .role-heading p {
            color: #777;
            font-size: 15px;
            line-height: 1.7;
        }

        .role-grid {
            max-width: 1050px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        .role-card {
            background: #fff;
            padding: 32px 24px;
            border: 1px solid #ece7fa;
            border-radius: 18px;
            text-align: center;
            text-decoration: none;
            box-shadow: 0 8px 25px rgba(49, 46, 129, 0.06);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .role-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 16px 35px rgba(49, 46, 129, 0.13);
        }

        .role-icon {
            width: 65px;
            height: 65px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 17px;
            font-size: 29px;
        }

        .student-role .role-icon {
            color: #4f46e5;
            background: #eef2ff;
        }

        .admin-role .role-icon {
            color: #7653ed;
            background: #f1edff;
        }

        .coordinator-role .role-icon {
            color: #6d28d9;
            background: #f3e8ff;
        }

        .role-card h3 {
            color: #30294e;
            font-size: 20px;
            margin-bottom: 10px;
        }

        .role-card p {
            color: #777;
            font-size: 13px;
            line-height: 1.7;
            min-height: 44px;
            margin-bottom: 20px;
        }

        .role-link {
            display: inline-block;
            padding: 11px 23px;
            border-radius: 8px;
            background: #7653ed;
            color: white;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .role-card:hover .role-link {
            background: #5738ca;
        }

        /* Mobile Role Cards */
        @media (max-width: 768px) {
            .role-section {
                padding: 30px 6%;
            }

            .role-grid {
                grid-template-columns: 1fr;
                max-width: 420px;
                gap: 18px;
            }

            .role-card p {
                min-height: auto;
            }
        }

        /* FIRST SCREEN LAYOUT */
        @media (min-width: 769px) {
            .hero {
                min-height: 0 !important;
                height: auto !important;
                padding: 30px 7% 24px !important;
            }

            .hero-visual {
                min-height: 260px !important;
            }

            .role-section {
                padding: 20px 7% 30px !important;
            }

            .role-heading {
                margin: 0 auto 15px !important;
            }

            .role-heading .section-tag {
                margin-bottom: 6px !important;
            }

            .role-heading h2 {
                margin-bottom: 6px !important;
            }

            .role-card {
                padding: 18px 18px !important;
            }

            .role-icon {
                width: 48px !important;
                height: 48px !important;
                margin-bottom: 10px !important;
                font-size: 24px !important;
            }

            .role-card h3 {
                margin-bottom: 6px !important;
            }

            .role-card p {
                margin-bottom: 12px !important;
            }
        }

        /* Mobile Hero Spacing */
        @media (max-width: 768px) {
            .hero {
                min-height: 0 !important;
                height: auto !important;
                padding-top: 35px !important;
                padding-bottom: 30px !important;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <header class="navbar">
        <div class="nav-container">

            <a href="index.php" class="brand">
                <div class="logo-icon">D</div>

                <div class="brand-text">
                    <strong>DEMS</strong>
                    <small>EVENT MANAGEMENT</small>
                </div>
            </a>

            <nav class="nav-links">
                <a href="index.php" class="active">Home</a>
                <a href="#events">Events</a>
                <a href="#about">About</a>
                <a href="#contact">Contact</a>
            </nav>

            <?php if ($is_logged_in): ?>

                <details class="account-menu">

                    <summary aria-label="Student account menu">
                        <svg viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             stroke-linejoin="round">
                            <circle cx="12" cy="8" r="4"></circle>
                            <path d="M5 21v-2a7 7 0 0 1 14 0v2"></path>
                        </svg>
                    </summary>

                    <div class="account-dropdown">

                        <div class="account-name">
                            <?php echo $student_name; ?>
                        </div>

                        <a href="student/dashboard.php">
                            My Dashboard
                        </a>

                        <a href="student/logout.php" class="logout-link">
                            Logout →
                        </a>

                    </div>

                </details>

            <?php endif; ?>

        </div>
    </header>


    <main>

        <!-- HERO SECTION -->
        <section class="hero">

            <div class="hero-content">

                <span class="hero-tag">
                    ✦ YOUR CAMPUS. YOUR STAGE.
                </span>

                <h1>
                    Where Ideas Meet
                    <span>Opportunity.</span>
                </h1>

                <p class="hero-description">
                    Discover exciting college events, showcase your
                    talents, connect with brilliant minds and create
                    unforgettable campus memories.
                </p>

                <div class="hero-buttons">
                    <a href="#events" class="primary-btn">
                        Explore Events ↗
                    </a>

                    <a href="#about" class="secondary-btn">
                        Discover DEMS
                    </a>
                </div>

                <div class="hero-note">
                    <span class="note-dot"></span>
                    Learn. Compete. Connect. Celebrate.
                </div>

            </div>

            <div class="hero-visual">

                <div class="visual-orbit orbit-one"></div>
                <div class="visual-orbit orbit-two"></div>

                <div class="event-card">

                    <div class="event-card-top">
                        <span class="event-symbol">✦</span>
                        <span class="event-label">CAMPUS LIFE</span>
                    </div>

                    <div class="event-illustration">
                        <div class="illustration-circle">✧</div>
                    </div>

                    <h2>Make It Happen.</h2>

                    <p>Your next opportunity starts here.</p>

                    <div class="event-card-footer">
                        IDEAS <span>·</span>
                        INNOVATION <span>·</span>
                        IMPACT
                    </div>

                </div>

                <div class="floating-badge badge-top">
                    ✦ Discover
                </div>

                <div class="floating-badge badge-bottom">
                    ✓ Participate
                </div>

            </div>

        </section>


        <!-- ROLE SELECTION SECTION -->
        <?php if (!$is_logged_in): ?>

            <section class="role-section" id="roles">

                <div class="role-heading">

                    <span class="section-tag">GET STARTED WITH DEMS</span>

                    <h2>
                        Choose Your <span>Role.</span>
                    </h2>

                    <p>
                        Select your role to access the Department Event
                        Management System.
                    </p>

                </div>

                <div class="role-grid">

                    <!-- STUDENT -->
                    <a href="student/login.php"
                       class="role-card student-role">

                        <div class="role-icon">🎓</div>

                        <h3>Student</h3>

                        <p>
                            Discover events, register for competitions
                            and track your participation.
                        </p>

                        <span class="role-link">
                            Student Login →
                        </span>

                    </a>

                    <!-- ADMIN -->
                    <a href="admin/login.php"
                       class="role-card admin-role">

                        <div class="role-icon">🛡️</div>

                        <h3>Admin</h3>

                        <p>
                            Manage the system, monitor registrations
                            and oversee department events.
                        </p>

                        <span class="role-link">
                            Admin Login →
                        </span>

                    </a>

                    <!-- COORDINATOR -->
                    <a href="coordinator/login.php"
                       class="role-card coordinator-role">

                        <div class="role-icon">👥</div>

                        <h3>Coordinator</h3>

                        <p>
                            Organise events, manage registrations
                            and monitor event activities.
                        </p>

                        <span class="role-link">
                            Coordinator Login →
                        </span>

                    </a>

                </div>

            </section>

        <?php endif; ?>


        <!-- EVENTS SECTION -->
        <section class="section events-section" id="events">

            <div class="section-heading">

                <span class="section-tag">WHAT'S HAPPENING?</span>

                <h2>
                    Explore the <span>Possibilities.</span>
                </h2>

                <p>
                    Find competitions, creative challenges and
                    opportunities to showcase your skills.
                </p>

            </div>

            <div class="event-grid">

                <article class="event-category">
                    <div class="category-icon">⌘</div>

                    <h3>Technical Events</h3>

                    <p>
                        Coding, debugging, paper presentations
                        and technology challenges.
                    </p>

                    <a href="events.php">Explore Events →</a>
                </article>

                <article class="event-category">
                    <div class="category-icon">✧</div>

                    <h3>Creative Events</h3>

                    <p>
                        Web design, quizzes, creative contests
                        and activities to express your talent.
                    </p>

                    <a href="events.php">Explore Events →</a>
                </article>

                <article class="event-category">
                    <div class="category-icon">♧</div>

                    <h3>Campus Celebrations</h3>

                    <p>
                        Join department functions, college meets
                        and memorable campus celebrations.
                    </p>

                    <a href="events.php">Explore Events →</a>
                </article>

            </div>

            <div class="events-cta">
                <a href="events.php" class="primary-btn">
                    View All Events →
                </a>
            </div>

        </section>


        <!-- ABOUT SECTION -->
        <section class="section about-section" id="about">

            <div class="about-content">

                <span class="section-tag">ABOUT DEMS</span>

                <h2>
                    One Platform.
                    <span>Endless Opportunities.</span>
                </h2>

                <p>
                    The Department Event Management System brings
                    students and event organisers together in one
                    convenient platform. Discover events, register
                    online and keep track of your participation.
                </p>

                <div class="about-features">
                    <div>✓ Easy event discovery</div>
                    <div>✓ Online student registration</div>
                    <div>✓ Event updates and participation tracking</div>
                </div>

            </div>

            <div class="about-highlight">
                <span class="highlight-symbol">✦</span>

                <h3>Your talent deserves a stage.</h3>

                <p>Find your next challenge. Make your mark.</p>
            </div>

        </section>


        <!-- CONTACT SECTION -->
        <section class="contact-section" id="contact">

            <span class="section-tag">LET'S CONNECT</span>

            <h2>Ready to be part of something exciting?</h2>

            <p>
                Explore upcoming events and take your next step.
            </p>

            <a href="events.php" class="primary-btn">
                Find Your Event →
            </a>

        </section>

    </main>


    <!-- FOOTER -->
    <footer class="footer">

        <a href="index.php" class="footer-brand">DEMS</a>

        <p>Department Event Management System</p>

        <p class="copyright">
            © <?php echo date("Y"); ?> DEMS. All rights reserved.
        </p>

    </footer>

</body>
</html>