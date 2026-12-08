<?php
session_start();

// Check if agency is logged in
if(!isset($_SESSION['agency_logged_in']) || !isset($_SESSION['agency_name'])) {
    header('Location: ../login.php');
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

// Get filter
$station_filter = isset($_GET['station']) ? (int)$_GET['station'] : 0;
$station_where = $station_filter > 0 ? "AND p.station_id = $station_filter" : "";

// Handle Claim Parcels
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['claim_parcels'])) {
    $selected_parcels = isset($_POST['parcels']) ? $_POST['parcels'] : [];
    
    if(empty($selected_parcels)) {
        $message = "❌ Please select at least one parcel to claim.";
        $message_type = "error";
    } else {
        $tracking_numbers = implode("','", array_map(function($id) use ($conn) {
            return mysqli_real_escape_string($conn, $id);
        }, $selected_parcels));
        
        $query = "UPDATE parcels SET delivery_agency_id = $agency_id, status = 'picked_up' 
                  WHERE tracking_number IN ('$tracking_numbers') 
                  AND status = 'arrived' 
                  AND delivery_agency_id IS NULL";
        
        if($conn->query($query)) {
            $count = count($selected_parcels);
            $message = "✅ $count parcel(s) claimed successfully! Status changed to PICKED UP.";
            $message_type = "success";
        } else {
            $message = "❌ Error: " . $conn->error;
            $message_type = "error";
        }
    }
}

// Get available parcels (arrived, not claimed)
$parcels_query = "SELECT p.*, s.station_name as station_name, t.bus_number 
                  FROM parcels p 
                  LEFT JOIN stations s ON p.station_id = s.id 
                  LEFT JOIN trips t ON p.assigned_trip_id = t.id 
                  WHERE p.status = 'arrived' 
                  AND p.delivery_agency_id IS NULL
                  $station_where
                  ORDER BY p.station_id, p.updated_at ASC";
$parcels = $conn->query($parcels_query);

