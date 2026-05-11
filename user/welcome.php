<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['sess_username'])) {
    header('Location: ../index.php');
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

$net_id = $_SESSION['sess_username'];

// Get enrolled courses
$result = mysqli_query($conn, "SELECT c.c_id as id, c.c_name as name, c.descr 
                               FROM user_courses_enrolled u 
                               JOIN course_details c ON u.c_id = c.c_id 
                               WHERE u.net_id='$net_id' AND u.estatus='e'");

$courses = [];
while ($row = mysqli_fetch_assoc($result)) {
    $courses[] = $row;
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard - UniEnroll</title>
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
    <a href="welcome.php" class="active">Dashboard</a>
    <a href="enroll.php">Browse Courses</a>
    <a href="cart.php">My Cart</a>
    <a href="schedule.php">My Schedule</a>
    <a href="dropCourse.php">Drop Course</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="content">
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['sess_name']); ?></h1>
    
    <div class="card">
        <h3>My Enrolled Courses</h3>
        <table id="coursesTable" class="display">
            <thead>
                <tr><th>Course ID</th><th>Course Name</th><th>Description</th></tr>
            </thead>
            <tbody>
                <?php foreach($courses as $course): ?>
                <tr>
                    <td><?php echo $course['id']; ?></td>
                    <td><?php echo htmlspecialchars($course['name']); ?></td>
                    <td><?php echo htmlspecialchars($course['descr']); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($courses)): ?>
                <tr><td colspan="3" style="text-align: center;">No courses enrolled yet. Browse courses to enroll.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#coursesTable').DataTable();
});
</script>
</body>
</html>