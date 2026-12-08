<?php
require_once '../config/db.php';
include '../includes/header.php';

// Strict Admin Security Barrier - ONLY authenticated admin can access or change password
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<div class='page-wrapper'><div class='alert-box alert-danger'>Access Denied. Administrator credentials required to manage profile security. <a href='login.php'>Login here</a>.</div></div>";
    include '../includes/footer.php';
    exit();
}

$admin_id = (int)$_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Fetch fresh admin user record from database
$stmt = $conn->prepare("SELECT `id`, `name`, `email`, `password`, `role`, `created_at` FROM `users` WHERE `id` = ? AND `role` = 'admin'");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$admin) {
    echo "<div class='page-wrapper'><div class='alert-box alert-danger'>Administrator profile not found. Please log in again.</div></div>";
    include '../includes/footer.php';
    exit();
}

// -------------------------------------------------------------------------
// 1. HANDLE CHANGE PASSWORD (Strict Verification & Bcrypt Encryption)
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!verify_csrf_token()) {
        $error_msg = "Security verification failed. Please refresh and try again.";
    } elseif (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_msg = "All password fields (Current, New, and Confirm) are strictly required.";
    } elseif (!password_verify($current_password, $admin['password'])) {
        $error_msg = "Security Authentication Failed: The current password entered is incorrect.";
    } elseif (strlen($new_password) < 6) {
        $error_msg = "The new password must be at least 6 characters in length.";
    } elseif ($new_password !== $confirm_password) {
        $error_msg = "The new password and confirmation password do not match.";
    } elseif (password_verify($new_password, $admin['password'])) {
        $error_msg = "The new password cannot be identical to your current password. Please choose a different password.";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $update_pwd = $conn->prepare("UPDATE `users` SET `password` = ? WHERE `id` = ? AND `role` = 'admin'");
        $update_pwd->bind_param("si", $hashed, $admin_id);
        
        if ($update_pwd->execute()) {
            $success_msg = "Administrator password has been successfully updated and secured! Use your new credentials for future sign-ins.";
            // Update cached password hash for subsequent checks in this request
            $admin['password'] = $hashed;
        } else {
            $error_msg = "Database error while updating administrator password. Please try again.";
        }
        $update_pwd->close();
    }
}

// -------------------------------------------------------------------------
// 2. HANDLE UPDATE PROFILE INFO (Name & Email)
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (!verify_csrf_token()) {
        $error_msg = "Security verification failed. Please refresh and try again.";
    } elseif (empty($name) || empty($email)) {
        $error_msg = "Name and email address are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Please provide a valid administrator email address.";
    } else {
        // Check if email already used by another user account
        $check = $conn->prepare("SELECT id FROM `users` WHERE `email` = ? AND `id` != ?");
        $check->bind_param("si", $email, $admin_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error_msg = "An account with the email <strong>" . htmlspecialchars($email) . "</strong> already exists.";
        } else {
            $update_prof = $conn->prepare("UPDATE `users` SET `name` = ?, `email` = ? WHERE `id` = ? AND `role` = 'admin'");
            $update_prof->bind_param("ssi", $name, $email, $admin_id);
            if ($update_prof->execute()) {
                $_SESSION['name'] = $name;
                $_SESSION['fullName'] = $name;
                $_SESSION['email'] = $email;
                $admin['name'] = $name;
                $admin['email'] = $email;
                $success_msg = "Administrator profile details updated successfully.";
            } else {
                $error_msg = "Failed to update profile information.";
            }
            $update_prof->close();
        }
        $check->close();
    }
}

$initials = strtoupper(substr($admin['name'], 0, 2));
?>

