<?php
// auth_check.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    $redirect_path = file_exists('login.php') ? 'login.php' : '../login.php';
    header("Location: $redirect_path");
    exit;
}
