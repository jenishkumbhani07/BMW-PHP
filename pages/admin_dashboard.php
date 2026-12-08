<?php
require_once '../config/db.php';
include '../includes/header.php';

// Protect Admin Route
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<div class='page-wrapper'><div class='alert-box alert-danger'>Access Denied. Administrator credentials required. <a href='login.php'>Login here</a>.</div></div>";
    include '../includes/footer.php';
    exit();
}

// Fetch KPI Metrics
$total_cars = $conn->query("SELECT COUNT(*) as cnt FROM `cars`")->fetch_assoc()['cnt'] ?? 0;
$total_orders = $conn->query("SELECT COUNT(*) as cnt FROM `pre_orders`")->fetch_assoc()['cnt'] ?? 0;
$pending_orders = $conn->query("SELECT COUNT(*) as cnt FROM `pre_orders` WHERE `status` = 'Pending'")->fetch_assoc()['cnt'] ?? 0;
$confirmed_orders = $conn->query("SELECT COUNT(*) as cnt FROM `pre_orders` WHERE `status` = 'Confirmed'")->fetch_assoc()['cnt'] ?? 0;
$delivered_orders = $conn->query("SELECT COUNT(*) as cnt FROM `pre_orders` WHERE `status` IN ('Delivered', 'Completed')")->fetch_assoc()['cnt'] ?? 0;
$cancelled_orders = $conn->query("SELECT COUNT(*) as cnt FROM `pre_orders` WHERE `status` = 'Cancelled'")->fetch_assoc()['cnt'] ?? 0;

$total_drives = $conn->query("SELECT COUNT(*) as cnt FROM `test_drives`")->fetch_assoc()['cnt'] ?? 0;
$pending_drives = $conn->query("SELECT COUNT(*) as cnt FROM `test_drives` WHERE `status` = 'pending'")->fetch_assoc()['cnt'] ?? 0;
$total_inquiries = $conn->query("SELECT COUNT(*) as cnt FROM `contacts`")->fetch_assoc()['cnt'] ?? 0;
$total_users = $conn->query("SELECT COUNT(*) as cnt FROM `users`")->fetch_assoc()['cnt'] ?? 0;
$total_wishlist = $conn->query("SELECT COUNT(*) as cnt FROM `wishlist`")->fetch_assoc()['cnt'] ?? 0;
$total_services = $conn->query("SELECT COUNT(*) as cnt FROM `service_bookings`")->fetch_assoc()['cnt'] ?? 0;

// Review statistics
$rev_stats = $conn->query("SELECT COUNT(*) as cnt, AVG(rating) as avg_r FROM `reviews` WHERE `status` = 'approved'")->fetch_assoc();
$total_reviews = (int)($rev_stats['cnt'] ?? 0);
$avg_rating = round(floatval($rev_stats['avg_r'] ?? 5.0), 1);

// Pipeline Revenue Estimate
$pipeline_query = $conn->query("SELECT SUM(c.price) as rev FROM `pre_orders` p LEFT JOIN `cars` c ON (p.car_id = c.id OR p.carModel = c.model_name) WHERE p.status != 'Cancelled'")->fetch_assoc();
$pipeline_val = floatval($pipeline_query['rev'] ?? 0);
if ($pipeline_val <= 0 && $total_orders > 0) {
    // estimate ₹ 95,00,000 average if cars were not explicitly foreign-keyed
    $pipeline_val = $total_orders * 9500000;
}

// Series Distribution
$series_res = $conn->query("SELECT series, COUNT(*) as cnt FROM `cars` GROUP BY series ORDER BY cnt DESC");
$series_stats = [];
while ($sr = $series_res->fetch_assoc()) {
    $series_stats[] = $sr;
}

