<?php
// instructor_mark_attendance.php - Mark attendance with year/semester filtering
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'instructor') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT instructor_id, name FROM instructors WHERE user_id = ?");
$stmt->execute([$user_id]);
$instructor = $stmt->fetch();

if (!$instructor) {
    die("Instructor record not found.");
}

$message = '';
$selectedSession = $_GET['session_id'] ?? null;
$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_attendance'])) {
    $session_id = $_POST['session_id'];
    $date = $_POST['date'];
    $statuses = $_POST['status'] ?? [];

    // Verify session belongs to instructor
    $check = $pdo->prepare("SELECT session_id FROM class_sessions WHERE session_id = ? AND instructor_id = ?");
    $check->execute([$session_id, $instructor['instructor_id']]);
    if (!$check->fetch()) {
        $message = '<div class="alert error">Unauthorized session.</div>';
    } else {
        $pdo->beginTransaction();
        try {
            // Delete existing attendance for this session and date
            $stmt = $pdo->prepare("DELETE FROM attendance WHERE session_id = ? AND date = ?");
            $stmt->execute([$session_id, $date]);

            // Insert new records
            $insert = $pdo->prepare("INSERT INTO attendance (student_id, session_id, date, status, time) VALUES (?, ?, ?, ?, NOW())");
            foreach ($statuses as $student_id => $status) {
                $insert->execute([$student_id, $session_id, $date, $status]);
            }
            $pdo->commit();
            $message = '<div class="alert success">Attendance saved successfully.</div>';
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = '<div class="alert error">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Get today's sessions for this instructor with unit details including year and semester
$todaySessions = $pdo->prepare("
    SELECT 
        cs.*, 
        cu.name as unit_name,
        cu.year as unit_year,
        cu.semester as unit_semester,
        c.name as course_name
    FROM class_sessions cs
    JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
    JOIN courses c ON cu.course_id = c.course_id
    WHERE cs.instructor_id = ? AND cs.session_date = ?
    ORDER BY cs.start_time
");
$todaySessions->execute([$instructor['instructor_id'], $selectedDate]);
$sessions = $todaySessions->fetchAll();

// If a session is selected, get ONLY students whose year/semester match the unit
$students = [];
$existingAttendance = [];
if ($selectedSession) {
    // Get unit details including year and semester
    $stmt = $pdo->prepare("
        SELECT 
            cu.course_id,
            cu.year as unit_year,
            cu.semester as unit_semester
        FROM class_sessions cs
        JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
        WHERE cs.session_id = ? AND cs.instructor_id = ?
    ");
    $stmt->execute([$selectedSession, $instructor['instructor_id']]);
    $sessionInfo = $stmt->fetch();
    
    if ($sessionInfo) {
        // Get students enrolled in that course AND whose year matches the unit's year
        // Note: We assume students have a 'year' column indicating their current year
        $stmt = $pdo->prepare("
            SELECT 
                s.student_id, 
                s.fullname, 
                s.roll_number,
                s.year as student_year
            FROM students s
            JOIN student_course_enrollment e ON s.student_id = e.student_id
            WHERE 
                e.course_id = ? 
                AND e.status = 'active'
                AND s.year = ?  -- Match student's year with unit's year
            ORDER BY s.fullname
        ");
        $stmt->execute([
            $sessionInfo['course_id'], 
            $sessionInfo['unit_year']
        ]);
        $students = $stmt->fetchAll();

        // Get existing attendance
        $stmt = $pdo->prepare("SELECT student_id, status FROM attendance WHERE session_id = ? AND date = ?");
        $stmt->execute([$selectedSession, $selectedDate]);
        foreach ($stmt->fetchAll() as $row) {
            $existingAttendance[$row['student_id']] = $row['status'];
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Mark Attendance · Instructor</title>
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
        .page-header { display:flex; justify-content:space-between; margin-bottom:2rem; }
        .page-header h1 { font-size:2.2rem; color:#132b44; }
        .filter-card { background:white; border-radius:1.5rem; padding:1.5rem; margin-bottom:2rem; }
        .filter-form { display:flex; gap:1rem; align-items:flex-end; flex-wrap:wrap; }
        .filter-group { display:flex; flex-direction:column; }
        .filter-group label { font-size:0.9rem; color:#4b6e8c; margin-bottom:0.3rem; }
        .filter-group input, .filter-group select { padding:0.6rem 1rem; border:1.5px solid #dbe5f0; border-radius:60px; }
        .btn-primary { background:#1f6fd0; color:white; border:none; padding:0.6rem 2rem; border-radius:60px; cursor:pointer; }
        .action-bar { display:flex; gap:1rem; margin-bottom:2rem; flex-wrap:wrap; }
        .table-card { background:white; border-radius:1.5rem; padding:1.5rem; overflow-x:auto; }
        table { width:100%; border-collapse:collapse; }
        th { text-align:left; padding:1rem 0.5rem; color:#4b6e8c; border-bottom:2px solid #cfe0f2; }
        td { padding:0.8rem 0.5rem; border-bottom:1px solid #e5effa; }
        .status-radio { display:flex; gap:1.5rem; }
        .status-radio label { display:flex; align-items:center; gap:0.3rem; cursor:pointer; }
        .alert { padding:1rem; border-radius:60px; margin-bottom:1rem; }
        .alert.success { background:#dff0d8; color:#1e5f23; }
        .alert.error { background:#fee9e7; color:#a42534; }
        .btn-success { background:#28a745; color:white; border:none; padding:0.6rem 1.5rem; border-radius:60px; cursor:pointer; }
        .btn-secondary { background:#6c757d; color:white; border:none; padding:0.6rem 1.5rem; border-radius:60px; cursor:pointer; }
        .info-box {
            background: #e3eefb;
            border-left: 4px solid #1f6fd0;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 1rem;
            font-size: 0.95rem;
        }
        .badge-year {
            background: #6f42c1;
            color: white;
            padding: 0.2rem 0.8rem;
            border-radius: 60px;
            font-size: 0.8rem;
            margin-left: 0.5rem;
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
        <div class="page-header">
            <h1><i class="fa-solid fa-check-to-slot fa-fade fa-xl" style="color: rgb(69, 213, 8);"></i> Mark Attendance</h1>
            <div><?php echo date('l, F j, Y'); ?></div>
        </div>
        <?php echo $message; ?>

        <div class="filter-card">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Select Date</label>
                    <input type="date" name="date" value="<?php echo $selectedDate; ?>" required>
                </div>
                <div class="filter-group">
                    <label>Select Session</label>
                    <select name="session_id" required>
                        <option value="">-- Choose Session --</option>
                        <?php foreach ($sessions as $s): ?>
                        <option value="<?php echo $s['session_id']; ?>" 
                                <?php echo $selectedSession == $s['session_id'] ? 'selected' : ''; ?>>
                            <?php 
                            echo $s['unit_name'] . ' (' . substr($s['start_time'],0,5) . ')';
                            echo ' - Year ' . $s['unit_year'] . ', Sem ' . $s['unit_semester'];
                            ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-primary">Load Students</button>
            </form>
        </div>

        <?php if ($selectedSession && !empty($students)): ?>
            <div class="info-box">
                <strong><i class="fa-solid fa-thumbtack fa-rotate-by fa-lg" style="color: rgb(255, 0, 0); --fa-rotate-angle: 65deg;"></i> Session Details:</strong> 
                This session is for <strong>Year <?php echo $sessionInfo['unit_year']; ?>, Semester <?php echo $sessionInfo['unit_semester']; ?></strong> students.
                Showing <?php echo count($students); ?> eligible students.
            </div>
            
            <form method="POST">
                <input type="hidden" name="session_id" value="<?php echo $selectedSession; ?>">
                <input type="hidden" name="date" value="<?php echo $selectedDate; ?>">
                
                <div class="action-bar">
                    <button type="button" class="btn-success" onclick="markAll('present')"><i class="fa-solid fa-circle-check fa-lg" style="color: rgb(69, 213, 8);"></i> Mark All Present</button>
                    <button type="button" class="btn-secondary" onclick="markAll('absent')"><i class="fa-solid fa-circle-xmark fa-lg" style="color: rgb(236, 15, 5);"></i> Mark All Absent</button>
                    <button type="submit" name="submit_attendance" class="btn-primary"><i class="fa-solid fa-floppy-disk fa-lg" style="color: rgb(59, 59, 61);"></i> Submit Attendance</button>
                    <a href="instructor_dashboard.php" class="btn-secondary"><i class="fa-solid fa-circle-left fa-lg" style="color: rgb(5, 7, 236);"></i> Back</a>
                </div>

                <div class="table-card">
                    <table>
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Roll No</th>
                                <th>Name</th>
                                <th>Year</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): 
                                $default = $existingAttendance[$student['student_id']] ?? 'absent';
                            ?>
                            <tr>
                                <td><?php echo $student['student_id']; ?></td>
                                <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                                <td><?php echo htmlspecialchars($student['fullname']); ?></td>
                                <td>
                                    <span class="badge-year">Year <?php echo $student['student_year']; ?></span>
                                </td>
                                <td>
                                    <div class="status-radio">
                                        <label>
                                            <input type="radio" name="status[<?php echo $student['student_id']; ?>]" value="present" <?php echo $default == 'present' ? 'checked' : ''; ?>> Present
                                        </label>
                                        <label>
                                            <input type="radio" name="status[<?php echo $student['student_id']; ?>]" value="absent" <?php echo $default == 'absent' ? 'checked' : ''; ?>> Absent
                                        </label>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div style="margin-top: 2rem; text-align: right; color: #6c757d;">
                    <strong>Signature:</strong> ____________________ &nbsp;&nbsp;&nbsp; <strong>Date:</strong> <?php echo date('Y-m-d'); ?>
                </div>
            </form>
        <?php elseif ($selectedSession): ?>
            <div class="table-card">
                <p style="text-align:center; color:#6c757d; padding:2rem;">
                    <i class="fa-solid fa-triangle-exclamation fa-lg" style="color: rgb(255, 227, 0);"></i> No students found for Year <?php echo $sessionInfo['unit_year'] ?? ''; ?> in this course.
                </p>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function markAll(status) {
            document.querySelectorAll('input[type="radio"][value="' + status + '"]').forEach(r => r.checked = true);
        }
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