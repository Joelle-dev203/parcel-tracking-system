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

// Handle Mark as Arrived
if(isset($_POST['arrive_parcels']) && isset($_POST['parcels'])) {
    $selected_parcels = $_POST['parcels'];
    
    if(empty($selected_parcels)) {
        $message = "❌ Please select at least one parcel to mark as arrived.";
        $message_type = "error";
    } else {
        $tracking_numbers = implode("','", array_map(function($id) use ($conn) {
            return mysqli_real_escape_string($conn, $id);
        }, $selected_parcels));
        
        $query = "UPDATE parcels SET status = 'arrived' 
                  WHERE tracking_number IN ('$tracking_numbers') 
                  AND status = 'in_transit' 
                  AND destination_station = '$station_name'";
        
        if($conn->query($query)) {
            $count = count($selected_parcels);
            $message = "✅ $count parcel(s) marked as ARRIVED at $station_name! Ready for pickup or delivery.";
            $message_type = "success";
        } else {
            $message = "❌ Error: " . $conn->error;
            $message_type = "error";
        }
    }
}

// Handle Mark as Delivered (customer picks up at station)
if(isset($_POST['deliver_parcel'])) {
    $tracking_number = mysqli_real_escape_string($conn, $_POST['tracking_number']);
    $collected_by = mysqli_real_escape_string($conn, $_POST['collected_by']);
    $staff_verified_by = $staff_name;
    
    $query = "UPDATE parcels SET status = 'delivered', collected_by = '$collected_by', verified_by = '$staff_verified_by', delivered_at = NOW()
              WHERE tracking_number = '$tracking_number' 
              AND status = 'arrived' 
              AND destination_station = '$station_name'";
    
    if($conn->query($query)) {
        $message = "✅ Parcel $tracking_number marked as DELIVERED to: $collected_by";
        $message_type = "success";
    } else {
        $message = "❌ Error: " . $conn->error;
        $message_type = "error";
    }
}

// Get incoming parcels (in_transit) - arriving to this station
$incoming_query = "SELECT p.*, t.bus_number 
                   FROM parcels p 
                   LEFT JOIN trips t ON p.assigned_trip_id = t.id 
                   WHERE p.status = 'in_transit' 
                   AND TRIM(p.destination_station) = TRIM('$station_name')
                   ORDER BY p.updated_at DESC";
$incoming = $conn->query($incoming_query);

// Get arrived parcels (ready for pickup at this station)
$arrived_query = "SELECT p.*, t.bus_number 
                  FROM parcels p 
                  LEFT JOIN trips t ON p.assigned_trip_id = t.id 
                  WHERE p.status = 'arrived' 
                  AND TRIM(p.destination_station) = TRIM('$station_name')
                  ORDER BY p.updated_at DESC";
$arrived = $conn->query($arrived_query);

// Get delivered parcels from this station
$delivered_query = "SELECT * FROM parcels 
                    WHERE status = 'delivered' 
                    AND TRIM(destination_station) = TRIM('$station_name') 
                    ORDER BY delivered_at DESC LIMIT 20";
$delivered = $conn->query($delivered_query);

