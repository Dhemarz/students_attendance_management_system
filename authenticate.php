<?php
// authenticate.php - handle username/password login
session_start();
require_once 'config.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['fullname'] = $user['fullname'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}

// if error or direct access, redirect back with message
if ($error) {
    session_write_close();
    echo "<script>alert('$error'); window.location.href='login.php';</script>";
} else {
    // If someone navigates here directly, redirect to index
    header('Location: login.php');
    exit;
}
?>