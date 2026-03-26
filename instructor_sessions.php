<?php
// instructor_sessions.php - View all sessions for instructor
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'instructor') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get instructor record
$stmt = $pdo->prepare("SELECT instructor_id, name FROM instructors WHERE user_id = ?");
$stmt->execute([$user_id]);
$instructor = $stmt->fetch();

if (!$instructor) {
    die("Instructor record not found.");
}

// Get filter
$filter = $_GET['filter'] ?? 'upcoming';

// Build query
$query = "
    SELECT 
        cs.session_id,
        cs.session_date,
        cs.start_time,
        cs.end_time,
        cs.topic,
        cs.room,
        cu.name as unit_name,
        cu.code as unit_code,
        c.name as course_name,
        COUNT(a.student_id) as total_students,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count
    FROM class_sessions cs
    JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
    JOIN courses c ON cu.course_id = c.course_id
    LEFT JOIN attendance a ON cs.session_id = a.session_id
    WHERE cs.instructor_id = ?
";

if ($filter == 'upcoming') {
    $query .= " AND cs.session_date >= CURDATE()";
} elseif ($filter == 'past') {
    $query .= " AND cs.session_date < CURDATE()";
}

$query .= " GROUP BY cs.session_id ORDER BY cs.session_date DESC, cs.start_time DESC";

$stmt = $pdo->prepare($query);
$stmt->execute([$instructor['instructor_id']]);
$sessions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Sessions · Instructor</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter&display=swap" rel="stylesheet">
    <style>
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
        .header { display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; }
        .header h1 { font-size:2.2rem; color:#132b44; }
        .filter-bar { display:flex; gap:1rem; margin-bottom:2rem; }
        .filter-btn { padding:0.5rem 1.5rem; border-radius:60px; border:none; background:white; color:#132b44; cursor:pointer; text-decoration:none; }
        .filter-btn.active { background:#1f6fd0; color:white; }
        .session-card { background:white; border-radius:1.5rem; padding:1.5rem; margin-bottom:1rem; box-shadow:0 4px 10px rgba(0,0,0,0.05); }
        .session-date { color:#1f6fd0; font-weight:600; margin-bottom:0.5rem; }
        .session-title { font-size:1.2rem; font-weight:600; color:#132b44; margin-bottom:0.5rem; }
        .session-details { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:1rem; margin-top:1rem; }
        .detail-item { color:#4b6e8c; }
        .badge { display:inline-block; padding:0.3rem 1rem; border-radius:60px; font-size:0.8rem; }
        .badge-upcoming { background:#e3eefb; color:#1f6fd0; }
        .badge-past { background:#e9ecef; color:#6c757d; }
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
        <div class="header">
            <h1><i class="fa-solid fa-calendar-days fa-fade fa-xl" style="color: rgb(19, 19, 219);"></i> My Sessions</h1>
            <div><?php echo date('l, F j, Y'); ?></div>
        </div>
        <div class="filter-bar">
            <a href="?filter=upcoming" class="filter-btn <?php echo $filter == 'upcoming' ? 'active' : ''; ?>">Upcoming</a>
            <a href="?filter=past" class="filter-btn <?php echo $filter == 'past' ? 'active' : ''; ?>">Past</a>
            <a href="?filter=all" class="filter-btn <?php echo $filter == 'all' ? 'active' : ''; ?>">All</a>
        </div>
        <?php if (empty($sessions)): ?>
            <div class="session-card">No sessions found.</div>
        <?php else: ?>
            <?php foreach ($sessions as $s): ?>
                <div class="session-card">
                    <div class="session-date">
                        <?php echo date('l, M d, Y', strtotime($s['session_date'])); ?>
                        <span class="badge <?php echo strtotime($s['session_date']) >= strtotime(date('Y-m-d')) ? 'badge-upcoming' : 'badge-past'; ?>">
                            <?php echo strtotime($s['session_date']) >= strtotime(date('Y-m-d')) ? 'Upcoming' : 'Past'; ?>
                        </span>
                    </div>
                    <div class="session-title"><?php echo htmlspecialchars($s['unit_name']); ?> (<?php echo $s['unit_code']; ?>)</div>
                    <div class="session-details">
                        <div class="detail-item"><i class="fa-solid fa-business-time fa-lg" style="color: rgb(135, 27, 69);"></i> <?php echo substr($s['start_time'],0,5); ?> - <?php echo substr($s['end_time'],0,5); ?></div>
                        <div class="detail-item"><i class="fa-solid fa-book-bookmark fa-lg" style="color: rgb(69, 207, 0);"></i> <?php echo htmlspecialchars($s['course_name']); ?></div>
                        <div class="detail-item"><i class="fa-solid fa-map-pin fa-lg" style="color: rgb(236, 15, 5);"></i> <?php echo htmlspecialchars($s['room'] ?? 'TBA'); ?></div>
                        <div class="detail-item"><i class="fa-solid fa-user-clock fa-lg" style="color: rgb(9, 51, 226);"></i> Attendance: <?php echo $s['present_count']; ?>/<?php echo $s['total_students']; ?></div>
                    </div>
                    <?php if ($s['topic']): ?>
                        <div style="margin-top:0.5rem; color:#28a745;"><i class="fa-solid fa-clipboard fa-lg" style="color: rgb(255, 212, 59);"></i> Topic: <?php echo htmlspecialchars($s['topic']); ?></div>
                    <?php endif; ?>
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