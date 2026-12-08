<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

// Enforce login for test drive application
if (!isset($_SESSION['user_id'])) {
    $redirect_url = 'test_drive.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
    header("Location: login.php?redirect=" . urlencode($redirect_url) . "&msg=" . urlencode("Please sign in with your BMW ID to apply for a VIP Test Drive."));
    exit();
}

$user_id = (int)$_SESSION['user_id'];
include '../includes/header.php';

$success = '';
$error = '';
$selected_model = isset($_GET['model']) ? htmlspecialchars($_GET['model']) : '';
$selected_car_id = isset($_GET['car_id']) ? intval($_GET['car_id']) : 0;

// Handle Test Drive Cancellation (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel' && isset($_POST['id'])) {
    $cancel_id = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $error = "Security verification failed. Please refresh and try again.";
    } elseif ($cancel_id > 0) {
        $stmt = $conn->prepare("UPDATE `test_drives` SET `status` = 'cancelled' WHERE `id` = ? AND `user_id` = ? AND `status` = 'pending'");
        $stmt->bind_param("ii", $cancel_id, $user_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $success = "Test drive reservation #TD-$cancel_id has been successfully cancelled.";
        } else {
            $error = "Unable to cancel booking #TD-$cancel_id. Only pending reservations can be cancelled.";
        }
        $stmt->close();
    }
}

