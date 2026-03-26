<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

if (!$token) {
    header("Location: login.php");
    exit;
}

// Verify token
$stmt = mysqli_prepare($conn, "SELECT id, username FROM users WHERE reset_token = ? AND reset_expires > NOW()");
mysqli_stmt_bind_param($stmt, "s", $token);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$user) {
    $error = "This recovery link is invalid or has expired.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $pass1 = $_POST['new_password'] ?? '';
    $pass2 = $_POST['confirm_password'] ?? '';
    
    if (strlen($pass1) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($pass1 !== $pass2) {
        $error = "Passwords do not match.";
    } else {
        $hash = password_hash($pass1, PASSWORD_DEFAULT);
        $uStmt = mysqli_prepare($conn, "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        mysqli_stmt_bind_param($uStmt, "si", $hash, $user['id']);
        if (mysqli_stmt_execute($uStmt)) {
            $success = "Your password has been successfully reset. You can now log in securely.";
        } else {
            $error = "Database update failed.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="animated delay-1" style="max-width: 500px; margin: 4rem auto; padding: 2.5rem; background: var(--surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-md); border-top: 4px solid var(--primary);">
    <h2 style="font-family: var(--font-serif); color: var(--secondary); margin-bottom: 0.5rem; text-align: center;"><i class="fa-solid fa-lock-open" style="color: var(--primary);"></i> Reset Password</h2>
    
    <?php if ($error): ?>
        <div class="error-msg"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
        <div style="text-align: center; margin-top: 1.5rem;">
            <a href="forgot_password.php" style="color: var(--primary); text-decoration: none;">Request a new link</a>
        </div>
    <?php elseif ($success): ?>
        <div class="success-msg" style="background: #ecfdf5; color: #10b981; border-color: #34d399;"><i class="fa-solid fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
        <div style="text-align: center; margin-top: 2rem;">
            <a href="login.php" class="btn btn-primary" style="display: inline-flex; justify-content: center; padding: 0.8rem 2rem;"><i class="fa-solid fa-right-to-bracket" style="margin-right: 0.5rem;"></i> Proceed to Login</a>
        </div>
    <?php else: ?>
        <p style="text-align: center; color: var(--text-muted); margin-bottom: 2rem;">Securely enter your new password below for account <strong><?php echo htmlspecialchars($user['username']); ?></strong>.</p>
        <form method="POST" action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>">
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label for="new_password" style="font-weight: 500; display: block; margin-bottom: 0.5rem; color: var(--text-main);">New Password</label>
                <input type="password" id="new_password" name="new_password" required minlength="6" style="width: 100%; padding: 0.9rem 1rem; border: 1px solid var(--border); border-radius: var(--radius-md); font-family: inherit; font-size: 1rem; outline: none; background: var(--bg-color);">
            </div>
            <div class="form-group" style="margin-bottom: 2rem;">
                <label for="confirm_password" style="font-weight: 500; display: block; margin-bottom: 0.5rem; color: var(--text-main);">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="6" style="width: 100%; padding: 0.9rem 1rem; border: 1px solid var(--border); border-radius: var(--radius-md); font-family: inherit; font-size: 1rem; outline: none; background: var(--bg-color);">
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; font-size: 1.1rem; padding: 0.9rem;"><i class="fa-solid fa-save"></i> Save & Confirm</button>
        </form>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
