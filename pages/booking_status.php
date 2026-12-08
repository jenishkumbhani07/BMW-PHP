<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

// Enforce login for booking tracker
if (!isset($_SESSION['user_id'])) {
    $redirect_url = 'booking_status.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
    header("Location: login.php?redirect=" . urlencode($redirect_url) . "&msg=" . urlencode("Please sign in with your BMW ID to track your bookings and applications."));
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$user_email = $_SESSION['email'] ?? '';
include '../includes/header.php';

$search_query = trim($_GET['ref'] ?? '');
$active_tab = $_GET['tab'] ?? 'preorders';
$action_msg = '';

// Handle Cancellation (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_type']) && isset($_POST['cancel_id'])) {
    $cancel_type = $_POST['cancel_type'];
    $cancel_id = intval($_POST['cancel_id']);

    if (!verify_csrf_token()) {
        $action_msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } elseif ($cancel_type === 'preorder') {
        $stmt = $conn->prepare("UPDATE `pre_orders` SET `status` = 'Cancelled' WHERE `id` = ? AND (`user_id` = ? OR `email` = ?)");
        $stmt->bind_param("iis", $cancel_id, $user_id, $user_email);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $action_msg = "<div class='alert-box alert-success'>Pre-Order reservation #$cancel_id has been successfully cancelled.</div>";
        }
        $stmt->close();
    } elseif ($cancel_type === 'testdrive') {
        $stmt = $conn->prepare("UPDATE `test_drives` SET `status` = 'cancelled' WHERE `id` = ? AND `user_id` = ? AND `status` = 'pending'");
        $stmt->bind_param("ii", $cancel_id, $user_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $action_msg = "<div class='alert-box alert-success'>VIP Test Drive appointment #$cancel_id has been cancelled.</div>";
        }
        $stmt->close();
    } elseif ($cancel_type === 'service') {
        $stmt = $conn->prepare("UPDATE `service_bookings` SET `status` = 'Cancelled' WHERE `id` = ? AND (`user_id` = ? OR `email` = ?)");
        $stmt->bind_param("iis", $cancel_id, $user_id, $user_email);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $action_msg = "<div class='alert-box alert-success'>Service booking #$cancel_id has been cancelled.</div>";
        }
        $stmt->close();
    }
}

// Data fetch containers
$searched_preorder = null;
$searched_testdrive = null;
$searched_service = null;
$searched_inquiry = null;

// User bookings
$my_preorders = [];
$my_testdrives = [];
$my_services = [];
$my_inquiries = [];

$is_admin = (($_SESSION['role'] ?? '') === 'admin');

if (!empty($search_query)) {
    // 1. Search in pre_orders (enforcing ownership unless admin)
    if ($is_admin) {
        $s_po = $conn->prepare("SELECT p.*, c.image_url, c.price FROM `pre_orders` p LEFT JOIN `cars` c ON p.car_id = c.id WHERE p.bookingRef = ? OR p.email = ? OR p.phone = ? LIMIT 1");
        $s_po->bind_param("sss", $search_query, $search_query, $search_query);
    } else {
        $s_po = $conn->prepare("SELECT p.*, c.image_url, c.price FROM `pre_orders` p LEFT JOIN `cars` c ON p.car_id = c.id WHERE (p.bookingRef = ? OR p.email = ? OR p.phone = ?) AND (p.user_id = ? OR p.email = ?) LIMIT 1");
        $s_po->bind_param("sssis", $search_query, $search_query, $search_query, $user_id, $user_email);
    }
    $s_po->execute();
    $searched_preorder = $s_po->get_result()->fetch_assoc();
    $s_po->close();

    // 2. Search in test drives (enforcing ownership unless admin)
    $td_id = 0;
    if (preg_match('/(?:BMW-DRV-)(\d+)/i', $search_query, $m)) {
        $td_id = intval($m[1]);
    } elseif (is_numeric($search_query)) {
        $td_id = intval($search_query);
    }
    if ($td_id > 0) {
        if ($is_admin) {
            $s_td = $conn->prepare("SELECT t.*, u.name as clientName, u.email as clientEmail, c.model_name as carModel, c.series, c.image_url FROM `test_drives` t LEFT JOIN `users` u ON t.user_id = u.id LEFT JOIN `cars` c ON t.car_id = c.id WHERE t.id = ? LIMIT 1");
            $s_td->bind_param("i", $td_id);
        } else {
            $s_td = $conn->prepare("SELECT t.*, u.name as clientName, u.email as clientEmail, c.model_name as carModel, c.series, c.image_url FROM `test_drives` t LEFT JOIN `users` u ON t.user_id = u.id LEFT JOIN `cars` c ON t.car_id = c.id WHERE t.id = ? AND t.user_id = ? LIMIT 1");
            $s_td->bind_param("ii", $td_id, $user_id);
        }
        $s_td->execute();
        $searched_testdrive = $s_td->get_result()->fetch_assoc();
        $s_td->close();
    }

    // 3. Search in service_bookings (enforcing ownership unless admin)
    if ($is_admin) {
        $s_srv = $conn->prepare("SELECT * FROM `service_bookings` WHERE `booking_ref` = ? OR `email` = ? OR `phone` = ? LIMIT 1");
        $s_srv->bind_param("sss", $search_query, $search_query, $search_query);
    } else {
        $s_srv = $conn->prepare("SELECT * FROM `service_bookings` WHERE (`booking_ref` = ? OR `email` = ? OR `phone` = ?) AND (`user_id` = ? OR `email` = ?) LIMIT 1");
        $s_srv->bind_param("sssis", $search_query, $search_query, $search_query, $user_id, $user_email);
    }
    $s_srv->execute();
    $searched_service = $s_srv->get_result()->fetch_assoc();
    $s_srv->close();

    // 4. Search in contacts / inquiries (enforcing ownership unless admin)
    $inq_id = 0;
    if (preg_match('/(?:#?INQ-)(\d+)/i', $search_query, $m)) {
        $inq_id = intval($m[1]);
    } elseif (is_numeric($search_query)) {
        $inq_id = intval($search_query);
    }
    if ($is_admin) {
        $s_inq = $conn->prepare("SELECT * FROM `contacts` WHERE `id` = ? OR `email` = ? OR `phone` = ? ORDER BY id DESC LIMIT 1");
        $s_inq->bind_param("iss", $inq_id, $search_query, $search_query);
    } else {
        $s_inq = $conn->prepare("SELECT * FROM `contacts` WHERE (`id` = ? OR `email` = ? OR `phone` = ?) AND (`user_id` = ? OR `email` = ?) ORDER BY id DESC LIMIT 1");
        $s_inq->bind_param("issis", $inq_id, $search_query, $search_query, $user_id, $user_email);
    }
    $s_inq->execute();
    $searched_inquiry = $s_inq->get_result()->fetch_assoc();
    $s_inq->close();
}

