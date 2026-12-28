
<?php
session_start();
require_once "../config/database.php";

// Admin login check
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

// Fetch students who have no certificate yet
$sql = "SELECT
            er.registration_id,
            er.registration_code,
            s.full_name,
            s.email,
            e.event_name
        FROM event_registrations er
        INNER JOIN students s
            ON er.student_id = s.student_id
        INNER JOIN events e
            ON er.event_id = e.event_id
        LEFT JOIN certificates c
            ON er.registration_id = c.registration_id
        WHERE er.status = 'Registered'
          AND c.certificate_id IS NULL
        ORDER BY s.full_name ASC";

$result = $conn->query($sql);

if (!$result) {
    die("Database Error: " . $conn->error);
}

// Handle certificate upload
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $registration_id = (int)($_POST["registration_id"] ?? "");

    if ($registration_id <= 0 || !isset($_FILES["certificate"])) {
        $message = "Please select a student and certificate.";
        $message_type = "error";
    } else {

        // Check selected registration
        $check = $conn->prepare(
            "SELECT registration_id
             FROM event_registrations
             WHERE registration_id = ? AND status = 'Registered'"
        );

        $check->bind_param("i", $registration_id);
        $check->execute();
        $valid_registration = $check->get_result()->num_rows > 0;
        $check->close();

        // Check existing certificate
        $existing = $conn->prepare(
            "SELECT certificate_id FROM certificates WHERE registration_id = ?"
        );

        $existing->bind_param("i", $registration_id);
        $existing->execute();
        $already_exists = $existing->get_result()->num_rows > 0;
        $existing->close();

        if (!$valid_registration) {
            $message = "Invalid student registration.";
            $message_type = "error";

        } elseif ($already_exists) {
            $message = "Certificate already uploaded for this registration.";
            $message_type = "error";

        } elseif ($_FILES["certificate"]["error"] !== UPLOAD_ERR_OK) {
            $message = "File upload failed. Please try again.";
            $message_type = "error";

        } else {

            $file = $_FILES["certificate"];

            // Maximum file size: 5 MB
            if ($file["size"] > 5 * 1024 * 1024) {
                $message = "PDF size must be below 5 MB.";
                $message_type = "error";

            } else {

                // Validate PDF extension and file type
                $extension = strtolower(
                    pathinfo($file["name"], PATHINFO_EXTENSION)
                );

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime_type = $finfo->file($file["tmp_name"]);

                if ($extension !== "pdf" || $mime_type !== "application/pdf") {
                    $message = "Only valid PDF certificates are allowed.";
                    $message_type = "error";

                } else {

                    // Upload folder
                    $upload_dir = "../uploads/certificates/";

                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }

                    // Generate unique filename
                    $filename = "certificate_" .
                                $registration_id . "_" .
                                bin2hex(random_bytes(8)) . ".pdf";

                    $destination = $upload_dir . $filename;

                    if (move_uploaded_file($file["tmp_name"], $destination)) {

                        $certificate_path = "uploads/certificates/" . $filename;

                        $insert = $conn->prepare(
                            "INSERT INTO certificates
                             (registration_id, certificate_path)
                             VALUES (?, ?)"
                        );

                        $insert->bind_param(
                            "is",
                            $registration_id,
                            $certificate_path
                        );

                        if ($insert->execute()) {
                            $message = "Certificate uploaded successfully!";
                            $message_type = "success";
                        } else {
                            unlink($destination);
                            $message = "Database error: " . $insert->error;
                            $message_type = "error";
                        }

                        $insert->close();

                    } else {
                        $message = "Unable to save the uploaded file.";
                        $message_type = "error";
                    }
                }
            }
        }
    }

    // Refresh available student list
    $result = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Upload Certificate | DEMS</title>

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
            max-width: 650px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        h2 {
            margin-bottom: 10px;
        }

        .description {
            color: #777;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        label {
            display: block;
            margin: 18px 0 8px;
            font-weight: bold;
        }

        select, input[type="file"] {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: white;
        }

        button {
            width: 100%;
            padding: 14px;
            margin-top: 25px;
            border: none;
            border-radius: 8px;
            background: #4f46e5;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #3730a3;
        }

        .message {
            padding: 13px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .back {
            display: inline-block;
            margin-top: 22px;
            color: #4f46e5;
            text-decoration: none;
            font-weight: bold;
        }

        .empty {
            padding: 18px;
            background: #f5f3ff;
            border-radius: 8px;
            color: #555;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Upload Student Certificate</h2>

    <p class="description">
        Select a registered student and upload their PDF certificate.
    </p>

    <?php if ($message !== "") { ?>
        <div class="message <?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php } ?>

    <?php if ($result->num_rows > 0) { ?>

        <form method="POST" enctype="multipart/form-data">

            <label>Select Student & Event</label>

            <select name="registration_id" required>
                <option value="">-- Select Student --</option>

                <?php while ($row = $result->fetch_assoc()) { ?>

                    <option value="<?php echo (int)$row["registration_id"]; ?>">
                        <?php
                        echo htmlspecialchars(
                            $row["full_name"] . " - " .
                            $row["event_name"] . " (" .
                            $row["registration_code"] . ")"
                        );
                        ?>
                    </option>

                <?php } ?>

            </select>

            <label>Choose Certificate (PDF only)</label>

            <input
                type="file"
                name="certificate"
                accept=".pdf,application/pdf"
                required
            >

            <button type="submit">Upload Certificate</button>

        </form>

    <?php } else { ?>

        <div class="empty">
            No students are currently waiting for certificates.
        </div>

    <?php } ?>

    <a href="dashboard.php" class="back">
        ← Back to Admin Dashboard
    </a>

</div>

</body>
</html>
