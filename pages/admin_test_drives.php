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

// Handle Status Update (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status' && isset($_POST['id']) && isset($_POST['status'])) {
    $drive_id = intval($_POST['id']);
    $new_status = strtolower($_POST['status']);
    $allowed_statuses = ['pending', 'approved', 'completed', 'cancelled'];

    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } elseif (in_array($new_status, $allowed_statuses, true)) {
        $stmt = $conn->prepare("UPDATE `test_drives` SET `status` = ? WHERE `id` = ?");
        $stmt->bind_param("si", $new_status, $drive_id);
        if ($stmt->execute()) {
            $msg = "<div class='alert-box alert-success'>Test Drive #$drive_id status updated to <strong>" . ucfirst($new_status) . "</strong> successfully!</div>";
        }
        $stmt->close();
    }
}

// Handle Delete (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete' && isset($_POST['id'])) {
    $drive_id = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } else {
        $stmt = $conn->prepare("DELETE FROM `test_drives` WHERE `id` = ?");
        $stmt->bind_param("i", $drive_id);
        if ($stmt->execute()) {
            $msg = "<div class='alert-box alert-success'>Test Drive reservation #$drive_id has been removed.</div>";
        }
        $stmt->close();
    }
}

// Counts for filter tabs
$cnt_all = $conn->query("SELECT COUNT(*) as c FROM `test_drives`")->fetch_assoc()['c'] ?? 0;
$cnt_pending = $conn->query("SELECT COUNT(*) as c FROM `test_drives` WHERE `status` = 'pending'")->fetch_assoc()['c'] ?? 0;
$cnt_approved = $conn->query("SELECT COUNT(*) as c FROM `test_drives` WHERE `status` = 'approved'")->fetch_assoc()['c'] ?? 0;
$cnt_completed = $conn->query("SELECT COUNT(*) as c FROM `test_drives` WHERE `status` = 'completed'")->fetch_assoc()['c'] ?? 0;
$cnt_cancelled = $conn->query("SELECT COUNT(*) as c FROM `test_drives` WHERE `status` = 'cancelled'")->fetch_assoc()['c'] ?? 0;

// Filter (prepared statement)
$filter = $_GET['status'] ?? 'All';
$base_sql = "SELECT t.*, u.name as clientName, u.email as clientEmail, c.model_name as carModel, c.image_url as carImage 
        FROM `test_drives` t 
        LEFT JOIN `users` u ON t.user_id = u.id 
        LEFT JOIN `cars` c ON t.car_id = c.id";

if ($filter !== 'All' && in_array(strtolower($filter), ['pending', 'approved', 'completed', 'cancelled'], true)) {
    $safe_filter = strtolower($filter);
    $st_td = $conn->prepare($base_sql . " WHERE t.`status` = ? ORDER BY t.id DESC");
    $st_td->bind_param("s", $safe_filter);
    $st_td->execute();
    $drives = $st_td->get_result();
} else {
    $drives = $conn->query($base_sql . " ORDER BY t.id DESC");
}
?>

