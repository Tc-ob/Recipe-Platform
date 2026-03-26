<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit;
}

$error = '';
$success = '';
$categories = ['Main Course', 'Appetizer', 'Dessert', 'Breakfast', 'Vegan', 'Beverage'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'Main Course');
    $description = trim($_POST['description'] ?? '');
    $ingredients = trim($_POST['ingredients'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');
    
    if (empty($title) || empty($ingredients) || empty($instructions)) {
        $error = "Title, ingredients, and instructions are required.";
    } else {
        $image_url = 'default_recipe.png';
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['image']['tmp_name'];
            $name = basename($_FILES['image']['name']);
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ext, $allowed)) {
                $newName = uniqid() . '.' . $ext;
                $uploadDir = __DIR__ . '/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                if (move_uploaded_file($tmp_name, $uploadDir . $newName)) {
                    $image_url = $newName;
                }
            } else {
                $error = "Invalid image format. Supported formats: JPG, PNG, WEBP.";
            }
        }
        
        if (!$error) {
            $check = mysqli_prepare($conn, "SELECT id FROM recipes WHERE title = ?");
            mysqli_stmt_bind_param($check, "s", $title);
            mysqli_stmt_execute($check);
            if (mysqli_fetch_assoc(mysqli_stmt_get_result($check))) {
                $error = "An existing recipe titled '$title' is already on the platform.";
            }
        }
        
        if (!$error) {
            $stmt = mysqli_prepare($conn, "INSERT INTO recipes (user_id, title, category, description, ingredients, instructions, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "issssss", $currentUser['id'], $title, $category, $description, $ingredients, $instructions, $image_url);
                if (mysqli_stmt_execute($stmt)) {
                    $recipeId = mysqli_insert_id($conn);
                    
                    // Handle Tags
                    $tagsInput = $_POST['tags'] ?? '';
                    if (!empty(trim($tagsInput))) {
                        $tagParts = explode(',', $tagsInput);
                        foreach ($tagParts as $t) {
                            $t = trim(str_replace('#', '', $t));
                            if (empty($t)) continue;
                            $t = strtolower($t);
                            
                            $tQuery = mysqli_prepare($conn, "SELECT id FROM tags WHERE name = ?");
                            mysqli_stmt_bind_param($tQuery, "s", $t);
                            mysqli_stmt_execute($tQuery);
                            $tRes = mysqli_stmt_get_result($tQuery);
                            if ($tRow = mysqli_fetch_assoc($tRes)) {
                                $tagId = $tRow['id'];
                            } else {
                                $iQuery = mysqli_prepare($conn, "INSERT INTO tags (name) VALUES (?)");
                                mysqli_stmt_bind_param($iQuery, "s", $t);
                                mysqli_stmt_execute($iQuery);
                                $tagId = mysqli_insert_id($conn);
                            }
                            
                            $aQuery = mysqli_prepare($conn, "INSERT IGNORE INTO recipe_tags (recipe_id, tag_id) VALUES (?, ?)");
                            mysqli_stmt_bind_param($aQuery, "ii", $recipeId, $tagId);
                            mysqli_stmt_execute($aQuery);
                        }
                    }
                    
                    $success = "Recipe published successfully!";
                    header("Location: recipe.php?id=" . $recipeId);
                    exit;
                } else {
                    $error = "Failed to add recipe.";
                }
            } else {
                $error = "Database prepare error.";
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="animated delay-1" style="max-width: 1100px; margin: 0 auto; padding: 2rem 0;">
    <div style="text-align: center; margin-bottom: 3rem;">
        <h1 style="font-family: var(--font-serif); font-size: 3rem; color: var(--secondary); margin-bottom: 0.5rem;"><i class="fa-solid fa-fire-burner" style="color: var(--primary);"></i> Create a Recipe</h1>
        <p class="text-muted" style="font-size: 1.15rem;">Turn your favorite dish into a digital masterpiece to share with everyone.</p>
    </div>
    
    <?php if ($error): ?>
        <div class="error-msg text-center" style="max-width: 600px; margin: 0 auto 2rem;"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="add_recipe.php" enctype="multipart/form-data">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2.5rem;">
            
            <!-- Left Column -->
            <div class="form-card" style="margin: 0; box-shadow: var(--shadow-sm); border: 1px solid var(--border); padding: 2.5rem; background: var(--surface);">
                <h3 style="margin-bottom: 1.5rem; color: var(--primary); font-size: 1.4rem; display: flex; align-items: center; gap: 0.5rem; border-bottom: 2px solid var(--primary-light); padding-bottom: 0.75rem;">
                    <i class="fa-solid fa-circle-info"></i> Basic Details
                </h3>
                
                <div class="form-group">
                    <label for="title" style="font-weight: 600; color: var(--text-main);">Recipe Title <span style="color: var(--primary);">*</span></label>
                    <input type="text" id="title" name="title" required placeholder="e.g., Classic Spaghetti Carbonara" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" style="background: var(--bg-color);">
                </div>

                <div class="form-group">
                    <label for="category" style="font-weight: 600; color: var(--text-main);">Category <span style="color: var(--primary);">*</span></label>
                    <div style="position: relative;">
                        <i class="fa-solid fa-tag" style="position: absolute; left: 1.25rem; top: 1rem; color: var(--text-muted);"></i>
                        <select id="category" name="category" style="width: 100%; padding: 0.75rem 1rem 0.75rem 2.75rem; border: 1px solid var(--border); border-radius: var(--radius-md); font-family: inherit; font-size: 1rem; outline: none; background: var(--bg-color); appearance: none;">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ((isset($_POST['category']) && $_POST['category'] === $cat) ? 'selected' : ''); ?>><?php echo htmlspecialchars($cat); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fa-solid fa-chevron-down" style="position: absolute; right: 1.25rem; top: 1.1rem; color: var(--text-muted); pointer-events: none; font-size: 0.8rem;"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description" style="font-weight: 600; color: var(--text-main);">Short Description</label>
                    <textarea id="description" name="description" rows="3" placeholder="Why do you love this recipe? What's the story behind it?" style="background: var(--bg-color);"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="tags" style="font-weight: 600; color: var(--text-main);">Tags / Hashtags</label>
                    <input type="text" id="tags" name="tags" placeholder="e.g. #Dinner, #Keto, #Fast" value="<?php echo htmlspecialchars($_POST['tags'] ?? ''); ?>" style="background: var(--bg-color);">
                    <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">Separate multiple tags with commas.</small>
                </div>
                
                <div class="form-group">
                    <label for="image" style="font-weight: 600; color: var(--text-main);">Recipe Photo</label>
                    <div style="border: 2px dashed var(--primary-light); border-radius: var(--radius-md); padding: 1.5rem; text-align: center; background: var(--bg-color); transition: border-color 0.2s;">
                        <i class="fa-regular fa-image" style="font-size: 2rem; color: var(--text-muted); margin-bottom: 0.5rem; display: block;"></i>
                        <input type="file" id="image" name="image" accept="image/jpeg, image/png, image/webp" style="width: 100%; border: none; padding: 0; background: transparent; cursor: pointer;">
                        <small class="text-muted" style="display: block; margin-top: 0.5rem;">Recommended: Landscape high-res (JPG/PNG/WEBP)</small>
                    </div>
                </div>
            </div>
            
            <!-- Right Column -->
            <div class="form-card" style="margin: 0; box-shadow: var(--shadow-sm); border: 1px solid var(--border); padding: 2.5rem; background: var(--surface);">
                <h3 style="margin-bottom: 1.5rem; color: var(--primary); font-size: 1.4rem; display: flex; align-items: center; gap: 0.5rem; border-bottom: 2px solid var(--primary-light); padding-bottom: 0.75rem;">
                    <i class="fa-solid fa-list-check"></i> Ingredients & Steps
                </h3>
                
                <div class="form-group">
                    <label for="ingredients" style="font-weight: 600; color: var(--text-main);">Ingredients <span style="color: var(--primary);">*</span></label>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.5rem;">List one ingredient per line.</p>
                    <textarea id="ingredients" name="ingredients" required rows="6" placeholder="1 cup all-purpose flour&#10;2 large eggs&#10;1/2 tsp salt" style="background: var(--bg-color);"><?php echo htmlspecialchars($_POST['ingredients'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="instructions" style="font-weight: 600; color: var(--text-main);">Instructions <span style="color: var(--primary);">*</span></label>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.5rem;">Describe the preparation steps clearly.</p>
                    <textarea id="instructions" name="instructions" required rows="8" placeholder="Step 1: In a large bowl, whisk together...&#10;Step 2: Heat olive oil in a skillet..." style="background: var(--bg-color);"><?php echo htmlspecialchars($_POST['instructions'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; font-size: 1.15rem; padding: 1.1rem; border-radius: var(--radius-md);"><i class="fa-solid fa-paper-plane" style="margin-right: 0.5rem;"></i> Publish Recipe</button>
            </div>
            
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
