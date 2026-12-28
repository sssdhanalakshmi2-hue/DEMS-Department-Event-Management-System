
<?php
session_start();
require_once "../config/database.php";

// Check coordinator login
if (!isset($_SESSION["coordinator_id"])) {
    header("Location: login.php");
    exit();
}

// Fetch event-wise activity details
$sql = "
    SELECT
        e.event_id,
        e.event_name,
        e.event_date,
        e.status AS event_status,

        (
            SELECT COUNT(*)
            FROM event_registrations er
            WHERE er.event_id = e.event_id
        ) AS total_registrations,

        (
            SELECT COUNT(*)
            FROM event_registrations er
            WHERE er.event_id = e.event_id
            AND er.status = 'Registered'
        ) AS confirmed_registrations,

        (
            SELECT COUNT(*)
            FROM payments p
            INNER JOIN event_registrations er
                ON p.registration_id = er.registration_id
            WHERE er.event_id = e.event_id
            AND p.payment_status = 'Pending'
        ) AS pending_payments,

        (
            SELECT COUNT(*)
            FROM attendance a
            INNER JOIN event_registrations er
                ON a.registration_id = er.registration_id
            WHERE er.event_id = e.event_id
            AND a.attendance_status = 'Present'
        ) AS present_count

    FROM events e
    ORDER BY e.event_date DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Event Activities | DEMS</title>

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
            margin-top: 25px;
        }

        table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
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

        .status {
            font-weight: bold;
            color: #6045c5;
        }

        .empty {
            text-align: center;
            padding: 25px;
        }

        .note {
            color: #777;
            font-size: 13px;
            margin-top: 15px;
        }
    </style>
</head>

<body>

<div class="container">

    <a href="dashboard.php" class="back">
        ← Back to Dashboard
    </a>

    <h2>📊 Event Activities</h2>

    <p>Monitor registrations, payments and attendance for each event.</p>

    <div class="table-box">

        <table>
            <tr>
                <th>Event Name</th>
                <th>Event Date</th>
                <th>Event Status</th>
                <th>Total Registrations</th>
                <th>Confirmed</th>
                <th>Pending Payments</th>
                <th>Present</th>
                <th>Absent</th>
            </tr>

            <?php if ($result && $result->num_rows > 0) { ?>

                <?php while ($row = $result->fetch_assoc()) {

                    $registered = (int)$row["confirmed_registrations"];
                    $present = (int)$row["present_count"];
                    $absent = max(0, $registered - $present);
                ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($row["event_name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row["event_date"]) ?>
                        </td>

                        <td class="status">
                            <?= htmlspecialchars($row["event_status"]) ?>
                        </td>

                        <td>
                            <?= (int)$row["total_registrations"] ?>
                        </td>

                        <td>
                            <?= $registered ?>
                        </td>

                        <td>
                            <?= (int)$row["pending_payments"] ?>
                        </td>

                        <td>
                            <?= $present ?>
                        </td>

                        <td>
                            <?= $absent ?>
                        </td>
                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="8" class="empty">
                        No event activities available.
                    </td>
                </tr>

            <?php } ?>

        </table>

    </div>

    <p class="note">
        Note: Absent count is calculated from confirmed registrations
        minus students marked Present.
    </p>

</div>

</body>
</html>
