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

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'today';
$today_date = date('Y-m-d');

// Date ranges
if($filter == 'today') {
    $date_condition = "DATE(created_at) = '$today_date'";
    $period_label = "Today";
} elseif($filter == 'week') {
    $week_start = date('Y-m-d', strtotime('-7 days'));
    $date_condition = "DATE(created_at) >= '$week_start'";
    $period_label = "This Week";
} elseif($filter == 'month') {
    $month_start = date('Y-m-d', strtotime('-30 days'));
    $date_condition = "DATE(created_at) >= '$month_start'";
    $period_label = "This Month";
} elseif($filter == 'all') {
    $date_condition = "1=1";
    $period_label = "All Time";
} else {
    $date_condition = "DATE(created_at) = '$today_date'";
    $period_label = "Today";
}

// Get revenue data
$revenue_query = "SELECT 
                    SUM(price) as total_revenue,
                    COUNT(*) as total_parcels
                FROM parcels
                WHERE station_id = $station_id AND $date_condition";
$revenue_result = $conn->query($revenue_query);
$revenue = $revenue_result->fetch_assoc();

// Get daily breakdown for chart
$daily_query = "SELECT 
                    DATE(created_at) as date,
                    SUM(price) as daily_total,
                    COUNT(*) as daily_count
                FROM parcels
                WHERE station_id = $station_id AND $date_condition
                GROUP BY DATE(created_at)
                ORDER BY DATE(created_at) DESC
                LIMIT 10";
$daily_data = $conn->query($daily_query);

// Get parcels with prices for this period
$parcels_query = "SELECT 
                    tracking_number,
                    sender_name,
                    receiver_name,
                    origin_station,
                    destination_station,
                    price,
                    status,
                    created_at
                FROM parcels
                WHERE station_id = $station_id AND $date_condition
                ORDER BY created_at DESC
                LIMIT 50";
$parcels = $conn->query($parcels_query);

// Get status breakdown
$status_breakdown_query = "SELECT 
                            status,
                            COUNT(*) as count
                        FROM parcels
                        WHERE station_id = $station_id AND $date_condition
                        GROUP BY status
                        ORDER BY FIELD(status, 'booked', 'in_transit', 'arrived', 'picked_up', 'delivered')";
