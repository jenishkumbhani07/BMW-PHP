<?php 
require_once 'config/db.php';
include 'includes/header.php'; 

// Fetch admin-selected latest flagship car for spotlight showcase (fallback to newest id)
$spotlight_car = $conn->query("SELECT * FROM `cars` WHERE `is_latest` = 1 LIMIT 1")->fetch_assoc();
if (!$spotlight_car) {
    $spotlight_car = $conn->query("SELECT * FROM `cars` ORDER BY id DESC LIMIT 1")->fetch_assoc();
}

// Fetch latest cars for home preview (newest models first)
$latest_cars = $conn->query("SELECT * FROM `cars` ORDER BY id DESC LIMIT 8");
?>

<!-- HERO SECTION -->
<section class="hero">
    <div class="hero-content">
        <span class="hero-tag">BMW Cars Models Management</span>
        <h1>THE ULTIMATE<br>DRIVING MACHINE</h1>
        <p>
            Discover unmatched luxury, engineering performance, and intelligent mobility with our complete BMW vehicle ecosystem.
        </p>
        <div class="hero-actions">
            <a href="pages/view_cars.php?sort=latest" class="btn-primary-bmw">
                Explore Latest Models
            </a>
            <a href="#latest-spotlight" class="btn-secondary-bmw" style="background: rgba(8, 121, 209, 0.25); border-color: #38bdf8; color: #fff;">
                ⚡ Latest Arrival Spotlight
            </a>
            <a href="pages/test_drive.php" class="btn-secondary-bmw">
                Book Test Drive
            </a>
        </div>
    </div>
</section>

<!-- BRAND STATS BAR -->
<section class="stats-bar">
    <div class="stats-container">
        <div class="stat-item">
            <h3>14+</h3>
            <p>Flagship Models</p>
        </div>
        <div class="stat-item">
            <h3>M Power</h3>
            <p>TwinPower Turbo Dynamics</p>
        </div>
        <div class="stat-item">
            <h3>i-Series</h3>
            <p>100% Electric Innovation</p>
        </div>
        <div class="stat-item">
            <h3>24/7</h3>
            <p>VIP Concierge & Booking</p>
        </div>
    </div>
</section>

<!-- LATEST CAR SPOTLIGHT SHOWCASE (NEWEST ARRIVAL) -->
<?php if ($spotlight_car): 
    $s_fuel = $spotlight_car['fuel_type'] ?? 'Petrol';
    $s_user_id = $_SESSION['user_id'] ?? 0;
    $s_in_wish = ($s_user_id > 0) ? isCarInWishlist($conn, $s_user_id, $spotlight_car['id']) : false;
    $s_rating = getCarAverageRating($conn, $spotlight_car['id']);
