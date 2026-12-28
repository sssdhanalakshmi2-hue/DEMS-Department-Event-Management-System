
<?php
session_start();
require_once "config/database.php";

// Only logged-in students can register
if (!isset($_SESSION["student_id"])) {
    header("Location: student/login.php");
    exit();
}

$student_id = (int) $_SESSION["student_id"];
$event_id = filter_input(INPUT_GET, "event_id", FILTER_VALIDATE_INT);

$message = "";
$message_type = "";
$event = null;
$student = null;
$registration_code = "";
$pending_registration_id = null;

// Get student details
$stmt = $conn->prepare(
    "SELECT full_name, email, phone, department
     FROM students WHERE student_id = ?"
);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    $_SESSION = [];
    session_destroy();
    header("Location: student/login.php");
    exit();
}

// Validate and fetch event
if (!$event_id || $event_id <= 0) {
    $message = "Invalid event selected.";
    $message_type = "error";
} else {
    $stmt = $conn->prepare(
        "SELECT event_id, event_name, event_date, participation_fee,
                registration_deadline, max_participants
         FROM events
         WHERE event_id = ? AND status = 'Published'"
    );

    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $event = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$event) {
        $message = "This event is not available.";
        $message_type = "error";
    }
}

// Check previous registration
if ($event) {
    $stmt = $conn->prepare(
        "SELECT registration_id, registration_code, status
         FROM event_registrations
         WHERE student_id = ? AND event_id = ?"
    );

    $stmt->bind_param("ii", $student_id, $event_id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        if ($existing["status"] === "PendingPayment") {
            $pending_registration_id = (int)$existing["registration_id"];
            $message = "Your registration is waiting for payment.";
            $message_type = "pending";
        } elseif ($existing["status"] === "Registered") {
            $message = "You have already registered for this event.";
            $message_type = "error";
        } else {
            $message = "Your previous registration was cancelled. Please contact the event administrator.";
            $message_type = "error";
        }
    }
}

// Handle registration submission
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    $event &&
    $message === ""
) {
    $today = date("Y-m-d");
    $fee = (float)$event["participation_fee"];

    if (
        !empty($event["registration_deadline"]) &&
        $event["registration_deadline"] < $today
    ) {
        $message = "Registration deadline has passed.";
        $message_type = "error";

    } else {
        try {
            $conn->begin_transaction();

            // Check participant limit
            if (!empty($event["max_participants"])) {
                $count = $conn->prepare(
                    "SELECT COUNT(*) AS total
                     FROM event_registrations
                     WHERE event_id = ?
                     AND status IN ('Registered', 'PendingPayment')"
                );

                $count->bind_param("i", $event_id);
                $count->execute();
                $total = (int)$count->get_result()->fetch_assoc()["total"];
                $count->close();

                if ($total >= (int)$event["max_participants"]) {
                    throw new Exception("Sorry, registration is full.");
                }
            }

            // Create unique registration code
            $registration_code = "DEMS-" .
                strtoupper(bin2hex(random_bytes(5)));

            // Free events are Registered immediately.
            // Paid events remain PendingPayment until admin verification.
            $registration_status = ($fee > 0)
                ? "PendingPayment"
                : "Registered";

            $insert = $conn->prepare(
                "INSERT INTO event_registrations
                 (student_id, event_id, registration_code, status)
                 VALUES (?, ?, ?, ?)"
            );

            $insert->bind_param(
                "iiss",
                $student_id,
                $event_id,
                $registration_code,
                $registration_status
            );

            if (!$insert->execute()) {
                throw new Exception("Unable to create registration.");
            }

            $registration_id = (int)$conn->insert_id;
            $insert->close();

            // Create pending payment record for paid events
            if ($fee > 0) {
                $payment = $conn->prepare(
                    "INSERT INTO payments
                     (registration_id, amount, payment_status)
                     VALUES (?, ?, 'Pending')"
                );

                $payment->bind_param("id", $registration_id, $fee);

                if (!$payment->execute()) {
                    throw new Exception("Unable to create payment record.");
                }

                $payment->close();
            }

            $conn->commit();

            // Paid event: go to payment page
            if ($fee > 0) {
                header(
                    "Location: payment.php?registration_id=" .
                    $registration_id
                );
                exit();
            }

            // Free event: show success
            $message = "Free event registration successful!";
            $message_type = "success";

        } catch (Throwable $e) {
            $conn->rollback();

            if (
                stripos($e->getMessage(), "Duplicate entry") !== false
            ) {
                $message = "You have already registered for this event.";
            } else {
                $message = $e->getMessage();
            }

            $message_type = "error";
        }
    }
}

