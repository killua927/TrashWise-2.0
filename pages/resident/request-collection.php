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
$categories = getCategories('request');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $catId    = (int)($_POST['category_id'] ?? 0);
    $purokId  = (int)($_POST['purok_id'] ?? 0);
    $desc     = trim($_POST['description'] ?? '');
    $qty      = trim($_POST['quantity'] ?? '');
    $access   = trim($_POST['access_notes'] ?? '');
    $prefDate = !empty($_POST['preferred_date']) ? $_POST['preferred_date'] : null;
    $street   = trim($_POST['street'] ?? '');
    $landmark = trim($_POST['landmark'] ?? '');
    $mapLink  = trim($_POST['map_link'] ?? '');

    if ($catId <= 0 || $purokId <= 0 || mb_strlen($desc) < 10) {
        $error = 'Please fill in all required fields properly (description must be at least 10 characters).';
    } elseif ($mapLink !== '' && !filter_var($mapLink, FILTER_VALIDATE_URL)) {
        $error = 'Please enter a valid Google Maps URL.';
    } else {
        $ref = generateReference('CR');
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Ensure unique reference
            $checkRef = $pdo->prepare('SELECT request_id FROM collection_requests WHERE reference_no = ?');
            $checkRef->execute([$ref]);
            if ($checkRef->fetch()) {
                $ref = generateReference('CR') . strtoupper(bin2hex(random_bytes(1)));
            }

            $stmt = $pdo->prepare('
                INSERT INTO collection_requests 
                (reference_no, requester_id, category_id, purok_id, street, landmark, map_link, description, quantity, access_notes, preferred_date, status, payment_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "submitted", "not_available")
            ');
            $stmt->execute([
                $ref, currentUserId(), $catId, $purokId,
                $street ?: null, $landmark ?: null, $mapLink ?: null,
                $desc, $qty ?: null, $access ?: null, $prefDate,
            ]);
            $requestId = (int)$pdo->lastInsertId();

            // Handle multiple or single photo uploads safely
            if (!empty($_FILES['photo']) && is_array($_FILES['photo']['name'])) {
                for ($i = 0; $i < count($_FILES['photo']['name']); $i++) {
                    if ($_FILES['photo']['error'][$i] === UPLOAD_ERR_OK) {
                        $file = [
                            'name'     => $_FILES['photo']['name'][$i],
                            'type'     => $_FILES['photo']['type'][$i],
                            'tmp_name' => $_FILES['photo']['tmp_name'][$i],
                            'error'    => $_FILES['photo']['error'][$i],
                            'size'     => $_FILES['photo']['size'][$i],
                        ];
                        $path = saveUploadedImage($file, 'report-evidence');
                        if ($path) {
                            $pdo->prepare('INSERT INTO request_attachments (request_id, file_path, file_type, file_size) VALUES (?,?,?,?)')
                                ->execute([$requestId, $path, $file['type'], $file['size']]);
                        }
                    }
                }
            } elseif (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $path = saveUploadedImage($_FILES['photo'], 'report-evidence');
                if ($path) {
                    $pdo->prepare('INSERT INTO request_attachments (request_id, file_path, file_type, file_size) VALUES (?,?,?,?)')
                        ->execute([$requestId, $path, $_FILES['photo']['type'], $_FILES['photo']['size']]);
                }
            }

            recordStatusChange('request', $requestId, null, 'submitted', currentUserId(), 'Request submitted');
            logAudit(currentUserId(), AUDIT_CREATE_REQUEST, 'request', $requestId, "Created request $ref");
            notifyUser(currentUserId(), 'Request Received', "Your collection request $ref has been received.", NOTIF_SUBMISSION, "/pages/resident/my-requests.php");

            $staffUsers = $pdo->query('SELECT u.user_id FROM users u JOIN roles r ON r.role_id=u.role_id WHERE r.role_key IN ("staff") AND u.is_active=1')->fetchAll();
            foreach ($staffUsers as $su) {
                notifyUser((int)$su['user_id'], 'New Collection Request', "New collection request $ref awaiting review.", NOTIF_SUBMISSION, "/pages/staff/manage-requests.php");
            }

            $pdo->commit();
            flash('success', "Collection request submitted! Reference: $ref");
            redirect('/pages/resident/my-requests.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Request submission error: ' . $e->getMessage());
            $error = 'Something went wrong while saving your request. Please try again.';
        }
    }
}

