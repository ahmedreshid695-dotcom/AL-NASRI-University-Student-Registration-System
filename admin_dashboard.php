<?php

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Security;
use App\Core\Session;
use App\Core\Validator;
use App\Services\AdminAuthService;
use App\Services\BackupService;
use App\Services\DepartmentService;
use App\Services\SecurityService;
use App\Services\SettingsService;
use App\Services\StudentService;
use App\Services\UniversityService;

Security::sendHeaders();
$admin = AdminAuthService::requireAdmin();
$isSuper = ($admin['role'] === 'super_admin');
$tab = (string)($_GET['tab'] ?? 'overview');
$allowedTabs = ['overview', 'students', 'universities', 'departments', 'admins', 'reports', 'notifications', 'profile', 'appearance', 'security', 'logs', 'settings', 'backup'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'overview';
}

// Handle all POST actions with CSRF & server-side authorization
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $action = (string)($_POST['action'] ?? '');
    $pdo = Database::getConnection();

    // --- University CRUD ---
    if ($action === 'uni_create' || $action === 'uni_update') {
        if (!AdminAuthService::hasPermission($admin, 'universities.manage')) {
            http_response_code(403);
            exit('Forbidden');
        }
        $res = $action === 'uni_create'
            ? UniversityService::create($_POST)
            : UniversityService::update((int)($_POST['id'] ?? 0), $_POST);
        if ($res['ok']) {
            SecurityService::logActivity((int)$admin['id'], $admin['username'], $action === 'uni_create' ? 'University Created' : 'University Updated', 'university', (string)($res['id'] ?? $_POST['id'] ?? ''), (string)($_POST['name'] ?? ''));
            Session::setFlash('success', 'University saved successfully.');
        } else {
            Session::setFlash('error', $res['error']);
        }
        Security::redirect('admin_dashboard.php?tab=universities');
    }

    if ($action === 'uni_toggle') {
        if (!AdminAuthService::hasPermission($admin, 'universities.manage')) {
            http_response_code(403);
            exit('Forbidden');
        }
        $id = (int)($_POST['id'] ?? 0);
        $newStatus = (string)($_POST['status'] ?? 'active');
        UniversityService::toggleStatus($id, $newStatus);
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'University Status Changed', 'university', (string)$id, "Status set to {$newStatus}");
        Session::setFlash('success', 'University status updated.');
        Security::redirect('admin_dashboard.php?tab=universities');
    }

    if ($action === 'uni_delete') {
        if (!AdminAuthService::hasPermission($admin, 'universities.manage')) {
            http_response_code(403);
            exit('Forbidden');
        }
        $id = (int)($_POST['id'] ?? 0);
        $res = UniversityService::safeDelete($id);
        if ($res['ok']) {
            SecurityService::logActivity((int)$admin['id'], $admin['username'], 'University Deleted', 'university', (string)$id, 'Deleted university.');
            Session::setFlash('success', 'University deleted.');
        } else {
            Session::setFlash('error', $res['error']);
        }
        Security::redirect('admin_dashboard.php?tab=universities');
    }

    // --- Department CRUD ---
    if ($action === 'dept_create' || $action === 'dept_update') {
        if (!AdminAuthService::hasPermission($admin, 'departments.manage')) {
            http_response_code(403);
            exit('Forbidden');
        }
        $res = $action === 'dept_create'
            ? DepartmentService::create($_POST)
            : DepartmentService::update((int)($_POST['id'] ?? 0), $_POST);
        if ($res['ok']) {
            SecurityService::logActivity((int)$admin['id'], $admin['username'], $action === 'dept_create' ? 'Department Created' : 'Department Updated', 'department', (string)($res['id'] ?? $_POST['id'] ?? ''), (string)($_POST['name'] ?? ''));
            Session::setFlash('success', 'Department saved successfully.');
        } else {
            Session::setFlash('error', $res['error']);
        }
        Security::redirect('admin_dashboard.php?tab=departments');
    }

    if ($action === 'dept_toggle') {
        if (!AdminAuthService::hasPermission($admin, 'departments.manage')) {
            http_response_code(403);
            exit('Forbidden');
        }
        $id = (int)($_POST['id'] ?? 0);
        $newStatus = (string)($_POST['status'] ?? 'active');
        DepartmentService::toggleStatus($id, $newStatus);
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Department Status Changed', 'department', (string)$id, "Status set to {$newStatus}");
        Session::setFlash('success', 'Department status updated.');
        Security::redirect('admin_dashboard.php?tab=departments');
    }

    if ($action === 'dept_delete') {
        if (!AdminAuthService::hasPermission($admin, 'departments.manage')) {
            http_response_code(403);
            exit('Forbidden');
        }
        $id = (int)($_POST['id'] ?? 0);
        $res = DepartmentService::safeDelete($id);
        if ($res['ok']) {
            SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Department Deleted', 'department', (string)$id, 'Deleted department.');
            Session::setFlash('success', 'Department deleted.');
        } else {
            Session::setFlash('error', $res['error']);
        }
        Security::redirect('admin_dashboard.php?tab=departments');
    }

    // --- Student Management ---
    if ($action === 'student_create') {
        if (!AdminAuthService::hasPermission($admin, 'students.edit')) {
            http_response_code(403);
            exit('Forbidden');
        }
        $res = StudentService::registerPublic($_POST);
        if ($res['ok']) {
            SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Student Created', 'student', (string)($res['id'] ?? ''), 'Added student manually.');
            Session::setFlash('success', 'Student added successfully.');
        } else {
            Session::setFlash('error', $res['error'] ?? 'Could not add student.');
        }
        Security::redirect('admin_dashboard.php?tab=students');
    }

    if ($action === 'student_update') {
        if (!AdminAuthService::hasPermission($admin, 'students.edit')) {
            http_response_code(403);
            exit('Forbidden');
        }
        $id = (int)($_POST['id'] ?? 0);
        $res = StudentService::adminUpdateStudent($id, [
            'full_name'      => $_POST['full_name'] ?? '',
            'phone'          => $_POST['phone'] ?? '',
            'gender'         => $_POST['gender'] ?? '',
            'university_id'  => $_POST['university_id'] ?? 0,
            'department_id'  => $_POST['department_id'] ?? 0,
            'account_status' => 'active',
        ]);
        if ($res['ok']) {
            SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Student Updated', 'student', (string)$id, 'Updated student details.');
            Session::setFlash('success', 'Student updated successfully.');
        } else {
            Session::setFlash('error', $res['error']);
        }
        Security::redirect('admin_dashboard.php?tab=students');
    }

    if ($action === 'student_status') {
        if (!AdminAuthService::hasPermission($admin, 'students.edit')) {
            http_response_code(403);
            exit('Forbidden');
        }
        $id = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? 'active');
        StudentService::updateStatus($id, $status);
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Student Status Changed', 'student', (string)$id, "Account status set to {$status}");
        Session::setFlash('success', 'Student status updated.');
        Security::redirect('admin_dashboard.php?tab=students');
    }

    if ($action === 'student_delete') {
        if (!AdminAuthService::hasPermission($admin, 'students.delete')) {
            http_response_code(403);
            exit('Forbidden');
        }
        $id = (int)($_POST['id'] ?? 0);
        StudentService::deleteStudent($id);
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Student Deleted', 'student', (string)$id, 'Deleted student record.');
        Session::setFlash('success', 'Student record deleted.');
        Security::redirect('admin_dashboard.php?tab=students');
    }

    // --- Admin Management (Super Admin Only) ---
    if ($action === 'admin_create') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        $uname = trim((string)($_POST['username'] ?? ''));
        $fname = trim((string)($_POST['full_name'] ?? ''));
        $pw = (string)($_POST['password'] ?? '');
        $perms = array_values(array_intersect((array)($_POST['permissions'] ?? []), array_keys(AdminAuthService::ALL_PERMISSIONS)));
        $sec = SettingsService::getSecuritySettings();
        $pwErr = Validator::validatePassword($pw, max(8, (int)$sec['min_password_length']), ($sec['require_strong_password'] ?? '1') === '1');
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $uname) || $fname === '' || $pwErr !== null) {
            Session::setFlash('error', $pwErr ?? 'Valid username and full name are required.');
        } else {
            $dup = $pdo->prepare('SELECT id FROM admins WHERE username = ?');
            $dup->execute([$uname]);
            if ($dup->fetch()) {
                Session::setFlash('error', 'Username already exists.');
            } else {
                $pdo->prepare("INSERT INTO admins (username, password_hash, full_name, role, permissions, status, password_changed_at) VALUES (?, ?, ?, 'admin', ?, 'active', NOW())")
                    ->execute([$uname, password_hash($pw, PASSWORD_DEFAULT), $fname, json_encode($perms)]);
                $newId = $pdo->lastInsertId();
                SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Admin Created', 'admin', $newId, "Created admin '{$uname}'.");
                Session::setFlash('success', "Admin '{$uname}' created.");
            }
        }
        Security::redirect('admin_dashboard.php?tab=admins');
    }

    if ($action === 'admin_update') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        $res = AdminAuthService::updateAdminAccount((int)($_POST['id'] ?? 0), (int)$admin['id'], $admin['username'], $_POST);
        Session::setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Administrator updated.' : $res['error']);
        Security::redirect('admin_dashboard.php?tab=admins');
    }

    if ($action === 'admin_reset_password') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        $res = AdminAuthService::resetAdminPassword((int)($_POST['id'] ?? 0), (string)($_POST['new_password'] ?? ''), (int)$admin['id'], $admin['username']);
        Session::setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Administrator password updated.' : $res['error']);
        Security::redirect('admin_dashboard.php?tab=admins');
    }

    if ($action === 'admin_delete') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        $res = AdminAuthService::deleteAdminAccount((int)($_POST['id'] ?? 0), (int)$admin['id'], $admin['username']);
        Session::setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Administrator deleted.' : $res['error']);
        Security::redirect('admin_dashboard.php?tab=admins');
    }

    if ($action === 'admin_toggle_status') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        $targetId = (int)($_POST['id'] ?? 0);
        if ($targetId === (int)$admin['id']) {
            Session::setFlash('error', 'You cannot disable your own account.');
        } else {
            $newStatus = ($_POST['status'] ?? 'active') === 'disabled' ? 'disabled' : 'active';
            $pdo->prepare("UPDATE admins SET status = ? WHERE id = ? AND role = 'admin'")->execute([$newStatus, $targetId]);
            if ($newStatus === 'disabled') {
                $pdo->prepare('UPDATE admin_sessions SET is_revoked = 1 WHERE admin_id = ?')->execute([$targetId]);
            }
            SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Admin Status Changed', 'admin', (string)$targetId, "Status set to {$newStatus}");
            Session::setFlash('success', 'Admin status updated.');
        }
        Security::redirect('admin_dashboard.php?tab=admins');
    }

    if ($action === 'admin_update_perms') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        $targetId = (int)($_POST['id'] ?? 0);
        $perms = array_values(array_intersect((array)($_POST['permissions'] ?? []), array_keys(AdminAuthService::ALL_PERMISSIONS)));
        $pdo->prepare("UPDATE admins SET permissions = ? WHERE id = ? AND role = 'admin'")->execute([json_encode($perms), $targetId]);
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Admin Permissions Updated', 'admin', (string)$targetId, implode(', ', $perms));
        Session::setFlash('success', 'Admin permissions updated.');
        Security::redirect('admin_dashboard.php?tab=admins');
    }

    // --- Admin Own Profile ---
    if ($action === 'profile_update') {
        $avatarPath = null;
        if (!empty($_FILES['avatar']['name'])) {
            $check = Validator::validateImageUpload($_FILES['avatar']);
            if (!$check['ok']) {
                Session::setFlash('error', 'Profile Photo: ' . $check['error']);
                Security::redirect('admin_dashboard.php?tab=profile');
            }
            $avatarDir = UPLOAD_PATH . '/avatars';
            if (!is_dir($avatarDir)) {
                @mkdir($avatarDir, 0755, true);
            }
            $destName = 'admin_' . (int)$admin['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $check['ext'];
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $avatarDir . '/' . $destName)) {
                $avatarPath = 'assets/uploads/avatars/' . $destName;
            }
        }
        $res = AdminAuthService::updateOwnProfile(
            (int)$admin['id'],
            (string)($_POST['full_name'] ?? ''),
            (string)($_POST['username'] ?? ''),
            $avatarPath
        );
        Session::setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Profile updated successfully.' : $res['error']);
        Security::redirect('admin_dashboard.php?tab=profile');
    }

    if ($action === 'profile_password') {
        $newPw = (string)($_POST['new_password'] ?? '');
        $confirmPw = (string)($_POST['confirm_password'] ?? '');
        if ($newPw !== $confirmPw) {
            Session::setFlash('error', 'New password and confirmation do not match.');
            Security::redirect('admin_dashboard.php?tab=profile');
        }
        $res = AdminAuthService::changePassword((int)$admin['id'], (string)($_POST['current_password'] ?? ''), $newPw);
        Session::setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Password updated and other sessions invalidated.' : $res['error']);
        Security::redirect('admin_dashboard.php?tab=profile');
    }

    // --- Website Appearance Management (Super Admin Only) ---
    if ($action === 'appearance_restore') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        SettingsService::restoreAppearanceDefaults();
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Appearance Restored', 'settings', 'appearance', 'Restored default appearance settings.');
        Session::setFlash('success', 'Appearance settings restored to defaults.');
        Security::redirect('admin_dashboard.php?tab=appearance');
    }

    if ($action === 'appearance_save') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        $hex = static fn(string $val, string $fallback): string => preg_match('/^#[0-9a-fA-F]{6}$/', $val) ? strtoupper($val) : $fallback;
        $posAllowed = ['center center', 'top center', 'bottom center', 'left center', 'right center'];
        $sizeAllowed = ['cover', 'contain', 'auto'];

        $currentApp = SettingsService::getAppearanceSettings();
        $data = [
            'logo_width'             => (string)max(24, min(220, (int)($_POST['logo_width'] ?? 56))),
            'logo_height'            => (string)max(24, min(220, (int)($_POST['logo_height'] ?? 56))),
            'show_logo_registration' => isset($_POST['show_logo_registration']) ? '1' : '0',
            'show_logo_admin_login'  => isset($_POST['show_logo_admin_login']) ? '1' : '0',
            'reg_bg_color'           => $hex((string)($_POST['reg_bg_color'] ?? ''), '#F0EEFF'),
            'reg_bg_position'        => in_array((string)($_POST['reg_bg_position'] ?? ''), $posAllowed, true) ? $_POST['reg_bg_position'] : 'center center',
            'reg_bg_size'            => in_array((string)($_POST['reg_bg_size'] ?? ''), $sizeAllowed, true) ? $_POST['reg_bg_size'] : 'cover',
            'reg_bg_overlay'         => number_format(max(0.0, min(0.85, (float)($_POST['reg_bg_overlay'] ?? 0))), 2, '.', ''),
            'login_bg_color'         => $hex((string)($_POST['login_bg_color'] ?? ''), '#F0EEFF'),
            'login_bg_position'      => in_array((string)($_POST['login_bg_position'] ?? ''), $posAllowed, true) ? $_POST['login_bg_position'] : 'center center',
            'login_bg_size'          => in_array((string)($_POST['login_bg_size'] ?? ''), $sizeAllowed, true) ? $_POST['login_bg_size'] : 'cover',
            'login_bg_overlay'       => number_format(max(0.0, min(0.85, (float)($_POST['login_bg_overlay'] ?? 0))), 2, '.', ''),
            'primary_color'          => $hex((string)($_POST['primary_color'] ?? ''), '#673AB7'),
            'secondary_color'        => $hex((string)($_POST['secondary_color'] ?? ''), '#452080'),
            'button_color'           => $hex((string)($_POST['button_color'] ?? ''), '#673AB7'),
            'text_color'             => $hex((string)($_POST['text_color'] ?? ''), '#252238'),
            'accent_color'           => $hex((string)($_POST['accent_color'] ?? ''), '#F0EEFF'),
        ];

        foreach (['remove_logo' => 'logo_path', 'remove_reg_bg' => 'reg_bg_image', 'remove_login_bg' => 'login_bg_image'] as $chk => $key) {
            if (isset($_POST[$chk])) {
                if (!empty($currentApp[$key]) && str_starts_with($currentApp[$key], 'assets/uploads/branding/')) {
                    @unlink(ROOT_PATH . '/' . $currentApp[$key]);
                }
                $data[$key] = '';
            }
        }

        $brandDir = UPLOAD_PATH . '/branding';
        if (!is_dir($brandDir)) {
            @mkdir($brandDir, 0755, true);
        }
        foreach (['logo' => 'logo_path', 'reg_bg_file' => 'reg_bg_image', 'login_bg_file' => 'login_bg_image'] as $field => $key) {
            if (isset($_FILES[$field]) && (int)($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $check = Validator::validateImageUpload($_FILES[$field], 5242880);
                if (!$check['ok']) {
                    Session::setFlash('error', $field . ': ' . $check['error']);
                    Security::redirect('admin_dashboard.php?tab=appearance');
                }
                $destName = $key . '_' . bin2hex(random_bytes(6)) . '.' . $check['ext'];
                $destFull = $brandDir . '/' . $destName;
                if (!move_uploaded_file($_FILES[$field]['tmp_name'], $destFull)) {
                    Session::setFlash('error', $field . ': Failed to save uploaded image to server.');
                    Security::redirect('admin_dashboard.php?tab=appearance');
                }
                if (!empty($currentApp[$key]) && str_starts_with($currentApp[$key], 'assets/uploads/branding/')) {
                    @unlink(ROOT_PATH . '/' . $currentApp[$key]);
                }
                $data[$key] = 'assets/uploads/branding/' . $destName;
            }
        }

        SettingsService::updateWebsiteSettings($data);
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Appearance Updated', 'settings', 'appearance', 'Updated branding/background/theme appearance.');
        Session::setFlash('success', 'Website appearance settings saved.');
        Security::redirect('admin_dashboard.php?tab=appearance');
    }

    // --- Security Management ---
    if ($action === 'change_password') {
        $res = AdminAuthService::changePassword((int)$admin['id'], (string)($_POST['current_password'] ?? ''), (string)($_POST['new_password'] ?? ''));
        Session::setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Password updated and other sessions invalidated.' : $res['error']);
        Security::redirect('admin_dashboard.php?tab=security');
    }

    if ($action === 'change_username') {
        $res = AdminAuthService::changeUsername((int)$admin['id'], (string)($_POST['current_password'] ?? ''), (string)($_POST['new_username'] ?? ''));
        Session::setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Username updated.' : $res['error']);
        Security::redirect('admin_dashboard.php?tab=security');
    }

    if ($action === 'revoke_session') {
        $sid = (string)($_POST['session_id'] ?? '');
        if ($isSuper) {
            $pdo->prepare('UPDATE admin_sessions SET is_revoked = 1 WHERE session_id = ?')->execute([$sid]);
        } else {
            $pdo->prepare('UPDATE admin_sessions SET is_revoked = 1 WHERE session_id = ? AND admin_id = ?')->execute([$sid, $admin['id']]);
        }
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Session Terminated', 'session', substr($sid, 0, 12), 'Terminated active admin session.');
        Session::setFlash('success', 'Session terminated.');
        Security::redirect('admin_dashboard.php?tab=security');
    }

    if ($action === '2fa_start') {
        $setup = AdminAuthService::start2faSetup((int)$admin['id'], $admin['username']);
        $_SESSION['_2fa_setup_preview'] = $setup;
        Security::redirect('admin_dashboard.php?tab=security');
    }

    if ($action === '2fa_confirm') {
        $res = AdminAuthService::confirm2faSetup((int)$admin['id'], $admin['username'], (string)($_POST['totp_code'] ?? ''));
        if ($res['ok']) {
            unset($_SESSION['_2fa_setup_preview']);
            $_SESSION['_2fa_recovery_once'] = $res['recovery_codes'];
            Session::setFlash('success', '2FA enabled successfully! Save your recovery codes below.');
        } else {
            Session::setFlash('error', $res['error']);
        }
        Security::redirect('admin_dashboard.php?tab=security');
    }

    if ($action === '2fa_disable') {
        $res = AdminAuthService::disable2fa((int)$admin['id'], $admin['username'], (string)($_POST['current_password'] ?? ''));
        Session::setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? '2FA disabled.' : $res['error']);
        Security::redirect('admin_dashboard.php?tab=security');
    }

    if ($action === 'update_security_settings') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        $data = [
            'max_failed_attempts'     => (string)max(3, min(20, (int)($_POST['max_failed_attempts'] ?? 5))),
            'lockout_minutes'         => (string)max(1, min(1440, (int)($_POST['lockout_minutes'] ?? 15))),
            'session_timeout_minutes' => (string)max(5, min(480, (int)($_POST['session_timeout_minutes'] ?? 30))),
            'min_password_length'     => (string)max(8, min(32, (int)($_POST['min_password_length'] ?? 8))),
            'require_strong_password' => isset($_POST['require_strong_password']) ? '1' : '0',
            'require_2fa_for_admins'  => isset($_POST['require_2fa_for_admins']) ? '1' : '0',
            'security_notifications'  => isset($_POST['security_notifications']) ? '1' : '0',
        ];
        SettingsService::updateSecuritySettings($data);
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Security Settings Updated', 'settings', 'security', json_encode($data));
        SecurityService::createAlert('security_policy_changed', 'medium', "Security policy updated by '{$admin['username']}'.");
        Session::setFlash('success', 'Security policy settings updated.');
        Security::redirect('admin_dashboard.php?tab=security');
    }

    if ($action === 'resolve_alert') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        SecurityService::resolveAlert((int)($_POST['alert_id'] ?? 0), $admin['username']);
        Session::setFlash('success', 'Alert marked as resolved.');
        $ret = ($_POST['return_tab'] ?? 'security') === 'notifications' ? 'notifications' : 'security';
        Security::redirect('admin_dashboard.php?tab=' . $ret);
    }

    if ($action === 'delete_alert') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        $alertId = (int)($_POST['alert_id'] ?? 0);
        SecurityService::deleteAlert($alertId);
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Notification Deleted', 'alert', (string)$alertId, 'Deleted notification.');
        Session::setFlash('success', 'Notification deleted.');
        Security::redirect('admin_dashboard.php?tab=notifications');
    }

    if ($action === 'clear_alerts') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        SecurityService::clearAllAlerts();
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Notifications Cleared', 'alert', null, 'Cleared all notifications.');
        Session::setFlash('success', 'All notifications deleted.');
        Security::redirect('admin_dashboard.php?tab=notifications');
    }

    // --- Website Settings (Super Admin Only) ---
    if ($action === 'update_website_settings') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        $data = [
            'site_name'        => trim((string)($_POST['site_name'] ?? 'ALNASRI')),
            'site_title'       => trim((string)($_POST['site_title'] ?? '')),
            'site_description' => trim((string)($_POST['site_description'] ?? '')),
            'contact_email'    => trim((string)($_POST['contact_email'] ?? '')),
            'contact_phone'    => trim((string)($_POST['contact_phone'] ?? '')),
            'contact_address'  => trim((string)($_POST['contact_address'] ?? '')),
            'primary_color'    => preg_match('/^#[0-9a-fA-F]{6}$/', (string)($_POST['primary_color'] ?? '')) ? $_POST['primary_color'] : '#0f5132',
            'accent_color'     => preg_match('/^#[0-9a-fA-F]{6}$/', (string)($_POST['accent_color'] ?? '')) ? $_POST['accent_color'] : '#d4a017',
        ];

        $brandDir = UPLOAD_PATH . '/branding';
        if (!is_dir($brandDir)) {
            @mkdir($brandDir, 0755, true);
        }
        foreach (['logo' => 'logo_path', 'favicon' => 'favicon_path'] as $field => $settingKey) {
            if (!empty($_FILES[$field]['name'])) {
                $check = Validator::validateImageUpload($_FILES[$field]);
                if (!$check['ok']) {
                    Session::setFlash('error', ucfirst($field) . ': ' . $check['error']);
                    Security::redirect('admin_dashboard.php?tab=settings');
                }
                $destName = $field . '_' . bin2hex(random_bytes(6)) . '.' . $check['ext'];
                if (move_uploaded_file($_FILES[$field]['tmp_name'], $brandDir . '/' . $destName)) {
                    $data[$settingKey] = 'assets/uploads/branding/' . $destName;
                }
            }
        }

        SettingsService::updateWebsiteSettings($data);
        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Website Settings Updated', 'settings', 'website', 'Updated site branding & info.');
        Session::setFlash('success', 'Website settings saved.');
        Security::redirect('admin_dashboard.php?tab=settings');
    }

    // --- Database Backup & Restore (Super Admin Only) ---
    if ($action === 'backup_create') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        $res = BackupService::createBackup($admin['username']);
        if ($res['ok']) {
            SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Database Backup Created', 'backup', $res['filename'], 'Size: ' . $res['size'] . ' bytes');
            Session::setFlash('success', 'Backup created: ' . $res['filename']);
        } else {
            Session::setFlash('error', $res['error']);
        }
        Security::redirect('admin_dashboard.php?tab=backup');
    }

    if ($action === 'backup_restore') {
        if (!$isSuper) {
            http_response_code(403);
            exit('Forbidden');
        }
        if (($_POST['confirm_restore'] ?? '') !== 'RESTORE') {
            Session::setFlash('error', 'Please type RESTORE to confirm database restoration.');
            Security::redirect('admin_dashboard.php?tab=backup');
        }
        $res = BackupService::restoreFromBackup((string)($_POST['filename'] ?? ''), $admin['username']);
        Session::setFlash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Database restored successfully.' : $res['error']);
        Security::redirect('admin_dashboard.php?tab=backup');
    }
}