function clean($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Event Registration | DEMS</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .registration-box {
            max-width: 650px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
        }

        .registration-box h2 {
            color: #5738ca;
            margin-bottom: 20px;
        }

        .detail {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .detail strong {
            display: inline-block;
            width: 160px;
        }

        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 7px;
        }

        .success {
            background: #e7f8ed;
            color: #18753a;
        }

        .error {
            background: #fdeaea;
            color: #b42318;
        }

        .pending {
            background: #fff5dc;
            color: #8a5a00;
        }

        .confirm-btn {
            margin-top: 22px;
            padding: 13px 22px;
            border: none;
            border-radius: 7px;
            background: #7653ed;
            color: white;
            cursor: pointer;
            font-size: 16px;
        }

        .confirm-btn:hover {
            background: #5738ca;
        }

        .back-link {
            display: inline-block;
            margin-top: 18px;
            color: #5738ca;
            text-decoration: none;
        }

        .payment-link {
            display: inline-block;
            margin-top: 10px;
            padding: 12px 20px;
            background: #7653ed;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }
    </style>
</head>

<body>

<header class="navbar">
    <div class="nav-container">

        <a href="index.php" class="brand">
            <div class="logo-icon">D</div>
            <div class="brand-text">
                <strong>DEMS</strong>
                <small>EVENT MANAGEMENT</small>
            </div>
        </a>

        <nav class="nav-links">
            <a href="index.php">Home</a>
            <a href="events.php">Events</a>
        </nav>

        <a href="student/logout.php" class="login-btn">Logout →</a>

    </div>
</header>

<section class="registration-box">

    <h2>Confirm Event Registration</h2>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo clean($message_type); ?>">
            <?php echo clean($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($event): ?>

        <h3>Student Details</h3>

        <div class="detail">
            <strong>Name:</strong>
            <?php echo clean($student["full_name"]); ?>
        </div>

        <div class="detail">
            <strong>Email:</strong>
            <?php echo clean($student["email"]); ?>
        </div>

        <div class="detail">
            <strong>Phone:</strong>
            <?php echo clean($student["phone"]); ?>
        </div>

        <div class="detail">
            <strong>Department:</strong>
            <?php echo clean($student["department"]); ?>
        </div>

        <h3 style="margin-top:25px;">Selected Event</h3>

        <div class="detail">
            <strong>Event:</strong>
            <?php echo clean($event["event_name"]); ?>
        </div>

        <div class="detail">
            <strong>Date:</strong>
            <?php echo date("d M Y", strtotime($event["event_date"])); ?>
        </div>

        <div class="detail">
            <strong>Participation Fee:</strong>
            <?php
            echo ((float)$event["participation_fee"] == 0)
                ? "Free"
                : "₹" . number_format((float)$event["participation_fee"], 2);
            ?>
        </div>

        <?php if ($message_type === "pending" && $pending_registration_id): ?>

            <a
                href="payment.php?registration_id=<?php echo $pending_registration_id; ?>"
                class="payment-link"
            >
                Continue to Payment →
            </a>

        <?php elseif (
            $message === "" &&
            (
                empty($event["registration_deadline"]) ||
                $event["registration_deadline"] >= date("Y-m-d")
            )
        ): ?>

            <form method="POST">
                <button type="submit" class="confirm-btn">
                    <?php
                    echo ((float)$event["participation_fee"] > 0)
                        ? "Proceed to Payment"
                        : "Confirm Registration";
                    ?>
                </button>
            </form>

        <?php endif; ?>

    <?php endif; ?>

    <a href="events.php" class="back-link">← Back to Events</a>

</section>

</body>
</html>
