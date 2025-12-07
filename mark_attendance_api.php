<?php
require_once 'db_connect.php';
session_start();

$input = json_decode(file_get_contents("php://input"), true);
$code = $input['code'];
$student_id = $_SESSION['user_id'];

// 1. Find active session
$stmt = $conn->prepare("SELECT session_id FROM sessions WHERE session_code = ? AND is_active = 1");
$stmt->bind_param("s", $code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid or Expired Code']);
    exit;
}

$session = $result->fetch_assoc();
$session_id = $session['session_id'];

// 2. Mark Attendance
$mark = $conn->prepare("INSERT INTO attendance (session_id, student_id, status) VALUES (?, ?, 'present')");
$mark->bind_param("ii", $session_id, $student_id);

try {
    $mark->execute();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Already marked present']);
}
?>