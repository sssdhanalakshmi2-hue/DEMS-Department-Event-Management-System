
<?php
session_start();
require_once "../config/database.php";

// Admin login check
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

// CSRF token
if (empty($_SESSION["payment_verify_csrf"])) {
    $_SESSION["payment_verify_csrf"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Approve or Reject payment
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf = $_POST["csrf_token"] ?? "";
    $payment_id = (int)($_POST["payment_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if (
        !hash_equals($_SESSION["payment_verify_csrf"], $csrf)
    ) {
        $error = "Invalid request. Please refresh the page.";

    } elseif ($payment_id <= 0 || !in_array($action, ["approve", "reject"], true)) {
        $error = "Invalid payment action.";

    } else {

        try {
            $conn->begin_transaction();

            // Lock the payment and registration records
            $stmt = $conn->prepare(
                "SELECT
                    p.payment_id,
                    p.registration_id,
                    p.payment_status,
                    p.payment_reference,
                    er.status AS registration_status
                 FROM payments p
                 INNER JOIN event_registrations er
                    ON p.registration_id = er.registration_id
                 WHERE p.payment_id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $payment_id);
            $stmt->execute();

            $payment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (
                !$payment ||
                $payment["payment_status"] !== "Pending" ||
                $payment["registration_status"] !== "PendingPayment" ||
                empty($payment["payment_reference"])
            ) {
                throw new Exception(
                    "Payment is not available for verification."
                );
            }

            $registration_id = (int)$payment["registration_id"];

            if ($action === "approve") {

                // Mark payment as Paid
                $updatePayment = $conn->prepare(
                    "UPDATE payments
                     SET payment_status = 'Paid',
                         paid_at = NOW()
                     WHERE payment_id = ?"
                );

                $updatePayment->bind_param("i", $payment_id);
                $updatePayment->execute();
                $updatePayment->close();

                // Confirm event registration
                $updateRegistration = $conn->prepare(
                    "UPDATE event_registrations
                     SET status = 'Registered'
                     WHERE registration_id = ?"
                );

                $updateRegistration->bind_param("i", $registration_id);
                $updateRegistration->execute();
                $updateRegistration->close();

                $message = "Payment approved successfully! Registration confirmed.";

            } else {

                // Mark payment as Failed
                $updatePayment = $conn->prepare(
                    "UPDATE payments
                     SET payment_status = 'Failed'
                     WHERE payment_id = ?"
                );

                $updatePayment->bind_param("i", $payment_id);
                $updatePayment->execute();
                $updatePayment->close();

                // Cancel registration
                $updateRegistration = $conn->prepare(
                    "UPDATE event_registrations
                     SET status = 'Cancelled'
                     WHERE registration_id = ?"
                );

                $updateRegistration->bind_param("i", $registration_id);
                $updateRegistration->execute();
                $updateRegistration->close();

                $message = "Payment rejected. Registration cancelled.";
            }

            $conn->commit();

        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// Fetch pending demo payments
$sql = "SELECT
            p.payment_id,
            p.registration_id,
            p.amount,
            p.payment_reference,
            p.payment_method,
            p.payment_status,
            p.created_at,
            s.full_name,
            s.email,
            s.college_name,
            e.event_name
        FROM payments p
        INNER JOIN event_registrations er
            ON p.registration_id = er.registration_id
        INNER JOIN students s
            ON er.student_id = s.student_id
        INNER JOIN events e
            ON er.event_id = e.event_id
        WHERE p.payment_status = 'Pending'
          AND p.payment_method = 'DEMO'
          AND p.payment_reference IS NOT NULL
          AND p.payment_reference <> ''
          AND er.status = 'PendingPayment'
        ORDER BY p.created_at DESC";

$result = $conn->query($sql);

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>DEMS | Payment Verification</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            background: #f5f3ff;
            font-family: Arial, sans-serif;
            margin: 0;
        }

        .container {
            max-width: 1100px;
            margin: 45px auto;
            padding: 25px;
        }

        h2 {
            color: #43318c;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #777;
            margin-bottom: 25px;
        }

        .message {
            background: #dcfce7;
            color: #166534;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .payment-card {
            background: white;
            padding: 22px;
            border-radius: 14px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(50, 35, 100, 0.08);
        }

        .payment-card h3 {
            color: #43318c;
            margin-top: 0;
        }

        .details {
            line-height: 2;
            color: #444;
        }

        .details strong {
            color: #30265f;
        }

        .reference {
            background: #f3f0ff;
            padding: 10px;
            border-radius: 8px;
            font-weight: bold;
            color: #593bc4;
            margin: 12px 0;
            overflow-wrap: anywhere;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 18px;
        }

        .actions button {
            border: none;
            padding: 11px 22px;
            border-radius: 8px;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .approve {
            background: #16a34a;
        }

        .reject {
            background: #dc2626;
        }

        .approve:hover {
            background: #15803d;
        }

        .reject:hover {
            background: #b91c1c;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            color: #593bc4;
            text-decoration: none;
        }

        .empty {
            background: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            color: #666;
        }

        @media(max-width: 600px) {
            .container {
                padding: 15px;
            }

            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Payment Verification</h2>

    <p class="subtitle">
        Review and verify student demo payments.
    </p>

    <?php if ($message): ?>
        <div class="message"><?= clean($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= clean($error) ?></div>
    <?php endif; ?>

    <?php if ($result && $result->num_rows > 0): ?>

        <?php while ($row = $result->fetch_assoc()): ?>

            <div class="payment-card">

                <h3><?= clean($row["event_name"]) ?></h3>

                <div class="details">

                    <div>
                        <strong>Student:</strong>
                        <?= clean($row["full_name"]) ?>
                    </div>

                    <div>
                        <strong>Email:</strong>
                        <?= clean($row["email"]) ?>
                    </div>

                    <div>
                        <strong>College:</strong>
                        <?= clean($row["college_name"]) ?>
                    </div>

                    <div>
                        <strong>Registration ID:</strong>
                        <?= (int)$row["registration_id"] ?>
                    </div>

                    <div>
                        <strong>Amount:</strong>
                        ₹<?= number_format((float)$row["amount"], 2) ?>
                    </div>

                    <div>
                        <strong>Payment Method:</strong>
                        <?= clean($row["payment_method"]) ?>
                    </div>

                    <div>
                        <strong>Payment Status:</strong>
                        <?= clean($row["payment_status"]) ?>
                    </div>

                </div>

                <div class="reference">
                    Demo Reference:
                    <?= clean($row["payment_reference"]) ?>
                </div>

                <div class="actions">

                    <form method="POST"
                          onsubmit="return confirm('Approve this demo payment?');">

                        <input type="hidden" name="csrf_token"
                               value="<?= clean($_SESSION["payment_verify_csrf"]) ?>">

                        <input type="hidden" name="payment_id"
                               value="<?= (int)$row["payment_id"] ?>">

                        <input type="hidden" name="action" value="approve">

                        <button type="submit" class="approve">
                            Approve Payment
                        </button>

                    </form>

                    <form method="POST"
                          onsubmit="return confirm('Reject this payment and cancel registration?');">

                        <input type="hidden" name="csrf_token"
                               value="<?= clean($_SESSION["payment_verify_csrf"]) ?>">

                        <input type="hidden" name="payment_id"
                               value="<?= (int)$row["payment_id"] ?>">

                        <input type="hidden" name="action" value="reject">

                        <button type="submit" class="reject">
                            Reject Payment
                        </button>

                    </form>

                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            No pending demo payments available for verification.
        </div>

    <?php endif; ?>

    <a href="dashboard.php" class="back">
        ← Back to Admin Dashboard
    </a>

</div>

</body>
</html>
