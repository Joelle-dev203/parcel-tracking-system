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

// Get counts
$total_parcels = $conn->query("SELECT COUNT(*) as count FROM parcels WHERE delivery_agency_id = $agency_id")->fetch_assoc()['count'] ?? 0;
$picked_up = $conn->query("SELECT COUNT(*) as count FROM parcels WHERE delivery_agency_id = $agency_id AND status = 'picked_up'")->fetch_assoc()['count'] ?? 0;
$delivered = $conn->query("SELECT COUNT(*) as count FROM parcels WHERE delivery_agency_id = $agency_id AND status = 'delivered'")->fetch_assoc()['count'] ?? 0;
$available = $conn->query("SELECT COUNT(*) as count FROM parcels WHERE status = 'arrived' AND delivery_agency_id IS NULL")->fetch_assoc()['count'] ?? 0;

// Get stations with available parcels
$stations_query = "SELECT DISTINCT s.id, s.station_name, s.city, 
                   (SELECT COUNT(*) FROM parcels WHERE station_id = s.id AND status = 'arrived' AND delivery_agency_id IS NULL) as available_count
                   FROM stations s
                   INNER JOIN parcels p ON p.station_id = s.id
                   WHERE p.status = 'arrived' AND p.delivery_agency_id IS NULL
                   GROUP BY s.id
                   ORDER BY s.station_name";
$stations = $conn->query($stations_query);

