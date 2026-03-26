<?php
// main_dashboard.php - Main dashboard with attendance stats and trends
session_start();
require_once 'config.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get logged-in user's fullname
$fullname = $_SESSION['fullname'] ?? $_SESSION['username'] ?? '';

// --- Fetch dashboard data ---

// 1. Total students count
$stmt = $pdo->query("SELECT COUNT(*) AS total FROM students");
$totalStudents = $stmt->fetch()['total'] ?? 0;

// 2. Present today
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) AS present FROM attendance WHERE date = ? AND status = 'present'");
$stmt->execute([$today]);
$presentToday = $stmt->fetch()['present'] ?? 0;

// 3. Absent today = total - present (or count absent directly)
$stmt = $pdo->prepare("SELECT COUNT(*) AS absent FROM attendance WHERE date = ? AND status = 'absent'");
$stmt->execute([$today]);
$absentToday = $stmt->fetch()['absent'] ?? 0;
// If no absent records, compute as difference
if ($absentToday == 0 && $totalStudents > 0) {
    $absentToday = $totalStudents - $presentToday;
}

// 4. Attendance trend for last 7 days (including today)
$trendLabels = [];
$trendPercentages = [];
$trendDates = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $displayDate = date('M d', strtotime($date)); // e.g., Oct 25
    $trendLabels[] = $displayDate;
    $trendDates[] = $date;

    // Count present on that day
    $stmt = $pdo->prepare("SELECT COUNT(*) AS present FROM attendance WHERE date = ? AND status = 'present'");
    $stmt->execute([$date]);
    $present = $stmt->fetch()['present'] ?? 0;

    $percentage = ($totalStudents > 0) ? round(($present / $totalStudents) * 100, 1) : 0;
    $trendPercentages[] = $percentage;
}

