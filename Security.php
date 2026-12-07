<?php
declare(strict_types=1);

namespace App\Core;

class Security
{
    public static function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        // Allow Bootstrap CDN, Google Identity Services, and FontAwesome/Bootstrap Icons
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://accounts.google.com https://apis.google.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://accounts.google.com; font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com; img-src 'self' data: https:; frame-src https://accounts.google.com; connect-src 'self' https://accounts.google.com https://oauth2.googleapis.com;");
    }

    public static function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public static function userAgent(): string
    {
        return substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'), 0, 250);
    }

    public static function redirect(string $path): never
    {
        // Only allow relative internal paths to prevent open redirect
        if (preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) {
            $path = 'index.php';
        }
        header('Location: ' . $path);
        exit;
    }

    public static function encrypt(string $plaintext): string
    {
        global $ALNASRI_SECRETS;
        $key = hash('sha256', (string)($ALNASRI_SECRETS['app_key'] ?? 'alnasri_fallback_key'), true);
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(string $encoded): ?string
    {
        global $ALNASRI_SECRETS;
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 28) {
            return null;
        }
        $key = hash('sha256', (string)($ALNASRI_SECRETS['app_key'] ?? 'alnasri_fallback_key'), true);
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? null : $plain;
    }
}
