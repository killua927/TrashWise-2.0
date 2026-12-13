<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_PUROK_OFFICER);

$purokId = currentUser()['purok_id'];
$pdo = db();

// Handle Revert Verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'revert') {
    verifyCsrf();
    $reportId = (int)($_POST['report_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? 'Accidental verification reverted by Purok Officer.');
    
    // Verify ownership
    $check = $pdo->prepare('SELECT status FROM waste_reports WHERE report_id = ? AND purok_id = ?');
    $check->execute([$reportId, $purokId]);
    $target = $check->fetch();

    if ($target) {
        $pdo->beginTransaction();
        try {
            $oldStatus = $target['status'];
            // Revert to pending review and clear verification data
            $pdo->prepare('UPDATE waste_reports SET status="pending_review", verified_by=NULL, verified_at=NULL, po_verified_at=NULL WHERE report_id=?')
                ->execute([$reportId]);
            
            recordStatusChange('report', $reportId, $oldStatus, 'pending_review', currentUserId(), $reason);
            logAudit(currentUserId(), 'REVERT_VERIFICATION', 'report', $reportId, "Reverted verification");
            
            $pdo->commit();
            flash('success', 'Verification successfully reverted. The report is now pending review.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('error', 'Failed to revert verification.');
        }
    } else {
        flash('error', 'Report not found or unauthorized.');
    }
    redirect('/pages/purok-officer/verify-reports.php');
}

// Fetch Pending Reports
$stmt = $pdo->prepare('
    SELECT r.*, c.name AS category_name, CONCAT(u.first_name, " ", u.last_name) AS reporter_name
    FROM waste_reports r
    JOIN waste_categories c ON c.category_id = r.category_id
    JOIN users u ON u.user_id = r.reporter_id
    WHERE r.purok_id = ? AND r.status IN ("submitted", "pending_review", "needs_clarification")
    ORDER BY r.created_at ASC
');
$stmt->execute([$purokId]);
$pendingReports = $stmt->fetchAll();

// Fetch Verified History
$stmt = $pdo->prepare('
    SELECT r.*, c.name AS category_name, CONCAT(u.first_name, " ", u.last_name) AS reporter_name
    FROM waste_reports r
    JOIN waste_categories c ON c.category_id = r.category_id
    JOIN users u ON u.user_id = r.reporter_id
    WHERE r.purok_id = ? AND r.po_verified_at IS NOT NULL
    ORDER BY r.po_verified_at DESC
');
$stmt->execute([$purokId]);
$historyReports = $stmt->fetchAll();

$pageTitle = 'Verify Reports';
$extraCss = [asset('css/purok-officer/verify-reports.css')];
$extraJs  = [asset('js/purok-officer/verify-reports.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Report Verification</h1>
    <p>Manage reports submitted in <?= e(currentUser()['purok_name']) ?>.</p>
</div>

<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>
<?php if ($s = flash('error')): ?><div class="alert alert-error"><?= e($s) ?></div><?php endif; ?>

<!-- Tabs -->
<div class="tabs-container">
    <button class="tab-btn active" onclick="switchTab('pending')">Pending Verification (<?= count($pendingReports) ?>)</button>
    <button class="tab-btn" onclick="switchTab('history')">Verification History (<?= count($historyReports) ?>)</button>
</div>

<!-- Pending Tab -->
<div id="tab-pending" class="tab-content active">
    <?php if (empty($pendingReports)): ?>
        <div class="empty-state">
            <span>✅</span>
            <h3>All caught up!</h3>
            <p>No pending reports in your purok.</p>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Ref / Category</th><th>Reporter</th><th>Location</th><th>Date</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pendingReports as $r): ?>
                        <tr>
                            <td><code><?= e($r['reference_no']) ?></code><br><strong><?= e($r['category_name']) ?></strong></td>
                            <td><?= e($r['reporter_name']) ?></td>
                            <td><?= e($r['street'] ?: $r['landmark'] ?: 'No address') ?></td>
                            <td><?= e(timeAgo($r['created_at'])) ?></td>
                            <td><a href="<?= url('pages/purok-officer/report-details.php?id=' . $r['report_id']) ?>" class="btn-primary btn-sm">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- History Tab -->
<div id="tab-history" class="tab-content" style="display:none;">
    <?php if (empty($historyReports)): ?>
        <div class="empty-state">
            <span>📜</span>
            <h3>No verification history</h3>
            <p>Reports you verify will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Ref / Category</th><th>Reporter</th><th>Date Verified</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($historyReports as $r): ?>
                        <tr>
                            <td><code><?= e($r['reference_no']) ?></code><br><strong><?= e($r['category_name']) ?></strong></td>
                            <td><?= e($r['reporter_name']) ?></td>
                            <td><?= e(formatDate($r['po_verified_at'])) ?></td>
                            <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span></td>
                            <td>
                                <a href="<?= url('pages/purok-officer/report-details.php?id=' . $r['report_id']) ?>" class="btn-outline btn-sm">View</a>
                                
                                <!-- Revert Action -->
                                <button class="btn-outline btn-sm text-danger" onclick="openRevertModal(<?= $r['report_id'] ?>, '<?= e($r['reference_no']) ?>')">Revert</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Revert Modal -->
<div id="revertModal" class="modal-overlay" style="display:none;">
    <div class="modal-content">
        <h2>Revert Verification</h2>
        <p>Are you sure you want to revert the verification for <strong id="revertRef"></strong>? This will move the report back to Pending Review.</p>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="op" value="revert">
            <input type="hidden" name="report_id" id="revertId">
            <div class="form-group">
                <label>Reason for Reverting *</label>
                <textarea name="reason" rows="3" required placeholder="e.g., Accidental click, wrong report verified..."></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-outline" onclick="closeRevertModal()">Cancel</button>
                <button type="submit" class="btn-primary" style="background:var(--red-500);">Revert Verification</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>