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

// Handle dispatch form submission
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['dispatch_parcels'])) {
    $trip_id = (int)$_POST['trip_id'];
    $selected_parcels = isset($_POST['parcels']) ? $_POST['parcels'] : [];
    
    if(empty($selected_parcels)) {
        $message = "❌ Please select at least one parcel to dispatch.";
        $message_type = "error";
    } elseif($trip_id <= 0) {
        $message = "❌ Please select a valid bus trip.";
        $message_type = "error";
    } else {
        $tracking_numbers = implode("','", array_map(function($id) use ($conn) {
            return mysqli_real_escape_string($conn, $id);
        }, $selected_parcels));
        
        $query = "UPDATE parcels SET status = 'in_transit', assigned_trip_id = $trip_id 
                  WHERE tracking_number IN ('$tracking_numbers') AND status = 'booked' AND origin_station = '$station_name'";
        
        if($conn->query($query)) {
            $count = count($selected_parcels);
            $message = "✅ $count parcel(s) dispatched successfully! Status changed to IN TRANSIT.";
            $message_type = "success";
        } else {
            $message = "❌ Error: " . $conn->error;
            $message_type = "error";
        }
    }
}

// Get trips from this station only
$trips_query = "SELECT * FROM trips WHERE origin = '$station_name' AND status = 'scheduled' ORDER BY departure_time ASC";
$trips = $conn->query($trips_query);

// Get booked parcels for this station only
$parcels_query = "SELECT * FROM parcels WHERE status = 'booked' AND origin_station = '$station_name' ORDER BY created_at ASC";
$parcels = $conn->query($parcels_query);

