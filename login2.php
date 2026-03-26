<?php
// login.php - Handles login and redirects based on role
session_start();
require_once 'config.php';

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: dashboard.php');
    } elseif ($_SESSION['role'] == 'student') {
        header('Location: student_dashboard.php');
    } elseif ($_SESSION['role'] == 'instructor') {
        header('Location: instructor_dashboard.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($username) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role'] = $user['role'];

            // Redirect based on role
            if ($user['role'] == 'admin') {
                header('Location: dashboard.php');
            } elseif ($user['role'] == 'student') {
                header('Location: student_dashboard.php');
            } elseif ($user['role'] == 'instructor') {
                header('Location: instructor_dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please enter username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login · Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(145deg, #0b2b4f 0%, #1e4e7a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 3rem;
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.5);
            max-width: 460px;
            width: 100%;
            padding: 2.8rem 2.5rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .login-card h1 {
            font-size: 2rem;
            font-weight: 700;
            color: #132b44;
            margin-bottom: 0.3rem;
            text-align: center;
        }

        .login-card .subtitle {
            text-align: center;
            color: #1f4970;
            font-size: 1.1rem;
            margin-bottom: 2.5rem;
            border-bottom: 2px solid #d9e8f7;
            padding-bottom: 1rem;
        }

        .input-group {
            margin-bottom: 1.8rem;
        }

        .input-group label {
            display: block;
            font-weight: 600;
            font-size: 1rem;
            color: #1e3e5c;
            margin-bottom: 0.6rem;
        }

        .input-group input {
            width: 100%;
            padding: 1rem 1.5rem;
            background: #f5faff;
            border: 2px solid #dbe5f0;
            border-radius: 60px;
            font-size: 1rem;
            outline: none;
            transition: 0.2s;
        }

        .input-group input:focus {
            border-color: #1f6fd0;
            box-shadow: 0 6px 16px rgba(26, 96, 186, 0.2);
            background: white;
        }

        .input-group input[readonly] {
            background: #e9f2fc;
            color: #1f4970;
            font-weight: 500;
        }

        .btn-login {
            display: block;
            width: 100%;
            padding: 1rem;
            background: #1f6fd0;
            color: white;
            border: none;
            border-radius: 60px;
            font-weight: 700;
            font-size: 1.2rem;
            cursor: pointer;
            transition: 0.15s;
            box-shadow: 0 8px 20px rgba(26, 96, 186, 0.4);
            margin-top: 2rem;
        }

        .btn-login:hover {
            background: #195bb0;
            transform: scale(1.02);
        }

        .alert {
            background: #fee9e7;
            border-left: 5px solid #dc3545;
            padding: 0.9rem 1.5rem;
            border-radius: 60px;
            margin-bottom: 1.8rem;
            color: #a42534;
            font-weight: 500;
            font-size: 0.95rem;
            display: <?php echo $error ? 'block' : 'none'; ?>;
        }

        .footer-note {
            text-align: center;
            margin-top: 2rem;
            color: #6b8daf;
            font-size: 0.9rem;
        }

        .demo-hint {
            background: #dff0d8;
            color: #1e5f23;
            padding: 0.8rem;
            border-radius: 60px;
            font-size: 0.9rem;
            text-align: center;
            margin-top: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <h1>📋 Attendance Management System</h1>
        <div class="subtitle">Login</div>

        <?php if ($error): ?>
            <div class="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="input-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="input-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn-login">🔐 Login</button>
        </form>

        <div style="text-align: center; margin-top: 1.5rem;">
            <a href="register.php">Create an account</a>
        </div>
        <div class="footer-note">
            Face Recognition Attendance System
        </div>
    </div>
</body>
</html>