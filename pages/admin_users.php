<?php
require_once '../config/db.php';
include '../includes/header.php';

// Protect Admin Route
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<div class='page-wrapper'><div class='alert-box alert-danger'>Access Denied. Administrator credentials required. <a href='login.php'>Login here</a>.</div></div>";
    include '../includes/footer.php';
    exit();
}

$msg = '';

// Handle Role Change (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_role' && isset($_POST['id'])) {
    $uid = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } elseif ($uid === intval($_SESSION['user_id'])) {
        $msg = "<div class='alert-box alert-danger'>Security Protection: You cannot alter your own active administrator role.</div>";
    } else {
        $st_u = $conn->prepare("SELECT role FROM `users` WHERE `id` = ?");
        $st_u->bind_param("i", $uid);
        $st_u->execute();
        $u = $st_u->get_result()->fetch_assoc();
        $st_u->close();
        if ($u) {
            $new_role = ($u['role'] === 'admin') ? 'customer' : 'admin';
            $stmt = $conn->prepare("UPDATE `users` SET `role` = ? WHERE `id` = ?");
            $stmt->bind_param("si", $new_role, $uid);
            if ($stmt->execute()) {
                $msg = "<div class='alert-box alert-success'>User #$uid role changed to <strong>$new_role</strong>!</div>";
            }
            $stmt->close();
        }
    }
}

// Handle User Deletion (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_user' && isset($_POST['id'])) {
    $uid = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } elseif ($uid === intval($_SESSION['user_id'])) {
        $msg = "<div class='alert-box alert-danger'>Security Protection: You cannot delete your own active administrator account.</div>";
    } else {
        $stmt = $conn->prepare("DELETE FROM `users` WHERE `id` = ?");
        $stmt->bind_param("i", $uid);
        if ($stmt->execute()) {
            $msg = "<div class='alert-box alert-success'>User account #$uid has been removed.</div>";
        }
        $stmt->close();
    }
}

// Handle Create New User (POST + CSRF + validation)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $fullName = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'customer';

    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } elseif (empty($fullName) || empty($email) || empty($password)) {
        $msg = "<div class='alert-box alert-danger'>All fields are required to provision a user account.</div>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "<div class='alert-box alert-danger'>Please provide a valid email address.</div>";
    } elseif (strlen($password) < 6) {
        $msg = "<div class='alert-box alert-danger'>Password must be at least 6 characters long.</div>";
    } elseif (!in_array($role, ['customer', 'admin'], true)) {
        $msg = "<div class='alert-box alert-danger'>Invalid role selected.</div>";
    } else {
        $check = $conn->prepare("SELECT id FROM `users` WHERE `email` = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $msg = "<div class='alert-box alert-danger'>An account with that email address already exists.</div>";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $fullName, $email, $hashed, $role);
            if ($stmt->execute()) {
                $msg = "<div class='alert-box alert-success'>New user <strong>" . htmlspecialchars($fullName) . "</strong> created with role <strong>$role</strong>!</div>";
            }
            $stmt->close();
        }
        $check->close();
    }
}

$users = $conn->query("SELECT `id`, `name`, `name` AS `fullName`, `email`, `role`, `created_at` FROM `users` ORDER BY `id` ASC");
?>

