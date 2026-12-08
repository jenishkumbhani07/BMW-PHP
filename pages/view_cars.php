<?php
require_once '../config/db.php';
include '../includes/header.php';

// Filter, Search, and Sort parameters
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'All';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'latest';

$sql = "SELECT * FROM `cars` WHERE 1=1";

if ($filter === 'Sedans') {
    $sql .= " AND (`series` IN ('7 Series', '4 Series', '3 Series', '5 Series') OR `model_name` LIKE '%Sedan%' OR `model_name` LIKE '%Gran Coupe%') AND `series` != 'X Series' AND `model_name` NOT LIKE '%X%'";
} elseif ($filter === 'X-Series') {
    $sql .= " AND (`series` = 'X Series' OR `model_name` LIKE '%X1%' OR `model_name` LIKE '%X3%' OR `model_name` LIKE '%X7%' OR `model_name` LIKE '%XM%')";
} elseif ($filter === 'M-Performance') {
    $sql .= " AND (`series` = 'M Series' OR `model_name` LIKE '% M%' OR `model_name` LIKE '%Competition%' OR `model_name` LIKE '%Heritage%')";
} elseif ($filter === 'Electric') {
    $sql .= " AND (`fuel_type` LIKE '%Electric%' OR `series` = 'i Series' OR `model_name` LIKE '%Electric%' OR `model_name` LIKE '%EV%')";
}

$params = [];
$types = '';
if (!empty($search)) {
    $like = '%' . $search . '%';
    $sql .= " AND (`model_name` LIKE ? OR `series` LIKE ? OR `fuel_type` LIKE ? OR `transmission` LIKE ?)";
    $params = [$like, $like, $like, $like];
    $types = 'ssss';
}

// Order by: latest first by default
if ($sort === 'price_asc') {
    $sql .= " ORDER BY price ASC";
} elseif ($sort === 'price_desc') {
    $sql .= " ORDER BY price DESC";
} elseif ($sort === 'name') {
    $sql .= " ORDER BY model_name ASC";
} else {
    // Default latest
    $sql .= " ORDER BY id DESC";
}
$stmt_cars = $conn->prepare($sql);
if (!empty($params)) {
    $stmt_cars->bind_param($types, ...$params);
}
$stmt_cars->execute();
$result = $stmt_cars->get_result();
?>

<!-- DEDICATED FLEET SEARCH & HERO BANNER -->
<section class="fleet-hero-header">
    <div class="fleet-hero-container">
        <span class="section-tag" style="background: rgba(255,255,255,0.15); color: #fff; border: 1px solid rgba(255,255,255,0.3);">
            Official Digital Fleet & Showroom
        </span>
        <h1 style="color: #ffffff; font-size: 38px; font-weight: 800; margin-top: 10px; letter-spacing: -0.5px;">
            Explore the BMW Fleet
        </h1>
        <p style="color: #cbd5e1; font-size: 15px; max-width: 650px; margin: 8px auto 0;">
            Search all precision-engineered BMW models, filter by series & powertrains, and compare bespoke technical specifications.
        </p>

        <!-- SEARCH FORM ON FLEET PAGE -->
        <div class="fleet-search-card">
            <form class="fleet-search-form" action="view_cars.php" method="GET">
                <?php if ($filter !== 'All'): ?>
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                <?php endif; ?>

                <div class="fleet-input-group">
                    <span class="fleet-search-icon">🔍</span>
                    <input type="text" name="search" class="fleet-search-input" placeholder="Search by model, series, powertrain (e.g. M8, i5, X7, Electric)..." value="<?= htmlspecialchars($search) ?>" autocomplete="off">
                    <?php if (!empty($search)): ?>
                        <?php
                            $clear_params = [];
                            if ($filter !== 'All') $clear_params['filter'] = $filter;
                            if ($sort !== 'latest') $clear_params['sort'] = $sort;
                            $clear_href = 'view_cars.php' . (!empty($clear_params) ? '?' . http_build_query($clear_params) : '');
                        ?>
                        <a href="<?= htmlspecialchars($clear_href) ?>" class="fleet-clear-btn" title="Clear search">
                            ✕ Clear
                        </a>
                    <?php endif; ?>
                </div>

                <select name="sort" class="fleet-sort-select" onchange="this.form.submit()">
                    <option value="latest" <?= ($sort === 'latest') ? 'selected' : '' ?>>⚡ Latest Models First</option>
                    <option value="price_desc" <?= ($sort === 'price_desc') ? 'selected' : '' ?>>💰 Price: High to Low</option>
                    <option value="price_asc" <?= ($sort === 'price_asc') ? 'selected' : '' ?>>💵 Price: Low to High</option>
                    <option value="name" <?= ($sort === 'name') ? 'selected' : '' ?>>🔤 Name (A-Z)</option>
                </select>

                <button type="submit" class="fleet-search-submit">
                    Search Fleet &rarr;
                </button>
            </form>
        </div>

        <?php if (!empty($search) || $filter !== 'All'): ?>
            <div class="fleet-active-tags">
                <span style="color: #94a3b8; font-size: 12px; font-weight: 700;">ACTIVE FILTERS:</span>
                <?php if (!empty($search)): ?>
                    <span class="fleet-tag-pill">
                        Search: "<?= htmlspecialchars($search) ?>"
                        <a href="view_cars.php?filter=<?= urlencode($filter) ?>&sort=<?= urlencode($sort) ?>" title="Remove search">✕</a>
                    </span>
                <?php endif; ?>
                <?php if ($filter !== 'All'): ?>
                    <span class="fleet-tag-pill">
                        Category: <?= htmlspecialchars($filter) ?>
                        <a href="view_cars.php?search=<?= urlencode($search) ?>&sort=<?= urlencode($sort) ?>" title="Remove category filter">✕</a>
                    </span>
                <?php endif; ?>
                <a href="view_cars.php" style="color: #38bdf8; font-size: 12px; font-weight: 700; text-decoration: none; margin-left: 6px;">Reset All &times;</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- CATEGORY FILTER PILLS -->
