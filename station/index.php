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
$station_city = $station['city'] ?? '';

// Get counts by status for this station only
$statuses = ['booked', 'in_transit', 'arrived', 'picked_up', 'delivered'];
$counts = [];
foreach($statuses as $status) {
    $query = "SELECT COUNT(*) as count FROM parcels WHERE station_id = $station_id AND status = '$status'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $counts[$status] = $row['count'] ?? 0;
}

// Get parcels claimed by agencies (picked_up) with agency name
$agency_parcels_query = "SELECT p.*, a.agency_name 
                         FROM parcels p 
                         LEFT JOIN delivery_agencies a ON p.delivery_agency_id = a.id 
                         WHERE p.station_id = $station_id AND p.status = 'picked_up'
                         ORDER BY p.updated_at DESC LIMIT 10";
$agency_parcels = $conn->query($agency_parcels_query);

// Get recent parcels for this station
$recent_query = "SELECT * FROM parcels WHERE station_id = $station_id ORDER BY created_at DESC LIMIT 10";
$recent_parcels = $conn->query($recent_query);

// Get today's bookings for this station
$today_date = date('Y-m-d');
$today_query = "SELECT COUNT(*) as today_booked FROM parcels WHERE station_id = $station_id AND DATE(created_at) = '$today_date'";
$today_result = $conn->query($today_query);
$today_booked = $today_result->fetch_assoc()['today_booked'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | <?php echo htmlspecialchars($station_name); ?></title>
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

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--accent) 100%);
            border-radius: 16px;
            padding: 30px 35px;
            margin-bottom: 30px;
            color: white;
        }

        .welcome-banner h1 {
            font-size: 28px;
            margin-bottom: 8px;
            font-weight: 800;
        }

        .welcome-banner p {
            opacity: 0.9;
            font-size: 16px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 16px;
            padding: 20px;
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .stat-number {
            font-size: 32px;
            font-weight: 800;
            color: var(--dark);
        }

        .stat-label {
            font-size: 12px;
            color: var(--gray);
            text-transform: uppercase;
            margin-top: 5px;
            font-weight: 600;
        }

        .stat-card.booked .stat-number { color: var(--gray); }
        .stat-card.in_transit .stat-number { color: var(--secondary); }
        .stat-card.arrived .stat-number { color: var(--warning); }
        .stat-card.picked_up .stat-number { color: var(--purple); }
        .stat-card.delivered .stat-number { color: var(--success); }

        /* Quick Stats */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .quick-stat {
            background: var(--white);
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .quick-stat .value {
            font-size: 28px;
            font-weight: 800;
            color: var(--secondary);
        }

        .quick-stat .label {
            font-size: 12px;
            color: var(--gray);
            text-transform: uppercase;
            font-weight: 600;
            margin-top: 5px;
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

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-light);
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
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
        }

        .data-table td {
            padding: 10px 12px;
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

        .status-booked { background: #e2e8f0; color: #475569; }
        .status-in_transit { background: #dbeafe; color: #1e40af; }
        .status-arrived { background: #fed7aa; color: #92400e; }
        .status-picked_up { background: #ede9fe; color: #6d28d9; }
        .status-delivered { background: #d1fae5; color: #065f46; }

        .agency-tag {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            background: #dbeafe;
            color: #1e40af;
        }

        .view-link {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .view-link:hover {
            color: var(--secondary-dark);
            text-decoration: underline;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 15px;
        }

        .quick-action {
            display: block;
            padding: 15px;
            background: var(--light);
            border-radius: 12px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            color: var(--dark);
            border: 1px solid var(--gray-light);
            transition: all 0.3s;
        }

        .quick-action:hover {
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .empty-state {
            text-align: center;
            color: var(--gray);
            padding: 30px;
        }

        .empty-state a {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
        }

        .empty-state a:hover {
            text-decoration: underline;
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

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .quick-stats {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                grid-template-columns: 1fr 1fr;
            }

            .welcome-banner h1 {
                font-size: 22px;
            }

            .welcome-banner {
                padding: 20px 25px;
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

            .data-table {
                display: block;
                overflow-x: auto;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-number {
                font-size: 24px;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }

            .logo-text {
                font-size: 18px;
            }

            .section {
                padding: 18px;
            }

            .welcome-banner h1 {
                font-size: 18px;
            }

            .welcome-banner p {
                font-size: 14px;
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
            <li class="nav-item"><a href="index.php" class="nav-link active"><span>📊</span> Dashboard</a></li>
            <li class="nav-item"><a href="book_parcel.php" class="nav-link"><span>📦</span> Book Parcel</a></li>
            <li class="nav-item"><a href="manage_trip.php" class="nav-link"><span>🚌</span> Manage Trips</a></li>
            <li class="nav-item"><a href="dispatch.php" class="nav-link"><span>📤</span> Dispatch</a></li>
            <li class="nav-item"><a href="receive.php" class="nav-link"><span>📥</span> Receive</a></li>
            <li class="nav-item"><a href="agency_bookings.php" class="nav-link"><span>📋</span> Delivery Agency Bookings</a></li>
            <li class="nav-item"><a href="revenue.php" class="nav-link"><span>💰</span> Revenue</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <h1>🏪 Welcome to <?php echo htmlspecialchars($station_name); ?></h1>
            <p>Manage your parcels, trips, and track agency pickups.</p>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card booked">
                <div class="stat-number"><?php echo $counts['booked']; ?></div>
                <div class="stat-label">📦 Booked</div>
            </div>
            <div class="stat-card in_transit">
                <div class="stat-number"><?php echo $counts['in_transit']; ?></div>
                <div class="stat-label">🚌 In Transit</div>
            </div>
            <div class="stat-card arrived">
                <div class="stat-number"><?php echo $counts['arrived']; ?></div>
                <div class="stat-label">📍 Arrived</div>
            </div>
            <div class="stat-card picked_up">
                <div class="stat-number"><?php echo $counts['picked_up']; ?></div>
                <div class="stat-label">📤 Picked Up</div>
            </div>
            <div class="stat-card delivered">
                <div class="stat-number"><?php echo $counts['delivered']; ?></div>
                <div class="stat-label">✅ Delivered</div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="quick-stats">
            <div class="quick-stat">
                <div class="value"><?php echo $today_booked; ?></div>
                <div class="label">Today's Bookings</div>
            </div>
        </div>

        <!-- Agency Bookings (Picked Up) -->
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">📤 Agency Bookings (Picked Up)</h3>
                <span style="font-size: 12px; color: var(--gray);"><?php echo $agency_parcels->num_rows; ?> parcel(s)</span>
            </div>

            <?php if($agency_parcels && $agency_parcels->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Receiver</th>
                            <th>Destination</th>
                            <th>Agency</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($parcel = $agency_parcels->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($parcel['tracking_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['destination_station']); ?></td>
                                <td><span class="agency-tag"><?php echo htmlspecialchars($parcel['agency_name'] ?? 'Unknown'); ?></span></td>
                                <td>
                                    <span class="status-badge status-<?php echo $parcel['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $parcel['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, H:i', strtotime($parcel['updated_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">📭 No parcels picked up by agencies yet.</div>
            <?php endif; ?>
        </div>

        <!-- Recent Parcels -->
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">📋 Recent Parcels</h3>
                <a href="book_parcel.php" class="view-link">+ Book New Parcel</a>
            </div>

            <?php if($recent_parcels && $recent_parcels->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Sender</th>
                            <th>Sender Phone</th>
                            <th>Receiver</th>
                            <th>Receiver Phone</th>
                            <th>Destination</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($parcel = $recent_parcels->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($parcel['tracking_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($parcel['sender_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['sender_phone']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_phone']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['destination_station']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $parcel['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $parcel['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, H:i', strtotime($parcel['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">📭 No parcels found. <a href="book_parcel.php">Book your first parcel</a></div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">⚡ Quick Actions</h3>
            </div>
            <div class="quick-actions">
                <a href="book_parcel.php" class="quick-action">📦 Book Parcel</a>
                <a href="dispatch.php" class="quick-action">🚌 Dispatch</a>
                <a href="receive.php" class="quick-action">📥 Receive</a>
                <a href="manage_trip.php" class="quick-action">🗓️ Manage Trips</a>
                <a href="agency_bookings.php" class="quick-action">📋 Agency Bookings</a>
                <a href="revenue.php" class="quick-action">💰 Revenue</a>
            </div>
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