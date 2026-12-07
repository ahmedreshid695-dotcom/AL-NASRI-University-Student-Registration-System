<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once dirname(__DIR__) . '/config/config.php';

use App\Core\Migrator;
use App\Core\Database;

Migrator::ensureDatabaseAndMigrate();
$tables = Database::getConnection()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo "Migration completed successfully. Tables in alnasri_db (" . count($tables) . "):\n";
foreach ($tables as $t) {
    echo " - {$t}\n";
}
