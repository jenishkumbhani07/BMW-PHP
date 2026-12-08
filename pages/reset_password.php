<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

$token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$error = '';
$success = '';
$valid_token = false;
$email = '';

if (empty($token)) {
    $error = "No password reset token was provided. Please request a new recovery link.";
} else {
    // Validate token
    $stmt = $conn->prepare("SELECT email, expires_at FROM `password_resets` WHERE `token` = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $row = $res->fetch_assoc();
        $email = $row['email'];
        if ($row['expires_at'] && strtotime($row['expires_at']) < time()) {
            $error = "This password reset token has expired. For security, please request a fresh reset link.";
        } else {
            $valid_token = true;
        }
    } else {
        $error = "Invalid or already utilized recovery token. Please initiate a new recovery request.";
    }
    $stmt->close();
}

// Handle password reset submission
if ($valid_token && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_submit'])) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!verify_csrf_token()) {
        $error = "Security verification failed. Please refresh and try again.";
    } elseif (empty($password) || empty($confirm_password)) {
        $error = "Both password fields are required.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match. Please verify your entries.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters in length.";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE `users` SET `password` = ? WHERE `email` = ?");
        $upd->bind_param("ss", $hashed, $email);

        if ($upd->execute()) {
            // Delete utilized token
            $del = $conn->prepare("DELETE FROM `password_resets` WHERE `token` = ?");
            $del->bind_param("s", $token);
            $del->execute();
            $del->close();

            // Revoke any persistent remember_tokens for this user
            $del_rem = $conn->prepare("DELETE r FROM `remember_tokens` r JOIN `users` u ON r.user_id = u.id WHERE u.email = ?");
            if ($del_rem) {
                $del_rem->bind_param("s", $email);
                $del_rem->execute();
                $del_rem->close();
            }

            $success = "Your BMW ID password has been successfully updated! You can now sign in with your new credentials.";
            $valid_token = false; // Hide form
        } else {
            $error = "Failed to update password. Please try again.";
        }
        $upd->close();
    }
}

include '../includes/header.php';
?>

<div class="page-wrapper" style="max-width: 480px; margin: 70px auto;">
    <div class="form-card">
        <div style="text-align: center; margin-bottom: 25px;">
            <img src="../assets/images/BMWLOGO.png" alt="BMW Logo" style="width: 50px; height: 50px; object-fit: contain; margin-bottom: 12px;" onerror="this.src='../images/BMWLOGO.png'">
            <h2 style="font-size: 26px; font-weight: 800; color: var(--bmw-dark);">Set New Password</h2>
            <p style="color: var(--bmw-text-muted); font-size: 14px; margin-top: 6px;">Configure your updated BMW ID security credentials</p>
        </div>

        <?php if($error): ?>
            <div class="alert-box alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if($success): ?>
            <div class="alert-box alert-success"><?= $success ?></div>
            <div style="margin-top: 25px;">
                <a href="login.php" class="btn-primary-bmw" style="width: 100%; justify-content: center; padding: 13px;">
                    Proceed to BMW Sign In &rarr;
                </a>
            </div>
        <?php endif; ?>

        <?php if($valid_token && empty($success)): ?>
            <div style="background: #f1f5f9; border-radius: 8px; padding: 12px 16px; margin-bottom: 20px; font-size: 13px; color: #334155;">
                Configuring credentials for: <strong><?= htmlspecialchars($email) ?></strong>
            </div>

            <form method="POST" action="reset_password.php">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <input type="hidden" name="reset_submit" value="1">

                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="password" class="form-control-bmw" placeholder="Minimum 6 characters" required>
                </div>

                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control-bmw" placeholder="Re-enter your password" required>
                </div>

                <button type="submit" class="btn-primary-bmw" style="width: 100%; justify-content: center; padding: 13px; margin-top: 15px;">
                    Update BMW ID Password &rarr;
                </button>
            </form>
        <?php endif; ?>

        <?php if(!$valid_token && empty($success)): ?>
            <div style="text-align: center; margin-top: 20px;">
                <a href="forgot_password.php" class="btn-outline-bmw" style="display: inline-block;">Request New Recovery Link</a>
            </div>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid var(--bmw-border); font-size: 14px; color: var(--bmw-text-muted);">
            Back to <a href="login.php" style="color: var(--bmw-blue); font-weight: 700; text-decoration: none;">BMW ID Sign In</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
