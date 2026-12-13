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

// Handle Create User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'create') {
    verifyCsrf();
    $fname = trim($_POST['first_name'] ?? '');
    $lname = trim($_POST['last_name'] ?? '');
    $uname = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role  = $_POST['role_key'] ?? '';
    $purok = !empty($_POST['purok_id']) ? (int)$_POST['purok_id'] : null;
    $pass  = $_POST['password'] ?? '';
    $allowedRoles = ['purok_officer','barangay_secretary','staff','admin'];

    if ($fname===''||$lname===''||$uname===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||!in_array($role,$allowedRoles,true)||strlen($pass)<8) {
        $error = 'Invalid fields. Password must be 8+ chars.';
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
            
            $newId = (int)$pdo->lastInsertId();
            logAudit(currentUserId(), AUDIT_CREATE_USER, 'user', $newId, "Created $role account");
            $success = 'Account created successfully.';
        }
    }
}

// Handle Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'edit') {
    verifyCsrf();
    $id = (int)($_POST['user_id'] ?? 0);
    
    $check = $pdo->prepare('SELECT is_self_registered FROM users WHERE user_id = ?');
    $check->execute([$id]);
    $targetUser = $check->fetch();

    if (!$targetUser) {
        $error = 'User not found.';
    } elseif ((int)$targetUser['is_self_registered'] === 1) {
        $error = 'Access Denied: Cannot edit self-registered accounts.';
    } else {
        $fname = trim($_POST['first_name'] ?? '');
        $lname = trim($_POST['last_name'] ?? '');
        $uname = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $purok = !empty($_POST['purok_id']) ? (int)$_POST['purok_id'] : null;
        
        $chk = $pdo->prepare('SELECT user_id FROM users WHERE (email=? OR username=?) AND user_id != ?');
        $chk->execute([$email, $uname, $id]);
        if ($chk->fetch()) {
            $error = 'Email or Username is already taken by another account.';
        } else {
            $pdo->prepare('UPDATE users SET first_name=?, last_name=?, username=?, email=?, purok_id=? WHERE user_id=?')
                ->execute([$fname, $lname, $uname, $email, $purok, $id]);
            
            logAudit(currentUserId(), AUDIT_UPDATE_USER, 'user', $id, 'Updated user details');
            $success = 'User updated successfully.';
        }
    }
}

