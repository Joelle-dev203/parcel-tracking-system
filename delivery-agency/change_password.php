<?php
session_start();

// Check if agency is logged in
if(!isset($_SESSION['agency_logged_in']) || !isset($_SESSION['agency_name'])) {
    header('Location: ../login.php');
    exit;
}

// Check if it's a temp password - if not, redirect to dashboard
if(!isset($_SESSION['agency_temp_password']) || $_SESSION['agency_temp_password'] != 1) {
    header('Location: index.php');
    exit;
}

$host = "localhost";
$user = "root";
$pass = "root";
$dbname = "parcel_tracking_sys";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$agency_id = $_SESSION['agency_id'];
$agency_name = $_SESSION['agency_name'];
$message = '';
$message_type = '';

// Handle password change
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if(empty($new_password) || empty($confirm_password)) {
        $message = "❌ Please fill in all fields.";
        $message_type = "error";
    } elseif(strlen($new_password) < 6) {
        $message = "❌ Password must be at least 6 characters.";
        $message_type = "error";
    } elseif($new_password !== $confirm_password) {
        $message = "❌ Passwords do not match.";
        $message_type = "error";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $query = "UPDATE delivery_agencies SET password = '$hashed_password', temp_password = 0 WHERE id = $agency_id";
        
        if($conn->query($query)) {
            // Clear the temp password flag
            $_SESSION['agency_temp_password'] = 0;
            unset($_SESSION['agency_temp_password']);
            
            $message = "✅ Password changed successfully!";
            $message_type = "success";
            
            // Redirect to agency dashboard after 2 seconds
            header("refresh:2;url=index.php");
        } else {
            $message = "❌ Error: " . $conn->error;
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Change Password</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --primary: #0f172a;
            --primary-light: #1e293b;
            --secondary: #2563eb;
            --secondary-light: #60a5fa;
            --accent: #8b5cf6;
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #0f172a;
            --light: #f8fafc;
            --gray: #64748b;
            --gray-light: #e2e8f0;
            --white: #ffffff;
            --shadow: 0 25px 50px -12px rgba(0,0,0,0.3);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        .circle {
            position: absolute;
            border-radius: 50%;
            animation: float 20s infinite;
        }

        .circle1 { 
            width: 300px; 
            height: 300px; 
            top: -100px; 
            left: -100px; 
            background: radial-gradient(circle, rgba(37,99,235,0.08) 0%, transparent 70%);
        }
        .circle2 { 
            width: 500px; 
            height: 500px; 
            bottom: -200px; 
            right: -150px; 
            animation-delay: 5s;
            background: radial-gradient(circle, rgba(139,92,246,0.06) 0%, transparent 70%);
        }
        .circle3 { 
            width: 200px; 
            height: 200px; 
            top: 50%; 
            left: 50%; 
            animation-delay: 10s;
            background: radial-gradient(circle, rgba(37,99,235,0.05) 0%, transparent 70%);
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(30px, 30px); }
        }

        .change-container { 
            width: 100%; 
            max-width: 500px; 
            position: relative;
            z-index: 1;
        }

        .change-card {
            background: rgba(255,255,255,0.98);
            border-radius: 24px;
            padding: 45px 40px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(10px);
            transition: transform 0.3s ease;
        }

        .change-card:hover {
            transform: translateY(-5px);
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: white;
            font-weight: 800;
            margin: 0 auto 12px;
        }

        .logo-text {
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        h1 { 
            font-size: 24px; 
            color: var(--dark);
            text-align: center; 
            margin-bottom: 8px;
            font-weight: 800;
        }

        .subtitle {
            text-align: center;
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 30px;
        }

        .warning-box {
            background: #fef3c7;
            padding: 16px 18px;
            border-radius: 12px;
            margin-bottom: 25px;
            border-left: 4px solid var(--warning);
            color: #92400e;
            font-size: 14px;
            line-height: 1.6;
        }

        .form-group { 
            margin-bottom: 20px; 
        }

        .form-group label { 
            display: block; 
            margin-bottom: 6px; 
            font-weight: 600; 
            font-size: 14px; 
            color: var(--dark);
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
        }

        .input-icon {
            position: relative;
        }

        .input-icon input {
            padding-left: 45px;
        }

        .input-icon span {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
        }

        /* Password toggle button */
        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 50px;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 22px;
            cursor: pointer;
            padding: 5px;
            color: var(--gray);
            transition: color 0.2s;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-password:hover {
            color: var(--secondary);
            background: var(--light);
        }

        .user-display {
            background: var(--light);
            padding: 12px 15px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid var(--gray-light);
        }

        .user-display .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 16px;
        }

        .user-display .user-info {
            font-weight: 500;
            color: var(--dark);
        }

        .user-display .user-info small {
            display: block;
            font-weight: 400;
            color: var(--gray);
            font-size: 12px;
        }

        .btn-change {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }

        .btn-change:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 10px 25px -5px rgba(37,99,235,0.4); 
        }

        .message { 
            padding: 12px 16px; 
            border-radius: 10px; 
            margin-bottom: 20px; 
            font-size: 14px; 
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .message.success { 
            background: #d1fae5; 
            border-left: 4px solid var(--success); 
            color: #065f46; 
        }

        .message.error { 
            background: #fef2f2; 
            border-left: 4px solid var(--danger); 
            color: #991b1b; 
        }

        .message .icon {
            font-size: 20px;
        }

        .password-requirements {
            background: var(--light);
            padding: 12px 15px;
            border-radius: 8px;
            margin-top: 8px;
            font-size: 12px;
            color: var(--gray);
        }

        .password-requirements ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .password-requirements ul li {
            padding: 2px 0;
        }

        .password-requirements ul li::before {
            content: "• ";
            color: var(--secondary);
        }

        .back-link { 
            display: block; 
            text-align: center; 
            margin-top: 20px; 
            color: var(--gray);
            text-decoration: none; 
            font-size: 14px;
            font-weight: 500;
            transition: color 0.2s;
        }

        .back-link:hover { 
            color: var(--secondary); 
        }

        @media (max-width: 480px) { 
            .change-card { 
                padding: 30px 25px; 
            }
            .logo-text {
                font-size: 24px;
            }
            h1 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="circle circle1"></div>
    <div class="circle circle2"></div>
    <div class="circle circle3"></div>

    <div class="change-container">
        <div class="change-card">
            <div class="logo">
                <div class="logo-icon">⚡</div>
                <div class="logo-text">FastTrack</div>
            </div>
            <h1>Change Your Password</h1>
            <p class="subtitle">You must change your temporary password before continuing</p>

            <div class="warning-box">
                ⚠️ <strong>Notice:</strong> Your account is using a temporary password.<br>
                Please create a new secure password to continue.
            </div>

            <?php if($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <span class="icon"><?php echo $message_type == 'success' ? '✅' : '❌'; ?></span>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>👤 Your Account</label>
                    <div class="user-display">
                        <div class="avatar"><?php echo strtoupper(substr($agency_name, 0, 1)); ?></div>
                        <div class="user-info">
                            <?php echo htmlspecialchars($agency_name); ?>
                            <small>Delivery Agency</small>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>🔒 New Password *</label>
                    <div class="input-icon password-wrapper">
                        <span>🔒</span>
                        <input type="password" id="new_password" name="new_password" placeholder="Min 6 characters" required minlength="6">
                        <button type="button" class="toggle-password" onclick="togglePassword('new_password')" aria-label="Toggle password visibility">
                            👁️
                        </button>
                    </div>
                    <div class="password-requirements">
                        <ul>
                            <li>At least 6 characters long</li>
                            <li>Use a mix of letters and numbers</li>
                            <li>Avoid common passwords</li>
                        </ul>
                    </div>
                </div>

                <div class="form-group">
                    <label>🔒 Confirm Password *</label>
                    <div class="input-icon password-wrapper">
                        <span>✓</span>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')" aria-label="Toggle password visibility">
                            👁️
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-change">✅ Change Password</button>
            </form>

            <a href="../logout.php" class="back-link">← Logout</a>
        </div>
    </div>

    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = field.parentElement.querySelector('.toggle-password');
            
            if (field.type === 'password') {
                field.type = 'text';
                button.textContent = '🙈';
                button.setAttribute('aria-label', 'Hide password');
            } else {
                field.type = 'password';
                button.textContent = '👁️';
                button.setAttribute('aria-label', 'Show password');
            }
        }

        // Auto-hide password after 30 seconds of inactivity
        let timeoutId;
        document.querySelectorAll('input[type="password"]').forEach(function(field) {
            field.addEventListener('input', function() {
                clearTimeout(timeoutId);
                timeoutId = setTimeout(function() {
                    if (field.type === 'text') {
                        field.type = 'password';
                        const button = field.parentElement.querySelector('.toggle-password');
                        if (button) {
                            button.textContent = '👁️';
                            button.setAttribute('aria-label', 'Show password');
                        }
                    }
                }, 30000);
            });
        });

        // Password validation on form submit
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('new_password');
            const confirm = document.getElementById('confirm_password');
            
            if(password.value !== confirm.value) {
                e.preventDefault();
                alert('⚠️ Passwords do not match!');
                confirm.focus();
                return false;
            }
            
            if(password.value.length < 6) {
                e.preventDefault();
                alert('⚠️ Password must be at least 6 characters!');
                password.focus();
                return false;
            }
        });
    </script>
</body>
</html>