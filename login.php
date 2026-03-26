<?php
// login.php - Fixed version with better error handling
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
    $password = $_POST['password'] ?? ''; // Don't trim password yet - some may have spaces intentionally
    
    if (!empty($username) && !empty($password)) {
        // Fetch user with role
        $stmt = $pdo->prepare("SELECT user_id, username, fullname, password, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user) {
            // Try password verification with original
            if (password_verify($password, $user['password'])) {
                // Success
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['role'] = $user['role'];

                // Redirect based on role
                if ($user['role'] == 'admin') {
                    header('Location: main_dashboard.php');
                } elseif ($user['role'] == 'student') {
                    header('Location: student_dashboard.php');
                } elseif ($user['role'] == 'instructor') {
                    header('Location: instructor_dashboard.php');
                }
                exit;
            } 
            // Try with trimmed password (in case user added spaces)
            elseif (password_verify(trim($password), $user['password'])) {
                // Success with trimmed
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] == 'admin') {
                    header('Location: main_dashboard.php');
                } elseif ($user['role'] == 'student') {
                    header('Location: student_dashboard.php');
                } elseif ($user['role'] == 'instructor') {
                    header('Location: instructor_dashboard.php');
                }
                exit;
            } 
            else {
                // Debug - remove in production
                error_log("Login failed for user: $username - Password verification failed");
                $error = 'Invalid username or password.';
            }
        } else {
            error_log("Login failed - user not found: $username");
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
    <title>Login · Attendance System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz@14..32&display=swap" rel="stylesheet">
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
        .login-card {
            background: white;
            border-radius: 2rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            max-width: 400px;
            width: 100%;
            padding: 2.5rem;
        }
        h1 {
            font-size: 2rem;
            font-weight: 700;
            color: #132b44;
            text-align: center;
            margin-bottom: 0.5rem;
        }
        .subtitle {
            text-align: center;
            color: #666;
            font-size: 1rem;
            margin-bottom: 2rem;
        }
        .input-group {
            margin-bottom: 1.5rem;
        }
        .input-group label {
            display: block;
            font-weight: 600;
            font-size: 0.9rem;
            color: #333;
            margin-bottom: 0.5rem;
        }
        .input-group input {
            width: 100%;
            padding: 0.9rem 1.2rem;
            border: 2px solid #e0e0e0;
            border-radius: 60px;
            font-size: 1rem;
            outline: none;
            transition: 0.2s;
        }
        .input-group input:focus {
            border-color: #667eea;
        }
        .btn-login {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 60px;
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: 0.2s;
            margin-top: 1rem;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        .alert {
            background: #fee9e7;
            border-left: 5px solid #dc3545;
            padding: 1rem;
            border-radius: 60px;
            margin-bottom: 1.5rem;
            color: #a42534;
            font-weight: 500;
        }
        .register-link {
            text-align: center;
            margin-top: 1.5rem;
        }
        .register-link a {
            color: #667eea;
            font-weight: 600;
            text-decoration: none;
        }
        .footer-note {
            text-align: center;
            margin-top: 2rem;
            color: #999;
            font-size: 0.9rem;
        }
        .debug-info {
            background: #f8f9fa;
            padding: 0.5rem;
            border-radius: 10px;
            font-size: 0.8rem;
            color: #666;
            margin-top: 1rem;
            display: none; /* Hide by default */
        }
    </style>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <div class="login-card">
      <i class="fa-solid fa-chalkboard-user fa-fade fa-2xl" style="color: rgb(90, 68, 152); padding-left: 8rem;"></i>
        <h1>Attendance System</h1>
        <div class="subtitle">Login to your account</div>

        <?php if ($error): ?>
        <div class="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="input-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter your username" required>
            </div>
            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn-login"><i class="fa-solid fa-lock fa-fade fa-lg" style="color: rgb(255, 212, 59);"></i>Login</button>
        </form>
            
           <div class="register-link">
           <a href="forgot_password.php">Forgot Password?</a>
        </div>
        <div class="register-link">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
        <div class="footer-note">
            Face Recognition Attendance System v1.0.0
        </div>
        
        <!-- Debug info - remove in production -->
        <div class="debug-info" id="debugInfo">
            <p>Debug: Check browser console for more info</p>
        </div>
    </div>

    <script>
        // Check if there was an error and log to console
        <?php if ($error): ?>
        console.log("Login error: <?php echo addslashes($error); ?>");
        <?php endif; ?>
    </script>
</body>
</html>