<?php
require_once '../config/db.php';
include '../includes/header.php';

// Protect Admin Route
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo "<div class='page-wrapper'><div class='alert-box alert-danger'>Access Denied. Administrator credentials required. <a href='login.php'>Login here</a>.</div></div>";
    include '../includes/footer.php';
    exit();
}

$msg = '';
$admin_name = $_SESSION['fullName'] ?? $_SESSION['name'] ?? 'BMW Admin';

// Handle Manual Token Removal (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_token' && isset($_POST['id'])) {
    $tok_id = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } elseif ($tok_id > 0) {
        $st_find = $conn->prepare("SELECT `pre_order_id`, `booking_ref` FROM `token_history` WHERE `id` = ? LIMIT 1");
        $st_find->bind_param("i", $tok_id);
        $st_find->execute();
        $tok_row = $st_find->get_result()->fetch_assoc();
        $st_find->close();

        if ($tok_row) {
            $st_upd = $conn->prepare("UPDATE `token_history` SET `status` = 'Removed', `removed_at` = NOW(), `removed_by` = ? WHERE `id` = ?");
            $st_upd->bind_param("si", $admin_name, $tok_id);
            if ($st_upd->execute()) {
                if (!empty($tok_row['pre_order_id'])) {
                    $po_id = (int)$tok_row['pre_order_id'];
                    $st_po = $conn->prepare("UPDATE `pre_orders` SET `token_status` = 'Removed' WHERE `id` = ?");
                    $st_po->bind_param("i", $po_id);
                    $st_po->execute();
                    $st_po->close();
                }
                $msg = "<div class='alert-box alert-success'>Token for <strong>" . htmlspecialchars($tok_row['booking_ref']) . "</strong> has been removed from active tokens and archived in history.</div>";
            }
            $st_upd->close();
        }
    }
}

// Handle Permanent Delete of History Row (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_history' && isset($_POST['id'])) {
    $tok_id = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } elseif ($tok_id > 0) {
        $st_del = $conn->prepare("DELETE FROM `token_history` WHERE `id` = ?");
        $st_del->bind_param("i", $tok_id);
        if ($st_del->execute()) {
            $msg = "<div class='alert-box alert-success'>Token history record #$tok_id deleted.</div>";
        }
        $st_del->close();
    }
}

// KPI Counts
$cnt_all = $conn->query("SELECT COUNT(*) as c FROM `token_history`")->fetch_assoc()['c'] ?? 0;
$cnt_active = $conn->query("SELECT COUNT(*) as c FROM `token_history` WHERE `status` = 'Active'")->fetch_assoc()['c'] ?? 0;
$cnt_expired = $conn->query("SELECT COUNT(*) as c FROM `token_history` WHERE `status` = 'Expired'")->fetch_assoc()['c'] ?? 0;
$cnt_removed = $conn->query("SELECT COUNT(*) as c FROM `token_history` WHERE `status` = 'Removed'")->fetch_assoc()['c'] ?? 0;
$active_escrow = $conn->query("SELECT SUM(token_amount) as s FROM `token_history` WHERE `status` = 'Active'")->fetch_assoc()['s'] ?? 0;

$filter = $_GET['status'] ?? 'All';
$tok_base_sql = "SELECT t.*, COALESCE(c.image_url, c2.image_url, '') AS image_url, COALESCE(c.series, c2.series, '') AS series
                 FROM `token_history` t
                 LEFT JOIN `pre_orders` p ON t.pre_order_id = p.id
                 LEFT JOIN `cars` c ON p.car_id = c.id
                 LEFT JOIN `cars` c2 ON (p.car_id IS NULL AND t.car_model = c2.model_name)";
if ($filter !== 'All' && in_array($filter, ['Active', 'Expired', 'Removed'], true)) {
    $st_list = $conn->prepare($tok_base_sql . " WHERE t.`status` = ? GROUP BY t.`id` ORDER BY t.`id` DESC");
    $st_list->bind_param("s", $filter);
    $st_list->execute();
    $tokens = $st_list->get_result();
} else {
    $tokens = $conn->query($tok_base_sql . " GROUP BY t.`id` ORDER BY t.`id` DESC");
}
?>

