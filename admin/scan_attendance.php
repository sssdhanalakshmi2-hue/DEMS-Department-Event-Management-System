
<?php
session_start();
require_once "../config/database.php";

// Block Admin access to QR Scanner
header("Location: dashboard.php");
exit();

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $qr_token = trim($_POST["qr_token"] ?? "");

    if (!preg_match('/^[a-f0-9]{64}$/', $qr_token)) {

        $message = "Invalid QR Code. Please scan a valid DEMS QR Code.";
        $messageType = "error";

    } else {

        // Verify QR token and confirmed registration
        $query = "
            SELECT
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
            WHERE er.qr_token = ?
            AND er.status = 'Registered'
            LIMIT 1
        ";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $qr_token);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 0) {

            $message = "Invalid QR Code or registration is not confirmed.";
            $messageType = "error";

        } else {

            $student = $result->fetch_assoc();
            $registration_id = $student["registration_id"];

            // Check existing attendance
            $check = $conn->prepare("
                SELECT attendance_id, attendance_status
                FROM attendance
                WHERE registration_id = ?
                LIMIT 1
            ");

            $check->bind_param("i", $registration_id);
            $check->execute();

            $attendanceResult = $check->get_result();

            if ($attendanceResult->num_rows > 0) {

                $attendance = $attendanceResult->fetch_assoc();

                if ($attendance["attendance_status"] === "Present") {

                    $message = "Attendance already marked! No duplicate entry created.";
                    $messageType = "warning";

                } else {

                    $update = $conn->prepare("
                        UPDATE attendance
                        SET attendance_status = 'Present',
                            checked_in_at = NOW()
                        WHERE attendance_id = ?
                    ");

                    $update->bind_param(
                        "i",
                        $attendance["attendance_id"]
                    );

                    if ($update->execute()) {
                        $message = "Attendance marked successfully!";
                        $messageType = "success";
                    } else {
                        $message = "Unable to update attendance.";
                        $messageType = "error";
                    }

                    $update->close();
                }

            } else {

                // Create new attendance record
                $insert = $conn->prepare("
                    INSERT INTO attendance
                    (registration_id, attendance_status, checked_in_at)
                    VALUES (?, 'Present', NOW())
                ");

                $insert->bind_param("i", $registration_id);

                if ($insert->execute()) {
                    $message = "Attendance marked successfully!";
                    $messageType = "success";
                } else {
                    $message = "Unable to save attendance.";
                    $messageType = "error";
                }

                $insert->close();
            }

            $check->close();

            // Student details for display
            $studentDetails = $student;
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>QR Attendance Scanner | DEMS</title>

    <script src="https://unpkg.com/html5-qrcode"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #f5f3ff;
            color: #292344;
        }

        .container {
            max-width: 750px;
            margin: auto;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.07);
        }

        h1 {
            text-align: center;
            color: #603bd6;
            margin-top: 0;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }

        #reader {
            width: 100%;
            max-width: 450px;
            margin: 20px auto;
        }

        .message {
            padding: 15px;
            margin: 20px 0;
            border-radius: 9px;
            line-height: 1.5;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .warning {
            background: #fef3c7;
            color: #92400e;
        }

        .student-details {
            background: #f5f3ff;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            line-height: 1.9;
        }

        .student-details h2 {
            color: #603bd6;
            margin-top: 0;
        }

        .back-btn {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 22px;
            background: #7049e8;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .note {
            color: #777;
            font-size: 13px;
            text-align: center;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="card">

        <h1>QR Attendance Scanner</h1>

        <p class="subtitle">
            Scan the student's event QR code to mark attendance.
        </p>

        <?php if ($message !== ""): ?>

            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <?php if (isset($studentDetails)): ?>

            <div class="student-details">

                <h2>Student Details</h2>

                <p>
                    <strong>Name:</strong>
                    <?php echo htmlspecialchars($studentDetails["full_name"]); ?>
                </p>

                <p>
                    <strong>Email:</strong>
                    <?php echo htmlspecialchars($studentDetails["email"]); ?>
                </p>

                <p>
                    <strong>Event:</strong>
                    <?php echo htmlspecialchars($studentDetails["event_name"]); ?>
                </p>

                <p>
                    <strong>Registration Code:</strong>
                    <?php echo htmlspecialchars($studentDetails["registration_code"]); ?>
                </p>

                <p>
                    <strong>Attendance:</strong> Present
                </p>

            </div>

        <?php endif; ?>

        <h3 style="text-align:center;">Scan Student QR Code</h3>

        <div id="reader"></div>

        <p class="note">
            Allow camera permission when your browser asks.
        </p>

        <form method="POST" id="scanForm">
            <input
                type="hidden"
                name="qr_token"
                id="qr_token"
            >
        </form>

        <center>
            <a href="dashboard.php" class="back-btn">
                Back to Admin Dashboard
            </a>
        </center>

    </div>

</div>

<script>
    const scanner = new Html5Qrcode("reader");

    function onScanSuccess(decodedText) {

        const prefix = "DEMS-ATTENDANCE:";

        if (!decodedText.startsWith(prefix)) {
            alert("Invalid DEMS QR Code. Please scan the event QR code.");
            return;
        }

        const token = decodedText.substring(prefix.length);

        if (!/^[a-f0-9]{64}$/.test(token)) {
            alert("Invalid QR token.");
            return;
        }

        scanner.stop().then(function() {

            document.getElementById("qr_token").value = token;

            document.getElementById("scanForm").submit();

        }).catch(function(error) {
            alert("Unable to stop camera: " + error);
        });
    }

    Html5Qrcode.getCameras().then(function(cameras) {

        if (cameras && cameras.length) {

            scanner.start(
                cameras[0].id,
                {
                    fps: 10,
                    qrbox: {
                        width: 250,
                        height: 250
                    }
                },
                onScanSuccess
            ).catch(function(error) {
                alert("Camera error: " + error);
            });

        } else {
            alert("No camera found on this device.");
        }

    }).catch(function(error) {
        alert("Camera permission is required: " + error);
    });
</script>

</body>
</html>

<?php
$conn->close();
?>
