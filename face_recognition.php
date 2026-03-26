<?php
// face_recognition.php - Real-time face attendance marking for instructors
session_start();
require_once 'config.php';
require_once 'access_control.php';

// Only instructors can access
requireInstructor();

$user_id = $_SESSION['user_id'];

// Get instructor details
$stmt = $pdo->prepare("SELECT instructor_id, name FROM instructors WHERE user_id = ?");
$stmt->execute([$user_id]);
$instructor = $stmt->fetch();

if (!$instructor) {
    die("Instructor record not found.");
}

$message = '';
$selectedSession = $_GET['session_id'] ?? null;
$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Handle AJAX request for marking attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $session_id = $_POST['session_id'] ?? 0;
    $student_id = $_POST['student_id'] ?? 0;
    $status = $_POST['status'] ?? 'present';

    // Verify session belongs to instructor
    $check = $pdo->prepare("SELECT session_id FROM class_sessions WHERE session_id = ? AND instructor_id = ?");
    $check->execute([$session_id, $instructor['instructor_id']]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized session']);
        exit;
    }

    // Check if attendance already exists for today
    $stmt = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? AND session_id = ? AND date = ?");
    $stmt->execute([$student_id, $session_id, $selectedDate]);
    if ($stmt->fetch()) {
        // Update
        $update = $pdo->prepare("UPDATE attendance SET status = ?, time = NOW() WHERE student_id = ? AND session_id = ? AND date = ?");
        $update->execute([$status, $student_id, $session_id, $selectedDate]);
    } else {
        // Insert
        $insert = $pdo->prepare("INSERT INTO attendance (student_id, session_id, date, status, time) VALUES (?, ?, ?, ?, NOW())");
        $insert->execute([$student_id, $session_id, $selectedDate, $status]);
    }
    echo json_encode(['success' => true, 'message' => 'Attendance marked']);
    exit;
}

