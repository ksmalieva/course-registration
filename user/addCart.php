<?php
session_start();
require_once 'config.php';

checkUserAuth();

$conn = getConnection();
$net_id = $_SESSION['sess_username'];
$c_id = $_POST['c_id'] ?? '';

if (!$c_id) {
    echo "error";
    exit();
}

$term_id = getCurrentTerm($conn);

// Check cart count
$res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM user_cart WHERE net_id='$net_id'");
$cnt = mysqli_fetch_assoc($res)['cnt'];
if ($cnt >= 3) {
    echo "cart_full";
    exit();
}

// Check if already in cart
$res = mysqli_query($conn, "SELECT * FROM user_cart WHERE net_id='$net_id' AND c_id='$c_id'");
if (mysqli_num_rows($res) > 0) {
    echo "already_in_cart";
    exit();
}

// Check if already enrolled
$res = mysqli_query($conn, "SELECT * FROM user_courses_enrolled 
                            WHERE net_id='$net_id' AND c_id='$c_id' AND term_id='$term_id' AND estatus='e'");
if (mysqli_num_rows($res) > 0) {
    echo "already_enrolled";
    exit();
}

$result = mysqli_query($conn, "INSERT INTO user_cart (net_id, c_id, added_date) VALUES ('$net_id', '$c_id', NOW())");
echo $result ? "success" : "error";
closeConnection();
?>