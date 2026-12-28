
<?php
session_start();
require_once "../config/database.php";

if (isset($_SESSION["admin_id"])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "Please enter email and password.";
    } else {

        $stmt = $conn->prepare(
            "SELECT admin_id, full_name, email, password_hash
             FROM admins WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($admin = $result->fetch_assoc()) {

            if (password_verify($password, $admin["password_hash"])) {

                session_regenerate_id(true);

                $_SESSION["admin_id"] = $admin["admin_id"];
                $_SESSION["admin_name"] = $admin["full_name"];
                $_SESSION["admin_email"] = $admin["email"];

                header("Location: dashboard.php");
                exit();

            } else {
                $error = "Invalid email or password.";
            }

        } else {
            $error = "Invalid email or password.";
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

    <title>Admin Login | DEMS</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .admin-login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            background: linear-gradient(135deg, #f8f6ff, #eee9ff);
        }

        .admin-login-card {
            width: 100%;
            max-width: 420px;
            padding: 40px;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 15px 45px #30205018;
        }

        .admin-login-logo {
            width: 55px;
            height: 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 22px;
            border-radius: 15px;
            background: linear-gradient(135deg, #8b5cf6, #4f46e5);
            color: white;
            font-size: 27px;
            font-weight: bold;
        }

        .admin-login-card h1 {
            color: #30294e;
            font-size: 27px;
            margin-bottom: 7px;
        }

        .admin-login-card .subtitle {
            color: #858197;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .admin-login-card label {
            display: block;
            margin: 17px 0 7px;
            color: #393451;
            font-size: 13px;
            font-weight: bold;
        }

        .admin-login-card input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ded8f2;
            border-radius: 8px;
            outline: none;
        }

        .admin-login-card input:focus {
            border-color: #7653ed;
        }

        .admin-login-card button {
            width: 100%;
            padding: 14px;
            margin-top: 25px;
            border: none;
            border-radius: 8px;
            background: #7653ed;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .admin-login-card button:hover {
            background: #5738ca;
        }

        .login-error {
            padding: 11px;
            margin-bottom: 15px;
            border-radius: 7px;
            background: #fff0f0;
            color: #c0392b;
            font-size: 13px;
        }

        .back-home {
            display: block;
            margin-top: 22px;
            text-align: center;
            color: #7653ed;
            font-size: 13px;
        }
    </style>
</head>

<body>

<div class="admin-login-page">

    <div class="admin-login-card">

        <div class="admin-login-logo">D</div>

        <h1>Admin Login</h1>

        <p class="subtitle">
            Welcome back! Sign in to manage DEMS.
        </p>

        <?php if ($error !== ""): ?>
            <div class="login-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Email Address</label>
            <input
                type="email"
                name="email"
                placeholder="Enter your email"
                required
            >

            <label>Password</label>
            <input
                type="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit">Login to Dashboard →</button>

        </form>

        <a href="../index.php" class="back-home">
            ← Back to Home
        </a>

    </div>

</div>

</body>
</html>