$pageTitle = 'Request Collection';
$extraCss = [asset('css/resident/request-collection.css')];
$extraJs  = [asset('js/resident/request-collection.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <a href="<?= url('pages/resident/my-requests.php') ?>" class="back-link">← Back to My Requests</a>
        <h1>Request a Collection</h1>
        <p>Submit a new collection request for bulky, hazardous, or special waste.</p>
    </div>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="form-card" novalidate>
    <?= csrfField() ?>
    
    <h3 class="form-section-title">Service Details</h3>
    <div class="form-row">
        <div class="form-group">
            <label>Service Type *</label>
            <select name="category_id" required>
                <option value="">— Select Service —</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['category_id'] ?>" <?= ($_POST['category_id'] ?? '') == $c['category_id'] ? 'selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Preferred Date</label>
            <input type="date" name="preferred_date" value="<?= e($_POST['preferred_date'] ?? '') ?>" min="<?= date('Y-m-d') ?>">
        </div>
    </div>
    <div class="form-group">
        <label>Waste Description *</label>
        <textarea name="description" rows="3" required placeholder="Describe the waste to be collected (e.g., 2 sacks of plastic bottles, old sofa)"><?= e($_POST['description'] ?? '') ?></textarea>
    </div>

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
        <input type="text" name="landmark" value="<?= e($_POST['landmark'] ?? '') ?>" placeholder="e.g. Near the blue gate">
    </div>

    <div class="form-group map-group">
        <label>Exact Location (Google Maps Link)</label>
        <div class="input-with-icon">
            <input type="url" name="map_link" id="mapLinkInput" value="<?= e($_POST['map_link'] ?? '') ?>" placeholder="https://maps.app.goo.gl/...">
            <button type="button" class="btn-icon view-map-btn" id="viewMapBtn" style="display:none;" title="View on Google Maps">📍</button>
        </div>
        <small class="form-help">Paste a Google Maps link to help our team find your exact location. <a href="#" id="showMapHelp">How do I get this?</a></small>
        <div class="help-box" id="mapHelpBox" style="display:none;">
            <h4>How to get a Google Maps link:</h4>
            <ol>
                <li>Open the <strong>Google Maps</strong> app on your phone.</li>
                <li>Find the exact location.</li>
                <li>Tap and hold the spot to drop a pin.</li>
                <li>Tap the pin, then tap <strong>"Share"</strong>.</li>
                <li>Copy the link and paste it in the field above.</li>
            </ol>
        </div>
    </div>

    <h3 class="form-section-title">Additional Details</h3>
    <div class="form-row">
        <div class="form-group">
            <label>Approximate Quantity</label>
            <input type="text" name="quantity" value="<?= e($_POST['quantity'] ?? '') ?>" placeholder="e.g. 2 sacks, 1 sofa">
        </div>
        <div class="form-group">
            <label>Access Notes</label>
            <input type="text" name="access_notes" value="<?= e($_POST['access_notes'] ?? '') ?>" placeholder="e.g. Gate code, parking notes">
        </div>
    </div>

    <div class="form-group">
        <label>Photo Evidence (Optional, max 5MB)</label>
        <div class="file-upload-wrapper">
            <input type="file" name="photo" id="photoInput" accept="image/*">
            <label for="photoInput" class="file-upload-label">
                <span>📷 Click to upload a photo</span>
            </label>
            <span id="fileNameDisplay" class="file-name"></span>
        </div>
    </div>

    <div class="form-actions">
        <a href="<?= url('pages/resident/my-requests.php') ?>" class="btn-outline btn-lg">Cancel</a>
        <button type="submit" class="btn-primary btn-lg">Submit Request</button>
    </div>
</form>

<?php include __DIR__ . '/../../includes/footer.php'; ?>