// The template shows 6 dates (Oct 25-30). We'll use the last 6 from our 7-day trend.
// For display, we'll show all 7 but we can slice if needed.
$displayLabels = array_slice($trendLabels, -6);
$displayPercentages = array_slice($trendPercentages, -6);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard · Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Sidebar */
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
            border: 1px solid #3d5e7e;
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
            word-break: break-word;
        }

        .sidebar nav {
            flex: 1;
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

        /* Main content */
        .main-content {
            flex: 1;
            padding: 2rem 2.5rem;
            overflow-y: auto;
        }

        /* Header with date/time */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 2rem;
        }

        .dashboard-header h1 {
            font-size: 2.2rem;
            font-weight: 600;
            color: #132b44;
        }

        .datetime-card {
            background: white;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            box-shadow: 0 6px 16px rgba(0,0,0,0.03);
            border: 1px solid #d2e2f5;
            text-align: center;
        }

        .datetime-card .date {
            font-weight: 600;
            color: #1f4970;
            font-size: 1rem;
        }

        .datetime-card .time {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1a3f60;
            letter-spacing: 2px;
        }

        /* Stats cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0 3rem;
        }

        .stat-card {
            background: white;
            border-radius: 2rem;
            padding: 1.8rem 1.2rem;
            box-shadow: 0 12px 30px -8px rgba(24, 64, 112, 0.15);
            border: 1px solid #d0e2f5;
            display: flex;
            align-items: center;
            gap: 1.2rem;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .blue-bg { background: #e1edff; color: #1f6fd0; }
        .green-bg { background: #dff0d8; color: #2e7d32; }
        .red-bg { background: #fee2e1; color: #c0392b; }

        .stat-content h3 {
            font-size: 1rem;
            font-weight: 500;
            color: #4a6d8c;
            margin-bottom: 0.2rem;
        }

        .stat-content .number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #132b44;
            line-height: 1;
        }

        /* Trend section */
        .trend-section {
            background: white;
            border-radius: 2rem;
            padding: 1.8rem;
            box-shadow: 0 8px 22px rgba(22, 60, 100, 0.08);
            margin-bottom: 2rem;
        }

        .trend-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .trend-header h2 {
            font-size: 1.5rem;
            color: #132b44;
            border-left: 5px solid #3b7fc9;
            padding-left: 1rem;
        }

        .trend-header .percentage-badge {
            background: #e3eefb;
            padding: 0.5rem 1.5rem;
            border-radius: 60px;
            font-weight: 600;
            color: #1f4970;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 2rem 0 1rem;
        }

        .date-labels {
            display: flex;
            justify-content: space-between;
            color: #6b8daf;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }

        .footer-time {
            text-align: right;
            font-size: 1.2rem;
            font-weight: 600;
            color: #1f4970;
            margin-top: 1rem;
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
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="welcome-card">
            <p>Welcome,</p>
            <div class="user-name"><?php echo htmlspecialchars($fullname); ?></div>
        </div>
        <nav>
            <ul>
    <li><a href="main_dashboard.php"><i class="fa-solid fa-display fa-lg" style="color: rgb(255, 255, 255);"></i>Dashboard</a></li>
    <li><a href="user_settings.php"><i class="fa-solid fa-users fa-lg" style="color: rgb(8, 79, 204);"></i> User Management</a></li>
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
    <li><a href="department_management.php"><i class="fa-solid fa-building-columns fa-lg" style="color: rgb(255, 212, 59);"></i>Department Management</a></li>
    <li><a href="admin_link_users.php"><i class="fa-solid fa-link fa-lg" style="color: rgb(255, 212, 59);"></i>Link Users</a></li>
    <?php endif; ?>
    <li><a href="manage_students.php"><i class="fa-solid fa-users fa-lg" style="color: rgb(120, 222, 8);"></i>Student Management</a></li>
    <li><a href="mark_attendance.php"><i class="fa-solid fa-thumbtack fa-rotate-by fa-lg" style="color: rgb(242, 52, 8); --fa-rotate-angle: 65deg;"></i>Mark Attendance</a></li>
    <li><a href="attendance_report_advanced.php"><i class="fa-solid fa-clipboard fa-lg" style="color: rgb(255, 255, 255);"></i>Attendance Report</a></li>
    <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket fa-lg" style="color: rgb(242, 52, 8);"></i>Logout</a></li>
</ul>
        </nav>
    </aside>

    <!-- Main content -->
    <main class="main-content">
        <div class="dashboard-header">
            <h1>Admin Dashboard</h1>
            <div class="datetime-card">
                <div class="date" id="currentDate"></div>
                <div class="time" id="liveTime"></div>
            </div>
        </div>

        <!-- Stats cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue-bg"><i class="fa-solid fa-users fa-sm" style="color: rgb(51, 86, 234);"></i></div>
                <div class="stat-content">
                    <h3>Total Students</h3>
                    <div class="number"><?php echo $totalStudents; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green-bg"><i class="fa-regular fa-circle-check fa-lg" style="color: rgb(111, 213, 30);"></i></div>
                <div class="stat-content">
                    <h3>Present Today</h3>
                    <div class="number"><?php echo $presentToday; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red-bg"><i class="fa-regular fa-circle-xmark fa-lg" style="color: rgb(242, 52, 8);"></i></div>
                <div class="stat-content">
                    <h3>Absent Today</h3>
                    <div class="number"><?php echo $absentToday; ?></div>
                </div>
            </div>
        </div>

        <!-- Attendance Trend -->
        <div class="trend-section">
            <div class="trend-header">
                <h2><i class="fa-solid fa-user-graduate fa-fade fa-xl" style="color: rgb(30, 58, 213);"></i>Attendance Trend (Last 7 Days)</h2>
                <div class="percentage-badge">Daily Attendance Tracking</div>
            </div>

            <!-- Chart.js bar chart -->
            <div class="chart-container">
                <canvas id="attendanceChart"></canvas>
            </div>

            <!-- Date labels below chart -->
            <div class="date-labels">
                <?php foreach ($displayLabels as $label): ?>
                    <span><?php echo $label; ?></span>
                <?php endforeach; ?>
            </div>

            <!-- Footer time -->
            <div class="footer-time" id="footerTime"></div>
        </div>
    </main>

    <script>
        // Live clock update
        function updateDateTime() {
            const now = new Date();
            const optionsDate = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const dateStr = now.toLocaleDateString('en-US', optionsDate);
            const timeStr = now.toLocaleTimeString('en-US', { hour12: true, hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const timeStrShort = now.toLocaleTimeString('en-US', { hour12: true, hour: '2-digit', minute: '2-digit', second: '2-digit' });

            document.getElementById('currentDate').textContent = dateStr;
            document.getElementById('liveTime').textContent = timeStr;
            document.getElementById('footerTime').textContent = timeStrShort;
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);

        // Chart data from PHP
        const labels = <?php echo json_encode($displayLabels); ?>;
        const percentages = <?php echo json_encode($displayPercentages); ?>;

        // Create bar chart
        const ctx = document.getElementById('attendanceChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Attendance %',
                    data: percentages,
                    backgroundColor: 'rgba(31, 111, 208, 0.7)',
                    borderColor: '#1f6fd0',
                    borderWidth: 1,
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => `${ctx.raw}%` } }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: '#e5effa' },
                        title: { display: true, text: 'Percentage (%)' }
                    }
                }
            }
        });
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