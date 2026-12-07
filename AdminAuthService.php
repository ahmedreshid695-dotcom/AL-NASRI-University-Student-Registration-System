<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Security;
use App\Core\Session;
use App\Core\Validator;

class AdminAuthService
{
    public const ALL_PERMISSIONS = [
        'students.view'       => 'View Students',
        'students.edit'       => 'Edit & Suspend Students',
        'students.delete'     => 'Delete Students',
        'universities.manage' => 'Manage Universities',
        'departments.manage'  => 'Manage Departments',
        'reports.view'        => 'View & Export Reports',
    ];

    public static function hasAnySuperAdmin(): bool
    {
        return (int)Database::getConnection()->query("SELECT COUNT(*) FROM admins WHERE role = 'super_admin'")->fetchColumn() > 0;
    }

    public static function createInitialSuperAdmin(string $username, string $fullName, string $password): array
    {
        if (self::hasAnySuperAdmin()) {
            return ['ok' => false, 'error' => 'A Super Admin account already exists.'];
        }
        $username = trim($username);
        $fullName = trim($fullName);
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            return ['ok' => false, 'error' => 'Username must be 3-50 characters (letters, numbers, _, ., -).'];
        }
        if ($fullName === '') {
            return ['ok' => false, 'error' => 'Full name is required.'];
        }
        $pwErr = Validator::validatePassword($password, 8, true);
        if ($pwErr !== null) {
            return ['ok' => false, 'error' => $pwErr];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash, full_name, role, permissions, status, password_changed_at) VALUES (?, ?, ?, 'super_admin', NULL, 'active', NOW())");
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName]);
        $id = (int)$pdo->lastInsertId();
        SecurityService::logActivity($id, $username, 'Super Admin Created', 'admin', (string)$id, 'Initial Super Admin created during installation.');
        return ['ok' => true, 'id' => $id];
    }

    public static function login(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return ['ok' => false, 'error' => 'Username and password are required.'];
        }

        $pdo = Database::getConnection();
        $ip = Security::clientIp();
        $ua = Security::userAgent();
        $sec = SettingsService::getSecuritySettings();
        $maxAttempts = max(3, (int)$sec['max_failed_attempts']);
        $lockMinutes = max(1, (int)$sec['lockout_minutes']);

        // Check temporary lockout for username or IP
        $lockStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM admin_login_attempts
             WHERE (username = ? OR ip_address = ?) AND success = 0
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)'
        );
        $lockStmt->execute([$username, $ip, $lockMinutes]);
        $recentFails = (int)$lockStmt->fetchColumn();

        if ($recentFails >= $maxAttempts) {
            $pdo->prepare('INSERT INTO admin_login_attempts (username, ip_address, user_agent, success, failure_reason) VALUES (?, ?, ?, 0, ?)')
                ->execute([$username, $ip, $ua, 'Temporary lockout active']);
            SecurityService::createAlert('brute_force_lockout', 'high', "Repeated failed admin login attempts for '{$username}' from IP {$ip}.");
            return ['ok' => false, 'error' => "Too many failed login attempts. Please wait {$lockMinutes} minutes before trying again."];
        }

        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            $pdo->prepare('INSERT INTO admin_login_attempts (username, ip_address, user_agent, success, failure_reason) VALUES (?, ?, ?, 0, ?)')
                ->execute([$username, $ip, $ua, 'Invalid credentials']);
            if ($admin) {
                $pdo->prepare('UPDATE admins SET last_failed_login_at = NOW() WHERE id = ?')->execute([$admin['id']]);
            }
            SecurityService::logActivity($admin ? (int)$admin['id'] : null, $username, 'Failed Login', 'admin', $admin ? (string)$admin['id'] : null, "Failed login attempt from IP {$ip}");
            if ($recentFails + 1 >= $maxAttempts) {
                SecurityService::createAlert('repeated_failed_login', 'high', "Account '{$username}' reached {$maxAttempts} failed login attempts from IP {$ip}.");
            }
            return ['ok' => false, 'error' => 'Invalid username or password.'];
        }

        if ($admin['status'] !== 'active') {
            $pdo->prepare('INSERT INTO admin_login_attempts (username, ip_address, user_agent, success, failure_reason) VALUES (?, ?, ?, 0, ?)')
                ->execute([$username, $ip, $ua, 'Account disabled']);
            return ['ok' => false, 'error' => 'This administrator account is disabled.'];
        }

        // Check if 2FA is enabled
        $tfaStmt = $pdo->prepare('SELECT is_enabled FROM admin_2fa WHERE admin_id = ? LIMIT 1');
        $tfaStmt->execute([$admin['id']]);
        $tfa = $tfaStmt->fetch();

        if ($tfa && (int)$tfa['is_enabled'] === 1) {
            Session::regenerate();
            $_SESSION['admin_2fa_pending'] = [
                'admin_id' => (int)$admin['id'],
                'username' => $admin['username'],
                'expires_at' => time() + 300,
            ];
            return ['ok' => true, 'requires_2fa' => true];
        }

        self::completeLogin($admin);
        return ['ok' => true, 'requires_2fa' => false];
    }

    public static function verify2faLogin(string $code): array
    {
        Session::start();
        $pending = $_SESSION['admin_2fa_pending'] ?? null;
        if (!$pending || ($pending['expires_at'] ?? 0) < time()) {
            unset($_SESSION['admin_2fa_pending']);
            return ['ok' => false, 'error' => '2FA session expired. Please log in again.'];
        }

        $adminId = (int)$pending['admin_id'];
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ? AND status = "active" LIMIT 1');
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch();
        if (!$admin) {
            return ['ok' => false, 'error' => 'Administrator account not found.'];
        }

        $tfaStmt = $pdo->prepare('SELECT secret_encrypted, is_enabled FROM admin_2fa WHERE admin_id = ? LIMIT 1');
        $tfaStmt->execute([$adminId]);
        $tfa = $tfaStmt->fetch();
        if (!$tfa || (int)$tfa['is_enabled'] !== 1) {
            return ['ok' => false, 'error' => '2FA is not enabled for this account.'];
        }

        $secret = Security::decrypt($tfa['secret_encrypted']);
        $codeClean = strtoupper(trim($code));
        $valid = ($secret !== null && TotpService::verifyCode($secret, $codeClean));

        // Check recovery codes if TOTP didn't match
        if (!$valid) {
            $codeHash = hash('sha256', $codeClean);
            $rcStmt = $pdo->prepare('SELECT id FROM admin_recovery_codes WHERE admin_id = ? AND code_hash = ? AND used_at IS NULL LIMIT 1');
            $rcStmt->execute([$adminId, $codeHash]);
            $rc = $rcStmt->fetch();
            if ($rc) {
                $pdo->prepare('UPDATE admin_recovery_codes SET used_at = NOW() WHERE id = ?')->execute([$rc['id']]);
                $valid = true;
                SecurityService::logActivity($adminId, $admin['username'], '2FA Recovery Code Used', 'admin', (string)$adminId, 'Signed in using single-use recovery code.');
            }
        }

        if (!$valid) {
            $pdo->prepare('INSERT INTO admin_login_attempts (username, ip_address, user_agent, success, failure_reason) VALUES (?, ?, ?, 0, ?)')
                ->execute([$admin['username'], Security::clientIp(), Security::userAgent(), 'Invalid 2FA code']);
            return ['ok' => false, 'error' => 'Invalid 2FA or recovery code.'];
        }

        unset($_SESSION['admin_2fa_pending']);
        self::completeLogin($admin);
        return ['ok' => true];
    }

    private static function completeLogin(array $admin): void
    {
        $pdo = Database::getConnection();
        $ip = Security::clientIp();
        $ua = Security::userAgent();
        $sec = SettingsService::getSecuritySettings();
        $timeoutMin = max(5, (int)$sec['session_timeout_minutes']);

        Session::regenerate();
        $sid = session_id();
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_auth_at'] = time();

        $pdo->prepare('INSERT INTO admin_login_attempts (username, ip_address, user_agent, success) VALUES (?, ?, ?, 1)')
            ->execute([$admin['username'], $ip, $ua]);
        $pdo->prepare('UPDATE admins SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?')
            ->execute([$ip, $admin['id']]);

        $expiresAt = date('Y-m-d H:i:s', time() + ($timeoutMin * 60));
        $pdo->prepare('INSERT INTO admin_sessions (session_id, admin_id, ip_address, user_agent, last_activity_at, expires_at) VALUES (?, ?, ?, ?, NOW(), ?) ON DUPLICATE KEY UPDATE last_activity_at = NOW(), expires_at = VALUES(expires_at), is_revoked = 0')
            ->execute([$sid, $admin['id'], $ip, $ua, $expiresAt]);

        SecurityService::logActivity((int)$admin['id'], $admin['username'], 'Admin Login', 'admin', (string)$admin['id'], "Successful login from IP {$ip}");
        SecurityService::createAlert('new_admin_session', 'low', "Admin '{$admin['username']}' started a new session from IP {$ip}.");
    }

    public static function currentAdmin(): ?array
    {
        Session::start();
        $adminId = (int)($_SESSION['admin_id'] ?? 0);
        if ($adminId <= 0) {
            return null;
        }

        $pdo = Database::getConnection();
        $sid = session_id();
        $sStmt = $pdo->prepare('SELECT * FROM admin_sessions WHERE session_id = ? AND admin_id = ? AND is_revoked = 0 AND expires_at > NOW() LIMIT 1');
        $sStmt->execute([$sid, $adminId]);
        if (!$sStmt->fetch()) {
            unset($_SESSION['admin_id'], $_SESSION['admin_auth_at']);
            return null;
        }

        $aStmt = $pdo->prepare('SELECT * FROM admins WHERE id = ? AND status = "active" LIMIT 1');
        $aStmt->execute([$adminId]);
        $admin = $aStmt->fetch();
        if (!$admin) {
            unset($_SESSION['admin_id'], $_SESSION['admin_auth_at']);
            return null;
        }

        $sec = SettingsService::getSecuritySettings();
        $timeoutMin = max(5, (int)$sec['session_timeout_minutes']);
        $newExpiry = date('Y-m-d H:i:s', time() + ($timeoutMin * 60));
        $pdo->prepare('UPDATE admin_sessions SET last_activity_at = NOW(), expires_at = ? WHERE session_id = ?')
            ->execute([$newExpiry, $sid]);

        $admin['parsed_permissions'] = $admin['permissions'] ? (json_decode($admin['permissions'], true) ?: []) : [];
        return $admin;
    }

    public static function requireAdmin(?string $permission = null): array
    {
        $admin = self::currentAdmin();
        if (!$admin) {
            Security::redirect('admin_login.php');
        }
        if ($permission !== null && !self::hasPermission($admin, $permission)) {
            http_response_code(403);
            die('Access Denied: You do not have permission to perform this action.');
        }
        return $admin;
    }

    public static function requireSuperAdmin(): array
    {
        $admin = self::requireAdmin();
        if ($admin['role'] !== 'super_admin') {
            http_response_code(403);
            die('Access Denied: Super Admin privileges required.');
        }
        return $admin;
    }

    public static function hasPermission(array $admin, string $permission): bool
    {
        if (($admin['role'] ?? '') === 'super_admin') {
            return true;
        }
        $perms = $admin['parsed_permissions'] ?? [];
        return in_array($permission, $perms, true);
    }

    public static function logout(): void
    {
        Session::start();
        $adminId = (int)($_SESSION['admin_id'] ?? 0);
        $sid = session_id();
        if ($adminId > 0) {
            $pdo = Database::getConnection();
            $uStmt = $pdo->prepare('SELECT username FROM admins WHERE id = ?');
            $uStmt->execute([$adminId]);
            $uname = (string)($uStmt->fetchColumn() ?: 'unknown');
            $pdo->prepare('UPDATE admin_sessions SET is_revoked = 1 WHERE session_id = ?')->execute([$sid]);
            SecurityService::logActivity($adminId, $uname, 'Admin Logout', 'admin', (string)$adminId, 'Logged out.');
        }
        unset($_SESSION['admin_id'], $_SESSION['admin_auth_at'], $_SESSION['admin_2fa_pending']);
        Session::regenerate();
    }

    public static function changePassword(int $adminId, string $currentPassword, string $newPassword): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch();
        if (!$admin || !password_verify($currentPassword, $admin['password_hash'])) {
            return ['ok' => false, 'error' => 'Current password is incorrect.'];
        }

        $sec = SettingsService::getSecuritySettings();
        $pwErr = Validator::validatePassword(
            $newPassword,
            max(8, (int)$sec['min_password_length']),
            ($sec['require_strong_password'] ?? '1') === '1'
        );
        if ($pwErr !== null) {
            return ['ok' => false, 'error' => $pwErr];
        }

        $pdo->prepare('UPDATE admins SET password_hash = ?, password_changed_at = NOW() WHERE id = ?')
            ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $adminId]);

        // Invalidate all other active sessions for this admin
        $sid = session_id();
        $pdo->prepare('UPDATE admin_sessions SET is_revoked = 1 WHERE admin_id = ? AND session_id != ?')->execute([$adminId, $sid]);

        SecurityService::logActivity($adminId, $admin['username'], 'Password Changed', 'admin', (string)$adminId, 'Password updated and other sessions invalidated.');
        SecurityService::createAlert('password_changed', 'medium', "Admin '{$admin['username']}' changed their password.");
        return ['ok' => true];
    }

    public static function changeUsername(int $adminId, string $currentPassword, string $newUsername): array
    {
        $newUsername = trim($newUsername);
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $newUsername)) {
            return ['ok' => false, 'error' => 'Username must be 3-50 characters (letters, numbers, _, ., -).'];
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch();
        if (!$admin || !password_verify($currentPassword, $admin['password_hash'])) {
            return ['ok' => false, 'error' => 'Current password is incorrect.'];
        }

        $dup = $pdo->prepare('SELECT id FROM admins WHERE username = ? AND id != ? LIMIT 1');
        $dup->execute([$newUsername, $adminId]);
        if ($dup->fetch()) {
            return ['ok' => false, 'error' => 'This username is already taken.'];
        }

        $old = $admin['username'];
        $pdo->prepare('UPDATE admins SET username = ? WHERE id = ?')->execute([$newUsername, $adminId]);
        SecurityService::logActivity($adminId, $newUsername, 'Username Changed', 'admin', (string)$adminId, "Changed username from '{$old}' to '{$newUsername}'.");
        return ['ok' => true];
    }

    public static function get2faStatus(int $adminId): array
    {
        $stmt = Database::getConnection()->prepare('SELECT is_enabled, verified_at FROM admin_2fa WHERE admin_id = ? LIMIT 1');
        $stmt->execute([$adminId]);
        $row = $stmt->fetch();
        return [
            'is_enabled' => $row ? ((int)$row['is_enabled'] === 1) : false,
            'verified_at' => $row['verified_at'] ?? null,
        ];
    }

    public static function start2faSetup(int $adminId, string $username): array
    {
        $secret = TotpService::generateSecret(20);
        $enc = Security::encrypt($secret);
        $pdo = Database::getConnection();
        $pdo->prepare('INSERT INTO admin_2fa (admin_id, secret_encrypted, is_enabled) VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE secret_encrypted = VALUES(secret_encrypted), is_enabled = 0, verified_at = NULL')
            ->execute([$adminId, $enc]);
        $uri = TotpService::getOtpAuthUri('ALNASRI', $username, $secret);
        return ['secret' => $secret, 'otpauth_uri' => $uri];
    }

    public static function confirm2faSetup(int $adminId, string $username, string $code): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT secret_encrypted FROM admin_2fa WHERE admin_id = ? LIMIT 1');
        $stmt->execute([$adminId]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['ok' => false, 'error' => '2FA setup has not been started.'];
        }
        $secret = Security::decrypt($row['secret_encrypted']);
        if ($secret === null || !TotpService::verifyCode($secret, $code)) {
            return ['ok' => false, 'error' => 'Invalid verification code. Please check your authenticator app time and try again.'];
        }

        $pdo->prepare('UPDATE admin_2fa SET is_enabled = 1, verified_at = NOW() WHERE admin_id = ?')->execute([$adminId]);

        // Generate 8 single-use recovery codes
        $pdo->prepare('DELETE FROM admin_recovery_codes WHERE admin_id = ?')->execute([$adminId]);
        $plainCodes = [];
        $ins = $pdo->prepare('INSERT INTO admin_recovery_codes (admin_id, code_hash) VALUES (?, ?)');
        for ($i = 0; $i < 8; $i++) {
            $c = strtoupper(bin2hex(random_bytes(4)));
            $plainCodes[] = $c;
            $ins->execute([$adminId, hash('sha256', $c)]);
        }

        SecurityService::logActivity($adminId, $username, '2FA Enabled', 'admin', (string)$adminId, 'TOTP 2FA verified and enabled.');
        return ['ok' => true, 'recovery_codes' => $plainCodes];
    }

    public static function disable2fa(int $adminId, string $username, string $currentPassword): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$adminId]);
        $hash = (string)$stmt->fetchColumn();
        if (!password_verify($currentPassword, $hash)) {
            return ['ok' => false, 'error' => 'Current password is incorrect.'];
        }
        $pdo->prepare('DELETE FROM admin_2fa WHERE admin_id = ?')->execute([$adminId]);
        $pdo->prepare('DELETE FROM admin_recovery_codes WHERE admin_id = ?')->execute([$adminId]);
        SecurityService::logActivity($adminId, $username, '2FA Disabled', 'admin', (string)$adminId, 'TOTP 2FA disabled.');
        return ['ok' => true];
    }

    public static function countActiveAdmins(): int
    {
        return (int)Database::getConnection()->query("SELECT COUNT(*) FROM admins WHERE status = 'active'")->fetchColumn();
    }

    public static function updateAdminAccount(int $targetId, int $actorId, string $actorUsername, array $data): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$targetId]);
        $target = $stmt->fetch();
        if (!$target) {
            return ['ok' => false, 'error' => 'Administrator account not found.'];
        }

        $username = trim((string)($data['username'] ?? ''));
        $fullName = trim((string)($data['full_name'] ?? ''));
        $role = ($data['role'] ?? $target['role']) === 'super_admin' ? 'super_admin' : 'admin';
        $status = ($data['status'] ?? $target['status']) === 'disabled' ? 'disabled' : 'active';

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username) || $fullName === '') {
            return ['ok' => false, 'error' => 'Valid username (3-50 chars) and full name are required.'];
        }

        $dup = $pdo->prepare('SELECT id FROM admins WHERE username = ? AND id != ? LIMIT 1');
        $dup->execute([$username, $targetId]);
        if ($dup->fetch()) {
            return ['ok' => false, 'error' => 'Username already exists.'];
        }

        // Prevent deactivating self or last active administrator
        if ($status === 'disabled') {
            if ($targetId === $actorId) {
                return ['ok' => false, 'error' => 'You cannot deactivate your own currently logged-in account.'];
            }
            if ($target['status'] === 'active' && self::countActiveAdmins() <= 1) {
                return ['ok' => false, 'error' => 'Cannot deactivate the last active administrator.'];
            }
        }

        // Prevent demoting the last active super_admin
        if ($target['role'] === 'super_admin' && $role !== 'super_admin') {
            $superCount = (int)$pdo->query("SELECT COUNT(*) FROM admins WHERE role = 'super_admin' AND status = 'active'")->fetchColumn();
            if ($superCount <= 1) {
                return ['ok' => false, 'error' => 'Cannot demote the last active Super Admin.'];
            }
        }

        $pdo->prepare('UPDATE admins SET username = ?, full_name = ?, role = ?, status = ? WHERE id = ?')
            ->execute([$username, $fullName, $role, $status, $targetId]);

        if ($status === 'disabled') {
            $pdo->prepare('UPDATE admin_sessions SET is_revoked = 1 WHERE admin_id = ?')->execute([$targetId]);
        }

        SecurityService::logActivity($actorId, $actorUsername, 'Admin Account Updated', 'admin', (string)$targetId, "Updated '{$username}' ({$role}, {$status}).");
        return ['ok' => true];
    }

    public static function resetAdminPassword(int $targetId, string $newPassword, int $actorId, string $actorUsername): array
    {
        $sec = SettingsService::getSecuritySettings();
        $pwErr = Validator::validatePassword(
            $newPassword,
            max(8, (int)$sec['min_password_length']),
            ($sec['require_strong_password'] ?? '1') === '1'
        );
        if ($pwErr !== null) {
            return ['ok' => false, 'error' => $pwErr];
        }

        $pdo = Database::getConnection();
        $pdo->prepare('UPDATE admins SET password_hash = ?, password_changed_at = NOW() WHERE id = ?')
            ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $targetId]);
        $pdo->prepare('UPDATE admin_sessions SET is_revoked = 1 WHERE admin_id = ? AND admin_id != ?')
            ->execute([$targetId, $actorId]);

        SecurityService::logActivity($actorId, $actorUsername, 'Admin Password Changed', 'admin', (string)$targetId, 'Password updated by administrator.');
        return ['ok' => true];
    }

    public static function deleteAdminAccount(int $targetId, int $actorId, string $actorUsername): array
    {
        if ($targetId === $actorId) {
            return ['ok' => false, 'error' => 'You cannot delete your own currently logged-in administrator account.'];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$targetId]);
        $target = $stmt->fetch();
        if (!$target) {
            return ['ok' => false, 'error' => 'Administrator account not found.'];
        }

        if ($target['status'] === 'active' && self::countActiveAdmins() <= 1) {
            return ['ok' => false, 'error' => 'Cannot delete the last active administrator.'];
        }
        if ($target['role'] === 'super_admin') {
            $superCount = (int)$pdo->query("SELECT COUNT(*) FROM admins WHERE role = 'super_admin' AND status = 'active'")->fetchColumn();
            if ($superCount <= 1) {
                return ['ok' => false, 'error' => 'Cannot delete the last active Super Admin.'];
            }
        }

        $pdo->prepare('DELETE FROM admins WHERE id = ?')->execute([$targetId]);
        SecurityService::logActivity($actorId, $actorUsername, 'Admin Account Deleted', 'admin', (string)$targetId, "Deleted admin '{$target['username']}'.");
        return ['ok' => true];
    }

    public static function updateOwnProfile(int $adminId, string $fullName, string $username, ?string $avatarPath = null): array
    {
        $fullName = trim($fullName);
        $username = trim($username);

        if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 150) {
            return ['ok' => false, 'error' => 'Full name must be between 2 and 150 characters.'];
        }
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            return ['ok' => false, 'error' => 'Username must be 3–50 characters (letters, numbers, _, ., -).'];
        }

        $pdo = Database::getConnection();
        $dup = $pdo->prepare('SELECT id FROM admins WHERE username = ? AND id != ? LIMIT 1');
        $dup->execute([$username, $adminId]);
        if ($dup->fetch()) {
            return ['ok' => false, 'error' => 'This username is already taken by another administrator.'];
        }

        if ($avatarPath !== null) {
            $pdo->prepare('UPDATE admins SET full_name = ?, username = ?, avatar_path = ? WHERE id = ?')
                ->execute([$fullName, $username, $avatarPath, $adminId]);
        } else {
            $pdo->prepare('UPDATE admins SET full_name = ?, username = ? WHERE id = ?')
                ->execute([$fullName, $username, $adminId]);
        }

        SecurityService::logActivity($adminId, $username, 'Profile Updated', 'admin', (string)$adminId, 'Updated own profile details.');
        return ['ok' => true];
    }
}
