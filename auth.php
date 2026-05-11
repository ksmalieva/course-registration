<?php
session_start();

$servername = "localhost";
$dbusername = "root";
$dbpassword = "malika05";
$dbname = "sqa";

if(empty($_POST["username"]) || empty($_POST["password"])){
    header('Location: index.php?error=empty');
    exit();
}

$conn = mysqli_connect($servername, $dbusername, $dbpassword, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$username = mysqli_real_escape_string($conn, $_POST["username"]);
$password = $_POST["password"];

// Check if user exists in user_login
$sql = "SELECT * FROM user_login WHERE net_id='$username'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_array($result, MYSQLI_ASSOC);
    
    // Verify password using BCRYPT
    if (password_verify($password, $row['password'])) {
        // Get user details from users table
        $sql1 = "SELECT * FROM users WHERE net_id='$username'";
        $result1 = mysqli_query($conn, $sql1);
        
        if (mysqli_num_rows($result1) > 0) {
            $row1 = mysqli_fetch_array($result1, MYSQLI_ASSOC);
            
            session_regenerate_id(true);
            $_SESSION['sess_username'] = $username;
            $_SESSION['sess_name'] = $row1['firstname'] . ' ' . $row1['lastname'];
            $_SESSION['sess_role'] = $row1['u_role'];
            
            // Redirect based on role
            if($row1['u_role'] == 'administrator') {
                header('Location: admin/welcomeAdmin.php');
            } else {
                header('Location: user/welcome.php');
            }
            exit();
        } else {
            header('Location: index.php?error=invalid');
            exit();
        }
    } else {
        header('Location: index.php?error=invalid');
        exit();
    }
} else {
    header('Location: index.php?error=invalid');
    exit();
}

mysqli_close($conn);
?>