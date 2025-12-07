<?php
require_once 'auth_check.php';
requireLogin();
requireFacultyOrIntern();
require_once 'db_connect.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// --- ACTIONS ---

// 1. Delete Course (Faculty Only)
if (isset($_GET['delete_id']) && $role === 'faculty') {
    $del = $conn->prepare("DELETE FROM courses WHERE course_id = ? AND faculty_id = ?");
    $del->bind_param("ii", $_GET['delete_id'], $user_id);
    $del->execute();
    header("Location: faculty_dashboard.php");
}

// 2. Create Course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_course'])) {
    $name = $_POST['course_name'];
    $code = $_POST['course_code'];
    $stmt = $conn->prepare("INSERT INTO courses (course_name, course_code, faculty_id) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $name, $code, $user_id);
    $stmt->execute();
}

// 3. Fetch Data
// Get Courses
$courses_res = $conn->prepare("SELECT * FROM courses WHERE faculty_id = ?");
$courses_res->bind_param("i", $user_id);
$courses_res->execute();
$courses = $courses_res->get_result();

// Get Enrollment/Auditor Data (For Reports)
$audit_sql = "
    SELECT u.first_name, u.last_name, c.course_name, e.enrollment_type 
    FROM enrollments e 
    JOIN users u ON e.student_id = u.user_id 
    JOIN courses c ON e.course_id = c.course_id
    WHERE c.faculty_id = ? AND (e.enrollment_type = 'auditor' OR e.enrollment_type = 'observer')";
$audit_stmt = $conn->prepare($audit_sql);
$audit_stmt->bind_param("i", $user_id);
$audit_stmt->execute();
$auditors = $audit_stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard | <?php echo ucfirst($role); ?></title>
    <link rel="stylesheet" href="styles.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .nav-bar { background: #eee; padding: 10px; margin-bottom: 20px; border-radius: 5px; text-align: center; }
        .nav-bar a { margin: 0 15px; cursor: pointer; color: #333; font-weight: bold; }
        .section { display: none; }
        .section.active { display: block; }
    </style>
</head>
<body>
    <header>
        <h2><?php echo ($role === 'faculty_intern') ? 'Faculty Intern Dashboard' : 'Faculty Dashboard'; ?></h2>
        <a href="logout.php">Logout</a>
    </header>

    <main>
        <div class="nav-bar">
            <a onclick="showSection('courses')">Course Management</a>
            <a onclick="showSection('sessions')">Sessions & Codes</a>
            <a onclick="showSection('reports')">Reports & Auditors</a>
        </div>

        <div id="courses" class="section active card">
            <h3>Course List</h3>
            
            <?php if($role === 'faculty'): ?>
            <div style="background: #f9f9f9; padding: 15px; margin-bottom: 20px;">
                <h4>Create New Course</h4>
                <form method="POST">
                    <input type="text" name="course_name" placeholder="Course Name" required>
                    <input type="text" name="course_code" placeholder="Course Code (e.g., CS101)" required>
                    <button type="submit" name="create_course">Create Course</button>
                </form>
            </div>
            <?php endif; ?>

            <table border="1">
                <tr><th>Course Name</th><th>Code</th><th>Actions</th></tr>
                <?php 
                $courses->data_seek(0); // Reset pointer
                while($row = $courses->fetch_assoc()): 
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['course_code']); ?></td>
                    <td>
                        <?php if($role === 'faculty'): ?>
                            <a href="?delete_id=<?php echo $row['course_id']; ?>" onclick="return confirm('Delete course?')" style="color:red;">Delete</a>
                        <?php else: ?>
                            <span>(View Only)</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <div id="sessions" class="section card">
            <h3>Session Overview</h3>
            <p>Generate attendance codes for your classes.</p>
            <table border="1">
                <tr><th>Course</th><th>Action</th></tr>
                <?php 
                $courses->data_seek(0);
                while($row = $courses->fetch_assoc()): 
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['course_name']); ?></td>
                    <td><button onclick="startSession(<?php echo $row['course_id']; ?>)">Start Session</button></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <div id="reports" class="section card">
            <h3>Auditors & Observers</h3>
            <table border="1">
                <tr><th>Student Name</th><th>Course</th><th>Type</th></tr>
                <?php while($aud = $auditors->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($aud['first_name'] . ' ' . $aud['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($aud['course_name']); ?></td>
                    <td>
                        <span style="background: #e3f2fd; padding: 3px 8px; border-radius: 4px;">
                            <?php echo strtoupper($aud['enrollment_type']); ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
            
            <br>
            <h3>Attendance Reports</h3>
            <p><i>(Detailed graphical reports would load here via API/JSON)</i></p>
            <button onclick="Swal.fire('Loading Data...', 'Fetching JSON Report...', 'info')">Load Full Report</button>
        </div>

    </main>

    <script>
    function showSection(id) {
        document.querySelectorAll('.section').forEach(d => d.classList.remove('active'));
        document.getElementById(id).classList.add('active');
    }

    function startSession(courseId) {
        fetch('create_session_api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({course_id: courseId})
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                Swal.fire({
                    title: 'Session Code Generated',
                    html: `<h1 style="font-size:3em; color:#0056b3">${data.session_code}</h1>`,
                    icon: 'success'
                });
            }
        });
    }
    </script>
</body>
</html>