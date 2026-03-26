<?php
// instructor_upload_topic.php - Upload topics for sessions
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

$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['session_id'], $_POST['topic'])) {
    $session_id = $_POST['session_id'];
    $topic = trim($_POST['topic']);

    // Verify session belongs to instructor
    $check = $pdo->prepare("SELECT session_id FROM class_sessions WHERE session_id = ? AND instructor_id = ?");
    $check->execute([$session_id, $instructor['instructor_id']]);
    if ($check->fetch()) {
        $update = $pdo->prepare("UPDATE class_sessions SET topic = ? WHERE session_id = ?");
        if ($update->execute([$topic, $session_id])) {
            $message = '<div class="alert success">Topic updated successfully.</div>';
        } else {
            $message = '<div class="alert error">Update failed.</div>';
        }
    } else {
        $message = '<div class="alert error">Invalid session.</div>';
    }
}

// Get upcoming sessions
$sessions = $pdo->prepare("
    SELECT cs.session_id, cs.session_date, cs.start_time, cs.topic, cu.name as unit_name
    FROM class_sessions cs
    JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
    WHERE cs.instructor_id = ? AND cs.session_date >= CURDATE()
    ORDER BY cs.session_date
");
$sessions->execute([$instructor['instructor_id']]);
$upcomingSessions = $sessions->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Upload Topic · Instructor</title>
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
        .header { display:flex; justify-content:space-between; margin-bottom:2rem; }
        .header h1 { font-size:2.2rem; color:#132b44; }
        .card { background:white; border-radius:1.5rem; padding:1.5rem; margin-bottom:1rem; box-shadow:0 4px 10px rgba(0,0,0,0.05); }
        .session-item { display:flex; justify-content:space-between; align-items:center; padding:1rem; border-bottom:1px solid #e5effa; }
        .session-item:last-child { border-bottom:none; }
        .session-info { flex:1; }
        .session-date { color:#1f6fd0; font-weight:600; }
        .session-unit { font-size:1.1rem; margin:0.3rem 0; }
        .current-topic { color:#28a745; font-size:0.9rem; }
        .topic-form { display:flex; gap:0.5rem; align-items:center; }
        .topic-form input { padding:0.5rem 1rem; border:1.5px solid #dbe5f0; border-radius:60px; width:250px; }
        .btn-primary { background:#1f6fd0; color:white; border:none; padding:0.5rem 1.5rem; border-radius:60px; cursor:pointer; }
        .alert { padding:1rem; border-radius:60px; margin-bottom:1rem; }
        .alert.success { background:#dff0d8; color:#1e5f23; }
        .alert.error { background:#fee9e7; color:#a42534; }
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
            <h1><i class="fa-solid fa-file-arrow-down fa-fade fa-xl" style="color: rgb(255, 212, 59);"></i> Upload Session Topics</h1>
            <div><?php echo date('l, F j, Y'); ?></div>
        </div>
        
        <?php echo $message; ?>

        <div class="card">
            <h2 style="margin-bottom:1rem;">Upcoming Sessions</h2>
            <?php if (empty($upcomingSessions)): ?>
                <p>No upcoming sessions found.</p>
            <?php else: ?>
                <?php foreach ($upcomingSessions as $s): ?>
                <div class="session-item">
                    <div class="session-info">
                        <div class="session-date"><?php echo date('M d, Y', strtotime($s['session_date'])); ?> at <?php echo substr($s['start_time'],0,5); ?></div>
                        <div class="session-unit"><?php echo htmlspecialchars($s['unit_name']); ?></div>
                        <?php if ($s['topic']): ?>
                        <div class="current-topic">Current topic: <?php echo htmlspecialchars($s['topic']); ?></div>
                        <?php endif; ?>
                    </div>
                    <form method="POST" class="topic-form">
                        <input type="hidden" name="session_id" value="<?php echo $s['session_id']; ?>">
                        <input type="text" name="topic" placeholder="Enter topic" value="<?php echo htmlspecialchars($s['topic'] ?? ''); ?>" required>
                        <button type="submit" class="btn-primary">Update</button>
                    </form>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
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