<?php
// student_coursework.php – View and submit assignments
session_start();
require_once 'config.php';
require_once 'access_control.php';

requireStudent();

$user_id = $_SESSION['user_id'];
$student = $pdo->prepare("SELECT student_id, fullname FROM students WHERE user_id = ?");
$student->execute([$user_id]);
$student = $student->fetch();
$student_id = $student['student_id'];

$message = '';
$selectedAssignment = null;

// Handle file submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $coursework_id = intval($_POST['coursework_id']);
    $file = $_FILES['submission_file'];

    // Check if already submitted
    $check = $pdo->prepare("SELECT submission_id FROM submissions WHERE coursework_id = ? AND student_id = ?");
    $check->execute([$coursework_id, $student_id]);
    if ($check->fetch()) {
        $message = '<div class="alert error">You have already submitted this assignment. You cannot submit again.</div>';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $message = '<div class="alert error">Please select a file to upload.</div>';
    } else {
        // Validate file type
        $allowed = ['pdf', 'doc', 'docx', 'zip', 'txt', 'ppt', 'pptx', 'jpg', 'png'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $message = '<div class="alert error">Invalid file type. Allowed: ' . implode(', ', $allowed) . '</div>';
        } else {
            $uploadDir = 'uploads/submissions/';
            $filename = uniqid('sub_' . $student_id . '_') . '.' . $ext;
            $filepath = $uploadDir . $filename;
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $stmt = $pdo->prepare("INSERT INTO submissions (coursework_id, student_id, file_path) VALUES (?, ?, ?)");
                if ($stmt->execute([$coursework_id, $student_id, $filepath])) {
                    $message = '<div class="alert success">Assignment submitted successfully!</div>';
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

// Fetch assignments for the student's enrolled courses
$assignments = $pdo->prepare("
    SELECT c.*, cr.name AS course_name, u.name AS unit_name,
           (SELECT submission_id FROM submissions WHERE coursework_id = c.coursework_id AND student_id = ?) AS submitted
    FROM coursework c
    JOIN courses cr ON c.course_id = cr.course_id
    JOIN course_units u ON c.course_unit_id = u.course_unit_id
    WHERE c.course_id IN (
        SELECT course_id FROM student_course_enrollment WHERE student_id = ? AND status = 'active'
    )
    ORDER BY c.due_date ASC
");
$assignments->execute([$student_id, $student_id]);
$assignments = $assignments->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Coursework · Student</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <style>
        /* Reuse sidebar styles from student_dashboard */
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
        .btn { display:inline-flex; align-items:center; gap:0.5rem; padding:0.5rem 1.2rem; border-radius:60px; font-weight:500; cursor:pointer; border:none; transition:0.2s; }
        .btn-primary { background:#1f6fd0; color:white; }
        .btn-primary:hover { background:#195bb0; }
        .btn-success { background:#28a745; color:white; }
        .alert { padding:1rem; border-radius:60px; margin-bottom:1.5rem; font-weight:500; }
        .alert.success { background:#dff0d8; color:#1e5f23; }
        .alert.error { background:#fee9e7; color:#a42534; }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:0.8rem; text-align:left; border-bottom:1px solid #e5effa; }
        th { color:#4b6e8c; font-weight:600; }
        .badge { display:inline-block; padding:0.2rem 0.8rem; border-radius:60px; font-size:0.75rem; font-weight:500; }
        .badge-submitted { background:#dff0d8; color:#2e7d32; }
        .badge-pending { background:#fff3cd; color:#856404; }
        .file-link { color:#1f6fd0; text-decoration:none; }
        .file-link:hover { text-decoration:underline; }
        .submission-form { margin-top:1rem; padding:1rem; background:#f8f9fa; border-radius:1rem; }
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
            <div class="user-name"><?= htmlspecialchars($student['fullname']) ?></div>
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
            <h1><i class="fa-solid fa-book-skull fa-fade fa-xl" style="color: rgb(23, 60, 217);"></i> My Coursework</h1>  
            <div><?= date('l, F j, Y') ?></div>
        </div>

        <?= $message ?>

        <div class="card">
            <h2><i class="fa-solid fa-clipboard-list fa-lg" style="color: rgb(255, 212, 59);"></i> Assignments</h2>
            <?php if (empty($assignments)): ?>
                <p>No assignments have been posted for your courses yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr><th>Title</th><th>Course</th><th>Unit</th><th>Due Date</th><th>Status</th><th>Action</th></thead>
                    <tbody>
                        <?php foreach ($assignments as $a): ?>
                        <tr>
                            <td><?= htmlspecialchars($a['title']) ?></td>
                            <td><?= htmlspecialchars($a['course_name']) ?></td>
                            <td><?= htmlspecialchars($a['unit_name']) ?></td>
                            <td><?= $a['due_date'] ?></td>
                            <td>
                                <?php if ($a['submitted']): ?>
                                    <span class="badge badge-submitted">Submitted</span>
                                <?php else: ?>
                                    <span class="badge badge-pending">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= $a['file_path'] ?>" target="_blank" class="btn btn-secondary">Download</a>
                                <?php if (!$a['submitted']): ?>
                                    <button class="btn btn-primary" onclick="showSubmitForm(<?= $a['coursework_id'] ?>)">Submit</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Hidden submission form modal (simple inline) -->
        <div id="submitModal" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000;">
            <div style="background:white; border-radius:2rem; padding:2rem; max-width:500px; width:90%;">
                <h3>Submit Assignment</h3>
                <form method="POST" enctype="multipart/form-data" id="submissionForm">
                    <input type="hidden" name="coursework_id" id="cwork_id">
                    <div class="field" style="margin:1rem 0;">
                        <label>Upload Your Work (PDF, DOC, DOCX, ZIP, etc.)</label>
                        <input type="file" name="submission_file" required>
                    </div>
                    <div style="display:flex; gap:1rem; justify-content:flex-end;">
                        <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                        <button type="submit" name="submit_assignment" class="btn btn-primary">Submit</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function showSubmitForm(courseworkId) {
                document.getElementById('cwork_id').value = courseworkId;
                document.getElementById('submitModal').style.display = 'flex';
            }
            function closeModal() {
                document.getElementById('submitModal').style.display = 'none';
            }
            // Close when clicking outside
            document.getElementById('submitModal').addEventListener('click', function(e) {
                if (e.target === this) closeModal();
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
    </main>
</body>
</html>