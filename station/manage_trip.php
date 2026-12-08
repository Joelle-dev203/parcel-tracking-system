<?php
session_start();

// Check if user is logged in and is station staff
if(!isset($_SESSION['staff_logged_in']) || !isset($_SESSION['staff_name'])) {
    header('Location: ../login.php');
    exit;
}

if($_SESSION['user_role'] != 'station_staff' && $_SESSION['user_role'] != 'admin') {
    header('Location: ../index.php');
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
$station_id = $_SESSION['station_id'] ?? 0;

// Get station name
$station_query = "SELECT station_name, city FROM stations WHERE id = $station_id";
$station_result = $conn->query($station_query);
$station = $station_result->fetch_assoc();
$station_name = $station['station_name'] ?? 'My Station';

$message = '';
$message_type = '';

// Handle Add Trip
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_trip'])) {
    $bus_number = mysqli_real_escape_string($conn, $_POST['bus_number']);
    $driver_name = mysqli_real_escape_string($conn, $_POST['driver_name']);
    $destination = mysqli_real_escape_string($conn, $_POST['destination']);
    $departure_time = mysqli_real_escape_string($conn, $_POST['departure_time']);
    $arrival_time = mysqli_real_escape_string($conn, $_POST['arrival_time']);
    
    $query = "INSERT INTO trips (bus_number, driver_name, origin, destination, departure_time, arrival_time, status) 
              VALUES ('$bus_number', '$driver_name', '$station_name', '$destination', '$departure_time', '$arrival_time', 'scheduled')";
    
    if($conn->query($query)) {
        $message = "✅ Trip added successfully!";
        $message_type = "success";
    } else {
        $message = "❌ Error: " . $conn->error;
        $message_type = "error";
    }
}

// Handle Update Trip Status
if(isset($_GET['action']) && isset($_GET['id'])) {
    $trip_id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if($action == 'departed') {
        $query = "UPDATE trips SET status = 'departed' WHERE id = $trip_id AND origin = '$station_name'";
        $message = "✅ Trip marked as DEPARTED!";
    } elseif($action == 'arrived') {
        $query = "UPDATE trips SET status = 'arrived' WHERE id = $trip_id AND origin = '$station_name'";
        $message = "✅ Trip marked as ARRIVED!";
    } elseif($action == 'cancel') {
        $query = "UPDATE trips SET status = 'cancelled' WHERE id = $trip_id AND origin = '$station_name'";
        $message = "❌ Trip has been CANCELLED!";
    }
    
    if(isset($query) && $conn->query($query)) {
        $message_type = "success";
    } elseif(isset($query)) {
        $message = "❌ Error: " . $conn->error;
        $message_type = "error";
    }
}

