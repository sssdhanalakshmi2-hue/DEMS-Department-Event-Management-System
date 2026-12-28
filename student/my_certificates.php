
<?php
session_start();
require_once "../config/database.php";

// Student login check
if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION["student_id"];

// Fetch logged-in student's certificates
$sql = "SELECT
            c.certificate_id,
            c.certificate_path,
            c.issued_at,
            e.event_name,
            e.event_date,
            er.registration_code
        FROM certificates c
        INNER JOIN event_registrations er
            ON c.registration_id = er.registration_id
        INNER JOIN events e
            ON er.event_id = e.event_id
        WHERE er.student_id = ?
        ORDER BY c.issued_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Certificates | DEMS</title>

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
            max-width: 950px;
            margin: 40px auto;
        }

        h2 {
            margin-bottom: 10px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .certificate-card {
            background: white;
            padding: 25px;
            margin-bottom: 20px;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
        }

        .certificate-card h3 {
            color: #4f46e5;
            margin-bottom: 15px;
        }

        .details {
            color: #555;
            line-height: 2;
        }

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .btn {
            display: inline-block;
            padding: 11px 20px;
            border-radius: 8px;
            text-decoration: none;
            color: white;
            background: #4f46e5;
            font-weight: bold;
        }

        .btn:hover {
            background: #3730a3;
        }

        .download {
            background: #15803d;
        }

        .download:hover {
            background: #166534;
        }

        .empty {
            background: white;
            padding: 30px;
            border-radius: 12px;
            color: #777;
            text-align: center;
        }

        .back {
            display: inline-block;
            margin-top: 15px;
            color: #4f46e5;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>My Certificates</h2>

    <p class="subtitle">
        View and download your event participation certificates.
    </p>

    <?php if ($result->num_rows > 0) { ?>

        <?php while ($row = $result->fetch_assoc()) { ?>

            <?php
            $file_url = "../" . $row["certificate_path"];
            ?>

            <div class="certificate-card">

                <h3>
                    <?php echo htmlspecialchars($row["event_name"]); ?>
                </h3>

                <div class="details">

                    <p>
                        <strong>Registration Code:</strong>
                        <?php echo htmlspecialchars($row["registration_code"]); ?>
                    </p>

                    <p>
                        <strong>Event Date:</strong>
                        <?php echo htmlspecialchars($row["event_date"]); ?>
                    </p>

                    <p>
                        <strong>Certificate Issued:</strong>
                        <?php echo htmlspecialchars($row["issued_at"]); ?>
                    </p>

                </div>

                <div class="actions">

                    <a
                        href="<?php echo htmlspecialchars($file_url); ?>"
                        target="_blank"
                        rel="noopener"
                        class="btn"
                    >
                        View Certificate
                    </a>

                    <a
                        href="<?php echo htmlspecialchars($file_url); ?>"
                        download
                        class="btn download"
                    >
                        Download Certificate
                    </a>

                </div>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="empty">
            <h3>No Certificates Available</h3>
            <p>Your certificates will appear here after admin uploads them.</p>
        </div>

    <?php } ?>

    <a href="dashboard.php" class="back">
        ← Back to Student Dashboard
    </a>

</div>

</body>
</html>
