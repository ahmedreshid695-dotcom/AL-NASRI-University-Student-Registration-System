<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class BackupService
{
    public static function createBackup(string $createdBy): array
    {
        if (!is_dir(BACKUP_PATH)) {
            @mkdir(BACKUP_PATH, 0750, true);
        }

        $filename = 'alnasri_backup_' . date('Ymd_His') . '.sql';
        $fullPath = BACKUP_PATH . '/' . $filename;

        try {
            $pdo = Database::getConnection();
            $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

            $sql = "-- ALNASRI Database Backup\n";
            $sql .= "-- Generated: " . date('c') . "\n";
            $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $table) {
                $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch();
                $createSql = $createRow['Create Table'] ?? '';
                $sql .= "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n";

                $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll();
                if (!empty($rows)) {
                    $cols = array_map(fn($c) => "`{$c}`", array_keys($rows[0]));
                    $colList = implode(', ', $cols);
                    foreach ($rows as $row) {
                        $vals = array_map(function ($v) use ($pdo) {
                            return $v === null ? 'NULL' : $pdo->quote((string)$v);
                        }, array_values($row));
                        $sql .= "INSERT INTO `{$table}` ({$colList}) VALUES (" . implode(', ', $vals) . ");\n";
                    }
                    $sql .= "\n";
                }
            }
            $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

            if (file_put_contents($fullPath, $sql) === false) {
                throw new \RuntimeException('Failed to write backup file.');
            }

            $size = (int)filesize($fullPath);
            $checksum = hash_file('sha256', $fullPath);
            $pdo->prepare("INSERT INTO backup_history (filename, file_size, checksum_sha256, status, created_by, notes) VALUES (?, ?, ?, 'success', ?, 'Full SQL backup')")
                ->execute([$filename, $size, $checksum, $createdBy]);

            return ['ok' => true, 'filename' => $filename, 'size' => $size, 'checksum' => $checksum];
        } catch (\Throwable $e) {
            error_log('Backup error: ' . $e->getMessage());
            try {
                Database::getConnection()->prepare("INSERT INTO backup_history (filename, file_size, checksum_sha256, status, created_by, notes) VALUES (?, 0, '', 'failed', ?, ?)")
                    ->execute([$filename, $createdBy, substr($e->getMessage(), 0, 240)]);
                SecurityService::createAlert('backup_failed', 'critical', 'Database backup failed: ' . $e->getMessage());
            } catch (\Throwable $ignored) {}
            return ['ok' => false, 'error' => 'Database backup failed.'];
        }
    }

    public static function getHistory(int $limit = 30): array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM backup_history ORDER BY created_at DESC LIMIT ?');
        $stmt->bindValue(1, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function resolveSafePath(string $filename): ?string
    {
        $base = basename($filename);
        if (!preg_match('/^alnasri_backup_\d{8}_\d{6}\.sql$/', $base)) {
            return null;
        }
        $path = BACKUP_PATH . '/' . $base;
        return file_exists($path) ? $path : null;
    }

    public static function restoreFromBackup(string $filename, string $adminUsername): array
    {
        $path = self::resolveSafePath($filename);
        if ($path === null) {
            return ['ok' => false, 'error' => 'Backup file not found or invalid filename.'];
        }

        $pdo = Database::getConnection();
        $hStmt = $pdo->prepare("SELECT checksum_sha256 FROM backup_history WHERE filename = ? AND status = 'success' LIMIT 1");
        $hStmt->execute([basename($filename)]);
        $expectedHash = $hStmt->fetchColumn();
        if ($expectedHash && hash_file('sha256', $path) !== $expectedHash) {
            return ['ok' => false, 'error' => 'Backup integrity check failed (checksum mismatch).'];
        }

        try {
            $sql = file_get_contents($path);
            $sql = preg_replace('/^\s*--.*$/m', '', $sql);
            $statements = array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', $sql)));
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach ($statements as $stmt) {
                if ($stmt !== '') {
                    $pdo->exec($stmt);
                }
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            SecurityService::logActivity(null, $adminUsername, 'Database Restored', 'backup', basename($filename), 'Restored database from backup.');
            return ['ok' => true];
        } catch (\Throwable $e) {
            error_log('Restore error: ' . $e->getMessage());
            SecurityService::createAlert('restore_failed', 'critical', 'Database restore failed for ' . basename($filename));
            return ['ok' => false, 'error' => 'Database restore failed: ' . $e->getMessage()];
        }
    }
}
