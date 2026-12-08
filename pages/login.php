<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: ../index.php");
    }
    exit();
}

$error = '';
$redirect = sanitize_redirect_url($_REQUEST['redirect'] ?? '', '');
$msg = trim($_GET['msg'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verify_csrf_token()) {
        $error = "Security verification failed. Please refresh and try again.";
    } elseif (empty($email) || empty($password)) {
        $error = "Please provide both your registered email and password.";
    } else {
        $stmt = $conn->prepare("SELECT `id`, `name`, `email`, `password`, `role` FROM `users` WHERE `email` = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['fullName'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                // Handle 30-day Remember Me persistent session
                $remember = !empty($_POST['remember']);
                if ($remember) {
                    $raw_token = bin2hex(random_bytes(32));
                    $token_hash = hash('sha256', $raw_token);
                    $expires = date('Y-m-d H:i:s', time() + (30 * 86400));

                    $del_tok = $conn->prepare("DELETE FROM `remember_tokens` WHERE `user_id` = ?");
                    $del_tok->bind_param("i", $user['id']);
                    $del_tok->execute();
                    $del_tok->close();

                    $ins_tok = $conn->prepare("INSERT INTO `remember_tokens` (`user_id`, `token_hash`, `expires_at`) VALUES (?, ?, ?)");
                    $ins_tok->bind_param("iss", $user['id'], $token_hash, $expires);
                    $ins_tok->execute();
                    $ins_tok->close();

                    setcookie('bmw_remember', $user['id'] . ':' . $raw_token, [
                        'expires' => time() + (30 * 86400),
                        'path' => '/',
                        'httponly' => true,
                        'samesite' => 'Lax'
                    ]);
                } else {
                    if (isset($_COOKIE['bmw_remember'])) {
                        setcookie('bmw_remember', '', time() - 3600, '/', '', false, true);
                    }
                }

                if ($user['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    if (!empty($redirect)) {
                        header("Location: " . $redirect);
                    } else {
                        header("Location: ../index.php");
                    }
                }
                exit();
            } else {
                $error = "Invalid credentials. Please verify your password.";
            }
        } else {
            $error = "No BMW account found with that email address.";
        }
        $stmt->close();
    }
}

include '../includes/header.php';
?>

<div class="page-wrapper" style="max-width: 480px; margin: 70px auto;">
    <div class="form-card">
        <div style="text-align: center; margin-bottom: 25px;">
            <img src="../assets/images/BMWLOGO.png" alt="BMW Logo" style="width: 50px; height: 50px; object-fit: contain; margin-bottom: 12px;" onerror="this.src='../images/BMWLOGO.png'">
            <h2 style="font-size: 26px; font-weight: 800; color: var(--bmw-dark);">BMW ID Access</h2>
            <p style="color: var(--bmw-text-muted); font-size: 14px; margin-top: 6px;">Sign in to manage test drives and vehicle reservations</p>
        </div>

        <?php if(!empty($msg)): ?>
            <div class="alert-box" style="background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; font-size:13.5px; margin-bottom:15px; display:flex; align-items:center; gap:8px;">
                <span style="font-size:16px;">ℹ️</span>
                <span><?= htmlspecialchars($msg) ?></span>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert-box alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
            
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control-bmw" placeholder="name@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <label style="margin-bottom: 0;">Password</label>
                    <a href="forgot_password.php" style="font-size: 12.5px; color: var(--bmw-blue); font-weight: 700; text-decoration: none;">
                        Forgot Password?
                    </a>
                </div>
                <input type="password" name="password" class="form-control-bmw" placeholder="••••••••" required>
            </div>

            <div class="form-group" style="display: flex; align-items: center; justify-content: space-between; margin-top: 14px; margin-bottom: 20px;">
                <label for="rememberMe" style="display: flex; align-items: center; gap: 9px; cursor: pointer; font-size: 13.5px; color: var(--bmw-dark); margin-bottom: 0; user-select: none;">
                    <input type="checkbox" name="remember" id="rememberMe" value="1" checked style="width: 17px; height: 17px; accent-color: var(--bmw-blue); cursor: pointer;">
                    <span style="font-weight: 600;">Remember me for 30 days</span>
                </label>
                <span style="font-size: 12px; color: #64748b; font-weight: 600;">🔒 Persistent Session</span>
            </div>

            <button type="submit" class="btn-primary-bmw" style="width: 100%; justify-content: center; padding: 13px; margin-top: 5px;">
                Sign In to BMW Portal
            </button>
        </form>

        <div style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid var(--bmw-border); font-size: 14px; color: var(--bmw-text-muted);">
            Don't have a BMW ID? <a href="register.php<?= !empty($redirect) ? '?redirect=' . urlencode($redirect) : '' ?>" style="color: var(--bmw-blue); font-weight: 700; text-decoration: none;">Create one here</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