if ($user_id > 0 || !empty($user_email)) {
    // Fetch user's preorders
    $q_po = $conn->prepare("SELECT p.*, c.image_url, c.price FROM `pre_orders` p LEFT JOIN `cars` c ON p.car_id = c.id WHERE p.user_id = ? OR p.email = ? ORDER BY p.id DESC");
    $q_po->bind_param("is", $user_id, $user_email);
    $q_po->execute();
    $res = $q_po->get_result();
    while($r = $res->fetch_assoc()) $my_preorders[] = $r;
    $q_po->close();

    // Fetch user's test drives
    $q_td = $conn->prepare("SELECT t.*, c.model_name as carModel, c.series, c.image_url FROM `test_drives` t LEFT JOIN `cars` c ON t.car_id = c.id WHERE t.user_id = ? ORDER BY t.id DESC");
    $q_td->bind_param("i", $user_id);
    $q_td->execute();
    $res = $q_td->get_result();
    while($r = $res->fetch_assoc()) $my_testdrives[] = $r;
    $q_td->close();

    // Fetch user's service bookings
    $q_srv = $conn->prepare("SELECT * FROM `service_bookings` WHERE user_id = ? OR email = ? ORDER BY id DESC");
    $q_srv->bind_param("is", $user_id, $user_email);
    $q_srv->execute();
    $res = $q_srv->get_result();
    while($r = $res->fetch_assoc()) $my_services[] = $r;
    $q_srv->close();

    // Fetch user's inquiries
    $q_inq = $conn->prepare("SELECT * FROM `contacts` WHERE `user_id` = ? OR `email` = ? ORDER BY `id` DESC");
    $q_inq->bind_param("is", $user_id, $user_email);
    $q_inq->execute();
    $res = $q_inq->get_result();
    while($r = $res->fetch_assoc()) $my_inquiries[] = $r;
    $q_inq->close();
}

function getPreOrderStepProgress($status) {
    switch (strtolower($status)) {
        case 'pending': return 1;
        case 'confirmed': return 2;
        case 'in transit':
        case 'allocated': return 3;
        case 'delivered':
        case 'completed': return 4;
        case 'cancelled': return -1;
        default: return 1;
    }
}

function getTestDriveStepProgress($status) {
    switch (strtolower($status)) {
        case 'pending': return 1;
        case 'approved': return 2;
        case 'completed': return 3;
        case 'cancelled': return -1;
        default: return 1;
    }
}
?>

<div class="tracker-hero-banner">
    <div class="tracker-hero-container">
        <span class="section-tag" style="background:rgba(255,255,255,0.15); color:#fff; border:1px solid rgba(255,255,255,0.3);">
            Concierge Real-Time Tracker
        </span>
        <h1 style="color: #fff; font-size: 36px; font-weight: 800; margin-top: 10px; letter-spacing: -0.5px;">
            BMW Reservation & Booking Status
        </h1>
        <p style="color: #cbd5e1; font-size: 15px; max-width: 650px; margin: 8px auto 0;">
            Follow your factory production slot, test drive track session, or scheduled maintenance in real time.
        </p>

        <!-- SEARCH LOOKUP BOX -->
        <form method="GET" action="booking_status.php" class="tracker-search-form">
            <input type="text" name="ref" placeholder="Enter Ref (BMW-ORD-..., BMW-DRV-..., BMW-SRV-..., #INQ-...) or Email" value="<?= htmlspecialchars($search_query) ?>" required>
            <button type="submit">Track Status &rarr;</button>
        </form>
    </div>
</div>

