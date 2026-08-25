<?php
// db.php
require_once __DIR__ . '/config.php';

// Disable raw error reporting for production safety
mysqli_report(MYSQLI_REPORT_OFF);

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

if ($conn->connect_error) {
    show_maintenance_page("Database server connection failed.");
}

// Ensure database exists
if (!$conn->select_db(DB_NAME)) {
    // If database does not exist, try to create it
    $db_name_safe = $conn->real_escape_string(DB_NAME);
    $sql = "CREATE DATABASE IF NOT EXISTS `$db_name_safe` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if ($conn->query($sql)) {
        if (!$conn->select_db(DB_NAME)) {
            show_maintenance_page("Database created but cannot be selected.");
        }
    } else {
        show_maintenance_page("Failed to select database and database auto-creation failed.");
    }
}

// Set charset to support emojis & other unicode chars
if (!$conn->set_charset("utf8mb4")) {
    show_maintenance_page("Failed to configure character encoding.");
}

// Auto-initialize tables if they don't exist.
// Trigger on either 'users' (fresh DB) or 'study_notes' (DB exists but core tables missing).
$needs_init = false;
foreach (['users', 'study_notes'] as $required_table) {
    $check = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($required_table) . "'");
    if (!$check || $check->num_rows === 0) {
        $needs_init = true;
        if ($check) { $check->free(); }
        break;
    }
    if ($check) { $check->free(); }
}

if ($needs_init) {
    // The real schema lives at the project root (db_schema.sql)
    $schema_file = dirname(__DIR__) . '/db_schema.sql';
    if (file_exists($schema_file)) {
        $schema_sql = file_get_contents($schema_file);

        // Strip CREATE DATABASE / USE statements — we already selected the DB.
        $schema_sql = preg_replace('/CREATE DATABASE[^;]+;/i', '', $schema_sql);
        $schema_sql = preg_replace('/USE\s+[^;]+;/i', '', $schema_sql);

        // Run each statement individually. multi_query + next_result() is flaky
        // when a statement has no result set; per-statement is bulletproof.
        $statements = array_filter(
            array_map('trim', explode(';', $schema_sql)),
            fn($s) => $s !== '' && !str_starts_with($s, '--')
        );
        foreach ($statements as $statement) {
            $conn->query($statement);
        }
    }
}

// Load safe-query helpers so every page that includes db.php gets them
require_once __DIR__ . '/../core/db_helpers.php';

// Existing databases created before roles existed.
$col = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($col && $col->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER password");
}
if ($col) {
    $col->free();
}

// Create feedbacks table if it does not exist
$check_feedbacks = $conn->query("SHOW TABLES LIKE 'feedbacks'");
if (!$check_feedbacks || $check_feedbacks->num_rows === 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS feedbacks (
        feedback_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id     INT UNSIGNED DEFAULT NULL,
        name        VARCHAR(100) NOT NULL,
        email       VARCHAR(150) NOT NULL,
        phone       VARCHAR(20) NOT NULL,
        message     TEXT NOT NULL,
        status      ENUM('Pending', 'Reviewed') NOT NULL DEFAULT 'Pending',
        created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_feedbacks_user
            FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
if ($check_feedbacks) {
    $check_feedbacks->free();
}

// Seed the default admin: viraj@gmail.com / admin123
// Always upsert so the email/password stay correct on every request.
$default_admin_email = 'viraj@gmail.com';
$default_admin_pass  = 'admin123';
$existing = db_fetch_one($conn, "SELECT user_id, password FROM users WHERE email = ?", 's', [$default_admin_email]);
if ($existing === null) {
    $hash = password_hash($default_admin_pass, PASSWORD_DEFAULT);
    db_execute(
        $conn,
        "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')",
        'sss',
        ['Viraj', $default_admin_email, $hash]
    );
} else {
    // Promote to admin and refresh password so the documented credentials always work.
    db_execute(
        $conn,
        "UPDATE users SET role = 'admin', password = ? WHERE user_id = ?",
        'si',
        [password_hash($default_admin_pass, PASSWORD_DEFAULT), $existing['user_id']]
    );
}

/**
 * Display a premium styled database error page
 */
function show_maintenance_page($error_msg) {
    header('HTTP/1.1 503 Service Unavailable');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Maintenance - AI Study Notes</title>
        <link rel="stylesheet" href="assets/css/style.css">
        <style>
            body {
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
                margin: 0;
            }
            .maintenance-card {
                text-align: center;
                max-width: 500px;
                padding: 40px;
            }
            .maintenance-icon {
                font-size: 3rem;
                color: #d29922;
                margin-bottom: 20px;
            }
        </style>
    </head>
    <body>
        <div class="card maintenance-card">
            <div class="maintenance-icon">⚠️</div>
            <h2>System Temporarily Unavailable</h2>
            <p style="margin: 15px 0 25px; color: #8b949e;">
                We are experiencing database connectivity issues. Our team has been notified. Please try again in a few minutes.
            </p>
            <div style="font-size: 0.85rem; color: #f85149; background: rgba(248,81,73,0.1); padding: 10px; border-radius: 6px; border: 1px solid rgba(248,81,73,0.2);">
                Error Code: <?php echo htmlspecialchars($error_msg); ?>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
