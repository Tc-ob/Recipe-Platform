<?php
// includes/upgrade_db.php
require_once __DIR__ . '/db.php';

$result = mysqli_query($conn, "SHOW COLUMNS FROM recipes LIKE 'category'");
if ($result && mysqli_num_rows($result) == 0) {
    mysqli_query($conn, "ALTER TABLE recipes ADD COLUMN category VARCHAR(100) DEFAULT 'Main Course'");
}

$commentsQuery = "CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    recipe_id INT NOT NULL,
    rating INT NOT NULL,
    comment TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
)";
mysqli_query($conn, $commentsQuery);

// V2.0 Database Expanse Check/Execution
$uCheck1 = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'is_admin'");
if (mysqli_num_rows($uCheck1) == 0) mysqli_query($conn, "ALTER TABLE users ADD COLUMN is_admin BOOLEAN DEFAULT FALSE");

$uCheck2 = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'reset_token'");
if (mysqli_num_rows($uCheck2) == 0) mysqli_query($conn, "ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) DEFAULT NULL");

$uCheck3 = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'reset_expires'");
if (mysqli_num_rows($uCheck3) == 0) mysqli_query($conn, "ALTER TABLE users ADD COLUMN reset_expires DATETIME DEFAULT NULL");

$schemaQueries = [
    "CREATE TABLE IF NOT EXISTS collections (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    "CREATE TABLE IF NOT EXISTS collection_recipes (
        collection_id INT NOT NULL,
        recipe_id INT NOT NULL,
        PRIMARY KEY (collection_id, recipe_id),
        FOREIGN KEY (collection_id) REFERENCES collections(id) ON DELETE CASCADE,
        FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
    )",
    "CREATE TABLE IF NOT EXISTS followers (
        follower_id INT NOT NULL,
        following_id INT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (follower_id, following_id),
        FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    "CREATE TABLE IF NOT EXISTS tags (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL UNIQUE
    )",
    "CREATE TABLE IF NOT EXISTS recipe_tags (
        recipe_id INT NOT NULL,
        tag_id INT NOT NULL,
        PRIMARY KEY (recipe_id, tag_id),
        FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
        FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
    )"
];

foreach ($schemaQueries as $sq) {
    mysqli_query($conn, $sq);
}

// Grant system owner role to first account (usually test/admin)
mysqli_query($conn, "UPDATE users SET is_admin = TRUE WHERE id = 1");

?>
