<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Core\Security;
use App\Core\Session;
use App\Services\AuthService;

Security::sendHeaders();
Session::start();

$token = trim((string)($_GET['token'] ?? ''));
$result = $token !== '' ? AuthService::verifyEmailToken($token) : ['ok' => false, 'error' => 'Verification token is missing.'];

if ($result['ok']) {
    Session::setFlash('success', $result['message']);
    Security::redirect('login.php');
}

$pageTitle = 'Email Verification | ALNASRI';
require __DIR__ . '/views/layouts/header.php';
?>
<div class="container py-5" style="max-width: 560px;">
    <div class="card card-modern p-4 p-md-5 bg-white text-center">
        <div class="fs-1 text-danger mb-3"><i class="bi bi-x-circle-fill"></i></div>
        <h3 class="fw-bold mb-2">Email Verification Failed</h3>
        <p class="text-muted mb-4"><?= e($result['error'] ?? 'Invalid verification link.') ?></p>
        <div class="d-flex justify-content-center gap-2">
            <a href="login.php" class="btn btn-alnasri">Go to Student Login</a>
            <a href="register.php" class="btn btn-outline-secondary">Register Again</a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/views/layouts/footer.php'; ?>
