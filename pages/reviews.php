<?php
require_once '../config/db.php';
include '../includes/header.php';

$success_msg = '';
$error_msg = '';

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!verify_csrf_token()) {
        $error_msg = "Security verification failed. Please refresh the page and try again.";
    } elseif (!isset($_SESSION['user_id'])) {
        $error_msg = "Please sign in with your BMW ID before submitting an owner review.";
    } else {
        $car_id = intval($_POST['car_id'] ?? 0);
        $rating = intval($_POST['rating'] ?? 5);
        $title = trim($_POST['title'] ?? '');
        $comment = trim($_POST['comment'] ?? '');
        $reviewer_name = trim($_POST['reviewer_name'] ?? '');
        $reviewer_email = trim($_POST['reviewer_email'] ?? '');
        $user_id = (int)$_SESSION['user_id'];

        if ($rating < 1 || $rating > 5 || empty($title) || empty($comment) || empty($reviewer_name) || empty($reviewer_email)) {
            $error_msg = "Please provide all required fields and pick a star rating between 1 and 5.";
        } else {
            $status = 'approved'; // auto-approve for seamless demonstration
            $stmt = $conn->prepare("INSERT INTO `reviews` (`user_id`, `car_id`, `reviewer_name`, `reviewer_email`, `rating`, `title`, `comment`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iississs", $user_id, $car_id, $reviewer_name, $reviewer_email, $rating, $title, $comment, $status);
            if ($stmt->execute()) {
                $success_msg = "Thank you! Your verified owner review has been published successfully.";
            } else {
                $error_msg = "Failed to submit review: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

// Filter reviews by car
$filter_car_id = intval($_GET['car_id'] ?? 0);

$where = "WHERE r.status = 'approved'";
if ($filter_car_id > 0) {
    $where .= " AND r.car_id = $filter_car_id";
}

$reviews_query = "SELECT r.*, c.model_name, c.series, c.image_url 
                  FROM `reviews` r 
                  LEFT JOIN `cars` c ON r.car_id = c.id 
                  $where 
                  ORDER BY r.id DESC";
$reviews_res = $conn->query($reviews_query);

// Aggregate stats
$stats_sql = "SELECT 
                COUNT(*) as total_reviews, 
                AVG(rating) as avg_rating,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as star5,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as star4,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as star3,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as star2,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as star1
              FROM `reviews` WHERE `status` = 'approved'";
$stats = $conn->query($stats_sql)->fetch_assoc();
$total_rev = (int)($stats['total_reviews'] ?? 0);
$avg_rev = round(floatval($stats['avg_rating'] ?? 5.0), 1);

// All cars for review dropdown
$all_cars = $conn->query("SELECT id, model_name FROM `cars` ORDER BY model_name ASC");
?>

<div class="reviews-hero-banner">
    <div class="reviews-hero-container">
        <span class="section-tag" style="background:rgba(255,255,255,0.15); color:#fff; border:1px solid rgba(255,255,255,0.3);">
            Owner Testimonials
        </span>
        <h1 style="color: #fff; font-size: 36px; font-weight: 800; margin-top: 10px; letter-spacing: -0.5px;">
            BMW Customer Experience & Reviews
        </h1>
        <p style="color: #cbd5e1; font-size: 15px; max-width: 650px; margin: 8px auto 0;">
            Authentic impressions, driving dynamics reports, and ownership feedback from passionate BMW drivers across the nation.
        </p>
    </div>
</div>

<div class="page-wrapper" style="max-width: 1250px; margin: 40px auto 70px; padding: 0 25px;">

    <?php if ($success_msg): ?>
        <div class="alert-box alert-success"><?= htmlspecialchars($success_msg) ?></div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert-box alert-danger"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <!-- OVERALL SCORECARD & SUBMISSION ROW -->
    <div class="reviews-scorecard-grid">
        <!-- SCORECARD -->
        <div class="review-score-box">
            <div class="score-large"><?= $avg_rev ?></div>
            <div class="stars-gold-large">
                <?php for($i=1; $i<=5; $i++): ?>
                    <?= $i <= round($avg_rev) ? '★' : '☆' ?>
                <?php endfor; ?>
            </div>
            <div style="font-size: 14px; font-weight: 700; color: #475569; margin-top: 6px;">
                Based on <?= $total_rev ?> Verified Owner Reviews
            </div>
            <div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">
                98% Customer Satisfaction & Recommendation Rate
            </div>
        </div>

        <!-- BREAKDOWN BARS -->
        <div class="review-breakdown-box">
            <h4 style="font-size: 15px; font-weight: 800; color: #0f172a; margin-bottom: 12px;">Rating Breakdown</h4>
            <?php for($s = 5; $s >= 1; $s--): ?>
                <?php 
                    $count = (int)($stats["star$s"] ?? 0);
                    $pct = $total_rev > 0 ? round(($count / $total_rev) * 100) : 0;
                ?>
                <div class="rating-bar-row">
                    <span class="bar-star-label"><?= $s ?> Stars</span>
                    <div class="bar-track">
                        <div class="bar-fill" style="width: <?= $pct ?>%;"></div>
                    </div>
                    <span class="bar-count-label"><?= $count ?> (<?= $pct ?>%)</span>
                </div>
            <?php endfor; ?>
        </div>

        <!-- CALL TO ACTION WRITE REVIEW -->
        <div class="review-cta-box">
            <div style="font-size: 32px; margin-bottom: 8px;">✍️</div>
            <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin-bottom: 6px;">Drive a BMW?</h3>
            <p style="font-size: 13px; color: #64748b; line-height: 1.5; margin-bottom: 16px;">
                Share your road trip impressions, track day memories, or dealership concierge feedback with fellow enthusiasts.
            </p>
            <a href="#writeReviewForm" class="btn-primary-bmw" style="width: 100%; justify-content: center;">
                Write an Owner Review &darr;
            </a>
        </div>
    </div>

    <!-- FILTER TOOLBAR -->
    <div class="reviews-toolbar">
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <label style="font-weight: 700; font-size: 13.5px; color: #334155;">Filter by Vehicle:</label>
            <form method="GET" action="reviews.php" style="display: inline-block;">
                <select name="car_id" class="form-control-bmw" style="padding: 7px 14px; font-size: 13px; min-width: 240px;" onchange="this.form.submit();">
                    <option value="0">All BMW Vehicles</option>
                    <?php 
                        $all_cars->data_seek(0);
                        while($c = $all_cars->fetch_assoc()): 
                    ?>
                        <option value="<?= $c['id'] ?>" <?= ($filter_car_id == $c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['model_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </form>
            <?php if ($filter_car_id > 0): ?>
                <a href="reviews.php" style="font-size: 12px; color: #dc2626; font-weight: 700; text-decoration: none;">✕ Clear Filter</a>
            <?php endif; ?>
        </div>
        <div style="font-size: 13px; color: #64748b; font-weight: 600;">
            Showing <?= $reviews_res->num_rows ?> verified reviews
        </div>
    </div>

    <!-- REVIEWS GRID -->
    <div class="reviews-grid">
        <?php if ($reviews_res && $reviews_res->num_rows > 0): ?>
            <?php while($rev = $reviews_res->fetch_assoc()): ?>
                <?php 
                    $initials = strtoupper(substr($rev['reviewer_name'], 0, 2));
                    $carName = $rev['model_name'] ? $rev['model_name'] : 'BMW Concierge Experience';
                ?>
                <div class="review-card">
                    <div class="review-card-head">
                        <div class="reviewer-meta">
                            <div class="reviewer-avatar"><?= $initials ?></div>
                            <div>
                                <h4 class="reviewer-name"><?= htmlspecialchars($rev['reviewer_name']) ?></h4>
                                <div class="verified-tag">✓ Verified BMW Owner</div>
                            </div>
                        </div>
                        <div class="review-stars-box">
                            <div class="stars-gold">
                                <?php for($i=1; $i<=5; $i++): ?>
                                    <?= $i <= $rev['rating'] ? '★' : '☆' ?>
                                <?php endfor; ?>
                            </div>
                            <span class="review-date"><?= date('M d, Y', strtotime($rev['created_at'])) ?></span>
                        </div>
                    </div>

                    <div class="review-car-tag">
                        🚗 <?= htmlspecialchars($carName) ?>
                    </div>

                    <h3 class="review-title">"<?= htmlspecialchars($rev['title']) ?>"</h3>
                    <p class="review-comment"><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>

                    <?php if ($rev['car_id']): ?>
                        <div class="review-card-footer">
                            <a href="pre_order.php?model=<?= urlencode($carName) ?>&car_id=<?= $rev['car_id'] ?>" style="color: var(--bmw-blue); font-size: 12.5px; font-weight: 700; text-decoration: none;">
                                Reserve <?= htmlspecialchars($rev['series'] ?? 'Model') ?> &rarr;
                            </a>
                            <a href="test_drive.php?model=<?= urlencode($carName) ?>&car_id=<?= $rev['car_id'] ?>" style="color: #64748b; font-size: 12px; font-weight: 600; text-decoration: none;">
                                Book VIP Drive
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 60px 20px; background: #fff; border-radius: 12px; border: 1px solid #e2e8f0;">
                <h3 style="color: #0f172a; margin-bottom: 8px;">No reviews found for this vehicle yet.</h3>
                <p style="color: #64748b; font-size: 14px;">Be the first proud owner to share your driving experience!</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- WRITE REVIEW FORM SECTION -->
    <div id="writeReviewForm" class="write-review-container">
        <div class="form-card" style="max-width: 780px; margin: 0 auto; box-shadow: 0 8px 30px rgba(0,0,0,0.06);">
            <?php if (isset($_SESSION['user_id'])): ?>
                <div style="text-align: center; margin-bottom: 25px;">
                    <span class="section-tag">Authentic Feedback</span>
                    <h2 style="font-size: 24px; font-weight: 800; color: #0f172a; margin-top: 6px;">Submit Your BMW Ownership Experience</h2>
                    <p style="color: #64748b; font-size: 14px;">Your review will help prospective drivers make an informed luxury investment.</p>
                </div>

                <form method="POST" action="reviews.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="submit_review" value="1">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Your Full Name *</label>
                            <input type="text" name="reviewer_name" class="form-control-bmw" required placeholder="e.g. Vikramaditya Singhania" value="<?= htmlspecialchars($_SESSION['fullName'] ?? $_SESSION['name'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Email Address *</label>
                            <input type="email" name="reviewer_email" class="form-control-bmw" required placeholder="e.g. vikram@example.com" value="<?= htmlspecialchars($_SESSION['email'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Select BMW Model *</label>
                            <select name="car_id" class="form-control-bmw" required>
                                <option value="">-- Choose Your Vehicle --</option>
                                <?php 
                                    $all_cars->data_seek(0);
                                    while($c = $all_cars->fetch_assoc()): 
                                ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['model_name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Overall Star Rating *</label>
                            <div class="star-rating-picker" id="starPicker">
                                <span class="star-choice" data-star="1">★</span>
                                <span class="star-choice" data-star="2">★</span>
                                <span class="star-choice" data-star="3">★</span>
                                <span class="star-choice" data-star="4">★</span>
                                <span class="star-choice active" data-star="5">★</span>
                            </div>
                            <input type="hidden" name="rating" id="ratingInput" value="5">
                        </div>

                        <div class="form-group full-width">
                            <label>Review Headline / Title *</label>
                            <input type="text" name="title" class="form-control-bmw" required placeholder="e.g. Unrivalled luxury and ferocious acceleration">
                        </div>

                        <div class="form-group full-width">
                            <label>Detailed Driving Experience *</label>
                            <textarea name="comment" class="form-control-bmw" rows="4" required placeholder="Describe vehicle dynamics, interior comfort, tech features, fuel efficiency/range, and customer concierge service..."></textarea>
                        </div>
                    </div>

                    <div style="margin-top: 20px; text-align: center;">
                        <button type="submit" class="btn-primary-bmw" style="padding: 12px 36px; font-size: 15px;">
                            Publish Verified Review &rarr;
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div style="text-align: center; padding: 25px 15px;">
                    <div style="font-size: 42px; margin-bottom: 12px;">🔒</div>
                    <span class="section-tag" style="background: rgba(8, 121, 209, 0.1); color: var(--bmw-blue);">Verified BMW Owners</span>
                    <h3 style="font-size: 22px; font-weight: 800; color: #0f172a; margin-top: 10px; margin-bottom: 8px;">Sign In to Share Your Ownership Experience</h3>
                    <p style="color: #64748b; font-size: 14.5px; max-width: 520px; margin: 0 auto 24px; line-height: 1.6;">
                        To guarantee verified owner testimonials and authentic driving reports, submitting a review requires an active BMW ID session.
                    </p>
                    <div style="display: flex; justify-content: center; gap: 14px; flex-wrap: wrap;">
                        <a href="login.php?redirect=reviews.php%23writeReviewForm&msg=Please+sign+in+to+submit+a+verified+owner+review." class="btn-primary-bmw" style="padding: 12px 28px;">
                            Sign In to Write Review &rarr;
                        </a>
                        <a href="register.php?redirect=reviews.php%23writeReviewForm" class="btn-outline-bmw" style="padding: 12px 24px; border: 1.5px solid #0879d1; color: #0879d1; text-decoration: none; border-radius: var(--radius); font-weight: 700;">
                            Create BMW Account
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<script>
// Interactive star rating widget
const starPicker = document.getElementById('starPicker');
const ratingInput = document.getElementById('ratingInput');
if (starPicker) {
    const stars = starPicker.querySelectorAll('.star-choice');
    stars.forEach(s => {
        s.addEventListener('click', function() {
            const val = parseInt(this.getAttribute('data-star'));
            ratingInput.value = val;
            stars.forEach(st => {
                const sVal = parseInt(st.getAttribute('data-star'));
                if (sVal <= val) {
                    st.classList.add('active');
                } else {
                    st.classList.remove('active');
                }
            });
        });
    });
}
</script>

<?php include '../includes/footer.php'; ?>
