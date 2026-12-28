
<?php
include("../config/database.php");

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $college_name = trim($_POST["college_name"]);
    $department = trim($_POST["department"]);
    $study_year = $_POST["study_year"];
    $student_type = $_POST["student_type"];
    $password = $_POST["password"];

    if (
        empty($full_name) || empty($email) ||
        empty($phone) || empty($college_name) ||
        empty($department) || empty($password)
    ) {
        $message = "Please fill all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
    } else {

        $check = $conn->prepare(
            "SELECT student_id FROM students WHERE email = ?"
        );
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "Email already registered.";
        } else {

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO students
                (full_name, email, phone, college_name,
                department, study_year, student_type, password_hash)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssssssss",
                $full_name,
                $email,
                $phone,
                $college_name,
                $department,
                $study_year,
                $student_type,
                $password_hash
            );

            if ($stmt->execute()) {
                $message = "Registration Successful!";
            } else {
                $message = "Registration failed. Please try again.";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Registration - DEMS</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f2ff;
    padding: 30px 15px;
}

.container {
    max-width: 650px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 8px 30px rgba(50, 30, 100, 0.10);
}

h2 {
    text-align: center;
    color: #5738ca;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #777;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 16px;
}

label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
    color: #292542;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
    font-size: 15px;
}

input:focus, select:focus {
    outline: none;
    border-color: #7653ed;
}

button {
    width: 100%;
    padding: 13px;
    border: none;
    border-radius: 7px;
    background: #7653ed;
    color: white;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #5738ca;
}

.message {
    text-align: center;
    margin-bottom: 18px;
    color: #5738ca;
    font-weight: bold;
}

.login-link {
    text-align: center;
    margin-top: 18px;
}
</style>
</head>

<body>

<div class="container">

    <h2>Student Registration</h2>
    <p class="subtitle">Create your DEMS student account</p>

    <?php if ($message != "") { ?>
        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php } ?>

    <form method="POST">

        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" required>
        </div>

        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" required>
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input type="tel" name="phone" required>
        </div>

        <div class="form-group">
            <label>College Name</label>
            <input type="text" name="college_name" required>
        </div>

        <div class="form-group">
            <label>Department</label>
            <input type="text" name="department" required>
        </div>

        <div class="form-group">
            <label>Study Year</label>
            <select name="study_year" required>
                <option value="">Select Year</option>
                <option value="I Year">I Year</option>
                <option value="II Year">II Year</option>
                <option value="III Year">III Year</option>
                <option value="IV Year">IV Year</option>
                <option value="PG I Year">PG I Year</option>
                <option value="PG II Year">PG II Year</option>
            </select>
        </div>

        <div class="form-group">
            <label>Student Type</label>
            <select name="student_type" required>
                <option value="">Select Type</option>
                <option value="Internal">Internal Student</option>
                <option value="External">External Student</option>
            </select>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" minlength="8" required>
        </div>

        <button type="submit">Create Account</button>

    </form>

    
<p class="login-link">
    Already have an account?
    <a href="login.php">Login</a>
</p>


</div>

</body>
</html>
