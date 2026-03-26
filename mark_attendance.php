<?php
// mark_attendance.php - Mark attendance with session-based filtering
session_start();
require_once 'config.php';
// Set default role if not set (to avoid warnings)
$role = $_SESSION['role'] ?? 'admin';  // default to admin for existing users
$user_id = $_SESSION['user_id'] ?? 0;

// Check login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

//$role = $_SESSION['role'];
//$user_id = $_SESSION['user_id'];

// If instructor, get instructor_id
$instructor_id = null;
if ($role == 'instructor') {
    $stmt = $pdo->prepare("SELECT instructor_id FROM instructors WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $instructor = $stmt->fetch();
    $instructor_id = $instructor ? $instructor['instructor_id'] : null;
}

$message = '';
$selectedDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$selectedDept = isset($_GET['department_id']) ? intval($_GET['department_id']) : 0;
$selectedCourse = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$selectedUnit = isset($_GET['course_unit_id']) ? intval($_GET['course_unit_id']) : 0;
$selectedSession = isset($_GET['session_id']) ? intval($_GET['session_id']) : 0;

// Fetch departments
$depts = $pdo->query("SELECT department_id, name FROM departments ORDER BY name")->fetchAll();

// Fetch courses based on selected department
$courses = [];
if ($selectedDept) {
    $stmt = $pdo->prepare("SELECT course_id, name, code FROM courses WHERE department_id = ? ORDER BY name");
    $stmt->execute([$selectedDept]);
    $courses = $stmt->fetchAll();
}

// Fetch course units based on selected course
$units = [];
if ($selectedCourse) {
    // Try to determine the primary key column name
    try {
        // Fetch course units based on selected course
$units = [];
if ($selectedCourse) {
    // Use course_unit_id as primary key, alias it as 'unit_id' for dropdown value
    $stmt = $pdo->prepare("SELECT course_unit_id AS unit_id, name, code FROM course_units WHERE course_id = ? ORDER BY name");
    $stmt->execute([$selectedCourse]);
    $units = $stmt->fetchAll();
}
        // Get column names from course_units table
        $stmt = $pdo->query("DESCRIBE course_units");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        // Look for likely primary key names
        $pk = 'id'; // default
        if (in_array('unit_id', $columns)) {
            $pk = 'unit_id';
        } elseif (in_array('id', $columns)) {
            $pk = 'id';
        } elseif (in_array('course_unit_id', $columns)) {
            $pk = 'course_unit_id';
        }
        // Also find the course_id column name
        $courseIdCol = 'course_id';
        if (!in_array('course_id', $columns) && in_array('courseid', $columns)) {
            $courseIdCol = 'courseid';
        } elseif (!in_array('course_id', $columns) && in_array('courses_id', $columns)) {
            $courseIdCol = 'courses_id';
        }

        // Build query with correct column names
        $sql = "SELECT $pk AS unit_id, name, code FROM course_units WHERE $courseIdCol = ? ORDER BY name";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$selectedCourse]);
        $units = $stmt->fetchAll();
    } catch (PDOException $e) {
        // If error, you can log it or show a message for debugging
        // For production, remove the echo
        echo '<div class="alert error">Error loading units: ' . htmlspecialchars($e->getMessage()) . '</div>';
        $units = [];
    }
}

// Fetch sessions based on selected course unit and instructor (if instructor)
$sessions = [];
if ($selectedUnit) {
    $sql = "SELECT session_id, session_date, start_time, topic FROM class_sessions WHERE course_unit_id = ?";
    $params = [$selectedUnit];
    if ($instructor_id) {
        $sql .= " AND instructor_id = ?";
        $params[] = $instructor_id;
    }
    $sql .= " ORDER BY session_date DESC, start_time DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $sessions = $stmt->fetchAll();
}

