
<?php
session_start();
require_once "../config/database.php";

// Student login check
if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION["student_id"];

// Generate unique QR token for registered events
$tokenQuery = "
    SELECT registration_id
    FROM event_registrations
    WHERE student_id = ?
    AND status = 'Registered'
    AND (qr_token IS NULL OR qr_token = '')
";

$stmt = $conn->prepare($tokenQuery);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$missingTokens = $stmt->get_result();

while ($row = $missingTokens->fetch_assoc()) {

    $token = bin2hex(random_bytes(32));

    $update = $conn->prepare("
        UPDATE event_registrations
        SET qr_token = ?
        WHERE registration_id = ?
        AND (qr_token IS NULL OR qr_token = '')
    ");

    $update->bind_param(
        "si",
        $token,
        $row["registration_id"]
    );

    $update->execute();
    $update->close();
}

$stmt->close();

// Fetch student's confirmed registrations
$query = "
    SELECT
        er.registration_id,
        er.registration_code,
        er.qr_token,
        e.event_name,
        e.event_date,
        e.venue
    FROM event_registrations er
    INNER JOIN events e
        ON er.event_id = e.event_id
    WHERE er.student_id = ?
    AND er.status = 'Registered'
    ORDER BY er.registered_at DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

function clean($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My QR Codes | DEMS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f3ff;
            color: #292344;
        }

        .container {
            max-width: 1050px;
            margin: 45px auto;
            padding: 20px;
        }

        h1 {
            color: #603bd6;
            text-align: center;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 30px;
        }

        .event-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 22px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.07);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
            flex-wrap: wrap;
        }

        .event-details {
            flex: 1;
            min-width: 220px;
        }

        .event-details h2 {
            color: #603bd6;
            margin-top: 0;
        }

        .qr-section {
            text-align: center;
            min-width: 220px;
        }

        .qr-section img {
            width: 200px;
            height: 200px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 10px;
            background: white;
        }

        .qr-section p {
            font-size: 13px;
            color: #777;
        }

        .back-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 12px 22px;
            background: #7049e8;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .empty {
            background: white;
            padding: 35px;
            text-align: center;
            border-radius: 12px;
        }

        @media(max-width: 600px) {
            .event-card {
                justify-content: center;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <h1>My Event QR Codes</h1>

    <p class="subtitle">
        Show your QR code at the event venue for attendance.
    </p>

    <?php if ($result->num_rows > 0): ?>

        <?php while ($event = $result->fetch_assoc()): ?>

            <?php
                $qrData = "DEMS-ATTENDANCE:" . $event["qr_token"];

                $qrURL = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data="
                    . urlencode($qrData);
            ?>

            <div class="event-card">

                <div class="event-details">

                    <h2><?php echo clean($event["event_name"]); ?></h2>

                    <p>
                        <strong>Event Date:</strong>
                        <?php echo date("d M Y", strtotime($event["event_date"])); ?>
                    </p>

                    <p>
                        <strong>Venue:</strong>
                        <?php echo clean($event["venue"]); ?>
                    </p>

                    <p>
                        <strong>Registration Code:</strong>
                        <?php echo clean($event["registration_code"]); ?>
                    </p>

                    <p>
                        <strong>Status:</strong>
                        Registered
                    </p>

                </div>

                <div class="qr-section">

                    <img
                        src="<?php echo htmlspecialchars($qrURL, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="Event Attendance QR Code"
                    >

                    <p>Scan this QR code for attendance</p>

                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <h2>No Confirmed Registrations</h2>
            <p>Your confirmed event QR codes will appear here.</p>
        </div>

    <?php endif; ?>

    <center>
        <a href="dashboard.php" class="back-btn">
            Back to Dashboard
        </a>
    </center>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
