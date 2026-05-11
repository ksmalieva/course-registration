<?php
require_once dirname(__DIR__) . '/config.php';

$conn = getConnection();
$term_id = getCurrentTerm($conn);

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $c_id = $_POST['c_id'];
    $net_id = $_POST['netId'];
    
    // Check if already enrolled
    $check = mysqli_query($conn, "SELECT * FROM user_courses_enrolled WHERE net_id='$net_id' AND c_id=$c_id AND term_id=$term_id AND estatus='e'");
    if(mysqli_num_rows($check) > 0) {
        echo "already_enrolled";
        mysqli_close($conn);
        exit();
    }
    
    // Check available seats
    $seat = mysqli_query($conn, "SELECT avail_seats FROM course_term_assignment WHERE c_id=$c_id AND term_id=$term_id");
    if(mysqli_num_rows($seat) > 0) {
        $seat_row = mysqli_fetch_assoc($seat);
        if($seat_row['avail_seats'] <= 0) {
            echo "no_seats";
            mysqli_close($conn);
            exit();
        }
    } else {
        echo "course_not_found";
        mysqli_close($conn);
        exit();
    }
    
    // Enroll student
    $result = mysqli_query($conn, "INSERT INTO user_courses_enrolled (net_id, c_id, term_id, estatus, enrolled_date) VALUES ('$net_id', $c_id, $term_id, 'e', NOW())");
    if($result) {
        mysqli_query($conn, "UPDATE course_term_assignment SET avail_seats = avail_seats - 1 WHERE c_id=$c_id AND term_id=$term_id");
        echo "success";
    } else {
        echo "error";
    }
    mysqli_close($conn);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enroll Student - Admin</title>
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
        label { font-weight: bold; display: block; margin-bottom: 5px; }
        input, select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px; }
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
    <a href="addUserCourse.php" class="active">Enroll Student</a>
    <a href="dropUserCourse.php">Drop Student</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="content">
    <div class="card">
        <h3>Enroll Student in Course</h3>
        <div class="form-group">
            <label>Student Net ID:</label>
            <input type="text" id="netId" placeholder="Enter student net ID" style="width: 300px;">
        </div>
        <div class="form-group">
            <label>Filter by Department:</label>
            <select id="deptFilter" style="width: 250px;">
                <option value="">All Departments</option>
                <option value="CS">Computer Science</option>
                <option value="CE">Computer Engineering</option>
                <option value="ACCI">Accounting</option>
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
                    <th>Department</th>
                    <th>Seats</th>
                    <th>Select</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        <button type="button" class="btn-primary" onclick="enrollStudent()" style="margin-top: 20px;">Enroll Selected Student</button>
    </div>
</div>

<script>
var selectedId = null;

$(document).ready(function() {
    var table = $('#coursesTable').DataTable({
        ajax: {
            url: 'fetchCourses.php',
            dataSrc: 'data'
        },
        columns: [
            { data: 'id' },
            { data: 'cnum' },
            { data: 'snum' },
            { data: 'cname' },
            { data: 'dname' },
            { data: 'avail_seats' },
            {
                data: null,
                render: function(data, type, row) {
                    return '<input type="radio" name="course_select" value="' + row.id + '">';
                }
            }
        ]
    });
    
    $('#deptFilter').on('change', function() {
        table.ajax.url('fetchCourses.php?dept=' + $(this).val()).load();
    });
    
    $('#coursesTable tbody').on('change', 'input[type="radio"]', function() {
        selectedId = $(this).val();
    });
});

function enrollStudent() {
    var netId = $('#netId').val().trim();
    if(!netId) {
        alert('Please enter student Net ID');
        return;
    }
    if(!selectedId) {
        alert('Please select a course');
        return;
    }
    
    $.post('addUserCourse.php', { c_id: selectedId, netId: netId }, function(res) {
        if(res === 'success') {
            alert('Student enrolled successfully!');
            $('#netId').val('');
            selectedId = null;
            $('#coursesTable').DataTable().ajax.reload();
        } else if(res === 'already_enrolled') {
            alert('Student is already enrolled in this course');
        } else if(res === 'no_seats') {
            alert('No seats available for this course');
        } else {
            alert('Enrollment failed');
        }
    });
}
</script>
</body>
</html>