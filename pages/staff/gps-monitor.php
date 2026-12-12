<?php
// GPS monitoring is out of scope for this release.
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_STAFF);
$pageTitle = 'GPS Monitor';
$extraCss = [asset('css/staff/gps-monitor.css')];
$extraJs  = [asset('js/staff/gps-monitor.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>GPS Monitor</h1></div>
<p class="empty">GPS monitoring is not part of the current release.</p>
<?php include __DIR__ . '/../../includes/footer.php'; ?>