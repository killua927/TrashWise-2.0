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

// Create staff/secretary/officer accounts
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'create') {
    verifyCsrf();
    $fname = trim($_POST['first_name'] ?? '');
    $lname = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role  = $_POST['role_key'] ?? '';
    $purok = !empty($_POST['purok_id']) ? (int)$_POST['purok_id'] : null;
    $pass  = $_POST['password'] ?? '';
    $allowedRoles = ['purok_officer','barangay_secretary','staff','admin'];

    if ($fname===''||$lname===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||!in_array($role,$allowedRoles,true)||strlen($pass)<8) {
        $error = 'Invalid fields. Password must be 8+ chars.';
    } elseif ($role === 'purok_officer' && !$purok) {
        $error = 'Purok Officer must be assigned a purok.';
    } else {
        $chk = $pdo->prepare('SELECT user_id FROM users WHERE email=?');
        $chk->execute([$email]);
        if ($chk->fetch()) $error = 'Email already registered.';
        else {
            $roleStmt = $pdo->prepare('SELECT role_id FROM roles WHERE role_key=?');
            $roleStmt->execute([$role]);
            $roleId = (int)$roleStmt->fetchColumn();
            $pdo->prepare('
                INSERT INTO users (role_id, purok_id, first_name, last_name, email, password_hash, is_active, email_verified)
                VALUES (?, ?, ?, ?, ?, ?, 1, 1)
            ')->execute([$roleId, $purok, $fname, $lname, $email, password_hash($pass, PASSWORD_BCRYPT)]);
            $newId = (int)$pdo->lastInsertId();
            logAudit(currentUserId(), AUDIT_CREATE_USER, 'user', $newId, "Created $role account");
            $success = 'Account created.';
        }
    }
}

// Toggle active status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'toggle') {
    verifyCsrf();
    $id = (int)($_POST['user_id'] ?? 0);
    if ($id && $id !== currentUserId()) {
        $pdo->prepare('UPDATE users SET is_active = NOT is_active WHERE user_id=?')->execute([$id]);
        logAudit(currentUserId(), AUDIT_UPDATE_USER, 'user', $id, 'Toggled active status');
        $success = 'User status updated.';
    }
}

$rows = $pdo->query('
    SELECT u.*, r.role_key, r.role_name, p.name AS purok_name
    FROM users u JOIN roles r ON r.role_id=u.role_id
    LEFT JOIN puroks p ON p.purok_id=u.purok_id
    ORDER BY u.created_at DESC
')->fetchAll();
$puroks = getAllPuroks();
$roles = $pdo->query('SELECT * FROM roles ORDER BY role_id')->fetchAll();

$pageTitle = 'Manage Users';
$extraCss = [asset('css/admin/manage-users.css')];
$extraJs  = [asset('js/admin/manage-users.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><h1>Manage Users</h1></div>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<form method="post" class="form-card">
    <?= csrfField() ?>
    <input type="hidden" name="op" value="create">
    <h2>Create Account</h2>
    <div class="form-row">
        <div class="form-group"><label>First Name</label><input type="text" name="first_name" required></div>
        <div class="form-group"><label>Last Name</label><input type="text" name="last_name" required></div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" minlength="8" required></div>
    </div>
    <div class="form-row">
        <div class="form-group"><label>Role</label>
            <select name="role_key" required>
                <?php foreach ($roles as $r): if ($r['role_key']==='resident') continue; ?>
                    <option value="<?= e($r['role_key']) ?>"><?= e($r['role_name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="form-group"><label>Purok (for Purok Officers)</label>
            <select name="purok_id">
                <option value="">— None —</option>
                <?php foreach ($puroks as $p): ?><option value="<?= (int)$p['purok_id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
            </select></div>
    </div>
    <button type="submit" class="btn-primary">Create Account</button>
</form>

<h2 style="margin-top:2rem">All Users</h2>
<table class="table">
<thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Purok</th><th>Active</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($rows as $u): ?>
    <tr>
        <td><?= e($u['first_name'].' '.$u['last_name']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e($u['role_name']) ?></td>
        <td><?= e($u['purok_name'] ?? '—') ?></td>
        <td><?= $u['is_active'] ? 'Yes' : 'No' ?></td>
        <td>
            <?php if ((int)$u['user_id'] !== currentUserId()): ?>
            <form method="post" style="display:inline">
                <?= csrfField() ?>
                <input type="hidden" name="op" value="toggle">
                <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                <button class="btn-outline btn-sm"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
</tbody></table>
<?php include __DIR__ . '/../../includes/footer.php'; ?>