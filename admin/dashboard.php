
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$name = htmlspecialchars($_SESSION["admin_name"]);

// Total registrations
$count_result = $conn->query(
    "SELECT COUNT(*) AS total FROM event_registrations"
);
$total_registrations = $count_result->fetch_assoc()["total"];

// Student registration details
$sql = "SELECT
            er.registration_id,
            er.registration_code,
            er.status,
            er.registered_at,
            s.full_name,
            s.email,
            s.phone,
            s.college_name,
            s.department,
            s.student_type,
            e.event_name,
            e.event_date
        FROM event_registrations er
        INNER JOIN students s ON er.student_id = s.student_id
        INNER JOIN events e ON er.event_id = e.event_id
        ORDER BY er.registered_at DESC";

$registrations = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | DEMS</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .dashboard {
            min-height: 100vh;
            background: #f8f6ff;
        }

        .dashboard-header {
            background: white;
            padding: 22px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #eeeaf7;
        }

        .dashboard-header h2 {
            color: #312e81;
        }

        .logout-btn {
            background: #7653ed;
            color: white;
            padding: 11px 20px;
            border-radius: 8px;
            font-size: 13px;
            text-decoration: none;
            transition: 0.3s ease;
        }

        .logout-btn:hover {
            background: #5235c4;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(118, 83, 237, 0.25);
        }

        .dashboard-content {
            padding: 45px 6%;
        }

        .dashboard-content h1 {
            color: #292542;
            margin-bottom: 10px;
            animation: fadeDown 0.7s ease both;
        }

        .dashboard-content > p {
            color: #858197;
            animation: fadeDown 0.9s ease both;
        }

        .welcome-card,
        .registration-card,
        .module-card {
            position: relative;
            margin-top: 25px;
            padding: 25px;
            background: white;
            border-radius: 15px;
            border: 1px solid #eeeaf7;
            box-shadow: 0 5px 18px rgba(49, 46, 129, 0.04);
            transition: transform 0.35s ease,
                        box-shadow 0.35s ease,
                        border-color 0.35s ease;
            animation: fadeUp 0.8s ease both;
        }

        .welcome-card:hover,
        .registration-card:hover,
        .module-card:hover {
            transform: translateY(-5px);
            border-color: #c9baff;
            box-shadow: 0 15px 35px rgba(91, 65, 190, 0.13);
        }

        .welcome-card h2,
        .registration-card h2,
        .module-card h2 {
            color: #312e81;
            transition: color 0.3s ease;
        }

        .module-card:hover h2 {
            color: #7653ed;
        }

        .stat-number {
            display: inline-block;
            font-size: 32px;
            font-weight: bold;
            color: #7653ed;
            margin-top: 10px;
            animation: numberPop 0.8s ease 0.5s both;
        }

        /* Admin Modules */
        .module-heading {
            margin-top: 35px;
            color: #292542;
        }

        .module-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
        }

        .module-card {
            margin-top: 20px;
        }

        .module-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #f0ebff;
            color: #7653ed;
            font-size: 23px;
            margin-bottom: 15px;
        }

        .module-card h2 {
            margin-bottom: 8px;
        }

        .module-card p {
            color: #858197;
            margin-bottom: 18px;
            line-height: 1.6;
        }

        .module-btn {
            display: inline-block;
            padding: 10px 18px;
            background: #7653ed;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 13px;
            transition: 0.3s;
        }

        .module-btn:hover {
            background: #5235c4;
            transform: translateY(-2px);
        }

        /* Table */
        .table-container {
            width: 100%;
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #eeeaf7;
            font-size: 13px;
        }

        th {
            background: #f5f1ff;
            color: #312e81;
        }

        td {
            color: #514d61;
        }

        tbody tr {
            transition: background 0.25s ease;
        }

        tbody tr:hover {
            background: #f8f5ff;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            background: #e8f8ed;
            color: #218044;
            font-size: 12px;
        }

        .empty-message {
            padding: 20px;
            color: #858197;
        }

        /* Animations */
        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeDown {
            from {
                opacity: 0;
                transform: translateY(-15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes numberPop {
            from {
                opacity: 0;
                transform: scale(0.7);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .dashboard-header {
                padding: 18px 5%;
            }

            .dashboard-content {
                padding: 30px 5%;
            }

            .welcome-card,
            .registration-card,
            .module-card {
                padding: 18px;
            }

            .module-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>

<body>

<div class="dashboard">

    <header class="dashboard-header">
        <h2>DEMS Admin</h2>

        <a href="logout.php" class="logout-btn">
            Logout →
        </a>
    </header>

    <main class="dashboard-content">

        <h1>Welcome, <?php echo $name; ?>!</h1>

        <p>Manage your department events from one place.</p>

        <!-- Dashboard Overview -->
        <div class="welcome-card">

            <h2>Admin Dashboard</h2>

            <p>Your admin login is working successfully.</p>

            <p>Total Event Registrations</p>

            <div class="stat-number">
                <?php echo $total_registrations; ?>
            </div>

        </div>

        <!-- Admin Modules -->
    <!-- Admin Modules -->
<h2 class="module-heading">Admin Management</h2>

<div class="module-grid">

    <div class="module-card">
        <div class="module-icon">👨‍🎓</div>
        <h2>Manage Students</h2>
        <p>View and monitor all registered student details.</p>
        <a href="manage_students.php" class="module-btn">View Students →</a>
    </div>

    <div class="module-card">
        <div class="module-icon">📅</div>
        <h2>Manage Events</h2>
        <p>View, edit and update existing department events.</p>
        <a href="manage_events.php" class="module-btn">Manage Events →</a>
    </div>

    <div class="module-card">
        <div class="module-icon">➕</div>
        <h2>Add New Event</h2>
        <p>Create new events, add posters, set fees and publish events.</p>
        <a href="add_event.php" class="module-btn">Add Event →</a>
    </div>

    <div class="module-card">
        <div class="module-icon">📋</div>
        <h2>Student Registrations</h2>
        <p>View student registrations for all department events.</p>
        <a href="#registrations" class="module-btn">View Registrations →</a>
    </div>

    <div class="module-card">
        <div class="module-icon">📊</div>
        <h2>Attendance Report</h2>
        <p>View Present and Absent student attendance details.</p>
        <a href="view_attendance.php" class="module-btn">View Attendance →</a>
    </div>
    <div class="module-card">
    <div class="module-icon">📜</div>
    <h2>Upload Certificates</h2>
    <p>Upload PDF certificates for registered students.</p>
    <a href="upload_certificate.php" class="module-btn">Upload Certificate →</a>
</div>

</div>

        <!-- Student Registration Table -->
        <div class="registration-card" id="registrations">

            <h2>Student Event Registrations</h2>

            <p>View all students registered for department events.</p>

            <div class="table-container">

                <table>
                    <thead>
                        <tr>
                            <th>S.No</th>
                            <th>Student Details</th>
                            <th>College</th>
                            <th>Department</th>
                            <th>Type</th>
                            <th>Event Name</th>
                            <th>Event Date</th>
                            <th>Registration Code</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($registrations && $registrations->num_rows > 0): ?>

                        <?php $i = 1; ?>

                        <?php while ($row = $registrations->fetch_assoc()): ?>

                            <tr>
                                <td><?php echo $i++; ?></td>

                                <td>
                                    <strong>
                                        <?php echo htmlspecialchars($row["full_name"]); ?>
                                    </strong>
                                    <br>
                                    <?php echo htmlspecialchars($row["email"]); ?>
                                    <br>
                                    <?php echo htmlspecialchars($row["phone"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row["college_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row["department"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row["student_type"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row["event_name"]); ?>
                                </td>

                                <td>
                                    <?php echo date("d-m-Y", strtotime($row["event_date"])); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($row["registration_code"]); ?>
                                </td>

                                <td>
                                    <span class="status">
                                        <?php echo htmlspecialchars($row["status"]); ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="empty-message">
                                No student registrations found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

        </div>

    </main>

</div>

</body>
</html>
