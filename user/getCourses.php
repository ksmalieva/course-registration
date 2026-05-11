<?php
session_start();
require_once 'config.php';

checkUserAuth();

$conn = getConnection();
$net_id = $_SESSION['sess_username'];
$dept = $_GET['dept'] ?? '';
$term_id = getCurrentTerm($conn);

$sql = "SELECT c.c_id as id, c.c_no as cnum, c.s_no as snum, c.c_name as cname, 
        c.descr, d.dname, t.avail_seats, COALESCE(p.prereq, 'None') as prereq
        FROM course_details c 
        JOIN department d ON c.d_id = d.d_id 
        JOIN course_term_assignment t ON c.c_id = t.c_id 
        LEFT JOIN pre_req p ON c.c_id = p.c_id
        WHERE t.term_id='$term_id' AND t.status='1' AND t.avail_seats > 0
        AND c.c_id NOT IN (SELECT c_id FROM user_courses_enrolled WHERE net_id='$net_id' AND term_id='$term_id' AND estatus='e')
        AND c.c_id NOT IN (SELECT c_id FROM user_cart WHERE net_id='$net_id')";

if (!empty($dept) && $dept != 'All') {
    $sql .= " AND c.d_id='$dept'";
}

$result = mysqli_query($conn, $sql);
$data = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data[] = [
        'id' => $row['id'],
        'cnum' => $row['cnum'],
        'snum' => $row['snum'],
        'cname' => $row['cname'],
        'descr' => $row['descr'],
        'dname' => $row['dname'],
        'avail_seats' => $row['avail_seats'],
        'prereq' => $row['prereq']
    ];
}

header('Content-Type: application/json');
echo json_encode(['data' => $data]);
closeConnection();
?>