
<?php
session_start();
require_once "config/database.php";

$is_logged_in = isset($_SESSION["student_id"]);

// Fetch only published events
$sql = "SELECT * FROM events
        WHERE status = 'Published'
        ORDER BY event_date ASC";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to load events. Please try again later.");
}

function clean($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Explore Events | DEMS</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        /* Student Account Dropdown */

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
                <a href="index.php">Home</a>
                <a href="events.php" class="active">Events</a>
                <a href="index.php#about">About</a>
                <a href="index.php#contact">Contact</a>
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
                            <?php echo clean($_SESSION["student_name"] ?? "Student"); ?>
                        </div>

                        <a href="student/dashboard.php">
                            My Dashboard
                        </a>

                        <a href="student/logout.php" class="logout-link">
                            Logout →
                        </a>

                    </div>

                </details>

            <?php else: ?>

                <a href="student/login.php" class="login-btn">
                    Student Login →
                </a>

            <?php endif; ?>

        </div>
    </header>


    <!-- EVENTS PAGE HEADING -->
    <section class="events-hero">

        <span class="section-tag">DISCOVER. PARTICIPATE. ACHIEVE.</span>

        <h1>Explore Our <span>Events.</span></h1>

        <p>
            Discover exciting opportunities, showcase your talent
            and make unforgettable memories.
        </p>

    </section>


    <!-- EVENTS LIST -->
    <section class="events-list-section">

        <div class="events-page-heading">
            <div>
                <span class="section-tag">WHAT'S ON?</span>
                <h2>Upcoming Events</h2>
            </div>

            <p>
                <?php echo $result->num_rows; ?>
                Published Event(s)
            </p>
        </div>


        <?php if ($result->num_rows > 0): ?>

            <div class="events-page-grid">

                <?php while ($event = $result->fetch_assoc()): ?>

                    <article class="event-page-card">

                        <?php if (!empty($event['poster_path'])): ?>

                            <div class="event-poster">
                                <img
                                    src="<?php echo clean($event['poster_path']); ?>"
                                    alt="<?php echo clean($event['event_name']); ?> poster"
                                >
                            </div>

                        <?php else: ?>

                            <div class="event-poster event-poster-placeholder">
                                <span>✦</span>
                                <p>DEMS EVENT</p>
                            </div>

                        <?php endif; ?>


                        <div class="event-page-content">

                            <span class="event-category-label">
                                <?php echo clean($event['category']); ?>
                            </span>

                            <h3>
                                <?php echo clean($event['event_name']); ?>
                            </h3>

                            <p class="event-page-description">
                                <?php echo clean($event['description'] ?: 'Join us and showcase your talent.'); ?>
                            </p>


                            <div class="event-information">

                                <p>
                                    <strong>Date:</strong>
                                    <?php
                                    echo date(
                                        "d M Y",
                                        strtotime($event['event_date'])
                                    );
                                    ?>
                                </p>

                                <?php if (!empty($event['start_time'])): ?>
                                    <p>
                                        <strong>Time:</strong>
                                        <?php echo date("h:i A", strtotime($event['start_time'])); ?>
                                    </p>
                                <?php endif; ?>

                                <?php if (!empty($event['venue'])): ?>
                                    <p>
                                        <strong>Venue:</strong>
                                        <?php echo clean($event['venue']); ?>
                                    </p>
                                <?php endif; ?>

                                <p>
                                    <strong>Participation Fee:</strong>
                                    <?php
                                    echo ((float)$event['participation_fee'] == 0)
                                        ? "Free"
                                        : "₹" . number_format((float)$event['participation_fee'], 2);
                                    ?>
                                </p>

                            </div>


                            <a
                                href="<?php echo $is_logged_in
                                    ? 'register.php?event_id=' . (int)$event['event_id']
                                    : 'student/login.php'; ?>"
                                class="event-register-btn"
                            >
                                Register Now →
                            </a>

                        </div>

                    </article>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="no-events">
                <div>✦</div>
                <h3>No Events Available</h3>
                <p>
                    There are no published events at the moment.
                    Please check again soon!
                </p>
            </div>

        <?php endif; ?>

    </section>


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
