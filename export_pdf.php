<?php
// export_pdf.php - Export attendance data to PDF with letterhead and logo
session_start();
require_once 'config.php';
require_once 'tcpdf/tcpdf.php'; // Make sure TCPDF is installed

if (!isset($_SESSION['user_id'])) {
    die('Unauthorized');
}

// Get logged-in user's name
$printedBy = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'Administrator';

// Get filters (same as in report page)
$filters = [
    'department_id' => $_GET['department_id'] ?? '',
    'course_id' => $_GET['course_id'] ?? '',
    'unit_id' => $_GET['unit_id'] ?? '',
    'session_id' => $_GET['session_id'] ?? '',
    'student_id' => $_GET['student_id'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'status' => $_GET['status'] ?? ''
];

// Build query (using correct column names)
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
if (!empty($filters['unit_id'])) {
    $whereConditions[] = "cs.course_unit_id = ?";
    $params[] = $filters['unit_id'];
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

// Calculate statistics
$total = count($records);
$present = 0;
$absent = 0;
foreach ($records as $r) {
    if ($r['status'] == 'present') $present++;
    else $absent++;
}
$presentPercent = $total > 0 ? round(($present/$total)*100, 1) : 0;
$absentPercent = $total > 0 ? round(($absent/$total)*100, 1) : 0;

// Create PDF class with custom header/footer
class MYPDF extends TCPDF {
    private function addLogo() {
        // Try JPEG first (no alpha issues)
        $jpegPath = 'assets/logo.jpg';
        if (file_exists($jpegPath)) {
            $this->Image($jpegPath, 10, 10, 30, '', 'JPEG', '', 'T', false, 300, '', false, false, 0, false, false, false);
            return true;
        }
        // Fallback to PNG (may cause alpha error, but we try)
        $pngPath = 'assets/logo.png';
        if (file_exists($pngPath)) {
            // Use PNG with error suppression (in case of alpha)
            @$this->Image($pngPath, 10, 10, 30, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
            // If it fails, we ignore; the text fallback will still appear
            return true;
        }
        return false;
    }

    public function Header() {
        // Try to add logo
        $this->addLogo();
        
        // Institution name (always shown)
        $this->SetY(10);
        $this->SetFont('helvetica', 'B', 18);
        $this->Cell(0, 15, 'Luyanzi Institute of Technology', 0, false, 'C', 0, '', 0, false, 'M', 'M');
        $this->Ln();
        $this->SetFont('helvetica', '', 12);
        $this->Cell(0, 15, 'Students Attendance Report', 0, false, 'C', 0, '', 0, false, 'M', 'M');
        $this->Ln(15);
        
        // Printed by and date
        $this->SetFont('helvetica', 'I', 9);
        $this->Cell(0, 6, 'Printed by: ' . $_SESSION['fullname'] ?? 'Administrator' . ' on ' . date('F j, Y H:i:s'), 0, 1, 'R');
        $this->Ln(5);
    }

    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

// Create new PDF document
$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Attendance System');
$pdf->SetAuthor($_SESSION['fullname'] ?? 'Administrator');
$pdf->SetTitle('Attendance Report - ' . date('Y-m-d'));
$pdf->SetSubject('Attendance Data');

// Set margins
$pdf->SetMargins(15, 50, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(15);

// Add a page
$pdf->AddPage();

// Filter Summary
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 10, 'Filter Criteria', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 10);
$filterCount = 0;
foreach ($filters as $key => $value) {
    if (!empty($value)) {
        $pdf->Cell(50, 6, ucfirst(str_replace('_', ' ', $key)) . ':', 0, 0, 'L');
        $pdf->Cell(0, 6, htmlspecialchars($value), 0, 1, 'L');
        $filterCount++;
    }
}
if ($filterCount == 0) {
    $pdf->Cell(0, 6, 'No filters applied - showing all records', 0, 1, 'L');
}
$pdf->Ln(5);

// Statistics
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 10, 'Summary Statistics', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(60, 7, 'Total Records: ' . $total, 0, 0, 'L');
$pdf->Cell(60, 7, 'Present: ' . $present . ' (' . $presentPercent . '%)', 0, 0, 'L');
$pdf->Cell(60, 7, 'Absent: ' . $absent . ' (' . $absentPercent . '%)', 0, 1, 'L');
$pdf->Ln(5);

// Table Header
$pdf->SetFillColor(31, 111, 208);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 8);
$pdf->Cell(18, 8, 'Date', 1, 0, 'C', 1);
$pdf->Cell(18, 8, 'Student ID', 1, 0, 'C', 1);
$pdf->Cell(28, 8, 'Name', 1, 0, 'C', 1);
$pdf->Cell(20, 8, 'Roll No', 1, 0, 'C', 1);
$pdf->Cell(25, 8, 'Department', 1, 0, 'C', 1);
$pdf->Cell(25, 8, 'Course', 1, 0, 'C', 1);
$pdf->Cell(25, 8, 'Unit', 1, 0, 'C', 1);
$pdf->Cell(18, 8, 'Time', 1, 0, 'C', 1);
$pdf->Cell(15, 8, 'Status', 1, 1, 'C', 1);

// Table Data
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', '', 7);

$fill = false;
foreach ($records as $r) {
    // Set background color based on status
    if ($r['status'] == 'present') {
        $pdf->SetFillColor(223, 240, 216); // light green
    } else {
        $pdf->SetFillColor(254, 226, 225); // light red
    }
    
    $pdf->Cell(18, 6, date('Y-m-d', strtotime($r['date'])), 1, 0, 'L', true);
    $pdf->Cell(18, 6, htmlspecialchars($r['student_id']), 1, 0, 'L', true);
    $pdf->Cell(28, 6, substr(htmlspecialchars($r['student_name']), 0, 15), 1, 0, 'L', true);
    $pdf->Cell(20, 6, htmlspecialchars($r['roll_number']), 1, 0, 'L', true);
    $pdf->Cell(25, 6, substr(htmlspecialchars($r['department_name'] ?? '—'), 0, 12), 1, 0, 'L', true);
    $pdf->Cell(25, 6, substr(htmlspecialchars($r['course_name'] ?? '—'), 0, 12), 1, 0, 'L', true);
    $pdf->Cell(25, 6, substr(htmlspecialchars($r['unit_name'] ?? '—'), 0, 12), 1, 0, 'L', true);
    $pdf->Cell(18, 6, date('h:i A', strtotime($r['time'])), 1, 0, 'L', true);
    $pdf->Cell(15, 6, ucfirst($r['status']), 1, 1, 'L', true);
    
    $fill = !$fill;
}

// Output PDF
$pdf->Output('attendance_report_' . date('Y-m-d') . '.pdf', 'D');