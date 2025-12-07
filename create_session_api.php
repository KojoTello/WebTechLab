<?php
require_once 'db_connect.php';
session_start();

$input = json_decode(file_get_contents("php://input"), true);
$course_id = $input['course_id'];

// Generate Random 6-char Code
$code = strtoupper(substr(md5(time()), 0, 6));

$stmt = $conn->prepare("INSERT INTO sessions (course_id, session_date, session_code) VALUES (?, CURDATE(), ?)");
$stmt->bind_param("is", $course_id, $code);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'session_code' => $code]);
} else {
    echo json_encode(['success' => false, 'message' => 'DB Error']);
}
?>