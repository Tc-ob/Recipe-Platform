<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($stmt, "ss", $username, $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_fetch_assoc($result)) {
            $error = "Username or email already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            if ($stmt && mysqli_stmt_bind_param($stmt, "sss", $username, $email, $hash) && mysqli_stmt_execute($stmt)) {
                $userId = mysqli_insert_id($conn);
                loginUser(['id' => $userId, 'username' => $username]);
                header("Location: index.php");
                exit;
            } else {
                $error = "Could not register user.";
            }
        }
    }
}
require_once 'includes/header.php';
?>

<div class="form-card animated delay-1">
    <h2 class="text-center mb-1"><i class="fa-solid fa-user-plus" style="color: var(--primary);"></i> Create an Account</h2>
    <p class="text-center text-muted mb-1">Join Plateful to share your recipes and save favorites.</p>
    
    <?php if ($error): ?>
        <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="signup.php">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">Sign Up</button>
    </form>
    
    <p class="text-center mt-2" style="font-size: 0.95rem;">
        Already have an account? <a href="login.php">Log in here</a>.
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>
