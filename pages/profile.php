<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=profile.php&msg=" . urlencode("Please sign in with your BMW ID to manage your profile."));
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

$stmt = $conn->prepare("SELECT `id`, `name`, `email`, `password`, `role`, `created_at` FROM `users` WHERE `id` = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: logout.php");
    exit();
}

// 1. Update Profile Info
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (!verify_csrf_token()) {
        $error_msg = "Security verification failed. Please refresh and try again.";
    } elseif (empty($name) || empty($email)) {
        $error_msg = "Full name and email address are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Please enter a valid email address.";
    } else {
        $chk = $conn->prepare("SELECT id FROM `users` WHERE `email` = ? AND `id` != ?");
        $chk->bind_param("si", $email, $user_id);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $error_msg = "Another BMW ID is already registered with that email address.";
        } else {
            $upd = $conn->prepare("UPDATE `users` SET `name` = ?, `email` = ? WHERE `id` = ?");
            $upd->bind_param("ssi", $name, $email, $user_id);
            if ($upd->execute()) {
                $_SESSION['name'] = $name;
                $_SESSION['fullName'] = $name;
                $_SESSION['email'] = $email;
                $user['name'] = $name;
                $user['email'] = $email;
                $success_msg = "Your BMW ID profile details have been updated.";
            } else {
                $error_msg = "Unable to update profile. Please try again.";
            }
            $upd->close();
        }
        $chk->close();
    }
}

// 2. Change Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!verify_csrf_token()) {
        $error_msg = "Security verification failed. Please refresh and try again.";
    } elseif (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_msg = "All password fields are required.";
    } elseif (!password_verify($current_password, $user['password'])) {
        $error_msg = "Your current password is incorrect.";
    } elseif (strlen($new_password) < 6) {
        $error_msg = "New password must be at least 6 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $error_msg = "New password and confirmation do not match.";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE `users` SET `password` = ? WHERE `id` = ?");
        $upd->bind_param("si", $hashed, $user_id);
        if ($upd->execute()) {
            $user['password'] = $hashed;
            $del_tok = $conn->prepare("DELETE FROM `remember_tokens` WHERE `user_id` = ?");
            if ($del_tok) {
                $del_tok->bind_param("i", $user_id);
                $del_tok->execute();
                $del_tok->close();
            }
            $success_msg = "Your BMW ID password has been updated successfully.";
        } else {
            $error_msg = "Failed to update password. Please try again.";
        }
        $upd->close();
    }
}

include '../includes/header.php';
?>

<div class="page-wrapper" style="max-width: 980px; margin: 40px auto 70px; padding: 0 25px;">
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 28px; flex-wrap: wrap; gap: 15px;">
        <div>
            <span class="section-tag">BMW ID Settings</span>
            <h2 style="font-size: 28px; font-weight: 800; color: #0f172a; margin-top: 6px;">My Profile &amp; Security</h2>
            <p style="color: #64748b; font-size: 14px; margin-top: 4px;">
                Manage your personal details and keep your BMW ID credentials secure.
            </p>
        </div>
        <a href="my_dashboard.php" class="btn-outline-bmw">&larr; Back to Dashboard</a>
    </div>

    <?php if ($success_msg): ?>
        <div class="alert-box alert-success" style="margin-bottom: 22px;"><?= htmlspecialchars($success_msg) ?></div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert-box alert-danger" style="margin-bottom: 22px;"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 25px;">
        <!-- PROFILE DETAILS -->
        <div class="form-card">
            <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin-bottom: 18px;">👤 Personal Details</h3>
            <form method="POST" action="profile.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">

                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" class="form-control-bmw" value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" class="form-control-bmw" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Member Since</label>
                    <input type="text" class="form-control-bmw" value="<?= date('F d, Y', strtotime($user['created_at'])) ?>" readonly style="background: #f8fafc;">
                </div>

                <button type="submit" class="btn-primary-bmw" style="width: 100%; justify-content: center; padding: 12px; margin-top: 8px;">
                    Save Profile Changes
                </button>
            </form>
        </div>

        <!-- CHANGE PASSWORD -->
        <div class="form-card">
            <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin-bottom: 18px;">🔐 Change Password</h3>
            <form method="POST" action="profile.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label>Current Password *</label>
                    <input type="password" name="current_password" class="form-control-bmw" placeholder="Enter current password" required>
                </div>

                <div class="form-group">
                    <label>New Password *</label>
                    <input type="password" name="new_password" class="form-control-bmw" placeholder="Minimum 6 characters" minlength="6" required>
                </div>

                <div class="form-group">
                    <label>Confirm New Password *</label>
                    <input type="password" name="confirm_password" class="form-control-bmw" placeholder="Re-enter new password" minlength="6" required>
                </div>

                <button type="submit" class="btn-primary-bmw" style="width: 100%; justify-content: center; padding: 12px; margin-top: 8px;">
                    Update Password
                </button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
