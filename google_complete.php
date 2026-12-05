<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Core\Csrf;
use App\Core\Security;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\UniversityService;

Security::sendHeaders();
Session::start();

$pending = $_SESSION['pending_google_reg'] ?? null;
if (!$pending || ($pending['expires_at'] ?? 0) < time()) {
    unset($_SESSION['pending_google_reg']);
    Session::setFlash('error', 'Please sign in with Google first.');
    Security::redirect('register.php');
}

$error = '';
$universities = UniversityService::getActiveList();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $res = AuthService::completeGoogleRegistration($_POST);
    if ($res['ok']) {
        Session::setFlash('success', 'Your Google student registration is complete!');
        Security::redirect('student_dashboard.php');
    } else {
        $error = $res['error'] ?? 'Could not complete registration.';
    }
}

$pageTitle = 'Complete Google Registration | ALNASRI';
require __DIR__ . '/views/layouts/header.php';
?>
<div class="container py-5" style="max-width: 600px;">
    <div class="card card-modern p-4 p-md-5 bg-white">
        <h3 class="fw-bold text-alnasri mb-2">Complete Your Student Profile</h3>
        <p class="text-muted small mb-4">Signed in with Google as <strong><?= e($pending['email']) ?></strong>. Please provide your remaining registration details.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= Csrf::field() ?>
            <div class="mb-3">
                <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? $pending['full_name']) ?>">
            </div>
            <div class="mb-3">
                <label for="phone" class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                <input type="tel" id="phone" name="phone" class="form-control" required value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label for="gender" class="form-label fw-semibold">Gender <span class="text-danger">*</span></label>
                <select id="gender" name="gender" class="form-select" required>
                    <option value="">-- Select Gender --</option>
                    <option value="Male" <?= (($_POST['gender'] ?? '') === 'Male') ? 'selected' : '' ?>>Male</option>
                    <option value="Female" <?= (($_POST['gender'] ?? '') === 'Female') ? 'selected' : '' ?>>Female</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="university_id" class="form-label fw-semibold">University <span class="text-danger">*</span></label>
                <select id="university_id" name="university_id" class="form-select" required>
                    <option value="">-- Select University --</option>
                    <?php foreach ($universities as $u): ?>
                        <option value="<?= (int)$u['id'] ?>" <?= ((int)($_POST['university_id'] ?? 0) === (int)$u['id']) ? 'selected' : '' ?>>
                            <?= e($u['name']) ?> (<?= e($u['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label for="department_id" class="form-label fw-semibold">Department <span class="text-danger">*</span></label>
                <select id="department_id" name="department_id" class="form-select" data-selected="<?= e((string)($_POST['department_id'] ?? '')) ?>" required>
                    <option value="">-- Select University First --</option>
                </select>
            </div>
            <button type="submit" class="btn btn-alnasri w-100 py-2 fw-semibold">Complete Registration</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/views/layouts/footer.php'; ?>
