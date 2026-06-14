<?php
// note_detail.php
require_once __DIR__ . '/core/auth_check.php';
require_once __DIR__ . '/config/db.php';

$user_id = $_SESSION['user_id'];
$note_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$show_new_badge = isset($_GET['new']) && $_GET['new'] == '1';

if ($note_id <= 0) {
    header("Location: my_notes.php");
    exit;
}

// 1. Fetch note & verify ownership
$stmt = $conn->prepare("SELECT note_id, title, content, ai_status, created_at FROM study_notes WHERE note_id = ? AND user_id = ?");
$stmt->bind_param("ii", $note_id, $user_id);
$stmt->execute();
$note = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$note) {
    header("Location: my_notes.php");
    exit;
}

// 2. Fetch Stats
// Flashcard Count
$stmt = $conn->prepare("SELECT COUNT(*) as card_count FROM flashcards WHERE note_id = ?");
$stmt->bind_param("i", $note_id);
$stmt->execute();
$card_count = $stmt->get_result()->fetch_assoc()['card_count'] ?? 0;
$stmt->close();

// Question Count
$stmt = $conn->prepare("SELECT COUNT(*) as q_count FROM quiz_questions WHERE note_id = ?");
$stmt->bind_param("i", $note_id);
$stmt->execute();
$q_count = $stmt->get_result()->fetch_assoc()['q_count'] ?? 0;
$stmt->close();

// Quiz Attempts Count
$stmt = $conn->prepare("SELECT COUNT(*) as attempt_count FROM quiz_attempts WHERE note_id = ? AND user_id = ?");
$stmt->bind_param("ii", $note_id, $user_id);
$stmt->execute();
$attempt_count = $stmt->get_result()->fetch_assoc()['attempt_count'] ?? 0;
$stmt->close();

