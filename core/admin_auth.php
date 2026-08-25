<?php
// core/admin_auth.php
// Guards admin/* pages. Must be included AFTER session_start + require db.php.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    // Not logged in -> send to login.
    $to = file_exists(__DIR__ . '/../login.php') ? '../login.php' : 'login.php';
    header("Location: $to");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    ?>
    <!doctype html>
    <html><head><title>403 Forbidden</title></head>
    <body style="font-family:system-ui;background:#1A1614;color:#F5F0E8;padding:60px;text-align:center;">
        <h1 style="color:#C41E1E;">403 — Admins only</h1>
        <p>You need an admin account to view this page.</p>
        <p><a href="../dashboard.php" style="color:#EACEAA;">← Back to dashboard</a></p>
    </body></html>
    <?php
    exit;
}