$status_breakdown = $conn->query($status_breakdown_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Revenue - <?php echo htmlspecialchars($station_name); ?></title>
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

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 16px;
            padding: 25px;
            text-align: center;
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .stat-card:hover { 
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .stat-number { 
            font-size: 32px; 
            font-weight: 800; 
        }

        .stat-label { 
            font-size: 13px; 
            color: var(--gray);
            margin-top: 5px; 
            font-weight: 600; 
        }

        .stat-card.revenue .stat-number { color: var(--warning); }
        .stat-card.parcels .stat-number { color: var(--secondary); }

        /* Filter Bar */
        .filter-bar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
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

        .filter-btn:hover:not(.active) { 
            background: var(--light);
            border-color: var(--secondary);
        }

        .filter-btn.active { 
            background: var(--secondary); 
            color: white; 
            border-color: var(--secondary); 
        }

        /* Breakdown Grid */
        .breakdown-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .breakdown-item {
            background: var(--light);
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid var(--gray-light);
            transition: all 0.3s;
        }

        .breakdown-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .breakdown-item .status-label {
            font-size: 12px;
            color: var(--gray);
            text-transform: uppercase;
            font-weight: 600;
        }

        .breakdown-item .status-count {
            font-size: 24px;
            font-weight: 800;
            margin: 5px 0;
        }

        /* Daily Items */
        .daily-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--gray-light);
            align-items: center;
        }

        .daily-item:last-child { border-bottom: none; }

        .daily-date { 
            font-weight: 600; 
        }

        .daily-amount { 
            font-weight: 700; 
            color: var(--warning);
        }

        .daily-count { 
            color: var(--gray);
            font-size: 13px; 
        }

        .daily-right {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        /* Tables */
        .data-table { 
            width: 100%; 
            border-collapse: collapse; 
        }

        .data-table th { 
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

        .price { 
            font-weight: 700; 
            color: var(--warning);
        }

        .empty-state { 
            text-align: center; 
            padding: 40px; 
            color: var(--gray); 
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

            .stats-grid { 
                grid-template-columns: repeat(2, 1fr); 
            }

            .breakdown-grid { 
                grid-template-columns: repeat(2, 1fr); 
            }

            .data-table { 
                display: block; 
                overflow-x: auto; 
            }

            .filter-bar { 
                flex-direction: column; 
                align-items: stretch; 
            }

            .daily-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }

            .daily-right {
                width: 100%;
                justify-content: space-between;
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
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }
            .stat-card {
                padding: 18px;
            }
            .stat-number {
                font-size: 24px;
            }
            .section {
                padding: 18px;
            }
            .section-title {
                font-size: 17px;
            }
            .breakdown-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }
            .breakdown-item {
                padding: 12px;
            }
            .breakdown-item .status-count {
                font-size: 20px;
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
            <li class="nav-item"><a href="manage_trip.php" class="nav-link"><span>🚌</span> Manage Trips</a></li>
            <li class="nav-item"><a href="dispatch.php" class="nav-link"><span>📤</span> Dispatch</a></li>
            <li class="nav-item"><a href="receive.php" class="nav-link"><span>📥</span> Receive</a></li>
            <li class="nav-item"><a href="agency_bookings.php" class="nav-link"><span>📋</span> Delivery Agency Bookings</a></li>
            <li class="nav-item"><a href="revenue.php" class="nav-link active"><span>💰</span> Revenue</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card revenue">
                <div class="stat-number"><?php echo number_format($revenue['total_revenue'] ?? 0, 0); ?> FCFA</div>
                <div class="stat-label">💰 Total Revenue</div>
            </div>
            <div class="stat-card parcels">
                <div class="stat-number"><?php echo $revenue['total_parcels'] ?? 0; ?></div>
                <div class="stat-label">📦 Total Parcels</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="section">
            <div class="section-header">
                <span class="section-title">📊 Revenue Report - <?php echo $period_label; ?></span>
            </div>
            <div class="filter-bar">
                <a href="?filter=today" class="filter-btn <?php echo $filter == 'today' ? 'active' : ''; ?>">Today</a>
                <a href="?filter=week" class="filter-btn <?php echo $filter == 'week' ? 'active' : ''; ?>">This Week</a>
                <a href="?filter=month" class="filter-btn <?php echo $filter == 'month' ? 'active' : ''; ?>">This Month</a>
                <a href="?filter=all" class="filter-btn <?php echo $filter == 'all' ? 'active' : ''; ?>">All Time</a>
            </div>
        </div>

        <!-- Status Breakdown -->
        <div class="section">
            <div class="section-header">
                <span class="section-title">📊 Parcels by Status</span>
            </div>
            <div class="breakdown-grid">
                <?php 
                $status_labels = [
                    'booked' => '📦 Booked',
                    'in_transit' => '🚌 In Transit',
                    'arrived' => '📍 Arrived',
                    'picked_up' => '📤 Picked Up',
                    'delivered' => '✅ Delivered'
                ];
                $status_colors = [
                    'booked' => '#64748b',
                    'in_transit' => '#2563eb',
                    'arrived' => '#f59e0b',
                    'picked_up' => '#8b5cf6',
                    'delivered' => '#22c55e'
                ];
                while($row = $status_breakdown->fetch_assoc()): 
                ?>
                    <div class="breakdown-item">
                        <div class="status-label"><?php echo $status_labels[$row['status']] ?? $row['status']; ?></div>
                        <div class="status-count" style="color: <?php echo $status_colors[$row['status']] ?? '#1e293b'; ?>;">
                            <?php echo $row['count']; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Daily Breakdown -->
        <?php if($daily_data && $daily_data->num_rows > 0): ?>
        <div class="section">
            <div class="section-header">
                <span class="section-title">📅 Daily Breakdown</span>
            </div>
            <?php while($day = $daily_data->fetch_assoc()): ?>
                <div class="daily-item">
                    <span class="daily-date">📅 <?php echo date('F d, Y', strtotime($day['date'])); ?></span>
                    <div class="daily-right">
                        <span class="daily-count"><?php echo $day['daily_count']; ?> parcels</span>
                        <span class="daily-amount"><?php echo number_format($day['daily_total'], 0); ?> FCFA</span>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>

        <!-- Parcels List -->
        <div class="section">
            <div class="section-header">
                <span class="section-title">📋 Parcels (<?php echo $period_label; ?>)</span>
                <span class="count-badge"><?php echo $parcels->num_rows; ?> parcels</span>
            </div>

            <?php if($parcels && $parcels->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Sender</th>
                            <th>Receiver</th>
                            <th>Route</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($parcel = $parcels->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($parcel['tracking_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($parcel['sender_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['origin_station']); ?> → <?php echo htmlspecialchars($parcel['destination_station']); ?></td>
                                <td class="price"><?php echo number_format($parcel['price'], 0); ?> FCFA</td>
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
                <div class="empty-state">📭 No parcels found for this period.</div>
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