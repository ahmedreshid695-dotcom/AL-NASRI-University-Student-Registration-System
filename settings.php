<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Services\SettingsService;

if (!$isSuper) {
    echo '<div class="alert alert-danger">Super Admin privileges required.</div>';
    return;
}

$web = SettingsService::getWebsiteSettings();
?>
<div class="card card-modern bg-white p-4" style="max-width: 760px;">
    <h5 class="fw-bold mb-3">Website Settings</h5>
    <form method="POST" action="admin_dashboard.php?tab=settings" enctype="multipart/form-data">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="update_website_settings">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Website Name</label>
                <input type="text" name="site_name" class="form-control" required value="<?= e($web['site_name'] ?? 'ALNASRI') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Website Title</label>
                <input type="text" name="site_title" class="form-control" required value="<?= e($web['site_title'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Website Description</label>
                <textarea name="site_description" class="form-control" rows="2"><?= e($web['site_description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Contact Email</label>
                <input type="email" name="contact_email" class="form-control" value="<?= e($web['contact_email'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Contact Phone</label>
                <input type="text" name="contact_phone" class="form-control" value="<?= e($web['contact_phone'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Contact Address</label>
                <input type="text" name="contact_address" class="form-control" value="<?= e($web['contact_address'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Primary Theme Color</label>
                <input type="color" name="primary_color" class="form-control form-control-color w-100" value="<?= e($web['primary_color'] ?? '#0f5132') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Accent Color</label>
                <input type="color" name="accent_color" class="form-control form-control-color w-100" value="<?= e($web['accent_color'] ?? '#d4a017') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Upload Logo (PNG/JPG/WEBP, max 2MB)</label>
                <input type="file" name="logo" class="form-control" accept="image/png,image/jpeg,image/webp">
                <?php if (!empty($web['logo_path'])): ?>
                    <div class="mt-2"><img src="<?= e($web['logo_path']) ?>" height="36" alt="Current Logo"></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Upload Favicon (ICO/PNG, max 2MB)</label>
                <input type="file" name="favicon" class="form-control" accept="image/png,image/x-icon">
                <?php if (!empty($web['favicon_path'])): ?>
                    <div class="mt-2"><img src="<?= e($web['favicon_path']) ?>" height="24" alt="Current Favicon"></div>
                <?php endif; ?>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-alnasri">Save Website Settings</button>
            </div>
        </div>
    </form>
</div>
