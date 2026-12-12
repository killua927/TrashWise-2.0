<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

startSecureSession();
requireRole(ROLE_RESIDENT);

$id = (int)($_GET['id'] ?? 0);
$report = getReportById($id);
if (!$report || (int)$report['reporter_id'] !== currentUserId()) {
    http_response_code(404); exit('Report not found.');
}
$attachments = getReportAttachments($id);
$history = getReportHistory($id);

$pageTitle = 'Report Details';
$extraCss = [asset('css/resident/report-details.css')];
$extraJs  = [asset('js/resident/report-details.js')];
include __DIR__ . '/../../includes/header.php';
?>
<a href="<?= url('pages/resident/my-reports.php') ?>" class="back-link">← Back to My Reports</a>

<div class="detail-card">
    <div class="detail-head">
        <h1><?= e($report['category_name']) ?></h1>
        <span class="badge <?= statusBadgeClass($report['status']) ?>"><?= e(statusLabel($report['status'])) ?></span>
    </div>
    <p><strong>Reference:</strong> <code><?= e($report['reference_no']) ?></code></p>
    <p><strong>Purok:</strong> <?= e($report['purok_name']) ?> <?= $report['street'] ? '· ' . e($report['street']) : '' ?></p>
    <?php if ($report['landmark']): ?><p><strong>Landmark:</strong> <?= e($report['landmark']) ?></p><?php endif; ?>
    <p><strong>Description:</strong><br><?= nl2br(e($report['description'])) ?></p>
    <p><strong>Submitted:</strong> <?= e(formatDate($report['created_at'])) ?></p>
    <?php if ($report['assignee_name']): ?>
        <p><strong>Assigned to:</strong> <?= e($report['assignee_name']) ?></p>
    <?php endif; ?>

    <?php if ($attachments): ?>
        <div class="attachments">
            <h3>Attachments</h3>
            <div class="attachment-grid">
                <?php foreach ($attachments as $a): ?>
                    <a href="<?= asset('images/' . $a['file_path']) ?>" target="_blank">
                        <img src="<?= asset('images/' . $a['file_path']) ?>" alt="Attachment">
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="timeline-card">
    <h2>Status Timeline</h2>
    <ol class="timeline">
        <?php foreach ($history as $h): ?>
            <li>
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <strong><?= e(statusLabel($h['new_status'])) ?></strong>
                    <small><?= e(formatDate($h['created_at'])) ?> · <?= e($h['actor_name']) ?></small>
                    <?php if ($h['reason']): ?><p><?= e($h['reason']) ?></p><?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>