$web = SettingsService::getWebsiteSettings();
$appSettings = SettingsService::getAppearanceSettings();
$logoUrl = SettingsService::assetUrlWithVersion((string)$appSettings['logo_path']);
$adminAvatar = !empty($admin['avatar_path']) && file_exists(ROOT_PATH . '/' . $admin['avatar_path']) ? SettingsService::assetUrlWithVersion((string)$admin['avatar_path']) : '';
$unreadAlertsCount = (int)Database::getConnection()->query('SELECT COUNT(*) FROM security_alerts WHERE is_resolved = 0')->fetchColumn();

$flashSuccess = Session::getFlash('success');
$flashError = Session::getFlash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | <?= e($web['site_name'] ?? 'AL-NASRI') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css?v=20261205" rel="stylesheet">
    <link href="assets/css/admin.css?v=20261205" rel="stylesheet">
</head>
<body class="adm-shell">
<div class="adm-backdrop" id="admBackdrop"></div>
<div class="adm-layout">
    <!-- Deep Purple Collapsible Sidebar -->
    <aside class="adm-sidebar no-print" id="admSidebar">
        <div class="adm-brand">
            <div class="adm-brand-icon">
                <?php if ($logoUrl !== ''): ?>
                    <img src="<?= e($logoUrl) ?>" alt="AL-NASRI" style="width:100%;height:100%;object-fit:contain;">
                <?php else: ?>
                    <i class="bi bi-mortarboard-fill fs-5 text-white"></i>
                <?php endif; ?>
            </div>
            <div class="adm-brand-text">
                <div class="fw-bold fs-6">AL-NASRI</div>
                <div class="opacity-75" style="font-size:0.72rem;">Registration Admin</div>
            </div>
        </div>

        <nav class="adm-nav">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'overview' ? 'active' : '' ?>" href="?tab=overview" title="Dashboard">
                        <i class="bi bi-grid-1x2-fill"></i><span class="nav-label">Dashboard</span>
                    </a>
                </li>
                <?php if (AdminAuthService::hasPermission($admin, 'students.view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $tab === 'students' ? 'active' : '' ?>" href="?tab=students" title="Students">
                            <i class="bi bi-people-fill"></i><span class="nav-label">Students</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (AdminAuthService::hasPermission($admin, 'universities.manage')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $tab === 'universities' ? 'active' : '' ?>" href="?tab=universities" title="Universities">
                            <i class="bi bi-building"></i><span class="nav-label">Universities</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (AdminAuthService::hasPermission($admin, 'departments.manage')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $tab === 'departments' ? 'active' : '' ?>" href="?tab=departments" title="Departments">
                            <i class="bi bi-diagram-3-fill"></i><span class="nav-label">Departments</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($isSuper): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $tab === 'admins' ? 'active' : '' ?>" href="?tab=admins" title="Admin Management">
                            <i class="bi bi-person-gear"></i><span class="nav-label">Admin Management</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (AdminAuthService::hasPermission($admin, 'reports.view')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $tab === 'reports' ? 'active' : '' ?>" href="?tab=reports" title="Reports">
                            <i class="bi bi-file-earmark-bar-graph-fill"></i><span class="nav-label">Reports</span>
                        </a>
                    </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'notifications' ? 'active' : '' ?>" href="?tab=notifications" title="Notifications">
                        <i class="bi bi-bell-fill"></i><span class="nav-label">Notifications</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'profile' ? 'active' : '' ?>" href="?tab=profile" title="My Profile">
                        <i class="bi bi-person-circle"></i><span class="nav-label">My Profile</span>
                    </a>
                </li>
                <?php if ($isSuper): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $tab === 'appearance' ? 'active' : '' ?>" href="?tab=appearance" title="System Settings">
                            <i class="bi bi-sliders"></i><span class="nav-label">System Settings</span>
                        </a>
                    </li>
                <?php endif; ?>
                <li class="nav-item mt-3 pt-3 border-top border-light border-opacity-10">
                    <a class="nav-link adm-logout" href="admin_logout.php" title="Logout">
                        <i class="bi bi-box-arrow-right"></i><span class="nav-label">Logout</span>
                    </a>
                </li>
            </ul>
        </nav>
    </aside>

    <!-- Main Workspace -->
    <div class="adm-main">
        <!-- Glassmorphism Topbar -->
        <header class="adm-topbar no-print">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-purple" type="button" id="sidebarToggle" aria-label="Toggle Sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <div class="fw-semibold" style="font-size:0.98rem;">Welcome, <?= e($admin['full_name']) ?></div>
                    <div class="text-muted" style="font-size:0.78rem;"><?= e(date('l, M j, Y')) ?></div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <a href="?tab=notifications" class="position-relative btn btn-sm btn-light border rounded-circle d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;" title="Notifications">
                    <i class="bi bi-bell text-purple"></i>
                    <?php if ($unreadAlertsCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">
                            <?= $unreadAlertsCount ?>
                        </span>
                    <?php endif; ?>
                </a>

                <div class="dropdown">
                    <button class="btn btn-link text-decoration-none text-dark p-0 d-flex align-items-center gap-2 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php if ($adminAvatar !== ''): ?>
                            <img src="<?= e($adminAvatar) ?>" alt="Profile" class="adm-avatar">
                        <?php else: ?>
                            <span class="adm-avatar-fallback"><?= e(strtoupper(substr($admin['full_name'], 0, 1))) ?></span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold small"><?= e($admin['full_name']) ?></div>
                            <div class="text-muted" style="font-size:0.75rem;"><?= e($admin['role']) ?></div>
                        </li>
                        <li><a class="dropdown-item small" href="?tab=profile"><i class="bi bi-person me-2"></i>My Profile</a></li>
                        <?php if ($isSuper): ?>
                            <li><a class="dropdown-item small" href="?tab=appearance"><i class="bi bi-sliders me-2"></i>System Settings</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item small text-danger" href="admin_logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="adm-content">
            <?php if ($flashSuccess): ?>
                <div class="alert alert-success alert-dismissible fade show no-print"><?= e($flashSuccess) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if ($flashError): ?>
                <div class="alert alert-danger alert-dismissible fade show no-print"><?= e($flashError) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <?php
            $viewFile = __DIR__ . '/views/admin/' . $tab . '.php';
            if (file_exists($viewFile)) {
                require $viewFile;
            }
            ?>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('admBackdrop');
    if (window.innerWidth >= 992 && localStorage.getItem('alnasri_sidebar_collapsed') === '1') {
        document.body.classList.add('sidebar-collapsed');
    }
    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            if (window.innerWidth < 992) {
                document.body.classList.toggle('sidebar-mobile-open');
            } else {
                document.body.classList.toggle('sidebar-collapsed');
                localStorage.setItem('alnasri_sidebar_collapsed', document.body.classList.contains('sidebar-collapsed') ? '1' : '0');
            }
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', () => {
            document.body.classList.remove('sidebar-mobile-open');
        });
    }
});
</script>
</body>
</html>