<?php
// register.php
session_start();
require_once __DIR__ . '/config/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $home = (($_SESSION['role'] ?? '') === 'admin') ? 'admin/index.php' : 'dashboard.php';
    header("Location: $home");
    exit;
}

$error = '';
$name = '';
$email = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate inputs
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if email already exists
        $existing = db_fetch_one($conn, "SELECT user_id FROM users WHERE email = ?", "s", [$email]);

        if ($existing) {
            $error = "This email is already registered.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user
            $new_user_id = db_execute_insert(
                $conn,
                "INSERT INTO users (name, email, password) VALUES (?, ?, ?)",
                "sss",
                [$name, $email, $hashed_password]
            );

            if ($new_user_id > 0) {
                // Success! Auto-login the new user
                $_SESSION['user_id'] = $new_user_id;
                $_SESSION['name'] = $name;
                $_SESSION['role'] = 'user';

                // Regenerate session ID to prevent fixation
                session_regenerate_id(true);

                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Registration failed. Please try again later.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - AI Study Notes & Quiz Generator</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
</head>
<body style="position: relative;">
    <?php include 'components/background.php'; ?>

    <!-- Theme Toggle Button -->
    <button id="themeToggle" class="btn btn-icon btn-sm" style="position: absolute; top: 20px; right: 20px; z-index: 100;">🌙</button>

    <div class="container-sm">
        <div class="card auth-card" style="margin-top: 40px;">
            <div class="auth-header">
                <div class="brand">
                    <img src="assets/img/logo.png" alt="Logo" class="navbar-logo-img">
                    <span>AI Study Notes</span>
                </div>
                <p style="color: var(--text-muted); margin-top: 10px;">Create a new account to get started</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span>⚠️</span> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST" autocomplete="off">
                <div class="form-group">
                    <label for="name" class="form-label">Full Name</label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="John Doe" required value="<?php echo htmlspecialchars($name); ?>">
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="john@example.com" required value="<?php echo htmlspecialchars($email); ?>">
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password (Min. 8 characters)</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">Create Account</button>
            </form>

            <div class="auth-footer">
                Already have an account? <a href="login.php">Login</a>
            </div>
        </div>
    </div>
</body>
</html>
