
<?php
require_once "config/database.php";

if ($conn->connect_error) {
    die("Database Connection Failed!");
}

echo "Database Connected Successfully!";
?>
