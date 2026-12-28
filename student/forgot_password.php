<?php
session_start();
require_once "../config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $new_password = $_POST["new_password"];

    $stmt = $conn->prepare(
        "SELECT student_id FROM students WHERE email = ?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        if (strlen($new_password) < 6) {
            $message = "Password must contain at least 6 characters.";
        } else {
            $student = $result->fetch_assoc();
            $hash = password_hash($new_password, PASSWORD_DEFAULT);

            $update = $conn->prepare(
                "UPDATE students SET password_hash = ? WHERE student_id = ?"
            );
            $update->bind_param("si", $hash, $student["student_id"]);

            if ($update->execute()) {
                $message = "Password reset successful! Please login.";
            } else {
                $message = "Unable to reset password. Try again.";
            }
            $update->close();
        }
    } else {
        $message = "Email address not found.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password - DEMS</title>
</head>
<body>
    <h2>Reset Student Password</h2>

    <form method="POST">
        <label>Email Address</label><br>
        <input type="email" name="email" required><br><br>

        <label>New Password</label><br>
        <input type="password" name="new_password" minlength="6" required><br><br>

        <button type="submit">Reset Password</button>
    </form>

    <p><?php echo htmlspecialchars($message); ?></p>
    <a href="login.php">Back to Login</a>
</body>
</html>