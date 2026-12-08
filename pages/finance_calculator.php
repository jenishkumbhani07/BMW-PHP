<?php
require_once '../config/db.php';
include '../includes/header.php';

// Fetch all cars for selection
$cars_res = $conn->query("SELECT id, model_name, series, price, image_url, fuel_type FROM `cars` ORDER BY price DESC");
$cars_list = [];
while ($r = $cars_res->fetch_assoc()) {
    $cars_list[] = $r;
}

// Initial defaults
$preset_price = floatval($_GET['price'] ?? ($cars_list[0]['price'] ?? 18150000));
$preset_model = $_GET['model'] ?? ($cars_list[0]['model_name'] ?? 'BMW 7 Series Sedan');
?>

<div class="finance-hero-banner">
    <div class="finance-hero-container">
        <span class="section-tag" style="background:rgba(255,255,255,0.15); color:#fff; border:1px solid rgba(255,255,255,0.3);">
            BMW Financial Services
        </span>
        <h1 style="color: #fff; font-size: 36px; font-weight: 800; margin-top: 10px; letter-spacing: -0.5px;">
            Interactive Luxury EMI & Finance Calculator
        </h1>
        <p style="color: #cbd5e1; font-size: 15px; max-width: 650px; margin: 8px auto 0;">
            Tailor your bespoke BMW financing plan with flexible tenures, competitive interest rates, and transparent payment schedules.
        </p>
    </div>
</div>

