<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipe_id = $_POST['recipe_id'] ?? null;
    $return_to = $_POST['return_to'] ?? 'index.php';
    
    if ($recipe_id) {
        $user_id = $currentUser['id'];
        
        if (isFavorite($user_id, $recipe_id)) {
            // Remove from favorites
            $stmt = mysqli_prepare($conn, "DELETE FROM favorites WHERE user_id = ? AND recipe_id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $user_id, $recipe_id);
            mysqli_stmt_execute($stmt);
        } else {
            // Add to favorites
            $stmt = mysqli_prepare($conn, "INSERT INTO favorites (user_id, recipe_id) VALUES (?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ii", $user_id, $recipe_id);
                mysqli_stmt_execute($stmt);
            }
        }
    }
    
    header("Location: " . $return_to);
    exit;
}

header("Location: index.php");
exit;
