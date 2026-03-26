<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit;
}

$collection_id = $_GET['id'] ?? null;

// Ensure this collection belongs to the current user
$stmt = mysqli_prepare($conn, "SELECT name, created_at FROM collections WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $collection_id, $currentUser['id']);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$collection = mysqli_fetch_assoc($res);

if (!$collection && empty($_GET['new'])) {
    header("Location: profile.php");
    exit;
}

// Handle recipe removal from collection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_recipe'])) {
    $rid = (int)$_POST['recipe_id'];
    $stmt = mysqli_prepare($conn, "DELETE FROM collection_recipes WHERE collection_id = ? AND recipe_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $collection_id, $rid);
    mysqli_stmt_execute($stmt);
    header("Location: collection.php?id=" . $collection_id);
    exit;
}

// Get recipes in this collection
$recipes = [];
if ($collection_id) {
    $stmt = mysqli_prepare($conn, "
        SELECT r.*, u.username 
        FROM recipes r 
        JOIN collection_recipes cr ON r.id = cr.recipe_id 
        JOIN users u ON r.user_id = u.id 
        WHERE cr.collection_id = ? 
        ORDER BY cr.recipe_id DESC
    ");
    mysqli_stmt_bind_param($stmt, "i", $collection_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($res)) $recipes[] = $row;
}
require_once 'includes/header.php';
?>

<div class="animated delay-1" style="max-width: 1200px; margin: 0 auto; padding: 2rem 0;">
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 3rem; border-bottom: 2px solid var(--border); padding-bottom: 1rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 2.8rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 1rem; font-family: var(--font-serif);"><i class="fa-solid fa-book-bookmark" style="color: var(--primary);"></i> <?php echo htmlspecialchars($collection['name']); ?></h1>
            <p style="color: var(--text-muted); font-size: 1.1rem; margin: 0;">Created <?php echo date('F j, Y', strtotime($collection['created_at'])); ?> &nbsp;|&nbsp; <strong><?php echo count($recipes); ?></strong> Recipes Included</p>
        </div>
        <a href="profile.php" class="btn btn-secondary no-print" style="border-radius: 99px; padding: 0.6rem 1.5rem;"><i class="fa-solid fa-arrow-left"></i> Return to Profile</a>
    </div>

    <?php if (empty($recipes)): ?>
        <div style="text-align: center; padding: 5rem 2rem; background: var(--surface); border-radius: var(--radius-lg); border: 2px dashed var(--border); box-shadow: var(--shadow-sm);">
            <i class="fa-solid fa-folder-open" style="font-size: 4.5rem; color: var(--border); margin-bottom: 1.5rem;"></i>
            <p style="color: var(--text-muted); font-size: 1.3rem; margin-bottom: 1.5rem;">Your cookbook is beautifully empty!</p>
            <a href="index.php" class="btn btn-primary" style="padding: 0.6rem 2rem; font-size: 1.1rem;">Start Browsing Recipes</a>
        </div>
    <?php else: ?>
        <div class="recipes-grid">
            <?php foreach ($recipes as $r): ?>
                <div class="recipe-card" style="position: relative;">
                    <form method="POST" onsubmit="return confirm('Remove recipe from this cookbook?');" style="position: absolute; top: 1rem; right: 1rem; z-index: 10; margin: 0;">
                        <input type="hidden" name="recipe_id" value="<?php echo $r['id']; ?>">
                        <button type="submit" name="remove_recipe" class="btn" style="background: rgba(255,255,255,0.9); color: #ef4444; width: 35px; height: 35px; border-radius: 50%; padding: 0; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-sm); border: none; cursor: pointer;" title="Remove from Collection"><i class="fa-solid fa-times text-lg"></i></button>
                    </form>
                    <a href="recipe.php?id=<?php echo $r['id']; ?>">
                        <img src="<?php echo htmlspecialchars((strpos($r['image_url'], 'http') === 0) ? $r['image_url'] : 'uploads/' . $r['image_url']); ?>" alt="<?php echo htmlspecialchars($r['title']); ?>" class="recipe-img" onerror="this.src='https://via.placeholder.com/400x300?text=No+Image';">
                    </a>
                    <div class="recipe-content">
                        <label style="background: var(--primary); color: white; padding: 0.2rem 0.8rem; border-radius: 99px; font-size: 0.7rem; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; position: absolute; top: -12px; left: 1.5rem; box-shadow: var(--shadow-sm);"><?php echo htmlspecialchars($r['category'] ?? 'Uncategorized'); ?></label>
                        <h3 class="recipe-title" style="margin-top: 0.5rem;"><a href="recipe.php?id=<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['title']); ?></a></h3>
                        <div class="recipe-meta" style="margin-bottom: 0;">
                            <span><i class="fa-regular fa-user"></i> <?php echo htmlspecialchars($r['username']); ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
