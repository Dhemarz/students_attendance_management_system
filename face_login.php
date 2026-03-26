<?php
// face_login.php - simulates face recognition by logging in a demo account
session_start();
require_once 'config.php';

header('Content-Type: application/json');

// predefined demo user (must exist in DB)
$demoUsername = 'demoface';
$demoPasswordHash = password_hash('demo123', PASSWORD_DEFAULT); // we'll ensure it exists

// first, check if demoface exists, if not create it (so it works out-of-the-box)
try {
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$demoUsername]);
    $exists = $check->fetch();

    if (!$exists) {
        // create demo user with fullname
        $insert = $pdo->prepare("INSERT INTO users (username, fullname, password) VALUES (?, ?, ?)");
        $insert->execute([$demoUsername, 'Demo Face User', password_hash('demo123', PASSWORD_DEFAULT)]);
    }
} catch (Exception $e) {
    // if table missing, etc – return error
    echo json_encode(['success' => false, 'message' => 'Face login unavailable (DB error)']);
    exit;
}

// simulate face authentication: always log in as demoface
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$demoUsername]);
$user = $stmt->fetch();

if ($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['fullname'] = $user['fullname'];
    echo json_encode(['success' => true, 'redirect' => 'dashboard.php']);
} else {
    echo json_encode(['success' => false, 'message' => 'Face user not configured.']);
}
?>