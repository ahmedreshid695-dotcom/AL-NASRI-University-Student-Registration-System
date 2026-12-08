<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class SettingsService
{
    private static ?array $webCache = null;
    private static ?array $secCache = null;

    public static function getWebsiteSettings(): array
    {
        if (self::$webCache !== null) {
            return self::$webCache;
        }
        $out = [];
        try {
            $rows = Database::getConnection()->query('SELECT setting_key, setting_value FROM website_settings')->fetchAll();
            foreach ($rows as $r) {
                $out[$r['setting_key']] = $r['setting_value'];
            }
        } catch (\Throwable $e) {
            error_log('SettingsService fallback: ' . $e->getMessage());
        }
        self::$webCache = $out;
        return $out;
    }

    public static function updateWebsiteSettings(array $data): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('INSERT INTO website_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($data as $k => $v) {
            $stmt->execute([$k, (string)$v]);
        }
        self::$webCache = null;
    }

    public static function getAppearanceDefaults(): array
    {
        return [
            'logo_path'              => '',
            'logo_width'             => '56',
            'logo_height'            => '56',
            'show_logo_registration' => '1',
            'show_logo_admin_login'  => '1',
            'reg_bg_image'           => '',
            'reg_bg_color'           => '#F0EEFF',
            'reg_bg_position'        => 'center center',
            'reg_bg_size'            => 'cover',
            'reg_bg_overlay'         => '0.00',
            'login_bg_image'         => '',
            'login_bg_color'         => '#F0EEFF',
            'login_bg_position'      => 'center center',
            'login_bg_size'          => 'cover',
            'login_bg_overlay'       => '0.00',
            'primary_color'          => '#673AB7',
            'secondary_color'        => '#452080',
            'button_color'           => '#673AB7',
            'text_color'             => '#252238',
            'accent_color'           => '#F0EEFF',
        ];
    }

    public static function getAppearanceSettings(): array
    {
        $defaults = self::getAppearanceDefaults();
        $web = self::getWebsiteSettings();
        foreach ($defaults as $k => $v) {
            if (isset($web[$k]) && $web[$k] !== '') {
                $defaults[$k] = $web[$k];
            } elseif (array_key_exists($k, $web)) {
                $defaults[$k] = $web[$k];
            }
        }
        return $defaults;
    }

    public static function restoreAppearanceDefaults(): void
    {
        self::updateWebsiteSettings(self::getAppearanceDefaults());
    }

    public static function assetUrlWithVersion(string $relativePath): string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($relativePath === '') {
            return '';
        }
        $fullPath = ROOT_PATH . '/' . $relativePath;
        if (!file_exists($fullPath)) {
            return '';
        }
        $ver = (int)@filemtime($fullPath);
        return $relativePath . '?v=' . $ver;
    }

    public static function getSecuritySettings(): array
    {
        if (self::$secCache !== null) {
            return self::$secCache;
        }
        $rows = Database::getConnection()->query('SELECT setting_key, setting_value FROM security_settings')->fetchAll();
        $out = [
            'max_failed_attempts' => '5',
            'lockout_minutes' => '15',
            'session_timeout_minutes' => '30',
            'min_password_length' => '8',
            'require_strong_password' => '1',
            'require_2fa_for_admins' => '0',
            'security_notifications' => '1',
        ];
        foreach ($rows as $r) {
            $out[$r['setting_key']] = $r['setting_value'];
        }
        self::$secCache = $out;
        return $out;
    }

    public static function updateSecuritySettings(array $data): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('INSERT INTO security_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($data as $k => $v) {
            $stmt->execute([$k, (string)$v]);
        }
        self::$secCache = null;
    }
}
