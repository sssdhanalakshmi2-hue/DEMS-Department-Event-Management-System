
<?php
session_start();
require_once "../config/database.php";

// Check coordinator login
if (!isset($_SESSION["coordinator_id"])) {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";

// Update event status
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $event_id = (int)($_POST["event_id"] ?? 0);
    $new_status = $_POST["status"] ?? "";

    $allowed_statuses = [
        "Draft",
        "Published",
        "Completed",
        "Cancelled"
    ];

    if ($event_id < 1 || !in_array($new_status, $allowed_statuses, true)) {
        $error = "Invalid event status.";
    } else {

        $stmt = $conn->prepare(
            "UPDATE events SET status = ? WHERE event_id = ?"
        );

        $stmt->bind_param("si", $new_status, $event_id);

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $success = "Event status updated successfully!";
        } else {
            $error = "Unable to update event status.";
        }

        $stmt->close();
    }
}

// Fetch all events
$sql = "SELECT event_id, event_name, category, event_date,
               venue, participation_fee, status
        FROM events
        ORDER BY event_date DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events | DEMS</title>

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
            min-width: 950px;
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
        }

        .status-form {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        select {
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        .update-btn {
            padding: 8px 12px;
            background: #198754;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .edit-btn {
            background: #6045c5;
            color: white;
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
        }

        .success {
            background: #d1e7dd;
            color: #0f5132;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .error {
            background: #f8d7da;
            color: #842029;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 15px;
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

    <h2>📅 Manage Events</h2>

    <p>
        Welcome, <?php
        echo htmlspecialchars($_SESSION["coordinator_name"]);
        ?>!
        Here you can manage department events.
    </p>

    <?php if ($success !== "") { ?>
        <div class="success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php } ?>

    <?php if ($error !== "") { ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php } ?>

    <div class="table-box">

        <table>
            <tr>
                <th>Event Name</th>
                <th>Category</th>
                <th>Date</th>
                <th>Venue</th>
                <th>Fee</th>
                <th>Status</th>
                <th>Update Status</th>
                <th>Action</th>
            </tr>

            <?php if ($result && $result->num_rows > 0) { ?>

                <?php while ($event = $result->fetch_assoc()) { ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($event["event_name"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($event["category"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($event["event_date"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($event["venue"]); ?>
                        </td>

                        <td>
                            ₹<?php echo htmlspecialchars($event["participation_fee"]); ?>
                        </td>

                        <td class="status">
                            <?php echo htmlspecialchars($event["status"]); ?>
                        </td>

                        <td>
                            <form method="POST" class="status-form">

                                <input type="hidden"
                                       name="event_id"
                                       value="<?php echo (int)$event["event_id"]; ?>">

                                <select name="status" required>
                                    <?php
                                    $statuses = [
                                        "Draft",
                                        "Published",
                                        "Completed",
                                        "Cancelled"
                                    ];

                                    foreach ($statuses as $status) {
                                    ?>
                                        <option value="<?php echo $status; ?>"
                                            <?php
                                            echo ($event["status"] === $status)
                                                ? "selected"
                                                : "";
                                            ?>>
                                            <?php echo $status; ?>
                                        </option>
                                    <?php } ?>
                                </select>

                                <button type="submit" class="update-btn">
                                    Update
                                </button>

                            </form>
                        </td>

                        <td>
                            <a class="edit-btn"
                               href="edit_event.php?id=<?php echo (int)$event['event_id']; ?>">
                                Edit
                            </a>
                        </td>
                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="8" class="empty">
                        No events available.
                    </td>
                </tr>

            <?php } ?>

        </table>

    </div>

</div>

</body>
</html>