// Most Wishlisted Cars (Top 4)
$top_wishlist = $conn->query("SELECT c.id, c.model_name, c.series, c.price, c.image_url, COUNT(w.id) as wish_cnt 
                              FROM `cars` c 
                              LEFT JOIN `wishlist` w ON c.id = w.car_id 
                              GROUP BY c.id, c.model_name, c.series, c.price, c.image_url 
                              ORDER BY wish_cnt DESC, c.price DESC 
                              LIMIT 4");

// Fetch Recent Pre-Orders (5 latest)
$recent_orders = $conn->query("SELECT * FROM `pre_orders` ORDER BY id DESC LIMIT 5");

// Fetch Recent Test Drives (5 latest)
$recent_drives = $conn->query("SELECT t.*, u.name as clientName, u.email as clientEmail, c.model_name as carModel FROM `test_drives` t LEFT JOIN `users` u ON t.user_id = u.id LEFT JOIN `cars` c ON t.car_id = c.id ORDER BY t.id DESC LIMIT 5");

// Fetch current home page latest featured car
$current_latest_car = $conn->query("SELECT * FROM `cars` WHERE `is_latest` = 1 LIMIT 1")->fetch_assoc();
if (!$current_latest_car) {
    $current_latest_car = $conn->query("SELECT * FROM `cars` ORDER BY id DESC LIMIT 1")->fetch_assoc();
}
// Fetch all catalog cars for selector
$all_catalog_cars = $conn->query("SELECT id, model_name, series, price, image_url, is_latest FROM `cars` ORDER BY model_name ASC");
$toast_msg = $_GET['toast'] ?? '';
?>

<div class="admin-page-container">
    <!-- ADMIN HEADER -->
    <div class="admin-header-row">
        <div class="admin-header-title">
            <span class="section-tag">Executive Operations Console</span>
            <h2>BMW Master Management & Analytics Portal</h2>
            <p>
                Live authority center for vehicle inventory, client pre-order allocations, VIP track sessions, and concierge communications.
            </p>
        </div>
        <div class="admin-header-actions">
            <a href="add_car.php" class="btn-primary-bmw">+ Add New Model</a>
            <a href="admin_profile.php" class="btn-outline-bmw" style="border-color:#38bdf8; color:#0284c7; background:#f0f9ff;">🔑 Admin Profile & Password</a>
            <a href="compare.php" class="btn-outline-bmw" target="_blank">⚖️ Spec Comparison</a>
            <a href="../index.php" class="btn-primary-bmw" style="background:#ffffff !important; color:#0f172a !important; border:1px solid #cbd5e1 !important; box-shadow:none !important;" target="_blank">🌐 Live Showroom &rarr;</a>
        </div>
    </div>

    <!-- PRIMARY KPI CARDS GRID -->
    <div class="kpi-grid">
        <a href="view_cars.php" class="kpi-card">
            <div class="kpi-icon icon-blue">🚗</div>
            <div class="kpi-info">
                <h3><?= $total_cars ?></h3>
                <p>Fleet Models</p>
            </div>
        </a>

        <a href="admin_orders.php" class="kpi-card">
            <div class="kpi-icon icon-amber">⚡</div>
            <div class="kpi-info">
                <h3><?= $total_orders ?></h3>
                <p>Pre-Orders (<?= $pending_orders ?> Pending)</p>
            </div>
        </a>

        <a href="admin_test_drives.php" class="kpi-card">
            <div class="kpi-icon icon-emerald">🏁</div>
            <div class="kpi-info">
                <h3><?= $total_drives ?></h3>
                <p>Test Drives (<?= $pending_drives ?> Pending)</p>
            </div>
        </a>

        <a href="admin_reviews.php" class="kpi-card">
            <div class="kpi-icon icon-amber" style="background:#fef3c7; color:#d97706;">⭐</div>
            <div class="kpi-info">
                <h3><?= $avg_rating ?> ★</h3>
                <p><?= $total_reviews ?> Owner Reviews</p>
            </div>
        </a>

        <a href="admin_users.php" class="kpi-card">
            <div class="kpi-icon icon-red">👥</div>
            <div class="kpi-info">
                <h3><?= $total_users ?></h3>
                <p>BMW ID Accounts</p>
            </div>
        </a>
    </div>

    <?php if(!empty($toast_msg)): ?>
        <div class="alert-box alert-success" style="margin-bottom: 24px; font-weight: 700; font-size: 14.5px;">
            <?= htmlspecialchars($toast_msg) ?>
        </div>
    <?php endif; ?>

    <!-- HOME PAGE LATEST CAR SPOTLIGHT MANAGER -->
    <div class="admin-card" style="margin-bottom: 30px; border: 1.5px solid #0879d1; box-shadow: 0 8px 30px rgba(8, 121, 209, 0.15); overflow: hidden;">
        <div class="admin-card-head" style="background: linear-gradient(90deg, #0f172a, #1e293b); color: #fff; padding: 18px 24px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 22px;">⚡</span>
                <div>
                    <h3 style="color: #fff; font-size: 16px; margin: 0; font-weight: 800;">Home Page "Latest Car" Spotlight Manager</h3>
                    <small style="color: #94a3b8; font-size: 12px;">Select which vehicle from the catalog is featured as the Official Latest Car on the Home Page</small>
                </div>
            </div>
            <a href="../index.php#latest-spotlight" target="_blank" class="btn-sm-action" style="background: rgba(255,255,255,0.12); color: #fff; border: 1px solid rgba(255,255,255,0.25); text-decoration: none;">
                👁️ View Live on Home Page &rarr;
            </a>
        </div>
        <div style="padding: 24px; background: #ffffff;">
            <div style="display: grid; grid-template-columns: 1fr 1.4fr; gap: 30px; align-items: center;">
                <!-- CURRENTLY FEATURED CAR -->
                <div style="display: flex; gap: 18px; align-items: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px;">
                    <?php if ($current_latest_car): ?>
                        <img src="<?= htmlspecialchars(resolveCarImageUrl($current_latest_car['image_url'], $base_url)) ?>" style="width: 130px; height: 85px; object-fit: cover; border-radius: 8px; border: 1px solid #cbd5e1;" onerror="this.src='../assets/images/BMW4sedan.jpg'">
                        <div>
                            <span style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; font-size: 10.5px; font-weight: 800; padding: 2px 8px; border-radius: 12px; text-transform: uppercase;">
                                ⭐ Current Live Spotlight
                            </span>
                            <h4 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 6px 0 2px;">
                                <?= htmlspecialchars($current_latest_car['model_name']) ?>
                            </h4>
                            <div style="font-size: 12.5px; color: #64748b; font-weight: 600;">
                                <?= htmlspecialchars($current_latest_car['series']) ?> &bull; <strong style="color: #0879d1;"><?= formatPriceInLakhCrore($current_latest_car['price']) ?></strong>
                            </div>
                        </div>
                    <?php else: ?>
                        <p style="color: #64748b; margin: 0;">No vehicle currently selected.</p>
                    <?php endif; ?>
                </div>

                <!-- SELECTOR FORM -->
                <div>
                    <form action="set_latest_car.php" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="redirect" value="admin_dashboard.php">
                        <label style="font-size: 13px; font-weight: 700; color: #334155;">
                            Switch Home Page Latest Car:
                        </label>
                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <select name="car_id" class="form-control-bmw" style="flex: 1; min-width: 250px; font-weight: 600; padding: 10px 14px; border: 1.5px solid #cbd5e1;" required>
                                <?php if ($all_catalog_cars && $all_catalog_cars->num_rows > 0): ?>
                                    <?php while($c = $all_catalog_cars->fetch_assoc()): ?>
                                        <option value="<?= $c['id'] ?>" <?= ($current_latest_car && $c['id'] == $current_latest_car['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c['model_name']) ?> (<?= htmlspecialchars($c['series']) ?>) - <?= formatPriceInLakhCrore($c['price']) ?><?= ($c['is_latest'] == 1 ? ' [⭐ CURRENT ACTIVE]' : '') ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                            <button type="submit" class="btn-primary-bmw" style="padding: 10px 22px; font-weight: 700; white-space: nowrap;">
                                ⚡ Change Latest Car
                            </button>
                        </div>
                        <small style="color: #64748b; font-size: 12px;">
                            Selecting a car here instantly updates the top Hero Showcase on the public Home Page.
                        </small>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- ADVANCED EXECUTIVE STATISTICS METRICS -->
    <div class="stats-overview-grid" style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 20px; margin-bottom: 35px;">
        <!-- REVENUE PIPELINE CARD -->
        <div class="stat-banner-card">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 1.2px; font-weight: 800; color: #94a3b8;">
                        Total Vehicle Allocation Pipeline
                    </span>
                    <h2 style="font-size: 32px; font-weight: 800; color: #fff; margin: 8px 0 4px;">
                        <?= formatPriceInLakhCrore($pipeline_val) ?>
                    </h2>
                    <p style="color: #cbd5e1; font-size: 13px; margin: 0;">
                        Aggregated value across <strong><?= $total_orders ?></strong> active factory production reservations.
                    </p>
                </div>
                <div style="font-size: 36px; background: rgba(255,255,255,0.1); padding: 12px; border-radius: 12px;">
                    💳
                </div>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-top: 20px; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.15);">
                <div style="display: flex; gap: 20px;">
                    <div>
                        <small style="color: #94a3b8; font-size: 11px; display: block;">Confirmed Pipeline</small>
                        <strong style="color: #86efac; font-size: 14px;"><?= $confirmed_orders ?> Units</strong>
                    </div>
                    <div>
                        <small style="color: #94a3b8; font-size: 11px; display: block;">Pending Review</small>
                        <strong style="color: #fde047; font-size: 14px;"><?= $pending_orders ?> Units</strong>
                    </div>
                    <div>
                        <small style="color: #94a3b8; font-size: 11px; display: block;">Delivered</small>
                        <strong style="color: #93c5fd; font-size: 14px;"><?= $delivered_orders ?> Units</strong>
                    </div>
                </div>
                <a href="admin_finance.php" style="display: inline-flex; align-items: center; gap: 6px; background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.3); color: #fff; padding: 6px 14px; border-radius: 8px; text-decoration: none; font-size: 12px; font-weight: 700; transition: background 0.2s;">
                    💼 BMW Finance Portal &rarr;
                </a>
            </div>
        </div>

        <!-- WISHLIST & ENGAGEMENT METRICS -->
        <div class="admin-card" style="margin-bottom: 0;">
            <div class="admin-card-head">
                <h3><span>❤️</span> Garage & Engagement</h3>
            </div>
            <div style="padding: 20px;">
                <div style="font-size: 28px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">
                    <?= $total_wishlist ?> Saves
                </div>
                <p style="font-size: 12px; color: #64748b; line-height: 1.4; margin-bottom: 15px;">
                    Vehicles currently bookmarked by drivers in their private Saved Garages.
                </p>
                <div style="border-top: 1px solid #e2e8f0; padding-top: 12px;">
                    <div style="display:flex; justify-content:space-between; font-size: 12px; color:#475569; margin-bottom: 6px;">
                        <span>Inquiries Pipeline</span>
                        <strong><?= $total_inquiries ?> leads</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size: 12px; color:#475569;">
                        <span>Service Appointments</span>
                        <strong><?= $total_services ?> booked</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- CONVERSION RATE SUMMARY -->
        <div class="admin-card" style="margin-bottom: 0;">
            <div class="admin-card-head">
                <h3><span>🎯</span> Allocation Fulfillment</h3>
            </div>
            <div style="padding: 20px;">
                <?php 
                    $conversion_rate = $total_orders > 0 ? round((($confirmed_orders + $delivered_orders) / $total_orders) * 100) : 0;
                ?>
                <div style="font-size: 28px; font-weight: 800; color: #16a34a; margin-bottom: 4px;">
                    <?= $conversion_rate ?>%
                </div>
                <p style="font-size: 12px; color: #64748b; line-height: 1.4; margin-bottom: 12px;">
                    Ratio of confirmed or fulfilled allocations vs total reservations placed.
                </p>
                <div class="bar-track" style="margin-top: 8px;">
                    <div class="bar-fill" style="width: <?= $conversion_rate ?>%; background: #16a34a;"></div>
                </div>
                <div style="margin-top: 10px; font-size: 11px; color: #94a3b8;">
                    Cancelled rate: <?= $total_orders > 0 ? round(($cancelled_orders / $total_orders) * 100) : 0 ?>%
                </div>
            </div>
        </div>
    </div>

    <!-- VISUAL DISTRIBUTION CHARTS ROW -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 35px;">
        <!-- SERIES FLEET BREAKDOWN -->
        <div class="admin-card" style="margin-bottom: 0;">
            <div class="admin-card-head">
                <h3><span>🚗</span> Fleet Series Breakdown</h3>
                <span style="font-size: 12px; color: #64748b;"><?= $total_cars ?> Inventory Units</span>
            </div>
            <div style="padding: 22px;">
                <?php foreach ($series_stats as $s): ?>
                    <?php 
                        $pct = $total_cars > 0 ? round(($s['cnt'] / $total_cars) * 100) : 0;
                    ?>
                    <div style="margin-bottom: 14px;">
                        <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 4px;">
                            <span><?= htmlspecialchars($s['series']) ?></span>
                            <span><?= $s['cnt'] ?> models (<?= $pct ?>%)</span>
                        </div>
                        <div class="bar-track" style="height: 7px;">
                            <div class="bar-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- TOP MOST WISHLISTED VEHICLES -->
        <div class="admin-card" style="margin-bottom: 0;">
            <div class="admin-card-head">
                <h3><span>🔥</span> Most Wishlisted BMW Flagships</h3>
                <a href="view_cars.php" style="color:var(--bmw-blue); font-size:12px; font-weight:700; text-decoration:none;">View Fleet &rarr;</a>
            </div>
            <div style="padding: 15px 20px;">
                <?php if ($top_wishlist && $top_wishlist->num_rows > 0): ?>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php while($tw = $top_wishlist->fetch_assoc()): ?>
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <img src="<?= htmlspecialchars(resolveCarImageUrl($tw['image_url'], $base_url)) ?>" style="width: 50px; height: 36px; object-fit: cover; border-radius: 6px;" onerror="this.src='<?= $base_url ?>assets/images/BMW4sedan.jpg'">
                                    <div>
                                        <div style="font-size: 13.5px; font-weight: 800; color: #0f172a;"><?= htmlspecialchars($tw['model_name']) ?></div>
                                        <small style="color: #64748b; font-size: 11px;"><?= htmlspecialchars($tw['series']) ?> &bull; <?= formatPriceInLakhCrore($tw['price']) ?></small>
                                    </div>
                                </div>
                                <span class="ref-pill" style="color: #dc2626; background: #fef2f2; border-color: #fecaca; font-size: 12px;">
                                    ❤️ <?= (int)$tw['wish_cnt'] ?> Saves
                                </span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; color: #64748b; padding: 25px;">No saved vehicles data yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- RECENT PRE-ORDERS -->
    <div class="admin-card">
        <div class="admin-card-head">
            <h3><span>⚡</span> Recent Factory Pre-Order Allocations</h3>
            <a href="admin_orders.php" style="color: var(--bmw-blue); font-weight: 700; text-decoration: none; font-size: 13px;">View All Pre-Orders &rarr;</a>
        </div>
        <div class="admin-table-container">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>Booking Ref</th>
                        <th>Client Details</th>
                        <th>Vehicle Model</th>
                        <th>Color Preference</th>
                        <th>Delivery Hub</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>
                        <?php while($order = $recent_orders->fetch_assoc()): ?>
                            <?php 
                                $st = $order['status'];
                                $badge_class = 'status-pending';
                                if ($st === 'Confirmed') $badge_class = 'status-confirmed';
                                elseif ($st === 'Completed' || $st === 'Delivered') $badge_class = 'status-delivered';
                                elseif ($st === 'Cancelled') $badge_class = 'status-cancelled';
                                $initials = strtoupper(substr($order['fullName'], 0, 2));
                            ?>
                            <tr>
                                <td><span class="ref-pill"><?= htmlspecialchars($order['bookingRef']) ?></span></td>
                                <td>
                                    <div class="client-meta">
                                        <div class="client-avatar"><?= $initials ?></div>
                                        <div>
                                            <div class="client-name"><?= htmlspecialchars($order['fullName']) ?></div>
                                            <div class="client-contact-sub">📞 <?= htmlspecialchars($order['phone']) ?></div>
                                            <div class="client-contact-sub">✉️ <?= htmlspecialchars($order['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="vehicle-meta">
                                        <div class="vehicle-meta-title"><?= htmlspecialchars($order['carModel']) ?></div>
                                        <span class="vehicle-meta-tag"><?= htmlspecialchars($order['allocationTier']) ?></span>
                                    </div>
                                </td>
                                <td><small style="font-weight: 600; color: #475569;"><?= htmlspecialchars($order['colorPreference']) ?></small></td>
                                <td><small style="font-weight: 600; color: #475569;"><?= htmlspecialchars($order['city']) ?></small></td>
                                <td>
                                    <span class="status-pill <?= $badge_class ?>">
                                        <span class="status-dot"></span>
                                        <?= htmlspecialchars($st) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex; gap:6px;">
                                        <a href="admin_orders.php" class="action-btn-pill action-btn-edit">Manage</a>
                                        <a href="booking_voucher.php?type=preorder&ref=<?= urlencode($order['bookingRef']) ?>" target="_blank" class="action-btn-pill" style="background:#f1f5f9; color:#334155;">📄 Pass</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align: center; color: var(--bmw-text-muted); padding: 35px;">No pre-orders recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RECENT TEST DRIVES -->
    <div class="admin-card">
        <div class="admin-card-head">
            <h3><span>🏁</span> Recent VIP Test Drive Reservations</h3>
            <a href="admin_test_drives.php" style="color: var(--bmw-blue); font-weight: 700; text-decoration: none; font-size: 13px;">View All Test Drives &rarr;</a>
        </div>
        <div class="admin-table-container">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Client Details</th>
                        <th>Vehicle Model</th>
                        <th>Requested Date & Slot</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_drives && $recent_drives->num_rows > 0): ?>
                        <?php while($drive = $recent_drives->fetch_assoc()): ?>
                            <?php 
                                $dst = strtolower($drive['status'] ?? 'pending');
                                $badge_class = 'status-pending';
                                if ($dst === 'approved') $badge_class = 'status-confirmed';
                                elseif ($dst === 'completed') $badge_class = 'status-completed';
                                elseif ($dst === 'cancelled') $badge_class = 'status-cancelled';
                                $cName = $drive['clientName'] ?? 'Client';
                                $initials = strtoupper(substr($cName, 0, 2));
                                $drvRef = "BMW-DRV-" . str_pad($drive['id'], 4, '0', STR_PAD_LEFT);
                            ?>
                            <tr>
                                <td><span class="ref-pill"><?= $drvRef ?></span></td>
                                <td>
                                    <div class="client-meta">
                                        <div class="client-avatar" style="background: linear-gradient(135deg, #10b981, #059669);"><?= $initials ?></div>
                                        <div>
                                            <div class="client-name"><?= htmlspecialchars($cName) ?></div>
                                            <div class="client-contact-sub">✉️ <?= htmlspecialchars($drive['clientEmail'] ?? 'N/A') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="vehicle-meta">
                                        <div class="vehicle-meta-title"><?= htmlspecialchars($drive['carModel'] ?? 'Vehicle #' . $drive['car_id']) ?></div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--bmw-dark);"><?= htmlspecialchars($drive['booking_date']) ?></div>
                                    <?php if (!empty($drive['booking_time'])): ?>
                                        <small style="color: #0879d1; font-weight: 700;">🕒 <?= htmlspecialchars($drive['booking_time']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-pill <?= $badge_class ?>">
                                        <span class="status-dot"></span>
                                        <?= htmlspecialchars(ucfirst($dst)) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex; gap:6px;">
                                        <a href="admin_test_drives.php" class="action-btn-pill action-btn-edit">Manage</a>
                                        <a href="booking_voucher.php?type=testdrive&ref=<?= $drvRef ?>" target="_blank" class="action-btn-pill" style="background:#f1f5f9; color:#334155;">📄 Pass</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align: center; color: var(--bmw-text-muted); padding: 35px;">No test drive reservations yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
