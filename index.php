<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome | Attendance Management</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        /* Specific styles for the landing page */
        .landing-container {
            text-align: center;
            padding: 50px;
            max-width: 800px;
            margin: 0 auto;
        }
        .hero-title {
            font-size: 3em;
            color: #333;
            margin-bottom: 10px;
        }
        .hero-subtitle {
            font-size: 1.2em;
            color: #666;
            margin-bottom: 40px;
        }
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        .btn-landing {
            padding: 15px 40px;
            font-size: 1.2em;
            text-decoration: none;
            border-radius: 5px;
            transition: transform 0.2s;
        }
        .btn-login {
            background-color: #007bff;
            color: white;
        }
        .btn-signup {
            background-color: #28a745;
            color: white;
        }
        .btn-landing:hover {
            transform: scale(1.05);
            opacity: 0.9;
        }
    </style>
</head>
<body>

    <div class="landing-container">
        <h1 class="hero-title">Attendance Management System</h1>
        <p class="hero-subtitle">
            Streamline your classroom experience. Faculty can track engagement effortlessly, 
            and students can mark attendance in seconds.
        </p>

        <div class="action-buttons">
            <a href="login.php" class="btn-landing btn-login">Login</a>
            <a href="signup.php" class="btn-landing btn-signup">Create Account</a>
        </div>
        
        <div style="margin-top: 50px;">
            <img src="https://img.icons8.com/clouds/200/000000/classroom.png" alt="Classroom Icon">
        </div>
    </div>

</body>
</html>