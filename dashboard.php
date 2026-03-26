<?php
// dashboard.php - simple welcome page after login
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard · Attendance</title>
    <style>
        body { background: #eaf1fc; font-family: 'Inter', sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .card { background: white; padding: 2.5rem; border-radius: 2.5rem; box-shadow: 0 20px 40px #c2d6ed; text-align: center; max-width: 500px; }
        h2 { color: #133753; }
        .user { background: #dbeafe; border-radius: 60px; padding: 0.6rem 1.5rem; display: inline-block; margin: 1rem 0; font-weight: 600; }
        .btn-logout { background: #dc3545; color: white; border: none; padding: 0.8rem 2.5rem; border-radius: 60px; font-weight: 600; cursor: pointer; margin-top: 2rem; }
        .btn-logout:hover { background: #b52a38; }
        a { color: white; text-decoration: none; display: inline-block; width: 100%; }
    </style>

    <link rel="stylesheet" href="assets/responsive.css">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <div class="card">
        <h2><i class="fa-solid fa-arrows-spin fa-spin fa-lg" style="color: rgb(111, 213, 30);"></i> Welcome, <?= htmlspecialchars($_SESSION['fullname'] ?? $_SESSION['username']) ?>!</h2>
        <div class="user"><a href="main_dashboard.php" class="btn-primary">Go to Admin Dashboard</a></div>
        <p style="color:#2b4f6e; margin: 2rem 0;">You have successfully logged in to the attendance system. This dashboard would show attendance records, etc.</p>
        <button class="btn-logout"><a href="logout.php"><i class="fa-solid fa-right-from-bracket fa-lg" style="color: rgb(242, 52, 8);"></i>Logout</a></button>
    </div>
    
</body>
</html>