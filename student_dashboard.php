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

$student = AuthService::currentStudent();
if (!$student) {
    Session::setFlash('error', 'Please log in to access your Student Dashboard.');
    Security::redirect('login.php');
}

$error = '';
$success = '';
$universities = UniversityService::getActiveList();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $res = AuthService::updateStudentProfile((int)$student['id'], $_POST);
    if ($res['ok']) {
        $success = $res['message'];
        $student = AuthService::currentStudent();
    } else {
        $error = $res['error'] ?? 'Could not update profile.';
    }
}

$pageTitle = 'Student Dashboard | ALNASRI';
require __DIR__ . '/views/layouts/header.php';
?>
<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card card-modern bg-white p-4 h-100">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width:56px;height:56px;font-size:1.5rem;">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0"><?= e($student['full_name']) ?></h4>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            ID: <?= e($student['student_id']) ?>
                        </span>
                    </div>
                </div>

                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Email Address</span>
                        <span class="fw-semibold"><?= e($student['email']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Phone Number</span>
                        <span class="fw-semibold"><?= e($student['phone']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Gender</span>
                        <span class="fw-semibold"><?= e($student['gender']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">University</span>
                        <span class="fw-semibold text-end"><?= e($student['university_name']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Department</span>
                        <span class="fw-semibold text-end"><?= e($student['department_name']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Email Verification</span>
                        <span>
                            <?php if ((int)$student['email_verified'] === 1): ?>
                                <span class="badge bg-success">Verified</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Pending</span>
                            <?php endif; ?>
                        </span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Account Status</span>
                        <span class="badge bg-primary"><?= e(ucfirst($student['account_status'])) ?></span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card card-modern bg-white p-4">
                <h5 class="fw-bold text-alnasri mb-3">Update Profile Information</h5>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= e($success) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <?= Csrf::field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="full_name" class="form-label fw-semibold">Full Name</label>
                            <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= e($student['full_name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" required value="<?= e($student['email']) ?>">
                            <div class="form-text">Changing your email requires re-verification.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-semibold">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control" required value="<?= e($student['phone']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="gender" class="form-label fw-semibold">Gender</label>
                            <select id="gender" name="gender" class="form-select" required>
                                <option value="Male" <?= ($student['gender'] === 'Male') ? 'selected' : '' ?>>Male</option>
                                <option value="Female" <?= ($student['gender'] === 'Female') ? 'selected' : '' ?>>Female</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="university_id" class="form-label fw-semibold">University</label>
                            <select id="university_id" name="university_id" class="form-select" required>
                                <?php foreach ($universities as $u): ?>
                                    <option value="<?= (int)$u['id'] ?>" <?= ((int)$student['university_id'] === (int)$u['id']) ? 'selected' : '' ?>>
                                        <?= e($u['name']) ?> (<?= e($u['code']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="department_id" class="form-label fw-semibold">Department</label>
                            <select id="department_id" name="department_id" class="form-select" data-selected="<?= (int)$student['department_id'] ?>" required>
                                <option value="">-- Select Department --</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-alnasri fw-semibold">Save Profile Changes</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/views/layouts/footer.php'; ?>
