<?php
// instructor_coursework.php – Manage assignments and view submissions
session_start();
require_once 'config.php';
require_once 'access_control.php';

requireInstructor();

$user_id = $_SESSION['user_id'];

// Get instructor_id from the instructors table (linked by user_id)
$stmt = $pdo->prepare("SELECT instructor_id, name FROM instructors WHERE user_id = ?");
$stmt->execute([$user_id]);
$instructor = $stmt->fetch();
if (!$instructor) {
    die('Instructor record not found. Please contact admin.');
}
$instructor_id = $instructor['instructor_id'];
$instructor_name = $instructor['name'];

$message = '';
$activeTab = $_GET['tab'] ?? 'assignments';

// Handle file upload (new assignment)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_coursework'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $course_id = intval($_POST['course_id']);
    $unit_id = intval($_POST['unit_id']);
    $due_date = $_POST['due_date'];
    $file = $_FILES['file'];

    if (empty($title) || empty($due_date) || $file['error'] !== UPLOAD_ERR_OK) {
        $message = '<div class="alert error">All fields are required and a file must be uploaded.</div>';
    } else {
        $allowed = ['pdf', 'doc', 'docx', 'zip', 'txt', 'ppt', 'pptx'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $message = '<div class="alert error">Invalid file type. Allowed: ' . implode(', ', $allowed) . '</div>';
        } else {
            $uploadDir = 'uploads/coursework/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $filename = uniqid('cwork_') . '.' . $ext;
            $filepath = $uploadDir . $filename;
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $stmt = $pdo->prepare("INSERT INTO coursework (instructor_id, course_id, course_unit_id, title, description, file_path, due_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$instructor_id, $course_id, $unit_id, $title, $description, $filepath, $due_date])) {
                    $message = '<div class="alert success">Assignment uploaded successfully.</div>';
                } else {
                    $message = '<div class="alert error">Database error.</div>';
                    unlink($filepath);
                }
            } else {
                $message = '<div class="alert error">Failed to save file.</div>';
            }
        }
    }
}