// Group parcels by destination
$parcels_by_destination = [];
if($parcels && $parcels->num_rows > 0) {
    while($parcel = $parcels->fetch_assoc()) {
        $dest = $parcel['destination_station'];
        if(!isset($parcels_by_destination[$dest])) {
            $parcels_by_destination[$dest] = [];
        }
        $parcels_by_destination[$dest][] = $parcel;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Dispatch - <?php echo htmlspecialchars($station_name); ?></title>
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

        /* Dispatch Container */
        .dispatch-container { 
            background: var(--white); 
            border-radius: 16px; 
            padding: 25px; 
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1); 
        }

        .section-title { 
            font-size: 20px; 
            margin-bottom: 20px; 
            padding-bottom: 10px; 
            border-bottom: 2px solid var(--gray-light);
            font-weight: 700;
        }

        /* Trip Selector */
        .trip-selector { 
            background: var(--light); 
            padding: 20px; 
            border-radius: 12px; 
            margin-bottom: 25px; 
            border: 1px solid var(--gray-light);
        }

        .trip-selector label { 
            font-weight: 600; 
            display: block; 
            margin-bottom: 8px; 
        }

        .trip-selector select { 
            width: 100%; 
            padding: 12px; 
            border: 2px solid var(--gray-light); 
            border-radius: 8px; 
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .trip-selector select:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
        }

        /* Parcel Groups */
        .parcel-group { 
            margin-bottom: 30px; 
            border: 1px solid var(--gray-light); 
            border-radius: 12px; 
            overflow: hidden; 
        }

        .parcel-group-header { 
            background: var(--light); 
            padding: 12px 20px; 
            font-weight: 700; 
            font-size: 16px; 
            border-bottom: 1px solid var(--gray-light); 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
        }

        .select-all { 
            font-size: 13px; 
            font-weight: normal; 
        }

        .select-all input { 
            margin-right: 5px; 
        }

        .parcel-table { 
            width: 100%; 
            border-collapse: collapse; 
        }

        .parcel-table th { 
            background: var(--light); 
            padding: 10px 12px; 
            text-align: left; 
            font-size: 12px; 
            font-weight: 600; 
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--gray-light);
        }

        .parcel-table td { 
            padding: 10px 12px; 
            border-bottom: 1px solid var(--gray-light); 
            font-size: 13px; 
        }

        .parcel-table tr:hover td {
            background: var(--light);
        }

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

        .worth-badge { 
            display: inline-block; 
            padding: 3px 10px; 
            border-radius: 12px; 
            font-size: 11px; 
            font-weight: 600; 
            background: #d1fae5; 
            color: #065f46; 
        }

        .empty-state { 
            text-align: center; 
            padding: 40px; 
            color: var(--gray); 
        }

        /* Dispatch Button */
        .dispatch-btn { 
            background: linear-gradient(135deg, var(--secondary), var(--accent)); 
            color: white; 
            border: none; 
            padding: 14px 30px; 
            border-radius: 10px; 
            font-size: 16px; 
            font-weight: 700; 
            cursor: pointer; 
            width: 100%; 
            margin-top: 20px; 
            transition: all 0.3s; 
        }

        .dispatch-btn:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 10px 25px -5px rgba(37,99,235,0.4); 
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

        .info-box { 
            background: #dbeafe; 
            padding: 12px 16px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            font-size: 13px; 
            color: #1e40af;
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

            .parcel-table { 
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
            .dispatch-container {
                padding: 18px;
            }
            .section-title {
                font-size: 18px;
            }
        }
    </style>
    <script>
        function selectAll(destination, checkbox) {
            var checkboxes = document.querySelectorAll('input[name="parcels[]"][data-destination="' + destination + '"]');
            checkboxes.forEach(function(cb) { cb.checked = checkbox.checked; });
        }
        function updateSelectAll(destination) {
            var checkboxes = document.querySelectorAll('input[name="parcels[]"][data-destination="' + destination + '"]');
            var selectAllCheckbox = document.getElementById('select_all_' + destination.replace(/\s/g, '_'));
            if(selectAllCheckbox) {
                var allChecked = true;
                checkboxes.forEach(function(cb) { if(!cb.checked) allChecked = false; });
                selectAllCheckbox.checked = allChecked;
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
            <li class="nav-item"><a href="dispatch.php" class="nav-link active"><span>📤</span> Dispatch</a></li>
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

        <div class="dispatch-container">
            <h2 class="section-title">📤 Dispatch Parcels from <?php echo htmlspecialchars($station_name); ?></h2>

            <form method="POST">
                <div class="trip-selector">
                    <label>🚌 Select Bus Trip *</label>
                    <select name="trip_id" required>
                        <option value="">-- Select a bus trip --</option>
                        <?php if($trips && $trips->num_rows > 0): ?>
                            <?php while($trip = $trips->fetch_assoc()): ?>
                                <option value="<?php echo $trip['id']; ?>">
                                    🚌 <?php echo htmlspecialchars($trip['bus_number']); ?> | 
                                    <?php echo htmlspecialchars($trip['origin']); ?> → <?php echo htmlspecialchars($trip['destination']); ?> | 
                                    Depart: <?php echo date('M d, H:i', strtotime($trip['departure_time'])); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="" disabled>No scheduled trips found. Create a trip first.</option>
                        <?php endif; ?>
                    </select>
                </div>

                <?php if(empty($parcels_by_destination)): ?>
                    <div class="empty-state">📭 No parcels available for dispatch at <?php echo htmlspecialchars($station_name); ?>.</div>
                <?php else: ?>
                    <?php foreach($parcels_by_destination as $destination => $parcels_list): ?>
                        <div class="parcel-group">
                            <div class="parcel-group-header">
                                <span>📍 Destination: <strong><?php echo htmlspecialchars($destination); ?></strong></span>
                                <label class="select-all">
                                    <input type="checkbox" id="select_all_<?php echo str_replace(' ', '_', $destination); ?>" onclick="selectAll('<?php echo $destination; ?>', this)">
                                    Select All
                                </label>
                            </div>
                            <table class="parcel-table">
                                <thead>
                                    <tr>
                                        <th class="checkbox-col">Select</th>
                                        <th>Tracking #</th>
                                        <th>Sender</th>
                                        <th>Receiver</th>
                                        <th>Receiver Phone</th>
                                        <th>Parcel Worth</th>
                                        <th>Booked On</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($parcels_list as $parcel): ?>
                                        <tr>
                                            <td class="checkbox-col">
                                                <input type="checkbox" name="parcels[]" value="<?php echo $parcel['tracking_number']; ?>" 
                                                       data-destination="<?php echo $destination; ?>" onclick="updateSelectAll('<?php echo $destination; ?>')">
                                            </td>
                                            <td><strong><?php echo htmlspecialchars($parcel['tracking_number']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($parcel['sender_name']); ?></td>
                                            <td><?php echo htmlspecialchars($parcel['receiver_name']); ?></td>
                                            <td><?php echo htmlspecialchars($parcel['receiver_phone']); ?></td>
                                            <td><span class="worth-badge"><?php echo number_format($parcel['parcel_worth'] ?? 0, 0); ?> FCFA</span></td>
                                            <td><?php echo date('M d, H:i', strtotime($parcel['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endforeach; ?>
                    
                    <button type="submit" name="dispatch_parcels" class="dispatch-btn" 
                            onclick="return confirm('Confirm dispatch of selected parcels? Status will change to IN TRANSIT.')">
                        🚌 Dispatch Selected Parcels →
                    </button>
                <?php endif; ?>
            </form>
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