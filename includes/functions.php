<?php
// includes/functions.php

function getAllRecipes($search = '', $category = '', $tag = '') {
    global $conn;
    $query = "SELECT r.*, u.username FROM recipes r JOIN users u ON r.user_id = u.id ";
    
    if ($tag) {
        $query .= " JOIN recipe_tags rt ON r.id = rt.recipe_id JOIN tags t ON rt.tag_id = t.id ";
    }
    
    $query .= " WHERE 1=1";
    
    $types = "";
    $params = [];
    
    if ($search) {
        $query .= " AND (r.title LIKE ? OR r.ingredients LIKE ?)";
        $types .= "ss";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if ($category) {
        $query .= " AND r.category = ?";
        $types .= "s";
        $params[] = $category;
    }
    
    if ($tag) {
        $query .= " AND t.name = ?";
        $types .= "s";
        $params[] = strtolower($tag);
    }
    
    if (empty($search) && empty($tag)) {
        $query .= " AND u.username != 'TheMealDB'";
    }
    
    $query .= " ORDER BY r.created_at DESC";
    $stmt = mysqli_prepare($conn, $query);
    
    if ($types) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $recipes = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $recipes[] = $row;
        }
    }
    return $recipes;
}

function getTrendingRecipes($limit = 3) {
    global $conn;
    $query = "
        SELECT r.*, u.username, COUNT(f.id) as fav_count 
        FROM recipes r 
        JOIN users u ON r.user_id = u.id 
        LEFT JOIN favorites f ON r.id = f.recipe_id 
        WHERE u.username != 'TheMealDB' OR f.id IS NOT NULL
        GROUP BY r.id 
        ORDER BY fav_count DESC, r.created_at DESC 
        LIMIT ?
    ";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $recipes = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $recipes[] = $row;
        }
    }
    return $recipes;
}

function getRecipeById($id) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT r.*, u.username FROM recipes r JOIN users u ON r.user_id = u.id WHERE r.id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

function getRecipesByUser($user_id) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT * FROM recipes WHERE user_id = ? ORDER BY created_at DESC");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $recipes = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $recipes[] = $row;
        }
    }
    return $recipes;
}

function isFavorite($user_id, $recipe_id) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT 1 FROM favorites WHERE user_id = ? AND recipe_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $recipe_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return (bool) mysqli_fetch_assoc($result);
}

function getFavoriteRecipesByUser($user_id) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT r.*, u.username FROM recipes r 
                           JOIN favorites f ON r.id = f.recipe_id 
                           JOIN users u ON r.user_id = u.id 
                           WHERE f.user_id = ? ORDER BY f.created_at DESC");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $recipes = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $recipes[] = $row;
        }
    }
    return $recipes;
}

function getFollowingFeedRecipes($user_id) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT r.*, u.username, 
        (SELECT COUNT(*) FROM favorites f WHERE f.recipe_id = r.id) as fav_count 
        FROM recipes r 
        JOIN users u ON r.user_id = u.id 
        JOIN followers fol ON fol.following_id = r.user_id 
        WHERE fol.follower_id = ? 
        ORDER BY r.created_at DESC");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $recipes = [];
    if ($res) {
        while($row = mysqli_fetch_assoc($res)) {
            $recipes[] = $row;
        }
    }
    return $recipes;
}

function isFollowing($follower_id, $following_id) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT 1 FROM followers WHERE follower_id = ? AND following_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $follower_id, $following_id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ? true : false;
}

function getFollowStats($user_id) {
    global $conn;
    $stats = ['followers' => 0, 'following' => 0];
    
    $stmt1 = mysqli_prepare($conn, "SELECT COUNT(*) as c FROM followers WHERE following_id = ?");
    mysqli_stmt_bind_param($stmt1, "i", $user_id);
    mysqli_stmt_execute($stmt1);
    $stats['followers'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt1))['c'];
    
    $stmt2 = mysqli_prepare($conn, "SELECT COUNT(*) as c FROM followers WHERE follower_id = ?");
    mysqli_stmt_bind_param($stmt2, "i", $user_id);
    mysqli_stmt_execute($stmt2);
    $stats['following'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2))['c'];
    
    return $stats;
}

function setupDatabaseBaseTables() {
    global $conn;
    $sql = file_get_contents(__DIR__ . '/../database.sql');
    if ($sql) {
        mysqli_multi_query($conn, $sql);
        while (mysqli_more_results($conn) && mysqli_next_result($conn)) {;}
    }
}

