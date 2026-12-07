<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Security;
use App\Core\Session;
use App\Core\Validator;

class AuthService
{
    public static function isGoogleConfigured(): bool
    {
        global $ALNASRI_SECRETS;
        return !empty($ALNASRI_SECRETS['google']['client_id']);
    }

    public static function getGoogleClientId(): string
    {
        global $ALNASRI_SECRETS;
        return (string)($ALNASRI_SECRETS['google']['client_id'] ?? '');
    }

    public static function registerWithEmail(array $data): array
    {
        $fullName = Validator::clean((string)($data['full_name'] ?? ''));
        $email = strtolower(Validator::clean((string)($data['email'] ?? '')));
        $password = (string)($data['password'] ?? '');
        $phone = Validator::clean((string)($data['phone'] ?? ''));
        $gender = (string)($data['gender'] ?? '');
        $universityId = (int)($data['university_id'] ?? 0);
        $departmentId = (int)($data['department_id'] ?? 0);

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            return ['ok' => false, 'error' => 'Full name is required.'];
        }
        if (!Validator::isValidEmail($email)) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.'];
        }
        if (!Validator::isValidPhone($phone)) {
            return ['ok' => false, 'error' => 'Please enter a valid phone number (8-20 digits).'];
        }
        if (!Validator::isValidGender($gender)) {
            return ['ok' => false, 'error' => 'Please select a valid gender.'];
        }
        if ($universityId <= 0 || $departmentId <= 0) {
            return ['ok' => false, 'error' => 'Please select both university and department.'];
        }
        if (!DepartmentService::belongsToActiveUniversity($departmentId, $universityId)) {
            return ['ok' => false, 'error' => 'Selected department does not belong to the selected university.'];
        }

        $sec = SettingsService::getSecuritySettings();
        $pwErr = Validator::validatePassword(
            $password,
            max(8, (int)($sec['min_password_length'] ?? 8)),
            ($sec['require_strong_password'] ?? '1') === '1'
        );
        if ($pwErr !== null) {
            return ['ok' => false, 'error' => $pwErr];
        }

        if (!SmtpMailer::isConfigured()) {
            return [
                'ok' => false,
                'error' => 'Email verification service (SMTP) is not configured yet. Registration cannot proceed without real email verification.',
            ];
        }

        $pdo = Database::getConnection();
        $dup = $pdo->prepare('SELECT id FROM students WHERE email = ? LIMIT 1');
        $dup->execute([$email]);
        if ($dup->fetch()) {
            return ['ok' => false, 'error' => 'An account with this email address already exists.'];
        }

        $pdo->beginTransaction();
        try {
            $studentCode = StudentService::generateStudentId();
            $pwHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO students (student_id, full_name, email, password_hash, phone, gender, university_id, department_id, auth_provider, email_verified, account_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'email', 0, 'pending')"
            );
            $stmt->execute([$studentCode, $fullName, $email, $pwHash, $phone, $gender, $universityId, $departmentId]);
            $studentId = (int)$pdo->lastInsertId();

            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = date('Y-m-d H:i:s', time() + 86400);

            $tStmt = $pdo->prepare('INSERT INTO email_verification_tokens (student_id, pending_email, token_hash, expires_at) VALUES (?, ?, ?, ?)');
            $tStmt->execute([$studentId, $email, $tokenHash, $expiresAt]);

            $verifyUrl = base_url('verify_email.php?token=' . urlencode($rawToken));
            $mail = self::sendVerificationEmail($email, $fullName, $verifyUrl);
            if (!$mail['ok']) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => $mail['error'] ?? 'Failed to send verification email. Account was not created.'];
            }

            $pdo->commit();
            return [
                'ok' => true,
                'message' => 'Registration submitted! A verification link has been sent to your email address. Please verify your email before logging in.',
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Student registration error: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Registration failed due to a server error.'];
        }
    }

    public static function sendVerificationEmail(string $email, string $name, string $verifyUrl): array
    {
        $web = SettingsService::getWebsiteSettings();
        $siteName = $web['site_name'] ?? 'ALNASRI';
        $safeName = e($name);
        $safeUrl = e($verifyUrl);

        $html = "
        <div style='font-family:Segoe UI,Arial,sans-serif;max-width:600px;margin:0 auto;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;'>
            <div style='background:#0f5132;color:#ffffff;padding:20px 24px;'>
                <h2 style='margin:0;font-size:20px;'>" . e($siteName) . " – Email Verification</h2>
            </div>
            <div style='padding:24px;color:#1e293b;line-height:1.6;'>
                <p>Assalamu Alaikum <strong>{$safeName}</strong>,</p>
                <p>Thank you for registering with <strong>" . e($siteName) . "</strong>. Please click the button below to verify your email address:</p>
                <p style='margin:24px 0;'>
                    <a href='{$safeUrl}' style='background:#0f5132;color:#ffffff;padding:12px 24px;text-decoration:none;border-radius:6px;font-weight:bold;display:inline-block;'>Verify My Email</a>
                </p>
                <p style='font-size:13px;color:#64748b;'>This link expires in 24 hours and can only be used once. After verifying, please log in manually using your email and password.</p>
                <p style='font-size:12px;color:#94a3b8;word-break:break-all;'>If the button does not work, copy this link: {$safeUrl}</p>
            </div>
        </div>";

        return SmtpMailer::sendHtml($email, $name, "{$siteName} – Verify Your Email Address", $html);
    }

    public static function verifyEmailToken(string $rawToken): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
            return ['ok' => false, 'error' => 'Invalid verification link.'];
        }

        $tokenHash = hash('sha256', $rawToken);
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('SELECT * FROM email_verification_tokens WHERE token_hash = ? LIMIT 1');
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['ok' => false, 'error' => 'Verification link is invalid or does not exist.'];
        }
        if ($row['used_at'] !== null) {
            return ['ok' => false, 'error' => 'This verification link has already been used. Please log in to your account.'];
        }
        if (strtotime($row['expires_at']) < time()) {
            return ['ok' => false, 'error' => 'This verification link has expired. Please request a new verification email.'];
        }

        $pdo->beginTransaction();
        try {
            $u1 = $pdo->prepare('UPDATE email_verification_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL');
            $u1->execute([$row['id']]);
            if ($u1->rowCount() === 0) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'This verification link has already been used.'];
            }

            $u2 = $pdo->prepare(
                "UPDATE students
                 SET email = ?, email_verified = 1, email_verified_at = NOW(),
                     account_status = CASE WHEN account_status = 'pending' THEN 'active' ELSE account_status END
                 WHERE id = ?"
            );
            $u2->execute([$row['pending_email'], $row['student_id']]);

            $pdo->commit();
            // IMPORTANT: Do NOT log the student in automatically!
            return [
                'ok' => true,
                'message' => 'Your email has been verified successfully. Please log in to your account.',
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Email verification error: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Verification failed due to a server error.'];
        }
    }

    public static function resendVerification(string $email): array
    {
        $email = strtolower(Validator::clean($email));
        if (!Validator::isValidEmail($email)) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.'];
        }
        if (!SmtpMailer::isConfigured()) {
            return ['ok' => false, 'error' => 'SMTP email service is not configured.'];
        }

        $ip = Security::clientIp();
        $pdo = Database::getConnection();

        // Rate limit: max 3 resends per 15 minutes per email+IP
        $rStmt = $pdo->prepare('SELECT * FROM email_resend_limits WHERE email = ? AND ip_address = ? LIMIT 1');
        $rStmt->execute([$email, $ip]);
        $limitRow = $rStmt->fetch();
        if ($limitRow) {
            $windowAge = time() - strtotime($limitRow['window_start']);
            if ($windowAge < 900 && (int)$limitRow['attempt_count'] >= 3) {
                return ['ok' => false, 'error' => 'Too many resend requests. Please wait 15 minutes before trying again.'];
            }
            if ($windowAge >= 900) {
                $pdo->prepare('UPDATE email_resend_limits SET attempt_count = 1, window_start = NOW(), last_attempt_at = NOW() WHERE id = ?')
                    ->execute([$limitRow['id']]);
            } else {
                $pdo->prepare('UPDATE email_resend_limits SET attempt_count = attempt_count + 1, last_attempt_at = NOW() WHERE id = ?')
                    ->execute([$limitRow['id']]);
            }
        } else {
            $pdo->prepare('INSERT INTO email_resend_limits (email, ip_address, attempt_count, window_start, last_attempt_at) VALUES (?, ?, 1, NOW(), NOW())')
                ->execute([$email, $ip]);
        }

        // Anti-enumeration generic message if account doesn't exist or is already verified
        $sStmt = $pdo->prepare('SELECT id, full_name, email_verified, account_status FROM students WHERE email = ? LIMIT 1');
        $sStmt->execute([$email]);
        $student = $sStmt->fetch();

        if (!$student || (int)$student['email_verified'] === 1 || $student['account_status'] === 'suspended') {
            return [
                'ok' => true,
                'message' => 'If an unverified account exists for this email, a new verification link has been sent.',
            ];
        }

        // Invalidate previous unused tokens
        $pdo->prepare('UPDATE email_verification_tokens SET used_at = NOW() WHERE student_id = ? AND used_at IS NULL')
            ->execute([$student['id']]);

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + 86400);
        $pdo->prepare('INSERT INTO email_verification_tokens (student_id, pending_email, token_hash, expires_at) VALUES (?, ?, ?, ?)')
            ->execute([$student['id'], $email, $tokenHash, $expiresAt]);

        $verifyUrl = base_url('verify_email.php?token=' . urlencode($rawToken));
        $mail = self::sendVerificationEmail($email, $student['full_name'], $verifyUrl);
        if (!$mail['ok']) {
            return ['ok' => false, 'error' => $mail['error'] ?? 'Could not send verification email.'];
        }

        return [
            'ok' => true,
            'message' => 'If an unverified account exists for this email, a new verification link has been sent.',
        ];
    }

    public static function loginWithEmail(string $email, string $password): array
    {
        $email = strtolower(Validator::clean($email));
        if (!Validator::isValidEmail($email) || $password === '') {
            return ['ok' => false, 'error' => 'Invalid email or password.'];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM students WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $student = $stmt->fetch();

        if (!$student || empty($student['password_hash']) || !password_verify($password, $student['password_hash'])) {
            return ['ok' => false, 'error' => 'Invalid email or password.'];
        }
        if ((int)$student['email_verified'] !== 1) {
            return ['ok' => false, 'error' => 'Your email address is not verified yet. Please check your inbox for the verification link.'];
        }
        if ($student['account_status'] === 'suspended') {
            return ['ok' => false, 'error' => 'Your account has been suspended. Please contact the administrator.'];
        }
        if ($student['account_status'] !== 'active') {
            return ['ok' => false, 'error' => 'Your account is not active yet.'];
        }

        $pdo->prepare('UPDATE students SET last_login_at = NOW() WHERE id = ?')->execute([$student['id']]);
        Session::regenerate();
        $_SESSION['student_id'] = (int)$student['id'];
        $_SESSION['student_auth_at'] = time();

        return ['ok' => true, 'student_id' => (int)$student['id']];
    }

    public static function verifyGoogleIdToken(string $idToken): array
    {
        $clientId = self::getGoogleClientId();
        if ($clientId === '') {
            return ['ok' => false, 'error' => 'Google Sign-In is not configured on this server.'];
        }
        if ($idToken === '' || substr_count($idToken, '.') !== 2) {
            return ['ok' => false, 'error' => 'Invalid Google token format.'];
        }

        $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken);
        $response = null;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $response = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($response === false || $httpCode !== 200) {
                return ['ok' => false, 'error' => 'Google token verification failed.'];
            }
        } else {
            $ctx = stream_context_create(['http' => ['timeout' => 10]]);
            $response = @file_get_contents($url, false, $ctx);
            if ($response === false) {
                return ['ok' => false, 'error' => 'Unable to verify Google token.'];
            }
        }

        $payload = json_decode((string)$response, true);
        if (!is_array($payload)) {
            return ['ok' => false, 'error' => 'Invalid response from Google verification service.'];
        }

        $iss = (string)($payload['iss'] ?? '');
        $aud = (string)($payload['aud'] ?? '');
        $exp = (int)($payload['exp'] ?? 0);
        $emailVerified = $payload['email_verified'] ?? false;
        $sub = (string)($payload['sub'] ?? '');
        $email = strtolower((string)($payload['email'] ?? ''));
        $name = trim((string)($payload['name'] ?? ''));

        if (!in_array($iss, ['accounts.google.com', 'https://accounts.google.com'], true)) {
            return ['ok' => false, 'error' => 'Invalid Google token issuer.'];
        }
        if (!hash_equals($clientId, $aud)) {
            return ['ok' => false, 'error' => 'Google token audience mismatch.'];
        }
        if ($exp <= time()) {
            return ['ok' => false, 'error' => 'Google token has expired.'];
        }
        if ($emailVerified !== true && $emailVerified !== 'true' && $emailVerified !== '1') {
            return ['ok' => false, 'error' => 'Google account email is not verified.'];
        }
        if ($sub === '' || !Validator::isValidEmail($email)) {
            return ['ok' => false, 'error' => 'Incomplete Google account profile.'];
        }

        return [
            'ok' => true,
            'google_sub' => $sub,
            'email' => $email,
            'name' => $name ?: explode('@', $email)[0],
        ];
    }

    public static function handleGoogleSignIn(string $idToken): array
    {
        $verified = self::verifyGoogleIdToken($idToken);
        if (!$verified['ok']) {
            return $verified;
        }

        $pdo = Database::getConnection();
        $sub = $verified['google_sub'];
        $email = $verified['email'];

        // 1. Check by google_sub
        $stmt = $pdo->prepare('SELECT * FROM students WHERE google_sub = ? LIMIT 1');
        $stmt->execute([$sub]);
        $student = $stmt->fetch();

        // 2. Secure account linking by verified email if not yet linked
        if (!$student) {
            $eStmt = $pdo->prepare('SELECT * FROM students WHERE email = ? LIMIT 1');
            $eStmt->execute([$email]);
            $student = $eStmt->fetch();
            if ($student) {
                if ($student['account_status'] === 'suspended') {
                    return ['ok' => false, 'error' => 'Your account has been suspended.'];
                }
                $newProvider = $student['password_hash'] ? 'both' : 'google';
                $pdo->prepare(
                    "UPDATE students
                     SET google_sub = ?, auth_provider = ?, email_verified = 1,
                         email_verified_at = COALESCE(email_verified_at, NOW()),
                         account_status = CASE WHEN account_status = 'pending' THEN 'active' ELSE account_status END
                     WHERE id = ?"
                )->execute([$sub, $newProvider, $student['id']]);
            }
        }

        if ($student) {
            if ($student['account_status'] === 'suspended') {
                return ['ok' => false, 'error' => 'Your account has been suspended.'];
            }
            $pdo->prepare('UPDATE students SET last_login_at = NOW() WHERE id = ?')->execute([$student['id']]);
            Session::regenerate();
            $_SESSION['student_id'] = (int)$student['id'];
            $_SESSION['student_auth_at'] = time();
            return ['ok' => true, 'action' => 'logged_in'];
        }

        // 3. New student: store verified Google identity in session and collect required fields
        Session::start();
        $_SESSION['pending_google_reg'] = [
            'google_sub' => $sub,
            'email' => $email,
            'full_name' => $verified['name'],
            'expires_at' => time() + 900,
        ];
        return ['ok' => true, 'action' => 'complete_profile'];
    }

    public static function completeGoogleRegistration(array $data): array
    {
        Session::start();
        $pending = $_SESSION['pending_google_reg'] ?? null;
        if (!$pending || ($pending['expires_at'] ?? 0) < time()) {
            unset($_SESSION['pending_google_reg']);
            return ['ok' => false, 'error' => 'Google registration session expired. Please sign in with Google again.'];
        }

        $fullName = Validator::clean((string)($data['full_name'] ?? ''));
        $phone = Validator::clean((string)($data['phone'] ?? ''));
        $gender = (string)($data['gender'] ?? '');
        $universityId = (int)($data['university_id'] ?? 0);
        $departmentId = (int)($data['department_id'] ?? 0);

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            return ['ok' => false, 'error' => 'Full name is required.'];
        }
        if (!Validator::isValidPhone($phone)) {
            return ['ok' => false, 'error' => 'Please enter a valid phone number.'];
        }
        if (!Validator::isValidGender($gender)) {
            return ['ok' => false, 'error' => 'Please select a valid gender.'];
        }
        if (!DepartmentService::belongsToActiveUniversity($departmentId, $universityId)) {
            return ['ok' => false, 'error' => 'Selected department does not belong to the selected university.'];
        }

        $pdo = Database::getConnection();
        $dup = $pdo->prepare('SELECT id FROM students WHERE email = ? OR google_sub = ? LIMIT 1');
        $dup->execute([$pending['email'], $pending['google_sub']]);
        if ($dup->fetch()) {
            unset($_SESSION['pending_google_reg']);
            return ['ok' => false, 'error' => 'An account with this Google account or email already exists.'];
        }

        $studentCode = StudentService::generateStudentId();
        $stmt = $pdo->prepare(
            "INSERT INTO students (student_id, full_name, email, password_hash, phone, gender, university_id, department_id, auth_provider, google_sub, email_verified, email_verified_at, account_status, last_login_at)
             VALUES (?, ?, ?, NULL, ?, ?, ?, ?, 'google', ?, 1, NOW(), 'active', NOW())"
        );
        $stmt->execute([
            $studentCode,
            $fullName,
            $pending['email'],
            $phone,
            $gender,
            $universityId,
            $departmentId,
            $pending['google_sub'],
        ]);
        $studentId = (int)$pdo->lastInsertId();
        unset($_SESSION['pending_google_reg']);

        Session::regenerate();
        $_SESSION['student_id'] = $studentId;
        $_SESSION['student_auth_at'] = time();

        return ['ok' => true, 'student_id' => $studentId];
    }

    public static function currentStudent(): ?array
    {
        Session::start();
        $id = (int)($_SESSION['student_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        $student = StudentService::findById($id);
        if (!$student || $student['account_status'] !== 'active' || (int)$student['email_verified'] !== 1) {
            unset($_SESSION['student_id'], $_SESSION['student_auth_at']);
            return null;
        }
        return $student;
    }

    public static function updateStudentProfile(int $studentId, array $data): array
    {
        $student = StudentService::findById($studentId);
        if (!$student) {
            return ['ok' => false, 'error' => 'Student not found.'];
        }

        $fullName = Validator::clean((string)($data['full_name'] ?? ''));
        $email = strtolower(Validator::clean((string)($data['email'] ?? '')));
        $phone = Validator::clean((string)($data['phone'] ?? ''));
        $gender = (string)($data['gender'] ?? '');
        $universityId = (int)($data['university_id'] ?? 0);
        $departmentId = (int)($data['department_id'] ?? 0);

        if ($fullName === '' || !Validator::isValidPhone($phone) || !Validator::isValidGender($gender)) {
            return ['ok' => false, 'error' => 'Please provide valid name, phone, and gender.'];
        }
        if (!Validator::isValidEmail($email)) {
            return ['ok' => false, 'error' => 'Please provide a valid email address.'];
        }
        if (!DepartmentService::belongsToActiveUniversity($departmentId, $universityId)) {
            return ['ok' => false, 'error' => 'Selected department does not belong to the selected university.'];
        }

        $pdo = Database::getConnection();
        $emailChanged = ($email !== strtolower($student['email']));
        if ($emailChanged) {
            if (!SmtpMailer::isConfigured()) {
                return ['ok' => false, 'error' => 'Cannot change email because SMTP verification service is not configured.'];
            }
            $dup = $pdo->prepare('SELECT id FROM students WHERE email = ? AND id != ? LIMIT 1');
            $dup->execute([$email, $studentId]);
            if ($dup->fetch()) {
                return ['ok' => false, 'error' => 'Another account already uses this email address.'];
            }
        }

        $stmt = $pdo->prepare('UPDATE students SET full_name = ?, phone = ?, gender = ?, university_id = ?, department_id = ? WHERE id = ?');
        $stmt->execute([$fullName, $phone, $gender, $universityId, $departmentId, $studentId]);

        if ($emailChanged) {
            $pdo->prepare('UPDATE email_verification_tokens SET used_at = NOW() WHERE student_id = ? AND used_at IS NULL')->execute([$studentId]);
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = date('Y-m-d H:i:s', time() + 86400);
            $pdo->prepare('INSERT INTO email_verification_tokens (student_id, pending_email, token_hash, expires_at) VALUES (?, ?, ?, ?)')
                ->execute([$studentId, $email, $tokenHash, $expiresAt]);

            $verifyUrl = base_url('verify_email.php?token=' . urlencode($rawToken));
            $mail = self::sendVerificationEmail($email, $fullName, $verifyUrl);
            if (!$mail['ok']) {
                return ['ok' => false, 'error' => 'Profile updated, but verification email to new address failed: ' . ($mail['error'] ?? '')];
            }
            return ['ok' => true, 'message' => 'Profile updated. A verification link has been sent to your new email address; your email will change once verified.'];
        }

        return ['ok' => true, 'message' => 'Profile updated successfully.'];
    }
}