<div class="admin-page-container">
    <div class="admin-header-row">
        <div class="admin-header-title">
            <span class="section-tag">Security & Identity Authority</span>
            <h2>BMW User Accounts & Role Permissions</h2>
            <p>
                Manage portal administrator privileges, client login accounts, and provision new credentials.
            </p>
        </div>
        <div class="admin-header-actions">
            <a href="admin_dashboard.php" class="btn-sm-action btn-blue-outline">&larr; Back to Dashboard</a>
        </div>
    </div>

    <?= $msg ?>

    <!-- USERS TABLE CARD -->
    <div class="admin-card">
        <div class="admin-card-head">
            <h3><span>👥</span> Registered Portal Accounts (<?= $users ? $users->num_rows : 0 ?>)</h3>
        </div>
        <div class="admin-table-container">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>User Profile</th>
                        <th>Email Address</th>
                        <th>Role Authority</th>
                        <th>Member Since</th>
                        <th>Change Role</th>
                        <th>Delete</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($u = $users->fetch_assoc()): ?>
                        <?php 
                            $is_self = ($u['id'] == $_SESSION['user_id']);
                            $initials = strtoupper(substr($u['name'], 0, 2));
                        ?>
                        <tr>
                            <td><span class="ref-pill">#USR-<?= $u['id'] ?></span></td>
                            <td>
                                <div class="client-meta">
                                    <div class="client-avatar" style="background: <?= ($u['role'] === 'admin') ? 'linear-gradient(135deg, #ef4444, #b91c1c)' : 'linear-gradient(135deg, #0879d1, #005fa8)' ?>;">
                                        <?= $initials ?>
                                    </div>
                                    <div>
                                        <div class="client-name"><?= htmlspecialchars($u['name']) ?></div>
                                        <div class="client-contact-sub"><?= ($u['role'] === 'admin') ? 'Executive Administrator' : 'Verified BMW Client' ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><small style="color: var(--bmw-dark); font-weight: 600;"><?= htmlspecialchars($u['email']) ?></small></td>
                            <td>
                                <?php if($u['role'] === 'admin'): ?>
                                    <span class="status-pill status-delivered">
                                        <span class="status-dot"></span> Admin Executive
                                    </span>
                                <?php else: ?>
                                    <span class="status-pill status-confirmed">
                                        <span class="status-dot"></span> Customer
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><small style="color: var(--bmw-text-muted);"><?= date('M d, Y', strtotime($u['created_at'])) ?></small></td>
                            <td>
                                <?php if (!$is_self): ?>
                                    <form method="POST" action="admin_users.php" style="display:inline;" onsubmit="return confirm('<?= ($u['role'] === 'admin') ? 'Demote this admin to regular customer?' : 'Grant full Administrator authority to this user?' ?>');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_role">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <?php if ($u['role'] === 'admin'): ?>
                                            <button type="submit" class="action-btn-pill action-btn-cancel" style="cursor:pointer;">
                                                Demote to Customer
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="action-btn-pill action-btn-confirm" style="cursor:pointer;">
                                                Grant Admin Authority
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                <?php else: ?>
                                    <a href="admin_profile.php" class="action-btn-pill action-btn-edit" title="Manage your admin profile and change password">
                                        🔑 Change Password
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$is_self): ?>
                                    <form method="POST" action="admin_users.php" style="display:inline;" onsubmit="return confirm('Permanently delete this user account?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="action-btn-pill action-btn-delete" style="cursor:pointer;">
                                            🗑️
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="status-pill status-confirmed" style="font-size: 10.5px; padding: 2px 8px;">You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PROVISION NEW USER FORM -->
    <div class="admin-card">
        <div class="admin-card-head">
            <h3><span>👤</span> Provision New BMW User / Administrator Account</h3>
        </div>
        <div style="padding: 30px;">
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="create_user" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="fullName" class="form-control-bmw" placeholder="e.g. Rahul Sharma" required>
                    </div>

                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" class="form-control-bmw" placeholder="rahul@bmw.com" required>
                    </div>

                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" class="form-control-bmw" placeholder="••••••••" required>
                    </div>

                    <div class="form-group">
                        <label>Role Authority *</label>
                        <select name="role" class="form-control-bmw" required>
                            <option value="customer">Customer (Standard Client Portal Access)</option>
                            <option value="admin">Administrator (Full Executive Management Authority)</option>
                        </select>
                    </div>

                    <div class="form-group full-width" style="margin-top: 10px;">
                        <button type="submit" class="btn-primary-bmw" style="padding: 13px 28px;">
                            + Provision Account
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
