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
    <title>My Cart - UniEnroll</title>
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
        .btn-group { margin-top: 20px; display: flex; gap: 10px; }
        .btn-primary { background: #428bca; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer; }
        .btn-danger { background: #d9534f; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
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
    <a href="enroll.php">Browse Courses</a>
    <a href="cart.php" class="active">My Cart</a>
    <a href="schedule.php">My Schedule</a>
    <a href="dropCourse.php">Drop Course</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="content">
    <div class="topbar">
        <h2>My Cart</h2>
        <div class="breadcrumb">Courses ready for registration</div>
    </div>
    <div class="page-body">
        <div class="card">
            <table id="cartTable" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Seats</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td colspan="5" style="text-align: center;">Loading cart...</td></tr>
                </tbody>
            </table>
            <div class="btn-group">
                <button class="btn btn-primary" onclick="registerSelected()">Register Selected</button>
                <button class="btn btn-danger" onclick="removeSelected()">Remove Selected</button>
            </div>
        </div>
    </div>
    <footer>© UniEnroll - Course Registration System</footer>
</div>
<div id="toast" class="toast"></div>

<script>
let selectedId = null;

function showToast(message, type) {
    var toast = $('#toast');
    toast.text(message).removeClass().addClass('toast show ' + type);
    setTimeout(function() { toast.removeClass('show'); }, 3000);
}

function removeCourse(id) {
    $.post('removeFromCart.php', { c_id: id }, function(res) {
        if (res === 'success') {
            showToast('Removed from cart', 'success');
            table.ajax.reload();
        } else {
            showToast('Failed to remove', 'error');
        }
    });
}

function registerSelected() {
    if (!selectedId) {
        showToast('Select a course first', 'warning');
        return;
    }
    $.post('registerCourse.php', { c_id: selectedId }, function(res) {
        if (res === 'success') {
            showToast('Registered successfully!', 'success');
            table.ajax.reload();
        } else {
            showToast(res, 'error');
        }
    });
}

function removeSelected() {
    if (!selectedId) return;
    removeCourse(selectedId);
}

var table;
$(document).ready(function() {
    table = $('#cartTable').DataTable({
        ajax: {
            url: 'getCartItems.php',
            dataSrc: 'data',
            error: function(xhr, status, error) {
                console.error('Error:', error);
            }
        },
        select: { style: 'single' },
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'descr' },
            { data: 'avail_seats' },
            {
                render: function(data, type, row) {
                    return '<button class="btn btn-danger btn-sm" onclick="removeCourse(\'' + row.id + '\')">Remove</button>';
                }
            }
        ]
    });
    
    $('#cartTable tbody').on('click', 'tr', function() {
        selectedId = table.row(this).data()?.id;
    });
});
</script>
</body>
</html>