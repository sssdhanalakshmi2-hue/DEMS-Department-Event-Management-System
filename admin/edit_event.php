
<?php
session_start();
require_once "../config/database.php";

// Check admin login
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$error = "";
$success = "";
$event = null;

// Get event ID
$event_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $event_id = filter_input(INPUT_POST, "event_id", FILTER_VALIDATE_INT);
}

if (!$event_id || $event_id < 1) {
    die("Invalid event ID.");
}

// Count active registrations
$count_stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM event_registrations
     WHERE event_id = ?
     AND status IN ('Registered', 'PendingPayment')"
);

$count_stmt->bind_param("i", $event_id);
$count_stmt->execute();

$count_result = $count_stmt->get_result();
$count_data = $count_result->fetch_assoc();

$active_registration_count = (int)$count_data["total"];
$count_stmt->close();

// Update event details
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $event_name = trim($_POST["event_name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $event_date = trim($_POST["event_date"] ?? "");
    $start_time = trim($_POST["start_time"] ?? "");
    $end_time = trim($_POST["end_time"] ?? "");
    $venue = trim($_POST["venue"] ?? "");
    $registration_deadline = trim($_POST["registration_deadline"] ?? "");
    $participation_fee = $_POST["participation_fee"] ?? "";
    $max_participants = $_POST["max_participants"] ?? "";
    $rules = trim($_POST["rules"] ?? "");

    if (
        $event_name === "" ||
        $category === "" ||
        $event_date === "" ||
        $venue === "" ||
        $participation_fee === "" ||
        $max_participants === ""
    ) {
        $error = "Please fill all required fields.";

    } elseif (
        !is_numeric($participation_fee) ||
        (float)$participation_fee < 0 ||
        !ctype_digit((string)$max_participants) ||
        (int)$max_participants < 1
    ) {
        $error = "Please enter a valid fee and participant limit.";

    } elseif ((int)$max_participants < $active_registration_count) {

        $error = "Maximum participants cannot be less than the existing registrations.";

    } else {

        $stmt = $conn->prepare(
            "UPDATE events SET
                event_name = ?,
                category = ?,
                description = ?,
                event_date = ?,
                start_time = NULLIF(?, ''),
                end_time = NULLIF(?, ''),
                venue = ?,
                registration_deadline = NULLIF(?, ''),
                participation_fee = ?,
                max_participants = ?,
                rules = ?
             WHERE event_id = ?"
        );

        $fee = (float)$participation_fee;
        $max = (int)$max_participants;

        $stmt->bind_param(
            "ssssssssdisi",
            $event_name,
            $category,
            $description,
            $event_date,
            $start_time,
            $end_time,
            $venue,
            $registration_deadline,
            $fee,
            $max,
            $rules,
            $event_id
        );

        if ($stmt->execute()) {
            $success = "Event details updated successfully!";
        } else {
            $error = "Unable to update event. Please try again.";
        }

        $stmt->close();
    }
}

// Fetch event details
$stmt = $conn->prepare(
    "SELECT * FROM events WHERE event_id = ? LIMIT 1"
);

$stmt->bind_param("i", $event_id);
$stmt->execute();

$result = $stmt->get_result();
$event = $result->fetch_assoc();
$stmt->close();

if (!$event) {
    die("Event not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Event | DEMS Admin</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            padding: 30px;
            background: #f8f6ff;
            color: #333;
        }

        .container {
            max-width: 750px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(49,46,129,0.08);
        }

        h2 {
            color: #312e81;
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin: 15px 0 7px;
            font-weight: bold;
            color: #444;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 15px;
        }

        textarea {
            min-height: 90px;
            resize: vertical;
        }

        button {
            margin-top: 22px;
            padding: 13px 25px;
            background: #6045c5;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #4935a5;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #6045c5;
            text-decoration: none;
        }

        .message {
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        .success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .error {
            background: #f8d7da;
            color: #842029;
        }
    </style>
</head>

<body>

<div class="container">

    <a href="manage_events.php" class="back">
        ← Back to Manage Events
    </a>

    <h2>Edit Event Details</h2>

    <?php if ($success !== "") { ?>
        <div class="message success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php } ?>

    <?php if ($error !== "") { ?>
        <div class="message error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php } ?>

    <form method="POST">

        <input type="hidden" name="event_id"
               value="<?= (int)$event["event_id"] ?>">

        <label>Event Name *</label>
        <input type="text" name="event_name" required
               value="<?= htmlspecialchars($event["event_name"]) ?>">

        <label>Category *</label>
        <input type="text" name="category" required
               value="<?= htmlspecialchars($event["category"]) ?>">

        <label>Description</label>
        <textarea name="description"><?= htmlspecialchars($event["description"] ?? "") ?></textarea>

        <label>Event Date *</label>
        <input type="date" name="event_date" required
               value="<?= htmlspecialchars($event["event_date"]) ?>">

        <label>Start Time</label>
        <input type="time" name="start_time"
               value="<?= htmlspecialchars(substr($event["start_time"] ?? "", 0, 5)) ?>">

        <label>End Time</label>
        <input type="time" name="end_time"
               value="<?= htmlspecialchars(substr($event["end_time"] ?? "", 0, 5)) ?>">

        <label>Venue *</label>
        <input type="text" name="venue" required
               value="<?= htmlspecialchars($event["venue"] ?? "") ?>">

        <label>Registration Deadline</label>
        <input type="date" name="registration_deadline"
               value="<?= htmlspecialchars($event["registration_deadline"] ?? "") ?>">

        <label>Participation Fee (₹) *</label>
        <input type="number" name="participation_fee"
               min="0" step="0.01" required
               value="<?= htmlspecialchars($event["participation_fee"]) ?>">

        <label>Maximum Participants *</label>
        <input type="number" name="max_participants"
               min="1" step="1" required
               value="<?= htmlspecialchars($event["max_participants"]) ?>">

        <label>Event Rules</label>
        <textarea name="rules"><?= htmlspecialchars($event["rules"] ?? "") ?></textarea>

        <button type="submit">Update Event</button>

    </form>

</div>

</body>
</html>
