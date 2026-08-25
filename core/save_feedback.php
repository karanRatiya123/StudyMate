<?php
// core/save_feedback.php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

// Support JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    // Fallback to $_POST
    $input = $_POST;
}

$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
$phone = trim($input['phone'] ?? '');
$message = trim($input['message'] ?? '');
$user_id = $_SESSION['user_id'] ?? null;

if (empty($name) || empty($email) || empty($phone) || empty($message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'All fields are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid email address.']);
    exit;
}

if (!preg_match('/^\d{10}$/', $phone)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Phone number must be exactly 10 digits.']);
    exit;
}

$sql = "INSERT INTO feedbacks (user_id, name, email, phone, message, status) VALUES (?, ?, ?, ?, ?, 'Pending')";
$ok = db_execute($conn, $sql, 'issss', [$user_id, $name, $email, $phone, $message]);

if ($ok) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to save feedback to the database.']);
}
