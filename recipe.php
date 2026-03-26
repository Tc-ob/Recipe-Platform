<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit;
}

if (strpos($id, 'import_') === 0) {
    $newId = importOnlineRecipe(substr($id, 7));
    if ($newId) {
        header("Location: recipe.php?id=" . $newId);
        exit;
    } else {
        header("Location: index.php");
        exit;
    }
}

$recipe = getRecipeById($id);
if (!$recipe) {
    header("Location: index.php");
    exit;
}

if ($isLoggedIn) {
    // Fetch my collections
    $my_collections = [];
    $stmt = mysqli_prepare($conn, "SELECT * FROM collections WHERE user_id = ? ORDER BY name ASC");
    mysqli_stmt_bind_param($stmt, "i", $currentUser['id']);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($res)) $my_collections[] = $row;
    
    // Process add to collection
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_to_collection'])) {
        $sel_col = (int)$_POST['collection_id'];
        $chk = mysqli_prepare($conn, "SELECT id FROM collections WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($chk, "ii", $sel_col, $currentUser['id']);
        mysqli_stmt_execute($chk);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($chk))) {
            $add = mysqli_prepare($conn, "INSERT IGNORE INTO collection_recipes (collection_id, recipe_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($add, "ii", $sel_col, $recipe['id']);
            mysqli_stmt_execute($add);
            header("Location: recipe.php?id=" . $recipe['id'] . "&saved=1");
            exit;
        }
    }
}

// Handle Comment POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment']) && $isLoggedIn) {
    $rating = (int)($_POST['rating'] ?? 5);
    $commentText = trim($_POST['comment'] ?? '');
    
    if ($rating >= 1 && $rating <= 5 && !empty($commentText)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO comments (user_id, recipe_id, rating, comment) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "iiis", $currentUser['id'], $recipe['id'], $rating, $commentText);
            mysqli_stmt_execute($stmt);
        }
        header("Location: recipe.php?id=" . $recipe['id'] . "#comments");
        exit;
    }
}

// Fetch Comments & Avg Rating
$comments = getCommentsByRecipeId($recipe['id']);
$avgRating = 0;
if (count($comments) > 0) {
    foreach ($comments as $c) $avgRating += $c['rating'];
    $avgRating = round($avgRating / count($comments), 1);
}

// Fetch tags
$recipe_tags = [];
$tStmt = mysqli_prepare($conn, "SELECT t.name FROM tags t JOIN recipe_tags rt ON t.id = rt.tag_id WHERE rt.recipe_id = ?");
mysqli_stmt_bind_param($tStmt, "i", $recipe['id']);
mysqli_stmt_execute($tStmt);
$tRes = mysqli_stmt_get_result($tStmt);
if ($tRes) { while($row = mysqli_fetch_assoc($tRes)) $recipe_tags[] = $row['name']; }

require_once 'includes/header.php';
?>

