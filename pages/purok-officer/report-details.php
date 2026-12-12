<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_PUROK_OFFICER);

$id = (int)($_GET['id'] ?? 0);
$report = getReportById($id);
if (!$report || (int)$report['purok_id'] !== (int)currentUser()['purok_id']) {
    http_response_code(403); exit('Not allowed.');
}
$attachments = getReportAttachments($id);
$history = getReportHistory($id);
$error = null;
$allowedActions = ['verified','needs_clarification','duplicate','invalid','outside_coverage','assigned'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    if (!in_array($action, $allowedActions, true)) {
        $error = 'Invalid action.';
    } elseif (in_array($action, ['needs_clarification','duplicate','invalid','outside_coverage']) && $reason === '') {
        $error = 'A reason is required for this action.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $oldStatus = $report['status'];
            $pdo->prepare('UPDATE waste_reports SET status=?, verified_by=?, verified_at=NOW() WHERE report_id=?')
                ->execute([$action, currentUserId(), $id]);
            recordStatusChange('report', $id, $oldStatus, $action, currentUserId(), $reason ?: null);
            logAudit(currentUserId(), AUDIT_VERIFY_REPORT, 'report', $id, "Status → $action");
            notifyUser((int)$report['reporter_id'], 'Report Status Update',
                "Your report {$report['reference_no']} is now: " . statusLabel($action) .
                ($reason ? " — $reason" : ""), NOTIF_STATUS,
                "/pages/resident/report-details.php?id=$id");
            $pdo->commit();
            flash('success', 'Report updated.');
            redirect('/pages/purok-officer/verify-reports.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = 'Update failed.';
        }
    }
}

$pageTitle = 'Report Details';
$extraCss = [asset('css/purok-officer/report-details.css')];
$extraJs  = [asset('js/purok-officer/report-details.js')];
include __DIR__ . '/../../includes/header.php';
?>
<a href="<?= url('pages/purok-officer/verify-reports.php') ?>" class="back-link">← Back</a>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<div class="detail-card">
    <div class="detail-head">
        <h1><?= e($report['category_name']) ?></h1>
        <span class="badge <?= statusBadgeClass($report['status']) ?>"><?= e(statusLabel($report['status'])) ?></span>
    </div>
    <p><strong>Ref:</strong> <code><?= e($report['reference_no']) ?></code></p>
    <p><strong>Reporter:</strong> <?= e($report['reporter_name']) ?> (<?= e($report['reporter_email']) ?>)</p>
    <p><strong>Location:</strong> <?= e($report['purok_name']) ?> · <?= e($report['street'] ?? '') ?> <?= e($report['landmark'] ?? '') ?></p>
    <p><strong>Description:</strong><br><?= nl2br(e($report['description'])) ?></p>
    <?php if ($attachments): ?>
        <h3>Photos</h3>
        <div class="attachment-grid">
        <?php foreach ($attachments as $a): ?>
            <a href="<?= asset('images/' . $a['file_path']) ?>" target="_blank">
                <img src="<?= asset('images/' . $a['file_path']) ?>" alt="">
            </a>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (in_array($report['status'], ['submitted','pending_review','needs_clarification'])): ?>
<div class="action-card">
    <h2>Verification Actions</h2>
    <form method="post">
        <?= csrfField() ?>
        <div class="form-group">
            <label>Action</label>
            <select name="action" required>
                <option value="verified">✅ Verify (valid concern)</option>
                <option value="needs_clarification">⚠️ Request Clarification</option>
                <option value="duplicate">🔁 Mark Duplicate</option>
                <option value="invalid">❌ Mark Invalid</option>
                <option value="outside_coverage">🚫 Outside Coverage</option>
            </select>
        </div>
        <div class="form-group">
            <label>Reason / Notes (required for non-verify actions)</label>
            <textarea name="reason" rows="3"></textarea>
        </div>
        <button type="submit" class="btn-primary">Submit Action</button>
    </form>
</div>
<?php endif; ?>

<div class="timeline-card">
    <h2>History</h2>
    <ol class="timeline">
        <?php foreach ($history as $h): ?>
            <li><strong><?= e(statusLabel($h['new_status'])) ?></strong>
                <small><?= e(formatDate($h['created_at'])) ?> · <?= e($h['actor_name']) ?></small>
                <?php if ($h['reason']): ?><p><?= e($h['reason']) ?></p><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>