<div class="page-wrapper" style="max-width: 1250px; margin: 40px auto 70px; padding: 0 25px;">

    <div class="finance-grid">
        <!-- CALCULATOR CONTROLS -->
        <div class="finance-card">
            <h3 style="font-size: 20px; font-weight: 800; color: #0f172a; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <span>⚙️</span> Financing Parameters
            </h3>

            <!-- CAR SELECTOR -->
            <div class="form-group" style="margin-bottom: 24px;">
                <label>Select BMW Vehicle</label>
                <select id="carSelector" class="form-control-bmw" onchange="onCarSelect(this)">
                    <?php foreach ($cars_list as $c): ?>
                        <option value="<?= $c['price'] ?>" data-name="<?= htmlspecialchars($c['model_name']) ?>" <?= (abs($c['price'] - $preset_price) < 1 || $c['model_name'] === $preset_model) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['model_name']) ?> (<?= formatPriceInLakhCrore($c['price']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- VEHICLE PRICE -->
            <div class="slider-control-group">
                <div class="slider-label-row">
                    <label>Ex-Showroom Price</label>
                    <span class="slider-value-badge" id="dispPrice">₹<?= number_format($preset_price) ?></span>
                </div>
                <input type="range" id="priceRange" min="4000000" max="30000000" step="100000" value="<?= $preset_price ?>" class="bmw-range-slider" oninput="updateCalculator()">
                <div class="range-limits">
                    <span>₹40 Lakh</span>
                    <span>₹3.0 Crore</span>
                </div>
            </div>

            <!-- DOWN PAYMENT PERCENTAGE -->
            <div class="slider-control-group">
                <div class="slider-label-row">
                    <label>Down Payment (<span id="dispDownPct">20</span>%)</label>
                    <span class="slider-value-badge" id="dispDownAmt">₹<?= number_format($preset_price * 0.20) ?></span>
                </div>
                <input type="range" id="downPctRange" min="10" max="80" step="5" value="20" class="bmw-range-slider" oninput="updateCalculator()">
                <div class="range-limits">
                    <span>10% (Min)</span>
                    <span>80% (Max)</span>
                </div>
            </div>

            <!-- LOAN TENURE (MONTHS) -->
            <div class="slider-control-group">
                <div class="slider-label-row">
                    <label>Loan Duration (Tenure)</label>
                    <span class="slider-value-badge" id="dispTenure">60 Months (5 Years)</span>
                </div>
                <input type="range" id="tenureRange" min="12" max="84" step="12" value="60" class="bmw-range-slider" oninput="updateCalculator()">
                <div class="range-limits">
                    <span>12 Mos (1 Yr)</span>
                    <span>48 Mos</span>
                    <span>84 Mos (7 Yrs)</span>
                </div>
            </div>

            <!-- ANNUAL INTEREST RATE -->
            <div class="slider-control-group">
                <div class="slider-label-row">
                    <label>Annual Interest Rate (p.a.)</label>
                    <span class="slider-value-badge" id="dispRate">8.5%</span>
                </div>
                <input type="range" id="rateRange" min="6.0" max="15.0" step="0.25" value="8.5" class="bmw-range-slider" oninput="updateCalculator()">
                <div class="range-limits">
                    <span>6.0%</span>
                    <span>BMW Special (8.5%)</span>
                    <span>15.0%</span>
                </div>
            </div>
        </div>

        <!-- SUMMARY & OUTPUT CARD -->
        <div class="finance-card finance-summary-card">
            <span class="section-tag" style="background:#e0f2fe; color:#0284c7;">Financial Summary</span>
            <div style="margin-top: 15px;">
                <small style="color: #64748b; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Estimated Monthly Installment</small>
                <div class="emi-large-amount" id="dispMonthlyEMI">₹0</div>
                <div style="color: #94a3b8; font-size: 12px; margin-top: 4px;">*Excludes local taxes and state registration duties</div>
            </div>

            <!-- VISUAL BREAKDOWN BAR -->
            <div style="margin: 28px 0 20px;">
                <div style="display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 700; margin-bottom: 6px;">
                    <span style="color: var(--bmw-blue);">● Principal (<span id="dispPrincipalPct">70%</span>)</span>
                    <span style="color: #f59e0b;">● Interest (<span id="dispInterestPct">30%</span>)</span>
                </div>
                <div class="bar-track" style="height: 10px; display: flex; border-radius: 6px; overflow: hidden;">
                    <div id="barPrincipal" style="background: var(--bmw-blue); width: 70%; height: 100%;"></div>
                    <div id="barInterest" style="background: #f59e0b; width: 30%; height: 100%;"></div>
                </div>
            </div>

            <!-- KEY NUMBERS TABLE -->
            <div class="finance-table-box">
                <div class="finance-row">
                    <span>Principal Loan Amount:</span>
                    <strong id="dispPrincipal">₹0</strong>
                </div>
                <div class="finance-row">
                    <span>Total Interest Payable:</span>
                    <strong id="dispTotalInterest">₹0</strong>
                </div>
                <div class="finance-row">
                    <span>Total Amount (Principal + Int):</span>
                    <strong id="dispTotalAmount">₹0</strong>
                </div>
                <div class="finance-row" style="border-bottom: none;">
                    <span>Down Payment Required:</span>
                    <strong id="dispDownSummary" style="color: #16a34a;">₹0</strong>
                </div>
            </div>

            <!-- ACTIONS -->
            <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 25px;">
                <a href="#" id="btnPreOrderWithFinance" class="btn-primary-bmw" style="justify-content: center; padding: 13px;">
                    ⚡ Lock In Allocation With This Plan
                </a>
                <a href="test_drive.php" class="btn-outline-bmw" style="justify-content: center; padding: 11px;">
                    🏁 Book VIP Test Drive First
                </a>
            </div>
        </div>
    </div>

</div>

<script>
function onCarSelect(sel) {
    const price = parseFloat(sel.value);
    document.getElementById('priceRange').value = price;
    updateCalculator();
}

function updateCalculator() {
    const price = parseFloat(document.getElementById('priceRange').value);
    const downPct = parseFloat(document.getElementById('downPctRange').value);
    const tenureMonths = parseInt(document.getElementById('tenureRange').value);
    const annualRate = parseFloat(document.getElementById('rateRange').value);

    // Update display labels
    document.getElementById('dispPrice').innerText = '₹' + Math.round(price).toLocaleString('en-IN');
    document.getElementById('dispDownPct').innerText = downPct;
    
    const downPayment = (price * downPct) / 100;
    document.getElementById('dispDownAmt').innerText = '₹' + Math.round(downPayment).toLocaleString('en-IN');
    document.getElementById('dispDownSummary').innerText = '₹' + Math.round(downPayment).toLocaleString('en-IN');

    const years = tenureMonths / 12;
    document.getElementById('dispTenure').innerText = tenureMonths + ' Months (' + years + (years > 1 ? ' Years' : ' Year') + ')';
    document.getElementById('dispRate').innerText = annualRate.toFixed(2) + '%';

    // Calculate Loan & EMI
    const principal = price - downPayment;
    const monthlyRate = (annualRate / 12) / 100;

    let emi = 0;
    if (monthlyRate > 0) {
        emi = (principal * monthlyRate * Math.pow(1 + monthlyRate, tenureMonths)) / (Math.pow(1 + monthlyRate, tenureMonths) - 1);
    } else {
        emi = principal / tenureMonths;
    }

    const totalAmount = emi * tenureMonths;
    const totalInterest = totalAmount - principal;

    // Display numbers
    document.getElementById('dispMonthlyEMI').innerText = '₹' + Math.round(emi).toLocaleString('en-IN');
    document.getElementById('dispPrincipal').innerText = '₹' + Math.round(principal).toLocaleString('en-IN');
    document.getElementById('dispTotalInterest').innerText = '₹' + Math.round(totalInterest).toLocaleString('en-IN');
    document.getElementById('dispTotalAmount').innerText = '₹' + Math.round(totalAmount).toLocaleString('en-IN');

    // Percentage breakdown
    const pPct = totalAmount > 0 ? Math.round((principal / totalAmount) * 100) : 50;
    const iPct = 100 - pPct;

    document.getElementById('dispPrincipalPct').innerText = pPct + '%';
    document.getElementById('dispInterestPct').innerText = iPct + '%';
    document.getElementById('barPrincipal').style.width = pPct + '%';
    document.getElementById('barInterest').style.width = iPct + '%';

    // Update CTA link
    const carSel = document.getElementById('carSelector');
    const selectedOption = carSel.options[carSel.selectedIndex];
    const carName = selectedOption ? selectedOption.getAttribute('data-name') : 'BMW';
    const preOrderUrl = 'pre_order.php?model=' + encodeURIComponent(carName) + '&tier=Priority VIP Allocation';
    document.getElementById('btnPreOrderWithFinance').setAttribute('href', preOrderUrl);
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', updateCalculator);
</script>

<?php include '../includes/footer.php'; ?>
