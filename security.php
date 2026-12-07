<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Database;
use App\Services\AdminAuthService;
use App\Services\SecurityService;
use App\Services\SettingsService;

$secOverview = SecurityService::getOverviewStats();
$secSettings = SettingsService::getSecuritySettings();
$alerts = SecurityService::getRecentAlerts(10);
$tfaStatus = AdminAuthService::get2faStatus((int)$admin['id']);
$setupPreview = $_SESSION['_2fa_setup_preview'] ?? null;
$recoveryOnce = $_SESSION['_2fa_recovery_once'] ?? null;
unset($_SESSION['_2fa_recovery_once']);

$pdo = Database::getConnection();
if ($isSuper) {
    $sessions = $pdo->query('SELECT s.*, a.username FROM admin_sessions s INNER JOIN admins a ON a.id = s.admin_id WHERE s.is_revoked = 0 AND s.expires_at > NOW() ORDER BY s.last_activity_at DESC')->fetchAll();
} else {
    $sStmt = $pdo->prepare('SELECT s.*, a.username FROM admin_sessions s INNER JOIN admins a ON a.id = s.admin_id WHERE s.admin_id = ? AND s.is_revoked = 0 AND s.expires_at > NOW() ORDER BY s.last_activity_at DESC');
    $sStmt->execute([$admin['id']]);
    $sessions = $sStmt->fetchAll();
}
$currentSid = session_id();
?>
<!-- Security Overview -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2"><div class="card card-modern p-3 bg-white"><div class="small text-muted">Success Logins</div><div class="fs-4 fw-bold text-success"><?= (int)$secOverview['successful_logins'] ?></div></div></div>
    <div class="col-6 col-md-2"><div class="card card-modern p-3 bg-white"><div class="small text-muted">Failed Logins</div><div class="fs-4 fw-bold text-danger"><?= (int)$secOverview['failed_logins'] ?></div></div></div>
    <div class="col-6 col-md-2"><div class="card card-modern p-3 bg-white"><div class="small text-muted">Locked Accounts</div><div class="fs-4 fw-bold text-warning"><?= (int)$secOverview['locked_accounts'] ?></div></div></div>
    <div class="col-6 col-md-2"><div class="card card-modern p-3 bg-white"><div class="small text-muted">Active Sessions</div><div class="fs-4 fw-bold text-primary"><?= (int)$secOverview['active_sessions'] ?></div></div></div>
    <div class="col-6 col-md-2"><div class="card card-modern p-3 bg-white"><div class="small text-muted">2FA Admins</div><div class="fs-4 fw-bold text-info"><?= (int)$secOverview['twofa_enabled'] ?></div></div></div>
    <div class="col-6 col-md-2"><div class="card card-modern p-3 bg-white"><div class="small text-muted">Open Alerts</div><div class="fs-4 fw-bold text-danger"><?= (int)$secOverview['unresolved_alerts'] ?></div></div></div>
</div>

