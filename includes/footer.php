</main>
<!-- ================= FOOTER ================= -->
<footer class="bmw-footer">
    <div class="footer-container">
        <div class="footer-grid">
            <!-- Col 1: Brand & Bio -->
            <div class="footer-col">
                <div class="footer-brand">
                    <img src="<?= $base_url ?>assets/images/BMWLOGO.png" alt="BMW Logo" class="footer-logo" onerror="this.src='<?= $base_url ?>images/BMWLOGO.png'">
                    <h3><span class="blue">BMW</span> <span class="white">Motors</span></h3>
                </div>
                <p class="footer-desc">
                    Sheer Driving Pleasure. Exploring engineering innovation, high performance M-Power dynamics, and electric mobility across the flagship BMW vehicle lineup.
                </p>
                <div class="footer-contact-item">
                    <strong>VIP Concierge:</strong> <a href="tel:18001022269">1800 102 2269 (Toll Free)</a>
                </div>
                <div class="footer-contact-item">
                    <strong>Inquiries:</strong> <a href="mailto:concierge@bmw-motors.com">concierge@bmw-motors.com</a>
                </div>
            </div>

            <!-- Col 2: Model Series -->
            <div class="footer-col">
                <h4>BMW Models</h4>
                <ul class="footer-links">
                    <li><a href="<?= $base_url ?>pages/view_cars.php?filter=Sedans">Luxury Sedans</a></li>
                    <li><a href="<?= $base_url ?>pages/view_cars.php?filter=X-Series">X Series SAVs</a></li>
                    <li><a href="<?= $base_url ?>pages/view_cars.php?filter=M-Performance">M High Performance</a></li>
                    <li><a href="<?= $base_url ?>pages/view_cars.php?filter=Electric">i Series Electric</a></li>
                    <li><a href="<?= $base_url ?>pages/view_cars.php">All BMW Flagships</a></li>
                </ul>
            </div>

            <!-- Col 3: Experience & Services -->
            <div class="footer-col">
                <h4>Experience & Services</h4>
                <ul class="footer-links">
                    <li><a href="<?= $base_url ?>pages/pre_order.php">⚡ Pre-Order Allocation</a></li>
                    <li><a href="<?= $base_url ?>pages/test_drive.php">🏁 VIP Test Drive</a></li>
                    <li><a href="<?= $base_url ?>pages/wishlist.php">❤️ Saved Garage (Wishlist)</a></li>
                    <li><a href="<?= $base_url ?>pages/compare.php">⚖️ Car Comparison Matrix</a></li>
                    <li><a href="<?= $base_url ?>pages/reviews.php">⭐ Customer Reviews</a></li>
                    <li><a href="<?= $base_url ?>pages/booking_status.php">🔍 Track Booking Status</a></li>
                    <li><a href="<?= $base_url ?>pages/finance_calculator.php">💰 EMI & Finance Calculator</a></li>
                    <li><a href="<?= $base_url ?>pages/service_booking.php">🔧 Certified Service Bay</a></li>
                    <li><a href="<?= $base_url ?>pages/forgot_password.php">🔑 Password Recovery</a></li>
                </ul>
            </div>

            <!-- Col 4: Newsletter -->
            <div class="footer-col">
                <h4>BMW Inside Newsletter</h4>
                <p class="footer-desc">
                    Subscribe to receive exclusive invites to private test drives, M Track days, and new model premieres.
                </p>
                <form class="footer-subscribe" method="POST" action="<?= $base_url ?>pages/newsletter_subscribe.php">
                    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? ($base_url . 'index.php')) ?>">
                    <input type="email" name="email" placeholder="Enter your email address" required>
                    <button type="submit">Join</button>
                </form>
                <?php if (!empty($_GET['newsletter_msg'])): ?>
                    <div style="margin-top: 8px; font-size: 12px; color: #38bdf8; font-weight: 700;">
                        <?= htmlspecialchars($_GET['newsletter_msg']) ?>
                    </div>
                <?php endif; ?>
                <div class="official-network">Official BMW Experience Network</div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> BMW Motors Management System. Advanced Web Development College Project.</p>
            <div class="footer-bottom-links">
                <a href="<?= $base_url ?>pages/about.php#privacy">Privacy Policy</a>
                <a href="<?= $base_url ?>pages/about.php#legal">Legal Notice</a>
                <a href="<?= $base_url ?>pages/about.php#cookies">Cookies</a>
            </div>
        </div>
    </div>
</footer>

<script src="<?= $base_url ?>assets/js/main.js"></script>
</body>

</html>