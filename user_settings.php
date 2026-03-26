<?php
// user_settings.php – Admin can manage all user accounts
session_start();
require_once 'config.php';
require_once 'access_control.php';

requireAdmin();

$message = '';

// Handle user update (all fields in one form)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_user') {
    $user_id = intval($_POST['user_id']);
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];

    if (empty($fullname)) {
        $message = '<div class="alert error">Full name is required.</div>';
    } else {
        $stmt = $pdo->prepare("UPDATE users SET fullname = ?, email = ?, role = ? WHERE user_id = ?");
        if ($stmt->execute([$fullname, $email, $role, $user_id])) {
            $message = '<div class="alert success">User updated successfully.</div>';
        } else {
            $message = '<div class="alert error">Failed to update user.</div>';
        }
    }
}

// Handle password reset request (with email)
if (isset($_GET['reset']) && isset($_GET['user_id'])) {
    $user_id = intval($_GET['user_id']);
    $userCheck = $pdo->prepare("SELECT username, fullname, email FROM users WHERE user_id = ?");
    $userCheck->execute([$user_id]);
    $user = $userCheck->fetch();

    if ($user) {
        // Check if user has an email
        if (empty($user['email'])) {
            $message = '<div class="alert error">
                        <i class="fas fa-envelope"></i> No email address found for this user.<br>
                        Please add an email address to the user account before resetting password.
                        </div>';
        } else {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

            $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user_id]);
            $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
            if ($stmt->execute([$user_id, $token, $expires])) {
                $resetLink = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
                
                // Send email
                require_once 'email_config.php';
                $emailSent = sendResetEmail($user['email'], $user['fullname'], $resetLink);
                
                if ($emailSent) {
                    $message = '<div class="alert success">
                                <i class="fas fa-envelope"></i> <strong>Password reset link sent!</strong><br>
                                An email has been sent to <strong>' . htmlspecialchars($user['email']) . '</strong>.<br>
                                The user will receive instructions to reset their password.
                                </div>';
                } else {
                    $message = '<div class="alert warning">
                                <i class="fas fa-exclamation-triangle"></i> <strong>Email could not be sent!</strong><br>
                                Please check your email configuration. You can still use this manual link:<br>
                                <a href="' . $resetLink . '" target="_blank">' . $resetLink . '</a>
                                </div>';
                }
            } else {
                $message = '<div class="alert error">Failed to generate reset token.</div>';
            }
        }
    } else {
        $message = '<div class="alert error">User not found.</div>';
    }
}


// Fetch all users
$users = $pdo->query("SELECT user_id, username, fullname, email, role, created_at FROM users ORDER BY user_id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management · Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
            padding: 1.5rem;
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
        .card {
            background: white;
            border-radius: 2rem;
            padding: 1.8rem;
            box-shadow: 0 12px 30px -8px rgba(24, 64, 112, 0.15);
            margin-bottom: 2rem;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 0.8rem;
            text-align: left;
            border-bottom: 1px solid #e5effa;
            vertical-align: middle;
        }
        th {
            color: #4b6e8c;
            font-weight: 600;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 60px;
            font-weight: 500;
            font-size: 0.8rem;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: 0.2s;
        }
        .btn-primary {
            background: #1f6fd0;
            color: white;
        }
        .btn-primary:hover {
            background: #195bb0;
            transform: translateY(-1px);
        }
        .btn-reset {
            background: #ffc107;
            color: #212529;
        }
        .btn-reset:hover {
            background: #e0a800;
            transform: translateY(-1px);
        }
        .btn-reset i {
            margin-right: 0.3rem;
        }
        .alert {
            padding: 1rem;
            border-radius: 60px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            animation: slideIn 0.3s ease-out;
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
        .alert a {
            color: #1f6fd0;
            word-break: break-all;
        }
        .inline-form {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
        }
        .inline-form input, .inline-form select {
            padding: 0.4rem 0.6rem;
            border: 1px solid #dbe5f0;
            border-radius: 40px;
            font-size: 0.85rem;
        }
        .role-badge {
            display: inline-block;
            padding: 0.2rem 0.8rem;
            border-radius: 60px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .role-admin {
            background: #cfe0f2;
            color: #0b2b4f;
        }
        .role-student {
            background: #dff0d8;
            color: #2e7d32;
        }
        .role-instructor {
            background: #fff3cd;
            color: #856404;
        }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                z-index: 1000;
                height: 100%;
                transition: 0.3s;
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                padding: 1rem;
            }
            .action-buttons {
                flex-direction: column;
            }
        }
        .alert.warning {
    background: #fff3cd;
    color: #856404;
    border-left: 5px solid #ffc107;
}
.alert i {
    margin-right: 0.5rem;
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
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['fullname']); ?></div>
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
            <h1><i class="fa-solid fa-users fa-fade fa-xl" style="color: rgb(8, 79, 204);"></i> User Management</h1>
            <div class="date"><?= date('l, F j, Y') ?></div>
        </div>

        <?= $message ?>

        <div class="card">
            <h2 style="margin-bottom: 1rem;">System Users</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= $user['user_id'] ?></td>
                            <td><strong><?= htmlspecialchars($user['username']) ?></strong></td>
                            <form method="POST" class="inline-form" style="display:contents;">
                                <input type="hidden" name="action" value="update_user">
                                <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                <td><input type="text" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" required style="min-width: 140px;"></td>
                                <td><input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" placeholder="email@example.com" style="min-width: 160px;"></td>
                                <td>
                                    <select name="role">
                                        <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                        <option value="instructor" <?= $user['role'] == 'instructor' ? 'selected' : '' ?>>Instructor</option>
                                        <option value="student" <?= $user['role'] == 'student' ? 'selected' : '' ?>>Student</option>
                                    </select>
                                </td>
                                <td><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
                                <td class="action-buttons">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Update
                                    </button>
                                    <button type="button" class="btn btn-reset" onclick="confirmReset(<?= $user['user_id'] ?>, '<?= htmlspecialchars($user['fullname']) ?>')">
                                        <i class="fas fa-key"></i> Reset Password
                                    </button>
                                </td>
                            </form>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Custom Confirmation Modal -->
    <div id="resetModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 2000; justify-content: center; align-items: center;">
        <div style="background: white; border-radius: 2rem; padding: 2rem; max-width: 400px; text-align: center; animation: slideIn 0.3s ease-out;">
            <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #ffc107; margin-bottom: 1rem;"></i>
            <h3 style="margin-bottom: 1rem;">Reset Password</h3>
            <p id="resetModalMessage" style="margin-bottom: 1.5rem; color: #666;"></p>
            <div style="display: flex; gap: 1rem; justify-content: center;">
                <button onclick="closeModal()" class="btn btn-secondary" style="background: #6c757d; color: white;">Cancel</button>
                <a id="resetConfirmLink" href="#" class="btn btn-reset" style="background: #ffc107; color: #212529;">Confirm Reset</a>
            </div>
        </div>
    </div>

    <script>
        function confirmReset(userId, userName) {
            const modal = document.getElementById('resetModal');
            const message = document.getElementById('resetModalMessage');
            const confirmLink = document.getElementById('resetConfirmLink');
            
            message.innerHTML = `Are you sure you want to reset the password for <strong>${userName}</strong>?<br><br>A password reset link will be generated that expires in 24 hours.`;
            confirmLink.href = `?reset=1&user_id=${userId}`;
            modal.style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('resetModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        document.getElementById('resetModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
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