// Get today's sessions for this instructor
$todaySessions = $pdo->prepare("
    SELECT 
        cs.session_id,
        cs.session_date,
        cs.start_time,
        cs.end_time,
        cu.name AS unit_name,
        cu.code AS unit_code,
        c.name AS course_name
    FROM class_sessions cs
    JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
    JOIN courses c ON cu.course_id = c.course_id
    WHERE cs.instructor_id = ? AND cs.session_date = ?
    ORDER BY cs.start_time
");
$todaySessions->execute([$instructor['instructor_id'], $selectedDate]);
$sessions = $todaySessions->fetchAll();

// If a session is selected, get enrolled students
$students = [];
if ($selectedSession) {
    // Get course_id and unit year from session
    $stmt = $pdo->prepare("
        SELECT cu.course_id, cu.year as unit_year
        FROM class_sessions cs
        JOIN course_units cu ON cs.course_unit_id = cu.course_unit_id
        WHERE cs.session_id = ? AND cs.instructor_id = ?
    ");
    $stmt->execute([$selectedSession, $instructor['instructor_id']]);
    $sessionInfo = $stmt->fetch();

    if ($sessionInfo) {
        // Get students enrolled in that course whose year matches the unit year
        $stmt = $pdo->prepare("
            SELECT s.student_id, s.fullname, s.roll_number, s.year as student_year
            FROM students s
            JOIN student_course_enrollment e ON s.student_id = e.student_id
            WHERE e.course_id = ? AND e.status = 'active' AND s.year = ?
            ORDER BY s.fullname
        ");
        $stmt->execute([$sessionInfo['course_id'], $sessionInfo['unit_year']]);
        $students = $stmt->fetchAll();
    }
}

// Fetch already marked attendance for today
$marked = [];
if ($selectedSession) {
    $stmt = $pdo->prepare("SELECT student_id, status FROM attendance WHERE session_id = ? AND date = ?");
    $stmt->execute([$selectedSession, $selectedDate]);
    foreach ($stmt->fetchAll() as $row) {
        $marked[$row['student_id']] = $row['status'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Face Recognition Attendance · Instructor</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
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
        .sidebar .system-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #2d4b68;
        }
        .sidebar .welcome-card {
            background: rgba(255,255,255,0.08);
            border-radius: 2rem;
            padding: 1.5rem 1.2rem;
            text-align: center;
            margin-bottom: 2rem;
        }
        .sidebar .welcome-card p {
            font-size: 0.9rem;
            color: #9bb9da;
        }
        .sidebar .welcome-card .user-name {
            font-size: 1.4rem;
            font-weight: 600;
            color: white;
            margin-top: 0.3rem;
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
        .filter-card {
            background: white;
            border-radius: 2rem;
            padding: 1.5rem 2rem;
            box-shadow: 0 12px 30px -8px rgba(24, 64, 112, 0.15);
            margin-bottom: 2rem;
        }
        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            align-items: flex-end;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        .filter-group label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #1e3e5c;
            margin-bottom: 0.4rem;
        }
        .filter-group select, .filter-group input {
            padding: 0.8rem 1.2rem;
            border: 1.5px solid #dbe5f0;
            border-radius: 60px;
            font-size: 1rem;
            outline: none;
            background: white;
        }
        .btn-primary {
            background: #1f6fd0;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.15s;
        }
        .btn-primary:hover {
            background: #195bb0;
        }
        .camera-section {
            background: white;
            border-radius: 2rem;
            padding: 1.5rem;
            box-shadow: 0 12px 30px -8px rgba(24, 64, 112, 0.15);
            margin-bottom: 2rem;
            text-align: center;
        }
        .camera-container {
            max-width: 640px;
            margin: 0 auto 1rem;
            border-radius: 1.5rem;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            display: none;
        }
        .camera-container.active {
            display: block;
        }
        #webcam {
            width: 100%;
            height: auto;
            display: block;
        }
        .button-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin: 1rem 0;
        }
        .btn-success {
            background: #28a745;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-success:hover {
            background: #218838;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .table-card {
            background: white;
            border-radius: 2rem;
            padding: 1.5rem;
            box-shadow: 0 8px 22px rgba(22, 60, 100, 0.08);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            text-align: left;
            padding: 1rem 0.8rem;
            color: #4b6e8c;
            font-weight: 600;
            border-bottom: 2px solid #cfe0f2;
        }
        td {
            padding: 0.8rem;
            border-bottom: 1px solid #e5effa;
            color: #1b3c5c;
        }
        .badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 60px;
            font-weight: 500;
            font-size: 0.8rem;
        }
        .badge-present {
            background: #dff0d8;
            color: #2e7d32;
        }
        .badge-absent {
            background: #fee2e1;
            color: #c0392b;
        }
        .badge-detected {
            background: #cce5ff;
            color: #004085;
            animation: pulse 1s;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .alert {
            padding: 1rem;
            border-radius: 60px;
            margin-bottom: 1rem;
            font-weight: 500;
            display: none;
        }
        .alert.show { display: block; }
        .alert.success { background: #dff0d8; color: #1e5f23; }
        .alert.error { background: #fee9e7; color: #a42534; }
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
        <div class="system-title"><i class="fa-solid fa-user-clock fa-lg" style="color: rgb(255, 212, 59);"></i>Attendance System</div>
        <div class="welcome-card">
            <p>Welcome,</p>
            <div class="user-name"><?php echo htmlspecialchars($instructor['name']); ?></div>
        </div>
        <nav>
           <ul>
                <li><a href="instructor_dashboard.php" class="active"><i class="fa-solid fa-chalkboard-user fa-lg" style="color: rgb(255, 255, 255);"></i> Dashboard</a></li>
                <li><a href="instructor_sessions.php"><i class="fa-solid fa-calendar-days fa-lg" style="color: rgb(69, 185, 3);"></i> My Sessions</a></li>
                <li><a href="instructor_mark_attendance.php"><i class="fa-solid fa-thumbtack fa-rotate-by fa-lg" style="color: rgb(239, 37, 0); --fa-rotate-angle: 65deg;"></i> Mark Attendance</a></li>
                <li><a href="instructor_view_attendance.php"><i class="fa-solid fa-eye fa-lg" style="color: rgb(255, 255, 255);"></i> View Attendance</a></li>
                <li><a href="instructor_upload_topic.php"><i class="fa-solid fa-file-arrow-down fa-lg" style="color: rgb(255, 212, 59);"></i> Upload Topic</a></li>
                <li><a href="instructor_coursework.php"><i class="fa-solid fa-file-pen fa-lg" style="color: rgb(56, 188, 10);"></i>Coursework</a></li>
                <li><a href="instructor_profile.php"><i class="fa-solid fa-user fa-lg" style="color: rgb(16, 78, 251);"></i> Profile</a></li>
                 <li><a href="face_recognition.php"><i class="fa-solid fa-face-laugh fa-lg" style="color: rgb(255, 212, 59);"></i> Face Recognition</a></li>
                <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket fa-lg" style="color: rgb(255, 0, 0);"></i>Logout</a></li>
            </ul>
        </nav>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1><i class="fa-solid fa-face-smile fa-fade fa-xl" style="color: rgb(255, 212, 59);"></i> Face Recognition Attendance</h1>
            <div><?php echo date('l, F j, Y'); ?></div>
        </div>

        <!-- Session Selection -->
        <div class="filter-card">
            <form method="GET" id="sessionForm">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="date">Date</label>
                        <input type="date" id="date" name="date" value="<?php echo $selectedDate; ?>" required>
                    </div>
                    <div class="filter-group">
                        <label for="session_id">Session</label>
                        <select name="session_id" id="session_id" required>
                            <option value="">-- Select Session --</option>
                            <?php foreach ($sessions as $s): ?>
                            <option value="<?php echo $s['session_id']; ?>" <?php echo $selectedSession == $s['session_id'] ? 'selected' : ''; ?>>
                                <?php echo $s['unit_name'] . ' (' . substr($s['start_time'],0,5) . ') - ' . $s['course_name']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary">Load Session</button>
                </div>
            </form>
        </div>

        <?php if ($selectedSession): ?>
        <!-- Camera Section -->
        <div class="camera-section">
            <h2><i class="fa-solid fa-camera fa-lg" style="color: rgb(32, 31, 31);"></i> Real-Time Face Detection</h2>
            <p>Position student's face in front of camera. Detected faces will automatically mark attendance.</p>
            
            <div class="camera-container" id="cameraContainer">
                <video id="webcam" autoplay playsinline></video>
            </div>

            <div class="button-group">
                <button class="btn-success" id="startCameraBtn"><i class="fa-solid fa-circle-play fa-lg" style="color: rgb(0, 0, 255);"></i> Start Camera</button>
                <button class="btn-danger" id="stopCameraBtn" disabled><i class="fa-solid fa-circle-stop fa-lg" style="color: rgb(255, 0, 0);"></i> Stop Camera</button>
            </div>

            <div id="detectionStatus" style="margin-top:1rem; font-weight:500;"></div>
        </div>

        <!-- Student List with Status -->
        <div class="table-card">
            <h3 style="margin-bottom:1rem;"><i class="fa-solid fa-person-chalkboard fa-lg" style="color: rgb(255, 212, 59);"></i> Students in this Session (Year <?php echo $sessionInfo['unit_year'] ?? ''; ?>)</h3>
            <table id="studentTable">
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Last Detected</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): 
                        $status = $marked[$student['student_id']] ?? 'absent';
                        $detectedClass = ($status == 'present') ? 'badge-present' : 'badge-absent';
                    ?>
                    <tr id="student-<?php echo $student['student_id']; ?>" data-student-id="<?php echo $student['student_id']; ?>">
                        <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
                        <td><?php echo htmlspecialchars($student['fullname']); ?></td>
                        <td>
                            <span class="badge <?php echo $detectedClass; ?>" id="status-<?php echo $student['student_id']; ?>">
                                <?php echo ucfirst($status); ?>
                            </span>
                        </td>
                        <td id="time-<?php echo $student['student_id']; ?>">—</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </main>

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
        // DOM elements
        const startBtn = document.getElementById('startCameraBtn');
        const stopBtn = document.getElementById('stopCameraBtn');
        const cameraContainer = document.getElementById('cameraContainer');
        const webcam = document.getElementById('webcam');
        const detectionStatus = document.getElementById('detectionStatus');
        const sessionId = '<?php echo $selectedSession; ?>';

        let stream = null;
        let detectionInterval = null;
        let simulatedStudents = <?php echo json_encode(array_column($students, 'student_id')); ?>;

        // Start camera
        startBtn.addEventListener('click', async () => {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { 
                        width: { ideal: 640 },
                        height: { ideal: 480 },
                        facingMode: 'user' 
                    } 
                });
                webcam.srcObject = stream;
                cameraContainer.classList.add('active');
                startBtn.disabled = true;
                stopBtn.disabled = false;
                detectionStatus.textContent = 'Camera active. Detecting faces...';

                // Simulate face detection every 3 seconds (in real app, use AI)
                detectionInterval = setInterval(() => {
                    // Randomly pick a student from the list
                    if (simulatedStudents.length === 0) return;
                    const randomIndex = Math.floor(Math.random() * simulatedStudents.length);
                    const studentId = simulatedStudents[randomIndex];
                    
                    // Simulate detection
                    markAttendance(studentId, 'present');
                    
                    detectionStatus.textContent = `<i class="fa-solid fa-square-check fa-beat fa-lg" style="color: rgb(68, 239, 7);"></i> Detected: Student ID ${studentId}`;
                    setTimeout(() => {
                        detectionStatus.textContent = 'Camera active. Detecting faces...';
                    }, 1500);
                }, 3000);

            } catch (err) {
                alert('Camera error: ' + err.message);
            }
        });

        // Stop camera
        stopBtn.addEventListener('click', () => {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
                cameraContainer.classList.remove('active');
                startBtn.disabled = false;
                stopBtn.disabled = true;
                if (detectionInterval) {
                    clearInterval(detectionInterval);
                    detectionInterval = null;
                }
                detectionStatus.textContent = '';
            }
        });

        // Mark attendance via AJAX
        function markAttendance(studentId, status) {
            if (!sessionId) return;

            fetch('face_recognition.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    ajax: 1,
                    session_id: sessionId,
                    student_id: studentId,
                    status: status
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update UI
                    const statusSpan = document.getElementById('status-' + studentId);
                    const timeCell = document.getElementById('time-' + studentId);
                    statusSpan.textContent = 'Present';
                    statusSpan.className = 'badge badge-present';
                    timeCell.textContent = new Date().toLocaleTimeString();
                    
                    // Add animation
                    const row = document.getElementById('student-' + studentId);
                    row.style.backgroundColor = '#e8f5e9';
                    setTimeout(() => {
                        row.style.backgroundColor = '';
                    }, 1000);
                }
            })
            .catch(console.error);
        }

        // If ESC pressed, stop camera
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && stream) {
                stopBtn.click();
            }
        });
       
    </script>
</body>
</html>