<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

// Enforce login for booking voucher
if (!isset($_SESSION['user_id'])) {
    $redirect_url = 'booking_voucher.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
    header("Location: login.php?redirect=" . urlencode($redirect_url) . "&msg=" . urlencode("Please sign in with your BMW ID to view this official voucher."));
    exit();
}

$type = $_GET['type'] ?? 'preorder';
$ref = trim($_GET['ref'] ?? '');
$current_user_id = (int)$_SESSION['user_id'];
$current_user_email = $_SESSION['email'] ?? '';
$is_admin = (($_SESSION['role'] ?? '') === 'admin');

$booking = null;
$car = null;

if ($type === 'preorder' && !empty($ref)) {
    if ($is_admin) {
        $stmt = $conn->prepare("SELECT p.*, c.series, c.price, c.transmission, c.fuel_type, c.image_url FROM `pre_orders` p LEFT JOIN `cars` c ON p.car_id = c.id WHERE p.bookingRef = ? LIMIT 1");
        $stmt->bind_param("s", $ref);
    } else {
        $stmt = $conn->prepare("SELECT p.*, c.series, c.price, c.transmission, c.fuel_type, c.image_url FROM `pre_orders` p LEFT JOIN `cars` c ON p.car_id = c.id WHERE p.bookingRef = ? AND (p.user_id = ? OR p.email = ?) LIMIT 1");
        $stmt->bind_param("sis", $ref, $current_user_id, $current_user_email);
    }
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} elseif ($type === 'testdrive' && !empty($ref)) {
    $td_id = 0;
    if (preg_match('/(?:BMW-DRV-)?(\d+)/i', $ref, $m)) {
        $td_id = intval($m[1]);
    }
    if ($td_id > 0) {
        if ($is_admin) {
            $stmt = $conn->prepare("SELECT t.*, u.name as clientName, u.email as clientEmail, c.model_name as carModel, c.series, c.price, c.transmission, c.fuel_type, c.image_url FROM `test_drives` t LEFT JOIN `users` u ON t.user_id = u.id LEFT JOIN `cars` c ON t.car_id = c.id WHERE t.id = ? LIMIT 1");
            $stmt->bind_param("i", $td_id);
        } else {
            $stmt = $conn->prepare("SELECT t.*, u.name as clientName, u.email as clientEmail, c.model_name as carModel, c.series, c.price, c.transmission, c.fuel_type, c.image_url FROM `test_drives` t LEFT JOIN `users` u ON t.user_id = u.id LEFT JOIN `cars` c ON t.car_id = c.id WHERE t.id = ? AND t.user_id = ? LIMIT 1");
            $stmt->bind_param("ii", $td_id, $current_user_id);
        }
        $stmt->execute();
        $booking = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
} elseif ($type === 'service' && !empty($ref)) {
    if ($is_admin) {
        $stmt = $conn->prepare("SELECT * FROM `service_bookings` WHERE `booking_ref` = ? LIMIT 1");
        $stmt->bind_param("s", $ref);
    } else {
        $stmt = $conn->prepare("SELECT * FROM `service_bookings` WHERE `booking_ref` = ? AND (`user_id` = ? OR `email` = ?) LIMIT 1");
        $stmt->bind_param("sis", $ref, $current_user_id, $current_user_email);
    }
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$booking) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h2>Voucher Not Found</h2><p>No valid reservation was located matching reference <strong>" . htmlspecialchars($ref) . "</strong>.</p><a href='booking_status.php'>Return to Booking Tracker</a></div>");
}

