<?php
session_start();
require_once 'config.php';

$conn = getConnection();

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$username = mysqli_real_escape_string($conn, $_POST["username"]);
$fname = mysqli_real_escape_string($conn, $_POST["fname"]);
$lname = mysqli_real_escape_string($conn, $_POST["lname"]);
$gender = mysqli_real_escape_string($conn, $_POST["gender"]);
$email = mysqli_real_escape_string($conn, $_POST["email"]);
$phone = mysqli_real_escape_string($conn, $_POST["contact"]);
$deptid = mysqli_real_escape_string($conn, $_POST["department"]);
$password = $_POST["password"];

// Validate password length
if (strlen($password) < 6) {
    header('Location: index.php?error=weak_password');
    exit();
}

// Validate contact number
if (!preg_match('/^\d{10}$/', $phone)) {
    header('Location: index.php?error=invalid_contact');
    exit();
}

// Check if username exists
$check_user = mysqli_query($conn, "SELECT net_id FROM user_login WHERE net_id='$username'");
if (mysqli_num_rows($check_user) > 0) {
    header('Location: index.php?error=username_taken');
    exit();
}

// Check if email exists
$check_email = mysqli_query($conn, "SELECT email FROM users WHERE email='$email'");
if (mysqli_num_rows($check_email) > 0) {
    header('Location: index.php?error=email_taken');
    exit();
}

// Hash password with BCRYPT
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert user
$sql = "INSERT INTO users (net_id, firstname, lastname, email, d_id, u_role, phone, gender) 
        VALUES ('$username', '$fname', '$lname', '$email', '$deptid', 'student', '$phone', '$gender')";
$sql1 = "INSERT INTO user_login (net_id, password) VALUES ('$username', '$hashed_password')";

if(mysqli_query($conn, $sql) && mysqli_query($conn, $sql1)) {
    header('Location: index.php?success=registered');
} else {
    header('Location: index.php?error=register_failed');
}

mysqli_close($conn);
?>