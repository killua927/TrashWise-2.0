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

if (!$report) { 
    http_response_code(404); 
    exit('Report not found.'); 
}

$attachments = getReportAttachments($id);
$history = getReportHistory($id);
$error = null;

// Get Purok Officer details
$officerName = null;
if ($report['verified_by']) {
    $officer = getUserById((int)$report['verified_by']);
    if ($officer) $officerName = $officer['first_name'] . ' ' . $officer['last_name'];
}

// Handle Staff Actions (Assign / Status Update / Response)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    
    if ($action === 'assign') {
        $assignee = (int)($_POST['assignee'] ?? 0);
        if ($assignee <= 0) { 
            $error = 'Select an assignee.'; 
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE waste_reports SET status="assigned", assigned_to=?, assigned_at=NOW() WHERE report_id=?')
                    ->execute([$assignee, $id]);
                recordStatusChange('report', $id, $report['status'], 'assigned', currentUserId(), "Assigned to staff");
                logAudit(currentUserId(), AUDIT_ASSIGN, 'report', $id, "Assigned to user $assignee");
                notifyUser((int)$report['reporter_id'], 'Report Assigned', "Your report {$report['reference_no']} has been assigned for action.", NOTIF_ASSIGNMENT, "/pages/resident/report-details.php?id=$id");
                notifyUser($assignee, 'New Assigned Report', "You have been assigned report {$report['reference_no']}.", NOTIF_ASSIGNMENT, "/pages/staff/report-details.php?id=$id");
                $pdo->commit();
                flash('success', 'Report assigned successfully.');
                redirect('/pages/staff/report-details.php?id='.$id);
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Assignment failed.';
            }
        }
    } elseif ($action === 'status') {
        $newStatus = $_POST['new_status'] ?? '';
        if (!isset(REPORT_STATUSES[$newStatus])) { 
            $error = 'Invalid status.'; 
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                // 1. Update Status
                $pdo->prepare('UPDATE waste_reports SET status=? WHERE report_id=?')->execute([$newStatus, $id]);
                
                // 2. Record History & Response
                recordStatusChange('report', $id, $report['status'], $newStatus, currentUserId(), $reason ?: null);
                logAudit(currentUserId(), AUDIT_UPDATE_REPORT, 'report', $id, "Status → $newStatus");
                
                // 3. Notify Resident
                $notifMsg = "Your report {$report['reference_no']} has been reviewed by staff. New status: " . statusLabel($newStatus);
                if ($reason) $notifMsg .= " | Note: $reason";
                notifyUser((int)$report['reporter_id'], 'Report Update', $notifMsg, NOTIF_STATUS, "/pages/resident/report-details.php?id=$id");

                // 4. Notify Purok Officer (If assigned)
                if (!empty($report['verified_by'])) {
                    notifyUser((int)$report['verified_by'], 'Verified Report Update',
                        "The report you verified ({$report['reference_no']}) has been updated by staff. New status: " . statusLabel($newStatus),
                        NOTIF_STATUS, "/pages/purok-officer/report-details.php?id=$id");
                }

                $pdo->commit();
                flash('success', 'Status updated and notifications sent.');
                redirect('/pages/staff/report-details.php?id='.$id);
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Update failed: ' . $e->getMessage();
            }
        }
    }
}

// Get Staff List for Assignment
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

<div class="page-head">
    <div>
        <a href="<?= url('pages/staff/manage-reports.php') ?>" class="back-link">← Back to Manage Reports</a>
        <h1>Manage Report</h1>
    </div>
    <span class="badge-large <?= statusBadgeClass($report['status']) ?>">
        <?= e(statusLabel($report['status'])) ?>
    </span>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>

