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
    <title>Browse Courses - UniEnroll</title>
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
        .btn-primary { background: #428bca; color: white; padding: 5px 10px; border: none; border-radius: 3px; cursor: pointer; }
        .toast { position: fixed; bottom: 20px; right: 20px; background: #333; color: white; padding: 10px 20px; border-radius: 5px; display: none; z-index: 1000; }
        .toast.show { display: block; }
        .toast.success { background: #28a745; }
        .toast.error { background: #dc3545; }
        .toast.warning { background: #f0ad4e; }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>UniEnroll</h2>
    <hr>
    <a href="welcome.php">Dashboard</a>
    <a href="enroll.php" class="active">Browse Courses</a>
    <a href="cart.php">My Cart</a>
    <a href="schedule.php">My Schedule</a>
    <a href="dropCourse.php">Drop Course</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="content">
    <div class="topbar">
        <h2>Browse Courses</h2>
        <div class="breadcrumb">Select courses to add to your cart</div>
    </div>
    <div class="page-body">
        <div class="card">
            <div class="form-group">
                <label>Filter by Department</label>
                <select id="deptFilter" class="form-control" style="width: 250px;">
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
                        <th>Prereq</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td colspan="9" style="text-align: center;">Loading courses...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <footer>© UniEnroll - Course Registration System</footer>
</div>

<div id="toast" class="toast"></div>

<script>
$(document).ready(function() {
    var table = $('#coursesTable').DataTable({
        ajax: {
            url: 'getCourses.php',
            type: 'GET',
            data: function(d) {
                d.dept = $('#deptFilter').val();
            },
            dataSrc: 'data',
            error: function(xhr, status, error) {
                console.error('Ajax Error:', error);
                $('#coursesTable tbody').html('<tr><td colspan="9" style="text-align: center; color: red;">Error loading courses: ' + error + '</td></tr>');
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
            { data: 'prereq' },
            {
                render: function(data, type, row) {
                    return '<button class="btn btn-primary btn-sm" onclick="addToCart(\'' + row.id + '\')">Add to Cart</button>';
                }
            }
        ],
        pageLength: 10
    });
    
    $('#deptFilter').on('change', function() {
        table.ajax.reload();
    });
});

function addToCart(id) {
    $.post('addCart.php', { c_id: id }, function(res) {
        var toast = $('#toast');
        if (res === 'success') {
            toast.text('Added to cart!').removeClass().addClass('toast show success');
            setTimeout(function() { toast.removeClass('show'); }, 3000);
        } else if (res === 'cart_full') {
            toast.text('Cart full (max 3 courses)').removeClass().addClass('toast show error');
            setTimeout(function() { toast.removeClass('show'); }, 3000);
        } else if (res === 'already_in_cart') {
            toast.text('Already in cart').removeClass().addClass('toast show warning');
            setTimeout(function() { toast.removeClass('show'); }, 3000);
        } else if (res === 'already_enrolled') {
            toast.text('Already enrolled in this course').removeClass().addClass('toast show warning');
            setTimeout(function() { toast.removeClass('show'); }, 3000);
        } else {
            toast.text('Failed to add course').removeClass().addClass('toast show error');
            setTimeout(function() { toast.removeClass('show'); }, 3000);
        }
    });
}
</script>
</body>
</html>