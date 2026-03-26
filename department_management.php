<?php
// department_management.php - Admin panel for departments, courses, etc.
session_start();
require_once 'config.php';
require_once 'access_control.php';
requireAdmin(); // This will block non-admins
// Only admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$activeTab = $_GET['tab'] ?? 'departments';

// Handle POST actions (add, edit, delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $tab = $_POST['tab'] ?? $activeTab;

    try {
        if ($action == 'add_department') {
            $name = trim($_POST['name']);
            $code = trim($_POST['code']);
            $desc = trim($_POST['description']);
            $stmt = $pdo->prepare("INSERT INTO departments (name, code, description) VALUES (?, ?, ?)");
            $stmt->execute([$name, $code, $desc]);
            $message = '<div class="alert success">Department added successfully.</div>';
        } elseif ($action == 'edit_department') {
            $id = $_POST['id'];
            $name = trim($_POST['name']);
            $code = trim($_POST['code']);
            $desc = trim($_POST['description']);
            $stmt = $pdo->prepare("UPDATE departments SET name = ?, code = ?, description = ? WHERE department_id = ?");
            $stmt->execute([$name, $code, $desc, $id]);
            $message = '<div class="alert success">Department updated successfully.</div>';
        } elseif ($action == 'delete_department') {
            $id = $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM departments WHERE department_id = ?");
            $stmt->execute([$id]);
            $message = '<div class="alert success">Department deleted successfully.</div>';
        } elseif ($action == 'add_course') {
            $name = trim($_POST['name']);
            $code = trim($_POST['code']);
            $dept_id = $_POST['department_id'];
            $duration = $_POST['duration_years'] ?? 4;
            $desc = trim($_POST['description']);
            $stmt = $pdo->prepare("INSERT INTO courses (name, code, department_id, duration_years, description) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $code, $dept_id, $duration, $desc]);
            $message = '<div class="alert success">Course added successfully.</div>';
        } elseif ($action == 'edit_course') {
            $id = $_POST['id'];
            $name = trim($_POST['name']);
            $code = trim($_POST['code']);
            $dept_id = $_POST['department_id'];
            $duration = $_POST['duration_years'];
            $desc = trim($_POST['description']);
            $stmt = $pdo->prepare("UPDATE courses SET name = ?, code = ?, department_id = ?, duration_years = ?, description = ? WHERE course_id = ?");
            $stmt->execute([$name, $code, $dept_id, $duration, $desc, $id]);
            $message = '<div class="alert success">Course updated successfully.</div>';
        } elseif ($action == 'delete_course') {
            $id = $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM courses WHERE course_id = ?");
            $stmt->execute([$id]);
            $message = '<div class="alert success">Course deleted successfully.</div>';
        } elseif ($action == 'add_unit') {
            $name = trim($_POST['name']);
            $code = trim($_POST['code']);
            $course_id = $_POST['course_id'];
            $credits = $_POST['credits'] ?? 3;
            $semester = $_POST['semester'] ?? 1;
            $year = $_POST['year'] ?? 1;
            $desc = trim($_POST['description']);
            $stmt = $pdo->prepare("INSERT INTO course_units (name, code, course_id, credits, semester, year, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $code, $course_id, $credits, $semester, $year, $desc]);
            $message = '<div class="alert success">Course unit added successfully.</div>';
        } elseif ($action == 'edit_unit') {
            $id = $_POST['id'];
            $name = trim($_POST['name']);
            $code = trim($_POST['code']);
            $course_id = $_POST['course_id'];
            $credits = $_POST['credits'];
            $semester = $_POST['semester'];
            $year = $_POST['year'];
            $desc = trim($_POST['description']);
            $stmt = $pdo->prepare("UPDATE course_units SET name = ?, code = ?, course_id = ?, credits = ?, semester = ?, year = ?, description = ? WHERE course_unit_id = ?");
            $stmt->execute([$name, $code, $course_id, $credits, $semester, $year, $desc, $id]);
            $message = '<div class="alert success">Course unit updated successfully.</div>';
        } elseif ($action == 'delete_unit') {
            $id = $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM course_units WHERE course_unit_id = ?");
            $stmt->execute([$id]);
            $message = '<div class="alert success">Course unit deleted successfully.</div>';
        } elseif ($action == 'add_instructor') {
            $name = trim($_POST['name']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $dept_id = $_POST['department_id'] ?: null;
            $hire_date = $_POST['hire_date'] ?: null;
            $stmt = $pdo->prepare("INSERT INTO instructors (name, email, phone, department_id, hire_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone, $dept_id, $hire_date]);
            $message = '<div class="alert success">Instructor added successfully.</div>';
        } elseif ($action == 'edit_instructor') {
            $id = $_POST['id'];
            $name = trim($_POST['name']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $dept_id = $_POST['department_id'] ?: null;
            $hire_date = $_POST['hire_date'] ?: null;
            $stmt = $pdo->prepare("UPDATE instructors SET name = ?, email = ?, phone = ?, department_id = ?, hire_date = ? WHERE instructor_id = ?");
            $stmt->execute([$name, $email, $phone, $dept_id, $hire_date, $id]);
            $message = '<div class="alert success">Instructor updated successfully.</div>';
        } elseif ($action == 'delete_instructor') {
            $id = $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM instructors WHERE instructor_id = ?");
            $stmt->execute([$id]);
            $message = '<div class="alert success">Instructor deleted successfully.</div>';
        } elseif ($action == 'assign_instructor') {
            $unit_id = $_POST['unit_id'];
            $instructor_id = $_POST['instructor_id'];
            // Check if already assigned
            $check = $pdo->prepare("SELECT * FROM course_unit_instructors WHERE course_unit_id = ? AND instructor_id = ?");
            $check->execute([$unit_id, $instructor_id]);
            if (!$check->fetch()) {
                $stmt = $pdo->prepare("INSERT INTO course_unit_instructors (course_unit_id, instructor_id) VALUES (?, ?)");
                $stmt->execute([$unit_id, $instructor_id]);
                $message = '<div class="alert success">Instructor assigned to unit.</div>';
            } else {
                $message = '<div class="alert error">Already assigned.</div>';
            }
        } elseif ($action == 'remove_instructor') {
            $unit_id = $_POST['unit_id'];
            $instructor_id = $_POST['instructor_id'];
            $stmt = $pdo->prepare("DELETE FROM course_unit_instructors WHERE course_unit_id = ? AND instructor_id = ?");
            $stmt->execute([$unit_id, $instructor_id]);
            $message = '<div class="alert success">Instructor removed from unit.</div>';
        } elseif ($action == 'add_session') {
            $unit_id = $_POST['unit_id'];
            $instructor_id = $_POST['instructor_id'] ?: null;
            $session_date = $_POST['session_date'];
            $start_time = $_POST['start_time'];
            $end_time = $_POST['end_time'];
            $topic = trim($_POST['topic']);
            $room = trim($_POST['room']);
            $stmt = $pdo->prepare("INSERT INTO class_sessions (course_unit_id, instructor_id, session_date, start_time, end_time, topic, room) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$unit_id, $instructor_id, $session_date, $start_time, $end_time, $topic, $room]);
            $message = '<div class="alert success">Class session added successfully.</div>';
        } elseif ($action == 'edit_session') {
            $id = $_POST['id'];
            $unit_id = $_POST['unit_id'];
            $instructor_id = $_POST['instructor_id'] ?: null;
            $session_date = $_POST['session_date'];
            $start_time = $_POST['start_time'];
            $end_time = $_POST['end_time'];
            $topic = trim($_POST['topic']);
            $room = trim($_POST['room']);
            $stmt = $pdo->prepare("UPDATE class_sessions SET course_unit_id = ?, instructor_id = ?, session_date = ?, start_time = ?, end_time = ?, topic = ?, room = ? WHERE session_id = ?");
            $stmt->execute([$unit_id, $instructor_id, $session_date, $start_time, $end_time, $topic, $room, $id]);
            $message = '<div class="alert success">Class session updated successfully.</div>';
        } elseif ($action == 'delete_session') {
            $id = $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM class_sessions WHERE session_id = ?");
            $stmt->execute([$id]);
            $message = '<div class="alert success">Class session deleted successfully.</div>';
        } elseif ($action == 'enroll_student') {
            $student_id = $_POST['student_id'];
            $course_id = $_POST['course_id'];
            $enroll_date = $_POST['enrollment_date'] ?: date('Y-m-d');
            $status = $_POST['status'] ?? 'active';
            // Check if already enrolled
            $check = $pdo->prepare("SELECT * FROM student_course_enrollment WHERE student_id = ? AND course_id = ?");
            $check->execute([$student_id, $course_id]);
            if (!$check->fetch()) {
                $stmt = $pdo->prepare("INSERT INTO student_course_enrollment (student_id, course_id, enrollment_date, status) VALUES (?, ?, ?, ?)");
                $stmt->execute([$student_id, $course_id, $enroll_date, $status]);
                $message = '<div class="alert success">Student enrolled.</div>';
            } else {
                $message = '<div class="alert error">Student already enrolled.</div>';
            }
        } elseif ($action == 'unenroll_student') {
            $enroll_id = $_POST['enroll_id'];
            $stmt = $pdo->prepare("DELETE FROM student_course_enrollment WHERE enrollment_id = ?");
            $stmt->execute([$enroll_id]);
            $message = '<div class="alert success">Student unenrolled.</div>';
        }
    } catch (PDOException $e) {
        $message = '<div class="alert error">Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Fetch data for dropdowns
$departments = $pdo->query("SELECT department_id, name FROM departments ORDER BY name")->fetchAll();
$courses = $pdo->query("SELECT c.course_id, c.name, c.code, d.name as dept_name FROM courses c JOIN departments d ON c.department_id = d.department_id ORDER BY c.name")->fetchAll();
$units = $pdo->query("SELECT u.course_unit_id, u.name, u.code, c.name as course_name FROM course_units u JOIN courses c ON u.course_id = c.course_id ORDER BY u.name")->fetchAll();
$instructors = $pdo->query("SELECT instructor_id, name, email FROM instructors ORDER BY name")->fetchAll();
$students = $pdo->query("SELECT student_id, fullname, roll_number FROM students ORDER BY fullname")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Management · Attendance System</title>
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
        .tab-bar {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            background: white;
            padding: 1rem;
            border-radius: 60px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.02);
        }
        .tab {
            padding: 0.6rem 1.5rem;
            border-radius: 60px;
            background: #e3eefb;
            color: #1f4970;
            text-decoration: none;
            font-weight: 500;
            transition: 0.2s;
        }
        .tab:hover, .tab.active {
            background: #1f6fd0;
            color: white;
        }
        .card {
            background: white;
            border-radius: 2rem;
            padding: 2rem;
            box-shadow: 0 12px 30px -8px rgba(24, 64, 112, 0.15);
            margin-bottom: 2rem;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .field {
            display: flex;
            flex-direction: column;
        }
        .field label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #1e3e5c;
            margin-bottom: 0.3rem;
        }
        .field input, .field select, .field textarea {
            padding: 0.7rem 1rem;
            border: 1.5px solid #dbe5f0;
            border-radius: 60px;
            font-size: 0.95rem;
            outline: none;
        }
        .field textarea {
            border-radius: 1.5rem;
            min-height: 80px;
        }
        .field input:focus, .field select:focus, .field textarea:focus {
            border-color: #1f6fd0;
        }
        .btn-primary {
            background: #1f6fd0;
            color: white;
            border: none;
            padding: 0.7rem 1.8rem;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.15s;
        }
        .btn-primary:hover {
            background: #195bb0;
        }
        .btn-small {
            padding: 0.3rem 1rem;
            font-size: 0.9rem;
            border-radius: 40px;
            border: none;
            cursor: pointer;
            margin: 0 0.2rem;
        }
        .btn-edit {
            background: #e3eefb;
            color: #1f4970;
        }
        .btn-delete {
            background: #fee2e1;
            color: #c0392b;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
        }
        th {
            text-align: left;
            padding: 1rem 0.8rem;
            color: #4b6e8c;
            font-weight: 600;
            border-bottom: 2px solid #cfe0f2;
        }
        td {
            padding: 0.8rem;
            border-bottom: 1px solid #e5effa;
        }
        .alert {
            padding: 1rem;
            border-radius: 60px;
            margin-bottom: 1.5rem;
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
        .inline-form {
            display: inline;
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
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Admin'); ?></div>
        </div>
        <nav>
            <ul>
                <li><a href="main_dashboard.php"><i class="fa-solid fa-display fa-lg" style="color: rgb(255, 255, 255);"></i> Dashboard</a></li>
                <li><a href="user_settings.php"><i class="fa-solid fa-users fa-lg" style="color: rgb(8, 79, 204);"></i> User Management</a></li>
                <li><a href="department_management.php" class="active"><i class="fa-solid fa-building-columns fa-lg" style="color: rgb(255, 212, 59);"></i> Department Management</a></li>
                <li><a href="admin_link_users.php"><i class="fa-solid fa-link fa-lg" style="color: rgb(255, 212, 59);"></i> Link Users</a></li>
                <li><a href="manage_students.php"><i class="fa-solid fa-users fa-lg" style="color: rgb(120, 222, 8);"></i>Student Management</a></li>
                <li><a href="mark_attendance.php"><i class="fa-solid fa-thumbtack fa-rotate-by fa-lg" style="color: rgb(242, 52, 8); --fa-rotate-angle: 65deg;"></i> Mark Attendance</a></li>
                <li><a href="attendance_report_advanced.php"><i class="fa-solid fa-clipboard fa-lg" style="color: rgb(255, 255, 255);"></i> Attendance Report</a></li>
                <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket fa-lg" style="color: rgb(242, 52, 8);"></i> Logout</a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1><i class="fa-solid fa-building-columns fa-fade fa-xl" style="color: rgb(255, 212, 59);"></i>Department Management</h1>
        </div>

        <?= $message ?>

        <!-- Tabs -->
        <div class="tab-bar">
            <a href="?tab=departments" class="tab <?= $activeTab == 'departments' ? 'active' : '' ?>">Departments</a>
            <a href="?tab=courses" class="tab <?= $activeTab == 'courses' ? 'active' : '' ?>">Courses</a>
            <a href="?tab=units" class="tab <?= $activeTab == 'units' ? 'active' : '' ?>">Course Units</a>
            <a href="?tab=instructors" class="tab <?= $activeTab == 'instructors' ? 'active' : '' ?>">Instructors</a>
            <a href="?tab=assign" class="tab <?= $activeTab == 'assign' ? 'active' : '' ?>">Assign Instructors</a>
            <a href="?tab=sessions" class="tab <?= $activeTab == 'sessions' ? 'active' : '' ?>">Class Sessions</a>
            <a href="?tab=enrollment" class="tab <?= $activeTab == 'enrollment' ? 'active' : '' ?>">Student Enrollment</a>
        </div>

        <!-- Departments Tab -->
        <?php if ($activeTab == 'departments'): ?>
        <div class="card">
            <h2>Add New Department</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_department">
                <div class="form-row">
                    <div class="field">
                        <label>Department Name</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="field">
                        <label>Code</label>
                        <input type="text" name="code" required>
                    </div>
                </div>
                <div class="field">
                    <label>Description</label>
                    <textarea name="description"></textarea>
                </div>
                <button type="submit" class="btn-primary">Add Department</button>
            </form>
        </div>

        <div class="card">
            <h2>Existing Departments</h2>
            <table>
                <thead><tr><th>ID</th><th>Name</th><th>Code</th><th>Description</th><th>Actions</th></tr></thead>
                <tbody>
                <?php
                $depts = $pdo->query("SELECT * FROM departments ORDER BY department_id")->fetchAll();
                foreach ($depts as $d):
                ?>
                    <tr>
                        <td><?= $d['department_id'] ?></td>
                        <td><?= htmlspecialchars($d['name']) ?></td>
                        <td><?= htmlspecialchars($d['code']) ?></td>
                        <td><?= htmlspecialchars($d['description']) ?></td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Edit department?')">
                                <input type="hidden" name="action" value="edit_department">
                                <input type="hidden" name="id" value="<?= $d['department_id'] ?>">
                                <input type="text" name="name" value="<?= htmlspecialchars($d['name']) ?>" required size="10">
                                <input type="text" name="code" value="<?= htmlspecialchars($d['code']) ?>" required size="5">
                                <input type="text" name="description" value="<?= htmlspecialchars($d['description']) ?>" size="15">
                                <button type="submit" class="btn-small btn-edit">Update</button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete department? This may affect courses.')">
                                <input type="hidden" name="action" value="delete_department">
                                <input type="hidden" name="id" value="<?= $d['department_id'] ?>">
                                <button type="submit" class="btn-small btn-delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Courses Tab -->
        <?php if ($activeTab == 'courses'): ?>
        <div class="card">
            <h2>Add New Course</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_course">
                <div class="form-row">
                    <div class="field">
                        <label>Course Name</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="field">
                        <label>Code</label>
                        <input type="text" name="code" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>Department</label>
                        <select name="department_id" required>
                            <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['department_id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Duration (years)</label>
                        <input type="number" name="duration_years" value="4">
                    </div>
                </div>
                <div class="field">
                    <label>Description</label>
                    <textarea name="description"></textarea>
                </div>
                <button type="submit" class="btn-primary">Add Course</button>
            </form>
        </div>

        <div class="card">
            <h2>Existing Courses</h2>
            <table>
                <thead><tr><th>ID</th><th>Name</th><th>Code</th><th>Department</th><th>Duration</th><th>Actions</th></tr></thead>
                <tbody>
                <?php
                $coursesList = $pdo->query("SELECT c.*, d.name as dept_name FROM courses c JOIN departments d ON c.department_id = d.department_id ORDER BY c.course_id")->fetchAll();
                foreach ($coursesList as $c):
                ?>
                    <tr>
                        <td><?= $c['course_id'] ?></td>
                        <td><?= htmlspecialchars($c['name']) ?></td>
                        <td><?= htmlspecialchars($c['code']) ?></td>
                        <td><?= htmlspecialchars($c['dept_name']) ?></td>
                        <td><?= $c['duration_years'] ?></td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Edit course?')">
                                <input type="hidden" name="action" value="edit_course">
                                <input type="hidden" name="id" value="<?= $c['course_id'] ?>">
                                <input type="text" name="name" value="<?= htmlspecialchars($c['name']) ?>" required size="10">
                                <input type="text" name="code" value="<?= htmlspecialchars($c['code']) ?>" required size="5">
                                <select name="department_id">
                                    <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['department_id'] ?>" <?= $d['department_id'] == $c['department_id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="number" name="duration_years" value="<?= $c['duration_years'] ?>" size="3">
                                <input type="text" name="description" value="<?= htmlspecialchars($c['description']) ?>" size="10">
                                <button type="submit" class="btn-small btn-edit">Update</button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete course? This may affect units.')">
                                <input type="hidden" name="action" value="delete_course">
                                <input type="hidden" name="id" value="<?= $c['course_id'] ?>">
                                <button type="submit" class="btn-small btn-delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Course Units Tab -->
        <?php if ($activeTab == 'units'): ?>
        <div class="card">
            <h2>Add New Course Unit</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_unit">
                <div class="form-row">
                    <div class="field">
                        <label>Unit Name</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="field">
                        <label>Code</label>
                        <input type="text" name="code" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>Course</label>
                        <select name="course_id" required>
                            <?php foreach ($courses as $c): ?>
                            <option value="<?= $c['course_id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Credits</label>
                        <input type="number" name="credits" value="3">
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>Semester</label>
                        <input type="number" name="semester" value="1">
                    </div>
                    <div class="field">
                        <label>Year</label>
                        <input type="number" name="year" value="1">
                    </div>
                </div>
                <div class="field">
                    <label>Description</label>
                    <textarea name="description"></textarea>
                </div>
                <button type="submit" class="btn-primary">Add Unit</button>
            </form>
        </div>

        <div class="card">
            <h2>Existing Course Units</h2>
            <table>
                <thead><tr><th>ID</th><th>Name</th><th>Code</th><th>Course</th><th>Credits</th><th>Sem/Year</th><th>Actions</th></tr></thead>
                <tbody>
                <?php
                $unitsList = $pdo->query("SELECT u.*, c.name as course_name FROM course_units u JOIN courses c ON u.course_id = c.course_id ORDER BY u.course_unit_id")->fetchAll();
                foreach ($unitsList as $u):
                ?>
                    <tr>
                        <td><?= $u['course_unit_id'] ?></td>
                        <td><?= htmlspecialchars($u['name']) ?></td>
                        <td><?= htmlspecialchars($u['code']) ?></td>
                        <td><?= htmlspecialchars($u['course_name']) ?></td>
                        <td><?= $u['credits'] ?></td>
                        <td><?= $u['semester'] ?>/<?= $u['year'] ?></td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Edit unit?')">
                                <input type="hidden" name="action" value="edit_unit">
                                <input type="hidden" name="id" value="<?= $u['course_unit_id'] ?>">
                                <input type="text" name="name" value="<?= htmlspecialchars($u['name']) ?>" required size="8">
                                <input type="text" name="code" value="<?= htmlspecialchars($u['code']) ?>" size="5">
                                <select name="course_id">
                                    <?php foreach ($courses as $c): ?>
                                    <option value="<?= $c['course_id'] ?>" <?= $c['course_id'] == $u['course_id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['code']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="number" name="credits" value="<?= $u['credits'] ?>" size="3">
                                <input type="number" name="semester" value="<?= $u['semester'] ?>" size="2">
                                <input type="number" name="year" value="<?= $u['year'] ?>" size="2">
                                <button type="submit" class="btn-small btn-edit">Update</button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete unit?')">
                                <input type="hidden" name="action" value="delete_unit">
                                <input type="hidden" name="id" value="<?= $u['course_unit_id'] ?>">
                                <button type="submit" class="btn-small btn-delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Instructors Tab - CORRECTED VERSION -->
<?php if ($activeTab == 'instructors'): ?>
<div class="card">
    <h2>Add New Instructor</h2>
    <form method="POST">
        <input type="hidden" name="action" value="add_instructor">
        <div class="form-row">
            <div class="field">
                <label>Full Name *</label>
                <input type="text" name="name" required>
            </div>
            <div class="field">
                <label>Email</label>
                <input type="email" name="email">
            </div>
        </div>
        <div class="form-row">
            <div class="field">
                <label>Phone</label>
                <input type="text" name="phone">
            </div>
            <div class="field">
                <label>Department</label>
                <select name="department_id">
                    <option value="">-- None --</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['department_id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="field">
                <label>Hire Date</label>
                <input type="date" name="hire_date">
            </div>
        </div>
        <button type="submit" class="btn-primary">Add Instructor</button>
    </form>
</div>

<div class="card">
    <h2>Existing Instructors</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Department</th>
                <th>Hire Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php
        // Fixed query - removed reference to non-existent 'code' column
        $instructorsList = $pdo->query("
            SELECT i.*, d.name as dept_name 
            FROM instructors i 
            LEFT JOIN departments d ON i.department_id = d.department_id 
            ORDER BY i.instructor_id
        ")->fetchAll();
        
        foreach ($instructorsList as $i):
        ?>
            <tr>
                <td><?= $i['instructor_id'] ?></td>
                <td><?= htmlspecialchars($i['name']) ?></td>
                <td><?= htmlspecialchars($i['email'] ?? '—') ?></td>
                <td><?= htmlspecialchars($i['phone'] ?? '—') ?></td>
                <td><?= htmlspecialchars($i['dept_name'] ?? '—') ?></td>
                <td><?= $i['hire_date'] ? date('Y-m-d', strtotime($i['hire_date'])) : '—' ?></td>
                <td>
                    <!-- Inline edit form -->
                    <form method="POST" style="display:inline-block; margin-right:5px;">
                        <input type="hidden" name="action" value="edit_instructor">
                        <input type="hidden" name="id" value="<?= $i['instructor_id'] ?>">
                        <input type="text" name="name" value="<?= htmlspecialchars($i['name']) ?>" required size="10">
                        <input type="email" name="email" value="<?= htmlspecialchars($i['email'] ?? '') ?>" size="12">
                        <input type="text" name="phone" value="<?= htmlspecialchars($i['phone'] ?? '') ?>" size="8">
                        <select name="department_id">
                            <option value="">None</option>
                            <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['department_id'] ?>" <?= ($d['department_id'] == $i['department_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($d['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="date" name="hire_date" value="<?= $i['hire_date'] ?>" size="8">
                        <button type="submit" class="btn-small btn-edit">Update</button>
                    </form>
                    
                    <!-- Delete form -->
                    <form method="POST" style="display:inline-block;" onsubmit="return confirm('Delete this instructor?')">
                        <input type="hidden" name="action" value="delete_instructor">
                        <input type="hidden" name="id" value="<?= $i['instructor_id'] ?>">
                        <button type="submit" class="btn-small btn-delete">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

        <!-- Assign Instructors to Course Units - CORRECTED -->
<?php if ($activeTab == 'assign'): ?>
<div class="card">
    <h2>Assign Instructor to Course Unit</h2>
    <form method="POST">
        <input type="hidden" name="action" value="assign_instructor">
        <div class="form-row">
            <div class="field">
                <label>Course Unit</label>
                <select name="unit_id" required>
                    <?php 
                    // Fetch units with course info
                    $units = $pdo->query("
                        SELECT u.course_unit_id, u.name, u.code, c.name as course_name 
                        FROM course_units u 
                        JOIN courses c ON u.course_id = c.course_id 
                        ORDER BY u.name
                    ")->fetchAll();
                    foreach ($units as $u): 
                    ?>
                    <option value="<?= $u['course_unit_id'] ?>">
                        <?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['course_name']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Instructor</label>
                <select name="instructor_id" required>
                    <?php 
                    $instructors = $pdo->query("SELECT instructor_id, name FROM instructors ORDER BY name")->fetchAll();
                    foreach ($instructors as $ins): 
                    ?>
                    <option value="<?= $ins['instructor_id'] ?>"><?= htmlspecialchars($ins['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn-primary">Assign</button>
    </form>
</div>

<div class="card">
    <h2>Current Assignments</h2>
    <table>
        <thead>
            <tr>
                <th>Course Unit</th>
                <th>Instructor</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $assignments = $pdo->query("
            SELECT 
                cu.name as unit_name, 
                i.name as instructor_name, 
                cui.course_unit_id, 
                cui.instructor_id
            FROM course_unit_instructors cui
            JOIN course_units cu ON cui.course_unit_id = cu.course_unit_id
            JOIN instructors i ON cui.instructor_id = i.instructor_id
            ORDER BY cu.name
        ")->fetchAll();
        
        foreach ($assignments as $a):
        ?>
            <tr>
                <td><?= htmlspecialchars($a['unit_name']) ?></td>
                <td><?= htmlspecialchars($a['instructor_name']) ?></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Remove instructor from unit?')">
                        <input type="hidden" name="action" value="remove_instructor">
                        <input type="hidden" name="unit_id" value="<?= $a['course_unit_id'] ?>">
                        <input type="hidden" name="instructor_id" value="<?= $a['instructor_id'] ?>">
                        <button type="submit" class="btn-small btn-delete">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

        <!-- Class Sessions Tab -->
        <?php if ($activeTab == 'sessions'): ?>
        <div class="card">
            <h2>Add New Class Session</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_session">
                <div class="form-row">
                    <div class="field">
                        <label>Course Unit</label>
                        <select name="unit_id" required>
                            <?php foreach ($units as $u): ?>
                            <option value="<?= $u['course_unit_id'] ?>"><?= htmlspecialchars($u['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Instructor</label>
                        <select name="instructor_id">
                            <option value="">-- Optional --</option>
                            <?php foreach ($instructors as $ins): ?>
                            <option value="<?= $ins['instructor_id'] ?>"><?= htmlspecialchars($ins['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>Date</label>
                        <input type="date" name="session_date" required>
                    </div>
                    <div class="field">
                        <label>Start Time</label>
                        <input type="time" name="start_time" required>
                    </div>
                    <div class="field">
                        <label>End Time</label>
                        <input type="time" name="end_time" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>Topic</label>
                        <input type="text" name="topic">
                    </div>
                    <div class="field">
                        <label>Room</label>
                        <input type="text" name="room">
                    </div>
                </div>
                <button type="submit" class="btn-primary">Add Session</button>
            </form>
        </div>

        <div class="card">
            <h2>Existing Class Sessions</h2>
            <table>
                <thead><tr><th>ID</th><th>Unit</th><th>Instructor</th><th>Date</th><th>Time</th><th>Topic</th><th>Room</th><th>Actions</th></tr></thead>
                <tbody>
                <?php
                $sessionsList = $pdo->query("
                    SELECT cs.*, cu.name as unit_name, i.name as instructor_name
                    FROM class_sessions cs
                    JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
                    LEFT JOIN instructors i ON cs.instructor_id = i.instructor_id
                    ORDER BY cs.session_date DESC
                ")->fetchAll();
                foreach ($sessionsList as $s):
                ?>
                    <tr>
                        <td><?= $s['session_id'] ?></td>
                        <td><?= htmlspecialchars($s['unit_name']) ?></td>
                        <td><?= htmlspecialchars($s['instructor_name']) ?></td>
                        <td><?= $s['session_date'] ?></td>
                        <td><?= substr($s['start_time'],0,5) ?>-<?= substr($s['end_time'],0,5) ?></td>
                        <td><?= htmlspecialchars($s['topic']) ?></td>
                        <td><?= htmlspecialchars($s['room']) ?></td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Edit session?')">
                                <input type="hidden" name="action" value="edit_session">
                                <input type="hidden" name="id" value="<?= $s['session_id'] ?>">
                                <!-- Simplified inline editing not shown for brevity; you can implement a modal or separate edit page -->
                                <a href="?tab=sessions&edit=<?= $s['session_id'] ?>" class="btn-small btn-edit">Edit</a>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete session?')">
                                <input type="hidden" name="action" value="delete_session">
                                <input type="hidden" name="id" value="<?= $s['session_id'] ?>">
                                <button type="submit" class="btn-small btn-delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

       <!-- Student Enrollment Tab - CORRECTED -->
<?php if ($activeTab == 'enrollment'): ?>
<div class="card">
    <h2>Enroll Student in Course</h2>
    <form method="POST">
        <input type="hidden" name="action" value="enroll_student">
        <div class="form-row">
            <div class="field">
                <label>Student</label>
                <select name="student_id" required>
                    <?php 
                    // Fetch all students
                    $students = $pdo->query("SELECT student_id, fullname, roll_number FROM students ORDER BY fullname")->fetchAll();
                    foreach ($students as $stud): 
                    ?>
                    <option value="<?= $stud['student_id'] ?>">
                        <?= htmlspecialchars($stud['fullname']) ?> (<?= htmlspecialchars($stud['roll_number']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Course</label>
                <select name="course_id" required>
                    <?php 
                    // Fetch all courses
                    $courses = $pdo->query("SELECT course_id, name, code FROM courses ORDER BY name")->fetchAll();
                    foreach ($courses as $c): 
                    ?>
                    <option value="<?= $c['course_id'] ?>">
                        <?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['code']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="field">
                <label>Enrollment Date</label>
                <input type="date" name="enrollment_date" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="field">
                <label>Status</label>
                <select name="status">
                    <option value="active">Active</option>
                    <option value="completed">Completed</option>
                    <option value="dropped">Dropped</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn-primary">Enroll Student</button>
    </form>
</div>

<div class="card">
    <h2>Current Enrollments</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Student</th>
                <th>Course</th>
                <th>Enroll Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php
        // Check what column names exist in student_course_enrollment table
        try {
            // First, let's check the actual column names
            $columns = $pdo->query("DESCRIBE student_course_enrollment")->fetchAll(PDO::FETCH_COLUMN);
            
            // Determine the primary key column name
            $pkColumn = 'id'; // default
            if (in_array('enrollment_id', $columns)) {
                $pkColumn = 'enrollment_id';
            } elseif (in_array('id', $columns)) {
                $pkColumn = 'id';
            } elseif (in_array('enrollmentid', $columns)) {
                $pkColumn = 'enrollmentid';
            }
            
            // Build query with correct column names
            $enrollments = $pdo->query("
                SELECT 
                    e.{$pkColumn} as enrollment_id,
                    e.enrollment_date,
                    e.status,
                    s.student_id,
                    s.fullname as student_name,
                    s.roll_number,
                    c.course_id,
                    c.name as course_name,
                    c.code as course_code
                FROM student_course_enrollment e
                JOIN students s ON e.student_id = s.student_id
                JOIN courses c ON e.course_id = c.course_id
                ORDER BY e.enrollment_date DESC
            ")->fetchAll();
            
            foreach ($enrollments as $e):
        ?>
            <tr>
                <td><?= $e['enrollment_id'] ?></td>
                <td><?= htmlspecialchars($e['student_name']) ?> (<?= htmlspecialchars($e['roll_number']) ?>)</td>
                <td><?= htmlspecialchars($e['course_name']) ?> (<?= htmlspecialchars($e['course_code']) ?>)</td>
                <td><?= $e['enrollment_date'] ?></td>
                <td>
                    <span class="badge <?= 
                        $e['status'] == 'active' ? 'badge-active' : 
                        ($e['status'] == 'completed' ? 'badge-completed' : 'badge-dropped') 
                    ?>">
                        <?= ucfirst($e['status']) ?>
                    </span>
                </td>
                <td>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Unenroll this student?')">
                        <input type="hidden" name="action" value="unenroll_student">
                        <input type="hidden" name="enroll_id" value="<?= $e['enrollment_id'] ?>">
                        <button type="submit" class="btn-small btn-delete">Unenroll</button>
                    </form>
                    
                    <!-- Optional: Update status form -->
                    <form method="POST" style="display:inline; margin-left:5px;">
                        <input type="hidden" name="action" value="update_enrollment_status">
                        <input type="hidden" name="enroll_id" value="<?= $e['enrollment_id'] ?>">
                        <select name="status" onchange="this.form.submit()" style="padding:2px; font-size:0.8rem;">
                            <option value="active" <?= $e['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="completed" <?= $e['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="dropped" <?= $e['status'] == 'dropped' ? 'selected' : '' ?>>Dropped</option>
                        </select>
                    </form>
                </td>
            </tr>
        <?php 
            endforeach;
        } catch (PDOException $ex) {
            // Fallback if describe fails
            echo "<tr><td colspan='6' style='color:red;'>Error: " . htmlspecialchars($ex->getMessage()) . "</td></tr>";
        }
        ?>
        </tbody>
    </table>
</div>

<!-- Add CSS for status badges -->
<style>
    .badge-active {
        background: #dff0d8;
        color: #2e7d32;
        padding: 0.2rem 0.8rem;
        border-radius: 60px;
        font-size: 0.8rem;
    }
    .badge-completed {
        background: #cce5ff;
        color: #004085;
        padding: 0.2rem 0.8rem;
        border-radius: 60px;
        font-size: 0.8rem;
    }
    .badge-dropped {
        background: #f8d7da;
        color: #721c24;
        padding: 0.2rem 0.8rem;
        border-radius: 60px;
        font-size: 0.8rem;
    }
</style>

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