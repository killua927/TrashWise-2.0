<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_RESIDENT);

$puroks = getAllPuroks();
$categories = getCategories('report');
$uid = currentUserId();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $op = $_POST['op'] ?? '';

    if ($op === 'create' || $op === 'update') {
        $catId   = (int)($_POST['category_id'] ?? 0);
        $purokId = (int)($_POST['purok_id'] ?? 0);
        $street  = trim($_POST['street'] ?? '');
        $landmark= trim($_POST['landmark'] ?? '');
        $mapLink = trim($_POST['map_link'] ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $priority= in_array($_POST['priority'] ?? '', ['low','normal','high','urgent'], true) ? $_POST['priority'] : 'normal';

        if ($catId <= 0 || $purokId <= 0 || mb_strlen($desc) < 10) {
            $error = 'Please fill in all required fields properly.';
        } elseif ($mapLink !== '' && !filter_var($mapLink, FILTER_VALIDATE_URL)) {
            $error = 'Please enter a valid Google Maps URL.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                if ($op === 'create') {
                    $ref = generateReference('WR');
                    $stmt = $pdo->prepare('
                        INSERT INTO waste_reports (reference_no, reporter_id, category_id, purok_id, street, landmark, map_link, description, status, priority)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, "submitted", ?)
                    ');
                    $stmt->execute([$ref, $uid, $catId, $purokId, $street ?: null, $landmark ?: null, $mapLink ?: null, $desc, $priority]);
                    $reportId = (int)$pdo->lastInsertId();
                    recordStatusChange('report', $reportId, null, 'submitted', $uid, 'Report submitted');
                    notifyUser($uid, 'Report Received', "Your report $ref has been received.", NOTIF_SUBMISSION, "/pages/resident/my-reports.php");
                    
                    $officers = $pdo->prepare('SELECT u.user_id FROM users u JOIN roles r ON r.role_id=u.role_id WHERE r.role_key="purok_officer" AND u.purok_id=? AND u.is_active=1');
                    $officers->execute([$purokId]);
                    foreach ($officers->fetchAll() as $o) {
                        notifyUser((int)$o['user_id'], 'New Report in Your Purok', "Report $ref was submitted in your purok.", NOTIF_SUBMISSION, "/pages/purok-officer/report-details.php?id=$reportId");
                    }
                } else {
                    $reportId = (int)($_POST['report_id'] ?? 0);
                    // Verify ownership and that it hasn't been verified yet
                    $check = $pdo->prepare('SELECT status, po_verified_at FROM waste_reports WHERE report_id = ? AND reporter_id = ?');
                    $check->execute([$reportId, $uid]);
                    $target = $check->fetch();
                    if (!$target || !empty($target['po_verified_at'])) {
                        throw new Exception("Cannot edit this report.");
                    }
                    $pdo->prepare('UPDATE waste_reports SET category_id=?, purok_id=?, street=?, landmark=?, map_link=?, description=?, priority=? WHERE report_id=?')
                        ->execute([$catId, $purokId, $street ?: null, $landmark ?: null, $mapLink ?: null, $desc, $priority, $reportId]);
                    logAudit($uid, AUDIT_UPDATE_REPORT, 'report', $reportId, 'Resident edited report');
                }

                // Handle Photo Upload
                if (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $path = saveUploadedImage($_FILES['photo'], 'reports');
                    if ($path) {
                        $pdo->prepare('INSERT INTO report_attachments (report_id, file_path, file_type, file_size) VALUES (?,?,?,?)')
                            ->execute([$reportId, $path, $_FILES['photo']['type'], $_FILES['photo']['size']]);
                    }
                }

                $pdo->commit();
                flash('success', $op === 'create' ? "Report submitted. Ref: $ref" : "Report updated.");
                redirect('/pages/resident/my-reports.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = $e->getMessage() ?: 'Something went wrong. Please try again.';
            }
        }
    } elseif ($op === 'delete') {
        $reportId = (int)($_POST['report_id'] ?? 0);
        $pdo = db();
        $check = $pdo->prepare('SELECT status, po_verified_at FROM waste_reports WHERE report_id = ? AND reporter_id = ?');
        $check->execute([$reportId, $uid]);
        $target = $check->fetch();
        if ($target && empty($target['po_verified_at'])) {
            $pdo->prepare('DELETE FROM waste_reports WHERE report_id = ?')->execute([$reportId]);
            flash('success', 'Report deleted.');
        } else {
            flash('error', 'Cannot delete verified reports.');
        }
        redirect('/pages/resident/my-reports.php');
    }
}

