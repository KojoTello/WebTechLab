<?php
require_once 'auth_check.php';
requireLogin();
require_once 'db_connect.php';

$student_id = $_SESSION['user_id'];

// 1. Handle Join Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_course'])) {
    $c_id = $_POST['course_id'];
    $type = $_POST['enrollment_type']; // 'standard', 'auditor', 'observer'
    
    $stmt = $conn->prepare("INSERT INTO enrollments (student_id, course_id, enrollment_type) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $student_id, $c_id, $type);
    try {
        $stmt->execute();
        $msg = "Joined successfully!";
    } catch (Exception $e) {
        $msg = "You are already enrolled.";
    }
}

// 2. Fetch My Courses
$my_courses = $conn->prepare("
    SELECT c.course_name, c.course_code, e.enrollment_type,
           (SELECT COUNT(*) FROM attendance a 
            JOIN sessions s ON a.session_id = s.session_id 
            WHERE s.course_id = c.course_id AND a.student_id = ?) as classes_attended
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.course_id 
    WHERE e.student_id = ?
");
$my_courses->bind_param("ii", $student_id, $student_id);
$my_courses->execute();
$my_courses_res = $my_courses->get_result();

// 3. Fetch All Available Courses (for joining)
$all_courses = $conn->query("SELECT * FROM courses");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="styles.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .nav-bar { background: #eee; padding: 10px; margin-bottom: 20px; text-align: center; }
        .nav-bar a { margin: 0 15px; cursor: pointer; font-weight: bold; color: #333; }
        .section { display: none; }
        .section.active { display: block; }
    </style>
</head>
<body>
    <header>
        <h2>Student Dashboard</h2>
        <a href="logout.php">Logout</a>
    </header>

    <main>
        <div class="nav-bar">
            <a onclick="show('my-courses')">My Courses</a>
            <a onclick="show('join-courses')">Join Courses</a>
            <a onclick="show('attendance')">Mark Attendance</a>
        </div>
        
        <?php if(isset($msg)) echo "<script>Swal.fire('$msg');</script>"; ?>

        <div id="my-courses" class="section active card">
            <h3>My Enrolled Courses</h3>
            <table border="1">
                <tr><th>Course</th><th>Role</th><th>Classes Attended</th><th>Grades</th></tr>
                <?php while($row = $my_courses_res->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                    <td><?php echo ucfirst($row['enrollment_type']); ?></td>
                    <td><?php echo $row['classes_attended']; ?></td>
                    <td>-</td> </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <div id="join-courses" class="section card">
            <h3>Available Courses</h3>
            <p>Join as a regular student, auditor, or observer.</p>
            <table border="1">
                <tr><th>Course Name</th><th>Action</th></tr>
                <?php while($c = $all_courses->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($c['course_name']); ?></td>
                    <td>
                        <form method="POST" style="display:flex; gap:5px;">
                            <input type="hidden" name="course_id" value="<?php echo $c['course_id']; ?>">
                            <select name="enrollment_type">
                                <option value="standard">Student</option>
                                <option value="auditor">Auditor</option>
                                <option value="observer">Observer</option>
                            </select>
                            <button type="submit" name="join_course" style="padding:5px;">Join</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <div id="attendance" class="section card">
            <h3>Mark Attendance</h3>
            <p>Enter the session code provided by your instructor:</p>
            <input type="text" id="attCode" placeholder="CODE (e.g. A1B2C3)" style="font-size:1.5em; text-transform:uppercase; text-align:center;">
            <button onclick="markAttendance()" style="margin-top:10px;">Submit</button>
        </div>

    </main>

    <script>
    function show(id) {
        document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
        document.getElementById(id).classList.add('active');
    }

    function markAttendance() {
        const code = document.getElementById('attCode').value;
        fetch('mark_attendance_api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({code: code})
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) Swal.fire('Success', 'Marked Present!', 'success');
            else Swal.fire('Error', data.message, 'error');
        });
    }
    </script>
</body>
</html>