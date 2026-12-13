<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_STAFF);

$pdo = db();

// Fetch completed logs
$logs = $pdo->query('
    SELECT cl.*, s.waste_type, s.time_slot, p.name AS purok_name,
           CONCAT(u.first_name, " ", u.last_name) AS officer_name
    FROM collection_logs cl
    JOIN schedules s ON s.schedule_id = cl.schedule_id
    JOIN puroks p ON p.purok_id = cl.purok_id
    JOIN users u ON u.user_id = cl.recorded_by
    ORDER BY cl.created_at DESC
')->fetchAll();

// Fetch pending schedules for today (Example logic: schedules for today's day of week with no log for today)
$todayDay = (int)date('w');
$todayDate = date('Y-m-d');
$pendingStmt = $pdo->prepare('
    SELECT s.*, p.name AS purok_name
    FROM schedules s
    JOIN puroks p ON p.purok_id = s.purok_id
    LEFT JOIN collection_logs cl ON cl.schedule_id = s.schedule_id AND cl.collection_date = ?
    WHERE s.is_active = 1 AND s.day_of_week = ? AND cl.log_id IS NULL
');
$pendingStmt->execute([$todayDate, $todayDay]);
$pending = $pendingStmt->fetchAll();

$pageTitle = 'Collection Monitor';
$extraCss = [asset('css/staff/collection-monitor.css')];
$extraJs  = [asset('js/staff/collection-monitor.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Collection Monitor</h1>
    <p>Track today's pending collections and view confirmed logs from Purok Officers.</p>
</div>

<div class="stats-grid">
    <div class="stat-card" style="border-left-color: var(--yellow-500);">
        <span class="stat-label">Pending Today</span>
        <span class="stat-value"><?= count($pending) ?></span>
    </div>
    <div class="stat-card" style="border-left-color: var(--green-600);">
        <span class="stat-label">Total Logged</span>
        <span class="stat-value"><?= count($logs) ?></span>
    </div>
</div>

<div class="table-card" style="margin-bottom: 2rem;">
    <h2 style="margin-top:0; color:var(--green-900);">Pending Collections (Today)</h2>
    <?php if (empty($pending)): ?>
        <p class="empty" style="padding:1rem; color:var(--gray-500);">All scheduled collections for today are completed.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Purok</th><th>Time Slot</th><th>Waste Type</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($pending as $p): ?>
                    <tr>
                        <td><?= e($p['purok_name']) ?></td>
                        <td><?= e($p['time_slot']) ?></td>
                        <td><?= e($p['waste_type']) ?></td>
                        <td><span class="badge badge-warning">Pending P.O. Confirmation</span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="table-card">
    <h2 style="margin-top:0; color:var(--green-900);">Completion Logs</h2>
    <?php if (empty($logs)): ?>
        <p class="empty" style="padding:1rem; color:var(--gray-500);">No collections logged yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Date Collected</th><th>Purok</th><th>Recorded By</th><th>Notes</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td><?= e(formatDate($l['collection_date'])) ?></td>
                        <td><?= e($l['purok_name']) ?></td>
                        <td><?= e($l['officer_name']) ?></td>
                        <td><?= e($l['notes'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>