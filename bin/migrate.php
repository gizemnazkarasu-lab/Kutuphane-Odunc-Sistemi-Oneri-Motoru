#!/usr/bin/env php
<?php

declare(strict_types=1);

$rootDir = dirname(__DIR__);
require_once $rootDir . '/vendor/autoload.php';

use App\Database\Connection;
use App\Database\DatabaseMigrator;

$forTest = in_array('--test', $argv, true);
$configLoader = require $rootDir . '/config/database.php';
$config = $configLoader($rootDir, $forTest);

echo '[' . ($forTest ? 'TEST' : 'APP') . '] Veritabanı hazırlanıyor: ' . $config['database'] . PHP_EOL;
Connection::createDatabaseIfNotExists($config);
$pdo = Connection::fromConfig($config, true);

$migrator = new DatabaseMigrator($pdo, $rootDir . '/database/migrations');
$applied = $migrator->migrate();

if ($applied === []) {
    echo "Tüm migration dosyaları zaten uygulanmış." . PHP_EOL;
} else {
    foreach ($applied as $version) {
        echo "Uygulandı: {$version}" . PHP_EOL;
    }
}
