<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

$car_id = intval($_POST['car_id'] ?? 0);
$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') || isset($_REQUEST['ajax']);
$redirect = sanitize_redirect_url($_POST['redirect'] ?? ($_SERVER['HTTP_REFERER'] ?? 'view_cars.php'), 'view_cars.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid request or CSRF token.']);
        exit();
    }
    header("Location: $redirect");
    exit();
}

if ($car_id <= 0) {
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid vehicle selection.']);
        exit();
    }
    header("Location: $redirect");
    exit();
}

$user_id = $_SESSION['user_id'] ?? 0;
$in_wishlist = false;
$msg = '';

if ($user_id <= 0) {
    $login_msg = "Please sign in with your BMW ID to save vehicles to your garage.";
    $login_url = "login.php?redirect=" . urlencode($redirect) . "&msg=" . urlencode($login_msg);
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'require_login',
            'redirect' => $login_url,
            'message' => $login_msg
        ]);
        exit();
    }
    header("Location: $login_url");
    exit();
}

// Database toggle for authenticated user
$chk = $conn->prepare("SELECT id FROM `wishlist` WHERE `user_id` = ? AND `car_id` = ?");
$chk->bind_param("ii", $user_id, $car_id);
$chk->execute();
$res = $chk->get_result();

if ($res->num_rows > 0) {
    // Remove
    $del = $conn->prepare("DELETE FROM `wishlist` WHERE `user_id` = ? AND `car_id` = ?");
    $del->bind_param("ii", $user_id, $car_id);
    $del->execute();
    $del->close();
    $in_wishlist = false;
    $msg = "Vehicle removed from your Saved Garage.";
} else {
    // Add
    $ins = $conn->prepare("INSERT INTO `wishlist` (`user_id`, `car_id`) VALUES (?, ?)");
    $ins->bind_param("ii", $user_id, $car_id);
    $ins->execute();
    $ins->close();
    $in_wishlist = true;
    $msg = "Vehicle added to your Saved Garage!";
}
$chk->close();
$count = getUserWishlistCount($conn, $user_id);

if ($is_ajax) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'in_wishlist' => $in_wishlist,
        'count' => $count,
        'message' => $msg
    ]);
    exit();
}

$delimiter = (strpos($redirect, '?') !== false) ? '&' : '?';
header("Location: " . $redirect . $delimiter . "toast=" . urlencode($msg));
exit();
