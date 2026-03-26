<?php
// stats_dashboard.php - main dashboard with attendance stats
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get logged-in user's fullname (default to username if not set)
$fullname = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'User';

// --- Fetch dashboard data ---

// 1. Total students count
$stmt = $pdo->query("SELECT COUNT(*) AS total FROM students");
$totalStudents = $stmt->fetch()['total'] ?? 0;

// 2. Present today (attendance for current date)
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) AS present FROM attendance WHERE date = ? AND status = 'present'");
$stmt->execute([$today]);
$presentToday = $stmt->fetch()['present'] ?? 0;

// 3. Absent today = total - present (or query absent count directly)
$stmt = $pdo->prepare("SELECT COUNT(*) AS absent FROM attendance WHERE date = ? AND status = 'absent'");
$stmt->execute([$today]);
$absentToday = $stmt->fetch()['absent'] ?? 0;
// Alternative if no absent records, compute as total - present
if ($absentToday == 0 && $totalStudents > 0) {
    $absentToday = $totalStudents - $presentToday;
}

// 4. Attendance trend for last 7 days (excluding today? include today? we'll use last 7 days including today)
$trendData = [];
$labels = [];
$percentages = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $displayDate = date('M-d', strtotime($date)); // e.g., Oct-20

    // count present on that day
    $stmt = $pdo->prepare("SELECT COUNT(*) AS present FROM attendance WHERE date = ? AND status = 'present'");
    $stmt->execute([$date]);
    $present = $stmt->fetch()['present'] ?? 0;

    $percentage = ($totalStudents > 0) ? round(($present / $totalStudents) * 100, 2) : 0;
    $trendData[] = ['date' => $displayDate, 'percentage' => $percentage];
}

