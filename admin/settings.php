<?php
// admin/settings.php
require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Handle settings update simulation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    // CSRF validation
    $token = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'], $token)) {
        $flash = ['type' => 'error', 'msg' => 'Invalid CSRF token.'];
    } else {
        $flash = ['type' => 'success', 'msg' => 'System settings updated successfully.'];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings — Admin</title>
    <link rel="stylesheet" href="assets/admin.css?v=<?php echo filemtime(__DIR__ . '/assets/admin.css'); ?>">
    <style>
        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        @media (max-width: 768px) {
            .settings-grid { grid-template-columns: 1fr; }
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text-primary);
        }
        .form-control {
            width: 100%;
            background: var(--bg-elevated);
            color: var(--text-primary);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 0.95rem;
            outline: none;
        }
        .form-control:focus {
            border-color: var(--accent);
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
        }
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }
        .panel-footer {
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
            text-align: right;
        }
    </style>
</head>
<body>
<div class="admin-shell">
    <?php $active = 'settings'; include __DIR__ . '/components/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-header">
            <div class="welcome-title">
                <h1>Settings</h1>
                <p>Configure system preferences, AI models, and authentication options.</p>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($flash['msg']); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="settings.php">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <input type="hidden" name="save_settings" value="1">
            
            <div class="settings-grid">
                <!-- System settings panel -->
                <div class="card">
                    <div class="card-header">
                        <h2>System Configuration</h2>
                    </div>
                    
                    <div class="form-group">
                        <label for="app_name">Application Name</label>
                        <input type="text" id="app_name" name="app_name" class="form-control" value="StudyMate">
                    </div>
                    
                    <div class="form-group">
                        <label for="support_email">System Alert Support Email</label>
                        <input type="email" id="support_email" name="support_email" class="form-control" value="support@studymate.ai">
                    </div>
                    
                    <div class="form-group">
                        <label for="max_upload">Max Study Text Length (Characters)</label>
                        <input type="number" id="max_upload" name="max_upload" class="form-control" value="50000">
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="reg_enabled" name="reg_enabled" checked>
                        <label for="reg_enabled" style="margin: 0; cursor:pointer;">Enable Public Registration</label>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" id="maint_mode" name="maint_mode">
                        <label for="maint_mode" style="margin: 0; cursor:pointer;">System Maintenance Mode</label>
                    </div>
                </div>

                <!-- AI Engine Panel -->
                <div class="card">
                    <div class="card-header">
                        <h2>AI Summarizer & Quiz Settings</h2>
                    </div>
                    
                    <div class="form-group">
                        <label for="ai_provider">AI Core Engine</label>
                        <select id="ai_provider" name="ai_provider" class="form-control">
                            <option value="gemini" selected>Google Gemini Pro 1.5</option>
                            <option value="openai">OpenAI GPT-4o-mini</option>
                            <option value="mock">Local Mock (Fast Offline)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="ai_temp">Temperature (Creativity)</label>
                        <input type="range" id="ai_temp" name="ai_temp" class="form-control" min="0.0" max="1.0" step="0.1" value="0.7" oninput="temp_val.innerText = this.value">
                        <div style="text-align: right; font-size: 0.85rem; color: var(--text-secondary); margin-top: 4px;">
                            Value: <span id="temp_val" style="font-weight: 600; color: var(--accent);">0.7</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="ai_notes_length">Default AI Notes Summary Length</label>
                        <select id="ai_notes_length" name="ai_notes_length" class="form-control">
                            <option value="short">Short Bulleted (Muted)</option>
                            <option value="medium" selected>Standard Study Guide</option>
                            <option value="long">Detailed Outline (Comprehensive)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="quiz_length">Default Questions per Quiz</label>
                        <input type="number" id="quiz_length" name="quiz_length" class="form-control" value="5" min="3" max="20">
                    </div>
                </div>
            </div>
            
            <div class="panel-footer">
                <button type="submit" class="btn">Save Configuration</button>
            </div>
        </form>
    </main>
</div>
</body>
</html>
