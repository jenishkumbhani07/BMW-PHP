<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

// Protect Admin Action
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php?msg=" . urlencode("Admin authority required to change featured latest car."));
    exit();
}

$car_id = intval($_POST['car_id'] ?? 0);
$redirect = sanitize_redirect_url($_POST['redirect'] ?? 'admin_dashboard.php', 'admin_dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    header("Location: " . $redirect);
    exit();
}

if ($car_id <= 0) {
    header("Location: " . $redirect);
    exit();
}

// Check if car exists
$check = $conn->prepare("SELECT `id`, `model_name` FROM `cars` WHERE `id` = ?");
$check->bind_param("i", $car_id);
$check->execute();
$res = $check->get_result();
$car = $res->fetch_assoc();
$check->close();

if (!$car) {
    header("Location: " . $redirect . (strpos($redirect, '?') !== false ? '&' : '?') . "error=" . urlencode("Vehicle not found in catalog."));
    exit();
}

// Reset all cars is_latest to 0, then set the selected car to 1
$conn->query("UPDATE `cars` SET `is_latest` = 0");
$stmt = $conn->prepare("UPDATE `cars` SET `is_latest` = 1 WHERE `id` = ?");
$stmt->bind_param("i", $car_id);
$stmt->execute();
$stmt->close();

$msg = "⚡ '" . $car['model_name'] . "' is now featured as the Official Latest Car on the Home Page!";
$sep = (strpos($redirect, '?') !== false) ? '&' : '?';
header("Location: " . $redirect . $sep . "toast=" . urlencode($msg));
exit();
