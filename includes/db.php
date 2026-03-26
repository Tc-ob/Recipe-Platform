<?php
// includes/db.php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "recipe";

$conn = mysqli_connect($host, $user, $pass);
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `$dbname`");
mysqli_select_db($conn, $dbname);
?>
