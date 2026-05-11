<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "malika05", "student_registration");
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit();
}

$email = trim($_POST["email"] ?? '');
if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email required']);
    exit();
}

$stmt = $conn->prepare("SELECT net_id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    $stmt2 = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)
                             ON DUPLICATE KEY UPDATE token = ?, expires_at = ?");
    $stmt2->bind_param("sssss", $email, $token, $expires, $token, $expires);
    $stmt2->execute();
    $stmt2->close();
    
    // In production, send email here
    error_log("Reset link for $email: resetPassword.php?token=$token&email=" . urlencode($email));
    
    echo json_encode(['success' => true, 'message' => 'Reset link sent to your email']);
} else {
    echo json_encode(['success' => false, 'message' => 'Email not found']);
}

$stmt->close();
$conn->close();
?>