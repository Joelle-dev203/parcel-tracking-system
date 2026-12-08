<?php
session_start();

// If already logged in, redirect to dashboard based on role
if(isset($_SESSION['staff_logged_in']) && isset($_SESSION['staff_name'])) {
    if(isset($_SESSION['user_role'])) {
        if($_SESSION['user_role'] == 'admin') {
            header('Location: admin/index.php');
        } elseif($_SESSION['user_role'] == 'station_staff') {
            header('Location: station/index.php');
        } elseif($_SESSION['user_role'] == 'agent') {
            header('Location: delivery-agency/index.php');
        } else {
            header('Location: admin/index.php');
        }
    } else {
        header('Location: admin/index.php');
    }
    exit;
}

if(isset($_SESSION['agency_logged_in']) && isset($_SESSION['agency_name'])) {
    header('Location: delivery-agency/index.php');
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

// --- INITIALIZATION CHECK ---
$table_check = $conn->query("SHOW TABLES LIKE 'users'");
if($table_check->num_rows == 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        staff_name VARCHAR(100) NOT NULL,
        role ENUM('admin', 'station_staff', 'agent') DEFAULT 'admin',
        station_id INT NULL,
        agency_id INT NULL,
        agent_phone VARCHAR(20) NULL,
        temp_password TINYINT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $default_pass = 'admin123';
    $conn->query("INSERT INTO users (username, password, staff_name, role, temp_password) VALUES ('admin', '$default_pass', 'Administrator', 'admin', 0)");
}

// Check if role column exists
$role_check = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if($role_check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN role ENUM('admin', 'station_staff', 'agent') DEFAULT 'admin'");
}

// Check if temp_password column exists
$temp_check = $conn->query("SHOW COLUMNS FROM users LIKE 'temp_password'");
if($temp_check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN temp_password TINYINT DEFAULT 1");
}

// Check if station_id column exists
$station_id_check = $conn->query("SHOW COLUMNS FROM users LIKE 'station_id'");
if($station_id_check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN station_id INT NULL");
}

// Check if agency_id column exists
$agency_id_check = $conn->query("SHOW COLUMNS FROM users LIKE 'agency_id'");
if($agency_id_check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN agency_id INT NULL");
}

// Check if agent_phone column exists
$agent_phone_check = $conn->query("SHOW COLUMNS FROM users LIKE 'agent_phone'");
if($agent_phone_check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN agent_phone VARCHAR(20) NULL");
}

// Update existing admin
$conn->query("UPDATE users SET role = 'admin', temp_password = 0 WHERE username = 'admin'");

// Check if agency login columns exist
$agency_username_check = $conn->query("SHOW COLUMNS FROM delivery_agencies LIKE 'username'");
if($agency_username_check->num_rows == 0) {
    $conn->query("ALTER TABLE delivery_agencies ADD COLUMN username VARCHAR(50) UNIQUE NULL");
    $conn->query("ALTER TABLE delivery_agencies ADD COLUMN password VARCHAR(255) NULL");
    $conn->query("ALTER TABLE delivery_agencies ADD COLUMN temp_password TINYINT DEFAULT 1");
    $conn->query("ALTER TABLE delivery_agencies ADD COLUMN login_access TINYINT DEFAULT 1");
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = $_POST['password'];
    
    if(empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        $logged_in = false;
        
        // 1. Check if user is Admin or Station Staff
        $query = "SELECT * FROM users WHERE username = '$username'";
        $result = mysqli_query($conn, $query);
        
        if(mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            
            if(password_verify($password, $user['password']) || $password == $user['password']) {
                $_SESSION['staff_logged_in'] = true;
                $_SESSION['staff_name'] = $user['staff_name'];
                $_SESSION['staff_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'] ?? 'admin';
                
                if(isset($user['station_id'])) {
                    $_SESSION['station_id'] = $user['station_id'];
                }
                if(isset($user['agency_id'])) {
                    $_SESSION['agency_id'] = $user['agency_id'];
                }
                
                if($user['temp_password'] == 1) {
                    $_SESSION['must_change_password'] = true;
                    header('Location: delivery-agency/change_password.php');
                    exit;
                }
                
                if($user['role'] == 'admin') {
                    header('Location: admin/index.php');
                } elseif($user['role'] == 'station_staff') {
                    header('Location: station/index.php');
                } elseif($user['role'] == 'agent') {
                    header('Location: delivery-agency/index.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            }
        }
        
        // 2. Check if user is a Delivery Agency
        $agency_query = "SELECT * FROM delivery_agencies WHERE username = '$username' AND status = 'active'";
        $agency_result = mysqli_query($conn, $agency_query);
        
        if(mysqli_num_rows($agency_result) > 0) {
            $agency = mysqli_fetch_assoc($agency_result);
            
            if(password_verify($password, $agency['password'])) {
                $_SESSION['agency_logged_in'] = true;
                $_SESSION['agency_name'] = $agency['agency_name'];
                $_SESSION['agency_id'] = $agency['id'];
                $_SESSION['username'] = $agency['username'];
                $_SESSION['agency_temp_password'] = $agency['temp_password'];
                
                if($agency['temp_password'] == 1) {
                    header('Location: delivery-agency/change_password.php');
                } else {
                    header('Location: delivery-agency/index.php');
                }
                exit;
            }
        }
        
        // If we reach here, login failed
        $error = "Invalid username or password. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #0f172a;
            --primary-light: #1e293b;
            --secondary: #2563eb;
            --secondary-light: #60a5fa;
            --secondary-dark: #1d4ed8;
            --accent: #8b5cf6;
            --accent-light: #a78bfa;
            --dark: #0f172a;
            --light: #f8fafc;
            --gray: #64748b;
            --gray-light: #e2e8f0;
            --white: #ffffff;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background circles */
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

        .login-container {
            width: 100%;
            max-width: 450px;
            padding: 20px;
            position: relative;
            z-index: 1;
        }

        .login-card {
            background: rgba(255,255,255,0.98);
            border-radius: 24px;
            padding: 45px 40px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.3);
            backdrop-filter: blur(10px);
            transition: transform 0.3s ease;
        }

        .login-card:hover {
            transform: translateY(-5px);
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-icon {
            font-size: 60px;
            display: block;
            margin-bottom: 10px;
        }

        .logo-text {
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, #2563eb 0%, #8b5cf6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .login-title {
            font-size: 28px;
            color: #1e293b;
            text-align: center;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .login-subtitle {
            text-align: center;
            color: #64748b;
            font-size: 14px;
            margin-bottom: 35px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 14px;
            color: #1e293b;
        }

        .input-icon {
            position: relative;
        }

        .input-icon span {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
        }

        /* Password toggle button */
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            padding: 5px;
            color: #94a3b8;
            transition: color 0.2s;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle:hover {
            color: #2563eb;
            background: #f1f5f9;
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #2563eb 0%, #8b5cf6 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(37,99,235,0.4);
        }

        .error-message {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 12px 16px;
            border-radius: 10px;
            color: #991b1b;
            font-size: 14px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-box {
            background: #f8fafc;
            padding: 15px 20px;
            border-radius: 12px;
            margin-top: 25px;
            text-align: center;
            border: 1px solid #e2e8f0;
        }

        .info-box p {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .info-box .credentials {
            background: #e2e8f0;
            padding: 8px 12px;
            border-radius: 8px;
            font-family: monospace;
            font-size: 13px;
            display: inline-block;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #64748b;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.2s;
        }

        .back-link:hover {
            color: #2563eb;
        }

        /* Role badge */
        .role-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-top: 10px;
        }
        .role-admin { background: #dbeafe; color: #1e40af; }
        .role-station_staff { background: #fef3c7; color: #92400e; }
        .role-agent { background: #d1fae5; color: #065f46; }
        .role-agency { background: #d1fae5; color: #065f46; }

        @media (max-width: 480px) {
            .login-card {
                padding: 30px 25px;
            }
            .login-title {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="circle circle1"></div>
    <div class="circle circle2"></div>
    <div class="circle circle3"></div>

    <div class="login-container">
        <div class="login-card">
            <div class="logo">
                <span class="logo-icon">⚡</span>
                <div class="logo-text">FastTrack</div>
            </div>
            <h1 class="login-title">Welcome</h1>
            <p class="login-subtitle">Sign in to access your dashboard</p>
            
            <?php if($error): ?>
                <div class="error-message">
                    <span>⚠️</span> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-icon">
                        <span>👤</span>
                        <input type="text" name="username" placeholder="Enter your username" required autofocus>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-icon">
                        <span>🔒</span>
                        <input type="password" name="password" id="password" placeholder="Enter your password" required>
                        <button type="button" class="password-toggle" id="togglePassword" aria-label="Toggle password visibility">
                            👁️
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="login-btn">Sign In →</button>
            </form>
            
            <!-- Demo Credentials -->
            <!-- <div class="info-box">
                <p>📝 <strong>Demo Credentials</strong></p>
                <div class="credentials">
                    Username: admin | Password: admin123
                </div>
                <div style="margin-top: 10px; display: flex; justify-content: center; gap: 8px; flex-wrap: wrap;">
                    <span class="role-badge role-admin">👑 Admin</span>
                    <span class="role-badge role-station_staff">🏪 Station</span>
                    <span class="role-badge role-agency">🚚 Agency</span>
                </div>
            </div> -->
            
            <a href="track.php" class="back-link">← Back to Tracking Portal</a>
        </div>
    </div>

    <script>
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        togglePassword.addEventListener('click', function() {
            // Toggle the type attribute
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Toggle the eye icon
            this.textContent = type === 'password' ? '👁️' : '👁️‍🗨️';
        });

        // Optional: Auto-hide password after a few seconds of inactivity
        let timeoutId;
        passwordInput.addEventListener('input', function() {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(function() {
                if (passwordInput.getAttribute('type') === 'text') {
                    passwordInput.setAttribute('type', 'password');
                    togglePassword.textContent = '👁️';
                }
            }, 30000); // Hide after 30 seconds
        });

        // Prevent form submission on enter key if password is visible (for security)
        document.querySelector('form').addEventListener('submit', function(e) {
            if (passwordInput.getAttribute('type') === 'text') {
                // Optional: Show a warning or just proceed
                // You can add a confirmation dialog if needed
            }
        });
    </script>
</body>
</html>