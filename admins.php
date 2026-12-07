<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Database;
use App\Services\AdminAuthService;

if (!$isSuper) {
    echo '<div class="alert alert-danger">Super Admin privileges required.</div>';
    return;
}

$adminsList = Database::getConnection()->query('SELECT id, username, full_name, role, permissions, status, last_login_at, created_at FROM admins ORDER BY role ASC, created_at DESC')->fetchAll();
$editAdmin = null;
if (!empty($_GET['edit_admin_id'])) {
    $eStmt = Database::getConnection()->prepare('SELECT id, username, full_name, role, status FROM admins WHERE id = ? LIMIT 1');
    $eStmt->execute([(int)$_GET['edit_admin_id']]);
    $editAdmin = $eStmt->fetch() ?: null;
}
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card card-modern bg-white p-4 mb-4">
            <h6 class="fw-bold text-purple mb-3">Create Admin Account</h6>
            <form method="POST" action="admin_dashboard.php?tab=admins">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="admin_create">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Username *</label>
                    <input type="text" name="username" class="form-control form-control-sm" required minlength="3" maxlength="50">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Full Name *</label>
                    <input type="text" name="full_name" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password *</label>
                    <input type="password" name="password" class="form-control form-control-sm" required minlength="8">
                    <div class="form-text">Min 8 chars, upper, lower, number, symbol.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Assigned Permissions</label>
                    <?php foreach (AdminAuthService::ALL_PERMISSIONS as $pkey => $plabel): ?>
                        <div class="form-check small">
                            <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= e($pkey) ?>" id="perm_<?= e($pkey) ?>" checked>
                            <label class="form-check-label" for="perm_<?= e($pkey) ?>"><?= e($plabel) ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="btn btn-purple btn-sm w-100">Create Admin</button>
            </form>
        </div>

        <?php if ($editAdmin): ?>
        <div class="card card-modern bg-white p-4">
            <h6 class="fw-bold text-purple mb-3">Edit Admin: <?= e($editAdmin['username']) ?></h6>
            <form method="POST" action="admin_dashboard.php?tab=admins" class="mb-3">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="admin_update">
                <input type="hidden" name="id" value="<?= (int)$editAdmin['id'] ?>">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Username</label>
                    <input type="text" name="username" class="form-control form-control-sm" required value="<?= e($editAdmin['username']) ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input type="text" name="full_name" class="form-control form-control-sm" required value="<?= e($editAdmin['full_name']) ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Role</label>
                    <select name="role" class="form-select form-select-sm">
                        <option value="admin" <?= $editAdmin['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="super_admin" <?= $editAdmin['role'] === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="active" <?= $editAdmin['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="disabled" <?= $editAdmin['status'] === 'disabled' ? 'selected' : '' ?>>Disabled</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-purple btn-sm flex-fill">Update Info</button>
                    <a href="?tab=admins" class="btn btn-outline-secondary btn-sm">Cancel</a>
                </div>
            </form>
            <hr>
            <form method="POST" action="admin_dashboard.php?tab=admins">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="admin_reset_password">
                <input type="hidden" name="id" value="<?= (int)$editAdmin['id'] ?>">
                <label class="form-label small fw-semibold">Change Password</label>
                <div class="input-group input-group-sm">
                    <input type="password" name="new_password" class="form-control" placeholder="New strong password" required minlength="8">
                    <button type="submit" class="btn btn-outline-purple">Set</button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-8">
        <div class="card card-modern bg-white p-3">
            <h6 class="fw-bold mb-3">Administrator Accounts (<?= count($adminsList) ?>)</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($adminsList as $a): ?>
                            <tr>
                                <td class="fw-semibold small">
                                    <?= e($a['username']) ?>
                                    <?php if ((int)$a['id'] === (int)$admin['id']): ?>
                                        <span class="badge bg-purple text-white" style="background:#673AB7;">You</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small"><?= e($a['full_name']) ?></td>
                                <td><span class="badge bg-<?= $a['role'] === 'super_admin' ? 'warning text-dark' : 'info text-dark' ?>"><?= e($a['role']) ?></span></td>
                                <td><span class="badge bg-<?= $a['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($a['status'])) ?></span></td>
                                <td class="small text-muted"><?= e($a['last_login_at'] ?: 'Never') ?></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="?tab=admins&edit_admin_id=<?= (int)$a['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit / Password"><i class="bi bi-pencil"></i></a>
                                        <?php if ((int)$a['id'] !== (int)$admin['id']): ?>
                                            <form method="POST" action="admin_dashboard.php?tab=admins" class="d-inline" onsubmit="return confirm('Delete administrator <?= e($a['username']) ?>?');">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="action" value="admin_delete">
                                                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
