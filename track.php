<?php
// track.php - FastTrack Parcel Tracking System
session_start();

// Handle language selection
if (isset($_GET['lang'])) {
    $_SESSION['language'] = $_GET['lang'];
}

// Default language
$lang = isset($_SESSION['language']) ? $_SESSION['language'] : 'en';

// Language translations
$translations = [
    'en' => [
        'page_title' => 'FastTrack | Smart Parcel Logistics',
        'system_name' => 'FastTrack',
        'hero_title' => 'Fast, Reliable Parcel Tracking<br>For Modern Logistics',
        'hero_subtitle' => 'Know your parcel status anytime. We make it simple and efficient for you',
        'search_label' => 'Enter Tracking Number',
        'track_button' => 'Track Parcel',
        'features_title' => 'Why Choose FastTrack?',
        'feature1_title' => 'Lightning Fast',
        'feature1_desc' => 'Instant updates on your parcel\'s journey from pickup to delivery',
        'feature2_title' => 'Secure & Reliable',
        'feature2_desc' => 'Bank-grade security for all your tracking data and transactions',
        'feature3_title' => 'Mobile Optimized',
        'feature3_desc' => 'Track your parcels anywhere, anytime from any device',
        'feature4_title' => 'Nationwide Network',
        'feature4_desc' => 'Integration with major bus agencies across the country',
        'footer_text' => '© 2026 FastTrack - Enterprise Parcel Tracking Solution',
        'not_found' => 'Package Not Found',
        'search_again' => 'Search Again',
        'tracking_info' => 'TRACKING INFORMATION',
        'tracking_details' => 'Tracking Details',
        'origin' => 'Origin Station',
        'destination' => 'Destination',
        'sender' => 'Sender',
        'receiver' => 'Receiver',
        'current_status' => 'Current Status',
        'last_updated' => 'Last Updated',
        'booked' => 'Booked',
        'in_transit' => 'In Transit',
        'arrived' => 'Arrived',
        'picked_up' => 'Picked Up',
        'delivered' => 'Delivered',
        'about' => 'About',
        'help' => 'Help',
        'faq' => 'FAQ',
        'language' => 'Language',
        'english' => 'English',
        'french' => 'Français',
        'about_title' => 'About FastTrack',
        'about_text' => 'FastTrack is a next-generation parcel tracking solution built for modern bus agencies. We provide real-time visibility across your entire supply chain network.',
        'help_title' => 'How to Track a Parcel',
        'help_step1' => 'Enter your unique tracking number in the search bar above',
        'help_step2' => 'Click the "Track Package" button',
        'help_step3' => 'View real-time status updates for your parcel',
        'help_step4' => 'Check the timeline for delivery progress',
        'faq_title' => 'Frequently Asked Questions',
        'faq_subtitle' => 'Find answers to the most common questions about our parcel tracking service',
        'faq_q1' => 'How do I track my parcel?',
        'faq_a1' => 'Simply enter your unique tracking number in the search bar above and click "Track Parcel". You\'ll see real-time updates on your parcel\'s location and status.',
        'faq_q2' => 'Where can I find my tracking number?',
        'faq_a2' => 'Your tracking number is provided to you when you book a parcel. It\'s usually printed on your receipt.',
        'faq_q3' => 'How long does delivery take?',
        'faq_a3' => 'Delivery times vary depending on the distance and route.',
        'faq_q4' => 'What do the different statuses mean?',
        'faq_a4' => '• Booked: Parcel has been registered<br>• In Transit: Parcel is on its way<br>• Arrived: Parcel has reached the destination station<br>• Picked Up: Parcel has been collected by a delivery agency<br>• Delivered: Parcel has been successfully delivered',
        'faq_q5' => 'What if my parcel is lost or damaged?',
        'faq_a5' => 'Contact our team immediately at joelletchoffo92@gmail.com or call 674040593. We\'ll initiate an investigation and work to resolve the issue promptly.',
        'faq_q6' => 'Can I change the delivery address?',
        'faq_a6' => 'Yes, you can request a delivery address change by contacting our team at least 24 hours before the scheduled delivery.',
        'faq_q7' => 'Is my personal information secure?',
        'faq_a7' => 'Yes! We use bank-grade encryption and security measures to protect all your personal data and tracking information.',
        'faq_q8' => 'How can I contact your team?',
        'faq_a8' => 'You can reach us via email at joelletchoffo92@gmail.com or call us at 674040593. Our team is available Monday to Friday, 8:00 AM to 6:00 PM.'
    ],
    'fr' => [
        'page_title' => 'FastTrack | Logistique Intelligente',
        'system_name' => 'FastTrack',
        'hero_title' => 'Suivi de Colis Rapide et Fiable<br>Pour la Logistique Moderne',
        'hero_subtitle' => 'Suivez le statut de votre colis à tout moment. Simple et efficace.',
        'search_label' => 'Entrez le Numéro de Suivi',
        'track_button' => 'Suivre le Colis',
        'features_title' => 'Pourquoi Choisir FastTrack?',
        'feature1_title' => 'Ultra Rapide',
        'feature1_desc' => 'Mises à jour instantanées du parcours de votre colis',
        'feature2_title' => 'Sécurisé & Fiable',
        'feature2_desc' => 'Sécurité de niveau bancaire pour vos données',
        'feature3_title' => 'Optimisé Mobile',
        'feature3_desc' => 'Suivez vos colis partout, à tout moment',
        'feature4_title' => 'Réseau National',
        'feature4_desc' => 'Intégration avec les principales agences de bus',
        'footer_text' => '© 2026 FastTrack - Solution de Suivi de Colis',
        'not_found' => 'Colis Non Trouvé',
        'search_again' => 'Rechercher à Nouveau',
        'tracking_info' => 'INFORMATIONS DE SUIVI',
        'tracking_details' => 'Détails de Suivi',
        'origin' => 'Station d\'Origine',
        'destination' => 'Destination',
        'sender' => 'Expéditeur',
        'receiver' => 'Destinataire',
        'current_status' => 'Statut Actuel',
        'last_updated' => 'Dernière Mise à Jour',
        'booked' => 'Réservé',
        'in_transit' => 'En Transit',
        'arrived' => 'Arrivé',
        'picked_up' => 'Ramassé',
        'delivered' => 'Livré',
        'about' => 'À Propos',
        'help' => 'Aide',
        'faq' => 'FAQ',
        'language' => 'Langue',
        'english' => 'English',
        'french' => 'Français',
        'about_title' => 'À Propos de FastTrack',
        'about_text' => 'FastTrack est une solution de suivi de colis nouvelle génération conçue pour les agences de bus modernes.',
        'help_title' => 'Comment Suivre un Colis',
        'help_step1' => 'Entrez votre numéro de suivi dans la barre de recherche',
        'help_step2' => 'Cliquez sur le bouton "Suivre le Colis"',
        'help_step3' => 'Visualisez le statut en temps réel',
        'help_step4' => 'Consultez la chronologie de livraison',
        'faq_title' => 'Questions Fréquemment Posées',
        'faq_subtitle' => 'Trouvez des réponses aux questions les plus courantes sur notre service de suivi de colis',
        'faq_q1' => 'Comment puis-je suivre mon colis?',
        'faq_a1' => 'Entrez simplement votre numéro de suivi unique dans la barre de recherche ci-dessus et cliquez sur "Suivre le Colis". Vous verrez des mises à jour en temps réel.',
        'faq_q2' => 'Où trouver mon numéro de suivi?',
        'faq_a2' => 'Votre numéro de suivi vous est fourni lors de l\'expédition. Il est généralement imprimé sur votre reçu.',
        'faq_q3' => 'Combien de temps prend la livraison?',
        'faq_a3' => 'Les délais de livraison varient selon la distance.',
        'faq_q4' => 'Que signifient les différents statuts?',
        'faq_a4' => '• Réservé: Colis enregistré<br>• En Transit: Colis en route<br>• Arrivé: Colis à la station de destination<br>• Ramassé: Colis récupéré par une agence de livraison<br>• Livré: Colis livré avec succès',
        'faq_q5' => 'Que faire si mon colis est perdu ou endommagé?',
        'faq_a5' => 'Contactez notre équipe support immédiatement à joelletchoffo@gmail.com ou appelez le 674040593. Nous ouvrirons une enquête.',
        'faq_q6' => 'Puis-je changer l\'adresse de livraison?',
        'faq_a6' => 'Oui, vous pouvez demander un changement d\'adresse en contactant notre équipe au moins 24 heures avant la livraison prévue.',
        'faq_q7' => 'Mes informations personnelles sont-elles sécurisées?',
        'faq_a7' => 'Oui! Nous utilisons un cryptage de niveau bancaire pour protéger toutes vos données personnelles.',
        'faq_q8' => 'Comment puis-je contacter votre équipe?',
        'faq_a8' => 'Vous pouvez nous joindre par email à joelletchoffo92@gmail.com ou par téléphone au 674040593. Notre équipe est disponible du lundi au vendredi, 8h00 à 18h00.'
    ]
];

