<?php
// student_attendance.php - Student's attendance records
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

// Get filter parameters
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');
$status = $_GET['status'] ?? '';

// Build query with filters
$query = "
    SELECT 
        a.date,
        a.time,
        a.status,
        cs.topic,
        cs.session_date,
        cu.name as unit_name,
        cu.code as unit_code,
        i.name as instructor_name
    FROM attendance a
    LEFT JOIN class_sessions cs ON a.session_id = cs.session_id
    LEFT JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
    LEFT JOIN instructors i ON cs.instructor_id = i.instructor_id
    WHERE a.student_id = ?
";
$params = [$student['student_id']];

if (!empty($month) && !empty($year)) {
    $query .= " AND MONTH(a.date) = ? AND YEAR(a.date) = ?";
    $params[] = $month;
    $params[] = $year;
}

if (!empty($status)) {
    $query .= " AND a.status = ?";
    $params[] = $status;
}

$query .= " ORDER BY a.date DESC, a.time DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$attendance = $stmt->fetchAll();

// Calculate statistics
$total = count($attendance);
$present = 0;
$absent = 0;
foreach ($attendance as $a) {
    if ($a['status'] == 'present') $present++;
    else $absent++;
}
$percentage = $total > 0 ? round(($present / $total) * 100, 2) : 0;

// Get available months for dropdown
$months = $pdo->prepare("
    SELECT DISTINCT MONTH(date) as month, YEAR(date) as year 
    FROM attendance 
    WHERE student_id = ? 
    ORDER BY year DESC, month DESC
");
$months->execute([$student['student_id']]);
$availableMonths = $months->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance · Student</title>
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
        }
        .sidebar nav ul li a:hover,
        .sidebar nav ul li a.active {
            background: #1e4970;
            color: white;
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
        .filter-section {
            background: white;
            border-radius: 1.5rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 22px rgba(22, 60, 100, 0.08);
        }
        .filter-form {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        .filter-group label {
            font-size: 0.9rem;
            color: #4b6e8c;
            margin-bottom: 0.3rem;
        }
        .filter-group select {
            padding: 0.6rem 1rem;
            border: 1.5px solid #dbe5f0;
            border-radius: 60px;
            font-size: 1rem;
            outline: none;
        }
        .btn-primary {
            background: #1f6fd0;
            color: white;
            border: none;
            padding: 0.6rem 2rem;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .stat-card h3 {
            font-size: 0.9rem;
            color: #6b8daf;
            margin-bottom: 0.5rem;
        }
        .stat-card .number {
            font-size: 2rem;
            font-weight: 700;
            color: #132b44;
        }
        .table-container {
            background: white;
            border-radius: 1.5rem;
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
            padding: 1rem 0.5rem;
            color: #4b6e8c;
            border-bottom: 2px solid #cfe0f2;
        }
        td {
            padding: 0.8rem 0.5rem;
            border-bottom: 1px solid #e5effa;
        }
        .badge-present {
            background: #dff0d8;
            color: #2e7d32;
            padding: 0.3rem 1rem;
            border-radius: 60px;
            font-size: 0.8rem;
        }
        .badge-absent {
            background: #fee2e1;
            color: #c0392b;
            padding: 0.3rem 1rem;
            border-radius: 60px;
            font-size: 0.8rem;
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
        <div class="page-header">
            <h1><i class="fa-solid fa-clipboard-user fa-fade fa-xl" style="color: rgb(120, 219, 20);"></i> My Attendance Records</h1>
        </div>

        <div class="filter-section">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Month/Year</label>
                    <select name="month">
                        <option value="">All Months</option>
                        <?php foreach (range(1, 12) as $m): ?>
                        <option value="<?= $m ?>" <?= $month == $m ? 'selected' : '' ?>>
                            <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Year</label>
                    <select name="year">
                        <option value="">All Years</option>
                        <?php foreach (range(date('Y'), date('Y')-2) as $y): ?>
                        <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All</option>
                        <option value="present" <?= $status == 'present' ? 'selected' : '' ?>>Present</option>
                        <option value="absent" <?= $status == 'absent' ? 'selected' : '' ?>>Absent</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary">Apply Filters</button>
                <a href="student_attendance.php" class="btn-primary" style="background: #6c757d;">Clear</a>
            </form>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Records</h3>
                <div class="number"><?= $total ?></div>
            </div>
            <div class="stat-card">
                <h3>Present</h3>
                <div class="number"><?= $present ?></div>
            </div>
            <div class="stat-card">
                <h3>Absent</h3>
                <div class="number"><?= $absent ?></div>
            </div>
            <div class="stat-card">
                <h3>Attendance %</h3>
                <div class="number"><?= $percentage ?>%</div>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Course Unit</th>
                        <th>Topic</th>
                        <th>Instructor</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendance)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #6c757d;">No attendance records found.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($attendance as $a): ?>
                        <tr>
                            <td><?= date('M d, Y', strtotime($a['date'])) ?></td>
                            <td><?= date('h:i A', strtotime($a['time'])) ?></td>
                            <td><?= htmlspecialchars($a['unit_name'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($a['topic'] ?: '—') ?></td>
                            <td><?= htmlspecialchars($a['instructor_name'] ?: '—') ?></td>
                            <td>
                                <span class="<?= $a['status'] == 'present' ? 'badge-present' : 'badge-absent' ?>">
                                    <?= ucfirst($a['status']) ?>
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