<div class="admin-page-container">
    <div class="admin-header-row">
        <div class="admin-header-title">
            <span class="section-tag">Booking Token &amp; 3-Day Escrow Control</span>
            <h2>BMW Pre-Order Token History</h2>
            <p>
                Track ₹2,00,000 booking tokens issued on pre-orders. Active tokens expire automatically after 3 days or can be manually removed.
            </p>
        </div>
        <div class="admin-header-actions">
            <a href="admin_orders.php" class="btn-outline-bmw">⚡ Pre-Orders</a>
            <a href="admin_dashboard.php" class="btn-sm-action btn-blue-outline">&larr; Dashboard</a>
        </div>
    </div>

    <?= $msg ?>

    <!-- KPI METRICS -->
    <div class="kpi-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 28px;">
        <div class="kpi-card" style="border-left: 4px solid #0879d1;">
            <div class="kpi-icon icon-blue">🎫</div>
            <div class="kpi-info">
                <h3><?= (int)$cnt_all ?></h3>
                <p>Total Tokens Issued</p>
            </div>
        </div>
        <div class="kpi-card" style="border-left: 4px solid #16a34a;">
            <div class="kpi-icon icon-emerald">✓</div>
            <div class="kpi-info">
                <h3><?= (int)$cnt_active ?></h3>
                <p>Active Tokens (3-Day Window)</p>
            </div>
        </div>
        <div class="kpi-card" style="border-left: 4px solid #d97706;">
            <div class="kpi-icon icon-amber">⏳</div>
            <div class="kpi-info">
                <h3><?= (int)($cnt_expired + $cnt_removed) ?></h3>
                <p>Expired / Removed Tokens</p>
            </div>
        </div>
        <div class="kpi-card" style="border-left: 4px solid #7c3aed;">
            <div class="kpi-icon icon-purple" style="background:#f3e8ff; color:#7c3aed;">💰</div>
            <div class="kpi-info">
                <h3><?= formatPriceInLakhCrore($active_escrow) ?></h3>
                <p>Active Token Escrow</p>
            </div>
        </div>
    </div>

    <!-- FILTER TABS -->
    <div class="admin-filter-bar">
        <a href="admin_tokens.php" class="admin-filter-tab <?= ($filter === 'All') ? 'active' : '' ?>">
            All History <span class="admin-filter-count"><?= (int)$cnt_all ?></span>
        </a>
        <a href="admin_tokens.php?status=Active" class="admin-filter-tab <?= ($filter === 'Active') ? 'active' : '' ?>">
            Active <span class="admin-filter-count"><?= (int)$cnt_active ?></span>
        </a>
        <a href="admin_tokens.php?status=Expired" class="admin-filter-tab <?= ($filter === 'Expired') ? 'active' : '' ?>">
            Expired (3+ Days) <span class="admin-filter-count"><?= (int)$cnt_expired ?></span>
        </a>
        <a href="admin_tokens.php?status=Removed" class="admin-filter-tab <?= ($filter === 'Removed') ? 'active' : '' ?>">
            Removed <span class="admin-filter-count"><?= (int)$cnt_removed ?></span>
        </a>
    </div>

    <!-- TOKEN HISTORY TABLE -->
    <div class="admin-card">
        <div class="admin-card-head">
            <h3><span>🎫</span> Booking Token Ledger (<?= $tokens ? $tokens->num_rows : 0 ?>)</h3>
        </div>
        <div class="admin-table-container">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>Booking Ref</th>
                        <th>Customer</th>
                        <th>Vehicle Model</th>
                        <th>Token Amount</th>
                        <th>Issued</th>
                        <th>3-Day Expiry</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($tokens && $tokens->num_rows > 0): ?>
                        <?php while ($t = $tokens->fetch_assoc()): ?>
                            <?php
                                $st = $t['status'];
                                $badge_class = 'status-pending';
                                if ($st === 'Active') $badge_class = 'status-confirmed';
                                elseif ($st === 'Removed' || $st === 'Expired') $badge_class = 'status-cancelled';

                                $now_ts = time();
                                $exp_ts = strtotime($t['expires_at']);
                                $diff_sec = $exp_ts - $now_ts;
                                $time_label = '';
                                if ($st === 'Active' && $diff_sec > 0) {
                                    $days = floor($diff_sec / 86400);
                                    $hrs = floor(($diff_sec % 86400) / 3600);
                                    $time_label = "{$days}d {$hrs}h left";
                                } elseif ($st === 'Expired') {
                                    $time_label = "Expired after 3 days";
                                } else {
                                    $time_label = "Removed" . (!empty($t['removed_by']) ? " by " . $t['removed_by'] : "");
                                }
                            ?>
                            <tr>
                                <td><span class="ref-pill"><?= htmlspecialchars($t['booking_ref']) ?></span></td>
                                <td>
                                    <div class="client-name"><?= htmlspecialchars($t['customer_name']) ?></div>
                                    <div class="client-contact-sub">✉️ <?= htmlspecialchars($t['customer_email']) ?></div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <img src="<?= htmlspecialchars(resolveCarImageUrl($t['image_url'] ?? '', $base_url)) ?>" alt="<?= htmlspecialchars($t['car_model']) ?>" style="width: 68px; height: 46px; object-fit: cover; border-radius: 8px; border: 1px solid #cbd5e1; flex-shrink: 0; background: #f8fafc;" onerror="this.src='<?= $base_url ?>assets/images/BMW4sedan.jpg'">
                                        <div>
                                            <strong style="display: block; color: #0f172a; font-size: 13.5px;"><?= htmlspecialchars($t['car_model']) ?></strong>
                                            <?php if (!empty($t['series'])): ?>
                                                <span class="vehicle-meta-tag" style="margin-top: 3px;"><?= htmlspecialchars($t['series']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><strong style="color: #0879d1;">₹<?= number_format((float)$t['token_amount'], 0) ?></strong></td>
                                <td><small style="color: #64748b;"><?= date('M d, Y h:i A', strtotime($t['issued_at'])) ?></small></td>
                                <td>
                                    <div style="font-size: 12.5px; font-weight: 700; color: #0f172a;"><?= date('M d, Y h:i A', $exp_ts) ?></div>
                                    <small style="color: <?= ($st === 'Active') ? '#16a34a' : '#dc2626' ?>; font-weight: 700;"><?= htmlspecialchars($time_label) ?></small>
                                </td>
                                <td>
                                    <span class="status-pill <?= $badge_class ?>">
                                        <span class="status-dot"></span> <?= htmlspecialchars($st) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="actions-flex">
                                        <?php if ($st === 'Active'): ?>
                                            <form method="POST" action="admin_tokens.php?status=<?= urlencode($filter) ?>" style="display:inline;" onsubmit="return confirm('Remove this active ₹2,00,000 booking token?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="remove_token">
                                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                                <button type="submit" class="action-btn-pill action-btn-cancel" style="cursor:pointer;">✕ Remove Token</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" action="admin_tokens.php?status=<?= urlencode($filter) ?>" style="display:inline;" onsubmit="return confirm('Delete this token history record permanently?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_history">
                                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                            <button type="submit" class="action-btn-pill action-btn-delete" style="cursor:pointer;">🗑️</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 45px; color: #64748b;">
                                No booking token records found under this filter.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
