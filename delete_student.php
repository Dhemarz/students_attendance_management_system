<?php
// delete_student.php - Delete a student
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['student_id'])) {
    $student_id = intval($_GET['student_id']);
    
    // Optional: Delete related attendance records first (if foreign key is not set to CASCADE)
    // $pdo->prepare("DELETE FROM attendance WHERE student_id = ?")->execute([$student_id]);
    
    $stmt = $pdo->prepare("DELETE FROM students WHERE student_id = ?");
    if ($stmt->execute([$student_id])) {
        header('Location: manage_students.php?deleted=1');
    } else {
        header('Location: manage_students.php?error=1');
    }
} else {
    header('Location: manage_students.php');
}
exit;