?>
<section class="latest-spotlight-section" id="latest-spotlight">
    <div class="latest-spotlight-container">
        <div class="spotlight-header">
            <span class="section-tag" style="background: rgba(8, 121, 209, 0.2); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.35);">
                ⚡ Latest Flagship Showcase
            </span>
            <h2 style="font-size: 34px; font-weight: 800; color: #ffffff; margin-top: 10px; letter-spacing: -0.5px;">
                Newest Arrival: <?= htmlspecialchars($spotlight_car['model_name']) ?>
            </h2>
            <p style="color: #94a3b8; font-size: 15px; max-width: 650px; margin: 8px auto 0;">
                Directly from BMW manufacturing &mdash; experience the newest flagship addition to our luxury fleet.
            </p>
        </div>

        <div class="spotlight-card">
            <div class="spotlight-info">
                <div class="spotlight-badge-row">
                    <span class="spotlight-new-pill">
                        ⚡ NEWEST ARRIVAL
                    </span>
                    <span class="spotlight-series-pill">
                        <?= htmlspecialchars($spotlight_car['series']) ?>
                    </span>
                    <span class="spotlight-series-pill" style="border-color: rgba(56, 189, 248, 0.3); color: #38bdf8;">
                        ★ <?= $s_rating['avg'] ?> (<?= $s_rating['count'] ?> reviews)
                    </span>
                </div>

                <h3 class="spotlight-title"><?= htmlspecialchars($spotlight_car['model_name']) ?></h3>
                
                <p class="spotlight-desc">
                    Uncompromising dynamics meet heritage pedigree. Powered by legendary Bavarian engineering, featuring precision suspension, driver-centric cockpit ergonomics, and track-ready performance calibrated for ultimate driving thrills.
                </p>

                <div class="spotlight-price-box">
                    <div>
                        <span class="spotlight-price-label">Ex-Showroom Price</span>
                        <div class="spotlight-price-value"><?= formatPriceInLakhCrore($spotlight_car['price']) ?></div>
                    </div>
                    <div style="text-align: right;">
                        <span class="spotlight-price-label">Booking Token</span>
                        <span style="color: #34d399; font-weight: 700; font-size: 15px;">₹2,00,000</span>
                    </div>
                </div>

                <div class="spotlight-specs-grid">
                    <div class="spotlight-spec-item">
                        <small>Series</small>
                        <span><?= htmlspecialchars($spotlight_car['series']) ?></span>
                    </div>
                    <div class="spotlight-spec-item">
                        <small>Fuel Type</small>
                        <span><?= htmlspecialchars($s_fuel) ?></span>
                    </div>
                    <div class="spotlight-spec-item">
                        <small>Transmission</small>
                        <span style="font-size: 11.5px;"><?= htmlspecialchars($spotlight_car['transmission']) ?></span>
                    </div>
                </div>

                <div class="spotlight-actions">
                    <a href="pages/pre_order.php?model=<?= urlencode($spotlight_car['model_name']) ?>&car_id=<?= $spotlight_car['id'] ?>" class="btn-primary-bmw" style="padding: 13px 26px;">
                        Pre-Order Latest Model &rarr;
                    </a>
                    <a href="pages/test_drive.php?model=<?= urlencode($spotlight_car['model_name']) ?>&car_id=<?= $spotlight_car['id'] ?>" class="btn-outline-bmw" style="border-color: rgba(255,255,255,0.3); color: #fff; padding: 13px 22px;">
                        Book Test Drive
                    </a>
                    <a href="pages/compare.php?car1=<?= $spotlight_car['id'] ?>" class="btn-outline-bmw" style="border-color: rgba(255,255,255,0.2); color: #94a3b8; padding: 13px 18px;" title="Compare with other models">
                        ⚖️ Compare
                    </a>
                </div>
            </div>

            <div class="spotlight-image-box">
                <img src="<?= htmlspecialchars(resolveCarImageUrl($spotlight_car['image_url'], $base_url)) ?>" alt="<?= htmlspecialchars($spotlight_car['model_name']) ?>" onerror="this.src='<?= $base_url ?>assets/images/BMW4sedan.jpg'">
                
                <form method="POST" action="pages/wishlist_toggle.php" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="car_id" value="<?= (int)$spotlight_car['id'] ?>">
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'index.php') ?>">
                    <button type="submit" class="spotlight-wishlist-btn" title="<?= $s_in_wish ? 'Saved in Garage' : 'Add to Saved Garage' ?>" style="cursor:pointer;">
                        <?= $s_in_wish ? '❤️' : '🤍' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- WHY CHOOSE BMW / FEATURES -->
<section class="features">
    <div class="section-header">
        <span class="section-tag">Pioneering Excellence</span>
        <h2>Why Choose BMW Motors?</h2>
    </div>

    <div class="feature-container">
        <div class="feature-card">
            <div class="feature-icon">✨</div>
            <h3>Luxury Design</h3>
            <p>
                Hand-stitched interiors, iconic kidney grilles, and aerodynamic contours sculpted for executive distinction.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">⚡</div>
            <h3>Powerful Performance</h3>
            <p>
                Near 50:50 weight distribution, M Sport differentials, and xDrive intelligent all-wheel drive for precision handling.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🛡️</div>
            <h3>Intelligent Safety</h3>
            <p>
                BMW Driving Assistant Professional, gesture control cockpits, and LiDAR-assisted autonomous driving tech.
            </p>
        </div>
    </div>
</section>

