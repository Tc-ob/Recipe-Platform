<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

$error = '';
$success = '';
$simulated_email_link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    $stmt = mysqli_prepare($conn, "SELECT id, username FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    // Always show generic success message to prevent email enumeration (security best practice)
    $success = "If an account with that email exists, a recovery link has been generated.";
    
    if ($user) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour
        
        $uStmt = mysqli_prepare($conn, "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
        mysqli_stmt_bind_param($uStmt, "ssi", $token, $expires, $user['id']);
        mysqli_stmt_execute($uStmt);
        
        // Simulating the email delivery block
        $simulated_email_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
    }
}

require_once 'includes/header.php';
?>

<div class="animated delay-1" style="max-width: 500px; margin: 4rem auto; padding: 2.5rem; background: var(--surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-md); border-top: 4px solid var(--primary);">
    <h2 style="font-family: var(--font-serif); color: var(--secondary); margin-bottom: 0.5rem; text-align: center;"><i class="fa-solid fa-key" style="color: var(--primary);"></i> Password Recovery</h2>
    <p style="text-align: center; color: var(--text-muted); margin-bottom: 2rem;">Enter your email to receive a password reset token.</p>
    
    <?php if ($error): ?>
        <div class="error-msg"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="success-msg" style="background: #ecfdf5; color: #10b981; border-color: #34d399;"><i class="fa-solid fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if ($simulated_email_link): ?>
        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: var(--radius-md); padding: 1.5rem; margin-bottom: 2rem; margin-top: 1rem; font-family: monospace;">
            <p style="color: #64748b; margin-bottom: 0.5rem; font-size: 0.85rem; font-family: sans-serif; font-weight: bold;">[SIMULATED EMAIL DELIVERY PLATFORM]</p>
            <p style="margin-bottom: 1rem;">Hello,</p>
            <p style="margin-bottom: 1rem; line-height: 1.6;">We received a request to reset your password. Click the link below to verify your account and choose a new password. This link expires in 1 hour.</p>
            <a href="<?php echo $simulated_email_link; ?>" style="color: var(--primary); word-break: break-all; font-weight: bold;"><?php echo $simulated_email_link; ?></a>
        </div>
    <?php endif; ?>

    <form method="POST" action="forgot_password.php">
        <div class="form-group" style="margin-bottom: 1.5rem;">
            <label for="email" style="font-weight: 500; display: block; margin-bottom: 0.5rem; color: var(--text-main);">Account Email Address</label>
            <input type="email" id="email" name="email" required placeholder="you@example.com" style="width: 100%; padding: 0.9rem 1rem; border: 1px solid var(--border); border-radius: var(--radius-md); font-family: inherit; font-size: 1rem; outline: none; background: var(--bg-color);">
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; font-size: 1.1rem; padding: 0.9rem;"><i class="fa-solid fa-envelope"></i> Send Recovery Link</button>
    </form>
    
    <div style="text-align: center; margin-top: 1.5rem;">
        <a href="login.php" style="color: var(--text-muted); font-size: 0.9rem; text-decoration: none; transition: color 0.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fa-solid fa-arrow-left"></i> Return to Login</a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
