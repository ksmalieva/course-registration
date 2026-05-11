<?php
// ======================================================
// Admin Database Configuration
// ======================================================

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'malika05');
define('DB_NAME', 'sqa');

/**
 * Get database connection
 */
function getConnection() {
    static $conn = null;
    
    if ($conn === null) {
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$conn) {
            error_log("Database connection failed: " . mysqli_connect_error());
            return null;
        }
        mysqli_set_charset($conn, 'utf8mb4');
    }
    return $conn;
}

/**
 * Check if user is logged in as admin
 */
function checkAdminAuth() {
    if (!isset($_SESSION['sess_username'])) {
        header('Location: ../index.php');
        exit();
    }
    if ($_SESSION['sess_role'] !== 'administrator') {
        header('Location: ../user/welcome.php');
        exit();
    }
}

/**
 * Get current active term
 */
function getCurrentTerm($conn) {
    $result = mysqli_query($conn, "SELECT term_id FROM term_code WHERE status = '1' LIMIT 1");
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['term_id'];
    }
    return 1;
}

/**
 * Close connection
 */
function closeConnection() {
    static $conn = null;
    if ($conn !== null) {
        mysqli_close($conn);
        $conn = null;
    }
}
?>