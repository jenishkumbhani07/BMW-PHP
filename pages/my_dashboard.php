<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=my_dashboard.php&msg=" . urlencode("Please sign in to view your BMW ID Dashboard."));
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$user_name = $_SESSION['fullName'] ?? 'Valued Driver';
$user_email = $_SESSION['email'] ?? '';

include '../includes/header.php';

// Fetch User Statistics (prepared statements)
$st_w = $conn->prepare("SELECT COUNT(*) as c FROM `wishlist` WHERE `user_id` = ?");
$st_w->bind_param("i", $user_id);
$st_w->execute();
$wishlist_cnt = $st_w->get_result()->fetch_assoc()['c'] ?? 0;
$st_w->close();

$st_po = $conn->prepare("SELECT COUNT(*) as c FROM `pre_orders` WHERE `user_id` = ? OR `email` = ?");
$st_po->bind_param("is", $user_id, $user_email);
$st_po->execute();
$preorder_cnt = $st_po->get_result()->fetch_assoc()['c'] ?? 0;
$st_po->close();

$st_td = $conn->prepare("SELECT COUNT(*) as c FROM `test_drives` WHERE `user_id` = ?");
$st_td->bind_param("i", $user_id);
$st_td->execute();
$testdrive_cnt = $st_td->get_result()->fetch_assoc()['c'] ?? 0;
$st_td->close();

$st_srv = $conn->prepare("SELECT COUNT(*) as c FROM `service_bookings` WHERE `user_id` = ? OR `email` = ?");
$st_srv->bind_param("is", $user_id, $user_email);
$st_srv->execute();
$service_cnt = $st_srv->get_result()->fetch_assoc()['c'] ?? 0;
$st_srv->close();

$st_rev = $conn->prepare("SELECT COUNT(*) as c FROM `reviews` WHERE `user_id` = ? OR `reviewer_email` = ?");
$st_rev->bind_param("is", $user_id, $user_email);
$st_rev->execute();
$reviews_cnt = $st_rev->get_result()->fetch_assoc()['c'] ?? 0;
$st_rev->close();

// Fetch Recent Saved Cars
$st_rw = $conn->prepare("SELECT c.* FROM `wishlist` w JOIN `cars` c ON w.car_id = c.id WHERE w.user_id = ? ORDER BY w.id DESC LIMIT 3");
$st_rw->bind_param("i", $user_id);
$st_rw->execute();
$recent_wishlist = $st_rw->get_result();

// Fetch Recent Bookings
$st_rpo = $conn->prepare("SELECT * FROM `pre_orders` WHERE `user_id` = ? OR `email` = ? ORDER BY id DESC LIMIT 3");
$st_rpo->bind_param("is", $user_id, $user_email);
$st_rpo->execute();
$recent_preorders = $st_rpo->get_result();

$st_rtd = $conn->prepare("SELECT t.*, c.model_name FROM `test_drives` t LEFT JOIN `cars` c ON t.car_id = c.id WHERE t.user_id = ? ORDER BY t.id DESC LIMIT 3");
$st_rtd->bind_param("i", $user_id);
$st_rtd->execute();
$recent_drives = $st_rtd->get_result();
?>

<div class="user-dash-hero">
    <div class="user-dash-container">
        <div class="user-dash-profile-meta">
            <div class="user-dash-avatar">
                <?= strtoupper(substr($user_name, 0, 2)) ?>
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <h1 style="color: #fff; font-size: 28px; font-weight: 800; margin: 0;">
                        Welcome, <?= htmlspecialchars($user_name) ?>
                    </h1>
                    <span class="vip-member-badge">⚡ BMW Executive Member</span>
                </div>
                <p style="color: #94a3b8; font-size: 14px; margin-top: 4px;">
                    Connected: <strong><?= htmlspecialchars($user_email) ?></strong> &bull; Portal ID: #BMW-ID-<?= str_pad($user_id, 5, '0', STR_PAD_LEFT) ?>
                </p>
            </div>
        </div>
        <div class="user-dash-hero-actions">
            <a href="wishlist.php" class="btn-primary-bmw" style="background: #dc2626 !important; border-color: #dc2626 !important; color: #fff !important; box-shadow: 0 4px 14px rgba(220, 38, 38, 0.4);">
                ❤️ Liked Cars (<?= $wishlist_cnt ?>)
            </a>
            <a href="booking_status.php" class="btn-primary-bmw" style="background:#fff !important; color:#0f172a !important;">
                🔍 Track All Bookings
            </a>
            <a href="profile.php" class="btn-outline-bmw" style="border-color: rgba(255,255,255,0.4); color: #fff;">
                ⚙️ Profile & Password
            </a>
            <a href="logout.php" class="btn-outline-bmw" style="border-color: rgba(255,255,255,0.4); color: #fff;">
                Sign Out
            </a>
        </div>
    </div>
