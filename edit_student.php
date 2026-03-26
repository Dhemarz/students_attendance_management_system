<?php
// edit_student.php - Edit student details
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$student = null;

// Fetch departments for dropdown
$deptStmt = $pdo->query("SELECT department_id, name FROM departments ORDER BY name");
$departments = $deptStmt->fetchAll();

// Get student_id from URL
if (isset($_GET['student_id'])) {
    $student_id = intval($_GET['student_id']);
    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
    if (!$student) {
        $message = '<div class="alert error">Student not found.</div>';
    }
} else {
    header('Location: manage_students.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $student_id = intval($_POST['student_id']);
    $fullname = trim($_POST['fullname'] ?? '');
    $roll_number = trim($_POST['roll_number'] ?? '');
    $department_id = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;
    $year = trim($_POST['year'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $class = trim($_POST['class'] ?? '');

    if (empty($fullname) || empty($roll_number) || empty($year)) {
        $message = '<div class="alert error">Full name, roll number, and year are required.</div>';
    } else {
        // Check if roll number already exists for another student
        $check = $pdo->prepare("SELECT student_id FROM students WHERE roll_number = ? AND student_id != ?");
        $check->execute([$roll_number, $student_id]);
        if ($check->fetch()) {
            $message = '<div class="alert error">Roll number already exists for another student.</div>';
        } else {
            // If department_id provided, verify it exists
            if ($department_id) {
                $deptCheck = $pdo->prepare("SELECT department_id FROM departments WHERE department_id = ?");
                $deptCheck->execute([$department_id]);
                if (!$deptCheck->fetch()) {
                    $department_id = null;
                }
            }

            // Update student record (include all columns except auto-increment primary key)
            $stmt = $pdo->prepare("UPDATE students SET fullname = ?, roll_number = ?, department_id = ?, year = ?, email = ?, phone = ?, class = ? WHERE student_id = ?");
            if ($stmt->execute([$fullname, $roll_number, $department_id, $year, $email, $phone, $class, $student_id])) {
                $message = '<div class="alert success">Student updated successfully.</div>';
                // Refresh student data
                $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
                $stmt->execute([$student_id]);
                $student = $stmt->fetch();
            } else {
                $message = '<div class="alert error">Failed to update student.</div>';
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
    <title>Edit Student · Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter',sans-serif; }
        body { background:#f0f5fd; display:flex; min-height:100vh; }
        .sidebar {
            width:280px; background:#132b44; color:white; padding:2rem 1.5rem;
            background: linear-gradient(180deg, #132b44 0%, #0a1f30 100%);
        }
        .sidebar .welcome-card {
            background:rgba(255,255,255,0.08); border-radius:2rem; padding:1.5rem 1.2rem; margin-bottom:2rem;
        }
        .sidebar .welcome-card .user-name { font-size:1.4rem; font-weight:600; color:white; margin-top:0.3rem; }
        .sidebar nav ul { list-style:none; }
        .sidebar nav ul li { margin-bottom:0.8rem; }
        .sidebar nav ul li a {
            display:flex; align-items:center; gap:1rem; padding:0.9rem 1.2rem; border-radius:50px;
            color:#cbdbe9; text-decoration:none; font-weight:500; transition:0.2s;
        }
        .sidebar nav ul li a:hover, .sidebar nav ul li a.active { background:#1e4970; color:white; }
        .sidebar nav ul li:last-child { margin-top:2rem; border-top:1px solid #2d4b68; padding-top:1rem; }
        .sidebar nav ul li:last-child a { color:#f9a8a8; }
        .main-content { flex:1; padding:2rem 2.5rem; overflow-y:auto; }
        .page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; }
        .page-header h1 { font-size:2.2rem; color:#132b44; }
        .back-link a { color:#1f6fd0; text-decoration:none; font-weight:500; }
        .form-card {
            background:white; border-radius:2rem; padding:2rem; box-shadow:0 12px 30px -8px rgba(24,64,112,0.15);
            margin-bottom:2rem;
        }
        .form-row {
            display:grid; grid-template-columns:repeat(auto-fit, minmax(240px,1fr)); gap:1.5rem; margin-bottom:1.5rem;
        }
        .field { display:flex; flex-direction:column; }
        .field label {
            font-weight:600; font-size:0.9rem; color:#1e3e5c; margin-bottom:0.4rem;
        }
        .field input, .field select {
            padding:0.8rem 1.2rem; border:1.5px solid #dbe5f0; border-radius:60px; font-size:1rem;
            outline:none; background:white;
        }
        .field input:focus, .field select:focus { border-color:#1f6fd0; box-shadow:0 6px 14px rgba(26,96,186,0.15); }
        .btn-primary {
            background:#1f6fd0; color:white; border:none; padding:0.9rem 2.5rem; border-radius:60px;
            font-weight:600; font-size:1.1rem; cursor:pointer; box-shadow:0 8px 18px rgba(26,96,186,0.3);
            transition:0.15s;
        }
        .btn-primary:hover { background:#195bb0; }
        .alert {
            padding:0.8rem 1.5rem; border-radius:60px; margin-bottom:1.5rem; font-weight:500;
        }
        .alert.success { background:#dff0d8; color:#1e5f23; border-left:5px solid #2e7d32; }
        .alert.error { background:#fee9e7; color:#a42534; border-left:5px solid #dc3545; }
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
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'User'); ?></div>
        </div>
        <nav>
            <ul>
    <li><a href="main_dashboard.php"><i class="fa-solid fa-display fa-lg" style="color: rgb(255, 255, 255);"></i>Dashboard</a></li>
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
            <h1><i class="fa-solid fa-pen-to-square fa-fade fa-xl" style="color: rgb(255, 212, 59);"></i> Edit Student</h1>
            <div class="back-link"><a href="manage_students.php"><i class="fa-solid fa-circle-left fa-lg" style="color: rgb(6, 69, 242);"></i> Back to Manage Students</a></div>
        </div>

        <?php echo $message; ?>

        <?php if ($student): ?>
        <div class="form-card">
            <form method="POST" action="edit_student.php?student_id=<?php echo $student['student_id']; ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="student_id" value="<?php echo $student['student_id']; ?>">
                <div class="form-row">
                    <div class="field">
                        <label>Full Name *</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($student['fullname']); ?>" required>
                    </div>
                    <div class="field">
                        <label>Roll Number *</label>
                        <input type="text" name="roll_number" value="<?php echo htmlspecialchars($student['roll_number']); ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>Department</label>
                        <select name="department_id">
                            <option value="">-- No Department --</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['department_id']; ?>" <?php echo ($student['department_id'] == $dept['department_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Year *</label>
                        <select name="year" required>
                            <option value="1" <?php echo ($student['year'] == '1') ? 'selected' : ''; ?>>1st Year</option>
                            <option value="2" <?php echo ($student['year'] == '2') ? 'selected' : ''; ?>>2nd Year</option>
                            <option value="3" <?php echo ($student['year'] == '3') ? 'selected' : ''; ?>>3rd Year</option>
                            <option value="4" <?php echo ($student['year'] == '4') ? 'selected' : ''; ?>>4th Year</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>">
                    </div>
                    <div class="field">
                        <label>Phone</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>Class</label>
                        <input type="text" name="class" value="<?php echo htmlspecialchars($student['class']); ?>">
                    </div>
                </div>
                <button type="submit" class="btn-primary">Update Student</button>
            </form>
        </div>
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
    </script>
</body>
</html>