<!-- LATEST BMW MODELS SHOWCASE -->
<section class="models-section">
    <div class="section-header">
        <span class="section-tag">Newest Arrivals & Releases</span>
        <h2>Latest BMW Vehicles</h2>
        <p style="color: var(--bmw-text-muted); margin-top: 10px;">
            Experience the latest innovations in German luxury, pure electric dynamics, and M Performance engineering.
        </p>
    </div>

    <div class="models-grid">
        <?php 
        $counter = 0;
        while($car = $latest_cars->fetch_assoc()): 
            $counter++;
            $fuel = $car['fuel_type'] ?? 'Petrol';
            $badge = stripos($fuel, 'Electric') !== false ? 'Electric' : (strpos($car['series'], 'X') !== false ? 'SAV / SUV' : (strpos($car['series'], 'M') !== false ? 'M Performance' : 'Sedan'));
            $user_id = $_SESSION['user_id'] ?? 0;
            $in_wish = false;
            if ($user_id > 0) {
                $in_wish = isCarInWishlist($conn, $user_id, $car['id']);
            }
            $ratingInfo = getCarAverageRating($conn, $car['id']);
        ?>
            <div class="car-card">
                <div class="car-image-box">
                    <img src="<?= htmlspecialchars(resolveCarImageUrl($car['image_url'], $base_url)) ?>" alt="<?= htmlspecialchars($car['model_name']) ?>" onerror="this.src='<?= $base_url ?>assets/images/BMW4sedan.jpg'">
                    <div style="position: absolute; top: 12px; left: 12px; display: flex; flex-direction: column; gap: 5px; z-index: 2;">
                        <?php if ($counter <= 3): ?>
                            <span class="car-badge" style="background: linear-gradient(135deg, #0879d1, #2563eb); color: #fff; font-weight: 800; letter-spacing: 0.5px; box-shadow: 0 4px 12px rgba(8, 121, 209, 0.4);">
                                ⚡ NEW ARRIVAL
                            </span>
                        <?php endif; ?>
                        <span class="car-badge"><?= htmlspecialchars($badge) ?></span>
                    </div>

                    <!-- Wishlist button -->
                    <form method="POST" action="pages/wishlist_toggle.php" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                        <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'index.php') ?>">
                        <button type="submit" class="btn-card-wishlist <?= $in_wish ? 'active' : '' ?>" title="<?= $in_wish ? 'Saved in Garage' : 'Add to Saved Garage' ?>" style="cursor:pointer;">
                            <?= $in_wish ? '❤️' : '🤍' ?>
                        </button>
                    </form>
                </div>
                <div class="car-content">
                    <div class="car-header">
                        <h3><a href="pages/car_details.php?id=<?= (int)$car['id'] ?>" style="color:inherit; text-decoration:none;"><?= htmlspecialchars($car['model_name']) ?></a></h3>
                    </div>
                    <div class="car-series-tag">
                        <span><?= htmlspecialchars($car['series']) ?> &bull; <?= htmlspecialchars($fuel) ?></span>
                        <a href="pages/reviews.php?car_id=<?= $car['id'] ?>" class="rating-mini-badge" title="View Reviews">
                            ★ <?= $ratingInfo['avg'] ?> (<?= $ratingInfo['count'] ?>)
                        </a>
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
                            <small>Starting from</small>
                            <?= formatPriceInLakhCrore($car['price']) ?>
                        </div>
                        <div class="card-actions">
                            <a href="pages/pre_order.php?model=<?= urlencode($car['model_name']) ?>&car_id=<?= $car['id'] ?>" class="btn-sm-action" style="background:var(--bmw-blue); color:#fff; border:1.5px solid var(--bmw-blue);">Pre-Order</a>
                            <a href="pages/test_drive.php?model=<?= urlencode($car['model_name']) ?>&car_id=<?= $car['id'] ?>" class="btn-sm-action btn-blue-outline">Test Drive</a>
                        </div>
                    </div>

                    <div class="car-card-sub-actions">
                        <a href="pages/compare.php?car1=<?= $car['id'] ?>" class="sub-act-btn">
                            ⚖️ Compare
                        </a>
                        <a href="pages/finance_calculator.php?model=<?= urlencode($car['model_name']) ?>&price=<?= $car['price'] ?>" class="sub-act-btn">
                            💰 Calc EMI
                        </a>
                        <a href="pages/reviews.php?car_id=<?= $car['id'] ?>" class="sub-act-btn">
                            ⭐ Reviews
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <div style="text-align:center; margin-top: 45px; display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
        <a href="pages/view_cars.php?sort=latest" class="btn-primary-bmw">Explore All Latest BMW Models &rarr;</a>
        <a href="pages/compare.php" class="btn-outline-bmw">⚖️ Compare Flagship Models</a>
    </div>
</section>

