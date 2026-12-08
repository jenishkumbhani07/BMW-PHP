<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

$redirect = sanitize_redirect_url($_POST['redirect'] ?? ($_SERVER['HTTP_REFERER'] ?? '../index.php'), '../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
    header("Location: $redirect");
    exit();
}

$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $sep = (strpos($redirect, '?') !== false) ? '&' : '?';
    header("Location: " . $redirect . $sep . "newsletter_msg=" . urlencode("Please provide a valid email address."));
    exit();
}

$stmt = $conn->prepare("INSERT IGNORE INTO `newsletter_subscribers` (`email`) VALUES (?)");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->close();

$sep = (strpos($redirect, '?') !== false) ? '&' : '?';
header("Location: " . $redirect . $sep . "newsletter_msg=" . urlencode("Thank you for subscribing to BMW Exclusive Updates!"));
exit();
?>
