
<?php
session_start();
require_once "../config/database.php";

// Admin Login Check
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

// Fetch Students
$sql = "SELECT
            student_id,
            full_name,
            email,
            phone,
            college_name,
            department,
            study_year,
            student_type
        FROM students
        ORDER BY student_id DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Query Error: " . $conn->error);
}

$total_students = $result->num_rows;

$name = htmlspecialchars($_SESSION["admin_name"]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Students | DEMS Admin</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f8f6ff;
            color: #312e81;
        }

        .page-header {
            background: white;
            padding: 22px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eeeaf7;
        }

        .page-header h2 {
            margin: 0;
            color: #312e81;
        }

        .back-btn {
            background: #7653ed;
            color: white;
            padding: 11px 20px;
            text-decoration: none;
            border-radius: 8px;
            font-size: 13px;
            transition: 0.3s;
        }

        .back-btn:hover {
            background: #5235c4;
            transform: translateY(-2px);
        }

        .page-content {
            padding: 40px 6%;
        }

        .page-content h1 {
            color: #292542;
            margin-bottom: 8px;
            animation: fadeDown 0.7s ease;
        }

        .description {
            color: #858197;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            border: 1px solid #eeeaf7;
            box-shadow: 0 5px 18px rgba(49,46,129,0.04);
            margin-bottom: 25px;
            transition: 0.3s;
            animation: fadeUp 0.7s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(91,65,190,0.13);
        }

        .stat-card h3 {
            margin: 0;
            color: #312e81;
        }

        .stat-number {
            display: block;
            font-size: 32px;
            font-weight: bold;
            color: #7653ed;
            margin-top: 10px;
        }

        .table-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            border: 1px solid #eeeaf7;
            box-shadow: 0 5px 18px rgba(49,46,129,0.04);
            animation: fadeUp 0.9s ease;
        }

        .table-card h2 {
            color: #312e81;
            margin-top: 0;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #eeeaf7;
            font-size: 13px;
        }

        th {
            background: #f5f1ff;
            color: #312e81;
            white-space: nowrap;
        }

        td {
            color: #514d61;
        }

        tbody tr {
            transition: background 0.25s;
        }

        tbody tr:hover {
            background: #f8f5ff;
        }

        .student-type {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            background: #eee9ff;
            color: #6542c7;
            font-size: 12px;
            font-weight: bold;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #858197;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeDown {
            from {
                opacity: 0;
                transform: translateY(-15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .page-header {
                padding: 18px 5%;
            }

            .page-content {
                padding: 30px 5%;
            }

            .table-card,
            .stat-card {
                padding: 18px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>

<body>

<header class="page-header">
    <h2>DEMS Admin</h2>

    <a href="dashboard.php" class="back-btn">
        ← Dashboard
    </a>
</header>

<main class="page-content">

    <h1>Manage Students</h1>

    <p class="description">
        View and monitor all registered students in DEMS.
    </p>

    <div class="stat-card">
        <h3>Total Registered Students</h3>

        <span class="stat-number">
            <?php echo $total_students; ?>
        </span>
    </div>

    <div class="table-card">

        <h2>Student Details</h2>

        <p class="description">
            Complete details of students registered in the system.
        </p>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>College</th>
                        <th>Department</th>
                        <th>Study Year</th>
                        <th>Student Type</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($total_students > 0): ?>

                    <?php $i = 1; ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <tr>
                            <td><?php echo $i++; ?></td>

                            <td>
                                <?php echo htmlspecialchars($row["student_id"]); ?>
                            </td>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars($row["full_name"]); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["email"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["phone"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["college_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["department"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["study_year"]); ?>
                            </td>

                            <td>
                                <span class="student-type">
                                    <?php echo htmlspecialchars($row["student_type"]); ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty-message">
                            No students found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</main>

</body>
</html>