<div class="admin-page-container">
    <div class="admin-header-row">
        <div class="admin-header-title">
            <span class="section-tag">Concierge & Drive Operations</span>
            <h2>BMW VIP Test Drive Reservations</h2>
            <p>
                Review and dispatch track demonstrations, executive chauffeur bookings, and dealership appointments.
            </p>
        </div>
        <div class="admin-header-actions">
            <a href="admin_dashboard.php" class="btn-sm-action btn-blue-outline">&larr; Back to Dashboard</a>
        </div>
    </div>

    <?= $msg ?>

    <!-- FILTER TABS WITH LIVE COUNTS -->
    <div class="admin-filter-bar">
        <a href="admin_test_drives.php" class="admin-filter-tab <?= ($filter === 'All') ? 'active' : '' ?>">
            All Bookings <span class="admin-filter-count"><?= $cnt_all ?></span>
        </a>
        <a href="admin_test_drives.php?status=pending" class="admin-filter-tab <?= (strtolower($filter) === 'pending') ? 'active' : '' ?>">
            Pending Review <span class="admin-filter-count"><?= $cnt_pending ?></span>
        </a>
        <a href="admin_test_drives.php?status=approved" class="admin-filter-tab <?= (strtolower($filter) === 'approved') ? 'active' : '' ?>">
            Approved Sessions <span class="admin-filter-count"><?= $cnt_approved ?></span>
        </a>
        <a href="admin_test_drives.php?status=completed" class="admin-filter-tab <?= (strtolower($filter) === 'completed') ? 'active' : '' ?>">
            Completed <span class="admin-filter-count"><?= $cnt_completed ?></span>
        </a>
        <a href="admin_test_drives.php?status=cancelled" class="admin-filter-tab <?= (strtolower($filter) === 'cancelled') ? 'active' : '' ?>">
            Cancelled <span class="admin-filter-count"><?= $cnt_cancelled ?></span>
        </a>
    </div>

    <!-- TEST DRIVES TABLE -->
    <div class="admin-card">
        <div class="admin-table-container">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Client Details</th>
                        <th>BMW Vehicle</th>
                        <th>Booking Date</th>
                        <th>Created At</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($drives && $drives->num_rows > 0): ?>
                        <?php while($drive = $drives->fetch_assoc()): ?>
                            <?php 
                                $dst = strtolower($drive['status'] ?? 'pending');
                                $badge_class = 'status-pending';
                                if ($dst === 'approved') $badge_class = 'status-confirmed';
                                elseif ($dst === 'completed') $badge_class = 'status-completed';
                                elseif ($dst === 'cancelled') $badge_class = 'status-cancelled';
                                $initials = strtoupper(substr($drive['clientName'] ?? 'Client', 0, 2));
                            ?>
                            <tr>
                                <td><span class="ref-pill">#TD-<?= $drive['id'] ?></span></td>
                                <td>
                                    <div class="client-meta">
                                        <div class="client-avatar" style="background: linear-gradient(135deg, #10b981, #059669);"><?= $initials ?></div>
                                        <div>
                                            <div class="client-name"><?= htmlspecialchars($drive['clientName'] ?? 'Guest Client') ?></div>
                                            <div class="client-contact-sub">✉️ <?= htmlspecialchars($drive['clientEmail'] ?? 'N/A') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="vehicle-meta">
                                        <div class="vehicle-meta-title"><?= htmlspecialchars($drive['carModel'] ?? 'Vehicle #' . $drive['car_id']) ?></div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--bmw-dark);"><?= htmlspecialchars($drive['booking_date']) ?></div>
                                    <?php if (!empty($drive['booking_time'])): ?>
                                        <small style="color: #0879d1; font-weight: 700;">🕒 <?= htmlspecialchars($drive['booking_time']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><small style="color: var(--bmw-text-muted);"><?= date('M d, Y', strtotime($drive['created_at'])) ?></small></td>
                                <td>
                                    <span class="status-pill <?= $badge_class ?>">
                                        <span class="status-dot"></span>
                                        <?= htmlspecialchars(ucfirst($dst)) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($dst === 'completed' || $dst === 'cancelled'): ?>
                                        <span style="color: #94a3b8; font-size: 12px; font-weight: 700; font-style: italic;">Session Finalized</span>
                                    <?php else: ?>
                                        <div class="actions-flex">
                                            <?php if ($dst === 'pending'): ?>
                                                <form method="POST" action="admin_test_drives.php?status=<?= urlencode($filter) ?>" style="display:inline;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="id" value="<?= (int)$drive['id'] ?>">
                                                    <input type="hidden" name="status" value="approved">
                                                    <button type="submit" class="action-btn-pill action-btn-confirm" style="cursor:pointer;">✓ Approve</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($dst === 'approved'): ?>
                                                <form method="POST" action="admin_test_drives.php?status=<?= urlencode($filter) ?>" style="display:inline;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="id" value="<?= (int)$drive['id'] ?>">
                                                    <input type="hidden" name="status" value="completed">
                                                    <button type="submit" class="action-btn-pill action-btn-deliver" style="cursor:pointer;">🏁 Complete</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" action="admin_test_drives.php?status=<?= urlencode($filter) ?>" style="display:inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="id" value="<?= (int)$drive['id'] ?>">
                                                <input type="hidden" name="status" value="cancelled">
                                                <button type="submit" class="action-btn-pill action-btn-cancel" title="Cancel Booking" style="cursor:pointer;">✕ Cancel</button>
                                            </form>
                                            <?php if ($dst === 'pending'): ?>
                                                <form method="POST" action="admin_test_drives.php?status=<?= urlencode($filter) ?>" style="display:inline;" onsubmit="return confirm('Delete this test drive booking?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int)$drive['id'] ?>">
                                                    <button type="submit" class="action-btn-pill action-btn-delete" title="Delete Booking" style="cursor:pointer;">🗑️ Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align: center; color: var(--bmw-text-muted); padding: 45px;">No test drive reservations found under this filter.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