// Get students for selected session
$students = [];
$existingAttendance = [];
if ($selectedSession) {
    // Get course unit and course from session
    $stmt = $pdo->prepare("
        SELECT cu.course_id, c.department_id
        FROM class_sessions cs
        JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
        JOIN courses c ON cu.course_id = c.course_id
        WHERE cs.session_id = ?
    ");
    $stmt->execute([$selectedSession]);
    $sessionInfo = $stmt->fetch();
    if ($sessionInfo) {
        // Get students enrolled in that course
        $stmt = $pdo->prepare("
            SELECT s.student_id, s.fullname, s.roll_number
            FROM students s
            JOIN student_course_enrollment e ON s.student_id = e.student_id
            WHERE e.course_id = ? AND e.status = 'active'
            ORDER BY s.fullname
        ");
        $stmt->execute([$sessionInfo['course_id']]);
        $students = $stmt->fetchAll();

        // Fetch existing attendance for this session and date
        $stmt = $pdo->prepare("SELECT student_id, status FROM attendance WHERE session_id = ? AND date = ?");
        $stmt->execute([$selectedSession, $selectedDate]);
        foreach ($stmt->fetchAll() as $row) {
            $existingAttendance[$row['student_id']] = $row['status'];
        }
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_attendance'])) {
    $date = $_POST['attendance_date'];
    $session_id = $_POST['session_id'];
    $statuses = $_POST['status'] ?? [];

    if (empty($date) || empty($session_id)) {
        $message = '<div class="alert error">Date and session are required.</div>';
    } else {
        // Verify session belongs to instructor if instructor
        if ($instructor_id) {
            $check = $pdo->prepare("SELECT session_id FROM class_sessions WHERE session_id = ? AND instructor_id = ?");
            $check->execute([$session_id, $instructor_id]);
            if (!$check->fetch()) {
                $message = '<div class="alert error">Unauthorized session.</div>';
            } else {
                // Proceed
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
                    $message = '<div class="alert error">Failed to save attendance: ' . $e->getMessage() . '</div>';
                }
            }
        } else {
            // Admin can mark any session
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("DELETE FROM attendance WHERE session_id = ? AND date = ?");
                $stmt->execute([$session_id, $date]);

                $insert = $pdo->prepare("INSERT INTO attendance (student_id, session_id, date, status, time) VALUES (?, ?, ?, ?, NOW())");
                foreach ($statuses as $student_id => $status) {
                    $insert->execute([$student_id, $session_id, $date, $status]);
                }
                $pdo->commit();
                $message = '<div class="alert success">Attendance saved successfully.</div>';
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = '<div class="alert error">Failed to save attendance: ' . $e->getMessage() . '</div>';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <style>
        /* Copy your existing styles here (sidebar, cards, etc.) */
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
        .back-link a {
            color: #1f6fd0;
            text-decoration: none;
            font-weight: 500;
        }
        .filter-card {
            background: white;
            border-radius: 2rem;
            padding: 1.5rem 2rem;
            box-shadow: 0 12px 30px -8px rgba(24, 64, 112, 0.15);
            margin-bottom: 2rem;
        }
        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            align-items: flex-end;
            margin-bottom: 1rem;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            min-width: 180px;
        }
        .filter-group label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #1e3e5c;
            margin-bottom: 0.4rem;
        }
        .filter-group select, .filter-group input {
            padding: 0.8rem 1.2rem;
            border: 1.5px solid #dbe5f0;
            border-radius: 60px;
            font-size: 1rem;
            outline: none;
            background: white;
        }
        .btn-primary {
            background: #1f6fd0;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 8px 18px rgba(26, 96, 186, 0.3);
            transition: 0.15s;
        }
        .btn-primary:hover {
            background: #195bb0;
        }
        .btn-secondary {
            background: #e3eefb;
            color: #1f4970;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .action-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        .table-card {
            background: white;
            border-radius: 2rem;
            padding: 1.5rem;
            box-shadow: 0 8px 22px rgba(22, 60, 100, 0.08);
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            text-align: left;
            padding: 1rem 0.8rem 0.8rem 0.8rem;
            color: #4b6e8c;
            font-weight: 600;
            border-bottom: 2px solid #cfe0f2;
        }
        td {
            padding: 1rem 0.8rem;
            border-bottom: 1px solid #e5effa;
            color: #1b3c5c;
        }
        .status-radio {
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }
        .status-radio label {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            cursor: pointer;
        }
        .alert {
            padding: 0.8rem 1.5rem;
            border-radius: 60px;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }
        .alert.success {
            background: #dff0d8;
            color: #1e5f23;
            border-left: 5px solid #2e7d32;
        }
        .alert.error {
            background: #fee9e7;
            color: #a42534;
            border-left: 5px solid #dc3545;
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
<div class="sidebar-overlay" id="sidebarOverlay"></div>
    <aside class="sidebar">
        <div class="welcome-card">
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'User'); ?></div>
        </div>
        <nav>
            <ul>
    <li><a href="main_dashboard.php"><i class="fa-solid fa-display fa-lg" style="color: rgb(255, 255, 255);"></i>Dashboard</a></li>
    <li><a href="user_settings.php"><i class="fa-solid fa-users fa-lg" style="color: rgb(8, 79, 204);"></i> User Management</a></li>
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
    <li><a href="department_management.php"><i class="fa-solid fa-building-columns fa-lg" style="color: rgb(255, 212, 59);"></i>Department Management</a></li>
     <li><a href="admin_link_users.php"><i class="fa-solid fa-link fa-lg" style="color: rgb(255, 212, 59);"></i>Link Users</a></li>
    <?php endif; ?>
    <li><a href="manage_students.php"><i class="fa-solid fa-users fa-lg" style="color: rgb(120, 222, 8);"></i> Student Management</a></li>
    <li><a href="mark_attendance.php"><i class="fa-solid fa-thumbtack fa-rotate-by fa-lg" style="color: rgb(242, 52, 8); --fa-rotate-angle: 65deg;"></i> Mark Attendance</a></li>
    <li><a href="attendance_report_advanced.php"><i class="fa-solid fa-clipboard fa-lg" style="color: rgb(255, 255, 255);"></i>Attendance Report</a></li>
    <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket fa-lg" style="color: rgb(242, 52, 8);"></i>Logout</a></li>
</ul>
        </nav>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1><i class="fa-solid fa-thumbtack fa-rotate-by fa-xl" style="color: rgb(242, 32, 6); --fa-rotate-angle: 65deg;"></i> Mark Attendance</h1>
            <div class="back-link"><a href="dashboard.php"><i class="fa-solid fa-circle-left fa-lg" style="color: rgb(6, 69, 242);"></i>Back to Dashboard</a></div>
        </div>

        <?php echo $message; ?>

        <!-- Filter and Session Selection -->
        <div class="filter-card">
            <form method="GET" action="mark_attendance.php">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="date">Date:</label>
                        <input type="date" name="date" id="date" value="<?php echo htmlspecialchars($selectedDate); ?>" required>
                    </div>
                    <div class="filter-group">
                        <label for="department">Department:</label>
                        <select name="department_id" id="department" onchange="this.form.submit()">
                            <option value="">-- Select Department --</option>
                            <?php foreach ($depts as $dept): ?>
                            <option value="<?php echo $dept['department_id']; ?>" <?php echo ($selectedDept == $dept['department_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($selectedDept): ?>
                    <div class="filter-group">
                        <label for="course">Course:</label>
                        <select name="course_id" id="course" onchange="this.form.submit()">
                            <option value="">-- Select Course --</option>
                            <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['course_id']; ?>" <?php echo ($selectedCourse == $course['course_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($course['name'] . ' (' . $course['code'] . ')'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <?php if ($selectedCourse): ?>
                    <div class="filter-group">
                        <label for="unit">Course Unit:</label>
                        <select name="course_unit_id" id="unit" onchange="this.form.submit()">
                            <option value="">-- Select Unit --</option>
                            <?php foreach ($units as $unit): ?>
                            <option value="<?php echo $unit['unit_id']; ?>" <?php echo ($selectedUnit == $unit['unit_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($unit['name'] . ' (' . $unit['code'] . ')'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <?php if ($selectedUnit): ?>
                    <div class="filter-group">
                        <label for="session">Session:</label>
                        <select name="session_id" id="session" required>
                            <option value="">-- Select Session --</option>
                            <?php foreach ($sessions as $session): ?>
                            <option value="<?php echo $session['session_id']; ?>" <?php echo ($selectedSession == $session['session_id']) ? 'selected' : ''; ?>>
                                <?php echo $session['session_date'] . ' ' . substr($session['start_time'],0,5) . ' - ' . htmlspecialchars($session['topic'] ?: 'No topic'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="filter-group">
                        <button type="submit" class="btn-primary">Load Students</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Attendance Marking Form (only if session selected) -->
        <?php if ($selectedSession && !empty($students)): ?>
        <form method="POST" action="mark_attendance.php">
            <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($selectedDate); ?>">
            <input type="hidden" name="session_id" value="<?php echo $selectedSession; ?>">

            <!-- Action Buttons -->
            <div class="action-bar">
                <button type="button" class="btn-primary" id="markAllPresent"><i class="fa-solid fa-square-check fa-lg" style="color: rgb(111, 213, 30);"></i>Mark All Present</button>
                <button type="button" class="btn-secondary" id="markAllAbsent"><i class="fa-solid fa-xmark fa-lg" style="color: rgb(242, 32, 6);"></i>Mark All Absent</button>
                <button type="submit" name="submit_attendance" class="btn-primary"><i class="fa-solid fa-floppy-disk fa-lg" style="color: rgb(6, 69, 242);"></i> Submit</button>
                <a href="dashboard.php" class="btn-secondary">← Back</a>
            </div>

            <!-- Students Table -->
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Roll No</th>
                            <th>Name</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): 
                            $defaultStatus = $existingAttendance[$student['student_id']] ?? 'absent';
                        ?>
                        <tr>
                            <td><?php echo $student['student_id']; ?></td>
                            <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                            <td><?php echo htmlspecialchars($student['fullname']); ?></td>
                            <td>
                                <div class="status-radio">
                                    <label>
                                        <input type="radio" name="status[<?php echo $student['student_id']; ?>]" value="present" <?php echo $defaultStatus == 'present' ? 'checked' : ''; ?>> Present
                                    </label>
                                    <label>
                                        <input type="radio" name="status[<?php echo $student['student_id']; ?>]" value="absent" <?php echo $defaultStatus == 'absent' ? 'checked' : ''; ?>> Absent
                                    </label>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>
        <?php elseif ($selectedSession && empty($students)): ?>
        <p>No students enrolled in this session.</p>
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
        document.getElementById('markAllPresent').addEventListener('click', function() {
            document.querySelectorAll('input[type="radio"][value="present"]').forEach(r => r.checked = true);
        });
        document.getElementById('markAllAbsent').addEventListener('click', function() {
            document.querySelectorAll('input[type="radio"][value="absent"]').forEach(r => r.checked = true);
        });

    </script>
</body>
</html>