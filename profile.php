<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (!$isLoggedIn && empty($_GET['user'])) {
    header("Location: login.php");
    exit;
}

$viewUserId = isset($_GET['user']) ? (int)$_GET['user'] : $currentUser['id'];
$isOwnProfile = ($isLoggedIn && $currentUser['id'] == $viewUserId);

if ($isOwnProfile) {
    $profileUser = $currentUser;
} else {
    $stmt = mysqli_prepare($conn, "SELECT id, username, email, profile_image, created_at FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $viewUserId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $profileUser = mysqli_fetch_assoc($res);
    if (!$profileUser) {
        header("Location: index.php");
        exit;
    }
}

$error = '';
$success = '';

// Handle Image Upload
if ($isOwnProfile && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_image'])) {
    if ($_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['profile_image']['tmp_name'];
        $name = basename($_FILES['profile_image']['name']);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed)) {
            $newName = 'avatar_' . $currentUser['id'] . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            if (move_uploaded_file($tmp, $uploadDir . $newName)) {
                $stmt = mysqli_prepare($conn, "UPDATE users SET profile_image = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $newName, $currentUser['id']);
                mysqli_stmt_execute($stmt);
                
                $success = "Profile picture updated successfully!";
                $currentUser['profile_image'] = $newName; 
                $profileUser['profile_image'] = $newName;
            }
        } else {
            $error = "Invalid format. Supported: JPG, PNG, WEBP.";
        }
    } else {
        $error = "Error uploading file.";
    }
}

// Handle Create Collection
if ($isOwnProfile && $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['create_collection'])) {
    $c_name = trim($_POST['collection_name']);
    if (!empty($c_name)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO collections (user_id, name) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "is", $currentUser['id'], $c_name);
        mysqli_stmt_execute($stmt);
        $success = "Cookbook '$c_name' successfully created!";
        header("Location: profile.php");
        exit;
    }
}

// Handle Follow toggle
if (!$isOwnProfile && $isLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_follow'])) {
    if (isFollowing($currentUser['id'], $viewUserId)) {
        $stmt = mysqli_prepare($conn, "DELETE FROM followers WHERE follower_id = ? AND following_id = ?");
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO followers (follower_id, following_id) VALUES (?, ?)");
    }
    mysqli_stmt_bind_param($stmt, "ii", $currentUser['id'], $viewUserId);
    mysqli_stmt_execute($stmt);
    header("Location: profile.php?user=" . $viewUserId);
    exit;
}

$userRecipes = getRecipesByUser($profileUser['id']);
$followStats = getFollowStats($profileUser['id']);
$isFollowedByMe = (!$isOwnProfile && $isLoggedIn) ? isFollowing($currentUser['id'], $viewUserId) : false;

// Fetch user's collections
$collections = [];
$stmt = mysqli_prepare($conn, "SELECT c.*, (SELECT COUNT(*) FROM collection_recipes cr WHERE cr.collection_id = c.id) as count FROM collections c WHERE c.user_id = ? ORDER BY c.created_at DESC");
mysqli_stmt_bind_param($stmt, "i", $profileUser['id']);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while($row = mysqli_fetch_assoc($res)) $collections[] = $row;

require_once 'includes/header.php';
?>

