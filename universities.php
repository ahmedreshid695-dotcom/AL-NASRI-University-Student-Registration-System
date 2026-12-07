<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Services\AdminAuthService;
use App\Services\DepartmentService;
use App\Services\UniversityService;

if (!AdminAuthService::hasPermission($admin, 'universities.manage')) {
    echo '<div class="alert alert-danger">Access Denied.</div>';
    return;
}

$search = trim((string)($_GET['search'] ?? ''));
$universities = UniversityService::getAll($search ?: null);
$editUni = !empty($_GET['edit_id']) ? UniversityService::findById((int)$_GET['edit_id']) : null;
$viewUni = !empty($_GET['view_id']) ? UniversityService::findById((int)$_GET['view_id']) : null;
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card card-modern bg-white p-4">
            <h6 class="fw-bold mb-3"><?= $editUni ? 'Edit University' : 'Add New University' ?></h6>
            <form method="POST" action="admin_dashboard.php?tab=universities">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="<?= $editUni ? 'uni_update' : 'uni_create' ?>">
                <?php if ($editUni): ?>
                    <input type="hidden" name="id" value="<?= (int)$editUni['id'] ?>">
                <?php endif; ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">University Name *</label>
                    <input type="text" name="name" class="form-control form-control-sm" required value="<?= e($editUni['name'] ?? '') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Code *</label>
                    <input type="text" name="code" class="form-control form-control-sm" required placeholder="e.g. JU, AAU" value="<?= e($editUni['code'] ?? '') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">City</label>
                    <input type="text" name="city" class="form-control form-control-sm" value="<?= e($editUni['city'] ?? '') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Website</label>
                    <input type="url" name="website" class="form-control form-control-sm" placeholder="https://..." value="<?= e($editUni['website'] ?? '') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" class="form-control form-control-sm" rows="2"><?= e($editUni['description'] ?? '') ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="active" <?= (($editUni['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= (($editUni['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-alnasri btn-sm flex-fill"><?= $editUni ? 'Update' : 'Add University' ?></button>
                    <?php if ($editUni): ?>
                        <a href="?tab=universities" class="btn btn-outline-secondary btn-sm">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if ($viewUni): ?>
            <?php $uniDepts = DepartmentService::getAll(null, (int)$viewUni['id']); ?>
            <div class="card card-modern bg-white p-4 mb-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h5 class="fw-bold mb-1"><?= e($viewUni['name']) ?> (<?= e($viewUni['code']) ?>)</h5>
                        <p class="small text-muted mb-2"><?= e($viewUni['city'] ?: 'City not set') ?> • Students: <?= (int)$viewUni['student_count'] ?> • Departments: <?= (int)$viewUni['department_count'] ?></p>
                    </div>
                    <a href="?tab=universities" class="btn btn-sm btn-outline-secondary">Close</a>
                </div>
                <h6 class="small fw-bold mt-2">Departments in this University:</h6>
                <?php if (empty($uniDepts)): ?>
                    <p class="small text-muted mb-0">No departments added yet.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($uniDepts as $ud): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span><?= e($ud['name']) ?> (<?= e($ud['code']) ?>)</span>
                                <span class="text-muted"><?= (int)$ud['student_count'] ?> students</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="card card-modern bg-white p-3">
            <form method="GET" class="d-flex gap-2 mb-3">
                <input type="hidden" name="tab" value="universities">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search universities..." value="<?= e($search) ?>">
                <button type="submit" class="btn btn-alnasri btn-sm">Search</button>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Depts</th>
                            <th>Students</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($universities)): ?>
                            <tr><td colspan="6" class="text-muted small text-center py-3">No universities found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($universities as $u): ?>
                                <tr>
                                    <td class="fw-semibold small"><?= e($u['name']) ?></td>
                                    <td class="small"><?= e($u['code']) ?></td>
                                    <td class="small"><?= (int)$u['department_count'] ?></td>
                                    <td class="small"><?= (int)$u['student_count'] ?></td>
                                    <td><span class="badge bg-<?= $u['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="?tab=universities&view_id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-info" title="View"><i class="bi bi-eye"></i></a>
                                            <a href="?tab=universities&edit_id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                            <form method="POST" action="admin_dashboard.php?tab=universities" class="d-inline">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="action" value="uni_toggle">
                                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                                <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'inactive' : 'active' ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle Status"><i class="bi bi-power"></i></button>
                                            </form>
                                            <form method="POST" action="admin_dashboard.php?tab=universities" class="d-inline" onsubmit="return confirm('Delete this university? Only works if it has no departments or students.');">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="action" value="uni_delete">
                                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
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
