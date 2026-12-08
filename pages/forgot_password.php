<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!verify_csrf_token()) {
        $error = "Security verification failed. Please refresh and try again.";
    } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please provide a valid BMW ID email address.";
    } else {
        $stmt = $conn->prepare("SELECT id, name FROM `users` WHERE `email` = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();
            $token = bin2hex(random_bytes(24));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Remove any older tokens for this email
            $del = $conn->prepare("DELETE FROM `password_resets` WHERE `email` = ?");
            $del->bind_param("s", $email);
            $del->execute();
            $del->close();

            // Insert new reset token
            $ins = $conn->prepare("INSERT INTO `password_resets` (`email`, `token`, `expires_at`) VALUES (?, ?, ?)");
            $ins->bind_param("sss", $email, $token, $expires);
            if ($ins->execute()) {
                $reset_url = "reset_password.php?token=" . $token;
                @mail($email, "BMW ID Security - Password Reset Request", "Click to reset your BMW ID password: " . $reset_url);
            }
            $ins->close();
        }
        $stmt->close();

        // Generic confirmation message to prevent account enumeration and token disclosure
        $success = "If an active BMW ID matches <strong>" . htmlspecialchars($email) . "</strong>, a password recovery link has been dispatched to that email address. (Valid for 60 minutes).";
    }
}

include '../includes/header.php';
?>

<div class="page-wrapper" style="max-width: 480px; margin: 70px auto;">
    <div class="form-card">
        <div style="text-align: center; margin-bottom: 25px;">
            <img src="../assets/images/BMWLOGO.png" alt="BMW Logo" style="width: 50px; height: 50px; object-fit: contain; margin-bottom: 12px;" onerror="this.src='../images/BMWLOGO.png'">
            <h2 style="font-size: 26px; font-weight: 800; color: var(--bmw-dark);">Password Recovery</h2>
            <p style="color: var(--bmw-text-muted); font-size: 14px; margin-top: 6px;">Restore secure access to your BMW ID portal</p>
        </div>

        <?php if($error): ?>
            <div class="alert-box alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if($success): ?>
            <div class="alert-box alert-success"><?= $success ?></div>
        <?php endif; ?>

        <?php if(empty($success)): ?>
            <form method="POST" action="forgot_password.php">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Registered BMW ID Email</label>
                    <input type="email" name="email" class="form-control-bmw" placeholder="name@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    <small style="color: #64748b; font-size: 12px; margin-top: 4px; display: block;">
                        We will authenticate your account and create an encrypted reset token.
                    </small>
                </div>

                <button type="submit" class="btn-primary-bmw" style="width: 100%; justify-content: center; padding: 13px; margin-top: 15px;">
                    Generate Reset Authorization &rarr;
                </button>
            </form>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid var(--bmw-border); font-size: 14px; color: var(--bmw-text-muted);">
            Remember your password? <a href="login.php" style="color: var(--bmw-blue); font-weight: 700; text-decoration: none;">Return to Sign In</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
