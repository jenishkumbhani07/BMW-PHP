<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
include '../includes/header.php';

// Protect Admin Route - Only Administrator Allowed
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo "<div class='page-wrapper'><div class='alert-box alert-danger'>Access Denied. Administrator credentials required. <a href='login.php'>Login here</a>.</div></div>";
    include '../includes/footer.php';
    exit();
}

// -------------------------------------------------------------------------
// 1. FINANCIAL AGGREGATIONS & METRICS
// -------------------------------------------------------------------------

// Total Active Orders & Pipeline Revenue
$pipeline_query = $conn->query("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN p.status = 'Confirmed' THEN c.price ELSE 0 END) as confirmed_rev,
    SUM(CASE WHEN p.status = 'Pending' THEN c.price ELSE 0 END) as pending_rev,
    SUM(CASE WHEN p.status IN ('Delivered', 'Completed') THEN c.price ELSE 0 END) as delivered_rev,
    SUM(CASE WHEN p.status != 'Cancelled' THEN c.price ELSE 0 END) as total_rev,
    SUM(CASE WHEN p.status != 'Cancelled' THEN 1 ELSE 0 END) as active_units
FROM `pre_orders` p 
LEFT JOIN `cars` c ON (p.car_id = c.id OR p.carModel = c.model_name)");

$fin = $pipeline_query->fetch_assoc();
$total_revenue     = floatval($fin['total_rev'] ?? 0);
$confirmed_revenue = floatval($fin['confirmed_rev'] ?? 0);
$pending_revenue   = floatval($fin['pending_rev'] ?? 0);
$delivered_revenue = floatval($fin['delivered_rev'] ?? 0);
$active_units      = intval($fin['active_units'] ?? 0);
$token_escrow      = $active_units * 200000; // ₹2,00,000 reservation deposit per active allocation

// Total Catalog Asset Valuation
$catalog_val = $conn->query("SELECT SUM(price) as total_catalog, COUNT(*) as total_models FROM `cars`")->fetch_assoc();
$catalog_valuation = floatval($catalog_val['total_catalog'] ?? 0);
$catalog_count     = intval($catalog_val['total_models'] ?? 0);

// Filter by Status (prepared statement)
$filter = $_GET['filter'] ?? 'All';
$base_fin_sql = "SELECT p.*, c.price as car_price, c.series as car_series, c.fuel_type as car_fuel 
        FROM `pre_orders` p 
        LEFT JOIN `cars` c ON (p.car_id = c.id OR p.carModel = c.model_name)";

if (in_array($filter, ['Pending', 'Confirmed', 'Delivered', 'Completed', 'Cancelled'], true)) {
    $st_fin = $conn->prepare($base_fin_sql . " WHERE p.status = ? ORDER BY p.id DESC");
    $st_fin->bind_param("s", $filter);
    $st_fin->execute();
    $orders = $st_fin->get_result();
} else {
    $orders = $conn->query($base_fin_sql . " ORDER BY p.id DESC");
}

// Helper for monthly EMI calculation (P * r * (1+r)^n / ((1+r)^n - 1))
function calculateEmi($principal, $annual_rate = 9.5, $months = 60) {
    if ($principal <= 0) return 0;
    $r = ($annual_rate / 12) / 100;
    $emi = ($principal * $r * pow(1 + $r, $months)) / (pow(1 + $r, $months) - 1);
    return round($emi);
}
?>

<div class="admin-page-container">
    <!-- ADMIN HEADER -->
    <div class="admin-header-row">
        <div class="admin-header-title">
            <span class="section-tag">Financial Operations & Revenue Control</span>
            <h2>BMW Financial Services & Portfolio Management</h2>
            <p>
                Comprehensive executive oversight of client vehicle financing, pre-order revenue pipelines, token deposits, and fleet loan structuring.
            </p>
        </div>
        <div class="admin-header-actions">
            <a href="finance_calculator.php" class="btn-primary-bmw" target="_blank">🧮 Live EMI Calculator &rarr;</a>
            <a href="admin_orders.php" class="btn-outline-bmw">⚡ Pre-Order Allocations</a>
            <a href="admin_dashboard.php" class="btn-sm-action btn-blue-outline">&larr; Dashboard</a>
        </div>
    </div>

    <!-- PRIMARY FINANCIAL KPI METRICS -->
    <div class="kpi-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 30px;">
        <div class="kpi-card" style="border-left: 4px solid #0879d1;">
            <div class="kpi-icon icon-blue">💳</div>
            <div class="kpi-info">
                <h3><?= formatPriceInLakhCrore($total_revenue) ?></h3>
                <p>Total Revenue Pipeline (<?= $active_units ?> Active Units)</p>
            </div>
        </div>

        <div class="kpi-card" style="border-left: 4px solid #16a34a;">
            <div class="kpi-icon icon-emerald">✓</div>
            <div class="kpi-info">
                <h3><?= formatPriceInLakhCrore($confirmed_revenue) ?></h3>
                <p>Confirmed Allocation Value</p>
            </div>
        </div>

        <div class="kpi-card" style="border-left: 4px solid #d97706;">
            <div class="kpi-icon icon-amber">⏳</div>
            <div class="kpi-info">
                <h3><?= formatPriceInLakhCrore($pending_revenue) ?></h3>
                <p>Pending Review Pipeline</p>
            </div>
        </div>

        <div class="kpi-card" style="border-left: 4px solid #7c3aed;">
            <div class="kpi-icon icon-purple" style="background:#f3e8ff; color:#7c3aed;">🏦</div>
            <div class="kpi-info">
                <h3><?= formatPriceInLakhCrore($token_escrow) ?></h3>
                <p>Token Escrow Deposits (₹2L / Unit)</p>
            </div>
        </div>
    </div>

    <!-- VALUATION OVERVIEW & SUMMARY TILES -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 35px;">
        <div class="stat-banner-card" style="background: linear-gradient(135deg, #090e1a, #0f172a 60%, #1e293b); border: 1px solid rgba(255,255,255,0.12); padding: 30px; border-radius: 14px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 800; color: #38bdf8;">
                        EXECUTIVE REVENUE REALIZATION BREAKDOWN
                    </span>
                    <h2 style="font-size: 34px; font-weight: 800; color: #ffffff; margin: 8px 0 6px;">
                        <?= formatPriceInLakhCrore($total_revenue) ?>
                    </h2>
                    <p style="color: #94a3b8; font-size: 14px; margin: 0; max-width: 500px;">
                        Aggregated from confirmed factory production allocations and pending driver reservations.
                    </p>
                </div>
                <div style="font-size: 42px; background: rgba(8, 121, 209, 0.2); padding: 14px; border-radius: 12px; border: 1px solid rgba(8, 121, 209, 0.4);">
                    📊
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-top: 25px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1);">
                <div style="background: rgba(255,255,255,0.04); padding: 12px 16px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08);">
                    <small style="color: #94a3b8; font-size: 11px; display: block; text-transform: uppercase;">Realized / Delivered</small>
                    <strong style="color: #86efac; font-size: 17px;"><?= formatPriceInLakhCrore($delivered_revenue) ?></strong>
                </div>
                <div style="background: rgba(255,255,255,0.04); padding: 12px 16px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08);">
                    <small style="color: #94a3b8; font-size: 11px; display: block; text-transform: uppercase;">Confirmed Locked</small>
                    <strong style="color: #38bdf8; font-size: 17px;"><?= formatPriceInLakhCrore($confirmed_revenue) ?></strong>
                </div>
                <div style="background: rgba(255,255,255,0.04); padding: 12px 16px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08);">
                    <small style="color: #94a3b8; font-size: 11px; display: block; text-transform: uppercase;">Pending Review</small>
                    <strong style="color: #fde047; font-size: 17px;"><?= formatPriceInLakhCrore($pending_revenue) ?></strong>
                </div>
            </div>
        </div>

        <div class="admin-card" style="margin-bottom: 0;">
            <div class="admin-card-head">
                <h3><span>🚗</span> Showroom Asset Capital</h3>
            </div>
            <div style="padding: 24px;">
                <div style="font-size: 26px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">
                    <?= formatPriceInLakhCrore($catalog_valuation) ?>
                </div>
                <p style="color: #64748b; font-size: 13px; line-height: 1.5; margin-bottom: 18px;">
                    Total cumulative inventory value of all <strong><?= $catalog_count ?></strong> active flagship models registered in the catalog.
                </p>
                <div style="border-top: 1px solid #f1f5f9; padding-top: 15px; display: flex; flex-direction: column; gap: 8px;">
                    <div style="display:flex; justify-content:space-between; font-size: 13px;">
                        <span style="color:#64748b;">Average Model Price:</span>
                        <strong style="color:#0f172a;"><?= formatPriceInLakhCrore($catalog_count > 0 ? $catalog_valuation / $catalog_count : 0) ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size: 13px;">
                        <span style="color:#64748b;">Est. Standard Down Payment:</span>
                        <strong style="color:#16a34a;">20% Customary</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size: 13px;">
                        <span style="color:#64748b;">Base Prime Interest Rate:</span>
                        <strong style="color:#0879d1;">9.5% p.a. (Fixed)</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER TABS -->
    <div class="admin-filter-bar">
        <a href="admin_finance.php" class="admin-filter-tab <?= ($filter === 'All') ? 'active' : '' ?>">
            All Allocations (<?= $active_units ?>)
        </a>
        <a href="admin_finance.php?filter=Confirmed" class="admin-filter-tab <?= ($filter === 'Confirmed') ? 'active' : '' ?>">
            ✓ Confirmed
        </a>
        <a href="admin_finance.php?filter=Pending" class="admin-filter-tab <?= ($filter === 'Pending') ? 'active' : '' ?>">
            ⏳ Pending Review
        </a>
        <a href="admin_finance.php?filter=Delivered" class="admin-filter-tab <?= ($filter === 'Delivered') ? 'active' : '' ?>">
            📦 Delivered / Realized
        </a>
    </div>

    <!-- PRE-ORDER FINANCING & ALLOCATION LEDGER -->
    <div class="admin-card">
        <div class="admin-card-head">
            <h3><span>💰</span> Pre-Order Financing & Capital Allocation Ledger</h3>
            <span style="font-size: 13px; color: #64748b;">Detailed breakdown of vehicle prices, down payments, and loan schedules</span>
        </div>
        <div class="admin-table-container">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>Booking Ref</th>
                        <th>Client Details</th>
                        <th>Allocated Vehicle</th>
                        <th>Ex-Showroom Price</th>
                        <th>20% Down Payment</th>
                        <th>80% Financed Balance</th>
                        <th>Est. Monthly EMI (5 Yr)</th>
                        <th>Status</th>
                        <th>Financial Vouchers</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orders && $orders->num_rows > 0): ?>
                        <?php while($row = $orders->fetch_assoc()): ?>
                            <?php 
                                $price = floatval($row['car_price'] ?? 0);
                                if ($price <= 0) $price = 9500000; // estimated fallback if model was custom typed
                                $down_payment = $price * 0.20;
                                $loan_balance = $price * 0.80;
                                $emi_5yr      = calculateEmi($loan_balance, 9.5, 60);
                                $status_lower = strtolower($row['status']);
                            ?>
                            <tr>
                                <td>
                                    <span class="ref-pill"><?= htmlspecialchars($row['bookingRef']) ?></span>
                                </td>
                                <td>
                                    <div class="client-meta">
                                        <div class="client-avatar">
                                            <?= strtoupper(substr($row['fullName'], 0, 2)) ?>
                                        </div>
                                        <div>
                                            <div class="client-name"><?= htmlspecialchars($row['fullName']) ?></div>
                                            <div class="client-contact-sub"><?= htmlspecialchars($row['email']) ?></div>
                                            <div class="client-contact-sub">📍 <?= htmlspecialchars($row['city']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="vehicle-meta-title"><?= htmlspecialchars($row['carModel']) ?></div>
                                    <span class="vehicle-meta-tag"><?= htmlspecialchars($row['car_series'] ?? 'M Performance') ?></span>
                                    <span class="vehicle-meta-tag" style="background:#f1f5f9; color:#475569;"><?= htmlspecialchars($row['colorPreference']) ?></span>
                                </td>
                                <td>
                                    <strong style="font-size: 14.5px; color: #0f172a;"><?= formatPriceInLakhCrore($price) ?></strong>
                                </td>
                                <td>
                                    <span style="color: #16a34a; font-weight: 700;"><?= formatPriceInLakhCrore($down_payment) ?></span>
                                </td>
                                <td>
                                    <span style="color: #0879d1; font-weight: 700;"><?= formatPriceInLakhCrore($loan_balance) ?></span>
                                </td>
                                <td>
                                    <strong style="color: #d97706; font-size: 14px;">₹<?= number_format($emi_5yr) ?></strong>/mo
                                </td>
                                <td>
                                    <span class="status-pill status-<?= $status_lower ?>">
                                        <span class="status-dot"></span> <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="actions-flex">
                                        <a href="booking_voucher.php?type=preorder&ref=<?= urlencode($row['bookingRef']) ?>" target="_blank" class="action-btn-pill action-btn-confirm" title="Print Official Allocation Voucher">
                                            📄 Voucher
                                        </a>
                                        <a href="finance_calculator.php?model=<?= urlencode($row['carModel']) ?>&price=<?= $price ?>" target="_blank" class="action-btn-pill action-btn-edit" title="Simulate Custom EMI Rates">
                                            🧮 EMI
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" style="text-align: center; color: var(--bmw-text-muted); padding: 50px;">
                                <div style="font-size: 32px; margin-bottom: 8px;">💳</div>
                                <div style="font-size: 15px; font-weight: 700; color: #334155;">No financial allocation records found.</div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
