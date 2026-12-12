<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

startSecureSession();
requireRole(ROLE_RESIDENT);

$id = (int)($_GET['id'] ?? 0);
$report = getReportById($id);
if (!$report || (int)$report['reporter_id'] !== currentUserId()) {
    http_response_code(404); exit('Not found');
}
// Only allow editing while in editable statuses
$editable = in_array($report['status'], ['submitted','pending_review','needs_clarification'], true);
if (!$editable) {
    flash('error', 'This report can no longer be edited.');
    redirect('/pages/resident/report-details.php?id=' . $id);
}
$puroks = getAllPuroks();
$categories = getCategories('report');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $catId   = (int)($_POST['category_id'] ?? 0);
    $purokId = (int)($_POST['purok_id'] ?? 0);
    $desc    = trim($_POST['description'] ?? '');
    if ($catId <= 0 || $purokId <= 0 || mb_strlen($desc) < 10) {
        $error = 'Please fill in all required fields properly.';
    } else {
        $pdo = db();
        $pdo->prepare('
            UPDATE waste_reports SET category_id=?, purok_id=?, street=?, landmark=?, description=?
            WHERE report_id=? AND reporter_id=?
        ')->execute([
            $catId, $purokId, trim($_POST['street'] ?? '') ?: null, trim($_POST['landmark'] ?? '') ?: null,
            $desc, $id, currentUserId()
        ]);
        logAudit(currentUserId(), AUDIT_UPDATE_REPORT, 'report', $id, 'Resident edited report');
        flash('success', 'Report updated.');
        redirect('/pages/resident/report-details.php?id=' . $id);
    }
}

$pageTitle = 'Edit Report';
$extraCss = [asset('css/resident/edit-report.css')];
$extraJs  = [asset('js/resident/edit-report.js')];
include __DIR__ . '/../../includes/header.php';
?>
<a href="<?= url('pages/resident/report-details.php?id='.$id) ?>" class="back-link">← Back</a>
<div class="page-head"><h1>Edit Report <?= e($report['reference_no']) ?></h1></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-card">
    <?= csrfField() ?>
    <div class="form-group"><label>Category *</label>
        <select name="category_id" required>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['category_id'] ?>" <?= $report['category_id'] == $c['category_id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group"><label>Purok *</label>
        <select name="purok_id" required>
            <?php foreach ($puroks as $p): ?>
                <option value="<?= (int)$p['purok_id'] ?>" <?= $report['purok_id'] == $p['purok_id'] ? 'selected' : '' ?>>
                    <?= e($p['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Street</label>
            <input type="text" name="street" value="<?= e($report['street']) ?>"></div>
        <div class="form-group"><label>Landmark</label>
            <input type="text" name="landmark" value="<?= e($report['landmark']) ?>"></div>
    </div>
    <div class="form-group"><label>Description *</label>
        <textarea name="description" rows="5" required><?= e($report['description']) ?></textarea></div>
    <button type="submit" class="btn-primary">Save Changes</button>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>