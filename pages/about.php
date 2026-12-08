<?php
require_once '../config/db.php';
include '../includes/header.php';
?>

<div class="page-wrapper" style="max-width: 1000px;">
    <div class="section-header">
        <span class="section-tag">Brand Heritage</span>
        <h2>About BMW Motors</h2>
        <p style="color: var(--bmw-text-muted); margin-top: 10px; font-size: 16px; line-height: 1.8;">
            Welcome to BMW Motors — your premier digital showroom celebrating over a century of automotive mastery, design leadership, and sheer driving pleasure.
        </p>
    </div>

    <!-- STATS -->
    <div class="stats-bar" style="border: 1px solid var(--bmw-border); border-radius: var(--radius); margin-bottom: 50px;">
        <div class="stats-container">
            <div class="stat-item">
                <h3>100+</h3>
                <p>Models & Variants</p>
            </div>
            <div class="stat-item">
                <h3>M Power</h3>
                <p>Motorsport Heritage</p>
            </div>
            <div class="stat-item">
                <h3>i-Series</h3>
                <p>Zero-Emission Electrification</p>
            </div>
            <div class="stat-item">
                <h3>AWD Tech</h3>
                <p>PHP & MySQL Architecture</p>
            </div>
        </div>
    </div>

    <!-- MISSION & FEATURES -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 50px;">
        <div class="form-card">
            <h3 style="color: var(--bmw-blue); margin-bottom: 15px; font-size: 22px;">Our Legacy & Mission</h3>
            <p style="color: var(--bmw-text-muted); line-height: 1.8; margin-bottom: 15px;">
                Engineered with Bavarian precision, Bayerische Motoren Werke has always represented the benchmark for automotive luxury and dynamic capability.
            </p>
            <p style="color: var(--bmw-text-muted); line-height: 1.8;">
                Our platform organizes technical specifications, pricing models, and series distinction into an intuitive, responsive white interface designed for prospective buyers and enthusiasts alike.
            </p>
        </div>

        <div class="form-card">
            <h3 style="color: var(--bmw-blue); margin-bottom: 15px; font-size: 22px;">Platform Architecture</h3>
            <ul style="list-style: none; padding: 0;">
                <li style="margin-bottom: 15px; display: flex; gap: 10px; color: var(--bmw-text); font-size: 15px;">
                    <span style="color: var(--bmw-blue); font-weight: bold;">✔</span>
                    <strong>Core PHP Backend:</strong> Pure, high-efficiency PHP with session-managed user roles.
                </li>
                <li style="margin-bottom: 15px; display: flex; gap: 10px; color: var(--bmw-text); font-size: 15px;">
                    <span style="color: var(--bmw-blue); font-weight: bold;">✔</span>
                    <strong>MySQL Database:</strong> Secure queries with prepared statements for cars, test drives, and inquiries.
                </li>
                <li style="margin-bottom: 15px; display: flex; gap: 10px; color: var(--bmw-text); font-size: 15px;">
                    <span style="color: var(--bmw-blue); font-weight: bold;">✔</span>
                    <strong>Responsive Design:</strong> White and blue modern aesthetic matching official BMW luxury branding.
                </li>
            </ul>
        </div>
    </div>

    <!-- PRIVACY POLICY, LEGAL NOTICE & COOKIES -->
    <div style="display: grid; grid-template-columns: 1fr; gap: 24px; margin-bottom: 40px;">
        <div class="form-card" id="privacy">
            <h3 style="color: var(--bmw-blue); margin-bottom: 12px; font-size: 20px;">Privacy Policy</h3>
            <p style="color: var(--bmw-text-muted); line-height: 1.7; font-size: 14.5px;">
                BMW Motors collects only the personal information necessary to process vehicle pre-orders, VIP test drive reservations, certified service bay appointments, and concierge inquiries. Passwords are stored using strong cryptographic hashing, and customer records are never sold or shared with unauthorized third parties.
            </p>
        </div>

        <div class="form-card" id="legal">
            <h3 style="color: var(--bmw-blue); margin-bottom: 12px; font-size: 20px;">Legal Notice</h3>
            <p style="color: var(--bmw-text-muted); line-height: 1.7; font-size: 14.5px;">
                All vehicle specifications, ex-showroom prices, and financing estimates displayed on this portal are for informational and reservation purposes. Final vehicle allocation, pricing, and delivery timelines are subject to official dealership confirmation.
            </p>
        </div>

        <div class="form-card" id="cookies">
            <h3 style="color: var(--bmw-blue); margin-bottom: 12px; font-size: 20px;">Cookie Policy</h3>
            <p style="color: var(--bmw-text-muted); line-height: 1.7; font-size: 14.5px;">
                This portal uses essential session cookies for authentication and CSRF protection, as well as an optional HTTP-only persistent login cookie ("Remember Me") when selected by the user.
            </p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