$t = $translations[$lang];

$host = "localhost";
$user = "root"; 
$pass = "root"; 
$dbname = "parcel_tracking_sys";

$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$parcel = null;
$error_msg = "";
$searched = false;

if (isset($_GET['tracking_id'])) {
    $searched = true;
    $tracking_id = strtoupper(trim($_GET['tracking_id']));
    
    if (!empty($tracking_id)) {
        $stmt = $conn->prepare("SELECT * FROM parcels WHERE tracking_number = ?");
        $stmt->bind_param("s", $tracking_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $parcel = $result->fetch_assoc();
        } else {
            $error_msg = $t['not_found'] . ": " . htmlspecialchars($tracking_id);
        }
        $stmt->close();
    } else {
        $error_msg = "Please input a valid tracking reference sequence.";
    }
}

// Determine which section to show at bottom
$show_section = isset($_GET['section']) ? $_GET['section'] : '';

// FAQ data
$faq_items = [
    ['q' => 'faq_q1', 'a' => 'faq_a1'],
    ['q' => 'faq_q2', 'a' => 'faq_a2'],
    ['q' => 'faq_q3', 'a' => 'faq_a3'],
    ['q' => 'faq_q4', 'a' => 'faq_a4'],
    ['q' => 'faq_q5', 'a' => 'faq_a5'],
    ['q' => 'faq_q6', 'a' => 'faq_a6'],
    ['q' => 'faq_q7', 'a' => 'faq_a7'],
    ['q' => 'faq_q8', 'a' => 'faq_a8']
];

