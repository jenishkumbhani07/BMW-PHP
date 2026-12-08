<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

// Protect Admin Route
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    include '../includes/header.php';
    echo "<div class='page-wrapper'><div class='alert-box alert-danger'>Access Denied. Administrator credentials required. <a href='login.php'>Login here</a>.</div></div>";
    include '../includes/footer.php';
    exit();
}

$filter = $_GET['status'] ?? 'All';
$msg = '';
if (!empty($_GET['msg'])) {
    $msg = "<div class='alert-box alert-success'>" . htmlspecialchars($_GET['msg']) . "</div>";
}

// Handle Status Update (POST + CSRF + PRG redirect)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status' && isset($_POST['id']) && isset($_POST['status'])) {
    $order_id = intval($_POST['id']);
    $new_status = $_POST['status'];
    $allowed_statuses = ['Pending', 'Confirmed', 'Delivered', 'Completed', 'Cancelled'];

    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } elseif ($order_id > 0 && in_array($new_status, $allowed_statuses, true)) {
        $stmt = $conn->prepare("UPDATE `pre_orders` SET `status` = ? WHERE `id` = ?");
        $stmt->bind_param("si", $new_status, $order_id);
        if ($stmt->execute()) {
            $stmt->close();
            $redir = "admin_orders.php" . ($filter !== 'All' ? "?status=" . urlencode($filter) . "&" : "?") . "msg=" . urlencode("Order #$order_id status updated to $new_status successfully!");
            header("Location: $redir");
            exit();
        }
        $stmt->close();
    }
}

// Handle Delete (POST + CSRF + PRG redirect)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete' && isset($_POST['id'])) {
    $order_id = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } elseif ($order_id > 0) {
        $stmt = $conn->prepare("DELETE FROM `pre_orders` WHERE `id` = ?");
        $stmt->bind_param("i", $order_id);
        if ($stmt->execute()) {
            $stmt->close();
            $redir = "admin_orders.php" . ($filter !== 'All' ? "?status=" . urlencode($filter) . "&" : "?") . "msg=" . urlencode("Pre-Order reservation #$order_id has been removed.");
            header("Location: $redir");
            exit();
        }
        $stmt->close();
    }
}

include '../includes/header.php';

// Counts for filter tabs
$cnt_all = $conn->query("SELECT COUNT(*) as c FROM `pre_orders`")->fetch_assoc()['c'] ?? 0;
$cnt_pending = $conn->query("SELECT COUNT(*) as c FROM `pre_orders` WHERE `status` = 'Pending'")->fetch_assoc()['c'] ?? 0;
$cnt_confirmed = $conn->query("SELECT COUNT(*) as c FROM `pre_orders` WHERE `status` = 'Confirmed'")->fetch_assoc()['c'] ?? 0;
$cnt_delivered = $conn->query("SELECT COUNT(*) as c FROM `pre_orders` WHERE `status` IN ('Delivered', 'Completed')")->fetch_assoc()['c'] ?? 0;
$cnt_cancelled = $conn->query("SELECT COUNT(*) as c FROM `pre_orders` WHERE `status` = 'Cancelled'")->fetch_assoc()['c'] ?? 0;

// Filter (prepared statement)
$filter = $_GET['status'] ?? 'All';
if ($filter !== 'All' && in_array($filter, ['Pending', 'Confirmed', 'Delivered', 'Completed', 'Cancelled'], true)) {
    $st_ord = $conn->prepare("SELECT * FROM `pre_orders` WHERE `status` = ? ORDER BY id DESC");
    $st_ord->bind_param("s", $filter);
    $st_ord->execute();
    $orders = $st_ord->get_result();
} else {
    $orders = $conn->query("SELECT * FROM `pre_orders` ORDER BY id DESC");
}
?>

