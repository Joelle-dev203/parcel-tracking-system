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

// Handle Mark as Delivered
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['deliver_parcel'])) {
    $tracking_number = mysqli_real_escape_string($conn, $_POST['tracking_number']);
    $collected_by = mysqli_real_escape_string($conn, $_POST['collected_by']);
    $dropoff_notes = mysqli_real_escape_string($conn, $_POST['dropoff_notes'] ?? '');
    
    $query = "UPDATE parcels SET 
              status = 'delivered', 
              collected_by = '$collected_by', 
              verified_by = '$agency_name', 
              delivered_at = NOW(),
              dropoff_time = NOW(),
              dropoff_notes = '$dropoff_notes'
              WHERE tracking_number = '$tracking_number' 
              AND delivery_agency_id = $agency_id 
              AND status = 'picked_up'";
    
    if($conn->query($query)) {
        $message = "✅ Parcel $tracking_number delivered successfully to: $collected_by";
        $message_type = "success";
    } else {
        $message = "❌ Error: " . $conn->error;
        $message_type = "error";
    }
}

// Get picked up parcels for this agency
$parcels_query = "SELECT p.*, s.station_name as station_name 
                  FROM parcels p 
                  LEFT JOIN stations s ON p.station_id = s.id 
                  WHERE p.delivery_agency_id = $agency_id 
                  AND p.status = 'picked_up' 
                  ORDER BY p.updated_at ASC";