// Fetch reports with attachments
$stmt = db()->prepare('
    SELECT r.*, c.name AS category_name, p.name AS purok_name 
    FROM waste_reports r 
    JOIN waste_categories c ON c.category_id = r.category_id 
    JOIN puroks p ON p.purok_id = r.purok_id 
    WHERE r.reporter_id = ? 
    ORDER BY r.created_at DESC
');
$stmt->execute([$uid]);
$reports = $stmt->fetchAll();

$pageTitle = 'My Reports';
$extraCss = [asset('css/resident/my-reports.css')];
$extraJs  = [asset('js/resident/my-reports.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My Reports</h1>
    <p>View and manage your submitted waste reports.</p>
    <button class="btn-primary" onclick="openModal('create')">+ New Report</button>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>
<?php if ($s = flash('error')): ?><div class="alert alert-error"><?= e($s) ?></div><?php endif; ?>

<?php if (empty($reports)): ?>
    <div class="empty-state">
        <span>📝</span>
        <h3>No reports yet</h3>
        <p>Click "New Report" to submit your first waste concern.</p>
    </div>
<?php else: ?>
    <div class="reports-grid">
        <?php foreach ($reports as $r): ?>
            <div class="report-card">
                <div class="rc-header">
                    <span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e(statusLabel($r['status'])) ?></span>
                    <small><?= e(timeAgo($r['created_at'])) ?></small>
                </div>
                <h3><?= e($r['category_name']) ?></h3>
                <p class="rc-loc">📍 <?= e($r['purok_name']) ?> <?= $r['street'] ? '· ' . e($r['street']) : '' ?></p>
                <p class="rc-desc"><?= e(mb_strimwidth($r['description'], 0, 100, '...')) ?></p>
                <div class="rc-footer">
                    <a href="<?= url('pages/resident/report-details.php?id=' . $r['report_id']) ?>" class="btn-outline btn-sm" style="flex:1;">Details</a>
                    
                    <?php if (empty($r['po_verified_at']) && in_array($r['status'], ['submitted', 'pending_review', 'needs_clarification'])): ?>
                        <!-- Edit button triggers the same modal, passing data via JS -->
                        <button class="btn-icon" onclick='openModal("edit", <?= json_encode($r) ?>)' title="Edit">✏️</button>
                        <form method="post" style="display:inline" onsubmit="return confirm('Delete this report?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="op" value="delete">
                            <input type="hidden" name="report_id" value="<?= (int)$r['report_id'] ?>">
                            <button type="submit" class="btn-icon text-danger" title="Delete">🗑️</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Unified Modal for Create/Edit -->
<div id="reportModal" class="modal-overlay" style="display:none;">
    <div class="modal-content">
        <h2 id="modalTitle">Submit New Report</h2>
        <form method="post" enctype="multipart/form-data" id="reportForm">
            <?= csrfField() ?>
            <input type="hidden" name="op" id="formOp" value="create">
            <input type="hidden" name="report_id" id="formId" value="">
            
            <div class="form-row">
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" id="formCategory" required>
                        <option value="">— Select —</option>
                        <?php foreach ($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Priority</label>
                    <select name="priority" id="formPriority">
                        <option value="low">Low</option><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Purok *</label>
                    <select name="purok_id" id="formPurok" required>
                        <option value="">— Select —</option>
                        <?php foreach ($puroks as $p): ?><option value="<?= (int)$p['purok_id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Street</label>
                    <input type="text" name="street" id="formStreet" placeholder="e.g. Mabini St.">
                </div>
            </div>

            <div class="form-group">
                <label>Landmark</label>
                <input type="text" name="landmark" id="formLandmark" placeholder="Near chapel, etc.">
            </div>

            <div class="form-group">
                <label>Google Maps Link (Optional)</label>
                <input type="url" name="map_link" id="formMap" placeholder="https://maps.app.goo.gl/...">
            </div>

            <div class="form-group">
                <label>Description *</label>
                <textarea name="description" id="formDesc" rows="3" required placeholder="Describe the waste concern..."></textarea>
            </div>

            <div class="form-group">
                <label>Photo Evidence (Optional)</label>
                <input type="file" name="photo" accept="image/*">
                <small id="currentPhotoText" style="display:none; color:var(--green-600); margin-top:0.5rem; font-weight:600;"></small>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-primary" id="formSubmitBtn">Submit Report</button>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>