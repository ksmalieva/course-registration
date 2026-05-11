<?php
session_start();
require_once 'config.php';

checkUserAuth();

$conn = getConnection();
$net_id = $_SESSION['sess_username'];
$c_id = $_POST['c_id'] ?? '';
$term_id = getCurrentTerm($conn);

if (empty($c_id)) {
    echo "error: No course selected";
    exit();
}

// First, check if already enrolled (MUST be first check)
$check_enrolled = mysqli_query($conn, "SELECT * FROM user_courses_enrolled 
                                       WHERE net_id='$net_id' AND c_id='$c_id' AND term_id='$term_id' AND estatus='e'");
if (mysqli_num_rows($check_enrolled) > 0) {
    echo "You are already enrolled in this course";
    exit();
}

// Check if already dropped but exists in database
$check_existing = mysqli_query($conn, "SELECT * FROM user_courses_enrolled 
                                       WHERE net_id='$net_id' AND c_id='$c_id' AND term_id='$term_id'");
if (mysqli_num_rows($check_existing) > 0) {
    // Already exists but status is 'd' (dropped) - update instead of insert
    $result = mysqli_query($conn, "UPDATE user_courses_enrolled SET estatus='e', enrolled_date=NOW() 
                                   WHERE net_id='$net_id' AND c_id='$c_id' AND term_id='$term_id'");
    if ($result) {
        // Update seat count
        mysqli_query($conn, "UPDATE course_term_assignment SET avail_seats = avail_seats - 1 
                           WHERE c_id='$c_id' AND term_id='$term_id'");
        // Remove from cart
        mysqli_query($conn, "DELETE FROM user_cart WHERE net_id='$net_id' AND c_id='$c_id'");
        echo "success";
    } else {
        echo "Registration failed";
    }
    closeConnection();
    exit();
}

// Check enrolled count
$res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM user_courses_enrolled 
                           WHERE net_id='$net_id' AND term_id='$term_id' AND estatus='e'");
$cnt = mysqli_fetch_assoc($res)['cnt'];
if ($cnt >= 3) {
    echo "Maximum 3 courses allowed";
    exit();
}

// Check availability
$res = mysqli_query($conn, "SELECT avail_seats FROM course_term_assignment 
                           WHERE c_id='$c_id' AND term_id='$term_id' AND status='1'");
if (mysqli_num_rows($res) == 0) {
    echo "Course not available";
    exit();
}
$row = mysqli_fetch_assoc($res);
if ($row['avail_seats'] <= 0) {
    echo "No seats available";
    exit();
}

// Insert new enrollment
$success = mysqli_query($conn, "INSERT INTO user_courses_enrolled (net_id, c_id, term_id, estatus, enrolled_date) 
                               VALUES ('$net_id', '$c_id', '$term_id', 'e', NOW())");
if ($success) {
    mysqli_query($conn, "UPDATE course_term_assignment SET avail_seats = avail_seats - 1 
                       WHERE c_id='$c_id' AND term_id='$term_id'");
    mysqli_query($conn, "DELETE FROM user_cart WHERE net_id='$net_id' AND c_id='$c_id'");
    echo "success";
} else {
    echo "Registration failed: " . mysqli_error($conn);
}
closeConnection();
?>