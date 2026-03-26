<?php
// export_excel.php - Export attendance data to Excel with logo
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    die('Unauthorized');
}

// Get filters (same as in report page)
$filters = [
    'department_id' => $_GET['department_id'] ?? '',
    'course_id' => $_GET['course_id'] ?? '',
    'course_unit_id' => $_GET['course_unit_id'] ?? '',
    'session_id' => $_GET['session_id'] ?? '',
    'student_id' => $_GET['student_id'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'status' => $_GET['status'] ?? ''
];

// Build query (same as report page)
$whereConditions = [];
$params = [];

if (!empty($filters['department_id'])) {
    $whereConditions[] = "c.department_id = ?";
    $params[] = $filters['department_id'];
}
if (!empty($filters['course_id'])) {
    $whereConditions[] = "cu.course_id = ?";
    $params[] = $filters['course_id'];
}
if (!empty($filters['course_unit_id'])) {
    $whereConditions[] = "cs.course_unit_id = ?";
    $params[] = $filters['course_unit_id'];
}
if (!empty($filters['session_id'])) {
    $whereConditions[] = "a.session_id = ?";
    $params[] = $filters['session_id'];
}
if (!empty($filters['student_id'])) {
    $whereConditions[] = "a.student_id = ?";
    $params[] = $filters['student_id'];
}
if (!empty($filters['date_from'])) {
    $whereConditions[] = "a.date >= ?";
    $params[] = $filters['date_from'];
}
if (!empty($filters['date_to'])) {
    $whereConditions[] = "a.date <= ?";
    $params[] = $filters['date_to'];
}
if (!empty($filters['status'])) {
    $whereConditions[] = "a.status = ?";
    $params[] = $filters['status'];
}

$sql = "SELECT 
            a.date,
            a.time,
            a.status,
            s.student_id,
            s.fullname AS student_name,
            s.roll_number,
            d.name AS department_name,
            c.name AS course_name,
            c.code AS course_code,
            cu.name AS unit_name,
            cu.code AS unit_code,
            cs.session_date,
            cs.start_time AS session_start,
            cs.end_time AS session_end,
            cs.topic AS session_topic,
            i.name AS instructor_name
        FROM attendance a
        JOIN students s ON a.student_id = s.student_id
        LEFT JOIN class_sessions cs ON a.session_id = cs.session_id
        LEFT JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
        LEFT JOIN courses c ON cu.course_id = c.course_id
        LEFT JOIN departments d ON c.department_id = d.department_id
        LEFT JOIN instructors i ON cs.instructor_id = i.instructor_id";

if (!empty($whereConditions)) {
    $sql .= " WHERE " . implode(" AND ", $whereConditions);
}

$sql .= " ORDER BY a.date DESC, a.time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="attendance_report_' . date('Y-m-d') . '.xls"');

// Create Excel content with HTML formatting
echo '<html>';
echo '<head>';
echo '<meta charset="UTF-8">';
echo '<style>';
echo 'th { background-color: #1f6fd0; color: white; font-weight: bold; }';
echo 'td { border: 1px solid #ccc; }';
echo '.present { background-color: #dff0d8; }';
echo '.absent { background-color: #fee2e1; }';
echo '</style>';
echo '</head>';
echo '<body>';

// Logo and Header
echo '<table width="100%" style="border: none; margin-bottom: 20px;">';
echo '<tr>';
echo '<td style="border: none; width: 100px;">';
echo '<img src="data:image/png;base64,' . base64_encode(file_get_contents('assets/logo.png')) . '" width="80" height="80">';
echo '</td>';
echo '<td style="border: none; text-align: center;">';
echo '<h1>Attendance Management System</h1>';
echo '<h3>Advanced Attendance Report</h3>';
echo '<p>Generated on: ' . date('F j, Y H:i:s') . '</p>';
echo '</td>';
echo '</tr>';
echo '</table>';

// Filter Summary
echo '<table width="100%" style="border: none; margin-bottom: 20px;">';
echo '<tr><th colspan="2" style="background-color: #e3eefb;">Filter Criteria</th></tr>';
foreach ($filters as $key => $value) {
    if (!empty($value)) {
        echo '<tr><td style="border: none;"><strong>' . ucfirst(str_replace('_', ' ', $key)) . ':</strong></td><td style="border: none;">' . htmlspecialchars($value) . '</td></tr>';
    }
}
echo '</table>';

// Summary Statistics
$total = count($records);
$present = 0;
$absent = 0;
foreach ($records as $r) {
    if ($r['status'] == 'present') $present++;
    else $absent++;
}
$presentPercent = $total > 0 ? round(($present/$total)*100, 1) : 0;
$absentPercent = $total > 0 ? round(($absent/$total)*100, 1) : 0;

echo '<table width="100%" style="margin-bottom: 20px;">';
echo '<tr><th>Total Records</th><th>Present</th><th>Absent</th></tr>';
echo '<tr>';
echo '<td align="center">' . $total . '</td>';
echo '<td align="center">' . $present . ' (' . $presentPercent . '%)</td>';
echo '<td align="center">' . $absent . ' (' . $absentPercent . '%)</td>';
echo '</tr>';
echo '</table>';

// Data Table
echo '<table border="1" cellpadding="5" cellspacing="0">';
echo '<tr>';
echo '<th>Date</th>';
echo '<th>Student ID</th>';
echo '<th>Student Name</th>';
echo '<th>Roll No</th>';
echo '<th>Department</th>';
echo '<th>Course</th>';
echo '<th>Course Unit</th>';
echo '<th>Session</th>';
echo '<th>Instructor</th>';
echo '<th>Time</th>';
echo '<th>Status</th>';
echo '</tr>';

foreach ($records as $r) {
    $statusClass = $r['status'] == 'present' ? 'present' : 'absent';
    echo '<tr class="' . $statusClass . '">';
    echo '<td>' . date('Y-m-d', strtotime($r['date'])) . '</td>';
    echo '<td>' . htmlspecialchars($r['student_id']) . '</td>';
    echo '<td>' . htmlspecialchars($r['student_name']) . '</td>';
    echo '<td>' . htmlspecialchars($r['roll_number']) . '</td>';
    echo '<td>' . htmlspecialchars($r['department_name'] ?? '—') . '</td>';
    echo '<td>' . htmlspecialchars($r['course_name'] ?? '—') . '</td>';
    echo '<td>' . htmlspecialchars($r['unit_name'] ?? '—') . '</td>';
    echo '<td>' . ($r['session_date'] ? date('M d', strtotime($r['session_date'])) . ' ' . substr($r['session_start'] ?? '', 0, 5) : '—') . '</td>';
    echo '<td>' . htmlspecialchars($r['instructor_name'] ?? '—') . '</td>';
    echo '<td>' . date('h:i A', strtotime($r['time'])) . '</td>';
    echo '<td>' . ucfirst($r['status']) . '</td>';
    echo '</tr>';
}

echo '</table>';
echo '<br><br>';
echo '<div style="text-align: center; font-size: 0.8em;">';
echo 'Generated by Attendance Management System v2.0';
echo '</div>';
echo '</body>';
echo '</html>';