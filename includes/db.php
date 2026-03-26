<?php
// includes/db.php
// includes/db.php
$host = getenv('DB_HOST') ?: "localhost";
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS') ?: "";
$dbname = getenv('DB_NAME') ?: "recipe";

// Cloud PaaS compatibility (Render, Heroku, Railway, JawsDB)
$dbUrl = getenv('DATABASE_URL') ?: getenv('JAWSDB_URL');
if ($dbUrl) {
    $dbparts = parse_url($dbUrl);
    $host = $dbparts['host'];
    $user = $dbparts['user'];
    $pass = $dbparts['pass'];
    $dbname = ltrim($dbparts['path'], '/');
}

$conn = mysqli_connect($host, $user, $pass);
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `$dbname`");
mysqli_select_db($conn, $dbname);
?>
