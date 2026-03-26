<?php
// admin_link_users.php - Tool for admins to link users to students
session_start();
require_once 'config.php';
require_once 'access_control.php';
requireAdmin(); // This will block non-admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';

// Handle linking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['link'])) {
    $user_id = $_POST['user_id'];
    $student_id = $_POST['student_id'];
    
    $stmt = $pdo->prepare("UPDATE students SET user_id = ? WHERE student_id = ?");
    if ($stmt->execute([$user_id, $student_id])) {
        $message = '<div class="alert success">Successfully linked!</div>';
    } else {
        $message = '<div class="alert error">Linking failed.</div>';
    }
}

// Get unlinked users (students)
$unlinkedUsers = $pdo->query("
    SELECT u.user_id, u.username, u.fullname 
    FROM users u 
    LEFT JOIN students s ON u.user_id = s.user_id 
    WHERE u.role = 'student' AND s.user_id IS NULL
")->fetchAll();

// Get unlinked students
$unlinkedStudents = $pdo->query("
    SELECT student_id, fullname, roll_number 
    FROM students 
    WHERE user_id IS NULL
")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Link Users to Students</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f0f5fd; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: white; border-radius: 20px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        h1 { color: #132b44; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th { background: #667eea; color: white; padding: 10px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        select, button { padding: 8px 15px; border-radius: 50px; border: 2px solid #667eea; }
        button { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; cursor: pointer; }
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .success { background: #dff0d8; color: #1e5f23; }
        .error { background: #fee9e7; color: #a42534; }
    </style>

    <link rel="stylesheet" href="assets/responsive.css">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
    <i class="fas fa-bars"></i>
</button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="container">
        <h1><i class="fa-solid fa-link fa-xl" style="color: rgb(255, 212, 59);"></i>Link Users to Student Records</h1>
        
        <?= $message ?>
        
        <h2>Unlinked Users (Students without student record)</h2>
        <table>
            <tr><th>User ID</th><th>Username</th><th>Full Name</th><th>Action</th></tr>
            <?php foreach ($unlinkedUsers as $user): ?>
            <tr>
                <td><?= $user['user_id'] ?></td>
                <td><?= htmlspecialchars($user['username']) ?></td>
                <td><?= htmlspecialchars($user['fullname']) ?></td>
                <td>
                    <form method="POST">
                        <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                        <select name="student_id" required>
                            <option value="">Select student record</option>
                            <?php foreach ($unlinkedStudents as $student): ?>
                            <option value="<?= $student['student_id'] ?>"><?= htmlspecialchars($student['fullname']) ?> (<?= $student['roll_number'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="link">Link</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        
        <h2>Unlinked Student Records</h2>
        <table>
            <tr><th>Student ID</th><th>Full Name</th><th>Roll Number</th></tr>
            <?php foreach ($unlinkedStudents as $student): ?>
            <tr>
                <td><?= $student['student_id'] ?></td>
                <td><?= htmlspecialchars($student['fullname']) ?></td>
                <td><?= htmlspecialchars($student['roll_number']) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        
        <div style="text-align: center; margin-top: 20px;">
            <a href="main_dashboard.php" style="color: #667eea;"><i class="fa-solid fa-circle-left fa-lg" style="color: rgb(6, 69, 242);"></i> Back to Dashboard</a>
        </div>
    </div>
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