// Handle Test Drive Submission
$allowed_time_slots = ['10:00 AM', '12:00 PM', '02:00 PM', '04:00 PM', '06:00 PM'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'cancel') {
    $car_id = intval($_POST['car_id'] ?? 0);
    $fullName = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $booking_date = trim($_POST['booking_date'] ?? '');
    $booking_time = trim($_POST['booking_time'] ?? '');

    if (!verify_csrf_token()) {
        $error = "Security verification failed. Please refresh and try again.";
    } elseif ($car_id <= 0 || empty($fullName) || empty($email) || empty($booking_date) || empty($booking_time)) {
        $error = "Please select a BMW vehicle, verify your contact details, and pick both a booking date and preferred time slot.";
    } elseif (!in_array($booking_time, $allowed_time_slots, true)) {
        $error = "Please select a valid showroom time slot.";
    } else {
        $stmt = $conn->prepare("INSERT INTO `test_drives` (`user_id`, `car_id`, `full_name`, `email`, `city`, `booking_date`, `booking_time`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("iisssss", $user_id, $car_id, $fullName, $email, $city, $booking_date, $booking_time);
        if ($stmt->execute()) {
            $booking_id = "BMW-DRV-" . str_pad($stmt->insert_id, 4, '0', STR_PAD_LEFT);
            $success = "VIP Test Drive Confirmed! Reference ID: <strong>$booking_id</strong> for <strong>" . htmlspecialchars($booking_date) . " at " . htmlspecialchars($booking_time) . "</strong>. Our Concierge will reach out within 2 hours.";
        } else {
            $error = "Failed to reserve test drive: " . $conn->error;
        }
        $stmt->close();
    }
}

// Fetch all car models for the dropdown
$cars_list = $conn->query("SELECT `id`, `model_name` FROM `cars` ORDER BY `model_name` ASC");

// Fetch active user's bookings if logged in
$user_id = $_SESSION['user_id'] ?? 0;
$user_drives = null;
if ($user_id > 0) {
    $user_drives = $conn->query("SELECT t.*, c.model_name as carModel, c.image_url as carImage 
        FROM `test_drives` t 
        LEFT JOIN `cars` c ON t.car_id = c.id 
        WHERE t.user_id = $user_id 
        ORDER BY t.id DESC");
}
?>

<div class="page-wrapper" style="max-width: 960px;">
    <div class="section-header">
        <span class="section-tag">VIP Experience</span>
        <h2>Reserve Your BMW Test Drive</h2>
        <p style="color: var(--bmw-text-muted); margin-top: 10px;">
            Experience sheer driving pleasure firsthand with our complimentary executive chauffeur or direct track session.
        </p>
    </div>

    <div class="form-card">
        <?php if($success): ?>
            <div class="alert-box alert-success"><?= $success ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert-box alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group full-width">
                    <label>Select BMW Model *</label>
                    <select name="car_id" class="form-control-bmw" required>
                        <option value="">-- Choose a BMW Vehicle --</option>
                        <?php if($cars_list): ?>
                            <?php while($c = $cars_list->fetch_assoc()): ?>
                                <option value="<?= $c['id'] ?>" <?= ($selected_car_id == $c['id'] || $selected_model == $c['model_name']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['model_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="fullName" class="form-control-bmw" placeholder="e.g. John Doe" required value="<?= htmlspecialchars($_SESSION['fullName'] ?? $_SESSION['name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" class="form-control-bmw" placeholder="john@example.com" required value="<?= htmlspecialchars($_SESSION['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Preferred Booking Date *</label>
                    <input type="date" name="booking_date" class="form-control-bmw" min="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label>Preferred Time Slot *</label>
                    <select name="booking_time" class="form-control-bmw" required>
                        <option value="">-- Select Showroom Time Slot --</option>
                        <?php foreach ($allowed_time_slots as $slot): ?>
                            <option value="<?= htmlspecialchars($slot) ?>" <?= (($_POST['booking_time'] ?? '') === $slot) ? 'selected' : '' ?>><?= htmlspecialchars($slot) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label>Preferred Dealership Center</label>
                    <select name="city" class="form-control-bmw">
                        <option value="Mumbai - Infinity Cars Worli">Mumbai - Infinity Cars Worli</option>
                        <option value="Delhi NCR - Deutsche Motoren">Delhi NCR - Deutsche Motoren</option>
                        <option value="Bangalore - Navnit Motors">Bangalore - Navnit Motors</option>
                        <option value="Hyderabad - KUN Exclusive">Hyderabad - KUN Exclusive</option>
                        <option value="Chennai - KUN Exclusive">Chennai - KUN Exclusive</option>
                        <option value="Pune - Bavaria Motors">Pune - Bavaria Motors</option>
                    </select>
                </div>

                <div class="form-group full-width" style="margin-top: 15px; display: flex; gap: 15px; flex-wrap: wrap;">
                    <button type="submit" class="btn-primary-bmw" style="flex: 1; min-width: 240px; justify-content: center; padding: 15px; font-size: 16px;">
                        Confirm VIP Test Drive Reservation
                    </button>
                    <a href="view_cars.php" class="btn-sm-action btn-blue-outline" style="padding: 15px 30px; display: flex; align-items: center; justify-content: center; font-size: 15px; text-decoration: none; border-radius: var(--radius); font-weight: 700;">
                        Cancel
                    </a>
                </div>
            </div>
        </form>
    </div>

    <?php if ($user_drives && $user_drives->num_rows > 0): ?>
    <div style="margin-top: 45px;">
        <div class="section-header" style="margin-bottom: 20px; text-align: left;">
            <span class="section-tag">Your Activity</span>
            <h3>Your VIP Test Drive Reservations</h3>
        </div>

        <div class="admin-card">
            <div class="admin-table-container">
                <table class="admin-data-table">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>BMW Vehicle</th>
                            <th>Preferred Date &amp; Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($ud = $user_drives->fetch_assoc()): ?>
                            <?php 
                                $st = strtolower($ud['status'] ?? 'pending');
                                $badge_class = 'status-pending';
                                if ($st === 'approved') $badge_class = 'status-confirmed';
                                elseif ($st === 'completed') $badge_class = 'status-completed';
                                elseif ($st === 'cancelled') $badge_class = 'status-cancelled';
                            ?>
                            <tr>
                                <td><span class="ref-pill">#TD-<?= $ud['id'] ?></span></td>
                                <td><strong><?= htmlspecialchars($ud['carModel'] ?? 'Vehicle #' . $ud['car_id']) ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($ud['booking_date']) ?></strong>
                                    <?php if (!empty($ud['booking_time'])): ?>
                                        <small style="display:block; color: var(--bmw-blue); font-weight: 700;">🕒 <?= htmlspecialchars($ud['booking_time']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-pill <?= $badge_class ?>">
                                        <span class="status-dot"></span>
                                        <?= htmlspecialchars(ucfirst($st)) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($st === 'pending'): ?>
                                        <form method="POST" action="test_drive.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to cancel this VIP test drive booking?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="cancel">
                                            <input type="hidden" name="id" value="<?= (int)$ud['id'] ?>">
                                            <button type="submit" class="action-btn-pill action-btn-cancel" style="cursor:pointer;">
                                                ✕ Cancel Reservation
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: var(--bmw-text-muted); font-size: 12px;">N/A</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
