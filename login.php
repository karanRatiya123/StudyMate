<?php
// login.php
session_start();
require_once __DIR__ . '/config/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $home = (($_SESSION['role'] ?? '') === 'admin') ? 'admin/index.php' : 'dashboard.php';
    header("Location: $home");
    exit;
}

$error = '';
$success = '';

// Handle logout message
if (isset($_GET['msg']) && $_GET['msg'] === 'logged_out') {
    $success = "You have been successfully logged out.";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate inputs
    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Query user from database
        $stmt = $conn->prepare("SELECT user_id, name, password, role FROM users WHERE email = ?");
        if ($stmt === false) {
            $error = "Login temporarily unavailable. Please try again later.";
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows === 1) {
                $user = $result->fetch_assoc();

                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Success! Set session
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['role'] = ($user['role'] ?? 'user') === 'admin' ? 'admin' : 'user';

                    // Prevent session fixation
                    session_regenerate_id(true);

                    $home = $_SESSION['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php';
                    header("Location: $home");
                    exit;
                } else {
                    $error = "Invalid email or password.";
                }
            } else {
                $error = "Invalid email or password.";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AI Study Notes & Quiz Generator</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
</head>
<body style="position: relative;">
    <?php include 'components/background.php'; ?>

    <!-- Theme Toggle Button -->
    <button id="themeToggle" class="btn btn-icon btn-sm" style="position: absolute; top: 20px; right: 20px; z-index: 100;">🌙</button>

    <div class="container-sm">
        <div class="card auth-card">
            <div class="auth-header">
                <div class="brand">
                    <img src="assets/img/logo.png" alt="Logo" class="navbar-logo-img">
                    <span>AI Study Notes</span>
                </div>
                <p style="color: var(--text-muted); margin-top: 10px;">Sign in to access your study desk</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span>⚠️</span> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <span>✅</span> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" autocomplete="off">
                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="name@domain.com" required value="<?php echo htmlspecialchars($email ?? ''); ?>">
                </div>

                <div class="form-group" style="position: relative;">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                    <button type="button" id="togglePassword" style="position: absolute; right: 12px; bottom: 8px; background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 0.9rem;">Show</button>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">Login</button>
            </form>

            <div class="auth-footer">
                Don't have an account? <a href="register.php">Sign up</a>
            </div>
            <div style="text-align: center; margin-top: 12px;">
    <a href="admin/login.php"
       style="color: var(--primary); text-decoration: none; font-weight: 600;">
        🔐 Admin Login
    </a>
</div>
        </div>
    </div>

    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');

        togglePassword.addEventListener('click', function (e) {
            // toggle the type attribute
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            // toggle the button text
            this.textContent = type === 'password' ? 'Show' : 'Hide';
        });
    </script>
</body>
</html>