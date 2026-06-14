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
// IMPORTANT: Get your free API key from https://aistudio.google.com/app/apikey
// Replace the API key below with your new key
// The key should look like: AIzaSyB... (starts with "AIza")
// ============================================================
define('GEMINI_API_KEY', 'YOUR_GEMINI_API_KEY_HERE'); // <-- REPLACE THIS WITH YOUR API KEY
define('GEMINI_MODEL', 'gemini-flash-latest'); // High-speed, high-accuracy flash model
