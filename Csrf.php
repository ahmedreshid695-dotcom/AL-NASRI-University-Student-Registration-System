<?php
declare(strict_types=1);

namespace App\Core;

class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        Session::start();
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION[self::KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $token): bool
    {
        Session::start();
        if (empty($token) || empty($_SESSION[self::KEY])) {
            return false;
        }
        return hash_equals((string)$_SESSION[self::KEY], $token);
    }

    public static function requireValid(): void
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!self::verify(is_string($token) ? $token : null)) {
            http_response_code(403);
            die('Invalid or missing CSRF token. Please refresh the page and try again.');
        }
    }
}
