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

// Handle review approval (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'approve' && isset($_POST['id'])) {
    $rev_id = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } else {
        $stmt = $conn->prepare("UPDATE `reviews` SET `status` = 'approved' WHERE `id` = ?");
        $stmt->bind_param("i", $rev_id);
        if ($stmt->execute()) {
            $msg = "<div class='alert-box alert-success'>Review #$rev_id has been approved for live showcase.</div>";
        }
        $stmt->close();
    }
}

// Handle review rejection (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reject' && isset($_POST['id'])) {
    $rev_id = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } else {
        $stmt = $conn->prepare("UPDATE `reviews` SET `status` = 'rejected' WHERE `id` = ?");
        $stmt->bind_param("i", $rev_id);
        if ($stmt->execute()) {
            $msg = "<div class='alert-box alert-success'>Review #$rev_id has been rejected and hidden from public showcase.</div>";
        }
        $stmt->close();
    }
}

// Handle review delete (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete' && isset($_POST['id'])) {
    $rev_id = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } else {
        $stmt = $conn->prepare("DELETE FROM `reviews` WHERE `id` = ?");
        $stmt->bind_param("i", $rev_id);
        if ($stmt->execute()) {
            $msg = "<div class='alert-box alert-success'>Review #$rev_id has been removed.</div>";
        }
        $stmt->close();
    }
}

// Counts
$cnt_all = $conn->query("SELECT COUNT(*) as c FROM `reviews`")->fetch_assoc()['c'] ?? 0;
$cnt_approved = $conn->query("SELECT COUNT(*) as c FROM `reviews` WHERE `status` = 'approved'")->fetch_assoc()['c'] ?? 0;
$cnt_pending = $conn->query("SELECT COUNT(*) as c FROM `reviews` WHERE `status` = 'pending'")->fetch_assoc()['c'] ?? 0;
$cnt_rejected = $conn->query("SELECT COUNT(*) as c FROM `reviews` WHERE `status` = 'rejected'")->fetch_assoc()['c'] ?? 0;

$filter = $_GET['status'] ?? 'All';
$sql = "SELECT r.*, c.model_name FROM `reviews` r LEFT JOIN `cars` c ON r.car_id = c.id WHERE 1=1";
if ($filter === 'approved') {
    $sql .= " AND r.status = 'approved'";
} elseif ($filter === 'pending') {
    $sql .= " AND r.status = 'pending'";
} elseif ($filter === 'rejected') {
    $sql .= " AND r.status = 'rejected'";
}
$sql .= " ORDER BY r.id DESC";
$reviews = $conn->query($sql);
?>

<div class="admin-page-container">
    <div class="admin-header-row">
        <div class="admin-header-title">
            <span class="section-tag">Public Relations & Reputation</span>
            <h2>Customer Reviews Moderation</h2>
            <p>Manage authentic feedback, customer ratings, and verified testimonials submitted by BMW owners.</p>
        </div>
        <div class="admin-header-actions">
            <a href="reviews.php" class="btn-primary-bmw" target="_blank">🌐 Live Reviews Page &rarr;</a>
        </div>
    </div>

    <?= $msg ?>

    <!-- FILTER BAR -->
    <div class="admin-filter-bar">
        <a href="admin_reviews.php" class="admin-filter-tab <?= ($filter == 'All') ? 'active' : '' ?>">
            All Reviews <span class="admin-filter-count"><?= $cnt_all ?></span>
        </a>
        <a href="admin_reviews.php?status=approved" class="admin-filter-tab <?= ($filter == 'approved') ? 'active' : '' ?>">
            Approved <span class="admin-filter-count"><?= $cnt_approved ?></span>
        </a>
        <a href="admin_reviews.php?status=pending" class="admin-filter-tab <?= ($filter == 'pending') ? 'active' : '' ?>">
            Pending Moderation <span class="admin-filter-count"><?= $cnt_pending ?></span>
        </a>
        <a href="admin_reviews.php?status=rejected" class="admin-filter-tab <?= ($filter == 'rejected') ? 'active' : '' ?>">
            Rejected <span class="admin-filter-count"><?= $cnt_rejected ?></span>
        </a>
    </div>

    <!-- REVIEWS TABLE -->
    <div class="admin-card">
        <div class="admin-card-head">
            <h3><span>⭐</span> Reviews & Rating Submissions (<?= $reviews->num_rows ?>)</h3>
        </div>
        <div class="admin-table-container">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Reviewer</th>
                        <th>Vehicle Model</th>
                        <th>Rating</th>
                        <th>Title & Testimonial</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($reviews && $reviews->num_rows > 0): ?>
                        <?php while($r = $reviews->fetch_assoc()): ?>
                            <tr>
                                <td>#REV-<?= $r['id'] ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($r['reviewer_name']) ?></strong><br>
                                    <small style="color:#64748b;"><?= htmlspecialchars($r['reviewer_email']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($r['model_name'] ?? 'General Experience') ?></td>
                                <td>
                                    <span style="color:#d97706; font-weight:800; font-size:14px;">
                                        <?= str_repeat('★', $r['rating']) ?>
                                    </span>
                                    <small>(<?= $r['rating'] ?>/5)</small>
                                </td>
                                <td style="max-width: 320px;">
                                    <strong>"<?= htmlspecialchars($r['title']) ?>"</strong>
                                    <p style="font-size:12px; color:#475569; margin-top:4px; line-height:1.4;">
                                        <?= htmlspecialchars(mb_strimwidth($r['comment'], 0, 140, '...')) ?>
                                    </p>
                                </td>
                                <td>
                                    <?php if($r['status'] === 'approved'): ?>
                                        <span class="status-pill status-confirmed"><span class="status-dot"></span> Approved</span>
                                    <?php elseif($r['status'] === 'rejected'): ?>
                                        <span class="status-pill status-cancelled"><span class="status-dot"></span> Rejected</span>
                                    <?php else: ?>
                                        <span class="status-pill status-pending"><span class="status-dot"></span> Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td><small style="color:#64748b;"><?= date('M d, Y', strtotime($r['created_at'])) ?></small></td>
                                <td>
                                    <div class="actions-flex">
                                        <?php if($r['status'] !== 'approved'): ?>
                                            <form method="POST" action="admin_reviews.php?status=<?= urlencode($filter) ?>" style="display:inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                                <button type="submit" class="action-btn-pill action-btn-confirm" style="cursor:pointer;">✓ Approve</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if($r['status'] !== 'rejected'): ?>
                                            <form method="POST" action="admin_reviews.php?status=<?= urlencode($filter) ?>" style="display:inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                                <button type="submit" class="action-btn-pill action-btn-cancel" style="cursor:pointer;">✕ Reject</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" action="admin_reviews.php?status=<?= urlencode($filter) ?>" style="display:inline;" onsubmit="return confirm('Permanently delete this review?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                            <button type="submit" class="action-btn-pill action-btn-delete" style="cursor:pointer;">✕ Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px; color: #64748b;">
                                No customer reviews found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
