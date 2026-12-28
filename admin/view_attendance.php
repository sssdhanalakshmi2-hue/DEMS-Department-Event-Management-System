
<?php
session_start();
require_once "../config/database.php";

// Admin login check
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

// Fetch attendance details
$sql = "SELECT
            s.full_name,
            s.email,
            e.event_name,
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

if (!$result) {
    die("Query Error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Attendance | DEMS</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f5f3ff;
            padding: 30px;
            color: #312e81;
        }

        .container {
            max-width: 1200px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        h2 {
            margin-bottom: 10px;
            color: #312e81;
        }

        .description {
            color: #777;
            margin-bottom: 25px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            background: #4f46e5;
            color: white;
            padding: 15px;
            text-align: left;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #eee;
            color: #444;
        }

        tr:hover {
            background: #f5f3ff;
        }

        .present {
            color: #15803d;
            background: #dcfce7;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
        }

        .absent {
            color: #b91c1c;
            background: #fee2e2;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
        }

        .back-btn {
            display: inline-block;
            margin-top: 25px;
            padding: 11px 20px;
            background: #4f46e5;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .back-btn:hover {
            background: #3730a3;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #777;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Event Attendance Management</h2>

    <p class="description">
        View student attendance details for all registered events.
    </p>

    <div class="table-wrapper">
        <table>
            <tr>
                <th>S.No</th>
                <th>Student Name</th>
                <th>Email</th>
                <th>Event Name</th>
                <th>Registration Code</th>
                <th>Attendance</th>
                <th>Check-in Time</th>
            </tr>

            <?php
            if ($result->num_rows > 0) {
                $count = 1;

                while ($row = $result->fetch_assoc()) {
            ?>

            <tr>
                <td><?php echo $count++; ?></td>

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
                    <?php echo htmlspecialchars($row["registration_code"]); ?>
                </td>

                <td>
                    <?php if ($row["attendance_status"] == "Present") { ?>
                        <span class="present">Present</span>
                    <?php } else { ?>
                        <span class="absent">Absent</span>
                    <?php } ?>
                </td>

                <td>
                    <?php
                    echo $row["checked_in_at"]
                        ? htmlspecialchars($row["checked_in_at"])
                        : "-";
                    ?>
                </td>
            </tr>

            <?php
                }
            } else {
            ?>

            <tr>
                <td colspan="7" class="empty">
                    No registered students found.
                </td>
            </tr>

            <?php } ?>

        </table>
    </div>

    <a href="dashboard.php" class="back-btn">
        Back to Admin Dashboard
    </a>

</div>

</body>
</html>
