<?php
// admin/ai_logs.php
require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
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
    // Single-user view: that user's AI generation log entries.
    $sql = "SELECT n.note_id, n.title, n.content, n.ai_status, n.created_at, u.name AS user_name, u.email,
                   (SELECT COUNT(*) FROM flashcards WHERE note_id = n.note_id) AS flashcard_count,
                   (SELECT COUNT(*) FROM quiz_questions WHERE note_id = n.note_id) AS quiz_count
              FROM study_notes n JOIN users u ON u.user_id = n.user_id
             WHERE n.user_id = ?";
    $types = 'i';
    $params = [$view_user_id];
    if ($q !== '') {
        $sql .= " AND (n.title LIKE ? OR u.name LIKE ?)";
        $types .= 'ss';
        array_push($params, "%$q%", "%$q%");
    }
    if (in_array($status, ['pending','done','failed'], true)) {
        $sql .= " AND n.ai_status = ?";
        $types .= 's';
        $params[] = $status;
    }
    $sql .= " ORDER BY n.created_at DESC LIMIT 200";
    $notes = db_fetch_all($conn, $sql, $types, $params);
} else {
    // Folder view: one folder per user.
    $notes = null;
    $sql = "SELECT u.user_id, u.name, u.email, COUNT(n.note_id) AS count
              FROM users u
              LEFT JOIN study_notes n ON n.user_id = u.user_id";
    $types = '';
    $params = [];
    $where_clauses = [];
    if ($q !== '') {
        $where_clauses[] = "(n.title LIKE ? OR u.name LIKE ?)";
        $types .= 'ss';
        array_push($params, "%$q%", "%$q%");
    }
    if (in_array($status, ['pending','done','failed'], true)) {
        $where_clauses[] = "n.ai_status = ?";
        $types .= 's';
        $params[] = $status;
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
    <title>AI Generation Logs — Admin</title>
    <link rel="stylesheet" href="assets/admin.css?v=<?php echo filemtime(__DIR__ . '/assets/admin.css'); ?>">
</head>
<body>
<div class="admin-shell">
    <?php $active = 'ai_logs'; include __DIR__ . '/components/sidebar.php'; ?>
    <main class="admin-main">
        <div class="breadcrumb-container">
            <a class="breadcrumb-item" href="ai_logs.php">AI Generation Logs</a>
            <?php if ($view_user): ?>
                <span class="breadcrumb-separator">></span>
                <span class="breadcrumb-item active"><?php echo htmlspecialchars($view_user['name']); ?></span>
            <?php endif; ?>
        </div>
        <div class="admin-header">
            <div class="welcome-title">
                <h1><?php echo $view_user ? htmlspecialchars($view_user['name']) . "'s AI Logs" : 'AI Generation Logs'; ?></h1>
                <p><?php echo $view_user
                        ? 'Monitor this user\'s AI notes, flashcards, and quizzes processing status.'
                        : 'Monitor the processing status of AI notes, flashcards, and quizzes.'; ?></p>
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
            <input class="search" type="search" name="q" placeholder="<?php echo $view_user ? 'Search title…' : 'Search title, owner…'; ?>" value="<?php echo htmlspecialchars($q); ?>">
            <select class="search" name="status">
                <option value="">All statuses</option>
                <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="done"    <?php echo $status === 'done'    ? 'selected' : ''; ?>>Done</option>
                <option value="failed"  <?php echo $status === 'failed'  ? 'selected' : ''; ?>>Failed</option>
            </select>
            <button class="btn">Filter</button>
            <a class="btn secondary" href="<?php echo $view_user ? 'ai_logs.php?user_id=' . (int) $view_user['user_id'] : 'ai_logs.php'; ?>">Reset</a>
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
                <a class="back-link" href="ai_logs.php">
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
                        <th>Log ID</th>
                        <th>Material Title</th>
                        <th>AI Status</th>
                        <th>Timestamp</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($notes)): ?>
                    <tr><td colspan="5" class="muted">No generation logs matching criteria.</td></tr>
                <?php else: foreach ($notes as $n): ?>
                    <tr>
                        <td>#<?php echo (int) $n['note_id']; ?></td>
                        <td style="font-weight: 600;"><?php echo htmlspecialchars($n['title']); ?></td>
                        <td>
                            <span class="pill pill-<?php echo htmlspecialchars($n['ai_status']); ?>">
                                <?php echo strtoupper(htmlspecialchars($n['ai_status'])); ?>
                            </span>
                        </td>
                        <td class="muted"><?php echo date('M j, Y h:i A', strtotime($n['created_at'])); ?></td>
                        <td style="text-align:right;">
                            <button type="button" class="btn secondary sm" 
                                    data-id="<?php echo (int) $n['note_id']; ?>"
                                    data-title="<?php echo htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-content="<?php echo htmlspecialchars($n['content'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    data-status="<?php echo htmlspecialchars($n['ai_status'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-created="<?php echo date('M j, Y h:i A', strtotime($n['created_at'])); ?>"
                                    data-owner-name="<?php echo htmlspecialchars($n['user_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-owner-email="<?php echo htmlspecialchars($n['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-flashcards="<?php echo (int) ($n['flashcard_count'] ?? 0); ?>"
                                    data-quizzes="<?php echo (int) ($n['quiz_count'] ?? 0); ?>"
                                    onclick="openViewLogModal(this)">View Result</button>
                            <form method="post" action="../core/admin_actions.php" style="display:inline;" onsubmit="return confirm('Delete this log entry and all associated data?');">
                                <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                                <input type="hidden" name="action" value="delete_note">
                                <input type="hidden" name="note_id" value="<?php echo (int) $n['note_id']; ?>">
                                <input type="hidden" name="redirect" value="admin/ai_logs.php?user_id=<?php echo (int) $view_user['user_id']; ?>">
                                <button class="btn danger sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php else:
            $folder_page = 'ai_logs.php';
            $folder_label_singular = 'log entry';
            $folder_label_plural = 'log entries';
            $folder_icon_has_check = true;
            $folder_empty_text = $q !== '' || $status !== ''
                ? 'No user folders match the current filter.'
                : 'No AI generation logs yet. User folders appear automatically once they create notes.';
            include __DIR__ . '/components/folder_view.php';
        endif; ?>
    </main>
</div>

<!-- Modal: View AI Log Result Details -->
<div id="view-log-modal" class="modal-overlay" onclick="closeViewLogModal(event)">
    <div class="modal-card" style="max-width: 680px; width: 90%;">
        <div class="modal-header">
            <div>
                <h3 id="modal-log-title" style="word-break: break-word;">AI Generation Log Result</h3>
                <span id="modal-log-id" class="muted" style="font-size: 0.85rem; font-weight: 500;"></span>
            </div>
            <button class="modal-close-btn" onclick="closeViewLogModal(event, true)">&times;</button>
        </div>
        
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <!-- Meta Bar -->
            <div style="display: flex; justify-content: space-between; align-items: center; background: var(--bg-elevated); padding: 12px 16px; border-radius: 8px; border: 1px solid var(--border); flex-wrap: wrap; gap: 10px;">
                <div>
                    <div id="modal-log-owner" style="font-weight: 600; color: var(--text-primary); font-size: 0.9rem;"></div>
                    <div id="modal-log-email" style="font-size: 0.8rem; color: var(--text-secondary);"></div>
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span id="modal-log-status" class="pill"></span>
                    <span id="modal-log-created" class="muted" style="font-size: 0.82rem;"></span>
                </div>
            </div>

            <!-- Stats Chips -->
            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 140px; background: var(--bg-elevated); border: 1px solid var(--border); border-radius: 8px; padding: 10px 14px; display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 1.2rem;">📚</span>
                    <div>
                        <div id="modal-log-flashcards" style="font-weight: 700; color: var(--text-primary); font-size: 1.1rem;">0</div>
                        <div style="font-size: 0.75rem; color: var(--text-secondary);">Flashcards Generated</div>
                    </div>
                </div>
                <div style="flex: 1; min-width: 140px; background: var(--bg-elevated); border: 1px solid var(--border); border-radius: 8px; padding: 10px 14px; display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 1.2rem;">🧠</span>
                    <div>
                        <div id="modal-log-quizzes" style="font-weight: 700; color: var(--text-primary); font-size: 1.1rem;">0</div>
                        <div style="font-size: 0.75rem; color: var(--text-secondary);">Quiz Questions</div>
                    </div>
                </div>
            </div>

            <!-- Raw Content Section -->
            <div>
                <label style="display: block; margin-bottom: 6px; font-size: 0.85rem; font-weight: 600; color: var(--text-secondary);">PROCESSED STUDY MATERIAL TEXT</label>
                <div id="modal-log-content" style="background: var(--bg-elevated); border: 1px solid var(--border); border-radius: 8px; padding: 14px 16px; max-height: 280px; overflow-y: auto; white-space: pre-wrap; font-family: inherit; font-size: 0.9rem; color: var(--text-primary); line-height: 1.5;"></div>
            </div>
        </div>

        <div style="margin-top: 20px; text-align: right;">
            <button type="button" class="btn secondary" onclick="closeViewLogModal(event, true)">Close</button>
        </div>
    </div>
</div>

<script>
const viewLogModal = document.getElementById('view-log-modal');

function openViewLogModal(btn) {
    const id = btn.getAttribute('data-id');
    const title = btn.getAttribute('data-title');
    const content = btn.getAttribute('data-content');
    const status = btn.getAttribute('data-status');
    const created = btn.getAttribute('data-created');
    const ownerName = btn.getAttribute('data-owner-name');
    const ownerEmail = btn.getAttribute('data-owner-email');
    const flashcards = btn.getAttribute('data-flashcards');
    const quizzes = btn.getAttribute('data-quizzes');

    document.getElementById('modal-log-title').textContent = title || 'AI Log Details';
    document.getElementById('modal-log-id').textContent = '#Log ID: ' + id;
    document.getElementById('modal-log-owner').textContent = ownerName || '';
    document.getElementById('modal-log-email').textContent = ownerEmail || '';
    document.getElementById('modal-log-created').textContent = created || '';
    document.getElementById('modal-log-flashcards').textContent = flashcards || '0';
    document.getElementById('modal-log-quizzes').textContent = quizzes || '0';
    document.getElementById('modal-log-content').textContent = content || '(No text content available)';

    const statusPill = document.getElementById('modal-log-status');
    statusPill.textContent = (status || '').toUpperCase();
    statusPill.className = 'pill pill-' + status;

    viewLogModal.classList.add('active');
}

function closeViewLogModal(e, force = false) {
    if (force || e.target === viewLogModal) {
        viewLogModal.classList.remove('active');
    }
}
</script>
</body>
</html>
