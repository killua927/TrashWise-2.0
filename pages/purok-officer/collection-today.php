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

// Handle One-Click Completion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'log_collection') {
    verifyCsrf();
    $scheduleId = (int)($_POST['schedule_id'] ?? 0);
    $todayDate = date('Y-m-d');

    $check = $pdo->prepare('SELECT s.schedule_id FROM schedules s WHERE s.schedule_id = ? AND s.purok_id = ?');
    $check->execute([$scheduleId, $purok]);
    
    if ($check->fetch()) {
        try {
            $pdo->prepare('INSERT INTO collection_logs (schedule_id, purok_id, collection_date, status, recorded_by) VALUES (?, ?, ?, "completed", ?)')
                ->execute([$scheduleId, $purok, $todayDate, $uid]);
            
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
    redirect('/pages/purok-officer/collection-today.php');
}

// Fetch Today's Pending Collections
$todayDay = (int)date('w');
$todayDate = date('Y-m-d');
$pendingStmt = $pdo->prepare('
    SELECT s.* FROM schedules s 
    LEFT JOIN collection_logs cl ON cl.schedule_id = s.schedule_id AND cl.collection_date = ?
    WHERE s.purok_id = ? AND s.day_of_week = ? AND s.is_active = 1 AND cl.log_id IS NULL
');
$pendingStmt->execute([$todayDate, $purok, $todayDay]);
$pending = $pendingStmt->fetchAll();

// Fetch Logged History
$historyStmt = $pdo->prepare('
    SELECT cl.*, s.waste_type, s.time_slot 
    FROM collection_logs cl
    JOIN schedules s ON s.schedule_id = cl.schedule_id
    WHERE cl.purok_id = ?
    ORDER BY cl.created_at DESC LIMIT 20
');
$historyStmt->execute([$purok]);
$history = $historyStmt->fetchAll();

$pageTitle = 'Collection Today';
$extraCss = [asset('css/purok-officer/collection-today.css')];
$extraJs  = [asset('js/purok-officer/collection-today.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Collection Today</h1>
    <p>Manage and log your purok's waste collection for <?= date('l, F j, Y') ?>.</p>
</div>

<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>
<?php if ($e = flash('error')): ?><div class="alert alert-error"><?= e($e) ?></div><?php endif; ?>

<!-- Today's Tasks -->
<div class="table-card" style="margin-bottom: 2rem;">
    <h2 style="margin-top:0; color:var(--green-900);">Pending Tasks for Today</h2>
    <?php if (empty($pending)): ?>
        <div class="empty-state" style="padding: 3rem 1rem;">
            <span>🎉</span>
            <h3>All done for today!</h3>
            <p>No pending collections scheduled for today.</p>
        </div>
    <?php else: ?>
        <div class="task-grid">
            <?php foreach ($pending as $t): ?>
                <div class="task-card">
                    <div class="task-info">
                        <h3><?= e($t['waste_type']) ?></h3>
                        <p>⏰ <?= e($t['time_slot']) ?></p>
                    </div>
                    <form method="post" onsubmit="return confirm('Are you sure the collection for today has been completed?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="op" value="log_collection">
                        <input type="hidden" name="schedule_id" value="<?= (int)$t['schedule_id'] ?>">
                        <button type="submit" class="btn-primary">Mark as Completed</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- History -->
<div class="table-card">
    <h2 style="margin-top:0; color:var(--green-900);">Completion History</h2>
    <?php if (empty($history)): ?>
        <p style="color:var(--gray-500);">No collections logged yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr><th>Date Logged</th><th>Waste Type</th><th>Time Slot</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php foreach ($history as $h): ?>
                    <tr>
                        <td><?= e(formatDate($h['created_at'])) ?></td>
                        <td><?= e($h['waste_type']) ?></td>
                        <td><?= e($h['time_slot']) ?></td>
                        <td><span class="badge badge-success">Completed</span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>