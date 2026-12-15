<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

final class Connection
{
    /**
     * @param array{host?: string, port?: int, database?: string, username?: string, password?: string, charset?: string, socket?: string} $config
     */
    public static function fromConfig(array $config, bool $includeDatabase = true): PDO
    {
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (int) ($config['port'] ?? 3306);
        $database = (string) ($config['database'] ?? 'kutuphane_odunc');
        $username = (string) ($config['username'] ?? 'root');
        $password = (string) ($config['password'] ?? '');
        $charset = (string) ($config['charset'] ?? 'utf8mb4');
        $socket = trim((string) ($config['socket'] ?? ''));

        $parts = [];
        if ($socket !== '') {
            $parts[] = "unix_socket={$socket}";
        } else {
            $parts[] = "host={$host}";
            $parts[] = "port={$port}";
        }
        if ($includeDatabase && $database !== '') {
            $parts[] = "dbname={$database}";
        }
        $parts[] = "charset={$charset}";

        $dsn = 'mysql:' . implode(';', $parts);

        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec("SET NAMES {$charset}");
        return $pdo;
    }

    /**
     * @param array{host?: string, port?: int, database?: string, username?: string, password?: string, charset?: string, socket?: string} $config
     */
    public static function createDatabaseIfNotExists(array $config): void
    {
        $database = (string) ($config['database'] ?? 'kutuphane_odunc');
        $safeDb = str_replace('`', '', $database);
        $pdo = self::fromConfig($config, false);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
}
