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
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $catId   = (int)($_POST['category_id'] ?? 0);
    $purokId = (int)($_POST['purok_id'] ?? 0);
    $street  = trim($_POST['street'] ?? '');
    $landmark= trim($_POST['landmark'] ?? '');
    $mapLink = trim($_POST['map_link'] ?? '');
    $desc    = trim($_POST['description'] ?? '');
    $priority= in_array($_POST['priority'] ?? '', ['low','normal','high','urgent'], true) ? $_POST['priority'] : 'normal';

    if ($catId <= 0) $error = 'Please select a waste category.';
    elseif ($purokId <= 0) $error = 'Please select a purok.';
    elseif (mb_strlen($desc) < 10) $error = 'Please describe the concern (at least 10 characters).';
    elseif ($mapLink !== '' && !filter_var($mapLink, FILTER_VALIDATE_URL)) {
        $error = 'Please enter a valid Google Maps URL.';
    }

    if (!$error) {
        $ref = generateReference('WR');
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('
                INSERT INTO waste_reports (reference_no, reporter_id, category_id, purok_id, street, landmark, map_link, description, status, priority)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, "submitted", ?)
            ');
            $stmt->execute([$ref, currentUserId(), $catId, $purokId, $street ?: null, $landmark ?: null, $mapLink ?: null, $desc, $priority]);
            $reportId = (int)$pdo->lastInsertId();

            // Photo
            if (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $path = saveUploadedImage($_FILES['photo'], 'reports');
                if ($path) {
                    $pdo->prepare('INSERT INTO report_attachments (report_id, file_path, file_type, file_size) VALUES (?, ?, ?, ?)')
                        ->execute([$reportId, $path, $_FILES['photo']['type'], $_FILES['photo']['size']]);
                }
            }

            recordStatusChange('report', $reportId, null, 'submitted', currentUserId(), 'Report submitted');
            logAudit(currentUserId(), AUDIT_CREATE_REPORT, 'report', $reportId, "Created report $ref");
            notifyUser(currentUserId(), 'Report Received',
                "Your report $ref has been received and will be reviewed by barangay staff.",
                NOTIF_SUBMISSION, "/pages/resident/report-details.php?id=$reportId");

            // Notify purok officer(s) for that purok
            $officers = $pdo->prepare('
                SELECT u.user_id FROM users u JOIN roles r ON r.role_id=u.role_id
                WHERE r.role_key="purok_officer" AND u.purok_id=? AND u.is_active=1
            ');
            $officers->execute([$purokId]);
            foreach ($officers->fetchAll() as $o) {
                notifyUser((int)$o['user_id'], 'New Report in Your Purok',
                    "Report $ref was submitted in your purok. Please review.",
                    NOTIF_SUBMISSION, "/pages/purok-officer/report-details.php?id=$reportId");
            }

            $pdo->commit();
            flash('success', "Report submitted. Reference: $ref");
            redirect('/pages/resident/my-reports.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $error = 'Something went wrong. Please try again.';
        }
    }
}

$pageTitle = 'Report Waste';
$extraCss = [asset('css/resident/report-waste.css')];
$extraJs  = [asset('js/resident/report-waste.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Report a Waste Concern</h1>
    <p>Fill out the form below. Fields marked * are required.</p>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="form-card" novalidate>
    <?= csrfField() ?>
    
    <!-- Category & Priority -->
    <div class="form-row">
        <div class="form-group">
            <label>Category *</label>
            <select name="category_id" required>
                <option value="">— Select Category —</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['category_id'] ?>" <?= ($_POST['category_id'] ?? '') == $c['category_id'] ? 'selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Priority Level</label>
            <select name="priority">
                <?php foreach (['low'=>'Low','normal'=>'Normal','high'=>'High','urgent'=>'Urgent'] as $k=>$v): ?>
                    <option value="<?= $k ?>" <?= ($_POST['priority'] ?? 'normal') === $k ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Location Info -->
    <h3 class="form-section-title">Location Details</h3>
    <div class="form-row">
        <div class="form-group">
            <label>Purok *</label>
            <select name="purok_id" required>
                <option value="">— Select Purok —</option>
                <?php foreach ($puroks as $p): ?>
                    <option value="<?= (int)$p['purok_id'] ?>" <?= ($_POST['purok_id'] ?? '') == $p['purok_id'] ? 'selected' : '' ?>>
                        <?= e($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Street</label>
            <input type="text" name="street" value="<?= e($_POST['street'] ?? '') ?>" placeholder="e.g. Mabini St.">
        </div>
    </div>
    
    <div class="form-group">
        <label>Landmark</label>
        <input type="text" name="landmark" value="<?= e($_POST['landmark'] ?? '') ?>" placeholder="e.g. Near the chapel">
    </div>

    <!-- Google Maps Integration -->
    <div class="form-group map-group">
        <label>Exact Location (Google Maps Link)</label>
        <div class="input-with-icon">
            <input type="url" name="map_link" id="mapLinkInput" value="<?= e($_POST['map_link'] ?? '') ?>" placeholder="https://maps.app.goo.gl/...">
            <button type="button" class="btn-icon view-map-btn" id="viewMapBtn" style="display:none;" title="View on Google Maps">📍</button>
        </div>
        <small class="form-help">Paste a Google Maps link to help our staff find the exact spot. <a href="#" id="showMapHelp">How do I get this?</a></small>
        
        <!-- Help Box -->
        <div class="help-box" id="mapHelpBox" style="display:none;">
            <h4>How to get a Google Maps link:</h4>
            <ol>
                <li>Open the <strong>Google Maps</strong> app on your phone.</li>
                <li>Find the exact location of the waste.</li>
                <li>Tap and hold the spot to drop a pin.</li>
                <li>Tap the pin, then tap <strong>"Share"</strong>.</li>
                <li>Copy the link and paste it in the field above.</li>
            </ol>
        </div>
    </div>

    <!-- Description & Photo -->
    <h3 class="form-section-title">Description & Evidence</h3>
    <div class="form-group">
        <label>Description *</label>
        <textarea name="description" rows="4" required placeholder="Describe the waste concern in detail..."><?= e($_POST['description'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
        <label>Photo Evidence (optional, max 5MB)</label>
        <div class="file-upload-wrapper">
            <input type="file" name="photo" id="photoInput" accept="image/*">
            <label for="photoInput" class="file-upload-label">
                <span>📷 Click to upload a photo</span>
            </label>
            <span id="fileNameDisplay" class="file-name"></span>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn-primary btn-lg">Submit Report</button>
    </div>
</form>

<?php include __DIR__ . '/../../includes/footer.php'; ?>