<div class="recipe-detail animated delay-1" style="max-width: 900px; margin: 0 auto; background: var(--surface); border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-md); position: relative;">
    <div class="print-header" style="display: none; text-align: center; padding: 2rem;">
        <h2 style="font-family: var(--font-serif); color: var(--secondary);">Plateful Recipe</h2>
    </div>

    <div style="position: relative;" class="no-print">
        <img src="<?php echo htmlspecialchars((strpos($recipe['image_url'], 'http') === 0) ? $recipe['image_url'] : 'uploads/' . $recipe['image_url']); ?>" alt="<?php echo htmlspecialchars($recipe['title']); ?>" style="width: 100%; height: 450px; object-fit: cover; display: block;" onerror="this.src='https://via.placeholder.com/900x450?text=No+Image';">
        <div style="position: absolute; bottom: 0; left: 0; width: 100%; background: linear-gradient(transparent, rgba(0,0,0,0.8)); padding: 2rem; color: white;">
            <span style="background: var(--primary); color: white; padding: 0.4rem 1rem; border-radius: 99px; font-size: 0.85rem; font-weight: 600; letter-spacing: 0.5px; text-transform: uppercase;">
                <?php echo htmlspecialchars($recipe['category'] ?? 'Uncategorized'); ?>
            </span>
        </div>
        
        <?php if ($isLoggedIn): ?>
            <?php $fav = isFavorite($currentUser['id'], $recipe['id']); ?>
            <div style="position: absolute; top: 1.5rem; right: 1.5rem; display: flex; gap: 0.5rem;" class="no-print">
                <form action="action_favorite.php" method="POST" style="margin: 0;">
                    <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                    <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
                    <button type="submit" class="fav-btn <?php echo $fav ? 'active' : ''; ?>" style="width: 50px; height: 50px; font-size: 1.4rem; box-shadow: 0 4px 12px rgba(0,0,0,0.15);" title="Quick Favorite">
                        <i class="fa-solid fa-heart"></i>
                    </button>
                </form>
                <button type="button" onclick="document.getElementById('collection-modal').style.display='flex'" style="width: 50px; height: 50px; border-radius: 50%; border: none; background: white; color: var(--secondary); font-size: 1.4rem; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.15); transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.1)';" onmouseout="this.style.transform='scale(1)';" title="Save to Cookbook">
                    <i class="fa-solid fa-bookmark" style="color: var(--primary);"></i>
                </button>
            </div>
        <?php endif; ?>
    </div>
    
    <div style="padding: 3rem 4rem;" class="recipe-body">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <h1 style="font-size: 3rem; margin-bottom: 0.5rem; line-height: 1.2; flex-grow: 1;"><?php echo htmlspecialchars($recipe['title']); ?></h1>
            <button onclick="window.print()" class="btn btn-secondary no-print" style="border-radius: 99px; padding: 0.6rem 1.2rem; flex-shrink: 0;"><i class="fa-solid fa-print"></i> Print</button>
        </div>
        
        <div class="recipe-meta" style="font-size: 1rem; margin-bottom: 2rem; border-bottom: 1px solid var(--border); padding-bottom: 1rem;">
            <span><i class="fa-regular fa-user"></i> By <strong><?php echo htmlspecialchars($recipe['username']); ?></strong></span>
            <span style="margin-left: 1.5rem;"><i class="fa-regular fa-calendar"></i> <?php echo date('F j, Y', strtotime($recipe['created_at'])); ?></span>
            
            <?php if (count($comments) > 0): ?>
                <span style="margin-left: 1.5rem; color: #fbbf24;" title="<?php echo $avgRating; ?> out of 5">
                    <?php 
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= floor($avgRating)) {
                                echo '<i class="fa-solid fa-star"></i>';
                            } elseif ($i - $avgRating < 1 && $i - $avgRating > 0) {
                                echo '<i class="fa-solid fa-star-half-stroke"></i>';
                            } else {
                                echo '<i class="fa-regular fa-star"></i>';
                            }
                        }
                    ?>
                    <span style="color: var(--text-muted); font-size: 0.9rem; margin-left: 0.2rem;">(<?php echo count($comments); ?>)</span>
                </span>
            <?php else: ?>
                <span style="margin-left: 1.5rem; color: var(--text-muted); font-size: 0.9rem;"><i class="fa-regular fa-star"></i> No reviews yet</span>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($recipe_tags)): ?>
            <div style="margin-bottom: 2rem; display: flex; flex-wrap: wrap; gap: 0.5rem;" class="no-print">
                <?php foreach($recipe_tags as $t): ?>
                    <a href="index.php?tag=<?php echo urlencode($t); ?>" style="background: var(--primary-light); color: var(--primary-dark); padding: 0.3rem 0.8rem; border-radius: 99px; font-size: 0.85rem; font-weight: bold; text-decoration: none; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)';" onmouseout="this.style.transform='scale(1)';">#<?php echo htmlspecialchars($t); ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($recipe['description'])): ?>
            <p style="font-size: 1.15rem; color: var(--text-main); margin-bottom: 3rem; font-style: italic; opacity: 0.8; border-left: 4px solid var(--primary); padding-left: 1rem;">
                "<?php echo nl2br(htmlspecialchars($recipe['description'])); ?>"
            </p>
        <?php endif; ?>
        
        <div class="recipe-grid-split">
            <div class="ingredients-section bg-light" style="background: var(--bg-color); padding: 2.5rem; border-radius: var(--radius-md);">
                <h3 style="margin-bottom: 1.5rem; color: var(--secondary); font-size: 1.7rem;"><i class="fa-solid fa-list-ul"></i> Ingredients</h3>
                <ul style="list-style-type: none; padding: 0; font-size: 1.05rem;">
                    <?php 
                    $lines = explode("\n", str_replace("\r", "", $recipe['ingredients']));
                    foreach ($lines as $line): 
                        $line = trim($line);
                        if (empty($line)) continue;
                    ?>
                        <li class="ingredient-item" onclick="this.classList.toggle('completed')" style="padding: 0.75rem 0; border-bottom: 1px dashed var(--border); display: flex; align-items: flex-start; gap: 0.75rem; cursor: pointer; transition: all 0.3s;">
                            <i class="fa-solid fa-check check-icon" style="color: var(--border); margin-top: 5px; transition: color 0.3s;"></i> 
                            <span class="item-text" style="transition: text-decoration 0.3s, color 0.3s; flex: 1;"><?php echo htmlspecialchars($line); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <div class="instructions-section" id="instructions-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h3 style="color: var(--secondary); font-size: 1.7rem; margin: 0;"><i class="fa-solid fa-fire-burner"></i> Instructions</h3>
                    <button type="button" onclick="toggleCookingMode()" class="btn btn-primary no-print" style="padding: 0.5rem 1rem; border-radius: 99px; background: var(--secondary); border: none;"><i class="fa-solid fa-expand"></i> Cooking Mode</button>
                </div>
                
                <div style="line-height: 1.8; font-size: 1.1rem; color: var(--text-main);" class="instruction-list">
                    <?php 
                    $inst_lines = explode("\n", str_replace("\r", "", $recipe['instructions']));
                    $step_num = 1;
                    foreach ($inst_lines as $line): 
                        $line = trim($line);
                        if (empty($line)) continue;
                        $line = preg_replace('/^\d+[\.\)]\s*/', '', $line);
                    ?>
                        <div class="instruction-step" style="display: flex; gap: 1rem; margin-bottom: 1.5rem; padding: 1.5rem; background: var(--bg-color); border-radius: var(--radius-md); border: 1px solid var(--border); cursor: pointer; transition: all 0.3s;" onclick="this.classList.toggle('completed')">
                            <span class="step-badge" style="background: var(--primary); color: white; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 50%; flex-shrink: 0; font-weight: bold; font-family: var(--font-serif); font-size: 1.2rem; transition: background 0.3s;"><?php echo $step_num++; ?></span>
                            <span class="step-text" style="flex: 1; transition: text-decoration 0.3s, color 0.3s; margin-top: 0.2rem;"><?php echo htmlspecialchars($line); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Review Section -->
    <div id="comments" style="padding: 3rem 4rem; background: var(--bg-color); border-top: 1px solid var(--border);" class="no-print">
        <h3 style="font-size: 2rem; color: var(--secondary); margin-bottom: 2rem; font-family: var(--font-serif);"><i class="fa-regular fa-comments"></i> Reader Reviews (<?php echo count($comments); ?>)</h3>
        
        <?php if ($isLoggedIn): ?>
            <div style="background: var(--surface); padding: 2rem; border-radius: var(--radius-md); box-shadow: var(--shadow-sm); border: 1px solid var(--border); margin-bottom: 3rem;">
                <h4 style="margin-bottom: 1rem; color: var(--text-main); font-size: 1.2rem;">Leave a Review</h4>
                <form method="POST" action="recipe.php?id=<?php echo $recipe['id']; ?>#comments">
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; color: var(--text-main); font-weight: 500;">Rating</label>
                        <select name="rating" style="padding: 0.5rem; border-radius: 6px; border: 1px solid var(--border); font-size: 1rem; width: 120px; outline: none; background: var(--bg-color);">
                            <option value="5">⭐⭐⭐⭐⭐ 5/5</option>
                            <option value="4">⭐⭐⭐⭐ 4/5</option>
                            <option value="3">⭐⭐⭐ 3/5</option>
                            <option value="2">⭐⭐ 2/5</option>
                            <option value="1">⭐ 1/5</option>
                        </select>
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <textarea name="comment" required rows="4" placeholder="What did you think of this recipe?" style="width: 100%; padding: 1rem; border: 1px solid var(--border); border-radius: var(--radius-md); font-family: inherit; resize: vertical; outline: none; background: var(--bg-color);"></textarea>
                    </div>
                    <button type="submit" name="submit_comment" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Submit Review</button>
                </form>
            </div>
        <?php else: ?>
            <div style="background: var(--surface); padding: 1.5rem; border-radius: var(--radius-md); text-align: center; border: 1px dashed var(--border); margin-bottom: 3rem;">
                <p style="color: var(--text-muted); margin-bottom: 1rem;">Please log in to leave a review.</p>
                <a href="login.php" class="btn btn-primary" style="padding: 0.5rem 1.5rem;">Log In</a>
            </div>
        <?php endif; ?>

        <div class="comments-list">
            <?php if (count($comments) === 0): ?>
                <p style="color: var(--text-muted); font-style: italic; text-align: center; padding: 2rem;">Be the first to review this recipe!</p>
            <?php else: ?>
                <?php foreach ($comments as $c): ?>
                    <div style="display: flex; gap: 1.5rem; margin-bottom: 2rem; border-bottom: 1px solid var(--border); padding-bottom: 2rem;">
                        <img src="uploads/<?php echo htmlspecialchars($c['profile_image'] ?? 'default.png'); ?>" alt="Avatar" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover; box-shadow: var(--shadow-sm);" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($c['username']); ?>&background=ffe4e6&color=e11d48';">
                        <div style="flex: 1;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <strong><?php echo htmlspecialchars($c['username']); ?></strong>
                                <span style="color: var(--text-muted); font-size: 0.85rem;"><i class="fa-regular fa-calendar"></i> <?php echo date('M j, Y', strtotime($c['created_at'])); ?></span>
                            </div>
                            <div style="color: #fbbf24; margin-bottom: 0.75rem; font-size: 0.9rem;">
                                <?php 
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $c['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
                                    }
                                ?>
                            </div>
                            <p style="color: var(--text-main); line-height: 1.6; margin: 0;"><?php echo nl2br(htmlspecialchars($c['comment'])); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.recipe-grid-split {
    display: grid; 
    grid-template-columns: 1fr 2fr; 
    gap: 3rem;
}
@media (max-width: 768px) {
    .recipe-grid-split {
        grid-template-columns: 1fr;
    }
    .recipe-body {
        padding: 2rem 1.5rem !important;
    }
}