// Get recently assigned parcels
$recent = $conn->query("SELECT p.*, s.station_name as station_name 
                        FROM parcels p 
                        LEFT JOIN stations s ON p.station_id = s.id 
                        WHERE p.delivery_agency_id = $agency_id 
                        ORDER BY p.updated_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Agency Dashboard</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .welcome-banner h1 {
            font-size: 26px;
            font-weight: 800;
        }

        .welcome-banner p {
            opacity: 0.9;
            font-size: 15px;
            margin-top: 4px;
        }

        .welcome-badge {
            background: rgba(255,255,255,0.2);
            padding: 8px 20px;
            border-radius: 40px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid rgba(255,255,255,0.2);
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

        .stat-card.available .stat-number { color: var(--secondary); }
        .stat-card.picked .stat-number { color: var(--purple); }
        .stat-card.delivered .stat-number { color: var(--success); }
        .stat-card.total .stat-number { color: var(--dark); }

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
            font-size: 18px; 
            font-weight: 700; 
        }

        .view-all-link {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: color 0.2s;
        }

        .view-all-link:hover {
            color: var(--secondary-dark);
            text-decoration: underline;
        }

        /* Station Grid */
        .station-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .station-card {
            background: var(--light);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid var(--gray-light);
            transition: all 0.3s;
        }

        .station-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
            border-color: var(--secondary);
        }

        .station-card h4 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .station-card .city {
            color: var(--gray);
            font-size: 13px;
        }

        .station-card .count {
            font-size: 24px;
            font-weight: 800;
            color: var(--secondary);
            margin: 10px 0;
        }

        .station-card .btn-sm {
            display: inline-block;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
        }

        .quick-action {
            display: block;
            padding: 18px;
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
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
            color: white;
        }

        .quick-action.book:hover { 
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            border-color: var(--secondary);
        }

        .quick-action.pickup:hover { 
            background: var(--purple);
            border-color: var(--purple);
        }

        .quick-action.deliver:hover { 
            background: var(--success);
            border-color: var(--success);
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
        }

        .status-picked_up { background: #ede9fe; color: #6d28d9; }
        .status-arrived { background: #fed7aa; color: #92400e; }
        .status-delivered { background: #d1fae5; color: #065f46; }
        .status-in_transit { background: #dbeafe; color: #1e40af; }
        .status-booked { background: #e2e8f0; color: #475569; }

        /* Buttons */
        .btn-sm { 
            padding: 5px 14px; 
            border-radius: 6px; 
            font-size: 12px; 
            font-weight: 600; 
            text-decoration: none; 
            border: none; 
            cursor: pointer;
            transition: all 0.2s;
            display: inline-block;
        }

        .btn-sm:hover {
            transform: translateY(-1px);
        }

        .btn-claim { 
            background: linear-gradient(135deg, var(--secondary), var(--accent)); 
            color: white; 
        }

        .btn-claim:hover {
            box-shadow: 0 4px 12px rgba(37,99,235,0.3);
        }

        /* Empty State */
        .empty-state { 
            text-align: center; 
            padding: 30px; 
            color: var(--gray); 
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

            .station-grid { 
                grid-template-columns: 1fr; 
            }

            .quick-actions {
                grid-template-columns: 1fr 1fr;
            }

            .welcome-banner {
                flex-direction: column;
                text-align: center;
                padding: 25px;
            }

            .welcome-banner h1 {
                font-size: 22px;
            }

            .data-table {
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
            .quick-actions {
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
            <li class="nav-item"><a href="index.php" class="nav-link active"><span>📊</span> Dashboard</a></li>
            <li class="nav-item"><a href="available.php" class="nav-link"><span>📦</span> Available Parcels</a></li>
            <li class="nav-item"><a href="pickup.php" class="nav-link"><span>📤</span> My Pickups</a></li>
            <li class="nav-item"><a href="deliveries.php" class="nav-link"><span>✅</span> Delivered Parcels</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div>
                <h1>🚚 Welcome, <?php echo htmlspecialchars($agency_name); ?></h1>
                <p>Manage your parcel deliveries efficiently and track your performance</p>
            </div>
            <div class="welcome-badge">
                📊 <?php echo $total_parcels; ?> parcels handled
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card available">
                <div class="stat-number"><?php echo $available; ?></div>
                <div class="stat-label">📦 Available to Book</div>
            </div>
            <div class="stat-card picked">
                <div class="stat-number"><?php echo $picked_up; ?></div>
                <div class="stat-label">📤 Picked Up</div>
            </div>
            <div class="stat-card delivered">
                <div class="stat-number"><?php echo $delivered; ?></div>
                <div class="stat-label">✅ Delivered</div>
            </div>
            <div class="stat-card total">
                <div class="stat-number"><?php echo $total_parcels; ?></div>
                <div class="stat-label">📋 Total Parcels</div>
            </div>
        </div>

        <!-- Stations with Available Parcels -->
        <?php if($stations && $stations->num_rows > 0): ?>
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">🏪 Stations with Available Parcels</h3>
                <a href="available.php" class="view-all-link">View All →</a>
            </div>
            <div class="station-grid">
                <?php while($station = $stations->fetch_assoc()): ?>
                    <div class="station-card">
                        <h4><?php echo htmlspecialchars($station['station_name']); ?></h4>
                        <div class="city">📍 <?php echo htmlspecialchars($station['city']); ?></div>
                        <div class="count">📦 <?php echo $station['available_count']; ?> parcels</div>
                        <a href="available.php?station=<?php echo $station['id']; ?>" class="btn-sm btn-claim">View Parcels</a>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">⚡ Quick Actions</h3>
            </div>
            <div class="quick-actions">
                <a href="available.php" class="quick-action book">📦 Book Parcels</a>
                <a href="pickup.php" class="quick-action pickup">📤 My Pickups</a>
                <a href="deliveries.php" class="quick-action deliver">✅ Delivered Parcels</a>
            </div>
        </div>

        <!-- Recent Parcels -->
        <div class="section">
            <div class="section-header">
                <h3 class="section-title">📋 Recent Parcels</h3>
                <span class="count-badge"><?php echo $recent->num_rows; ?> parcels</span>
            </div>
            <?php if($recent && $recent->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Sender</th>
                            <th>Receiver</th>
                            <th>From → To</th>
                            <th>Status</th>
                            <th>Station</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($parcel = $recent->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($parcel['tracking_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($parcel['sender_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['origin_station']); ?> → <?php echo htmlspecialchars($parcel['destination_station']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $parcel['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $parcel['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($parcel['station_name'] ?? '—'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">📭 No parcels assigned to your agency yet.</div>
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