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

// Security: Ensure report is in the officer's assigned purok
if (!$report || (int)$report['purok_id'] !== (int)currentUser()['purok_id']) {
    http_response_code(403); 
    exit('Access Denied: This report is not in your assigned purok.');
}

$attachments = getReportAttachments($id);
$history = getReportHistory($id);
$error = null;

// Get verifying officer info if already verified
$verifierName = null;
if ($report['verified_by']) {
    $verifier = getUserById((int)$report['verified_by']);
    if ($verifier) $verifierName = $verifier['first_name'] . ' ' . $verifier['last_name'];
}

// Handle Verification Action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    
    if (!in_array($action, ['verified', 'invalid'], true)) {
        $error = 'Invalid action.';
    } elseif ($action === 'invalid' && $reason === '') {
        $error = 'A reason is required when marking as Not Verified.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $oldStatus = $report['status'];
            
            // 1. Update Status
            $pdo->prepare('UPDATE waste_reports SET status=?, verified_by=?, verified_at=NOW(), po_verified_at=NOW() WHERE report_id=?')
                ->execute([$action, currentUserId(), $id]);
            
            // 2. Record History
            recordStatusChange('report', $id, $oldStatus, $action, currentUserId(), $reason ?: null);
            
            // 3. Notify Resident
            $notifMsg = $action === 'verified' 
                ? "Your report {$report['reference_no']} has been verified by your Purok Officer and forwarded to the waste management staff for further processing."
                : "Your report {$report['reference_no']} was reviewed but could not be verified. Reason: $reason";
            
            notifyUser((int)$report['reporter_id'], 'Report Status Update', $notifMsg, NOTIF_STATUS, "/pages/resident/report-details.php?id=$id");

            // 4. Notify Staff (Only if verified)
            if ($action === 'verified') {
                $staffUsers = $pdo->query('SELECT u.user_id FROM users u JOIN roles r ON r.role_id=u.role_id WHERE r.role_key IN ("staff") AND u.is_active=1')->fetchAll();
                foreach ($staffUsers as $su) {
                    notifyUser((int)$su['user_id'], 'Verified Report Ready',
                        "Report {$report['reference_no']} has been verified by the Purok Officer and is ready for assignment.",
                        NOTIF_VERIFICATION, "/pages/staff/manage-reports.php");
                }
            }

            $pdo->commit();
            flash('success', 'Report status updated successfully.');
            redirect('/pages/purok-officer/verify-reports.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = 'Update failed: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Report Details';
$extraCss = [asset('css/purok-officer/report-details.css')];
$extraJs  = [asset('js/purok-officer/report-details.js')];
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <div>
        <a href="<?= url('pages/purok-officer/verify-reports.php') ?>" class="back-link">← Back to Verify Reports</a>
        <h1>Review Report</h1>
    </div>
    <span class="badge-large <?= statusBadgeClass($report['status']) ?>">
        <?= e(statusLabel($report['status'])) ?>
    </span>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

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

        <!-- Verification Action Card -->
        <?php if (in_array($report['status'], ['submitted', 'pending_review', 'needs_clarification']) && empty($report['po_verified_at'])): ?>
            <div class="action-card">
                <h3>Verification Action</h3>
                <form method="post">
                    <?= csrfField() ?>
                    <div class="form-group">
                        <label>Select Action</label>
                        <select name="action" id="verifyActionSelect" required>
                            <option value="verified">✅ Verify (Valid Concern)</option>
                            <option value="invalid">❌ Not Verified (Invalid)</option>
                        </select>
                    </div>
                    <div class="form-group" id="reasonGroup" style="display:none;">
                        <label>Reason for Not Verifying *</label>
                        <textarea name="reason" rows="3" placeholder="Explain why this report is invalid..."></textarea>
                    </div>
                    <button type="submit" class="btn-primary btn-block">Submit Action</button>
                </form>
            </div>
        <?php else: ?>
            <!-- Show Verification Info if already verified -->
            <div class="verification-card">
                <h3>Verification Status</h3>
                <div class="verified-badge">
                    <span class="icon">✅</span>
                    <div>
                        <strong>Report Verified</strong>
                        <p>By <?= e($verifierName ?? 'Purok Officer') ?> on <?= e(formatDate($report['po_verified_at'])) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>