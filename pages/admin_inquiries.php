<?php
require_once '../config/db.php';
include '../includes/header.php';

// Protect Admin Route - Only Admin Allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<div class='page-wrapper'><div class='alert-box alert-danger'>Access Denied. Administrator credentials required. <a href='login.php'>Login here</a>.</div></div>";
    include '../includes/footer.php';
    exit();
}

$msg = '';
$reply_receipt = null;

// -------------------------------------------------------------------------
// 1. HANDLE EMAIL REPLY TO USER (POST)
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_email_reply') {
    $inq_id        = intval($_POST['inquiry_id'] ?? 0);
    $reply_subject = trim($_POST['reply_subject'] ?? '');
    $reply_message = trim($_POST['reply_message'] ?? '');
    $admin_name    = $_SESSION['fullName'] ?? $_SESSION['name'] ?? 'BMW Executive Concierge';

    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } elseif ($inq_id <= 0 || empty($reply_subject) || empty($reply_message)) {
        $msg = "<div class='alert-box alert-danger'>Please provide both a subject line and response message for the client.</div>";
    } else {
        // Fetch original inquiry record
        $stmt_inq = $conn->prepare("SELECT * FROM `contacts` WHERE `id` = ?");
        $stmt_inq->bind_param("i", $inq_id);
        $stmt_inq->execute();
        $inquiry = $stmt_inq->get_result()->fetch_assoc();
        $stmt_inq->close();

        if (!$inquiry) {
            $msg = "<div class='alert-box alert-danger'>Inquiry #$inq_id could not be found.</div>";
        } else {
            $toEmail       = $inquiry['email'];
            $recipientName = $inquiry['fullName'];
            $inquiryType   = $inquiry['inquiryType'] ?? 'General Inquiry';
            $origMessage   = $inquiry['message'];

            // Dispatch official BMW concierge email via helper
            $mailResult = sendBmwConciergeEmail($toEmail, $recipientName, $reply_subject, $reply_message, $origMessage, $inquiryType);

            if ($mailResult['success']) {
                // Update database record with reply details
                $stmt_up = $conn->prepare("UPDATE `contacts` SET `reply_message` = ?, `reply_subject` = ?, `reply_status` = 'Replied', `reply_date` = NOW(), `replied_by` = ? WHERE `id` = ?");
                $stmt_up->bind_param("sssi", $reply_message, $reply_subject, $admin_name, $inq_id);
                
                if ($stmt_up->execute()) {
                    $mail_actually_sent = !empty($mailResult['mail_sent']);
                    $reply_receipt = [
                        'id'            => $inq_id,
                        'recipient'     => $recipientName,
                        'email'         => $toEmail,
                        'subject'       => $reply_subject,
                        'message'       => $reply_message,
                        'date'          => date('M d, Y h:i A'),
                        'mail_sent'     => $mail_actually_sent,
                        'plain_body'    => $mailResult['plain'] ?? '',
                        'html_body'     => $mailResult['html'] ?? ''
                    ];

                    if ($mail_actually_sent) {
                        $msg = "<div class='alert-box alert-success' style='display:flex; align-items:center; gap:12px;'>"
                             . "<span style='font-size:22px;'>✉️</span>"
                             . "<div>Official Concierge Email Reply successfully dispatched to <strong>" . htmlspecialchars($recipientName) . "</strong> (&lt;" . htmlspecialchars($toEmail) . "&gt;) and recorded in the management archive!</div>"
                             . "</div>";
                    } else {
                        $msg = "<div class='alert-box alert-warning' style='display:flex; align-items:center; gap:12px; background:#fef3c7; color:#92400e; border:1px solid #fde68a;'>"
                             . "<span style='font-size:22px;'>⚠️</span>"
                             . "<div>Reply saved to the customer portal &amp; archive for <strong>" . htmlspecialchars($recipientName) . "</strong>, but PHP <code>mail()</code> could not dispatch an external email (local SMTP not configured). Use the <strong>Open Desktop Mail</strong> button below if needed.</div>"
                             . "</div>";
                    }
                } else {
                    $msg = "<div class='alert-box alert-danger'>Database update error: " . $conn->error . "</div>";
                }
                $stmt_up->close();
            } else {
                $msg = "<div class='alert-box alert-danger'>Failed to dispatch email: " . htmlspecialchars($mailResult['error'] ?? 'Unknown error') . "</div>";
            }
        }
    }
}