$title = ($type === 'preorder') ? 'Factory Allocation Certificate' : (($type === 'testdrive') ? 'VIP Track Drive Pass' : 'Service Bay Appointment Voucher');
$booking_id = ($type === 'preorder') ? ($booking['bookingRef']) : (($type === 'testdrive') ? ("BMW-DRV-" . str_pad($booking['id'], 4, '0', STR_PAD_LEFT)) : ($booking['booking_ref']));
$client_name = $booking['fullName'] ?? ($booking['clientName'] ?? 'Valued Customer');
$client_email = $booking['email'] ?? ($booking['clientEmail'] ?? 'N/A');
$client_phone = $booking['phone'] ?? '+91 (Toll Free Concierge)';
$car_model = $booking['carModel'] ?? 'BMW Performance Vehicle';
$status = $booking['status'] ?? 'Confirmed';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMW Motors - <?= htmlspecialchars($title) ?> [<?= htmlspecialchars($booking_id) ?>]</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', Arial, sans-serif; }
        body { background: #f1f5f9; color: #0f172a; padding: 30px 15px; }
        .voucher-container {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
            border: 2px solid #e2e8f0;
            overflow: hidden;
            position: relative;
        }
        .voucher-top-bar {
            background: #090e1a;
            color: #ffffff;
            padding: 24px 35px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid #0879d1;
        }
        .voucher-brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .voucher-brand img { width: 50px; height: 50px; object-fit: contain; }
        .voucher-brand h2 { font-size: 22px; font-weight: 800; letter-spacing: -0.5px; }
        .voucher-brand h2 span { color: #38bdf8; }
        .voucher-meta-right { text-align: right; }
        .voucher-meta-right .doc-tag { font-size: 10px; font-weight: 800; letter-spacing: 1.5px; text-transform: uppercase; color: #94a3b8; }
        .voucher-meta-right .ref-code { font-size: 18px; font-weight: 800; color: #38bdf8; font-family: monospace; margin-top: 3px; }
        
        .voucher-body { padding: 35px; position: relative; }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 80px;
            font-weight: 900;
            color: rgba(8, 121, 209, 0.03);
            pointer-events: none;
            white-space: nowrap;
            text-transform: uppercase;
        }
        .voucher-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 800;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
            margin-bottom: 25px;
        }
        .grid-2col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }
        .box-section {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
        }
        .box-section h4 {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            margin-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 6px;
        }
        .detail-line {
            display: flex;
            justify-content: space-between;
            font-size: 13.5px;
            margin-bottom: 8px;
        }
        .detail-line span { color: #64748b; }
        .detail-line strong { color: #0f172a; }
        
        .security-footer {
            border-top: 2px dashed #cbd5e1;
            padding-top: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }
        .barcode {
            font-family: monospace;
            letter-spacing: 4px;
            font-weight: 800;
            background: #f1f5f9;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
        }
        .stamp-box {
            text-align: right;
            font-size: 12px;
            color: #64748b;
        }
        .stamp-box strong { color: #0879d1; font-size: 13px; }

        .print-actions-bar {
            max-width: 820px;
            margin: 20px auto 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-print {
            background: #0879d1;
            color: #ffffff;
            border: none;
            padding: 10px 24px;
            font-size: 14px;
            font-weight: 700;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-print:hover { background: #005fa8; }
        .btn-back {
            color: #64748b;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        @media print {
            body { background: #fff; padding: 0; }
            .voucher-container { box-shadow: none; border: 1px solid #cbd5e1; max-width: 100%; border-radius: 0; }
            .print-actions-bar { display: none; }
        }
    </style>
</head>
<body>

    <div class="print-actions-bar">
        <a href="booking_status.php" class="btn-back">&larr; Back to Booking Tracker</a>
        <button onclick="window.print()" class="btn-print">🖨️ Print / Save as PDF</button>
    </div>

    <div class="voucher-container">
        <!-- TOP BRAND BAR -->
        <div class="voucher-top-bar">
            <div class="voucher-brand">
                <img src="../assets/images/BMWLOGO.png" alt="BMW Logo" onerror="this.src='../images/BMWLOGO.png'">
                <div>
                    <h2><span>BMW</span> MOTORS</h2>
                    <span style="font-size: 10px; color: #94a3b8; letter-spacing: 1px; font-weight: 700;">OFFICIAL CONCIERGE NETWORK</span>
                </div>
            </div>
            <div class="voucher-meta-right">
                <div class="doc-tag"><?= htmlspecialchars($title) ?></div>
                <div class="ref-code"><?= htmlspecialchars($booking_id) ?></div>
            </div>
        </div>

        <div class="voucher-body">
            <div class="watermark">BMW OFFICIAL</div>

            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">
                        <?= htmlspecialchars($title) ?>
                    </h1>
                    <p style="font-size: 13px; color: #64748b;">
                        Authorized reservation record issued by BMW Executive Experience Division.
                    </p>
                </div>
                <span class="voucher-status-pill">
                    ● Status: <?= htmlspecialchars(ucfirst($status)) ?>
                </span>
            </div>

            <div class="grid-2col" style="margin-top: 25px;">
                <!-- CLIENT PARTICULARS -->
                <div class="box-section">
                    <h4>Customer Information</h4>
                    <div class="detail-line">
                        <span>Full Name:</span>
                        <strong><?= htmlspecialchars($client_name) ?></strong>
                    </div>
                    <div class="detail-line">
                        <span>Email Address:</span>
                        <strong><?= htmlspecialchars($client_email) ?></strong>
                    </div>
                    <div class="detail-line">
                        <span>Contact Phone:</span>
                        <strong><?= htmlspecialchars($client_phone) ?></strong>
                    </div>
                    <div class="detail-line">
                        <span>Client Tier:</span>
                        <strong style="color: #0879d1;"><?= htmlspecialchars($booking['allocationTier'] ?? 'BMW VIP Client') ?></strong>
                    </div>
                </div>

                <!-- VEHICLE DETAILS -->
                <div class="box-section">
                    <h4>Vehicle Allocation Specs</h4>
                    <div class="detail-line">
                        <span>Vehicle Model:</span>
                        <strong><?= htmlspecialchars($car_model) ?></strong>
                    </div>
                    <?php if (isset($booking['colorPreference'])): ?>
                        <div class="detail-line">
                            <span>Exterior Color:</span>
                            <strong><?= htmlspecialchars($booking['colorPreference']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (isset($booking['city'])): ?>
                        <div class="detail-line">
                            <span>Delivery Hub:</span>
                            <strong><?= htmlspecialchars($booking['city']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (isset($booking['booking_date'])): ?>
                        <div class="detail-line">
                            <span>Scheduled Date:</span>
                            <strong style="color: #0879d1;"><?= date('l, M d, Y', strtotime($booking['booking_date'])) ?><?= !empty($booking['booking_time']) ? ' at ' . htmlspecialchars($booking['booking_time']) : '' ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (isset($booking['service_type'])): ?>
                        <div class="detail-line">
                            <span>Service Package:</span>
                            <strong><?= htmlspecialchars($booking['service_type']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (isset($booking['service_date'])): ?>
                        <div class="detail-line">
                            <span>Appointment Date:</span>
                            <strong style="color: #0879d1;"><?= date('l, M d, Y', strtotime($booking['service_date'])) ?><?= !empty($booking['service_time']) ? ' at ' . htmlspecialchars($booking['service_time']) : '' ?></strong>
                        </div>
                    <?php endif; ?>
                    <div class="detail-line">
                        <span>Date of Issuance:</span>
                        <strong><?= date('M d, Y') ?></strong>
                    </div>
                </div>
            </div>

            <!-- INSTRUCTIONS & CONCIERGE -->
            <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 16px 20px; margin-bottom: 25px;">
                <h5 style="color: #1e40af; font-size: 13px; font-weight: 800; margin-bottom: 4px;">
                    Important Owner Instructions & Verification
                </h5>
                <p style="font-size: 12.5px; color: #1e3a8a; line-height: 1.5;">
                    Please present this physical or digital pass along with a government-issued photo ID upon arrival at the authorized BMW Experience Center. Your dedicated Concierge Officer will verify your allocation ref <strong><?= htmlspecialchars($booking_id) ?></strong>.
                </p>
            </div>

            <!-- SECURITY FOOTER -->
            <div class="security-footer">
                <div>
                    <div class="barcode">|||| |||||| | ||||||| | ||||| <?= htmlspecialchars($booking_id) ?></div>
                    <small style="color: #94a3b8; font-size: 10px; display: block; margin-top: 4px;">
                        Encrypted SHA-256 Digital Verification Stamp
                    </small>
                </div>
                <div class="stamp-box">
                    <strong>Bayerische Motoren Werke AG</strong><br>
                    <span>VIP Concierge: 1800 102 2269</span><br>
                    <small style="color: #94a3b8;">Printed: <?= date('Y-m-d H:i') ?></small>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
