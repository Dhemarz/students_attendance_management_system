<?php
// student_sessions.php - View all class sessions
session_start();
require_once 'config.php';

// Check login and role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get student record
$stmt = $pdo->prepare("SELECT student_id, fullname FROM students WHERE user_id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

if (!$student) {
    die("Student record not found. Please contact admin.");
}

// Fetch all upcoming sessions for student's enrolled courses
$sessions = $pdo->prepare("
    SELECT 
        cs.session_id,
        cs.session_date,
        cs.start_time,
        cs.end_time,
        cs.topic,
        cs.room,
        cu.name AS unit_name,
        cu.code AS unit_code,
        i.name AS instructor_name,
        c.name AS course_name,
        CASE 
            WHEN cs.session_date > CURDATE() THEN 'Upcoming'
            WHEN cs.session_date = CURDATE() THEN 'Today'
            ELSE 'Past'
        END as session_status
    FROM class_sessions cs
    JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
    JOIN courses c ON cu.course_id = c.course_id
    LEFT JOIN instructors i ON cs.instructor_id = i.instructor_id
    JOIN student_course_enrollment e ON c.course_id = e.course_id
    WHERE e.student_id = ? AND e.status = 'active'
    ORDER BY cs.session_date DESC, cs.start_time DESC
");
$sessions->execute([$student['student_id']]);
$allSessions = $sessions->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Class Sessions · Student</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter&display=swap" rel="stylesheet">
    <style>
        /* Copy styles from student_attendance.php and adapt */
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter',sans-serif; }
        body { background:#f0f5fd; display:flex; }
        .sidebar { width:280px; background:#132b44; color:white; padding:2rem; }
        .sidebar .welcome-card { background:rgba(255,255,255,0.08); border-radius:2rem; padding:1.5rem; margin-bottom:2rem; }
        .sidebar .welcome-card .user-name { font-size:1.4rem; font-weight:600; color:white; }
        .sidebar nav ul { list-style:none; }
        .sidebar nav ul li { margin-bottom:0.8rem; }
        .sidebar nav ul li a { display:flex; align-items:center; gap:1rem; padding:0.9rem 1.2rem; border-radius:50px; color:#cbdbe9; text-decoration:none; }
        .sidebar nav ul li a:hover, .sidebar nav ul li a.active { background:#1e4970; color:white; }
        .main-content { flex:1; padding:2rem; }
        .page-header { display:flex; justify-content:space-between; margin-bottom:2rem; }
        .page-header h1 { font-size:2.2rem; color:#132b44; }
        .session-card { background:white; border-radius:1.5rem; padding:1.5rem; margin-bottom:1.5rem; box-shadow:0 8px 22px rgba(22,60,100,0.08); }
        .session-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; }
        .session-date { background:#667eea; color:white; padding:0.3rem 1rem; border-radius:60px; font-size:0.9rem; }
        .session-today { background:#28a745; }
        .session-past { background:#6c757d; }
        .session-title { font-size:1.3rem; font-weight:600; color:#132b44; margin-bottom:0.5rem; }
        .session-details { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:1rem; margin-top:1rem; }
        .detail-item { display:flex; align-items:center; gap:0.5rem; color:#4b6e8c; }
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
            <div class="user-name"><?= htmlspecialchars($student['fullname']) ?></div>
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
            <h1><i class="fa-solid fa-person-chalkboard fa-fade fa-xl" style="color: rgb(255, 212, 59);"></i> Class Sessions</h1>
            <div><?= date('l, F j, Y') ?></div>
        </div>
        <?php if (empty($allSessions)): ?>
            <div class="session-card" style="text-align:center;">No sessions found for your enrolled courses.</div>
        <?php else: ?>
            <?php foreach ($allSessions as $s): ?>
                <div class="session-card">
                    <div class="session-header">
                        <span class="session-date <?= 
                            $s['session_status'] == 'Today' ? 'session-today' : 
                            ($s['session_status'] == 'Past' ? 'session-past' : '') 
                        ?>">
                            <?= $s['session_status'] ?>
                        </span>
                        <span><?= date('M d, Y', strtotime($s['session_date'])) ?></span>
                    </div>
                    <div class="session-title"><?= htmlspecialchars($s['unit_name']) ?> (<?= $s['unit_code'] ?>)</div>
                    <div class="session-details">
                        <div class="detail-item"><i class="fa-solid fa-alarm-clock fa-lg" style="color: rgb(167, 46, 88);"></i><?= substr($s['start_time'],0,5) ?> - <?= substr($s['end_time'],0,5) ?></div>
                        <div class="detail-item"><i class="fa-solid fa-person-booth fa-lg" style="color: rgb(77, 202, 12);"></i> <?= htmlspecialchars($s['instructor_name'] ?? 'TBA') ?></div>
                        <div class="detail-item"><i class="fa-solid fa-book-skull fa-lg" style="color: rgb(8, 48, 214);"></i> <?= htmlspecialchars($s['course_name']) ?></div>
                        <div class="detail-item"><i class="fa-solid fa-map-pin fa-lg" style="color: rgb(239, 8, 8);"></i> <?= htmlspecialchars($s['room'] ?? 'TBA') ?></div>
                        <?php if ($s['topic']): ?>
                            <div class="detail-item"><i class="fa-solid fa-clipboard-list fa-lg" style="color: rgb(210, 138, 7);"></i> Topic: <?= htmlspecialchars($s['topic']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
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