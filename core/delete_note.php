<?php
// delete_note.php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note_id = isset($_POST['note_id']) ? (int)$_POST['note_id'] : 0;
    $user_id = $_SESSION['user_id'];

    if ($note_id > 0) {
        // Double-check ownership before deleting
        $stmt = $conn->prepare("DELETE FROM study_notes WHERE note_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $note_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }
}

header("Location: ../my_notes.php");
exit;
