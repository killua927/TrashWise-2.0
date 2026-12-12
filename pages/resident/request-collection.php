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
    $catId   = (int)($_POST['category_id'] ?? 0);
    $purokId = (int)($_POST['purok_id'] ?? 0);
    $desc    = trim($_POST['description'] ?? '');
    $qty     = trim($_POST['quantity'] ?? '');
    $access  = trim($_POST['access_notes'] ?? '');
    $prefDate = $_POST['preferred_date'] ?: null;

    if ($catId <= 0 || $purokId <= 0 || mb_strlen($desc) < 10) {
        $error = 'Please fill in all required fields properly.';
    } else {
        $ref = generateReference('CR');
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('
                INSERT INTO collection_requests (reference_no, requester_id, category_id, purok_id, street, landmark, description, quantity, access_notes, preferred_date, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "submitted")
            ');
            $stmt->execute([
                $ref, currentUserId(), $catId, $purokId,
                trim($_POST['street'] ?? '') ?: null, trim($_POST['landmark'] ?? '') ?: null,
                $desc, $qty ?: null, $access ?: null, $prefDate,
            ]);
            $requestId = (int)$pdo->lastInsertId();

            if (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $path = saveUploadedImage($_FILES['photo'], 'reports');
                if ($path) {
                    $pdo->prepare('INSERT INTO request_attachments (request_id, file_path, file_type, file_size) VALUES (?,?,?,?)')
                        ->execute([$requestId, $path, $_FILES['photo']['type'], $_FILES['photo']['size']]);
                }
            }

            recordStatusChange('request', $requestId, null, 'submitted', currentUserId(), 'Request submitted');
            logAudit(currentUserId(), AUDIT_CREATE_REQUEST, 'request', $requestId, "Created request $ref");
            notifyUser(currentUserId(), 'Request Received',
                "Your collection request $ref has been received.", NOTIF_SUBMISSION,
                "/pages/resident/my-requests.php");

            $staffUsers = $pdo->query('
                SELECT u.user_id FROM users u JOIN roles r ON r.role_id=u.role_id
                WHERE r.role_key IN ("staff") AND u.is_active=1
            ')->fetchAll();
            foreach ($staffUsers as $su) {
                notifyUser((int)$su['user_id'], 'New Collection Request',
                    "New collection request $ref awaiting review.",
                    NOTIF_SUBMISSION, "/pages/staff/manage-requests.php");
            }

            $pdo->commit();
            flash('success', "Collection request submitted. Ref: $ref");
            redirect('/pages/resident/my-requests.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $error = 'Something went wrong. Please try again.';
        }
    }
}

$pageTitle = 'Request Collection';
$extraCss = [asset('css/resident/request-collection.css')];
$extraJs  = [asset('js/resident/request-collection.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Request a Collection</h1><p>Request barangay-approved collection services.</p></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form-card" novalidate>
    <?= csrfField() ?>
    <div class="form-group"><label>Service *</label>
        <select name="category_id" required>
            <option value="">— Select —</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['category_id'] ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group"><label>Purok *</label>
        <select name="purok_id" required>
            <option value="">— Select —</option>
            <?php foreach ($puroks as $p): ?>
                <option value="<?= (int)$p['purok_id'] ?>"><?= e($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Street</label><input type="text" name="street"></div>
        <div class="form-group"><label>Landmark</label><input type="text" name="landmark"></div>
    </div>
    <div class="form-group"><label>Waste Description *</label>
        <textarea name="description" rows="4" required placeholder="Describe the waste to be collected..."></textarea>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Approx. Quantity</label>
            <input type="text" name="quantity" placeholder="e.g. 2 sacks, 1 sofa"></div>
        <div class="form-group"><label>Preferred Date</label>
            <input type="date" name="preferred_date" min="<?= date('Y-m-d') ?>"></div>
    </div>
    <div class="form-group"><label>Access Notes</label>
        <input type="text" name="access_notes" placeholder="Gate code, parking notes, etc."></div>
    <div class="form-group"><label>Photo (optional)</label>
        <input type="file" name="photo" accept="image/*"></div>
    <button type="submit" class="btn-primary">Submit Request</button>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>