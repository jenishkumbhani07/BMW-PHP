<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
include '../includes/header.php';

$success = '';
$error = '';
$user_id = $_SESSION['user_id'] ?? null;
$preset_model = trim($_GET['model'] ?? '');

// Fetch car models for optional vehicle selection
$all_cars = $conn->query("SELECT id, model_name, series, price FROM `cars` ORDER BY model_name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $inquiryType = trim($_POST['inquiryType'] ?? 'General Customer Support');
    $car_model = trim($_POST['car_model'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!verify_csrf_token()) {
        $error = "Security verification failed. Please refresh the page and try again.";
    } elseif (empty($fullName) || empty($email) || empty($message)) {
        $error = "Please complete all required fields (Name, Email, and Message).";
    } else {
        $stmt = $conn->prepare("INSERT INTO `contacts` (`user_id`, `fullName`, `email`, `phone`, `inquiryType`, `car_model`, `message`) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssss", $user_id, $fullName, $email, $phone, $inquiryType, $car_model, $message);
        if ($stmt->execute()) {
            $success = "Thank you for contacting BMW Motors! Your inquiry has been routed to our executive concierge team. We will review and respond shortly.";
        } else {
            $error = "Unable to send inquiry: " . $conn->error;
        }
        $stmt->close();
    }
}

// Fetch user's previous inquiries if logged in
$my_inquiries = null;
if (!empty($user_id)) {
    $user_email = $_SESSION['email'] ?? '';
    $inq_stmt = $conn->prepare("SELECT * FROM `contacts` WHERE `user_id` = ? OR `email` = ? ORDER BY id DESC LIMIT 5");
    $inq_stmt->bind_param("is", $user_id, $user_email);
    $inq_stmt->execute();
    $my_inquiries = $inq_stmt->get_result();
    $inq_stmt->close();
}
?>

<div class="page-wrapper" style="max-width: 950px; margin: 40px auto 70px; padding: 0 20px;">
    <div class="section-header" style="text-align: center; margin-bottom: 35px;">
        <span class="section-tag">Direct Inquiries & Concierge</span>
        <h2 style="font-size: 32px; font-weight: 800; color: #0f172a; margin-top: 8px;">
            Submit an Inquiry to BMW Motors
        </h2>
        <p style="color: #64748b; font-size: 15px; max-width: 650px; margin: 8px auto 0;">
            Have questions regarding vehicle allocations, custom M-Power builds, corporate fleet pricing, or service? Reach our specialists directly.
        </p>
    </div>

    <div class="form-card" style="box-shadow: 0 10px 30px rgba(0,0,0,0.06); border-radius: 14px; border: 1px solid #e2e8f0; padding: 35px;">
        <?php if($success): ?>
            <div class="alert-box alert-success" style="font-size: 14.5px; font-weight: 600; margin-bottom: 25px;">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert-box alert-danger" style="margin-bottom: 25px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label style="font-weight: 700; color: #1e293b; font-size: 13.5px;">Full Name *</label>
                    <input type="text" name="fullName" class="form-control-bmw" placeholder="e.g. Haresh Patel" required value="<?= htmlspecialchars($_SESSION['fullName'] ?? ($_POST['fullName'] ?? '')) ?>">
                </div>

                <div class="form-group">
                    <label style="font-weight: 700; color: #1e293b; font-size: 13.5px;">Email Address *</label>
                    <input type="email" name="email" class="form-control-bmw" placeholder="haresh@example.com" required value="<?= htmlspecialchars($_SESSION['email'] ?? ($_POST['email'] ?? '')) ?>">
                </div>

                <div class="form-group">
                    <label style="font-weight: 700; color: #1e293b; font-size: 13.5px;">Phone Number</label>
                    <input type="tel" name="phone" class="form-control-bmw" placeholder="+91 98765 43210" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label style="font-weight: 700; color: #1e293b; font-size: 13.5px;">Inquiry Type *</label>
                    <select name="inquiryType" class="form-control-bmw">
                        <option value="New Vehicle Purchase">New Vehicle Purchase</option>
                        <option value="Custom M-Performance Build">Custom M-Performance Build</option>
                        <option value="Corporate Fleet Inquiries">Corporate Fleet Inquiries</option>
                        <option value="BMW Financial Services & EMI">BMW Financial Services & EMI</option>
                        <option value="Test Drive & Track Day Inquiry">Test Drive & Track Day Inquiry</option>
                        <option value="General Customer Support">General Customer Support</option>
                    </select>
                </div>

                <!-- VEHICLE MODEL SELECTOR -->
                <div class="form-group full-width" style="margin-top: 5px;">
                    <label style="font-weight: 700; color: #1e293b; font-size: 13.5px;">
                        Interested BMW Model (Optional)
                    </label>
                    <select name="car_model" class="form-control-bmw">
                        <option value="">-- No Specific Model / General Query --</option>
                        <?php if ($all_cars && $all_cars->num_rows > 0): ?>
                            <?php while($c = $all_cars->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($c['model_name']) ?>" <?= ($preset_model === $c['model_name']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['model_name']) ?> (<?= htmlspecialchars($c['series']) ?>) - <?= formatPriceInLakhCrore($c['price']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label style="font-weight: 700; color: #1e293b; font-size: 13.5px;">Your Message / Question *</label>
                    <textarea name="message" class="form-control-bmw" rows="5" placeholder="Specify your questions, customization requests, delivery timeline, or finance plan..." required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                </div>

                <div class="form-group full-width" style="margin-top: 15px;">
                    <button type="submit" class="btn-primary-bmw" style="width: 100%; justify-content: center; padding: 15px; font-size: 15px; font-weight: 800;">
                        🚀 Send Inquiry to BMW Concierge
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- RECENT INQUIRIES FOR LOGGED IN USERS -->
    <?php if ($my_inquiries && $my_inquiries->num_rows > 0): ?>
        <div style="margin-top: 45px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                <h3 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                    <span>💬</span> My Submitted Inquiries
                </h3>
                <span style="font-size: 12px; color: #64748b;">Showing your recent inquiries & concierge responses</span>
            </div>

            <div style="display: flex; flex-direction: column; gap: 16px;">
                <?php while($inq = $my_inquiries->fetch_assoc()): ?>
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px; margin-bottom: 10px;">
                            <div>
                                <span class="ref-pill">#INQ-<?= $inq['id'] ?></span>
                                <strong style="color: #0f172a; font-size: 15px; margin-left: 6px;">
                                    <?= htmlspecialchars($inq['inquiryType']) ?>
                                </strong>
                                <?php if (!empty($inq['car_model'])): ?>
                                    <span class="vehicle-meta-tag" style="margin-left: 6px;">🚗 <?= htmlspecialchars($inq['car_model']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php if ($inq['reply_status'] === 'Closed'): ?>
                                    <span class="status-pill status-cancelled">
                                        <span class="status-dot"></span> Closed
                                    </span>
                                <?php elseif ($inq['reply_status'] === 'Replied'): ?>
                                    <span class="status-pill status-confirmed">
                                        <span class="status-dot"></span> Replied
                                    </span>
                                <?php else: ?>
                                    <span class="status-pill status-pending">
                                        <span class="status-dot"></span> Pending Review
                                    </span>
                                <?php endif; ?>
                                <small style="color: #94a3b8; font-size: 11px; margin-left: 8px;"><?= date('M d, Y', strtotime($inq['created_at'])) ?></small>
                            </div>
                        </div>

                        <p style="color: #475569; font-size: 13.5px; line-height: 1.5; margin: 8px 0; background: #f8fafc; padding: 12px 14px; border-radius: 8px;">
                            "<?= htmlspecialchars($inq['message']) ?>"
                        </p>

                        <?php if (!empty($inq['reply_message'])): ?>
                            <div style="background: #f0fdf4; border-left: 4px solid #16a34a; border-radius: 0 8px 8px 0; padding: 12px 16px; margin-top: 12px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                    <strong style="color: #166534; font-size: 12.5px;">BMW Concierge Reply (<?= htmlspecialchars($inq['replied_by'] ?? 'Advisor') ?>):</strong>
                                    <small style="color: #64748b; font-size: 11px;"><?= date('M d, Y h:i A', strtotime($inq['reply_date'])) ?></small>
                                </div>
                                <?php if (!empty($inq['reply_subject'])): ?>
                                    <div style="font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 4px;">
                                        Subject: <?= htmlspecialchars($inq['reply_subject']) ?>
                                    </div>
                                <?php endif; ?>
                                <div style="color: #1f2937; font-size: 13px; line-height: 1.5;">
                                    <?= nl2br(htmlspecialchars($inq['reply_message'])) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