// Get all stations for filter
$stations = $conn->query("SELECT id, station_name, city FROM stations WHERE status = 'active' ORDER BY station_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Available Parcels</title>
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

        /* Section */
        .section {
            background: var(--white);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-light);
            flex-wrap: wrap;
            gap: 10px;
        }

        .section-title { 
            font-size: 20px; 
            font-weight: 700; 
        }

        /* Filter Bar */
        .filter-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-bar select {
            padding: 8px 12px;
            border: 2px solid var(--gray-light);
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
            background: var(--white);
        }

        .filter-bar select:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
        }

        .filter-bar .btn-filter {
            padding: 8px 16px;
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .filter-bar .btn-filter:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(37,99,235,0.3);
        }

        .filter-bar .btn-clear {
            padding: 8px 16px;
            background: var(--gray-light);
            color: var(--dark);
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .filter-bar .btn-clear:hover {
            background: #d1d5db;
        }

        /* Tables */
        .data-table { 
            width: 100%; 
            border-collapse: collapse; 
        }

        .data-table th {
            text-align: left;
            padding: 10px 12px;
            background: var(--light);
            font-weight: 600;
            font-size: 12px;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--gray-light);
        }

        .data-table td { 
            padding: 10px 12px; 
            border-bottom: 1px solid var(--gray-light); 
            font-size: 13px; 
        }

        .data-table tr:hover td {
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

        /* Status Badges */
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            background: #fed7aa;
            color: #92400e;
        }

        .worth-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            background: #d1fae5;
            color: #065f46;
        }

        .station-tag {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            background: #dbeafe;
            color: #1e40af;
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

        .btn-claim { 
            background: var(--secondary); 
            color: white; 
        }

        .btn-claim:hover {
            background: var(--secondary-dark);
        }

        .btn-claim-all { 
            background: var(--success); 
            color: white; 
        }

        .btn-claim-all:hover {
            background: #16a34a;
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

        .empty-state span {
            font-size: 13px;
        }

        /* Parcel Groups */
        .parcel-group { 
            margin-bottom: 25px; 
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

        /* Claim Button */
        .claim-btn {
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

        .claim-btn:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 10px 25px -5px rgba(37,99,235,0.4); 
        }

        .back-link {
            display: inline-block;
            margin-top: 15px;
            color: var(--gray);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }

        .back-link:hover { 
            color: var(--secondary); 
        }

        .count-badge {
            background: var(--light);
            color: var(--gray);
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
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

            .filter-bar { 
                flex-direction: column; 
                align-items: stretch;
            }

            .filter-bar form {
                width: 100%;
                flex-direction: column;
            }

            .filter-bar select {
                width: 100%;
            }

            .filter-bar .btn-filter,
            .filter-bar .btn-clear {
                width: 100%;
                text-align: center;
            }

            .user-name {
                display: none;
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
            .parcel-group-header {
                font-size: 14px;
                flex-direction: column;
                gap: 8px;
                text-align: center;
            }
            .claim-btn {
                font-size: 14px;
                padding: 12px 20px;
            }
        }
    </style>
    <script>
        function selectAll(group, checkbox) {
            var checkboxes = document.querySelectorAll('input[name="parcels[]"][data-group="' + group + '"]');
            checkboxes.forEach(function(cb) { cb.checked = checkbox.checked; });
        }
        function updateSelectAll(group) {
            var checkboxes = document.querySelectorAll('input[name="parcels[]"][data-group="' + group + '"]');
            var selectAllCheckbox = document.getElementById('select_all_' + group.replace(/\s/g, '_'));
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
                </div>
            </div>

            <div class="user-info">
                <span class="user-name">👋 <?php echo htmlspecialchars($agency_name); ?></span>
                <span class="user-role">Delivery Agency</span>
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
            <li class="nav-item"><a href="available.php" class="nav-link active"><span>📦</span> Available Parcels</a></li>
            <li class="nav-item"><a href="pickup.php" class="nav-link"><span>📤</span> My Pickups</a></li>
            <li class="nav-item"><a href="deliveries.php" class="nav-link"><span>✅</span> Delivered Parcels</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <?php if($message): ?>
            <div class="message <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="section">
            <div class="section-header">
                <span class="section-title">📦 Available Parcels to book</span>
                <span class="count-badge"><?php echo $parcels->num_rows; ?> parcels available</span>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar">
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; width: 100%;">
                    <select name="station" style="flex: 1; min-width: 200px;">
                        <option value="">All Stations</option>
                        <?php while($station = $stations->fetch_assoc()): ?>
                            <option value="<?php echo $station['id']; ?>" <?php echo isset($_GET['station']) && $_GET['station'] == $station['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($station['station_name']); ?> (<?php echo htmlspecialchars($station['city']); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="submit" class="btn-filter">Filter</button>
                    <a href="available.php" class="btn-clear">Clear</a>
                </form>
            </div>

            <?php if($parcels && $parcels->num_rows > 0): ?>
                <form method="POST">
                    <?php 
                    // Group parcels by station
                    $grouped = [];
                    while($parcel = $parcels->fetch_assoc()) {
                        $station = $parcel['station_name'] ?? 'Unknown Station';
                        if(!isset($grouped[$station])) {
                            $grouped[$station] = [];
                        }
                        $grouped[$station][] = $parcel;
                    }
                    ?>

                    <?php foreach($grouped as $station => $parcels_list): ?>
                        <div class="parcel-group">
                            <div class="parcel-group-header">
                                <span>🏪 Station: <strong><?php echo htmlspecialchars($station); ?></strong></span>
                                <label class="select-all">
                                    <input type="checkbox" id="select_all_<?php echo str_replace(' ', '_', $station); ?>" onclick="selectAll('<?php echo $station; ?>', this)">
                                    Select All
                                </label>
                            </div>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th class="checkbox-col">Select</th>
                                        <th>Tracking #</th>
                                        <th>Sender</th>
                                        <th>Receiver</th>
                                        <th>Receiver Phone</th>
                                        <th>From → To</th>
                                        <th>Parcel Worth</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($parcels_list as $parcel): ?>
                                        <tr>
                                            <td class="checkbox-col">
                                                <input type="checkbox" name="parcels[]" value="<?php echo $parcel['tracking_number']; ?>" 
                                                       data-group="<?php echo $station; ?>" onclick="updateSelectAll('<?php echo $station; ?>')">
                                            </td>
                                            <td><strong><?php echo htmlspecialchars($parcel['tracking_number']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($parcel['sender_name']); ?></td>
                                            <td><?php echo htmlspecialchars($parcel['receiver_name']); ?></td>
                                            <td><?php echo htmlspecialchars($parcel['receiver_phone']); ?></td>
                                            <td><?php echo htmlspecialchars($parcel['origin_station']); ?> → <?php echo htmlspecialchars($parcel['destination_station']); ?></td>
                                            <td><span class="worth-badge"><?php echo number_format($parcel['parcel_worth'] ?? 0, 0); ?> FCFA</span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endforeach; ?>

                    <button type="submit" name="claim_parcels" class="claim-btn" 
                            onclick="return confirm(' selected parcels? They will be marked as PICKED UP.')">
                        📤 Selected Parcels →
                    </button>
                </form>
            <?php else: ?>
                <div class="empty-state">
                    📭 No parcels available for claim at this time.<br>
                    <span>Check back later or contact the station.</span>
                </div>
            <?php endif; ?>

            <a href="index.php" class="back-link">← Back to Dashboard</a>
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