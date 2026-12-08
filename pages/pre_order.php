<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

// Enforce login for pre-order application
if (!isset($_SESSION['user_id'])) {
    $redirect_url = 'pre_order.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
    header("Location: login.php?redirect=" . urlencode($redirect_url) . "&msg=" . urlencode("Please sign in with your BMW ID to apply for a vehicle pre-order."));
    exit();
}

$user_id = (int)$_SESSION['user_id'];
include '../includes/header.php';

$success = '';
$error = '';
$selected_model = isset($_GET['model']) ? htmlspecialchars($_GET['model']) : '';

// Handle Pre-Order Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $carModel = trim($_POST['carModel'] ?? '');
    $fullName = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $colorPreference = trim($_POST['colorPreference'] ?? 'Alpine White');
    $city = trim($_POST['city'] ?? '');
    $allocationTier = trim($_POST['allocationTier'] ?? 'Priority VIP Allocation');
    $comments = trim($_POST['comments'] ?? '');

    if (!verify_csrf_token()) {
        $error = "Security verification failed. Please refresh the page and try again.";
    } elseif (empty($carModel) || empty($fullName) || empty($email) || empty($phone) || empty($city)) {
        $error = "Please fill in all required fields to reserve your allocation.";
    } else {
        $car_id = null;
        $c_stmt = $conn->prepare("SELECT id FROM `cars` WHERE `model_name` = ? LIMIT 1");
        $c_stmt->bind_param("s", $carModel);
        $c_stmt->execute();
        $c_res = $c_stmt->get_result();
        if ($c_row = $c_res->fetch_assoc()) {
            $car_id = (int)$c_row['id'];
        }
        $c_stmt->close();

        $bookingRef = "BMW-ORD-" . strtoupper(bin2hex(random_bytes(3)));
        $token_amount = 200000.00;
        $token_status = 'Active';
        $token_expires_at = date('Y-m-d H:i:s', strtotime('+3 days'));

        $stmt = $conn->prepare("INSERT INTO `pre_orders` (`user_id`, `car_id`, `carModel`, `fullName`, `email`, `phone`, `colorPreference`, `city`, `allocationTier`, `comments`, `bookingRef`, `token_amount`, `token_status`, `token_expires_at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisssssssssdss", $user_id, $car_id, $carModel, $fullName, $email, $phone, $colorPreference, $city, $allocationTier, $comments, $bookingRef, $token_amount, $token_status, $token_expires_at);
        
        if ($stmt->execute()) {
            $new_po_id = (int)$stmt->insert_id;
            $tok_stmt = $conn->prepare("INSERT INTO `token_history` (`pre_order_id`, `user_id`, `booking_ref`, `customer_name`, `customer_email`, `car_model`, `token_amount`, `status`, `expires_at`) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active', ?)");
            if ($tok_stmt) {
                $tok_stmt->bind_param("iissssds", $new_po_id, $user_id, $bookingRef, $fullName, $email, $carModel, $token_amount, $token_expires_at);
                $tok_stmt->execute();
                $tok_stmt->close();
            }
            $exp_fmt = date('M d, Y h:i A', strtotime($token_expires_at));
            $success = "Pre-Order Allocation Confirmed! Reservation ID: <strong>$bookingRef</strong>. A <strong>₹2,00,000</strong> Booking Token has been issued (valid for <strong>3 days</strong> until $exp_fmt).";
        } else {
            $error = "Failed to process pre-order reservation: " . $conn->error;
        }
        $stmt->close();
    }
}

// Fetch cars list for selection
$cars_list = $conn->query("SELECT `id`, `model_name`, `series`, `price` FROM `cars` ORDER BY `model_name` ASC");
?>

