<?php
// attendance_records.php - Display and filter attendance records
session_start();
require_once 'config.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get logged-in user's name
$fullname = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'Humble Emma';

// Fetch departments for filter dropdown
$deptStmt = $pdo->query("SELECT DISTINCT department FROM students WHERE department IS NOT NULL AND department != '' ORDER BY department");
$departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

// Build filter conditions
$conditions = [];
$params = [];

// Date filter
if (isset($_GET['filter'])) {
    // Specific date
    if (!empty($_GET['date'])) {
        $conditions[] = "a.date = :date";
        $params[':date'] = $_GET['date'];
    }
    // Today
    if (isset($_GET['today']) && $_GET['today'] == '1') {
        $conditions[] = "a.date = CURDATE()";
    }
    // Yesterday
    if (isset($_GET['yesterday']) && $_GET['yesterday'] == '1') {
        $conditions[] = "a.date = CURDATE() - INTERVAL 1 DAY";
    }
    // Department
    if (!empty($_GET['department'])) {
        $conditions[] = "s.department = :dept";
        $params[':dept'] = $_GET['department'];
    }
}

// Build SQL query
$sql = "SELECT a.id, a.student_id, s.fullname, s.department, a.date, a.time, a.status 
        FROM attendance a
        JOIN students s ON a.student_id = s.id";

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY a.date DESC, a.time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

$totalRecords = count($records);

// For GET parameters persistence in form
$selectedDate = $_GET['date'] ?? '';
$selectedDept = $_GET['department'] ?? '';
$todayChecked = isset($_GET['today']) && $_GET['today'] == '1';
$yesterdayChecked = isset($_GET['yesterday']) && $_GET['yesterday'] == '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Attendance Records</title>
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

        /* Sidebar (consistent with dashboard) */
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

        .sidebar .welcome-card p:first-child {
            font-size: 0.9rem;
            color: #9bb9da;
        }

        .sidebar .welcome-card .user-name {
            font-size: 1.4rem;
            font-weight: 600;
            color: white;
            margin-top: 0.3rem;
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

        /* Filter card */
        .filter-card {
            background: white;
            border-radius: 2rem;
            padding: 1.8rem 2rem;
            box-shadow: 0 12px 30px -8px rgba(24, 64, 112, 0.15);
            margin-bottom: 2rem;
        }

        .filter-row {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 1.5rem;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            min-width: 150px;
        }

        .filter-group label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #1e3e5c;
            margin-bottom: 0.4rem;
        }

        .filter-group input,
        .filter-group select {
            padding: 0.8rem 1.2rem;
            border: 1.5px solid #dbe5f0;
            border-radius: 60px;
            font-size: 1rem;
            outline: none;
            background: white;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            border-color: #1f6fd0;
            box-shadow: 0 6px 14px rgba(26, 96, 186, 0.15);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-left: 0.5rem;
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .checkbox-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #1f6fd0;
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

        .btn-secondary:hover {
            background: #cfe0f2;
        }

        .filter-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        /* Table card */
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

        .status-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 60px;
            font-weight: 500;
            font-size: 0.85rem;
        }

        .status-present {
            background: #dff0d8;
            color: #2e7d32;
        }

        .status-absent {
            background: #fee2e1;
            color: #c0392b;
        }

        .total-records {
            margin-top: 1.5rem;
            font-weight: 600;
            color: #1f4970;
            font-size: 1.1rem;
            text-align: right;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="welcome-card">
            <p>Welcome,</p>
            <div class="user-name"><?php echo htmlspecialchars($fullname); ?></div>
        </div>
        <nav>
            <ul>
                <li><a href="dashboard.php">📊 Dashboard</a></li>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                <li><a href="department_management.php">🏛️ Department Management</a></li>
                <?php endif; ?>
                <li><a href="manage_students.php">👥 Student Management</a></li>
                <li><a href="mark_attendance.php">📌 Mark Attendance</a></li>
                <li><a href="attendance_report_advanced.php">📈 Attendance Report</a></li>
                <li><a href="attendance_records.php" class="active">📋 Attendance Records</a></li>
                <li><a href="logout.php">🚪 Logout</a></li>
            </ul>
        </nav>
    </aside>

    <!-- Main content -->
    <main class="main-content">
        <div class="page-header">
            <h1>📋 Attendance Records</h1>
        </div>

        <!-- Filter Form -->
        <div class="filter-card">
            <form method="GET" action="attendance_records.php">
                <div class="filter-row">
                    <div class="filter-group">
                        <label>Date:</label>
                        <input type="date" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>">
                    </div>
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="checkbox" name="today" id="today" value="1" <?php echo $todayChecked ? 'checked' : ''; ?>>
                            <label for="today">Today</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" name="yesterday" id="yesterday" value="1" <?php echo $yesterdayChecked ? 'checked' : ''; ?>>
                            <label for="yesterday">Yesterday</label>
                        </div>
                    </div>
                    <div class="filter-group">
                        <label>Department:</label>
                        <select name="department">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo $selectedDept == $dept ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="filter-actions">
                    <button type="submit" name="filter" value="1" class="btn-primary">Filter</button>
                    <a href="attendance_records.php" class="btn-secondary">Clear</a>
                </div>
            </form>
        </div>

        <!-- Records Table -->
        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center; color:#7a9bc2;">No attendance records found.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($records as $record): ?>
                        <tr>
                            <td><?php echo $record['id']; ?></td>
                            <td><?php echo htmlspecialchars($record['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($record['fullname']); ?></td>
                            <td><?php echo htmlspecialchars($record['department'] ?: '-'); ?></td>
                            <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                            <td><?php echo date('h:i A', strtotime($record['time'] ?? '00:00:00')); ?></td>
                            <td>
                                <span class="status-badge <?php echo $record['status'] == 'present' ? 'status-present' : 'status-absent'; ?>">
                                    <?php echo ucfirst($record['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="total-records">Total Records: <?php echo $totalRecords; ?></div>
        </div>
    </main>
</body>
</html>