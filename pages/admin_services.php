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

// Handle Status Update (POST + CSRF + allowlist)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status' && isset($_POST['id']) && isset($_POST['status'])) {
    $sid = intval($_POST['id']);
    $st = $_POST['status'];
    $allowed_statuses = ['Pending', 'Confirmed', 'In Service', 'Completed', 'Cancelled'];
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } elseif (in_array($st, $allowed_statuses, true)) {
        $stmt = $conn->prepare("UPDATE `service_bookings` SET `status` = ? WHERE `id` = ?");
        $stmt->bind_param("si", $st, $sid);
        if ($stmt->execute()) {
            $msg = "<div class='alert-box alert-success'>Service booking #$sid updated to <strong>" . htmlspecialchars($st) . "</strong>.</div>";
        }
        $stmt->close();
    }
}

// Handle Delete (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete' && isset($_POST['id'])) {
    $sid = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } else {
        $stmt = $conn->prepare("DELETE FROM `service_bookings` WHERE `id` = ?");
        $stmt->bind_param("i", $sid);
        if ($stmt->execute()) {
            $msg = "<div class='alert-box alert-success'>Service record #$sid removed.</div>";
        }
        $stmt->close();
    }
}

// Counts
$cnt_all = $conn->query("SELECT COUNT(*) as c FROM `service_bookings`")->fetch_assoc()['c'] ?? 0;
$cnt_pending = $conn->query("SELECT COUNT(*) as c FROM `service_bookings` WHERE `status` = 'Pending'")->fetch_assoc()['c'] ?? 0;
$cnt_confirmed = $conn->query("SELECT COUNT(*) as c FROM `service_bookings` WHERE `status` = 'Confirmed'")->fetch_assoc()['c'] ?? 0;
$cnt_inservice = $conn->query("SELECT COUNT(*) as c FROM `service_bookings` WHERE `status` = 'In Service'")->fetch_assoc()['c'] ?? 0;
$cnt_completed = $conn->query("SELECT COUNT(*) as c FROM `service_bookings` WHERE `status` = 'Completed'")->fetch_assoc()['c'] ?? 0;
$cnt_cancelled = $conn->query("SELECT COUNT(*) as c FROM `service_bookings` WHERE `status` = 'Cancelled'")->fetch_assoc()['c'] ?? 0;

$filter = $_GET['status'] ?? 'All';
if ($filter !== 'All' && in_array($filter, ['Pending', 'Confirmed', 'In Service', 'Completed', 'Cancelled'], true)) {
    $st_srv = $conn->prepare("SELECT * FROM `service_bookings` WHERE `status` = ? ORDER BY id DESC");
    $st_srv->bind_param("s", $filter);
    $st_srv->execute();
    $services = $st_srv->get_result();
} else {
    $services = $conn->query("SELECT * FROM `service_bookings` ORDER BY id DESC");
}
?>

