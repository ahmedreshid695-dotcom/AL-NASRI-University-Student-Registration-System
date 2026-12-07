<?php
declare(strict_types=1);

use App\Services\AdminAuthService;
use App\Services\StudentService;
use App\Services\UniversityService;

if (!AdminAuthService::hasPermission($admin, 'reports.view')) {
    echo '<div class="alert alert-danger">Access Denied.</div>';
    return;
}

$stats = StudentService::getRegistrationStats();
$universities = UniversityService::getAll();
$students = StudentService::listFiltered([]);
?>
<div class="adm-card p-4 mb-4 no-print">
    <h5 class="fw-bold text-purple mb-2">Reports &amp; Exports</h5>
    <p class="small text-muted mb-3">Export registered student records to CSV or Excel-compatible format, or print a formatted PDF report.</p>
    <div class="d-flex flex-wrap gap-2">
        <a href="api/reports.php?format=csv" class="btn btn-outline-purple"><i class="bi bi-filetype-csv me-1"></i>Download CSV</a>
        <a href="api/reports.php?format=excel" class="btn btn-purple"><i class="bi bi-file-earmark-excel me-1"></i>Download Excel (.xls)</a>
        <button onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print PDF</button>
    </div>
</div>

<div class="adm-card p-4">
    <h5 class="fw-bold mb-2">AL-NASRI Student Summary Report</h5>
    <p class="small text-muted mb-4">
        Generated on <?= date('M j, Y H:i') ?> &bull;
        Total Students: <strong><?= (int)$stats['total_students'] ?></strong> &bull;
        Male: <strong><?= (int)$stats['male_students'] ?></strong> &bull;
        Female: <strong><?= (int)$stats['female_students'] ?></strong>
    </p>

    <h6 class="fw-bold mb-2">Students by University</h6>
    <div class="table-responsive mb-4">
        <table class="table table-sm table-bordered small mb-0">
            <thead class="table-light"><tr><th>University</th><th>Code</th><th>Departments</th><th>Registered Students</th></tr></thead>
            <tbody>
                <?php if (empty($universities)): ?>
                    <tr><td colspan="4" class="text-muted text-center">No universities recorded.</td></tr>
                <?php else: ?>
                    <?php foreach ($universities as $u): ?>
                        <tr>
                            <td><?= e($u['name']) ?></td>
                            <td><?= e($u['code']) ?></td>
                            <td><?= (int)$u['department_count'] ?></td>
                            <td><?= (int)$u['student_count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <h6 class="fw-bold mb-2">Student Directory</h6>
    <div class="table-responsive">
        <table class="table table-sm table-bordered small mb-0">
            <thead class="table-light"><tr><th>#</th><th>Full Name</th><th>University</th><th>Department</th><th>Gender</th><th>Phone Number</th><th>Registered At</th></tr></thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr><td colspan="7" class="text-muted text-center">No students registered yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $idx => $s): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><?= e($s['full_name']) ?></td>
                            <td><?= e($s['university_name']) ?></td>
                            <td><?= e($s['department_name']) ?></td>
                            <td><?= e($s['gender']) ?></td>
                            <td><?= e($s['phone']) ?></td>
                            <td><?= e($s['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
