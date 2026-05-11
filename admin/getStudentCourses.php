<?php
require_once dirname(__DIR__) . '/config.php';

$conn = getConnection();
$term_id = getCurrentTerm($conn);
$net_id = isset($_GET['netId']) ? $_GET['netId'] : '';
$courses = [];

if(!empty($net_id)) {
    $query = mysqli_query($conn, "SELECT c.c_id as id, c.c_name as name, c.descr 
                                   FROM user_courses_enrolled u 
                                   JOIN course_details c ON u.c_id = c.c_id 
                                   WHERE u.net_id='$net_id' AND u.term_id=$term_id AND u.estatus='e'");
    while($row = mysqli_fetch_assoc($query)) {
        $courses[] = $row;
    }
}

echo json_encode(['data' => $courses]);
mysqli_close($conn);
?>