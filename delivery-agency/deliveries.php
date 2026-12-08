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

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$today_date = date('Y-m-d');

if($filter == 'today') {
    $deliveries_query = "SELECT p.*, s.station_name as station_name 
                         FROM parcels p 
                         LEFT JOIN stations s ON p.station_id = s.id 
                         WHERE p.delivery_agency_id = $agency_id 
                         AND p.status = 'delivered' 
                         AND DATE(p.delivered_at) = '$today_date' 
                         ORDER BY p.delivered_at DESC";
} elseif($filter == 'week') {
    $week_start = date('Y-m-d', strtotime('-7 days'));
    $deliveries_query = "SELECT p.*, s.station_name as station_name 
                         FROM parcels p 
                         LEFT JOIN stations s ON p.station_id = s.id 
                         WHERE p.delivery_agency_id = $agency_id 
                         AND p.status = 'delivered' 
                         AND DATE(p.delivered_at) >= '$week_start' 
                         ORDER BY p.delivered_at DESC";
} elseif($filter == 'month') {
    $month_start = date('Y-m-d', strtotime('-30 days'));
    $deliveries_query = "SELECT p.*, s.station_name as station_name 
                         FROM parcels p 
                         LEFT JOIN stations s ON p.station_id = s.id 
                         WHERE p.delivery_agency_id = $agency_id 
                         AND p.status = 'delivered' 
                         AND DATE(p.delivered_at) >= '$month_start' 
                         ORDER BY p.delivered_at DESC";
} else {
    $deliveries_query = "SELECT p.*, s.station_name as station_name 
                         FROM parcels p 
                         LEFT JOIN stations s ON p.station_id = s.id 
                         WHERE p.delivery_agency_id = $agency_id 
                         AND p.status = 'delivered' 
                         ORDER BY p.delivered_at DESC LIMIT 50";
}

$deliveries = $conn->query($deliveries_query);

// Get delivery stats
$stats_query = "SELECT 
                    COUNT(*) as total_deliveries,
                    SUM(CASE WHEN DATE(delivered_at) = CURDATE() THEN 1 ELSE 0 END) as today_deliveries,
                    COUNT(DISTINCT DATE(delivered_at)) as active_days
                FROM parcels 
                WHERE delivery_agency_id = $agency_id 
                AND status = 'delivered'";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Delivery History</title>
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
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
        }

        .stat-number { 
            font-size: 32px; 
            font-weight: 800; 
        }

        .stat-label { 
            font-size: 12px; 
            color: var(--gray);
            text-transform: uppercase; 
            margin-top: 5px; 
            font-weight: 600; 
        }

        .stat-card.total .stat-number { color: var(--secondary); }
        .stat-card.today .stat-number { color: var(--success); }
        .stat-card.days .stat-number { color: var(--purple); }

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

        .filter-btn:hover:not(.active) { 
            background: var(--light);
            border-color: var(--secondary);
        }

        .filter-btn.active {
            background: var(--secondary);
            color: white;
            border-color: var(--secondary);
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

        /* Status Badges */
        .status-badge {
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

        .empty-state { 
            text-align: center; 
            padding: 40px; 
            color: var(--gray); 
        }

        .empty-state span {
            font-size: 13px;
        }

        .delivery-time { 
            font-size: 12px; 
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

            .data-table { 
                display: block; 
                overflow-x: auto; 
            }

            .filter-bar { 
                justify-content: center; 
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
            .section {
                padding: 18px;
            }
            .section-title {
                font-size: 17px;
            }
            .filter-bar {
                flex-direction: column;
                align-items: stretch;
            }
            .filter-btn {
                text-align: center;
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
            <li class="nav-item"><a href="available.php" class="nav-link"><span>📦</span> Available Parcels</a></li>
            <li class="nav-item"><a href="pickup.php" class="nav-link"><span>📤</span> My Pickups</a></li>
            <li class="nav-item"><a href="deliveries.php" class="nav-link active"><span>✅</span> Delivered Parcels</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card total">
                <div class="stat-number"><?php echo $stats['total_deliveries'] ?? 0; ?></div>
                <div class="stat-label">📋 Total Deliveries</div>
            </div>
            <div class="stat-card today">
                <div class="stat-number"><?php echo $stats['today_deliveries'] ?? 0; ?></div>
                <div class="stat-label">📅 Today's Deliveries</div>
            </div>
            <div class="stat-card days">
                <div class="stat-number"><?php echo $stats['active_days'] ?? 0; ?></div>
                <div class="stat-label">📆 Active Days</div>
            </div>
        </div>

        <!-- History -->
        <div class="section">
            <div class="section-header">
                <span class="section-title">📋 Delivery History</span>
                <span class="count-badge"><?php echo $deliveries->num_rows; ?> deliveries</span>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar">
                <a href="?filter=all" class="filter-btn <?php echo $filter == 'all' ? 'active' : ''; ?>">All Time</a>
                <a href="?filter=today" class="filter-btn <?php echo $filter == 'today' ? 'active' : ''; ?>">Today</a>
                <a href="?filter=week" class="filter-btn <?php echo $filter == 'week' ? 'active' : ''; ?>">This Week</a>
                <a href="?filter=month" class="filter-btn <?php echo $filter == 'month' ? 'active' : ''; ?>">This Month</a>
            </div>

            <?php if($deliveries && $deliveries->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Receiver</th>
                            <th>Phone</th>
                            <th>From → To</th>
                            <th>Station</th>
                            <th>Collected By</th>
                            <th>Delivered At</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($parcel = $deliveries->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($parcel['tracking_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_phone']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['origin_station']); ?> → <?php echo htmlspecialchars($parcel['destination_station']); ?></td>
                                <td><span class="station-tag"><?php echo htmlspecialchars($parcel['station_name'] ?? '—'); ?></span></td>
                                <td><?php echo htmlspecialchars($parcel['collected_by'] ?? '—'); ?></td>
                                <td class="delivery-time"><?php echo date('M d, Y H:i', strtotime($parcel['delivered_at'] ?? $parcel['updated_at'])); ?></td>
                                <td><span class="status-badge">✅ Delivered</span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    📭 No delivery history found.<br>
                    <span>Start delivering parcels to see them here.</span>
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