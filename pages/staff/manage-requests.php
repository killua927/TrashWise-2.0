<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_STAFF);

$pdo = db();
$error = null;
$success = null;

// Handle Actions (Confirm, Set Fee, Update Progress)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $op = $_POST['op'] ?? '';
    $requestId = (int)($_POST['request_id'] ?? 0);

    if ($op === 'confirm') {
        $amount = (float)($_POST['payment_amount'] ?? 0);
        $remarks = trim($_POST['staff_remarks'] ?? '');
        if ($amount <= 0) {
            $error = 'Please enter a valid payment amount.';
        } else {
            $pdo->prepare('
                UPDATE collection_requests 
                SET status="confirmed", payment_status="unpaid", payment_amount=?, staff_remarks=?, confirmed_by=?, confirmed_at=NOW()
                WHERE request_id=?
            ')->execute([$amount, $remarks, currentUserId(), $requestId]);
            $success = 'Request confirmed and fee set.';
        }
    } elseif ($op === 'reject') {
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '') {
            $error = 'Please provide a reason for rejection.';
        } else {
            $pdo->prepare('UPDATE collection_requests SET status="rejected", rejection_reason=? WHERE request_id=?')
                ->execute([$reason, $requestId]);
            $success = 'Request rejected.';
        }
    } elseif ($op === 'update_progress') {
        $status = $_POST['status'] ?? '';
        $date = $_POST['scheduled_date'] ?: null;
        $time = trim($_POST['scheduled_time'] ?? '');
        $remarks = trim($_POST['staff_remarks'] ?? '');
        $allowed = ['scheduled', 'in_progress', 'collected'];
        if (in_array($status, $allowed, true)) {
            $pdo->prepare('
                UPDATE collection_requests 
                SET status=?, scheduled_date=?, scheduled_time=?, staff_remarks=?
                WHERE request_id=?
            ')->execute([$status, $date, $time, $remarks, $requestId]);
            $success = 'Collection progress updated.';
        }
    }
    redirect('/pages/staff/manage-requests.php');
}

// Build Filters
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$paymentFilter = $_GET['payment'] ?? '';
$dateFilter = $_GET['date'] ?? '';

$sql = '
    SELECT rq.*, c.name AS category_name, p.name AS purok_name,
           CONCAT(u.first_name, " ", u.last_name) AS requester_name,
           pt.transaction_ref, pt.payment_method, pt.paid_at
    FROM collection_requests rq
    JOIN waste_categories c ON c.category_id = rq.category_id
    JOIN puroks p ON p.purok_id = rq.purok_id
    JOIN users u ON u.user_id = rq.requester_id
    LEFT JOIN payment_transactions pt ON pt.request_id = rq.request_id
    WHERE 1=1
';
$params = [];

if ($search !== '') {
    $sql .= ' AND (rq.reference_no LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)';
    $term = "%$search%";
    $params = array_merge($params, [$term, $term, $term]);
}
if ($statusFilter !== '') {
    $sql .= ' AND rq.status = ?';
    $params[] = $statusFilter;
}
if ($paymentFilter !== '') {
    $sql .= ' AND rq.payment_status = ?';
    $params[] = $paymentFilter;
}
if ($dateFilter !== '') {
    $sql .= ' AND rq.scheduled_date = ?';
    $params[] = $dateFilter;
}

$sql .= ' ORDER BY rq.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Summary Statistics (Dynamic from DB)
$stats = [
    'total' => (int)$pdo->query('SELECT COUNT(*) FROM collection_requests')->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM collection_requests WHERE status IN ('submitted','under_review')")->fetchColumn(),
    'confirmed' => (int)$pdo->query("SELECT COUNT(*) FROM collection_requests WHERE status = 'confirmed'")->fetchColumn(),
    'unpaid' => (int)$pdo->query("SELECT COUNT(*) FROM collection_requests WHERE payment_status = 'unpaid'")->fetchColumn(),
    'paid' => (int)$pdo->query("SELECT COUNT(*) FROM collection_requests WHERE payment_status = 'paid'")->fetchColumn(),
    'completed' => (int)$pdo->query("SELECT COUNT(*) FROM collection_requests WHERE status = 'completed'")->fetchColumn(),
];

$pageTitle = 'Manage Requests';
$extraCss = [asset('css/staff/manage-requests.css')];
$extraJs  = [asset('js/staff/manage-requests.js')];
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>Manage Collection Requests</h1>
    <p>Review, confirm, and coordinate waste collection requests from residents.</p>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<!-- Summary Cards -->
<section class="summary-grid">
    <div class="summary-card total">
        <span class="s-label">Total Requests</span>
        <span class="s-value"><?= $stats['total'] ?></span>
    </div>
    <div class="summary-card pending">
        <span class="s-label">Pending</span>
        <span class="s-value"><?= $stats['pending'] ?></span>
    </div>
    <div class="summary-card confirmed">
        <span class="s-label">Confirmed</span>
        <span class="s-value"><?= $stats['confirmed'] ?></span>
    </div>
    <div class="summary-card unpaid">
        <span class="s-label">Unpaid</span>
        <span class="s-value"><?= $stats['unpaid'] ?></span>
    </div>
    <div class="summary-card paid">
        <span class="s-label">Paid</span>
        <span class="s-value"><?= $stats['paid'] ?></span>
    </div>
    <div class="summary-card completed">
        <span class="s-label">Completed</span>
        <span class="s-value"><?= $stats['completed'] ?></span>
    </div>
