<?php
declare(strict_types=1);

namespace App\Core;

class Validator
{
    public static function clean(string $value): string
    {
        return trim($value);
    }

    public static function isValidEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 190;
    }

    public static function normalizePhone(string $phone): string
    {
        $cleaned = preg_replace('/[\s\-\(\)]+/', '', trim($phone));
        return $cleaned ?? '';
    }

    public static function isValidPhone(string $phone): bool
    {
        $norm = self::normalizePhone($phone);
        // Accepts Ethiopian local (09XXXXXXXX / 07XXXXXXXX), +2519/7XXXXXXXX, or international 8-15 digits
        if (preg_match('/^(?:\+251|251|0)?[79]\d{8}$/', $norm)) {
            return true;
        }
        return (bool)preg_match('/^\+?[1-9]\d{7,14}$/', $norm);
    }

    public static function isValidGender(string $gender): bool
    {
        return in_array($gender, ['Male', 'Female'], true);
    }

    public static function validatePassword(string $password, int $minLength = 8, bool $requireStrong = true): ?string
    {
        if (strlen($password) < $minLength) {
            return "Password must be at least {$minLength} characters long.";
        }
        if ($requireStrong) {
            if (!preg_match('/[A-Z]/', $password)) {
                return 'Password must contain at least one uppercase letter.';
            }
            if (!preg_match('/[a-z]/', $password)) {
                return 'Password must contain at least one lowercase letter.';
            }
            if (!preg_match('/[0-9]/', $password)) {
                return 'Password must contain at least one number.';
            }
            if (!preg_match('/[^A-Za-z0-9]/', $password)) {
                return 'Password must contain at least one special character.';
            }
        }
        return null;
    }

    public static function validateImageUpload(array $file, int $maxBytes = 5242880): array
    {
        $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK) {
            $msg = match ($err) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Image exceeds maximum allowed upload size.',
                UPLOAD_ERR_PARTIAL => 'Image was only partially uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing server temporary upload folder.',
                UPLOAD_ERR_CANT_WRITE => 'Server failed to write uploaded file.',
                default => 'File upload failed.',
            };
            return ['ok' => false, 'error' => $msg];
        }
        if (($file['size'] ?? 0) > $maxBytes || ($file['size'] ?? 0) <= 0) {
            $mb = round($maxBytes / 1048576, 1);
            return ['ok' => false, 'error' => "File size must be between 1 byte and {$mb} MB."];
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/png'      => 'png',
            'image/jpeg'     => 'jpg',
            'image/webp'     => 'webp',
            'image/gif'      => 'gif',
            'image/x-icon'   => 'ico',
            'image/vnd.microsoft.icon' => 'ico',
        ];
        if (!isset($allowed[$mime])) {
            return ['ok' => false, 'error' => 'Invalid image format. Only PNG, JPG, WEBP, GIF, and ICO are allowed.'];
        }
        return ['ok' => true, 'ext' => $allowed[$mime], 'mime' => $mime];
    }
}