<div class="admin-page-container">
    <div class="admin-header-row">
        <div class="admin-header-title">
            <span class="section-tag">Sales & Allocation Authority</span>
            <h2>BMW Pre-Order Allocation Control</h2>
            <p>
                Review bespoke customer factory build allocations, manage delivery queue, and confirm reservation commitments.
            </p>
        </div>
        <div class="admin-header-actions">
            <a href="admin_tokens.php" class="btn-outline-bmw">🎫 Token History</a>
            <a href="admin_dashboard.php" class="btn-sm-action btn-blue-outline">&larr; Back to Dashboard</a>
        </div>
    </div>

    <?= $msg ?>

    <!-- FILTER TABS WITH LIVE COUNTS -->
    <div class="admin-filter-bar">
        <a href="admin_orders.php" class="admin-filter-tab <?= ($filter === 'All') ? 'active' : '' ?>">
            All Pre-Orders <span class="admin-filter-count"><?= $cnt_all ?></span>
        </a>
        <a href="admin_orders.php?status=Pending" class="admin-filter-tab <?= ($filter === 'Pending') ? 'active' : '' ?>">
            Pending Verification <span class="admin-filter-count"><?= $cnt_pending ?></span>
        </a>
        <a href="admin_orders.php?status=Confirmed" class="admin-filter-tab <?= ($filter === 'Confirmed') ? 'active' : '' ?>">
            Confirmed Allocations <span class="admin-filter-count"><?= $cnt_confirmed ?></span>
        </a>
        <a href="admin_orders.php?status=Delivered" class="admin-filter-tab <?= ($filter === 'Delivered') ? 'active' : '' ?>">
            Delivered <span class="admin-filter-count"><?= $cnt_delivered ?></span>
        </a>
        <a href="admin_orders.php?status=Cancelled" class="admin-filter-tab <?= ($filter === 'Cancelled') ? 'active' : '' ?>">
            Cancelled <span class="admin-filter-count"><?= $cnt_cancelled ?></span>
        </a>
    </div>

    <!-- PRE-ORDERS TABLE -->
    <div class="admin-card">
        <div class="admin-table-container">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>Booking Ref</th>
                        <th>Client Details</th>
                        <th>Vehicle Model</th>
                        <th>Paint & Hub</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orders && $orders->num_rows > 0): ?>
                        <?php while($order = $orders->fetch_assoc()): ?>
                            <?php 
                                $st = $order['status'];
                                $badge_class = 'status-pending';
                                if ($st === 'Confirmed') $badge_class = 'status-confirmed';
                                elseif ($st === 'Completed' || $st === 'Delivered') $badge_class = 'status-delivered';
                                elseif ($st === 'Cancelled') $badge_class = 'status-cancelled';
                                $initials = strtoupper(substr($order['fullName'], 0, 2));
                            ?>
                            <tr>
                                <td>
                                    <span class="ref-pill"><?= htmlspecialchars($order['bookingRef']) ?></span>
                                    <div style="font-size: 11px; margin-top: 4px; color: #64748b; font-weight: 700;">
                                        🎫 ₹<?= number_format((float)($order['token_amount'] ?? 200000), 0) ?> &bull; <?= htmlspecialchars($order['token_status'] ?? 'Active') ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="client-meta">
                                        <div class="client-avatar"><?= $initials ?></div>
                                        <div>
                                            <div class="client-name"><?= htmlspecialchars($order['fullName']) ?></div>
                                            <div class="client-contact-sub">📞 <?= htmlspecialchars($order['phone']) ?></div>
                                            <div class="client-contact-sub">✉️ <?= htmlspecialchars($order['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="vehicle-meta">
                                        <div class="vehicle-meta-title"><?= htmlspecialchars($order['carModel']) ?></div>
                                        <span class="vehicle-meta-tag"><?= htmlspecialchars($order['allocationTier']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #334155;"><?= htmlspecialchars($order['colorPreference']) ?></div>
                                    <small style="color: var(--bmw-text-muted);"><?= htmlspecialchars($order['city']) ?></small>
                                </td>
                                <td><small style="color: var(--bmw-text-muted);"><?= date('M d, Y', strtotime($order['created_at'])) ?></small></td>
                                <td>
                                    <span class="status-pill <?= $badge_class ?>">
                                        <span class="status-dot"></span>
                                        <?= htmlspecialchars($st) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                        $st_lower = strtolower(trim($st ?? 'pending'));
                                        $available_buttons = [];
                                        if ($st_lower === 'pending') {
                                            $available_buttons = [
                                                'Confirmed' => ['action-btn-confirm', '✓ Confirm', 'Confirm Reservation'],
                                                'Cancelled' => ['action-btn-cancel', '✕ Cancel', 'Cancel Reservation']
                                            ];
                                        } elseif ($st_lower === 'confirmed') {
                                            $available_buttons = [
                                                'Delivered' => ['action-btn-deliver', '⚡ Deliver', 'Mark as Delivered'],
                                                'Completed' => ['action-btn-deliver', '✓ Complete', 'Mark as Completed'],
                                                'Cancelled' => ['action-btn-cancel', '✕ Cancel', 'Cancel Reservation']
                                            ];
                                        } elseif ($st_lower === 'delivered') {
                                            $available_buttons = [
                                                'Completed' => ['action-btn-deliver', '✓ Complete', 'Mark as Completed']
                                            ];
                                        }
                                    ?>
                                    <?php if ($st_lower === 'completed' || $st_lower === 'cancelled'): ?>
                                        <span style="color: #94a3b8; font-size: 12px; font-weight: 700; font-style: italic;">Order Finalized</span>
                                    <?php else: ?>
                                        <div class="actions-flex">
                                            <?php foreach ($available_buttons as $target_st => $btn_meta): ?>
                                                <form method="POST" action="admin_orders.php?status=<?= urlencode($filter) ?>" style="display:inline;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                                                    <input type="hidden" name="status" value="<?= $target_st ?>">
                                                    <button type="submit" class="action-btn-pill <?= $btn_meta[0] ?>" title="<?= $btn_meta[2] ?>" style="cursor:pointer;"><?= $btn_meta[1] ?></button>
                                                </form>
                                            <?php endforeach; ?>
                                            <?php if ($st_lower === 'pending'): ?>
                                                <form method="POST" action="admin_orders.php?status=<?= urlencode($filter) ?>" style="display:inline;" onsubmit="return confirm('Delete this pre-order record?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                                                    <button type="submit" class="action-btn-pill action-btn-delete" title="Delete Pre-Order" style="cursor:pointer;">🗑️ Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align: center; color: var(--bmw-text-muted); padding: 45px;">No pre-order records found under this filter.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