</section>

<!-- Search & Filter Bar -->
<form method="get" class="filter-bar">
    <div class="search-box">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search resident or reference no...">
    </div>
    <select name="status">
        <option value="">All Statuses</option>
        <?php foreach (REQUEST_STATUSES as $k => $v): ?>
            <option value="<?= $k ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="payment">
        <option value="">All Payments</option>
        <option value="not_available" <?= $paymentFilter === 'not_available' ? 'selected' : '' ?>>Not Available</option>
        <option value="unpaid" <?= $paymentFilter === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
        <option value="paid" <?= $paymentFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
    </select>
    <input type="date" name="date" value="<?= e($dateFilter) ?>" title="Filter by collection date">
    <button type="submit" class="btn-primary">Filter</button>
    <?php if ($search || $statusFilter || $paymentFilter || $dateFilter): ?>
        <a href="<?= url('pages/staff/manage-requests.php') ?>" class="btn-outline">Clear</a>
    <?php endif; ?>
</form>

<!-- Requests Table -->
<div class="table-card">
    <?php if (empty($requests)): ?>
        <div class="empty-state">
            <h3>No requests found</h3>
            <p>Try adjusting your search or filters.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Resident</th>
                        <th>Details</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $rq): ?>
                    <tr>
                        <td><code><?= e($rq['reference_no']) ?></code></td>
                        <td>
                            <strong><?= e($rq['requester_name']) ?></strong><br>
                            <small><?= e($rq['purok_name']) ?></small>
                        </td>
                        <td><?= e($rq['category_name']) ?></td>
                        <td><?= e(timeAgo($rq['created_at'])) ?></td>
                        <td><?= $rq['payment_amount'] ? '₱' . number_format($rq['payment_amount'], 2) : '—' ?></td>
                        <td>
                            <span class="badge <?= $rq['payment_status'] === 'paid' ? 'badge-success' : ($rq['payment_status'] === 'unpaid' ? 'badge-warning' : 'badge-neutral') ?>">
                                <?= ucfirst(str_replace('_', ' ', $rq['payment_status'])) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= statusBadgeClass($rq['status']) ?>">
                                <?= e(statusLabel($rq['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <button type="button" class="btn-outline btn-sm" onclick='openRequestModal(<?= json_encode($rq) ?>)'>
                                Manage
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Request Details & Management Modal -->
<div id="requestModal" class="modal-overlay" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Manage Request</h2>
            <button type="button" class="close-btn" onclick="closeRequestModal()">✕</button>
        </div>
        <div class="modal-body">
            <div class="req-info">
                <p><strong>Ref:</strong> <code id="modal_ref"></code></p>
                <p><strong>Resident:</strong> <span id="modal_resident"></span></p>
                <p><strong>Service:</strong> <span id="modal_service"></span></p>
                <p><strong>Description:</strong> <span id="modal_desc"></span></p>
                <p><strong>Purok/Address:</strong> <span id="modal_loc"></span></p>
            </div>
            
            <div class="req-payment">
                <p><strong>Payment Status:</strong> <span id="modal_pay_status"></span></p>
                <p><strong>Amount:</strong> <span id="modal_pay_amount"></span></p>
                <p><strong>Transaction Ref:</strong> <span id="modal_txn_ref"></span></p>
            </div>

            <!-- Forms will be shown conditionally based on status -->
            <div id="formConfirm" style="display:none;">
                <h3>Confirm Request & Set Fee</h3>
                <form method="post" class="modal-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="op" value="confirm">
                    <input type="hidden" name="request_id" id="confirm_id">
                    <div class="form-group">
                        <label>Service Fee (₱)</label>
                        <input type="number" name="payment_amount" step="0.01" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Remarks</label>
                        <input type="text" name="staff_remarks" placeholder="Instructions for resident">
                    </div>
                    <div class="modal-actions">
                        <button type="submit" class="btn-primary">Confirm Request</button>
                    </div>
                </form>
            </div>

            <div id="formProgress" style="display:none;">
                <h3>Update Collection Progress</h3>
                <form method="post" class="modal-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="op" value="update_progress">
                    <input type="hidden" name="request_id" id="progress_id">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Collection Date</label>
                            <input type="date" name="scheduled_date" required>
                        </div>
                        <div class="form-group">
                            <label>Time</label>
                            <input type="text" name="scheduled_time" placeholder="e.g. 9:00 AM" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="scheduled">Scheduled</option>
                            <option value="in_progress">In Progress</option>
                            <option value="collected">Collected</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Update Remarks</label>
                        <input type="text" name="staff_remarks" placeholder="Optional updates">
                    </div>
                    <div class="modal-actions">
                        <button type="submit" class="btn-primary">Update Progress</button>
                    </div>
                </form>
            </div>

            <div id="statusNotice" class="status-notice" style="display:none;"></div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>