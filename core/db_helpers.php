<?php
// core/db_helpers.php
// Safe mysqli helpers used across the app.
// Every function handles a failed prepare() gracefully so the user
// never sees "Call to a member function bind_param() on bool".

/**
 * Prepare a statement and return it, or null on failure.
 * Optionally logs the SQL error to PHP's error log for debugging.
 */
function db_prepare(mysqli $conn, string $sql, string $context = ''): ?mysqli_stmt {
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("db_prepare failed ($context): " . $conn->error . " | SQL: $sql");
        return null;
    }
    return $stmt;
}

/**
 * Run a parameterised query and return a single scalar value (first column of first row).
 * Returns $default if the query fails or returns no rows.
 */
function db_fetch_scalar(mysqli $conn, string $sql, string $types, array $params, $default = 0) {
    $stmt = db_prepare($conn, $sql, 'scalar');
    if ($stmt === null) return $default;
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();
    $stmt->close();
    return ($row !== null && $row[0] !== null) ? $row[0] : $default;
}

/**
 * Run a parameterised query and return an array of associative rows.
 * Returns [] if the query fails or has no rows.
 */
function db_fetch_all(mysqli $conn, string $sql, string $types, array $params): array {
    $stmt = db_prepare($conn, $sql, 'all');
    if ($stmt === null) return [];
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows ?: [];
}

/**
 * Run a parameterised query and return a single associative row.
 * Returns null if the query fails or has no rows.
 */
function db_fetch_one(mysqli $conn, string $sql, string $types, array $params): ?array {
    $stmt = db_prepare($conn, $sql, 'one');
    if ($stmt === null) return null;
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Run a parameterised INSERT/UPDATE/DELETE. Returns true on success.
 */
function db_execute(mysqli $conn, string $sql, string $types, array $params): bool {
    $stmt = db_prepare($conn, $sql, 'execute');
    if ($stmt === null) return false;
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

/**
 * Run an INSERT and return the new auto-increment ID, or 0 on failure.
 */
function db_execute_insert(mysqli $conn, string $sql, string $types, array $params): int {
    $stmt = db_prepare($conn, $sql, 'insert');
    if ($stmt === null) return 0;
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        $stmt->close();
        return 0;
    }
    $id = $stmt->insert_id;
    $stmt->close();
    return (int) $id;
}
