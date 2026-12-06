<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Core\Csrf;
use App\Core\Security;
use App\Core\Session;
use App\Services\AuthService;

Security::sendHeaders();
Session::start();

if (AuthService::currentStudent()) {
    Security::redirect('student_dashboard.php');
}

$error = '';
$resendMsg = '';
$resendErr = '';
$googleClientId = AuthService::getGoogleClientId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string)($_POST['form_action'] ?? 'login');

    if ($action === 'login') {
        $res = AuthService::loginWithEmail((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
        if ($res['ok']) {
            Security::redirect('student_dashboard.php');
        } else {
            $error = $res['error'] ?? 'Login failed.';
        }
    } elseif ($action === 'resend') {
        $res = AuthService::resendVerification((string)($_POST['resend_email'] ?? ''));
        if ($res['ok']) {
            $resendMsg = $res['message'];
        } else {
            $resendErr = $res['error'] ?? 'Could not resend verification email.';
        }
    }
}

$pageTitle = 'Student Login | ALNASRI';
require __DIR__ . '/views/layouts/header.php';
?>
<div class="container py-5" style="max-width: 480px;">
    <div class="card card-modern p-4 p-md-5 bg-white">
        <div class="text-center mb-4">
            <h2 class="fw-bold text-alnasri">Student Login</h2>
            <p class="text-muted small mb-0">Sign in with your verified email and password or Google Account.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($resendMsg): ?>
            <div class="alert alert-info"><?= e($resendMsg) ?></div>
        <?php endif; ?>
        <?php if ($resendErr): ?>
            <div class="alert alert-warning"><?= e($resendErr) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <?= Csrf::field() ?>
            <input type="hidden" name="form_action" value="login">
            <div class="mb-3">
                <label for="email" class="form-label fw-semibold">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label fw-semibold">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-alnasri w-100 py-2 fw-semibold">Log In</button>
        </form>

        <div class="text-center mt-3">
            <button class="btn btn-link btn-sm text-decoration-none" type="button" data-bs-toggle="collapse" data-bs-target="#resendBox">
                Didn't receive verification email? Resend link
            </button>
        </div>

        <div class="collapse mt-2" id="resendBox">
            <form method="POST" action="login.php" class="p-3 bg-light rounded border">
                <?= Csrf::field() ?>
                <input type="hidden" name="form_action" value="resend">
                <label for="resend_email" class="form-label small fw-semibold">Enter your registered email</label>
                <div class="input-group input-group-sm">
                    <input type="email" id="resend_email" name="resend_email" class="form-control" required>
                    <button type="submit" class="btn btn-outline-success">Resend</button>
                </div>
            </form>
        </div>

        <hr class="my-4">

        <div class="text-center">
            <?php if ($googleClientId !== ''): ?>
                <script src="https://accounts.google.com/gsi/client" async defer></script>
                <div id="g_id_onload"
                     data-client_id="<?= e($googleClientId) ?>"
                     data-callback="handleGoogleCredentialResponse"
                     data-auto_prompt="false">
                </div>
                <div class="d-flex justify-content-center">
                    <div class="g_id_signin" data-type="standard" data-size="large" data-theme="outline" data-text="signin_with" data-shape="rectangular"></div>
                </div>
                <div id="google-auth-alert" class="d-none"></div>
            <?php else: ?>
                <p class="small text-muted mb-0">Google Sign-In not configured.</p>
            <?php endif; ?>
        </div>

        <div class="text-center mt-4 small">
            New student? <a href="register.php" class="fw-semibold text-alnasri">Create an Account</a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/views/layouts/footer.php'; ?>