function fetchUrl($url) {
    if (!function_exists('curl_init')) return @file_get_contents($url);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}

function searchOnlineRecipes($search) {
    if (empty(trim($search))) return [];
    $searchEnc = urlencode(trim($search));
    
    // Attempt name search first
    $res1 = fetchUrl("https://www.themealdb.com/api/json/v1/1/search.php?s=" . $searchEnc);
    $data1 = $res1 ? json_decode($res1, true) : null;
    $meals = !empty($data1['meals']) ? $data1['meals'] : [];
    
    // If empty or few results, append ingredient search filtering
    if (empty($meals)) {
        $res2 = fetchUrl("https://www.themealdb.com/api/json/v1/1/filter.php?i=" . str_replace(" ", "_", trim($search)));
        $data2 = $res2 ? json_decode($res2, true) : null;
        if (!empty($data2['meals'])) {
            $meals = array_merge($meals, $data2['meals']);
        }
    }
    
    $online = [];
    $seenIds = [];
    foreach ($meals as $meal) {
        if (in_array($meal['idMeal'], $seenIds)) continue;
        $seenIds[] = $meal['idMeal'];
        
        $online[] = [
            'id' => 'import_' . $meal['idMeal'],
            'title' => $meal['strMeal'],
            'category' => $meal['strCategory'] ?? 'Online',
            'username' => 'TheMealDB',
            'image_url' => $meal['strMealThumb'],
            'created_at' => date('Y-m-d H:i:s'),
            'fav_count' => 0
        ];
    }
    return $online;
}

function getCommentsByRecipeId($recipe_id) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT c.*, u.username, u.profile_image FROM comments c JOIN users u ON c.user_id = u.id WHERE c.recipe_id = ? ORDER BY c.created_at DESC");
    mysqli_stmt_bind_param($stmt, "i", $recipe_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $comments = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $comments[] = $row;
        }
    }
    return $comments;
}

function importOnlineRecipe($onlineId) {
    global $conn;
    $url = "https://www.themealdb.com/api/json/v1/1/lookup.php?i=" . urlencode($onlineId);
    $response = fetchUrl($url);
    if (!$response) return null;
    $data = json_decode($response, true);
    $meal = $data['meals'][0] ?? null;
    if (!$meal) return null;
    
    // Check if imported already
    $check = mysqli_prepare($conn, "SELECT id FROM recipes WHERE title = ? AND username = 'TheMealDB'");
    mysqli_stmt_bind_param($check, "s", $meal['strMeal']);
    // ... rest of importOnlineRecipe

    
    // Check TheMealDB system user
    $result = mysqli_query($conn, "SELECT id FROM users WHERE username = 'TheMealDB'");
    $botUser = mysqli_fetch_assoc($result);
    if (!$botUser) {
        $hash = password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT);
        mysqli_query($conn, "INSERT INTO users (username, email, password) VALUES ('TheMealDB', 'api@themealdb.com', '$hash')");
        $botUserId = mysqli_insert_id($conn);
    } else {
        $botUserId = $botUser['id'];
    }
    
    $ingredients = [];
    for ($i = 1; $i <= 20; $i++) {
        $ing = $meal["strIngredient$i"] ?? '';
        $meas = $meal["strMeasure$i"] ?? '';
        if (trim($ing)) {
            $ingredients[] = trim("$meas $ing");
        }
    }
    $ingStr = implode("\n", $ingredients);
    $desc = "A delicious recipe discovered online from TheMealDB. " . ($meal['strArea'] ?? '') . " culinary style.";
    
    $stmt = mysqli_prepare($conn, "SELECT id FROM recipes WHERE user_id = ? AND title = ?");
    mysqli_stmt_bind_param($stmt, "is", $botUserId, $meal['strMeal']);
    mysqli_stmt_execute($stmt);
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($existing) return $existing['id'];
    
    $stmt = mysqli_prepare($conn, "INSERT INTO recipes (user_id, title, category, description, ingredients, instructions, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "issssss", $botUserId, $meal['strMeal'], $meal['strCategory'], $desc, $ingStr, $meal['strInstructions'], $meal['strMealThumb']);
    mysqli_stmt_execute($stmt);
    return mysqli_insert_id($conn);
}

// Execute schema setup
setupDatabaseBaseTables();

// Upgrade DB for new fancy features
require_once __DIR__ . '/upgrade_db.php';
?>
