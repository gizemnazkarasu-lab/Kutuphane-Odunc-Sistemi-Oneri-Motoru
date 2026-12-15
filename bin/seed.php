#!/usr/bin/env php
<?php

declare(strict_types=1);

$rootDir = dirname(__DIR__);
require_once $rootDir . '/vendor/autoload.php';

use App\Database\Connection;
use App\Database\DatabaseSeeder;

$forTest = in_array('--test', $argv, true);
$force = in_array('--force', $argv, true) || in_array('--reset', $argv, true);

$configLoader = require $rootDir . '/config/database.php';
$config = $configLoader($rootDir, $forTest);

$pdo = Connection::fromConfig($config, true);
$seeder = new DatabaseSeeder($pdo, $rootDir . '/database/seed.sql');
$executed = $seeder->seed($force);

if ($executed) {
    echo '[' . ($forTest ? 'TEST' : 'APP') . '] Örnek (seed) veriler başarıyla yüklendi.' . PHP_EOL;
} else {
    echo '[' . ($forTest ? 'TEST' : 'APP') . '] Veritabanında zaten kayıt bulunuyor. Sıfırlamak için --force kullanın.' . PHP_EOL;
}
