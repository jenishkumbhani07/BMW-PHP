<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$error = '';
$success = '';
$redirect = sanitize_redirect_url($_REQUEST['redirect'] ?? '', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!verify_csrf_token()) {
        $error = "Security verification failed. Please refresh and try again.";
    } elseif (empty($fullName) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please provide a valid email address.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        $check = $conn->prepare("SELECT id FROM `users` WHERE `email` = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = "This email is already associated with an active BMW ID.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES (?, ?, ?, 'customer')");
            $insert->bind_param("sss", $fullName, $email, $hashed);
            if ($insert->execute()) {
                $new_id = $insert->insert_id;
                session_regenerate_id(true);
                $_SESSION['user_id'] = $new_id;
                $_SESSION['name'] = $fullName;
                $_SESSION['fullName'] = $fullName;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = 'customer';

                if (!empty($redirect)) {
                    header("Location: " . $redirect);
                } else {
                    header("Location: ../index.php");
                }
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
            $insert->close();
        }
        $check->close();
    }
}

include '../includes/header.php';
?>

<div class="page-wrapper" style="max-width: 480px; margin: 70px auto;">
    <div class="form-card">
        <div style="text-align: center; margin-bottom: 25px;">
            <img src="../assets/images/BMWLOGO.png" alt="BMW Logo" style="width: 50px; height: 50px; object-fit: contain; margin-bottom: 12px;" onerror="this.src='../images/BMWLOGO.png'">
            <h2 style="font-size: 26px; font-weight: 800; color: var(--bmw-dark);">Register BMW ID</h2>
            <p style="color: var(--bmw-text-muted); font-size: 14px; margin-top: 6px;">Join the BMW Motors luxury owner network</p>
        </div>

        <?php if($error): ?>
            <div class="alert-box alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if($success): ?>
            <div class="alert-box alert-success"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
            
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="fullName" class="form-control-bmw" placeholder="John Doe" required value="<?= htmlspecialchars($_POST['fullName'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control-bmw" placeholder="name@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control-bmw" placeholder="Minimum 6 characters" required>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control-bmw" placeholder="Repeat your password" required>
            </div>

            <button type="submit" class="btn-primary-bmw" style="width: 100%; justify-content: center; padding: 13px; margin-top: 10px;">
                Create BMW Account
            </button>
        </form>

        <div style="text-align: center; margin-top: 25px; padding-top: 20px; border-top: 1px solid var(--bmw-border); font-size: 14px; color: var(--bmw-text-muted);">
            Already registered? <a href="login.php<?= !empty($redirect) ? '?redirect=' . urlencode($redirect) : '' ?>" style="color: var(--bmw-blue); font-weight: 700; text-decoration: none;">Sign in here</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
