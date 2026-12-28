
<?php
session_start();
require_once "config/database.php";

// Student login check
if (!isset($_SESSION["student_id"])) {
    header("Location: student/login.php");
    exit();
}

$student_id = (int) $_SESSION["student_id"];

$registration_id = isset($_GET["registration_id"])
    ? (int) $_GET["registration_id"]
    : (int) ($_POST["registration_id"] ?? 0);

if ($registration_id <= 0) {
    die("Invalid registration.");
}

// CSRF token
if (empty($_SESSION["payment_csrf"])) {
    $_SESSION["payment_csrf"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Fetch payment details
$sql = "SELECT
            p.payment_id,
            p.registration_id,
            p.amount,
            p.payment_reference,
            p.payment_method,
            p.payment_status,
            er.status AS registration_status,
            e.event_name,
            e.event_date,
            s.full_name
        FROM payments p
        INNER JOIN event_registrations er
            ON p.registration_id = er.registration_id
        INNER JOIN events e
            ON er.event_id = e.event_id
        INNER JOIN students s
            ON er.student_id = s.student_id
        WHERE p.registration_id = ?
        AND s.student_id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $registration_id, $student_id);
$stmt->execute();

$result = $stmt->get_result();
$payment = $result->fetch_assoc();
$stmt->close();

if (!$payment) {
    die("Payment details not found.");
}

// Demo payment submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["payment_csrf"], $csrf)) {
        $error = "Invalid request. Please refresh the page.";
    } elseif (
        $payment["payment_status"] !== "Pending" ||
        $payment["registration_status"] !== "PendingPayment"
    ) {
        $error = "This payment cannot be submitted again.";
    } elseif (!empty($payment["payment_reference"])) {
        $error = "Your demo payment is already submitted. Waiting for admin verification.";
    } else {

        try {
            $conn->begin_transaction();

            $demo_reference = "DEMO-" . strtoupper(bin2hex(random_bytes(4)));

            $update = $conn->prepare(
                "UPDATE payments
                 SET payment_reference = ?,
                     payment_method = 'DEMO',
                     payment_status = 'Pending'
                 WHERE payment_id = ?
                 AND payment_status = 'Pending'
                 AND (payment_reference IS NULL OR payment_reference = '')"
            );

            $update->bind_param(
                "si",
                $demo_reference,
                $payment["payment_id"]
            );

            $update->execute();

            if ($update->affected_rows !== 1) {
                throw new Exception("Payment submission failed.");
            }

            $update->close();
            $conn->commit();

            header(
                "Location: payment.php?registration_id=" .
                $registration_id . "&submitted=1"
            );
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Unable to submit demo payment. Please try again.";
        }
    }
}

if (isset($_GET["submitted"])) {
    $message = "Demo payment submitted successfully. Waiting for admin verification.";
}

// Refresh payment details after submission
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $registration_id, $student_id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();
$stmt->close();

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>DEMS | Demo Payment</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            background: #f5f3ff;
            font-family: Arial, sans-serif;
        }

        .payment-container {
            max-width: 650px;
            margin: 65px auto;
            padding: 30px;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 10px 35px rgba(50, 35, 100, 0.10);
        }

        .payment-container h2 {
            text-align: center;
            color: #43318c;
            margin-bottom: 10px;
        }

        .demo-label {
            text-align: center;
            color: #b45309;
            background: #fff7ed;
            padding: 12px;
            border-radius: 10px;
            margin: 20px 0;
            font-weight: bold;
        }

        .details {
            background: #f8f7ff;
            padding: 18px;
            border-radius: 12px;
            margin: 20px 0;
            line-height: 2;
        }

        .details strong {
            color: #43318c;
        }

        .pay-btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: #7054df;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .pay-btn:hover {
            background: #563bc2;
        }

        .message {
            background: #dcfce7;
            color: #166534;
            padding: 13px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 13px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .status {
            padding: 5px 12px;
            border-radius: 20px;
            background: #fef3c7;
            color: #92400e;
            font-weight: bold;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #563bc2;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="payment-container">

    <h2>Event Payment</h2>

    <p style="text-align:center;color:#666;">
        Complete your event registration process
    </p>

    <div class="demo-label">
        DEMO PAYMENT — NO REAL MONEY TRANSFER
    </div>

    <div class="details">

        <div>
            <strong>Student:</strong>
            <?= clean($payment["full_name"]) ?>
        </div>

        <div>
            <strong>Event:</strong>
            <?= clean($payment["event_name"]) ?>
        </div>

        <div>
            <strong>Event Date:</strong>
            <?= clean($payment["event_date"]) ?>
        </div>

        <div>
            <strong>Registration ID:</strong>
            <?= clean($payment["registration_id"]) ?>
        </div>

        <div>
            <strong>Amount:</strong>
            ₹<?= number_format((float)$payment["amount"], 2) ?>
        </div>

        <div>
            <strong>Payment Status:</strong>
            <span class="status">
                <?= clean($payment["payment_status"]) ?>
            </span>
        </div>

    </div>

    <?php if ($message): ?>
        <div class="message">
            <?= clean($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?= clean($error) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($payment["payment_reference"])): ?>

        <div class="details">
            <strong>Demo Reference:</strong>
            <?= clean($payment["payment_reference"]) ?>

            <br>

            <strong>Verification:</strong>
            Waiting for admin approval.
        </div>

    <?php elseif (
        $payment["payment_status"] === "Pending" &&
        $payment["registration_status"] === "PendingPayment"
    ): ?>

        <form method="POST">

            <input
                type="hidden"
                name="registration_id"
                value="<?= (int)$registration_id ?>"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= clean($_SESSION["payment_csrf"]) ?>"
            >

            <button type="submit" class="pay-btn">
                Simulate Demo Payment
            </button>

        </form>

    <?php else: ?>

        <p>This payment is not available for submission.</p>

    <?php endif; ?>

    <a href="student/dashboard.php" class="back-link">
        Back to Student Dashboard
    </a>

</div>

</body>
</html>
