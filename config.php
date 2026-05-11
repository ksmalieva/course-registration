<?php
// ======================================================
// Database Configuration File
// Include this in every PHP file that needs database access
// ======================================================

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'malika05');
define('DB_NAME', 'sqa');

// Create connection function
function getConnection() {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if (!$conn) {
        error_log("Database connection failed: " . mysqli_connect_error());
        die(json_encode(['error' => 'Database connection failed']));
    }
    
    mysqli_set_charset($conn, 'utf8mb4');
    return $conn;
}

// Get current active term
function getCurrentTerm($conn) {
    $result = mysqli_query($conn, "SELECT term_id FROM term_code WHERE status = '1' LIMIT 1");
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['term_id'];
    }
    return 1; // Default term ID
}

// Hash password with salt (matching your existing method)
function hashPassword($password, $salt) {
    $hash = hash('sha256', $password);
    $hashed = hash('sha256', $salt . $hash);
    return substr($hashed, 0, -14);
}

// Generate random salt
function generateSalt() {
    return substr(md5(uniqid(rand(), true)), 0, 3);
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['sess_username']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['sess_role']) && $_SESSION['sess_role'] === 'administrator';
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../index.php');
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ../user/welcome.php');
        exit();
    }
}
?>