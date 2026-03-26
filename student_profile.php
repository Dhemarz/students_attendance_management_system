<?php
// student_profile.php - Student profile page
session_start();
require_once 'config.php';

// Check login and role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch student data with user and department info
$stmt = $pdo->prepare("
    SELECT 
        u.username,
        u.fullname as user_fullname,
        u.face_image,
        u.created_at as user_created_at,
        s.student_id,
        s.fullname as student_fullname,
        s.roll_number,
        s.year,
        s.email,
        s.phone,
        s.class,
        d.name as department_name
    FROM users u
    JOIN students s ON u.user_id = s.user_id
    LEFT JOIN departments d ON s.department_id = d.department_id
    WHERE u.user_id = ?
");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

if (!$student) {
    die("Student record not found. Please contact admin.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Profile · Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        body {
            background: #f0f5fd;
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #132b44 0%, #0a1f30 100%);
            color: #e0edfa;
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
        }
        .sidebar .welcome-card {
            background: rgba(255,255,255,0.08);
            border-radius: 2rem;
            padding: 1.5rem 1.2rem;
            text-align: center;
            margin-bottom: 2rem;
        }
        .sidebar .welcome-card p {
            font-size: 0.9rem;
            color: #9bb9da;
        }
        .sidebar .welcome-card .user-name {
            font-size: 1.4rem;
            font-weight: 600;
            color: white;
        }
        .sidebar nav ul {
            list-style: none;
        }
        .sidebar nav ul li {
            margin-bottom: 0.8rem;
        }
        .sidebar nav ul li a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.9rem 1.2rem;
            border-radius: 50px;
            color: #cbdbe9;
            text-decoration: none;
            font-weight: 500;
            transition: 0.2s;
        }
        .sidebar nav ul li a:hover,
        .sidebar nav ul li a.active {
            background: #1e4970;
            color: white;
        }
        .sidebar nav ul li:last-child {
            margin-top: 2rem;
            border-top: 1px solid #2d4b68;
            padding-top: 1rem;
        }
        .sidebar nav ul li:last-child a {
            color: #f9a8a8;
        }
        .main-content {
            flex: 1;
            padding: 2rem 2.5rem;
            overflow-y: auto;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .page-header h1 {
            font-size: 2.2rem;
            color: #132b44;
        }
        .profile-card {
            background: white;
            border-radius: 2rem;
            padding: 2rem;
            box-shadow: 0 12px 30px -8px rgba(24, 64, 112, 0.15);
            max-width: 800px;
            margin: 0 auto;
        }
        .profile-header {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: #e1edff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: #1f6fd0;
            border: 4px solid white;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .profile-name {
            font-size: 2rem;
            font-weight: 600;
            color: #132b44;
        }
        .profile-role {
            background: #e3eefb;
            padding: 0.3rem 1.2rem;
            border-radius: 60px;
            color: #1f4970;
            font-weight: 500;
            display: inline-block;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        .info-item {
            border-bottom: 1px solid #e5effa;
            padding-bottom: 0.8rem;
        }
        .info-label {
            font-size: 0.9rem;
            color: #6b8daf;
            margin-bottom: 0.3rem;
        }
        .info-value {
            font-size: 1.1rem;
            font-weight: 500;
            color: #1b3c5c;
        }
        .back-link {
            display: inline-block;
            margin-top: 2rem;
            color: #1f6fd0;
            text-decoration: none;
            font-weight: 500;
        }
    </style>

    <link rel="stylesheet" href="assets/responsive.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
    <i class="fas fa-bars"></i>
</button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
    <aside class="sidebar">
        <div class="welcome-card">
            <p>Welcome,</p>
            <div class="user-name"><?php echo htmlspecialchars($student['student_fullname']); ?></div>
        </div>
        <nav>
            <ul>
                <li><a href="student_dashboard.php" class="active"><i class="fa-solid fa-graduation-cap fa-lg" style="color: rgb(255, 255, 255);"></i>Dashboard</a></li>
                <li><a href="student_attendance.php"><i class="fa-solid fa-clipboard-user fa-lg" style="color: rgb(83, 211, 16);"></i> My Attendance</a></li>
                <li><a href="student_sessions.php"><i class="fa-solid fa-person-chalkboard fa-lg" style="color: rgb(255, 212, 59);"></i>Class Sessions</a></li>
                <li><a href="student_coursework.php"><i class="fa-solid fa-file-pen fa-lg" style="color: rgb(56, 188, 10);"></i>Coursework</a></li>
                <li><a href="student_profile.php"><i class="fa-solid fa-user-tie fa-lg" style="color: rgb(9, 71, 246);"></i>Profile</a></li>
                <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket fa-lg" style="color: rgb(246, 45, 9);"></i>Logout</a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1><i class="fa-solid fa-user-graduate fa-fade fa-xl" style="color: rgb(11, 26, 204);"></i> My Profile</h1>
            <div><?php echo date('l, F j, Y'); ?></div>
        </div>

        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php if (!empty($student['face_image']) && file_exists($student['face_image'])): ?>
                        <img src="<?php echo htmlspecialchars($student['face_image']); ?>" alt="Profile">
                    <?php else: ?>
                        <span><i class="fa-solid fa-user-graduate fa-lg" style="color: rgb(30, 30, 34);"></i></span>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="profile-name"><?php echo htmlspecialchars($student['student_fullname']); ?></div>
                    <span class="profile-role">Student</span>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Username</div>
                    <div class="info-value"><?php echo htmlspecialchars($student['username']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Student ID</div>
                    <div class="info-value"><?php echo htmlspecialchars($student['student_id']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Roll Number</div>
                    <div class="info-value"><?php echo htmlspecialchars($student['roll_number']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Department</div>
                    <div class="info-value"><?php echo htmlspecialchars($student['department_name'] ?? 'Not Assigned'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Year</div>
                    <div class="info-value"><?php 
                        $year = $student['year'];
                        echo $year . ($year == '1' ? 'st' : ($year == '2' ? 'nd' : ($year == '3' ? 'rd' : 'th'))) . ' Year';
                    ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Class/Grade</div>
                    <div class="info-value"><?php echo htmlspecialchars($student['class'] ?? '—'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($student['email'] ?? '—'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Phone</div>
                    <div class="info-value"><?php echo htmlspecialchars($student['phone'] ?? '—'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Account Created</div>
                    <div class="info-value"><?php echo date('M d, Y', strtotime($student['user_created_at'])); ?></div>
                </div>
            </div>

            <a href="student_dashboard.php" class="back-link"><i class="fa-solid fa-circle-left fa-lg" style="color: rgb(11, 26, 204);"></i> Back to Dashboard</a>
        </div>
    </main>
    <script>
        // Mobile menu toggle
const mobileMenuToggle = document.getElementById('mobileMenuToggle');
const sidebar = document.querySelector('.sidebar');
const sidebarOverlay = document.getElementById('sidebarOverlay');

if (mobileMenuToggle) {
    mobileMenuToggle.addEventListener('click', () => {
        sidebar.classList.toggle('open');
        sidebarOverlay.classList.toggle('active');
        document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
    });
    
    sidebarOverlay.addEventListener('click', () => {
        sidebar.classList.remove('open');
        sidebarOverlay.classList.remove('active');
        document.body.style.overflow = '';
    });
}

// Close sidebar when clicking a link (mobile only)
const sidebarLinks = document.querySelectorAll('.sidebar a');
sidebarLinks.forEach(link => {
    link.addEventListener('click', () => {
        if (window.innerWidth <= 768) {
            sidebar.classList.remove('open');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
});
    </script>
</body>
</html>