/* Completion states */
.ingredient-item:hover { background: rgba(0,0,0,0.02); }
.ingredient-item.completed { opacity: 0.5; }
.ingredient-item.completed .check-icon { color: var(--primary) !important; }
.ingredient-item.completed .item-text { text-decoration: line-through; color: var(--text-muted); }

.instruction-step:hover { border-color: var(--primary-light); transform: translateY(-2px); box-shadow: var(--shadow-sm); }
.instruction-step.completed { opacity: 0.6; background: transparent; border-style: dashed; transform: none !important; box-shadow: none !important; }
.instruction-step.completed .step-badge { background: var(--text-muted) !important; }
.instruction-step.completed .step-text { text-decoration: line-through; color: var(--text-muted); }

/* Cooking Mode (Fullscreen) */
body.cooking-mode-active {
    background: var(--surface) !important;
}
body.cooking-mode-active .navbar, 
body.cooking-mode-active footer, 
body.cooking-mode-active .recipe-meta,
body.cooking-mode-active #comments,
body.cooking-mode-active .print-header,
body.cooking-mode-active .recipe-detail > img,
body.cooking-mode-active form,
body.cooking-mode-active h1,
body.cooking-mode-active .recipe-detail > p {
    display: none !important;
}
body.cooking-mode-active .recipe-detail {
    box-shadow: none; max-width: 100%; border-radius: 0; background: var(--surface);
}
body.cooking-mode-active .recipe-body { padding: 4rem !important; }
body.cooking-mode-active .recipe-grid-split {
    grid-template-columns: 1fr;
    font-size: 1.2rem;
}
body.cooking-mode-active .ingredient-item,
body.cooking-mode-active .instruction-step {
    padding: 2rem !important;
    margin-bottom: 1.5rem;
    font-size: 1.3rem;
}
body.cooking-mode-active .ingredient-item { border-bottom: 2px dashed var(--border) !important; }
body.cooking-mode-active .instruction-step { border-width: 2px; }
body.cooking-mode-active .step-badge { width: 45px !important; height: 45px !important; font-size: 1.5rem !important; margin-right: 1rem; }
</style>

