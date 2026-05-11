<?php
session_start();
require_once 'config.php';

checkUserAuth();

$conn = getConnection();
$net_id = $_SESSION['sess_username'];
$term_id = getCurrentTerm($conn);

$result = mysqli_query($conn, "SELECT c.c_id as id, c.c_name as name, c.descr, t.timings, 
                               CASE WHEN u.estatus='e' THEN 'Enrolled' ELSE 'Dropped' END as status 
                               FROM user_courses_enrolled u 
                               JOIN course_details c ON u.c_id = c.c_id 
                               JOIN course_term_assignment t ON c.c_id = t.c_id 
                               WHERE u.net_id='$net_id' AND u.term_id='$term_id' AND t.term_id='$term_id'");

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

header('Content-Type: application/json');
echo json_encode(['data' => $data]);
closeConnection();
?>