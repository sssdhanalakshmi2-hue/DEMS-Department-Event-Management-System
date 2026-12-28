
<?php
session_start();

// Check coordinator login
if (!isset($_SESSION["coordinator_id"])) {
    header("Location: login.php");
    exit();
}

$coordinator_name = $_SESSION["coordinator_name"] ?? "Coordinator";
$coordinator_email = $_SESSION["coordinator_email"] ?? "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coordinator Dashboard | DEMS</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f5f3ff;
            color: #333;
        }

        header {
            background: linear-gradient(135deg, #312e81, #7653ed);
            color: white;
            padding: 22px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        header h2 {
            font-size: 23px;
        }

        .logout {
            text-decoration: none;
            background: white;
            color: #4f46e5;
            padding: 11px 20px;
            border-radius: 8px;
            font-weight: bold;
        }

        .container {
            width: 86%;
            max-width: 1100px;
            margin: 45px auto;
        }

        .welcome {
            background: white;
            padding: 32px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(49, 46, 129, 0.08);
            margin-bottom: 25px;
        }

        .welcome h1 {
            color: #312e81;
            margin-bottom: 12px;
        }

        .welcome p {
            color: #666;
            line-height: 1.7;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .card {
            display: block;
            background: white;
            padding: 28px;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(49, 46, 129, 0.07);
            text-decoration: none;
            color: inherit;
            transition: 0.3s ease;
        }

        .card:hover {
            transform: translateY(-6px);
            box-shadow: 0 10px 25px rgba(49, 46, 129, 0.15);
        }

        .card h3 {
            color: #4f46e5;
            margin-bottom: 12px;
        }

        .card p {
            color: #777;
            font-size: 14px;
            line-height: 1.6;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #777;
        }

        @media(max-width: 600px) {
            .container {
                width: 92%;
                margin: 25px auto;
            }

            .welcome {
                padding: 23px;
            }
        }
    </style>
</head>

<body>

<header>
    <h2>DEMS | Coordinator</h2>
    <a href="logout.php" class="logout">Logout</a>
</header>

<div class="container">

    <section class="welcome">
        <h1>
            Welcome, <?= htmlspecialchars($coordinator_name, ENT_QUOTES, "UTF-8") ?>!
        </h1>

        <p>
            Welcome to the Department Event Management System.
            You have successfully logged in as a Coordinator.
        </p>

        <p>
            Email:
            <?= htmlspecialchars($coordinator_email, ENT_QUOTES, "UTF-8") ?>
        </p>
    </section>

    <div class="cards">

        <a href="manage_events.php" class="card">
            <h3>📅 Manage Events</h3>
            <p>Manage your department events.</p>
        </a>

        <a href="registrations.php" class="card">
            <h3>👥 Registrations</h3>
            <p>View student event registrations.</p>
        </a>

        <a href="event_activities.php" class="card">
            <h3>📊 Event Activities</h3>
            <p>Monitor event-related activities.</p>
        </a>

        <a href="view_attendance.php" class="card">
            <h3>📋 View Attendance</h3>
            <p>View student Present and Absent attendance details.</p>
        </a>
        <a href="scan_attendance.php" class="card">
    <h3>📷 QR Attendance Scanner</h3>
    <p>Scan student QR codes and mark event attendance.</p>
</a>

    </div>

</div>

<footer>
    © 2026 DEMS - Department Event Management System
</footer>

</body>
</html>