<div class="animated delay-1" style="max-width: 1000px; margin: 0 auto;">
    <div class="profile-header" style="text-align: center; padding: 4rem; background: var(--surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-md); margin-bottom: 3rem; border: 1px solid var(--border);">
        <div style="position: relative; display: inline-block;">
            <img src="uploads/<?php echo htmlspecialchars($profileUser['profile_image'] ?? 'default.png'); ?>" alt="Profile Picture" style="width: 140px; height: 140px; border-radius: 50%; object-fit: cover; border: 4px solid var(--primary-light); margin-bottom: 1rem; box-shadow: var(--shadow-sm);" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($profileUser['username']); ?>&background=ffe4e6&color=e11d48';">
            
            <?php if ($isOwnProfile): ?>
            <button onclick="document.getElementById('upload-modal').style.display='flex'" style="position: absolute; bottom: 20px; right: 0; background: var(--primary); color: white; border: none; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; box-shadow: var(--shadow-md); font-size: 1.1rem; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
                <i class="fa-solid fa-camera"></i>
            </button>
            <?php endif; ?>
        </div>
        
        <h1 style="font-size: 2.5rem; margin-bottom: 0.5rem; font-family: var(--font-serif);"><i class="fa-solid fa-user-circle" style="color: var(--border);"></i> <?php echo htmlspecialchars($profileUser['username']); ?></h1>
        <p style="color: var(--text-muted); font-size: 1.1rem; margin-bottom: 1.5rem;"><i class="fa-solid fa-envelope" style="color: var(--primary);"></i> <?php echo htmlspecialchars($profileUser['email']); ?> &nbsp;&nbsp;|&nbsp;&nbsp; Joined <?php echo date('F Y', strtotime($profileUser['created_at'] ?? 'now')); ?></p>
        
        <div style="display: flex; justify-content: center; gap: 4rem; margin-bottom: 2rem; border-top: 1px dashed var(--border); border-bottom: 1px dashed var(--border); padding: 1.5rem 0; width: 100%; max-width: 500px; margin-left: auto; margin-right: auto; background: var(--bg-color);">
            <div>
                <strong style="display: block; font-size: 1.8rem; color: var(--secondary);"><?php echo count($userRecipes); ?></strong>
                <span style="color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;">Recipes</span>
            </div>
            <div>
                <strong style="display: block; font-size: 1.8rem; color: var(--secondary);"><?php echo $followStats['followers']; ?></strong>
                <span style="color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;">Followers</span>
            </div>
            <div>
                <strong style="display: block; font-size: 1.8rem; color: var(--secondary);"><?php echo $followStats['following']; ?></strong>
                <span style="color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;">Following</span>
            </div>
        </div>
        
        <?php if ($error): ?>
            <div class="error-msg"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success-msg"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div style="margin-top: 1rem;">
            <?php if ($isOwnProfile): ?>
                <a href="favorites.php" class="btn btn-secondary"><i class="fa-solid fa-heart fa-beat" style="color: var(--primary);"></i> My Favorites</a>
                <a href="add_recipe.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> New Recipe</a>
            <?php elseif ($isLoggedIn): ?>
                <form method="POST" style="margin:0;">
                    <button type="submit" name="toggle_follow" class="btn <?php echo $isFollowedByMe ? 'btn-secondary' : 'btn-primary'; ?>" style="font-size: 1.1rem; padding: 0.6rem 2rem;">
                        <i class="fa-solid <?php echo $isFollowedByMe ? 'fa-user-check' : 'fa-user-plus'; ?>"></i> 
                        <?php echo $isFollowedByMe ? 'Unfollow' : 'Follow'; ?>
                    </button>
                </form>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary"><i class="fa-solid fa-lock"></i> Log in to Follow</a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Collections Block -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; margin-top: 4rem; border-bottom: 2px solid var(--border); padding-bottom: 0.5rem;" class="animated delay-2">
        <h2 style="font-size: 2rem; margin: 0;">
            <i class="fa-solid fa-layer-group" style="color: var(--primary);"></i> <?php echo $isOwnProfile ? 'My' : htmlspecialchars($profileUser['username']) . "'s"; ?> Cookbooks
        </h2>
        <?php if ($isOwnProfile): ?>
        <button onclick="document.getElementById('create-collection-modal').style.display='flex'" class="btn btn-secondary no-print" style="border-radius: 99px; padding: 0.5rem 1rem;"><i class="fa-solid fa-plus"></i> New Cookbook</button>
        <?php endif; ?>
    </div>
    
    <?php if (empty($collections)): ?>
        <div class="animated delay-2" style="text-align: center; padding: 3rem; background: var(--surface); border-radius: var(--radius-lg); border: 1px dashed var(--border); margin-bottom: 4rem;">
            <p class="text-muted" style="margin-bottom: 0;">No custom cookbooks created yet.</p>
        </div>
    <?php else: ?>
        <div class="animated delay-2" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 2rem; margin-bottom: 4rem;">
            <?php foreach($collections as $c): ?>
                <a href="collection.php?id=<?php echo $c['id']; ?>" style="text-decoration: none; color: inherit; display: block; background: var(--surface); padding: 2rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow-sm); transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='var(--shadow-md)';" onmouseout="this.style.transform='none'; this.style.boxShadow='var(--shadow-sm)';">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <i class="fa-solid fa-book-bookmark" style="font-size: 2.5rem; color: var(--primary);"></i>
                        <span style="background: var(--bg-color); color: var(--text-muted); font-size: 0.8rem; font-weight: bold; padding: 0.3rem 0.8rem; border-radius: 99px; border: 1px solid var(--border);"><?php echo $c['count']; ?> ITEMS</span>
                    </div>
                    <h3 style="font-size: 1.4rem; margin-bottom: 0.5rem; font-family: var(--font-serif);"><?php echo htmlspecialchars($c['name']); ?></h3>
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0;">Created <?php echo date('M Y', strtotime($c['created_at'])); ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- User Recipes Block -->
    <h2 class="mb-1 animated delay-2" style="font-size: 2rem; border-bottom: 2px solid var(--border); padding-bottom: 0.5rem; display: inline-block;">
        <i class="fa-solid fa-utensils"></i> <?php echo $isOwnProfile ? 'My' : htmlspecialchars($profileUser['username']) . "'s"; ?> Shared Recipes
    </h2>
    
    <?php if (empty($userRecipes)): ?>
        <div class="animated delay-3" style="text-align: center; padding: 4rem; background: var(--surface); border-radius: var(--radius-lg); margin-top: 2rem; border: 1px dashed var(--border);">
            <i class="fa-solid fa-book-open" style="font-size: 4rem; color: var(--border); margin-bottom: 1.5rem;"></i>
            <p class="text-muted" style="font-size: 1.2rem; margin-bottom: 1.5rem;"><?php echo $isOwnProfile ? "You haven't shared any magic yet." : "This user hasn't posted any recipes yet."; ?></p>
            <?php if ($isOwnProfile): ?>
            <a href="add_recipe.php" class="btn btn-primary" style="animation: pulseGlow 2s infinite;"><i class="fa-solid fa-wand-magic-sparkles"></i> Share Your First Recipe</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="recipes-grid animated delay-3">
            <?php foreach ($userRecipes as $r): ?>
                <div class="recipe-card">
                    <a href="recipe.php?id=<?php echo $r['id']; ?>">
                        <img src="<?php echo htmlspecialchars((strpos($r['image_url'], 'http') === 0) ? $r['image_url'] : 'uploads/' . $r['image_url']); ?>" alt="<?php echo htmlspecialchars($r['title']); ?>" class="recipe-img" onerror="this.src='https://via.placeholder.com/400x300?text=No+Image';">
                    </a>
                    <div class="recipe-content">
                        <h3 class="recipe-title">
                            <a href="recipe.php?id=<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['title']); ?></a>
                        </h3>
                        <div class="recipe-meta" style="margin-bottom: 0;">
                            <span><i class="fa-regular fa-calendar"></i> <?php echo date('M d, Y', strtotime($r['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($isOwnProfile): ?>
<!-- Upload Modal -->
<div id="upload-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.8); z-index: 1000; justify-content: center; align-items: center; backdrop-filter: blur(5px);">
    <div class="form-card animated" style="background: var(--surface); margin: 0; width: 90%; max-width: 400px; padding: 3rem 2rem; position: relative;">
        <button onclick="document.getElementById('upload-modal').style.display='none'" style="position: absolute; top: 1rem; right: 1.5rem; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);"><i class="fa-solid fa-times"></i></button>
        <h2 style="text-align: center; margin-bottom: 1.5rem;"><i class="fa-regular fa-image" style="color: var(--primary);"></i> Update Profile Picture</h2>
        <form method="POST" action="profile.php" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 1.5rem;">
            <input type="file" name="profile_image" accept="image/*" required style="padding: 1rem; border: 2px dashed var(--primary-light); border-radius: var(--radius-md); background: var(--bg-color);">
            <button type="submit" class="btn btn-primary" style="justify-content: center;"><i class="fa-solid fa-cloud-arrow-up"></i> Upload</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($isOwnProfile): ?>
<!-- Create Collection Modal -->
<div id="create-collection-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.8); z-index: 1000; justify-content: center; align-items: center; backdrop-filter: blur(5px);">
    <div class="form-card animated" style="background: var(--surface); margin: 0; width: 90%; max-width: 450px; padding: 3.5rem 2rem 2.5rem; position: relative;">
        <button onclick="document.getElementById('create-collection-modal').style.display='none'" style="position: absolute; top: 1rem; right: 1.5rem; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);"><i class="fa-solid fa-times"></i></button>
        <h2 style="text-align: center; margin-bottom: 1.5rem; font-family: var(--font-serif);"><i class="fa-solid fa-folder-plus" style="color: var(--primary);"></i> Design New Cookbook</h2>
        <form method="POST" action="profile.php" style="display: flex; flex-direction: column; gap: 1.5rem;">
            <div>
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-main);">Cookbook Name</label>
                <input type="text" name="collection_name" placeholder="e.g. Thanksgiving Dinner" required style="width: 100%; padding: 1rem; border: 1px solid var(--border); border-radius: var(--radius-md); font-family: inherit; font-size: 1rem; outline: none; background: var(--bg-color);">
            </div>
            <button type="submit" name="create_collection" value="1" class="btn btn-primary" style="justify-content: center; padding: 1rem; font-size: 1.1rem;"><i class="fa-solid fa-check"></i> Create Cookbook</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
