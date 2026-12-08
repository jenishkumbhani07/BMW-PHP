<?php
require_once '../config/db.php';
include '../includes/header.php';

$car_id = intval($_GET['id'] ?? 0);
$car = null;

if ($car_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM `cars` WHERE `id` = ? LIMIT 1");
    $stmt->bind_param("i", $car_id);
    $stmt->execute();
    $car = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$car) {
    echo "<div class='page-wrapper' style='max-width:800px; margin:60px auto; text-align:center;'>
            <div class='alert-box alert-danger'>Vehicle not found in the BMW catalog.</div>
            <a href='view_cars.php' class='btn-primary-bmw' style='margin-top:15px;'>Browse BMW Fleet</a>
          </div>";
    include '../includes/footer.php';
    exit();
}

$fuel = $car['fuel_type'] ?? 'Petrol';
$user_id = $_SESSION['user_id'] ?? 0;
$in_wish = ($user_id > 0) ? isCarInWishlist($conn, $user_id, $car['id']) : false;
$ratingInfo = getCarAverageRating($conn, $car['id']);

$rev_stmt = $conn->prepare("SELECT * FROM `reviews` WHERE `car_id` = ? AND `status` = 'approved' ORDER BY id DESC LIMIT 4");
$rev_stmt->bind_param("i", $car['id']);
$rev_stmt->execute();
$car_reviews = $rev_stmt->get_result();
?>

<div class="page-wrapper" style="max-width: 1200px; margin: 40px auto 80px; padding: 0 25px;">
    <div style="margin-bottom: 20px;">
        <a href="view_cars.php" style="color: var(--bmw-blue); font-weight: 700; text-decoration: none; font-size: 14px;">&larr; Back to BMW Fleet</a>
    </div>

    <div class="form-card" style="padding: 32px; display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 32px; align-items: center;">
        <div style="position: relative; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;">
            <img src="<?= htmlspecialchars(resolveCarImageUrl($car['image_url'], $base_url)) ?>" alt="<?= htmlspecialchars($car['model_name']) ?>" style="width: 100%; height: 340px; object-fit: cover; display: block;" onerror="this.src='<?= $base_url ?>assets/images/BMW4sedan.jpg'">
            <form method="POST" action="wishlist_toggle.php" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? ('car_details.php?id=' . (int)$car['id'])) ?>">
                <button type="submit" class="btn-card-wishlist <?= $in_wish ? 'active' : '' ?>" title="<?= $in_wish ? 'Saved in Garage' : 'Add to Saved Garage' ?>" style="cursor:pointer;">
                    <?= $in_wish ? '❤️' : '🤍' ?>
                </button>
            </form>
        </div>

        <div>
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 10px;">
                <span class="section-tag"><?= htmlspecialchars($car['series']) ?></span>
                <?php if (!empty($car['is_latest'])): ?>
                    <span class="car-badge" style="background: #f59e0b; color: #fff;">⚡ LATEST ARRIVAL</span>
                <?php endif; ?>
                <a href="reviews.php?car_id=<?= (int)$car['id'] ?>" class="rating-mini-badge">★ <?= $ratingInfo['avg'] ?> (<?= $ratingInfo['count'] ?> reviews)</a>
            </div>

            <h1 style="font-size: 32px; font-weight: 800; color: #0f172a; margin-bottom: 8px;"><?= htmlspecialchars($car['model_name']) ?></h1>
            <div style="font-size: 26px; font-weight: 800; color: var(--bmw-blue); margin-bottom: 16px;">
                <?= formatPriceInLakhCrore($car['price']) ?>
                <small style="font-size: 13px; color: #64748b; font-weight: 600; display: block;">Ex-Showroom ₹<?= formatBmwPrice($car['price']) ?></small>
            </div>

            <div class="car-specs-row" style="margin-bottom: 22px;">
                <div class="spec-box">
                    <small>Series</small>
                    <span><?= htmlspecialchars($car['series']) ?></span>
                </div>
                <div class="spec-box">
                    <small>Fuel Type</small>
                    <span><?= htmlspecialchars($fuel) ?></span>
                </div>
                <div class="spec-box" style="flex: 1.4;">
                    <small>Transmission</small>
                    <span><?= htmlspecialchars($car['transmission']) ?></span>
                </div>
            </div>

            <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px;">
                <a href="pre_order.php?model=<?= urlencode($car['model_name']) ?>&car_id=<?= (int)$car['id'] ?>" class="btn-primary-bmw">⚡ Pre-Order Now</a>
                <a href="test_drive.php?model=<?= urlencode($car['model_name']) ?>&car_id=<?= (int)$car['id'] ?>" class="btn-outline-bmw">🏁 Book Test Drive</a>
            </div>

            <div style="display: flex; gap: 14px; flex-wrap: wrap; font-size: 13.5px; font-weight: 700;">
                <a href="compare.php?car1=<?= (int)$car['id'] ?>" style="color: var(--bmw-blue); text-decoration: none;">⚖️ Compare Specs</a>
                <a href="finance_calculator.php?model=<?= urlencode($car['model_name']) ?>&price=<?= $car['price'] ?>" style="color: var(--bmw-blue); text-decoration: none;">💰 Calculate EMI</a>
                <a href="contact.php?model=<?= urlencode($car['model_name']) ?>" style="color: var(--bmw-blue); text-decoration: none;">💬 Concierge Inquiry</a>
            </div>
        </div>
    </div>

    <div style="margin-top: 40px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
            <h3 style="font-size: 22px; font-weight: 800; color: #0f172a;">Verified Owner Reviews</h3>
            <a href="reviews.php?car_id=<?= (int)$car['id'] ?>" style="color: var(--bmw-blue); font-weight: 700; text-decoration: none; font-size: 14px;">All Reviews &rarr;</a>
        </div>

        <?php if ($car_reviews && $car_reviews->num_rows > 0): ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px;">
                <?php while ($rev = $car_reviews->fetch_assoc()): ?>
                    <div class="review-card" style="background: #fff;">
                        <div style="color: #d97706; font-weight: 800; margin-bottom: 8px;"><?= str_repeat('★', (int)$rev['rating']) ?></div>
                        <h4 style="font-size: 15px; font-weight: 800; color: #0f172a; margin-bottom: 6px;">"<?= htmlspecialchars($rev['title']) ?>"</h4>
                        <p style="font-size: 13px; color: #475569; line-height: 1.5; margin-bottom: 10px;"><?= htmlspecialchars(mb_strimwidth($rev['comment'], 0, 140, '...')) ?></p>
                        <small style="color: #64748b; font-weight: 700;"><?= htmlspecialchars($rev['reviewer_name']) ?></small>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="form-card" style="text-align: center; color: #64748b;">
                No owner reviews for this model yet. <a href="reviews.php?car_id=<?= (int)$car['id'] ?>#writeReviewForm" style="color: var(--bmw-blue); font-weight: 700;">Be the first to review &rarr;</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$rev_stmt->close();
include '../includes/footer.php';
?>
