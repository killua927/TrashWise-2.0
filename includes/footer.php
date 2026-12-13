<?php
/**
 * Shared page footer.
 */
?>
</main>
</div>

<!-- Footer matching the Public Homepage -->
<footer class="tw-footer">
    <div class="tw-footer-grid">
        <div class="footer-brand">
            <a href="<?= url('pages/public/home.php') ?>" class="tw-brand">
                <img src="<?= asset('images/branding/trashwise-logo.png') ?>" class="tw-logo" alt="TrashWise">
                <span class="tw-brand-text" style="color:#fff;">TrashWise</span>
            </a>
            <p>A web-based waste reporting, collection request, and monitoring system for <?= e(BARANGAY_NAME) ?>, <?= e(MUNICIPALITY) ?>.</p>
        </div>
        <div class="footer-links">
            <h4>Quick Links</h4>
            <a href="<?= url('pages/public/home.php') ?>">Home</a>
            <a href="<?= url('pages/public/about.php') ?>">About Us</a>
            <a href="<?= url('pages/public/announcements.php') ?>">Announcements</a>
            <a href="<?= url('pages/public/waste-guide.php') ?>">Waste Guide</a>
        </div>
        <div class="footer-links">
            <h4>For Residents</h4>
            <a href="<?= url('pages/login.php') ?>">Login</a>
            <a href="<?= url('pages/register.php') ?>">Register</a>
            <a href="<?= url('pages/public/disposal-locations.php') ?>">Disposal Locations</a>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© <?= date('Y') ?> TrashWise – <?= e(BARANGAY_NAME) ?>. All rights reserved.</span>
        <span><?= e(MUNICIPALITY) ?></span>
    </div>
</footer>

<script src="<?= asset('js/header.js') ?>"></script>
<?php if (isLoggedIn()): ?>
<script src="<?= asset('js/profile-dropdown.js') ?>"></script>
<?php endif; ?>
<?php if (!empty($extraJs)): foreach ($extraJs as $js): ?>
<script src="<?= e($js) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>