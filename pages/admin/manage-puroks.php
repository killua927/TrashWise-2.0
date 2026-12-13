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

    if ($op === 'toggle') {
        $id = (int)($_POST['purok_id'] ?? 0);
        $pdo->prepare('UPDATE puroks SET is_active = NOT is_active WHERE purok_id=?')->execute([$id]);
        logAudit(currentUserId(), 'UPDATE_PUROK', 'purok', $id, 'Toggled purok status');
        $success = 'Purok status updated.';
    } elseif ($op === 'update_map') {
        $id = (int)($_POST['purok_id'] ?? 0);
        $link = trim($_POST['map_link'] ?? '');
        $pdo->prepare('UPDATE puroks SET map_link=? WHERE purok_id=?')->execute([$link, $id]);
        logAudit(currentUserId(), 'UPDATE_PUROK', 'purok', $id, 'Updated map link');
        $success = 'Map link updated successfully.';
    }
}

// Fetch Puroks with Counts
$puroks = $pdo->query('
    SELECT p.*, 
           (SELECT COUNT(*) FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.purok_id=p.purok_id AND r.role_key="purok_officer" AND u.is_active=1) AS officer_count,
           (SELECT COUNT(*) FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.purok_id=p.purok_id AND r.role_key="resident" AND u.is_active=1) AS resident_count,
           (SELECT COUNT(*) FROM waste_reports wr WHERE wr.purok_id=p.purok_id AND wr.status NOT IN ("completed","resolved","invalid","duplicate")) AS active_reports
    FROM puroks p
    ORDER BY p.purok_id ASC
')->fetchAll();

$pageTitle = 'Puroks Management';
$extraCss = [asset('css/admin/manage-puroks.css')];
$extraJs  = [asset('js/admin/manage-puroks.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Puroks Management</h1>
    <p>Manage the 18 puroks of <?= e(BARANGAY_NAME) ?> and view their assigned personnel.</p>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<!-- Main Grid -->
<div id="mainPurokView">
    <div class="purok-grid">
        <?php foreach ($puroks as $p): ?>
        <div class="purok-card <?= $p['is_active'] ? '' : 'inactive' ?>">
            <div class="purok-header">
                <h3><?= e($p['name']) ?></h3>
                <span class="badge <?= $p['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                    <?= $p['is_active'] ? 'Active' : 'Inactive' ?>
                </span>
            </div>
            
            <div class="purok-stats">
                <div class="p-stat">
                    <span class="p-label">Residents</span>
                    <span class="p-val"><?= $p['resident_count'] ?></span>
                </div>
                <div class="p-stat">
                    <span class="p-label">Officers</span>
                    <span class="p-val"><?= $p['officer_count'] ?></span>
                </div>
                <div class="p-stat">
                    <span class="p-label">Reports</span>
                    <span class="p-val text-danger"><?= $p['active_reports'] ?></span>
                </div>
            </div>

            <div class="purok-actions">
                <button class="btn-primary btn-sm" onclick="viewPurokDetails(<?= htmlspecialchars(json_encode($p)) ?>)">Manage Details</button>
                <form method="post" style="display:inline;">
                    <?= csrfField() ?>
                    <input type="hidden" name="op" value="toggle">
                    <input type="hidden" name="purok_id" value="<?= (int)$p['purok_id'] ?>">
                    <button type="submit" class="btn-outline btn-sm"><?= $p['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Detail View (Hidden by default) -->
<div id="purokDetailView" style="display: none;">
    <button class="back-link" onclick="closePurokDetails()">← Back to All Puroks</button>
    
    <div class="detail-layout">
        <!-- Left Side: Info & Map -->
        <div class="detail-sidebar">
            <div class="detail-card">
                <h2 id="dt_purok_name"></h2>
                <span id="dt_purok_status" class="badge"></span>
                
                <hr style="margin: 1.5rem 0; border: 0; border-top: 1px solid var(--gray-200);">
                
                <h3>Google Maps Location</h3>
                <div id="dt_map_container">
                    <p class="text-muted" id="dt_no_map">No map link provided yet.</p>
                    <a href="#" id="dt_map_link" class="btn-primary" target="_blank" style="display:none; margin-bottom: 1rem;">📍 Click to View Map</a>
                    
                    <form method="post" style="margin-top: 1rem;">
                        <?= csrfField() ?>
                        <input type="hidden" name="op" value="update_map">
                        <input type="hidden" name="purok_id" id="dt_purok_id_input">
                        <div class="form-group">
                            <label>Update Map Link (URL)</label>
                            <input type="url" name="map_link" id="dt_map_link_input" placeholder="https://maps.google.com/...">
                        </div>
                        <button type="submit" class="btn-outline btn-sm">Save Link</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Side: Personnel & Residents -->
        <div class="detail-main">
            <div class="detail-card">
                <h3>Assigned Personnel</h3>
                <div id="dt_personnel" class="personnel-list"></div>
            </div>
            
            <div class="detail-card" style="margin-top: 1.5rem;">
                <h3>Registered Residents</h3>
                <div id="dt_residents" class="residents-list"></div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>