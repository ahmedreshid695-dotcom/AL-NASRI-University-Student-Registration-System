<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Security;

class SecurityService
{
    public static function logActivity(?int $adminId, string $username, string $action, ?string $targetType = null, ?string $targetId = null, ?string $details = null): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('INSERT INTO admin_activity_logs (admin_id, admin_username, action, target_type, target_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$adminId, $username, $action, $targetType, $targetId, $details, Security::clientIp()]);
    }

    public static function createAlert(string $alertType, string $severity, string $message): void
    {
        $sec = SettingsService::getSecuritySettings();
        if (($sec['security_notifications'] ?? '1') !== '1' && $severity !== 'critical') {
            return;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('INSERT INTO security_alerts (alert_type, severity, message) VALUES (?, ?, ?)');
        $stmt->execute([$alertType, $severity, substr($message, 0, 250)]);
    }

    public static function resolveAlert(int $alertId, string $resolvedBy): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE security_alerts SET is_resolved = 1, resolved_by = ?, resolved_at = NOW() WHERE id = ?');
        $stmt->execute([$resolvedBy, $alertId]);
    }

    public static function deleteAlert(int $alertId): bool
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM security_alerts WHERE id = ?');
        return $stmt->execute([$alertId]);
    }

    public static function clearAllAlerts(): bool
    {
        return Database::getConnection()->exec('DELETE FROM security_alerts') !== false;
    }

    public static function getOverviewStats(): array
    {
        $pdo = Database::getConnection();
        $sec = SettingsService::getSecuritySettings();
        $maxAttempts = max(1, (int)$sec['max_failed_attempts']);
        $lockMinutes = max(1, (int)$sec['lockout_minutes']);

        $successLogins = (int)$pdo->query('SELECT COUNT(*) FROM admin_login_attempts WHERE success = 1')->fetchColumn();
        $failedLogins = (int)$pdo->query('SELECT COUNT(*) FROM admin_login_attempts WHERE success = 0')->fetchColumn();

        $lockedStmt = $pdo->prepare('SELECT COUNT(DISTINCT username) FROM (SELECT username, COUNT(*) AS cnt FROM admin_login_attempts WHERE success = 0 AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE) GROUP BY username HAVING cnt >= ?) t');
        $lockedStmt->execute([$lockMinutes, $maxAttempts]);
        $lockedAccounts = (int)$lockedStmt->fetchColumn();

        $activeSessions = (int)$pdo->query('SELECT COUNT(*) FROM admin_sessions WHERE is_revoked = 0 AND expires_at > NOW()')->fetchColumn();
        $twoFaEnabled = (int)$pdo->query('SELECT COUNT(*) FROM admin_2fa WHERE is_enabled = 1')->fetchColumn();
        $unresolvedAlerts = (int)$pdo->query('SELECT COUNT(*) FROM security_alerts WHERE is_resolved = 0')->fetchColumn();

        return [
            'successful_logins' => $successLogins,
            'failed_logins'     => $failedLogins,
            'locked_accounts'   => $lockedAccounts,
            'active_sessions'   => $activeSessions,
            'twofa_enabled'     => $twoFaEnabled,
            'unresolved_alerts' => $unresolvedAlerts,
        ];
    }

    public static function getRecentAlerts(int $limit = 10): array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM security_alerts ORDER BY is_resolved ASC, created_at DESC LIMIT ?');
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getActivityLogs(array $filters = [], int $limit = 100): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['search'])) {
            $where[] = '(admin_username LIKE ? OR action LIKE ? OR details LIKE ?)';
            $q = '%' . $filters['search'] . '%';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }
        if (!empty($filters['action'])) {
            $where[] = 'action = ?';
            $params[] = $filters['action'];
        }
        $sql = 'SELECT * FROM admin_activity_logs WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT ?';
        $stmt = Database::getConnection()->prepare($sql);
        foreach ($params as $i => $val) {
            $stmt->bindValue($i + 1, $val);
        }
        $stmt->bindValue(count($params) + 1, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
