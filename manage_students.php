<?php
// manage_students.php - Display and manage students (no role restriction)
session_start();
require_once 'config.php';

// Check if user is logged in (any logged-in user can manage students)
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'] ?? 'User';

// Fetch all students with department name
$sql = "SELECT 
            s.student_id, 
            s.fullname, 
            s.roll_number, 
            s.year, 
            s.email, 
            s.phone,
            s.class,
            d.name AS department_name
        FROM students s
        LEFT JOIN departments d ON s.department_id = d.department_id
        ORDER BY s.student_id DESC";
$stmt = $pdo->query($sql);
$students = $stmt->fetchAll();

// Handle delete success/error messages
$deleted = isset($_GET['deleted']) ? '<div class="alert success">Student deleted successfully.</div>' : '';
$error = isset($_GET['error']) ? '<div class="alert error">Failed to delete student.</div>' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students · Attendance System</title>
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
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        .page-header h1 {
            font-size: 2.2rem;
            color: #132b44;
        }
        .btn-primary {
            background: #1f6fd0;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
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
        .table-card {
            background: white;
            border-radius: 2rem;
            padding: 1.5rem;
            box-shadow: 0 12px 30px -8px rgba(24, 64, 112, 0.15);
            overflow-x: auto;
            margin-bottom: 2rem;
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
        .action-links a {
            margin-right: 1rem;
            text-decoration: none;
            font-weight: 500;
        }
        .edit-link {
            color: #1f6fd0;
        }
        .delete-link {
            color: #dc3545;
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
        .footer-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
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
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['fullname'] ?? $username); ?></div>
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

    <main class="main-content">
        <div class="page-header">
            <h1><i class="fa-solid fa-users fa-fade fa-xl" style="color: rgb(106, 217, 17);"></i> Manage Students</h1>
            <a href="add_student.php" class="btn-primary"><i class="fa-solid fa-plus fa-lg" style="color: rgb(255, 255, 255);"></i> Add Student</a>
        </div>

        <?php echo $deleted . $error; ?>

        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Roll No</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Year</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Class</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="9" style="text-align:center; color:#7a9bc2;">No students found.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo $student['student_id']; ?></td>
                            <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                            <td><?php echo htmlspecialchars($student['fullname']); ?></td>
                            <td><?php echo htmlspecialchars($student['department_name'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($student['year']); ?></td>
                            <td><?php echo htmlspecialchars($student['email'] ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($student['phone'] ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($student['class'] ?: '—'); ?></td>
                            <td class="action-links">
                                <a href="edit_student.php?student_id=<?php echo $student['student_id']; ?>" class="edit-link"><i class="fa-solid fa-pen-to-square fa-sm" style="color: rgb(255, 212, 59);"></i></a>
                                <a href="delete_student.php?student_id=<?php echo $student['student_id']; ?>" class="delete-link" onclick="return confirm('Are you sure you want to delete this student?');"><i class="fa-solid fa-trash-can fa-sm" style="color: rgb(242, 32, 6);"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="footer-buttons">
            <a href="main_dashboard.php" class="btn-secondary"><i class="fa-solid fa-circle-left fa-lg" style="color: rgb(6, 69, 242);"></i> Back to Dashboard</a>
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