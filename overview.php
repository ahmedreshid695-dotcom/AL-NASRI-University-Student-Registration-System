<?php
declare(strict_types=1);

use App\Services\AdminAuthService;
use App\Services\SecurityService;
use App\Services\StudentService;

$stats = StudentService::getRegistrationStats();
$recentStudents = StudentService::getRecentRegistrations(8);
$uniDist = StudentService::getUniversityDistribution(8);
$deptDist = StudentService::getDepartmentDistribution(8);
$recentLogs = SecurityService::getActivityLogs([], 6);
$canEdit = AdminAuthService::hasPermission($admin, 'students.edit');
?>

<!-- Gradient Statistic Cards -->
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Total Students', $stats['total_students'], 'bi-people-fill', 'adm-stat-1'],
        ['Male Students', $stats['male_students'], 'bi-gender-male', 'adm-stat-2'],
        ['Female Students', $stats['female_students'], 'bi-gender-female', 'adm-stat-3'],
        ['Total Universities', $stats['total_universities'], 'bi-building', 'adm-stat-4'],
        ['Total Departments', $stats['total_departments'], 'bi-diagram-3-fill', 'adm-stat-5'],
    ];
    foreach ($cards as [$label, $val, $icon, $cls]):
    ?>
        <div class="col-6 col-md-4 col-xl">
            <div class="adm-stat-card <?= e($cls) ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small opacity-75 mb-1"><?= e($label) ?></div>
                        <div class="fs-2 fw-bold lh-1"><?= (int)$val ?></div>
                    </div>
                    <div class="adm-stat-icon">
                        <i class="bi <?= e($icon) ?>"></i>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Analytics Charts -->
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="adm-card p-4 h-100">
            <h6 class="fw-bold mb-3">Gender Distribution</h6>
            <div style="height: 230px;">
                <canvas id="genderChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="adm-card p-4 h-100">
            <h6 class="fw-bold mb-3">Students by University</h6>
            <div style="height: 230px;">
                <canvas id="uniChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="adm-card p-4 h-100">
            <h6 class="fw-bold mb-3">Students by Department</h6>
            <div style="height: 230px;">
                <canvas id="deptChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Students & Latest Activity -->
<div class="row g-4">
    <div class="col-lg-8">
        <div class="adm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Recent Registrations</h6>
                <a href="?tab=students" class="btn btn-sm btn-outline-purple">Manage All Students</a>
            </div>
            <?php if (empty($recentStudents)): ?>
                <p class="text-muted small mb-0">No student registrations recorded yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Full Name</th>
                                <th>University</th>
                                <th>Department</th>
                                <th>Gender</th>
                                <th>Phone Number</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentStudents as $idx => $s): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= $idx + 1 ?></td>
                                    <td class="fw-medium"><?= e($s['full_name']) ?></td>
                                    <td class="small"><?= e($s['university_name']) ?></td>
                                    <td class="small"><?= e($s['department_name']) ?></td>
                                    <td class="small"><?= e($s['gender']) ?></td>
                                    <td class="small"><?= e($s['phone']) ?></td>
                                    <td class="small text-muted"><?= e(date('M j, Y', strtotime((string)$s['created_at']))) ?></td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="?tab=students&view_id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-info" title="View"><i class="bi bi-eye"></i></a>
                                            <?php if ($canEdit): ?>
                                                <a href="?tab=students&edit_id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="adm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Latest System Activity</h6>
                <a href="?tab=notifications" class="small text-purple text-decoration-none fw-medium">View all</a>
            </div>
            <?php if (empty($recentLogs)): ?>
                <p class="text-muted small mb-0">No activity recorded yet.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($recentLogs as $log): ?>
                        <li class="list-group-item px-0">
                            <div class="fw-semibold"><?= e($log['action']) ?></div>
                            <div class="text-muted"><?= e($log['admin_username']) ?> &bull; <?= e(date('M j, H:i', strtotime((string)$log['created_at']))) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const maleCount = <?= (int)$stats['male_students'] ?>;
    const femaleCount = <?= (int)$stats['female_students'] ?>;
    const uniLabels = <?= json_encode(array_column($uniDist, 'name')) ?>;
    const uniCounts = <?= json_encode(array_map('intval', array_column($uniDist, 'total'))) ?>;
    const deptLabels = <?= json_encode(array_column($deptDist, 'name')) ?>;
    const deptCounts = <?= json_encode(array_map('intval', array_column($deptDist, 'total'))) ?>;

    new Chart(document.getElementById('genderChart'), {
        type: 'doughnut',
        data: {
            labels: ['Male', 'Female'],
            datasets: [{
                data: [maleCount, femaleCount],
                backgroundColor: ['#673AB7', '#A855F7'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    new Chart(document.getElementById('uniChart'), {
        type: 'bar',
        data: {
            labels: uniLabels.length ? uniLabels : ['No Data'],
            datasets: [{
                label: 'Students',
                data: uniCounts.length ? uniCounts : [0],
                backgroundColor: '#673AB7',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    new Chart(document.getElementById('deptChart'), {
        type: 'bar',
        data: {
            labels: deptLabels.length ? deptLabels : ['No Data'],
            datasets: [{
                label: 'Students',
                data: deptCounts.length ? deptCounts : [0],
                backgroundColor: '#7C3AED',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
});
</script>
