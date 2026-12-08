<?php
require_once '../config/db.php';
include '../includes/header.php';

// Fetch all available cars for selection dropdowns
$all_cars_query = $conn->query("SELECT id, model_name, series, price, fuel_type, transmission, image_url FROM `cars` ORDER BY price DESC");
$all_cars = [];
$cars_by_id = [];
while ($row = $all_cars_query->fetch_assoc()) {
    $all_cars[] = $row;
    $cars_by_id[$row['id']] = $row;
}

// Gather selected car IDs
$selected_ids = [];
if (!empty($_GET['cars']) && is_array($_GET['cars'])) {
    foreach ($_GET['cars'] as $cid) {
        $cid = intval($cid);
        if ($cid > 0 && isset($cars_by_id[$cid]) && !in_array($cid, $selected_ids)) {
            $selected_ids[] = $cid;
        }
    }
} else {
    for ($i = 1; $i <= 3; $i++) {
        $cid = intval($_GET["car$i"] ?? 0);
        if ($cid > 0 && isset($cars_by_id[$cid]) && !in_array($cid, $selected_ids)) {
            $selected_ids[] = $cid;
        }
    }
}

// Defaults if less than 2 selected
if (count($selected_ids) < 2) {
    // Pick two default contrasting models
    $defaults = [1, 7]; // 7 Series Sedan vs i5 M60 Electric (or first two available)
    foreach ($defaults as $def) {
        if (!in_array($def, $selected_ids) && isset($cars_by_id[$def])) {
            $selected_ids[] = $def;
        }
    }
    // Fallback if needed
    if (count($selected_ids) < 2) {
        foreach ($all_cars as $c) {
            if (!in_array($c['id'], $selected_ids)) {
                $selected_ids[] = (int)$c['id'];
                if (count($selected_ids) >= 2) break;
            }
        }
    }
}

// Ensure maximum 3 cars
$selected_ids = array_slice($selected_ids, 0, 3);
$compared_cars = [];
foreach ($selected_ids as $cid) {
    if (isset($cars_by_id[$cid])) {
        $compared_cars[] = $cars_by_id[$cid];
    }
}

