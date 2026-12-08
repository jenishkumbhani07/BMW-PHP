<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

// Enforce login for saved garage / wishlist
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=wishlist.php&msg=" . urlencode("Please sign in with your BMW ID to view your Saved Garage."));
    exit();
}

$user_id = (int)$_SESSION['user_id'];
include '../includes/header.php';

$toast = $_GET['toast'] ?? '';

// Fetch saved car IDs
$saved_car_ids = [];
$stmt = $conn->prepare("SELECT car_id FROM `wishlist` WHERE `user_id` = ? ORDER BY id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $saved_car_ids[] = (int)$r['car_id'];
}
$stmt->close();

$cars = [];
if (!empty($saved_car_ids)) {
    $in_clause = implode(',', $saved_car_ids);
    $sql = "SELECT * FROM `cars` WHERE `id` IN ($in_clause) ORDER BY FIELD(id, $in_clause)";
    $cars_res = $conn->query($sql);
    if ($cars_res) {
        while ($c = $cars_res->fetch_assoc()) {
            $cars[] = $c;
        }
    }
}
?>

<div class="wishlist-hero-banner">
    <div class="wishlist-hero-container">
        <div>
            <span class="section-tag" style="background: rgba(255,255,255,0.15); color: #fff; border: 1px solid rgba(255,255,255,0.3);">Private Collection</span>
            <h1 style="color: #fff; font-size: 36px; font-weight: 800; margin-top: 10px; letter-spacing: -0.5px;">My Saved Garage & Wishlist</h1>
            <p style="color: #cbd5e1; font-size: 15px; max-width: 650px; margin-top: 8px;">
                Review your hand-picked BMW performance flagships, compare engineering metrics side-by-side, or lock in exclusive production allocations.
            </p>
        </div>
        <?php if (!empty($cars)): ?>
            <div class="wishlist-hero-actions">
                <span class="wishlist-count-badge"><?= count($cars) ?> Vehicle<?= count($cars) > 1 ? 's' : '' ?> Saved</span>
                <?php 
                    $compare_url = 'compare.php?' . http_build_query(['cars' => array_column($cars, 'id')]);
                ?>
                <a href="<?= $compare_url ?>" class="btn-primary-bmw" style="background: #ffffff !important; color: #0f172a !important; border: none !important;">
                    ⚖️ Compare All Saved &rarr;
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="page-wrapper" style="max-width: 1300px; margin: 40px auto; padding: 0 25px;">
    <?php if ($toast): ?>
        <div class="alert-box alert-success" style="margin-bottom: 25px;">
            <?= htmlspecialchars($toast) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($cars)): ?>
        <div class="empty-garage-card">
            <div class="empty-icon-circle">❤️</div>
            <h2 style="font-size: 26px; font-weight: 800; color: #0f172a; margin-bottom: 10px;">Your Saved Garage is Currently Empty</h2>
            <p style="color: #64748b; font-size: 15px; max-width: 500px; margin: 0 auto 30px; line-height: 1.6;">
                Tap the heart icon on any BMW model across our digital showroom to bookmark performance vehicles for comparison and priority reservation.
            </p>
            <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                <a href="view_cars.php" class="btn-primary-bmw">Browse All BMW Models</a>
                <a href="compare.php" class="btn-outline-bmw">Explore Car Comparison</a>
            </div>
        </div>
    <?php else: ?>
        <div class="wishlist-toolbar">
            <div style="font-size: 14px; color: #475569; font-weight: 600;">
                Showing <strong><?= count($cars) ?></strong> saved vehicle<?= count($cars) > 1 ? 's' : '' ?> in your personal collection.
            </div>
            <?php if (!$user_id): ?>
                <div class="guest-sync-pill">
                    💡 Tip: <a href="login.php" style="color: #0879d1; font-weight: 700;">Sign In with BMW ID</a> to synchronize your saved garage across your phone and tablet.
                </div>
            <?php endif; ?>
        </div>

        <div class="models-grid">
            <?php foreach ($cars as $car): ?>
                <?php 
                    $fuel = $car['fuel_type'] ?? 'Petrol';
                    $badge = stripos($fuel, 'Electric') !== false ? 'Electric' : (strpos($car['series'], 'X') !== false ? 'SAV / SUV' : (strpos($car['series'], 'M') !== false ? 'M Performance' : 'Sedan'));
                    $ratingInfo = getCarAverageRating($conn, $car['id']);
                ?>
                <div class="car-card wishlist-card">
                    <div class="car-image-box">
                        <img src="<?= htmlspecialchars(resolveCarImageUrl($car['image_url'], $base_url)) ?>" alt="<?= htmlspecialchars($car['model_name']) ?>" onerror="this.src='<?= $base_url ?>assets/images/BMW4sedan.jpg'">
                        <span class="car-badge"><?= htmlspecialchars($badge) ?></span>
                        
                        <!-- Wishlist active toggle -->
                        <form method="POST" action="wishlist_toggle.php" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                            <input type="hidden" name="redirect" value="wishlist.php">
                            <button type="submit" class="btn-card-wishlist active" title="Remove from Saved Garage" style="cursor:pointer;">
                                ❤️
                            </button>
                        </form>
                    </div>
                    <div class="car-content">
                        <div class="car-header">
                            <h3><?= htmlspecialchars($car['model_name']) ?></h3>
                        </div>
                        <div class="car-series-tag">
                            <?= htmlspecialchars($car['series']) ?> &bull; <?= htmlspecialchars($fuel) ?>
                            <span class="rating-mini-badge" style="float: right;">
                                ★ <?= $ratingInfo['avg'] ?> (<?= $ratingInfo['count'] ?>)
                            </span>
                        </div>
                        
                        <div class="car-specs-row">
                            <div class="spec-box" style="flex: 1.2;">
                                <small>Transmission</small>
                                <span style="font-size: 11.5px;"><?= htmlspecialchars($car['transmission']) ?></span>
                            </div>
                            <div class="spec-box">
                                <small>Fuel</small>
                                <span><?= htmlspecialchars($fuel) ?></span>
                            </div>
                            <div class="spec-box">
                                <small>Series</small>
                                <span><?= htmlspecialchars($car['series']) ?></span>
                            </div>
                        </div>

                        <div class="car-footer">
                            <div class="car-price">
                                <small>Ex-showroom</small>
                                <?= formatPriceInLakhCrore($car['price']) ?>
                            </div>
                            <div class="card-actions">
                                <a href="pre_order.php?model=<?= urlencode($car['model_name']) ?>&car_id=<?= $car['id'] ?>" class="btn-sm-action" style="background:var(--bmw-blue); color:#fff; border:1.5px solid var(--bmw-blue);">Pre-Order</a>
                                <a href="test_drive.php?model=<?= urlencode($car['model_name']) ?>&car_id=<?= $car['id'] ?>" class="btn-sm-action btn-blue-outline">Test Drive</a>
                            </div>
                        </div>

                        <div class="wishlist-card-bottom-actions">
                            <a href="compare.php?car1=<?= $car['id'] ?>" class="btn-sub-link">
                                ⚖️ Add to Comparison
                            </a>
                            <a href="finance_calculator.php?model=<?= urlencode($car['model_name']) ?>&price=<?= $car['price'] ?>" class="btn-sub-link">
                                💰 Calc EMI
                            </a>
                            <form method="POST" action="wishlist_toggle.php" style="display:inline;" onsubmit="return confirm('Remove this vehicle from your Saved Garage?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                                <input type="hidden" name="redirect" value="wishlist.php">
                                <button type="submit" class="btn-sub-link link-danger" style="background:none; border:none; cursor:pointer; padding:0; font:inherit;">
                                    ✕ Remove
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
