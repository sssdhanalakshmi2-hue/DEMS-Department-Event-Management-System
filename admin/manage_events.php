
<?php
session_start();
require_once "../config/database.php";

// Admin Login Check
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";

// Update Event Status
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

        if ($stmt->execute()) {
            $success = "Event status updated successfully!";
        } else {
            $error = "Unable to update event status.";
        }

        $stmt->close();
    }
}

// Fetch All Events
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

    <title>Manage Events | DEMS Admin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #f8f6ff;
            color: #25234a;
        }

        .container {
            max-width: 1250px;
            margin: auto;
        }

        h2 {
            color: #312e81;
            margin-bottom: 10px;
            font-size: 27px;
        }

        .top-links {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 25px;
        }

        .back, .add-btn {
            display: inline-block;
            padding: 11px 17px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }

        .back {
            color: #6045c5;
            background: #eeeaff;
        }

        .back:hover {
            background: #ded6ff;
        }

        .add-btn {
            color: white;
            background: #6045c5;
        }

        .add-btn:hover {
            background: #4935a5;
            transform: translateY(-2px);
        }

        .table-box {
            background: white;
            padding: 20px;
            border-radius: 14px;
            overflow-x: auto;
            box-shadow: 0 5px 20px rgba(49,46,129,0.07);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #eeeaff;
            color: #4935a5;
            white-space: nowrap;
        }

        tr:hover td {
            background: #faf9ff;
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
            padding: 9px;
            border: 1px solid #ccc;
            border-radius: 7px;
            background: white;
        }

        .update-btn {
            padding: 9px 13px;
            background: #198754;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        .update-btn:hover {
            background: #146c43;
        }

        .edit-btn {
            display: inline-block;
            background: #6045c5;
            color: white;
            padding: 9px 15px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }

        .edit-btn:hover {
            background: #4935a5;
            transform: translateY(-2px);
        }

        .success {
            background: #d1e7dd;
            color: #0f5132;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .error {
            background: #f8d7da;
            color: #842029;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }

            .table-box {
                padding: 12px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="top-links">

        <a class="back" href="dashboard.php">
            ← Back to Dashboard
        </a>

        <a class="add-btn" href="add_event.php">
            + Add New Event
        </a>

    </div>

    <h2>Manage Events</h2>

    <p>
        Welcome,
        <?php echo htmlspecialchars($_SESSION["admin_name"] ?? "Admin"); ?>!
        Here you can view, edit and manage all department events.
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

            <thead>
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
            </thead>

            <tbody>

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

                                            <option
                                                value="<?php echo htmlspecialchars($status); ?>"
                                                <?php echo ($event["status"] === $status) ? "selected" : ""; ?>>

                                                <?php echo htmlspecialchars($status); ?>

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
                                   href="edit_event.php?id=<?php echo (int)$event["event_id"]; ?>">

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

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