// Build query string for language links
$query_string = '';
if (isset($_GET['tracking_id'])) {
    $query_string .= 'tracking_id=' . urlencode($_GET['tracking_id']);
}
if (isset($_GET['section'])) {
    $query_string .= ($query_string ? '&' : '') . 'section=' . urlencode($_GET['section']);
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $t['page_title']; ?></title>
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
            background: var(--white);
            min-height: 100vh;
            color: var(--dark);
            scroll-behavior: smooth;
        }

        .navbar {
            background: var(--white);
            border-bottom: 1px solid var(--gray-light);
            padding: 0 40px;
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .brand-icon {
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

        .brand-text {
            font-size: 22px;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -0.5px;
        }

        .brand-text span {
            color: var(--secondary);
        }

        .navbar-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-link {
            text-decoration: none;
            color: var(--gray);
            font-size: 14px;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .nav-link:hover {
            background: var(--light);
            color: var(--dark);
        }

        .nav-link.active {
            background: var(--secondary);
            color: white;
        }

        .nav-link.active:hover {
            background: var(--secondary-dark);
            opacity: 0.9;
        }

        .lang-selector {
            position: relative;
        }

        .lang-btn {
            background: var(--light);
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 13px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--dark);
            font-family: inherit;
            transition: all 0.2s;
        }

        .lang-btn:hover {
            background: var(--gray-light);
        }

        .lang-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 45px;
            background: var(--white);
            min-width: 160px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            overflow: hidden;
            border: 1px solid var(--gray-light);
        }

        .lang-dropdown a {
            display: block;
            padding: 12px 20px;
            text-decoration: none;
            color: var(--dark);
            font-size: 14px;
            transition: background 0.2s;
        }

        .lang-dropdown a:hover {
            background: var(--light);
        }

        .lang-selector:hover .lang-dropdown {
            display: block;
        }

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

        .mobile-menu {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .mobile-menu.open {
            display: block;
            opacity: 1;
        }

        .mobile-menu-content {
            position: fixed;
            top: 0;
            right: -300px;
            width: 280px;
            height: 100%;
            background: var(--white);
            padding: 80px 30px 30px;
            box-shadow: var(--shadow-hover);
            transition: right 0.3s ease;
            overflow-y: auto;
        }

        .mobile-menu-content.open {
            right: 0;
        }

        .mobile-menu-content .close-menu {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 28px;
            cursor: pointer;
            background: none;
            border: none;
            color: var(--gray);
            transition: color 0.2s;
        }

        .mobile-menu-content .close-menu:hover {
            color: var(--dark);
        }

        .mobile-menu-content .mobile-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 40px;
        }

        .mobile-menu-content .mobile-brand .brand-icon {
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

        .mobile-menu-content .mobile-brand .brand-text {
            font-size: 22px;
            font-weight: 800;
            color: var(--dark);
        }

        .mobile-menu-content .mobile-brand .brand-text span {
            color: var(--secondary);
        }

        .mobile-menu-content .mobile-nav-link {
            display: block;
            padding: 14px 0;
            color: var(--dark);
            text-decoration: none;
            font-size: 16px;
            font-weight: 500;
            border-bottom: 1px solid var(--gray-light);
            transition: color 0.2s;
        }

        .mobile-menu-content .mobile-nav-link:hover {
            color: var(--secondary);
        }

        .mobile-menu-content .mobile-nav-link.active {
            color: var(--secondary);
            font-weight: 600;
        }

        .mobile-menu-content .mobile-lang-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--gray-light);
        }

        .mobile-menu-content .mobile-lang-section .lang-label {
            font-size: 13px;
            color: var(--gray);
            font-weight: 600;
            margin-bottom: 10px;
            display: block;
        }

        .mobile-menu-content .mobile-lang-options {
            display: flex;
            gap: 10px;
        }

        .mobile-menu-content .mobile-lang-options a {
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            background: var(--light);
            color: var(--dark);
            transition: all 0.2s;
        }

        .mobile-menu-content .mobile-lang-options a:hover {
            background: var(--secondary);
            color: white;
        }

        .mobile-menu-content .mobile-lang-options a.active-lang {
            background: var(--secondary);
            color: white;
        }

        .hero {
            background: linear-gradient(135deg, var(--dark) 0%, var(--primary-light) 100%);
            padding: 80px 40px 100px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 800px;
            height: 800px;
            background: radial-gradient(circle, rgba(37,99,235,0.08) 0%, transparent 70%);
            border-radius: 50%;
        }

        .hero::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(139,92,246,0.06) 0%, transparent 70%);
            border-radius: 50%;
        }

        .hero-content {
            max-width: 900px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .hero-badge {
            display: inline-block;
            background: rgba(37,99,235,0.15);
            backdrop-filter: blur(10px);
            padding: 6px 20px;
            border-radius: 40px;
            color: var(--secondary-light);
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 24px;
            border: 1px solid rgba(37,99,235,0.2);
        }

        .hero h1 {
            font-size: 60px;
            font-weight: 900;
            color: var(--white);
            margin-bottom: 20px;
            line-height: 1.1;
            letter-spacing: -1px;
        }

        .hero h1 span {
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero p {
            font-size: 20px;
            color: rgba(255,255,255,0.7);
            max-width: 600px;
            margin: 0 auto 40px;
            line-height: 1.6;
        }

        .search-section {
            max-width: 900px;
            margin: -60px auto 60px;
            padding: 0 20px;
            position: relative;
            z-index: 2;
        }

        .search-card {
            background: var(--white);
            border-radius: 20px;
            padding: 40px;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-light);
        }

        .search-card .label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--gray);
            margin-bottom: 16px;
            display: block;
        }

        .search-box {
            display: flex;
            gap: 12px;
        }

        .search-box input {
            flex: 1;
            padding: 18px 24px;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            font-size: 16px;
            font-family: 'Inter', monospace;
            font-weight: 500;
            transition: all 0.3s;
            background: var(--light);
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
            background: var(--white);
        }

        .search-box button {
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            color: var(--white);
            border: none;
            padding: 0 40px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
        }

        .search-box button:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px -8px rgba(37,99,235,0.4);
        }

        .features {
            max-width: 1200px;
            margin: 0 auto 80px;
            padding: 0 20px;
        }

        .features-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .features-header h2 {
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .features-header p {
            color: var(--gray);
            font-size: 18px;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 30px;
        }

        .feature-card {
            background: var(--white);
            border: 1px solid var(--gray-light);
            border-radius: 16px;
            padding: 32px;
            text-align: center;
            transition: all 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: var(--secondary);
        }

        .feature-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 16px;
            background: linear-gradient(135deg, rgba(37,99,235,0.1), rgba(139,92,246,0.1));
        }

        .feature-card h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .feature-card p {
            color: var(--gray);
            font-size: 14px;
            line-height: 1.6;
        }

        .result-section {
            max-width: 1100px;
            margin: 0 auto 60px;
            padding: 0 20px;
        }

        .result-card {
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-light);
        }

        .result-header {
            background: linear-gradient(135deg, var(--dark), var(--primary-light));
            padding: 30px 40px;
            color: var(--white);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .result-header .left h4 {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.6;
            margin-bottom: 4px;
        }

        .result-header .left h2 {
            font-size: 24px;
            font-weight: 700;
        }

        .tracking-badge {
            background: rgba(37,99,235,0.2);
            padding: 10px 24px;
            border-radius: 40px;
            font-family: 'Inter', monospace;
            font-weight: 700;
            font-size: 16px;
            border: 1px solid rgba(37,99,235,0.2);
            color: var(--secondary-light);
        }

        .result-body {
            padding: 40px;
        }

        .route-display {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 20px;
            align-items: center;
            padding: 20px 0 30px;
            border-bottom: 1px solid var(--gray-light);
        }

        .route-point h5 {
            font-size: 12px;
            color: var(--gray);
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .route-point p {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
        }

        .route-line {
            color: var(--gray-light);
            font-size: 20px;
        }

        .timeline-section {
            padding: 30px 0;
        }

        .timeline-section h4 {
            font-size: 14px;
            font-weight: 600;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 24px;
        }

        .timeline {
            display: flex;
            justify-content: space-between;
            position: relative;
            padding: 0 10px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            top: 24px;
            left: 5%;
            right: 5%;
            height: 3px;
            background: var(--gray-light);
            z-index: 0;
        }

        .timeline-node {
            position: relative;
            z-index: 1;
            text-align: center;
            flex: 1;
        }

        .timeline-node .dot {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--white);
            border: 3px solid var(--gray-light);
            margin: 0 auto 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: all 0.3s;
            position: relative;
        }

        .timeline-node.completed .dot {
            background: var(--success);
            border-color: var(--success);
            color: var(--white);
        }

        .timeline-node.current .dot {
            border-color: var(--secondary);
            background: var(--white);
            color: var(--secondary);
            box-shadow: 0 0 0 6px rgba(37,99,235,0.15);
            animation: pulse 2s infinite;
        }

        .timeline-node.picked-up .dot {
            background: var(--purple);
            border-color: var(--purple);
            color: var(--white);
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 6px rgba(37,99,235,0.15); }
            50% { box-shadow: 0 0 0 12px rgba(37,99,235,0.05); }
        }

        .timeline-node .label {
            font-size: 12px;
            font-weight: 600;
            color: var(--gray);
        }

        .timeline-node.completed .label,
        .timeline-node.current .label {
            color: var(--dark);
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            padding: 30px 0 0;
            border-top: 1px solid var(--gray-light);
            margin-top: 10px;
        }

        .info-item {
            padding: 16px;
            background: var(--light);
            border-radius: 12px;
        }

        .info-item label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--gray);
            margin-bottom: 4px;
        }

        .info-item .value {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
        }

        .info-item .value .status-badge {
            display: inline-block;
            padding: 4px 16px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 700;
            color: white;
        }

        .status-delivered { background: var(--success); }
        .status-in_transit { background: var(--secondary); }
        .status-arrived { background: var(--warning); }
        .status-picked_up { background: var(--purple); }
        .status-booked { background: var(--gray); }

        .error-card {
            max-width: 600px;
            margin: 0 auto;
            background: #fef2f2;
            border: 1px solid #fca5a5;
            border-radius: 16px;
            padding: 24px;
            text-align: center;
        }

        .error-card .icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .error-card h3 {
            color: #991b1b;
            margin-bottom: 8px;
        }

        .error-card p {
            color: #7f1d1d;
        }

        .faq-section {
            max-width: 1100px;
            margin: 0 auto 60px;
            padding: 0 20px;
        }

        .faq-card {
            background: var(--white);
            border-radius: 20px;
            padding: 50px;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-light);
        }

        .faq-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .faq-header h2 {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .faq-header p {
            color: var(--gray);
            font-size: 16px;
        }

        .faq-item {
            border-bottom: 1px solid var(--gray-light);
            padding: 16px 0;
        }

        .faq-item:last-child {
            border-bottom: none;
        }

        .faq-question {
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            padding: 8px 0;
            transition: color 0.2s;
            user-select: none;
        }

        .faq-question:hover {
            color: var(--secondary);
        }

        .faq-question h3 {
            font-size: 16px;
            font-weight: 600;
            margin: 0;
        }

        .faq-toggle {
            font-size: 24px;
            color: var(--gray);
            transition: transform 0.3s ease;
            flex-shrink: 0;
            margin-left: 16px;
        }

        .faq-item.open .faq-toggle {
            transform: rotate(45deg);
        }

        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, padding 0.3s ease;
            padding: 0;
        }

        .faq-item.open .faq-answer {
            max-height: 500px;
            padding: 12px 0 4px;
        }

        .faq-answer p {
            color: var(--gray);
            line-height: 1.8;
            font-size: 15px;
            margin: 0;
        }

        .faq-answer ul {
            list-style: none;
            padding: 8px 0 0 0;
            margin: 0;
        }

        .faq-answer ul li {
            color: var(--gray);
            line-height: 1.8;
            font-size: 15px;
            padding: 2px 0;
        }

        .faq-answer ul li::before {
            content: "• ";
            color: var(--secondary);
            font-weight: bold;
        }

        .info-section {
            max-width: 1100px;
            margin: 0 auto 60px;
            padding: 0 20px;
        }

        .info-card {
            background: var(--white);
            border-radius: 20px;
            padding: 50px;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-light);
        }

        .info-card h2 {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 16px;
        }

        .info-card p {
            color: var(--gray);
            line-height: 1.8;
            font-size: 16px;
        }

        .info-card ul {
            list-style: none;
            padding: 0;
            margin: 16px 0;
        }

        .info-card ul li {
            padding: 12px 0;
            color: var(--gray);
            font-size: 15px;
            border-bottom: 1px solid var(--gray-light);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .info-card ul li:last-child {
            border-bottom: none;
        }

        .step-number {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13px;
            flex-shrink: 0;
        }

        .close-link {
            display: inline-block;
            margin-top: 20px;
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .close-link:hover {
            color: var(--dark);
        }

        .footer {
            background: var(--dark);
            padding: 40px 20px;
            text-align: center;
        }

        .footer p {
            color: rgba(255,255,255,0.5);
            font-size: 14px;
        }

        .footer-links {
            margin-top: 16px;
            display: flex;
            justify-content: center;
            gap: 24px;
            flex-wrap: wrap;
        }

        .footer-links a {
            color: rgba(255,255,255,0.4);
            text-decoration: none;
            font-size: 13px;
            transition: color 0.2s;
        }

        .footer-links a:hover {
            color: rgba(255,255,255,0.8);
        }

        .footer-links .separator {
            color: rgba(255,255,255,0.1);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeInUp 0.6s ease forwards;
        }

        @media (max-width: 992px) {
            .navbar {
                padding: 0 20px;
            }
            .hero h1 {
                font-size: 44px;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                padding: 0 16px;
            }
            
            .navbar-actions .nav-link {
                display: none;
            }
            
            .navbar-actions .lang-selector {
                display: none;
            }
            
            .hamburger {
                display: flex;
            }
            
            .mobile-menu {
                display: block;
                pointer-events: none;
            }
            
            .mobile-menu.open {
                pointer-events: auto;
            }
            
            .mobile-menu-content {
                pointer-events: none;
            }
            
            .mobile-menu-content.open {
                pointer-events: auto;
            }

            .hero {
                padding: 60px 20px 80px;
            }
            .hero h1 {
                font-size: 32px;
            }
            .hero p {
                font-size: 16px;
            }
            .search-section {
                margin-top: -40px;
            }
            .search-card {
                padding: 24px;
            }
            .search-box {
                flex-direction: column;
            }
            .search-box button {
                justify-content: center;
                padding: 16px;
            }
            .result-header {
                padding: 20px 24px;
                flex-direction: column;
                text-align: center;
            }
            .result-body {
                padding: 24px;
            }
            .route-display {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 10px;
            }
            .route-line {
                transform: rotate(90deg);
            }
            .timeline {
                flex-direction: column;
                gap: 16px;
                padding: 0;
            }
            .timeline::before {
                display: none;
            }
            .timeline-node {
                display: flex;
                align-items: center;
                gap: 16px;
                text-align: left;
            }
            .timeline-node .dot {
                margin: 0;
            }
            .info-grid {
                grid-template-columns: 1fr;
            }
            .faq-card {
                padding: 30px 24px;
            }
            .info-card {
                padding: 30px 24px;
            }
            .features-header h2 {
                font-size: 28px;
            }
            .footer-links {
                flex-direction: column;
                gap: 8px;
            }
            .footer-links .separator {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .hero h1 {
                font-size: 26px;
            }
            .tracking-badge {
                font-size: 13px;
                padding: 6px 16px;
            }
            .mobile-menu-content {
                width: 100%;
                right: -100%;
            }
        }
    </style>
</head>
<body>
    <!-- Professional Navbar -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="track.php" class="navbar-brand">
                <div class="brand-icon">⚡</div>
                <div class="brand-text">Fast<span>Track</span></div>
            </a>
            
            <!-- Desktop Navigation -->
            <div class="navbar-actions">
                <a href="?section=about<?php echo isset($_GET['tracking_id']) ? '&tracking_id='.$_GET['tracking_id'] : ''; ?><?php echo $lang != 'en' ? '&lang='.$lang : ''; ?>" 
                   class="nav-link <?php echo $show_section == 'about' ? 'active' : ''; ?>">
                    <?php echo $t['about']; ?>
                </a>
                <a href="?section=help<?php echo isset($_GET['tracking_id']) ? '&tracking_id='.$_GET['tracking_id'] : ''; ?><?php echo $lang != 'en' ? '&lang='.$lang : ''; ?>" 
                   class="nav-link <?php echo $show_section == 'help' ? 'active' : ''; ?>">
                    <?php echo $t['help']; ?>
                </a>
                <a href="login.php" class="nav-link"><?php echo $t['login'] ?? 'Login'; ?></a>
                <div class="lang-selector">
                    <button class="lang-btn">🌐 <?php echo $lang == 'en' ? 'EN' : 'FR'; ?></button>
                    <div class="lang-dropdown">
                        <a href="?lang=en<?php echo $query_string ? '&'.$query_string : ''; ?>">
                            🇬🇧 <?php echo $t['english']; ?>
                        </a>
                        <a href="?lang=fr<?php echo $query_string ? '&'.$query_string : ''; ?>">
                            🇫🇷 <?php echo $t['french']; ?>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Hamburger Menu (Mobile) -->
            <button class="hamburger" id="hamburgerBtn" aria-label="Toggle menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </nav>

    <!-- Mobile Menu Overlay -->
    <div class="mobile-menu" id="mobileMenu">
        <div class="mobile-menu-content" id="mobileMenuContent">
            <button class="close-menu" id="closeMenuBtn">✕</button>
            
            <div class="mobile-brand">
                <div class="brand-icon">⚡</div>
                <div class="brand-text">Fast<span>Track</span></div>
            </div>

            <a href="track.php" class="mobile-nav-link <?php echo !$show_section ? 'active' : ''; ?>">🏠 Home</a>
            <a href="?section=about<?php echo isset($_GET['tracking_id']) ? '&tracking_id='.$_GET['tracking_id'] : ''; ?><?php echo $lang != 'en' ? '&lang='.$lang : ''; ?>" 
               class="mobile-nav-link <?php echo $show_section == 'about' ? 'active' : ''; ?>">
                ℹ️ <?php echo $t['about']; ?>
            </a>
            <a href="?section=help<?php echo isset($_GET['tracking_id']) ? '&tracking_id='.$_GET['tracking_id'] : ''; ?><?php echo $lang != 'en' ? '&lang='.$lang : ''; ?>" 
               class="mobile-nav-link <?php echo $show_section == 'help' ? 'active' : ''; ?>">
                ❓ <?php echo $t['help']; ?>
            </a>
            <a href="login.php" class="mobile-nav-link">🔐 Login</a>
            
            <div class="mobile-lang-section">
                <span class="lang-label">🌐 <?php echo $t['language']; ?></span>
                <div class="mobile-lang-options">
                    <a href="?lang=en<?php echo $query_string ? '&'.$query_string : ''; ?>" 
                       class="<?php echo $lang == 'en' ? 'active-lang' : ''; ?>">
                        🇬🇧 <?php echo $t['english']; ?>
                    </a>
                    <a href="?lang=fr<?php echo $query_string ? '&'.$query_string : ''; ?>" 
                       class="<?php echo $lang == 'fr' ? 'active-lang' : ''; ?>">
                        🇫🇷 <?php echo $t['french']; ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$parcel && !$searched): ?>
        <!-- HERO SECTION -->
        <section class="hero">
            <div class="hero-content">
                <div class="hero-badge">🚀 <?php echo $lang == 'en' ? 'Smart Logistics Platform' : 'Plateforme Logistique Intelligente'; ?></div>
                <h1><?php echo $t['hero_title']; ?></h1>
                <p><?php echo $t['hero_subtitle']; ?></p>
            </div>
        </section>

        <!-- SEARCH SECTION -->
        <section class="search-section fade-in">
            <div class="search-card">
                <span class="label">🔍 <?php echo $t['search_label']; ?></span>
                <form method="GET" action="" class="search-box">
                    <input type="text" name="tracking_id" placeholder="<?php echo $lang == 'en' ? 'Enter your tracking number' : 'Entrez votre numéro de suivi'; ?>" autocomplete="off">
                    <button type="submit">
                        <span><?php echo $t['track_button']; ?></span>
                        <span>→</span>
                    </button>
                </form>
            </div>
        </section>

        <!-- FEATURES -->
        <section class="features">
            <div class="features-header">
                <h2><?php echo $t['features_title']; ?></h2>
                <p><?php echo $lang == 'en' ? 'We provide the best parcel tracking experience in the industry' : 'Nous offrons la meilleure expérience de suivi de colis du secteur'; ?></p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">⚡</div>
                    <h3><?php echo $t['feature1_title']; ?></h3>
                    <p><?php echo $t['feature1_desc']; ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🔒</div>
                    <h3><?php echo $t['feature2_title']; ?></h3>
                    <p><?php echo $t['feature2_desc']; ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📱</div>
                    <h3><?php echo $t['feature3_title']; ?></h3>
                    <p><?php echo $t['feature3_desc']; ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🚚</div>
                    <h3><?php echo $t['feature4_title']; ?></h3>
                    <p><?php echo $t['feature4_desc']; ?></p>
                </div>
            </div>
        </section>

    <?php elseif ($error_msg): ?>
        <!-- ERROR -->
        <section class="search-section" style="margin-top: 40px;">
            <div class="search-card">
                <span class="label">🔍 <?php echo $t['search_label']; ?></span>
                <form method="GET" action="" class="search-box">
                    <input type="text" name="tracking_id" placeholder="<?php echo $lang == 'en' ? 'Enter tracking number' : 'Entrez le numéro de suivi'; ?>" value="<?php echo isset($_GET['tracking_id']) ? htmlspecialchars($_GET['tracking_id']) : ''; ?>">
                    <button type="submit"><?php echo $t['track_button']; ?></button>
                </form>
            </div>
        </section>

        <section class="result-section">
            <div class="error-card">
                <div class="icon">🔍</div>
                <h3><?php echo $t['not_found']; ?></h3>
                <p><?php echo $error_msg; ?></p>
            </div>
        </section>

    <?php elseif ($parcel): ?>
        <!-- RESULTS -->
        <section class="search-section" style="margin-top: 30px;">
            <div class="search-card" style="padding: 24px;">
                <form method="GET" action="" class="search-box">
                    <input type="text" name="tracking_id" placeholder="<?php echo $lang == 'en' ? 'Enter another tracking number' : 'Entrez un autre numéro de suivi'; ?>" value="<?php echo isset($_GET['tracking_id']) ? htmlspecialchars($_GET['tracking_id']) : ''; ?>">
                    <button type="submit"><?php echo $t['search_again']; ?></button>
                </form>
            </div>
        </section>

        <section class="result-section fade-in">
            <div class="result-card">
                <div class="result-header">
                    <div class="left">
                        <h4><?php echo $t['tracking_info']; ?></h4>
                        <h2><?php echo $t['tracking_details']; ?></h2>
                    </div>
                    <div class="tracking-badge"># <?php echo htmlspecialchars($parcel['tracking_number']); ?></div>
                </div>

                <div class="result-body">
                    <!-- Route -->
                    <div class="route-display">
                        <div class="route-point">
                            <h5>📍 <?php echo $t['origin']; ?></h5>
                            <p><?php echo htmlspecialchars($parcel['origin_station']); ?></p>
                        </div>
                        <div class="route-line">— → —</div>
                        <div class="route-point" style="text-align: right;">
                            <h5>🎯 <?php echo $t['destination']; ?></h5>
                            <p><?php echo htmlspecialchars($parcel['destination_station']); ?></p>
                        </div>
                    </div>

                    <!-- Timeline -->
                    <?php 
                        $status = $parcel['status'];
                        $status_labels = [
                            'booked' => $t['booked'],
                            'in_transit' => $t['in_transit'],
                            'arrived' => $t['arrived'],
                            'picked_up' => $t['picked_up'],
                            'delivered' => $t['delivered']
                        ];
                        $status_icons = [
                            'booked' => '📦',
                            'in_transit' => '🚌',
                            'arrived' => '📍',
                            'picked_up' => '📤',
                            'delivered' => '✓'
                        ];
                        $status_order = ['booked', 'in_transit', 'arrived', 'picked_up', 'delivered'];
                        $current_index = array_search($status, $status_order);
                    ?>

                    <div class="timeline-section">
                        <h4>📋 <?php echo $lang == 'en' ? 'Tracking Progress' : 'Progression du Suivi'; ?></h4>
                        <div class="timeline">
                            <?php foreach($status_order as $index => $step): 
                                $node_class = '';
                                if($index < $current_index) {
                                    $node_class = 'completed';
                                } elseif($index == $current_index) {
                                    $node_class = 'current';
                                    if($step == 'picked_up') $node_class .= ' picked-up';
                                }
                            ?>
                                <div class="timeline-node <?php echo $node_class; ?>">
                                    <div class="dot"><?php echo $status_icons[$step]; ?></div>
                                    <div class="label"><?php echo $status_labels[$step]; ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Details -->
                    <div class="info-grid">
                        <div class="info-item">
                            <label><?php echo $t['sender']; ?></label>
                            <div class="value"><?php echo htmlspecialchars($parcel['sender_name']); ?></div>
                            <div style="font-size: 13px; color: var(--gray); margin-top: 2px;"><?php echo htmlspecialchars($parcel['sender_phone']); ?></div>
                        </div>
                        <div class="info-item">
                            <label><?php echo $t['receiver']; ?></label>
                            <div class="value"><?php echo htmlspecialchars($parcel['receiver_name']); ?></div>
                            <div style="font-size: 13px; color: var(--gray); margin-top: 2px;"><?php echo htmlspecialchars($parcel['receiver_phone']); ?></div>
                        </div>
                        <div class="info-item">
                            <label><?php echo $t['current_status']; ?></label>
                            <div class="value">
                                <span class="status-badge status-<?php echo $status; ?>">
                                    <?php echo strtoupper($status_labels[$status]); ?>
                                </span>
                            </div>
                        </div>
                        <div class="info-item">
                            <label><?php echo $t['last_updated']; ?></label>
                            <div class="value"><?php echo date('F d, Y g:i A', strtotime($parcel['updated_at'])); ?></div>
                        </div>
                        <?php if(!empty($parcel['parcel_worth'])): ?>
                        <div class="info-item">
                            <label><?php echo $lang == 'en' ? 'Parcel Worth' : 'Valeur du Colis'; ?></label>
                            <div class="value"><?php echo number_format($parcel['parcel_worth'], 0); ?> FCFA</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

    <?php endif; ?>

    <!-- FAQ Section -->
    <?php if ($show_section == 'faq'): ?>
        <section class="faq-section fade-in" id="faqSection">
            <div class="faq-card">
                <div class="faq-header">
                    <h2>❔ <?php echo $t['faq_title']; ?></h2>
                    <p><?php echo $t['faq_subtitle']; ?></p>
                </div>
                <?php foreach($faq_items as $index => $item): ?>
                    <div class="faq-item <?php echo $index === 0 ? 'open' : ''; ?>">
                        <div class="faq-question" onclick="toggleFAQ(this)">
                            <h3><?php echo $t[$item['q']]; ?></h3>
                            <span class="faq-toggle">+</span>
                        </div>
                        <div class="faq-answer">
                            <p><?php echo $t[$item['a']]; ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--gray-light);">
                    <p style="color: var(--gray); font-size: 14px;">
                        <?php echo $lang == 'en' ? 'Still have questions?' : 'Vous avez encore des questions?'; ?> 
                        <a href="mailto:joelletchoffo92@gmail.com" style="color: var(--secondary); text-decoration: none; font-weight: 600;">
                            <?php echo $lang == 'en' ? 'Contact our support team' : 'Contactez notre équipe support'; ?>
                        </a>
                    </p>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <a href="?<?php echo isset($_GET['tracking_id']) ? 'tracking_id='.$_GET['tracking_id'].'&' : ''; ?>lang=<?php echo $lang; ?>" class="close-link">← <?php echo $lang == 'en' ? 'Close' : 'Fermer'; ?></a>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Info Sections (About/Help) -->
    <?php if ($show_section == 'about'): ?>
        <section class="info-section fade-in" id="aboutSection">
            <div class="info-card">
                <h2>ℹ️ <?php echo $t['about_title']; ?></h2>
                <p><?php echo $t['about_text']; ?></p>
                <br>
                <p><strong><?php echo $lang == 'en' ? 'Key Features:' : 'Fonctionnalités clés:'; ?></strong></p>
                <ul>
                    <li><?php echo $lang == 'en' ? '📦 Real-time tracking status' : '📦 Suivi en temps réel'; ?></li>
                    <li><?php echo $lang == 'en' ? '🌍 Multi-language support' : '🌍 Support multilingue'; ?></li>
                    <li><?php echo $lang == 'en' ? '🔐 Secure admin dashboard' : '🔐 Tableau de bord sécurisé'; ?></li>
                    <li><?php echo $lang == 'en' ? '📱 Mobile responsive design' : '📱 Design responsive'; ?></li>
                </ul>
                <a href="?<?php echo isset($_GET['tracking_id']) ? 'tracking_id='.$_GET['tracking_id'].'&' : ''; ?>lang=<?php echo $lang; ?>" class="close-link">← <?php echo $lang == 'en' ? 'Close' : 'Fermer'; ?></a>
            </div>
        </section>
    <?php elseif ($show_section == 'help'): ?>
        <section class="info-section fade-in" id="helpSection">
            <div class="info-card">
                <h2>❓ <?php echo $t['help_title']; ?></h2>
                <ul>
                    <li><span class="step-number">1</span> <?php echo $t['help_step1']; ?></li>
                    <li><span class="step-number">2</span> <?php echo $t['help_step2']; ?></li>
                    <li><span class="step-number">3</span> <?php echo $t['help_step3']; ?></li>
                    <li><span class="step-number">4</span> <?php echo $t['help_step4']; ?></li>
                </ul>
                <br>
                <p><strong><?php echo $lang == 'en' ? 'Need more help?' : 'Besoin d\'aide?'; ?></strong></p>
                <p>📧 Email: <a href="mailto:joelletchoffo92@gmail.com" style="color: var(--secondary); text-decoration: none;">joelletchoffo92@gmail.com</a></p>
                <p>📞 Phone: 674040593</p>
                <a href="?<?php echo isset($_GET['tracking_id']) ? 'tracking_id='.$_GET['tracking_id'].'&' : ''; ?>lang=<?php echo $lang; ?>" class="close-link">← <?php echo $lang == 'en' ? 'Close' : 'Fermer'; ?></a>
            </div>
        </section>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="footer">
        <p><?php echo $t['footer_text']; ?></p>
        <div class="footer-links">
            <a href="login.php">🔐 <?php echo $lang == 'en' ? 'Login' : 'Connexion'; ?></a>
            <span class="separator">|</span>
            <a href="station/register.php">🏪 <?php echo $lang == 'en' ? 'Register Station' : 'Enregistrer une Station'; ?></a>
            <span class="separator">|</span>
            <a href="?section=about<?php echo isset($_GET['tracking_id']) ? '&tracking_id='.$_GET['tracking_id'] : ''; ?><?php echo $lang != 'en' ? '&lang='.$lang : ''; ?>"><?php echo $t['about']; ?></a>
            <span class="separator">|</span>
            <a href="?section=help<?php echo isset($_GET['tracking_id']) ? '&tracking_id='.$_GET['tracking_id'] : ''; ?><?php echo $lang != 'en' ? '&lang='.$lang : ''; ?>"><?php echo $t['help']; ?></a>
            <span class="separator">|</span>
            <a href="?section=faq<?php echo isset($_GET['tracking_id']) ? '&tracking_id='.$_GET['tracking_id'] : ''; ?><?php echo $lang != 'en' ? '&lang='.$lang : ''; ?>"><?php echo $t['faq']; ?></a>
        </div>
    </footer>

    <script>
        // Hamburger Menu Toggle
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileMenuContent = document.getElementById('mobileMenuContent');
        const closeMenuBtn = document.getElementById('closeMenuBtn');

        function openMenu() {
            hamburgerBtn.classList.add('active');
            mobileMenu.classList.add('open');
            mobileMenuContent.classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function closeMenu() {
            hamburgerBtn.classList.remove('active');
            mobileMenu.classList.remove('open');
            mobileMenuContent.classList.remove('open');
            document.body.style.overflow = '';
        }

        hamburgerBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (mobileMenu.classList.contains('open')) {
                closeMenu();
            } else {
                openMenu();
            }
        });

        closeMenuBtn.addEventListener('click', closeMenu);

        mobileMenu.addEventListener('click', function(e) {
            if (e.target === this) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && mobileMenu.classList.contains('open')) {
                closeMenu();
            }
        });

        document.querySelectorAll('.mobile-nav-link').forEach(link => {
            link.addEventListener('click', closeMenu);
        });

        // FAQ Accordion
        function toggleFAQ(element) {
            const item = element.closest('.faq-item');
            const isOpen = item.classList.contains('open');
            
            // Close all FAQ items
            document.querySelectorAll('.faq-item').forEach(el => {
                el.classList.remove('open');
            });
            
            // Open the clicked one if it was closed
            if (!isOpen) {
                item.classList.add('open');
            }
        }

        // Auto-focus on tracking input
        document.addEventListener('DOMContentLoaded', function() {
            const input = document.querySelector('input[name="tracking_id"]');
            if(input && !input.value) {
                input.focus();
            }
            
            <?php if ($show_section == 'about'): ?>
                setTimeout(function() {
                    const el = document.getElementById('aboutSection');
                    if(el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 300);
            <?php elseif ($show_section == 'help'): ?>
                setTimeout(function() {
                    const el = document.getElementById('helpSection');
                    if(el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 300);
            <?php elseif ($show_section == 'faq'): ?>
                setTimeout(function() {
                    const el = document.getElementById('faqSection');
                    if(el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 300);
            <?php endif; ?>
        });
    </script>
</body>
</html>