<?php
// instructor_profile.php - Instructor profile page
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'instructor') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch instructor data with user and department info
$stmt = $pdo->prepare("
    SELECT 
        u.username,
        u.fullname as user_fullname,
        u.face_image,
        u.created_at as user_created_at,
        i.instructor_id,
        i.name as instructor_name,
        i.email,
        i.phone,
        i.hire_date,
        d.name as department_name
    FROM users u
    JOIN instructors i ON u.user_id = i.user_id
    LEFT JOIN departments d ON i.department_id = d.department_id
    WHERE u.user_id = ?
");
$stmt->execute([$user_id]);
$instructor = $stmt->fetch();

if (!$instructor) {
    die("Instructor record not found.");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Instructor Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter',sans-serif; }
        body { background:#f0f5fd; display:flex; min-height:100vh; }
        .sidebar { width:280px; background:#132b44; color:white; padding:2rem; }
        .sidebar .welcome-card { background:rgba(255,255,255,0.08); border-radius:2rem; padding:1.5rem; margin-bottom:2rem; }
        .sidebar .welcome-card .user-name { font-size:1.4rem; font-weight:600; color:white; }
        .sidebar nav ul { list-style:none; }
        .sidebar nav ul li { margin-bottom:0.8rem; }
        .sidebar nav ul li a { display:flex; align-items:center; gap:1rem; padding:0.9rem 1.2rem; border-radius:50px; color:#cbdbe9; text-decoration:none; }
        .sidebar nav ul li a:hover, .sidebar nav ul li a.active { background:#1e4970; color:white; }
        .main-content { flex:1; padding:2rem; }
        .header { display:flex; justify-content:space-between; margin-bottom:2rem; }
        .header h1 { font-size:2.2rem; color:#132b44; }
        .profile-card { background:white; border-radius:2rem; padding:2rem; max-width:800px; margin:0 auto; }
        .profile-header { display:flex; align-items:center; gap:2rem; margin-bottom:2rem; }
        .profile-avatar { width:120px; height:120px; border-radius:50%; background:#e1edff; display:flex; align-items:center; justify-content:center; font-size:3rem; }
        .profile-avatar img { width:100%; height:100%; object-fit:cover; border-radius:50%; }
        .profile-name { font-size:2rem; font-weight:600; color:#132b44; }
        .profile-role { background:#e3eefb; padding:0.3rem 1.2rem; border-radius:60px; color:#1f4970; display:inline-block; }
        .info-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:1.5rem; margin-top:2rem; }
        .info-item { border-bottom:1px solid #e5effa; padding-bottom:0.8rem; }
        .info-label { font-size:0.9rem; color:#6b8daf; margin-bottom:0.3rem; }
        .info-value { font-size:1.1rem; font-weight:500; color:#1b3c5c; }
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
            <div class="user-name"><?php echo htmlspecialchars($instructor['instructor_name']); ?></div>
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
        <div class="header">
            <h1><i class="fa-solid fa-user-tie fa-fade fa-xl" style="color: rgb(8, 123, 213);"></i> My Profile</h1>
            <div><?php echo date('l, F j, Y'); ?></div>
        </div>
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php if (!empty($instructor['face_image']) && file_exists($instructor['face_image'])): ?>
                        <img src="<?php echo $instructor['face_image']; ?>" alt="Profile">
                    <?php else: ?>
                        <span>👨‍🏫</span>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="profile-name"><?php echo htmlspecialchars($instructor['instructor_name']); ?></div>
                    <span class="profile-role">Instructor</span>
                </div>
            </div>
            <div class="info-grid">
                <div class="info-item"><div class="info-label">Username</div><div class="info-value"><?php echo htmlspecialchars($instructor['username']); ?></div></div>
                <div class="info-item"><div class="info-label">Email</div><div class="info-value"><?php echo htmlspecialchars($instructor['email'] ?: '—'); ?></div></div>
                <div class="info-item"><div class="info-label">Phone</div><div class="info-value"><?php echo htmlspecialchars($instructor['phone'] ?: '—'); ?></div></div>
                <div class="info-item"><div class="info-label">Department</div><div class="info-value"><?php echo htmlspecialchars($instructor['department_name'] ?: '—'); ?></div></div>
                <div class="info-item"><div class="info-label">Hire Date</div><div class="info-value"><?php echo $instructor['hire_date'] ? date('M d, Y', strtotime($instructor['hire_date'])) : '—'; ?></div></div>
                <div class="info-item"><div class="info-label">Member Since</div><div class="info-value"><?php echo date('M d, Y', strtotime($instructor['user_created_at'])); ?></div></div>
            </div>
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