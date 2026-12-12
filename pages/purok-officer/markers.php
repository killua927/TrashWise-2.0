<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_PUROK_OFFICER);
$pageTitle = 'Area Markers';
$extraCss = [asset('css/purok-officer/markers.css')];
$extraJs  = [asset('js/purok-officer/markers.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Area Markers – <?= e(currentUser()['purok_name']) ?></h1></div>
<p class="empty">Marker management (GPS) is not part of the current release.</p>
<?php include __DIR__ . '/../../includes/footer.php'; ?>