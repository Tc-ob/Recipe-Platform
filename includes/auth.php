<?php
// includes/auth.php
require_once __DIR__ . '/db.php';
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    global $currentUser;
    return isLoggedIn() && !empty($currentUser['is_admin']);
}

function getLoggedInUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getLoggedInUser() {
    global $conn;
    $id = getLoggedInUserId();
    if (!$id) return null;

    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

function loginUser($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
}

function logoutUser() {
    session_destroy();
}

$isLoggedIn = isLoggedIn();
$currentUser = null;
if ($isLoggedIn) {
    $currentUser = getLoggedInUser();
}
?>