// Helper to deduce realistic performance figures based on BMW model
function getBmwModelSpecs($car) {
    $name = $car['model_name'];
    $series = $car['series'];
    $fuel = $car['fuel_type'] ?? '';

    $hp = "381 hp";
    $torque = "520 Nm";
    $zero_to_hundred = "5.4 s";
    $top_speed = "250 km/h";
    $drive = "xDrive Intelligent All-Wheel Drive";
    $seating = "5 Executive Seats";
    $screen = "BMW Curved Display (12.3\" + 14.9\")";
    $audio = "Harman Kardon 16-Speaker Surround Sound";
    $range_mileage = "12.5 km/l";
    $boot_space = "500 L";
    $kerb_weight = "1,940 kg";
    $warranty = "2 Years / Unlimited km";

    if (stripos($name, 'M8') !== false) {
        $hp = "625 hp @ 6000 rpm";
        $torque = "750 Nm @ 1800-5600 rpm";
        $zero_to_hundred = "3.2 s";
        $top_speed = "305 km/h (M Driver's Package)";
        $drive = "M xDrive with Active M Differential";
        $seating = "4 Sport Seats (Merino Leather)";
        $audio = "Bowers & Wilkins Diamond Surround Sound";
        $range_mileage = "8.8 km/l";
        $boot_space = "420 L";
        $kerb_weight = "1,885 kg";
        $warranty = "3 Years / Unlimited km";
    } elseif (stripos($name, 'XM') !== false) {
        $hp = "653 hp (System Combined)";
        $torque = "800 Nm";
        $zero_to_hundred = "4.3 s";
        $top_speed = "270 km/h";
        $drive = "M xDrive with hybrid torque vectoring";
        $seating = "5 Lounge Seats with 3D Sculpted Headliner";
        $audio = "Bowers & Wilkins Diamond 1,475W Audio";
        $range_mileage = "61.9 km/l (PHEV)";
        $boot_space = "527 L";
        $kerb_weight = "2,710 kg";
        $warranty = "3 Years / Unlimited km";
    } elseif (stripos($name, 'i5 M60') !== false) {
        $hp = "601 hp (Dual eDrive Motors)";
        $torque = "820 Nm (M Sport Boost)";
        $zero_to_hundred = "3.8 s";
        $top_speed = "230 km/h";
        $drive = "Dual-Motor Electric All-Wheel Drive";
        $seating = "5 Comfort Seats";
        $audio = "Bowers & Wilkins 17-Speaker Surround Sound";
        $range_mileage = "516 km (WLTP)";
        $boot_space = "490 L";
        $kerb_weight = "2,380 kg";
        $warranty = "8 Years Battery / 2 Years Vehicle";
    } elseif (stripos($name, 'M3') !== false) {
        $hp = "510 hp @ 6250 rpm";
        $torque = "650 Nm";
        $zero_to_hundred = "3.5 s";
        $top_speed = "290 km/h";
        $drive = "M xDrive / Rear-Wheel Drive Biased";
        $seating = "5 M Carbon Bucket Seats";
        $range_mileage = "9.9 km/l";
        $boot_space = "480 L";
        $kerb_weight = "1,730 kg";
    } elseif (stripos($name, 'M2') !== false) {
        $hp = "460 hp @ 6250 rpm";
        $torque = "550 Nm";
        $zero_to_hundred = "4.1 s";
        $top_speed = "285 km/h";
        $drive = "Classic Rear-Wheel Drive (M Differential)";
        $seating = "4 M Sport Seats";
        $range_mileage = "10.2 km/l";
        $boot_space = "390 L";
        $kerb_weight = "1,700 kg";
    } elseif (stripos($name, 'X7') !== false) {
        $hp = "381 hp TwinPower Turbo";
        $torque = "520 Nm";
        $zero_to_hundred = "5.8 s";
        $top_speed = "250 km/h";
        $drive = "xDrive with 2-Axle Adaptive Air Suspension";
        $seating = "7 Executive Lounge Seating";
        $range_mileage = "11.3 km/l";
        $boot_space = "750 L";
        $kerb_weight = "2,415 kg";
    } elseif (stripos($name, 'X3') !== false) {
        $hp = "252 hp TwinPower Turbo";
        $torque = "350 Nm";
        $zero_to_hundred = "6.6 s";
        $top_speed = "235 km/h";
        $drive = "xDrive All-Wheel Drive";
        $range_mileage = "13.2 km/l";
        $boot_space = "550 L";
        $kerb_weight = "1,860 kg";
    } elseif (stripos($name, 'X1') !== false) {
        $hp = "156 hp TwinPower Turbo";
        $torque = "230 Nm";
        $zero_to_hundred = "8.9 s";
        $top_speed = "208 km/h";
        $drive = "sDrive Front-Wheel Drive";
        $range_mileage = "16.4 km/l";
        $boot_space = "540 L";
        $kerb_weight = "1,575 kg";
    } elseif (stripos($fuel, 'Electric') !== false) {
        $hp = "326 - 523 hp (Dual eDrive)";
        $torque = "630 Nm";
        $zero_to_hundred = "4.6 s";
        $top_speed = "200 km/h";
        $drive = "Electric All-Wheel Drive";
        $range_mileage = "460 km (WLTP)";
        $boot_space = "500 L";
        $kerb_weight = "2,185 kg";
        $warranty = "8 Years Battery / 2 Years Vehicle";
    }

    return [
        'hp' => $hp,
        'torque' => $torque,
        'accel' => $zero_to_hundred,
        'top_speed' => $top_speed,
        'drive' => $drive,
        'seating' => $seating,
        'screen' => $screen,
        'audio' => $audio,
        'range_mileage' => $range_mileage,
        'boot_space' => $boot_space,
        'kerb_weight' => $kerb_weight,
        'warranty' => $warranty
    ];
}
?>

