<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();

$pdo = db();
$isLoggedIn = isLoggedIn();
$loggedInEmail = $isLoggedIn ? currentUser()['email'] : '';
$error = null;
$success = null;

// Handle Suggestion Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_suggestion'])) {
    verifyCsrf();
    $email = $isLoggedIn ? $loggedInEmail : trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$isLoggedIn && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (mb_strlen($message) < 10) {
        $error = 'Please provide a more detailed message (at least 10 characters).';
    } else {
        $pdo->prepare('INSERT INTO suggestions (user_id, email, message) VALUES (?, ?, ?)')
            ->execute([$isLoggedIn ? currentUserId() : null, $email, $message]);
        $success = 'Thank you! Your suggestion has been submitted successfully.';
    }
}

$pageTitle = 'About Us';
$extraCss = [asset('css/public/about.css')];
$extraJs = [asset('js/public/about.js')];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> – TrashWise</title>
    <link rel="icon" href="<?= asset('images/branding/trashwise-logo.png') ?>">
    <link rel="stylesheet" href="<?= asset('css/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/footer.css') ?>">
    <link rel="stylesheet" href="<?= e($extraCss[0]) ?>">
</head>

<body>
    <!-- HEADER -->
    <header class="tw-header">
        <div class="tw-header-left">
            <a href="<?= url('index.php') ?>" class="tw-brand">
                <img src="<?= asset('images/branding/trashwise-logo.png') ?>" class="tw-logo" alt="TrashWise">
                <span class="tw-brand-text">TrashWise</span>
            </a>
        </div>
        <nav class="tw-public-nav">
            <a href="<?= url('pages/public/home.php') ?>">Home</a>
            <a href="<?= url('pages/public/about.php') ?>">About</a>
            <a href="<?= url('pages/public/announcements.php') ?>">Announcements</a>
            <a href="<?= url('pages/public/waste-guide.php') ?>">Waste Guide</a>
            <a href="<?= url('pages/public/disposal-locations.php') ?>">Locations</a>
            <div class="nav-divider"></div>
            <?php if ($isLoggedIn): ?>
                <?php $urlRole = str_replace('_', '-', currentRole()); ?>
                <a href="<?= url("pages/$urlRole/dashboard.php") ?>" class="btn-primary">Dashboard</a>
                <a href="<?= url("pages/$urlRole/profile.php") ?>" class="btn-outline">Profile</a>
            <?php else: ?>
                <a href="<?= url('pages/login.php') ?>" class="btn-primary">Login</a>
                <a href="<?= url('pages/register.php') ?>" class="btn-outline">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <!-- MAIN CONTENT -->
    <main class="tw-public-main">

        <!-- HERO SECTION -->
        <section class="about-hero">
            <h1>About TrashWise</h1>
            <p>Empowering communities through smarter waste management.</p>
        </section>

        <!-- ABOUT US -->
        <section class="about-section">
            <div class="about-text">
                <h2>About Us</h2>
                <p>TrashWise is a web-based waste reporting, collection request, and monitoring system developed
                    specifically for <strong><?= e(BARANGAY_NAME) ?></strong> in <?= e(MUNICIPALITY) ?>. Our platform
                    bridges the gap between residents and the barangay team, ensuring that every waste concern is
                    reported, verified, and addressed efficiently.</p>
                <p>We built TrashWise to solve a simple but critical problem: the lack of a transparent, organized
                    system for managing community waste. By digitizing the process, we aim to make our barangay cleaner,
                    healthier, and more responsive to the needs of its people.</p>
            </div>
            <div class="about-visual">
                <div class="visual-circle">🌱</div>
            </div>
        </section>

        <!-- PROFERO TECH SECTION -->
        <section class="profero-section">
            <div class="profero-card">
                <h2>Behind the Name: PROFERO TECH</h2>
                <div class="profero-content">
                    <p class="profero-intro">Our company name is a combination of our team's identity and a deep-rooted
                        commitment to service.</p>

                    <div class="profero-grid">
                        <div class="profero-item">
                            <div class="p-icon">A</div>
                            <h3>The Initials</h3>
                            <p>PROFERO is derived from the initials of our five members' last names: <strong>A</strong>,
                                <strong>L</strong>, <strong>L</strong>, <strong>U</strong>, and <strong>C</strong>.</p>
                        </div>
                        <div class="profero-item">
                            <div class="p-icon">🤝</div>
                            <h3>The Meaning</h3>
                            <p>In Tagalog, <em>"alok"</em> means "offer," representing our idea of offering something
                                valuable to others.</p>
                        </div>
                        <div class="profero-item">
                            <div class="p-icon">🌐</div>
                            <h3>The Latin Root</h3>
                            <p>We incorporated the Latin word <em>"Profero"</em>, which means "to offer" or "to
                                present." It refers to the act of presenting or suggesting something to someone in a
                                formal and thoughtful way.</p>
                        </div>
                    </div>
                    <p class="profero-outro">This is the inspiration behind the name <strong>PROFERO TECH</strong>.</p>
                </div>
            </div>
        </section>

        <!-- VISION & GOALS -->
        <section class="vision-goals">
            <div class="vision-card">
                <h2>Our Vision</h2>
                <p>A cleaner, healthier, and more sustainable community where every resident takes pride in responsible
                    waste management and environmental stewardship.</p>
            </div>
            <div class="goals-card">
                <h2>Our Goals</h2>
                <ul class="goals-list">
                    <li><span>✅</span> Prevent improper waste disposal in the community.</li>
                    <li><span>✅</span> Reduce scattered garbage and unpleasant odors caused by accumulated waste.</li>
                    <li><span>✅</span> Address existing waste management problems in the community.</li>
                    <li><span>✅</span> Encourage residents to become more responsible in disposing of their waste.</li>
                    <li><span>✅</span> Promote a cleaner and healthier environment for all.</li>
                </ul>
            </div>
        </section>

        <!-- OUR TEAM -->
        <section class="team-section">
            <h2>Meet the Team</h2>
            <p class="team-subtitle">The people behind TrashWise and PROFERO TECH.</p>

            <div class="team-grid">
                <!-- 1. ALGABA -->
                <div class="team-card">
                    <div class="team-avatar">A</div>
                    <h3>ALGABA</h3>
                    <p class="role">Documenter</p>
                </div>

                <!-- 2. LOGUIBER -->
                <div class="team-card">
                    <div class="team-avatar">L</div>
                    <h3>LOGUIBER</h3>
                    <p class="role">System Analyst</p>
                </div>

                <!-- 3. LASPUÑA (Center / Leader) -->
                <div class="team-card leader">
                    <span class="leader-badge">👑 Team Leader</span>
                    <div class="team-avatar leader-avatar">L</div>
                    <h3>LASPUÑA</h3>
                    <p class="role">Project Manager / Developer / Data Analyst</p>
                </div>

                <!-- 4. UNABIA -->
                <div class="team-card">
                    <div class="team-avatar">U</div>
                    <h3>UNABIA</h3>
                    <p class="role">Developer / Data Analyst</p>
                </div>

                <!-- 5. CABILLO -->
                <div class="team-card">
                    <div class="team-avatar">C</div>
                    <h3>CABILLO</h3>
                    <p class="role">Documenter</p>
                </div>
            </div>
        </section>

        <!-- SUGGESTION FORM -->
        <section class="suggestion-section">
            <div class="suggestion-card">
                <h2>We'd Love to Hear From You</h2>
                <p class="suggestion-sub">Have a suggestion for a new feature? Found a bug? Let us know!</p>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

                <?php if (!$success): ?>
                    <form method="post" class="suggestion-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="submit_suggestion" value="1">

                        <div class="form-group">
                            <label>Email Address</label>
                            <?php if ($isLoggedIn): ?>
                                <input type="email" value="<?= e($loggedInEmail) ?>" disabled
                                    style="background:var(--gray-100); cursor:not-allowed;">
                                <small class="form-help">You are logged in. Your email is automatically attached.</small>
                            <?php else: ?>
                                <input type="email" name="email" required placeholder="Enter your email address">
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label>Your Suggestion or Feedback</label>
                            <textarea name="message" rows="4" required
                                placeholder="Tell us what you think or what we can improve..."></textarea>
                        </div>

                        <button type="submit" class="btn-primary btn-lg">Submit Feedback</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>

    </main>

    <!-- FOOTER -->
    <footer class="tw-footer">
        <div class="tw-footer-grid">
            <div class="footer-brand">
                <a href="<?= url('index.php') ?>" class="tw-brand">
                    <img src="<?= asset('images/branding/trashwise-logo.png') ?>" class="tw-logo" alt="TrashWise">
                    <span class="tw-brand-text" style="color:#fff;">TrashWise</span>
                </a>
                <p>A web-based waste reporting, collection request, and monitoring system by PROFERO TECH for
                    <?= e(BARANGAY_NAME) ?>, <?= e(MUNICIPALITY) ?>.</p>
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
    <script src="<?= e($extraJs[0]) ?>"></script>
</body>

</html>