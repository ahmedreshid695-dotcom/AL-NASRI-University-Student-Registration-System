<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Core\Csrf;
use App\Core\Security;
use App\Core\Session;
use App\Services\AdminAuthService;
use App\Services\SettingsService;

Security::sendHeaders();
Session::start();

if (AdminAuthService::currentAdmin()) {
    Security::redirect('admin_dashboard.php');
}

$app = SettingsService::getAppearanceSettings();
$logoUrl = SettingsService::assetUrlWithVersion((string)$app['logo_path']);
$loginBgUrl = SettingsService::assetUrlWithVersion((string)$app['login_bg_image']);

$loginBgStyle = 'background-color: ' . e($app['login_bg_color']) . ';';
if ($loginBgUrl !== '') {
    $ov = (float)$app['login_bg_overlay'];
    $loginBgStyle .= sprintf(
        " background-image: linear-gradient(rgba(0,0,0,%.2f), rgba(0,0,0,%.2f)), url('%s'); background-position: %s; background-size: %s; background-repeat: no-repeat;",
        $ov, $ov, e($loginBgUrl), e($app['login_bg_position']), e($app['login_bg_size'])
    );
}
$showLogoLogin = ($app['show_logo_admin_login'] === '1') && ($logoUrl !== '');

$error = '';
$needs2fa = !empty($_SESSION['admin_2fa_pending']) && ($_SESSION['admin_2fa_pending']['expires_at'] ?? 0) >= time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    if (isset($_POST['totp_code'])) {
        $res = AdminAuthService::verify2faLogin((string)$_POST['totp_code']);
        if ($res['ok']) {
            Security::redirect('admin_dashboard.php');
        } else {
            $error = $res['error'] ?? '2FA verification failed.';
            $needs2fa = !empty($_SESSION['admin_2fa_pending']);
        }
    } else {
        $res = AdminAuthService::login((string)($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''));
        if ($res['ok']) {
            if (!empty($res['requires_2fa'])) {
                $needs2fa = true;
            } else {
                Security::redirect('admin_dashboard.php');
            }
        } else {
            $error = $res['error'] ?? 'Login failed.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | AL-NASRI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css?v=20261205" rel="stylesheet">
    <style>
        :root {
            --alnasri-primary: <?= e($app['primary_color']) ?>;
            --alnasri-primary-dark: <?= e($app['secondary_color']) ?>;
            --alnasri-text: <?= e($app['text_color']) ?>;
        }
        .btn-purple { background-color: <?= e($app['button_color']) ?>; border-color: <?= e($app['button_color']) ?>; }
    </style>
</head>
<body class="min-vh-100 d-flex align-items-center justify-content-center p-3" style="<?= $loginBgStyle ?>">
<div class="admin-login-card">
    <div class="admin-login-header">
        <?php if ($showLogoLogin): ?>
            <div class="mb-2">
                <img src="<?= e($logoUrl) ?>" alt="AL-NASRI Logo" style="width:<?= (int)$app['logo_width'] ?>px;height:<?= (int)$app['logo_height'] ?>px;object-fit:contain;">
            </div>
        <?php else: ?>
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white text-purple mb-2" style="width: 40px; height: 40px;">
                <i class="bi bi-shield-lock-fill fs-5"></i>
            </div>
        <?php endif; ?>
        <h5 class="fw-semibold mb-0">AL-NASRI Admin</h5>
        <small class="opacity-75">Authorized Access Only</small>
    </div>

    <div class="p-3 p-sm-4">
        <?php if ($error): ?>
            <div class="alert alert-danger py-2 px-3 small mb-3"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($needs2fa): ?>
            <form method="POST" action="admin_login.php">
                <?= Csrf::field() ?>
                <div class="mb-3">
                    <label for="totp_code" class="form-label small fw-semibold">Authenticator / Recovery Code</label>
                    <input type="text" id="totp_code" name="totp_code" class="form-control gform-input text-center" required autofocus placeholder="6-digit code">
                </div>
                <button type="submit" class="btn btn-purple w-100 py-2">Verify 2FA</button>
            </form>
        <?php else: ?>
            <form method="POST" action="admin_login.php">
                <?= Csrf::field() ?>
                <div class="mb-3">
                    <label for="username" class="form-label small fw-semibold mb-1">Username</label>
                    <input type="text" id="username" name="username" class="form-control gform-input" required autofocus autocomplete="username" placeholder="Enter username">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold mb-1">Password</label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" class="form-control gform-input" required autocomplete="current-password" placeholder="Enter password">
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword" aria-label="Show or hide password">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-purple w-100 py-2">Login</button>
            </form>
        <?php endif; ?>

        <div class="text-center mt-3">
            <a href="index.php" class="small text-muted text-decoration-none">&larr; Back to Registration</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('togglePassword');
    const pwInput = document.getElementById('password');
    const icon = document.getElementById('togglePasswordIcon');
    if (toggleBtn && pwInput && icon) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = pwInput.type === 'password';
            pwInput.type = isHidden ? 'text' : 'password';
            icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }
});
</script>
</body>
</html>
