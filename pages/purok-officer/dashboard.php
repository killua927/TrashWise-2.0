<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_PUROK_OFFICER);

$uid = currentUserId();
$purok = currentUser()['purok_id'];
$pdo = db();

// Handle One-Click Completion from Dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'log_collection') {
    verifyCsrf();
    $scheduleId = (int)($_POST['schedule_id'] ?? 0);
    $todayDate = date('Y-m-d');

    // Verify schedule belongs to this purok
    $check = $pdo->prepare('SELECT s.schedule_id FROM schedules s WHERE s.schedule_id = ? AND s.purok_id = ?');
    $check->execute([$scheduleId, $purok]);
    
    if ($check->fetch()) {
        try {
            $pdo->prepare('INSERT INTO collection_logs (schedule_id, purok_id, collection_date, status, recorded_by) VALUES (?, ?, ?, "completed", ?)')
                ->execute([$scheduleId, $purok, $todayDate, $uid]);
            
            // Notify Staff
            $staffUsers = $pdo->query('SELECT u.user_id FROM users u JOIN roles r ON r.role_id=u.role_id WHERE r.role_key="staff" AND u.is_active=1')->fetchAll();
            foreach ($staffUsers as $su) {
                notifyUser((int)$su['user_id'], 'Collection Completed', 
                    "Collection completed successfully for " . currentUser()['purok_name'] . ". The assigned Purok Officer has confirmed that today's scheduled collection has been completed.",
                    'system', '/pages/staff/collection-monitor.php');
            }
            flash('success', 'Collection successfully marked as completed. Thank you for keeping your Purok clean!');
        } catch (Throwable $e) {
            flash('error', 'This collection has already been marked as completed for today.');
        }
    }
    redirect('/pages/purok-officer/dashboard.php');
}

// Stats
$stmt = $pdo->prepare('SELECT status, COUNT(*) c FROM waste_reports WHERE purok_id=? GROUP BY status');
$stmt->execute([$purok]);
$byStatus = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$pending = $pdo->prepare('
    SELECT r.report_id, r.reference_no, r.status, r.created_at, c.name AS category_name
    FROM waste_reports r JOIN waste_categories c ON c.category_id=r.category_id
    WHERE r.purok_id=? AND r.status IN ("submitted","pending_review")
    ORDER BY r.created_at ASC LIMIT 5
');
$pending->execute([$purok]);
$pendingList = $pending->fetchAll();

// Fetch Today's Unlogged Collections
$todayDay = (int)date('w');
$todayDate = date('Y-m-d');
$todayCollections = $pdo->prepare('
    SELECT s.* FROM schedules s 
    LEFT JOIN collection_logs cl ON cl.schedule_id = s.schedule_id AND cl.collection_date = ?
    WHERE s.purok_id = ? AND s.day_of_week = ? AND s.is_active = 1 AND cl.log_id IS NULL
');
$todayCollections->execute([$todayDate, $purok, $todayDay]);
$todays = $todayCollections->fetchAll();

$pageTitle = 'Purok Officer Dashboard';
$extraCss = [asset('css/purok-officer/dashboard.css')];
$extraJs  = [asset('js/purok-officer/dashboard.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Purok Officer Dashboard</h1>
    <p>Welcome back! Here is the status for <?= e(currentUser()['purok_name'] ?? '') ?>.</p>
</div>

<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>
<?php if ($e = flash('error')): ?><div class="alert alert-error"><?= e($e) ?></div><?php endif; ?>

<!-- Today's Collections Widget -->
<section class="today-card" style="margin-bottom: 2rem; background: #fff; border-left: 5px solid var(--yellow-500); padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow-sm);">
    <h2 style="margin-top:0; color:var(--yellow-600); display:flex; align-items:center; gap:0.5rem;">⏰ Today's Collections (<?= date('l') ?>)</h2>
    
    <?php if (empty($todays)): ?>
        <p style="color:var(--gray-500); margin:0;">No pending collections scheduled for today. You're all caught up!</p>
    <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:1rem; margin-top:1rem;">
            <?php foreach ($todays as $t): ?>
                <div style="display:flex; justify-content:space-between; align-items:center; padding:1rem; background:var(--gray-50); border-radius:8px; border:1px solid var(--gray-200);">
                    <div>
                        <strong style="color:var(--green-900);"><?= e($t['waste_type']) ?></strong><br>
                        <span style="color:var(--gray-600); font-size:0.9rem;">⏰ <?= e($t['time_slot']) ?></span>
                    </div>
                    <form method="post" style="margin:0;" onsubmit="return confirm('Are you sure the collection for today has been completed?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="op" value="log_collection">
                        <input type="hidden" name="schedule_id" value="<?= (int)$t['schedule_id'] ?>">
                        <button type="submit" class="btn-primary">Mark as Completed</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Quick Actions -->
<section class="action-grid">
    <a href="<?= url('pages/purok-officer/verify-reports.php') ?>" class="action-card">
        <span class="action-icon">✅</span>
        <span>Verify Reports</span>
    </a>
    <a href="<?= url('pages/purok-officer/collection-today.php') ?>" class="action-card">
        <span class="action-icon">🗑️</span>
        <span>View All Collections</span>
    </a>
    <a href="<?= url('pages/purok-officer/announcements.php') ?>" class="action-card">
        <span class="action-icon">📢</span>
        <span>Announcements</span>
    </a>
</section>

<section class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Total Reports</span>
        <span class="stat-value"><?= array_sum($byStatus) ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Pending Review</span>
        <span class="stat-value"><?= ($byStatus['submitted'] ?? 0) + ($byStatus['pending_review'] ?? 0) ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">In Progress</span>
        <span class="stat-value"><?= ($byStatus['in_progress'] ?? 0) + ($byStatus['assigned'] ?? 0) ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Resolved</span>
        <span class="stat-value"><?= ($byStatus['completed'] ?? 0) + ($byStatus['resolved'] ?? 0) ?></span>
    </div>
</section>

<!-- Pending Reports Table -->
<section class="table-card">
    <h2>Reports Awaiting Verification</h2>
    <?php if (empty($pendingList)): ?>
        <p class="empty">No pending reports in your purok. 🎉</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr><th>Ref</th><th>Category</th><th>Status</th><th>Submitted</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php foreach ($pendingList as $r): ?>
                    <tr>
                        <td><code><?= e($r['reference_no']) ?></code></td>
                        <td><?= e($r['category_name']) ?></td>
                        <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
                        <td><?= e(timeAgo($r['created_at'])) ?></td>
                        <td><a href="<?= url('pages/purok-officer/report-details.php?id=' . $r['report_id']) ?>" class="btn-outline btn-sm">Review</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../../includes/footer.php'; ?>