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
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $purok = (int)($_POST['purok_id'] ?? 0);
    $day = (int)($_POST['day_of_week'] ?? 0);
    $slot = trim($_POST['time_slot'] ?? '');
    $waste = trim($_POST['waste_type'] ?? '');
    if ($purok < 1 || $slot === '' || $waste === '') {
        $error = 'Please fill in all required fields.';
    } else {
        $pdo->prepare('INSERT INTO schedules (purok_id, day_of_week, time_slot, waste_type, notes, created_by) VALUES (?,?,?,?,?,?)')
            ->execute([$purok, $day, $slot, $waste, trim($_POST['notes'] ?? ''), currentUserId()]);
        flash('success', 'Schedule created.');
        redirect('/pages/staff/schedules.php');
    }
}

$puroks = getAllPuroks();
$rows = $pdo->query('
    SELECT s.*, p.name AS purok_name FROM schedules s
    JOIN puroks p ON p.purok_id=s.purok_id
    WHERE s.is_active=1 ORDER BY s.day_of_week, s.time_slot
')->fetchAll();
$days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];

$pageTitle = 'Schedules';
$extraCss = [asset('css/staff/schedules.css')];
$extraJs  = [asset('js/staff/schedules.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Collection Schedules</h1></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>

<form method="post" class="form-card">
    <?= csrfField() ?>
    <h2>Add Schedule</h2>
    <div class="form-row">
        <div class="form-group"><label>Purok</label>
            <select name="purok_id" required>
                <option value="">— Select —</option>
                <?php foreach ($puroks as $p): ?><option value="<?= (int)$p['purok_id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
            </select></div>
        <div class="form-group"><label>Day</label>
            <select name="day_of_week">
                <?php foreach ($days as $i=>$d): ?><option value="<?= $i ?>"><?= $d ?></option><?php endforeach; ?>
            </select></div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Time Slot</label><input type="text" name="time_slot" placeholder="e.g. 6:00 AM – 8:00 AM" required></div>
        <div class="form-group"><label>Waste Type</label><input type="text" name="waste_type" placeholder="e.g. Biodegradable" required></div>
    </div>
    <div class="form-group"><label>Notes</label><input type="text" name="notes"></div>
    <button type="submit" class="btn-primary">Add Schedule</button>
</form>

<h2 style="margin-top:2rem">Active Schedules</h2>
<?php if (empty($rows)): ?><p class="empty">No schedules yet.</p>
<?php else: ?>
<table class="table">
<thead><tr><th>Purok</th><th>Day</th><th>Time</th><th>Waste Type</th><th>Notes</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
    <tr>
        <td><?= e($r['purok_name']) ?></td>
        <td><?= $days[(int)$r['day_of_week']] ?></td>
        <td><?= e($r['time_slot']) ?></td>
        <td><?= e($r['waste_type']) ?></td>
        <td><?= e($r['notes']) ?></td>
    </tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>