<?php
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "bmw_db";

$conn = new mysqli($db_host, $db_user, $db_pass);

if ($conn->connect_error) {
    die("Database Connection failed: " . $conn->connect_error);
}

$conn->query("CREATE DATABASE IF NOT EXISTS `$db_name` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
$conn->select_db($db_name);

$conn->query("CREATE TABLE IF NOT EXISTS `users` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(300) NOT NULL,
    `email` VARCHAR(300) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('customer', 'admin') DEFAULT 'customer',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$chkUserCreated = $conn->query("SHOW COLUMNS FROM `users` LIKE 'created_at'");
if ($chkUserCreated && $chkUserCreated->num_rows == 0) {
    $chkUserCreateAt = $conn->query("SHOW COLUMNS FROM `users` LIKE 'create_at'");
    if ($chkUserCreateAt && $chkUserCreateAt->num_rows > 0) {
        $conn->query("ALTER TABLE `users` CHANGE COLUMN `create_at` `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    } else {
        $conn->query("ALTER TABLE `users` ADD COLUMN `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    }
}

// ================= 30-DAY REMEMBER ME PERSISTENT TOKENS =================
$conn->query("CREATE TABLE IF NOT EXISTS `remember_tokens` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT(11) NOT NULL,
    `token_hash` VARCHAR(255) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_user_token` (`user_id`, `token_hash`),
    CONSTRAINT `fk_remember_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// Periodic cleanup of expired tokens (1% chance or when cookie provided)
if (!empty($_COOKIE['bmw_remember']) || mt_rand(1, 100) === 1) {
    $conn->query("DELETE FROM `remember_tokens` WHERE `expires_at` < NOW()");
}

// Check for 30-day Remember Me auto-login across browser closing and reopening
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) && !empty($_COOKIE['bmw_remember'])) {
    $parts = explode(':', $_COOKIE['bmw_remember'], 2);
    if (count($parts) === 2) {
        $c_uid = (int)$parts[0];
        $c_raw = $parts[1];
        $c_hash = hash('sha256', $c_raw);

        $tok_stmt = $conn->prepare("SELECT r.id as tok_id, u.id, u.name, u.email, u.role FROM `remember_tokens` r JOIN `users` u ON r.user_id = u.id WHERE r.user_id = ? AND r.token_hash = ? AND r.expires_at > NOW() LIMIT 1");
        if ($tok_stmt) {
            $tok_stmt->bind_param("is", $c_uid, $c_hash);
            $tok_stmt->execute();
            $tok_res = $tok_stmt->get_result();
            if ($u = $tok_res->fetch_assoc()) {
                $_SESSION['user_id'] = $u['id'];
                $_SESSION['name'] = $u['name'];
                $_SESSION['fullName'] = $u['name'];
                $_SESSION['email'] = $u['email'];
                $_SESSION['role'] = $u['role'];
            }
            $tok_stmt->close();
        }
    }
}

$conn->query("CREATE TABLE IF NOT EXISTS `cars` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `model_name` VARCHAR(300) NOT NULL,
    `series` VARCHAR(300) NOT NULL,
    `price` DECIMAL(12,2) NOT NULL,
    `fuel_type` VARCHAR(100) NOT NULL,
    `transmission` VARCHAR(100) NOT NULL,
    `image_url` TEXT NOT NULL,
    `is_latest` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$checkLatestCol = $conn->query("SHOW COLUMNS FROM `cars` LIKE 'is_latest'");
if ($checkLatestCol && $checkLatestCol->num_rows == 0) {
    $conn->query("ALTER TABLE `cars` ADD COLUMN `is_latest` TINYINT(1) DEFAULT 0");
}
$chkCarFuel = $conn->query("SHOW COLUMNS FROM `cars` LIKE 'fuel_type'");
if ($chkCarFuel && $chkCarFuel->num_rows == 0) {
    $chkCarFule = $conn->query("SHOW COLUMNS FROM `cars` LIKE 'fule_type'");
    if ($chkCarFule && $chkCarFule->num_rows > 0) {
        $conn->query("ALTER TABLE `cars` CHANGE COLUMN `fule_type` `fuel_type` VARCHAR(100) NOT NULL");
    } else {
        $conn->query("ALTER TABLE `cars` ADD COLUMN `fuel_type` VARCHAR(100) NOT NULL DEFAULT 'Petrol' AFTER `price`");
    }
}

$conn->query("CREATE TABLE IF NOT EXISTS `test_drives` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT(11) NOT NULL,
    `car_id` INT(11) NOT NULL,
    `full_name` VARCHAR(300) DEFAULT '',
    `email` VARCHAR(300) DEFAULT '',
    `city` VARCHAR(150) DEFAULT '',
    `booking_date` DATE NOT NULL,
    `booking_time` VARCHAR(20) DEFAULT '',
    `status` ENUM('pending', 'approved', 'completed', 'cancelled') DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_testdrive_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_testdrive_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// Ensure status column supports 'cancelled' and contact/city columns exist
$conn->query("ALTER TABLE `test_drives` MODIFY COLUMN `status` ENUM('pending', 'approved', 'completed', 'cancelled') DEFAULT 'pending'");
$checkTdCity = $conn->query("SHOW COLUMNS FROM `test_drives` LIKE 'city'");
if ($checkTdCity && $checkTdCity->num_rows == 0) {
    $conn->query("ALTER TABLE `test_drives`
        ADD COLUMN `full_name` VARCHAR(300) DEFAULT '' AFTER `car_id`,
        ADD COLUMN `email` VARCHAR(300) DEFAULT '' AFTER `full_name`,
        ADD COLUMN `city` VARCHAR(150) DEFAULT '' AFTER `email`");
}
$chkTdCreated = $conn->query("SHOW COLUMNS FROM `test_drives` LIKE 'created_at'");
if ($chkTdCreated && $chkTdCreated->num_rows == 0) {
    $chkTdCreateAt = $conn->query("SHOW COLUMNS FROM `test_drives` LIKE 'create_at'");
    if ($chkTdCreateAt && $chkTdCreateAt->num_rows > 0) {
        $conn->query("ALTER TABLE `test_drives` CHANGE COLUMN `create_at` `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    } else {
        $conn->query("ALTER TABLE `test_drives` ADD COLUMN `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    }
}
$chkTdTime = $conn->query("SHOW COLUMNS FROM `test_drives` LIKE 'booking_time'");
if ($chkTdTime && $chkTdTime->num_rows == 0) {
    $conn->query("ALTER TABLE `test_drives` ADD COLUMN `booking_time` VARCHAR(20) DEFAULT '' AFTER `booking_date`");
}


$conn->query("CREATE TABLE IF NOT EXISTS `pre_orders` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT(11) DEFAULT NULL,
    `car_id` INT(11) DEFAULT NULL,
    `carModel` VARCHAR(300) NOT NULL,
    `fullName` VARCHAR(300) NOT NULL,
    `email` VARCHAR(300) NOT NULL,
    `phone` VARCHAR(50) NOT NULL,
    `colorPreference` VARCHAR(100) DEFAULT 'Alpine White',
    `city` VARCHAR(100) NOT NULL,
    `allocationTier` VARCHAR(100) DEFAULT 'Priority VIP Allocation',
    `comments` TEXT,
    `bookingRef` VARCHAR(100) NOT NULL,
    `token_amount` DECIMAL(12,2) DEFAULT 200000.00,
    `token_status` ENUM('Active', 'Expired', 'Removed') DEFAULT 'Active',
    `token_expires_at` DATETIME NULL DEFAULT NULL,
    `status` ENUM('Pending', 'Confirmed', 'Delivered', 'Completed', 'Cancelled') DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_preorder_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_preorder_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$chkPoToken = $conn->query("SHOW COLUMNS FROM `pre_orders` LIKE 'token_status'");
if ($chkPoToken && $chkPoToken->num_rows == 0) {
    $conn->query("ALTER TABLE `pre_orders`
        ADD COLUMN `token_amount` DECIMAL(12,2) DEFAULT 200000.00 AFTER `bookingRef`,
        ADD COLUMN `token_status` ENUM('Active', 'Expired', 'Removed') DEFAULT 'Active' AFTER `token_amount`,
        ADD COLUMN `token_expires_at` DATETIME NULL DEFAULT NULL AFTER `token_status`");
}

// ================= BOOKING TOKEN HISTORY TABLE (3-DAY VALIDITY) =================
$conn->query("CREATE TABLE IF NOT EXISTS `token_history` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `pre_order_id` INT(11) DEFAULT NULL,
    `user_id` INT(11) DEFAULT NULL,
    `booking_ref` VARCHAR(100) NOT NULL,
    `customer_name` VARCHAR(300) NOT NULL,
    `customer_email` VARCHAR(300) NOT NULL,
    `car_model` VARCHAR(300) NOT NULL,
    `token_amount` DECIMAL(12,2) NOT NULL DEFAULT 200000.00,
    `status` ENUM('Active', 'Expired', 'Removed') DEFAULT 'Active',
    `issued_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NOT NULL,
    `removed_at` DATETIME NULL DEFAULT NULL,
    `removed_by` VARCHAR(255) NULL DEFAULT NULL,
    CONSTRAINT `fk_token_preorder` FOREIGN KEY (`pre_order_id`) REFERENCES `pre_orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// Automatically expire active tokens older than 3 days
$conn->query("UPDATE `token_history` SET `status` = 'Expired', `removed_at` = IFNULL(`removed_at`, `expires_at`) WHERE `status` = 'Active' AND `expires_at` <= NOW()");
$conn->query("UPDATE `pre_orders` SET `token_status` = 'Expired' WHERE `token_status` = 'Active' AND `token_expires_at` IS NOT NULL AND `token_expires_at` <= NOW()");

$conn->query("CREATE TABLE IF NOT EXISTS `contacts` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT(11) DEFAULT NULL,
    `fullName` VARCHAR(300) NOT NULL,
    `email` VARCHAR(300) NOT NULL,
    `phone` VARCHAR(50) DEFAULT '',
    `inquiryType` VARCHAR(100) DEFAULT 'New Vehicle Purchase',
    `car_model` VARCHAR(300) DEFAULT '',
    `message` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$checkContactUser = $conn->query("SHOW COLUMNS FROM `contacts` LIKE 'user_id'");
if ($checkContactUser && $checkContactUser->num_rows == 0) {
    $conn->query("ALTER TABLE `contacts` ADD COLUMN `user_id` INT(11) DEFAULT NULL AFTER `id`");
}
$checkContactCar = $conn->query("SHOW COLUMNS FROM `contacts` LIKE 'car_model'");
if ($checkContactCar && $checkContactCar->num_rows == 0) {
    $conn->query("ALTER TABLE `contacts` ADD COLUMN `car_model` VARCHAR(300) DEFAULT '' AFTER `inquiryType`");
}

// Ensure contacts table has reply tracking fields
$checkReplyCol = $conn->query("SHOW COLUMNS FROM `contacts` LIKE 'reply_status'");
if ($checkReplyCol && $checkReplyCol->num_rows == 0) {
    $conn->query("ALTER TABLE `contacts` 
        ADD COLUMN `reply_message` TEXT NULL DEFAULT NULL,
        ADD COLUMN `reply_subject` VARCHAR(255) NULL DEFAULT NULL,
        ADD COLUMN `reply_date` DATETIME NULL DEFAULT NULL,
        ADD COLUMN `reply_status` ENUM('Pending', 'Replied', 'Closed') DEFAULT 'Pending',
        ADD COLUMN `replied_by` VARCHAR(255) NULL DEFAULT NULL");
} else {
    $conn->query("ALTER TABLE `contacts` MODIFY COLUMN `reply_status` ENUM('Pending', 'Replied', 'Closed') DEFAULT 'Pending'");
}

// ================= NEWSLETTER SUBSCRIBERS TABLE =================
$conn->query("CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(300) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// ================= WISHLIST TABLE =================
$conn->query("CREATE TABLE IF NOT EXISTS `wishlist` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT(11) NOT NULL,
    `car_id` INT(11) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_user_car` (`user_id`, `car_id`),
    CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_wishlist_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// ================= REVIEWS TABLE =================
$conn->query("CREATE TABLE IF NOT EXISTS `reviews` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT(11) DEFAULT NULL,
    `car_id` INT(11) DEFAULT NULL,
    `reviewer_name` VARCHAR(300) NOT NULL,
    `reviewer_email` VARCHAR(300) NOT NULL,
    `rating` INT(1) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `comment` TEXT NOT NULL,
    `status` ENUM('approved', 'pending', 'rejected') DEFAULT 'approved',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_reviews_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
$conn->query("ALTER TABLE `reviews` MODIFY COLUMN `status` ENUM('approved', 'pending', 'rejected') DEFAULT 'approved'");

// ================= PASSWORD RESETS TABLE =================
$conn->query("CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(300) NOT NULL,
    `token` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `expires_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// ================= SERVICE BOOKINGS TABLE =================
$conn->query("CREATE TABLE IF NOT EXISTS `service_bookings` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT(11) DEFAULT NULL,
    `booking_ref` VARCHAR(100) NOT NULL,
    `fullName` VARCHAR(300) NOT NULL,
    `email` VARCHAR(300) NOT NULL,
    `phone` VARCHAR(50) NOT NULL,
    `carModel` VARCHAR(300) NOT NULL,
    `service_type` VARCHAR(150) NOT NULL,
    `service_date` DATE NOT NULL,
    `service_time` VARCHAR(20) DEFAULT '',
    `center_city` VARCHAR(100) NOT NULL,
    `special_instructions` TEXT,
    `status` ENUM('Pending', 'Confirmed', 'In Service', 'Completed', 'Cancelled') DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_service_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$chkSrvTime = $conn->query("SHOW COLUMNS FROM `service_bookings` LIKE 'service_time'");
if ($chkSrvTime && $chkSrvTime->num_rows == 0) {
    $conn->query("ALTER TABLE `service_bookings` ADD COLUMN `service_time` VARCHAR(20) DEFAULT '' AFTER `service_date`");
}

$checkAdmin = $conn->query("SELECT id FROM `users` WHERE `email` = 'admin@bmw.com'");
if ($checkAdmin && $checkAdmin->num_rows == 0) {
    $hashed = password_hash('admin123', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES ('BMW Admin', 'admin@bmw.com', '$hashed', 'admin')");
}

$checkCars = $conn->query("SELECT id FROM `cars` LIMIT 1");
if ($checkCars && $checkCars->num_rows == 0) {
    $sampleCars = [
        ["BMW 7 Series Sedan", "7 Series", 18150000.00, "Petrol / Diesel", "8-Speed Steptronic Sport", "assets/images/bmw7sedan.jpg"],
        ["BMW 4 Series Gran Coupe", "4 Series", 5990000.00, "Petrol / Diesel", "8-Speed Steptronic Sport", "assets/images/BMW4sedan.jpg"],
        ["BMW X1 sDrive18i", "X Series", 4950000.00, "Petrol / Diesel", "7-Speed Steptronic Dual Clutch", "assets/images/bmwx1sdrive18i.jpg"],
        ["BMW X3 xDrive30i", "X Series", 6850000.00, "Petrol / Diesel", "8-Speed Steptronic Sport", "assets/images/bmwx3xdrive.jpg"],
        ["BMW X7 xDrive40i", "X Series", 13000000.00, "Petrol / Diesel", "8-Speed Steptronic Sport", "assets/images/bmwx7sdrive40i.jpg"],
        ["BMW XM Flagship Hybrid", "M Series", 26000000.00, "PHEV Hybrid", "8-Speed M Steptronic with Drivelogic", "assets/images/bmwxm.jpg"],
        ["BMW i5 M60 Electric", "i Series", 11950000.00, "Electric", "Single-Speed Automatic (Dual Motors)", "assets/images/BMWi5M60.jpg"],
        ["BMW iX3 Electric SUV", "i Series", 7400000.00, "Electric", "Single-Speed Automatic (eDrive)", "assets/images/bmwix3.jpg"],
        ["BMW iX xDrive40 EV", "i Series", 12100000.00, "Electric", "Single-Speed Automatic (Dual Motors)", "assets/images/bmwixxdrive40.jpg"],
        ["BMW M2 Coupe Sport", "M Series", 9990000.00, "Petrol", "8-Speed M Steptronic with Drivelogic", "assets/images/bmwm2.jpg"],
        ["BMW M3 Competition", "M Series", 13000000.00, "Petrol", "8-Speed M Steptronic with Drivelogic", "assets/images/bmwm3competition.jpg"],
        ["BMW M8 Competition Coupe", "M Series", 24400000.00, "Petrol", "8-Speed M Steptronic with Drivelogic", "assets/images/bmwm8competitioncoupe.jpg"],
        ["BMW iX1 xDrive30 EV", "i Series", 6690000.00, "Electric", "Single-Speed Automatic (Dual Motors)", "assets/images/bmwixidrive30.jpg"],
        ["BMW M3 E46 Heritage", "M Series", 14500000.00, "Petrol", "6-Speed Manual / SMG II Drivelogic", "assets/images/bmwm3e46.jpg"]
    ];

    $stmt = $conn->prepare("INSERT INTO `cars` (`model_name`, `series`, `price`, `fuel_type`, `transmission`, `image_url`) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($sampleCars as $c) {
        $stmt->bind_param("ssdsss", $c[0], $c[1], $c[2], $c[3], $c[4], $c[5]);
        $stmt->execute();
    }
}

// Seed sample reviews if empty
$checkReviews = $conn->query("SELECT id FROM `reviews` LIMIT 1");
if ($checkReviews && $checkReviews->num_rows == 0) {
    $sampleReviews = [
        [1, "Vikramaditya Singhania", "vikram@singhania.co", 5, "Unrivalled Executive Comfort & Road Presence", "Taking delivery of the 7 Series Sedan has been an extraordinary experience. The theater screen in the rear passenger suite and whisper-quiet suspension turn every commute into first-class travel.", "approved"],
        [6, "Aanya Kapoor", "aanya.k@luxuryventures.com", 5, "Pure Adrenaline in a Brutal Hybrid Package", "The XM is a technological tour-de-force. Immense low-end electric torque coupled with that monstrous V8 roar. Heads turn everywhere I arrive.", "approved"],
        [7, "Rohan Deshmukh", "rohan.deshmukh@fintech.io", 5, "Electrification Done The BMW Way", "The i5 M60 accelerates like a rocket while maintaining razor-sharp steering dynamics. Range accuracy on highway stretches is remarkably predictable.", "approved"],
        [5, "Dr. Siddharth Verma", "dr.verma@cardiohealth.org", 5, "The Ultimate Family Luxury SAV", "Effortless power delivery and cavernous cabin room. The air suspension absorbs the harshest road bumps with sublime ease.", "approved"],
        [3, "Meera Nair", "meera.nair@designstudio.in", 4, "Dynamic City Commuter with German Polish", "The X1 offers the ideal blend of compact proportions for busy metros with authentic BMW cabin luxury and snappy responsiveness.", "approved"],
        [10, "Kabir Oberoi", "kabir@motorsportclub.in", 5, "A Pure Driver's Machine - Instant Classic", "The M2 Coupe delivers true track pedigree. Short wheelbase agility and crisp gearbox response make weekend canyon runs unforgettable.", "approved"]
    ];
    $stmtRev = $conn->prepare("INSERT INTO `reviews` (`car_id`, `reviewer_name`, `reviewer_email`, `rating`, `title`, `comment`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($sampleReviews as $r) {
        $stmtRev->bind_param("ississs", $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6]);
        $stmtRev->execute();
    }
}

if (!function_exists('resolveCarImageUrl')) {
    function resolveCarImageUrl($imageUrl, $baseUrl = '') {
        $imageUrl = trim($imageUrl ?? '');
        if (empty($imageUrl)) {
            return $baseUrl . 'assets/images/BMW4sedan.jpg';
        }
        if (strpos($imageUrl, 'http://') === 0 || strpos($imageUrl, 'https://') === 0) {
            return $imageUrl;
        }
        $cleanPath = preg_replace('#^(\.\./|\./|/)+#', '', $imageUrl);
        return $baseUrl . $cleanPath;
    }
}

if (!function_exists('formatBmwPrice')) {
    function formatBmwPrice($price) {
        $val = floatval(str_replace(',', '', (string)$price));
        return number_format($val, 2);
    }
}

if (!function_exists('formatPriceInLakhCrore')) {
    function formatPriceInLakhCrore($price) {
        $val = floatval(str_replace(',', '', (string)$price));
        if ($val >= 10000000) {
            return '₹' . number_format($val / 10000000, 2) . ' Cr';
        } elseif ($val >= 100000) {
            return '₹' . number_format($val / 100000, 2) . ' Lakh';
        }
        return '₹' . number_format($val, 2);
    }
}

if (!function_exists('getUserWishlistCount')) {
    function getUserWishlistCount($conn, $user_id) {
        if (!$user_id) return 0;
        $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM `wishlist` WHERE `user_id` = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return (int)($res['cnt'] ?? 0);
    }
}

if (!function_exists('isCarInWishlist')) {
    function isCarInWishlist($conn, $user_id, $car_id) {
        if (!$user_id || !$car_id) return false;
        $stmt = $conn->prepare("SELECT id FROM `wishlist` WHERE `user_id` = ? AND `car_id` = ?");
        $stmt->bind_param("ii", $user_id, $car_id);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }
}

if (!function_exists('getCarAverageRating')) {
    function getCarAverageRating($conn, $car_id) {
        $stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as cnt FROM `reviews` WHERE `car_id` = ? AND `status` = 'approved'");
        $stmt->bind_param("i", $car_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return [
            'avg' => round(floatval($res['avg_rating'] ?? 5.0), 1),
            'count' => (int)($res['cnt'] ?? 0)
        ];
    }
}

if (!function_exists('sendBmwConciergeEmail')) {
    function sendBmwConciergeEmail($toEmail, $recipientName, $subject, $replyMessage, $originalMessage = '', $inquiryType = '') {
        $cleanTo = filter_var($toEmail, FILTER_SANITIZE_EMAIL);
        if (!$cleanTo) return ['success' => false, 'error' => 'Invalid recipient email address'];

        // Brand-styled luxury HTML email body
        $htmlBody = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>' . htmlspecialchars($subject) . '</title>
    <style>
        body { margin:0; padding:0; background-color:#0b1120; font-family:"Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color:#334155; }
        .email-wrapper { max-width:640px; margin:30px auto; background:#ffffff; border-radius:14px; overflow:hidden; border:1px solid #e2e8f0; box-shadow:0 15px 35px rgba(0,0,0,0.2); }
        .email-header { background:linear-gradient(135deg, #090e1a 0%, #1e293b 100%); padding:35px 30px; text-align:center; border-bottom:3px solid #0879d1; }
        .email-header h1 { margin:0; color:#ffffff; font-size:26px; font-weight:800; letter-spacing:1.5px; }
        .email-header h1 span { color:#38bdf8; }
        .email-header p { margin:6px 0 0; color:#94a3b8; font-size:11px; text-transform:uppercase; letter-spacing:2px; font-weight:700; }
        .email-body { padding:35px 32px; background:#ffffff; }
        .greeting { font-size:16px; font-weight:800; color:#0f172a; margin-bottom:18px; }
        .inquiry-quote { background:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; padding:16px 18px; margin:22px 0; font-size:13.5px; color:#0369a1; }
        .inquiry-label { font-weight:800; text-transform:uppercase; font-size:10.5px; letter-spacing:1px; margin-bottom:6px; color:#0284c7; }
        .content-box { background:#f8fafc; border-left:4px solid #0879d1; padding:20px; border-radius:0 10px 10px 0; margin:22px 0; font-size:14.5px; line-height:1.7; color:#1e293b; border-top:1px solid #e2e8f0; border-right:1px solid #e2e8f0; border-bottom:1px solid #e2e8f0; }
        .signature-block { margin-top:28px; padding-top:20px; border-top:1px solid #e2e8f0; }
        .footer { background:#090e1a; color:#94a3b8; padding:25px 30px; text-align:center; font-size:11.5px; line-height:1.6; }
        .footer .tagline { color:#ffffff; font-weight:800; letter-spacing:1.2px; font-size:12px; margin-bottom:6px; }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="email-header">
            <h1><span>BMW</span> MOTORS</h1>
            <p>Executive Concierge Services &bull; Official Communication</p>
        </div>
        <div class="email-body">
            <div class="greeting">Dear ' . htmlspecialchars($recipientName) . ',</div>
            <p style="font-size:14px; line-height:1.65; color:#475569; margin:0 0 15px;">
                Thank you for contacting BMW Motors. Our executive client concierge team has reviewed your inquiry and prepared the official response detailed below:
            </p>' . (!empty($originalMessage) ? '
            <div class="inquiry-quote">
                <div class="inquiry-label">Your Inquiry &bull; ' . htmlspecialchars($inquiryType ?: 'Vehicle Inquiry') . '</div>
                <div style="font-style:italic;">"' . nl2br(htmlspecialchars($originalMessage)) . '"</div>
            </div>' : '') . '
            <div class="content-box">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:1px; color:#0879d1; margin-bottom:8px;">Concierge Response:</div>
                ' . nl2br(htmlspecialchars($replyMessage)) . '
            </div>
            <p style="font-size:13.5px; line-height:1.6; color:#64748b; margin-top:22px;">
                If you require further vehicle specifications, bespoke M-Performance configuration assistance, or wish to schedule a private showroom walkthrough, our concierge team is at your complete disposal.
            </p>
            <div class="signature-block">
                <p style="font-size:14px; font-weight:800; color:#0f172a; margin:0 0 3px;">
                    BMW Executive Client Relations
                </p>
                <p style="font-size:12px; color:#0879d1; font-weight:700; margin:0 0 2px;">
                    Sheer Driving Pleasure
                </p>
                <p style="font-size:11.5px; color:#94a3b8; margin:0;">
                    BMW Customer Experience & Fleet Management Portal
                </p>
            </div>
        </div>
        <div class="footer">
            <div class="tagline">BMW MOTORS CONCIERGE DIVISION</div>
            <p style="margin:4px 0;">This electronic transmission is confidential and intended strictly for the named recipient.</p>
            <p style="margin:4px 0;">&copy; ' . date('Y') . ' BMW Motors. All rights reserved.</p>
        </div>
    </div>
</body>
</html>';

        $plainBody = "Dear " . $recipientName . ",\n\n"
                   . "Thank you for contacting BMW Motors.\n\n"
                   . "Inquiry Type: " . ($inquiryType ?: 'General') . "\n"
                   . "Your Message:\n" . $originalMessage . "\n\n"
                   . "Concierge Response:\n" . $replyMessage . "\n\n"
                   . "Warm regards,\nBMW Executive Client Relations\nSheer Driving Pleasure";

        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: BMW Motors Concierge <concierge@bmw.com>\r\n";
        $headers .= "Reply-To: concierge@bmw.com\r\n";
        $headers .= "X-Mailer: BMW-Concierge-Mailer/2.0\r\n";

        $mailSent = @mail($cleanTo, $subject, $htmlBody, $headers);

        return [
            'success' => true,
            'mail_sent' => $mailSent,
            'html' => $htmlBody,
            'plain' => $plainBody,
            'subject' => $subject,
            'to' => $cleanTo
        ];
    }
}

require_once __DIR__ . '/../includes/security.php';
?>