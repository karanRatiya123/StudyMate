<?php
// process_note.php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/api_helper.php';

// Route Guard: POS only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: submit_notes.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$title = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');

// Validation
if (empty($title) || empty($content)) {
    header("Location: ../submit_notes.php?error=empty_fields");
    exit;
}

// 1. Insert study note as 'pending'
$ai_status = 'pending';
$note_id = db_execute_insert(
    $conn,
    "INSERT INTO study_notes (user_id, title, content, ai_status) VALUES (?, ?, ?, ?)",
    "isss",
    [$user_id, $title, $content, $ai_status]
);

if ($note_id === 0) {
    header("Location: ../submit_notes.php?error=db_error");
    exit;
}

// 2. Call Gemini API to generate questions and flashcards
$ai_data = generate_quiz_content($content);

if ($ai_data === false) {
    // Mark status as failed in database
    db_execute($conn, "UPDATE study_notes SET ai_status = ? WHERE note_id = ?", "si", ['failed', $note_id]);
    header("Location: ../submit_notes.php?error=ai_failed");
    exit;
}

// 3. Process and insert AI-generated Flashcards
if (isset($ai_data['flashcards']) && is_array($ai_data['flashcards'])) {
    foreach ($ai_data['flashcards'] as $card) {
        $term = trim($card['term'] ?? '');
        $definition = trim($card['definition'] ?? '');

        if (!empty($term) && !empty($definition)) {
            db_execute($conn, "INSERT INTO flashcards (note_id, term, definition) VALUES (?, ?, ?)", "iss", [$note_id, $term, $definition]);
        }
    }
}

// 4. Process and insert AI-generated Questions
if (isset($ai_data['questions']) && is_array($ai_data['questions'])) {
    foreach ($ai_data['questions'] as $q) {
        $q_text = trim($q['question'] ?? '');
        $opts = $q['options'] ?? [];
        $correct_idx = isset($q['correct_index']) ? (int)$q['correct_index'] : 0;

        // Ensure we have a valid question and exactly 4 options
        if (!empty($q_text) && count($opts) >= 4) {
            $opt_a = trim($opts[0] ?? '');
            $opt_b = trim($opts[1] ?? '');
            $opt_c = trim($opts[2] ?? '');
            $opt_d = trim($opts[3] ?? '');

            db_execute($conn,
                "INSERT INTO quiz_questions (note_id, question_text, option_a, option_b, option_c, option_d, correct_index) VALUES (?, ?, ?, ?, ?, ?, ?)",
                "isssssi",
                [$note_id, $q_text, $opt_a, $opt_b, $opt_c, $opt_d, $correct_idx]
            );
        }
    }
}

// 5. Update study notes status to 'done'
db_execute($conn, "UPDATE study_notes SET ai_status = ? WHERE note_id = ?", "si", ['done', $note_id]);

// Redirect to note detail page with success flag
header("Location: ../note_detail.php?id=" . $note_id . "&new=1");
exit;
exit;
