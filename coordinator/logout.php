<?php
session_start();

unset(
    $_SESSION["coordinator_id"],
    $_SESSION["coordinator_name"],
    $_SESSION["coordinator_email"]
);

session_regenerate_id(true);

header("Location: login.php");
exit();
?>