// Search parcel by tracking number (any status, but showing this station)
$search_result = null;
if(isset($_GET['search_tracking'])) {
    $search_tracking = mysqli_real_escape_string($conn, $_GET['search_tracking']);
    $search_query = "SELECT * FROM parcels 
                     WHERE tracking_number = '$search_tracking' 
                     AND (TRIM(origin_station) = TRIM('$station_name') OR TRIM(destination_station) = TRIM('$station_name'))";
    $search_result = $conn->query($search_query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Receive - <?php echo htmlspecialchars($station_name); ?></title>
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

        /* Sections */
        .section { 
            background: var(--white); 
            border-radius: 16px; 
            padding: 25px; 
            margin-bottom: 30px; 
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1); 
        }

        .section-title { 
            font-size: 20px; 
            margin-bottom: 20px; 
            padding-bottom: 10px; 
            border-bottom: 2px solid var(--gray-light);
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            font-weight: 700;
        }

        .section-title span:last-child {
            font-size: 12px; 
            font-weight: normal;
            color: var(--gray);
        }

        /* Search Box */
        .search-box { 
            display: flex; 
            gap: 10px; 
            margin-bottom: 20px; 
        }

        .search-box input { 
            flex: 1; 
            padding: 10px 15px; 
            border: 2px solid var(--gray-light); 
            border-radius: 8px; 
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
        }

        .search-box button { 
            background: linear-gradient(135deg, var(--secondary), var(--accent)); 
            color: white; 
            border: none; 
            padding: 10px 20px; 
            border-radius: 8px; 
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .search-box button:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(37,99,235,0.3);
        }

        /* Search Result */
        .search-result { 
            background: var(--light); 
            padding: 15px 20px; 
            border-radius: 8px; 
            margin-top: 15px; 
            border: 1px solid var(--gray-light);
        }

        .search-result h3 {
            margin-bottom: 10px;
            font-weight: 700;
        }

        .search-result p {
            margin: 5px 0;
            font-size: 14px;
        }

        /* Tables */
        .data-table { 
            width: 100%; 
            border-collapse: collapse; 
        }

        .data-table th { 
            background: var(--light); 
            padding: 12px; 
            text-align: left; 
            font-size: 12px; 
            font-weight: 600; 
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--gray-light);
        }

        .data-table td { 
            padding: 12px; 
            border-bottom: 1px solid var(--gray-light); 
            font-size: 13px; 
        }

        .data-table tr:hover td {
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

        .status-in_transit { background: #dbeafe; color: #1e40af; }
        .status-arrived { background: #fed7aa; color: #92400e; }
        .status-delivered { background: #d1fae5; color: #065f46; }

        .checkbox-col { 
            width: 40px; 
            text-align: center; 
        }

        .checkbox-col input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--secondary);
        }

        /* Buttons */
        .btn-sm { 
            padding: 5px 12px; 
            border-radius: 6px; 
            font-size: 12px; 
            font-weight: 600; 
            text-decoration: none; 
            border: none; 
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-sm:hover {
            transform: translateY(-1px);
        }

        .btn-arrive { 
            background: var(--warning); 
            color: white; 
        }

        .btn-arrive:hover {
            background: #d97706;
        }

        .btn-deliver { 
            background: var(--success); 
            color: white; 
        }

        .btn-deliver:hover {
            background: #16a34a;
        }

        .delivery-form { 
            display: flex; 
            gap: 5px; 
            align-items: center; 
            flex-wrap: wrap; 
        }

        .delivery-form input { 
            padding: 6px 10px; 
            border: 1px solid var(--gray-light); 
            border-radius: 4px; 
            font-size: 12px; 
            width: 180px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .delivery-form input:focus {
            outline: none;
            border-color: var(--secondary);
        }

        .empty-state { 
            text-align: center; 
            padding: 40px; 
            color: var(--gray); 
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

        .station-badge { 
            background: #dbeafe; 
            color: #1e40af; 
            padding: 2px 10px; 
            border-radius: 12px; 
            font-size: 11px; 
            font-weight: 600; 
            display: inline-block; 
        }

        .mass-action {
            margin-top: 15px;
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

            .data-table { 
                display: block; 
                overflow-x: auto; 
            }

            .delivery-form { 
                flex-direction: column; 
                align-items: stretch;
            }

            .delivery-form input {
                width: 100%;
            }

            .search-box { 
                flex-direction: column; 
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
            .section {
                padding: 18px;
            }
            .section-title {
                font-size: 17px;
            }
            .search-result {
                padding: 12px;
            }
        }
    </style>
    <script>
        function selectAll() {
            var checkboxes = document.querySelectorAll('input[name="parcels[]"]');
            var selectAllCheckbox = document.getElementById('select_all');
            if(selectAllCheckbox) {
                checkboxes.forEach(function(cb) { cb.checked = selectAllCheckbox.checked; });
            }
        }
    </script>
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
            <li class="nav-item"><a href="manage_trip.php" class="nav-link"><span>🚌</span> Manage Trips</a></li>
            <li class="nav-item"><a href="dispatch.php" class="nav-link"><span>📤</span> Dispatch</a></li>
            <li class="nav-item"><a href="receive.php" class="nav-link active"><span>📥</span> Receive</a></li>
            <li class="nav-item"><a href="agency_bookings.php" class="nav-link"><span>📋</span> Delivery Agency Bookings</a></li>
            <li class="nav-item"><a href="revenue.php" class="nav-link"><span>💰</span> Revenue</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <?php if($message): ?>
            <div class="message <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Search Parcel Section -->
        <div class="section">
            <div class="section-title"><span>🔍 Search Parcel</span></div>
            <form method="GET" class="search-box">
                <input type="text" name="search_tracking" placeholder="Enter Tracking Number" value="<?php echo isset($_GET['search_tracking']) ? htmlspecialchars($_GET['search_tracking']) : ''; ?>">
                <button type="submit">Search</button>
            </form>
            
            <?php if($search_result && $search_result->num_rows > 0): 
                $parcel = $search_result->fetch_assoc();
            ?>
                <div class="search-result">
                    <h3>📦 Parcel Details</h3>
                    <p><strong>Tracking Number:</strong> <?php echo $parcel['tracking_number']; ?></p>
                    <p><strong>From:</strong> <?php echo $parcel['origin_station']; ?> → <strong>To:</strong> <?php echo $parcel['destination_station']; ?></p>
                    <p><strong>Sender:</strong> <?php echo $parcel['sender_name']; ?> (<?php echo $parcel['sender_phone']; ?>)</p>
                    <p><strong>Receiver:</strong> <?php echo $parcel['receiver_name']; ?> (<?php echo $parcel['receiver_phone']; ?>)</p>
                    <p><strong>Status:</strong> 
                        <span class="status-badge status-<?php echo $parcel['status']; ?>">
                            <?php echo strtoupper(str_replace('_', ' ', $parcel['status'])); ?>
                        </span>
                    </p>
                    <?php if($parcel['status'] == 'arrived' && $parcel['destination_station'] == $station_name): ?>
                        <form method="POST" style="margin-top: 10px;">
                            <input type="hidden" name="tracking_number" value="<?php echo $parcel['tracking_number']; ?>">
                            <input type="text" name="collected_by" placeholder="Receiver Name + ID Number" required style="padding: 8px; width: 250px; margin-right: 10px;">
                            <button type="submit" name="deliver_parcel" class="btn-sm btn-deliver">Mark Delivered</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php elseif(isset($_GET['search_tracking'])): ?>
                <div class="empty-state">❌ Parcel not found at <?php echo htmlspecialchars($station_name); ?>.</div>
            <?php endif; ?>
        </div>

        <!-- Section 1: Incoming Parcels (In Transit) -->
        <div class="section">
            <div class="section-title">
                <span>🚌 Incoming Parcels (In Transit)</span>
                <span><?php echo $incoming->num_rows; ?> parcel(s)</span>
            </div>
            
            <?php if($incoming && $incoming->num_rows > 0): ?>
                <form method="POST">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="checkbox-col"><input type="checkbox" id="select_all" onclick="selectAll()"></th>
                                <th>Tracking #</th>
                                <th>Sender</th>
                                <th>Receiver</th>
                                <th>From → To</th>
                                <th>Bus</th>
                                <th>Parcel Worth</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($parcel = $incoming->fetch_assoc()): ?>
                                <tr>
                                    <td class="checkbox-col"><input type="checkbox" name="parcels[]" value="<?php echo $parcel['tracking_number']; ?>"></td>
                                    <td><strong><?php echo $parcel['tracking_number']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($parcel['sender_name']); ?></td>
                                    <td><?php echo htmlspecialchars($parcel['receiver_name']); ?></td>
                                    <td><?php echo htmlspecialchars($parcel['origin_station']); ?> → <?php echo htmlspecialchars($parcel['destination_station']); ?></td>
                                    <td><?php echo htmlspecialchars($parcel['bus_number'] ?? 'N/A'); ?></td>
                                    <td><span class="status-badge status-in_transit"><?php echo number_format($parcel['parcel_worth'] ?? 0, 0); ?> FCFA</span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <div class="mass-action">
                        <button type="submit" name="arrive_parcels" class="btn-sm btn-arrive" style="padding: 8px 20px;" onclick="return confirm('Mark selected parcels as ARRIVED at <?php echo htmlspecialchars($station_name); ?>?')">
                            📍 Mark Selected as Arrived
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="empty-state">📭 No incoming parcels to <?php echo htmlspecialchars($station_name); ?>.</div>
            <?php endif; ?>
        </div>

        <!-- Section 2: Arrived Parcels (Ready for Pickup at Station) -->
        <div class="section">
            <div class="section-title">
                <span>📦 Ready for Pickup (Arrived)</span>
                <span><?php echo $arrived->num_rows; ?> parcel(s)</span>
            </div>
            
            <?php if($arrived && $arrived->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Sender</th>
                            <th>Receiver</th>
                            <th>Phone</th>
                            <th>From → To</th>
                            <th>Arrived</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($parcel = $arrived->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo $parcel['tracking_number']; ?></strong></td>
                                <td><?php echo htmlspecialchars($parcel['sender_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_phone']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['origin_station']); ?> → <?php echo htmlspecialchars($parcel['destination_station']); ?></td>
                                <td><?php echo date('M d, H:i', strtotime($parcel['updated_at'])); ?></td>
                                <td>
                                    <form method="POST" class="delivery-form">
                                        <input type="hidden" name="tracking_number" value="<?php echo $parcel['tracking_number']; ?>">
                                        <input type="text" name="collected_by" placeholder="Receiver Name + ID" required>
                                        <button type="submit" name="deliver_parcel" class="btn-sm btn-deliver">Deliver</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">📭 No parcels ready for pickup at <?php echo htmlspecialchars($station_name); ?>.</div>
            <?php endif; ?>
        </div>

        <!-- Section 3: Recent Deliveries from this Station -->
        <div class="section">
            <div class="section-title">
                <span>✅ Recent Deliveries</span>
                <span><?php echo $delivered->num_rows; ?> parcel(s)</span>
            </div>
            
            <?php if($delivered && $delivered->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Receiver</th>
                            <th>From → To</th>
                            <th>Collected By</th>
                            <th>Verified By</th>
                            <th>Delivered At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($parcel = $delivered->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo $parcel['tracking_number']; ?></strong></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['origin_station']); ?> → <?php echo htmlspecialchars($parcel['destination_station']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['collected_by'] ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($parcel['verified_by'] ?? '—'); ?></td>
                                <td><?php echo date('M d, H:i', strtotime($parcel['delivered_at'] ?? $parcel['updated_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">📭 No deliveries recorded at <?php echo htmlspecialchars($station_name); ?>.</div>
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