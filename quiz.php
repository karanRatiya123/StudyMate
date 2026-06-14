<?php
// quiz.php
require_once __DIR__ . '/core/auth_check.php';
require_once __DIR__ . '/config/db.php';

$user_id = $_SESSION['user_id'];
$note_id = isset($_GET['note_id']) ? (int)$_GET['note_id'] : 0;

if ($note_id <= 0) {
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

// Fetch all questions for this note
$stmt = $conn->prepare("SELECT question_id, question_text, option_a, option_b, option_c, option_d, correct_index FROM quiz_questions WHERE note_id = ?");
$stmt->bind_param("i", $note_id);
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($questions)) {
    header("Location: note_detail.php?id=" . $note_id);
    exit;
}

// Randomize question order on each quiz attempt (PHP shuffle)
shuffle($questions);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Practice Quiz - <?php echo htmlspecialchars($note['title']); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
</head>
<body>
    <?php include 'components/background.php'; ?>
    <?php include 'components/navbar.php'; ?>

    <!-- Main Content -->
    <main class="container" style="margin-top: 40px;">
        <div class="quiz-container">
            <div>
                <a href="note_detail.php?id=<?php echo $note_id; ?>" style="font-size: 0.9rem; font-weight: 500;">← Back to Note Details</a>
                <h1 style="font-size: 2.2rem; margin-top: 10px; margin-bottom: 5px;"><?php echo htmlspecialchars($note['title']); ?></h1>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Interactive MCQ Practice Mode</p>
            </div>

            <!-- Quiz Header Info -->
            <div style="margin-top: 25px; display: flex; justify-content: space-between; align-items: center;">
                <span id="questionNumLabel" style="font-weight: 600; font-size: 0.95rem; color: var(--text-muted);">Question 1 of <?php echo count($questions); ?></span>
                <span id="scoreLabel" style="font-weight: 600; font-size: 0.95rem; color: var(--accent-color);">Score: 0 / 0</span>
            </div>

            <div class="progress-container">
                <div class="progress-bar" id="progressBar" style="width: 0%;"></div>
            </div>

            <!-- Question Card -->
            <div class="card question-card" id="quizCard">
                <div class="question-text" id="questionText">Question Content</div>
                
                <div class="options-list">
                    <button class="option-btn" data-index="0">
                        <span class="option-badge">A</span>
                        <span class="option-text" id="optA">Option A Text</span>
                    </button>
                    <button class="option-btn" data-index="1">
                        <span class="option-badge">B</span>
                        <span class="option-text" id="optB">Option B Text</span>
                    </button>
                    <button class="option-btn" data-index="2">
                        <span class="option-badge">C</span>
                        <span class="option-text" id="optC">Option C Text</span>
                    </button>
                    <button class="option-btn" data-index="3">
                        <span class="option-badge">D</span>
                        <span class="option-text" id="optD">Option D Text</span>
                    </button>
                </div>

                <div class="quiz-footer">
                    <div id="feedbackText" style="font-weight: 600; font-size: 1rem;"></div>
                    <button type="button" class="btn btn-primary" id="actionBtn" style="display: none;">Next Question →</button>
                </div>
            </div>
        </div>
    </main>

    <!-- JS quiz engine logic -->
    <script>
        // Inject random questions from PHP
        const questions = <?php echo json_encode($questions); ?>;
        const totalQuestions = questions.length;
        const noteId = <?php echo $note_id; ?>;

        let currentIndex = 0;
        let score = 0;
        let answered = false;

        const questionNumLabel = document.getElementById('questionNumLabel');
        const scoreLabel = document.getElementById('scoreLabel');
        const progressBar = document.getElementById('progressBar');
        const questionText = document.getElementById('questionText');
        const optionButtons = document.querySelectorAll('.option-btn');
        const optA = document.getElementById('optA');
        const optB = document.getElementById('optB');
        const optC = document.getElementById('optC');
        const optD = document.getElementById('optD');
        const feedbackText = document.getElementById('feedbackText');
        const actionBtn = document.getElementById('actionBtn');

        // Render current question
        function renderQuestion() {
            answered = false;
            feedbackText.textContent = '';
            actionBtn.style.display = 'none';

            // Reset option button states
            optionButtons.forEach(btn => {
                btn.className = 'option-btn';
                btn.disabled = false;
            });

            // Set content
            const q = questions[currentIndex];
            questionText.textContent = q.question_text;
            optA.textContent = q.option_a;
            optB.textContent = q.option_b;
            optC.textContent = q.option_c;
            optD.textContent = q.option_d;

            // Header info
            questionNumLabel.textContent = `Question ${currentIndex + 1} of ${totalQuestions}`;
            scoreLabel.textContent = `Score: ${score} / ${currentIndex}`;
            
            // Progress Bar
            const percent = (currentIndex / totalQuestions) * 100;
            progressBar.style.width = `${percent}%`;
        }

        // Handle option selection
        optionButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                if (answered) return;
                answered = true;

                const selectedIdx = parseInt(btn.getAttribute('data-index'));
                const correctIdx = parseInt(questions[currentIndex].correct_index);

                // Disable all options
                optionButtons.forEach(b => b.disabled = true);

                if (selectedIdx === correctIdx) {
                    btn.classList.add('correct');
                    feedbackText.innerHTML = '<span style="color: var(--success-color);">✅ Correct! Great job!</span>';
                    score++;
                } else {
                    btn.classList.add('incorrect');
                    // Highlight correct option in green
                    optionButtons[correctIdx].classList.add('correct');
                    feedbackText.innerHTML = '<span style="color: var(--danger-color);">❌ Incorrect. Review the answer below.</span>';
                }

                // Update score label live
                scoreLabel.textContent = `Score: ${score} / ${currentIndex + 1}`;

                // Setup action button
                actionBtn.style.display = 'block';
                if (currentIndex === totalQuestions - 1) {
                    actionBtn.textContent = 'Finish Quiz 🏁';
                } else {
                    actionBtn.textContent = 'Next Question →';
                }
            });
        });

        // Next / Finish action handler
        actionBtn.addEventListener('click', () => {
            if (currentIndex < totalQuestions - 1) {
                currentIndex++;
                renderQuestion();
            } else {
                // Submit quiz score via AJAX to save_score.php
                finishQuiz();
            }
        });

        function finishQuiz() {
            // Update final progress bar to 100%
            progressBar.style.width = '100%';
            
            // Display loading text on the action button
            actionBtn.disabled = true;
            actionBtn.textContent = 'Saving score...';

            const payload = {
                note_id: noteId,
                score: score,
                total: totalQuestions
            };

            // Post score to save_score.php
            fetch('core/save_score.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Redirect to results page
                    window.location.href = `quiz_result.php?note_id=${noteId}&score=${score}&total=${totalQuestions}`;
                } else {
                    alert("Failed to save score: " + (data.error || "Unknown error"));
                    // Redirect anyway
                    window.location.href = `quiz_result.php?note_id=${noteId}&score=${score}&total=${totalQuestions}`;
                }
            })
            .catch(err => {
                console.error("AJAX error: ", err);
                // Redirect anyway
                window.location.href = `quiz_result.php?note_id=${noteId}&score=${score}&total=${totalQuestions}`;
            });
        }

        // Initialize quiz
        renderQuestion();
    </script>
</body>
</html>
