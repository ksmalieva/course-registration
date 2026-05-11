<?php
// Turn off error display - we'll log them instead
error_reporting(0);
ini_set('display_errors', 0);

session_start();
require_once dirname(__DIR__) . '/config.php';

// Check authentication
if (!isset($_SESSION['sess_username']) || $_SESSION['sess_role'] !== 'administrator') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$conn = getConnection();
$term_id = getCurrentTerm($conn);

// Handle AJAX POST request for update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Clear any output buffers
    while (ob_get_level()) ob_end_clean();
    
    header('Content-Type: application/json');
    
    $courseid = $_POST['courseid'] ?? '';
    $coursename = $_POST['coursename'] ?? '';
    $description = $_POST['description'] ?? '';
    $faculty_id = $_POST['faculty_id'] ?? '';
    $timing = $_POST['timing'] ?? '';
    $seatings = (int)($_POST['seatings'] ?? 0);
    
    // Validate inputs
    if (empty($courseid) || empty($coursename)) {
        echo json_encode(['success' => false, 'message' => 'Course name is required']);
        exit();
    }
    
    $success = true;
    
    // Update course details
    $sql1 = "UPDATE course_details SET c_name='" . mysqli_real_escape_string($conn, $coursename) . "', 
             descr='" . mysqli_real_escape_string($conn, $description) . "' 
             WHERE c_id='" . mysqli_real_escape_string($conn, $courseid) . "'";
    
    if (!mysqli_query($conn, $sql1)) {
        $success = false;
        error_log("SQL1 Error: " . mysqli_error($conn));
    }
    
    // Update course term assignment
    $sql2 = "UPDATE course_term_assignment SET lname='" . mysqli_real_escape_string($conn, $faculty_id) . "', 
             timings='" . mysqli_real_escape_string($conn, $timing) . "', 
             max_strength=$seatings, avail_seats=$seatings 
             WHERE c_id='" . mysqli_real_escape_string($conn, $courseid) . "' AND term_id='$term_id'";
    
    if (!mysqli_query($conn, $sql2)) {
        $success = false;
        error_log("SQL2 Error: " . mysqli_error($conn));
    }
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Course updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update course. Check error logs.']);
    }
    closeConnection();
    exit();
}

// GET request - show the edit form
$c_id = isset($_GET['c_id']) ? $_GET['c_id'] : '';

if (empty($c_id)) {
    header("Location: welcomeAdmin.php");
    exit();
}

// Get course details for the form
$query = mysqli_query($conn, "SELECT c.c_id as id, c.c_name as cname, c.descr, 
                               t.lname, t.timings, t.max_strength as max_str 
                               FROM course_details c 
                               JOIN course_term_assignment t ON c.c_id = t.c_id 
                               WHERE c.c_id='$c_id' AND t.term_id='$term_id'");
$course = mysqli_fetch_assoc($query);

if (!$course) {
    header("Location: welcomeAdmin.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Course - UniEnroll Admin</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <style>
        body { background: #c1bdba; font-family: 'Titillium Web', sans-serif; }
        .sidebar { background: #2c3e50; padding: 20px; height: 100vh; position: fixed; width: 220px; color: white; }
        .sidebar a { color: white; display: block; padding: 10px 15px; margin: 5px 0; text-decoration: none; }
        .sidebar a:hover, .sidebar a.active { background: #428bca; border-radius: 5px; }
        .content { margin-left: 240px; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 5px; max-width: 600px; margin: 0; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { font-weight: bold; display: block; margin-bottom: 5px; }
        input, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px; }
        .btn-primary { background: #428bca; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer; }
        .btn-secondary { background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-group { display: flex; gap: 10px; margin-top: 20px; }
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
    <a href="welcomeAdmin.php">Dashboard</a>
    <a href="AddCourses.php">Add Course</a>
    <a href="DeleteCourses.php">Delete Course</a>
    <a href="addUserCourse.php">Enroll Student</a>
    <a href="dropUserCourse.php">Drop Student</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="content">
    <div class="card">
        <h2>Update Course</h2>
        <form id="updateForm">
            <div class="form-group">
                <label>Course ID</label>
                <input type="text" id="courseid" class="form-control" value="<?php echo htmlspecialchars($course['id']); ?>" readonly>
            </div>
            <div class="form-group">
                <label>Course Name *</label>
                <input type="text" id="coursename" class="form-control" value="<?php echo htmlspecialchars($course['cname']); ?>" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea id="description" class="form-control" rows="3"><?php echo htmlspecialchars($course['descr']); ?></textarea>
            </div>
            <div class="form-group">
                <label>Instructor</label>
                <input type="text" id="faculty_id" class="form-control" value="<?php echo htmlspecialchars($course['lname']); ?>">
            </div>
            <div class="form-group">
                <label>Schedule</label>
                <input type="text" id="timing" class="form-control" value="<?php echo htmlspecialchars($course['timings']); ?>">
            </div>
            <div class="form-group">
                <label>Maximum Strength</label>
                <input type="number" id="seatings" class="form-control" value="<?php echo $course['max_str']; ?>" min="1">
            </div>
            <div class="btn-group">
                <button type="button" class="btn-primary" onclick="updateCourse()">Update Course</button>
                <a href="welcomeAdmin.php" class="btn-secondary">Cancel</a>
            </div>
        </form>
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

function updateCourse() {
    var coursename = $('#coursename').val().trim();
    if (!coursename) {
        showToast('Course name is required', 'error');
        return;
    }
    
    // Show loading state
    var btn = $('.btn-primary');
    var originalText = btn.text();
    btn.text('Updating...').prop('disabled', true);
    
    $.ajax({
        url: 'UpdateCourseTotalNew.php',
        type: 'POST',
        data: {
            courseid: $('#courseid').val(),
            coursename: coursename,
            description: $('#description').val(),
            faculty_id: $('#faculty_id').val(),
            timing: $('#timing').val(),
            seatings: $('#seatings').val()
        },
        dataType: 'json',
        success: function(response) {
            btn.text(originalText).prop('disabled', false);
            if (response.success) {
                showToast('Course updated successfully!', 'success');
                setTimeout(function() {
                    window.location.href = 'welcomeAdmin.php';
                }, 1500);
            } else {
                showToast('Failed: ' + (response.message || 'Unknown error'), 'error');
            }
        },
        error: function(xhr, status, error) {
            btn.text(originalText).prop('disabled', false);
            console.log('Status:', status);
            console.log('Error:', error);
            console.log('Response:', xhr.responseText);
            showToast('Error: ' + error, 'error');
        }
    });
}
</script>
</body>
</html>