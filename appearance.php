<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Services\SettingsService;

if (!$isSuper) {
    echo '<div class="alert alert-danger">Super Admin privileges required.</div>';
    return;
}

$app = SettingsService::getAppearanceSettings();
$logoUrl = SettingsService::assetUrlWithVersion((string)$app['logo_path']);
$regBgUrl = SettingsService::assetUrlWithVersion((string)$app['reg_bg_image']);
$loginBgUrl = SettingsService::assetUrlWithVersion((string)$app['login_bg_image']);
$positions = ['center center', 'top center', 'bottom center', 'left center', 'right center'];
$sizes = ['cover', 'contain', 'auto'];
?>
<div class="row g-4">
    <div class="col-xl-7">
        <form method="POST" action="admin_dashboard.php?tab=appearance" enctype="multipart/form-data" id="appearanceForm">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="appearance_save">

            <!-- A. Branding / Logo -->
            <div class="card card-modern bg-white p-4 mb-4">
                <h6 class="fw-bold text-purple mb-3"><i class="bi bi-image me-2"></i>Branding &amp; Logo</h6>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Upload AL-NASRI Logo (PNG/JPG/WEBP, max 2MB)</label>
                        <input type="file" name="logo" id="logoFileInput" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                        <?php if (!empty($app['logo_path'])): ?>
                            <div class="form-check mt-2 small">
                                <input class="form-check-input" type="checkbox" name="remove_logo" id="remove_logo">
                                <label class="form-check-label text-danger" for="remove_logo">Remove current logo</label>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 text-center">
                        <div class="small text-muted mb-1">Current Logo</div>
                        <?php if ($logoUrl !== ''): ?>
                            <img src="<?= e($logoUrl) ?>" id="logoPreviewThumb" style="max-width:72px;max-height:72px;" alt="Logo">
                        <?php else: ?>
                            <img src="" id="logoPreviewThumb" style="max-width:72px;max-height:72px;display:none;" alt="Logo">
                            <span class="badge bg-light text-muted border" id="logoNoneBadge">None</span>
                        <?php endif; ?>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Logo Width (px)</label>
                        <input type="number" name="logo_width" id="logoWidthInput" class="form-control form-control-sm" min="24" max="220" value="<?= e($app['logo_width']) ?>">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Logo Height (px)</label>
                        <input type="number" name="logo_height" id="logoHeightInput" class="form-control form-control-sm" min="24" max="220" value="<?= e($app['logo_height']) ?>">
                    </div>
                    <div class="col-md-6 d-flex flex-column justify-content-end">
                        <div class="form-check small">
                            <input class="form-check-input" type="checkbox" name="show_logo_registration" id="showLogoReg" <?= $app['show_logo_registration'] === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="showLogoReg">Show logo on Registration page</label>
                        </div>
                        <div class="form-check small">
                            <input class="form-check-input" type="checkbox" name="show_logo_admin_login" id="showLogoLogin" <?= $app['show_logo_admin_login'] === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="showLogoLogin">Show logo on Admin Login page</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- B. Registration Page Appearance -->
            <div class="card card-modern bg-white p-4 mb-4">
                <h6 class="fw-bold text-purple mb-3"><i class="bi bi-card-heading me-2"></i>Registration Page Background</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Background Image</label>
                        <input type="file" name="reg_bg_file" id="regBgFileInput" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                        <?php if (!empty($app['reg_bg_image'])): ?>
                            <div class="form-check mt-1 small">
                                <input class="form-check-input" type="checkbox" name="remove_reg_bg" id="remove_reg_bg">
                                <label class="form-check-label text-danger" for="remove_reg_bg">Remove background image</label>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Background Color</label>
                        <input type="color" name="reg_bg_color" id="regBgColor" class="form-control form-control-color w-100" value="<?= e($app['reg_bg_color']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Overlay Opacity</label>
                        <input type="number" name="reg_bg_overlay" id="regBgOverlay" class="form-control form-control-sm" step="0.05" min="0" max="0.85" value="<?= e($app['reg_bg_overlay']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Image Position</label>
                        <select name="reg_bg_position" id="regBgPos" class="form-select form-select-sm">
                            <?php foreach ($positions as $pos): ?>
                                <option value="<?= e($pos) ?>" <?= $app['reg_bg_position'] === $pos ? 'selected' : '' ?>><?= e(ucwords($pos)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Image Sizing</label>
                        <select name="reg_bg_size" id="regBgSize" class="form-select form-select-sm">
                            <?php foreach ($sizes as $sz): ?>
                                <option value="<?= e($sz) ?>" <?= $app['reg_bg_size'] === $sz ? 'selected' : '' ?>><?= e(ucfirst($sz)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- C. Admin Login Page Appearance -->
            <div class="card card-modern bg-white p-4 mb-4">
                <h6 class="fw-bold text-purple mb-3"><i class="bi bi-shield-lock me-2"></i>Admin Login Page Background</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Background Image</label>
                        <input type="file" name="login_bg_file" id="loginBgFileInput" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                        <?php if (!empty($app['login_bg_image'])): ?>
                            <div class="form-check mt-1 small">
                                <input class="form-check-input" type="checkbox" name="remove_login_bg" id="remove_login_bg">
                                <label class="form-check-label text-danger" for="remove_login_bg">Remove background image</label>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Background Color</label>
                        <input type="color" name="login_bg_color" id="loginBgColor" class="form-control form-control-color w-100" value="<?= e($app['login_bg_color']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Overlay Opacity</label>
                        <input type="number" name="login_bg_overlay" id="loginBgOverlay" class="form-control form-control-sm" step="0.05" min="0" max="0.85" value="<?= e($app['login_bg_overlay']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Image Position</label>
                        <select name="login_bg_position" id="loginBgPos" class="form-select form-select-sm">
                            <?php foreach ($positions as $pos): ?>
                                <option value="<?= e($pos) ?>" <?= $app['login_bg_position'] === $pos ? 'selected' : '' ?>><?= e(ucwords($pos)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Image Sizing</label>
                        <select name="login_bg_size" id="loginBgSize" class="form-select form-select-sm">
                            <?php foreach ($sizes as $sz): ?>
                                <option value="<?= e($sz) ?>" <?= $app['login_bg_size'] === $sz ? 'selected' : '' ?>><?= e(ucfirst($sz)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- D. Theme Colors -->
            <div class="card card-modern bg-white p-4 mb-4">
                <h6 class="fw-bold text-purple mb-3"><i class="bi bi-palette me-2"></i>Theme Colors</h6>
                <div class="row g-3">
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold">Primary Color</label>
                        <input type="color" name="primary_color" id="primaryColorInput" class="form-control form-control-color w-100" value="<?= e($app['primary_color']) ?>">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold">Secondary / Dark</label>
                        <input type="color" name="secondary_color" id="secondaryColorInput" class="form-control form-control-color w-100" value="<?= e($app['secondary_color']) ?>">
                    </div>
                    <div class="col-6 col-md-4">
                        <label class="form-label small fw-semibold">Button Color</label>
                        <input type="color" name="button_color" id="buttonColorInput" class="form-control form-control-color w-100" value="<?= e($app['button_color']) ?>">
                    </div>
                    <div class="col-6 col-md-6">
                        <label class="form-label small fw-semibold">Text Color</label>
                        <input type="color" name="text_color" id="textColorInput" class="form-control form-control-color w-100" value="<?= e($app['text_color']) ?>">
                    </div>
                    <div class="col-6 col-md-6">
                        <label class="form-label small fw-semibold">Accent Color</label>
                        <input type="color" name="accent_color" id="accentColorInput" class="form-control form-control-color w-100" value="<?= e($app['accent_color']) ?>">
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 mb-4">
                <button type="submit" class="btn btn-purple">Save Appearance Changes</button>
            </div>
        </form>

        <form method="POST" action="admin_dashboard.php?tab=appearance" onsubmit="return confirm('Restore all appearance settings to defaults?');">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="appearance_restore">
            <button type="submit" class="btn btn-outline-danger btn-sm">Restore Defaults</button>
        </form>
    </div>

    <!-- E. Live Preview -->
    <div class="col-xl-5">
        <div class="card card-modern bg-white p-3 sticky-top" style="top: 1rem;">
            <h6 class="fw-bold text-purple mb-3"><i class="bi bi-eye me-2"></i>Live Preview</h6>

            <div class="small fw-semibold text-muted mb-1">Registration Page Preview</div>
            <div id="previewRegWrap" class="p-3 rounded-3 border mb-3" style="background-color: <?= e($app['reg_bg_color']) ?>;<?= $regBgUrl !== '' ? "background-image:linear-gradient(rgba(0,0,0,{$app['reg_bg_overlay']}),rgba(0,0,0,{$app['reg_bg_overlay']})),url('" . e($regBgUrl) . "');background-position:" . e($app['reg_bg_position']) . ";background-size:" . e($app['reg_bg_size']) . ";background-repeat:no-repeat;" : '' ?>">
                <div id="previewRegCard" class="bg-white rounded-3 p-3 shadow-sm" style="border-top: 6px solid <?= e($app['primary_color']) ?>;">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <img id="previewRegLogo" src="<?= e($logoUrl) ?>" style="width:<?= (int)$app['logo_width'] ?>px;height:<?= (int)$app['logo_height'] ?>px;object-fit:contain;<?= ($logoUrl !== '' && $app['show_logo_registration'] === '1') ? '' : 'display:none;' ?>" alt="">
                        <strong id="previewRegTitle" style="color: <?= e($app['text_color']) ?>;">Student Registration Form</strong>
                    </div>
                    <div class="small text-muted mb-2">Welcome! Please complete the form below carefully.</div>
                    <button type="button" id="previewRegBtn" class="btn btn-sm text-white" style="background-color: <?= e($app['button_color']) ?>;">Submit</button>
                </div>
            </div>

            <div class="small fw-semibold text-muted mb-1">Admin Login Page Preview</div>
            <div id="previewLoginWrap" class="p-3 rounded-3 border d-flex justify-content-center" style="background-color: <?= e($app['login_bg_color']) ?>;<?= $loginBgUrl !== '' ? "background-image:linear-gradient(rgba(0,0,0,{$app['login_bg_overlay']}),rgba(0,0,0,{$app['login_bg_overlay']})),url('" . e($loginBgUrl) . "');background-position:" . e($app['login_bg_position']) . ";background-size:" . e($app['login_bg_size']) . ";background-repeat:no-repeat;" : '' ?>">
                <div class="bg-white rounded-3 shadow-sm overflow-hidden" style="width: 240px;">
                    <div id="previewLoginHeader" class="text-white text-center p-2" style="background-color: <?= e($app['primary_color']) ?>;">
                        <img id="previewLoginLogo" src="<?= e($logoUrl) ?>" class="mb-1" style="width:<?= (int)$app['logo_width'] ?>px;height:<?= (int)$app['logo_height'] ?>px;object-fit:contain;<?= ($logoUrl !== '' && $app['show_logo_admin_login'] === '1') ? '' : 'display:none;' ?>" alt="">
                        <div class="small fw-semibold">AL-NASRI Admin</div>
                    </div>
                    <div class="p-2 text-center">
                        <div class="border rounded p-1 mb-2 small text-muted">Username / Password</div>
                        <button type="button" id="previewLoginBtn" class="btn btn-sm text-white w-100" style="background-color: <?= e($app['button_color']) ?>;">Login</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    let regBgDataUrl = <?= json_encode($regBgUrl) ?>;
    let loginBgDataUrl = <?= json_encode($loginBgUrl) ?>;

    const applyBg = (el, imgUrl, color, pos, size, overlay) => {
        el.style.backgroundColor = color;
        if (imgUrl) {
            const ov = parseFloat(overlay || '0') || 0;
            el.style.backgroundImage = `linear-gradient(rgba(0,0,0,${ov}), rgba(0,0,0,${ov})), url('${imgUrl}')`;
            el.style.backgroundPosition = pos;
            el.style.backgroundSize = size;
            el.style.backgroundRepeat = 'no-repeat';
        } else {
            el.style.backgroundImage = 'none';
        }
    };

    const sync = () => {
        const p = document.getElementById('primaryColorInput').value;
        const b = document.getElementById('buttonColorInput').value;
        const t = document.getElementById('textColorInput').value;
        const rBg = document.getElementById('regBgColor').value;
        const rPos = document.getElementById('regBgPos').value;
        const rSize = document.getElementById('regBgSize').value;
        const rOv = document.getElementById('regBgOverlay').value;
        const lBg = document.getElementById('loginBgColor').value;
        const lPos = document.getElementById('loginBgPos').value;
        const lSize = document.getElementById('loginBgSize').value;
        const lOv = document.getElementById('loginBgOverlay').value;
        const lw = document.getElementById('logoWidthInput').value;
        const lh = document.getElementById('logoHeightInput').value;
        const showReg = document.getElementById('showLogoReg').checked;
        const showLogin = document.getElementById('showLogoLogin').checked;

        const rmLogo = document.getElementById('remove_logo')?.checked;
        const rmRegBg = document.getElementById('remove_reg_bg')?.checked;
        const rmLoginBg = document.getElementById('remove_login_bg')?.checked;

        applyBg(document.getElementById('previewRegWrap'), rmRegBg ? '' : regBgDataUrl, rBg, rPos, rSize, rOv);
        document.getElementById('previewRegCard').style.borderTopColor = p;
        document.getElementById('previewRegTitle').style.color = t;
        document.getElementById('previewRegBtn').style.backgroundColor = b;

        applyBg(document.getElementById('previewLoginWrap'), rmLoginBg ? '' : loginBgDataUrl, lBg, lPos, lSize, lOv);
        document.getElementById('previewLoginHeader').style.backgroundColor = p;
        document.getElementById('previewLoginBtn').style.backgroundColor = b;

        ['previewRegLogo', 'previewLoginLogo'].forEach((id, idx) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.style.width = lw + 'px';
            el.style.height = lh + 'px';
            const hasSrc = !rmLogo && el.getAttribute('src') && el.getAttribute('src') !== '';
            el.style.display = (hasSrc && (idx === 0 ? showReg : showLogin)) ? 'inline-block' : 'none';
        });
    };

    document.querySelectorAll('#appearanceForm input, #appearanceForm select').forEach(el => {
        el.addEventListener('input', sync);
        el.addEventListener('change', sync);
    });

    const bindFilePreview = (inputId, cb) => {
        const input = document.getElementById(inputId);
        if (!input) return;
        input.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                cb(ev.target.result);
                sync();
            };
            reader.readAsDataURL(file);
        });
    };

    bindFilePreview('logoFileInput', (url) => {
        document.getElementById('previewRegLogo').src = url;
        document.getElementById('previewLoginLogo').src = url;
        const thumb = document.getElementById('logoPreviewThumb');
        if (thumb) { thumb.src = url; thumb.style.display = 'inline-block'; }
        const badge = document.getElementById('logoNoneBadge');
        if (badge) badge.style.display = 'none';
    });
    bindFilePreview('regBgFileInput', (url) => { regBgDataUrl = url; });
    bindFilePreview('loginBgFileInput', (url) => { loginBgDataUrl = url; });
});
</script>
