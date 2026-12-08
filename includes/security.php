<?php
/**
 * Security Helpers: CSRF protection, Open-Redirect prevention, Image Upload validation
 */

if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field() {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token = null) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $submitted = $token ?? ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['csrf_token']) || empty($submitted)) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], (string)$submitted);
    }
}

if (!function_exists('sanitize_redirect_url')) {
    function sanitize_redirect_url($url, $default = '../index.php') {
        $url = trim((string)$url);
        if ($url === '') {
            return $default;
        }
        // Strip control characters / CRLF
        $url = str_replace(["\r", "\n", "\0"], '', $url);
        // Reject external URLs, protocol-relative URLs, backslashes, or schemes
        if (preg_match('/^(?:[a-z][a-z0-9+.-]*:|\/\/|\\\\)/i', $url)) {
            return $default;
        }
        if (strpos($url, '\\') !== false) {
            return $default;
        }
        return $url;
    }
}

if (!function_exists('validate_uploaded_image')) {
    function validate_uploaded_image($file) {
        if (!isset($file) || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'error' => 'No valid file uploaded.'];
        }
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext, true)) {
            return ['valid' => false, 'error' => 'Invalid file extension. Allowed: JPG, JPEG, PNG, WEBP.'];
        }
        $img_info = @getimagesize($file['tmp_name']);
        if ($img_info === false) {
            return ['valid' => false, 'error' => 'Uploaded file is not a valid image.'];
        }
        $allowed_mime = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : ($img_info['mime'] ?? '');
        if ($finfo) {
            finfo_close($finfo);
        }
        if (!in_array($mime, $allowed_mime, true)) {
            return ['valid' => false, 'error' => 'Invalid image MIME type.'];
        }
        return ['valid' => true, 'ext' => $ext];
    }
}
?>
