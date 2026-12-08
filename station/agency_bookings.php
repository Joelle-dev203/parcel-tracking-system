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

// Handle filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$today_date = date('Y-m-d');

// Build query
$where_conditions = "p.station_id = $station_id AND p.status IN ('picked_up', 'delivered')";

if($filter == 'today') {
    $where_conditions .= " AND DATE(p.updated_at) = '$today_date'";
} elseif($filter == 'week') {
    $week_start = date('Y-m-d', strtotime('-7 days'));
    $where_conditions .= " AND DATE(p.updated_at) >= '$week_start'";
} elseif($filter == 'month') {
    $month_start = date('Y-m-d', strtotime('-30 days'));
    $where_conditions .= " AND DATE(p.updated_at) >= '$month_start'";
} elseif($filter == 'picked_up') {
    $where_conditions .= " AND p.status = 'picked_up'";
} elseif($filter == 'delivered') {
    $where_conditions .= " AND p.status = 'delivered'";
}

if(!empty($search)) {
    $where_conditions .= " AND p.tracking_number LIKE '%$search%'";
}

$bookings_query = "SELECT p.*, a.agency_name, a.contact_phone as agency_phone 
                   FROM parcels p 
                   LEFT JOIN delivery_agencies a ON p.delivery_agency_id = a.id 
                   WHERE $where_conditions 
                   ORDER BY p.updated_at DESC";
$bookings = $conn->query($bookings_query);

// Get stats
$stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'picked_up' THEN 1 ELSE 0 END) as picked_up_count,
                    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_count
                FROM parcels 
                WHERE station_id = $station_id AND status IN ('picked_up', 'delivered')";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get agency summary - Count parcels per agency
$agency_summary_query = "SELECT 
                            a.id,
                            a.agency_name,
                            COUNT(p.id) as total_parcels,
                            SUM(CASE WHEN p.status = 'picked_up' THEN 1 ELSE 0 END) as picked_up_count,
                            SUM(CASE WHEN p.status = 'delivered' THEN 1 ELSE 0 END) as delivered_count
                         FROM delivery_agencies a
                         LEFT JOIN parcels p ON p.delivery_agency_id = a.id 
                         WHERE p.station_id = $station_id 
                         AND p.status IN ('picked_up', 'delivered')
                         GROUP BY a.id
                         ORDER BY total_parcels DESC";
