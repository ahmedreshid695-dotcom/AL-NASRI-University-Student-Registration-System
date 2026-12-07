<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Services\AdminAuthService;
use App\Services\DepartmentService;
use App\Services\StudentService;
use App\Services\UniversityService;

if (!AdminAuthService::hasPermission($admin, 'students.view')) {
    echo '<div class="alert alert-danger">Access Denied.</div>';
    return;
}

$filters = [
    'search'        => trim((string)($_GET['search'] ?? '')),
    'university_id' => (int)($_GET['university_id'] ?? 0),
    'department_id' => (int)($_GET['department_id'] ?? 0),
    'gender'        => (string)($_GET['gender'] ?? ''),
];
$page = max(1, (int)($_GET['page'] ?? 1));
$paged = StudentService::listPaginated($filters, $page, 15);
$students = $paged['rows'];

$universities = UniversityService::getAll();
$departments = DepartmentService::getAll(null, $filters['university_id'] > 0 ? $filters['university_id'] : null);
$canEdit = AdminAuthService::hasPermission($admin, 'students.edit');
$canDelete = AdminAuthService::hasPermission($admin, 'students.delete');
$canReport = AdminAuthService::hasPermission($admin, 'reports.view');

$editStudent = ($canEdit && !empty($_GET['edit_id'])) ? StudentService::findById((int)$_GET['edit_id']) : null;
$viewStudent = !empty($_GET['view_id']) ? StudentService::findById((int)$_GET['view_id']) : null;
?>

<?php if ($viewStudent): ?>
<div class="card card-modern bg-white p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold text-purple mb-0">Student Details</h5>
        <a href="?tab=students" class="btn btn-sm btn-outline-secondary">Close</a>
    </div>
    <div class="row g-3 small">
        <div class="col-md-4"><span class="text-muted d-block">Record ID</span><strong>#<?= (int)$viewStudent['id'] ?></strong></div>
        <div class="col-md-4"><span class="text-muted d-block">Full Name</span><strong><?= e($viewStudent['full_name']) ?></strong></div>
        <div class="col-md-4"><span class="text-muted d-block">Gender</span><strong><?= e($viewStudent['gender']) ?></strong></div>
        <div class="col-md-4"><span class="text-muted d-block">Phone Number</span><strong><?= e($viewStudent['phone']) ?></strong></div>
        <div class="col-md-4"><span class="text-muted d-block">University</span><strong><?= e($viewStudent['university_name']) ?></strong></div>
        <div class="col-md-4"><span class="text-muted d-block">Department</span><strong><?= e($viewStudent['department_name']) ?></strong></div>
        <div class="col-md-4"><span class="text-muted d-block">Registered At</span><strong><?= e($viewStudent['created_at']) ?></strong></div>
    </div>
</div>
<?php endif; ?>