// For the table, we need the last 6 days as shown in the template (Oct-20 to Oct-25). We'll use the last 6 days from trendData (excluding the most recent if needed). But template shows 6 rows. We'll just use last 6 days from the trend (skip the 7th if we have 7). Or we can show last 7. Let's show last 6 as per example.
$tableRows = array_slice($trendData, -6); // last 6 entries
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard · Attendance System</title>
    <!-- Google Font & styles -->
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

        /* ---------- SIDEBAR ---------- */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #132b44 0%, #0a1f30 100%);
            color: #e0edfa;
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 15px rgba(0,20,40,0.2);
        }

        .sidebar .welcome-card {
            background: rgba(255,255,255,0.08);
            border-radius: 2rem;
            padding: 1.5rem 1.2rem;
            text-align: center;
            margin-bottom: 2rem;
            border: 1px solid #3d5e7e;
        }

        .sidebar .welcome-card p:first-child {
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

        .sidebar nav ul li:last-child a:hover {
            background: #6b2e2e;
            color: white;
        }

        /* ---------- MAIN CONTENT ---------- */
        .main-content {
            flex: 1;
            padding: 2rem 2.5rem;
            overflow-y: auto;
        }

        /* header with date/time */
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
            letter-spacing: -0.02em;
        }

        .datetime-card {
            background: white;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            box-shadow: 0 6px 16px rgba(0,0,0,0.03);
            border: 1px solid #d2e2f5;
            text-align: center;
            line-height: 1.4;
        }

        .datetime-card .date {
            font-weight: 600;
            color: #1f4970;
        }

        .datetime-card .time {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1a3f60;
            letter-spacing: 2px;
        }

        /* stats cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1.5rem;
            margin: 2.5rem 0 3rem;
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
            transition: 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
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

        /* trend table */
        .trend-section {
            background: white;
            border-radius: 2rem;
            padding: 1.8rem;
            box-shadow: 0 8px 22px rgba(22, 60, 100, 0.08);
            margin-bottom: 2rem;
        }

        .trend-section h2 {
            font-size: 1.5rem;
            color: #132b44;
            margin-bottom: 1.5rem;
            border-left: 5px solid #3b7fc9;
            padding-left: 1rem;
        }

        .attendance-table {
            width: 100%;
            border-collapse: collapse;
        }

        .attendance-table th {
            text-align: left;
            padding: 1rem 0.5rem 0.8rem 0.5rem;
            color: #4b6e8c;
            font-weight: 600;
            border-bottom: 2px solid #cfe0f2;
        }

        .attendance-table td {
            padding: 0.9rem 0.5rem;
            border-bottom: 1px solid #e5effa;
            color: #1b3c5c;
        }

        .attendance-table td:last-child {
            font-weight: 600;
        }

        .legend {
            margin-top: 2rem;
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            background: #e9f2fc;
            border-radius: 3rem;
            padding: 1.2rem 2rem;
            align-items: center;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.95rem;
            color: #1d3e5a;
        }

        .legend-color {
            width: 20px;
            height: 20px;
            border-radius: 50%;
        }
        .legend-square { border-radius: 6px; }
        .legend-cross { font-size: 1.5rem; line-height: 1; color: #c0392b; }

        .blue-circle { background: #1f6fd0; }
        .green-square { background: #2e7d32; }
        .red-cross { color: #c0392b; font-weight: bold; }

        /* footer note (already included in legend) */
        .footer-note {
            margin-top: 2rem;
            text-align: center;
            color: #6b8daf;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <!-- SIDEBAR with welcome & navigation -->
    <aside class="sidebar">
        <div class="welcome-card">
            <p>Welcome,</p>
            <div class="user-name"><?php echo htmlspecialchars($fullname); ?></div>
        </div>
        <nav>
            <ul>
                <li><a href="main_dashboard.php" class="active">📊 Dashboard</a></li>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                <li><a href="department_management.php">🏛️ Department Management</a></li>
                <?php endif; ?>
                 <li><a href="manage_students.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage_students.php' ? 'active' : ''; ?>">👥 Student Management</a></li>
                <li><a href="mark_attendance.php">📌 Mark Attendance</a></li>
                <li><a href="attendance_report_advanced.php">📈 Attendance Report</a></li>
                <li><a href="logout.php">🚪 Logout</a></li>
            </ul>
        </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <!-- header with live date/time -->
        <div class="dashboard-header">
            <h1>Dashboard</h1>
            <div class="datetime-card">
                <div class="date" id="currentDate"></div>
                <div class="time" id="liveTime"></div>
            </div>
        </div>

        <!-- stats cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue-bg">👥</div>
                <div class="stat-content">
                    <h3>Total Students</h3>
                    <div class="number"><?php echo $totalStudents; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green-bg">✅</div>
                <div class="stat-content">
                    <h3>Present Today</h3>
                    <div class="number"><?php echo $presentToday; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red-bg">❌</div>
                <div class="stat-content">
                    <h3>Absent Today</h3>
                    <div class="number"><?php echo $absentToday; ?></div>
                </div>
            </div>
        </div>

        <!-- attendance trend table (last 7 days) -->
        <div class="trend-section">
            <h2>📊 Attendance Trend (Last 7 Days)</h2>
            <h3 style="font-weight:500; color:#1f4970; margin-bottom:1rem;">Daily Attendance Tracking</h3>
            <table class="attendance-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Students Present (%)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tableRows as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['date']); ?></td>
                        <td><?php echo number_format($row['percentage'], 2); ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Legend -->
        <div class="legend">
            <div class="legend-item">
                <span class="legend-color blue-circle"></span> Blue Circle: Total Students
            </div>
            <div class="legend-item">
                <span class="legend-color green-square legend-square"></span> Green Square: Present Today
            </div>
            <div class="legend-item">
                <span class="legend-cross">✘</span> Red Cross: Absent Today
            </div>
        </div>

        <div class="footer-note">
            Attendance System · Real-time stats
        </div>
    </main>

    <!-- JavaScript for live clock -->
    <script>
        function updateDateTime() {
            const now = new Date();
            const optionsDate = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const dateStr = now.toLocaleDateString('en-US', optionsDate);
            const timeStr = now.toLocaleTimeString('en-US', { hour12: true, hour: '2-digit', minute: '2-digit', second: '2-digit' });

            document.getElementById('currentDate').textContent = dateStr;
            document.getElementById('liveTime').textContent = timeStr;
        }
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>
</body>
</html>