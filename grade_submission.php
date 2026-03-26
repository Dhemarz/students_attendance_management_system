<?php
// grade_submission.php – Mark a student submission (corrected)
session_start();
require_once 'config.php';
require_once 'access_control.php';
requireInstructor();

$submission_id = intval($_GET['submission_id']);
$message = '';

// Get instructor_id from session user_id
$stmt = $pdo->prepare("SELECT instructor_id FROM instructors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$instructor = $stmt->fetch();
if (!$instructor) {
    die('Instructor record not found.');
}
$instructor_id = $instructor['instructor_id'];

// Fetch submission details including the assignment's instructor_id
$stmt = $pdo->prepare("
    SELECT s.*, c.title AS assignment_title, st.fullname, st.roll_number, c.instructor_id AS coursework_instructor_id
    FROM submissions s
    JOIN coursework c ON s.coursework_id = c.coursework_id
    JOIN students st ON s.student_id = st.student_id
    WHERE s.submission_id = ?
");
$stmt->execute([$submission_id]);
$submission = $stmt->fetch();

if (!$submission) {
    die('Submission not found.');
}

// Verify the instructor owns the assignment
if ($submission['coursework_instructor_id'] != $instructor_id) {
    die('Unauthorized.');
}

// Handle form submission (grading)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $marks = intval($_POST['marks']);
    $feedback = trim($_POST['feedback']);
    $stmt = $pdo->prepare("UPDATE submissions SET marks = ?, feedback = ?, marked_at = NOW() WHERE submission_id = ?");
    if ($stmt->execute([$marks, $feedback, $submission_id])) {
        $message = '<div class="alert success">Grade saved successfully.</div>';
        // Re‑fetch the updated submission (including joined data)
        $stmt = $pdo->prepare("
            SELECT s.*, c.title AS assignment_title, st.fullname, st.roll_number, c.instructor_id AS coursework_instructor_id
            FROM submissions s
            JOIN coursework c ON s.coursework_id = c.coursework_id
            JOIN students st ON s.student_id = st.student_id
            WHERE s.submission_id = ?
        ");
        $stmt->execute([$submission_id]);
        $submission = $stmt->fetch();
    } else {
        $message = '<div class="alert error">Failed to save grade.</div>';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Grade Submission</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Inter',sans-serif; background:#f0f5fd; padding:2rem; }
        .card { background:white; border-radius:2rem; padding:2rem; max-width:600px; margin:0 auto; box-shadow:0 12px 30px -8px rgba(24,64,112,0.15); }
        .form-group { margin-bottom:1rem; }
        label { font-weight:600; display:block; margin-bottom:0.3rem; }
        input, textarea { width:100%; padding:0.7rem; border:1px solid #ddd; border-radius:0.5rem; }
        .btn { background:#1f6fd0; color:white; border:none; padding:0.7rem 1.5rem; border-radius:60px; cursor:pointer; display:inline-block; text-decoration:none; margin-right:0.5rem; }
        .btn-secondary { background:#6c757d; }
        .alert { padding:1rem; border-radius:1rem; margin-bottom:1rem; }
        .success { background:#dff0d8; color:#1e5f23; }
        .error { background:#fee9e7; color:#a42534; }
        .file-link { color:#1f6fd0; }
    </style>
    <link rel="stylesheet" href="assets/responsive.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <div class="card">
        <h1>Grade Submission</h1>
        <?= $message ?>
        <p><strong>Student:</strong> <?= htmlspecialchars($submission['fullname']) ?> (<?= htmlspecialchars($submission['roll_number']) ?>)</p>
        <p><strong>Assignment:</strong> <?= htmlspecialchars($submission['assignment_title']) ?></p>
        <p><strong>Submitted:</strong> <?= $submission['submitted_at'] ?></p>
        <p><a href="<?= $submission['file_path'] ?>" target="_blank" class="file-link"><i class="fa-solid fa-file-arrow-down fa-lg" style="color: rgb(56, 188, 10);"></i> Download Submission</a></p>
        <hr>
        <form method="POST">
            <div class="form-group">
                <label>Marks (out of 100)</label>
                <input type="number" name="marks" value="<?= $submission['marks'] ?>" min="0" max="100" required>
            </div>
            <div class="form-group">
                <label>Feedback</label>
                <textarea name="feedback" rows="4"><?= htmlspecialchars($submission['feedback']) ?></textarea>
            </div>
            <button type="submit" class="btn">Save Grade</button>
            <a href="instructor_coursework.php?tab=assignments" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</body>
</html>