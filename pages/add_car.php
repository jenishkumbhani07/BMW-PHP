<?php
require_once '../config/db.php';
include '../includes/header.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<div class='page-wrapper'><div class='alert-box alert-danger'>Access Denied. Only BMW Administrators can add vehicles. <a href='login.php'>Login as admin</a>.</div></div>";
    include '../includes/footer.php';
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $model_name = trim($_POST['model_name'] ?? '');
    $series = trim($_POST['series'] ?? '');
    $price = floatval(str_replace(',', '', trim($_POST['price'] ?? '0')));
    $fuel_type = trim($_POST['fuel_type'] ?? '');
    $transmission = trim($_POST['transmission'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');

    if (!verify_csrf_token()) {
        $error = "Security verification failed. Please refresh and try again.";
    } else {
        // Handle file upload if provided
        if (isset($_FILES['carImage']) && $_FILES['carImage']['error'] !== UPLOAD_ERR_NO_FILE) {
            $imgCheck = validate_uploaded_image($_FILES['carImage']);
            if (!$imgCheck['valid']) {
                $error = $imgCheck['error'];
            } else {
                $newFileName = 'bmw_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $imgCheck['ext'];
                $destination = '../assets/images/' . $newFileName;
                if (move_uploaded_file($_FILES['carImage']['tmp_name'], $destination)) {
                    $image_url = 'assets/images/' . $newFileName;
                    @copy($destination, '../images/' . $newFileName);
                }
            }
        }

        $is_latest = !empty($_POST['is_latest']) ? 1 : 0;

        if (empty($error)) {
            if (empty($model_name) || empty($series) || $price <= 0) {
                $error = "Model name, series, and valid price are required.";
            } else {
                if (empty($image_url)) {
                    $image_url = 'assets/images/BMW4sedan.jpg';
                }
                if ($is_latest === 1) {
                    $conn->query("UPDATE `cars` SET `is_latest` = 0");
                }
                $stmt = $conn->prepare("INSERT INTO `cars` (`model_name`, `series`, `price`, `fuel_type`, `transmission`, `image_url`, `is_latest`) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssdsssi", $model_name, $series, $price, $fuel_type, $transmission, $image_url, $is_latest);
                if ($stmt->execute()) {
                    $success = "Car model successfully registered into BMW Fleet Catalog!" . ($is_latest ? " ⭐ Featured as the Latest Car on the Home Page Spotlight!" : "");
                } else {
                    $error = "Failed to add car: " . $conn->error;
                }
                $stmt->close();
            }
        }
    }
}
?>

<div class="admin-page-container" style="max-width: 950px;">
    <div class="admin-header-row">
        <div class="admin-header-title">
            <span class="section-tag">Fleet Inventory Authority</span>
            <h2>Register New BMW Vehicle</h2>
            <p>Configure complete specifications, powertrain engineering, and media assets for the catalog.</p>
        </div>
        <div class="admin-header-actions">
            <a href="view_cars.php" class="btn-sm-action btn-blue-outline">&larr; Back to Fleet</a>
        </div>
    </div>

    <div class="form-card" style="box-shadow: 0 4px 24px rgba(0,0,0,0.06);">
        <?php if($success): ?>
            <div class="alert-box alert-success"><?= $success ?> <a href="view_cars.php" style="color:#15803d; font-weight:700; text-decoration: underline;">View in Showroom Fleet &rarr;</a></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert-box alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <!-- SECTION 1: IDENTITY -->
            <div class="form-section-title">
                <span>🚗</span> 1. Core Vehicle Identity & Lineup
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Model Name *</label>
                    <input type="text" name="model_name" class="form-control-bmw" placeholder="e.g. BMW M5 Competition" required>
                </div>

                <div class="form-group">
                    <label>Series Lineup *</label>
                    <select name="series" class="form-control-bmw" required>
                        <option value="4 Series">4 Series</option>
                        <option value="7 Series">7 Series</option>
                        <option value="X Series">X Series</option>
                        <option value="M Series">M Series</option>
                        <option value="i Series">i Series</option>
                        <option value="3 Series">3 Series</option>
                        <option value="5 Series">5 Series</option>
                        <option value="8 Series">8 Series</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Powertrain Fuel Type *</label>
                    <select name="fuel_type" class="form-control-bmw" required>
                        <option value="Petrol / Diesel">Petrol / Diesel</option>
                        <option value="Petrol">Petrol</option>
                        <option value="Diesel">Diesel</option>
                        <option value="Electric">Electric</option>
                        <option value="PHEV Hybrid">PHEV Hybrid</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Transmission *</label>
                    <input type="text" name="transmission" class="form-control-bmw" placeholder="e.g. 8-Speed Steptronic Sport" required>
                </div>

                <div class="form-group full-width">
                    <label>Ex-Showroom Price (₹ Decimal) *</label>
                    <input type="number" step="0.01" name="price" class="form-control-bmw" placeholder="e.g. 18150000.00" required>
                </div>

                <div class="form-group full-width" style="background: rgba(8, 121, 209, 0.06); border: 1.5px dashed #0879d1; padding: 16px 20px; border-radius: 10px; margin-top: 5px;">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-size: 14.5px; font-weight: 700; color: #0f172a; margin: 0;">
                        <input type="checkbox" name="is_latest" value="1" style="width: 20px; height: 20px; accent-color: #0879d1; cursor: pointer;">
                        <span>⭐ Feature this vehicle as the <strong>Official Latest Car</strong> on the Home Page Spotlight</span>
                    </label>
                    <small style="display: block; color: #64748b; margin-top: 5px; margin-left: 30px;">
                        Checking this box will immediately feature this new vehicle at the top of the Home Page as the newest arrival.
                    </small>
                </div>
            </div>

            <!-- SECTION 2: MEDIA -->
            <div class="form-section-title" style="margin-top: 25px;">
                <span>🖼️</span> 2. Visual Assets & Vehicle Photography
            </div>

            <?php
            $available_images = [];
            $img_dir = '../assets/images';
            if (is_dir($img_dir)) {
                foreach (scandir($img_dir) as $f) {
                    if ($f === '.' || $f === '..' || $f === 'index.css' || $f === 'BMWLOGO.png') continue;
                    if (preg_match('/\.(jpg|jpeg|png|webp)$/i', $f)) {
                        $available_images[] = 'assets/images/' . $f;
                    }
                }
            }
            ?>

            <!-- Preview box -->
            <div style="margin-bottom: 20px; display: flex; align-items: center; gap: 20px; background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0;">
                <img id="carPreviewImg" src="../assets/images/BMW4sedan.jpg" alt="Selected Car" style="width: 130px; height: 80px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1;" onerror="this.src='../assets/images/BMW4sedan.jpg'">
                <div>
                    <span style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--bmw-text-muted);">Image Preview</span>
                    <p id="carImgPathDisplay" style="margin: 3px 0 0 0; font-size: 13px; color: #0f172a; font-weight: 600; word-break: break-all;">assets/images/BMW4sedan.jpg (Default)</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label>Choose From Existing Assets Folder (assets/images/)</label>
                    <select id="assetPicker" class="form-control-bmw" onchange="onAssetPick(this.value)">
                        <option value="">-- Select an Image from Assets --</option>
                        <?php foreach($available_images as $img_path): ?>
                            <option value="<?= htmlspecialchars($img_path) ?>">
                                <?= basename($img_path) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Or Enter Custom Image URL / Path</label>
                    <input type="text" id="imageUrlInput" name="image_url" class="form-control-bmw" placeholder="assets/images/... or https://..." oninput="updatePreviewFromInput(this.value)">
                </div>

                <div class="form-group full-width">
                    <label>Or Upload Image File from Computer</label>
                    <input type="file" name="carImage" class="form-control-bmw" accept="image/*" onchange="previewUploadedFile(this)">
                </div>

                <div class="form-group full-width" style="margin-top: 15px;">
                    <button type="submit" class="btn-primary-bmw" style="width: 100%; justify-content: center; padding: 15px; font-size: 16px;">
                        + Register Vehicle into Showroom Fleet
                    </button>
                </div>
            </div>
            <script>
                function onAssetPick(val) {
                    if (val) {
                        document.getElementById('imageUrlInput').value = val;
                        updatePreviewFromInput(val);
                    }
                }
                function updatePreviewFromInput(val) {
                    const img = document.getElementById('carPreviewImg');
                    const label = document.getElementById('carImgPathDisplay');
                    label.textContent = val || 'assets/images/BMW4sedan.jpg (Default)';
                    if (!val) {
                        img.src = '../assets/images/BMW4sedan.jpg';
                    } else if (val.startsWith('http://') || val.startsWith('https://')) {
                        img.src = val;
                    } else {
                        const clean = val.replace(/^(\.\.\/|\.\/|\/)+/, '');
                        img.src = '../' + clean;
                    }
                }
                function previewUploadedFile(input) {
                    if (input.files && input.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            document.getElementById('carPreviewImg').src = e.target.result;
                            document.getElementById('carImgPathDisplay').textContent = 'New file selected: ' + input.files[0].name;
                        };
                        reader.readAsDataURL(input.files[0]);
                    }
                }
            </script>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