<div class="admin-page-container">
    <!-- ADMIN HEADER ROW -->
    <div class="admin-header-row">
        <div class="admin-header-title">
            <span class="section-tag">Security & Executive Identity Authority</span>
            <h2>Administrator Profile & Password Management</h2>
            <p>
                Configure master administrative credentials, update account details, and enforce high-strength cryptographic security.
            </p>
        </div>
        <div class="admin-header-actions">
            <a href="admin_dashboard.php" class="btn-sm-action btn-blue-outline">&larr; Back to Dashboard</a>
            <a href="admin_users.php" class="btn-primary-bmw" style="background:#ffffff !important; color:#0f172a !important; border:1px solid #cbd5e1 !important; box-shadow:none !important;">👥 Manage All Users</a>
        </div>
    </div>

    <!-- NOTIFICATION ALERTS -->
    <?php if ($success_msg): ?>
        <div class="alert-box alert-success" style="display:flex; align-items:center; gap:12px; margin-bottom:25px;">
            <span style="font-size:22px;">✅</span>
            <div><?= $success_msg ?></div>
        </div>
    <?php endif; ?>

    <?php if ($error_msg): ?>
        <div class="alert-box alert-danger" style="display:flex; align-items:center; gap:12px; margin-bottom:25px;">
            <span style="font-size:22px;">⚠️</span>
            <div><?= $error_msg ?></div>
        </div>
    <?php endif; ?>

    <!-- PROFILE HERO STATUS BANNER -->
    <div style="background: linear-gradient(135deg, #090e1a 0%, #1e293b 100%); border-radius: 14px; padding: 28px 32px; margin-bottom: 30px; border: 1px solid #334155; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="width: 68px; height: 68px; border-radius: 50%; background: linear-gradient(135deg, #ef4444, #b91c1c); color: #fff; font-size: 26px; font-weight: 800; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.25);">
                <?= $initials ?>
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <h3 style="color: #ffffff; font-size: 24px; font-weight: 800; margin: 0;">
                        <?= htmlspecialchars($admin['name']) ?>
                    </h3>
                    <span class="admin-badge-pill" style="font-size: 11px; padding: 3px 10px;">Super Administrator</span>
                </div>
                <p style="color: #94a3b8; font-size: 13.5px; margin: 6px 0 0 0;">
                    Connected: <strong style="color: #38bdf8;"><?= htmlspecialchars($admin['email']) ?></strong> &bull; Executive ID: #ADM-<?= str_pad($admin['id'], 4, '0', STR_PAD_LEFT) ?>
                </p>
            </div>
        </div>
        <div style="display: flex; gap: 12px; align-items: center;">
            <div style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); padding: 10px 18px; border-radius: 10px; text-align: right;">
                <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; display: block; font-weight: 700;">Account Established</span>
                <strong style="color: #fff; font-size: 13px;"><?= date('F d, Y', strtotime($admin['created_at'] ?? 'now')) ?></strong>
            </div>
            <div style="background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.3); padding: 10px 18px; border-radius: 10px; text-align: right;">
                <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #86efac; display: block; font-weight: 700;">Security Status</span>
                <strong style="color: #34d399; font-size: 13px;">🛡️ Full Authority Active</strong>
            </div>
        </div>
    </div>

    <!-- MAIN TWO-COLUMN LAYOUT -->
    <div style="display: grid; grid-template-columns: 1fr 1.35fr; gap: 28px; align-items: start;">
        
        <!-- LEFT COLUMN: PROFILE DETAILS & EXECUTIVE AUTHORITIES -->
        <div>
            <!-- EDIT PROFILE CARD -->
            <div class="admin-card">
                <div class="admin-card-head">
                    <h3><span>👤</span> Administrative Profile Details</h3>
                </div>
                <div style="padding: 26px;">
                    <form method="POST" action="admin_profile.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group" style="margin-bottom: 18px;">
                            <label style="font-size: 13px; font-weight: 700; color: #1e293b; display: block; margin-bottom: 6px;">
                                Administrator Full Name *
                            </label>
                            <input type="text" name="name" class="form-control-bmw" value="<?= htmlspecialchars($admin['name']) ?>" required style="width: 100%;">
                            <small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 4px;">
                                Displayed on concierge email replies and management consoles.
                            </small>
                        </div>

                        <div class="form-group" style="margin-bottom: 22px;">
                            <label style="font-size: 13px; font-weight: 700; color: #1e293b; display: block; margin-bottom: 6px;">
                                Administrator Email Address *
                            </label>
                            <input type="email" name="email" class="form-control-bmw" value="<?= htmlspecialchars($admin['email']) ?>" required style="width: 100%;">
                            <small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 4px;">
                                Used for executive sign-in and reply-to concierge communications.
                            </small>
                        </div>

                        <button type="submit" class="btn-primary-bmw" style="width: 100%; justify-content: center; padding: 12px;">
                            💾 Save Profile Details
                        </button>
                    </form>
                </div>
            </div>

            <!-- EXECUTIVE PRIVILEGES SUMMARY CARD -->
            <div class="admin-card">
                <div class="admin-card-head">
                    <h3><span>⚡</span> Executive Authorization Privileges</h3>
                </div>
                <div style="padding: 22px 26px;">
                    <ul style="list-style: none; padding: 0; margin: 0; font-size: 13px; color: #334155; line-height: 2;">
                        <li style="display: flex; align-items: center; gap: 8px;">
                            <span style="color: #16a34a; font-weight: 800;">✓</span> Vehicle Fleet Inventory Management & Pricing
                        </li>
                        <li style="display: flex; align-items: center; gap: 8px;">
                            <span style="color: #16a34a; font-weight: 800;">✓</span> Factory Pre-Order Allocations & Status Tracking
                        </li>
                        <li style="display: flex; align-items: center; gap: 8px;">
                            <span style="color: #16a34a; font-weight: 800;">✓</span> VIP Track Test Drives & Service Coordination
                        </li>
                        <li style="display: flex; align-items: center; gap: 8px;">
                            <span style="color: #16a34a; font-weight: 800;">✓</span> Client Concierge Inquiries & Direct Email Responses
                        </li>
                        <li style="display: flex; align-items: center; gap: 8px;">
                            <span style="color: #16a34a; font-weight: 800;">✓</span> Portal Accounts Provisioning & Password Authority
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: CHANGE PASSWORD (CORE USER REQUIREMENT) -->
        <div>
            <div class="admin-card" style="border: 2px solid #0879d1; box-shadow: 0 8px 30px rgba(8, 121, 209, 0.12);">
                <div class="admin-card-head" style="background: linear-gradient(90deg, #eff6ff 0%, #ffffff 100%);">
                    <h3 style="color: #0369a1;">
                        <span>🔐</span> Change Administrator Password
                    </h3>
                    <span style="font-size: 11.5px; font-weight: 700; color: #0284c7; background: #e0f2fe; padding: 3px 10px; border-radius: 12px;">
                        Strict Admin Authority
                    </span>
                </div>
                <div style="padding: 28px;">
                    <!-- SECURITY INFO NOTICE -->
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #0879d1; padding: 14px 18px; border-radius: 0 8px 8px 0; margin-bottom: 24px;">
                        <div style="font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 4px;">
                            🛡️ Cryptographic Security Policy
                        </div>
                        <p style="font-size: 12.5px; color: #64748b; margin: 0; line-height: 1.5;">
                            Only authenticated administrators can modify executive passwords. You must provide your current active password before setting a new security key.
                        </p>
                    </div>

                    <form method="POST" action="admin_profile.php" id="adminPwdForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="change_password">

                        <!-- CURRENT PASSWORD -->
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label style="font-size: 13.5px; font-weight: 700; color: #0f172a; display: block; margin-bottom: 6px;">
                                Current Administrator Password *
                            </label>
                            <div style="position: relative;">
                                <input type="password" name="current_password" id="curPwd" class="form-control-bmw" placeholder="Enter your current password" required style="width: 100%; padding-right: 42px;">
                                <button type="button" onclick="togglePwdVisibility('curPwd', this)" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 16px; color: #64748b; padding: 4px;" title="Show/Hide Password">
                                    👁️
                                </button>
                            </div>
                            <small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 4px;">
                                Authenticates your identity before applying credential changes.
                            </small>
                        </div>

                        <!-- NEW PASSWORD -->
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label style="font-size: 13.5px; font-weight: 700; color: #0f172a; display: block; margin-bottom: 6px;">
                                New Administrator Password *
                            </label>
                            <div style="position: relative;">
                                <input type="password" name="new_password" id="newPwd" class="form-control-bmw" placeholder="Minimum 6 characters" required minlength="6" oninput="checkStrength(this.value)" style="width: 100%; padding-right: 42px;">
                                <button type="button" onclick="togglePwdVisibility('newPwd', this)" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 16px; color: #64748b; padding: 4px;" title="Show/Hide Password">
                                    👁️
                                </button>
                            </div>
                            <!-- Password strength meter -->
                            <div style="margin-top: 8px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                    <span style="font-size: 11.5px; color: #64748b; font-weight: 600;">Password Strength:</span>
                                    <span id="strengthText" style="font-size: 11.5px; font-weight: 700; color: #94a3b8;">Enter password</span>
                                </div>
                                <div style="height: 6px; background: #e2e8f0; border-radius: 4px; overflow: hidden;">
                                    <div id="strengthBar" style="height: 100%; width: 0%; background: #94a3b8; transition: all 0.3s ease;"></div>
                                </div>
                            </div>
                        </div>

                        <!-- CONFIRM NEW PASSWORD -->
                        <div class="form-group" style="margin-bottom: 26px;">
                            <label style="font-size: 13.5px; font-weight: 700; color: #0f172a; display: block; margin-bottom: 6px;">
                                Confirm New Administrator Password *
                            </label>
                            <div style="position: relative;">
                                <input type="password" name="confirm_password" id="confPwd" class="form-control-bmw" placeholder="Re-type new password" required minlength="6" style="width: 100%; padding-right: 42px;">
                                <button type="button" onclick="togglePwdVisibility('confPwd', this)" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 16px; color: #64748b; padding: 4px;" title="Show/Hide Password">
                                    👁️
                                </button>
                            </div>
                            <small style="color: #64748b; font-size: 11.5px; display: block; margin-top: 4px;">
                                Must match the new administrator password exactly.
                            </small>
                        </div>

                        <!-- ACTION BUTTONS -->
                        <div style="display: flex; gap: 12px; align-items: center;">
                            <button type="submit" class="btn-primary-bmw" style="flex: 1; justify-content: center; padding: 14px 22px; font-size: 14px; font-weight: 800;">
                                🔑 Update Administrator Password &rarr;
                            </button>
                            <button type="reset" class="btn-outline-bmw" style="padding: 13px 18px; font-size: 13px;">
                                Clear
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePwdVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🔒';
    } else {
        input.type = 'password';
        btn.textContent = '👁️';
    }
}

