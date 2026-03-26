<?php
// register_face.php - Complete updated version with proper password handling
session_start();
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $faceImageData = $_POST['face_image'] ?? '';
    $role = $_POST['role'] ?? 'student';

    // Validation
    if (empty($fullname) || empty($username) || empty($password) || empty($confirm)) {
        $error = 'All fields are required.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 4) {
        $error = 'Password must be at least 4 characters.';
    } elseif (empty($faceImageData)) {
        $error = 'Face image is required. Please capture your face.';
    } else {
        // Check duplicate username
        $check = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetch()) {
            $error = 'Username already taken.';
        } else {
            // Process face image: decode and save
            $imageParts = explode(',', $faceImageData);
            if (count($imageParts) !== 2) {
                $error = 'Invalid image data.';
            } else {
                $imageData = base64_decode($imageParts[1]);
                if (!$imageData) {
                    $error = 'Image decoding failed.';
                } else {
                    $uploadDir = 'uploads/faces/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $filename = uniqid('face_', true) . '.jpg';
                    $filepath = $uploadDir . $filename;

                    if (file_put_contents($filepath, $imageData)) {
                        // Generate password hash with multiple attempts to ensure proper length
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        
                        // Verify hash length (should be 60 characters for bcrypt)
                        if (strlen($hashedPassword) < 60) {
                            // If hash is too short, try with a different algorithm
                            error_log("Initial hash too short for user $username: " . strlen($hashedPassword));
                            $hashedPassword = password_hash($password . '_attendance_salt', PASSWORD_BCRYPT);
                            
                            // If still too short, force argon2i if available
                            if (strlen($hashedPassword) < 60 && defined('PASSWORD_ARGON2I')) {
                                $hashedPassword = password_hash($password, PASSWORD_ARGON2I);
                            }
                        }
                        
                        // Final verification
                        if (strlen($hashedPassword) < 60) {
                            error_log("CRITICAL: Cannot generate proper hash for user $username");
                            $error = 'System error: Unable to secure password. Please try again.';
                            unlink($filepath);
                        } else {
                            // Insert into users table
                            $stmt = $pdo->prepare("INSERT INTO users (username, fullname, password, face_image, role) VALUES (?, ?, ?, ?, ?)");
                            if ($stmt->execute([$username, $fullname, $hashedPassword, $filepath, $role])) {
                                $user_id = $pdo->lastInsertId();
                                
                                // Verify the stored hash length
                                $checkStmt = $pdo->prepare("SELECT LENGTH(password) as pwd_len FROM users WHERE user_id = ?");
                                $checkStmt->execute([$user_id]);
                                $storedLen = $checkStmt->fetch()['pwd_len'];
                                
                                if ($storedLen < 60) {
                                    error_log("WARNING: Password hash stored incorrectly for user_id $user_id (length: $storedLen)");
                                    // Don't fail registration, just log it
                                }

                                // Create role-specific record
                                if ($role == 'student') {
                                    // Generate a unique students_id
                                    $students_id = 'STU' . date('YmdHis') . rand(100, 999);
                                    // Generate a temporary roll number
                                    $tempRoll = 'TEMP' . $user_id;
                                    
                                    // Check if students table has students_id column
                                    try {
                                        $studentStmt = $pdo->prepare("INSERT INTO students (user_id, fullname, roll_number, year, students_id) VALUES (?, ?, ?, ?, ?)");
                                        $studentStmt->execute([$user_id, $fullname, $tempRoll, '1', $students_id]);
                                    } catch (PDOException $e) {
                                        // If students_id column doesn't exist, insert without it
                                        $studentStmt = $pdo->prepare("INSERT INTO students (user_id, fullname, roll_number, year) VALUES (?, ?, ?, ?)");
                                        $studentStmt->execute([$user_id, $fullname, $tempRoll, '1']);
                                    }
                                } elseif ($role == 'instructor') {
                                    // Insert into instructors table
                                    try {
                                        // Check if instructors table exists and has correct columns
                                        $instructorStmt = $pdo->prepare("INSERT INTO instructors (user_id, name, email) VALUES (?, ?, ?)");
                                        $email = $username . '@example.com'; // placeholder email
                                        $instructorStmt->execute([$user_id, $fullname, $email]);
                                    } catch (PDOException $e) {
                                        error_log("Instructor creation failed: " . $e->getMessage());
                                        // Don't fail registration, just log it
                                    }
                                }

                                $success = 'Registration successful! You can now login.';
                                header("refresh:3;url=login.php");
                            } else {
                                $error = 'Database error. Please try again.';
                                unlink($filepath);
                            }
                        }
                    } else {
                        $error = 'Failed to save face image.';
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Status</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .result-card {
            background: white;
            border-radius: 2rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 100%;
            padding: 2.5rem;
            text-align: center;
        }
        h2 {
            color: #132b44;
            font-size: 2rem;
            margin-bottom: 1.5rem;
        }
        .error {
            background: #fee9e7;
            color: #a42534;
            padding: 1rem 1.5rem;
            border-radius: 60px;
            margin: 1rem 0;
            font-weight: 500;
            border-left: 5px solid #dc3545;
        }
        .success {
            background: #dff0d8;
            color: #1e5f23;
            padding: 1rem 1.5rem;
            border-radius: 60px;
            margin: 1rem 0;
            font-weight: 500;
            border-left: 5px solid #28a745;
        }
        a {
            color: #667eea;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-top: 1rem;
            transition: 0.2s;
        }
        a:hover {
            color: #764ba2;
        }
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.8rem 2rem;
            border-radius: 60px;
            text-decoration: none;
            display: inline-block;
            margin-top: 1.5rem;
            font-weight: 600;
            transition: 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        .debug-info {
            margin-top: 2rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 1rem;
            font-size: 0.8rem;
            color: #666;
            text-align: left;
            display: none;
        }
    </style>
</head>
<body>
    <div class="result-card">
        <h2>📋 Registration</h2>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
            <a href="register.php" class="btn">← Back to Registration</a>
        <?php elseif ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
            <p style="color: #666; margin: 1rem 0;">You will be redirected to login page in 3 seconds...</p>
            <a href="login.php" class="btn">Login Now</a>
        <?php else: ?>
            <p style="color: #666; margin: 1rem 0;">No data submitted.</p>
            <a href="register.php" class="btn">Go to Registration Form</a>
        <?php endif; ?>

        <!-- Hidden debug info -->
        <div class="debug-info" id="debugInfo"></div>
    </div>

    <script>
        // Auto-redirect after success
        <?php if ($success): ?>
        setTimeout(function() {
            window.location.href = 'login.php';
        }, 3000);
        <?php endif; ?>

        // Log any errors to console
        <?php if ($error): ?>
        console.error("Registration error: <?php echo addslashes($error); ?>");
        <?php endif; ?>
    </script>
</body>
</html>