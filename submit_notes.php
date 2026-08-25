<?php
// submit_notes.php
require_once __DIR__ . '/core/auth_check.php';

$error = '';
if (isset($_GET['error']) && $_GET['error'] === 'ai_failed') {
    $error = "AI processing failed. This is usually because of an invalid or expired API key. <strong>Get a free API key from <a href='https://aistudio.google.com/app/apikey' target='_blank' style='color: var(--accent-color);'>Google AI Studio</a></strong>, then update config.php with your new key.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Study Notes - AI Study Notes</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
    <!-- PDF.js library for browser-side text extraction -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
</head>
<body>
    <?php include 'components/background.php'; ?>
    <?php include 'components/navbar.php'; ?>

    <!-- Main Content -->
    <main class="container-sm" style="margin-top: 40px;">
        <div style="margin-bottom: 25px;">
            <a href="my_notes.php" style="font-size: 0.9rem; font-weight: 500;">← Back to My Notes</a>
            <h1 style="font-size: 2.2rem; margin-top: 10px;">Submit Study Notes</h1>
            <p style="color: var(--text-muted);">Paste your raw study notes below and let the AI generate customized study decks and quizzes.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <span>⚠️</span> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Form Card -->
        <div class="card">
            <form id="notesForm" action="core/process_note.php" method="POST">
                <div class="form-group">
                    <label for="title" class="form-label">Note Title</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="e.g., Chapter 5 – Photosynthesis & Light Reactions" required maxlength="200">
                </div>

                <div class="form-group">
                    <div class="input-tabs">
                        <button type="button" class="tab-btn active" data-target="text-input">📝 Paste Text</button>
                        <button type="button" class="tab-btn" data-target="pdf-input">📄 Upload PDF</button>
                    </div>

                    <!-- Raw Text Input -->
                    <div id="text-input">
                        <label for="content" class="form-label">Notes Content (Raw Text)</label>
                        <textarea id="content" name="content" class="form-control" rows="12" placeholder="Paste your raw lecture notes, slide texts, or summaries here..." required></textarea>
                        <div class="character-counter" id="charCounter">0 characters</div>
                    </div>

                    <!-- PDF Upload Input (Hidden by default) -->
                    <div id="pdf-input" style="display: none;">
                        <label class="form-label">Upload Study PDF</label>
                        <div class="dropzone" id="dropzone" tabindex="0">
                            <div class="dropzone-content">
                                <div class="dropzone-icon">📁</div>
                                <div class="dropzone-text">Click to upload, drag & drop, or paste (Ctrl+V)</div>
                                <div class="dropzone-subtext">PDF files or copied text (max 10MB)</div>
                            </div>
                            <div class="dropzone-loader">
                                <div class="spinner" style="margin: 0 auto;"></div>
                                <div class="dropzone-text">Extracting text from PDF...</div>
                                <div class="dropzone-subtext">This will only take a moment.</div>
                            </div>
                        </div>
                        <input type="file" id="fileInput" accept="application/pdf" style="display: none;">
                    </div>
                </div>

                <div class="tips-box">
                    <strong>💡 Tip for best results:</strong>
                    <p style="margin-top: 5px; color: var(--text-muted); font-size: 0.85rem;">
                        Provide clean, detailed notes. The more definitions and facts your notes contain, the more accurate and helpful the AI-generated flashcards and multiple-choice questions will be.
                    </p>
                </div>

                <button type="submit" id="submitBtn" class="btn btn-primary" style="width: 100%;">
                    <span>🧠</span> Generate Flashcards & Quiz
                </button>
            </form>
        </div>

        <!-- Full Page Loading State -->
        <div id="loadingOverlay" class="loading-container" style="display: none; margin-top: 40px;">
            <div class="spinner"></div>
            <div class="loading-text">AI is reading your notes...</div>
            <div class="loading-subtext">Generating flashcards and custom multiple-choice questions. This usually takes 5–10 seconds. Please don't refresh the page.</div>
        </div>
    </main>

    <script>
        // PDF.js worker setup
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        const notesForm = document.getElementById('notesForm');
        const contentArea = document.getElementById('content');
        const charCounter = document.getElementById('charCounter');
        const submitBtn = document.getElementById('submitBtn');
        const loadingOverlay = document.getElementById('loadingOverlay');
        const formCard = document.querySelector('.card');

        // Tab Switching
        const tabBtns = document.querySelectorAll('.tab-btn');
        const textInput = document.getElementById('text-input');
        const pdfInput = document.getElementById('pdf-input');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-target');
                
                // Update active tab
                tabBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                // Toggle sections
                if (target === 'text-input') {
                    textInput.style.display = 'block';
                    pdfInput.style.display = 'none';
                    contentArea.required = true;
                } else {
                    textInput.style.display = 'none';
                    pdfInput.style.display = 'block';
                    contentArea.required = false;
                }
            });
        });

        // Dropzone Logic
        const dropzone = document.getElementById('dropzone');
        const fileInput = document.getElementById('fileInput');

        dropzone.addEventListener('click', () => fileInput.click());

        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });

        dropzone.addEventListener('dragleave', () => {
            dropzone.classList.remove('dragover');
        });

        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0 && files[0].type === 'application/pdf') {
                handleFileUpload(files[0]);
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileUpload(e.target.files[0]);
            }
        });

        async function handleFileUpload(file) {
            dropzone.classList.add('processing');
            
            try {
                const text = await extractTextFromPDF(file);
                if (!text) {
                    alert('This PDF does not seem to contain readable text. If it is a scanned document, please paste the text manually.');
                    return;
                }
                contentArea.value = text;
                updateCharCounter();
                
                // Auto-switch back to text tab after successful extraction
                document.querySelector('[data-target="text-input"]').click();
                
                // Provide a small visual hint that title might need updating if empty
                const titleInput = document.getElementById('title');
                if (!titleInput.value) {
                    titleInput.value = file.name.replace(/\.pdf$/i, '');
                }
            } catch (error) {
                console.error('PDF extraction error:', error);
                alert('Failed to extract text from PDF. Please ensure the file is not password protected and contains readable text.');
            } finally {
                dropzone.classList.remove('processing');
                fileInput.value = ''; // Reset for next upload
            }
        }

        async function extractTextFromPDF(file) {
            const arrayBuffer = await file.arrayBuffer();
            const pdf = await pdfjsLib.getDocument(arrayBuffer).promise;
            let fullText = '';

            for (let i = 1; i <= pdf.numPages; i++) {
                const page = await pdf.getPage(i);
                const textContent = await page.getTextContent();
                const pageText = textContent.items.map(item => item.str).join(' ');
                fullText += pageText + '\n\n';
            }

            return fullText.trim();
        }

        // Character counter
        function updateCharCounter() {
            const count = contentArea.value.length;
            charCounter.textContent = `${count.toLocaleString()} character${count !== 1 ? 's' : ''}`;
        }

        contentArea.addEventListener('input', updateCharCounter);

        // Handle Paste Events
        window.addEventListener('paste', (e) => {
            // Do not intercept if user is actively typing in title input or content area
            if (document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'TEXTAREA') {
                return;
            }

            const activeTab = document.querySelector('.tab-btn.active');
            const targetTab = activeTab ? activeTab.getAttribute('data-target') : '';

            // Intercept paste only on the PDF upload tab
            if (targetTab === 'pdf-input') {
                const items = e.clipboardData.items;
                let fileHandled = false;

                for (let i = 0; i < items.length; i++) {
                    if (items[i].kind === 'file') {
                        const file = items[i].getAsFile();
                        if (file && file.type === 'application/pdf') {
                            handleFileUpload(file);
                            fileHandled = true;
                            break;
                        }
                    }
                }

                if (!fileHandled) {
                    const pastedText = e.clipboardData.getData('text');
                    if (pastedText && pastedText.trim()) {
                        contentArea.value = pastedText.trim();
                        updateCharCounter();
                        // Auto-switch to text tab
                        document.querySelector('[data-target="text-input"]').click();
                        contentArea.focus();
                    }
                }
            }
        });

        // Handle Form Submission Loading State and validation
        notesForm.addEventListener('submit', (e) => {
            if (!contentArea.value.trim()) {
                e.preventDefault();
                alert('Please enter your notes text or upload a PDF first.');
                return;
            }
            
            // Check form validity before applying loading state
            if (notesForm.checkValidity()) {
                submitBtn.disabled = true;
                formCard.style.display = 'none';
                loadingOverlay.style.display = 'flex';
            }
        });
    </script>
</body>
</html>
