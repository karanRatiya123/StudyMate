<?php
// flashcards.php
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

// Fetch all flashcards for this note
$stmt = $conn->prepare("SELECT term, definition FROM flashcards WHERE note_id = ?");
$stmt->bind_param("i", $note_id);
$stmt->execute();
$flashcards = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($flashcards)) {
    header("Location: note_detail.php?id=" . $note_id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Study Flashcards - <?php echo htmlspecialchars($note['title']); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
</head>
<body>
    <?php include 'components/background.php'; ?>
    <?php include 'components/navbar.php'; ?>

    <!-- Main Content -->
    <main class="container-sm" style="margin-top: 40px;">
        <div>
            <a href="note_detail.php?id=<?php echo $note_id; ?>" style="font-size: 0.9rem; font-weight: 500;">← Back to Note Details</a>
            <h1 style="font-size: 2.2rem; margin-top: 10px; margin-bottom: 5px;"><?php echo htmlspecialchars($note['title']); ?></h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Interactive Flashcard Study Mode</p>
        </div>

        <!-- Progress Section -->
        <div style="margin-top: 25px; display: flex; justify-content: space-between; align-items: center;">
            <span id="progressLabel" style="font-size: 0.95rem; font-weight: 600; color: var(--text-muted);">Card 1 of <?php echo count($flashcards); ?></span>
            <button type="button" class="btn btn-secondary btn-sm" id="shuffleBtn">🔀 Shuffle Order</button>
        </div>
        
        <div class="progress-container">
            <div class="progress-bar" id="progressBar" style="width: <?php echo (1 / count($flashcards)) * 100; ?>%;"></div>
        </div>

        <!-- 3D Flashcard component -->
        <div class="flashcard-wrapper">
            <div class="flashcard" id="flashcard">
                <div class="card-face face-front">
                    <div class="term" id="cardTerm">Term</div>
                    <div class="hint">Click to flip & reveal definition</div>
                </div>
                <div class="card-face face-back">
                    <div class="definition" id="cardDefinition">Definition</div>
                    <div class="hint">Click to flip back</div>
                </div>
            </div>
        </div>

        <!-- Flashcard Navigation Controls -->
        <div class="flashcard-nav">
            <button type="button" class="btn btn-secondary" id="prevBtn" disabled>← Previous</button>
            <button type="button" class="btn btn-secondary" id="restartBtn">🔄 Restart</button>
            <button type="button" class="btn btn-secondary" id="nextBtn">Next →</button>
        </div>

        <!-- Start Quiz Quick Link -->
        <div style="margin-top: 50px; text-align: center; border-top: 1px solid var(--border-color); padding-top: 30px;">
            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 15px;">Finished studying? Test your knowledge with a quiz!</p>
            <a href="quiz.php?note_id=<?php echo $note_id; ?>" class="btn btn-primary" style="padding: 14px 28px;">🧠 Take Note Quiz Now</a>
        </div>
    </main>

    <!-- JS study logic -->
    <script>
        // Inject cards as JS array
        let cards = <?php echo json_encode($flashcards); ?>;
        let currentIndex = 0;
        const totalCards = cards.length;

        const flashcard = document.getElementById('flashcard');
        const cardTerm = document.getElementById('cardTerm');
        const cardDefinition = document.getElementById('cardDefinition');
        const progressLabel = document.getElementById('progressLabel');
        const progressBar = document.getElementById('progressBar');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const shuffleBtn = document.getElementById('shuffleBtn');
        const restartBtn = document.getElementById('restartBtn');

        // Render current card content
        function renderCard() {
            // Remove flip animation first if flipped
            flashcard.classList.remove('flipped');
            
            // Wait for flip back to complete before updating content (optional but looks cleaner)
            setTimeout(() => {
                cardTerm.textContent = cards[currentIndex].term;
                cardDefinition.textContent = cards[currentIndex].definition;
            }, 100);

            // Update progress bar
            progressLabel.textContent = `Card ${currentIndex + 1} of ${totalCards}`;
            const percentage = ((currentIndex + 1) / totalCards) * 100;
            progressBar.style.width = `${percentage}%`;

            // Enable/disable navigation
            prevBtn.disabled = currentIndex === 0;
            nextBtn.textContent = currentIndex === totalCards - 1 ? 'Finish Study 🎉' : 'Next →';
        }

        // Click to flip card
        flashcard.addEventListener('click', () => {
            flashcard.classList.toggle('flipped');
        });

        // Previous Card
        prevBtn.addEventListener('click', () => {
            if (currentIndex > 0) {
                currentIndex--;
                renderCard();
            }
        });

        // Next Card
        nextBtn.addEventListener('click', () => {
            if (currentIndex < totalCards - 1) {
                currentIndex++;
                renderCard();
            } else {
                // Show completion toast
                showToast("Great study session! Let's take the quiz now.");
            }
        });

        // Restart
        restartBtn.addEventListener('click', () => {
            currentIndex = 0;
            renderCard();
            showToast("Deck restarted");
        });

        // Fisher-Yates shuffle algorithm
        shuffleBtn.addEventListener('click', () => {
            for (let i = cards.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [cards[i], cards[j]] = [cards[j], cards[i]];
            }
            currentIndex = 0;
            renderCard();
            showToast("🔀 Cards shuffled randomly!");
        });

        // Simple custom Toast alert function
        function showToast(message) {
            // Check if container exists
            let container = document.querySelector('.toast-container');
            if (!container) {
                container = document.createElement('div');
                container.className = 'toast-container';
                document.body.appendChild(container);
            }
            
            const toast = document.createElement('div');
            toast.className = 'toast toast-success';
            toast.innerHTML = `<span>🔔</span> ${message}`;
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 300);
            }, 2500);
        }

        // Initialize first card
        renderCard();
    </script>
</body>
</html>
