<?php
// login.php
session_start();
require_once 'db_connect.php';

// 1. AUTO-LOGIN: Check for Cookie if session is empty
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    $token = $_COOKIE['remember_me'];
    $stmt = $conn->prepare("SELECT user_id, expires_at FROM remember_me_tokens WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $row = $res->fetch_assoc();
        if (strtotime($row['expires_at']) > time()) {
            // Valid Token -> Restore Session
            $user_q = $conn->query("SELECT * FROM users WHERE user_id = " . $row['user_id']);
            $user = $user_q->fetch_assoc();
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['first_name'];
            $_SESSION['role'] = $user['role'];
            
            // Redirect immediately
            $dest = ($user['role'] == 'student') ? 'student_dashboard.php' : 'faculty_dashboard.php';
            header("Location: $dest");
            exit;
        }
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember_me']); // Checkbox value

    $stmt = $conn->prepare("SELECT user_id, first_name, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            // Login Success
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['first_name'];
            $_SESSION['role'] = $user['role'];

            // Handle Remember Me
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $expiry = date('Y-m-d H:i:s', time() + (86400 * 30)); // 30 Days
                
                // Store in DB
                $tk_stmt = $conn->prepare("INSERT INTO remember_me_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
                $tk_stmt->bind_param("iss", $user['user_id'], $token, $expiry);
                $tk_stmt->execute();
                
                // Set Cookie
                setcookie('remember_me', $token, time() + (86400 * 30), "/");
            }

            // Redirect
            if ($user['role'] === 'student') {
                header("Location: student_dashboard.php");
            } else {
                header("Location: faculty_dashboard.php");
            }
            exit;
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "User not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Login | Attendance</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="auth-container">
        <h2>Login</h2>
        <?php if($error) echo "<p style='color:red'>$error</p>"; ?>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            
            <div style="text-align: left; font-size: 0.9em; padding: 5px;">
                <input type="checkbox" name="remember_me" id="remember" style="width: auto;">
                <label for="remember">Remember Me</label>
            </div>

            <button type="submit">Login</button>
        </form>
        <p>No account? <a href="signup.php">Sign Up</a></p>
    </div>
</body>
</html>