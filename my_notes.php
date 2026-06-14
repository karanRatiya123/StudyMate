<?php
// my_notes.php
require_once __DIR__ . '/core/auth_check.php';
require_once __DIR__ . '/config/db.php';

$user_id = $_SESSION['user_id'];

// Fetch all notes for this user
$stmt = $conn->prepare("SELECT note_id, title, ai_status, created_at FROM study_notes WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Study Notes - AI Study Notes</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
</head>
<body>
    <?php include 'components/background.php'; ?>
    <?php include 'components/navbar.php'; ?>

    <!-- Main Content -->
    <main class="container" style="margin-top: 40px;">
        <div class="section-header" style="margin-bottom: 25px;">
            <div>
                <h1>My Study Notes</h1>
                <p style="color: var(--text-muted); margin-top: 5px;">Manage your study sets, review flashcards, or test your knowledge.</p>
            </div>
            <a href="submit_notes.php" class="btn btn-primary">+ Submit New Notes</a>
        </div>

        <?php if (empty($notes)): ?>
            <div class="card empty-state" style="padding: 60px 20px;">
                <div class="empty-icon">📚</div>
                <h2>No study notes found</h2>
                <p style="color: var(--text-muted); margin: 10px 0 25px; max-width: 400px; margin-left: auto; margin-right: auto;">
                    You haven't uploaded any study materials yet. Submit your first note to generate AI flashcards and quizzes!
                </p>
                <a href="submit_notes.php" class="btn btn-primary">Create Your First Note</a>
            </div>
        <?php else: ?>
            <!-- Search & Filter Bar -->
            <div class="search-wrapper">
                <span class="search-icon">🔍</span>
                <input type="text" id="searchInput" class="form-control search-input" placeholder="Search by note title...">
            </div>

            <!-- Notes Grid -->
            <div class="notes-grid" id="notesGrid">
                <?php foreach ($notes as $note): ?>
                    <div class="card note-row-card note-card-item" data-title="<?php echo htmlspecialchars(strtolower($note['title'])); ?>">
                        <div class="note-info">
                            <h3 class="note-title-heading"><?php echo htmlspecialchars($note['title']); ?></h3>
                            <div class="note-meta">
                                <span>📅 <?php echo date('M d, Y', strtotime($note['created_at'])); ?></span>
                                <span>
                                    <?php if ($note['ai_status'] === 'pending'): ?>
                                        <span class="badge badge-pending">🟡 Pending</span>
                                    <?php elseif ($note['ai_status'] === 'done'): ?>
                                        <span class="badge badge-ready">✅ Ready</span>
                                    <?php else: ?>
                                        <span class="badge badge-failed">❌ Failed</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                        <div class="note-actions">
                            <a href="note_detail.php?id=<?php echo $note['note_id']; ?>" class="btn btn-secondary btn-sm">View Detail</a>
                            <?php if ($note['ai_status'] === 'done'): ?>
                                <a href="flashcards.php?note_id=<?php echo $note['note_id']; ?>" class="btn btn-secondary btn-sm">📚 Flashcards</a>
                                <a href="quiz.php?note_id=<?php echo $note['note_id']; ?>" class="btn btn-primary btn-sm">🧠 Take Quiz</a>
                            <?php endif; ?>
                            <button type="button" class="btn btn-danger btn-sm delete-btn" data-id="<?php echo $note['note_id']; ?>" data-title="<?php echo htmlspecialchars($note['title']); ?>">🗑️ Delete</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Delete Confirmation Modal -->
    <div class="modal" id="deleteModal">
        <div class="modal-backdrop" id="modalBackdrop"></div>
        <div class="modal-card">
            <h3 class="modal-title">Delete Study Note?</h3>
            <div class="modal-body">
                Are you sure you want to delete <strong id="deleteNoteTitle"></strong>? <br>
                <span style="color: var(--danger-color); font-size: 0.9rem; display: block; margin-top: 10px;">
                    ⚠️ This action is permanent and will delete all associated AI flashcards, quiz questions, and score records.
                </span>
            </div>
            <div class="modal-footer">
                <form id="deleteForm" action="core/delete_note.php" method="POST">
                    <input type="hidden" name="note_id" id="deleteNoteId">
                    <button type="button" class="btn btn-secondary" id="cancelBtn">Cancel</button>
                    <button type="submit" class="btn btn-danger" style="background-color: var(--danger-color); color: white;">Delete Permanently</button>
                </form>
            </div>
        </div>
    </div>

    <!-- JS search filter & modal handler -->
    <script>
        // Live search filter
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', () => {
                const filter = searchInput.value.toLowerCase().trim();
                const cards = document.querySelectorAll('.note-card-item');
                
                cards.forEach(card => {
                    const title = card.getAttribute('data-title');
                    if (title.includes(filter)) {
                        card.style.display = 'flex';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        }

        // Modal triggers
        const deleteButtons = document.querySelectorAll('.delete-btn');
        const deleteModal = document.getElementById('deleteModal');
        const deleteNoteTitle = document.getElementById('deleteNoteTitle');
        const deleteNoteId = document.getElementById('deleteNoteId');
        const cancelBtn = document.getElementById('cancelBtn');
        const modalBackdrop = document.getElementById('modalBackdrop');

        deleteButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const noteId = btn.getAttribute('data-id');
                const noteTitle = btn.getAttribute('data-title');
                
                deleteNoteId.value = noteId;
                deleteNoteTitle.textContent = noteTitle;
                deleteModal.classList.add('active');
            });
        });

        function hideModal() {
            deleteModal.classList.remove('active');
        }

        cancelBtn.addEventListener('click', hideModal);
        modalBackdrop.addEventListener('click', hideModal);
    </script>
</body>
</html>
