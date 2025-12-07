<?php
session_start();
require_once 'db_connect.php';

// 1. Clear the Token from Database (Security)
if (isset($_COOKIE['remember_me'])) {
    $token = $_COOKIE['remember_me'];
    $stmt = $conn->prepare("DELETE FROM remember_me_tokens WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
}

// 2. Delete the Browser Cookie
// We set the expiration date to the past (time() - 3600) to force the browser to delete it.
if (isset($_COOKIE['remember_me'])) {
    setcookie('remember_me', '', time() - 3600, '/');
}

// 3. Destroy the PHP Session
$_SESSION = array(); // Clear session variables
session_destroy();

// 4. Redirect to Login
header("Location: login.php");
exit;
?>