<?php
declare(strict_types=1);

use App\Services\SecurityService;

if (!$isSuper) {
    echo '<div class="alert alert-danger">Super Admin privileges required.</div>';
    return;
}

$search = trim((string)($_GET['search'] ?? ''));
$actionFilter = trim((string)($_GET['action_filter'] ?? ''));
$logs = SecurityService::getActivityLogs(['search' => $search, 'action' => $actionFilter], 150);
?>
<div class="card card-modern bg-white p-3 mb-3">
    <form method="GET" class="row g-2">
        <input type="hidden" name="tab" value="logs">
        <div class="col-md-5">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search username, action, or details..." value="<?= e($search) ?>">
        </div>
        <div class="col-md-4">
            <input type="text" name="action_filter" class="form-control form-control-sm" placeholder="Exact action (optional)" value="<?= e($actionFilter) ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-alnasri btn-sm flex-fill">Filter Logs</button>
            <a href="?tab=logs" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card card-modern bg-white p-3">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Time</th>
                    <th>Admin</th>
                    <th>Action</th>
                    <th>Target</th>
                    <th>Details</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">No activity logs found.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $l): ?>
                        <tr>
                            <td><?= e($l['created_at']) ?></td>
                            <td class="fw-semibold"><?= e($l['admin_username']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= e($l['action']) ?></span></td>
                            <td><?= e(($l['target_type'] ?? '') . ($l['target_id'] ? ' #' . $l['target_id'] : '')) ?></td>
                            <td><?= e($l['details']) ?></td>
                            <td><?= e($l['ip_address']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