// -------------------------------------------------------------------------
// 2. HANDLE DELETE & STATUS ACTIONS (POST + CSRF)
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete' && isset($_POST['id'])) {
    $inq_id = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } else {
        $stmt = $conn->prepare("DELETE FROM `contacts` WHERE `id` = ?");
        $stmt->bind_param("i", $inq_id);
        if ($stmt->execute()) {
            $msg = "<div class='alert-box alert-success'>Inquiry message #$inq_id has been removed.</div>";
        }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'close' && isset($_POST['id'])) {
    $inq_id = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } else {
        $stmt = $conn->prepare("UPDATE `contacts` SET `reply_status` = 'Closed' WHERE `id` = ?");
        $stmt->bind_param("i", $inq_id);
        if ($stmt->execute()) {
            $msg = "<div class='alert-box alert-success'>Inquiry #$inq_id has been successfully marked as <strong>Closed</strong>.</div>";
        }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reopen' && isset($_POST['id'])) {
    $inq_id = intval($_POST['id']);
    if (!verify_csrf_token()) {
        $msg = "<div class='alert-box alert-danger'>Security verification failed. Please refresh and try again.</div>";
    } else {
        $stmt = $conn->prepare("UPDATE `contacts` SET `reply_status` = 'Pending' WHERE `id` = ?");
        $stmt->bind_param("i", $inq_id);
        if ($stmt->execute()) {
            $msg = "<div class='alert-box alert-success'>Inquiry #$inq_id has been re-opened as <strong>Pending</strong>.</div>";
        }
        $stmt->close();
    }
}

// -------------------------------------------------------------------------
// 3. FILTER TABS & QUERY
// -------------------------------------------------------------------------
$cnt_all     = $conn->query("SELECT COUNT(*) as c FROM `contacts`")->fetch_assoc()['c'] ?? 0;
$cnt_pending = $conn->query("SELECT COUNT(*) as c FROM `contacts` WHERE `reply_status` = 'Pending' OR `reply_status` IS NULL")->fetch_assoc()['c'] ?? 0;
$cnt_replied = $conn->query("SELECT COUNT(*) as c FROM `contacts` WHERE `reply_status` = 'Replied'")->fetch_assoc()['c'] ?? 0;
$cnt_closed  = $conn->query("SELECT COUNT(*) as c FROM `contacts` WHERE `reply_status` = 'Closed'")->fetch_assoc()['c'] ?? 0;

$filter = $_GET['filter'] ?? 'All';
$sql = "SELECT * FROM `contacts` WHERE 1=1";
if ($filter === 'Pending') {
    $sql .= " AND (`reply_status` = 'Pending' OR `reply_status` IS NULL)";
} elseif ($filter === 'Replied') {
    $sql .= " AND `reply_status` = 'Replied'";
} elseif ($filter === 'Closed') {
    $sql .= " AND `reply_status` = 'Closed'";
}
$sql .= " ORDER BY id DESC";

$inquiries = $conn->query($sql);
$displayed_count = $inquiries ? $inquiries->num_rows : 0;
?>

