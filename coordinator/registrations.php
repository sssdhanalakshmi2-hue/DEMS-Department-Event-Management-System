
<?php
session_start();
require_once "../config/database.php";

// Check coordinator login
if (!isset($_SESSION["coordinator_id"])) {
    header("Location: login.php");
    exit();
}

// Fetch registered students and event details
$sql = "SELECT
            er.registration_id,
            er.registration_code,
            er.status,
            er.registered_at,
            s.full_name,
            s.email,
            s.college_name,
            s.student_type,
            e.event_name,
            e.event_date
        FROM event_registrations er
        INNER JOIN students s
            ON er.student_id = s.student_id
        INNER JOIN events e
            ON er.event_id = e.event_id
        ORDER BY er.registered_at DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrations | DEMS</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            padding: 30px;
            background: #f5f3ff;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #6045c5;
            text-decoration: none;
            font-weight: bold;
        }

        h2 {
            color: #312e81;
        }

        .table-box {
            background: white;
            padding: 20px;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(49,46,129,0.08);
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1000px;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #eeeaff;
            color: #4935a5;
        }

        .status {
            font-weight: bold;
            color: #198754;
        }

        .empty {
            text-align: center;
            padding: 25px;
        }
    </style>
</head>

<body>

<div class="container">

    <a href="dashboard.php" class="back">← Back to Dashboard</a>

    <h2>👥 Student Registrations</h2>

    <p>View students registered for department events.</p>

    <div class="table-box">

        <table>
            <tr>
                <th>Student Name</th>
                <th>Email</th>
                <th>College</th>
                <th>Student Type</th>
                <th>Event Name</th>
                <th>Event Date</th>
                <th>Registration Code</th>
                <th>Status</th>
            </tr>

            <?php if ($result && $result->num_rows > 0) { ?>

                <?php while ($row = $result->fetch_assoc()) { ?>

                    <tr>
                        <td><?= htmlspecialchars($row["full_name"]) ?></td>
                        <td><?= htmlspecialchars($row["email"]) ?></td>
                        <td><?= htmlspecialchars($row["college_name"]) ?></td>
                        <td><?= htmlspecialchars($row["student_type"]) ?></td>
                        <td><?= htmlspecialchars($row["event_name"]) ?></td>
                        <td><?= htmlspecialchars($row["event_date"]) ?></td>
                        <td><?= htmlspecialchars($row["registration_code"]) ?></td>
                        <td class="status"><?= htmlspecialchars($row["status"]) ?></td>
                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="8" class="empty">
                        No student registrations available.
                    </td>
                </tr>

            <?php } ?>

        </table>

    </div>

</div>

</body>
</html>
