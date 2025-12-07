<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Redirect if not logged in
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

// Allow both Faculty and Interns to manage courses/sessions
function requireFacultyOrIntern() {
    if (!isset($_SESSION['role']) || 
       ($_SESSION['role'] !== 'faculty' && $_SESSION['role'] !== 'faculty_intern')) {
        header('HTTP/1.1 403 Forbidden');
        echo "Access denied. Faculty or Interns only.";
        exit;
    }
}
?>