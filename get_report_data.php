<?php
// get_report_data.php - Updated summary with overall attendance percentage
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$type = $_GET['type'] ?? 'overall';
$response = [];

if ($type === 'overall' || $type === 'overall2') {
    // Overall attendance: present/absent counts
    $total = $pdo->query("SELECT COUNT(*) FROM attendance")->fetchColumn();
    $present = $pdo->query("SELECT COUNT(*) FROM attendance WHERE status = 'present'")->fetchColumn();
    $absent = $total - $present;
    $presentPercent = $total > 0 ? round(($present / $total) * 100, 1) : 0;
    $absentPercent = $total > 0 ? round(($absent / $total) * 100, 1) : 0;

    $response = [
        ['information' => 'Present', 'count' => $present, 'percentage' => $presentPercent],
        ['information' => 'Absent', 'count' => $absent, 'percentage' => $absentPercent]
    ];
} elseif ($type === 'student' && isset($_GET['student_id'])) {
    $studentId = intval($_GET['student_id']);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ?");
    $stmt->execute([$studentId]);
    $total = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ? AND status = 'present'");
    $stmt->execute([$studentId]);
    $present = $stmt->fetchColumn();

    $absent = $total - $present;
    $presentPercent = $total > 0 ? round(($present / $total) * 100, 1) : 0;
    $absentPercent = $total > 0 ? round(($absent / $total) * 100, 1) : 0;

    $response = [
        ['information' => 'Present', 'count' => $present, 'percentage' => $presentPercent],
        ['information' => 'Absent', 'count' => $absent, 'percentage' => $absentPercent]
    ];
} elseif ($type === 'summary') {
    // Summary statistics with overall attendance percentage
    $totalStudents = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $totalRecords = $pdo->query("SELECT COUNT(*) FROM attendance")->fetchColumn();
    $presentRecords = $pdo->query("SELECT COUNT(*) FROM attendance WHERE status = 'present'")->fetchColumn();
    $totalDays = $pdo->query("SELECT COUNT(DISTINCT date) FROM attendance")->fetchColumn();

    $avgPerDay = $totalDays > 0 ? round($totalRecords / $totalDays, 1) : 0;
    $overallAttendanceRate = $totalRecords > 0 ? round(($presentRecords / $totalRecords) * 100, 1) : 0;

    $response = [
        ['information' => 'Total Students', 'count' => $totalStudents, 'percentage' => ''],
        ['information' => 'Total Attendance Records', 'count' => $totalRecords, 'percentage' => ''],
        ['information' => 'Average Daily Attendance', 'count' => $avgPerDay, 'percentage' => ''],
        ['information' => 'Overall Attendance Rate', 'count' => $presentRecords . ' / ' . $totalRecords, 'percentage' => $overallAttendanceRate . '']
    ];
} else {
    http_response_code(400);
    $response = ['error' => 'Invalid request'];
}

header('Content-Type: application/json');
echo json_encode($response);