<?php
require_once 'db_connect.php';

$input = json_decode(file_get_contents("php://input"), true);
$first = $input['first_name'];
$last = $input['last_name'];
$email = $input['email'];
$pass = password_hash($input['password'], PASSWORD_DEFAULT);
$role = $input['role']; // 'student', 'faculty', or 'faculty_intern'

// Basic validation
$allowed_roles = ['student', 'faculty', 'faculty_intern'];
if (!in_array($role, $allowed_roles)) die(json_encode(['success'=>false, 'message'=>'Invalid Role']));

$stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $first, $last, $email, $pass, $role);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Email likely already exists']);
}
?>