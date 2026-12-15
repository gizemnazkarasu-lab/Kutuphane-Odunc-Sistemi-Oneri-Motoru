#!/usr/bin/env php
<?php

declare(strict_types=1);

$rootDir = dirname(__DIR__);
require_once $rootDir . '/vendor/autoload.php';

use App\Database\Connection;
use App\Repository\JsonStorage;

$configLoader = require $rootDir . '/config/database.php';
$config = $configLoader($rootDir, false);
$pdo = Connection::fromConfig($config, true);
$storage = new JsonStorage($rootDir . '/storage');

echo "JSON -> MySQL veri aktarımı başlatılıyor..." . PHP_EOL;

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['audit_logs', 'notifications', 'payments', 'fines', 'reservations', 'loans', 'copies', 'book_authors', 'books', 'authors', 'categories', 'users', 'settings'] as $table) {
    $pdo->exec("TRUNCATE TABLE {$table}");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$pdo->beginTransaction();
try {
    $uStmt = $pdo->prepare('INSERT INTO users (id, name, email, password_hash, role, active, member_number) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($storage->read('users') as $u) {
        $uStmt->execute([
            (int) $u['id'],
            (string) $u['name'],
            (string) $u['email'],
            (string) $u['passwordHash'],
            (string) ($u['role'] ?? 'member'),
            !empty($u['active']) ? 1 : 0,
            (string) $u['memberNumber'],
        ]);
    }

    $cStmt = $pdo->prepare('INSERT INTO categories (id, name) VALUES (?, ?)');
    foreach ($storage->read('categories') as $c) {
        $cStmt->execute([(int) $c['id'], (string) $c['name']]);
    }

    $aStmt = $pdo->prepare('INSERT INTO authors (id, name) VALUES (?, ?)');
    foreach ($storage->read('authors') as $a) {
        $aStmt->execute([(int) $a['id'], (string) $a['name']]);
    }

    $bStmt = $pdo->prepare('INSERT INTO books (id, title, isbn, category_id, cover_path) VALUES (?, ?, ?, ?, ?)');
    $baStmt = $pdo->prepare('INSERT INTO book_authors (book_id, author_id) VALUES (?, ?)');
    foreach ($storage->read('books') as $b) {
        $bStmt->execute([
            (int) $b['id'],
            (string) $b['title'],
            (string) ($b['isbn'] ?? ''),
            (int) ($b['categoryId'] ?? 1),
            (string) ($b['coverPath'] ?? ''),
        ]);
        foreach ((array) ($b['authorIds'] ?? []) as $authorId) {
            $baStmt->execute([(int) $b['id'], (int) $authorId]);
        }
    }

    $cpStmt = $pdo->prepare('INSERT INTO copies (id, book_id, inventory_code, status) VALUES (?, ?, ?, ?)');
    foreach ($storage->read('copies') as $cp) {
        $cpStmt->execute([
            (int) $cp['id'],
            (int) $cp['bookId'],
            (string) $cp['inventoryCode'],
            (string) ($cp['status'] ?? 'available'),
        ]);
    }

    $lStmt = $pdo->prepare('INSERT INTO loans (id, user_id, copy_id, borrowed_at, due_at, returned_at, renewal_count) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($storage->read('loans') as $l) {
        $lStmt->execute([
            (int) $l['id'],
            (int) $l['userId'],
            (int) $l['copyId'],
            (string) $l['borrowedAt'],
            (string) $l['dueAt'],
            !empty($l['returnedAt']) ? (string) $l['returnedAt'] : null,
            (int) ($l['renewalCount'] ?? 0),
        ]);
    }

    $rStmt = $pdo->prepare('INSERT INTO reservations (id, user_id, book_id, allocated_copy_id, created_at, allocated_at, expires_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($storage->read('reservations') as $r) {
        $rStmt->execute([
            (int) $r['id'],
            (int) $r['userId'],
            (int) $r['bookId'],
            isset($r['allocatedCopyId']) && $r['allocatedCopyId'] !== null ? (int) $r['allocatedCopyId'] : null,
            (string) $r['createdAt'],
            !empty($r['allocatedAt']) ? (string) $r['allocatedAt'] : null,
            !empty($r['expiresAt']) ? (string) $r['expiresAt'] : null,
            (string) ($r['status'] ?? 'waiting'),
        ]);
    }

    $fStmt = $pdo->prepare('INSERT INTO fines (id, loan_id, amount, calculated_at) VALUES (?, ?, ?, ?)');
    foreach ($storage->read('fines') as $f) {
        $fStmt->execute([
            (int) $f['id'],
            (int) $f['loanId'],
            number_format(((int) $f['amountInKurus']) / 100, 2, '.', ''),
            (string) $f['calculatedAt'],
        ]);
    }

    $pStmt = $pdo->prepare('INSERT INTO payments (id, fine_id, amount, paid_at, recorded_by) VALUES (?, ?, ?, ?, ?)');
    foreach ($storage->read('payments') as $p) {
        $pStmt->execute([
            (int) $p['id'],
            (int) $p['fineId'],
            number_format(((int) $p['amountInKurus']) / 100, 2, '.', ''),
            (string) $p['paidAt'],
            (int) $p['recordedBy'],
        ]);
    }

    $nStmt = $pdo->prepare('INSERT INTO notifications (id, user_id, reservation_id, event_key, message, created_at, read_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($storage->read('notifications') as $n) {
        $nStmt->execute([
            (int) $n['id'],
            (int) $n['userId'],
            (int) $n['reservationId'],
            (string) $n['eventKey'],
            (string) $n['message'],
            (string) $n['createdAt'],
            !empty($n['readAt']) ? (string) $n['readAt'] : null,
        ]);
    }

    $sStmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)');
    foreach ($storage->readSettings() as $k => $v) {
        $sStmt->execute([(string) $k, (string) $v]);
    }

    $alStmt = $pdo->prepare('INSERT INTO audit_logs (id, actor_id, actor_name, action, details, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($storage->read('audit_logs') as $al) {
        $actorId = (int) ($al['actorId'] ?? 0);
        $alStmt->execute([
            (int) $al['id'],
            $actorId > 0 ? $actorId : null,
            (string) $al['actorName'],
            (string) $al['action'],
            (string) $al['details'],
            (string) $al['createdAt'],
        ]);
    }

    $pdo->commit();
    echo "JSON verileri MySQL veritabanına başarıyla aktarıldı!" . PHP_EOL;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Aktarım hatası: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
