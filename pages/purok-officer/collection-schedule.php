<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_PUROK_OFFICER);

$pdo = db();

// Fetch ALL schedules (not just the officer's purok)
$schedules = $pdo->query('
    SELECT s.*, p.name AS purok_name 
    FROM schedules s 
    JOIN puroks p ON p.purok_id = s.purok_id 
    WHERE s.is_active = 1
    ORDER BY s.day_of_week ASC, s.time_slot ASC
')->fetchAll();

$puroks = getAllPuroks();
$days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

$pageTitle = 'Collection Schedule';
$extraCss = [asset('css/purok-officer/collection-schedule.css')];
$extraJs  = [asset('js/purok-officer/collection-schedule.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Collection Schedule</h1>
    <p>View the waste collection schedule for all puroks.</p>
</div>

<!-- Filter Bar -->
<div class="filter-bar">
    <div class="filter-group">
        <label>Search</label>
        <input type="text" id="searchInput" placeholder="Search waste type or notes...">
    </div>
    <div class="filter-group">
        <label>Purok</label>
        <select id="filterPurok">
            <option value="">All Puroks</option>
            <?php foreach ($puroks as $p): ?>
                <option value="<?= (int)$p['purok_id'] ?>"><?= e($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-group">
        <label>Day</label>
        <select id="filterDay">
            <option value="">All Days</option>
            <?php foreach ($days as $i => $d): ?>
                <option value="<?= $i ?>"><?= $d ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn-outline btn-sm" onclick="resetFilters()">Reset Filters</button>
</div>

<!-- Schedules Grid -->
<?php if (empty($schedules)): ?>
    <div class="empty-state">
        <span>📅</span>
        <h3>No schedules found</h3>
        <p>The barangay has not published any collection schedules yet.</p>
    </div>
<?php else: ?>
    <div class="schedule-grid" id="scheduleGrid">
        <?php foreach ($schedules as $s): ?>
            <div class="sched-card" 
                 data-purok="<?= (int)$s['purok_id'] ?>" 
                 data-day="<?= (int)$s['day_of_week'] ?>"
                 data-search="<?= e(strtolower($s['waste_type'] . ' ' . $s['notes'] . ' ' . $s['purok_name'])) ?>">
                <div class="sched-header">
                    <span class="purok-badge"><?= e($s['purok_name']) ?></span>
                    <span class="day-badge"><?= $days[$s['day_of_week']] ?></span>
                </div>
                <div class="sched-body">
                    <div class="sched-time">⏰ <?= e($s['time_slot']) ?></div>
                    <div class="sched-type">🗑️ <?= e($s['waste_type']) ?></div>
                    <?php if ($s['notes']): ?>
                        <div class="sched-note"><?= e($s['notes']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div id="noResults" style="display:none; text-align:center; padding: 3rem; color: var(--gray-500);">
        <h3>No schedules match your filters</h3>
        <p>Try changing your search or filters.</p>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>