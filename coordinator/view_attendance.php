
<?php
session_start();
require_once "../config/database.php";

// Check coordinator login
if (!isset($_SESSION["coordinator_id"])) {
    header("Location: login.php");
    exit();
}

// Fetch attendance details
$sql = "SELECT
            s.full_name,
            s.email,
            e.event_name,
            e.event_date,
            er.registration_code,
            COALESCE(a.attendance_status, 'Absent') AS attendance_status,
            a.checked_in_at
        FROM event_registrations er
        INNER JOIN students s
            ON er.student_id = s.student_id
        INNER JOIN events e
            ON er.event_id = e.event_id
        LEFT JOIN attendance a
            ON er.registration_id = a.registration_id
        WHERE er.status = 'Registered'
        ORDER BY e.event_date DESC, s.full_name ASC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Attendance | DEMS</title>

    <style>
        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #f4f3ff;
            color: #25234a;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h2 {
            color: #4935a5;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #6045c5;
            text-decoration: none;
        }

        .table-box {
            background: white;
            padding: 20px;
            border-radius: 12px;
            overflow-x: auto;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #eeeaff;
            color: #4935a5;
        }

        .present {
            color: #198754;
            font-weight: bold;
        }

        .absent {
            color: #dc3545;
            font-weight: bold;
        }

        .empty {
            text-align: center;
            padding: 25px;
        }
    </style>
</head>

<body>

<div class="container">

    <a class="back" href="dashboard.php">← Back to Dashboard</a>

    <h2>📋 Student Attendance</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["coordinator_name"]); ?>!
        Here you can view event attendance details.
    </p>

    <div class="table-box">

        <table>
            <tr>
                <th>Student Name</th>
                <th>Email</th>
                <th>Event Name</th>
                <th>Event Date</th>
                <th>Registration Code</th>
                <th>Attendance</th>
                <th>Check-in Time</th>
            </tr>

            <?php if ($result && $result->num_rows > 0) { ?>

                <?php while ($row = $result->fetch_assoc()) { ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($row["full_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["email"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["event_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["event_date"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["registration_code"]); ?>
                        </td>

                        <td class="<?php echo $row["attendance_status"] === "Present" ? "present" : "absent"; ?>">
                            <?php echo htmlspecialchars($row["attendance_status"]); ?>
                        </td>

                        <td>
                            <?php
                            echo $row["checked_in_at"]
                                ? htmlspecialchars($row["checked_in_at"])
                                : "-";
                            ?>
                        </td>
                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="7" class="empty">
                        No registered students available.
                    </td>
                </tr>

            <?php } ?>

        </table>

    </div>

</div>

</body>
</html>
