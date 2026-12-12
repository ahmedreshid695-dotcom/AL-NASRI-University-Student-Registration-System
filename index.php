<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Core\Csrf;
use App\Core\Security;
use App\Core\Session;
use App\Services\SettingsService;
use App\Services\StudentService;
use App\Services\UniversityService;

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
$fieldErrors = [];
$submittedSuccess = Session::getFlash('reg_success');
$universities = UniversityService::getActiveList();

$old = [
    'full_name'     => (string)($_POST['full_name'] ?? ''),
    'university_id' => (int)($_POST['university_id'] ?? 0),
    'department'    => (string)($_POST['department'] ?? ''),
    'gender'        => (string)($_POST['gender'] ?? ''),
    'phone'         => (string)($_POST['phone'] ?? ''),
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
            $fieldErrors = $res['errors'] ?? [];
            $error = empty($fieldErrors) ? ($res['error'] ?? 'Please check the form fields and try again.') : '';
        }
    }
}

$selectedUniversityName = '';
if ($old['university_id'] > 0) {
    foreach ($universities as $u) {
        if ((int)$u['id'] === $old['university_id']) {
            $selectedUniversityName = (string)$u['name'];
            break;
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
        .uni-combobox { position: relative; }
        .uni-dropdown-menu {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            z-index: 1050;
            max-height: 240px;
            overflow-y: auto;
            background: #fff;
            border: 1px solid #dadce0;
            border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
            margin-top: 4px;
            display: none;
        }
        .uni-dropdown-menu.show { display: block; }
        .uni-dropdown-item {
            padding: 10px 14px;
            cursor: pointer;
            font-size: 0.95rem;
            border-bottom: 1px solid #f1f3f4;
        }
        .uni-dropdown-item:last-child { border-bottom: none; }
        .uni-dropdown-item:hover, .uni-dropdown-item.active {
            background-color: #f3e8ff;
            color: var(--alnasri-primary);
        }
        .uni-dropdown-empty {
            padding: 10px 14px;
            color: #6c757d;
            font-size: 0.9rem;
        }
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
                <input type="text" id="full_name" name="full_name"
                       class="form-control gform-input <?= isset($fieldErrors['full_name']) ? 'is-invalid' : '' ?>"
                       placeholder="Enter your full name" required minlength="2" maxlength="150"
                       value="<?= e($old['full_name']) ?>">
                <div class="invalid-feedback" id="fullNameError" <?= isset($fieldErrors['full_name']) ? 'style="display:block;"' : '' ?>>
                    <?= e($fieldErrors['full_name'] ?? 'Please enter a valid full name (letters, spaces, hyphens, or apostrophes only; no digits).') ?>
                </div>
            </div>

            <!-- 2. University (Searchable Dropdown) -->
            <div class="gform-card">
                <label for="university_search" class="gform-label">University <span class="gform-req">*</span></label>
                <div class="uni-combobox" id="uniCombobox">
                    <input type="hidden" id="university_id" name="university_id" value="<?= $old['university_id'] > 0 ? (int)$old['university_id'] : '' ?>">
                    <input type="text" id="university_search"
                           class="form-control gform-input <?= isset($fieldErrors['university_id']) ? 'is-invalid' : '' ?>"
                           placeholder="<?= empty($universities) ? 'No active universities available' : 'Search and select your university...' ?>"
                           autocomplete="off"
                           value="<?= e($selectedUniversityName) ?>"
                           <?= empty($universities) ? 'disabled' : 'required' ?>>
                    <div class="uni-dropdown-menu" id="universityDropdown" role="listbox" aria-label="Universities">
                        <?php foreach ($universities as $u): ?>
                            <div class="uni-dropdown-item"
                                 role="option"
                                 data-id="<?= (int)$u['id'] ?>"
                                 data-name="<?= e((string)$u['name']) ?>">
                                <?= e((string)$u['name']) ?>
                            </div>
                        <?php endforeach; ?>
                        <div class="uni-dropdown-empty d-none" id="universityEmpty">No matching university found.</div>
                    </div>
                </div>
                <div class="invalid-feedback" id="universityError" <?= isset($fieldErrors['university_id']) ? 'style="display:block;"' : '' ?>>
                    <?= e($fieldErrors['university_id'] ?? 'Please select a valid university from the dropdown list.') ?>
                </div>
            </div>

            <!-- 3. Department (Manual Text Input) -->
            <div class="gform-card">
                <label for="department" class="gform-label">Department <span class="gform-req">*</span></label>
                <input type="text" id="department" name="department"
                       class="form-control gform-input <?= isset($fieldErrors['department']) ? 'is-invalid' : '' ?>"
                       placeholder="Enter your department name" required minlength="2" maxlength="200"
                       value="<?= e($old['department']) ?>">
                <div class="invalid-feedback" id="departmentError" <?= isset($fieldErrors['department']) ? 'style="display:block;"' : '' ?>>
                    <?= e($fieldErrors['department'] ?? 'Please enter a valid department name (letters, spaces, hyphens, or apostrophes only; no digits).') ?>
                </div>
            </div>

            <!-- 4. Gender -->
            <div class="gform-card">
                <label class="gform-label">Gender <span class="gform-req">*</span></label>
                <div class="gform-radio-group">
                    <div class="gform-radio-option">
                        <input class="form-check-input <?= isset($fieldErrors['gender']) ? 'is-invalid' : '' ?>" type="radio" name="gender" id="gender_male" value="Male"
                               <?= ($old['gender'] === 'Male') ? 'checked' : '' ?> required>
                        <label class="form-check-label" for="gender_male">Male</label>
                    </div>
                    <div class="gform-radio-option">
                        <input class="form-check-input <?= isset($fieldErrors['gender']) ? 'is-invalid' : '' ?>" type="radio" name="gender" id="gender_female" value="Female"
                               <?= ($old['gender'] === 'Female') ? 'checked' : '' ?> required>
                        <label class="form-check-label" for="gender_female">Female</label>
                    </div>
                </div>
                <div class="invalid-feedback mt-2" id="genderError" style="display:<?= isset($fieldErrors['gender']) ? 'block' : 'none' ?>;">
                    <?= e($fieldErrors['gender'] ?? 'Please select your gender.') ?>
                </div>
            </div>

            <!-- 5. Phone Number -->
            <div class="gform-card">
                <label for="phone" class="gform-label">Phone Number <span class="gform-req">*</span></label>
                <input type="tel" id="phone" name="phone"
                       class="form-control gform-input <?= isset($fieldErrors['phone']) ? 'is-invalid' : '' ?>"
                       placeholder="e.g. 0912345678, 0712345678, or +251912345678" required
                       value="<?= e($old['phone']) ?>">
                <div class="invalid-feedback" id="phoneError" <?= isset($fieldErrors['phone']) ? 'style="display:block;"' : '' ?>>
                    <?= e($fieldErrors['phone'] ?? 'Please enter a valid Ethiopian mobile number (09XXXXXXXX, 07XXXXXXXX, +2519XXXXXXXX, or +2517XXXXXXXX).') ?>
                </div>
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

    const fullNameInput = document.getElementById('full_name');
    const fullNameError = document.getElementById('fullNameError');

    const uniIdInput = document.getElementById('university_id');
    const uniSearchInput = document.getElementById('university_search');
    const uniDropdown = document.getElementById('universityDropdown');
    const uniEmpty = document.getElementById('universityEmpty');
    const uniError = document.getElementById('universityError');
    const uniCombobox = document.getElementById('uniCombobox');
    const uniItems = uniDropdown ? Array.from(uniDropdown.querySelectorAll('.uni-dropdown-item')) : [];

    const deptInput = document.getElementById('department');
    const deptError = document.getElementById('departmentError');

    const genderError = document.getElementById('genderError');
    const phoneInput = document.getElementById('phone');
    const phoneError = document.getElementById('phoneError');

    const clearBtn = document.getElementById('clearFormBtn');
    const submitBtn = document.getElementById('submitBtn');
    const submitSpinner = document.getElementById('submitSpinner');
    const submitBtnText = document.getElementById('submitBtnText');
    let isSubmitting = false;

    const nameRegex = /^(?=.*\p{L})[\p{L}\s'\u2019-]+$/u;
    const phoneRegex = /^(?:0[79]\d{8}|\+251[79]\d{8})$/;

    function setFieldError(inputEl, errorEl, message) {
        if (!inputEl || !errorEl) return;
        if (message) {
            inputEl.classList.add('is-invalid');
            errorEl.textContent = message;
            errorEl.style.display = 'block';
        } else {
            inputEl.classList.remove('is-invalid');
            errorEl.style.display = 'none';
        }
    }

    function validateFullName() {
        const val = fullNameInput.value.trim().replace(/\s+/g, ' ');
        if (!val) {
            setFieldError(fullNameInput, fullNameError, 'Full Name is required.');
            return false;
        }
        if (val.length < 2 || val.length > 150 || !nameRegex.test(val)) {
            setFieldError(fullNameInput, fullNameError, 'Full Name must be 2–150 characters and contain only letters, spaces, hyphens, or apostrophes (no digits).');
            return false;
        }
        setFieldError(fullNameInput, fullNameError, '');
        return true;
    }

    function validateUniversity() {
        const idVal = parseInt(uniIdInput.value, 10);
        if (!idVal || idVal <= 0) {
            setFieldError(uniSearchInput, uniError, 'Please select a valid university from the dropdown list.');
            return false;
        }
        setFieldError(uniSearchInput, uniError, '');
        return true;
    }

    function validateDepartment() {
        const val = deptInput.value.trim().replace(/\s+/g, ' ');
        if (!val) {
            setFieldError(deptInput, deptError, 'Department is required.');
            return false;
        }
        if (val.length < 2 || val.length > 200 || !nameRegex.test(val)) {
            setFieldError(deptInput, deptError, 'Department must be 2–200 characters and contain only letters, spaces, hyphens, or apostrophes (no digits).');
            return false;
        }
        setFieldError(deptInput, deptError, '');
        return true;
    }

    function validateGender() {
        const checked = form.querySelector('input[name="gender"]:checked');
        const radios = form.querySelectorAll('input[name="gender"]');
        if (!checked) {
            radios.forEach(r => r.classList.add('is-invalid'));
            if (genderError) {
                genderError.textContent = 'Please select your gender.';
                genderError.style.display = 'block';
            }
            return false;
        }
        radios.forEach(r => r.classList.remove('is-invalid'));
        if (genderError) genderError.style.display = 'none';
        return true;
    }

    function validatePhone() {
        const norm = phoneInput.value.trim().replace(/[\s\-]+/g, '');
        if (!norm) {
            setFieldError(phoneInput, phoneError, 'Phone Number is required.');
            return false;
        }
        if (!phoneRegex.test(norm)) {
            setFieldError(phoneInput, phoneError, 'Please enter a valid Ethiopian mobile number (09XXXXXXXX, 07XXXXXXXX, +2519XXXXXXXX, or +2517XXXXXXXX).');
            return false;
        }
        setFieldError(phoneInput, phoneError, '');
        return true;
    }

    // Searchable University Dropdown
    function filterUniversities(query) {
        const q = query.trim().toLowerCase();
        let visibleCount = 0;
        uniItems.forEach(item => {
            const name = (item.dataset.name || '').toLowerCase();
            if (q === '' || name.includes(q)) {
                item.style.display = 'block';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });
        if (uniEmpty) {
            uniEmpty.classList.toggle('d-none', visibleCount > 0);
        }
    }

    if (uniSearchInput && uniDropdown) {
        uniSearchInput.addEventListener('focus', () => {
            filterUniversities(uniSearchInput.value);
            uniDropdown.classList.add('show');
        });

        uniSearchInput.addEventListener('input', () => {
            uniIdInput.value = '';
            filterUniversities(uniSearchInput.value);
            uniDropdown.classList.add('show');
        });

        uniItems.forEach(item => {
            item.addEventListener('mousedown', (e) => {
                e.preventDefault();
                uniIdInput.value = item.dataset.id || '';
                uniSearchInput.value = item.dataset.name || '';
                uniDropdown.classList.remove('show');
                validateUniversity();
            });
        });

        document.addEventListener('click', (e) => {
            if (uniCombobox && !uniCombobox.contains(e.target)) {
                uniDropdown.classList.remove('show');
            }
        });
    }

    if (fullNameInput) fullNameInput.addEventListener('input', () => setFieldError(fullNameInput, fullNameError, ''));
    if (deptInput) deptInput.addEventListener('input', () => setFieldError(deptInput, deptError, ''));
    if (phoneInput) phoneInput.addEventListener('input', () => setFieldError(phoneInput, phoneError, ''));

    form.querySelectorAll('input[name="gender"]').forEach(radio => {
        radio.addEventListener('change', validateGender);
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            setFieldError(fullNameInput, fullNameError, '');
            setFieldError(uniSearchInput, uniError, '');
            if (uniIdInput) uniIdInput.value = '';
            setFieldError(deptInput, deptError, '');
            setFieldError(phoneInput, phoneError, '');
            form.querySelectorAll('input[name="gender"]').forEach(r => r.classList.remove('is-invalid'));
            if (genderError) genderError.style.display = 'none';
        });
    }

    form.addEventListener('submit', (e) => {
        if (isSubmitting) {
            e.preventDefault();
            return;
        }
        const okName = validateFullName();
        const okUni  = validateUniversity();
        const okDept = validateDepartment();
        const okGen  = validateGender();
        const okPh   = validatePhone();

        if (!okName || !okUni || !okDept || !okGen || !okPh) {
            e.preventDefault();
            e.stopPropagation();
            const firstInvalid = form.querySelector('.is-invalid');
            if (firstInvalid) firstInvalid.focus();
            return;
        }

        isSubmitting = true;
        if (submitBtn) submitBtn.disabled = true;
        if (submitSpinner) submitSpinner.classList.remove('d-none');
        if (submitBtnText) submitBtnText.textContent = 'Submitting...';
    });
});
</script>
</body>
</html>
