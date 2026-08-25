<?php
// admin/quizzes.php
require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$q = trim($_GET['q'] ?? '');
$view_user_id = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;

// Resolve the user being drilled into (if any)
$view_user = null;
if ($view_user_id > 0) {
    $view_user = db_fetch_one(
        $conn,
        "SELECT user_id, name, email FROM users WHERE user_id = ?",
        'i',
        [$view_user_id]
    );
}

if ($view_user) {
    // Single-user view: that user's quizzes
    $sql = "SELECT n.note_id, n.title, COUNT(q.question_id) AS num_questions, u.name AS user_name, u.email, MIN(q.created_at) AS created_at
              FROM quiz_questions q
              JOIN study_notes n ON n.note_id = q.note_id
              JOIN users u ON u.user_id = n.user_id
             WHERE n.user_id = ?";
    $types = 'i';
    $params = [$view_user_id];
    if ($q !== '') {
        $sql .= " AND (n.title LIKE ? OR u.name LIKE ?)";
        $types .= 'ss';
        array_push($params, "%$q%", "%$q%");
    }
    $quizzes = db_fetch_all($conn, $sql, $types, $params);
    if (!empty($quizzes)) {
        $note_ids = array_column($quizzes, 'note_id');
        if ($note_ids) {
            $in_clause = implode(',', array_map('intval', $note_ids));
            $questions_raw = db_fetch_all(
                $conn,
                "SELECT question_id, note_id, question_text, option_a, option_b, option_c, option_d, correct_index 
                   FROM quiz_questions 
                  WHERE note_id IN ($in_clause) 
                  ORDER BY question_id ASC",
                '',
                []
            );
            $questions_by_note = [];
            foreach ($questions_raw as $q_row) {
                $questions_by_note[$q_row['note_id']][] = $q_row;
            }
            foreach ($quizzes as &$quiz) {
                $quiz['questions_json'] = json_encode($questions_by_note[$quiz['note_id']] ?? []);
            }
            unset($quiz);
        }
    }
} else {
    // Folder view: one folder per user.
    $quizzes = null;
    $sql = "SELECT u.user_id, u.name, u.email, COUNT(DISTINCT q.note_id) AS count
              FROM users u
              LEFT JOIN study_notes n ON n.user_id = u.user_id
              LEFT JOIN quiz_questions q ON q.note_id = n.note_id";
    $types = '';
    $params = [];
    $where_clauses = [];
    if ($q !== '') {
        $where_clauses[] = "(n.title LIKE ? OR u.name LIKE ?)";
        $types .= 'ss';
        array_push($params, "%$q%", "%$q%");
    }
    if ($where_clauses) {
        $sql .= " WHERE " . implode(" AND ", $where_clauses);
    }
    $sql .= " GROUP BY u.user_id, u.name, u.email
              ORDER BY u.name ASC
              LIMIT 200";
    $folders = db_fetch_all($conn, $sql, $types, $params);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quizzes — Admin</title>
    <link rel="stylesheet" href="assets/admin.css?v=<?php echo filemtime(__DIR__ . '/assets/admin.css'); ?>">
</head>
<body>
<div class="admin-shell">
    <?php $active = 'quizzes'; include __DIR__ . '/components/sidebar.php'; ?>
    <main class="admin-main">
        <div class="breadcrumb-container">
            <a class="breadcrumb-item" href="quizzes.php">Quizzes</a>
            <?php if ($view_user): ?>
                <span class="breadcrumb-separator">></span>
                <span class="breadcrumb-item active"><?php echo htmlspecialchars($view_user['name']); ?></span>
            <?php endif; ?>
        </div>
        <div class="admin-header">
            <div class="welcome-title">
                <h1><?php echo $view_user ? htmlspecialchars($view_user['name']) . "'s Quizzes" : 'Quizzes'; ?></h1>
                <p><?php echo $view_user
                        ? 'Manage AI-generated quizzes from this user\'s study materials.'
                        : 'Manage AI-generated quizzes and question banks.'; ?></p>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($flash['msg']); ?>
            </div>
        <?php endif; ?>

        <form class="toolbar" method="get">
            <?php if ($view_user): ?>
                <input type="hidden" name="user_id" value="<?php echo (int) $view_user['user_id']; ?>">
            <?php endif; ?>
            <input class="search" type="search" name="q" placeholder="<?php echo $view_user ? 'Search quizzes…' : 'Search quiz name, owner…'; ?>" value="<?php echo htmlspecialchars($q); ?>">
            <button class="btn">Filter</button>
            <a class="btn secondary" href="<?php echo $view_user ? 'quizzes.php?user_id=' . (int) $view_user['user_id'] : 'quizzes.php'; ?>">Reset</a>
        </form>

        <?php if ($view_user): ?>
            <div class="folder-user-header">
                <div class="folder-user-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                    </svg>
                </div>
                <div class="folder-user-meta">
                    <div class="folder-user-name"><?php echo htmlspecialchars($view_user['name']); ?></div>
                    <div class="folder-user-email"><?php echo htmlspecialchars($view_user['email']); ?></div>
                </div>
                <a class="back-link" href="quizzes.php">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                    </svg>
                    All folders
                </a>
            </div>
        <?php endif; ?>

        <?php if ($view_user): ?>
        <div class="card">
            <table class="data">
                <thead>
                    <tr>
                        <th>Note ID</th>
                        <th>Quiz Name (Study Material)</th>
                        <th>Questions</th>
                        <th>Generated On</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($quizzes)): ?>
                    <tr><td colspan="5" class="muted">No quizzes generated yet.</td></tr>
                <?php else: foreach ($quizzes as $quiz): ?>
                    <tr>
                        <td>#<?php echo (int) $quiz['note_id']; ?></td>
                        <td style="font-weight:600;"><?php echo htmlspecialchars($quiz['title']); ?></td>
                        <td><span class="pill pill-admin"><?php echo (int) $quiz['num_questions']; ?> Questions</span></td>
                        <td class="muted"><?php echo date('M j, Y', strtotime($quiz['created_at'])); ?></td>
                        <td style="text-align:right;">
                            <button type="button" class="btn secondary sm" 
                                    data-note-id="<?php echo (int) $quiz['note_id']; ?>"
                                    data-title="<?php echo htmlspecialchars($quiz['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-owner-name="<?php echo htmlspecialchars($quiz['user_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-owner-email="<?php echo htmlspecialchars($quiz['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-created="<?php echo date('M j, Y', strtotime($quiz['created_at'])); ?>"
                                    data-num-questions="<?php echo (int) $quiz['num_questions']; ?>"
                                    data-questions="<?php echo htmlspecialchars($quiz['questions_json'] ?? '[]', ENT_QUOTES, 'UTF-8'); ?>"
                                    onclick="openViewQuizModal(this)">View Quiz</button>
                            <form method="post" action="../core/admin_actions.php" style="display:inline;" onsubmit="return confirm('Delete this quiz and all its questions/attempts?');">
                                <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                                <input type="hidden" name="action" value="delete_quiz">
                                <input type="hidden" name="note_id" value="<?php echo (int) $quiz['note_id']; ?>">
                                <input type="hidden" name="redirect" value="admin/quizzes.php?user_id=<?php echo (int) $view_user['user_id']; ?>">
                                <button class="btn danger sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php else:
            $folder_page = 'quizzes.php';
            $folder_label_singular = 'quiz';
            $folder_label_plural = 'quizzes';
            $folder_icon_type = 'quiz';
            $folder_empty_text = $q !== ''
                ? 'No user folders match the current search.'
                : 'No quizzes yet. Folders appear automatically once a user generates quizzes.';
            include __DIR__ . '/components/folder_view.php';
        endif; ?>
    </main>
</div>

<!-- Modal: View Quiz Details & Questions -->
<div id="view-quiz-modal" class="modal-overlay" onclick="closeViewQuizModal(event)">
    <div class="modal-card" style="max-width: 720px; width: 90%;">
        <div class="modal-header">
            <div>
                <h3 id="modal-quiz-title" style="word-break: break-word;">Quiz Details</h3>
                <span id="modal-quiz-id" class="muted" style="font-size: 0.85rem; font-weight: 500;"></span>
            </div>
            <button class="modal-close-btn" onclick="closeViewQuizModal(event, true)">&times;</button>
        </div>
        
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <!-- Meta Bar -->
            <div style="display: flex; justify-content: space-between; align-items: center; background: var(--bg-elevated); padding: 12px 16px; border-radius: 8px; border: 1px solid var(--border); flex-wrap: wrap; gap: 10px;">
                <div>
                    <div id="modal-quiz-owner" style="font-weight: 600; color: var(--text-primary); font-size: 0.9rem;"></div>
                    <div id="modal-quiz-email" style="font-size: 0.8rem; color: var(--text-secondary);"></div>
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span id="modal-quiz-count" class="pill pill-admin">0 Questions</span>
                    <span id="modal-quiz-created" class="muted" style="font-size: 0.82rem;"></span>
                </div>
            </div>

            <!-- Question Bank List -->
            <div>
                <label style="display: block; margin-bottom: 8px; font-size: 0.85rem; font-weight: 600; color: var(--text-secondary);">QUIZ QUESTION BANK</label>
                <div id="modal-quiz-questions-list" style="max-height: 380px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; padding-right: 4px;">
                </div>
            </div>
        </div>

        <div style="margin-top: 20px; text-align: right;">
            <button type="button" class="btn secondary" onclick="closeViewQuizModal(event, true)">Close</button>
        </div>
    </div>
</div>

<script>
const viewQuizModal = document.getElementById('view-quiz-modal');

function openViewQuizModal(btn) {
    const noteId = btn.getAttribute('data-note-id');
    const title = btn.getAttribute('data-title');
    const ownerName = btn.getAttribute('data-owner-name');
    const ownerEmail = btn.getAttribute('data-owner-email');
    const created = btn.getAttribute('data-created');
    const numQuestions = btn.getAttribute('data-num-questions');
    let questions = [];
    try {
        questions = JSON.parse(btn.getAttribute('data-questions') || '[]');
    } catch(e) {
        questions = [];
    }

    document.getElementById('modal-quiz-title').textContent = title || 'Quiz Details';
    document.getElementById('modal-quiz-id').textContent = '#Note ID: ' + noteId;
    document.getElementById('modal-quiz-owner').textContent = ownerName || '';
    document.getElementById('modal-quiz-email').textContent = ownerEmail || '';
    document.getElementById('modal-quiz-created').textContent = created || '';
    document.getElementById('modal-quiz-count').textContent = numQuestions + ' Questions';

    const listContainer = document.getElementById('modal-quiz-questions-list');
    listContainer.innerHTML = '';

    if (questions.length === 0) {
        listContainer.innerHTML = '<div class="muted" style="padding: 20px; text-align: center;">No questions found for this quiz.</div>';
    } else {
        const optionLabels = ['A', 'B', 'C', 'D'];
        questions.forEach((q, idx) => {
            const card = document.createElement('div');
            card.style.cssText = 'background: var(--bg-elevated); border: 1px solid var(--border); border-radius: 8px; padding: 14px 16px;';
            
            const qTitle = document.createElement('div');
            qTitle.style.cssText = 'font-weight: 600; color: var(--text-primary); font-size: 0.92rem; margin-bottom: 10px; display: flex; gap: 8px;';
            qTitle.innerHTML = `<span style="color: var(--primary); font-weight:700;">Q${idx + 1}.</span> <span>${escapeHtml(q.question_text)}</span>`;
            card.appendChild(qTitle);

            const optionsGrid = document.createElement('div');
            optionsGrid.style.cssText = 'display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 0.85rem;';

            const opts = [q.option_a, q.option_b, q.option_c, q.option_d];
            const correctIdx = parseInt(q.correct_index, 10);

            opts.forEach((optText, oIdx) => {
                const isCorrect = (oIdx === correctIdx);
                const optDiv = document.createElement('div');
                if (isCorrect) {
                    optDiv.style.cssText = 'padding: 8px 10px; border-radius: 6px; background: rgba(103, 125, 106, 0.25); border: 1px solid var(--success); color: #82a884; font-weight: 600; display: flex; justify-content: space-between; align-items: center;';
                    optDiv.innerHTML = `<span><strong style="color: var(--success); margin-right: 6px;">${optionLabels[oIdx]}.</strong> ${escapeHtml(optText)}</span> <span style="font-size:0.75rem; background: var(--success); color: #fff; padding: 2px 6px; border-radius: 4px;">✓ Correct</span>`;
                } else {
                    optDiv.style.cssText = 'padding: 8px 10px; border-radius: 6px; background: var(--bg-card); border: 1px solid var(--border); color: var(--text-secondary);';
                    optDiv.innerHTML = `<strong style="margin-right: 6px; color: var(--text-primary);">${optionLabels[oIdx]}.</strong> ${escapeHtml(optText)}`;
                }
                optionsGrid.appendChild(optDiv);
            });

            card.appendChild(optionsGrid);
            listContainer.appendChild(card);
        });
    }

    viewQuizModal.classList.add('active');
}

function closeViewQuizModal(e, force = false) {
    if (force || e.target === viewQuizModal) {
        viewQuizModal.classList.remove('active');
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}
</script>
</body>
</html>