$parcels = $conn->query($parcels_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | My Pickups</title>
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
            background: #ede9fe;
            color: #6d28d9;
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
            padding: 5px 14px; 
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

        .btn-deliver { 
            background: var(--success); 
            color: white; 
        }

        .btn-deliver:hover {
            background: #16a34a;
            box-shadow: 0 4px 12px rgba(34,197,94,0.3);
        }

        .btn-view { 
            background: var(--secondary); 
            color: white; 
        }

        .btn-view:hover {
            background: var(--secondary-dark);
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

        .empty-state a {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
        }

        .empty-state a:hover {
            text-decoration: underline;
        }

        .count-badge {
            background: var(--light);
            color: var(--gray);
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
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

        /* Delivery Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(4px);
        }

        .modal-content {
            background: var(--white);
            max-width: 500px;
            width: 90%;
            border-radius: 16px;
            padding: 30px;
            position: relative;
            box-shadow: var(--shadow-hover);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-light);
        }

        .modal-header h3 { 
            font-size: 20px;
            font-weight: 700;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: var(--gray);
            transition: color 0.2s;
            padding: 0 5px;
        }

        .close-modal:hover {
            color: var(--dark);
        }

        .modal-body .form-group { 
            margin-bottom: 15px; 
        }

        .modal-body label { 
            display: block; 
            margin-bottom: 5px; 
            font-weight: 600; 
            font-size: 13px; 
        }

        .modal-body input, 
        .modal-body textarea {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid var(--gray-light);
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .modal-body input:focus, 
        .modal-body textarea:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
        }

        .modal-body textarea { 
            resize: vertical; 
            min-height: 60px; 
        }

        .modal-body .btn-confirm {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--success), #16a34a);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }

        .modal-body .btn-confirm:hover { 
            transform: translateY(-2px);
            box-shadow: 0 8px 25px -5px rgba(34,197,94,0.4);
        }

        .parcel-detail {
            background: var(--light);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 14px;
            border: 1px solid var(--gray-light);
        }

        .parcel-detail p { 
            margin: 4px 0; 
        }

        .parcel-detail .label {
            color: var(--gray);
            font-weight: 500;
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

            .user-name {
                display: none;
            }

            .nav-container {
                padding: 12px 0;
            }

            .modal-content {
                padding: 20px;
                margin: 20px;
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
            .modal-content {
                padding: 16px;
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
            <li class="nav-item"><a href="pickup.php" class="nav-link active"><span>📤</span> My Pickups</a></li>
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
                <span class="section-title">📤 My Pickups (Picked Up)</span>
                <span class="count-badge"><?php echo $parcels->num_rows; ?> parcels</span>
            </div>

            <?php if($parcels && $parcels->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Receiver</th>
                            <th>Phone</th>
                            <th>From → To</th>
                            <th>Station</th>
                            <th>Address</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($parcel = $parcels->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($parcel['tracking_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_name']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['receiver_phone']); ?></td>
                                <td><?php echo htmlspecialchars($parcel['origin_station']); ?> → <?php echo htmlspecialchars($parcel['destination_station']); ?></td>
                                <td><span class="station-tag"><?php echo htmlspecialchars($parcel['station_name'] ?? '—'); ?></span></td>
                                <td><?php echo htmlspecialchars($parcel['dropoff_address'] ?? '—'); ?></td>
                                <td><span class="status-badge">Picked Up</span></td>
                                <td>
                                    <button class="btn-sm btn-deliver" onclick="openDeliverModal('<?php echo $parcel['tracking_number']; ?>', '<?php echo htmlspecialchars($parcel['receiver_name']); ?>', '<?php echo htmlspecialchars($parcel['receiver_phone']); ?>', '<?php echo htmlspecialchars($parcel['dropoff_address'] ?? 'No address provided'); ?>', '<?php echo htmlspecialchars($parcel['origin_station']); ?>', '<?php echo htmlspecialchars($parcel['destination_station']); ?>')">
                                        📍 Deliver
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    📭 No parcels picked up yet.<br>
                    <span>Go to <a href="available.php">Available Parcels</a> to claim some.</span>
                </div>
            <?php endif; ?>

            <a href="index.php" class="back-link">← Back to Dashboard</a>
        </div>
    </div>

    <!-- Delivery Modal -->
    <div id="deliverModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📍 Deliver Parcel</h3>
                <button class="close-modal" onclick="closeDeliverModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="parcel-detail" id="parcelInfo">
                    <p><span class="label">Tracking #:</span> <strong id="trackingDisplay"></strong></p>
                    <p><span class="label">Receiver:</span> <span id="receiverDisplay"></span></p>
                    <p><span class="label">Phone:</span> <span id="phoneDisplay"></span></p>
                    <p><span class="label">Address:</span> <span id="addressDisplay"></span></p>
                    <p><span class="label">Route:</span> <span id="routeDisplay"></span></p>
                </div>

                <form method="POST" id="deliverForm">
                    <input type="hidden" name="tracking_number" id="trackingInput">
                    
                    <div class="form-group">
                        <label>Receiver Name + ID Number *</label>
                        <input type="text" name="collected_by" required placeholder="e.g., John Doe - ID: 12345678">
                    </div>

                    <div class="form-group">
                        <label>Delivery Notes (Optional)</label>
                        <textarea name="dropoff_notes" placeholder="Any notes about the delivery..."></textarea>
                    </div>

                    <button type="submit" name="deliver_parcel" class="btn-confirm" onclick="return confirm('Confirm delivery of this parcel? This action cannot be undone.')">
                        ✅ Confirm Delivery
                    </button>
                </form>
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

        // Delivery Modal Functions
        function openDeliverModal(tracking, receiver, phone, address, origin, destination) {
            document.getElementById('trackingDisplay').textContent = tracking;
            document.getElementById('receiverDisplay').textContent = receiver;
            document.getElementById('phoneDisplay').textContent = phone;
            document.getElementById('addressDisplay').textContent = address;
            document.getElementById('routeDisplay').textContent = origin + ' → ' + destination;
            document.getElementById('trackingInput').value = tracking;
            document.getElementById('deliverModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeDeliverModal() {
            document.getElementById('deliverModal').style.display = 'none';
            document.body.style.overflow = '';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                closeDeliverModal();
            }
        }

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeDeliverModal();
            }
        });
    </script>
</body>
</html>