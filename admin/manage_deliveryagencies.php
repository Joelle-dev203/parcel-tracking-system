<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION['staff_logged_in']) || !isset($_SESSION['staff_name'])) {
    header('Location: login.php');
    exit;
}

if($_SESSION['user_role'] != 'admin') {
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

$staff_name = $_SESSION['staff_name'];
$message = '';
$message_type = '';
$temp_password = '';

// Handle Add Agency
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_agency'])) {
    $agency_name = mysqli_real_escape_string($conn, trim($_POST['agency_name']));
    $contact_phone = mysqli_real_escape_string($conn, trim($_POST['contact_phone']));
    $contact_email = mysqli_real_escape_string($conn, trim($_POST['contact_email']));
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $vehicle_type = mysqli_real_escape_string($conn, trim($_POST['vehicle_type']));
    $vehicle_count = (int)$_POST['vehicle_count'];
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));
    
    if(empty($agency_name) || empty($contact_phone) || empty($username) || empty($contact_email)) {
        $message = "❌ Please fill in all required fields.";
        $message_type = "error";
    } else {
        $check = $conn->query("SELECT id FROM delivery_agencies WHERE username = '$username'");
        if($check->num_rows > 0) {
            $message = "❌ Username already exists. Please choose another.";
            $message_type = "error";
        } else {
            $check_agency = $conn->query("SELECT id FROM delivery_agencies WHERE agency_name = '$agency_name'");
            if($check_agency->num_rows > 0) {
                $message = "❌ Agency name already exists.";
                $message_type = "error";
            } else {
                // Generate temporary password
                $temp_password = bin2hex(random_bytes(3));
                $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
                
                $query = "INSERT INTO delivery_agencies (agency_name, contact_phone, contact_email, username, password, vehicle_type, vehicle_count, address, temp_password, status) 
                          VALUES ('$agency_name', '$contact_phone', '$contact_email', '$username', '$hashed_password', '$vehicle_type', $vehicle_count, '$address', 1, 'active')";
                
                if($conn->query($query)) {
                    $message = "✅ Agency added successfully!<br>";
                    $message .= "📝 Username: <strong>$username</strong><br>";
                    $message .= "🔑 Temporary Password: <strong>$temp_password</strong><br>";
                    $message .= "⚠️ The agency must change their password on first login.";
                    $message_type = "success";
                } else {
                    $message = "❌ Error: " . $conn->error;
                    $message_type = "error";
                }
            }
        }
    }
}

// Handle Delete Agency
if(isset($_GET['delete']) && isset($_GET['id'])) {
    $agency_id = (int)$_GET['delete'];
    
    $check = $conn->query("SELECT COUNT(*) as count FROM parcels WHERE delivery_agency_id = $agency_id");
    $result = $check->fetch_assoc();
    
    if($result['count'] > 0) {
        $message = "❌ Cannot delete! $result[count] parcels assigned to this agency.";
        $message_type = "error";
    } else {
        $query = "DELETE FROM delivery_agencies WHERE id = $agency_id";
        if($conn->query($query)) {
            $message = "✅ Agency deleted successfully!";
            $message_type = "success";
        } else {
            $message = "❌ Error: " . $conn->error;
            $message_type = "error";
        }
    }
}

// Handle Toggle Status
if(isset($_GET['toggle']) && isset($_GET['id'])) {
    $agency_id = (int)$_GET['id'];
    $current_status = $_GET['toggle'];
    $new_status = ($current_status == 'active') ? 'inactive' : 'active';
    $query = "UPDATE delivery_agencies SET status = '$new_status' WHERE id = $agency_id";
    if($conn->query($query)) {
        $message = "✅ Agency status updated!";
        $message_type = "success";
    } else {
        $message = "❌ Error: " . $conn->error;
        $message_type = "error";
    }
}

