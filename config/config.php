<?php
// config.php
// Database Configuration
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'study_quiz_db');

// ============================================================
// Google Gemini API Configuration
// ============================================================
// The API key is intentionally NOT committed to git. Create
//   config/config.local.php  (gitignored)
// containing:  define('GEMINI_API_KEY', 'AIzaSyB...your-key-here');
// Get a free key at https://aistudio.google.com/app/apikey
// If the local file is missing or the key is empty, core/api_helper.php
// falls back to a local mock-content generator so the app still works.
// ============================================================
$__local_config = __DIR__ . '/config.local.php';
if (is_file($__local_config)) {
    require_once $__local_config;
}
if (!defined('GEMINI_API_KEY')) {
    define('GEMINI_API_KEY', '');
}
define('GEMINI_MODEL', 'gemini-flash-latest'); // High-speed, high-accuracy flash model