function checkStrength(val) {
    const bar = document.getElementById('strengthBar');
    const txt = document.getElementById('strengthText');
    if (!bar || !txt) return;

    if (!val || val.length === 0) {
        bar.style.width = '0%';
        bar.style.background = '#94a3b8';
        txt.textContent = 'Enter password';
        txt.style.color = '#94a3b8';
        return;
    }

    let score = 0;
    if (val.length >= 6) score += 25;
    if (val.length >= 8) score += 25;
    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score += 25;
    if (/[0-9]/.test(val) || /[^A-Za-z0-9]/.test(val)) score += 25;

    bar.style.width = score + '%';
    if (score <= 25) {
        bar.style.background = '#ef4444';
        txt.textContent = 'Weak';
        txt.style.color = '#ef4444';
    } else if (score <= 50) {
        bar.style.background = '#f59e0b';
        txt.textContent = 'Moderate';
        txt.style.color = '#f59e0b';
    } else if (score <= 75) {
        bar.style.background = '#0284c7';
        txt.textContent = 'Strong';
        txt.style.color = '#0284c7';
    } else {
        bar.style.background = '#10b981';
        txt.textContent = 'Very Strong';
        txt.style.color = '#10b981';
    }
}
</script>

<?php include '../includes/footer.php'; ?>
