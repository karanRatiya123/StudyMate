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
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if ($conn->query($sql)) {
        $conn->select_db(DB_NAME);
    } else {
        show_maintenance_page("Failed to select database and database auto-creation failed.");
    }
}

// Set charset to support emojis & other unicode chars
if (!$conn->set_charset("utf8mb4")) {
    show_maintenance_page("Failed to configure character encoding.");
}

// Auto-initialize tables if they don't exist
$table_check = $conn->query("SHOW TABLES LIKE 'users'");
if ($table_check && $table_check->num_rows === 0) {
    $schema_file = __DIR__ . '/db_schema.sql';
    if (file_exists($schema_file)) {
        $schema_sql = file_get_contents($schema_file);
        
        // Remove CREATE DATABASE and USE statements from schema to avoid conflicts
        $schema_sql = preg_replace('/CREATE DATABASE[^;]+;/i', '', $schema_sql);
        $schema_sql = preg_replace('/USE [^;]+;/i', '', $schema_sql);
        
        if ($conn->multi_query($schema_sql)) {
            // Flush multi query results
            do {
                if ($res = $conn->store_result()) {
                    $res->free();
                }
            } while ($conn->next_result());
        }
    }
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
