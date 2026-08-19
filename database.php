<?php
/**
 * DATABASE CONNECTIONS
 */

require_once __DIR__ . '/config.php';

// ── MySQL Connection ──
function getMySQL() {
    static $conn = null;
    
    if ($conn === null) {
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($conn->connect_error) {
                throw new Exception("MySQL connection failed: " . $conn->connect_error);
            }
            
            $conn->set_charset("utf8mb4");
            logMessage("✅ MySQL connected");
        } catch (Exception $e) {
            logMessage("❌ MySQL error: " . $e->getMessage());
            return null;
        }
    }
    
    return $conn;
}

// ── SQLite Connection ──
function getSQLite() {
    static $db = null;
    
    if ($db === null) {
        try {
            $db = new PDO('sqlite:' . SQLITE_DB);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            logMessage("✅ SQLite connected");
        } catch (PDOException $e) {
            logMessage("❌ SQLite error: " . $e->getMessage());
            return null;
        }
    }
    
    return $db;
}

// ── INIT TABLES ──
function initTables() {
    $db = getMySQL();
    if (!$db) return false;
    
    // Create telegram_users table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS telegram_users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        telegram_id BIGINT UNIQUE NOT NULL,
        telegram_username VARCHAR(100),
        chat_id BIGINT,
        linked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    return $db->query($sql);
}

// ── LOGGING ──
function logMessage($message) {
    $log = "[" . date('Y-m-d H:i:s') . "] " . $message . "\n";
    file_put_contents(LOG_FILE, $log, FILE_APPEND);
}

// Initialize tables
initTables();
?>