<?php if ($recoveryOnce): ?>
    <div class="alert alert-warning">
        <h6 class="fw-bold">Save Your 2FA Recovery Codes (Shown Once Only)</h6>
        <p class="small mb-2">Store these single-use recovery codes in a safe place in case you lose access to your authenticator app:</p>
        <div class="row g-2">
            <?php foreach ($recoveryOnce as $rc): ?>
                <div class="col-6 col-md-3"><code><?= e($rc) ?></code></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Change Password & Username -->
    <div class="col-lg-6">
        <div class="card card-modern bg-white p-4 mb-4">
            <h6 class="fw-bold mb-3">Change Password</h6>
            <form method="POST" action="admin_dashboard.php?tab=security">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Current Password</label>
                    <input type="password" name="current_password" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">New Password</label>
                    <input type="password" name="new_password" class="form-control form-control-sm" required minlength="8">
                </div>
                <button type="submit" class="btn btn-alnasri btn-sm">Update Password</button>
            </form>
        </div>

        <div class="card card-modern bg-white p-4">
            <h6 class="fw-bold mb-3">Change Username</h6>
            <form method="POST" action="admin_dashboard.php?tab=security">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="change_username">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">New Username</label>
                    <input type="text" name="new_username" class="form-control form-control-sm" required value="<?= e($admin['username']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Current Password</label>
                    <input type="password" name="current_password" class="form-control form-control-sm" required>
                </div>
                <button type="submit" class="btn btn-outline-primary btn-sm">Update Username</button>
            </form>
        </div>
    </div>

    <!-- 2FA & Security Policy -->
    <div class="col-lg-6">
        <div class="card card-modern bg-white p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Two-Factor Authentication (TOTP)</h6>
                <span class="badge bg-<?= $tfaStatus['is_enabled'] ? 'success' : 'secondary' ?>"><?= $tfaStatus['is_enabled'] ? 'Enabled' : 'Disabled' ?></span>
            </div>

            <?php if ($tfaStatus['is_enabled']): ?>
                <p class="small text-muted">2FA is active since <?= e((string)$tfaStatus['verified_at']) ?>.</p>
                <form method="POST" action="admin_dashboard.php?tab=security">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="2fa_disable">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Confirm Current Password to Disable 2FA</label>
                        <input type="password" name="current_password" class="form-control form-control-sm" required>
                    </div>
                    <button type="submit" class="btn btn-outline-danger btn-sm">Disable 2FA</button>
                </form>
            <?php elseif ($setupPreview): ?>
                <p class="small">Scan this QR code with Google Authenticator / Authy, or enter secret key: <code><?= e($setupPreview['secret']) ?></code></p>
                <div class="text-center my-2"><canvas id="qrCanvas"></canvas></div>
                <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        if (window.QRCode) {
                            QRCode.toCanvas(document.getElementById('qrCanvas'), <?= json_encode($setupPreview['otpauth_uri']) ?>, { width: 180 });
                        }
                    });
                </script>
                <form method="POST" action="admin_dashboard.php?tab=security" class="mt-3">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="2fa_confirm">
                    <div class="input-group input-group-sm">
                        <input type="text" name="totp_code" class="form-control" placeholder="Enter 6-digit code" required>
                        <button type="submit" class="btn btn-success">Verify &amp; Enable</button>
                    </div>
                </form>
            <?php else: ?>
                <p class="small text-muted">Protect your admin account with a TOTP authenticator app.</p>
                <form method="POST" action="admin_dashboard.php?tab=security">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="2fa_start">
                    <button type="submit" class="btn btn-alnasri btn-sm">Set Up 2FA</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($isSuper): ?>
        <div class="card card-modern bg-white p-4">
            <h6 class="fw-bold mb-3">Security Policy Settings (Super Admin)</h6>
            <form method="POST" action="admin_dashboard.php?tab=security">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="update_security_settings">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small">Max Failed Logins</label>
                        <input type="number" name="max_failed_attempts" class="form-control form-control-sm" min="3" max="20" value="<?= e($secSettings['max_failed_attempts']) ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Lockout (Minutes)</label>
                        <input type="number" name="lockout_minutes" class="form-control form-control-sm" min="1" max="1440" value="<?= e($secSettings['lockout_minutes']) ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Session Timeout (Min)</label>
                        <input type="number" name="session_timeout_minutes" class="form-control form-control-sm" min="5" max="480" value="<?= e($secSettings['session_timeout_minutes']) ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Min Password Length</label>
                        <input type="number" name="min_password_length" class="form-control form-control-sm" min="8" max="32" value="<?= e($secSettings['min_password_length']) ?>">
                    </div>
                    <div class="col-12 mt-2">
                        <div class="form-check small">
                            <input class="form-check-input" type="checkbox" name="require_strong_password" id="rsp" <?= $secSettings['require_strong_password'] === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="rsp">Require strong passwords (upper, lower, number, symbol)</label>
                        </div>
                        <div class="form-check small">
                            <input class="form-check-input" type="checkbox" name="require_2fa_for_admins" id="r2fa" <?= $secSettings['require_2fa_for_admins'] === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="r2fa">Require 2FA policy for admins</label>
                        </div>
                        <div class="form-check small">
                            <input class="form-check-input" type="checkbox" name="security_notifications" id="sn" <?= $secSettings['security_notifications'] === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="sn">Enable security alerts</label>
                        </div>
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-alnasri btn-sm">Save Security Policy</button>
                    </div>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Active Sessions & Alerts -->
<div class="row g-4 mt-1">
    <div class="col-lg-6">
        <div class="card card-modern bg-white p-3">
            <h6 class="fw-bold mb-3">Active Admin Sessions</h6>
            <div class="table-responsive">
                <table class="table table-sm small mb-0">
                    <thead><tr><th>Admin</th><th>IP</th><th>Last Activity</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($sessions as $sess): ?>
                            <tr>
                                <td><?= e($sess['username']) ?> <?= $sess['session_id'] === $currentSid ? '<span class="badge bg-success">Current</span>' : '' ?></td>
                                <td><?= e($sess['ip_address']) ?></td>
                                <td><?= e($sess['last_activity_at']) ?></td>
                                <td>
                                    <?php if ($sess['session_id'] !== $currentSid): ?>
                                        <form method="POST" action="admin_dashboard.php?tab=security" class="d-inline">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="action" value="revoke_session">
                                            <input type="hidden" name="session_id" value="<?= e($sess['session_id']) ?>">
                                            <button type="submit" class="btn btn-xs btn-outline-danger btn-sm">Terminate</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-modern bg-white p-3">
            <h6 class="fw-bold mb-3">Security Alerts</h6>
            <?php if (empty($alerts)): ?>
                <p class="small text-muted mb-0">No alerts.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm small mb-0">
                        <thead><tr><th>Severity</th><th>Message</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($alerts as $al): ?>
                                <tr>
                                    <td><span class="badge bg-<?= $al['severity'] === 'critical' || $al['severity'] === 'high' ? 'danger' : 'warning text-dark' ?>"><?= e($al['severity']) ?></span></td>
                                    <td><?= e($al['message']) ?><div class="text-muted"><?= e($al['created_at']) ?></div></td>
                                    <td>
                                        <?php if ((int)$al['is_resolved'] === 1): ?>
                                            <span class="badge bg-secondary">Resolved</span>
                                        <?php elseif ($isSuper): ?>
                                            <form method="POST" action="admin_dashboard.php?tab=security">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="action" value="resolve_alert">
                                                <input type="hidden" name="alert_id" value="<?= (int)$al['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-success">Resolve</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
