
<?php
session_start();
require_once "../config/database.php";

// Check student login
if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = (int) $_SESSION["student_id"];
$student_name = $_SESSION["student_name"] ?? "Student";

// Get student details
$stmt = $conn->prepare(
    "SELECT full_name, email, phone, college_name, department,
            study_year, student_type
     FROM students
     WHERE student_id = ?"
);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Get registered events
$stmt = $conn->prepare(
    "SELECT er.registration_id, er.registration_code,
            er.status, er.registered_at,
            e.event_name, e.category, e.event_date,
            e.venue, e.participation_fee
     FROM event_registrations er
     INNER JOIN events e ON er.event_id = e.event_id
     WHERE er.student_id = ?
     ORDER BY er.registered_at DESC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();
$registrations = $stmt->get_result();

$total_registrations = $registrations->num_rows;

function clean($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard | DEMS</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .dashboard-container {
            max-width: 1100px;
            margin: 45px auto;
            padding: 20px;
        }

        .welcome-card {
            background: linear-gradient(120deg, #7653ed, #5738ca);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .welcome-card h1 {
            margin-bottom: 10px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .dashboard-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
        }

        .dashboard-card h3 {
            color: #5738ca;
            margin-bottom: 15px;
        }

        .dashboard-card p {
            margin: 10px 0;
            color: #555;
            overflow-wrap: anywhere;
        }

        .registration-heading {
            margin-bottom: 18px;
            color: #292542;
        }

        .table-wrapper {
            overflow-x: auto;
            background: white;
            border-radius: 12px;
            padding: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f4f2ff;
            color: #5738ca;
        }

        .status {
            color: #18753a;
            background: #e7f8ed;
            padding: 6px 12px;
            border-radius: 20px;
            display: inline-block;
        }

        .empty-message {
            text-align: center;
            padding: 30px;
            background: white;
            border-radius: 12px;
        }

        .dashboard-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 20px;
        }

        .dashboard-actions a {
            text-decoration: none;
            padding: 11px 18px;
            border-radius: 7px;
            background: white;
            color: #5738ca;
            font-weight: bold;
            transition: 0.3s;
        }

        .dashboard-actions a:hover {
            transform: translateY(-2px);
            background: #f0edff;
        }

        .dashboard-actions .logout {
            background: #fff0f0;
            color: #b42318;
        }

        @media(max-width: 600px) {
            .welcome-card {
                padding: 22px;
            }

            .dashboard-container {
                margin: 20px auto;
            }
        }
    </style>
</head>

<body>

<header class="navbar">
    <div class="nav-container">

        <a href="../index.php" class="brand">
            <div class="logo-icon">D</div>
            <div class="brand-text">
                <strong>DEMS</strong>
                <small>EVENT MANAGEMENT</small>
            </div>
        </a>

        <nav class="nav-links">
            <a href="../index.php">Home</a>
            <a href="../events.php">Events</a>
        </nav>

        <a href="logout.php" class="login-btn">Logout →</a>

    </div>
</header>

<main class="dashboard-container">

    <section class="welcome-card">

        <h1>
            Welcome, <?php echo clean($student["full_name"]); ?>!
        </h1>

        <p>Welcome to your DEMS Student Dashboard.</p>

        <div class="dashboard-actions">

            <a href="../events.php">
                Explore Events →
            </a>

            <a href="my_qr.php">
    📱 My QR Code
</a>

            <a href="my_certificates.php">
                🏆 My Certificates
            </a>

            <a href="logout.php" class="logout">
                Logout
            </a>

        </div>

    </section>

    <section class="dashboard-grid">

        <div class="dashboard-card">
            <h3>My Profile</h3>

            <p><strong>Name:</strong> <?php echo clean($student["full_name"]); ?></p>
            <p><strong>Email:</strong> <?php echo clean($student["email"]); ?></p>
            <p><strong>Phone:</strong> <?php echo clean($student["phone"]); ?></p>
            <p><strong>College:</strong> <?php echo clean($student["college_name"]); ?></p>
            <p><strong>Department:</strong> <?php echo clean($student["department"]); ?></p>
            <p><strong>Year:</strong> <?php echo clean($student["study_year"]); ?></p>
            <p><strong>Student Type:</strong> <?php echo clean($student["student_type"]); ?></p>
        </div>

        <div class="dashboard-card">
            <h3>My Event Summary</h3>

            <h1><?php echo $total_registrations; ?></h1>
            <p>Total Event Registrations</p>
        </div>

    </section>

    <h2 class="registration-heading">My Registered Events</h2>

    <?php if ($total_registrations > 0): ?>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Event Name</th>
                        <th>Date</th>
                        <th>Venue</th>
                        <th>Registration Code</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php while ($row = $registrations->fetch_assoc()): ?>

                        <tr>
                            <td><?php echo clean($row["event_name"]); ?></td>

                            <td>
                                <?php echo date("d M Y", strtotime($row["event_date"])); ?>
                            </td>

                            <td>
                                <?php echo clean($row["venue"] ?: "Not specified"); ?>
                            </td>

                            <td>
                                <?php echo clean($row["registration_code"]); ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?php echo clean($row["status"]); ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                </tbody>
            </table>

        </div>

    <?php else: ?>

        <div class="empty-message">
            <h3>No Event Registrations Yet</h3>
            <p>Explore upcoming events and register to participate.</p>
            <a href="../events.php">Explore Events →</a>
        </div>

    <?php endif; ?>

</main>

<footer class="footer">
    <p>Department Event Management System</p>
    <p>© <?php echo date("Y"); ?> DEMS. All rights reserved.</p>
</footer>

</body>
</html>

<?php
$stmt->close();
?>