// 3. Fetch Previews (First 3 Flashcards & First 3 Questions)
// Flashcards
$stmt = $conn->prepare("SELECT term, definition FROM flashcards WHERE note_id = ? LIMIT 3");
$stmt->bind_param("i", $note_id);
$stmt->execute();
$preview_cards = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Questions
$stmt = $conn->prepare("SELECT question_text, option_a, option_b, option_c, option_d, correct_index FROM quiz_questions WHERE note_id = ? LIMIT 3");
$stmt->bind_param("i", $note_id);
$stmt->execute();
$preview_qs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($note['title']); ?> - Details</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
</head>
<body>
    <?php include 'components/background.php'; ?>
    <?php include 'components/navbar.php'; ?>

    <!-- Main Content -->
    <main class="container" style="margin-top: 40px;">
        <!-- Header row -->
        <div class="note-header-row">
            <a href="my_notes.php" class="back-link">← Back to My Notes</a>
            <div style="display: flex; align-items: center; gap: 15px; margin-top: 10px;">
                <h1 style="margin: 0;"><?php echo htmlspecialchars($note['title']); ?></h1>
                <?php if ($show_new_badge): ?>
                    <span class="badge badge-ready" style="font-size: 0.9rem; padding: 6px 12px; background-color: var(--accent-color); color: var(--primary-foreground);">✨ NEWLY GENERATED</span>
                <?php endif; ?>
            </div>
            <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">
                Submitted on <?php echo date('F d, Y \a\t h:i A', strtotime($note['created_at'])); ?>
            </p>
        </div>

        <!-- Stats Row -->
        <div class="note-stats-row">
            <div class="note-stat-item">
                <div class="note-stat-val"><?php echo $card_count; ?></div>
                <div class="note-stat-lbl">Flashcards Generated</div>
            </div>
            <div class="note-stat-item">
                <div class="note-stat-val"><?php echo $q_count; ?></div>
                <div class="note-stat-lbl">Quiz Questions</div>
            </div>
            <div class="note-stat-item">
                <div class="note-stat-val"><?php echo $attempt_count; ?></div>
                <div class="note-stat-lbl">Quiz Attempts Taken</div>
            </div>
        </div>

        <!-- Action Row -->
        <?php if ($note['ai_status'] === 'done'): ?>
            <div class="actions-row">
                <a href="flashcards.php?note_id=<?php echo $note_id; ?>" class="btn btn-primary" style="background-color: transparent; border: 1px solid var(--accent-color); color: var(--accent-color);">
                    📚 Study Flashcards
                </a>
                <a href="quiz.php?note_id=<?php echo $note_id; ?>" class="btn btn-primary">
                    🧠 Start Quiz Practice
                </a>
            </div>
        <?php elseif ($note['ai_status'] === 'pending'): ?>
            <div class="card alert alert-info" style="margin-bottom: 30px;">
                <span>🟡</span> This note is currently queued for AI processing. Refresh the page shortly.
            </div>
        <?php else: ?>
            <div class="card alert alert-danger" style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <span>❌</span> AI processing failed for this note. You can try deleting and resubmitting it.
                </div>
            </div>
        <?php endif; ?>

        <!-- Collapsible Notes content panel -->
        <div class="collapsible-panel">
            <div class="collapsible-trigger" id="notesTrigger">
                <span>📄 View Raw Lecture Text</span>
                <span id="triggerIcon">▼</span>
            </div>
            <div class="collapsible-content" id="notesContent" style="display: none;">
                <?php echo htmlspecialchars($note['content']); ?>
            </div>
        </div>

        <?php if ($note['ai_status'] === 'done'): ?>
            <!-- Previews Block -->
            <div class="dashboard-grid" style="margin-top: 30px;">
                <!-- Flashcards Preview -->
                <div class="card">
                    <h3 style="margin-bottom: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">📚 Flashcard Deck Preview (First 3)</h3>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php foreach ($preview_cards as $idx => $card): ?>
                            <div style="padding: 10px 15px; background: rgba(255,255,255,0.02); border: 1px solid var(--border-color); border-radius: 6px;">
                                <strong style="color: var(--accent-color); font-size: 0.9rem;">Card <?php echo $idx + 1; ?>: <?php echo htmlspecialchars($card['term']); ?></strong>
                                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 4px;"><?php echo htmlspecialchars($card['definition']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Questions Preview -->
                <div class="card">
                    <h3 style="margin-bottom: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">🧠 Quiz Preview (First 3 Questions)</h3>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php foreach ($preview_qs as $idx => $q): ?>
                            <div style="padding: 10px 15px; background: rgba(255,255,255,0.02); border: 1px solid var(--border-color); border-radius: 6px;">
                                <strong style="font-size: 0.9rem; color: var(--text-heading); display: block; margin-bottom: 4px;"><?php echo $idx + 1; ?>. <?php echo htmlspecialchars($q['question_text']); ?></strong>
                                <ul style="list-style: none; font-size: 0.8rem; color: var(--text-muted); display: grid; grid-template-columns: 1fr 1fr; gap: 4px; margin-top: 8px;">
                                    <li>A: <?php echo htmlspecialchars($q['option_a']); ?></li>
                                    <li>B: <?php echo htmlspecialchars($q['option_b']); ?></li>
                                    <li>C: <?php echo htmlspecialchars($q['option_c']); ?></li>
                                    <li>D: <?php echo htmlspecialchars($q['option_d']); ?></li>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Delete CTA at bottom -->
        <div style="margin-top: 40px; text-align: center; border-top: 1px solid var(--border-color); padding-top: 30px;">
            <button type="button" class="btn btn-danger" id="deleteBtn" style="border-radius: var(--radius-sm);">🗑️ Delete This Study Note Set</button>
        </div>
    </main>

    <!-- Delete Modal -->
    <div class="modal" id="deleteModal">
        <div class="modal-backdrop" id="modalBackdrop"></div>
        <div class="modal-card">
            <h3 class="modal-title">Delete Study Note?</h3>
            <div class="modal-body">
                Are you sure you want to delete <strong><?php echo htmlspecialchars($note['title']); ?></strong>? <br>
                <span style="color: var(--danger-color); font-size: 0.9rem; display: block; margin-top: 10px;">
                    ⚠️ This action is permanent and will delete all associated AI flashcards, quiz questions, and score records.
                </span>
            </div>
            <div class="modal-footer">
                <form action="core/delete_note.php" method="POST">
                    <input type="hidden" name="note_id" value="<?php echo $note_id; ?>">
                    <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
                    <button type="submit" class="btn btn-danger" style="background-color: var(--danger-color); color: white;">Delete Permanently</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Page JS logic -->
    <script>
        // Collapsible trigger
        const notesTrigger = document.getElementById('notesTrigger');
        const notesContent = document.getElementById('notesContent');
        const triggerIcon = document.getElementById('triggerIcon');

        notesTrigger.addEventListener('click', () => {
            if (notesContent.style.display === 'none') {
                notesContent.style.display = 'block';
                triggerIcon.textContent = '▲';
            } else {
                notesContent.style.display = 'none';
                triggerIcon.textContent = '▼';
            }
        });

        // Delete Modal triggers
        const deleteBtn = document.getElementById('deleteBtn');
        const deleteModal = document.getElementById('deleteModal');
        const cancelBtn = document.getElementById('cancelBtn');
        const modalBackdrop = document.getElementById('modalBackdrop');

        deleteBtn.addEventListener('click', () => {
            deleteModal.classList.add('active');
        });

        function hideModal() {
            deleteModal.classList.remove('active');
        }

        cancelBtn.addEventListener('click', hideModal);
        modalBackdrop.addEventListener('click', hideModal);
    </script>
    <style>
        .text-accent {
            color: var(--accent-color) !important;
            font-weight: bold;
        }
    </style>
</body>
</html>
