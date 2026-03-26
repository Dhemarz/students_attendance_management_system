<?php
// instructor_view_attendance.php - View attendance for instructor's sessions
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

// Get filter parameters
$session_id = $_GET['session_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Get all sessions for this instructor
$sessions = $pdo->prepare("
    SELECT cs.session_id, cs.session_date, cs.start_time, cu.name as unit_name
    FROM class_sessions cs
    JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
    WHERE cs.instructor_id = ?
    ORDER BY cs.session_date DESC
");
$sessions->execute([$instructor['instructor_id']]);
$allSessions = $sessions->fetchAll();

// Build query for attendance
$query = "
    SELECT 
        a.date,
        a.time,
        a.status,
        s.fullname as student_name,
        s.roll_number,
        cs.session_date,
        cu.name as unit_name,
        cs.topic
    FROM attendance a
    JOIN students s ON a.student_id = s.student_id
    JOIN class_sessions cs ON a.session_id = cs.session_id
    JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
    WHERE cs.instructor_id = ?
";
$params = [$instructor['instructor_id']];

if (!empty($session_id)) {
    $query .= " AND a.session_id = ?";
    $params[] = $session_id;
}
if (!empty($date_from)) {
    $query .= " AND a.date >= ?";
    $params[] = $date_from;
}
if (!empty($date_to)) {
    $query .= " AND a.date <= ?";
    $params[] = $date_to;
}
$query .= " ORDER BY a.date DESC, a.time DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$attendance = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>View Attendance · Instructor</title>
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
        .filter-section { background:white; border-radius:1.5rem; padding:1.5rem; margin-bottom:2rem; }
        .filter-form { display:flex; gap:1rem; flex-wrap:wrap; align-items:flex-end; }
        .filter-group { display:flex; flex-direction:column; }
        .filter-group label { font-size:0.9rem; color:#4b6e8c; margin-bottom:0.3rem; }
        .filter-group select, .filter-group input { padding:0.6rem 1rem; border:1.5px solid #dbe5f0; border-radius:60px; min-width:150px; }
        .btn-primary { background:#1f6fd0; color:white; border:none; padding:0.6rem 2rem; border-radius:60px; cursor:pointer; }
        .table-container { background:white; border-radius:1.5rem; padding:1.5rem; overflow-x:auto; }
        table { width:100%; border-collapse:collapse; }
        th { text-align:left; padding:1rem 0.5rem; color:#4b6e8c; border-bottom:2px solid #cfe0f2; }
        td { padding:0.8rem 0.5rem; border-bottom:1px solid #e5effa; }
        .badge-present { background:#dff0d8; color:#2e7d32; padding:0.3rem 1rem; border-radius:60px; }
        .badge-absent { background:#fee2e1; color:#c0392b; padding:0.3rem 1rem; border-radius:60px; }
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
            <h1><i class="fa-solid fa-file-waveform fa-fade fa-xl" style="color: rgb(255, 212, 59);"></i> Attendance Records</h1>
            <div><?php echo date('l, F j, Y'); ?></div>
        </div>
        
        <div class="filter-section">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Session</label>
                    <select name="session_id">
                        <option value="">All Sessions</option>
                        <?php foreach ($allSessions as $s): ?>
                        <option value="<?php echo $s['session_id']; ?>" <?php echo $session_id == $s['session_id'] ? 'selected' : ''; ?>>
                            <?php echo $s['session_date'] . ' - ' . $s['unit_name']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>From Date</label>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                </div>
                <div class="filter-group">
                    <label>To Date</label>
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                </div>
                <button type="submit" class="btn-primary">Apply Filters</button>
                <a href="instructor_view_attendance.php" class="btn-primary" style="background:#6c757d;">Clear</a>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Student</th>
                        <th>Roll No</th>
                        <th>Session</th>
                        <th>Topic</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendance)): ?>
                    <tr><td colspan="7" style="text-align:center;">No attendance records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($attendance as $a): ?>
                        <tr>
                            <td><?php echo $a['date']; ?></td>
                            <td><?php echo htmlspecialchars($a['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($a['roll_number']); ?></td>
                            <td><?php echo htmlspecialchars($a['unit_name']); ?></td>
                            <td><?php echo htmlspecialchars($a['topic'] ?: '—'); ?></td>
                            <td><?php echo date('h:i A', strtotime($a['time'])); ?></td>
                            <td>
                                <span class="<?php echo $a['status'] == 'present' ? 'badge-present' : 'badge-absent'; ?>">
                                    <?php echo ucfirst($a['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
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