<section class="filter-wrapper">
    <div class="filter-container">
        <?php 
            $q_extra = (!empty($search) ? '&search=' . urlencode($search) : '') . ($sort !== 'latest' ? '&sort=' . urlencode($sort) : '');
        ?>
        <a href="view_cars.php?filter=All<?= $q_extra ?>" class="filter-btn <?= ($filter == 'All') ? 'active' : '' ?>">All Models</a>
        <a href="view_cars.php?filter=Sedans<?= $q_extra ?>" class="filter-btn <?= ($filter == 'Sedans') ? 'active' : '' ?>">Sedan Collection</a>
        <a href="view_cars.php?filter=X-Series<?= $q_extra ?>" class="filter-btn <?= ($filter == 'X-Series') ? 'active' : '' ?>">X-Series SAVs</a>
        <a href="view_cars.php?filter=M-Performance<?= $q_extra ?>" class="filter-btn <?= ($filter == 'M-Performance') ? 'active' : '' ?>">M Performance</a>
        <a href="view_cars.php?filter=Electric<?= $q_extra ?>" class="filter-btn <?= ($filter == 'Electric') ? 'active' : '' ?>">⚡ i-Series Electric</a>
    </div>
</section>

<section class="models-section">
    <div class="section-header">
        <span class="section-tag">
            <?= ($sort === 'latest') ? 'Newest Arrivals' : 'Catalog' ?>
        </span>
        <h2>
            <?php 
                if(!empty($search)) echo "Fleet Search Results for \"".htmlspecialchars($search)."\"";
                elseif($filter != 'All') echo htmlspecialchars($filter) . " Lineup";
                else echo "Complete BMW Fleet Lineup";
            ?>
        </h2>
        <p style="color: var(--bmw-text-muted); margin-top: 10px;">
            Showing <?= $result->num_rows ?> precision-engineered model<?= $result->num_rows == 1 ? '' : 's' ?> available for demonstration and VIP allocation.
        </p>
    </div>

    <?php if(!empty($_GET['toast'])): ?>
        <div style="max-width: 1250px; margin: 0 auto 20px; padding: 0 20px;">
            <div class="alert-box alert-success" style="font-weight: 700; font-size: 14.5px;">
                <?= htmlspecialchars($_GET['toast']) ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="models-grid">
        <?php if($result->num_rows > 0): ?>
            <?php while($car = $result->fetch_assoc()): ?>
                <?php 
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
                            <?php if(!empty($car['is_latest']) && $car['is_latest'] == 1): ?>
                                <span class="car-badge" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; font-weight: 800; box-shadow: 0 4px 12px rgba(217, 119, 6, 0.4);">
                                    ⭐ HOME LATEST
                                </span>
                            <?php endif; ?>
                            <span class="car-badge"><?= htmlspecialchars($badge) ?></span>
                        </div>
                        
                        <!-- Wishlist Toggle Button -->
                        <form method="POST" action="wishlist_toggle.php" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                            <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'view_cars.php') ?>">
                            <button type="submit" class="btn-card-wishlist <?= $in_wish ? 'active' : '' ?>" title="<?= $in_wish ? 'Saved in Garage' : 'Add to Saved Garage' ?>" style="cursor:pointer;">
                                <?= $in_wish ? '❤️' : '🤍' ?>
                            </button>
                        </form>
                    </div>
                    <div class="car-content">
                        <div class="car-header">
                            <h3><a href="car_details.php?id=<?= (int)$car['id'] ?>" style="color:inherit; text-decoration:none;"><?= htmlspecialchars($car['model_name']) ?></a></h3>
                        </div>
                        <div class="car-series-tag">
                            <span><?= htmlspecialchars($car['series']) ?> &bull; <?= htmlspecialchars($fuel) ?></span>
                            <a href="reviews.php?car_id=<?= $car['id'] ?>" class="rating-mini-badge" title="View Owner Reviews">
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
                                <small>Starting price</small>
                                <?= formatPriceInLakhCrore($car['price']) ?>
                            </div>
                            <div class="card-actions">
                                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                    <?php if(!empty($car['is_latest']) && $car['is_latest'] == 1): ?>
                                        <span class="btn-sm-action" style="background: #fef3c7; color: #92400e; border: 1.5px solid #fde68a; font-weight: 800; cursor: default;" title="Currently displayed as the Latest Car on the Home Page">⭐ Latest</span>
                                    <?php else: ?>
                                        <form method="POST" action="set_latest_car.php" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                                            <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'view_cars.php') ?>">
                                            <button type="submit" class="btn-sm-action" style="background: rgba(8, 121, 209, 0.1); color: #0879d1; border: 1.5px solid #0879d1; cursor:pointer;" title="Feature this car as Latest on Home Page">⚡ Latest</button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="edit_car.php?id=<?= $car['id'] ?>" class="btn-sm-action btn-blue-outline">Edit</a>
                                    <form method="POST" action="delete_car.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this car?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$car['id'] ?>">
                                        <button type="submit" class="btn-sm-action" style="background:#fff; border:1.5px solid #ef4444; color:#ef4444; cursor:pointer;">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <a href="pre_order.php?model=<?= urlencode($car['model_name']) ?>&car_id=<?= $car['id'] ?>" class="btn-sm-action" style="background:var(--bmw-blue); color:#fff; border:1.5px solid var(--bmw-blue);">Pre-Order</a>
                                    <a href="test_drive.php?model=<?= urlencode($car['model_name']) ?>&car_id=<?= $car['id'] ?>" class="btn-sm-action btn-blue-outline">Test Drive</a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- SUB CARD ACTIONS -->
                        <div class="car-card-sub-actions">
                            <a href="compare.php?car1=<?= $car['id'] ?>" class="sub-act-btn">
                                ⚖️ Compare
                            </a>
                            <a href="finance_calculator.php?model=<?= urlencode($car['model_name']) ?>&price=<?= $car['price'] ?>" class="sub-act-btn">
                                💰 Calc EMI
                            </a>
                            <a href="contact.php?model=<?= urlencode($car['model_name']) ?>" class="sub-act-btn" title="Inquire about this vehicle">
                                💬 Inquire
                            </a>
                            <a href="reviews.php?car_id=<?= $car['id'] ?>" class="sub-act-btn">
                                ⭐ Reviews
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 60px 20px;">
                <h3 style="font-size: 22px; color: var(--bmw-dark); margin-bottom: 10px;">No BMW models found.</h3>
                <p style="color: var(--bmw-text-muted);">Try adjusting your search keywords or filter criteria.</p>
                <a href="view_cars.php" class="btn-primary-bmw" style="margin-top: 20px;">View All Models</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include '../includes/footer.php'; ?>