<?php if ($editStudent): ?>
<div class="card card-modern bg-white p-4 mb-4">
    <h5 class="fw-bold text-purple mb-3">Edit Student #<?= (int)$editStudent['id'] ?></h5>
    <form method="POST" action="admin_dashboard.php?tab=students">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="student_update">
        <input type="hidden" name="id" value="<?= (int)$editStudent['id'] ?>">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Full Name</label>
                <input type="text" name="full_name" class="form-control" required value="<?= e($editStudent['full_name']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">University</label>
                <select id="university_id" name="university_id" class="form-select" required>
                    <?php foreach ($universities as $u): ?>
                        <option value="<?= (int)$u['id'] ?>" <?= ((int)$editStudent['university_id'] === (int)$u['id']) ? 'selected' : '' ?>><?= e($u['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Department</label>
                <select id="department_id" name="department_id" class="form-select" data-selected="<?= (int)$editStudent['department_id'] ?>" required></select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Gender</label>
                <select name="gender" class="form-select" required>
                    <option value="Male" <?= $editStudent['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                    <option value="Female" <?= $editStudent['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Phone Number</label>
                <input type="text" name="phone" class="form-control" required value="<?= e($editStudent['phone']) ?>">
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-purple">Save Changes</button>
                <a href="?tab=students" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card card-modern bg-white p-3 mb-4 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="tab" value="students">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Search Name or Phone</label>
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Full name or phone" value="<?= e($filters['search']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">University</label>
            <select name="university_id" class="form-select form-select-sm">
                <option value="">All Universities</option>
                <?php foreach ($universities as $u): ?>
                    <option value="<?= (int)$u['id'] ?>" <?= $filters['university_id'] === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Department</label>
            <select name="department_id" class="form-select form-select-sm">
                <option value="">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= $filters['department_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Gender</label>
            <select name="gender" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="Male" <?= $filters['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= $filters['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-purple btn-sm flex-fill">Filter</button>
            <a href="?tab=students" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card card-modern bg-white p-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h6 class="fw-bold mb-0">Registered Students (<?= (int)$paged['total'] ?>)</h6>
        <div class="d-flex gap-2 no-print">
            <?php if ($canEdit): ?>
                <button class="btn btn-sm btn-outline-purple" type="button" data-bs-toggle="collapse" data-bs-target="#addStudentBox">
                    <i class="bi bi-person-plus me-1"></i>Add Student
                </button>
            <?php endif; ?>
            <?php if ($canReport): ?>
                <a href="api/reports.php?format=csv&<?= e(http_build_query($filters)) ?>" class="btn btn-sm btn-outline-purple"><i class="bi bi-filetype-csv me-1"></i>Export CSV</a>
                <a href="api/reports.php?format=excel&<?= e(http_build_query($filters)) ?>" class="btn btn-sm btn-purple"><i class="bi bi-file-earmark-excel me-1"></i>Export Excel</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($canEdit): ?>
    <div class="collapse mb-3 no-print" id="addStudentBox">
        <form method="POST" action="admin_dashboard.php?tab=students" class="p-3 rounded-3 border bg-light">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="student_create">
            <h6 class="fw-bold text-purple mb-3">Add Student Manually</h6>
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Full Name *</label>
                    <input type="text" name="full_name" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">University *</label>
                    <input type="text" name="university" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Department *</label>
                    <input type="text" name="department" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Gender *</label>
                    <select name="gender" class="form-select form-select-sm" required>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Phone Number *</label>
                    <input type="tel" name="phone" class="form-control form-control-sm" required placeholder="0912345678">
                </div>
                <div class="col-md-8 d-flex align-items-end justify-content-end">
                    <button type="submit" class="btn btn-purple btn-sm">Save Student</button>
                </div>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php if (empty($students)): ?>
        <p class="text-muted small mb-0">No student records found.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>University</th>
                        <th>Department</th>
                        <th>Gender</th>
                        <th>Phone Number</th>
                        <th>Registered At</th>
                        <th class="no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $rowOffset = ($paged['page'] - 1) * $paged['per_page']; ?>
                    <?php foreach ($students as $idx => $s): ?>
                        <tr>
                            <td class="small fw-semibold"><?= $rowOffset + $idx + 1 ?></td>
                            <td><?= e($s['full_name']) ?></td>
                            <td class="small"><?= e($s['university_name']) ?></td>
                            <td class="small"><?= e($s['department_name']) ?></td>
                            <td class="small"><?= e($s['gender']) ?></td>
                            <td class="small"><?= e($s['phone']) ?></td>
                            <td class="small text-muted"><?= e($s['created_at']) ?></td>
                            <td class="no-print">
                                <div class="d-flex gap-1">
                                    <a href="?tab=students&view_id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-info" title="View Details"><i class="bi bi-eye"></i></a>
                                    <?php if ($canEdit): ?>
                                        <a href="?tab=students&edit_id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="admin_dashboard.php?tab=students" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this student record?');">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="action" value="student_delete">
                                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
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

        <?php if ($paged['pages'] > 1): ?>
            <nav class="mt-3 no-print">
                <ul class="pagination pagination-sm mb-0 justify-content-end">
                    <?php for ($p = 1; $p <= $paged['pages']; $p++): ?>
                        <?php $q = array_merge(['tab' => 'students', 'page' => $p], array_filter($filters)); ?>
                        <li class="page-item <?= $p === $paged['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= e(http_build_query($q)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
