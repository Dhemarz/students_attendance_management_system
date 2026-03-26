<?php
// register.php - Registration form with role selection
session_start();
// Don't redirect if logged in - allow admin to register others
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register · Attendance System</title>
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
        .register-card {
            background: white;
            border-radius: 2rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            max-width: 500px;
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
        .subhead {
            text-align: center;
            color: #666;
            font-size: 1rem;
            margin-bottom: 2rem;
        }
        .form-row {
            margin-bottom: 1.5rem;
        }
        label {
            display: block;
            font-weight: 600;
            font-size: 0.9rem;
            color: #333;
            margin-bottom: 0.5rem;
        }
        input, select {
            width: 100%;
            padding: 0.9rem 1.2rem;
            border: 2px solid #e0e0e0;
            border-radius: 60px;
            font-size: 1rem;
            outline: none;
            transition: 0.2s;
        }
        input:focus, select:focus {
            border-color: #667eea;
        }
        .face-capture-section {
            background: #f8f9fa;
            border-radius: 1.5rem;
            padding: 1.5rem;
            margin: 1.5rem 0;
            text-align: center;
            border: 2px dashed #ccc;
        }
        .webcam-preview {
            width: 100%;
            max-width: 300px;
            border-radius: 1rem;
            margin: 0 auto 1rem;
            display: none;
            border: 3px solid #667eea;
        }
        .webcam-preview.active {
            display: block;
        }
        .face-btn-group {
            display: flex;
            gap: 0.8rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-secondary {
            background: white;
            border: 2px solid #667eea;
            color: #667eea;
            padding: 0.7rem 1.4rem;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-secondary:hover {
            background: #667eea;
            color: white;
        }
        .btn-primary {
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
        .btn-primary:hover {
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
            display: none;
        }
        .alert.show {
            display: block;
        }
        .captured-preview {
            max-width: 120px;
            border-radius: 60px;
            margin: 0.5rem auto;
            display: none;
            border: 3px solid #28a745;
        }
        .captured-preview.show {
            display: block;
        }
        #faceImageData {
            display: none;
        }
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
        }
        .login-link a {
            color: #667eea;
            font-weight: 600;
            text-decoration: none;
        }
        .logged-in-note {
            background: #dff0d8;
            color: #155724;
            padding: 1rem;
            border-radius: 60px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <div class="register-card">
        <h1><i class="fa-solid fa-book fa-beat fa-lg" style="color: rgb(132, 96, 236);"></i>Create Account</h1>
        <div class="subhead">Join Face Recognition Attendance System</div>

        <?php if (isset($_SESSION['user_id'])): ?>
        <div class="logged-in-note">
            You are logged in as <strong><?php echo htmlspecialchars($_SESSION['fullname']); ?></strong>.<br>
            Registering a new user will create a separate account.
        </div>
        <?php endif; ?>

        <div id="liveAlert" class="alert"></div>

        <form id="registerForm" method="POST" action="register_face.php">
            <div class="form-row">
                <label for="fullname"><i class="fa-solid fa-user fa-lg" style="color: rgb(132, 96, 236);"></i>Full Name</label>
                <input type="text" id="fullname" name="fullname" placeholder="Enter your full name" required>
            </div>
            <div class="form-row">
                <label for="username"><i class="fa-solid fa-key fa-lg" style="color: rgb(132, 96, 236);"></i>Username</label>
                <input type="text" id="username" name="username" placeholder="Choose a username" required>
            </div>
            <div class="form-row">
                <label for="password"><i class="fa-solid fa-lock fa-lg" style="color: rgb(132, 96, 236);"></i>Password</label>
                <input type="password" id="password" name="password" placeholder="Create a password" required>
            </div>
            <div class="form-row">
                <label for="confirm_password"><i class="fa-solid fa-check fa-lg" style="color: rgb(132, 96, 236);"></i>Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
            </div>

            <!-- Face Capture Section -->
            <div class="face-capture-section">
                <p><i class="fa-solid fa-camera-retro fa-lg" style="color: rgb(44, 58, 217);"></i>Face Capture (required)</p>
                <video id="webcam" autoplay playsinline class="webcam-preview"></video>
                <canvas id="canvas" style="display: none;"></canvas>
                <img id="capturedPreview" class="captured-preview" alt="captured face">

                <div class="face-btn-group">
                    <button type="button" id="startCameraBtn" class="btn-secondary"><i class="fa-solid fa-camera-retro fa-lg" style="color: rgb(14, 134, 228);"></i>Open Camera</button>
                    <button type="button" id="captureBtn" class="btn-secondary" disabled><i class="fa-solid fa-camera-retro fa-lg" style="color: rgb(14, 134, 228);"></i>Capture Face</button>
                    <button type="button" id="retakeBtn" class="btn-secondary" style="display: none;">🔄 Retake</button>
                </div>

                <input type="hidden" name="face_image" id="faceImageData">
                <p style="font-size:0.8rem; color:#666; margin-top:0.8rem;">Camera access is required for registration.</p>
            </div>

            <!-- Role Selection -->
            <div class="form-row">
                <label for="role"><i class="fa-solid fa-users fa-fade fa-xl" style="color: rgb(255, 212, 59); padding-inline: 2rem;"></i> Register as</label>
                <select name="role" id="role" required>
                    <option value="student" selected>Student</option>
                    <option value="instructor">Instructor</option>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                    <option value="admin">Administrator</option>
                    <?php endif; ?>
                </select>
            </div>

            <button type="submit" class="btn-primary">Register</button>
        </form>

        <div class="login-link">
            Already have an account? <a href="login.php">Login</a>
        </div>
    </div>

    <script>
        // Webcam capture script
        (function() {
            const alertBox = document.getElementById('liveAlert');
            const webcam = document.getElementById('webcam');
            const canvas = document.getElementById('canvas');
            const capturedPreview = document.getElementById('capturedPreview');
            const startCameraBtn = document.getElementById('startCameraBtn');
            const captureBtn = document.getElementById('captureBtn');
            const retakeBtn = document.getElementById('retakeBtn');
            const faceImageData = document.getElementById('faceImageData');
            const registerForm = document.getElementById('registerForm');

            let stream = null;

            function showAlert(message, isError = true) {
                alertBox.textContent = message;
                alertBox.style.display = 'block';
                alertBox.className = isError ? 'alert error' : 'alert success';
                setTimeout(() => {
                    alertBox.style.display = 'none';
                }, 4000);
            }

            // Check for camera support
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                showAlert('Your browser does not support camera access.', true);
                startCameraBtn.disabled = true;
            }

            startCameraBtn.addEventListener('click', async () => {
                try {
                    stream = await navigator.mediaDevices.getUserMedia({ video: true });
                    webcam.srcObject = stream;
                    webcam.classList.add('active');
                    startCameraBtn.disabled = true;
                    captureBtn.disabled = false;
                    capturedPreview.classList.remove('show');
                    faceImageData.value = '';
                } catch (err) {
                    if (err.name === 'NotAllowedError') {
                        showAlert('Camera access denied. Please allow camera permission.', true);
                    } else if (err.name === 'NotFoundError') {
                        showAlert('No camera found on this device.', true);
                    } else {
                        showAlert('Cannot access camera: ' + err.message, true);
                    }
                }
            });

            captureBtn.addEventListener('click', () => {
                if (!stream) return;

                canvas.width = webcam.videoWidth;
                canvas.height = webcam.videoHeight;
                const context = canvas.getContext('2d');
                context.drawImage(webcam, 0, 0, canvas.width, canvas.height);

                const imageData = canvas.toDataURL('image/jpeg', 0.8);
                faceImageData.value = imageData;

                capturedPreview.src = imageData;
                capturedPreview.classList.add('show');

                // Stop camera
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                    stream = null;
                }
                webcam.classList.remove('active');
                startCameraBtn.disabled = false;
                captureBtn.disabled = true;
                retakeBtn.style.display = 'inline-flex';
            });

            retakeBtn.addEventListener('click', () => {
                capturedPreview.classList.remove('show');
                capturedPreview.src = '';
                faceImageData.value = '';
                retakeBtn.style.display = 'none';
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                    stream = null;
                }
                startCameraBtn.disabled = false;
                captureBtn.disabled = true;
                webcam.classList.remove('active');
            });

            registerForm.addEventListener('submit', (e) => {
                const fullname = document.getElementById('fullname').value.trim();
                const username = document.getElementById('username').value.trim();
                const pass = document.getElementById('password').value;
                const confirm = document.getElementById('confirm_password').value;

                if (!fullname || !username || !pass || !confirm) {
                    e.preventDefault();
                    showAlert('Please fill in all fields.');
                    return;
                }
                if (pass !== confirm) {
                    e.preventDefault();
                    showAlert('Passwords do not match.');
                    return;
                }
                if (pass.length < 4) {
                    e.preventDefault();
                    showAlert('Password must be at least 4 characters.');
                    return;
                }
                if (!faceImageData.value) {
                    e.preventDefault();
                    showAlert('Face image is required. Please capture your face.');
                    return;
                }
            });
        })();
    </script>
</body>
</html>