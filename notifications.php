<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Services\SecurityService;

$alerts = SecurityService::getRecentAlerts(25);
$logs = SecurityService::getActivityLogs([], 25);
?>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="adm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0"><i class="bi bi-bell-fill text-purple me-1"></i>System &amp; Security Alerts</h6>
                    <span class="badge rounded-pill bg-light text-purple border"><?= count($alerts) ?></span>
                </div>
                <?php if ($isSuper && !empty($alerts)): ?>
                    <form method="POST" action="admin_dashboard.php?tab=notifications" onsubmit="return confirm('Delete all notifications?');">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="clear_alerts">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Clear All</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php if (empty($alerts)): ?>
                <p class="text-muted small mb-0">No alerts recorded.</p>
            <?php else: ?>
                <div class="list-group list-group-flush small">
                    <?php foreach ($alerts as $al): ?>
                        <div class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <span class="badge bg-<?= ($al['severity'] === 'critical' || $al['severity'] === 'high') ? 'danger' : 'warning text-dark' ?> me-1">
                                    <?= e(strtoupper($al['severity'])) ?>
                                </span>
                                <span><?= e($al['message']) ?></span>
                                <div class="text-muted mt-1" style="font-size:0.75rem;"><?= e($al['created_at']) ?></div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <?php if ((int)$al['is_resolved'] === 1): ?>
                                    <span class="badge bg-secondary">Resolved</span>
                                <?php elseif ($isSuper): ?>
                                    <form method="POST" action="admin_dashboard.php?tab=notifications" class="d-inline">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="resolve_alert">
                                        <input type="hidden" name="alert_id" value="<?= (int)$al['id'] ?>">
                                        <input type="hidden" name="return_tab" value="notifications">
                                        <button type="submit" class="btn btn-sm btn-outline-purple" title="Resolve">Resolve</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($isSuper): ?>
                                    <form method="POST" action="admin_dashboard.php?tab=notifications" class="d-inline" onsubmit="return confirm('Delete this notification?');">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="delete_alert">
                                        <input type="hidden" name="alert_id" value="<?= (int)$al['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="adm-card p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-clock-history text-purple me-2"></i>Latest System Activity</h6>
            <?php if (empty($logs)): ?>
                <p class="text-muted small mb-0">No system activity recorded yet.</p>
            <?php else: ?>
                <div class="list-group list-group-flush small">
                    <?php foreach ($logs as $l): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between">
                                <strong><?= e($l['action']) ?></strong>
                                <span class="text-muted"><?= e($l['created_at']) ?></span>
                            </div>
                            <div class="text-muted">By <strong><?= e($l['admin_username']) ?></strong><?= $l['details'] ? ' — ' . e($l['details']) : '' ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