<style>
/* Executive Modal & Reply Drawer Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(4px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 2000;
    padding: 20px;
}
.modal-overlay.active {
    display: flex;
}
.modal-container {
    background: #ffffff;
    border-radius: 14px;
    width: 100%;
    max-width: 680px;
    box-shadow: 0 20px 45px rgba(0,0,0,0.3);
    border: 1px solid #cbd5e1;
    overflow: hidden;
    animation: modalPop 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes modalPop {
    from { transform: scale(0.95); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}
.modal-header {
    background: linear-gradient(135deg, #090e1a 0%, #1e293b 100%);
    padding: 20px 26px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 3px solid #0879d1;
}
.modal-header h3 {
    color: #ffffff;
    font-size: 18px;
    font-weight: 800;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}
.modal-header .btn-close-modal {
    background: none;
    border: none;
    color: #94a3b8;
    font-size: 24px;
    line-height: 1;
    cursor: pointer;
    transition: 0.2s ease;
}
.modal-header .btn-close-modal:hover {
    color: #ffffff;
}
.modal-body {
    padding: 26px;
    max-height: 75vh;
    overflow-y: auto;
}
.modal-footer {
    padding: 16px 26px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    gap: 12px;
}
.inquiry-snippet-box {
    background: #f0f9ff;
    border: 1px solid #bae6fd;
    border-radius: 8px;
    padding: 14px 16px;
    margin-bottom: 20px;
    font-size: 13px;
    color: #0369a1;
}
</style>

<div class="admin-page-container">
    <!-- ADMIN HEADER ROW -->
    <div class="admin-header-row">
        <div class="admin-header-title">
            <span class="section-tag">Client Communications Operations</span>
            <h2>BMW Concierge Inquiries & Client Email Response Console</h2>
            <p>
                Review inbound driver inquiries and compose official BMW Concierge email replies directly dispatched to clients.
            </p>
        </div>
        <div class="admin-header-actions">
            <a href="admin_dashboard.php" class="btn-sm-action btn-blue-outline">&larr; Back to Dashboard</a>
            <a href="admin_profile.php" class="btn-outline-bmw" style="border-color:#38bdf8; color:#0284c7; background:#f0f9ff;">🔑 Admin Profile & Password</a>
        </div>
    </div>

    <?= $msg ?>

    <!-- EMAIL DISPATCH RECEIPT (IF REPLY SENT) -->
    <?php if ($reply_receipt): ?>
        <div style="background: #ffffff; border: 2px solid #10b981; border-radius: 12px; padding: 22px 26px; margin-bottom: 30px; box-shadow: 0 8px 25px rgba(16, 185, 129, 0.12);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px; margin-bottom: 15px; border-bottom: 1px solid #e2e8f0; padding-bottom: 14px;">
                <div>
                    <span style="background: #d1fae5; color: #065f46; font-size: 11px; font-weight: 800; padding: 3px 10px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px;">
                        ✓ Email Dispatched & Saved
                    </span>
                    <h3 style="margin: 8px 0 2px; font-size: 18px; font-weight: 800; color: #0f172a;">
                        Subject: <?= htmlspecialchars($reply_receipt['subject']) ?>
                    </h3>
                    <p style="margin: 0; font-size: 13px; color: #64748b;">
                        Recipient: <strong><?= htmlspecialchars($reply_receipt['recipient']) ?></strong> (&lt;<?= htmlspecialchars($reply_receipt['email']) ?>&gt;) &bull; Sent: <?= $reply_receipt['date'] ?>
                    </p>
                </div>
                <div style="display: flex; gap: 8px;">
                    <a href="mailto:<?= htmlspecialchars($reply_receipt['email']) ?>?subject=<?= urlencode($reply_receipt['subject']) ?>&body=<?= urlencode($reply_receipt['plain_body']) ?>" class="btn-primary-bmw" style="padding: 8px 16px; font-size: 12px; background: #0f172a !important; color: #fff !important;">
                        📬 Open Desktop Mail
                    </a>
                </div>
            </div>
            
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #10b981; border-radius: 0 8px 8px 0; padding: 16px 20px; font-size: 13.5px; line-height: 1.6; color: #334155;">
                <div style="font-weight: 700; font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.8px; color: #059669; margin-bottom: 6px;">Sent Reply Body:</div>
                <?= nl2br(htmlspecialchars($reply_receipt['message'])) ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- FILTER BAR -->
    <div class="admin-filter-bar">
        <a href="admin_inquiries.php" class="admin-filter-tab <?= ($filter === 'All') ? 'active' : '' ?>">
            All Inquiries <span class="admin-filter-count"><?= $cnt_all ?></span>
        </a>
        <a href="admin_inquiries.php?filter=Pending" class="admin-filter-tab <?= ($filter === 'Pending') ? 'active' : '' ?>">
            ⏳ Pending Reply <span class="admin-filter-count"><?= $cnt_pending ?></span>
        </a>
        <a href="admin_inquiries.php?filter=Replied" class="admin-filter-tab <?= ($filter === 'Replied') ? 'active' : '' ?>">
            ✓ Replied by Email <span class="admin-filter-count"><?= $cnt_replied ?></span>
        </a>
        <a href="admin_inquiries.php?filter=Closed" class="admin-filter-tab <?= ($filter === 'Closed') ? 'active' : '' ?>">
            🔒 Closed <span class="admin-filter-count"><?= $cnt_closed ?></span>
        </a>
    </div>

    <!-- INQUIRIES CARD & TABLE -->
    <div class="admin-card">
        <div class="admin-card-head">
            <h3><span>📩</span> Received Client Inquiries (<?= $displayed_count ?>)</h3>
            <span style="font-size: 12.5px; color: #64748b; font-weight: 600;">
                Showing: <strong><?= htmlspecialchars($filter) ?></strong> inquiries
            </span>
        </div>
        <div class="admin-table-container">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client Details</th>
                        <th>Category</th>
                        <th>Client Inquiry Message</th>
                        <th>Status</th>
                        <th>Received Date</th>
                        <th>Action Authority</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($inquiries && $inquiries->num_rows > 0): ?>
                        <?php while($inq = $inquiries->fetch_assoc()): ?>
                            <?php 
                                $initials = strtoupper(substr($inq['fullName'] ?? 'C', 0, 2));
                                $has_reply = ($inq['reply_status'] === 'Replied');
                                $cleanMsg = htmlspecialchars($inq['message'] ?? '');
                                $cleanReply = htmlspecialchars($inq['reply_message'] ?? '');
                                $cleanSubject = htmlspecialchars($inq['reply_subject'] ?? 'Re: BMW Concierge - ' . ($inq['inquiryType'] ?? 'Inquiry') . ' (#' . $inq['id'] . ')');
                            ?>
                            <tr>
                                <td><span class="ref-pill">#<?= $inq['id'] ?></span></td>
                                <td>
                                    <div class="client-meta">
                                        <div class="client-avatar" style="background: linear-gradient(135deg, #8b5cf6, #6d28d9);"><?= $initials ?></div>
                                        <div>
                                            <div class="client-name"><?= htmlspecialchars($inq['fullName']) ?></div>
                                            <div class="client-contact-sub">📞 <?= htmlspecialchars($inq['phone'] ?: 'N/A') ?></div>
                                            <div class="client-contact-sub">✉️ <?= htmlspecialchars($inq['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="vehicle-meta-tag" style="background:#f3e8ff; color:#7c3aed;">
                                        <?= htmlspecialchars($inq['inquiryType'] ?? 'General Inquiry') ?>
                                    </span>
                                    <?php if (!empty($inq['car_model'])): ?>
                                        <div style="font-size: 11px; color: var(--bmw-blue); font-weight: 700; margin-top: 4px;">
                                            🚗 <?= htmlspecialchars($inq['car_model']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="max-width: 320px;">
                                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px 14px; border-radius: 8px; font-size: 13px; line-height: 1.45; color: #334155; max-height: 100px; overflow-y: auto;">
                                        <?= nl2br($cleanMsg) ?>
                                    </div>
                                    <?php if ($has_reply): ?>
                                        <div style="margin-top: 8px; font-size: 11.5px; color: #059669; font-weight: 700; display: flex; align-items: center; gap: 4px;">
                                            <span>✓ Replied:</span>
                                            <span style="font-weight: 500; color: #475569;"><?= date('M d, Y', strtotime($inq['reply_date'])) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($inq['reply_status'] === 'Closed'): ?>
                                        <span class="status-pill status-cancelled" style="background:#fee2e2; color:#991b1b; border-color:#fecaca;" title="Inquiry closed">
                                            <span class="status-dot" style="background:#dc2626;"></span> Closed
                                        </span>
                                    <?php elseif ($has_reply): ?>
                                        <span class="status-pill status-confirmed" title="Replied on <?= date('M d, Y h:i A', strtotime($inq['reply_date'])) ?> by <?= htmlspecialchars($inq['replied_by'] ?? 'Admin') ?>">
                                            <span class="status-dot"></span> Replied
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill status-pending">
                                            <span class="status-dot"></span> Pending Reply
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small style="font-weight: 600; color: #64748b;">
                                        <?= date('M d, Y', strtotime($inq['created_at'])) ?><br>
                                        <?= date('h:i A', strtotime($inq['created_at'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="actions-flex">
                                        <!-- EMAIL REPLY BUTTON -->
                                        <?php if ($inq['reply_status'] !== 'Closed'): ?>
                                            <button type="button" class="action-btn-pill action-btn-confirm" 
                                                    onclick="openReplyModal(<?= $inq['id'] ?>, '<?= addslashes(htmlspecialchars($inq['fullName'])) ?>', '<?= addslashes(htmlspecialchars($inq['email'])) ?>', '<?= addslashes(htmlspecialchars($inq['inquiryType'] ?? 'Vehicle Inquiry')) ?>', <?= htmlspecialchars(json_encode($inq['message']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($inq['reply_subject'] ?? ''), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($inq['reply_message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)"
                                                    title="Compose and send official email reply to client">
                                                ✉ <?= $has_reply ? 'Follow-up' : 'Reply' ?>
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($has_reply): ?>
                                            <!-- VIEW SENT REPLY HISTORY BUTTON -->
                                            <button type="button" class="action-btn-pill action-btn-edit"
                                                    onclick="viewSentReply(<?= $inq['id'] ?>, '<?= addslashes(htmlspecialchars($inq['fullName'])) ?>', '<?= addslashes(htmlspecialchars($inq['email'])) ?>', <?= htmlspecialchars(json_encode($inq['reply_subject'] ?? ''), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($inq['reply_message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>, '<?= addslashes(htmlspecialchars($inq['reply_date'] ?? '')) ?>', '<?= addslashes(htmlspecialchars($inq['replied_by'] ?? 'BMW Admin')) ?>')"
                                                    title="View previous email reply sent to this client">
                                                👁 View Reply
                                            </button>
                                        <?php endif; ?>

                                        <!-- CLOSE / RE-OPEN ACTION BUTTON -->
                                        <?php if ($inq['reply_status'] === 'Closed'): ?>
                                            <form method="POST" action="admin_inquiries.php?filter=<?= urlencode($filter) ?>" style="display:inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="reopen">
                                                <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>">
                                                <button type="submit" class="action-btn-pill action-btn-edit" title="Re-open this inquiry as pending" style="cursor:pointer;">
                                                    🔓 Re-Open
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" action="admin_inquiries.php?filter=<?= urlencode($filter) ?>" style="display:inline;" onsubmit="return confirm('Mark inquiry #<?= (int)$inq['id'] ?> as Closed?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="close">
                                                <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>">
                                                <button type="submit" class="action-btn-pill action-btn-cancel" title="Close this inquiry" style="cursor:pointer;">
                                                    🔒 Close
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <!-- DELETE INQUIRY -->
                                        <form method="POST" action="admin_inquiries.php?filter=<?= urlencode($filter) ?>" style="display:inline;" onsubmit="return confirm('Permanently delete this inquiry from records?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>">
                                            <button type="submit" class="action-btn-pill action-btn-delete" title="Delete Inquiry" style="cursor:pointer;">
                                                🗑️
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--bmw-text-muted); padding: 50px;">
                                <div style="font-size: 32px; margin-bottom: 8px;">📭</div>
                                <div style="font-size: 15px; font-weight: 700; color: #334155;">No inquiries found in this view.</div>
                                <div style="font-size: 13px; color: #94a3b8; margin-top: 4px;">Incoming contact messages from the public showroom will be logged here.</div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- 1. MODAL: COMPOSE AND SEND EMAIL REPLY TO USER                  -->
<!-- ============================================================== -->
<div class="modal-overlay" id="replyModal">
    <div class="modal-container">
        <div class="modal-header">
            <h3><span>✉️</span> Compose Concierge Email Reply</h3>
            <button type="button" class="btn-close-modal" onclick="closeModal('replyModal')">&times;</button>
        </div>
        <form method="POST" action="admin_inquiries.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="send_email_reply">
            <input type="hidden" name="inquiry_id" id="modalInquiryId" value="">

            <div class="modal-body">
                <!-- CLIENT INQUIRY PREVIEW BOX -->
                <div class="inquiry-snippet-box">
                    <div style="display:flex; justify-content:space-between; margin-bottom: 6px;">
                        <strong style="text-transform: uppercase; font-size: 11px; letter-spacing: 0.8px;">Original Inquiry from <span id="modalClientName"></span></strong>
                        <span id="modalInquiryType" style="font-weight: 700; font-size: 11px; background: #e0f2fe; padding: 2px 8px; border-radius: 4px;"></span>
                    </div>
                    <div id="modalOriginalMessage" style="font-style: italic; line-height: 1.45; max-height: 80px; overflow-y: auto;"></div>
                </div>

                <!-- RECIPIENT EMAIL DISPLAY -->
                <div class="form-group" style="margin-bottom: 16px;">
                    <label style="font-size: 13px; font-weight: 700; color: #1e293b; display: block; margin-bottom: 5px;">
                        Recipient Client Email Address
                    </label>
                    <input type="email" id="modalRecipientEmail" class="form-control-bmw" readonly style="background: #f8fafc; color: #0284c7; font-weight: 700; width: 100%;">
                </div>

                <!-- EMAIL SUBJECT -->
                <div class="form-group" style="margin-bottom: 16px;">
                    <label style="font-size: 13px; font-weight: 700; color: #1e293b; display: block; margin-bottom: 5px;">
                        Email Subject Line *
                    </label>
                    <input type="text" name="reply_subject" id="modalReplySubject" class="form-control-bmw" required style="width: 100%;">
                </div>

                <!-- EMAIL BODY TEXTAREA -->
                <div class="form-group" style="margin-bottom: 10px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                        <label style="font-size: 13px; font-weight: 700; color: #1e293b; margin: 0;">
                            Official Concierge Response Message *
                        </label>
                        <span style="font-size: 11.5px; color: #64748b;">Dispatched with BMW Executive luxury styling</span>
                    </div>
                    <textarea name="reply_message" id="modalReplyMessage" class="form-control-bmw" rows="7" required style="width: 100%; font-size: 13.5px; line-height: 1.5;"></textarea>
                </div>

                <div style="font-size: 12px; color: #64748b; background: #f1f5f9; padding: 10px 14px; border-radius: 6px; line-height: 1.4;">
                    ⚡ <strong>Automated Delivery:</strong> This reply will be routed to the recipient's inbox and archived in this inquiry's history record.
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-outline-bmw" onclick="closeModal('replyModal')">
                    Cancel
                </button>
                <button type="submit" class="btn-primary-bmw" style="padding: 10px 22px;">
                    🚀 Send Official Email Reply
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================== -->
<!-- 2. MODAL: VIEW SENT REPLY HISTORY                               -->
<!-- ============================================================== -->
<div class="modal-overlay" id="viewReplyModal">
    <div class="modal-container">
        <div class="modal-header">
            <h3><span>👁️</span> Sent Concierge Email Archive</h3>
            <button type="button" class="btn-close-modal" onclick="closeModal('viewReplyModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; padding: 14px 18px; margin-bottom: 20px;">
                <div style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px; color: #166534; margin-bottom: 4px;">
                    Dispatched Concierge Record
                </div>
                <div style="font-size: 13px; color: #15803d;">
                    Sent to: <strong id="viewRecipientName"></strong> (<span id="viewRecipientEmail"></span>)
                </div>
                <div style="font-size: 12px; color: #166534; margin-top: 3px;">
                    Date Sent: <strong id="viewSentDate"></strong> &bull; Dispatched by: <strong id="viewSentBy"></strong>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 16px;">
                <label style="font-size: 12.5px; font-weight: 700; color: #475569; display: block; margin-bottom: 4px;">
                    Email Subject
                </label>
                <div id="viewSubject" style="font-size: 14px; font-weight: 700; color: #0f172a; background: #f8fafc; padding: 10px 14px; border-radius: 6px; border: 1px solid #e2e8f0;"></div>
            </div>

            <div class="form-group">
                <label style="font-size: 12.5px; font-weight: 700; color: #475569; display: block; margin-bottom: 4px;">
                    Archived Email Message Body
                </label>
                <div id="viewMessageBody" style="background: #ffffff; border: 1px solid #cbd5e1; border-left: 4px solid #10b981; border-radius: 0 6px 6px 0; padding: 16px; font-size: 13.5px; line-height: 1.6; color: #1e293b; max-height: 240px; overflow-y: auto; white-space: pre-wrap;"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-primary-bmw" onclick="closeModal('viewReplyModal')">
                Close Archive
            </button>
        </div>
    </div>
</div>

<script>
function openReplyModal(id, name, email, type, message, prevSubject, prevReply) {
    document.getElementById('modalInquiryId').value = id;
    document.getElementById('modalClientName').textContent = name;
    document.getElementById('modalInquiryType').textContent = type;
    document.getElementById('modalOriginalMessage').textContent = message;
    document.getElementById('modalRecipientEmail').value = email;

    // Default or existing subject
    const defaultSubject = prevSubject && prevSubject.length > 0 
        ? prevSubject 
        : `Re: BMW Concierge - ${type} (Inquiry #${id})`;
    document.getElementById('modalReplySubject').value = defaultSubject;

    // Professional BMW Concierge default template if no prior reply
    const defaultBody = prevReply && prevReply.length > 0
        ? prevReply
        : `Dear ${name},\n\nThank you for contacting BMW Motors regarding your inquiry about ${type}.\n\nOur client management team has reviewed your request. We are pleased to assist you with vehicle availability, technical specifications, and booking arrangements.\n\nPlease let us know if you would like to schedule a private walkthrough with our executive product specialists.\n\nWarm regards,\nBMW Executive Client Relations\nSheer Driving Pleasure`;
        
    document.getElementById('modalReplyMessage').value = defaultBody;

    document.getElementById('replyModal').classList.add('active');
}

function viewSentReply(id, name, email, subject, message, date, by) {
    document.getElementById('viewRecipientName').textContent = name;
    document.getElementById('viewRecipientEmail').textContent = email;
    document.getElementById('viewSubject').textContent = subject;
    document.getElementById('viewMessageBody').textContent = message;
    document.getElementById('viewSentDate').textContent = date;
    document.getElementById('viewSentBy').textContent = by;

    document.getElementById('viewReplyModal').classList.add('active');
}

function closeModal(modalId) {
    const el = document.getElementById(modalId);
    if (el) {
        el.classList.remove('active');
    }
}

// Close modal when clicking outside container
window.addEventListener('click', function(e) {
    const replyModal = document.getElementById('replyModal');
    const viewModal = document.getElementById('viewReplyModal');
    if (e.target === replyModal) replyModal.classList.remove('active');
    if (e.target === viewModal) viewModal.classList.remove('active');
});
</script>

<?php include '../includes/footer.php'; ?>
