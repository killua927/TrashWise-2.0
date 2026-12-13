<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
startSecureSession();
requireRole(ROLE_BARANGAY_SECRETARY);

$pdo = db();
$error = null;
$success = null;

$allowedRoles = ['resident', 'purok_officer'];

// Handle Create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'create') {
    verifyCsrf();
    $fname = trim($_POST['first_name'] ?? '');
    $lname = trim($_POST['last_name'] ?? '');
    $uname = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role  = $_POST['role_key'] ?? '';
    $purok = !empty($_POST['purok_id']) ? (int)$_POST['purok_id'] : null;
    $pass  = $_POST['password'] ?? '';

    if ($fname===''||$lname===''||$uname===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||!in_array($role,$allowedRoles,true)||strlen($pass)<8) {
        $error = 'Invalid fields. Password must be 8+ chars and role must be Resident or Purok Officer.';
    } elseif ($role === 'purok_officer' && !$purok) {
        $error = 'Purok Officer must be assigned a purok.';
    } else {
        $chk = $pdo->prepare('SELECT user_id FROM users WHERE email=? OR username=?');
        $chk->execute([$email, $uname]);
        if ($chk->fetch()) $error = 'Email or Username already registered.';
        else {
            $roleStmt = $pdo->prepare('SELECT role_id FROM roles WHERE role_key=?');
            $roleStmt->execute([$role]);
            $roleId = (int)$roleStmt->fetchColumn();
            $pdo->prepare('
                INSERT INTO users (role_id, purok_id, first_name, last_name, username, email, password_hash, is_active, email_verified, is_self_registered)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1, 0)
            ')->execute([$roleId, $purok, $fname, $lname, $uname, $email, password_hash($pass, PASSWORD_BCRYPT)]);
            $success = 'Account created successfully.';
        }
    }
}

// Handle Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'edit') {
    verifyCsrf();
    $id = (int)($_POST['user_id'] ?? 0);
    
    // Security: Ensure user is in allowed roles
    $check = $pdo->prepare('SELECT u.user_id FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.user_id = ? AND r.role_key IN ("resident", "purok_officer")');
    $check->execute([$id]);
    if (!$check->fetch()) {
        $error = 'Access Denied: You can only edit Residents and Purok Officers.';
    } else {
        $fname = trim($_POST['first_name'] ?? '');
        $lname = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $purok = !empty($_POST['purok_id']) ? (int)$_POST['purok_id'] : null;
        $pdo->prepare('UPDATE users SET first_name=?, last_name=?, email=?, purok_id=? WHERE user_id=?')
            ->execute([$fname, $lname, $email, $purok, $id]);
        $success = 'User updated successfully.';
    }
}

// Handle Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'toggle') {
    verifyCsrf();
    $id = (int)($_POST['user_id'] ?? 0);
    $pdo->prepare('UPDATE users SET is_active = NOT is_active WHERE user_id=?')->execute([$id]);
    $success = 'User status updated.';
}

// Fetch only Residents and Purok Officers
$rows = $pdo->query('
    SELECT u.*, r.role_key, r.role_name, p.name AS purok_name
    FROM users u 
    JOIN roles r ON r.role_id=u.role_id
    LEFT JOIN puroks p ON p.purok_id=u.purok_id
    WHERE r.role_key IN ("resident", "purok_officer")
    ORDER BY u.created_at DESC
')->fetchAll();
$puroks = getAllPuroks();

$pageTitle = 'Manage Users';
$extraCss = [asset('css/barangay-secretary/manage-users.css')];
$extraJs  = [asset('js/barangay-secretary/manage-users.js')];
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Manage Residents & Officers</h1>
    <p>Create and manage accounts for Residents and Purok Officers only.</p>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<div class="admin-card">
    <h2>Create New Account</h2>
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="op" value="create">
        <div class="form-row">
            <div class="form-group"><label>First Name</label><input type="text" name="first_name" required></div>
            <div class="form-group"><label>Last Name</label><input type="text" name="last_name" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Username</label><input type="text" name="username" required></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Password</label><input type="password" name="password" minlength="8" required></div>
            <div class="form-group">
                <label>Role</label>
                <select name="role_key" required>
                    <option value="resident">Resident</option>
                    <option value="purok_officer">Purok Officer</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Purok (Required for Purok Officers)</label>
            <select name="purok_id">
                <option value="">— None —</option>
                <?php foreach ($puroks as $p): ?><option value="<?= (int)$p['purok_id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn-primary">Create Account</button>
    </form>
</div>

<div class="table-card">
    <h2>All Managed Users</h2>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr><th>Name</th><th>Account Details</th><th>Role</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $u): ?>
                <tr>
                    <td>
                        <div class="user-cell">
                            <span class="avatar"><?= e(strtoupper(substr($u['first_name'],0,1) . substr($u['last_name'],0,1))) ?></span>
                            <div><strong><?= e($u['first_name'].' '.$u['last_name']) ?></strong><small>@<?= e($u['username']) ?></small></div>
                        </div>
                    </td>
                    <td><?= e($u['email']) ?><br><small><?= e($u['purok_name'] ?? 'No Purok') ?></small></td>
                    <td><span class="badge badge-neutral"><?= e($u['role_name']) ?></span></td>
                    <td><span class="badge <?= $u['is_active'] ? 'badge-success' : 'badge-danger' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <button class="btn-icon" onclick='openEditModal(<?= json_encode($u) ?>)' title="Edit">✏️</button>
                        <form method="post" style="display:inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="op" value="toggle">
                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                            <button class="btn-icon" title="Toggle Status">🔄</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal-overlay" style="display:none;">
    <div class="modal-content">
        <h2>Edit User</h2>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="op" value="edit">
            <input type="hidden" name="user_id" id="edit_id">
            <div class="form-row">
                <div class="form-group"><label>First Name</label><input type="text" name="first_name" id="edit_fname" required></div>
                <div class="form-group"><label>Last Name</label><input type="text" name="last_name" id="edit_lname" required></div>
            </div>
            <div class="form-group"><label>Email</label><input type="email" name="email" id="edit_email" required></div>
            <div class="form-group">
                <label>Purok</label>
                <select name="purok_id" id="edit_purok">
                    <option value="">— None —</option>
                    <?php foreach ($puroks as $p): ?><option value="<?= (int)$p['purok_id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-outline" onclick="document.getElementById('editModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>