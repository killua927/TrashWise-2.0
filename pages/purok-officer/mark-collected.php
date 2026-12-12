<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_PUROK_OFFICER);

$purok = currentUser()['purok_id'];
$id = (int)($_GET['id'] ?? 0);
$report = getReportById($id);
if (!$report || (int)$report['purok_id'] !== (int)$purok) {
    http_response_code(403); exit('Not allowed.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $notes = trim($_POST['notes'] ?? '');
    if (!in_array($report['status'], ['assigned','in_progress'], true)) {
        flash('error', 'Report is not in a collectible state.');
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE waste_reports SET status="completed", completed_at=NOW() WHERE report_id=?')
                ->execute([$id]);
            recordStatusChange('report', $id, $report['status'], 'completed', currentUserId(), $notes ?: 'Marked as collected by Purok Officer');
            logAudit(currentUserId(), AUDIT_COMPLETE, 'report', $id, 'Marked as completed');
            notifyUser((int)$report['reporter_id'], 'Report Completed',
                "Your report {$report['reference_no']} has been marked as completed.",
                NOTIF_COMPLETION, "/pages/resident/report-details.php?id=$id");
            $pdo->commit();
            flash('success', 'Marked as completed. Staff will verify.');
            redirect('/pages/purok-officer/dashboard.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('error', 'Could not complete.');
        }
    }
}

$pageTitle = 'Mark Collected';
$extraCss = [asset('css/purok-officer/mark-collected.css')];
$extraJs  = [asset('js/purok-officer/mark-collected.js')];
include __DIR__ . '/../../includes/header.php';
?>
<a href="<?= url('pages/purok-officer/report-details.php?id='.$id) ?>" class="back-link">← Back</a>
<div class="page-head"><h1>Mark Area as Collected</h1></div>
<form method="post" class="form-card">
    <?= csrfField() ?>
    <p><strong>Report:</strong> <?= e($report['reference_no']) ?> — <?= e($report['category_name']) ?></p>
    <p><strong>Location:</strong> <?= e($report['purok_name']) ?> · <?= e($report['street']) ?></p>
    <div class="form-group"><label>Notes / Action Taken</label>
        <textarea name="notes" rows="4" placeholder="Describe the action taken..."></textarea></div>
    <button type="submit" class="btn-primary">Mark Completed</button>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>