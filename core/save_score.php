<?php
// save_score.php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

// Parse JSON request body
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
    exit;
}

$user_id = $_SESSION['user_id'];
$note_id = isset($data['note_id']) ? (int)$data['note_id'] : 0;
$score = isset($data['score']) ? (int)$data['score'] : -1;
$total = isset($data['total']) ? (int)$data['total'] : 0;

// Validate parameters
if ($note_id <= 0 || $score < 0 || $total <= 0 || $score > $total) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters supplied']);
    exit;
}

// Verify that the note exists and belongs to the logged-in user
$note = db_fetch_one($conn, "SELECT note_id FROM study_notes WHERE note_id = ? AND user_id = ?", "ii", [$note_id, $user_id]);

if (!$note) {
    echo json_encode(['success' => false, 'error' => 'Access Denied or note not found']);
    exit;
}

// Insert attempt record
$ok = db_execute($conn, "INSERT INTO quiz_attempts (user_id, note_id, score, total) VALUES (?, ?, ?, ?)", "iiii", [$user_id, $note_id, $score, $total]);

if ($ok) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to save score to database']);
}
exit;