<div class="page-wrapper" style="max-width: 960px;">
    <div class="section-header">
        <span class="section-tag">Exclusive Vehicle Allocation</span>
        <h2>Pre-Order Your Custom BMW</h2>
        <p style="color: var(--bmw-text-muted); margin-top: 10px;">
            Secure factory build slot priority, tailored bespoke configurations, and direct assembly delivery dispatch.
        </p>
    </div>

    <!-- VIP BADGE BANNER -->
    <div style="background: linear-gradient(135deg, #0f172a, #1e293b); border-radius: var(--radius); padding: 24px 30px; margin-bottom: 30px; color: #fff; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; border: 1px solid rgba(8, 121, 209, 0.3);">
        <div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                <span class="vip-badge" style="background: var(--bmw-blue); font-size: 11px;">PRIORITY QUEUE</span>
                <h3 style="font-size: 18px; margin: 0; color: #ffffff;">Factory Build Slot Reservation</h3>
            </div>
            <p style="font-size: 13px; color: #94a3b8; margin: 0;">Pre-orders receive certified chassis assignment & complimentary 5-Year BMW Service Inclusive Plus.</p>
        </div>
        <div style="text-align: right;">
            <span style="display: block; font-size: 12px; color: #38bdf8; font-weight: 700;">BOOKING TOKEN (3-DAY VALIDITY)</span>
            <span style="font-size: 18px; font-weight: 800; color: #34d399;">₹2,00,000</span>
            <span style="display: block; font-size: 11px; color: #94a3b8; margin-top: 2px;">Concierge: 1800 102 2269</span>
        </div>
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
                <!-- Vehicle Selection -->
                <div class="form-group full-width">
                    <label>Select Desired BMW Model *</label>
                    <select name="carModel" class="form-control-bmw" required>
                        <option value="">-- Choose BMW Model for Pre-Order --</option>
                        <?php while($c = $cars_list->fetch_assoc()): ?>
                            <option value="<?= htmlspecialchars($c['model_name']) ?>" <?= ($selected_model == $c['model_name']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['model_name']) ?> (<?= htmlspecialchars($c['series']) ?> &bull; Starting ₹<?= number_format((float)$c['price'], 2) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Personal Info -->
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="fullName" class="form-control-bmw" placeholder="e.g. Johnathan Smith" required value="<?= htmlspecialchars($_SESSION['fullName'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" class="form-control-bmw" placeholder="john@example.com" required value="<?= htmlspecialchars($_SESSION['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Mobile Number *</label>
                    <input type="tel" name="phone" class="form-control-bmw" placeholder="+91 98765 43210" required>
                </div>

                <div class="form-group">
                    <label>Preferred Delivery City & Hub *</label>
                    <select name="city" class="form-control-bmw" required>
                        <option value="Mumbai - Worli Flagship Center">Mumbai - Worli Flagship Center</option>
                        <option value="Delhi NCR - Deutsche Motoren Connaught Place">Delhi NCR - Deutsche Motoren Connaught Place</option>
                        <option value="Bangalore - Lavelle Road Experience Center">Bangalore - Lavelle Road Experience Center</option>
                        <option value="Hyderabad - Jubilee Hills Showroom">Hyderabad - Jubilee Hills Showroom</option>
                        <option value="Chennai - KUN Exclusive OMR">Chennai - KUN Exclusive OMR</option>
                        <option value="Pune - Bavaria Motors Camp">Pune - Bavaria Motors Camp</option>
                    </select>
                </div>

                <!-- Customization Details -->
                <div class="form-group">
                    <label>Exterior Paint Preference</label>
                    <select name="colorPreference" class="form-control-bmw">
                        <option value="Alpine White Non-Metallic">Alpine White (Standard)</option>
                        <option value="Black Sapphire Metallic">Black Sapphire Metallic</option>
                        <option value="Portimao Blue Metallic">Portimao Blue Metallic</option>
                        <option value="Isle of Man Green Metallic">Isle of Man Green Metallic (M Exclusive)</option>
                        <option value="Skyscraper Grey Metallic">Skyscraper Grey Metallic</option>
                        <option value="Frozen Pure Grey Matte">Frozen Pure Grey Matte (BMW Individual)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Pre-Order Allocation Tier</label>
                    <select name="allocationTier" class="form-control-bmw">
                        <option value="Priority VIP Allocation">Priority VIP Allocation (Fastest Delivery)</option>
                        <option value="Standard Production Slot">Standard Production Slot</option>
                        <option value="Bespoke BMW Individual Build">Bespoke BMW Individual Build</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label>Special Requests / Bespoke Features (Optional)</label>
                    <textarea name="comments" class="form-control-bmw" rows="3" placeholder="Specify any custom interior trim, M-Performance carbon pack, Bowers & Wilkins sound package..."></textarea>
                </div>

                <div class="form-group full-width" style="margin-top: 10px;">
                    <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 12px 16px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                        <span style="font-size: 13px; color: #0369a1; font-weight: 700;">
                            🎫 Official Pre-Order Booking Token: <strong>₹2,00,000</strong>
                        </span>
                        <span style="font-size: 12px; color: #0284c7; font-weight: 600;">
                            ⏳ Valid for 3 Days from reservation
                        </span>
                    </div>
                    <button type="submit" class="btn-primary-bmw" style="width: 100%; justify-content: center; padding: 15px; font-size: 16px;">
                        Submit Official BMW Pre-Order &amp; Issue ₹2,00,000 Token
                    </button>
                    <p style="text-align: center; color: var(--bmw-text-muted); font-size: 13px; margin-top: 12px;">
                        🔒 Fully confidential. No payment is charged immediately online; our allocation team will verify slot availability.
                    </p>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