</div>

<div class="page-wrapper" style="max-width: 1250px; margin: 35px auto 70px; padding: 0 25px;">

    <!-- KPI STATISTICS GRID -->
    <div class="kpi-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 35px;">
        <a href="wishlist.php" class="kpi-card">
            <div class="kpi-icon icon-red">❤️</div>
            <div class="kpi-info">
                <h3><?= $wishlist_cnt ?></h3>
                <p>Saved in Garage</p>
            </div>
        </a>

        <a href="booking_status.php?tab=preorders" class="kpi-card">
            <div class="kpi-icon icon-amber">⚡</div>
            <div class="kpi-info">
                <h3><?= $preorder_cnt ?></h3>
                <p>Factory Pre-Orders</p>
            </div>
        </a>

        <a href="booking_status.php?tab=testdrives" class="kpi-card">
            <div class="kpi-icon icon-blue">🏁</div>
            <div class="kpi-info">
                <h3><?= $testdrive_cnt ?></h3>
                <p>VIP Test Drives</p>
            </div>
        </a>

        <a href="booking_status.php?tab=services" class="kpi-card">
            <div class="kpi-icon icon-emerald">🔧</div>
            <div class="kpi-info">
                <h3><?= $service_cnt ?></h3>
                <p>Service Appointments</p>
            </div>
        </a>
    </div>

    <!-- MAIN DASHBOARD CONTENT COLUMNS -->
    <div class="user-dash-layout">
        <!-- LEFT COLUMN: ACTIVE ALLOCATIONS -->
        <div class="user-dash-main">
            <div class="admin-card">
                <div class="admin-card-head">
                    <h3><span>⚡</span> My Vehicle Allocations & Orders</h3>
                    <a href="booking_status.php?tab=preorders" style="color:var(--bmw-blue); font-weight:700; font-size:13px; text-decoration:none;">View All &rarr;</a>
                </div>
                <div style="padding: 20px;">
                    <?php if ($recent_preorders && $recent_preorders->num_rows > 0): ?>
                        <div style="display:flex; flex-direction:column; gap:15px;">
                            <?php while($ord = $recent_preorders->fetch_assoc()): ?>
                                <div class="user-order-item">
                                    <div>
                                        <span class="ref-pill"><?= htmlspecialchars($ord['bookingRef']) ?></span>
                                        <h4 style="margin: 6px 0 2px; font-size: 16px; color: #0f172a; font-weight: 800;">
                                            <?= htmlspecialchars($ord['carModel']) ?>
                                        </h4>
                                        <small style="color: #64748b;">
                                            Hub: <?= htmlspecialchars($ord['city']) ?> &bull; Tier: <?= htmlspecialchars($ord['allocationTier']) ?>
                                        </small>
                                    </div>
                                    <div style="text-align: right;">
                                        <span class="status-pill status-<?= strtolower($ord['status']) ?>">
                                            <span class="status-dot"></span> <?= htmlspecialchars($ord['status']) ?>
                                        </span>
                                        <div style="margin-top: 8px;">
                                            <a href="booking_voucher.php?type=preorder&ref=<?= urlencode($ord['bookingRef']) ?>" target="_blank" style="font-size: 12px; color: var(--bmw-blue); font-weight: 700; text-decoration: none;">
                                                📄 Print Voucher
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align:center; padding: 30px 10px; color:#64748b;">
                            <p>You have no active vehicle allocations yet.</p>
                            <a href="pre_order.php" class="btn-primary-bmw" style="margin-top:10px;">Reserve a BMW &rarr;</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RECENT SAVED CARS -->
            <div class="admin-card">
                <div class="admin-card-head">
                    <h3><span>❤️</span> Saved in My Garage (<?= $wishlist_cnt ?>)</h3>
                    <a href="wishlist.php" style="color:var(--bmw-blue); font-weight:700; font-size:13px; text-decoration:none;">Go to Garage &rarr;</a>
                </div>
                <div style="padding: 20px;">
                    <?php if ($recent_wishlist && $recent_wishlist->num_rows > 0): ?>
                        <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                            <?php while($car = $recent_wishlist->fetch_assoc()): ?>
                                <div style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #fff;">
                                    <img src="<?= htmlspecialchars(resolveCarImageUrl($car['image_url'], $base_url)) ?>" style="width: 100%; height: 120px; object-fit: cover;" onerror="this.src='<?= $base_url ?>assets/images/BMW4sedan.jpg'">
                                    <div style="padding: 10px;">
                                        <strong style="font-size: 13px; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($car['model_name']) ?></strong>
                                        <small style="color: #64748b;"><?= formatPriceInLakhCrore($car['price']) ?></small>
                                        <div style="margin-top: 8px; display: flex; gap: 5px;">
                                            <a href="pre_order.php?model=<?= urlencode($car['model_name']) ?>" class="btn-sm-action" style="background:var(--bmw-blue); color:#fff; flex:1; text-align:center; font-size:11px;">Reserve</a>
                                            <a href="compare.php?car1=<?= $car['id'] ?>" class="btn-sm-action btn-blue-outline" style="font-size:11px;">Compare</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align:center; padding: 25px 10px; color:#64748b;">
                            <p>No vehicles bookmarked yet. Heart any BMW to save for quick access.</p>
                            <a href="view_cars.php" class="btn-outline-bmw" style="margin-top:8px;">Browse Models</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: QUICK SHORTCUTS & VIP CONCIERGE -->
        <div class="user-dash-side">
            <div class="admin-card">
                <div class="admin-card-head">
                    <h3><span>⚡</span> Quick Owner Actions</h3>
                </div>
                <div style="padding: 18px; display: flex; flex-direction: column; gap: 10px;">
                    <a href="compare.php" class="quick-action-link">
                        <span>⚖️</span> Compare BMW Models
                    </a>
                    <a href="finance_calculator.php" class="quick-action-link">
                        <span>💰</span> BMW EMI & Finance Calculator
                    </a>
                    <a href="service_booking.php" class="quick-action-link">
                        <span>🔧</span> Schedule Maintenance Appointment
                    </a>
                    <a href="reviews.php#writeReviewForm" class="quick-action-link">
                        <span>⭐</span> Write an Owner Review
                    </a>
                    <a href="test_drive.php" class="quick-action-link">
                        <span>🏁</span> Book VIP Track Session
                    </a>
                </div>
            </div>

            <div class="admin-card" style="background: linear-gradient(135deg, #090e1a, #1e293b); color: #fff;">
                <div style="padding: 24px;">
                    <div style="font-size: 28px; margin-bottom: 8px;">💎</div>
                    <h3 style="font-size: 18px; font-weight: 800; color: #fff; margin-bottom: 8px;">
                        VIP Concierge Line
                    </h3>
                    <p style="color: #94a3b8; font-size: 13px; line-height: 1.5; margin-bottom: 16px;">
                        Need personalized bespoke allocation or private delivery? Your dedicated concierge executive is on call.
                    </p>
                    <div style="border-top: 1px solid rgba(255,255,255,0.1); padding-top: 12px; font-size: 13px;">
                        📞 <strong>1800 102 2269</strong> (Toll Free)<br>
                        ✉️ <strong>concierge@bmw-motors.com</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include '../includes/footer.php'; ?>
