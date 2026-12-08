<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);

// Compute base relative URL dynamically for root vs pages/ directory
$is_in_pages = (stripos($_SERVER['PHP_SELF'] ?? '', '/pages/') !== false || stripos($_SERVER['REQUEST_URI'] ?? '', '/pages/') !== false);
$base_url = $is_in_pages ? '../' : './';

// Calculate Wishlist count
$user_id_session = $_SESSION['user_id'] ?? 0;
$nav_wishlist_count = 0;
if (isset($conn) && $user_id_session > 0) {
    $nav_wishlist_count = getUserWishlistCount($conn, $user_id_session);
} else {
    $nav_wishlist_count = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMW Motors - Sheer Driving Pleasure</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="<?= $base_url ?>assets/css/admin.css?v=<?= time() ?>">
    <style>
        /* Bulletproof Admin Executive Styles */
        nav.navbar.navbar-admin {
            background: #090e1a !important;
            border-bottom: 2px solid #1e293b !important;
            border-top: 3px solid #0879d1 !important;
            box-shadow: 0 6px 24px rgba(0,0,0,0.35) !important;
            padding: 10px 22px !important;
            min-height: 64px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 14px !important;
            position: sticky !important;
            top: 0 !important;
            z-index: 1000 !important;
        }
        .admin-logo {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            text-decoration: none !important;
            flex-shrink: 0 !important;
            white-space: nowrap !important;
        }
        .admin-logo h2 {
            font-size: 19px !important;
            font-weight: 800 !important;
            margin: 0 !important;
            line-height: 1.1 !important;
            white-space: nowrap !important;
        }
        .admin-logo h2 .blue { color: #38bdf8 !important; }
        .admin-logo h2 .admin-text { color: #ffffff !important; }
        .admin-role-tag {
            display: block !important;
            font-size: 8.5px !important;
            letter-spacing: 1.4px !important;
            color: #94a3b8 !important;
            font-weight: 800 !important;
            margin-top: 2px !important;
            text-transform: uppercase !important;
            white-space: nowrap !important;
        }
        nav.navbar.navbar-admin .admin-menu {
            display: flex !important;
            align-items: center !important;
            gap: 2px !important;
            list-style: none !important;
            margin: 0 !important;
            padding: 0 !important;
            flex-wrap: nowrap !important;
        }
        nav.navbar.navbar-admin .admin-menu li {
            flex-shrink: 0 !important;
        }
        nav.navbar.navbar-admin .admin-menu li a {
            color: #94a3b8 !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            padding: 6px 8px !important;
            border-radius: 7px !important;
            transition: 0.2s ease !important;
            text-decoration: none !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            white-space: nowrap !important;
            border: 1px solid transparent !important;
        }
        nav.navbar.navbar-admin .admin-menu li a:hover {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.08) !important;
        }
        nav.navbar.navbar-admin .admin-menu li a.active {
            color: #ffffff !important;
            background: #0879d1 !important;
            box-shadow: 0 2px 10px rgba(8, 121, 209, 0.3) !important;
        }
        nav.navbar.navbar-admin .buttons {
            display: flex !important;
            align-items: center !important;
            gap: 7px !important;
            flex-shrink: 0 !important;
            white-space: nowrap !important;
        }
        nav.navbar.navbar-admin .btn-admin-add,
        nav.navbar.navbar-admin .btn-view-site,
        nav.navbar.navbar-admin .btn-logout {
            height: 32px !important;
            padding: 0 10px !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            border-radius: 6px !important;
            text-decoration: none !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 4px !important;
            white-space: nowrap !important;
            box-sizing: border-box !important;
        }
        .btn-admin-add {
            background: #0879d1 !important;
            color: #ffffff !important;
            border: 1.5px solid #0879d1 !important;
        }
        .btn-admin-add:hover { background: #005fa8 !important; }
        .btn-view-site {
            background: rgba(255, 255, 255, 0.08) !important;
            color: #cbd5e1 !important;
            border: 1.5px solid #334155 !important;
            font-weight: 600 !important;
        }
        .btn-view-site:hover { background: rgba(255, 255, 255, 0.15) !important; color: #fff !important; }
        .admin-greeting {
            color: #e2e8f0 !important;
            font-weight: 600 !important;
            font-size: 12.5px !important;
            padding: 4px 6px !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            white-space: nowrap !important;
        }
        .admin-badge-pill {
            background: linear-gradient(135deg, #ef4444, #b91c1c) !important;
            color: #ffffff !important;
            font-size: 10px !important;
            font-weight: 800 !important;
            padding: 2px 8px !important;
            border-radius: 12px !important;
            letter-spacing: 0.5px !important;
            text-transform: uppercase !important;
        }
        .admin-strip {
            background: linear-gradient(90deg, #0f172a 0%, #1e293b 50%, #0f172a 100%) !important;
            color: #94a3b8 !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            letter-spacing: 0.5px !important;
            padding: 6px 40px !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        }
        .admin-strip strong { color: #38bdf8 !important; }

        /* Container & Tables */
        .admin-page-container {
            max-width: 1350px !important;
            margin: 35px auto 60px !important;
            padding: 0 30px !important;
        }
        .admin-header-row {
            display: flex !important;
            justify-content: space-between !important;
            align-items: flex-end !important;
            margin-bottom: 28px !important;
            flex-wrap: wrap !important;
            gap: 16px !important;
            padding-bottom: 20px !important;
            border-bottom: 1px solid #e2e8f0 !important;
        }
        .admin-header-title h2 {
            font-size: 28px !important;
            font-weight: 800 !important;
            color: #0f172a !important;
            letter-spacing: -0.5px !important;
            margin: 6px 0 0 0 !important;
        }
        .admin-header-title p {
            color: #64748b !important;
            font-size: 14px !important;
            margin-top: 6px !important;
        }
        .kpi-grid {
            display: grid !important;
            grid-template-columns: repeat(5, 1fr) !important;
            gap: 18px !important;
            margin-bottom: 30px !important;
        }
        @media (max-width: 1200px) {
            .kpi-grid { grid-template-columns: repeat(3, 1fr) !important; }
        }
        @media (max-width: 768px) {
            .kpi-grid { grid-template-columns: 1fr !important; }
            nav.navbar.navbar-admin { flex-wrap: wrap !important; padding: 10px 20px !important; }
            .admin-menu { flex-wrap: wrap !important; }
        }
        .kpi-card {
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            padding: 20px !important;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.04) !important;
            display: flex !important;
            align-items: center !important;
            gap: 16px !important;
            text-decoration: none !important;
            color: #1e293b !important;
            transition: all 0.25s ease !important;
        }
        .kpi-card:hover {
            transform: translateY(-3px) !important;
            box-shadow: 0 8px 25px rgba(8, 121, 209, 0.12) !important;
            border-color: #0879d1 !important;
        }
        .kpi-icon {
            width: 50px !important;
            height: 50px !important;
            border-radius: 12px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 22px !important;
            flex-shrink: 0 !important;
        }
        .kpi-info h3 {
            font-size: 26px !important;
            font-weight: 800 !important;
            color: #0f172a !important;
            line-height: 1 !important;
            margin-bottom: 5px !important;
        }
        .kpi-info p {
            font-size: 13px !important;
            color: #64748b !important;
            font-weight: 600 !important;
            margin: 0 !important;
        }
        .admin-card {
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05) !important;
            overflow: hidden !important;
            margin-bottom: 35px !important;
        }
        .admin-card-head {
            padding: 18px 25px !important;
            border-bottom: 1px solid #e2e8f0 !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            background: #f8fafc !important;
            flex-wrap: wrap !important;
            gap: 15px !important;
        }
        .admin-card-head h3 {
            font-size: 16px !important;
            font-weight: 800 !important;
            color: #0f172a !important;
            margin: 0 !important;
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
        }
        .admin-table-container {
            overflow-x: auto !important;
            width: 100% !important;
        }
        .admin-data-table {
            width: 100% !important;
            border-collapse: collapse !important;
            font-size: 13.5px !important;
            text-align: left !important;
        }
        .admin-data-table thead th {
            background: #f8fafc !important;
            color: #475569 !important;
            font-size: 11.5px !important;
            text-transform: uppercase !important;
            letter-spacing: 0.8px !important;
            font-weight: 800 !important;
            padding: 12px 14px !important;
            border-bottom: 1px solid #e2e8f0 !important;
            white-space: nowrap !important;
        }
        .admin-data-table tbody td {
            padding: 13px 14px !important;
            border-bottom: 1px solid #f1f5f9 !important;
            color: #1e293b !important;
            vertical-align: middle !important;
        }
        .admin-data-table tbody tr:hover td {
            background: #fbfcfe !important;
        }
        .ref-pill {
            font-family: 'Courier New', Courier, monospace !important;
            font-weight: 800 !important;
            font-size: 12.5px !important;
            color: #0f172a !important;
            background: #f1f5f9 !important;
            padding: 4px 10px !important;
            border-radius: 6px !important;
            border: 1px solid #cbd5e1 !important;
            display: inline-block !important;
            white-space: nowrap !important;
        }
        .client-meta {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            min-width: 180px !important;
        }
        .client-avatar {
            width: 38px !important;
            height: 38px !important;
            border-radius: 50% !important;
            background: linear-gradient(135deg, #0879d1, #0284c7) !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            font-size: 13px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex-shrink: 0 !important;
        }
        .client-name {
            font-weight: 700 !important;
            color: #0f172a !important;
            font-size: 14px !important;
            margin-bottom: 2px !important;
        }
        .client-contact-sub {
            font-size: 12px !important;
            color: #64748b !important;
            line-height: 1.35 !important;
        }
        .vehicle-meta-title {
            font-weight: 800 !important;
            color: #0f172a !important;
            font-size: 14px !important;
            margin-bottom: 3px !important;
        }
        .vehicle-meta-tag {
            display: inline-block !important;
            font-size: 11px !important;
            color: #0284c7 !important;
            background: #e0f2fe !important;
            padding: 2px 7px !important;
            border-radius: 4px !important;
            font-weight: 700 !important;
        }
        .status-pill {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            padding: 5px 12px !important;
            border-radius: 20px !important;
            font-size: 11.5px !important;
            font-weight: 700 !important;
            white-space: nowrap !important;
        }
        .status-dot {
            width: 7px !important;
            height: 7px !important;
            border-radius: 50% !important;
            display: inline-block !important;
        }
        .status-pill.status-pending { background: #fef3c7 !important; color: #92400e !important; border: 1px solid #fde68a !important; }
        .status-pill.status-pending .status-dot { background: #d97706 !important; }
        .status-pill.status-confirmed { background: #dcfce7 !important; color: #166534 !important; border: 1px solid #bbf7d0 !important; }
        .status-pill.status-confirmed .status-dot { background: #16a34a !important; }
        .status-pill.status-delivered, .status-pill.status-completed { background: #e0e7ff !important; color: #3730a3 !important; border: 1px solid #c7d2fe !important; }
        .status-pill.status-delivered .status-dot, .status-pill.status-completed .status-dot { background: #4f46e5 !important; }
        .status-pill.status-cancelled { background: #fee2e2 !important; color: #991b1b !important; border: 1px solid #fecaca !important; }
        .status-pill.status-cancelled .status-dot { background: #dc2626 !important; }
        .actions-flex { display: flex !important; align-items: center !important; flex-wrap: wrap !important; gap: 6px !important; white-space: normal !important; max-width: 215px !important; }
        .actions-flex form { display: inline-flex !important; margin: 0 !important; }
        .action-btn-pill {
            height: 32px !important;
            padding: 0 12px !important;
            font-family: inherit !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            line-height: 1 !important;
            white-space: nowrap !important;
            border-radius: 6px !important;
            text-decoration: none !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 4px !important;
            box-sizing: border-box !important;
            border: 1px solid transparent !important;
        }
        .action-btn-confirm { background: #16a34a !important; color: #ffffff !important; }
        .action-btn-deliver { background: #4f46e5 !important; color: #ffffff !important; }
        .action-btn-cancel { background: #64748b !important; color: #ffffff !important; }
        .action-btn-delete { background: #fee2e2 !important; color: #dc2626 !important; border-color: #fecaca !important; }
        .action-btn-edit { background: #eff6ff !important; color: #0879d1 !important; border-color: #bfdbfe !important; }
        .admin-filter-bar {
            display: flex !important;
            gap: 8px !important;
            margin-bottom: 24px !important;
            flex-wrap: wrap !important;
            background: #f1f5f9 !important;
            padding: 6px !important;
            border-radius: 10px !important;
            border: 1px solid #e2e8f0 !important;
            width: fit-content !important;
        }
        .admin-filter-tab {
            display: inline-flex !important;
            align-items: center !important;
            gap: 8px !important;
            padding: 8px 16px !important;
            border-radius: 7px !important;
            text-decoration: none !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            color: #475569 !important;
        }
        .admin-filter-tab:hover { color: #0879d1 !important; background: rgba(255,255,255,0.7) !important; }
        .admin-filter-tab.active { background: #ffffff !important; color: #0879d1 !important; box-shadow: 0 2px 8px rgba(0,0,0,0.08) !important; }
        .admin-filter-count { background: #e2e8f0 !important; color: #334155 !important; font-size: 11px !important; padding: 2px 8px !important; border-radius: 12px !important; font-weight: 800 !important; }
        .admin-filter-tab.active .admin-filter-count { background: #eff6ff !important; color: #0879d1 !important; }
    </style>
</head>
<body>

    <!-- ================= NAVBAR ================= -->
    <?php
    $is_admin_user = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
    $admin_pages = [
        'admin_dashboard.php', 'admin_orders.php', 'admin_tokens.php',
        'admin_test_drives.php', 'admin_services.php', 'admin_reviews.php',
        'admin_inquiries.php', 'admin_finance.php', 'admin_users.php',
        'admin_profile.php', 'add_car.php', 'edit_car.php', 'view_cars.php'
    ];
    $show_admin_navbar = $is_admin_user && in_array($current_page, $admin_pages, true) && empty($_GET['preview']);
    ?>
    <?php if ($show_admin_navbar): ?>
    <!-- ADMIN EXECUTIVE NAVBAR -->
    <nav class="navbar navbar-admin">
        <!-- LOGO -->
        <a href="<?= $base_url ?>pages/admin_dashboard.php" class="logo admin-logo">
            <img src="<?= $base_url ?>assets/images/BMWLOGO.png" alt="BMW Logo" onerror="this.src='<?= $base_url ?>images/BMWLOGO.png'">
            <div>
                <h2>
                    <span class="blue">BMW</span>
                    <span class="admin-text"> ADMIN</span>
                </h2>
                <span class="admin-role-tag">MANAGEMENT CONSOLE</span>
            </div>
        </a>

        <!-- ADMIN MENU (ALL AUTHORITIES) -->
        <ul class="menu admin-menu">
            <li>
                <a href="<?= $base_url ?>pages/admin_dashboard.php" class="<?= ($current_page == 'admin_dashboard.php') ? 'active' : ''; ?>">
                    Dashboard
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/view_cars.php" class="<?= ($current_page == 'view_cars.php' || $current_page == 'edit_car.php') ? 'active' : ''; ?>">
                    Inventory
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/admin_orders.php" class="<?= ($current_page == 'admin_orders.php') ? 'active' : ''; ?>">
                    Pre-Orders
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/admin_tokens.php" class="<?= ($current_page == 'admin_tokens.php') ? 'active' : ''; ?>">
                    Tokens
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/admin_test_drives.php" class="<?= ($current_page == 'admin_test_drives.php') ? 'active' : ''; ?>">
                    Test Drives
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/admin_services.php" class="<?= ($current_page == 'admin_services.php') ? 'active' : ''; ?>">
                    Services
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/admin_reviews.php" class="<?= ($current_page == 'admin_reviews.php') ? 'active' : ''; ?>">
                    Reviews
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/admin_inquiries.php" class="<?= ($current_page == 'admin_inquiries.php') ? 'active' : ''; ?>">
                    Inquiries
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/admin_finance.php" class="<?= ($current_page == 'admin_finance.php') ? 'active' : ''; ?>">
                    Finance
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/admin_users.php" class="<?= ($current_page == 'admin_users.php') ? 'active' : ''; ?>">
                    Users
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/admin_profile.php" class="<?= ($current_page == 'admin_profile.php') ? 'active' : ''; ?>">
                    Profile
                </a>
            </li>
        </ul>

        <!-- ADMIN ACTIONS -->
        <div class="buttons">
            <a href="<?= $base_url ?>pages/add_car.php" class="btn-admin-add">+ Add Car</a>
            <a href="<?= $base_url ?>index.php" class="btn-view-site" title="View Customer Website">🌐 Live Site</a>
            <a href="<?= $base_url ?>pages/admin_profile.php" class="user-greeting admin-greeting" style="text-decoration: none;" title="Admin Profile & Password Settings">
                <span class="admin-badge-pill">Admin</span>
                <?= htmlspecialchars($_SESSION['fullName'] ?? 'Admin') ?>
                <span style="font-size: 11px; opacity: 0.85;">⚙️</span>
            </a>
            <a href="<?= $base_url ?>pages/logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>
    <div class="admin-strip">
        <span>⚡ BMW Executive Portal &bull; Full Authority Active</span>
        <span>Connected: <?= htmlspecialchars($_SESSION['email'] ?? 'admin@bmw.com') ?> &bull; Session Secure</span>
    </div>

    <?php else: ?>
    <?php if ($is_admin_user): ?>
    <div class="admin-strip" style="justify-content: space-between; gap: 12px; flex-wrap: wrap;">
        <span>⚡ <strong>Admin Live-Site View</strong> &bull; Browsing User Website as <?= htmlspecialchars($_SESSION['fullName'] ?? 'Admin') ?></span>
        <div style="display: flex; align-items: center; gap: 12px;">
            <a href="<?= $base_url ?>pages/admin_dashboard.php" style="color: #ffffff; background: #0879d1; padding: 4px 12px; border-radius: 6px; text-decoration: none; font-weight: 700; font-size: 11.5px;">&larr; Admin Dashboard</a>
            <a href="<?= $base_url ?>pages/view_cars.php" style="color: #38bdf8; text-decoration: none; font-weight: 700;">Inventory</a>
            <a href="<?= $base_url ?>pages/admin_orders.php" style="color: #38bdf8; text-decoration: none; font-weight: 700;">Pre-Orders</a>
            <a href="<?= $base_url ?>pages/admin_tokens.php" style="color: #38bdf8; text-decoration: none; font-weight: 700;">Tokens</a>
        </div>
    </div>
    <?php endif; ?>
    <!-- CUSTOMER / PUBLIC NAVBAR -->
    <nav class="navbar">
        <!-- LOGO -->
        <a href="<?= $base_url ?>index.php" class="logo">
            <img src="<?= $base_url ?>assets/images/BMWLOGO.png" alt="BMW Logo" onerror="this.src='<?= $base_url ?>images/BMWLOGO.png'">
            <div>
                <h2 style="margin: 0; line-height: 1;">
                    <span class="blue">BMW</span>
                    <span class="black"> Motors</span>
                </h2>
                <small style="font-size: 9px; letter-spacing: 1px; color: #64748b; font-weight: 700; text-transform: uppercase;">Sheer Driving Pleasure</small>
            </div>
        </a>

        <!-- MENU -->
        <ul class="menu">
            <li>
                <a href="<?= $base_url ?>index.php" class="<?= ($current_page == 'index.php') ? 'active' : ''; ?>">
                    Home
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/view_cars.php" class="<?= ($current_page == 'view_cars.php') ? 'active' : ''; ?>">
                    Fleet
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/compare.php" class="<?= ($current_page == 'compare.php') ? 'active' : ''; ?>">
                    Compare
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/reviews.php" class="<?= ($current_page == 'reviews.php') ? 'active' : ''; ?>">
                    Reviews
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/test_drive.php" class="<?= ($current_page == 'test_drive.php') ? 'active' : ''; ?>">
                    VIP Drive
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/booking_status.php" class="<?= ($current_page == 'booking_status.php') ? 'active' : ''; ?>">
                    Tracker
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/finance_calculator.php" class="<?= ($current_page == 'finance_calculator.php') ? 'active' : ''; ?>">
                    Finance
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/service_booking.php" class="<?= ($current_page == 'service_booking.php') ? 'active' : ''; ?>">
                    Service
                </a>
            </li>
            <li>
                <a href="<?= $base_url ?>pages/contact.php" class="<?= ($current_page == 'contact.php') ? 'active' : ''; ?>">
                    Inquiry
                </a>
            </li>
        </ul>

        <!-- ACTION & AUTH BUTTONS -->
        <div class="buttons">
            <a href="<?= $base_url ?>pages/pre_order.php" class="btn-preorder">⚡ Pre-Order</a>

            <?php if(isset($_SESSION['user_id'])): ?>
                <!-- USER ID DROPDOWN (LIKED CARS EXCLUSIVELY INSIDE USER ID) -->
                <div class="user-id-dropdown-container">
                    <button class="btn-nav-user-account <?= ($current_page == 'my_dashboard.php') ? 'active' : ''; ?>" type="button" id="userMenuBtn" aria-expanded="false" title="BMW User ID Account">
                        <span>👤</span>
                        <span><?= htmlspecialchars(mb_strimwidth($_SESSION['fullName'] ?? 'Account', 0, 12, '..')) ?></span>
                        <span class="user-nav-arrow">▼</span>
                    </button>

                    <div class="user-id-dropdown-menu" id="userMenuDropdown">
                        <div class="user-dropdown-header">
                            <div class="user-drop-avatar">
                                <?= strtoupper(substr($_SESSION['fullName'] ?? 'U', 0, 2)) ?>
                            </div>
                            <div class="user-drop-info">
                                <strong><?= htmlspecialchars($_SESSION['fullName'] ?? 'Valued Driver') ?></strong>
                                <small>BMW ID: #BMW-ID-<?= str_pad((int)$_SESSION['user_id'], 5, '0', STR_PAD_LEFT) ?></small>
                            </div>
                        </div>

                        <div class="user-dropdown-divider"></div>

                        <!-- LIKED CARS BUTTON EXCLUSIVELY INSIDE USER ID -->
                        <a href="<?= $base_url ?>pages/wishlist.php" class="user-dropdown-item item-liked-cars">
                            <span class="drop-icon">❤️</span>
                            <span class="drop-title">Liked Cars</span>
                            <span class="drop-badge" id="navWishlistBadge"><?= $nav_wishlist_count ?></span>
                        </a>

                        <a href="<?= $base_url ?>pages/my_dashboard.php" class="user-dropdown-item">
                            <span class="drop-icon">📊</span>
                            <span class="drop-title">My Dashboard</span>
                        </a>

                        <a href="<?= $base_url ?>pages/profile.php" class="user-dropdown-item">
                            <span class="drop-icon">⚙️</span>
                            <span class="drop-title">Profile &amp; Password</span>
                        </a>

                        <a href="<?= $base_url ?>pages/booking_status.php?tab=inquiries" class="user-dropdown-item">
                            <span class="drop-icon">💬</span>
                            <span class="drop-title">My Inquiries</span>
                        </a>

                        <a href="<?= $base_url ?>pages/booking_status.php?tab=preorders" class="user-dropdown-item">
                            <span class="drop-icon">⚡</span>
                            <span class="drop-title">My Pre-Orders</span>
                        </a>

                        <a href="<?= $base_url ?>pages/booking_status.php?tab=testdrives" class="user-dropdown-item">
                            <span class="drop-icon">🏁</span>
                            <span class="drop-title">VIP Test Drives</span>
                        </a>

                        <div class="user-dropdown-divider"></div>

                        <a href="<?= $base_url ?>pages/logout.php" class="user-dropdown-item item-logout">
                            <span class="drop-icon">🚪</span>
                            <span class="drop-title">Logout</span>
                        </a>
                    </div>
                </div>

                <a href="<?= $base_url ?>pages/logout.php" class="btn-logout">Logout</a>
            <?php else: ?>
                <a href="<?= $base_url ?>pages/login.php" class="login">Login</a>
                <a href="<?= $base_url ?>pages/register.php" class="register">Register</a>
            <?php endif; ?>
        </div>
    </nav>
    <?php endif; ?>
<main class="site-main">