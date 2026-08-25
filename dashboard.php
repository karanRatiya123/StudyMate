<?php
// dashboard.php
require_once __DIR__ . '/core/auth_check.php';
require_once __DIR__ . '/config/db.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'];

// Helpers: safe wrappers that return 0 / [] if a query fails to prepare
function fetch_count($conn, $sql, $user_id) {
    $stmt = $conn->prepare($sql);
    if ($stmt === false) return 0;
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? array_values($row)[0] : 0;
}

function fetch_all_assoc($conn, $sql, $user_id) {
    $stmt = $conn->prepare($sql);
    if ($stmt === false) return [];
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

// 1. Fetch Stats
$stats_notes    = fetch_count($conn, "SELECT COUNT(*) FROM study_notes WHERE user_id = ?", $user_id);
$stats_attempts = fetch_count($conn, "SELECT COUNT(*) FROM quiz_attempts WHERE user_id = ?", $user_id);
$stats_avg_raw  = fetch_count($conn, "SELECT AVG((score / total) * 100) FROM quiz_attempts WHERE user_id = ?", $user_id);
$stats_avg      = (int) round((float) $stats_avg_raw);

// 2. Fetch Recent Notes (Last 3)
$recent_notes = fetch_all_assoc($conn,
    "SELECT note_id, title, ai_status, created_at FROM study_notes WHERE user_id = ? ORDER BY created_at DESC LIMIT 3",
    $user_id
);

// 3. Fetch Recent Quiz Attempts (Last 3)
$recent_attempts = fetch_all_assoc($conn,
    "SELECT qa.score, qa.total, qa.attempted_at, sn.title, sn.note_id
       FROM quiz_attempts qa
       JOIN study_notes sn ON qa.note_id = sn.note_id
      WHERE qa.user_id = ?
      ORDER BY qa.attempted_at DESC
      LIMIT 3",
    $user_id
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AI Study Notes</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
</head>
<body>
    <?php include 'components/background.php'; ?>
    <?php include 'components/navbar.php'; ?>

    <!-- Main Content -->
    <main class="container" style="margin-top: 40px;">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div>
                <h1>Welcome back, <?php echo htmlspecialchars($user_name); ?>!</h1>
                <p>Ready to level up your learning? Paste your lecture notes and let AI do the heavy lifting.</p>
            </div>
            <a href="submit_notes.php" class="btn btn-primary">+ Submit New Notes</a>
        </div>

        <!-- Stats Row -->
        <div class="stats-grid">
            <div class="card stat-card">
                <div class="stat-label">Notes Saved</div>
                <div class="stat-num"><?php echo $stats_notes; ?></div>
                <div style="font-size: 0.85rem; color: var(--text-muted);">Organized lectures</div>
            </div>
            <div class="card stat-card">
                <div class="stat-label">Quizzes Taken</div>
                <div class="stat-num"><?php echo $stats_attempts; ?></div>
                <div style="font-size: 0.85rem; color: var(--text-muted);">Active self-testing</div>
            </div>
            <div class="card stat-card">
                <div class="stat-label">Average Score</div>
                <div class="stat-num"><?php echo $stats_avg; ?>%</div>
                <div style="font-size: 0.85rem; color: var(--text-muted);">Accuracy level</div>
            </div>
        </div>

        <!-- Dashboard Split Layout -->
        <div class="dashboard-grid">
            <!-- Left Side: Recent Notes -->
            <div>
                <div class="section-header">
                    <h2>Recent Study Notes</h2>
                    <a href="my_notes.php" style="font-size: 0.9rem; font-weight: 600;">View All →</a>
                </div>
                
                <div class="notes-grid">
                    <?php if (empty($recent_notes)): ?>
                        <div class="card empty-state">
                            <div class="empty-icon">📚</div>
                            <h3>No study notes uploaded yet</h3>
                            <p style="color: var(--text-muted); margin: 10px 0 20px;">Upload notes to generate flashcards and interactive quizzes.</p>
                            <a href="submit_notes.php" class="btn btn-primary btn-sm">Get Started</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_notes as $note): ?>
                            <div class="card note-row-card">
                                <div class="note-info">
                                    <h3><?php echo htmlspecialchars($note['title']); ?></h3>
                                    <div class="note-meta">
                                        <span>📅 <?php echo date('M d, Y', strtotime($note['created_at'])); ?></span>
                                        <span>
                                            <?php if ($note['ai_status'] === 'pending'): ?>
                                                <span class="badge badge-pending">🟡 Pending</span>
                                            <?php elseif ($note['ai_status'] === 'done'): ?>
                                                <span class="badge badge-done">✅ Ready</span>
                                            <?php else: ?>
                                                <span class="badge badge-failed">❌ Failed</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="note-actions">
                                    <a href="note_detail.php?id=<?php echo $note['note_id']; ?>" class="btn btn-secondary btn-sm">View Detail</a>
                                    <?php if ($note['ai_status'] === 'done'): ?>
                                        <a href="quiz.php?note_id=<?php echo $note['note_id']; ?>" class="btn btn-primary btn-sm">Take Quiz</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Side: Recent Scores -->
            <div>
                <div class="section-header">
                    <h2>Recent Quizzes</h2>
                    <a href="score_history.php" style="font-size: 0.9rem; font-weight: 600;">Full History</a>
                </div>

                <div class="attempts-list">
                    <?php if (empty($recent_attempts)): ?>
                        <div class="card empty-state" style="padding: 30px 20px;">
                            <div class="empty-icon">🧠</div>
                            <p style="color: var(--text-muted); font-size: 0.9rem;">No quiz attempts yet. Complete a quiz to see your performance here.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_attempts as $attempt): ?>
                            <div class="attempt-item">
                                <div>
                                    <div class="attempt-title"><?php echo htmlspecialchars($attempt['title']); ?></div>
                                    <div class="attempt-date"><?php echo date('M d, h:i A', strtotime($attempt['attempted_at'])); ?></div>
                                </div>
                                <div class="attempt-score">
                                    <div class="score-num"><?php echo htmlspecialchars($attempt['score']); ?> / <?php echo htmlspecialchars($attempt['total']); ?></div>
                                    <div class="score-total"><?php echo round(($attempt['score'] / $attempt['total']) * 100); ?>%</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
