<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit;
}

$favoriteRecipes = getFavoriteRecipesByUser($currentUser['id']);

require_once 'includes/header.php';
?>

<div class="hero" style="background: var(--surface); padding: 3rem 1.5rem; text-align: center; border-radius: var(--radius-lg); margin-bottom: 3rem; box-shadow: var(--shadow-sm);">
    <h1 style="color: var(--secondary); margin-bottom: 0.5rem;"><i class="fa-solid fa-heart" style="color: var(--danger);"></i> My Favorite Recipes</h1>
    <p style="color: var(--text-muted); font-size: 1.1rem;">A collection of all the dishes you love.</p>
</div>

<?php if (empty($favoriteRecipes)): ?>
    <div style="text-align: center; padding: 4rem; background: var(--surface); border-radius: var(--radius-lg);">
        <i class="fa-regular fa-face-frown" style="font-size: 3rem; color: var(--border); margin-bottom: 1rem;"></i>
        <p class="text-muted" style="font-size: 1.1rem;">You don't have any favorite recipes yet.</p>
        <a href="index.php" class="btn btn-primary mt-2">Discover Recipes</a>
    </div>
<?php else: ?>
    <div class="recipes-grid">
        <?php foreach ($favoriteRecipes as $r): ?>
            <div class="recipe-card">
                <a href="recipe.php?id=<?php echo $r['id']; ?>">
                    <img src="<?php echo htmlspecialchars((strpos($r['image_url'], 'http') === 0) ? $r['image_url'] : 'uploads/' . $r['image_url']); ?>" alt="<?php echo htmlspecialchars($r['title']); ?>" class="recipe-img" onerror="this.src='https://via.placeholder.com/400x300?text=No+Image';">
                </a>
                <div class="recipe-content">
                    <h3 class="recipe-title">
                        <a href="recipe.php?id=<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['title']); ?></a>
                    </h3>
                    <div class="recipe-meta">
                        <span><i class="fa-regular fa-user"></i> <?php echo htmlspecialchars($r['username']); ?></span>
                    </div>
                    <?php if ($isLoggedIn): ?>
                        <form action="action_favorite.php" method="POST" style="display:inline;">
                            <input type="hidden" name="recipe_id" value="<?php echo $r['id']; ?>">
                            <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
                            <button type="submit" class="fav-btn active" title="Remove from favorites">
                                <i class="fa-solid fa-heart"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
