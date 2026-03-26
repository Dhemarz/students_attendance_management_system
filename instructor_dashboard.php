<?php
// instructor_dashboard.php - Main instructor dashboard
session_start();
require_once 'config.php';

// Check login and role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'instructor') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get instructor record
$stmt = $pdo->prepare("
    SELECT i.*, d.name as department_name 
    FROM instructors i 
    LEFT JOIN departments d ON i.department_id = d.department_id 
    WHERE i.user_id = ?
");
$stmt->execute([$user_id]);
$instructor = $stmt->fetch();

if (!$instructor) {
    die("Instructor record not found. Please contact admin.");
}

// Get statistics
// Total sessions taught
$sessionsCount = $pdo->prepare("SELECT COUNT(*) FROM class_sessions WHERE instructor_id = ?");
$sessionsCount->execute([$instructor['instructor_id']]);
$totalSessions = $sessionsCount->fetchColumn();

// Total students taught (unique)
$studentsCount = $pdo->prepare("
    SELECT COUNT(DISTINCT a.student_id) 
    FROM attendance a 
    JOIN class_sessions cs ON a.session_id = cs.session_id 
    WHERE cs.instructor_id = ?
");
$studentsCount->execute([$instructor['instructor_id']]);
$totalStudents = $studentsCount->fetchColumn();

// Average attendance rate
$attendanceStats = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present
    FROM attendance a
    JOIN class_sessions cs ON a.session_id = cs.session_id
    WHERE cs.instructor_id = ?
");
$attendanceStats->execute([$instructor['instructor_id']]);
$stats = $attendanceStats->fetch();
$attendanceRate = $stats['total'] > 0 ? round(($stats['present'] / $stats['total']) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Dashboard · Attendance System</title>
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
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        .dashboard-header h1 {
            font-size: 2.2rem;
            color: #132b44;
        }
        .date-time {
            background: white;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            box-shadow: 0 6px 16px rgba(0,0,0,0.03);
            border: 1px solid #d2e2f5;
            text-align: center;
        }
        .date-time .date {
            font-weight: 600;
            color: #1f4970;
        }
        .date-time .time {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a3f60;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            border-radius: 1.5rem;
            padding: 1.5rem;
            box-shadow: 0 8px 22px rgba(22, 60, 100, 0.08);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .stat-icon.blue { background: #e1edff; color: #1f6fd0; }
        .stat-icon.green { background: #dff0d8; color: #2e7d32; }
        .stat-icon.purple { background: #e8d5ff; color: #6f42c1; }
        .stat-content h3 {
            font-size: 0.9rem;
            color: #4a6d8c;
            margin-bottom: 0.2rem;
        }
        .stat-content .number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #132b44;
        }
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .action-card {
            background: white;
            border-radius: 1.5rem;
            padding: 1.5rem;
            box-shadow: 0 8px 22px rgba(22, 60, 100, 0.08);
            text-decoration: none;
            color: #132b44;
            transition: 0.2s;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(22, 60, 100, 0.15);
        }
        .action-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #e3eefb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: #1f6fd0;
        }
        .action-content h3 {
            font-size: 1.2rem;
            margin-bottom: 0.3rem;
        }
        .action-content p {
            color: #6b8daf;
            font-size: 0.9rem;
        }
        .info-card {
            background: white;
            border-radius: 1.5rem;
            padding: 1.5rem;
            box-shadow: 0 8px 22px rgba(22, 60, 100, 0.08);
        }
        .info-title {
            font-size: 1.2rem;
            color: #132b44;
            margin-bottom: 1rem;
            border-left: 5px solid #667eea;
            padding-left: 1rem;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        .info-item {
            padding: 0.8rem;
            background: #f8f9fa;
            border-radius: 1rem;
        }
        .info-label {
            font-size: 0.8rem;
            color: #6c757d;
            margin-bottom: 0.3rem;
        }
        .info-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #132b44;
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
            <div class="user-name"><?php echo htmlspecialchars($instructor['name']); ?></div>
        </div>
        <nav>
            <ul>
                <li><a href="instructor_dashboard.php" class="active"><i class="fa-solid fa-chalkboard-user fa-lg" style="color: rgb(255, 255, 255);"></i> Dashboard</a></li>
                <li><a href="instructor_sessions.php"><i class="fa-solid fa-calendar-days fa-lg" style="color: rgb(69, 185, 3);"></i> My Sessions</a></li>
                <li><a href="instructor_mark_attendance.php"><i class="fa-solid fa-thumbtack fa-rotate-by fa-lg" style="color: rgb(239, 37, 0); --fa-rotate-angle: 65deg;"></i> Mark Attendance</a></li>
                <li><a href="instructor_view_attendance.php"><i class="fa-solid fa-eye fa-lg" style="color: rgb(255, 255, 255);"></i> View Attendance</a></li>
                <li><a href="instructor_upload_topic.php"><i class="fa-solid fa-file-arrow-down fa-lg" style="color: rgb(255, 212, 59);"></i> Upload Topic</a></li>
                <li><a href="instructor_coursework.php"><i class="fa-solid fa-file-pen fa-lg" style="color: rgb(56, 188, 10);"></i>Coursework</a></li>
                <li><a href="instructor_profile.php"><i class="fa-solid fa-user fa-lg" style="color: rgb(16, 78, 251);"></i> Profile</a></li>
                 <li><a href="face_recognition.php"><i class="fa-solid fa-face-laugh fa-lg" style="color: rgb(255, 212, 59);"></i> Face Recognition</a></li>
                <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket fa-lg" style="color: rgb(255, 0, 0);"></i>Logout</a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <div class="dashboard-header">
            <h1><i class="fa-solid fa-chalkboard-user fa-fade fa-xl" style="color: rgb(5, 7, 236);"></i> Instructor Dashboard</h1>
            <div class="date-time">
                <div class="date" id="currentDate"></div>
                <div class="time" id="liveTime"></div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fa-solid fa-person-chalkboard fa-lg" style="color: rgb(255, 212, 59);"></i></div>
                <div class="stat-content">
                    <h3>Total Sessions</h3>
                    <div class="number"><?php echo $totalSessions; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fa-solid fa-people-group fa-lg" style="color: rgb(24, 24, 25);"></i></div>
                <div class="stat-content">
                    <h3>Students Taught</h3>
                    <div class="number"><?php echo $totalStudents; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple"><i class="fa-solid fa-star-half-stroke fa-lg" style="color: rgb(237, 19, 19);"></i></div>
                <div class="stat-content">
                    <h3>Attendance Rate</h3>
                    <div class="number"><?php echo $attendanceRate; ?>%</div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <h2 style="color: #132b44; margin-bottom: 1rem;">Quick Actions</h2>
        <div class="quick-actions">
            <a href="instructor_sessions.php" class="action-card">
                <div class="action-icon"><i class="fa-solid fa-calendar-days fa-lg" style="color: rgb(30, 95, 223);"></i></div>
                <div class="action-content">
                    <h3>My Sessions</h3>
                    <p>View your scheduled classes</p>
                </div>
            </a>
            <a href="instructor_mark_attendance.php" class="action-card">
                <div class="action-icon"><i class="fa-solid fa-circle-check fa-lg" style="color: rgb(82, 199, 12);"></i></div>
                <div class="action-content">
                    <h3>Mark Attendance</h3>
                    <p>Take attendance for today's sessions</p>
                </div>
            </a>
            <a href="instructor_view_attendance.php" class="action-card">
                <div class="action-icon"><i class="fa-solid fa-eye fa-lg" style="color: rgb(6, 6, 6);"></i></div>
                <div class="action-content">
                    <h3>View Attendance</h3>
                    <p>Review past attendance records</p>
                </div>
            </a>
            <a href="instructor_upload_topic.php" class="action-card">
                <div class="action-icon"><i class="fa-solid fa-file-arrow-up fa-lg" style="color: rgb(255, 212, 59);"></i></div>
                <div class="action-content">
                    <h3>Upload Topic</h3>
                    <p>Add topics to your sessions</p>
                </div>
            </a>
        </div>

        <!-- Instructor Info -->
        <div class="info-card">
            <div class="info-title"><i class="fa-solid fa-circle-user fa-lg" style="color: rgb(24, 41, 240);"></i> Your Information</div>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Department</div>
                    <div class="info-value"><?php echo htmlspecialchars($instructor['department_name'] ?? 'Not Assigned'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($instructor['email'] ?? '—'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Phone</div>
                    <div class="info-value"><?php echo htmlspecialchars($instructor['phone'] ?? '—'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Hire Date</div>
                    <div class="info-value"><?php echo $instructor['hire_date'] ? date('M d, Y', strtotime($instructor['hire_date'])) : '—'; ?></div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function updateDateTime() {
            const now = new Date();
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', options);
            document.getElementById('liveTime').textContent = now.toLocaleTimeString('en-US', { 
                hour12: true, 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit' 
            });
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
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