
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

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($full_name === "" || $email === "" || $password === "") {
        $message = "Please fill all required fields.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
        $message_type = "error";
    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $message_type = "error";
    } else {

        // Check duplicate email
        $check = $conn->prepare(
            "SELECT coordinator_id FROM coordinators WHERE email = ?"
        );
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $message = "This email is already registered.";
            $message_type = "error";
        } else {

            // Secure password hashing
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO coordinators
                (full_name, email, phone, password_hash)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $full_name,
                $email,
                $phone,
                $password_hash
            );

            if ($stmt->execute()) {
                $message = "Coordinator account created successfully!";
                $message_type = "success";
            } else {
                $message = "Unable to create coordinator account.";
                $message_type = "error";
            }

            $stmt->close();
        }

        $check->close();
    }
}

function clean($value) {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Coordinator | DEMS</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #eef2ff, #f5f3ff);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
        }

        .container {
            width: 100%;
            max-width: 480px;
            background: white;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 10px 35px rgba(49, 46, 129, 0.12);
        }

        h2 {
            color: #312e81;
            text-align: center;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
            font-size: 14px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            color: #333;
            font-weight: bold;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 13px;
            margin-bottom: 18px;
            border: 1px solid #ddd;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
        }

        input:focus {
            border-color: #7653ed;
            box-shadow: 0 0 0 3px rgba(118, 83, 237, 0.12);
        }

        button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 9px;
            background: linear-gradient(135deg, #4f46e5, #8b5cf6);
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            opacity: 0.9;
        }

        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
            text-align: center;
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
            display: block;
            text-align: center;
            margin-top: 22px;
            color: #6250c8;
            text-decoration: none;
            font-size: 14px;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>👤 Add Coordinator</h2>

    <p class="subtitle">
        Create a new coordinator account for DEMS
    </p>

    <?php if ($message !== ""): ?>
        <div class="message <?= clean($message_type) ?>">
            <?= clean($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Full Name *</label>
        <input
            type="text"
            name="full_name"
            placeholder="Enter coordinator name"
            value="<?= clean($_POST["full_name"] ?? "") ?>"
            required
        >

        <label>Email Address *</label>
        <input
            type="email"
            name="email"
            placeholder="Enter email address"
            value="<?= clean($_POST["email"] ?? "") ?>"
            required
        >

        <label>Phone Number</label>
        <input
            type="tel"
            name="phone"
            placeholder="Enter phone number"
            value="<?= clean($_POST["phone"] ?? "") ?>"
        >

        <label>Password *</label>
        <input
            type="password"
            name="password"
            placeholder="Minimum 8 characters"
            minlength="8"
            required
        >

        <button type="submit">
            Create Coordinator Account
        </button>

    </form>

    <a href="dashboard.php" class="back">
        ← Back to Admin Dashboard
    </a>

</div>

</body>
</html>
