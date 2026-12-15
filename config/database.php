<?php

declare(strict_types=1);

/**
 * Ortam değişkenlerini (.env) ve varsayılan veritabanı yapılandırmasını yükler.
 * Gerçek parolalar kod içinde sabitlenmez; .env dosyasından veya ortam değişkenlerinden okunur.
 */
return static function (string $rootDir, bool $forTest = false): array {
    $envFile = rtrim($rootDir, '/') . '/.env';
    if (is_file($envFile) && is_readable($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (is_array($lines)) {
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                    continue;
                }
                [$key, $val] = explode('=', $trimmed, 2);
                $key = trim($key);
                $val = trim($val);
                if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
                    $val = substr($val, 1, -1);
                }
                if ($key !== '' && getenv($key) === false && !isset($_ENV[$key])) {
                    putenv("{$key}={$val}");
                    $_ENV[$key] = $val;
                }
            }
        }
    }

    $env = static function (string $key, string $default = ''): string {
        $val = $_ENV[$key] ?? getenv($key);
        return ($val !== false && $val !== null) ? (string) $val : $default;
    };

    if ($forTest) {
        return [
            'driver' => $env('DB_DRIVER', 'mysql'),
            'host' => $env('TEST_DB_HOST', $env('DB_HOST', '127.0.0.1')),
            'port' => (int) $env('TEST_DB_PORT', $env('DB_PORT', '3306')),
            'database' => $env('TEST_DB_DATABASE', 'kutuphane_odunc_test'),
            'username' => $env('TEST_DB_USERNAME', $env('DB_USERNAME', 'root')),
            'password' => $env('TEST_DB_PASSWORD', $env('DB_PASSWORD', '')),
            'charset' => $env('DB_CHARSET', 'utf8mb4'),
            'socket' => $env('TEST_DB_SOCKET', $env('DB_SOCKET', '')),
        ];
    }

    return [
        'driver' => $env('DB_DRIVER', 'mysql'),
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', '3306'),
        'database' => $env('DB_DATABASE', 'kutuphane_odunc'),
        'username' => $env('DB_USERNAME', 'root'),
        'password' => $env('DB_PASSWORD', ''),
        'charset' => $env('DB_CHARSET', 'utf8mb4'),
        'socket' => $env('DB_SOCKET', ''),
        'demoMode' => filter_var($env('APP_DEMO_MODE', 'true'), FILTER_VALIDATE_BOOLEAN),
    ];
};
