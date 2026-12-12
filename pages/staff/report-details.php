<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_STAFF);

$id = (int)($_GET['id'] ?? 0);
$report = getReportById($id);
if (!$report) { http_response_code(404); exit('Not found'); }
$attachments = getReportAttachments($id);
$history = getReportHistory($id);
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    if ($action === 'assign') {
        $assignee = (int)($_POST['assignee'] ?? 0);
        if ($assignee <= 0) { $error = 'Select an assignee.'; }
        else {
            $pdo = db();
            $pdo->prepare('UPDATE waste_reports SET status="assigned", assigned_to=?, assigned_at=NOW() WHERE report_id=?')
                ->execute([$assignee, $id]);
            recordStatusChange('report', $id, $report['status'], 'assigned', currentUserId(), "Assigned");
            logAudit(currentUserId(), AUDIT_ASSIGN, 'report', $id, "Assigned to user $assignee");
            notifyUser((int)$report['reporter_id'], 'Report Assigned',
                "Your report {$report['reference_no']} has been assigned for action.",
                NOTIF_ASSIGNMENT, "/pages/resident/report-details.php?id=$id");
            notifyUser($assignee, 'New Assigned Report',
                "You have been assigned report {$report['reference_no']}.",
                NOTIF_ASSIGNMENT, "/pages/staff/report-details.php?id=$id");
            flash('success', 'Assigned.');
            redirect('/pages/staff/manage-reports.php');
        }
    } elseif ($action === 'status') {
        $newStatus = $_POST['new_status'] ?? '';
        if (!isset(REPORT_STATUSES[$newStatus])) { $error = 'Invalid status.'; }
        else {
            db()->prepare('UPDATE waste_reports SET status=? WHERE report_id=?')->execute([$newStatus, $id]);
            recordStatusChange('report', $id, $report['status'], $newStatus, currentUserId(), $reason ?: null);
            logAudit(currentUserId(), AUDIT_UPDATE_REPORT, 'report', $id, "Status → $newStatus");
            notifyUser((int)$report['reporter_id'], 'Report Update',
                "Report {$report['reference_no']} is now: " . statusLabel($newStatus),
                NOTIF_STATUS, "/pages/resident/report-details.php?id=$id");
            flash('success', 'Status updated.');
            redirect('/pages/staff/report-details.php?id='.$id);
        }
    }
}

$staffList = db()->query('
    SELECT u.user_id, CONCAT(u.first_name," ",u.last_name) AS name
    FROM users u JOIN roles r ON r.role_id=u.role_id
    WHERE r.role_key="staff" AND u.is_active=1
')->fetchAll();

$pageTitle = 'Report Details';
$extraCss = [asset('css/staff/report-details.css')];
$extraJs  = [asset('js/staff/report-details.js')];
include __DIR__ . '/../../includes/header.php';
?>
<a href="<?= url('pages/staff/manage-reports.php') ?>" class="back-link">← Back</a>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>

<div class="detail-card">
    <div class="detail-head">
        <h1><?= e($report['category_name']) ?></h1>
        <span class="badge <?= statusBadgeClass($report['status']) ?>"><?= e(statusLabel($report['status'])) ?></span>
    </div>
    <p><strong>Ref:</strong> <code><?= e($report['reference_no']) ?></code></p>
    <p><strong>Reporter:</strong> <?= e($report['reporter_name']) ?> · <?= e($report['reporter_phone'] ?? '') ?></p>
    <p><strong>Location:</strong> <?= e($report['purok_name']) ?> · <?= e($report['street']) ?></p>
    <p><strong>Description:</strong><br><?= nl2br(e($report['description'])) ?></p>
    <?php if ($attachments): ?>
    <div class="attachment-grid">
        <?php foreach ($attachments as $a): ?>
            <a href="<?= asset('images/'.$a['file_path']) ?>" target="_blank"><img src="<?= asset('images/'.$a['file_path']) ?>" alt=""></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<div class="action-grid-2">
    <div class="action-card">
        <h2>Assign</h2>
        <form method="post"><?= csrfField() ?>
            <input type="hidden" name="action" value="assign">
            <div class="form-group"><label>Assignee</label>
                <select name="assignee" required>
                    <option value="">— Select Staff —</option>
                    <?php foreach ($staffList as $s): ?>
                        <option value="<?= (int)$s['user_id'] ?>"><?= e($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn-primary" type="submit">Assign</button>
        </form>
    </div>
    <div class="action-card">
        <h2>Change Status</h2>
        <form method="post"><?= csrfField() ?>
            <input type="hidden" name="action" value="status">
            <div class="form-group"><label>New Status</label>
                <select name="new_status" required>
                    <?php foreach (REPORT_STATUSES as $k=>$v): ?>
                        <option value="<?= $k ?>" <?= $report['status']===$k?'selected':'' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Reason</label><textarea name="reason" rows="2"></textarea></div>
            <button class="btn-primary" type="submit">Update</button>
        </form>
    </div>
</div>

<div class="timeline-card">
    <h2>Timeline</h2>
    <ol class="timeline">
    <?php foreach ($history as $h): ?>
        <li><strong><?= e(statusLabel($h['new_status'])) ?></strong>
            <small><?= e(formatDate($h['created_at'])) ?> · <?= e($h['actor_name']) ?></small>
            <?php if ($h['reason']): ?><p><?= e($h['reason']) ?></p><?php endif; ?></li>
    <?php endforeach; ?>
    </ol>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>