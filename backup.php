<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Services\BackupService;

if (!$isSuper) {
    echo '<div class="alert alert-danger">Super Admin privileges required.</div>';
    return;
}

$history = BackupService::getHistory(30);
?>
<div class="card card-modern bg-white p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-1">Database Backup &amp; Restore</h5>
            <p class="small text-muted mb-0">Backups are stored in <code>storage/backups/</code> (protected from direct web access) with SHA-256 integrity checksums.</p>
        </div>
        <form method="POST" action="admin_dashboard.php?tab=backup">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="backup_create">
            <button type="submit" class="btn btn-alnasri"><i class="bi bi-database-down me-1"></i>Create Backup Now</button>
        </form>
    </div>
</div>

<div class="card card-modern bg-white p-3">
    <h6 class="fw-bold mb-3">Backup History</h6>
    <?php if (empty($history)): ?>
        <p class="small text-muted mb-0">No backups created yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Filename</th>
                        <th>Size</th>
                        <th>Status</th>
                        <th>Created By</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $b): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($b['filename']) ?></td>
                            <td><?= number_format((int)$b['file_size']) ?> B</td>
                            <td><span class="badge bg-<?= $b['status'] === 'success' ? 'success' : 'danger' ?>"><?= e(ucfirst($b['status'])) ?></span></td>
                            <td><?= e($b['created_by']) ?></td>
                            <td><?= e($b['created_at']) ?></td>
                            <td>
                                <?php if ($b['status'] === 'success'): ?>
                                    <div class="d-flex gap-2 align-items-center">
                                        <a href="admin_download_backup.php?file=<?= urlencode($b['filename']) ?>" class="btn btn-sm btn-outline-primary">Download</a>
                                        <form method="POST" action="admin_dashboard.php?tab=backup" class="d-flex gap-1" onsubmit="return confirm('Restore database from this backup? Current data will be overwritten.');">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="action" value="backup_restore">
                                            <input type="hidden" name="filename" value="<?= e($b['filename']) ?>">
                                            <input type="text" name="confirm_restore" class="form-control form-control-sm" style="width:95px;" placeholder="Type RESTORE" required>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Restore</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