<div class="page-wrapper" style="max-width: 1250px; margin: 40px auto 80px; padding: 0 25px;">

    <?= $action_msg ?>

    <!-- IF SEARCH RESULT FOUND -->
    <?php if (!empty($search_query)): ?>
        <div style="margin-bottom: 40px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="font-size: 22px; font-weight: 800; color: #0f172a;">Search Lookup Result for "<?= htmlspecialchars($search_query) ?>"</h2>
                <a href="booking_status.php" style="color: var(--bmw-blue); font-weight: 700; font-size: 13px; text-decoration: none;">✕ Clear Search</a>
            </div>

            <?php if (!$searched_preorder && !$searched_testdrive && !$searched_service && !$searched_inquiry): ?>
                <div class="alert-box alert-warning">
                    No reservations matching reference or contact <strong>"<?= htmlspecialchars($search_query) ?>"</strong> were found. Please verify your reference ID or email address.
                </div>
            <?php endif; ?>

            <?php if ($searched_preorder): ?>
                <?php 
                    $po = $searched_preorder;
                    $step = getPreOrderStepProgress($po['status']);
                ?>
                <div class="booking-tracker-card">
                    <div class="booking-tracker-header">
                        <div>
                            <span class="ref-pill" style="font-size: 14px;"><?= htmlspecialchars($po['bookingRef']) ?></span>
                            <span style="display: inline-block; margin-left: 10px; font-size: 12px; font-weight: 700; color: #64748b;">
                                Priority Factory Pre-Order
                            </span>
                        </div>
                        <div>
                            <span class="status-pill status-<?= strtolower($po['status']) ?>">
                                <span class="status-dot"></span> <?= htmlspecialchars($po['status']) ?>
                            </span>
                        </div>
                    </div>

                    <!-- STEPPER PIPELINE -->
                    <?php if ($step === -1): ?>
                        <div class="alert-box alert-danger" style="margin: 20px 0;">
                            ⚠️ This pre-order allocation has been marked as <strong>Cancelled</strong>. Contact your BMW Concierge at 1800 102 2269 for re-allocation.
                        </div>
                    <?php else: ?>
                        <div class="stepper-timeline">
                            <div class="step-node <?= $step >= 1 ? 'completed active' : '' ?>">
                                <div class="step-circle"><?= $step > 1 ? '✓' : '1' ?></div>
                                <div class="step-label">Allocation Reserved</div>
                                <div class="step-date"><?= date('M d, Y', strtotime($po['created_at'])) ?></div>
                            </div>
                            <div class="step-line <?= $step >= 2 ? 'filled' : '' ?>"></div>
                            <div class="step-node <?= $step >= 2 ? ($step > 2 ? 'completed' : 'active') : '' ?>">
                                <div class="step-circle"><?= $step > 2 ? '✓' : '2' ?></div>
                                <div class="step-label">Confirmed by Concierge</div>
                                <div class="step-date"><?= $step >= 2 ? 'Approved' : 'Pending' ?></div>
                            </div>
                            <div class="step-line <?= $step >= 3 ? 'filled' : '' ?>"></div>
                            <div class="step-node <?= $step >= 3 ? ($step > 3 ? 'completed' : 'active') : '' ?>">
                                <div class="step-circle"><?= $step > 3 ? '✓' : '3' ?></div>
                                <div class="step-label">Vehicle In Transit</div>
                                <div class="step-date"><?= $step >= 3 ? 'Dispatched' : 'Queued' ?></div>
                            </div>
                            <div class="step-line <?= $step >= 4 ? 'filled' : '' ?>"></div>
                            <div class="step-node <?= $step >= 4 ? 'completed active' : '' ?>">
                                <div class="step-circle"><?= $step >= 4 ? '✓' : '4' ?></div>
                                <div class="step-label">Delivered & Key Handover</div>
                                <div class="step-date"><?= $step >= 4 ? 'Delivered' : 'Delivery Hub' ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="tracker-details-grid">
                        <div class="tracker-spec-item">
                            <small>Vehicle Model</small>
                            <strong><?= htmlspecialchars($po['carModel']) ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Color Preference</small>
                            <strong><?= htmlspecialchars($po['colorPreference']) ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Delivery Hub / City</small>
                            <strong><?= htmlspecialchars($po['city']) ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Allocation Tier</small>
                            <strong><?= htmlspecialchars($po['allocationTier']) ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Client Name</small>
                            <strong><?= htmlspecialchars($po['fullName']) ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Contact Email & Phone</small>
                            <span><?= htmlspecialchars($po['email']) ?> &bull; <?= htmlspecialchars($po['phone']) ?></span>
                        </div>
                    </div>

                    <div class="tracker-card-actions">
                        <a href="booking_voucher.php?type=preorder&ref=<?= urlencode($po['bookingRef']) ?>" class="btn-primary-bmw" target="_blank">
                            📄 Print Official Booking Pass
                        </a>
                        <a href="finance_calculator.php?model=<?= urlencode($po['carModel']) ?>" class="btn-outline-bmw">
                            💰 Calculate Financing EMI
                        </a>
                        <?php if (in_array(strtolower($po['status']), ['pending', 'confirmed'])): ?>
                            <form method="POST" action="booking_status.php?ref=<?= urlencode($search_query) ?>" style="display:inline;" onsubmit="return confirm('Are you sure you wish to cancel this pre-order?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="cancel_type" value="preorder">
                                <input type="hidden" name="cancel_id" value="<?= (int)$po['id'] ?>">
                                <button type="submit" class="btn-outline-danger" style="cursor:pointer;">
                                    ✕ Cancel Allocation
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($searched_testdrive): ?>
                <?php 
                    $td = $searched_testdrive;
                    $step = getTestDriveStepProgress($td['status']);
                    $ref = "BMW-DRV-" . str_pad($td['id'], 4, '0', STR_PAD_LEFT);
                ?>
                <div class="booking-tracker-card" style="margin-top: 25px;">
                    <div class="booking-tracker-header">
                        <div>
                            <span class="ref-pill" style="font-size: 14px;"><?= $ref ?></span>
                            <span style="display: inline-block; margin-left: 10px; font-size: 12px; font-weight: 700; color: #64748b;">
                                VIP Test Drive Track Session
                            </span>
                        </div>
                        <div>
                            <span class="status-pill status-<?= strtolower($td['status']) ?>">
                                <span class="status-dot"></span> <?= ucfirst($td['status']) ?>
                            </span>
                        </div>
                    </div>

                    <!-- STEPPER -->
                    <?php if ($step === -1): ?>
                        <div class="alert-box alert-danger" style="margin: 20px 0;">
                            ⚠️ This test drive session has been cancelled.
                        </div>
                    <?php else: ?>
                        <div class="stepper-timeline" style="max-width: 700px; margin: 30px auto;">
                            <div class="step-node <?= $step >= 1 ? 'completed active' : '' ?>">
                                <div class="step-circle"><?= $step > 1 ? '✓' : '1' ?></div>
                                <div class="step-label">Request Received</div>
                            </div>
                            <div class="step-line <?= $step >= 2 ? 'filled' : '' ?>"></div>
                            <div class="step-node <?= $step >= 2 ? ($step > 2 ? 'completed' : 'active') : '' ?>">
                                <div class="step-circle"><?= $step > 2 ? '✓' : '2' ?></div>
                                <div class="step-label">Time Slot Approved</div>
                            </div>
                            <div class="step-line <?= $step >= 3 ? 'filled' : '' ?>"></div>
                            <div class="step-node <?= $step >= 3 ? 'completed active' : '' ?>">
                                <div class="step-circle"><?= $step >= 3 ? '✓' : '3' ?></div>
                                <div class="step-label">Track Drive Completed</div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="tracker-details-grid">
                        <div class="tracker-spec-item">
                            <small>Vehicle Model</small>
                            <strong><?= htmlspecialchars($td['carModel']) ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Drive Date &amp; Time</small>
                            <strong><?= date('l, M d, Y', strtotime($td['booking_date'])) ?><?= !empty($td['booking_time']) ? ' &bull; ' . htmlspecialchars($td['booking_time']) : '' ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Driver Name</small>
                            <strong><?= htmlspecialchars($td['clientName'] ?? 'VIP Guest') ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Contact Email</small>
                            <span><?= htmlspecialchars($td['clientEmail'] ?? '') ?></span>
                        </div>
                    </div>

                    <div class="tracker-card-actions">
                        <a href="booking_voucher.php?type=testdrive&ref=<?= $ref ?>" class="btn-primary-bmw" target="_blank">
                            📄 Print VIP Driver Pass
                        </a>
                        <?php if (strtolower($td['status']) === 'pending'): ?>
                            <form method="POST" action="booking_status.php?ref=<?= urlencode($search_query) ?>" style="display:inline;" onsubmit="return confirm('Cancel this test drive appointment?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="cancel_type" value="testdrive">
                                <input type="hidden" name="cancel_id" value="<?= (int)$td['id'] ?>">
                                <button type="submit" class="btn-outline-danger" style="cursor:pointer;">
                                    ✕ Cancel Appointment
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($searched_service): ?>
                <?php 
                    $srv = $searched_service;
                    $badge_class = 'status-pending';
                    if ($srv['status'] === 'Confirmed') $badge_class = 'status-confirmed';
                    elseif ($srv['status'] === 'Completed') $badge_class = 'status-completed';
                    elseif ($srv['status'] === 'Cancelled') $badge_class = 'status-cancelled';
                ?>
                <div class="booking-tracker-card" style="margin-top: 25px;">
                    <div class="booking-tracker-header">
                        <div>
                            <span class="ref-pill" style="font-size: 14px;"><?= htmlspecialchars($srv['booking_ref']) ?></span>
                            <span style="display: inline-block; margin-left: 10px; font-size: 12px; font-weight: 700; color: #64748b;">
                                Certified Service Bay Reservation
                            </span>
                        </div>
                        <div>
                            <span class="status-pill <?= $badge_class ?>">
                                <span class="status-dot"></span> <?= htmlspecialchars($srv['status']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="tracker-details-grid">
                        <div class="tracker-spec-item">
                            <small>Vehicle Model</small>
                            <strong><?= htmlspecialchars($srv['carModel']) ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Service Category</small>
                            <strong><?= htmlspecialchars($srv['service_type']) ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Appointment Date &amp; Time</small>
                            <strong style="color: var(--bmw-blue);"><?= date('l, M d, Y', strtotime($srv['service_date'])) ?><?= !empty($srv['service_time']) ? ' &bull; ' . htmlspecialchars($srv['service_time']) : '' ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Client Name</small>
                            <strong><?= htmlspecialchars($srv['fullName']) ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Workshop Hub</small>
                            <strong><?= htmlspecialchars($srv['center_city']) ?></strong>
                        </div>
                        <div class="tracker-spec-item">
                            <small>Contact Phone</small>
                            <span><?= htmlspecialchars($srv['phone']) ?></span>
                        </div>
                    </div>

                    <div class="tracker-card-actions">
                        <a href="booking_voucher.php?type=service&ref=<?= urlencode($srv['booking_ref']) ?>" class="btn-primary-bmw" target="_blank">
                            📄 Print Service Bay Voucher
                        </a>
                        <?php if ($srv['status'] === 'Pending' || $srv['status'] === 'Confirmed'): ?>
                            <form method="POST" action="booking_status.php?ref=<?= urlencode($search_query) ?>" style="display:inline;" onsubmit="return confirm('Cancel this service appointment?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="cancel_type" value="service">
                                <input type="hidden" name="cancel_id" value="<?= (int)$srv['id'] ?>">
                                <button type="submit" class="btn-outline-danger" style="cursor:pointer;">
                                    ✕ Cancel Appointment
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($searched_inquiry): ?>
                <?php
                    $inq = $searched_inquiry;
                    $inq_st = $inq['reply_status'] ?? 'Pending';
                    $inq_badge = 'status-pending';
                    if ($inq_st === 'Replied') $inq_badge = 'status-confirmed';
                    elseif ($inq_st === 'Closed') $inq_badge = 'status-cancelled';
                ?>
                <div class="booking-tracker-card" style="margin-top: 25px;">
                    <div class="booking-tracker-header">
                        <div>
                            <span class="ref-pill" style="font-size: 14px;">#INQ-<?= (int)$inq['id'] ?></span>
                            <span style="display: inline-block; margin-left: 10px; font-size: 12px; font-weight: 700; color: #64748b;">
                                Concierge Inquiry &bull; <?= htmlspecialchars($inq['inquiryType'] ?? 'General') ?>
                            </span>
                        </div>
                        <div>
                            <span class="status-pill <?= $inq_badge ?>">
                                <span class="status-dot"></span> <?= htmlspecialchars($inq_st === 'Pending' ? 'Pending Review' : $inq_st) ?>
                            </span>
                        </div>
                    </div>

                    <div class="tracker-details-grid">
                        <div class="tracker-spec-item">
                            <small>Client Name</small>
                            <strong><?= htmlspecialchars($inq['fullName']) ?></strong>
                        </div>
                        <?php if (!empty($inq['car_model'])): ?>
                        <div class="tracker-spec-item">
                            <small>Interested Vehicle</small>
                            <strong><?= htmlspecialchars($inq['car_model']) ?></strong>
                        </div>
                        <?php endif; ?>
                        <div class="tracker-spec-item">
                            <small>Submitted Date</small>
                            <strong><?= date('M d, Y h:i A', strtotime($inq['created_at'])) ?></strong>
                        </div>
                    </div>

                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; margin-top: 12px; font-size: 13.5px; color: #334155;">
                        <small style="display:block; font-weight:700; color:#64748b; margin-bottom:4px;">YOUR INQUIRY MESSAGE</small>
                        <?= nl2br(htmlspecialchars($inq['message'])) ?>
                    </div>

                    <?php if (!empty($inq['reply_message'])): ?>
                        <div style="background: #f0fdf4; border-left: 4px solid #16a34a; border-radius: 0 8px 8px 0; padding: 14px 16px; margin-top: 12px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                                <strong style="color:#166534; font-size:13px;">BMW Concierge Reply (<?= htmlspecialchars($inq['replied_by'] ?? 'Advisor') ?>)</strong>
                                <?php if (!empty($inq['reply_date'])): ?>
                                    <small style="color:#64748b; font-size:11px;"><?= date('M d, Y h:i A', strtotime($inq['reply_date'])) ?></small>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($inq['reply_subject'])): ?>
                                <div style="font-size:13px; font-weight:700; color:#0f172a; margin-bottom:4px;">Subject: <?= htmlspecialchars($inq['reply_subject']) ?></div>
                            <?php endif; ?>
                            <div style="color:#1f2937; font-size:13px; line-height:1.5;"><?= nl2br(htmlspecialchars($inq['reply_message'])) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- LOGGED-IN CUSTOMER HUB -->
    <?php if ($user_id > 0): ?>
        <div class="customer-hub-section">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                <div>
                    <span class="section-tag">Owner Management Console</span>
                    <h2 style="font-size: 26px; font-weight: 800; color: #0f172a; margin-top: 5px;">My Active BMW Bookings</h2>
                    <p style="color: #64748b; font-size: 14px;">All reservations associated with your BMW ID (<?= htmlspecialchars($user_email) ?>).</p>
                </div>
                <div>
                    <a href="pre_order.php" class="btn-primary-bmw">+ New Vehicle Pre-Order</a>
                </div>
            </div>

            <!-- TABS -->
            <div class="tracker-tabs-bar">
                <a href="booking_status.php?tab=preorders" class="tracker-tab <?= ($active_tab === 'preorders') ? 'active' : '' ?>">
                    ⚡ Factory Pre-Orders (<?= count($my_preorders) ?>)
                </a>
                <a href="booking_status.php?tab=testdrives" class="tracker-tab <?= ($active_tab === 'testdrives') ? 'active' : '' ?>">
                    🏁 VIP Test Drives (<?= count($my_testdrives) ?>)
                </a>
                <a href="booking_status.php?tab=services" class="tracker-tab <?= ($active_tab === 'services') ? 'active' : '' ?>">
                    🔧 Service Bookings (<?= count($my_services) ?>)
                </a>
                <a href="booking_status.php?tab=inquiries" class="tracker-tab <?= ($active_tab === 'inquiries') ? 'active' : '' ?>">
                    💬 My Inquiries (<?= count($my_inquiries) ?>)
                </a>
            </div>

            <!-- TAB 1: PRE-ORDERS -->
            <?php if ($active_tab === 'preorders'): ?>
                <?php if (!empty($my_preorders)): ?>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <?php foreach ($my_preorders as $po): ?>
                            <?php $step = getPreOrderStepProgress($po['status']); ?>
                            <div class="booking-tracker-card">
                                <div class="booking-tracker-header">
                                    <div>
                                        <span class="ref-pill"><?= htmlspecialchars($po['bookingRef']) ?></span>
                                        <strong style="margin-left: 12px; font-size: 16px; color: #0f172a;"><?= htmlspecialchars($po['carModel']) ?></strong>
                                    </div>
                                    <div>
                                        <span class="status-pill status-<?= strtolower($po['status']) ?>">
                                            <span class="status-dot"></span> <?= htmlspecialchars($po['status']) ?>
                                        </span>
                                    </div>
                                </div>

                                <?php if ($step !== -1): ?>
                                    <div class="stepper-timeline">
                                        <div class="step-node <?= $step >= 1 ? 'completed active' : '' ?>">
                                            <div class="step-circle"><?= $step > 1 ? '✓' : '1' ?></div>
                                            <div class="step-label">Allocation Reserved</div>
                                            <div class="step-date"><?= date('M d, Y', strtotime($po['created_at'])) ?></div>
                                        </div>
                                        <div class="step-line <?= $step >= 2 ? 'filled' : '' ?>"></div>
                                        <div class="step-node <?= $step >= 2 ? ($step > 2 ? 'completed' : 'active') : '' ?>">
                                            <div class="step-circle"><?= $step > 2 ? '✓' : '2' ?></div>
                                            <div class="step-label">Confirmed by Concierge</div>
                                            <div class="step-date"><?= $step >= 2 ? 'Approved' : 'Pending' ?></div>
                                        </div>
                                        <div class="step-line <?= $step >= 3 ? 'filled' : '' ?>"></div>
                                        <div class="step-node <?= $step >= 3 ? ($step > 3 ? 'completed' : 'active') : '' ?>">
                                            <div class="step-circle"><?= $step > 3 ? '✓' : '3' ?></div>
                                            <div class="step-label">Vehicle In Transit</div>
                                            <div class="step-date"><?= $step >= 3 ? 'Dispatched' : 'Queued' ?></div>
                                        </div>
                                        <div class="step-line <?= $step >= 4 ? 'filled' : '' ?>"></div>
                                        <div class="step-node <?= $step >= 4 ? 'completed active' : '' ?>">
                                            <div class="step-circle"><?= $step >= 4 ? '✓' : '4' ?></div>
                                            <div class="step-label">Delivered</div>
                                            <div class="step-date"><?= $step >= 4 ? 'Completed' : 'Hub' ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="tracker-details-grid">
                                    <div class="tracker-spec-item">
                                        <small>Color Preference</small>
                                        <strong><?= htmlspecialchars($po['colorPreference']) ?></strong>
                                    </div>
                                    <div class="tracker-spec-item">
                                        <small>Delivery Hub</small>
                                        <strong><?= htmlspecialchars($po['city']) ?></strong>
                                    </div>
                                    <div class="tracker-spec-item">
                                        <small>Allocation Tier</small>
                                        <strong><?= htmlspecialchars($po['allocationTier']) ?></strong>
                                    </div>
                                    <div class="tracker-spec-item">
                                        <small>Booking Token (3-Day)</small>
                                        <strong>₹<?= number_format((float)($po['token_amount'] ?? 200000), 0) ?> (<?= htmlspecialchars($po['token_status'] ?? 'Active') ?>)</strong>
                                    </div>
                                    <div class="tracker-spec-item">
                                        <small>Reservation Date</small>
                                        <strong><?= date('M d, Y', strtotime($po['created_at'])) ?></strong>
                                    </div>
                                </div>

                                <div class="tracker-card-actions">
                                    <a href="booking_voucher.php?type=preorder&ref=<?= urlencode($po['bookingRef']) ?>" class="btn-primary-bmw" target="_blank">
                                        📄 Print Official Booking Pass
                                    </a>
                                    <?php if (in_array(strtolower($po['status']), ['pending', 'confirmed'])): ?>
                                        <form method="POST" action="booking_status.php?tab=preorders" style="display:inline;" onsubmit="return confirm('Cancel this pre-order?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="cancel_type" value="preorder">
                                            <input type="hidden" name="cancel_id" value="<?= (int)$po['id'] ?>">
                                            <button type="submit" class="btn-outline-danger" style="cursor:pointer;">
                                                ✕ Cancel Reservation
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-garage-card">
                        <div class="empty-icon-circle">⚡</div>
                        <h3>No Factory Pre-Orders Placed Yet</h3>
                        <p style="color: #64748b; font-size: 14px; margin: 10px 0 20px;">Lock in your priority production build for an exclusive BMW model today.</p>
                        <a href="pre_order.php" class="btn-primary-bmw">Configure Pre-Order Allocation</a>
                    </div>
                <?php endif; ?>

            <!-- TAB 2: TEST DRIVES -->
            <?php elseif ($active_tab === 'testdrives'): ?>
                <?php if (!empty($my_testdrives)): ?>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <?php foreach ($my_testdrives as $td): ?>
                            <?php 
                                $step = getTestDriveStepProgress($td['status']);
                                $ref = "BMW-DRV-" . str_pad($td['id'], 4, '0', STR_PAD_LEFT);
                            ?>
                            <div class="booking-tracker-card">
                                <div class="booking-tracker-header">
                                    <div>
                                        <span class="ref-pill"><?= $ref ?></span>
                                        <strong style="margin-left: 12px; font-size: 16px; color: #0f172a;"><?= htmlspecialchars($td['carModel']) ?></strong>
                                    </div>
                                    <div>
                                        <span class="status-pill status-<?= strtolower($td['status']) ?>">
                                            <span class="status-dot"></span> <?= ucfirst($td['status']) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="tracker-details-grid">
                                    <div class="tracker-spec-item">
                                        <small>Vehicle Family</small>
                                        <strong><?= htmlspecialchars($td['series']) ?></strong>
                                    </div>
                                    <div class="tracker-spec-item">
                                        <small>Reserved Date &amp; Time</small>
                                        <strong style="color: var(--bmw-blue);"><?= date('l, M d, Y', strtotime($td['booking_date'])) ?><?= !empty($td['booking_time']) ? ' &bull; ' . htmlspecialchars($td['booking_time']) : '' ?></strong>
                                    </div>
                                    <div class="tracker-spec-item">
                                        <small>Booking Status</small>
                                        <strong style="text-transform: capitalize;"><?= htmlspecialchars($td['status']) ?></strong>
                                    </div>
                                </div>

                                <div class="tracker-card-actions">
                                    <a href="booking_voucher.php?type=testdrive&ref=<?= $ref ?>" class="btn-primary-bmw" target="_blank">
                                        📄 Print VIP Track Pass
                                    </a>
                                    <?php if (strtolower($td['status']) === 'pending'): ?>
                                        <form method="POST" action="booking_status.php?tab=testdrives" style="display:inline;" onsubmit="return confirm('Cancel this test drive session?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="cancel_type" value="testdrive">
                                            <input type="hidden" name="cancel_id" value="<?= (int)$td['id'] ?>">
                                            <button type="submit" class="btn-outline-danger" style="cursor:pointer;">
                                                ✕ Cancel Reservation
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-garage-card">
                        <div class="empty-icon-circle">🏁</div>
                        <h3>No Test Drive Reservations Scheduled</h3>
                        <p style="color: #64748b; font-size: 14px; margin: 10px 0 20px;">Experience the sheer driving pleasure of BMW with a complimentary VIP track drive.</p>
                        <a href="test_drive.php" class="btn-primary-bmw">Schedule VIP Test Drive</a>
                    </div>
                <?php endif; ?>

            <!-- TAB 3: SERVICES -->
            <?php elseif ($active_tab === 'services'): ?>
                <?php if (!empty($my_services)): ?>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <?php foreach ($my_services as $srv): ?>
                            <div class="booking-tracker-card">
                                <div class="booking-tracker-header">
                                    <div>
                                        <span class="ref-pill"><?= htmlspecialchars($srv['booking_ref']) ?></span>
                                        <strong style="margin-left: 12px; font-size: 16px; color: #0f172a;"><?= htmlspecialchars($srv['service_type']) ?></strong>
                                    </div>
                                    <div>
                                        <span class="status-pill status-<?= strtolower($srv['status']) ?>">
                                            <span class="status-dot"></span> <?= htmlspecialchars($srv['status']) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="tracker-details-grid">
                                    <div class="tracker-spec-item">
                                        <small>Vehicle Model</small>
                                        <strong><?= htmlspecialchars($srv['carModel']) ?></strong>
                                    </div>
                                    <div class="tracker-spec-item">
                                        <small>Service Date &amp; Time</small>
                                        <strong style="color: var(--bmw-blue);"><?= date('l, M d, Y', strtotime($srv['service_date'])) ?><?= !empty($srv['service_time']) ? ' &bull; ' . htmlspecialchars($srv['service_time']) : '' ?></strong>
                                    </div>
                                    <div class="tracker-spec-item">
                                        <small>Authorized BMW Workshop</small>
                                        <strong><?= htmlspecialchars($srv['center_city']) ?> Centre</strong>
                                    </div>
                                </div>

                                <div class="tracker-card-actions">
                                    <a href="booking_voucher.php?type=service&ref=<?= urlencode($srv['booking_ref']) ?>" class="btn-primary-bmw" target="_blank">
                                        📄 Print Service Bay Voucher
                                    </a>
                                    <?php if ($srv['status'] === 'Pending' || $srv['status'] === 'Confirmed'): ?>
                                        <form method="POST" action="booking_status.php?tab=services" style="display:inline;" onsubmit="return confirm('Cancel this service appointment?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="cancel_type" value="service">
                                            <input type="hidden" name="cancel_id" value="<?= (int)$srv['id'] ?>">
                                            <button type="submit" class="btn-outline-danger" style="cursor:pointer;">
                                                ✕ Cancel Appointment
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-garage-card">
                        <div class="empty-icon-circle">🔧</div>
                        <h3>No Maintenance Appointments Scheduled</h3>
                        <p style="color: #64748b; font-size: 14px; margin: 10px 0 20px;">Keep your BMW in pinnacle track condition with authorized BMW Service & Inspection.</p>
                        <a href="service_booking.php" class="btn-primary-bmw">Book Service Bay Appointment</a>
                    </div>
                <?php endif; ?>

            <!-- TAB 4: MY INQUIRIES -->
            <?php elseif ($active_tab === 'inquiries'): ?>
                <?php if (!empty($my_inquiries)): ?>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <?php foreach ($my_inquiries as $inq): ?>
                            <?php
                                $inq_st = $inq['reply_status'] ?? 'Pending';
                                $inq_badge = 'status-pending';
                                if ($inq_st === 'Replied') $inq_badge = 'status-confirmed';
                                elseif ($inq_st === 'Closed') $inq_badge = 'status-cancelled';
                            ?>
                            <div class="booking-tracker-card">
                                <div class="booking-tracker-header">
                                    <div>
                                        <span class="ref-pill">#INQ-<?= (int)$inq['id'] ?></span>
                                        <strong style="margin-left: 12px; font-size: 16px; color: #0f172a;"><?= htmlspecialchars($inq['inquiryType'] ?? 'General Inquiry') ?></strong>
                                    </div>
                                    <div>
                                        <span class="status-pill <?= $inq_badge ?>">
                                            <span class="status-dot"></span> <?= htmlspecialchars($inq_st === 'Pending' ? 'Pending Review' : $inq_st) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="tracker-details-grid">
                                    <div class="tracker-spec-item">
                                        <small>Interested Vehicle</small>
                                        <strong><?= htmlspecialchars(!empty($inq['car_model']) ? $inq['car_model'] : 'General Query') ?></strong>
                                    </div>
                                    <div class="tracker-spec-item">
                                        <small>Submitted On</small>
                                        <strong><?= date('M d, Y h:i A', strtotime($inq['created_at'])) ?></strong>
                                    </div>
                                    <div class="tracker-spec-item">
                                        <small>Concierge Status</small>
                                        <strong><?= htmlspecialchars($inq_st) ?></strong>
                                    </div>
                                </div>

                                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; margin-top: 10px; font-size: 13.5px; color: #334155;">
                                    "<?= nl2br(htmlspecialchars($inq['message'])) ?>"
                                </div>

                                <?php if (!empty($inq['reply_message'])): ?>
                                    <div style="background: #f0fdf4; border-left: 4px solid #16a34a; border-radius: 0 8px 8px 0; padding: 12px 16px; margin-top: 12px;">
                                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                                            <strong style="color:#166534; font-size:12.5px;">BMW Concierge Reply (<?= htmlspecialchars($inq['replied_by'] ?? 'Advisor') ?>)</strong>
                                            <?php if (!empty($inq['reply_date'])): ?>
                                                <small style="color:#64748b; font-size:11px;"><?= date('M d, Y h:i A', strtotime($inq['reply_date'])) ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($inq['reply_subject'])): ?>
                                            <div style="font-size:13px; font-weight:700; color:#0f172a; margin-bottom:4px;">Subject: <?= htmlspecialchars($inq['reply_subject']) ?></div>
                                        <?php endif; ?>
                                        <div style="color:#1f2937; font-size:13px; line-height:1.5;"><?= nl2br(htmlspecialchars($inq['reply_message'])) ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-garage-card">
                        <div class="empty-icon-circle">💬</div>
                        <h3>No Inquiries Submitted Yet</h3>
                        <p style="color: #64748b; font-size: 14px; margin: 10px 0 20px;">Have questions about bespoke builds, pricing, or availability? Reach out to our executive concierge.</p>
                        <a href="contact.php" class="btn-primary-bmw">Submit an Inquiry</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php if (empty($search_query)): ?>
            <!-- GUEST PROMPT -->
            <div class="empty-garage-card">
                <div class="empty-icon-circle">🔍</div>
                <h3 style="font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 8px;">Track by Reference or Sign In</h3>
                <p style="color: #64748b; font-size: 14px; max-width: 500px; margin: 0 auto 20px;">
                    Enter your unique booking reference (e.g. <strong>BMW-ORD-XXXXXX</strong>) in the tracker box above, or sign in to your BMW ID account to view all vehicle allocations and test drive slots in one place.
                </p>
                <div style="display: flex; gap: 12px; justify-content: center;">
                    <a href="login.php" class="btn-primary-bmw">Sign In to BMW ID</a>
                    <a href="register.php" class="btn-outline-bmw">Create BMW ID</a>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