// Handle Delete Trip
if(isset($_GET['delete']) && isset($_GET['id'])) {
    $trip_id = (int)$_GET['delete'];
    
    $check = $conn->query("SELECT COUNT(*) as count FROM parcels WHERE assigned_trip_id = $trip_id");
    $result = $check->fetch_assoc();
    
    if($result['count'] > 0) {
        $message = "❌ Cannot delete! $result[count] parcels assigned to this trip.";
        $message_type = "error";
    } else {
        $query = "DELETE FROM trips WHERE id = $trip_id AND origin = '$station_name'";
        if($conn->query($query)) {
            $message = "✅ Trip deleted successfully!";
            $message_type = "success";
        } else {
            $message = "❌ Error: " . $conn->error;
            $message_type = "error";
        }
    }
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$today_date = date('Y-m-d');

if($filter == 'today') {
    $trips_query = "SELECT * FROM trips WHERE origin = '$station_name' AND DATE(departure_time) = '$today_date' ORDER BY departure_time ASC";
} elseif($filter == 'upcoming') {
    $trips_query = "SELECT * FROM trips WHERE origin = '$station_name' AND departure_time > NOW() AND status != 'cancelled' ORDER BY departure_time ASC";
} elseif($filter == 'past') {
    $trips_query = "SELECT * FROM trips WHERE origin = '$station_name' AND departure_time < NOW() ORDER BY departure_time DESC";
} else {
    $trips_query = "SELECT * FROM trips WHERE origin = '$station_name' ORDER BY departure_time DESC";
}

$trips = $conn->query($trips_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Manage Trips - <?php echo htmlspecialchars($station_name); ?></title>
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

        .station-name { 
            font-size: 14px; 
            color: var(--gray); 
            margin-left: 10px; 
            font-weight: 500;
            border-left: 2px solid var(--gray-light);
            padding-left: 10px;
        }

        .user-info { 
            display: flex; 
            align-items: center; 
            gap: 20px; 
        }

        .user-name { 
            font-weight: 600; 
            color: var(--dark);
            font-size: 14px;
        }

        .user-role { 
            background: #dbeafe; 
            color: #1e40af; 
            padding: 4px 12px; 
            border-radius: 20px; 
            font-size: 11px; 
            font-weight: 600; 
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
            transition: all 0.2s; 
            font-weight: 500; 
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
        .form-group select { 
            width: 100%; 
            padding: 10px 12px; 
            border: 2px solid var(--gray-light); 
            border-radius: 8px; 
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus, 
        .form-group select:focus { 
            outline: none; 
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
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
            width: 100%;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px -5px rgba(37,99,235,0.4);
        }

        /* Filter Bar */
        .filter-bar { 
            display: flex; 
            gap: 10px; 
            margin-bottom: 20px; 
            flex-wrap: wrap; 
        }

        .filter-btn { 
            padding: 8px 16px; 
            background: var(--white); 
            border: 2px solid var(--gray-light); 
            border-radius: 8px; 
            text-decoration: none; 
            color: var(--dark); 
            font-size: 14px; 
            font-weight: 500;
            transition: all 0.2s;
        }

        .filter-btn:hover {
            border-color: var(--secondary);
            color: var(--secondary);
        }

        .filter-btn.active { 
            background: var(--secondary); 
            color: white; 
            border-color: var(--secondary); 
        }

        /* Table */
        .table-container {
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .trips-table { 
            width: 100%; 
            border-collapse: collapse; 
        }

        .trips-table th { 
            background: var(--light); 
            padding: 12px; 
            text-align: left; 
            font-size: 12px; 
            font-weight: 600; 
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .trips-table td { 
            padding: 12px; 
            border-bottom: 1px solid var(--gray-light); 
            font-size: 14px; 
        }

        .trips-table tr:hover td {
            background: var(--light);
        }

        /* Status Badges */
        .status-badge { 
            display: inline-block; 
            padding: 4px 12px; 
            border-radius: 20px; 
            font-size: 11px; 
            font-weight: 600; 
        }

        .status-scheduled { background: #dbeafe; color: #1e40af; }
        .status-departed { background: #fed7aa; color: #92400e; }
        .status-arrived { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        /* Action Buttons */
        .action-buttons { 
            display: flex; 
            gap: 8px; 
            flex-wrap: wrap; 
        }

        .btn-sm { 
            padding: 4px 12px; 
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

        .btn-departed { background: var(--warning); color: white; }
        .btn-departed:hover { background: #d97706; }

        .btn-arrived { background: var(--success); color: white; }
        .btn-arrived:hover { background: #16a34a; }

        .btn-cancel { background: var(--danger); color: white; }
        .btn-cancel:hover { background: #dc2626; }

        .btn-delete { background: var(--gray); color: white; }
        .btn-delete:hover { background: #4b5563; }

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
            color: var(--gray); 
            padding: 30px; 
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

            .filter-bar { 
                justify-content: center; 
            }

            .trips-table { 
                display: block; 
                overflow-x: auto; 
            }

            .user-name {
                display: none;
            }

            .user-role {
                display: none;
            }

            .station-name {
                font-size: 12px;
                padding-left: 6px;
                margin-left: 6px;
            }

            .nav-container {
                padding: 12px 0;
            }
        }

        @media (max-width: 480px) {
            .logo-text {
                font-size: 18px;
            }
            .form-container {
                padding: 18px;
            }
            .filter-btn {
                font-size: 12px;
                padding: 6px 12px;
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
                    <span class="station-name"><?php echo htmlspecialchars($station_name); ?></span>
                </div>
            </div>

            <div class="user-info">
                <span class="user-name">👋 <?php echo htmlspecialchars($staff_name); ?></span>
                <span class="user-role">Station Staff</span>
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
            <li class="nav-item"><a href="book_parcel.php" class="nav-link"><span>📦</span> Book Parcel</a></li>
            <li class="nav-item"><a href="manage_trip.php" class="nav-link active"><span>🚌</span> Manage Trips</a></li>
            <li class="nav-item"><a href="dispatch.php" class="nav-link"><span>📤</span> Dispatch</a></li>
            <li class="nav-item"><a href="receive.php" class="nav-link"><span>📥</span> Receive</a></li>
            <li class="nav-item"><a href="agency_bookings.php" class="nav-link"><span>📋</span> Delivery Agency Bookings</a></li>
            <li class="nav-item"><a href="revenue.php" class="nav-link"><span>💰</span> Revenue</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <?php if($message): ?>
            <div class="message <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Add Trip Form -->
        <div class="form-container">
            <h2>➕ Add New Bus Trip from <?php echo htmlspecialchars($station_name); ?></h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Bus Number *</label>
                        <input type="text" name="bus_number" required placeholder="e.g., LT 123 AB">
                    </div>
                    <div class="form-group">
                        <label>Driver Name *</label>
                        <input type="text" name="driver_name" required placeholder="Full name">
                    </div>
                    <div class="form-group">
                        <label>Destination *</label>
                        <input type="text" name="destination" required placeholder="Enter destination station name">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Departure Date & Time *</label>
                        <input type="datetime-local" name="departure_time" required>
                    </div>
                    <div class="form-group">
                        <label>Estimated Arrival</label>
                        <input type="datetime-local" name="arrival_time">
                    </div>
                    <div class="form-group" style="display: flex; align-items: flex-end;">
                        <button type="submit" name="add_trip" class="submit-btn">➕ Add Trip</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <a href="?filter=all" class="filter-btn <?php echo $filter == 'all' ? 'active' : ''; ?>">All Trips</a>
            <a href="?filter=today" class="filter-btn <?php echo $filter == 'today' ? 'active' : ''; ?>">Today's Trips</a>
            <a href="?filter=upcoming" class="filter-btn <?php echo $filter == 'upcoming' ? 'active' : ''; ?>">Upcoming</a>
            <a href="?filter=past" class="filter-btn <?php echo $filter == 'past' ? 'active' : ''; ?>">Past Trips</a>
        </div>

        <!-- Trips List -->
        <div class="table-container">
            <?php if($trips && $trips->num_rows > 0): ?>
                <table class="trips-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Bus</th>
                            <th>Driver</th>
                            <th>Route</th>
                            <th>Departure</th>
                            <th>Arrival</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($trip = $trips->fetch_assoc()): ?>
                            <?php
                            $status_class = '';
                            switch($trip['status']) {
                                case 'scheduled': $status_class = 'status-scheduled'; break;
                                case 'departed': $status_class = 'status-departed'; break;
                                case 'arrived': $status_class = 'status-arrived'; break;
                                case 'cancelled': $status_class = 'status-cancelled'; break;
                            }
                            ?>
                            <tr>
                                <td><?php echo $trip['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($trip['bus_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($trip['driver_name']); ?></td>
                                <td><?php echo htmlspecialchars($trip['origin']); ?> → <?php echo htmlspecialchars($trip['destination']); ?></td>
                                <td><?php echo date('M d, H:i', strtotime($trip['departure_time'])); ?></td>
                                <td><?php echo $trip['arrival_time'] ? date('M d, H:i', strtotime($trip['arrival_time'])) : '—'; ?></td>
                                <td><span class="status-badge <?php echo $status_class; ?>"><?php echo ucfirst($trip['status']); ?></span></td>
                                <td class="action-buttons">
                                    <?php if($trip['status'] == 'scheduled'): ?>
                                        <a href="?action=departed&id=<?php echo $trip['id']; ?>" class="btn-sm btn-departed" onclick="return confirm('Mark as DEPARTED?')">🚌 Depart</a>
                                    <?php endif; ?>
                                    <?php if($trip['status'] == 'departed'): ?>
                                        <a href="?action=arrived&id=<?php echo $trip['id']; ?>" class="btn-sm btn-arrived" onclick="return confirm('Mark as ARRIVED?')">📍 Arrived</a>
                                    <?php endif; ?>
                                    <?php if($trip['status'] != 'cancelled' && $trip['status'] != 'arrived'): ?>
                                        <a href="?action=cancel&id=<?php echo $trip['id']; ?>" class="btn-sm btn-cancel" onclick="return confirm('Cancel this trip?')">❌ Cancel</a>
                                    <?php endif; ?>
                                    <?php if($trip['status'] == 'cancelled' || $trip['status'] == 'arrived'): ?>
                                        <a href="?delete=<?php echo $trip['id']; ?>" class="btn-sm btn-delete" onclick="return confirm('Delete this trip?')">🗑️ Delete</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">🚌 No trips found for <?php echo htmlspecialchars($station_name); ?>. Create your first trip above!</div>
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