<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION['staff_logged_in']) || !isset($_SESSION['staff_name'])) {
    header('Location: login.php');
    exit;
}

if($_SESSION['user_role'] != 'admin') {
    header('Location: ../index.php');
    exit;
}

$host = "localhost";
$user = "root";
$pass = "root";              
$dbname = "parcel_tracking_sys"; 

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection failed: " . $conn->connect_error);
}

$staff_name = $_SESSION['staff_name'];

// Get station ID from URL
$station_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get station details
$station_query = "SELECT * FROM stations WHERE id = $station_id";
$station_result = $conn->query($station_query);

if($station_result->num_rows == 0) {
    header('Location: manage_stations.php');
    exit;
}

$station = $station_result->fetch_assoc();

// Get all parcels for this station
$parcels_query = "SELECT * FROM parcels WHERE station_id = $station_id ORDER BY created_at DESC";
$parcels = $conn->query($parcels_query);

// Get counts by status for this station
$statuses = ['booked', 'in_transit', 'arrived', 'picked_up', 'delivered'];
$counts = [];
foreach($statuses as $status) {
    $query = "SELECT COUNT(*) as count FROM parcels WHERE station_id = $station_id AND status = '$status'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $counts[$status] = $row['count'] ?? 0;
}

// Get total parcels
$total_parcels = $conn->query("SELECT COUNT(*) as count FROM parcels WHERE station_id = $station_id")->fetch_assoc()['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Station Details - <?php echo htmlspecialchars($station['station_name']); ?></title>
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

        /* Station Header */
        .station-header {
            background: var(--white);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .station-header h1 {
            font-size: 28px;
            color: var(--dark);
            font-weight: 800;
        }

        .station-header .city {
            color: var(--gray);
            font-size: 16px;
            margin-top: 5px;
        }

        .station-header .total {
            margin-top: 10px;
            font-size: 14px;
            color: var(--gray);
        }

        .station-header .total strong {
            color: var(--dark);
            font-size: 20px;
        }

        .back-link {
            display: inline-block;
            margin-top: 15px;
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .back-link:hover {
            text-decoration: underline;
            color: var(--secondary-dark);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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

        .stat-card.booked .stat-number { color: var(--gray); }
        .stat-card.in_transit .stat-number { color: var(--secondary); }
        .stat-card.arrived .stat-number { color: var(--warning); }
        .stat-card.picked_up .stat-number { color: var(--purple); }
        .stat-card.delivered .stat-number { color: var(--success); }

        /* Section */
        .section {
            background: var(--white);
            border-radius: 16px;
            padding: 25px;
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

        .empty-state {
            text-align: center;
            padding: 40px;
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

            .user-name {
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

            .station-header h1 {
                font-size: 22px;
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
            .search-box {
                flex-direction: column;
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
            <li class="nav-item">
                <a href="index.php" class="nav-link">
                    <span>📊</span> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="manage_deliveryagencies.php" class="nav-link">
                    <span>🏢</span> Manage Agencies
                </a>
            </li>
            <li class="nav-item">
                <a href="manage_stations.php" class="nav-link">
                    <span>🏪</span> Manage Stations
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Station Header -->
        <div class="station-header">
            <h1>🏪 <?php echo htmlspecialchars($station['station_name']); ?></h1>
            <div class="city">📍 <?php echo htmlspecialchars($station['city']); ?></div>
            <div class="total">📦 Total Parcels: <strong><?php echo $total_parcels; ?></strong></div>
            <a href="manage_stations.php" class="back-link">← Back to Stations</a>
        </div>

        <!-- Status Stats -->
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

        <!-- Parcels List -->
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">📋 All Parcels</h3>
                <span style="font-size: 12px; color: var(--gray);"><?php echo $parcels->num_rows; ?> parcel(s)</span>
            </div>

            <!-- Search -->
            <form method="GET" class="search-box">
                <input type="hidden" name="id" value="<?php echo $station_id; ?>">
                <input type="text" name="search" placeholder="Search by tracking number..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <button type="submit">Search</button>
            </form>

            <?php if($parcels && $parcels->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Sender</th>
                            <th>Receiver</th>
                            <th>Receiver Phone</th>
                            <th>Origin → Destination</th>
                            <th>Parcel Worth</th>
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
                            <td><?php echo htmlspecialchars($parcel['receiver_phone']); ?></td>
                            <td><?php echo htmlspecialchars($parcel['origin_station']); ?> → <?php echo htmlspecialchars($parcel['destination_station']); ?></td>
                            <td><strong><?php echo number_format($parcel['parcel_worth'] ?? 0, 0); ?> FCFA</strong></td>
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
                <div class="empty-state">📭 No parcels found for this station.</div>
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