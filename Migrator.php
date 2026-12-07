<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

class Migrator
{
    public static function ensureDatabaseAndMigrate(): void
    {
        global $ALNASRI_SECRETS;
        $dbName = $ALNASRI_SECRETS['db']['name'] ?? 'alnasri_db';
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
            throw new \RuntimeException('Invalid database name.');
        }

        $serverPdo = Database::getServerConnection();
        $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $pdo = Database::getConnection();
        $migrationFiles = glob(ROOT_PATH . '/database/migrations/*.sql');
        if (empty($migrationFiles)) {
            throw new \RuntimeException('No migration files found.');
        }
        sort($migrationFiles);
        foreach ($migrationFiles as $sqlFile) {
            $sql = file_get_contents($sqlFile);
            $sql = preg_replace('/^\s*--.*$/m', '', $sql);
            $statements = array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', $sql)));
            foreach ($statements as $stmt) {
                if ($stmt === '') {
                    continue;
                }
                $pdo->exec($stmt);
            }
        }
    }
}
