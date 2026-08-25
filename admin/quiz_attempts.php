<?php
// admin/quiz_attempts.php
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
    // Single-user view: that user's quiz attempts.
    $sql = "SELECT qa.attempt_id, qa.score, qa.total, qa.attempted_at,
                   u.user_id, u.name AS user_name, u.email,
                   n.title AS note_title, n.note_id
              FROM quiz_attempts qa
              JOIN users u ON u.user_id = qa.user_id
              JOIN study_notes n ON n.note_id = qa.note_id
             WHERE qa.user_id = ?";
    $types = 'i';
    $params = [$view_user_id];
    if ($q !== '') {
        $sql .= " AND n.title LIKE ?";
        $types .= 's';
        array_push($params, "%$q%");
    }
    $sql .= " ORDER BY qa.attempted_at DESC LIMIT 200";
    $rows = db_fetch_all($conn, $sql, $types, $params);
} else {
    // Folder view: one folder per user.
    $rows = null;
    $sql = "SELECT u.user_id, u.name, u.email, COUNT(qa.attempt_id) AS count
              FROM users u
              LEFT JOIN quiz_attempts qa ON qa.user_id = u.user_id";
    $types = '';
    $params = [];
    $where_clauses = [];
    if ($q !== '') {
        $where_clauses[] = "(u.name LIKE ? OR u.email LIKE ?)";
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
    <title>Quiz Attempts — Admin</title>
    <link rel="stylesheet" href="assets/admin.css?v=<?php echo filemtime(__DIR__ . '/assets/admin.css'); ?>">
</head>
<body>
<div class="admin-shell">
    <?php $active = 'attempts'; include __DIR__ . '/components/sidebar.php'; ?>
    <main class="admin-main">
        <div class="breadcrumb-container">
            <a class="breadcrumb-item" href="quiz_attempts.php">Reports</a>
            <?php if ($view_user): ?>
                <span class="breadcrumb-separator">></span>
                <span class="breadcrumb-item active"><?php echo htmlspecialchars($view_user['name']); ?></span>
            <?php endif; ?>
        </div>
        <div class="admin-header">
            <div class="welcome-title">
                <h1><?php echo $view_user ? htmlspecialchars($view_user['name']) . "'s Reports" : 'Quiz Attempts'; ?></h1>
                <p><?php echo $view_user
                        ? 'Inspect quiz scores and performance metrics for this user.'
                        : 'Inspect quiz scores and performance metrics across all users.'; ?></p>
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
            <input class="search" type="search" name="q" placeholder="<?php echo $view_user ? 'Search materials…' : 'Search user or note…'; ?>" value="<?php echo htmlspecialchars($q); ?>">
            <button class="btn">Filter</button>
            <a class="btn secondary" href="<?php echo $view_user ? 'quiz_attempts.php?user_id=' . (int) $view_user['user_id'] : 'quiz_attempts.php'; ?>">Reset</a>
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
                <a class="back-link" href="quiz_attempts.php">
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
                    <tr><th>ID</th><th>Note</th><th>Score</th><th>%</th><th>When</th><th style="text-align:right;">Actions</th></tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="6" class="muted">No attempts found.</td></tr>
                <?php else: foreach ($rows as $r):
                    $pct = $r['total'] ? round(($r['score'] / $r['total']) * 100) : 0;
                ?>
                    <tr>
                        <td>#<?php echo (int) $r['attempt_id']; ?></td>
                        <td><?php echo htmlspecialchars($r['note_title']); ?></td>
                        <td><?php echo (int) $r['score']; ?> / <?php echo (int) $r['total']; ?></td>
                        <td><strong><?php echo $pct; ?>%</strong></td>
                        <td class="muted"><?php echo date('M j, h:i A', strtotime($r['attempted_at'])); ?></td>
                        <td style="text-align:right;">
                            <form method="post" action="../core/admin_actions.php" style="display:inline;" onsubmit="return confirm('Delete this attempt?');">
                                <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                                <input type="hidden" name="action" value="delete_attempt">
                                <input type="hidden" name="attempt_id" value="<?php echo (int) $r['attempt_id']; ?>">
                                <input type="hidden" name="redirect" value="admin/quiz_attempts.php?user_id=<?php echo (int) $view_user['user_id']; ?>">
                                <button class="btn danger sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php else:
            $folder_page = 'quiz_attempts.php';
            $folder_label_singular = 'attempt';
            $folder_label_plural = 'attempts';
            $folder_icon_type = 'report';
            $folder_empty_text = $q !== ''
                ? 'No user folders match the current filter.'
                : 'No quiz attempts yet. Folders appear automatically once a user takes a quiz.';
            include __DIR__ . '/components/folder_view.php';
        endif; ?>
</div>
</body>
</html>
