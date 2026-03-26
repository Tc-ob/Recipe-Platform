<?php
// includes/header.php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plateful - Professional Recipe Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <i class="fa-solid fa-utensils"></i> Plateful
            </a>
            
            <form action="index.php" method="GET" class="search-bar">
                <input type="text" name="search" placeholder="Search for recipes, ingredients..." autocomplete="off" value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                <button type="submit"><i class="fa-solid fa-search"></i></button>
            </form>

            <nav class="nav-links">
                <?php if ($isLoggedIn): ?>
                    <a href="index.php" class="nav-link"><i class="fa-solid fa-house"></i> Home</a>
                    <a href="about.php" class="nav-link">About Us</a>
                    <a href="add_recipe.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Recipe</a>
                    <div class="dropdown">
                        <button class="dropbtn">
                            <img src="uploads/<?php echo htmlspecialchars($currentUser['profile_image'] ?? 'default.png'); ?>" alt="Profile" class="avatar-small" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($currentUser['username']); ?>&background=ffe4e6&color=e11d48';">
                            <?php echo htmlspecialchars($currentUser['username']); ?>
                            <i class="fa-solid fa-caret-down"></i>
                        </button>
                        <div class="dropdown-content">
                            <?php if (!empty($currentUser['is_admin'])): ?>
                                <a href="admin.php" style="color: #ef4444; font-weight: bold;"><i class="fa-solid fa-shield-halved"></i> Superuser Admin</a>
                                <div style="height: 1px; background: var(--border); margin: 0.5rem 0;"></div>
                            <?php endif; ?>
                            <a href="profile.php"><i class="fa-regular fa-user"></i> My Profile</a>
                            <a href="favorites.php"><i class="fa-regular fa-heart"></i> Favorites</a>
                            <a href="logout.php"><i class="fa-solid fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="index.php" class="nav-link"><i class="fa-solid fa-house"></i> Home</a>
                    <a href="about.php" class="nav-link">About Us</a>
                    <a href="add_recipe.php" class="nav-link"><i class="fa-solid fa-plus"></i> Add Recipe</a>
                    <a href="login.php" class="nav-link" style="margin-left: 1rem;">Log in</a>
                    <a href="signup.php" class="btn btn-primary">Sign up</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="container main-content">