// Get all agencies
$agencies = $conn->query("SELECT a.*, 
                          (SELECT COUNT(*) FROM parcels WHERE delivery_agency_id = a.id AND status != 'delivered') as active_parcels 
                          FROM delivery_agencies a 
                          ORDER BY a.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Manage Delivery Agencies</title>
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
            --shadow: 0 25px 50px -12px rgba(0,0,0,0.15);
            --shadow-hover: 0 30px 60px -15px rgba(0,0,0,0.2);
        }

        body { 
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
            background: #f1f5f9; 
            color: var(--dark);
        }

        /* Top Navigation */
        .top-nav { 
            background: var(--white); 
            border-bottom: 1px solid var(--gray-light);
            padding: 0 30px; 
            position: sticky; 
            top: 0; 
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .nav-container { 
            max-width: 1400px; 
            margin: 0 auto; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 15px 0; 
        }

        .logo { 
            display: flex; 
            align-items: center; 
            gap: 10px; 
        }

        .logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            font-weight: 800;
        }

        .logo-text { 
            font-size: 22px; 
            font-weight: 800; 
            color: var(--dark);
            letter-spacing: -0.5px;
        }

        .logo-text span {
            color: var(--secondary);
        }

        .user-info { 
            display: flex; 
            align-items: center; 
            gap: 20px; 
        }

        .user-name { 
            font-weight: 600; 
            font-size: 14px;
            color: var(--dark);
        }

        .logout-btn { 
            background: var(--danger); 
            color: white; 
            padding: 8px 16px; 
            border-radius: 8px; 
            text-decoration: none; 
            font-size: 14px; 
            font-weight: 600; 
            transition: all 0.2s;
        }

        .logout-btn:hover { 
            background: #dc2626;
            transform: translateY(-1px);
        }

        /* Hamburger Menu */
        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
            cursor: pointer;
            padding: 8px;
            border: none;
            background: transparent;
            border-radius: 8px;
            transition: background 0.2s;
        }

        .hamburger:hover {
            background: var(--light);
        }

        .hamburger span {
            display: block;
            width: 28px;
            height: 3px;
            background: var(--dark);
            border-radius: 3px;
            transition: all 0.3s ease;
        }

        .hamburger.active span:nth-child(1) {
            transform: rotate(45deg) translate(5px, 6px);
        }

        .hamburger.active span:nth-child(2) {
            opacity: 0;
        }

        .hamburger.active span:nth-child(3) {
            transform: rotate(-45deg) translate(5px, -6px);
        }

        /* Sidebar */
        .sidebar { 
            position: fixed; 
            left: 0; 
            top: 70px; 
            width: 260px; 
            height: calc(100% - 70px); 
            background: var(--white); 
            border-right: 1px solid var(--gray-light);
            overflow-y: auto; 
            transition: transform 0.3s ease;
            z-index: 999;
        }

        .sidebar-closed {
            transform: translateX(-100%);
        }

        .nav-menu { 
            list-style: none; 
            padding: 20px 0; 
        }

        .nav-item { 
            margin: 5px 15px; 
        }

        .nav-link { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            padding: 12px 15px; 
            color: var(--gray); 
            text-decoration: none; 
            border-radius: 10px; 
            font-weight: 500; 
            transition: all 0.2s;
        }

        .nav-link:hover { 
            background: var(--light); 
            color: var(--secondary); 
        }

        .nav-link.active { 
            background: linear-gradient(135deg, rgba(37,99,235,0.1) 0%, rgba(139,92,246,0.1) 100%);
            color: var(--secondary);
            font-weight: 600;
        }

        /* Sidebar Overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 998;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.open {
            display: block;
            opacity: 1;
        }

        /* Main Content */
        .main-content { 
            margin-left: 260px; 
            padding: 30px; 
            max-width: calc(100% - 260px);
            transition: margin-left 0.3s ease;
        }

        .main-content.expanded {
            margin-left: 0;
            max-width: 100%;
        }

        /* Form Container */
        .form-container { 
            background: var(--white); 
            border-radius: 16px; 
            padding: 25px; 
            margin-bottom: 30px; 
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1); 
        }

        .form-container h2 { 
            margin-bottom: 20px; 
            font-weight: 700;
        }

        .form-row { 
            display: grid; 
            grid-template-columns: 1fr 1fr 1fr; 
            gap: 15px; 
            margin-bottom: 15px; 
        }

        .form-group { 
            margin-bottom: 15px; 
        }

        .form-group label { 
            display: block; 
            margin-bottom: 5px; 
            font-weight: 600; 
            font-size: 13px; 
        }

        .form-group input, 
        .form-group select, 
        .form-group textarea { 
            width: 100%; 
            padding: 10px 12px; 
            border: 2px solid var(--gray-light); 
            border-radius: 8px; 
            font-family: inherit; 
            transition: all 0.3s;
            font-size: 14px;
        }

        .form-group input:focus, 
        .form-group select:focus, 
        .form-group textarea:focus { 
            outline: none; 
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
        }

        .form-group textarea { 
            resize: vertical; 
            min-height: 60px; 
        }

        .submit-btn { 
            background: linear-gradient(135deg, var(--secondary), var(--accent)); 
            color: white; 
            border: none; 
            padding: 12px 24px; 
            border-radius: 8px; 
            font-size: 14px; 
            font-weight: 600; 
            cursor: pointer; 
            transition: all 0.3s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px -5px rgba(37,99,235,0.4);
        }

        /* Table Container */
        .table-container { 
            background: var(--white); 
            border-radius: 16px; 
            padding: 25px; 
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1); 
        }

        .table-container h2 { 
            margin-bottom: 20px; 
            font-weight: 700;
        }

        table { 
            width: 100%; 
            border-collapse: collapse; 
        }

        th { 
            background: var(--light); 
            padding: 12px; 
            text-align: left; 
            font-weight: 600; 
            font-size: 12px; 
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td { 
            padding: 12px; 
            border-bottom: 1px solid var(--gray-light); 
            font-size: 13px;
        }

        tr:hover td {
            background: var(--light);
        }

        /* Badges */
        .badge { 
            display: inline-block; 
            padding: 4px 10px; 
            border-radius: 20px; 
            font-size: 11px; 
            font-weight: 600; 
        }

        .badge-active { background: #d1fae5; color: #065f46; }
        .badge-inactive { background: #fee2e2; color: #991b1b; }
        .badge-temp { background: #fee2e2; color: #991b1b; }

        /* Buttons */
        .btn-sm { 
            padding: 4px 10px; 
            border-radius: 6px; 
            text-decoration: none; 
            font-size: 12px; 
            font-weight: 600; 
            transition: all 0.2s;
            display: inline-block;
        }

        .btn-sm:hover {
            transform: translateY(-1px);
        }

        .btn-toggle { 
            background: var(--warning); 
            color: white; 
        }

        .btn-toggle:hover {
            background: #d97706;
        }

        .btn-delete { 
            background: var(--danger); 
            color: white; 
        }

        .btn-delete:hover {
            background: #dc2626;
        }

        /* Messages */
        .message { 
            padding: 12px 16px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            font-size: 14px;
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

        .empty-state { 
            text-align: center; 
            padding: 40px; 
            color: var(--gray); 
        }

        .vehicle-tag { 
            display: inline-block; 
            padding: 2px 8px; 
            border-radius: 12px; 
            font-size: 11px; 
            background: #dbeafe; 
            color: #1e40af; 
        }

        .count-badge { 
            display: inline-block; 
            padding: 2px 8px; 
            border-radius: 12px; 
            font-size: 11px; 
            background: #fef3c7; 
            color: #92400e; 
        }

        .required-star { 
            color: var(--danger); 
        }

        /* Responsive */
        @media (max-width: 992px) {
            .top-nav {
                padding: 0 20px;
            }
        }

        @media (max-width: 768px) {
            .hamburger {
                display: flex;
            }

            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .sidebar-overlay.open {
                display: block;
                opacity: 1;
            }

            .main-content { 
                margin-left: 0; 
                max-width: 100%; 
                padding: 20px; 
            }

            .form-row { 
                grid-template-columns: 1fr; 
            }

            table { 
                display: block; 
                overflow-x: auto; 
            }

            .user-name {
                display: none;
            }

            .nav-container {
                padding: 12px 0;
            }
        }

        @media (max-width: 480px) {
            .form-container {
                padding: 18px;
            }
            .table-container {
                padding: 18px;
            }
            .logo-text {
                font-size: 18px;
            }
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <div class="top-nav">
        <div class="nav-container">
            <div style="display: flex; align-items: center; gap: 15px;">
                <!-- Hamburger Button -->
                <button class="hamburger" id="hamburgerBtn" aria-label="Toggle menu">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                                <div class="logo">
                    <div class="logo-icon">⚡</div>
                    <div class="logo-text">Fast<span>Track</span></div>
                </div>
            </div>

            <div class="user-info">
                <span class="user-name">👋 Welcome, <?php echo htmlspecialchars($staff_name); ?></span>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </div>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <ul class="nav-menu">
            <li class="nav-item"><a href="index.php" class="nav-link"><span>📊</span> Dashboard</a></li>
            <li class="nav-item"><a href="manage_agencies.php" class="nav-link active"><span>🏢</span> Manage Agencies</a></li>
            <li class="nav-item"><a href="manage_stations.php" class="nav-link"><span>🏪</span> Manage Stations</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <?php if($message): ?>
            <div class="message <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Add Agency Form -->
        <div class="form-container">
            <h2>➕ Add Delivery Agency</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Agency Name <span class="required-star">*</span></label>
                        <input type="text" name="agency_name" required placeholder="e.g., Fast Express Delivery">
                    </div>
                    <div class="form-group">
                        <label>Contact Phone <span class="required-star">*</span></label>
                        <input type="text" name="contact_phone" required placeholder="e.g., 674XXXXXX">
                    </div>
                    <div class="form-group">
                        <label>Contact Email <span class="required-star">*</span></label>
                        <input type="email" name="contact_email" required placeholder="e.g., info@agency.com">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Username <span class="required-star">*</span></label>
                        <input type="text" name="username" required placeholder="e.g., fast_express">
                        <div style="font-size: 11px; color: var(--gray); margin-top: 4px;">Username for agency login</div>
                    </div>
                    <div class="form-group">
                        <label>Vehicle Type</label>
                        <select name="vehicle_type">
                            <option value="">-- Select --</option>
                            <option value="motorcycle">Motorcycle</option>
                            <option value="van">Van</option>
                            <option value="truck">Truck</option>
                            <option value="bicycle">Bicycle</option>
                            <option value="car">Car</option>
                            <option value="multiple">Multiple</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Number of Vehicles</label>
                        <input type="number" name="vehicle_count" value="1" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" placeholder="Full address of the agency"></textarea>
                </div>
                <button type="submit" name="add_agency" class="submit-btn">➕ Add Agency</button>
            </form>
        </div>

        <!-- Agencies List -->
        <div class="table-container">
            <h2>📋 All Delivery Agencies</h2>
            <?php if($agencies && $agencies->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Agency Name</th>
                            <th>Username</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Vehicle</th>
                            <th>Vehicles</th>
                            <th>Parcels</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($agency = $agencies->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $agency['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($agency['agency_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($agency['username'] ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($agency['contact_phone']); ?></td>
                                <td><?php echo htmlspecialchars($agency['contact_email'] ?? '—'); ?></td>
                                <td><span class="vehicle-tag"><?php echo htmlspecialchars($agency['vehicle_type'] ?? '—'); ?></span></td>
                                <td><?php echo $agency['vehicle_count']; ?></td>
                                <td><span class="count-badge"><?php echo $agency['active_parcels']; ?></span></td>
                                <td>
                                    <?php if($agency['temp_password'] == 1): ?>
                                        <span class="badge badge-temp">⚠️ Temp</span>
                                    <?php endif; ?>
                                    <span class="badge badge-<?php echo $agency['status']; ?>">
                                        <?php echo ucfirst($agency['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?toggle=<?php echo $agency['status']; ?>&id=<?php echo $agency['id']; ?>" class="btn-sm btn-toggle" onclick="return confirm('Change agency status?')">
                                        <?php echo $agency['status'] == 'active' ? 'Deactivate' : 'Activate'; ?>
                                    </a>
                                    <a href="?delete=<?php echo $agency['id']; ?>" class="btn-sm btn-delete" onclick="return confirm('Delete this agency?')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">🏢 No delivery agencies found. Add your first agency above!</div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Sidebar Toggle
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const mainContent = document.getElementById('mainContent');

        function openSidebar() {
            hamburgerBtn.classList.add('active');
            sidebar.classList.add('open');
            overlay.classList.add('open');
            mainContent.classList.add('expanded');
            document.body.style.overflow = 'hidden';
        }

        function closeSidebar() {
            hamburgerBtn.classList.remove('active');
            sidebar.classList.remove('open');
            overlay.classList.remove('open');
            mainContent.classList.remove('expanded');
            document.body.style.overflow = '';
        }

        hamburgerBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (sidebar.classList.contains('open')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });

        overlay.addEventListener('click', closeSidebar);

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar.classList.contains('open')) {
                closeSidebar();
            }
        });

        // Close sidebar when a nav link is clicked (mobile)
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    closeSidebar();
                }
            });
        });

        // Handle resize - close sidebar on desktop
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768 && sidebar.classList.contains('open')) {
                closeSidebar();
            }
        });
    </script>
</body>
</html>