<?php
// Error reporting - turn off for production
error_reporting(0);
ini_set('display_errors', 0);

require_once 'config.php';

// Check admin authentication
checkAdminAuth();

$conn = getConnection();

if (!$conn) {
    header('Content-Type: application/json');
    echo json_encode(['data' => [], 'error' => 'Database connection failed']);
    exit();
}

$dept = isset($_GET['dept']) ? $_GET['dept'] : '';
$term_id = getCurrentTerm($conn);

// IMPORTANT: Only show courses with status = '1' (active)
$sql = "SELECT 
        c.c_id as id, 
        c.c_no as cnum, 
        c.s_no as snum, 
        c.c_name as cname, 
        COALESCE(c.descr, 'No description') as descr,
        COALESCE(d.dname, 'Unknown') as dname,
        COALESCE(t.avail_seats, 0) as avail_seats
        FROM course_details c 
        LEFT JOIN department d ON c.d_id = d.d_id 
        LEFT JOIN course_term_assignment t ON c.c_id = t.c_id AND t.term_id = $term_id
        WHERE t.status = '1' OR t.status IS NULL";

if (!empty($dept)) {
    $sql .= " AND c.d_id = '" . mysqli_real_escape_string($conn, $dept) . "'";
}

$result = mysqli_query($conn, $sql);

if (!$result) {
    header('Content-Type: application/json');
    echo json_encode(['data' => [], 'error' => mysqli_error($conn)]);
    closeConnection();
    exit();
}

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = [
        'id' => $row['id'],
        'cnum' => $row['cnum'],
        'snum' => $row['snum'],
        'cname' => $row['cname'],
        'descr' => $row['descr'],
        'dname' => $row['dname'],
        'avail_seats' => $row['avail_seats']
    ];
}

header('Content-Type: application/json');
echo json_encode(['data' => $data]);
closeConnection();
?>