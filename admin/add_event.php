
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

require_once "../config/database.php";

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $event_name = trim($_POST["event_name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $event_date = $_POST["event_date"] ?? "";
    $start_time = $_POST["start_time"] ?: null;
    $end_time = $_POST["end_time"] ?: null;
    $venue = trim($_POST["venue"] ?? "");
    $deadline = $_POST["registration_deadline"] ?: null;
    $fee = $_POST["participation_fee"] ?? "0";
    $max_participants = $_POST["max_participants"] ?: null;
    $rules = trim($_POST["rules"] ?? "");
    $status = $_POST["status"] ?? "Draft";

    $poster_path = null;

    if (
        $event_name === "" ||
        $category === "" ||
        $event_date === "" ||
        !is_numeric($fee) ||
        (float)$fee < 0
    ) {
        $error = "Please enter valid event details.";
    } elseif (!in_array($status, ["Draft", "Published"], true)) {
        $error = "Invalid event status.";
    } elseif (
        $max_participants !== null &&
        (!ctype_digit((string)$max_participants) ||
         (int)$max_participants < 1)
    ) {
        $error = "Maximum participants must be a positive number.";
    } else {

        // Handle poster upload
        if (
            isset($_FILES["poster"]) &&
            $_FILES["poster"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["poster"]["error"] !== UPLOAD_ERR_OK) {
                $error = "Poster upload failed.";
            } elseif ($_FILES["poster"]["size"] > 3 * 1024 * 1024) {
                $error = "Poster size must be below 3 MB.";
            } else {

                $allowed_types = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                $file_info = finfo_open(FILEINFO_MIME_TYPE);
                $mime_type = finfo_file(
                    $file_info,
                    $_FILES["poster"]["tmp_name"]
                );
                finfo_close($file_info);

                if (!isset($allowed_types[$mime_type])) {
                    $error = "Only JPG, PNG and WEBP posters are allowed.";
                } else {

                    $upload_dir = "../uploads/events/";

                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }

                    $file_name = bin2hex(random_bytes(16))
                               . "." . $allowed_types[$mime_type];

                    if (
                        move_uploaded_file(
                            $_FILES["poster"]["tmp_name"],
                            $upload_dir . $file_name
                        )
                    ) {
                        $poster_path = "uploads/events/" . $file_name;
                    } else {
                        $error = "Unable to save the poster.";
                    }
                }
            }
        }

        // Save event in database
        if ($error === "") {

            $stmt = $conn->prepare(
                "INSERT INTO events
                (
                    event_name, category, description,
                    event_date, start_time, end_time,
                    venue, registration_deadline,
                    participation_fee, max_participants,
                    rules, poster_path, status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

           $stmt->bind_param(
    "ssssssssdisss",
    $event_name,
    $category,
    $description,
    $event_date,
    $start_time,
    $end_time,
    $venue,
    $deadline,
    $fee,
    $max_participants,
    $rules,
    $poster_path,
    $status
);
            if ($stmt->execute()) {
                $message = "Event added successfully!";
            } else {
                $error = "Unable to save event. Please try again.";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Event | DEMS Admin</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .add-event-page {
            min-height: 100vh;
            padding: 45px 6%;
            background: #f8f6ff;
        }

        .add-event-container {
            max-width: 900px;
            margin: auto;
        }

        .add-event-container h1 {
            color: #30294e;
            margin-bottom: 8px;
        }

        .add-event-container > p {
            color: #858197;
            margin-bottom: 25px;
        }

        .event-form-card {
            background: white;
            padding: 35px;
            border-radius: 16px;
            border: 1px solid #eeeaf7;
        }

        .event-form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            color: #393451;
            font-size: 13px;
            font-weight: bold;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ded8f2;
            border-radius: 8px;
            outline: none;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #7653ed;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .event-submit-btn {
            margin-top: 25px;
            padding: 13px 25px;
            background: #7653ed;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }

        .event-submit-btn:hover {
            background: #5738ca;
        }

        .form-message {
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 8px;
            font-size: 14px;
        }

        .success-message {
            background: #eaf8ef;
            color: #247443;
        }

        .error-message {
            background: #fff0f0;
            color: #c0392b;
        }

        .back-dashboard {
            display: inline-block;
            margin-bottom: 22px;
            color: #7653ed;
            font-size: 14px;
        }

        @media (max-width: 600px) {
            .event-form-grid {
                grid-template-columns: 1fr;
            }

            .event-form-card {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

<section class="add-event-page">

    <div class="add-event-container">

        <a href="dashboard.php" class="back-dashboard">
            ← Back to Dashboard
        </a>

        <h1>Add New Event</h1>

        <p>Enter the details to create a department event.</p>

        <div class="event-form-card">

            <?php if ($message !== ""): ?>
                <div class="form-message success-message">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ""): ?>
                <div class="form-message error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="event-form-grid">

                    <div class="form-group full">
                        <label>Event Name *</label>
                        <input type="text" name="event_name"
                               maxlength="150" required>
                    </div>

                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category" required>
                            <option value="">Select Category</option>
                            <option value="Technical Events">Technical Events</option>
                            <option value="Creative Events">Creative Events</option>
                            <option value="Campus Celebrations">Campus Celebrations</option>
                            <option value="Cultural Events">Cultural Events</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Event Date *</label>
                        <input type="date" name="event_date" required>
                    </div>

                    <div class="form-group">
                        <label>Start Time</label>
                        <input type="time" name="start_time">
                    </div>

                    <div class="form-group">
                        <label>End Time</label>
                        <input type="time" name="end_time">
                    </div>

                    <div class="form-group full">
                        <label>Description</label>
                        <textarea name="description"
                                  placeholder="Enter event description"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Venue</label>
                        <input type="text" name="venue"
                               maxlength="200"
                               placeholder="Enter event venue">
                    </div>

                    <div class="form-group">
                        <label>Registration Deadline</label>
                        <input type="date" name="registration_deadline">
                    </div>

                    <div class="form-group">
                        <label>Participation Fee (₹)</label>
                        <input type="number" name="participation_fee"
                               min="0" step="0.01" value="0" required>
                    </div>

                    <div class="form-group">
                        <label>Maximum Participants</label>
                        <input type="number" name="max_participants"
                               min="1" placeholder="Example: 100">
                    </div>

                    <div class="form-group full">
                        <label>Event Rules</label>
                        <textarea name="rules"
                                  placeholder="Enter event rules"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Event Poster (JPG, PNG, WEBP)</label>
                        <input type="file" name="poster"
                               accept=".jpg,.jpeg,.png,.webp">
                    </div>

                    <div class="form-group">
                        <label>Event Status</label>
                        <select name="status" required>
                            <option value="Draft">Draft</option>
                            <option value="Published">Published</option>
                        </select>
                    </div>

                </div>

                <button type="submit" class="event-submit-btn">
                    Save Event →
                </button>

            </form>

        </div>

    </div>

</section>

</body>
</html>
