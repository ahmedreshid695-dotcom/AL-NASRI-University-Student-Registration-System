<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Core\Csrf;
use App\Core\Security;
use App\Core\Session;
use App\Services\SettingsService;
use App\Services\StudentService;

Security::sendHeaders();
Session::start();

$app = SettingsService::getAppearanceSettings();
$logoUrl = SettingsService::assetUrlWithVersion((string)$app['logo_path']);
$regBgUrl = SettingsService::assetUrlWithVersion((string)$app['reg_bg_image']);

$regBgStyle = 'background-color: ' . e($app['reg_bg_color']) . ';';
if ($regBgUrl !== '') {
    $ov = (float)$app['reg_bg_overlay'];
    $regBgStyle .= sprintf(
        " background-image: linear-gradient(rgba(0,0,0,%.2f), rgba(0,0,0,%.2f)), url('%s'); background-position: %s; background-size: %s; background-repeat: no-repeat; background-attachment: fixed;",
        $ov, $ov, e($regBgUrl), e($app['reg_bg_position']), e($app['reg_bg_size'])
    );
}
$showLogoReg = ($app['show_logo_registration'] === '1') && ($logoUrl !== '');

$error = '';
$submittedSuccess = Session::getFlash('reg_success');

$old = [
    'full_name'  => (string)($_POST['full_name'] ?? ''),
    'university' => (string)($_POST['university'] ?? ''),
    'department' => (string)($_POST['department'] ?? ''),
    'gender'     => (string)($_POST['gender'] ?? ''),
    'phone'      => (string)($_POST['phone'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    $formToken = (string)($_POST['form_submit_token'] ?? '');
    $expectedToken = (string)($_SESSION['_reg_submit_token'] ?? '');
    if ($expectedToken === '' || !hash_equals($expectedToken, $formToken)) {
        $error = 'This form has already been submitted or expired. Please try again.';
    } else {
        $res = StudentService::registerPublic($_POST);
        if ($res['ok']) {
            unset($_SESSION['_reg_submit_token']);
            Session::setFlash('reg_success', 'Your registration has been recorded successfully. Thank you!');
            Security::redirect('index.php?submitted=1');
        } else {
            $error = $res['error'] ?? 'Please check the form fields and try again.';
        }
    }
}

if (empty($_SESSION['_reg_submit_token'])) {
    $_SESSION['_reg_submit_token'] = bin2hex(random_bytes(16));
}
$submitToken = (string)$_SESSION['_reg_submit_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AL-NASRI – Student Registration Form</title>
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
            --alnasri-bg: <?= e($app['reg_bg_color']) ?>;
        }
        .btn-purple { background-color: <?= e($app['button_color']) ?>; border-color: <?= e($app['button_color']) ?>; }
    </style>
</head>
<body style="<?= $regBgStyle ?>">
<div class="gform-wrapper">

    <!-- Header Card -->
    <div class="gform-card gform-header-card text-center">
        <?php if ($showLogoReg): ?>
            <div class="d-flex justify-content-center mb-3">
                <img src="<?= e($logoUrl) ?>" alt="AL-NASRI Logo" style="width:<?= (int)$app['logo_width'] ?>px;height:<?= (int)$app['logo_height'] ?>px;object-fit:contain;">
            </div>
        <?php endif; ?>
        <span class="gform-brand">AL-NASRI</span>
        <h1 class="gform-title">Student Registration Form</h1>
        <p class="gform-subtitle">Welcome! Please complete the form below carefully.</p>
        <hr class="my-2 opacity-25">
        <div class="gform-required-note">* Indicates required question</div>
    </div>

    <?php if ($submittedSuccess): ?>
        <div class="gform-card text-center py-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 56px; height: 56px; background: #e8f5e9; color: #2e7d32;">
                <i class="bi bi-check-lg fs-2"></i>
            </div>
            <h4 class="fw-semibold mb-2">Registration Successful</h4>
            <p class="mb-4" style="color: var(--alnasri-muted);"><?= e($submittedSuccess) ?></p>
            <a href="index.php" class="btn btn-purple">Submit another response</a>
        </div>
    <?php else: ?>

        <?php if ($error): ?>
            <div class="alert alert-danger rounded-3 shadow-sm mb-3"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="index.php" id="registrationForm" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="form_submit_token" value="<?= e($submitToken) ?>">

            <!-- 1. Full Name -->
            <div class="gform-card">
                <label for="full_name" class="gform-label">Full Name <span class="gform-req">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-control gform-input"
                       placeholder="Enter your full name" required minlength="2" maxlength="150"
                       value="<?= e($old['full_name']) ?>">
                <div class="invalid-feedback">Please enter your full name (at least 2 characters).</div>
            </div>

            <!-- 2. University -->
            <div class="gform-card">
                <label for="university" class="gform-label">University <span class="gform-req">*</span></label>
                <input type="text" id="university" name="university" class="form-control gform-input"
                       placeholder="Enter your university name" required minlength="2" maxlength="200"
                       value="<?= e($old['university']) ?>">
                <div class="invalid-feedback">Please enter your university name.</div>
            </div>

            <!-- 3. Department -->
            <div class="gform-card">
                <label for="department" class="gform-label">Department <span class="gform-req">*</span></label>
                <input type="text" id="department" name="department" class="form-control gform-input"
                       placeholder="Enter your department name" required minlength="2" maxlength="200"
                       value="<?= e($old['department']) ?>">
                <div class="invalid-feedback">Please enter your department name.</div>
            </div>

            <!-- 4. Gender -->
            <div class="gform-card">
                <label class="gform-label">Gender <span class="gform-req">*</span></label>
                <div class="gform-radio-group">
                    <div class="gform-radio-option">
                        <input class="form-check-input" type="radio" name="gender" id="gender_male" value="Male"
                               <?= ($old['gender'] === 'Male') ? 'checked' : '' ?> required>
                        <label class="form-check-label" for="gender_male">Male</label>
                    </div>
                    <div class="gform-radio-option">
                        <input class="form-check-input" type="radio" name="gender" id="gender_female" value="Female"
                               <?= ($old['gender'] === 'Female') ? 'checked' : '' ?> required>
                        <label class="form-check-label" for="gender_female">Female</label>
                    </div>
                </div>
                <div class="invalid-feedback mt-2" id="genderError" style="display:none;">Please select your gender.</div>
            </div>

            <!-- 5. Phone Number -->
            <div class="gform-card">
                <label for="phone" class="gform-label">Phone Number <span class="gform-req">*</span></label>
                <input type="tel" id="phone" name="phone" class="form-control gform-input"
                       placeholder="Enter your phone number" required
                       pattern="^\+?[0-9\s\-\(\)]{8,20}$" value="<?= e($old['phone']) ?>">
                <div class="invalid-feedback">Please enter a valid phone number (e.g. 0912345678 or +251912345678).</div>
            </div>

            <!-- Submit Bar -->
            <div class="d-flex justify-content-between align-items-center mt-3">
                <button type="submit" class="btn btn-purple px-4 py-2 d-inline-flex align-items-center gap-2" id="submitBtn">
                    <span class="spinner-border spinner-border-sm d-none" id="submitSpinner" role="status" aria-hidden="true"></span>
                    <span id="submitBtnText">Submit</span>
                </button>
                <button type="reset" class="btn btn-link text-purple text-decoration-none small" id="clearFormBtn">Clear form</button>
            </div>
        </form>
    <?php endif; ?>

    <div class="text-center mt-4 small" style="color: var(--alnasri-muted);">
        AL-NASRI Student Registration &bull; <a href="admin_login.php" class="text-purple text-decoration-none fw-medium">Admin Portal</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('registrationForm');
    if (!form) return;

    const genderError = document.getElementById('genderError');
    const clearBtn = document.getElementById('clearFormBtn');
    const submitBtn = document.getElementById('submitBtn');
    const submitSpinner = document.getElementById('submitSpinner');
    const submitBtnText = document.getElementById('submitBtnText');
    let isSubmitting = false;

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            form.classList.remove('was-validated');
            if (genderError) genderError.style.display = 'none';
        });
    }

    form.querySelectorAll('input[name="gender"]').forEach(radio => {
        radio.addEventListener('change', () => {
            if (genderError) genderError.style.display = 'none';
        });
    });

    form.addEventListener('submit', (e) => {
        if (isSubmitting) {
            e.preventDefault();
            return;
        }
        const genderChecked = form.querySelector('input[name="gender"]:checked');
        if (!genderChecked && genderError) {
            genderError.style.display = 'block';
        } else if (genderError) {
            genderError.style.display = 'none';
        }

        if (!form.checkValidity() || !genderChecked) {
            e.preventDefault();
            e.stopPropagation();
        } else {
            isSubmitting = true;
            if (submitBtn) submitBtn.disabled = true;
            if (submitSpinner) submitSpinner.classList.remove('d-none');
            if (submitBtnText) submitBtnText.textContent = 'Submitting...';
        }
        form.classList.add('was-validated');
    });
});
</script>
</body>
</html>
