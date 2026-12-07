<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Services\AdminAuthService;
use App\Services\DepartmentService;
use App\Services\UniversityService;

if (!AdminAuthService::hasPermission($admin, 'departments.manage')) {
    echo '<div class="alert alert-danger">Access Denied.</div>';
    return;
}

$search = trim((string)($_GET['search'] ?? ''));
$filterUni = (int)($_GET['university_id'] ?? 0);
$universities = UniversityService::getAll();
$departments = DepartmentService::getAll($search ?: null, $filterUni ?: null);
$editDept = !empty($_GET['edit_id']) ? DepartmentService::findById((int)$_GET['edit_id']) : null;
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card card-modern bg-white p-4">
            <h6 class="fw-bold mb-3"><?= $editDept ? 'Edit Department' : 'Add New Department' ?></h6>
            <form method="POST" action="admin_dashboard.php?tab=departments">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="<?= $editDept ? 'dept_update' : 'dept_create' ?>">
                <?php if ($editDept): ?>
                    <input type="hidden" name="id" value="<?= (int)$editDept['id'] ?>">
                <?php endif; ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">University *</label>
                    <select name="university_id" class="form-select form-select-sm" required>
                        <option value="">-- Select University --</option>
                        <?php foreach ($universities as $u): ?>
                            <option value="<?= (int)$u['id'] ?>" <?= ((int)($editDept['university_id'] ?? 0) === (int)$u['id']) ? 'selected' : '' ?>>
                                <?= e($u['name']) ?> (<?= e($u['code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Department Name *</label>
                    <input type="text" name="name" class="form-control form-control-sm" required value="<?= e($editDept['name'] ?? '') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Code *</label>
                    <input type="text" name="code" class="form-control form-control-sm" required placeholder="e.g. CS, ENG" value="<?= e($editDept['code'] ?? '') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" class="form-control form-control-sm" rows="2"><?= e($editDept['description'] ?? '') ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="active" <?= (($editDept['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= (($editDept['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-alnasri btn-sm flex-fill"><?= $editDept ? 'Update' : 'Add Department' ?></button>
                    <?php if ($editDept): ?>
                        <a href="?tab=departments" class="btn btn-outline-secondary btn-sm">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card card-modern bg-white p-3">
            <form method="GET" class="row g-2 mb-3">
                <input type="hidden" name="tab" value="departments">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search departments..." value="<?= e($search) ?>">
                </div>
                <div class="col-md-5">
                    <select name="university_id" class="form-select form-select-sm">
                        <option value="">All Universities</option>
                        <?php foreach ($universities as $u): ?>
                            <option value="<?= (int)$u['id'] ?>" <?= $filterUni === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-alnasri btn-sm w-100">Filter</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Department</th>
                            <th>Code</th>
                            <th>University</th>
                            <th>Students</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($departments)): ?>
                            <tr><td colspan="6" class="text-muted small text-center py-3">No departments found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($departments as $d): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= e($d['name']) ?></td>
                                    <td class="small"><?= e($d['code']) ?></td>
                                    <td class="small"><?= e($d['university_name']) ?></td>
                                    <td class="small"><?= (int)$d['student_count'] ?></td>
                                    <td><span class="badge bg-<?= $d['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($d['status'])) ?></span></td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="?tab=departments&edit_id=<?= (int)$d['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                            <form method="POST" action="admin_dashboard.php?tab=departments" class="d-inline">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="action" value="dept_toggle">
                                                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                                <input type="hidden" name="status" value="<?= $d['status'] === 'active' ? 'inactive' : 'active' ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle Status"><i class="bi bi-power"></i></button>
                                            </form>
                                            <form method="POST" action="admin_dashboard.php?tab=departments" class="d-inline" onsubmit="return confirm('Delete this department?');">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="action" value="dept_delete">
                                                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