<script>
function toggleCookingMode() {
    document.body.classList.toggle('cooking-mode-active');
    
    // Add an exit button if active
    if (document.body.classList.contains('cooking-mode-active')) {
        let btn = document.createElement('button');
        btn.innerHTML = '<i class="fa-solid fa-times"></i> Exit Cooking Mode';
        btn.className = 'btn btn-primary';
        btn.id = 'exit-cooking-btn';
        btn.style.position = 'fixed';
        btn.style.bottom = '2rem';
        btn.style.right = '2rem';
        btn.style.zIndex = '9999';
        btn.style.boxShadow = 'var(--shadow-lg)';
        btn.style.padding = '1rem 2rem';
        btn.style.fontSize = '1.2rem';
        btn.style.borderRadius = '99px';
        btn.onclick = toggleCookingMode;
        document.body.appendChild(btn);
        window.scrollTo(0, 0);
    } else {
        let btn = document.getElementById('exit-cooking-btn');
        if (btn) btn.remove();
    }
}
</script>

<?php if ($isLoggedIn): ?>
<div id="collection-modal" style="display: <?php echo isset($_GET['saved']) ? 'none' : 'none'; ?>; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.8); z-index: 1000; justify-content: center; align-items: center; backdrop-filter: blur(5px);">
    <div class="form-card animated" style="background: var(--surface); margin: 0; width: 90%; max-width: 450px; padding: 4rem 2rem 3rem; position: relative;">
        <button onclick="document.getElementById('collection-modal').style.display='none'" style="position: absolute; top: 1rem; right: 1.5rem; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);"><i class="fa-solid fa-times"></i></button>
        <h2 style="text-align: center; margin-bottom: 2rem; font-family: var(--font-serif);"><i class="fa-solid fa-folder-plus" style="color: var(--primary);"></i> Add to Cookbook</h2>
        
        <?php if (empty($my_collections)): ?>
            <div style="text-align: center; padding: 2rem 1rem; border: 1px dashed var(--border); border-radius: var(--radius-md); background: var(--bg-color); margin-bottom: 2rem;">
                <p style="color: var(--text-muted); margin-bottom: 1rem; font-size: 1.05rem;">You haven't designed any custom cookbooks yet!</p>
                <a href="profile.php" class="btn btn-primary" style="display: inline-block;"><i class="fa-solid fa-layer-group"></i> Create Cookbook</a>
            </div>
        <?php else: ?>
        <form method="POST" action="recipe.php?id=<?php echo $recipe['id']; ?>" style="display: flex; flex-direction: column; gap: 1.5rem;">
            <div>
                <label style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-main);">Select Destination</label>
                <select name="collection_id" required style="padding: 1rem; border-radius: var(--radius-md); border: 2px solid var(--border); width: 100%; font-size: 1.1rem; outline: none; background: var(--bg-color); cursor: pointer;">
                    <option value="">-- Choose a Cookbook --</option>
                    <?php foreach($my_collections as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" name="save_to_collection" class="btn btn-primary" style="justify-content: center; font-size: 1.1rem; padding: 1rem;"><i class="fa-solid fa-bookmark"></i> Save Recipe</button>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php if (isset($_GET['saved'])): ?>
    <script>
        setTimeout(() => {
            alert("Recipe successfully saved to your cookbook!"); 
            window.history.replaceState({}, document.title, "recipe.php?id=<?php echo $recipe['id']; ?>");
        }, 100);
    </script>
<?php endif; ?>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
