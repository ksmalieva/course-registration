<?php
session_start();
require_once dirname(__DIR__) . '/config.php';

$conn = getConnection();

// Get current term
$term_result = mysqli_query($conn, "SELECT term_id FROM term_code WHERE status = '1' LIMIT 1");
$term_row = mysqli_fetch_assoc($term_result);
$term_id = $term_row['term_id'] ?? 1;

echo "<h2>Delete Debug Info</h2>";

// Check all courses in course_term_assignment
echo "<h3>Course Term Assignments (Current Term: $term_id):</h3>";
$result = mysqli_query($conn, "SELECT c_id, status, term_id FROM course_term_assignment WHERE term_id = '$term_id'");
while ($row = mysqli_fetch_assoc($result)) {
    echo "Course ID: " . $row['c_id'] . " - Status: " . $row['status'] . "<br>";
}

// Test delete on a specific course (change ID as needed)
$test_course_id = 1001; // Change this to an existing course ID
echo "<h3>Testing Delete for Course ID: $test_course_id</h3>";

$check = mysqli_query($conn, "SELECT * FROM course_term_assignment WHERE c_id = '$test_course_id' AND term_id = '$term_id'");
if (mysqli_num_rows($check) > 0) {
    echo "Course found in course_term_assignment<br>";
    $update = mysqli_query($conn, "UPDATE course_term_assignment SET status = '0' WHERE c_id = '$test_course_id' AND term_id = '$term_id'");
    if ($update) {
        echo "SUCCESS: Course status updated to inactive<br>";
    } else {
        echo "ERROR: " . mysqli_error($conn) . "<br>";
    }
} else {
    echo "Course NOT found in course_term_assignment for current term<br>";
    // Check if course exists in course_details
    $course_check = mysqli_query($conn, "SELECT * FROM course_details WHERE c_id = '$test_course_id'");
    if (mysqli_num_rows($course_check) > 0) {
        echo "Course exists in course_details, attempting to insert...<br>";
        $insert = mysqli_query($conn, "INSERT INTO course_term_assignment (c_id, lname, term_id, status, timings, max_strength, avail_seats) 
                                       VALUES ('$test_course_id', 'Unknown', '$term_id', '0', 'TBD', 0, 0)");
        if ($insert) {
            echo "SUCCESS: Course added to term_assignment as inactive<br>";
        } else {
            echo "ERROR: " . mysqli_error($conn) . "<br>";
        }
    } else {
        echo "Course not found in database!<br>";
    }
}

closeConnection();
?>