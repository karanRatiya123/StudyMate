<?php
// score_history.php
require_once __DIR__ . '/core/auth_check.php';
require_once __DIR__ . '/config/db.php';

$user_id = $_SESSION['user_id'];

// 1. Fetch All Attempts
$stmt = $conn->prepare("
    SELECT qa.attempt_id, qa.score, qa.total, qa.attempted_at, sn.title, sn.note_id 
    FROM quiz_attempts qa
    JOIN study_notes sn ON qa.note_id = sn.note_id
    WHERE qa.user_id = ?
    ORDER BY qa.attempted_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$attempts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 2. Fetch Dropdown Notes list for filtering
$stmt = $conn->prepare("SELECT DISTINCT sn.note_id, sn.title FROM study_notes sn JOIN quiz_attempts qa ON sn.note_id = qa.note_id WHERE qa.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$filter_notes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 3. Calculate Stats Server-Side
$total_attempts = count($attempts);
$best_score = 0;
$avg_score = 0;

if ($total_attempts > 0) {
    // Best score percent
    $stmt = $conn->prepare("SELECT MAX((score / total) * 100) as best FROM quiz_attempts WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $best_score = round($stmt->get_result()->fetch_assoc()['best'] ?? 0);
    $stmt->close();

    // Average score percent
    $stmt = $conn->prepare("SELECT AVG((score / total) * 100) as avg FROM quiz_attempts WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $avg_score = round($stmt->get_result()->fetch_assoc()['avg'] ?? 0);
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz History - AI Study Notes</title>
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
                <h1>Quiz History</h1>
                <p style="color: var(--text-muted); margin-top: 5px;">Review your past quiz attempts, scores, and track your learning progress over time.</p>
            </div>
            <a href="submit_notes.php" class="btn btn-primary">+ Practice New Note</a>
        </div>

        <?php if (empty($attempts)): ?>
            <div class="card empty-state" style="padding: 60px 20px;">
                <div class="empty-icon">📊</div>
                <h2>No quiz records found</h2>
                <p style="color: var(--text-muted); margin: 10px 0 25px;">You haven't completed any quizzes yet. Take a quiz to start building your score history!</p>
                <a href="my_notes.php" class="btn btn-primary">Choose a Note to Quiz</a>
            </div>
        <?php else: ?>
            <!-- Stats Row -->
            <div class="stats-grid" style="margin-bottom: 30px;">
                <div class="card stat-card">
                    <div class="stat-label">Total Attempts</div>
                    <div class="stat-num"><?php echo $total_attempts; ?></div>
                    <div style="font-size: 0.85rem; color: var(--text-muted);">Quizzes completed</div>
                </div>
                <div class="card stat-card">
                    <div class="stat-label">Best Score</div>
                    <div class="stat-num"><?php echo $best_score; ?>%</div>
                    <div style="font-size: 0.85rem; color: var(--text-muted);">Your peak score</div>
                </div>
                <div class="card stat-card">
                    <div class="stat-label">Average Score</div>
                    <div class="stat-num"><?php echo $avg_score; ?>%</div>
                    <div style="font-size: 0.85rem; color: var(--text-muted);">Mean performance</div>
                </div>
            </div>

            <!-- Filters Bar -->
            <div class="history-filters" style="margin-bottom: 20px; display: flex; align-items: center; justify-content: flex-start; gap: 15px;">
                <label for="noteFilter" style="font-size: 0.95rem; font-weight: 500; color: var(--text-muted);">Filter by Note:</label>
                <select id="noteFilter" class="form-control" style="max-width: 300px; background-color: var(--card-bg);">
                    <option value="all">All Study Notes</option>
                    <?php foreach ($filter_notes as $f_note): ?>
                        <option value="<?php echo $f_note['note_id']; ?>"><?php echo htmlspecialchars($f_note['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Attempts Table -->
            <div class="history-table-wrapper">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Study Note</th>
                            <th>Score</th>
                            <th>Percentage</th>
                            <th>Grade</th>
                            <th>Attempted On</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="attemptsTableBody">
                        <?php foreach ($attempts as $attempt): 
                            $pct = round(($attempt['score'] / $attempt['total']) * 100);
                            $badge = '';
                            if ($pct >= 90) {
                                $badge = '<span class="badge badge-done">Excellent 🎉</span>';
                            } elseif ($pct >= 70) {
                                $badge = '<span class="badge badge-ready">Good 👍</span>';
                            } else {
                                $badge = '<span class="badge badge-pending">Studying 📖</span>';
                            }
                        ?>
                            <tr class="attempt-row" data-note-id="<?php echo $attempt['note_id']; ?>">
                                <td style="font-weight: 600;"><?php echo htmlspecialchars($attempt['title']); ?></td>
                                <td><?php echo htmlspecialchars($attempt['score']); ?> / <?php echo htmlspecialchars($attempt['total']); ?></td>
                                <td style="font-weight: 700; color: var(--accent-color);"><?php echo $pct; ?>%</td>
                                <td><?php echo $badge; ?></td>
                                <td style="color: var(--text-muted); font-size: 0.9rem;">
                                    <?php echo date('M d, Y \a\t h:i A', strtotime($attempt['attempted_at'])); ?>
                                </td>
                                <td>
                                    <a href="quiz.php?note_id=<?php echo $attempt['note_id']; ?>" class="btn btn-secondary btn-sm" style="padding: 6px 12px; font-size: 0.8rem;">Retake</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <!-- JS Client-Side Filter -->
    <script>
        const noteFilter = document.getElementById('noteFilter');
        if (noteFilter) {
            noteFilter.addEventListener('change', () => {
                const selectedVal = noteFilter.value;
                const rows = document.querySelectorAll('.attempt-row');
                
                rows.forEach(row => {
                    if (selectedVal === 'all') {
                        row.style.display = 'table-row';
                    } else {
                        const noteId = row.getAttribute('data-note-id');
                        if (noteId === selectedVal) {
                            row.style.display = 'table-row';
                        } else {
                            row.style.display = 'none';
                        }
                    }
                });
            });
        }
    </script>
</body>
</html>
