<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_ADMIN);

$pdo = db();
$error = null;
$success = null;

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $op = $_POST['op'] ?? '';
    $id = (int)($_POST['suggestion_id'] ?? 0);

    if ($op === 'archive') {
        $pdo->prepare('UPDATE suggestions SET status = "archived" WHERE suggestion_id = ?')->execute([$id]);
        $success = 'Suggestion archived.';
    } elseif ($op === 'delete') {
        $pdo->prepare('DELETE FROM suggestions WHERE suggestion_id = ?')->execute([$id]);
        $success = 'Suggestion deleted.';
    }
    redirect('/pages/admin/suggestions.php');
}

$suggestions = $pdo->query('
    SELECT s.*, CONCAT(u.first_name, " ", u.last_name) AS user_name 
    FROM suggestions s 
    LEFT JOIN users u ON u.user_id = s.user_id 
    ORDER BY s.created_at DESC
')->fetchAll();

$pageTitle = 'User Suggestions';
$extraCss = [asset('css/admin/suggestions.css')];
$extraJs  = [asset('js/admin/suggestions.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>User Suggestions</h1>
    <p>Feedback and suggestions submitted by visitors and residents.</p>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="suggestion-grid">
    <?php if (empty($suggestions)): ?>
        <div class="empty-state">
            <span>💡</span>
            <h3>No suggestions yet</h3>
            <p>When users submit feedback, it will appear here.</p>
        </div>
    <?php else: ?>
        <?php foreach ($suggestions as $s): ?>
        <div class="suggestion-card <?= $s['status'] ?>">
            <div class="sug-header">
                <div>
                    <strong><?= e($s['user_name'] ?? 'Guest Visitor') ?></strong>
                    <span class="sug-email"><?= e($s['email']) ?></span>
                </div>
                <span class="badge <?= $s['status'] === 'pending' ? 'badge-warning' : 'badge-neutral' ?>">
                    <?= ucfirst($s['status']) ?>
                </span>
            </div>
            <div class="sug-body">
                <p><?= nl2br(e($s['message'])) ?></p>
            </div>
            <div class="sug-footer">
                <small>Submitted <?= e(timeAgo($s['created_at'])) ?></small>
                <div class="action-buttons">
                    <?php if ($s['status'] === 'pending'): ?>
                    <form method="post" style="display:inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="op" value="archive">
                        <input type="hidden" name="suggestion_id" value="<?= (int)$s['suggestion_id'] ?>">
                        <button type="submit" class="btn-outline btn-sm">Mark Reviewed</button>
                    </form>
                    <?php endif; ?>
                    <form method="post" style="display:inline" onsubmit="return confirm('Delete this suggestion?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="op" value="delete">
                        <input type="hidden" name="suggestion_id" value="<?= (int)$s['suggestion_id'] ?>">
                        <button type="submit" class="btn-icon text-danger" title="Delete">🗑️</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>