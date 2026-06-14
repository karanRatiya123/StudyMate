<?php
// quiz_result.php
require_once __DIR__ . '/core/auth_check.php';
require_once __DIR__ . '/config/db.php';

$user_id = $_SESSION['user_id'];
$note_id = isset($_GET['note_id']) ? (int)$_GET['note_id'] : 0;
$score = isset($_GET['score']) ? (int)$_GET['score'] : 0;
$total = isset($_GET['total']) ? (int)$_GET['total'] : 0;

if ($note_id <= 0 || $total <= 0) {
    header("Location: my_notes.php");
    exit;
}

// Verify ownership of the note
$stmt = $conn->prepare("SELECT title FROM study_notes WHERE note_id = ? AND user_id = ?");
$stmt->bind_param("ii", $note_id, $user_id);
$stmt->execute();
$note = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$note) {
    header("Location: my_notes.php");
    exit;
}

// Calculate percentages and grades
$pct = round(($score / $total) * 100);

$grade = '';
$grade_class = '';
$message = '';

if ($pct >= 90) {
    $grade = "Excellent 🎉";
    $grade_class = "badge-done";
    $message = "Brilliant! You've mastered this material. You're fully prepared for any exams on this topic.";
} elseif ($pct >= 70) {
    $grade = "Good Job 👍";
    $grade_class = "badge-ready";
    $message = "Great effort! You have a solid grasp of most concepts here. Review your flashcards to get that perfect score next time.";
} else {
    $grade = "Keep Studying 📖";
    $grade_class = "badge-pending";
    $message = "Don't discourage yourself! Learning takes time. Spend some time reviewing the flashcard deck, then retake the quiz to see your progress.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - <?php echo htmlspecialchars($note['title']); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
    <style>
        .score-display-overlay {
            position: absolute;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
    </style>
</head>
<body>
    <?php include 'components/background.php'; ?>
    <?php include 'components/navbar.php'; ?>

    <!-- Main Content -->
    <main class="container-sm" style="margin-top: 40px;">
        <div class="result-container card">
            <p style="color: var(--text-muted); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px;">Quiz Completed</p>
            <h1 style="font-size: 2rem; margin-bottom: 10px;"><?php echo htmlspecialchars($note['title']); ?></h1>
            
            <!-- SVG animated score circle -->
            <div class="score-circle-wrapper" style="position: relative;">
                <svg width="160" height="160" class="score-svg">
                    <circle cx="80" cy="80" r="70" class="score-svg-bg"></circle>
                    <circle cx="80" cy="80" r="70" class="score-svg-progress" id="circleProgress"></circle>
                </svg>
                <div class="score-display-overlay">
                    <div class="result-percentage"><?php echo $pct; ?>%</div>
                    <div class="result-score"><?php echo $score; ?> / <?php echo $total; ?> correct</div>
                </div>
            </div>

            <!-- Grade Badge -->
            <div>
                <span class="badge <?php echo $grade_class; ?>" style="font-size: 1.15rem; padding: 8px 18px; margin-bottom: 15px; border-radius: var(--radius-lg);"><?php echo $grade; ?></span>
            </div>

            <!-- Performance Message -->
            <p class="result-msg" style="max-width: 500px; margin-left: auto; margin-right: auto; line-height: 1.6;">
                <?php echo htmlspecialchars($message); ?>
            </p>

            <div style="border-top: 1px solid var(--border-color); padding-top: 25px; margin-top: 25px;">
                <!-- Result actions grid -->
                <div class="result-actions">
                    <a href="quiz.php?note_id=<?php echo $note_id; ?>" class="btn btn-primary">🔁 Retake Quiz</a>
                    <a href="flashcards.php?note_id=<?php echo $note_id; ?>" class="btn btn-secondary">📚 Review Flashcards</a>
                    <a href="score_history.php" class="btn btn-secondary" style="grid-column: 1 / -1; margin-top: 5px;">📋 View My Scores History</a>
                </div>
                <a href="dashboard.php" style="display: inline-block; margin-top: 20px; font-weight: 500;">Back to Dashboard</a>
            </div>
        </div>
    </main>

    <!-- Trigger Score Ring Animation in JS -->
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            const circle = document.getElementById('circleProgress');
            const pct = <?php echo $pct; ?>;
            
            // Circumference of circle with r=70 is 2 * pi * 70 = ~439.8
            const circumference = 440;
            
            // Calculate progress offset
            const offset = circumference - (pct / 100) * circumference;
            
            // Animate after a small delay for smooth visual transition
            setTimeout(() => {
                circle.style.strokeDashoffset = offset;
            }, 250);
        });
    </script>
</body>
</html>
