<?php
require_once __DIR__ . '/config.php';

function db(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('Database connection failed: ' . $conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

/**
 * Prepared-statement query helper.
 * Usage: db_query("SELECT * FROM users WHERE id = ?", [1])
 */
function db_query(string $sql, array $params = []): mysqli_result|mysqli_stmt {
    $db   = db();
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Query prepare failed: ' . $db->error . ' | SQL: ' . $sql);
    }
    if ($params) {
        $types = '';
        foreach ($params as $p) {
            if (is_int($p))    $types .= 'i';
            elseif (is_float($p)) $types .= 'd';
            else                $types .= 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    // For INSERT/UPDATE/DELETE get_result returns false; return stmt for affected_rows
    return $result !== false ? $result : $stmt;
}

/** Fetch all rows as associative array */
function db_fetch_all(string $sql, array $params = []): array {
    $result = db_query($sql, $params);
    if ($result instanceof mysqli_result) {
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

/** Fetch single row */
function db_fetch_one(string $sql, array $params = []): ?array {
    $result = db_query($sql, $params);
    if ($result instanceof mysqli_result) {
        $row = $result->fetch_assoc();
        return $row ?: null;
    }
    return null;
}

/** Return last insert ID */
function db_last_id(): int {
    return db()->insert_id;
}

/** Return affected rows from last stmt */
function db_affected(): int {
    return db()->affected_rows;
}

