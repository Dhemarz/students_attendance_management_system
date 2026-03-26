<?php
// access_control.php - Central access control functions

function requireAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
        // Log unauthorized access attempt
        $username = $_SESSION['username'] ?? 'unknown';
        $user_id = $_SESSION['user_id'] ?? 'unknown';
        $page = $_SERVER['PHP_SELF'];
        error_log("SECURITY: Unauthorized admin access attempt - User: $username (ID: $user_id) tried to access $page");
        
        // Redirect based on role
        if (isset($_SESSION['role'])) {
            if ($_SESSION['role'] == 'student') {
                header('Location: student_dashboard.php');
            } elseif ($_SESSION['role'] == 'instructor') {
                header('Location: instructor_dashboard.php');
            } else {
                header('Location: login.php');
            }
        } else {
            header('Location: login.php');
        }
        exit;
    }
}

function requireStudent() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
        // Redirect to appropriate page
        header('Location: login.php');
        exit;
    }
}

function requireInstructor() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'instructor') {
        header('Location: login.php');
        exit;
    }
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}
// In your access control functions
function logSecurityEvent($message) {
    $logFile = 'logs/security.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user = $_SESSION['username'] ?? 'guest';
    $logMessage = "[$timestamp] IP: $ip - User: $user - $message" . PHP_EOL;
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}
?>