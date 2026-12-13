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

    if ($op === 'create' || $op === 'update') {
        $name = trim($_POST['name'] ?? '');
        $purok = (int) ($_POST['purok_id'] ?? 0);
        $address = trim($_POST['address_details'] ?? '');
        $type = $_POST['location_type'] ?? 'Collection Point';
        $hours = trim($_POST['operating_hours'] ?? '');
        $mapLink = trim($_POST['map_link'] ?? ''); // NEW

        if ($name === '' || $purok < 1) {
            $error = 'Name and Purok are required.';
        } else {
            if ($op === 'create') {
                $pdo->prepare('INSERT INTO disposal_locations (name, purok_id, address_details, location_type, operating_hours, map_link) VALUES (?,?,?,?,?,?)')
                    ->execute([$name, $purok, $address, $type, $hours, $mapLink]); // NEW
                logAudit(currentUserId(), 'CREATE_LOCATION', 'location', $pdo->lastInsertId(), "Added location: $name");
                $success = 'Disposal location added successfully.';
            } else {
                $id = (int) ($_POST['location_id'] ?? 0);
                $pdo->prepare('UPDATE disposal_locations SET name=?, purok_id=?, address_details=?, location_type=?, operating_hours=?, map_link=? WHERE location_id=?')
                    ->execute([$name, $purok, $address, $type, $hours, $mapLink, $id]); // NEW
                logAudit(currentUserId(), 'UPDATE_LOCATION', 'location', $id, "Updated location: $name");
                $success = 'Disposal location updated successfully.';
            }
        }
    } elseif ($op === 'toggle') {
        $id = (int) ($_POST['location_id'] ?? 0);
        $pdo->prepare('UPDATE disposal_locations SET is_active = NOT is_active WHERE location_id=?')->execute([$id]);
        $success = 'Location status updated.';
    } elseif ($op === 'delete') {
        $id = (int) ($_POST['location_id'] ?? 0);
        $pdo->prepare('DELETE FROM disposal_locations WHERE location_id=?')->execute([$id]);
        logAudit(currentUserId(), 'DELETE_LOCATION', 'location', $id, "Deleted location ID $id");
        $success = 'Disposal location deleted.';
    }
}

// Fetch Data
$locations = $pdo->query('
    SELECT l.*, p.name AS purok_name 
    FROM disposal_locations l 
    JOIN puroks p ON p.purok_id = l.purok_id 
    ORDER BY l.is_active DESC, l.name ASC
')->fetchAll();

$puroks = getAllPuroks();

$pageTitle = 'Disposal Locations';
$extraCss = [asset('css/admin/disposal-locations.css')];
$extraJs = [asset('js/admin/disposal-locations.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Disposal Locations</h1>
    <p>Manage public waste collection points and facilities in the barangay.</p>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="location-layout">
    <!-- Sidebar Form -->
    <div class="location-sidebar">
        <div class="form-card" id="formCard">
            <h2 id="formTitle">Add New Location</h2>
            <form method="post" id="locationForm">
                <?= csrfField() ?>
                <input type="hidden" name="op" id="formOp" value="create">
                <input type="hidden" name="location_id" id="formId" value="">

                <div class="form-group">
                    <label>Location Name</label>
                    <input type="text" name="name" id="formName" required placeholder="e.g., Purok 1 MRF">
                </div>

                <div class="form-group">
                    <label>Purok</label>
                    <select name="purok_id" id="formPurok" required>
                        <option value="">— Select Purok —</option>
                        <?php foreach ($puroks as $p): ?>
                            <option value="<?= (int) $p['purok_id'] ?>"><?= e($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Location Type</label>
                    <select name="location_type" id="formType">
                        <option value="Collection Point">Collection Point</option>
                        <option value="Material Recovery Facility">Material Recovery Facility (MRF)</option>
                        <option value="Transfer Station">Transfer Station</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Address / Landmarks</label>
                    <input type="text" name="address_details" id="formAddress"
                        placeholder="e.g., Near the basketball court">
                </div>

                <div class="form-group">
                    <label>Operating Hours</label>
                    <input type="text" name="operating_hours" id="formHours"
                        placeholder="e.g., 6:00 AM - 5:00 PM Daily">
                </div>

                <div class="form-group">
                    <label>Google Maps Link</label>
                    <input type="url" name="map_link" id="formMapLink" placeholder="https://maps.app.goo.gl/...">
                    <small
                        style="color: var(--gray-500); font-size: 0.75rem; margin-top: 0.25rem; display: block;">Paste
                        the share link from Google Maps.</small>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-outline" onclick="resetForm()" id="cancelBtn"
                        style="display:none;">Cancel</button>
                    <button type="submit" class="btn-primary" id="submitBtn">Add Location</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="location-main">
        <?php if (empty($locations)): ?>
            <div class="empty-state">
                <span>📍</span>
                <h3>No disposal locations yet</h3>
                <p>Add your first public collection point using the form.</p>
            </div>
        <?php else: ?>
            <div class="location-grid">
                <?php foreach ($locations as $l): ?>
                    <div class="loc-card <?= $l['is_active'] ? '' : 'inactive' ?>">
                        <div class="loc-header">
                            <span class="loc-badge <?= strtolower(str_replace(' ', '-', $l['location_type'])) ?>">
                                <?= e($l['location_type']) ?>
                            </span>
                            <div class="action-buttons">
                                <button type="button" class="btn-icon" onclick='editLocation(<?= json_encode($l) ?>)'
                                    title="Edit">✏️</button>
                                <form method="post" style="display:inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="op" value="toggle">
                                    <input type="hidden" name="location_id" value="<?= (int) $l['location_id'] ?>">
                                    <button type="submit" class="btn-icon" title="Toggle Status">🔄</button>
                                </form>
                                <form method="post" style="display:inline" onsubmit="return confirm('Delete this location?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="op" value="delete">
                                    <input type="hidden" name="location_id" value="<?= (int) $l['location_id'] ?>">
                                    <button type="submit" class="btn-icon text-danger" title="Delete">🗑️</button>
                                </form>
                            </div>
                        </div>
                        <h3 class="loc-title"><?= e($l['name']) ?></h3>
                        <div class="loc-info">
                            <p><span>🗺️</span> <?= e($l['purok_name']) ?>
                                <?= $l['address_details'] ? '· ' . e($l['address_details']) : '' ?>
                            </p>
                            <?php if ($l['operating_hours']): ?>
                                <p><span>⏰</span> <?= e($l['operating_hours']) ?></p>
                            <?php endif; ?>

                            <?php if (!empty($l['map_link'])): ?>
                                <a href="<?= e($l['map_link']) ?>" target="_blank" class="btn-map">
                                    📍 View on Google Maps
                                </a>
                            <?php endif; ?>

                        </div>
                        <div class="loc-status">
                            Status: <strong><?= $l['is_active'] ? 'Open / Active' : 'Closed / Inactive' ?></strong>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>