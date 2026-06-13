<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!isset($_SESSION['sess_username']) || $_SESSION['sess_role'] !== 'administrator') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in again.']);
        exit();
    }

    require_once dirname(__DIR__) . '/config.php';

    $conn = getConnection();
    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
        exit();
    }

    $c_id = isset($_POST['c_id']) ? mysqli_real_escape_string($conn, $_POST['c_id']) : '';
    $term_id = 1; // Current term
    
    // Start transaction
    if (!$conn->begin_transaction()) {
        echo json_encode(['success' => false, 'message' => 'Unable to start database transaction.']);
        exit();
    }

    try {
        $queries = [
            "DELETE FROM user_courses_enrolled WHERE c_id = '$c_id' AND term_id = '$term_id'",
            "DELETE FROM user_cart WHERE c_id = '$c_id'",
            "DELETE FROM pre_req WHERE c_id = '$c_id'",
            "DELETE FROM course_term_assignment WHERE c_id = '$c_id' AND term_id = '$term_id'",
            "DELETE FROM course_details WHERE c_id = '$c_id'"
        ];

        foreach ($queries as $query) {
            $result = mysqli_query($conn, $query);
            if ($result === false) {
                throw new Exception(mysqli_error($conn));
            }
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Course deleted from database']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    
    closeConnection();
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Course - Admin</title>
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
        .alert-warning { background: #fcf8e3; padding: 15px; margin-bottom: 20px; border-radius: 5px; border-left: 5px solid #f0ad4e; }
        .alert-danger { background: #f2dede; padding: 15px; margin-bottom: 20px; border-radius: 5px; border-left: 5px solid #d9534f; color: #a94442; }
        .btn-danger { background: #d9534f; color: white; padding: 5px 10px; border: none; border-radius: 3px; cursor: pointer; }
        .toast { position: fixed; bottom: 20px; right: 20px; padding: 10px 20px; border-radius: 5px; display: none; z-index: 1000; }
        .toast.show { display: block; }
        .toast.success { background: #28a745; color: white; }
        .toast.error { background: #dc3545; color: white; }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>UniEnroll</h2>
    <hr>
    <a href="welcomeAdmin.php">Dashboard</a>
    <a href="AddCourses.php">Add Course</a>
    <a href="DeleteCourses.php" class="active">Delete Course</a>
    <a href="addUserCourse.php">Enroll Student</a>
    <a href="dropUserCourse.php">Drop Student</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="content">
    <div class="card">
        <div class="alert-danger" style="padding: 15px; margin-bottom: 20px;">
            ⚠ Deletion: This will completely remove the course from the database. This action cannot be undone!
        </div>
        <h3>Select Course to Delete</h3>
        <table id="coursesTable" class="display" style="width:100%">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Course No</th>
                    <th>Section</th>
                    <th>Course Name</th>
                    <th>Department</th>
                    <th>Seats</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div id="toast" class="toast"></div>

<script>
function showToast(message, type) {
    var toast = $('#toast');
    toast.text(message).removeClass().addClass('toast show ' + type);
    setTimeout(function() {
        toast.removeClass('show');
    }, 3000);
}

function deleteCourse(id) {
    if(confirm('⚠ DELETION: This will completely remove this course from the database. This action cannot be undone!\n\nAre you absolutely sure?')) {
        $.ajax({
            url: 'DeleteCourses.php',
            type: 'POST',
            data: { c_id: id },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showToast(response.message, 'success');
                    $('#coursesTable').DataTable().ajax.reload();
                } else {
                    showToast(response.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showToast('Error: ' + error, 'error');
            }
        });
    }
}

$(document).ready(function() {
    $('#coursesTable').DataTable({
        ajax: {
            url: 'fetchCourses.php',
            dataSrc: 'data',
            error: function() {
                showToast('Error loading courses', 'error');
            }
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
                    return '<button class="btn-danger" onclick="deleteCourse(' + row.id + ')">Delete</button>';
                }
            }
        ]
    });
});
</script>
</body>
</html>