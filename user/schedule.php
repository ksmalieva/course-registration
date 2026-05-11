<?php
session_start();
require_once 'config.php';
checkUserAuth();

$conn = getConnection();
$net_id = $_SESSION['sess_username'];
$term_id = getCurrentTerm($conn);
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Schedule - UniEnroll</title>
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
    </style>
</head>
<body>
<div class="sidebar">
    <h2>UniEnroll</h2>
    <hr>
    <a href="welcome.php">Dashboard</a>
    <a href="enroll.php">Browse Courses</a>
    <a href="cart.php">My Cart</a>
    <a href="schedule.php" class="active">My Schedule</a>
    <a href="dropCourse.php">Drop Course</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="content">
    <div class="topbar">
        <h2>My Schedule</h2>
        <div class="breadcrumb">Your current course schedule</div>
    </div>
    <div class="page-body">
        <div class="card">
            <table id="scheduleTable" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th>Course ID</th>
                        <th>Course Name</th>
                        <th>Description</th>
                        <th>Timings</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td colspan="5" style="text-align: center;">Loading schedule...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <footer>© UniEnroll - Course Registration System</footer>
</div>

<script>
$(document).ready(function() {
    $('#scheduleTable').DataTable({
        ajax: {
            url: 'getSchedule.php',
            dataSrc: 'data',
            error: function(xhr, status, error) {
                console.error('Error:', error);
            }
        },
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'descr' },
            { data: 'timings' },
            { 
                data: 'status',
                render: function(data) {
                    if (data === 'Enrolled') {
                        return '<span style="color: #28a745;">✓ Enrolled</span>';
                    }
                    return '<span style="color: #dc3545;">✗ Dropped</span>';
                }
            }
        ]
    });
});
</script>
</body>
</html>