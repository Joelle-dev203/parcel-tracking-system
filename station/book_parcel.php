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
$station_query = "SELECT station_name, city, phone, email, address FROM stations WHERE id = $station_id";
$station_result = $conn->query($station_query);
$station = $station_result->fetch_assoc();
$station_name = $station['station_name'] ?? 'My Station';
$station_phone = $station['phone'] ?? '';
$station_email = $station['email'] ?? '';
$station_address = $station['address'] ?? '';

$message = '';
$message_type = '';
$new_tracking_number = '';
$receipt_data = null;

// Get stations for datalist
$stations_list_query = "SELECT station_name FROM stations WHERE status = 'active' ORDER BY station_name";
$stations_list = $conn->query($stations_list_query);

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sender_name = mysqli_real_escape_string($conn, $_POST['sender_name']);
    $sender_phone = mysqli_real_escape_string($conn, $_POST['sender_phone']);
    $receiver_name = mysqli_real_escape_string($conn, $_POST['receiver_name']);
    $receiver_phone = mysqli_real_escape_string($conn, $_POST['receiver_phone']);
    $destination_name = mysqli_real_escape_string($conn, trim($_POST['destination_station']));
    $parcel_worth = (float)$_POST['parcel_worth'];
    $amount_paid = (float)$_POST['amount_paid'];
    
    // Phone validation
    $clean_sender_phone = preg_replace('/[^0-9]/', '', $sender_phone);
    $clean_receiver_phone = preg_replace('/[^0-9]/', '', $receiver_phone);
    
    if(strlen($clean_sender_phone) !== 9) {
        $message = "❌ Sender phone must be exactly 9 digits.";
        $message_type = "error";
    } elseif(strlen($clean_receiver_phone) !== 9) {
        $message = "❌ Receiver phone must be exactly 9 digits.";
        $message_type = "error";
    } elseif($amount_paid <= 0) {
        $message = "❌ Payment is required before booking.";
        $message_type = "error";
    } elseif(empty($destination_name)) {
        $message = "❌ Please enter the destination station.";
        $message_type = "error";
    } else {
        // Generate tracking number
        $prefix = 'FT';
        $date = date('Ymd');
        $random = rand(1000, 9999);
        $tracking_number = $prefix . $date . $random;
        
        // Get origin station name (this station)
        $origin_name = $station_name;
        
        // Insert query
        $query = "INSERT INTO parcels (tracking_number, sender_name, sender_phone, receiver_name, receiver_phone, 
                  origin_station, destination_station, parcel_worth, price, status, station_id) 
                  VALUES ('$tracking_number', '$sender_name', '$sender_phone', '$receiver_name', '$receiver_phone', 
                  '$origin_name', '$destination_name', '$parcel_worth', $amount_paid, 'booked', $station_id)";
        
        if($conn->query($query)) {
            // Get the inserted parcel data for receipt
            $receipt_query = "SELECT * FROM parcels WHERE tracking_number = '$tracking_number'";
            $receipt_result = $conn->query($receipt_query);
            $receipt_data = $receipt_result->fetch_assoc();
            
            $message = "✅ Parcel booked successfully! Tracking: $tracking_number";
            $message_type = "success";
            $new_tracking_number = $tracking_number;
            
            // Clear form
            $_POST = array();
        } else {
            $message = "❌ Error: " . $conn->error;
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastTrack | Book Parcel - <?php echo htmlspecialchars($station_name); ?></title>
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

        /* Form Container */
        .form-container { 
            background: var(--white); 
            border-radius: 16px; 
            padding: 30px; 
            border: 1px solid var(--gray-light);
            box-shadow: 0 1px 3px rgba(0,0,0,0.1); 
            max-width: 800px; 
            margin: 0 auto; 
        }

        .form-header { 
            margin-bottom: 25px; 
            padding-bottom: 15px; 
            border-bottom: 2px solid var(--gray-light); 
        }

        .form-header h1 { 
            font-size: 24px; 
            color: var(--dark);
            font-weight: 800;
        }

        .form-header p { 
            color: var(--gray); 
            font-size: 14px; 
            margin-top: 5px; 
        }

        .form-row { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 20px; 
            margin-bottom: 20px; 
        }

        .form-group { 
            margin-bottom: 20px; 
        }

        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600; 
            font-size: 14px; 
            color: var(--dark); 
        }

        .form-group input { 
            width: 100%; 
            padding: 12px 15px; 
            border: 2px solid var(--gray-light); 
            border-radius: 10px; 
            font-size: 14px; 
            transition: all 0.3s; 
            font-family: inherit; 
        }

        .form-group input:focus { 
            outline: none; 
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
        }

        .form-group input[list] {
            background: var(--white);
        }

        .submit-btn { 
            background: linear-gradient(135deg, var(--secondary), var(--accent)); 
            color: white; 
            border: none; 
            padding: 14px 30px; 
            border-radius: 10px; 
            font-size: 16px; 
            font-weight: 700; 
            cursor: pointer; 
            width: 100%; 
            transition: all 0.3s; 
        }

        .submit-btn:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 10px 25px -5px rgba(37,99,235,0.4); 
        }

        /* Messages */
        .message { 
            padding: 15px; 
            border-radius: 10px; 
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

        .tracking-info { 
            background: var(--light); 
            padding: 15px; 
            border-radius: 10px; 
            margin-top: 15px; 
            text-align: center; 
            font-family: monospace; 
            font-size: 18px; 
            font-weight: bold; 
        }

        .origin-display { 
            background: #dbeafe; 
            padding: 8px 12px; 
            border-radius: 8px; 
            font-weight: 600; 
            color: #1e40af; 
            display: inline-block; 
        }

        .hint {
            font-size: 11px;
            color: var(--gray);
            margin-top: 4px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .print-btn {
            background: var(--success);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
        }

        .print-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px -5px rgba(34,197,94,0.4);
        }

        .receipt-btn {
            background: var(--secondary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
        }

        .receipt-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px -5px rgba(37,99,235,0.4);
        }

        /* Receipt Modal */
        .receipt-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(4px);
        }

        .receipt-modal.open {
            display: flex;
        }

        .receipt-content {
            background: var(--white);
            max-width: 500px;
            width: 95%;
            border-radius: 16px;
            padding: 30px;
            position: relative;
            max-height: 90vh;
            overflow-y: auto;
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

        .receipt-header {
            text-align: center;
            padding-bottom: 15px;
            border-bottom: 2px dashed var(--gray-light);
            margin-bottom: 20px;
        }

        .receipt-header h2 {
            font-size: 22px;
            font-weight: 800;
            color: var(--secondary);
        }

        .receipt-header p {
            color: var(--gray);
            font-size: 12px;
        }

        .receipt-body {
            font-size: 13px;
        }

        .receipt-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid var(--gray-light);
        }

        .receipt-row:last-child {
            border-bottom: none;
        }

        .receipt-row .label {
            color: var(--gray);
            font-weight: 500;
        }

        .receipt-row .value {
            font-weight: 600;
            text-align: right;
        }

        .receipt-total {
            background: var(--light);
            padding: 12px 15px;
            border-radius: 8px;
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            font-weight: 700;
            font-size: 16px;
        }

        .receipt-total .total-label {
            color: var(--dark);
        }

        .receipt-total .total-value {
            color: var(--secondary);
        }

        .receipt-footer {
            text-align: center;
            padding-top: 15px;
            margin-top: 15px;
            border-top: 2px dashed var(--gray-light);
            color: var(--gray);
            font-size: 11px;
        }

        .receipt-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .receipt-actions .btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .receipt-actions .btn-print {
            background: var(--secondary);
            color: white;
        }

        .receipt-actions .btn-print:hover {
            background: var(--secondary-dark);
        }

        .receipt-actions .btn-close {
            background: var(--gray-light);
            color: var(--dark);
        }

        .receipt-actions .btn-close:hover {
            background: #d1d5db;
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

            .form-row { 
                grid-template-columns: 1fr; 
                gap: 0; 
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

            .form-container {
                padding: 20px;
            }

            .receipt-content {
                padding: 20px;
            }

            .action-buttons {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .logo-text {
                font-size: 18px;
            }
            .form-header h1 {
                font-size: 20px;
            }
            .form-container {
                padding: 16px;
            }
            .receipt-actions {
                flex-direction: column;
            }
        }

        /* Print styles */
        @media print {
            body * {
                visibility: hidden;
            }
            .receipt-modal,
            .receipt-modal * {
                visibility: visible;
            }
            .receipt-modal {
                position: absolute;
                left: 0;
                top: 0;
                background: white !important;
                backdrop-filter: none !important;
            }
            .receipt-content {
                box-shadow: none !important;
                border: none !important;
                padding: 20px !important;
            }
            .receipt-actions,
            .receipt-modal .close-modal {
                display: none !important;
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
            <li class="nav-item"><a href="book_parcel.php" class="nav-link active"><span>📦</span> Book Parcel</a></li>
            <li class="nav-item"><a href="manage_trip.php" class="nav-link"><span>🚌</span> Manage Trips</a></li>
            <li class="nav-item"><a href="dispatch.php" class="nav-link"><span>📤</span> Dispatch</a></li>
            <li class="nav-item"><a href="receive.php" class="nav-link"><span>📥</span> Receive</a></li>
            <li class="nav-item"><a href="agency_bookings.php" class="nav-link"><span>📋</span> Delivery Agency Bookings</a></li>
            <li class="nav-item"><a href="revenue.php" class="nav-link"><span>💰</span> Revenue</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="form-container">
            <div class="form-header">
                <h1>📦 Book New Parcel</h1>
                <p>Origin: <span class="origin-display">📍 <?php echo htmlspecialchars($station_name); ?></span></p>
                <!-- <p style="margin-top: 5px;">Enter sender, receiver details and payment to generate tracking number</p>
            </div> -->

            <?php if($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo $message; ?>
                    <?php if($new_tracking_number): ?>
                        <div class="tracking-info">🏷️ Tracking Number: <strong><?php echo $new_tracking_number; ?></strong></div>
                        <?php if($receipt_data): ?>
                            <div class="action-buttons">
                                <button class="receipt-btn" onclick="openReceipt('<?php echo $new_tracking_number; ?>')">🧾 View Receipt</button>
                                <button class="print-btn" onclick="openReceipt('<?php echo $new_tracking_number; ?>')">🖨️ Print Receipt</button>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>👤 Sender Name *</label>
                        <input type="text" name="sender_name" value="<?php echo isset($_POST['sender_name']) ? htmlspecialchars($_POST['sender_name']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>📞 Sender Phone *</label>
                        <input type="text" name="sender_phone" required pattern="\d{9}" value="<?php echo isset($_POST['sender_phone']) ? htmlspecialchars($_POST['sender_phone']) : ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>👤 Receiver Name *</label>
                        <input type="text" name="receiver_name" required value="<?php echo isset($_POST['receiver_name']) ? htmlspecialchars($_POST['receiver_name']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>📞 Receiver Phone *</label>
                        <input type="text" name="receiver_phone" required pattern="\d{9}" value="<?php echo isset($_POST['receiver_phone']) ? htmlspecialchars($_POST['receiver_phone']) : ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>🎯 Destination Station *</label>
                        <input type="text" name="destination_station" list="stations_list" 
                              
                               value="<?php echo isset($_POST['destination_station']) ? htmlspecialchars($_POST['destination_station']) : ''; ?>">
                        <datalist id="stations_list">
                            <?php 
                            $stations_list_query = "SELECT station_name FROM stations WHERE status = 'active' ORDER BY station_name";
                            $stations_list = $conn->query($stations_list_query);
                            while($station = $stations_list->fetch_assoc()): 
                            ?>
                                <option value="<?php echo htmlspecialchars($station['station_name']); ?>">
                            <?php endwhile; ?>
                        </datalist>
                        <!-- <div class="hint">Start typing to see suggestions, or enter the full station name</div> -->
                    </div>
                    <div class="form-group">
                        <label>💰 Parcel Worth (FCFA) *</label>
                        <input type="number" name="parcel_worth" required min="0" value="<?php echo isset($_POST['parcel_worth']) ? htmlspecialchars($_POST['parcel_worth']) : ''; ?>">
                        <!-- <div class="hint">Estimated value of the parcel contents</div> -->
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>💵 Amount Paid (FCFA) *</label>
                        <input type="number" name="amount_paid" required  min="0" value="<?php echo isset($_POST['amount_paid']) ? htmlspecialchars($_POST['amount_paid']) : ''; ?>">
                        <!-- <div class="hint">Delivery fee paid by the sender</div> -->
                    </div>
                </div>

                <button type="submit" class="submit-btn">Confirm Payment & Generate Tracking →</button>
            </form>
        </div>
    </div>

    <!-- Receipt Modal -->
    <div class="receipt-modal" id="receiptModal">
        <div class="receipt-content" id="receiptContent">
            <div class="receipt-header">
                <h2>⚡ FastTrack</h2>
                <p><?php echo htmlspecialchars($station_name); ?></p>
                <p style="font-size: 11px;"><?php echo htmlspecialchars($station_address); ?> | <?php echo htmlspecialchars($station_phone); ?></p>
                <p style="font-size: 11px;">PARCEL RECEIPT</p>
            </div>
            
            <div class="receipt-body">
                <div class="receipt-row">
                    <span class="label">Tracking Number</span>
                    <span class="value" id="receipt_tracking">-</span>
                </div>
                <div class="receipt-row">
                    <span class="label">Date & Time</span>
                    <span class="value" id="receipt_date">-</span>
                </div>
                <div class="receipt-row">
                    <span class="label">Origin</span>
                    <span class="value" id="receipt_origin">-</span>
                </div>
                <div class="receipt-row">
                    <span class="label">Destination</span>
                    <span class="value" id="receipt_destination">-</span>
                </div>
                <div class="receipt-row">
                    <span class="label">Sender</span>
                    <span class="value" id="receipt_sender">-</span>
                </div>
                <div class="receipt-row">
                    <span class="label">Sender Phone</span>
                    <span class="value" id="receipt_sender_phone">-</span>
                </div>
                <div class="receipt-row">
                    <span class="label">Receiver</span>
                    <span class="value" id="receipt_receiver">-</span>
                </div>
                <div class="receipt-row">
                    <span class="label">Receiver Phone</span>
                    <span class="value" id="receipt_receiver_phone">-</span>
                </div>
                <div class="receipt-row">
                    <span class="label">Parcel Worth</span>
                    <span class="value" id="receipt_worth">-</span>
                </div>
                
                <div class="receipt-total">
                    <span class="total-label">Total Paid</span>
                    <span class="total-value" id="receipt_total">-</span>
                </div>
                
                <div class="receipt-row" style="border-bottom: none; padding-top: 5px;">
                    <span class="label">Status</span>
                    <span class="value"><span class="status-badge" style="background: #e2e8f0; color: #475569; padding: 2px 10px; border-radius: 12px; font-size: 11px; font-weight: 600;">Booked</span></span>
                </div>
            </div>
            
            <div class="receipt-footer">
                <p>Thank you for choosing FastTrack!</p>
                <p style="margin-top: 3px;">Track your parcel at: <?php echo $_SERVER['HTTP_HOST']; ?>/track.php</p>
            </div>
            
            <div class="receipt-actions">
                <button class="btn btn-print" onclick="printReceipt()">🖨️ Print</button>
                <button class="btn btn-close" onclick="closeReceipt()">✕ Close</button>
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

        // Receipt Functions
        let receiptData = <?php echo json_encode($receipt_data); ?>;

        function openReceipt(trackingNumber) {
            // Fetch receipt data if not already loaded
            if (!receiptData) {
                fetch('get_receipt.php?tracking=' + trackingNumber)
                    .then(response => response.json())
                    .then(data => {
                        receiptData = data;
                        populateReceipt(data);
                        document.getElementById('receiptModal').classList.add('open');
                        document.body.style.overflow = 'hidden';
                    })
                    .catch(error => {
                        alert('Error loading receipt data');
                    });
            } else {
                populateReceipt(receiptData);
                document.getElementById('receiptModal').classList.add('open');
                document.body.style.overflow = 'hidden';
            }
        }

        function populateReceipt(data) {
            document.getElementById('receipt_tracking').textContent = data.tracking_number || '-';
            document.getElementById('receipt_date').textContent = data.created_at ? new Date(data.created_at).toLocaleString() : '-';
            document.getElementById('receipt_origin').textContent = data.origin_station || '-';
            document.getElementById('receipt_destination').textContent = data.destination_station || '-';
            document.getElementById('receipt_sender').textContent = data.sender_name || '-';
            document.getElementById('receipt_sender_phone').textContent = data.sender_phone || '-';
            document.getElementById('receipt_receiver').textContent = data.receiver_name || '-';
            document.getElementById('receipt_receiver_phone').textContent = data.receiver_phone || '-';
            document.getElementById('receipt_worth').textContent = data.parcel_worth ? Number(data.parcel_worth).toLocaleString() + ' FCFA' : '-';
            document.getElementById('receipt_total').textContent = data.price ? Number(data.price).toLocaleString() + ' FCFA' : '-';
        }

        function closeReceipt() {
            document.getElementById('receiptModal').classList.remove('open');
            document.body.style.overflow = '';
        }

        function printReceipt() {
            window.print();
        }

        // Close modal when clicking outside
        document.getElementById('receiptModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReceipt();
            }
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && document.getElementById('receiptModal').classList.contains('open')) {
                closeReceipt();
            }
        });
    </script>
</body>
</html>