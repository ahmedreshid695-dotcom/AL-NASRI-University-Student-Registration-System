<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        global $ALNASRI_SECRETS;
        $db = $ALNASRI_SECRETS['db'] ?? [
            'host' => '127.0.0.1',
            'port' => 3306,
            'name' => 'alnasri_db',
            'user' => 'root',
            'pass' => '',
        ];

        $dbUrl = getenv('DATABASE_URL') ?: getenv('DB_URL');
        if ($dbUrl && ($parts = parse_url($dbUrl))) {
            $db['host'] = $parts['host'] ?? $db['host'];
            $db['port'] = (int)($parts['port'] ?? $db['port']);
            $db['user'] = isset($parts['user']) ? urldecode($parts['user']) : $db['user'];
            $db['pass'] = isset($parts['pass']) ? urldecode($parts['pass']) : $db['pass'];
            if (!empty($parts['path'])) {
                $db['name'] = ltrim($parts['path'], '/');
            }
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $db['host'],
            (int)$db['port'],
            $db['name']
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 20,
        ];
        $useSsl = getenv('DB_SSL') === '1'
            || (int)$db['port'] === 4000
            || stripos((string)$db['host'], 'tidbcloud.com') !== false;
        if ($useSsl) {
            $caCandidates = array_filter([
                getenv('DB_SSL_CA') ?: null,
                (defined('CONFIG_PATH') ? CONFIG_PATH : dirname(__DIR__, 2) . '/config') . '/certs/isrgrootx1.pem',
                '/etc/ssl/certs/ca-certificates.crt',
                '/etc/pki/tls/certs/ca-bundle.crt',
            ]);
            foreach ($caCandidates as $caPath) {
                if (file_exists($caPath) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
                    break;
                }
            }
            if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = (getenv('DB_SSL_VERIFY') === '1');
            }
        }

        try {
            self::$pdo = new PDO($dsn, $db['user'], $db['pass'], $options);
            try {
                self::$pdo->exec("SET time_zone = '+03:00'");
            } catch (\Throwable $ignored) {}
            return self::$pdo;
        } catch (PDOException $e) {
            error_log('Database connection failed (host=' . $db['host'] . ':' . $db['port'] . ', db=' . $db['name'] . '): ' . $e->getMessage());
            throw new RuntimeException('Database connection unavailable.');
        }
    }

    public static function getServerConnection(): PDO
    {
        global $ALNASRI_SECRETS;
        $db = $ALNASRI_SECRETS['db'] ?? [
            'host' => '127.0.0.1',
            'port' => 3306,
            'user' => 'root',
            'pass' => '',
        ];

        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $db['host'], (int)$db['port']);
        return new PDO($dsn, $db['user'], $db['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
}