// Handle Toggle Active
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'toggle') {
    verifyCsrf();
    $id = (int)($_POST['user_id'] ?? 0);
    
    $check = $pdo->prepare('SELECT is_self_registered FROM users WHERE user_id = ?');
    $check->execute([$id]);
    $targetUser = $check->fetch();
    
    if ($targetUser && (int)$targetUser['is_self_registered'] === 0 && $id !== currentUserId()) {
        $pdo->prepare('UPDATE users SET is_active = NOT is_active WHERE user_id=?')->execute([$id]);
        logAudit(currentUserId(), AUDIT_UPDATE_USER, 'user', $id, 'Toggled active status');
        $success = 'User status updated.';
    } else {
        $error = 'Cannot modify this account.';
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
<!-- PAGE HEADER -->
<div class="page-head">
    <div>
        <h1>Manage Users</h1>
        <p>Create accounts, manage system access, and view registered users.</p>
    </div>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>

<!-- CREATE USER FORM -->
<div class="admin-card">
    <h2>Create New Account</h2>
    <form method="post" id="createForm">
        <?= csrfField() ?>
        <input type="hidden" name="op" value="create">
        <div class="form-row">
            <div class="form-group"><label>First Name</label><input type="text" name="first_name" required></div>
            <div class="form-group"><label>Last Name</label><input type="text" name="last_name" required></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Username</label>
                <div class="input-wrapper">
                    <input type="text" name="username" id="create_username" required>
                    <span class="validation-icon" id="create_username_icon"></span>
                </div>
                <small class="validation-msg" id="create_username_msg"></small>
            </div>
            <div class="form-group">
                <label>Email</label>
                <div class="input-wrapper">
                    <input type="email" name="email" id="create_email" required>
                    <span class="validation-icon" id="create_email_icon"></span>
                </div>
                <small class="validation-msg" id="create_email_msg"></small>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Password</label><input type="password" name="password" minlength="8" required></div>
            <div class="form-group">
                <label>Role</label>
                <select name="role_key" required>
                    <?php foreach ($roles as $r): if ($r['role_key']==='resident') continue; ?>
                        <option value="<?= e($r['role_key']) ?>"><?= e($r['role_name']) ?></option>
                    <?php endforeach; ?>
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
        <button type="submit" class="btn-primary" id="createBtn">Create Account</button>
    </form>
</div>

<!-- USERS TABLE WITH FILTERS -->
<div class="table-card">
    <!-- Filter Header -->
    <div class="filter-header">
        <div class="filter-title">
            <h2>All Registered Users</h2>
            <span class="total-count" id="userCountDisplay">Showing <?= count($rows) ?> users</span>
        </div>
        
        <div class="filter-controls">
            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" id="searchInput" placeholder="Search name, email, or username...">
            </div>
            <div class="select-box">
                <select id="filterRole">
                    <option value="">All Roles</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= e($r['role_name']) ?>"><?= e($r['role_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="select-box">
                <select id="filterPurok">
                    <option value="">All Puroks</option>
                    <?php foreach ($puroks as $p): ?>
                        <option value="<?= e($p['name']) ?>"><?= e($p['name']) ?></option>
                    <?php endforeach; ?>
                    <option value="No Purok">Unassigned</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="table-responsive">
        <table class="table" id="usersTable">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Account Details</th>
                    <th>Role</th>
                    <th>Purok</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $u): ?>
                <tr class="user-row" 
                    data-name="<?= e(strtolower($u['first_name'].' '.$u['last_name'])) ?>"
                    data-email="<?= e(strtolower($u['email'])) ?>"
                    data-username="<?= e(strtolower($u['username'])) ?>"
                    data-role="<?= e($u['role_name']) ?>"
                    data-purok="<?= e($u['purok_name'] ?? 'No Purok') ?>">
                    <td>
                        <div class="user-cell">
                            <span class="avatar"><?= e(strtoupper(substr($u['first_name'],0,1) . substr($u['last_name'],0,1))) ?></span>
                            <div>
                                <strong><?= e($u['first_name'].' '.$u['last_name']) ?></strong>
                                <small>@<?= e($u['username']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="email-cell">
                            <?= e($u['email']) ?>
                        </div>
                    </td>
                    <td><span class="badge badge-neutral"><?= e($u['role_name']) ?></span></td>
                    <td><?= e($u['purok_name'] ?? '—') ?></td>
                    <td>
                        <?php if ($u['is_active']): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <?php if ((int)$u['user_id'] !== currentUserId()): ?>
                                <?php if ((int)$u['is_self_registered'] === 0): ?>
                                    <button type="button" class="btn-icon btn-edit" onclick='openEditModal(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit User">✏️</button>
                                    <form method="post" style="display:inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="op" value="toggle">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                        <button type="submit" class="btn-icon btn-toggle" title="Toggle Status"><?= $u['is_active'] ? '🚫' : '✅' ?></button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge badge-warning" title="Self-registered accounts cannot be edited by admin">🔒 Locked</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge badge-info">You</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div id="noResults" style="display:none; text-align:center; padding: 3rem 2rem; color: var(--gray-500);">
        <span style="font-size: 2rem; display: block; margin-bottom: 1rem;">🔍</span>
        <h3 style="margin: 0 0 0.5rem; color: var(--gray-700);">No users found</h3>
        <p>Try adjusting your search or filters.</p>
    </div>
</div>

<!-- EDIT MODAL -->
<div id="editModal" class="modal-overlay" style="display:none;">
    <div class="modal-content">
        <h2>Edit User</h2>
        <form method="post" id="editForm">
            <?= csrfField() ?>
            <input type="hidden" name="op" value="edit">
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="form-row">
                <div class="form-group"><label>First Name</label><input type="text" name="first_name" id="edit_first_name" required></div>
                <div class="form-group"><label>Last Name</label><input type="text" name="last_name" id="edit_last_name" required></div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-wrapper">
                        <input type="text" name="username" id="edit_username" required>
                        <span class="validation-icon" id="edit_username_icon"></span>
                    </div>
                    <small class="validation-msg" id="edit_username_msg"></small>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <div class="input-wrapper">
                        <input type="email" name="email" id="edit_email" required>
                        <span class="validation-icon" id="edit_email_icon"></span>
                    </div>
                    <small class="validation-msg" id="edit_email_msg"></small>
                </div>
            </div>
            <div class="form-group">
                <label>Purok</label>
                <select name="purok_id" id="edit_purok_id">
                    <option value="">— None —</option>
                    <?php foreach ($puroks as $p): ?><option value="<?= (int)$p['purok_id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-outline" onclick="closeEditModal()">Cancel</button>
                <button type="submit" class="btn-primary" id="editBtn">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>