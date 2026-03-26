<?php
// student_dashboard.php - Complete corrected version
session_start();
require_once 'config.php';

// Check login and role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$student = null;

// First try to find student by user_id
$stmt = $pdo->prepare("SELECT * FROM students WHERE user_id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

// If not found by user_id, show error with options
if (!$student) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Student Record Missing</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter&display=swap" rel="stylesheet">
        <style>
            body {
                font-family: 'Inter', sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .card {
                background: white;
                border-radius: 20px;
                padding: 40px;
                max-width: 600px;
                box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            }
            h1 {
                color: #dc3545;
                margin-bottom: 20px;
            }
            p {
                color: #666;
                line-height: 1.6;
                margin-bottom: 15px;
            }
            .btn {
                display: inline-block;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 12px 24px;
                border-radius: 50px;
                text-decoration: none;
                margin: 10px;
                font-weight: 600;
                transition: 0.2s;
            }
            .btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
            }
            .btn-secondary {
                background: #6c757d;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
            }
            th, td {
                padding: 8px;
                text-align: left;
                border-bottom: 1px solid #ddd;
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
        <div class="card">
            <h1><i class="fa-solid fa-triangle-exclamation fa-fade fa-xl" style="color: rgb(252, 234, 0);"></i> Student Record Not Found</h1>
            <p>Your user account is registered but not linked to a student record. Please contact the administrator.</p>
            
            <p><strong>Your User Information:</strong></p>
            <table>
                <tr><th>User ID:</th><td><?php echo $user_id; ?></td></tr>
                <tr><th>Username:</th><td><?php echo htmlspecialchars($_SESSION['username']); ?></td></tr>
                <tr><th>Name:</th><td><?php echo htmlspecialchars($_SESSION['fullname']); ?></td></tr>
            </table>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="logout.php" class="btn btn-secondary">Logout</a>
                <a href="student_dashboard.php" class="btn">Guest Student</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Get student details with department name
$deptStmt = $pdo->prepare("
    SELECT d.name as department_name 
    FROM departments d 
    WHERE d.department_id = ?
");
$deptStmt->execute([$student['department_id']]);
$department = $deptStmt->fetch();

// Fetch enrolled courses with correct column names
$courses = $pdo->prepare("
    SELECT 
        c.course_id,
        c.name AS course_name,
        c.code AS course_code,
        d.name AS department_name
    FROM student_course_enrollment e
    JOIN courses c ON e.course_id = c.course_id
    LEFT JOIN departments d ON c.department_id = d.department_id
    WHERE e.student_id = ? AND e.status = 'active'
");
$courses->execute([$student['student_id']]);
$enrolledCourses = $courses->fetchAll();

// Fetch attendance summary
$attendance = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
        COUNT(*) as total_count
    FROM attendance 
    WHERE student_id = ?
");
$attendance->execute([$student['student_id']]);
$attData = $attendance->fetch();
$present = $attData['present_count'] ?? 0;
$total = $attData['total_count'] ?? 0;
$percentage = $total > 0 ? round(($present / $total) * 100, 2) : 0;

// Fetch upcoming class sessions (next 5) with correct column names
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
        i.name AS instructor_name
    FROM class_sessions cs
    JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
    LEFT JOIN instructors i ON cs.instructor_id = i.instructor_id
    JOIN student_course_enrollment e ON cu.course_id = e.course_id
    WHERE e.student_id = ? 
        AND cs.session_date >= CURDATE()
        AND e.status = 'active'
    ORDER BY cs.session_date, cs.start_time
    LIMIT 5
");
$sessions->execute([$student['student_id']]);
$upcomingSessions = $sessions->fetchAll();

// Fetch recent attendance records - FIXED: properly define and execute the query
$recentStmt = $pdo->prepare("
    SELECT 
        a.date,
        a.time,
        a.status,
        cs.topic,
        cu.name AS unit_name
    FROM attendance a
    LEFT JOIN class_sessions cs ON a.session_id = cs.session_id
    LEFT JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
    WHERE a.student_id = ?
    ORDER BY a.date DESC, a.time DESC
    LIMIT 10
");
$recentStmt->execute([$student['student_id']]);
$recentRecords = $recentStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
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
            margin-top: 0.3rem;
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
        .stat-content .percentage {
            font-size: 0.9rem;
            color: #28a745;
        }
        .section-card {
            background: white;
            border-radius: 1.5rem;
            padding: 1.5rem;
            box-shadow: 0 8px 22px rgba(22, 60, 100, 0.08);
            margin-bottom: 2rem;
        }
        .section-title {
            font-size: 1.3rem;
            color: #132b44;
            margin-bottom: 1.5rem;
            border-left: 5px solid #667eea;
            padding-left: 1rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            text-align: left;
            padding: 0.8rem;
            color: #4b6e8c;
            font-weight: 600;
            border-bottom: 2px solid #cfe0f2;
        }
        td {
            padding: 0.8rem;
            border-bottom: 1px solid #e5effa;
            color: #1b3c5c;
        }
        .badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 60px;
            font-weight: 500;
            font-size: 0.8rem;
        }
        .badge-present {
            background: #dff0d8;
            color: #2e7d32;
        }
        .badge-absent {
            background: #fee2e1;
            color: #c0392b;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .info-item {
            background: #f8f9fa;
            padding: 1rem;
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
        .no-data {
            text-align: center;
            color: #6c757d;
            padding: 2rem;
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
            <div class="user-name"><?php echo htmlspecialchars($student['fullname']); ?></div>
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
        <div class="dashboard-header">
            <h1><i class="fa-solid fa-user-graduate fa-fade fa-xl" style="color: rgb(0, 205, 7);"></i> Student Dashboard</h1>
            <div class="date-time">
                <div class="date" id="currentDate"></div>
                <div class="time" id="liveTime"></div>
            </div>
        </div>

        <!-- Student Info -->
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Roll Number</div>
                <div class="info-value"><?php echo htmlspecialchars($student['roll_number']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Department</div>
                <div class="info-value"><?php echo htmlspecialchars($department['department_name'] ?? 'Not Assigned'); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Year</div>
                <div class="info-value"><?php 
                    $year = $student['year'];
                    echo $year . ($year == '1' ? 'st' : ($year == '2' ? 'nd' : ($year == '3' ? 'rd' : 'th'))) . ' Year';
                ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Email</div>
                <div class="info-value"><?php echo htmlspecialchars($student['email'] ?: 'Not provided'); ?></div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fa-solid fa-book-skull fa-lg" style="color: rgb(10, 29, 236);"></i></div>
                <div class="stat-content">
                    <h3>Enrolled Courses</h3>
                    <div class="number"><?php echo count($enrolledCourses); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fa-solid fa-calendar-check fa-lg" style="color: rgb(0, 205, 7);"></i></div>
                <div class="stat-content">
                    <h3>Present</h3>
                    <div class="number"><?php echo $present; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple"><i class="fa-solid fa-user-clock fa-lg" style="color: rgb(37, 35, 35);"></i></div>
                <div class="stat-content">
                    <h3>Attendance Rate</h3>
                    <div class="number"><?php echo $percentage; ?>%</div>
                    <div class="percentage">(<?php echo $present; ?>/<?php echo $total; ?> sessions)</div>
                </div>
            </div>
        </div>

        <!-- Enrolled Courses -->
        <div class="section-card">
            <h2 class="section-title"><i class="fa-solid fa-address-book fa-lg" style="color: rgb(141, 46, 46);"></i> My Courses</h2>
            <?php if (empty($enrolledCourses)): ?>
                <p class="no-data">You are not enrolled in any courses yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Department</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrolledCourses as $course): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($course['course_code']); ?></strong></td>
                            <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                            <td><?php echo htmlspecialchars($course['department_name'] ?? '—'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Upcoming Sessions -->
        <div class="section-card">
            <h2 class="section-title"><i class="fa-solid fa-person-chalkboard fa-lg" style="color: rgb(255, 212, 59);"></i> Upcoming Class Sessions</h2>
            <?php if (empty($upcomingSessions)): ?>
                <p class="no-data">No upcoming sessions scheduled.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Course Unit</th>
                            <th>Topic</th>
                            <th>Instructor</th>
                            <th>Room</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($upcomingSessions as $session): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($session['session_date'])); ?></td>
                            <td><?php echo substr($session['start_time'], 0, 5); ?> - <?php echo substr($session['end_time'], 0, 5); ?></td>
                            <td><?php echo htmlspecialchars($session['unit_name']); ?></td>
                            <td><?php echo htmlspecialchars($session['topic'] ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($session['instructor_name'] ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($session['room'] ?: '—'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Recent Attendance -->
        <div class="section-card">
            <h2 class="section-title"><i class="fa-solid fa-clipboard-user fa-lg" style="color: rgb(83, 211, 16);"></i> Recent Attendance</h2>
            <?php if (empty($recentRecords)): ?>
                <p class="no-data">No attendance records found.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Course Unit</th>
                            <th>Topic</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRecords as $record): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                            <td><?php echo date('h:i A', strtotime($record['time'])); ?></td>
                            <td><?php echo htmlspecialchars($record['unit_name'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($record['topic'] ?: '—'); ?></td>
                            <td>
                                <span class="badge <?php echo $record['status'] == 'present' ? 'badge-present' : 'badge-absent'; ?>">
                                    <?php echo ucfirst($record['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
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