// Fetch instructor's courses (only those belonging to his/her department)
$courses = $pdo->prepare("
    SELECT c.course_id, c.name, c.code
    FROM courses c
    JOIN departments d ON c.department_id = d.department_id
    JOIN instructors i ON i.department_id = d.department_id
    WHERE i.instructor_id = ?
");
$courses->execute([$instructor_id]);
$courseList = $courses->fetchAll();

// Fetch all assignments for this instructor
$assignments = $pdo->prepare("
    SELECT c.*, cr.name AS course_name, u.name AS unit_name
    FROM coursework c
    JOIN courses cr ON c.course_id = cr.course_id
    JOIN course_units u ON c.course_unit_id = u.course_unit_id
    WHERE c.instructor_id = ?
    ORDER BY c.due_date DESC
");
$assignments->execute([$instructor_id]);
$assignments = $assignments->fetchAll();

// If viewing submissions for a specific assignment
$selectedAssignment = null;
$submissions = [];
if (isset($_GET['view_submissions']) && is_numeric($_GET['view_submissions'])) {
    $cwork_id = $_GET['view_submissions'];
    $stmt = $pdo->prepare("SELECT * FROM coursework WHERE coursework_id = ? AND instructor_id = ?");
    $stmt->execute([$cwork_id, $instructor_id]);
    $selectedAssignment = $stmt->fetch();
    if ($selectedAssignment) {
        $subStmt = $pdo->prepare("
            SELECT s.*, st.fullname, st.roll_number
            FROM submissions s
            JOIN students st ON s.student_id = st.student_id
            WHERE s.coursework_id = ?
            ORDER BY s.submitted_at DESC
        ");
        $subStmt->execute([$cwork_id]);
        $submissions = $subStmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coursework Management · Instructor</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter',sans-serif; }
        body { background:#f0f5fd; display:flex; min-height:100vh; }
        .sidebar { width:280px; background:linear-gradient(180deg,#132b44 0%,#0a1f30 100%); color:#e0edfa; padding:2rem 1.5rem; display:flex; flex-direction:column; }
        .sidebar .welcome-card { background:rgba(255,255,255,0.08); border-radius:2rem; padding:1.5rem; text-align:center; margin-bottom:2rem; }
        .sidebar .welcome-card .user-name { font-size:1.4rem; font-weight:600; color:white; }
        .sidebar nav ul { list-style:none; }
        .sidebar nav ul li { margin-bottom:0.8rem; }
        .sidebar nav ul li a { display:flex; align-items:center; gap:1rem; padding:0.9rem 1.2rem; border-radius:50px; color:#cbdbe9; text-decoration:none; font-weight:500; transition:0.2s; }
        .sidebar nav ul li a:hover, .sidebar nav ul li a.active { background:#1e4970; color:white; }
        .sidebar nav ul li:last-child { margin-top:2rem; border-top:1px solid #2d4b68; padding-top:1rem; }
        .main-content { flex:1; padding:2rem 2.5rem; overflow-y:auto; }
        .page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; }
        .page-header h1 { font-size:2.2rem; color:#132b44; }
        .card { background:white; border-radius:2rem; padding:1.5rem; box-shadow:0 12px 30px -8px rgba(24,64,112,0.15); margin-bottom:2rem; }
        .form-row { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:1rem; }
        .field { display:flex; flex-direction:column; }
        .field label { font-weight:600; font-size:0.9rem; color:#1e3e5c; margin-bottom:0.3rem; }
        .field input, .field select, .field textarea { padding:0.7rem 1rem; border:1.5px solid #dbe5f0; border-radius:60px; font-size:0.95rem; }
        .btn { display:inline-flex; align-items:center; gap:0.5rem; padding:0.5rem 1.2rem; border-radius:60px; font-weight:500; cursor:pointer; border:none; transition:0.2s; }
        .btn-primary { background:#1f6fd0; color:white; }
        .btn-primary:hover { background:#195bb0; }
        .btn-secondary { background:#e3eefb; color:#1f4970; }
        .alert { padding:1rem; border-radius:60px; margin-bottom:1.5rem; font-weight:500; }
        .alert.success { background:#dff0d8; color:#1e5f23; }
        .alert.error { background:#fee9e7; color:#a42534; }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:0.8rem; text-align:left; border-bottom:1px solid #e5effa; }
        th { color:#4b6e8c; font-weight:600; }
        .badge { display:inline-block; padding:0.2rem 0.8rem; border-radius:60px; font-size:0.75rem; font-weight:500; }
        .badge-success { background:#dff0d8; color:#2e7d32; }
        .badge-warning { background:#fff3cd; color:#856404; }
        .file-link { color:#1f6fd0; text-decoration:none; }
        .file-link:hover { text-decoration:underline; }
        @media (max-width:768px) {
            .sidebar { transform:translateX(-100%); position:fixed; z-index:1000; height:100%; transition:0.3s; }
            .sidebar.open { transform:translateX(0); }
            .main-content { padding:1rem; }
        }
    </style>

    <link rel="stylesheet" href="assets/responsive.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
    <i class="fas fa-bars"></i>
</button>
    <aside class="sidebar">
        <div class="welcome-card">
            <div class="user-name"><?= htmlspecialchars($instructor_name) ?></div>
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
            <h1><i class="fa-solid fa-file-pen fa-fade fa-xl" style="color: rgb(56, 188, 10);"></i> Coursework Management</h1>
            <div><?= date('l, F j, Y') ?></div>
        </div>

        <?= $message ?>

        <!-- Tabs -->
        <div style="display:flex; gap:1rem; margin-bottom:1.5rem;">
            <a href="?tab=assignments" class="btn <?= $activeTab == 'assignments' ? 'btn-primary' : 'btn-secondary' ?>">My Assignments</a>
            <a href="?tab=add" class="btn <?= $activeTab == 'add' ? 'btn-primary' : 'btn-secondary' ?>">Add New Assignment</a>
        </div>

        <?php if ($activeTab == 'assignments'): ?>
            <div class="card">
                <h2><i class="fa-solid fa-clipboard-list fa-lg" style="color: rgb(234, 175, 4);"></i> My Assignments</h2>
                <?php if (empty($assignments)): ?>
                    <p>No assignments created yet.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr><th>Title</th><th>Course</th><th>Unit</th><th>Due Date</th><th>Submissions</th><th>Actions</th></thead>
                        <tbody>
                            <?php foreach ($assignments as $a): ?>
                            <tr>
                                <td><?= htmlspecialchars($a['title']) ?></td>
                                <td><?= htmlspecialchars($a['course_name']) ?></td>
                                <td><?= htmlspecialchars($a['unit_name']) ?></td>
                                <td><?= $a['due_date'] ?></td>
                                <td>
                                    <?php
                                    $subCount = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE coursework_id = ?");
                                    $subCount->execute([$a['coursework_id']]);
                                    echo $subCount->fetchColumn();
                                    ?>
                                 </td>
                                 <td>
                                    <a href="?view_submissions=<?= $a['coursework_id'] ?>" class="btn btn-secondary">View Submissions</a>
                                 </td>
                             </tr>
                            <?php endforeach; ?>
                        </tbody>
                     </table>
                <?php endif; ?>
            </div>
        <?php elseif ($activeTab == 'add'): ?>
            <div class="card">
                <h2><i class="fa-solid fa-folder-plus fa-lg" style="color: rgb(23, 60, 217);"></i> Add New Assignment</h2>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="field">
                            <label>Title *</label>
                            <input type="text" name="title" required>
                        </div>
                        <div class="field">
                            <label>Course *</label>
                            <select name="course_id" required>
                                <option value="">Select Course</option>
                                <?php foreach ($courseList as $c): ?>
                                <option value="<?= $c['course_id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="field">
                            <label>Course Unit *</label>
                            <select name="unit_id" required>
                                <option value="">Select Unit</option>
                                <?php
                                $units = $pdo->query("SELECT course_unit_id, name FROM course_units ORDER BY name")->fetchAll();
                                foreach ($units as $u):
                                ?>
                                <option value="<?= $u['course_unit_id'] ?>"><?= htmlspecialchars($u['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label>Due Date *</label>
                            <input type="date" name="due_date" required>
                        </div>
                    </div>
                    <div class="field">
                        <label>Description</label>
                        <textarea name="description" rows="3"></textarea>
                    </div>
                    <div class="field">
                        <label>Assignment File *</label>
                        <input type="file" name="file" accept=".pdf,.doc,.docx,.zip,.txt,.ppt,.pptx" required>
                    </div>
                    <div style="margin-top:1rem;">
                        <button type="submit" name="add_coursework" class="btn btn-primary">Upload Assignment</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- View Submissions (if viewing) -->
        <?php if ($selectedAssignment): ?>
            <div class="card">
                <h2><i class="fa-solid fa-upload fa-bounce fa-lg" style="color: rgb(23, 60, 217);"></i> Submissions for: <?= htmlspecialchars($selectedAssignment['title']) ?></h2>
                <p>Due: <?= $selectedAssignment['due_date'] ?></p>
                <?php if (empty($submissions)): ?>
                    <p>No submissions yet.</p>
                <?php else: ?>
                     <table>
                        <thead>
                             <tr><th>Student</th><th>Roll No</th><th>Submitted At</th><th>File</th><th>Marks</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($submissions as $sub): ?>
                             <tr>
                                 <td><?= htmlspecialchars($sub['fullname']) ?></td>
                                 <td><?= htmlspecialchars($sub['roll_number']) ?></td>
                                 <td><?= $sub['submitted_at'] ?></td>
                                 <td><a href="<?= $sub['file_path'] ?>" target="_blank" class="file-link">Download</a></td>
                                 <td><?= $sub['marks'] !== null ? $sub['marks'] : '—' ?></td>
                                 <td><a href="grade_submission.php?submission_id=<?= $sub['submission_id'] ?>" class="btn btn-secondary">Grade</a></td>
                             </tr>
                            <?php endforeach; ?>
                        </tbody>
                     </table>
                <?php endif; ?>
                <div style="margin-top:1rem;">
                    <a href="instructor_coursework.php?tab=assignments" class="btn btn-secondary">← Back to Assignments</a>
                </div>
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