<div class="details-layout">
    <!-- Left Column: Report Info -->
    <div class="details-main">
        <div class="detail-card">
            <div class="card-header">
                <h2><?= e($report['category_name']) ?></h2>
                <code class="ref-no"><?= e($report['reference_no']) ?></code>
            </div>
            
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Reporter</span>
                    <span class="info-value"><?= e($report['reporter_name']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Date Submitted</span>
                    <span class="info-value"><?= e(formatDate($report['created_at'])) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Purok</span>
                    <span class="info-value"><?= e($report['purok_name']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Street / Landmark</span>
                    <span class="info-value"><?= e($report['street'] ?: '—') ?> <?= $report['landmark'] ? '· ' . e($report['landmark']) : '' ?></span>
                </div>
            </div>

            <div class="description-block">
                <h3>Description</h3>
                <p><?= nl2br(e($report['description'])) ?></p>
            </div>

            <?php if ($attachments): ?>
                <div class="attachments-block">
                    <h3>Evidence Photos</h3>
                    <div class="attachment-grid">
                        <?php foreach ($attachments as $a): ?>
                            <a href="<?= asset('images/' . $a['file_path']) ?>" target="_blank" class="attachment-img">
                                <img src="<?= asset('images/' . $a['file_path']) ?>" alt="Evidence">
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Status Timeline -->
        <div class="detail-card timeline-card">
            <h3>Activity Timeline</h3>
            <ol class="timeline">
                <?php foreach ($history as $h): ?>
                    <li class="timeline-item">
                        <div class="timeline-dot"></div>
                        <div class="timeline-content">
                            <div class="tl-header">
                                <strong><?= e(statusLabel($h['new_status'])) ?></strong>
                                <span class="tl-date"><?= e(formatDate($h['created_at'])) ?></span>
                            </div>
                            <span class="tl-actor">By <?= e($h['actor_name']) ?></span>
                            <?php if ($h['reason']): ?>
                                <p class="tl-note"><?= e($h['reason']) ?></p>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>

    <!-- Right Column: Map & Actions -->
    <div class="details-sidebar">
        <!-- Map Card -->
        <div class="map-card">
            <h3>Reported Location</h3>
            <?php if (!empty($report['map_link'])): ?>
                <div class="map-preview">
                    <a href="<?= e($report['map_link']) ?>" target="_blank" class="btn-primary btn-block" style="margin-bottom: 1rem;">
                        📍 View on Google Maps
                    </a>
                </div>
            <?php else: ?>
                <div class="no-map">
                    <span>🗺️</span>
                    <p>No map location was provided for this report.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Verification Card -->
        <?php if (!empty($report['po_verified_at'])): ?>
        <div class="verification-card">
            <h3>Verification Status</h3>
            <div class="verified-badge">
                <span class="icon">✅</span>
                <div>
                    <strong>Verified by Purok Officer</strong>
                    <p><?= e($officerName ?? 'Purok Officer') ?> on <?= e(formatDate($report['po_verified_at'])) ?></p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Assignment Card -->
        <div class="action-card">
            <h3>Assign to Staff</h3>
            <form method="post"><?= csrfField() ?>
                <input type="hidden" name="action" value="assign">
                <div class="form-group">
                    <label>Assignee</label>
                    <select name="assignee" required>
                        <option value="">— Select Staff —</option>
                        <?php foreach ($staffList as $s): ?>
                            <option value="<?= (int)$s['user_id'] ?>" <?= $report['assigned_to'] == $s['user_id'] ? 'selected' : '' ?>>
                                <?= e($s['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn-primary btn-block" type="submit">Assign Report</button>
            </form>
        </div>

        <!-- Change Status Card -->
        <div class="action-card">
            <h3>Update Status & Response</h3>
            <form method="post"><?= csrfField() ?>
                <input type="hidden" name="action" value="status">
                <div class="form-group">
                    <label>New Status</label>
                    <select name="new_status" required>
                        <?php foreach (REPORT_STATUSES as $k=>$v): ?>
                            <option value="<?= $k ?>" <?= $report['status']===$k?'selected':'' ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Staff Response / Note</label>
                    <textarea name="reason" rows="3" placeholder="e.g., Scheduled for pickup tomorrow..."></textarea>
                </div>
                <button class="btn-primary btn-block" type="submit">Update & Notify</button>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>