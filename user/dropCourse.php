<?php
session_start();
require_once 'config.php';

checkUserAuth();

$conn = getConnection();
$net_id = $_SESSION['sess_username'];
$c_id = $_POST['c_id'] ?? '';
$term_id = getCurrentTerm($conn);

$conn->begin_transaction();
$success = mysqli_query($conn, "UPDATE user_courses_enrolled SET estatus='d' WHERE net_id='$net_id' AND c_id='$c_id' AND term_id='$term_id'");
if ($success) {
    mysqli_query($conn, "UPDATE course_term_assignment SET avail_seats = avail_seats + 1 WHERE c_id='$c_id' AND term_id='$term_id'");
    $conn->commit();
} else {
    $conn->rollback();
    echo "error";
}
closeConnection();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Drop Course - UniEnroll</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.10.13/css/jquery.dataTables.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.13/js/jquery.dataTables.min.js"></script>
    <style>
        body { background: #c1bdba; font-family: 'Titillium Web', sans-serif; }
        .sidebar { background: #2c3e50; padding: 20px; height: 100vh; position: fixed; width: 220px; color: white; }
        .sidebar a { color: white; display: block; padding: 10px; margin: 5px 0; text-decoration: none; }
        .sidebar a:hover, .sidebar a.active { background: #428bca; border-radius: 5px; }
        .content { margin-left: 240px; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        h1 { margin-top: 0; }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>UniEnroll</h2>
    <hr>
    <a href="welcome.php">Dashboard</a>
    <a href="enroll.php">Browse Courses</a>
    <a href="cart.php">My Cart</a>
    <a href="schedule.php">My Schedule</a>
    <a href="dropCourse.php" class="active">Drop Course</a>
    <a href="../logout.php">Logout</a>
</div>
    <div class="content">
        <div class="topbar">
            <h2>Drop Course</h2>
            <div class="breadcrumb">Remove a course from your schedule</div>
        </div>
        <div class="page-body">
            <div class="card">
                <div class="alert alert-warning">⚠ Dropping a course will free up a seat for other students.</div>
                <table id="coursesTable" class="display" style="width:100%">
                    <thead>
                        <tr>
                            <th>Course ID</th>
                            <th>Course Name</th>
                            <th>Description</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
        <footer>© UniEnroll - Course Registration System</footer>
    </div>
</div>
<div id="toast"></div>

<script>
let table;

function showToast(message, type = 'success') {
    const toast = $('#toast');
    toast.text(message).removeClass().addClass('show ' + type);
    setTimeout(() => toast.removeClass('show'), 3000);
}

function dropCourse(id) {
    if (!confirm('Drop this course?')) return;
    $.post('dropCourse.php', { c_id: id }, function(res) {
        if (res === 'success') {
            showToast('Course dropped successfully', 'success');
            table.ajax.reload();
        } else {
            showToast('Failed to drop course', 'error');
        }
    });
}

$(document).ready(function() {
    table = $('#coursesTable').DataTable({
        ajax: {
            url: 'getUserCourses.php',
            dataSrc: 'data'
        },
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'descr' },
            {
                render: function(data, type, row) {
                    if (row.status === 'Enrolled') {
                        return '<button class="btn btn-danger btn-sm" onclick="dropCourse(\'' + row.id + '\')">Drop Course</button>';
                    }
                    return '<span class="text-muted">Already Dropped</span>';
                }
            }
        ]
    });
});
</script>
</body>
</html>