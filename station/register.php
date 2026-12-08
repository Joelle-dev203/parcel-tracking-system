<?php
session_start();

// If already logged in, redirect to dashboard
if(isset($_SESSION['staff_logged_in']) && isset($_SESSION['staff_name'])) {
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

$message = '';
$message_type = '';

// Handle registration
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $staff_name = mysqli_real_escape_string($conn, trim($_POST['staff_name']));
    $company_name = mysqli_real_escape_string($conn, trim($_POST['company_name']));
    $branch_name = mysqli_real_escape_string($conn, trim($_POST['branch_name']));
    $city = mysqli_real_escape_string($conn, trim($_POST['city']));
    $station_name = mysqli_real_escape_string($conn, trim($_POST['station_name']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $address = mysqli_real_escape_string($conn, trim($_POST['address'] ?? ''));
    
    // Validation
    if(empty($username) || empty($password) || empty($staff_name) || empty($company_name) || empty($city) || empty($phone)) {
        $message = "❌ Please fill in all required fields.";
        $message_type = "error";
    } elseif($password !== $confirm_password) {
        $message = "❌ Passwords do not match.";
        $message_type = "error";
    } elseif(strlen($password) < 6) {
        $message = "❌ Password must be at least 6 characters.";
        $message_type = "error";
    } else {
        // Check if username already exists
        $check = $conn->query("SELECT id FROM users WHERE username = '$username'");
        if($check->num_rows > 0) {
            $message = "❌ Username already exists. Please choose another.";
            $message_type = "error";
        } else {
            // Check if station already exists
            $check_station = $conn->query("SELECT id FROM stations WHERE station_name = '$station_name'");
            if($check_station->num_rows > 0) {
                $message = "❌ This station is already registered. Please check the name.";
                $message_type = "error";
            } else {
                // Insert station with branch_name
                $station_query = "INSERT INTO stations (station_name, branch_name, city, phone, email, address, status) 
                                  VALUES ('$station_name', '$branch_name', '$city', '$phone', '$email', '$address', 'active')";
                
                if($conn->query($station_query)) {
                    $station_id = $conn->insert_id;
                    
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Insert user as station staff - storing in users table
                    $user_query = "INSERT INTO users (username, password, staff_name, station_id, role, temp_password, created_at) 
                                   VALUES ('$username', '$hashed_password', '$staff_name', $station_id, 'station_staff', 0, NOW())";
                    
                    if($conn->query($user_query)) {
                        $message = "✅ Registration successful! Your station has been created. You can now login.";
                        $message_type = "success";
                        
                        // Clear form data
                        $_POST = array();
                        
                        // Redirect after 2 seconds
                        header("refresh:2;url=../login.php");
                    } else {
                        $message = "❌ Error creating user: " . $conn->error;
                        $message_type = "error";
                    }
                } else {
                    $message = "❌ Error creating station: " . $conn->error;
                    $message_type = "error";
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
    <title>FastTrack | Station Registration</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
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
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --purple: #8b5cf6;
            --dark: #0f172a;
            --light: #f8fafc;
            --gray: #64748b;
            --gray-light: #e2e8f0;
            --white: #ffffff;
            --shadow: 0 25px 50px -12px rgba(0,0,0,0.3);
            --shadow-hover: 0 30px 60px -15px rgba(0,0,0,0.2);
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

        .register-container {
            width: 100%;
            max-width: 650px;
            position: relative;
            z-index: 1;
        }

        .register-card {
            background: rgba(255,255,255,0.98);
            border-radius: 24px;
            padding: 45px 40px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(10px);
            transition: transform 0.3s ease;
        }

        .register-card:hover {
            transform: translateY(-5px);
        }

        /* Logo */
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
            font-size: 26px;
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

        /* Form */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 14px;
            color: var(--dark);
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
            background: var(--white);
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 60px;
        }

        .form-group .hint {
            font-size: 11px;
            color: var(--gray);
            margin-top: 4px;
        }

        .form-group input[readonly] {
            background: var(--light);
            color: var(--dark);
            font-weight: 600;
            cursor: not-allowed;
        }

        /* Password Wrapper */
        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 45px;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 20px;
            color: var(--gray);
            transition: color 0.2s;
            background: none;
            border: none;
            padding: 5px;
        }

        .toggle-password:hover {
            color: var(--dark);
        }

        .required-star {
            color: var(--danger);
        }

        /* Section Divider */
        .section-divider {
            border-top: 2px dashed var(--gray-light);
            margin: 25px 0 20px;
            padding-top: 20px;
        }

        .section-divider .section-title {
            font-weight: 700;
            font-size: 16px;
            color: var(--dark);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Buttons */
        .register-btn {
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

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(37,99,235,0.4);
        }

        /* Messages */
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

        /* Links */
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

        /* Responsive */
        @media (max-width: 480px) {
            .register-card { 
                padding: 30px 25px; 
            }
            h1 { 
                font-size: 22px; 
            }
            .form-row { 
                grid-template-columns: 1fr; 
            }
            .logo-text {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background Circles -->
    <div class="circle circle1"></div>
    <div class="circle circle2"></div>
    <div class="circle circle3"></div>

    <div class="register-container">
        <div class="register-card">
            <div class="logo">
                <div class="logo-icon">⚡</div>
                <div class="logo-text">FastTrack</div>
            </div>
            <h1>Register Your Station</h1>
            <p class="subtitle">Create your station account and start managing parcels</p>

            <?php if($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <span class="icon"><?php echo $message_type == 'success' ? '✅' : '❌'; ?></span>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <!-- Station Information -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Company/Agency Name <span class="required-star">*</span></label>
                        <input type="text" id="company_name" name="company_name" required oninput="generateFullName()" value="<?php echo isset($_POST['company_name']) ? htmlspecialchars($_POST['company_name']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Branch Name <span class="required-star">*</span></label>
                        <input type="text" id="branch_name" name="branch_name" required oninput="generateFullName()" value="<?php echo isset($_POST['branch_name']) ? htmlspecialchars($_POST['branch_name']) : ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>City <span class="required-star">*</span></label>
                        <input type="text" id="city" name="city" required oninput="generateFullName()" value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Full Station Name <span class="required-star">*</span></label>
                        <input type="text" id="station_name" name="station_name" readonly style="background: var(--light); font-weight: 600; color: var(--dark);">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Phone Number <span class="required-star">*</span></label>
                        <input type="tel" name="phone" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Station Address</label>
                    <textarea name="address"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                </div>

                <!-- Account Details - Stores in users table -->
                <div class="section-divider">
                    <div class="section-title">👤 Station Staff Account</div>

                    <div class="form-group">
                        <label>Staff/Manager Full Name <span class="required-star">*</span></label>
                        <input type="text" name="staff_name" required value="<?php echo isset($_POST['staff_name']) ? htmlspecialchars($_POST['staff_name']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>Username <span class="required-star">*</span></label>
                        <input type="text" name="username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Password <span class="required-star">*</span></label>
                            <div class="password-wrapper">
                                <input type="password" id="password" name="password" required minlength="6">
                                <button type="button" class="toggle-password" onclick="togglePassword('password')">👁️</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Confirm Password <span class="required-star">*</span></label>
                            <div class="password-wrapper">
                                <input type="password" id="confirm_password" name="confirm_password" required>
                                <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">👁️</button>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="register-btn">🏪 Register Station</button>
            </form>

            <a href="../login.php" class="back-link">← Already have an account? Login</a>
        </div>
    </div>

    <script>
        // Auto-generate full station name
        function generateFullName() {
            const company = document.getElementById('company_name').value.trim();
            const branch = document.getElementById('branch_name').value.trim();
            const city = document.getElementById('city').value.trim();
            
            let fullName = '';
            
            if(company) {
                fullName = company;
                if(city && branch) {
                    fullName = company + ' - ' + city + ' ' + branch;
                } else if(city) {
                    fullName = company + ' - ' + city;
                } else if(branch) {
                    fullName = company + ' - ' + branch;
                }
            }
            
            document.getElementById('station_name').value = fullName;
        }

        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = field.parentElement.querySelector('.toggle-password');
            
            if (field.type === 'password') {
                field.type = 'text';
                button.textContent = '🙈';
            } else {
                field.type = 'password';
                button.textContent = '👁️';
            }
        }

        // Auto-generate on page load if fields have values
        document.addEventListener('DOMContentLoaded', function() {
            generateFullName();
        });

        // Password validation on form submit
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password');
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
            
            const stationName = document.getElementById('station_name');
            if(!stationName.value.trim()) {
                e.preventDefault();
                alert('⚠️ Please fill in all required fields to generate the station name.');
                return false;
            }
        });
    </script>
</body>
</html>