<?php
// attendance_report_advanced.php - Advanced attendance reports with export
session_start();
require_once 'config.php';
require_once 'weather_helper.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'] ?? 'admin';
$user_id = $_SESSION['user_id'];

// Get weather for display
$weatherString = getWeatherString();

// Fetch departments for filter
$depts = $pdo->query("SELECT department_id, name FROM departments ORDER BY name")->fetchAll();

// Fetch courses for filter
$courses = $pdo->query("SELECT course_id, name, code FROM courses ORDER BY name")->fetchAll();

// Fetch course units for filter
$units = $pdo->query("SELECT course_unit_id, name, code FROM course_units ORDER BY name")->fetchAll();

$sessions = $pdo->query("
    SELECT s.session_id, s.session_date, s.start_time, u.name AS unit_name 
    FROM class_sessions s
    JOIN course_units u ON s.course_unit_id = u.course_unit_id   -- was u.unit_id
    ORDER BY s.session_date DESC
")->fetchAll();

// Handle filter parameters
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

// Build query based on filters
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

// Base query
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
$attendanceRecords = $stmt->fetchAll();

// Calculate summary statistics
$totalRecords = count($attendanceRecords);
$presentCount = 0;
$absentCount = 0;

foreach ($attendanceRecords as $record) {
    if ($record['status'] == 'present') {
        $presentCount++;
    } else {
        $absentCount++;
    }
}

$presentPercent = $totalRecords > 0 ? round(($presentCount / $totalRecords) * 100, 1) : 0;
$absentPercent = $totalRecords > 0 ? round(($absentCount / $totalRecords) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Reports</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

        /* Sidebar */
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
            padding: 1.5rem 1.2rem;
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

        .sidebar nav ul li:last-child a {
            color: #f9a8a8;
        }

        /* Main content */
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
            flex-wrap: wrap;
        }

        .page-header h1 {
            font-size: 2.2rem;
            color: #132b44;
        }

        /* Filter section */
        .filter-section {
            background: white;
            border-radius: 2rem;
            padding: 1.5rem;
            box-shadow: 0 12px 30px -8px rgba(24, 64, 112, 0.15);
            margin-bottom: 2rem;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            font-size: 0.85rem;
            color: #1e3e5c;
            margin-bottom: 0.3rem;
        }

        .filter-group select,
        .filter-group input {
            padding: 0.7rem 1rem;
            border: 1.5px solid #dbe5f0;
            border-radius: 60px;
            font-size: 0.95rem;
            outline: none;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            border-color: #1f6fd0;
        }

        .filter-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1rem;
        }

        .btn-primary {
            background: #1f6fd0;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: 0.15s;
        }

        .btn-primary:hover {
            background: #195bb0;
        }

        .btn-secondary {
            background: #e3eefb;
            color: #1f4970;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-secondary:hover {
            background: #cfe0f2;
        }

        .btn-success {
            background: #2e7d32;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-success:hover {
            background: #1e5f23;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Stats cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 1.5rem;
            padding: 1.5rem;
            box-shadow: 0 8px 22px rgba(22, 60, 100, 0.08);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-icon.blue { background: #e1edff; color: #1f6fd0; }
        .stat-icon.green { background: #dff0d8; color: #2e7d32; }
        .stat-icon.red { background: #fee2e1; color: #c0392b; }

        .stat-content h3 {
            font-size: 0.9rem;
            color: #4a6d8c;
            margin-bottom: 0.2rem;
        }

        .stat-content .number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #132b44;
        }

        /* Export buttons */
        .export-section {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        /* Table */
        .table-container {
            background: white;
            border-radius: 2rem;
            padding: 1.5rem;
            box-shadow: 0 8px 22px rgba(22, 60, 100, 0.08);
            overflow-x: auto;
            margin-bottom: 2rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        th {
            text-align: left;
            padding: 1rem 0.8rem;
            color: #4b6e8c;
            font-weight: 600;
            border-bottom: 2px solid #cfe0f2;
            white-space: nowrap;
        }

        td {
            padding: 0.8rem;
            border-bottom: 1px solid #e5effa;
            color: #1b3c5c;
        }

        .status-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 60px;
            font-weight: 500;
            font-size: 0.8rem;
        }

        .status-present {
            background: #dff0d8;
            color: #2e7d32;
        }

        .status-absent {
            background: #fee2e1;
            color: #c0392b;
        }

        /* Footer */
        .footer-note {
            background: #e9f2fc;
            border-radius: 3rem;
            padding: 1.2rem 2rem;
            color: #1d3e5a;
            font-size: 0.9rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .weather {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .badge {
            background: #1f6fd0;
            color: white;
            padding: 0.2rem 0.8rem;
            border-radius: 60px;
            font-size: 0.8rem;
        }

        /* Loading overlay */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.8);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #1f6fd0;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* ========================================
   RESPONSIVE TABLE STYLING
   Auto-fit Columns & Text Wrapping
   ======================================== */

/* ========== TABLE CONTAINER ========== */
.table-container {
    width: 100%;
    overflow-x: auto;
    overflow-y: visible;
    -webkit-overflow-scrolling: touch;
    margin-bottom: 1.5rem;
    position: relative;
    border-radius: 1rem;
    background: white;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

/* Scroll indicator for tables */
.table-container::after {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    width: 30px;
    background: linear-gradient(to right, transparent, rgba(0,0,0,0.05));
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.3s;
}

.table-container.scrollable::after {
    opacity: 1;
}

/* ========== BASE TABLE STYLES ========== */
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.85rem;
    background: white;
    min-width: 100%;
}

/* Responsive table - auto layout */
table.auto-layout {
    table-layout: auto;
    width: 100%;
}

/* Fixed layout for better control on larger screens */
table.fixed-layout {
    table-layout: fixed;
    width: 100%;
}

/* ========== TABLE HEADER ========== */
th {
    padding: 0.9rem 0.8rem;
    text-align: left;
    font-weight: 600;
    font-size: 0.85rem;
    color: #4b6e8c;
    background: #e1edff;
    border-bottom: 2px solid #cfe0f2;
    white-space: nowrap;
    position: relative;
}

/* Header with sort indicator */
th.sortable {
    cursor: pointer;
    user-select: none;
}

th.sortable:hover {
    background: #d4e4fa;
}

th.sortable::after {
    content: '↕';
    margin-left: 0.3rem;
    font-size: 0.7rem;
    opacity: 0.5;
}

th.sort-asc::after {
    content: '↑';
    opacity: 1;
}

th.sort-desc::after {
    content: '↓';
    opacity: 1;
}

/* ========== TABLE CELLS ========== */
td {
    padding: 0.8rem 0.8rem;
    border-bottom: 1px solid #e5effa;
    color: #1b3c5c;
    word-wrap: break-word;
    word-break: break-word;
    hyphens: auto;
    line-height: 1.4;
}

/* ========== COLUMN WIDTH MANAGEMENT ========== */
/* Auto-width columns based on content */
th.auto-width,
td.auto-width {
    width: auto;
    white-space: normal;
}

/* Fixed width for specific columns */
th.id-column,
td.id-column {
    width: 60px;
    min-width: 50px;
}

th.status-column,
td.status-column {
    width: 100px;
    min-width: 80px;
}

th.actions-column,
td.actions-column {
    width: 120px;
    min-width: 100px;
}

/* ========== TEXT WRAPPING ========== */
td {
    white-space: normal;
    word-wrap: break-word;
    word-break: break-word;
    hyphens: auto;
}

/* Long text handling */
td.long-text {
    max-width: 250px;
    overflow-wrap: break-word;
}

/* Numeric columns - right align */
td.numeric,
th.numeric {
    text-align: right;
}

/* ========== BADGES & STATUS ========== */
.status-badge {
    display: inline-block;
    padding: 0.25rem 0.8rem;
    border-radius: 60px;
    font-weight: 500;
    font-size: 0.75rem;
    text-align: center;
    white-space: nowrap;
}

.status-present {
    background: #dff0d8;
    color: #2e7d32;
}

.status-absent {
    background: #fee2e1;
    color: #c0392b;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

/* ========== ACTION BUTTONS IN TABLES ========== */
.action-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    align-items: center;
}

.action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.4rem 0.8rem;
    border-radius: 40px;
    font-size: 0.75rem;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s;
    border: none;
    cursor: pointer;
    white-space: nowrap;
}

.action-btn.edit {
    background: #e3eefb;
    color: #1f4970;
}

.action-btn.delete {
    background: #fee2e1;
    color: #c0392b;
}

.action-btn.view {
    background: #e1edff;
    color: #1f6fd0;
}

.action-btn:hover {
    transform: translateY(-1px);
    filter: brightness(0.95);
}

/* ========== MOBILE OPTIMIZED TABLES ========== */
/* For screens smaller than 768px, convert table to cards */
@media (max-width: 768px) {
    .table-responsive-card {
        display: block;
        width: 100%;
    }
    
    .table-responsive-card thead {
        display: none;
    }
    
    .table-responsive-card tbody,
    .table-responsive-card tr,
    .table-responsive-card td {
        display: block;
        width: 100%;
    }
    
    .table-responsive-card tr {
        margin-bottom: 1rem;
        border: 1px solid #e0e0e0;
        border-radius: 0.75rem;
        background: white;
        overflow: hidden;
    }
    
    .table-responsive-card td {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #f0f0f0;
        gap: 1rem;
    }
    
    .table-responsive-card td:last-child {
        border-bottom: none;
    }
    
    .table-responsive-card td::before {
        content: attr(data-label);
        font-weight: 600;
        color: #4b6e8c;
        min-width: 40%;
        font-size: 0.8rem;
    }
    
    .table-responsive-card .status-badge {
        white-space: nowrap;
    }
    
    .action-buttons {
        justify-content: flex-end;
        width: 100%;
    }
}

/* ========== TABLET OPTIMIZATION ========== */
@media (min-width: 769px) and (max-width: 1024px) {
    table {
        font-size: 0.8rem;
    }
    
    th, td {
        padding: 0.6rem 0.6rem;
    }
    
    /* Allow some columns to wrap on tablet */
    td.long-text {
        max-width: 180px;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 0.3rem;
    }
    
    .action-btn {
        width: 100%;
        text-align: center;
    }
}

/* ========== DESKTOP OPTIMIZATION ========== */
@media (min-width: 1025px) {
    table {
        font-size: 0.9rem;
    }
    
    th, td {
        padding: 1rem 1rem;
    }
    
    /* Allow more columns to be visible */
    .table-container {
        overflow-x: visible;
    }
}

/* ========== PRINT STYLES ========== */
@media print {
    .table-container {
        overflow: visible;
        box-shadow: none;
    }
    
    table {
        border: 1px solid #ccc;
    }
    
    th {
        background: #f0f0f0;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .status-badge {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .action-buttons {
        display: none;
    }
}

/* ========== TABLE WITH STICKY HEADER ========== */
.table-sticky-header {
    max-height: 500px;
    overflow-y: auto;
}

.table-sticky-header thead th {
    position: sticky;
    top: 0;
    background: #e1edff;
    z-index: 10;
}

/* ========== ALTERNATING ROW COLORS ========== */
.table-striped tbody tr:nth-child(even) {
    background-color: #f8f9fa;
}

.table-striped tbody tr:hover {
    background-color: #e9ecef;
}

/* ========== BORDERED TABLE ========== */
.table-bordered {
    border: 1px solid #dee2e6;
}

.table-bordered th,
.table-bordered td {
    border: 1px solid #dee2e6;
}

/* ========== CONDENSED TABLE ========== */
.table-condensed th,
.table-condensed td {
    padding: 0.4rem 0.6rem;
    font-size: 0.8rem;
}

/* ========== RESPONSIVE COLUMN HIDING ========== */
/* Hide less important columns on smaller screens */
@media (max-width: 640px) {
    .hide-on-mobile {
        display: none;
    }
    
    .hide-on-mobile td,
    .hide-on-mobile th {
        display: none;
    }
}

@media (max-width: 768px) {
    .hide-on-tablet {
        display: none;
    }
}

@media (max-width: 1024px) {
    .hide-on-desktop {
        display: none;
    }
}

/* ========== COLUMN WIDTH CLASSES ========== */
.col-xs { width: 50px; min-width: 40px; }
.col-sm { width: 80px; min-width: 70px; }
.col-md { width: 120px; min-width: 100px; }
.col-lg { width: 180px; min-width: 150px; }
.col-xl { width: 250px; min-width: 200px; }

/* ========== TABLE EXPORT BUTTONS ========== */
.table-export-buttons {
    display: flex;
    gap: 0.8rem;
    margin-bottom: 1rem;
    flex-wrap: wrap;
}

.export-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1.2rem;
    border-radius: 60px;
    font-size: 0.85rem;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s;
    border: none;
    cursor: pointer;
}

.export-btn.excel {
    background: #2e7d32;
    color: white;
}

.export-btn.pdf {
    background: #dc3545;
    color: white;
}

.export-btn.print {
    background: #6c757d;
    color: white;
}

.export-btn:hover {
    transform: translateY(-1px);
    filter: brightness(0.9);
}

/* ========== TABLE SEARCH & FILTER ========== */
.table-search {
    margin-bottom: 1rem;
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    align-items: center;
}

.table-search input {
    padding: 0.6rem 1rem;
    border: 1.5px solid #dbe5f0;
    border-radius: 60px;
    width: 250px;
    max-width: 100%;
    font-size: 0.85rem;
}

.table-search select {
    padding: 0.6rem 1rem;
    border: 1.5px solid #dbe5f0;
    border-radius: 60px;
    font-size: 0.85rem;
}

/* ========== PAGINATION ========== */
.table-pagination {
    display: flex;
    justify-content: center;
    gap: 0.5rem;
    margin-top: 1.5rem;
    flex-wrap: wrap;
}

.pagination-btn {
    padding: 0.4rem 0.8rem;
    border: 1px solid #dbe5f0;
    border-radius: 40px;
    background: white;
    cursor: pointer;
    transition: all 0.2s;
}

.pagination-btn.active {
    background: #1f6fd0;
    color: white;
    border-color: #1f6fd0;
}

.pagination-btn:hover:not(.active) {
    background: #e3eefb;
}

/* ========== SCROLLABLE TABLE INDICATOR ========== */
.table-scroll-indicator {
    text-align: center;
    font-size: 0.7rem;
    color: #6c757d;
    margin-top: 0.5rem;
    display: none;
}

@media (max-width: 768px) {
    .table-scroll-indicator {
        display: block;
    }
}

/* ========== EXPORT OPTIONS DROPDOWN ========== */
.export-dropdown {
    position: relative;
    display: inline-block;
}

.export-dropdown-content {
    display: none;
    position: absolute;
    right: 0;
    background: white;
    min-width: 160px;
    box-shadow: 0 8px 16px rgba(0,0,0,0.1);
    border-radius: 12px;
    z-index: 1;
    overflow: hidden;
}

.export-dropdown-content a {
    display: block;
    padding: 0.75rem 1rem;
    text-decoration: none;
    color: #333;
    transition: background 0.2s;
}

.export-dropdown-content a:hover {
    background: #e3eefb;
}

.export-dropdown:hover .export-dropdown-content {
    display: block;
}
    </style>
    <link rel="stylesheet" href="assets/responsive.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
    <i class="fas fa-bars"></i>
</button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
    <aside class="sidebar">
        <div class="welcome-card">
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Administrator'); ?></div>
        </div>
        <nav>
            <ul>
                <li><a href="main_dashboard.php"><i class="fa-solid fa-display fa-lg" style="color: rgb(255, 255, 255);"></i>Dashboard</a></li>
                <li><a href="user_settings.php"><i class="fa-solid fa-users fa-lg" style="color: rgb(8, 79, 204);"></i> User Management</a></li>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                <li><a href="department_management.php"><i class="fa-solid fa-building-columns fa-lg" style="color: rgb(255, 212, 59);"></i>Department Management</a></li>
                <?php endif; ?>
                 <li><a href="admin_link_users.php"><i class="fa-solid fa-link fa-lg" style="color: rgb(255, 212, 59);"></i>Link Users</a></li>
                <li><a href="manage_students.php"><i class="fa-solid fa-users fa-lg" style="color: rgb(120, 222, 8);"></i>Student Management</a></li>
                <li><a href="mark_attendance.php"><i class="fa-solid fa-thumbtack fa-rotate-by fa-lg" style="color: rgb(242, 52, 8); --fa-rotate-angle: 65deg;"></i>Mark Attendance</a></li>
                <li><a href="attendance_report_advanced.php" class="active"><i class="fa-solid fa-clipboard fa-lg" style="color: rgb(255, 255, 255);"></i>Advanced Reports</a></li>
                <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket fa-lg" style="color: rgb(242, 52, 8);"></i>Logout</a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1><i class="fa-solid fa-chart-pie fa-shake fa-xl" style="color: rgb(111, 213, 30);"></i> Students' Attendance Reports</h1>
            <div><?php echo date('l, F j, Y'); ?></div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="attendance_report_advanced.php" id="filterForm">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label>Department</label>
                        <select name="department_id">
                            <option value="">All Departments</option>
                            <?php foreach ($depts as $d): ?>
                            <option value="<?= $d['department_id'] ?>" <?= $filters['department_id'] == $d['department_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($d['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Course</label>
                        <select name="course_id">
                            <option value="">All Courses</option>
                            <?php foreach ($courses as $c): ?>
                            <option value="<?= $c['course_id'] ?>" <?= $filters['course_id'] == $c['course_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['name'] . ' (' . $c['code'] . ')') ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Course Unit</label>
                        <select name="course_unit_id">
                            <option value="">All Units</option>
                            <?php foreach ($units as $u): ?>
                            <option value="<?= $u['course_unit_id'] ?>" <?= $filters['course_unit_id'] == $u['course_unit_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['name'] . ' (' . $u['code'] . ')') ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Session</label>
                        <select name="session_id">
                            <option value="">All Sessions</option>
                            <?php foreach ($sessions as $s): ?>
                            <option value="<?= $s['session_id'] ?>" <?= $filters['session_id'] == $s['session_id'] ? 'selected' : '' ?>>
                                <?= date('M d, Y', strtotime($s['session_date'])) . ' - ' . htmlspecialchars($s['unit_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Student ID</label>
                        <input type="text" name="student_id" placeholder="Enter student ID" value="<?= htmlspecialchars($filters['student_id']) ?>">
                    </div>
                    <div class="filter-group">
                        <label>Date From</label>
                        <input type="date" name="date_from" value="<?= htmlspecialchars($filters['date_from']) ?>">
                    </div>
                    <div class="filter-group">
                        <label>Date To</label>
                        <input type="date" name="date_to" value="<?= htmlspecialchars($filters['date_to']) ?>">
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All</option>
                            <option value="present" <?= $filters['status'] == 'present' ? 'selected' : '' ?>>Present</option>
                            <option value="absent" <?= $filters['status'] == 'absent' ? 'selected' : '' ?>>Absent</option>
                        </select>
                    </div>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-filter"></i>Apply Filters
                    </button>
                    <a href="attendance_report_advanced.php" class="btn-secondary">
                        <i class="fas fa-times"></i>Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3>Total Records</h3>
                    <div class="number"><?= $totalRecords ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3>Present</h3>
                    <div class="number"><?= $presentCount ?> (<?= $presentPercent ?>%)</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h3>Absent</h3>
                    <div class="number"><?= $absentCount ?> (<?= $absentPercent ?>%)</div>
                </div>
            </div>
        </div>

        <!-- Export Buttons -->
        <div class="export-section">
            <button class="btn-success" onclick="exportToExcel()">
                <i class="fas fa-file-excel"></i> Export to Excel
            </button>
            <button class="btn-danger" onclick="exportToPDF()">
                <i class="fas fa-file-pdf"></i> Export to PDF
            </button>
            <a href="main_dashboard.php" class="btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        <!-- Loading Overlay -->
        <div class="loading-overlay" id="loadingOverlay">
            <div class="loading-spinner"></div>
        </div>

        <!-- Attendance Table -->
        <div class="table-container">
            <table id="attendanceTable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Roll No</th>
                        <th>Department</th>
                        <th>Course</th>
                        <th>Course Unit</th>
                        <th>Session</th>
                        <th>Instructor</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendanceRecords)): ?>
                    <tr>
                        <td colspan="11" style="text-align:center; color:#7a9bc2;">No attendance records found.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($attendanceRecords as $record): ?>
                        <tr>
                            <td><?= date('M d, Y', strtotime($record['date'])) ?></td>
                            <td><?= htmlspecialchars($record['student_id']) ?></td>
                            <td><?= htmlspecialchars($record['student_name']) ?></td>
                            <td><?= htmlspecialchars($record['roll_number']) ?></td>
                            <td><?= htmlspecialchars($record['department_name'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($record['course_name'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($record['unit_name'] ?? '—') ?></td>
                            <td>
                                <?php if ($record['session_date']): ?>
                                    <?= date('M d', strtotime($record['session_date'])) ?> 
                                    <?= substr($record['session_start'] ?? '', 0, 5) ?>
                                    <?= $record['session_topic'] ? '<br><small>' . htmlspecialchars($record['session_topic']) . '</small>' : '' ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($record['instructor_name'] ?? '—') ?></td>
                            <td><?= date('h:i A', strtotime($record['time'])) ?></td>
                            <td>
                                <span class="status-badge <?= $record['status'] == 'present' ? 'status-present' : 'status-absent' ?>">
                                    <?= ucfirst($record['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="table-scroll-indicator">← Scroll horizontally to see more →</div>

        <!-- Footer -->
        <div class="footer-note">
            <div>
                <strong>Run:</strong> main
                "C:\xampp\htdocs\attendance_system\attendance_report_advanced.php" Complete Attendance Management System in PHP + MySQL
            </div>
            <div>
                <span class="badge">v1.0.0</span> @ 2026 All Rights Reserved
            </div>
            <div class="weather">
                <span><i class="fas fa-cloud-sun"></i> <?= $weatherString ?></span>
                <span><i class="far fa-clock"></i> <?= date('H:i') ?></span>
            </div>
        </div>
    </main>

    <script>
        // Show loading overlay
        function showLoading() {
            document.getElementById('loadingOverlay').style.display = 'flex';
        }

        // Hide loading overlay
        function hideLoading() {
            document.getElementById('loadingOverlay').style.display = 'none';
        }

        // Export to Excel
        function exportToExcel() {
            showLoading();
            
            // Get current filters
            const formData = new FormData(document.getElementById('filterForm'));
            const params = new URLSearchParams(formData).toString();
            
            // Redirect to export endpoint
            window.location.href = 'export_excel.php?' + params;
            
            setTimeout(hideLoading, 2000);
        }

        // Export to PDF
        function exportToPDF() {
            showLoading();
            
            // Get current filters
            const formData = new FormData(document.getElementById('filterForm'));
            const params = new URLSearchParams(formData).toString();
            
            // Redirect to export endpoint
            window.location.href = 'export_pdf.php?' + params;
            
            setTimeout(hideLoading, 2000);
        }

        // Auto-submit on filter change (optional)
        document.querySelectorAll('.filter-group select, .filter-group input').forEach(element => {
            element.addEventListener('change', function() {
                // Uncomment to auto-submit on change
                // document.getElementById('filterForm').submit();
            });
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

// ========================================
// TABLE ENHANCEMENTS
// ========================================

document.addEventListener('DOMContentLoaded', function() {
    
    // Detect if table is scrollable
    const tables = document.querySelectorAll('.table-container');
    tables.forEach(container => {
        if (container.scrollWidth > container.clientWidth) {
            container.classList.add('scrollable');
        }
        
        // Add scroll indicator on scroll
        container.addEventListener('scroll', function() {
            const isScrollable = this.scrollWidth > this.clientWidth;
            if (isScrollable) {
                this.classList.add('scrollable');
            }
        });
    });
    
    // Make tables sortable (if they have sortable headers)
    const sortableHeaders = document.querySelectorAll('th.sortable');
    sortableHeaders.forEach(header => {
        header.addEventListener('click', function() {
            const table = this.closest('table');
            const columnIndex = this.cellIndex;
            const currentSort = this.classList.contains('sort-asc') ? 'asc' : 
                               (this.classList.contains('sort-desc') ? 'desc' : null);
            
            // Remove sort classes from all headers
            table.querySelectorAll('th').forEach(th => {
                th.classList.remove('sort-asc', 'sort-desc');
            });
            
            // Set new sort direction
            let newSort = 'asc';
            if (currentSort === 'asc') newSort = 'desc';
            this.classList.add(`sort-${newSort}`);
            
            // Sort the table
            sortTable(table, columnIndex, newSort);
        });
    });
    
    // Table search functionality
    const searchInput = document.querySelector('.table-search input');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const table = document.querySelector('.table-container table');
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                let text = '';
                row.querySelectorAll('td').forEach(cell => {
                    text += cell.textContent.toLowerCase() + ' ';
                });
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
});

// Sort table function
function sortTable(table, columnIndex, direction) {
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort((a, b) => {
        let aValue = a.cells[columnIndex]?.textContent.trim() || '';
        let bValue = b.cells[columnIndex]?.textContent.trim() || '';
        
        // Try numeric comparison first
        const aNum = parseFloat(aValue);
        const bNum = parseFloat(bValue);
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return direction === 'asc' ? aNum - bNum : bNum - aNum;
        }
        
        // String comparison
        return direction === 'asc' ? 
            aValue.localeCompare(bValue) : 
            bValue.localeCompare(aValue);
    });
    
    rows.forEach(row => tbody.appendChild(row));
}

// Export table to CSV
function exportTableToCSV(tableId, filename = 'attendance_report.csv') {
    const table = document.getElementById(tableId) || document.querySelector('table');
    const rows = table.querySelectorAll('tr');
    const csv = [];
    
    rows.forEach(row => {
        const rowData = [];
        row.querySelectorAll('th, td').forEach(cell => {
            let text = cell.textContent.trim();
            // Remove status badges from text
            text = text.replace(/[✓✅✗❌]/g, '').trim();
            rowData.push(`"${text.replace(/"/g, '""')}"`);
        });
        csv.push(rowData.join(','));
    });
    
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
    URL.revokeObjectURL(link.href);
}
    </script>
</body>
</html>