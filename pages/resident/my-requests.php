<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_RESIDENT);

$uid = currentUserId();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'mark_complete') {
    verifyCsrf();
    $reqId = (int)($_POST['request_id'] ?? 0);
    $stmt = $pdo->prepare('
        UPDATE collection_requests 
        SET status = "completed", resident_completed_at = NOW() 
        WHERE request_id = ? AND requester_id = ? AND status = "collected"
    ');
    $stmt->execute([$reqId, $uid]);
    if ($stmt->rowCount() > 0) {
        recordStatusChange('request', $reqId, 'collected', 'completed', $uid, 'Resident confirmed collection completion.');
        flash('success', 'Request marked as completed. Thank you!');
    } else {
        flash('error', 'Unable to complete this request yet.');
    }
    redirect('/pages/resident/my-requests.php');
}

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$payFilter = $_GET['payment'] ?? '';
$dateFilter = $_GET['date'] ?? '';

$sql = '
    SELECT rq.*, c.name AS category_name, p.name AS purok_name,
           pt.transaction_ref, pt.payment_method, pt.paid_at
    FROM collection_requests rq
    JOIN waste_categories c ON c.category_id = rq.category_id
    JOIN puroks p ON p.purok_id = rq.purok_id
    LEFT JOIN payment_transactions pt ON pt.request_id = rq.request_id
    WHERE rq.requester_id = ?
';
$params = [$uid];

if ($search !== '') { $sql .= ' AND rq.reference_no LIKE ?'; $params[] = "%$search%"; }
if ($statusFilter !== '') { $sql .= ' AND rq.status = ?'; $params[] = $statusFilter; }
if ($payFilter !== '') { $sql .= ' AND rq.payment_status = ?'; $params[] = $payFilter; }
if ($dateFilter !== '') { $sql .= ' AND rq.scheduled_date = ?'; $params[] = $dateFilter; }
$sql .= ' ORDER BY rq.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$statsStmt = $pdo->prepare('
    SELECT 
        COUNT(*) as total,
        SUM(status IN ("submitted","under_review")) as pending,
        SUM(status = "confirmed") as confirmed,
        SUM(payment_status = "unpaid") as unpaid,
        SUM(payment_status = "paid") as paid,
        SUM(status = "completed") as completed
    FROM collection_requests WHERE requester_id = ?
');
$statsStmt->execute([$uid]);
$stats = $statsStmt->fetch();

$pageTitle = 'My Requests';
$extraCss = [asset('css/resident/my-requests.css')];
$extraJs  = [asset('js/resident/my-requests.js')];
include __DIR__ . '/../../includes/header.php';
?>

<!-- Hidden CSRF Token for JS -->
<input type="hidden" id="globalCsrfToken" value="<?= csrfToken() ?>">

<div class="page-head">
    <div>
        <h1>My Collection Requests</h1>
        <p>Track your waste pickup requests and complete payments securely.</p>
    </div>
    <a href="<?= url('pages/resident/request-collection.php') ?>" class="btn-primary">+ New Request</a>
</div>

<?php if ($s = flash('success')): ?><div class="alert alert-success"><?= e($s) ?></div><?php endif; ?>
<?php if ($e = flash('error')): ?><div class="alert alert-error"><?= e($e) ?></div><?php endif; ?>

<section class="summary-grid">
    <div class="summary-card"><span class="s-label">Total</span><span class="s-value"><?= (int)$stats['total'] ?></span></div>
    <div class="summary-card pending"><span class="s-label">Pending</span><span class="s-value"><?= (int)$stats['pending'] ?></span></div>
    <div class="summary-card confirmed"><span class="s-label">Confirmed</span><span class="s-value"><?= (int)$stats['confirmed'] ?></span></div>
    <div class="summary-card unpaid"><span class="s-label">Unpaid</span><span class="s-value"><?= (int)$stats['unpaid'] ?></span></div>
    <div class="summary-card paid"><span class="s-label">Paid</span><span class="s-value"><?= (int)$stats['paid'] ?></span></div>
    <div class="summary-card completed"><span class="s-label">Completed</span><span class="s-value"><?= (int)$stats['completed'] ?></span></div>
</section>

<form method="get" class="filter-bar">
    <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search reference no...">
    <select name="status">
        <option value="">All Statuses</option>
        <?php foreach (REQUEST_STATUSES as $k => $v): ?>
            <option value="<?= $k ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="payment">
        <option value="">All Payments</option>
        <option value="not_available" <?= $payFilter === 'not_available' ? 'selected' : '' ?>>Not Available</option>
        <option value="unpaid" <?= $payFilter === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
        <option value="paid" <?= $payFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
    </select>
    <input type="date" name="date" value="<?= e($dateFilter) ?>">
    <button type="submit" class="btn-primary">Filter</button>
    <a href="<?= url('pages/resident/my-requests.php') ?>" class="btn-outline">Clear</a>
</form>

<div class="requests-grid">
    <?php if (empty($requests)): ?>
        <div class="empty-state" style="grid-column:1/-1;">
            <span>📦</span><h3>No requests found</h3><p>Submit a new request or adjust your filters.</p>
        </div>
    <?php else: ?>
        <?php foreach ($requests as $rq): ?>
        <div class="req-card">
            <div class="req-top">
                <div>
                    <code class="ref"><?= e($rq['reference_no']) ?></code>
                    <h3><?= e($rq['category_name']) ?></h3>
                </div>
                <span class="badge <?= statusBadgeClass($rq['status']) ?>"><?= e(statusLabel($rq['status'])) ?></span>
            </div>

            <p class="req-loc">📍 <?= e($rq['purok_name']) ?> <?= $rq['street'] ? '· ' . e($rq['street']) : '' ?></p>

            <div class="tracker">
                <?php 
                $stages = [
                    'submitted' => 'Submitted',
                    'confirmed' => 'Confirmed',
                    'ready_for_collection' => 'Paid',
                    'scheduled' => 'Scheduled',
                    'in_progress' => 'In Progress',
                    'collected' => 'Collected',
                    'completed' => 'Completed'
                ];
                $cur = $rq['status'];
                $map = ['under_review'=>'submitted','accepted'=>'confirmed'];
                if (isset($map[$cur])) $cur = $map[$cur];
                $passed = true;
                foreach ($stages as $key => $lbl):
                    $active = ($cur === $key);
                    $done = $passed && !$active;
                    if ($active) $passed = false;
                ?>
                    <div class="t-step <?= $active ? 'active' : ($done ? 'done' : '') ?>">
                        <span class="t-dot"></span>
                        <span class="t-lbl"><?= $lbl ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="req-meta">
                <div class="meta-row">
                    <span>Payment:</span>
                    <span class="badge <?= $rq['payment_status']==='paid' ? 'badge-success' : ($rq['payment_status']==='unpaid' ? 'badge-warning' : 'badge-neutral') ?>">
                        <?= ucfirst(str_replace('_',' ',$rq['payment_status'])) ?>
                    </span>
                </div>
                <?php if ($rq['payment_amount']): ?>
                    <div class="meta-row"><span>Fee:</span><strong>₱<?= number_format($rq['payment_amount'], 2) ?></strong></div>
                <?php endif; ?>
                <?php if ($rq['scheduled_date']): ?>
                    <div class="meta-row"><span>Schedule:</span><strong><?= e(date('M d, Y', strtotime($rq['scheduled_date']))) ?> · <?= e($rq['scheduled_time']) ?></strong></div>
                <?php endif; ?>
                <?php if ($rq['transaction_ref']): ?>
                    <div class="meta-row"><span>Txn Ref:</span><code><?= e($rq['transaction_ref']) ?></code></div>
                <?php endif; ?>
            </div>

            <?php if ($rq['staff_remarks']): ?>
                <div class="req-remarks"><strong>Staff Note:</strong> <?= e($rq['staff_remarks']) ?></div>
            <?php endif; ?>

            <div class="req-actions">
                <?php if ($rq['status'] === 'confirmed' && $rq['payment_status'] === 'unpaid'): ?>
                    <button type="button" class="btn-gcash btn-block" onclick='openGCashModal(<?= json_encode($rq) ?>)'>
                        <span class="gcash-icon">G</span> GPay Now with GCash
                    </button>
                <?php endif; ?>

                <?php if ($rq['status'] === 'ready_for_collection' && $rq['payment_status'] === 'paid'): ?>
                    <div class="waiting-box">
                        ⏳ <strong>Waiting for Staff Update</strong>
                        <small>Staff is preparing your collection schedule.</small>
                    </div>
                <?php endif; ?>

                <?php if ($rq['status'] === 'collected'): ?>
                    <form method="post" onsubmit="return confirm('Confirm that your waste has been collected?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="op" value="mark_complete">
                        <input type="hidden" name="request_id" value="<?= (int)$rq['request_id'] ?>">
                        <button type="submit" class="btn-primary btn-block">✅ Mark as Complete</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Simplified GCash Modal -->
<div id="gcashModal" class="modal-overlay" style="display:none;">
    <div class="gcash-modal">
        <div class="gcash-header">
            <div class="gcash-brand">
                <span class="gcash-logo">G</span>
                <div>
                    <strong>GCash Checkout</strong>
                    <small>Simulation Mode</small>
                </div>
            </div>
            <button type="button" class="close-btn" onclick="closeGCashModal()">✕</button>
        </div>

        <div class="gcash-body" id="gcashStep1">
            <div class="merchant-box">
                <span>Merchant</span>
                <strong>TrashWise Barangay Services</strong>
            </div>
            <div class="amount-box">
                <span>Amount to Pay</span>
                <h2 id="gcash_amount">₱0.00</h2>
            </div>
            <div class="details-list">
                <div><span>Request Ref:</span><strong id="gcash_req_ref"></strong></div>
                <div><span>Service:</span><strong id="gcash_service"></strong></div>
                <div><span>Payment Method:</span><strong>GCash (Simulated)</strong></div>
            </div>

            <div class="sim-notice">
                🔒 <strong>Demonstration Mode:</strong> This is a simulated GCash payment. No real money will be deducted.
            </div>

            <div class="gcash-actions">
                <button type="button" class="btn-outline" onclick="closeGCashModal()">Cancel</button>
                <button type="button" class="btn-gcash" id="confirmGcashBtn">Confirm Payment</button>
            </div>
        </div>

        <!-- Instant Success State -->
        <div class="gcash-body" id="gcashStepSuccess" style="display:none; text-align:center;">
            <div class="success-icon">✓</div>
            <h2>Payment Successful!</h2>
            <p class="success-sub">Your simulated payment has been recorded.</p>
            <div class="receipt-amount" id="receipt_amount">₱0.00</div>
            <span class="badge badge-success" style="font-size:0.8rem; padding:0.4rem 1rem;">PAID</span>

            <div class="receipt-details">
                <div><span>Payment Method</span><strong>GCash (Simulation)</strong></div>
                <div><span>Request Reference</span><strong id="receipt_req_ref"></strong></div>
                <div><span>Transaction Reference</span><strong id="receipt_txn_ref"></strong></div>
                <div><span>Payment Date</span><strong id="receipt_date"></strong></div>
                <div><span>Status</span><span class="badge badge-success">Paid</span></div>
            </div>

            <p class="sim-disclaimer">Demonstration transaction only. No actual GCash payment was processed.</p>

            <div class="waiting-staff">
                <strong>⏳ Waiting for Staff Update</strong>
                <small>Your payment has been successfully recorded. Please wait for the Staff to provide your collection schedule and further updates.</small>
            </div>

            <button type="button" class="btn-primary btn-block" onclick="location.reload()">Close & Return to My Requests</button>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>