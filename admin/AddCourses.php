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

require_once dirname(__DIR__) . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();  // FIXED: Use getConnection() instead of undefined variables
    
    $c_id = $_POST['courseid'];
    $c_no = $_POST['coursenumber'];
    $s_no = $_POST['sectionnumber'];
    $prereq = $_POST['prereq'];
    $prof = $_POST['professor'];
    $term_id = $_POST['termid'];
    $timings = $_POST['timings'];
    $max = $_POST['maxclassstrength'];
    $dept = $_POST['deptid'];
    $name = $_POST['coursename'];
    $desc = $_POST['description'];
    
    $sql1 = "INSERT INTO course_details (c_id, c_no, s_no, d_id, c_name, descr) VALUES ($c_id, '$c_no', '$s_no', '$dept', '$name', '$desc')";
    $sql2 = "INSERT INTO course_term_assignment (c_id, lname, term_id, status, timings, max_strength, avail_seats) VALUES ($c_id, '$prof', $term_id, '1', '$timings', $max, $max)";
    $sql3 = "INSERT INTO pre_req (c_id, prereq) VALUES ($c_id, '$prereq')";
    
    $success = mysqli_query($conn, $sql1) && mysqli_query($conn, $sql2) && mysqli_query($conn, $sql3);
    
    echo json_encode(['success' => $success]);
    mysqli_close($conn);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Course - Admin</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <style>
        body { background: #c1bdba; font-family: 'Titillium Web', sans-serif; }
        .sidebar { background: #2c3e50; padding: 20px; height: 100vh; position: fixed; width: 220px; color: white; }
        .sidebar a { color: white; display: block; padding: 10px 15px; margin: 5px 0; text-decoration: none; }
        .sidebar a:hover, .sidebar a.active { background: #428bca; border-radius: 5px; }
        .content { margin-left: 240px; padding: 20px; }
        .container { background: white; padding: 30px; border-radius: 5px; max-width: 600px; margin: 0; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        input, select, textarea { width: 100%; padding: 8px; margin: 5px 0 15px; border: 1px solid #ddd; border-radius: 3px; }
        label { font-weight: bold; }
        .btn { background: #428bca; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer; }
        .btn-clear { background: #6c757d; }
        .message { margin-top: 15px; padding: 10px; border-radius: 3px; }
        .success { background: #dff0d8; color: #3c763d; border: 1px solid #d6e9c6; }
        .error { background: #f2dede; color: #a94442; border: 1px solid #ebccd1; }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>UniEnroll</h2>
    <hr>
    <a href="welcomeAdmin.php">Dashboard</a>
    <a href="AddCourses.php" class="active">Add Course</a>
    <a href="DeleteCourses.php">Delete Course</a>
    <a href="addUserCourse.php">Enroll Student</a>
    <a href="dropUserCourse.php">Drop Student</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="content">
    <div class="container">
        <h2>Add New Course</h2>
        <form id="courseForm">
            <label>Course ID:</label>
            <input type="number" id="courseid" required>
            
            <label>Course Number:</label>
            <input type="text" id="coursenumber" required>
            
            <label>Section Number:</label>
            <input type="text" id="sectionnumber" required>
            
            <label>Pre-requisite:</label>
            <input type="text" id="prereq" value="None">
            
            <label>Professor:</label>
            <input type="text" id="professor" required>
            
            <label>Term ID:</label>
            <input type="number" id="termid" value="1" required>
            
            <label>Timings:</label>
            <input type="text" id="timings" placeholder="e.g., MWF 10:00-11:00" required>
            
            <label>Max Class Strength:</label>
            <input type="number" id="maxclassstrength" required>
            
            <label>Department ID:</label>
            <select id="deptid">
                <option value="CS">CS - Computer Science</option>
                <option value="CE">CE - Computer Engineering</option>
                <option value="ACCI">ACCI - Accounting</option>
                <option value="BUAN">BUAN - Business Analytics</option>
                <option value="ITM">ITM - IT Management</option>
            </select>
            
            <label>Course Name:</label>
            <input type="text" id="coursename" required>
            
            <label>Description:</label>
            <textarea id="description" rows="3"></textarea>
            
            <button type="button" class="btn" onclick="addCourse()">Add Course</button>
            <button type="button" class="btn btn-clear" onclick="document.getElementById('courseForm').reset()">Clear</button>
        </form>
        <div id="message"></div>
    </div>
</div>

<script>
function addCourse() {
    var required = ['courseid', 'coursenumber', 'sectionnumber', 'professor', 'timings', 'maxclassstrength', 'coursename'];
    for(var i = 0; i < required.length; i++) {
        if($('#' + required[i]).val().trim() === '') {
            $('#message').html('<div class="message error">Please fill all required fields</div>');
            return;
        }
    }
    
    $.post('AddCourses.php', {
        courseid: $('#courseid').val(),
        coursenumber: $('#coursenumber').val(),
        sectionnumber: $('#sectionnumber').val(),
        prereq: $('#prereq').val(),
        professor: $('#professor').val(),
        termid: $('#termid').val(),
        timings: $('#timings').val(),
        maxclassstrength: $('#maxclassstrength').val(),
        deptid: $('#deptid').val(),
        coursename: $('#coursename').val(),
        description: $('#description').val()
    }, function(res) {
        try {
            var data = JSON.parse(res);
            if(data.success) {
                $('#message').html('<div class="message success">✓ Course added successfully!</div>');
                $('#courseForm')[0].reset();
                setTimeout(function() { $('#message').empty(); }, 3000);
            } else {
                $('#message').html('<div class="message error">✗ Failed to add course</div>');
            }
        } catch(e) {
            $('#message').html('<div class="message error">✗ Error: ' + res + '</div>');
        }
    }).fail(function(xhr) {
        $('#message').html('<div class="message error">✗ AJAX Error: ' + xhr.status + '</div>');
    });
}
</script>
</body>
</html>