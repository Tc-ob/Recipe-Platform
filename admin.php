<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (!isAdmin()) {
    header("Location: index.php");
    exit;
}

// Handle deletions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_recipe']) && isset($_POST['recipe_id'])) {
        $rid = (int)$_POST['recipe_id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM recipes WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $rid);
        mysqli_stmt_execute($stmt);
        $success = "Recipe #$rid deleted successfully.";
    } elseif (isset($_POST['delete_user']) && isset($_POST['user_id'])) {
        $uid = (int)$_POST['user_id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND id != 1");
        mysqli_stmt_bind_param($stmt, "i", $uid);
        mysqli_stmt_execute($stmt);
        $success = "User #$uid deleted along with all their data.";
    }
}

// Fetch stats
$stat_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users"))['c'];
$stat_recipes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM recipes"))['c'];
$stat_comments = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM comments"))['c'];

// Fetch latest recipes
$recent_recipes = [];
$res = mysqli_query($conn, "SELECT r.id, r.title, u.username, r.created_at FROM recipes r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC LIMIT 20");
while($row = mysqli_fetch_assoc($res)) $recent_recipes[] = $row;

// Fetch users
$recent_users = [];
$res = mysqli_query($conn, "SELECT id, username, email, created_at, is_admin FROM users ORDER BY created_at DESC LIMIT 20");
while($row = mysqli_fetch_assoc($res)) $recent_users[] = $row;

require_once 'includes/header.php';
?>

<div class="animated delay-1" style="max-width: 1200px; margin: 0 auto; padding: 2rem 0;">
    <h1 style="font-family: var(--font-serif); margin-bottom: 2rem;"><i class="fa-solid fa-shield-halved" style="color: var(--primary);"></i> Superuser Dashboard</h1>
    
    <?php if (isset($success)): ?>
        <div class="success-msg" style="margin-bottom: 2rem; background: #ecfdf5; color: #10b981; border-color: #34d399;"><i class="fa-solid fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; margin-bottom: 4rem;">
        <div style="background: var(--surface); padding: 2rem; border-radius: var(--radius-md); box-shadow: var(--shadow-sm); border-left: 4px solid var(--primary);">
            <div style="color: var(--text-muted); font-size: 0.9rem; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;">Total Users</div>
            <div style="font-size: 3rem; font-weight: bold; color: var(--secondary); margin-top: 0.5rem;"><?php echo $stat_users; ?></div>
        </div>
        <div style="background: var(--surface); padding: 2rem; border-radius: var(--radius-md); box-shadow: var(--shadow-sm); border-left: 4px solid #3b82f6;">
            <div style="color: var(--text-muted); font-size: 0.9rem; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;">Total Recipes</div>
            <div style="font-size: 3rem; font-weight: bold; color: var(--secondary); margin-top: 0.5rem;"><?php echo $stat_recipes; ?></div>
        </div>
        <div style="background: var(--surface); padding: 2rem; border-radius: var(--radius-md); box-shadow: var(--shadow-sm); border-left: 4px solid #10b981;">
            <div style="color: var(--text-muted); font-size: 0.9rem; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;">Total Comments</div>
            <div style="font-size: 3rem; font-weight: bold; color: var(--secondary); margin-top: 0.5rem;"><?php echo $stat_comments; ?></div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 3rem;">
        <!-- Recipes Table -->
        <div style="background: var(--surface); padding: 2rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-md);">
            <h3 style="margin-bottom: 1.5rem; color: var(--secondary); border-bottom: 2px solid var(--border); padding-bottom: 0.5rem;"><i class="fa-solid fa-utensils"></i> Content Feed (20)</h3>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border); color: var(--text-muted);">
                            <th style="padding: 1rem 0;">Title</th>
                            <th>Author</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_recipes as $r): ?>
                        <tr style="border-bottom: 1px dashed var(--border);">
                            <td style="padding: 1rem 0;">
                                <a href="recipe.php?id=<?php echo $r['id']; ?>" target="_blank" style="color: var(--primary); font-weight: 500; text-decoration: none;"><?php echo htmlspecialchars(substr($r['title'], 0, 30)); ?>...</a>
                            </td>
                            <td><?php echo htmlspecialchars($r['username']); ?></td>
                            <td style="text-align: right;">
                                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this recipe permanently?');" style="margin: 0;">
                                    <input type="hidden" name="recipe_id" value="<?php echo $r['id']; ?>">
                                    <button type="submit" name="delete_recipe" class="btn" style="padding: 0.3rem 0.6rem; font-size: 0.8rem; background: #fee2e2; color: #ef4444; border: 1px solid #fca5a5; border-radius: 4px;"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Users Table -->
        <div style="background: var(--surface); padding: 2rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-md);">
            <h3 style="margin-bottom: 1.5rem; color: var(--secondary); border-bottom: 2px solid var(--border); padding-bottom: 0.5rem;"><i class="fa-solid fa-users"></i> Platform Users (20)</h3>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border); color: var(--text-muted);">
                            <th style="padding: 1rem 0;">Account</th>
                            <th>Role</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_users as $u): ?>
                        <tr style="border-bottom: 1px dashed var(--border);">
                            <td style="padding: 1rem 0;">
                                <strong><?php echo htmlspecialchars($u['username']); ?></strong><br>
                                <span style="font-size: 0.8rem; color: var(--text-muted);"><?php echo htmlspecialchars($u['email']); ?></span>
                            </td>
                            <td>
                                <?php if($u['is_admin']): ?>
                                    <span style="background: var(--primary-light); color: var(--primary-dark); padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Admin</span>
                                <?php else: ?>
                                    <span style="background: var(--bg-color); color: var(--text-main); padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 500; text-transform: uppercase;">User</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <?php if($u['id'] != 1 && !$u['is_admin']): ?>
                                <form method="POST" onsubmit="return confirm('WARNING: This deletes the user and ALL their recipes/comments. Proceed?');" style="margin: 0;">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <button type="submit" name="delete_user" class="btn" style="padding: 0.3rem 0.6rem; font-size: 0.8rem; background: #fee2e2; color: #ef4444; border: 1px solid #fca5a5; border-radius: 4px;"><i class="fa-solid fa-ban"></i> Ban</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