<!-- LUXURY SERVICES & CONCIERGE HIGHLIGHT -->
<section style="background: #090e1a; color: #fff; padding: 70px 20px; border-top: 3px solid #0879d1; border-bottom: 1px solid #1e293b;">
    <div style="max-width: 1250px; margin: 0 auto;">
        <div style="text-align: center; margin-bottom: 50px;">
            <span class="section-tag" style="background: rgba(255,255,255,0.15); color: #fff; border: 1px solid rgba(255,255,255,0.3);">
                The BMW Ownership Ecosystem
            </span>
            <h2 style="font-size: 32px; font-weight: 800; color: #fff; margin-top: 10px; letter-spacing: -0.5px;">
                Comprehensive Luxury Automotive Services
            </h2>
            <p style="color: #94a3b8; font-size: 15px; max-width: 650px; margin: 8px auto 0;">
                From real-time factory order tracking to precision EMI financing and certified workshop maintenance.
            </p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px;">
            <div class="feature-card" style="background: #111827; border-color: #1e293b; color: #fff; text-align: left; padding: 28px 24px;">
                <div class="feature-icon" style="background: #1e293b;">❤️</div>
                <h3 style="color: #fff; font-size: 18px; margin: 12px 0 6px;">Saved Garage</h3>
                <p style="color: #94a3b8; font-size: 13.5px; line-height: 1.5; margin-bottom: 15px;">
                    Bookmark favorite models, preserve customized specs, and sync across all devices.
                </p>
                <a href="pages/wishlist.php" style="color: #38bdf8; font-weight: 700; font-size: 13px; text-decoration: none;">
                    Open Saved Garage &rarr;
                </a>
            </div>

            <div class="feature-card" style="background: #111827; border-color: #1e293b; color: #fff; text-align: left; padding: 28px 24px;">
                <div class="feature-icon" style="background: #1e293b;">⚖️</div>
                <h3 style="color: #fff; font-size: 18px; margin: 12px 0 6px;">Side-by-Side Compare</h3>
                <p style="color: #94a3b8; font-size: 13.5px; line-height: 1.5; margin-bottom: 15px;">
                    Inspect horsepower, 0-100 acceleration, cockpit displays, and sound systems side-by-side.
                </p>
                <a href="pages/compare.php" style="color: #38bdf8; font-weight: 700; font-size: 13px; text-decoration: none;">
                    Launch Comparison Matrix &rarr;
                </a>
            </div>

            <div class="feature-card" style="background: #111827; border-color: #1e293b; color: #fff; text-align: left; padding: 28px 24px;">
                <div class="feature-icon" style="background: #1e293b;">💰</div>
                <h3 style="color: #fff; font-size: 18px; margin: 12px 0 6px;">Financial Services</h3>
                <p style="color: #94a3b8; font-size: 13.5px; line-height: 1.5; margin-bottom: 15px;">
                    Simulate monthly EMI payments with adjustable down payments, tenures, and interest rates.
                </p>
                <a href="pages/finance_calculator.php" style="color: #38bdf8; font-weight: 700; font-size: 13px; text-decoration: none;">
                    Calculate Monthly EMI &rarr;
                </a>
            </div>

            <div class="feature-card" style="background: #111827; border-color: #1e293b; color: #fff; text-align: left; padding: 28px 24px;">
                <div class="feature-icon" style="background: #1e293b;">🔍</div>
                <h3 style="color: #fff; font-size: 18px; margin: 12px 0 6px;">Live Status Tracker</h3>
                <p style="color: #94a3b8; font-size: 13.5px; line-height: 1.5; margin-bottom: 15px;">
                    Check your pre-order milestones, test drive confirmation, and print digital vouchers.
                </p>
                <a href="pages/booking_status.php" style="color: #38bdf8; font-weight: 700; font-size: 13px; text-decoration: none;">
                    Track Reservation Now &rarr;
                </a>
            </div>
        </div>
    </div>
</section>

<!-- CUSTOMER REVIEWS TESTIMONIAL PREVIEW -->
<section style="padding: 70px 20px; background: #f8fafc;">
    <div style="max-width: 1250px; margin: 0 auto;">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 35px; flex-wrap: wrap; gap: 15px;">
            <div>
                <span class="section-tag">Owner Experiences</span>
                <h2 style="font-size: 28px; font-weight: 800; color: #0f172a; margin-top: 6px;">
                    What BMW Drivers Say
                </h2>
                <p style="color: #64748b; font-size: 14px; margin-top: 4px;">Verified owner impressions and road dynamics reviews.</p>
            </div>
            <div>
                <a href="pages/reviews.php" class="btn-outline-bmw">View All Reviews &rarr;</a>
            </div>
        </div>

        <?php 
            $home_reviews = $conn->query("SELECT r.*, c.model_name FROM `reviews` r LEFT JOIN `cars` c ON r.car_id = c.id WHERE r.status = 'approved' ORDER BY r.id DESC LIMIT 3");
        ?>
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px;">
            <?php while($rev = $home_reviews->fetch_assoc()): ?>
                <div class="review-card" style="background: #fff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <span style="color: #d97706; font-size: 16px; font-weight: 800;">
                            <?= str_repeat('★', $rev['rating']) ?>
                        </span>
                        <small style="color: #94a3b8; font-size: 11px;"><?= date('M d, Y', strtotime($rev['created_at'])) ?></small>
                    </div>
                    <h4 style="font-size: 15px; font-weight: 800; color: #0f172a; margin-bottom: 8px;">
                        "<?= htmlspecialchars($rev['title']) ?>"
                    </h4>
                    <p style="font-size: 13px; color: #475569; line-height: 1.5; margin-bottom: 14px;">
                        <?= htmlspecialchars(mb_strimwidth($rev['comment'], 0, 150, '...')) ?>
                    </p>
                    <div style="border-top: 1px solid #f1f5f9; padding-top: 10px; display: flex; justify-content: space-between; align-items: center;">
                        <strong style="font-size: 12.5px; color: #0f172a;"><?= htmlspecialchars($rev['reviewer_name']) ?></strong>
                        <span style="font-size: 11px; color: var(--bmw-blue); font-weight: 700;"><?= htmlspecialchars($rev['model_name'] ?? 'BMW Fleet') ?></span>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>