<div class="admin-page-container">
    <div class="admin-header-row">
        <div class="admin-header-title">
            <span class="section-tag">After-Sales & Workshop Operations</span>
            <h2>BMW Certified Service Appointments</h2>
            <p>Track workshop bay allocations, maintenance progress, and customer vehicle handovers.</p>
        </div>
        <div class="admin-header-actions">
            <a href="service_booking.php" class="btn-primary-bmw" target="_blank">+ New Service Slot</a>
        </div>
    </div>

    <?= $msg ?>

    <!-- FILTER BAR -->
    <div class="admin-filter-bar">
        <a href="admin_services.php" class="admin-filter-tab <?= ($filter == 'All') ? 'active' : '' ?>">
            All Services <span class="admin-filter-count"><?= $cnt_all ?></span>
        </a>
        <a href="admin_services.php?status=Pending" class="admin-filter-tab <?= ($filter == 'Pending') ? 'active' : '' ?>">
            Pending <span class="admin-filter-count"><?= $cnt_pending ?></span>
        </a>
        <a href="admin_services.php?status=Pending" class="admin-filter-tab <?= ($filter == 'Pending') ? 'active' : '' ?>">
            Pending <span class="admin-filter-count"><?= $cnt_pending ?></span>
        </a>
        <a href="admin_services.php?status=Confirmed" class="admin-filter-tab <?= ($filter == 'Confirmed') ? 'active' : '' ?>">
            Confirmed <span class="admin-filter-count"><?= $cnt_confirmed ?></span>
        </a>
        <a href="admin_services.php?status=In Service" class="admin-filter-tab <?= ($filter == 'In Service') ? 'active' : '' ?>">
            In Service Bay <span class="admin-filter-count"><?= $cnt_inservice ?></span>
        </a>
        <a href="admin_services.php?status=Completed" class="admin-filter-tab <?= ($filter == 'Completed') ? 'active' : '' ?>">
            Completed <span class="admin-filter-count"><?= $cnt_completed ?></span>
        </a>
        <a href="admin_services.php?status=Cancelled" class="admin-filter-tab <?= ($filter == 'Cancelled') ? 'active' : '' ?>">
            Cancelled <span class="admin-filter-count"><?= $cnt_cancelled ?></span>
        </a>
        <a href="admin_services.php?status=Cancelled" class="admin-filter-tab <?= ($filter == 'Cancelled') ? 'active' : '' ?>">
            Cancelled <span class="admin-filter-count"><?= $cnt_cancelled ?></span>
        </a>
    </div>

    <!-- SERVICES TABLE -->
    <div class="admin-card">
        <div class="admin-card-head">
            <h3><span>🔧</span> Scheduled Workshop Appointments (<?= $services->num_rows ?>)</h3>
        </div>
        <div class="admin-table-container">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>Ref Code</th>
                        <th>Client Details</th>
                        <th>Vehicle & Service Category</th>
                        <th>Appointment Date</th>
                        <th>Workshop Hub</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($services && $services->num_rows > 0): ?>
                        <?php while($s = $services->fetch_assoc()): ?>
                            <?php 
                                $initials = strtoupper(substr($s['fullName'], 0, 2));
                                $st = $s['status'];
                                $badge_class = 'status-pending';
                                if ($st === 'Confirmed') $badge_class = 'status-confirmed';
                                elseif ($st === 'In Service') $badge_class = 'status-pending';
                                elseif ($st === 'Completed') $badge_class = 'status-completed';
                                elseif ($st === 'Cancelled') $badge_class = 'status-cancelled';
                            ?>
                            <tr>
                                <td>
                                    <span class="ref-pill"><?= htmlspecialchars($s['booking_ref']) ?></span>
                                </td>
                                <td>
                                    <div class="client-meta">
                                        <div class="client-avatar" style="background: linear-gradient(135deg, #6366f1, #4338ca);"><?= $initials ?></div>
                                        <div>
                                            <div class="client-name"><?= htmlspecialchars($s['fullName']) ?></div>
                                            <div class="client-contact-sub">📞 <?= htmlspecialchars($s['phone']) ?></div>
                                            <div class="client-contact-sub">✉️ <?= htmlspecialchars($s['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($s['carModel']) ?></strong><br>
                                    <small style="color: #64748b;"><?= htmlspecialchars($s['service_type']) ?></small>
                                </td>
                                <td>
                                    <strong><?= date('M d, Y', strtotime($s['service_date'])) ?></strong>
                                    <?php if (!empty($s['service_time'])): ?>
                                        <small style="display:block; color: #0879d1; font-weight: 700;">🕒 <?= htmlspecialchars($s['service_time']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small style="font-weight: 600; color: #475569;"><?= htmlspecialchars($s['center_city']) ?></small>
                                </td>
                                <td>
                                    <span class="status-pill <?= $badge_class ?>">
                                        <span class="status-dot"></span> <?= htmlspecialchars($st) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php $st_l = strtolower(trim($st ?? 'pending')); ?>
                                    <?php if ($st_l === 'completed' || $st_l === 'cancelled'): ?>
                                        <span style="color: #94a3b8; font-size: 12px; font-weight: 700; font-style: italic;">Service Finalized</span>
                                    <?php else: ?>
                                        <div class="actions-flex" style="min-width: 185px;">
                                            <?php if ($st_l === 'pending'): ?>
                                                <form method="POST" action="admin_services.php?status=<?= urlencode($filter) ?>" style="display:inline;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                    <input type="hidden" name="status" value="Confirmed">
                                                    <button type="submit" class="action-btn-pill action-btn-confirm" title="Confirm Appointment" style="cursor:pointer;">✓ Confirm</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($st_l === 'confirmed'): ?>
                                                <form method="POST" action="admin_services.php?status=<?= urlencode($filter) ?>" style="display:inline;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                    <input type="hidden" name="status" value="In Service">
                                                    <button type="submit" class="action-btn-pill action-btn-edit" title="Move into Service Bay" style="cursor:pointer;">▶ Bay</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($st_l === 'confirmed' || $st_l === 'in service'): ?>
                                                <form method="POST" action="admin_services.php?status=<?= urlencode($filter) ?>" style="display:inline;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                    <input type="hidden" name="status" value="Completed">
                                                    <button type="submit" class="action-btn-pill action-btn-deliver" title="Mark Completed" style="cursor:pointer;">✓ Complete</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" action="admin_services.php?status=<?= urlencode($filter) ?>" style="display:inline;" onsubmit="return confirm('Cancel this service booking?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                <input type="hidden" name="status" value="Cancelled">
                                                <button type="submit" class="action-btn-pill action-btn-cancel" title="Cancel Service" style="cursor:pointer;">✕ Cancel</button>
                                            </form>
                                            <a href="booking_voucher.php?type=service&ref=<?= urlencode($s['booking_ref']) ?>" target="_blank" class="action-btn-pill" style="background:#f1f5f9; color:#334155;">📄 Pass</a>
                                            <?php if ($st_l === 'pending'): ?>
                                                <form method="POST" action="admin_services.php?status=<?= urlencode($filter) ?>" style="display:inline;" onsubmit="return confirm('Delete this record?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                    <button type="submit" class="action-btn-pill action-btn-delete" style="cursor:pointer;">✕</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px; color: #64748b;">
                                No service appointments recorded.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
