<?php
require_once dirname(__DIR__) . '/config.php';

$conn = getConnection();
$term_id = getCurrentTerm($conn);

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $c_id = $_POST['c_id'];
    $net_id = $_POST['netId'];
    
    $result = mysqli_query($conn, "UPDATE user_courses_enrolled SET estatus='d' WHERE net_id='$net_id' AND c_id=$c_id AND term_id=$term_id");
    
    if($result) {
        mysqli_query($conn, "UPDATE course_term_assignment SET avail_seats = avail_seats + 1 WHERE c_id=$c_id AND term_id=$term_id");
        echo "success";
    } else {
        echo "error";
    }
    mysqli_close($conn);
    exit();
}

// Get student's courses for display
$net_id = isset($_GET['netId']) ? $_GET['netId'] : '';
$courses = [];
if (!empty($net_id)) {
    $query = mysqli_query($conn, "SELECT c.c_id as id, c.c_name as name, c.descr 
                                   FROM user_courses_enrolled u 
                                   JOIN course_details c ON u.c_id = c.c_id 
                                   WHERE u.net_id='$net_id' AND u.term_id=$term_id AND u.estatus='e'");
    while ($row = mysqli_fetch_assoc($query)) {
        $courses[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Drop Student Course - Admin</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.10.13/css/jquery.dataTables.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.13/js/jquery.dataTables.min.js"></script>
    <style>
        body { background: #c1bdba; font-family: 'Titillium Web', sans-serif; }
        .sidebar { background: #2c3e50; padding: 20px; height: 100vh; position: fixed; width: 220px; color: white; }
        .sidebar a { color: white; display: block; padding: 10px 15px; margin: 5px 0; text-decoration: none; }
        .sidebar a:hover, .sidebar a.active { background: #428bca; border-radius: 5px; }
        .content { margin-left: 240px; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { font-weight: bold; }
        .btn-danger { background: #d9534f; color: white; padding: 5px 10px; border: none; border-radius: 3px; cursor: pointer; }
        .btn-primary { background: #428bca; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer; }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>UniEnroll</h2>
    <hr>
    <a href="welcomeAdmin.php">Dashboard</a>
    <a href="AddCourses.php">Add Course</a>
    <a href="DeleteCourses.php">Delete Course</a>
    <a href="addUserCourse.php">Enroll Student</a>
    <a href="dropUserCourse.php" class="active">Drop Student</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="content">
    <div class="card">
        <h3>Drop Student from Course</h3>
        <div class="form-group">
            <label>Student Net ID:</label>
            <div style="display: flex; gap: 10px;">
                <input type="text" id="netId" placeholder="Enter student net ID" style="width: 300px; padding: 8px;">
                <button type="button" class="btn-primary" onclick="loadStudentCourses()">Load Courses</button>
            </div>
        </div>
        <table id="coursesTable" class="display" style="width:100%">
            <thead>
                <tr>
                    <th>Course ID</th>
                    <th>Course Name</th>
                    <th>Description</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <tr><td colspan="4" style="text-align: center;">Enter a Net ID and click Load Courses</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
var coursesTable;

$(document).ready(function() {
    coursesTable = $('#coursesTable').DataTable({
        data: [],
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'descr' },
            {
                data: null,
                render: function(data, type, row) {
                    return '<button class="btn-danger" onclick="dropCourse(' + row.id + ')">Drop Course</button>';
                }
            }
        ]
    });
});

function loadStudentCourses() {
    var netId = $('#netId').val().trim();
    if(!netId) {
        alert('Please enter student Net ID');
        return;
    }
    
    $.ajax({
        url: 'getStudentCourses.php',
        type: 'GET',
        data: { netId: netId },
        dataType: 'json',
        success: function(res) {
            if(res.data && res.data.length > 0) {
                coursesTable.clear().rows.add(res.data).draw();
            } else {
                coursesTable.clear().draw();
                alert('No enrolled courses found for this student');
            }
        },
        error: function() {
            alert('Error loading courses');
        }
    });
}

function dropCourse(courseId) {
    var netId = $('#netId').val().trim();
    if(confirm('Drop course for student ' + netId + '?')) {
        $.post('dropUserCourse.php', { c_id: courseId, netId: netId }, function(res) {
            if(res === 'success') {
                alert('Course dropped successfully');
                loadStudentCourses();
            } else {
                alert('Failed to drop course');
            }
        });
    }
}
</script>
</body>
</html>