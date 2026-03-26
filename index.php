<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$feed = $_GET['feed'] ?? 'all';
$tag = $_GET['tag'] ?? '';

if ($feed === 'following' && $isLoggedIn) {
    if ($search || $category || $tag) {
        header("Location: index.php?feed=following");
        exit;
    }
    $recipes = getFollowingFeedRecipes($currentUser['id']);
} else {
    $recipes = getAllRecipes($search, $category, $tag);
    
    if ($search) {
        $onlineRecipes = searchOnlineRecipes($search);
        foreach ($onlineRecipes as $online) {
            $already = false;
            foreach ($recipes as $r) {
                if ($r['title'] === $online['title'] && $r['username'] === 'TheMealDB') {
                    $already = true; break;
                }
            }
            if (!$already) {
                $recipes[] = $online;
            }
        }
    }
}

$trending = getTrendingRecipes(4);

$categories = ['Main Course', 'Appetizer', 'Dessert', 'Breakfast', 'Vegan', 'Beverage'];

require_once 'includes/header.php';
?>

<div class="hero glass-hero animated delay-1" style="text-align: center; padding: 5rem 2rem; border-radius: var(--radius-lg); margin-bottom: 2rem; position: relative; overflow: hidden; background: linear-gradient(135deg, var(--primary-light) 0%, var(--surface) 100%);">
    <h1 style="font-size: 3rem; color: var(--secondary); margin-bottom: 1rem; font-family: var(--font-serif); position: relative; z-index: 2;">Discover & Share Great Recipes</h1>
    <p style="color: var(--text-muted); font-size: 1.15rem; max-width: 600px; margin: 0 auto 2rem; position: relative; z-index: 2;">
        Plateful is a community-driven platform to explore new flavors and share your culinary masterpieces.
    </p>
    <div style="position: relative; z-index: 2;" class="category-pills">
        <a href="index.php" class="pill <?php echo empty($category) ? 'active' : ''; ?>">All</a>
        <?php foreach ($categories as $cat): ?>
            <a href="index.php?category=<?php echo urlencode($cat); ?>" class="pill <?php echo ($category === $cat) ? 'active' : ''; ?>"><?php echo htmlspecialchars($cat); ?></a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (!empty($trending)): ?>
    <div class="animated delay-2" style="margin-bottom: 4rem;">
        <h2 class="mb-1" style="font-size: 2rem; color: var(--primary-dark); display: flex; align-items: center; gap: 0.5rem;"><i class="fa-solid fa-fire"></i> Trending Now</h2>
        <div class="recipes-grid">
            <?php foreach ($trending as $r): ?>
                <div class="recipe-card trending-card">
                    <a href="recipe.php?id=<?php echo $r['id']; ?>">
                        <img src="<?php echo htmlspecialchars((strpos($r['image_url'], 'http') === 0) ? $r['image_url'] : 'uploads/' . $r['image_url']); ?>" alt="<?php echo htmlspecialchars($r['title']); ?>" class="recipe-img">
                        <div class="badge-overlay"><?php echo htmlspecialchars($r['category']); ?></div>
                    </a>
                    <div class="recipe-content">
                        <h3 class="recipe-title">
                            <a href="recipe.php?id=<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['title']); ?></a>
                        </h3>
                        <div class="recipe-meta">
                            <span><i class="fa-regular fa-user"></i> <?php echo htmlspecialchars($r['username']); ?></span>
                            <span style="color: var(--danger); font-weight: 600;"><i class="fa-solid fa-heart"></i> <?php echo $r['fav_count']; ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <hr style="border: 0; border-top: 1px solid var(--border); margin-bottom: 3rem;">
