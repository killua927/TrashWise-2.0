<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_RESIDENT);
$pageTitle = 'Map (Coming Soon)';
$extraCss = [asset('css/resident/map.css')];
$extraJs  = [asset('js/resident/map.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Area Map</h1></div>
<p class="empty">Map visualization will be added in a future update. For now, please use the purok and street fields when reporting.</p>
<?php include __DIR__ . '/../../includes/footer.php'; ?>