$agency_summary = $conn->query($agency_summary_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Agency Bookings - <?php echo htmlspecialchars($station_name); ?></title>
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

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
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
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .stat-number { 
            font-size: 28px; 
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
        .stat-card.picked .stat-number { color: var(--purple); }
        .stat-card.delivered .stat-number { color: var(--success); }

        /* Filter Bar */
        .filter-bar { 
            display: flex; 
            gap: 10px; 
            margin-bottom: 20px; 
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

        /* Search Box */
        .search-box { 
            display: flex; 
            gap: 10px; 
            margin-left: auto;
        }

        .search-box input { 
            padding: 8px 12px; 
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
            padding: 8px 16px; 
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            color: white; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .search-box button:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(37,99,235,0.3);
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

        .status-picked_up { background: #ede9fe; color: #6d28d9; }
        .status-delivered { background: #d1fae5; color: #065f46; }

        /* Agency Tag */
        .agency-tag { 
            display: inline-block; 
            padding: 2px 10px; 
            border-radius: 12px; 
            font-size: 11px; 
            font-weight: 600;
            background: #dbeafe; 
            color: #1e40af; 
        }

        /* Count Badge */
        .count-badge { 
            background: var(--light);
            color: var(--gray);
            padding: 4px 12px; 
            border-radius: 12px; 
            font-size: 12px; 
            font-weight: 600; 
        }

        .price { 
            font-weight: 700; 
            color: var(--warning);
        }

        /* Empty State */
        .empty-state { 
            text-align: center; 
            padding: 40px; 
            color: var(--gray); 
        }

        .empty-state span {
            font-size: 13px;
        }

        /* Back Link */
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

        /* Agency Summary Cards */
        .agency-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .agency-summary-card {
            background: var(--light);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid var(--gray-light);
            transition: all 0.3s;
            text-align: center;
        }

        .agency-summary-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
            border-color: var(--secondary);
        }

        .agency-summary-card .agency-name {
            font-size: 16px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .agency-summary-card .stats {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .agency-summary-card .stat-item {
            text-align: center;
        }

        .agency-summary-card .stat-item .number {
            font-size: 24px;
            font-weight: 800;
        }

        .agency-summary-card .stat-item .label {
            font-size: 11px;
            color: var(--gray);
            text-transform: uppercase;
            font-weight: 600;
        }

        .agency-summary-card .stat-item .number.picked {
            color: var(--purple);
        }

        .agency-summary-card .stat-item .number.delivered {
            color: var(--success);
        }

        .agency-summary-card .stat-item .number.total {
            color: var(--secondary);
        }

        .no-agencies {
            text-align: center;
            padding: 30px;
            color: var(--gray);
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
                flex-direction: column; 
                align-items: stretch; 
            }

            .search-box { 
                flex-direction: column; 
                margin-left: 0;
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

            .agency-summary-grid {
                grid-template-columns: 1fr 1fr;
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
                font-size: 22px;
            }
            .section {
                padding: 18px;
            }
            .section-title {
                font-size: 17px;
            }
            .agency-summary-grid {
                grid-template-columns: 1fr;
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
            <li class="nav-item"><a href="agency_bookings.php" class="nav-link active"><span>📋</span> Delivery Agency Bookings</a></li>
            <li class="nav-item"><a href="revenue.php" class="nav-link"><span>💰</span> Revenue</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <?php if($message): ?>
            <div class="message <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card total">
                <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="stat-label">📋 Total Bookings</div>
            </div>
            <div class="stat-card picked">
                <div class="stat-number"><?php echo $stats['picked_up_count'] ?? 0; ?></div>
                <div class="stat-label">📤 Picked Up</div>
            </div>
            <div class="stat-card delivered">
                <div class="stat-number"><?php echo $stats['delivered_count'] ?? 0; ?></div>
                <div class="stat-label">✅ Delivered</div>
            </div>
        </div>

        <!-- Agency Summary Section -->
        <div class="section">
            <div class="section-header">
                <span class="section-title">🏢 Agency Summary</span>
                <span class="count-badge"><?php echo $agency_summary->num_rows; ?> agency(ies)</span>
            </div>

            <?php if($agency_summary && $agency_summary->num_rows > 0): ?>
                <div class="agency-summary-grid">
                    <?php while($agency = $agency_summary->fetch_assoc()): ?>
                        <div class="agency-summary-card">
                            <div class="agency-name">🏢 <?php echo htmlspecialchars($agency['agency_name']); ?></div>
                            <div class="stats">
                                <div class="stat-item">
                                    <div class="number total"><?php echo $agency['total_parcels']; ?></div>
                                    <div class="label">Total</div>
                                </div>
                                <div class="stat-item">
                                    <div class="number picked"><?php echo $agency['picked_up_count']; ?></div>
                                    <div class="label">Picked Up</div>
                                </div>
                                <div class="stat-item">
                                    <div class="number delivered"><?php echo $agency['delivered_count']; ?></div>
                                    <div class="label">Delivered</div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-agencies">
                    📭 No agencies have claimed parcels yet.
                </div>
            <?php endif; ?>
        </div>

        <!-- Bookings List -->
        <div class="section">
            <div class="section-header">
                <span class="section-title">📋 Agency Bookings</span>
                <span class="count-badge"><?php echo $bookings->num_rows; ?> booking(s)</span>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar">
                <a href="?filter=all" class="filter-btn <?php echo $filter == 'all' ? 'active' : ''; ?>">All</a>
                <a href="?filter=today" class="filter-btn <?php echo $filter == 'today' ? 'active' : ''; ?>">Today</a>
                <a href="?filter=week" class="filter-btn <?php echo $filter == 'week' ? 'active' : ''; ?>">This Week</a>
                <a href="?filter=month" class="filter-btn <?php echo $filter == 'month' ? 'active' : ''; ?>">This Month</a>
                <a href="?filter=picked_up" class="filter-btn <?php echo $filter == 'picked_up' ? 'active' : ''; ?>">Picked Up</a>
                <a href="?filter=delivered" class="filter-btn <?php echo $filter == 'delivered' ? 'active' : ''; ?>">Delivered</a>
                
                <form method="GET" class="search-box">
                    <input type="hidden" name="filter" value="<?php echo $filter; ?>">
                    <input type="text" name="search" placeholder="Search tracking #..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit">Search</button>
                </form>
            </div>

            <?php if($bookings && $bookings->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Receiver</th>
                            <th>Phone</th>
                            <th>From → To</th>
                            <th>Agency</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($booking = $bookings->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($booking['tracking_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($booking['receiver_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['receiver_phone']); ?></td>
                                <td><?php echo htmlspecialchars($booking['origin_station']); ?> → <?php echo htmlspecialchars($booking['destination_station']); ?></td>
                                <td><span class="agency-tag"><?php echo htmlspecialchars($booking['agency_name'] ?? 'Unknown'); ?></span></td>
                                <td class="price"><?php echo number_format($booking['price'], 0); ?> FCFA</td>
                                <td>
                                    <span class="status-badge status-<?php echo $booking['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $booking['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, H:i', strtotime($booking['updated_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    📭 No agency bookings found.<br>
                    <span> Agencies will appear here when they pick up parcels.</span>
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