<?php endif; ?>

    <!-- Recipe Feed Control Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem; border-bottom: 2px solid var(--border); padding-bottom: 1rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h2 style="font-size: 2.2rem; display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;"><i class="fa-solid fa-fire"></i> <?php echo $feed === 'following' ? 'Following Feed' : 'Fresh Recipes'; ?></h2>
            <div style="display: flex; gap: 0.5rem;" class="no-print">
                <a href="index.php?feed=all<?php echo $category ? '&category='.urlencode($category) : ''; ?>" class="btn <?php echo $feed === 'all' ? 'btn-primary' : 'btn-secondary'; ?>" style="border-radius: 99px; padding: 0.4rem 1rem;"><i class="fa-solid fa-globe"></i> Global Feed</a>
                <?php if ($isLoggedIn): ?>
                <a href="index.php?feed=following" class="btn <?php echo $feed === 'following' ? 'btn-primary' : 'btn-secondary'; ?>" style="border-radius: 99px; padding: 0.4rem 1rem;"><i class="fa-solid fa-user-group"></i> Following</a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($feed === 'all'): ?>
        <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;" class="no-print">
            <form action="index.php" method="GET" style="display: flex; gap: 0.5rem;">
                <input type="hidden" name="feed" value="all">
                <?php if($category): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>"><?php endif; ?>
                <?php if($tag): ?><input type="hidden" name="tag" value="<?php echo htmlspecialchars($tag); ?>"><?php endif; ?>
                <input type="text" name="search" autocomplete="off" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>" style="padding: 0.6rem 1rem; border-radius: 99px; border: 1px solid var(--border); outline: none; background: var(--surface);">
                <button type="submit" class="btn btn-secondary" style="border-radius: 99px; padding: 0.4rem 1rem;"><i class="fa-solid fa-search"></i></button>
            </form>
            
            <form action="index.php" method="GET">
                <input type="hidden" name="feed" value="all">
                <?php if($search): ?><input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>"><?php endif; ?>
                <?php if($tag): ?><input type="hidden" name="tag" value="<?php echo htmlspecialchars($tag); ?>"><?php endif; ?>
                <select name="category" onchange="this.form.submit()" style="padding: 0.6rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--border); outline: none; background: var(--surface); color: var(--text-main); font-weight: 500; appearance: none; cursor: pointer;">
                    <option value="">All Categories</option>
                    <?php foreach($categories as $c): ?>
                        <option value="<?php echo $c; ?>" <?php if($category == $c) echo 'selected'; ?>><?php echo $c; ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <?php endif; ?>
    </div>
    
    <?php if ($tag): ?>
        <div style="margin-bottom: 2rem; font-size: 1.2rem; font-weight: 500; color: var(--text-main); background: var(--surface); border-left: 4px solid var(--primary); padding: 1rem 1.5rem; border-radius: var(--radius-md); box-shadow: var(--shadow-sm);">
            Viewing recipes tagged with <span style="color: var(--primary);">#<?php echo htmlspecialchars($tag); ?></span>
            <a href="index.php?feed=<?php echo urlencode($feed); ?><?php echo $search ? '&search='.urlencode($search) : ''; ?><?php echo $category ? '&category='.urlencode($category) : ''; ?>" style="font-size: 0.9rem; color: var(--text-muted); margin-left: 1rem; text-decoration: none;"><i class="fa-solid fa-times-circle"></i> Clear Tag</a>
        </div>
    <?php endif; ?>

<?php if (empty($recipes)): ?>
    <div style="text-align: center; padding: 4rem; background: var(--surface); border-radius: var(--radius-lg);">
        <i class="fa-solid fa-magnifying-glass" style="font-size: 3rem; color: var(--border); margin-bottom: 1rem;"></i>
        <p class="text-muted" style="font-size: 1.1rem;">No recipes found. <?php if(!$search && !$category) echo "Be the first to add one!"; ?></p>
        <a href="index.php" class="btn btn-secondary mt-2">Clear Filters</a>
    </div>
<?php else: ?>
    <div class="recipes-grid animated delay-3">
        <?php foreach ($recipes as $r): ?>
            <div class="recipe-card">
                <a href="recipe.php?id=<?php echo $r['id']; ?>">
                    <img src="<?php echo htmlspecialchars((strpos($r['image_url'], 'http') === 0) ? $r['image_url'] : 'uploads/' . $r['image_url']); ?>" alt="<?php echo htmlspecialchars($r['title']); ?>" class="recipe-img" onerror="this.src='https://via.placeholder.com/400x300?text=No+Image';">
                    <div class="badge-overlay"><?php echo htmlspecialchars($r['category'] ?? 'Uncategorized'); ?></div>
                </a>
                <div class="recipe-content">
                    <h3 class="recipe-title">
                        <a href="recipe.php?id=<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['title']); ?></a>
                    </h3>
                    <div class="recipe-meta">
                        <span><i class="fa-regular fa-user"></i> <?php echo htmlspecialchars($r['username']); ?></span>
                        <span><i class="fa-regular fa-calendar"></i> <?php echo date('M d, Y', strtotime($r['created_at'])); ?></span>
                    </div>
                    <?php if ($isLoggedIn): ?>
                        <?php $fav = isFavorite($currentUser['id'], $r['id']); ?>
                        <form action="action_favorite.php" method="POST" style="display:inline;">
                            <input type="hidden" name="recipe_id" value="<?php echo $r['id']; ?>">
                            <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
                            <button type="submit" class="fav-btn <?php echo $fav ? 'active' : ''; ?>" title="<?php echo $fav ? 'Remove from favorites' : 'Add to favorites'; ?>">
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
