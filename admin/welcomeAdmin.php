<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['sess_username'])) {
    header('Location: ../index.php');
    exit();
}

if ($_SESSION['sess_role'] !== 'administrator') {
    header('Location: ../user/welcome.php');
    exit();
}

$servername = "localhost";
$dbusername = "root";
$dbpassword = "malika05";
$dbname = "sqa";

$conn = mysqli_connect($servername, $dbusername, $dbpassword, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Get stats
$courses_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM course_details");
$total_courses = mysqli_fetch_assoc($courses_result)['total'];

$students_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE u_role='student'");
$total_students = mysqli_fetch_assoc($students_result)['total'];

$enroll_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM user_courses_enrolled WHERE estatus='e'");
$total_enrollments = mysqli_fetch_assoc($enroll_result)['total'];

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - UniEnroll</title>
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
        .stats { display: flex; gap: 20px; margin-bottom: 30px; }
        .stat-box { background: white; padding: 20px; border-radius: 5px; flex: 1; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .stat-number { font-size: 32px; font-weight: bold; color: #428bca; }
        .card { background: white; padding: 20px; border-radius: 5px; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .btn-danger { background: #d9534f; color: white; padding: 5px 10px; border: none; border-radius: 3px; cursor: pointer; margin: 0 2px; }
        .btn-warning { background: #f0ad4e; color: white; padding: 5px 10px; border: none; border-radius: 3px; cursor: pointer; margin: 0 2px; }
        .btn-warning:hover { background: #ec971f; }
        .btn-danger:hover { background: #c9302c; }
        .action-buttons { display: flex; gap: 5px; justify-content: center; }
        .dept-filter { margin-bottom: 20px; padding: 10px; background: #f5f5f5; border-radius: 5px; display: flex; align-items: center; gap: 10px; }
        .dept-filter label { font-weight: bold; margin: 0; }
        .dept-filter select { padding: 5px 10px; border-radius: 3px; border: 1px solid #ddd; }
        .toast { position: fixed; bottom: 20px; right: 20px; background: #333; color: white; padding: 10px 20px; border-radius: 5px; display: none; z-index: 1000; }
        .toast.show { display: block; }
        .toast.success { background: #28a745; }
        .toast.error { background: #dc3545; }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>UniEnroll</h2>
    <hr>
    <a href="welcomeAdmin.php" class="active">Dashboard</a>
    <a href="AddCourses.php">Add Course</a>
    <a href="DeleteCourses.php">Delete Course</a>
    <a href="addUserCourse.php">Enroll Student</a>
    <a href="dropUserCourse.php">Drop Student</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="content">
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['sess_name']); ?></h1>
    
    <div class="stats">
        <div class="stat-box">
            <div class="stat-number"><?php echo $total_courses; ?></div>
            <div>Total Courses</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo $total_students; ?></div>
            <div>Total Students</div>
        </div>
        <div class="stat-box">
            <div class="stat-number"><?php echo $total_enrollments; ?></div>
            <div>Total Enrollments</div>
        </div>
    </div>
    
    <div class="card">
        <h3>All Courses</h3>
        <div class="dept-filter">
            <label>Filter by Department:</label>
            <select id="deptFilter">
                <option value="">All Departments</option>
                <option value="CS">Computer Science</option>
                <option value="CE">Computer Engineering</option>
                <option value="ACCI">Accounting</option>
                <option value="AHSI">Art History</option>
                <option value="BIOL">Biology</option>
                <option value="BUAN">Business Analytics</option>
                <option value="ITM">IT Management</option>
            </select>
        </div>
        <table id="coursesTable" class="display" style="width:100%">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Course No</th>
                    <th>Section</th>
                    <th>Course Name</th>
                    <th>Description</th>
                    <th>Department</th>
                    <th>Seats</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr><td colspan="8" style="text-align: center;">Loading courses...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div id="toast" class="toast"></div>

<script>
function showToast(message, type = 'success') {
    const toast = $('#toast');
    toast.text(message).removeClass().addClass('toast show ' + type);
    setTimeout(() => toast.removeClass('show'), 3000);
}

function editCourse(id) {
    window.location.href = 'UpdateCourseTotalNew.php?c_id=' + id;
}

$(document).ready(function() {
    var table = $('#coursesTable').DataTable({
        ajax: {
            url: 'fetchCourses.php',
            type: 'GET',
            dataType: 'json',
            data: function(d) {
                return { dept: $('#deptFilter').val() };
            },
            error: function(xhr, status, error) {
                console.log('DataTable Error:', error);
                $('#coursesTable tbody').html('<tr><td colspan="8" style="text-align: center; color: red;">Error loading courses: ' + error + '</td></tr>');
            }
        },
        columns: [
            { data: 'id' },
            { data: 'cnum' },
            { data: 'snum' },
            { data: 'cname' },
            { data: 'descr' },
            { data: 'dname' },
            { data: 'avail_seats' },
            {
                data: null,
                render: function(data, type, row) {
                    return '<div class="action-buttons">' +
                           '<button class="btn-warning" onclick="editCourse(' + row.id + ')">Edit</button>'
                           '</div>';
                }
            }
        ],
        pageLength: 10,
        processing: true
    });
    
    $('#deptFilter').on('change', function() {
        table.ajax.reload();
    });
});
</script>
</body>
</html>