<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Database;

$stmt = Database::getConnection()->prepare('SELECT * FROM admin_activity_logs WHERE admin_id = ? ORDER BY created_at DESC LIMIT 8');
$stmt->execute([$admin['id']]);
$myLogs = $stmt->fetchAll();
$avatar = !empty($admin['avatar_path']) && file_exists(ROOT_PATH . '/' . $admin['avatar_path']) ? $admin['avatar_path'] : '';
?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card card-modern bg-white p-4 mb-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <?php if ($avatar): ?>
                    <img src="<?= e($avatar) ?>" alt="Profile Photo" class="rounded-circle object-fit-cover border" style="width: 68px; height: 68px;">
                <?php else: ?>
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold" style="width: 68px; height: 68px; background: #673AB7; font-size: 1.5rem;">
                        <?= e(strtoupper(substr($admin['full_name'], 0, 1))) ?>
                    </div>
                <?php endif; ?>
                <div>
                    <h5 class="fw-bold mb-0"><?= e($admin['full_name']) ?></h5>
                    <div class="small text-muted">@<?= e($admin['username']) ?></div>
                    <span class="badge bg-<?= $admin['status'] === 'active' ? 'success' : 'secondary' ?> mt-1"><?= e(ucfirst($admin['status'])) ?></span>
                </div>
            </div>

            <ul class="list-group list-group-flush small">
                <li class="list-group-item px-0 d-flex justify-content-between"><span class="text-muted">Role</span><strong><?= e($admin['role']) ?></strong></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span class="text-muted">Account Created</span><span><?= e($admin['created_at']) ?></span></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span class="text-muted">Last Login</span><span><?= e($admin['last_login_at'] ?: 'N/A') ?></span></li>
                <li class="list-group-item px-0 d-flex justify-content-between"><span class="text-muted">Last Login IP</span><span><?= e($admin['last_login_ip'] ?: 'N/A') ?></span></li>
            </ul>
        </div>

        <div class="card card-modern bg-white p-4">
            <h6 class="fw-bold text-purple mb-3">My Recent Activity</h6>
            <?php if (empty($myLogs)): ?>
                <p class="small text-muted mb-0">No recent activity.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($myLogs as $l): ?>
                        <li class="list-group-item px-0">
                            <strong><?= e($l['action']) ?></strong> — <?= e($l['details']) ?>
                            <div class="text-muted" style="font-size:0.75rem;"><?= e($l['created_at']) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-modern bg-white p-4 mb-4">
            <h6 class="fw-bold text-purple mb-3">Update Profile Information</h6>
            <form method="POST" action="admin_dashboard.php?tab=profile" enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="profile_update">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name *</label>
                        <input type="text" name="full_name" class="form-control" required value="<?= e($admin['full_name']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Username *</label>
                        <input type="text" name="username" class="form-control" required minlength="3" maxlength="50" value="<?= e($admin['username']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Profile Photo (PNG/JPG/WEBP, max 2MB)</label>
                        <input type="file" name="avatar" class="form-control" accept="image/png,image/jpeg,image/webp">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-purple btn-sm">Save Profile</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="card card-modern bg-white p-4">
            <h6 class="fw-bold text-purple mb-3">Change Password</h6>
            <form method="POST" action="admin_dashboard.php?tab=profile">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="profile_password">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Current Password *</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">New Password *</label>
                        <input type="password" name="new_password" class="form-control" required minlength="8">
                        <div class="form-text">Min 8 chars, upper, lower, number, symbol.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Confirm New Password *</label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="8">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-outline-purple btn-sm">Update Password</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
