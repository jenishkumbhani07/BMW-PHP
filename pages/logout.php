<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

// Remove persistent remember token from database
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $del_stmt = $conn->prepare("DELETE FROM `remember_tokens` WHERE `user_id` = ?");
    if ($del_stmt) {
        $del_stmt->bind_param("i", $uid);
        $del_stmt->execute();
        $del_stmt->close();
    }
}

if (!empty($_COOKIE['bmw_remember'])) {
    $parts = explode(':', $_COOKIE['bmw_remember'], 2);
    if (count($parts) === 2) {
        $c_uid = (int)$parts[0];
        $c_hash = hash('sha256', $parts[1]);
        $del_tok = $conn->prepare("DELETE FROM `remember_tokens` WHERE `user_id` = ? AND `token_hash` = ?");
        if ($del_tok) {
            $del_tok->bind_param("is", $c_uid, $c_hash);
            $del_tok->execute();
            $del_tok->close();
        }
    }
    // Expire the cookie in browser
    setcookie('bmw_remember', '', time() - 86400, '/', '', false, true);
}

$_SESSION = [];
session_unset();
session_destroy();

header("Location: ../index.php");
exit();
?>
