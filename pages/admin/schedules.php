<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_ADMIN);

$pdo = db();
$error = null;
$success = null;

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $op = $_POST['op'] ?? '';

    if ($op === 'create' || $op === 'update') {
        $purok = (int)($_POST['purok_id'] ?? 0);
        $day = (int)($_POST['day_of_week'] ?? 0);
        $slot = trim($_POST['time_slot'] ?? '');
        $waste = trim($_POST['waste_type'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($purok < 1 || $slot === '' || $waste === '') {
            $error = 'Please fill in all required fields properly.';
        } else {
            if ($op === 'create') {
                $pdo->prepare('INSERT INTO schedules (purok_id, day_of_week, time_slot, waste_type, notes, created_by) VALUES (?,?,?,?,?,?)')
                    ->execute([$purok, $day, $slot, $waste, $notes, currentUserId()]);
                logAudit(currentUserId(), 'CREATE_SCHEDULE', 'schedule', $pdo->lastInsertId(), "Created schedule for Purok $purok");
                $success = 'Schedule created successfully.';
            } else {
                $id = (int)($_POST['schedule_id'] ?? 0);
                $pdo->prepare('UPDATE schedules SET purok_id=?, day_of_week=?, time_slot=?, waste_type=?, notes=? WHERE schedule_id=?')
                    ->execute([$purok, $day, $slot, $waste, $notes, $id]);
                logAudit(currentUserId(), 'UPDATE_SCHEDULE', 'schedule', $id, 'Updated schedule');
                $success = 'Schedule updated successfully.';
            }
        }
    } elseif ($op === 'delete') {
        $id = (int)($_POST['schedule_id'] ?? 0);
        $pdo->prepare('DELETE FROM schedules WHERE schedule_id=?')->execute([$id]);
        logAudit(currentUserId(), 'DELETE_SCHEDULE', 'schedule', $id, 'Deleted schedule');
        $success = 'Schedule deleted successfully.';
    }
}

// Fetch Data
$schedules = $pdo->query('
    SELECT s.*, p.name AS purok_name 
    FROM schedules s 
    JOIN puroks p ON p.purok_id = s.purok_id 
    WHERE s.is_active = 1 
    ORDER BY s.day_of_week ASC, s.time_slot ASC
')->fetchAll();

$puroks = getAllPuroks();
$days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

// Group schedules by Day for the UI
$groupedSchedules = [];
foreach ($schedules as $s) {
    $groupedSchedules[$s['day_of_week']][] = $s;
}

$pageTitle = 'Schedules Management';
$extraCss = [asset('css/admin/schedules.css')];
$extraJs  = [asset('js/admin/schedules.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Collection Schedules</h1>
    <p>Manage the weekly waste collection schedule for all puroks.</p>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="schedule-layout">
    <!-- Sidebar Form -->
    <div class="schedule-sidebar">
        <div class="form-card" id="formCard">
            <h2 id="formTitle">Add New Schedule</h2>
            <form method="post" id="scheduleForm">
                <?= csrfField() ?>
                <input type="hidden" name="op" id="formOp" value="create">
                <input type="hidden" name="schedule_id" id="formId" value="">

                <div class="form-group">
                    <label>Purok</label>
                    <select name="purok_id" id="formPurok" required>
                        <option value="">— Select Purok —</option>
                        <?php foreach ($puroks as $p): ?>
                            <option value="<?= (int)$p['purok_id'] ?>"><?= e($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Day of the Week</label>
                    <select name="day_of_week" id="formDay" required>
                        <?php foreach ($days as $i => $d): ?>
                            <option value="<?= $i ?>"><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Time Slot</label>
                    <input type="text" name="time_slot" id="formTime" required placeholder="e.g., 6:00 AM - 8:00 AM">
                </div>

                <div class="form-group">
                    <label>Waste Type</label>
                    <input type="text" name="waste_type" id="formWaste" required placeholder="e.g., Biodegradable">
                </div>

                <div class="form-group">
                    <label>Notes (Optional)</label>
                    <textarea name="notes" id="formNotes" rows="2" placeholder="e.g., Bring to main road"></textarea>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-outline" onclick="resetForm()" id="cancelBtn" style="display:none;">Cancel</button>
                    <button type="submit" class="btn-primary" id="submitBtn">Add Schedule</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Schedule Grid -->
    <div class="schedule-main">
        <?php if (empty($schedules)): ?>
            <div class="empty-state">
                <span>📅</span>
                <h3>No schedules configured</h3>
                <p>Use the form to add your first collection schedule.</p>
            </div>
        <?php else: ?>
            <div class="days-grid">
                <?php foreach ($days as $dayIndex => $dayName): ?>
                    <?php if (isset($groupedSchedules[$dayIndex])): ?>
                        <div class="day-column">
                            <h3 class="day-header"><?= $dayName ?></h3>
                            <div class="day-schedules">
                                <?php foreach ($groupedSchedules[$dayIndex] as $s): ?>
                                    <div class="schedule-card">
                                        <div class="sched-header">
                                            <span class="purok-badge"><?= e($s['purok_name']) ?></span>
                                            <div class="action-buttons">
                                                <button type="button" class="btn-icon" onclick='editSchedule(<?= json_encode($s) ?>)' title="Edit">✏️</button>
                                                <form method="post" style="display:inline" onsubmit="return confirm('Delete this schedule?');">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="op" value="delete">
                                                    <input type="hidden" name="schedule_id" value="<?= (int)$s['schedule_id'] ?>">
                                                    <button type="submit" class="btn-icon text-danger" title="Delete">🗑️</button>
                                                </form>
                                            </div>
                                        </div>
                                        <div class="sched-body">
                                            <div class="sched-time">⏰ <?= e($s['time_slot']) ?></div>
                                            <div class="sched-type">🗑️ <?= e($s['waste_type']) ?></div>
                                            <?php if ($s['notes']): ?>
                                                <div class="sched-notes"><?= e($s['notes']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>