<div class="compare-hero-banner">
    <div class="compare-hero-container">
        <span class="section-tag" style="background:rgba(255,255,255,0.15); color:#fff; border:1px solid rgba(255,255,255,0.3);">
            Engineering Precision
        </span>
        <h1 style="color: #fff; font-size: 36px; font-weight: 800; margin-top: 10px; letter-spacing: -0.5px;">
            BMW Model Comparison Matrix
        </h1>
        <p style="color: #cbd5e1; font-size: 15px; max-width: 700px; margin: 8px auto 0;">
            Compare horsepower, acceleration dynamics, chassis drivetrains, and luxury interior cockpits side-by-side to choose your ultimate BMW.
        </p>
    </div>
</div>

<div class="page-wrapper" style="max-width: 1350px; margin: 35px auto 70px; padding: 0 25px;">

    <!-- VEHICLE SELECTOR BAR -->
    <div class="compare-selector-card">
        <form method="GET" action="compare.php" id="compareForm" class="compare-form-grid">
            <?php for ($slot = 0; $slot < 3; $slot++): ?>
                <?php $current_id = $compared_cars[$slot]['id'] ?? 0; ?>
                <div class="compare-slot-picker">
                    <label>Vehicle Slot <?= $slot + 1 ?> <?= ($slot === 2) ? '<span style="font-weight: normal; color: #94a3b8;">(Optional)</span>' : '' ?></label>
                    <select name="car<?= $slot + 1 ?>" class="form-control-bmw compare-select" onchange="document.getElementById('compareForm').submit();">
                        <option value="">-- <?= ($slot === 2) ? 'Add 3rd Model' : 'Select BMW Model' ?> --</option>
                        <?php foreach ($all_cars as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($current_id == $c['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['model_name']) ?> (<?= formatPriceInLakhCrore($c['price']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endfor; ?>
            <div style="display: flex; align-items: flex-end; gap: 10px;">
                <button type="submit" class="btn-primary-bmw" style="height: 44px; padding: 0 20px;">
                    Update Matchup
                </button>
            </div>
        </form>
    </div>

    <!-- COMPARISON TABLE CONTAINER -->
    <div class="compare-matrix-wrapper">
        <table class="compare-matrix-table">
            <thead>
                <tr>
                    <th class="spec-label-col" style="vertical-align: bottom;">
                        <div style="font-size: 18px; font-weight: 800; color: #0f172a; margin-bottom: 8px;">
                            Specifications
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <label class="diff-toggle-wrap">
                                <input type="checkbox" id="highlightDiffs" onchange="toggleDiffHighlight(this)">
                                <span>Highlight Differences</span>
                            </label>
                            <label class="diff-toggle-wrap">
                                <input type="checkbox" id="differencesOnly" onchange="toggleDiffsOnly(this)">
                                <span>Differences Only</span>
                            </label>
                            <a href="compare.php" class="btn-sm-action btn-blue-outline" style="width: fit-content; font-size: 11.5px; padding: 4px 10px; margin-top: 2px;">
                                ↺ Reset Comparison
                            </a>
                        </div>
                    </th>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php 
                            $fuel = $car['fuel_type'] ?? 'Petrol';
                            $badge = stripos($fuel, 'Electric') !== false ? 'Electric' : (strpos($car['series'], 'X') !== false ? 'SAV / SUV' : (strpos($car['series'], 'M') !== false ? 'M Performance' : 'Sedan'));
                            $ratingInfo = getCarAverageRating($conn, $car['id']);
                        ?>
                        <th class="car-column-head">
                            <div class="compare-card-top">
                                <div class="compare-img-box">
                                    <img src="<?= htmlspecialchars(resolveCarImageUrl($car['image_url'], $base_url)) ?>" alt="<?= htmlspecialchars($car['model_name']) ?>" onerror="this.src='<?= $base_url ?>assets/images/BMW4sedan.jpg'">
                                    <span class="car-badge"><?= htmlspecialchars($badge) ?></span>
                                </div>
                                <h3 class="compare-car-title"><?= htmlspecialchars($car['model_name']) ?></h3>
                                <div class="compare-car-series"><?= htmlspecialchars($car['series']) ?></div>
                                <div class="compare-car-price"><?= formatPriceInLakhCrore($car['price']) ?></div>
                                <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                                    Ex-showroom ₹<?= number_format($car['price'], 2) ?>
                                </div>
                                <div style="margin: 8px 0; font-size: 13px; font-weight: 700; color: #d97706;">
                                    ★ <?= $ratingInfo['avg'] ?> <span style="font-weight: 500; color: #64748b;">(<?= $ratingInfo['count'] ?> owner reviews)</span>
                                </div>
                                <div class="compare-head-cta">
                                    <a href="pre_order.php?model=<?= urlencode($car['model_name']) ?>&car_id=<?= $car['id'] ?>" class="btn-sm-action" style="background:var(--bmw-blue); color:#fff; border:1.5px solid var(--bmw-blue); flex:1; justify-content:center;">
                                        Pre-Order
                                    </a>
                                    <a href="test_drive.php?model=<?= urlencode($car['model_name']) ?>&car_id=<?= $car['id'] ?>" class="btn-sm-action btn-blue-outline" style="flex:1; justify-content:center;">
                                        Test Drive
                                    </a>
                                </div>
                            </div>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <!-- SECTION 1: POWERTRAIN & PERFORMANCE -->
                <tr class="section-row">
                    <td colspan="<?= count($compared_cars) + 1 ?>">
                        ⚡ Powertrain & Performance Dynamics
                    </td>
                </tr>
                <tr class="data-row">
                    <td class="spec-label-col">Powertrain / Fuel</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($car['fuel_type']) ?>">
                            <strong><?= htmlspecialchars($car['fuel_type']) ?></strong>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row">
                    <td class="spec-label-col">Transmission</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($car['transmission']) ?>">
                            <?= htmlspecialchars($car['transmission']) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row" data-compare="higher">
                    <td class="spec-label-col">Max Power Output</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($specs['hp']) ?>">
                            <span class="stat-highlight-pill"><?= htmlspecialchars($specs['hp']) ?></span>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row" data-compare="higher">
                    <td class="spec-label-col">Peak Torque</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($specs['torque']) ?>">
                            <?= htmlspecialchars($specs['torque']) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row" data-compare="lower">
                    <td class="spec-label-col">Acceleration (0-100 km/h)</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($specs['accel']) ?>">
                            <span style="font-weight: 800; font-size: 15px; color: #0879d1;"><?= htmlspecialchars($specs['accel']) ?></span>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row" data-compare="higher">
                    <td class="spec-label-col">Top Track Speed</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($specs['top_speed']) ?>">
                            <?= htmlspecialchars($specs['top_speed']) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row" data-compare="higher">
                    <td class="spec-label-col">Mileage / Range</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($specs['range_mileage']) ?>">
                            <?= htmlspecialchars($specs['range_mileage']) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>

                <!-- SECTION 2: CHASSIS & DRIVETRAIN -->
                <tr class="section-row">
                    <td colspan="<?= count($compared_cars) + 1 ?>">
                        🛡️ Chassis & Drivetrain Architecture
                    </td>
                </tr>
                <tr class="data-row">
                    <td class="spec-label-col">Drivetrain System</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($specs['drive']) ?>">
                            <?= htmlspecialchars($specs['drive']) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row" data-compare="higher">
                    <td class="spec-label-col">Cabin Seating</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($specs['seating']) ?>">
                            <?= htmlspecialchars($specs['seating']) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row" data-compare="higher">
                    <td class="spec-label-col">Boot Space</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($specs['boot_space']) ?>">
                            <?= htmlspecialchars($specs['boot_space']) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row" data-compare="lower">
                    <td class="spec-label-col">Kerb Weight</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($specs['kerb_weight']) ?>">
                            <?= htmlspecialchars($specs['kerb_weight']) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row" data-compare="higher">
                    <td class="spec-label-col">Warranty Coverage</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($specs['warranty']) ?>">
                            <?= htmlspecialchars($specs['warranty']) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row">
                    <td class="spec-label-col">Series Family</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <td class="spec-val-col" data-val="<?= htmlspecialchars($car['series']) ?>">
                            <?= htmlspecialchars($car['series']) ?>
                        </td>
                    <?php endforeach; ?>
                </tr>

                <!-- SECTION 3: LUXURY & TECH -->
                <tr class="section-row">
                    <td colspan="<?= count($compared_cars) + 1 ?>">
                        ✨ Luxury Appointments & Digital Cockpit
                    </td>
                </tr>
                <tr class="data-row">
                    <td class="spec-label-col">Cockpit Display</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= $specs['screen'] ?>">
                            <?= $specs['screen'] ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row">
                    <td class="spec-label-col">Acoustic Audio System</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $specs = getBmwModelSpecs($car); ?>
                        <td class="spec-val-col" data-val="<?= $specs['audio'] ?>">
                            <?= $specs['audio'] ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row">
                    <td class="spec-label-col">Saved Garage Status</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php $in_wish = isCarInWishlist($conn, $_SESSION['user_id'] ?? 0, $car['id']); ?>
                        <td class="spec-val-col">
                            <form method="POST" action="wishlist_toggle.php" style="display:inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                                <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'compare.php') ?>">
                                <button type="submit" class="btn-sm-action <?= $in_wish ? 'btn-red-outline' : 'btn-blue-outline' ?>" style="cursor:pointer;">
                                    <?= $in_wish ? '❤️ In Wishlist' : '🤍 Add to Wishlist' ?>
                                </button>
                            </form>
                        </td>
                    <?php endforeach; ?>
                </tr>

                <!-- SECTION 4: FINANCIAL ESTIMATES -->
                <tr class="section-row">
                    <td colspan="<?= count($compared_cars) + 1 ?>">
                        💳 Financial Services & Monthly EMI Estimate
                    </td>
                </tr>
                <tr class="data-row" data-compare="lower">
                    <td class="spec-label-col">Ex-Showroom Price</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <td class="spec-val-col" data-val="₹<?= number_format((float)$car['price'], 0) ?>">
                            <strong style="font-size: 15px; color: #0f172a;">₹<?= number_format((float)$car['price'], 0) ?></strong>
                            <small style="display:block; color:#64748b;"><?= formatPriceInLakhCrore($car['price']) ?></small>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr class="data-row" data-compare="lower">
                    <td class="spec-label-col">Estimated Monthly EMI (60 mos)</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <?php 
                            // 20% down, 8.5% interest, 60 months
                            $principal = $car['price'] * 0.8;
                            $monthly_rate = (8.5 / 12) / 100;
                            $n = 60;
                            $emi = ($principal * $monthly_rate * pow(1 + $monthly_rate, $n)) / (pow(1 + $monthly_rate, $n) - 1);
                        ?>
                        <td class="spec-val-col" data-val="<?= round($emi) ?>">
                            <div style="font-weight: 800; font-size: 16px; color: #0f172a;">
                                ₹<?= number_format(round($emi)) ?> / month*
                            </div>
                            <small style="color: #64748b;">(20% down, 8.5% p.a., 5 yrs)</small>
                            <div style="margin-top: 8px;">
                                <a href="finance_calculator.php?model=<?= urlencode($car['model_name']) ?>&price=<?= $car['price'] ?>" style="color: var(--bmw-blue); font-size: 12px; font-weight: 700; text-decoration: none;">
                                    Customize EMI &rarr;
                                </a>
                            </div>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="spec-label-col" style="background:#f8fafc;">Priority Allocation</td>
                    <?php foreach ($compared_cars as $car): ?>
                        <td style="text-align: center; padding: 25px 20px; background:#f8fafc;">
                            <a href="pre_order.php?model=<?= urlencode($car['model_name']) ?>&car_id=<?= $car['id'] ?>" class="btn-primary-bmw" style="width:100%; justify-content:center;">
                                Reserve <?= htmlspecialchars($car['series']) ?> &rarr;
                            </a>
                        </td>
                    <?php endforeach; ?>
                </tr>
            </tbody>
        </table>
    </div>

</div>

<style>
.spec-val-col.spec-winner {
    background: rgba(8, 121, 209, 0.06) !important;
    box-shadow: inset 0 0 0 1.5px rgba(8, 121, 209, 0.35);
    position: relative;
}
.spec-best-badge {
    display: inline-block;
    margin-left: 6px;
    padding: 2px 7px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #0369a1;
    background: #e0f2fe;
    border: 1px solid #bae6fd;
    border-radius: 12px;
    vertical-align: middle;
}
</style>

<script>
function parseNumericSpec(raw) {
    if (!raw) return null;
    const str = String(raw).trim();
    if (!str || /^n\/?a$/i.test(str)) return null;
    // Remove commas so "2,44,00,000" or "1,885 kg" parses cleanly
    const cleaned = str.replace(/,/g, '');
    // Handle ranges like "326 - 523 hp" by taking the highest number in the range
    const rangeMatch = cleaned.match(/(\d+(?:\.\d+)?)\s*[-–]\s*(\d+(?:\.\d+)?)/);
    if (rangeMatch && !/@/.test(cleaned)) {
        return Math.max(parseFloat(rangeMatch[1]), parseFloat(rangeMatch[2]));
    }
    const match = cleaned.match(/-?\d+(?:\.\d+)?/);
    return match ? parseFloat(match[0]) : null;
}

function highlightBestSpecs() {
    const rows = document.querySelectorAll('.compare-matrix-table tbody tr.data-row[data-compare]');
    rows.forEach(row => {
        const mode = row.getAttribute('data-compare'); // 'higher' or 'lower'
        const cells = Array.from(row.querySelectorAll('.spec-val-col'));
        if (cells.length < 2) return;

        const parsed = cells.map(cell => parseNumericSpec(cell.getAttribute('data-val') || cell.innerText));
        const validNums = parsed.filter(v => v !== null && !Number.isNaN(v));
        if (validNums.length < 2) return;

        const bestVal = (mode === 'lower') ? Math.min(...validNums) : Math.max(...validNums);
        cells.forEach((cell, idx) => {
            if (parsed[idx] !== null && Math.abs(parsed[idx] - bestVal) < 1e-6) {
                cell.classList.add('spec-winner');
                if (!cell.querySelector('.spec-best-badge')) {
                    const badge = document.createElement('span');
                    badge.className = 'spec-best-badge';
                    badge.textContent = '★ Best';
                    cell.appendChild(badge);
                }
            }
        });
    });
}

function rowHasDifference(row) {
    const cells = row.querySelectorAll('.spec-val-col');
    if (cells.length < 2) return false;
    const firstVal = (cells[0].getAttribute('data-val') || cells[0].innerText).trim();
    for (let i = 1; i < cells.length; i++) {
        const curVal = (cells[i].getAttribute('data-val') || cells[i].innerText).trim();
        if (curVal !== firstVal) return true;
    }
    return false;
}

function toggleDiffHighlight(chk) {
    const rows = document.querySelectorAll('.compare-matrix-table tbody tr.data-row');
    rows.forEach(row => {
        if (chk.checked && rowHasDifference(row)) {
            row.classList.add('row-diff-highlight');
        } else {
            row.classList.remove('row-diff-highlight');
        }
    });
}

function toggleDiffsOnly(chk) {
    const rows = document.querySelectorAll('.compare-matrix-table tbody tr.data-row');
    rows.forEach(row => {
        if (chk.checked && !rowHasDifference(row)) {
            row.style.display = 'none';
        } else {
            row.style.display = '';
        }
    });
}

document.addEventListener('DOMContentLoaded', highlightBestSpecs);
</script>

<?php include '../includes/footer.php'; ?>
