<?php
session_start();
require_once 'config.php';

checkUserAuth();

$conn = getConnection();
$net_id = $_SESSION['sess_username'];
$c_id = $_POST['c_id'] ?? '';

$result = mysqli_query($conn, "DELETE FROM user_cart WHERE net_id='$net_id' AND c_id='$c_id'");
echo $result ? "success" : "error";
closeConnection();
?>