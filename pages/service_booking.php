<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

// Enforce login for service appointment booking
if (!isset($_SESSION['user_id'])) {
    $redirect_url = 'service_booking.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
    header("Location: login.php?redirect=" . urlencode($redirect_url) . "&msg=" . urlencode("Please sign in with your BMW ID to book an official service appointment."));
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$user_name = $_SESSION['fullName'] ?? $_SESSION['name'] ?? '';
$user_email = $_SESSION['email'] ?? '';

include '../includes/header.php';

$success = '';
$error = '';
$booking_ref = '';

// Fetch all BMW models for selector
$cars_res = $conn->query("SELECT id, model_name FROM `cars` ORDER BY model_name ASC");

$allowed_service_times = ['09:00 AM', '11:00 AM', '01:00 PM', '03:00 PM', '05:00 PM'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $carModel = trim($_POST['carModel'] ?? '');
    $service_type = trim($_POST['service_type'] ?? 'Scheduled Maintenance');
    $service_date = trim($_POST['service_date'] ?? '');
    $service_time = trim($_POST['service_time'] ?? '');
    $center_city = trim($_POST['center_city'] ?? 'Mumbai Flagship Workshop');
    $special_instructions = trim($_POST['special_instructions'] ?? '');

    if (!verify_csrf_token()) {
        $error = "Security verification failed. Please refresh the page and try again.";
    } elseif (empty($fullName) || empty($email) || empty($phone) || empty($carModel) || empty($service_date) || empty($service_time)) {
        $error = "Please provide your contact details, select your BMW vehicle, and choose both an appointment date and preferred time slot.";
    } elseif (!in_array($service_time, $allowed_service_times, true)) {
        $error = "Please select a valid service bay time slot.";
    } else {
        $booking_ref = "BMW-SRV-" . date('Y') . "-" . strtoupper(substr(uniqid(), -5));
        $stmt = $conn->prepare("INSERT INTO `service_bookings` (`user_id`, `booking_ref`, `fullName`, `email`, `phone`, `carModel`, `service_type`, `service_date`, `service_time`, `center_city`, `special_instructions`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
        $stmt->bind_param("issssssssss", $user_id, $booking_ref, $fullName, $email, $phone, $carModel, $service_type, $service_date, $service_time, $center_city, $special_instructions);
        
        if ($stmt->execute()) {
            $success = "Service appointment request submitted for <strong>" . htmlspecialchars($service_date) . " at " . htmlspecialchars($service_time) . "</strong>! Your reference code is <strong>$booking_ref</strong> (Pending workshop confirmation).";
        } else {
            $error = "Failed to reserve service appointment: " . $conn->error;
        }
        $stmt->close();
    }
}
?>

<div class="service-hero-banner">
    <div class="service-hero-container">
        <span class="section-tag" style="background:rgba(255,255,255,0.15); color:#fff; border:1px solid rgba(255,255,255,0.3);">
            Official Service & Maintenance
        </span>
        <h1 style="color: #fff; font-size: 36px; font-weight: 800; margin-top: 10px; letter-spacing: -0.5px;">
            BMW Certified Service Bay Appointment
        </h1>
        <p style="color: #cbd5e1; font-size: 15px; max-width: 650px; margin: 8px auto 0;">
            Maintain sheer driving dynamics with genuine BMW parts, specialized master technicians, and contactless executive valet pickup.
        </p>
    </div>
</div>

<div class="page-wrapper" style="max-width: 900px; margin: 40px auto 80px; padding: 0 25px;">

    <?php if ($success): ?>
        <div class="alert-box alert-success" style="margin-bottom: 25px;">
            <?= $success ?>
            <div style="margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="booking_voucher.php?type=service&ref=<?= urlencode($booking_ref) ?>" class="btn-primary-bmw" target="_blank">
                    📄 Print Service Bay Voucher
                </a>
                <a href="booking_status.php?ref=<?= urlencode($booking_ref) ?>" class="btn-outline-bmw">
                    🔍 Track Booking Status
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert-box alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="form-card" style="box-shadow: 0 10px 40px rgba(0,0,0,0.06);">
        <div style="border-bottom: 1px solid #e2e8f0; padding-bottom: 18px; margin-bottom: 25px;">
            <h2 style="font-size: 22px; font-weight: 800; color: #0f172a;">Reserve Authorized Service Slot</h2>
            <p style="color: #64748b; font-size: 14px; margin-top: 4px;">Select your service requirements and preferred BMW workshop center.</p>
        </div>

        <form method="POST" action="service_booking.php">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label>Owner Full Name *</label>
                    <input type="text" name="fullName" class="form-control-bmw" required placeholder="John Doe" value="<?= htmlspecialchars($user_name) ?>">
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" class="form-control-bmw" required placeholder="name@example.com" value="<?= htmlspecialchars($user_email) ?>">
                </div>

                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="text" name="phone" class="form-control-bmw" required placeholder="+91 98765 43210">
                </div>

                <div class="form-group">
                    <label>Your BMW Vehicle Model *</label>
                    <select name="carModel" class="form-control-bmw" required>
                        <option value="">-- Select Vehicle --</option>
                        <?php while($c = $cars_res->fetch_assoc()): ?>
                            <option value="<?= htmlspecialchars($c['model_name']) ?>"><?= htmlspecialchars($c['model_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Service Category *</label>
                    <select name="service_type" class="form-control-bmw" required>
                        <option value="Periodic Oil & Filter Service">Periodic Oil & Filter Service</option>
                        <option value="Comprehensive 50-Point Inspection">Comprehensive 50-Point Inspection</option>
                        <option value="Brake Pads & Disc System Replacement">Brake Pads & Disc System Replacement</option>
                        <option value="Software iDrive OS Update & Calibration">Software iDrive OS Update & Calibration</option>
                        <option value="Tire Rotation, Alignment & Balancing">Tire Rotation, Alignment & Balancing</option>
                        <option value="M Performance Tuning & Detailing">M Performance Tuning & Detailing</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Authorized BMW Workshop Hub *</label>
                    <select name="center_city" class="form-control-bmw" required>
                        <option value="Mumbai South Luxury Workshop">Mumbai South Luxury Workshop (Worli)</option>
                        <option value="Delhi NCR Executive Centre">Delhi NCR Executive Centre (Aerocity)</option>
                        <option value="Bengaluru Tech Park Service Bay">Bengaluru Tech Park Service Bay (Whitefield)</option>
                        <option value="Hyderabad Jubilee Hills Centre">Hyderabad Jubilee Hills Centre</option>
                        <option value="Pune Koregaon Park Hub">Pune Koregaon Park Hub</option>
                        <option value="Chennai OMR Flagship Workshop">Chennai OMR Flagship Workshop</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Preferred Appointment Date *</label>
                    <input type="date" name="service_date" class="form-control-bmw" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                </div>

                <div class="form-group">
                    <label>Preferred Time Slot *</label>
                    <select name="service_time" class="form-control-bmw" required>
                        <option value="">-- Select Workshop Time Slot --</option>
                        <?php foreach ($allowed_service_times as $slot): ?>
                            <option value="<?= htmlspecialchars($slot) ?>" <?= (($_POST['service_time'] ?? '') === $slot) ? 'selected' : '' ?>><?= htmlspecialchars($slot) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label>Special Instructions / Vehicle Symptoms (Optional)</label>
                    <textarea name="special_instructions" class="form-control-bmw" rows="3" placeholder="Describe any dashboard warning codes, tire pressure concerns, or bespoke valet collection preferences..."></textarea>
                </div>
            </div>

            <div style="margin-top: 25px; text-align: center;">
                <button type="submit" class="btn-primary-bmw" style="padding: 13px 40px; font-size: 15px;">
                    Confirm Service Reservation &rarr;
                </button>
            </div>
        </form>
    </div>

</div>

<?php include '../includes/footer.php'; ?>
