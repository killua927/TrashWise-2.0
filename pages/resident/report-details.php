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

// Security check: Ensure the report exists AND belongs to the logged-in resident
if (!$report || (int)$report['reporter_id'] !== currentUserId()) {
    http_response_code(404); 
    exit('Report not found or you do not have permission to view it.');
}

$attachments = getReportAttachments($id);
$history = getReportHistory($id);

// Get Purok Officer details if verified
$officerName = null;
if ($report['verified_by']) {
    $officer = getUserById((int)$report['verified_by']);
    if ($officer) $officerName = $officer['first_name'] . ' ' . $officer['last_name'];
}

$pageTitle = 'Report Details';
$extraCss = [asset('css/resident/report-details.css')];
$extraJs  = [asset('js/resident/report-details.js')];
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <div>
        <a href="<?= url('pages/resident/my-reports.php') ?>" class="back-link">← Back to My Reports</a>
        <h1>Report Details</h1>
    </div>
    <span class="badge-large <?= statusBadgeClass($report['status']) ?>">
        <?= e(statusLabel($report['status'])) ?>
    </span>
</div>

<div class="details-layout">
    <!-- Left Column: Report Info -->
    <div class="details-main">
        <div class="detail-card">
            <div class="card-header">
                <h2><?= e($report['category_name']) ?></h2>
                <code class="ref-no"><?= e($report['reference_no']) ?></code>
            </div>
            
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Purok</span>
                    <span class="info-value"><?= e($report['purok_name']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Street / Landmark</span>
                    <span class="info-value"><?= e($report['street'] ?: '—') ?> <?= $report['landmark'] ? '· ' . e($report['landmark']) : '' ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Date Submitted</span>
                    <span class="info-value"><?= e(formatDate($report['created_at'])) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Priority Level</span>
                    <span class="info-value" style="text-transform:capitalize;"><?= e($report['priority']) ?></span>
                </div>
            </div>

            <div class="description-block">
                <h3>Description</h3>
                <p><?= nl2br(e($report['description'])) ?></p>
            </div>

            <!-- Evidence Photos -->
            <?php if ($attachments): ?>
                <div class="attachments-block">
                    <h3>Evidence Photos</h3>
                    <div class="attachment-grid">
                        <?php foreach ($attachments as $a): ?>
                            <a href="<?= asset('images/' . $a['file_path']) ?>" target="_blank" class="attachment-img">
                                <img src="<?= asset('images/' . $a['file_path']) ?>" alt="Evidence">
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Status Timeline -->
        <div class="detail-card timeline-card">
            <h3>Status Timeline</h3>
            <ol class="timeline">
                <?php foreach ($history as $h): ?>
                    <li class="timeline-item">
                        <div class="timeline-dot"></div>
                        <div class="timeline-content">
                            <div class="tl-header">
                                <strong><?= e(statusLabel($h['new_status'])) ?></strong>
                                <span class="tl-date"><?= e(formatDate($h['created_at'])) ?></span>
                            </div>
                            <span class="tl-actor">By <?= e($h['actor_name']) ?></span>
                            <?php if ($h['reason']): ?>
                                <p class="tl-note"><?= e($h['reason']) ?></p>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>

    <!-- Right Column: Map & Verification -->
    <div class="details-sidebar">
        <!-- Map Card -->
        <div class="map-card">
            <h3>Reported Location</h3>
            
            <?php if (!empty($report['map_link'])): ?>
                <div class="map-preview">
                    <!-- Uses Google Maps embed iframe based on the link -->
                    <iframe 
                        src="https://maps.google.com/maps?q=<?= urlencode($report['map_link']) ?>&output=embed" 
                        width="100%" 
                        height="250" 
                        style="border:0; border-radius:8px; margin-bottom: 1rem;" 
                        allowfullscreen="" 
                        loading="lazy">
                    </iframe>
                    <a href="<?= e($report['map_link']) ?>" target="_blank" class="btn-primary btn-block">
                        📍 View on Google Maps
                    </a>
                </div>
            <?php else: ?>
                <div class="no-map">
                    <span>🗺️</span>
                    <p>No map location was provided for this report.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Verification Card -->
        <div class="verification-card">
            <h3>Verification Status</h3>
            <?php if (!empty($report['po_verified_at'])): ?>
                <div class="verified-badge">
                    <span class="icon">✅</span>
                    <div>
                        <strong>Verified by Officer</strong>
                        <p><?= e($officerName) ?> on <?= e(formatDate($report['po_verified_at'])) ?></p>
                    </div>
                </div>
            <?php else: ?>
                <div class="pending-badge">
                    <span class="icon">⏳</span>
                    <div>
                        <strong>Awaiting Verification</strong>
                        <p>Your report is currently being reviewed by the Purok Officer.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>