#!/usr/bin/env php
<?php

declare(strict_types=1);

$rootDir = dirname(__DIR__);
require_once $rootDir . '/vendor/autoload.php';

use App\Database\Connection;
use App\Database\DatabaseMigrator;
use App\Database\DatabaseSeeder;
use App\Database\PdoTransactionManager;
use App\Repository\MySqlAuditLogRepository;
use App\Repository\MySqlBookRepository;
use App\Repository\MySqlCopyRepository;
use App\Repository\MySqlFineRepository;
use App\Repository\MySqlLoanRepository;
use App\Repository\MySqlNotificationRepository;
use App\Repository\MySqlPaymentRepository;
use App\Repository\MySqlReservationRepository;
use App\Repository\MySqlUserRepository;
use App\Service\AuthorizationService;
use App\Service\CalendarDayFinePolicy;
use App\Service\EventDispatcher;
use App\Service\FineService;
use App\Service\LoanService;
use App\Service\NotificationService;
use App\Service\ReservationNotificationListener;
use App\Service\ReservationService;
use App\Service\ReservationStateFactory;

$configLoader = require $rootDir . '/config/database.php';
$config = $configLoader($rootDir, true);

// Tekil worker modu (alt süreçler buradan çağrılır)
if (($argv[1] ?? '') === '--worker') {
    $scenario = (string) ($argv[2] ?? '');
    $arg = (string) ($argv[3] ?? '');

    $pdo = Connection::fromConfig($config, true);
    $tx = new PdoTransactionManager($pdo);
    $userRepo = new MySqlUserRepository($pdo);
    $bookRepo = new MySqlBookRepository($pdo);
    $copyRepo = new MySqlCopyRepository($pdo);
    $loanRepo = new MySqlLoanRepository($pdo);
    $resRepo = new MySqlReservationRepository($pdo);
    $fineRepo = new MySqlFineRepository($pdo);
    $payRepo = new MySqlPaymentRepository($pdo);
    $notifRepo = new MySqlNotificationRepository($pdo);
    $auditRepo = new MySqlAuditLogRepository($pdo);

    $notifService = new NotificationService($notifRepo, $copyRepo, $bookRepo);
    $dispatcher = new EventDispatcher();
    $dispatcher->subscribe(new ReservationNotificationListener($notifService));
    $authz = new AuthorizationService($userRepo);
    $fineService = new FineService(new CalendarDayFinePolicy(), 500, 10000, $fineRepo, $payRepo, $tx);
    $resService = new ReservationService($resRepo, $copyRepo, $bookRepo, new ReservationStateFactory(), $loanRepo, $dispatcher, 3, $tx, $authz);
    $loanService = new LoanService($loanRepo, $copyRepo, $resRepo, $resService, $fineService, $fineRepo, $dispatcher, $userRepo, $authz, $auditRepo, 5, 14, 1, $tx);

    try {
        if ($scenario === 'borrow_same_copy') {
            $userId = (int) $arg;
            $loan = $loanService->borrow(5, $userId, 1);
            echo json_encode(['ok' => true, 'loanId' => $loan->id]);
        } elseif ($scenario === 'borrow_limit') {
            $copyId = (int) $arg;
            $loan = $loanService->borrow(5, 4, $copyId);
            echo json_encode(['ok' => true, 'loanId' => $loan->id]);
        } elseif ($scenario === 'return_same_loan') {
            $res = $loanService->returnCopy(5, 10);
            echo json_encode(['ok' => true, 'allocatedUser' => $res['allocationEvent']?->userId]);
        } elseif ($scenario === 'pay_same_fine') {
            $p = $fineService->recordPayment(5, 1, 1500);
            echo json_encode(['ok' => true, 'paymentId' => $p->id]);
        }
        exit(0);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit(0);
    }
}

// Orkestratör modu
Connection::createDatabaseIfNotExists($config);
$pdo = Connection::fromConfig($config, true);
(new DatabaseMigrator($pdo, $rootDir . '/database/migrations'))->migrate();
$seeder = new DatabaseSeeder($pdo, $rootDir . '/database/seed.sql');

$runParallel = static function (string $scenario, array $args) use ($rootDir): array {
    $phpBin = PHP_BINARY;
    $script = __FILE__;
    $procs = [];
    $pipesList = [];

    foreach ($args as $i => $arg) {
        $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($script) . ' --worker ' . escapeshellarg($scenario) . ' ' . escapeshellarg((string) $arg);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = proc_open($cmd, $descriptors, $pipes, $rootDir);
        if (is_resource($proc)) {
            fclose($pipes[0]);
            $procs[$i] = $proc;
            $pipesList[$i] = $pipes;
        }
    }

    $results = [];
    foreach ($procs as $i => $proc) {
        $stdout = stream_get_contents($pipesList[$i][1]);
        $stderr = stream_get_contents($pipesList[$i][2]);
        fclose($pipesList[$i][1]);
        fclose($pipesList[$i][2]);
        proc_close($proc);
        $decoded = json_decode(trim((string) $stdout), true);
        $results[] = is_array($decoded) ? $decoded : ['ok' => false, 'error' => trim((string) $stderr . ' ' . $stdout)];
    }

    return $results;
};

$allPassed = true;

// Senaryo 1: Aynı kopyaya (copyId=1) 8 paralel ödünç isteği
$seeder->seed(true);
$r1 = $runParallel('borrow_same_copy', [1, 2, 3, 4, 1, 2, 3, 4]);
$ok1 = count(array_filter($r1, static fn(array $r): bool => ($r['ok'] ?? false) === true));
$fail1 = count($r1) - $ok1;
$activeForCopy1 = (int) $pdo->query('SELECT COUNT(*) FROM loans WHERE copy_id = 1 AND returned_at IS NULL')->fetchColumn();
$pass1 = ($ok1 === 1 && $fail1 === 7 && $activeForCopy1 === 1);
$allPassed = $allPassed && $pass1;
echo sprintf("[Senaryo 1 - Aynı Kopya Yarışı] 8 eşzamanlı istek -> Başarılı: %d (beklenen 1), Reddedilen: %d (beklenen 7), DB aktif ödünç: %d -> %s\n", $ok1, $fail1, $activeForCopy1, $pass1 ? 'BAŞARILI' : 'HATALI');

// Senaryo 2: Aynı üye (UYE-0004) 3 aktif ödüçten 5 farklı kopyaya paralel istek -> max 5 sınırı (sadece 2 başarılı olmalı)
$seeder->seed(true);
$pdo->exec("INSERT INTO loans (user_id, copy_id, borrowed_at, due_at, returned_at, renewal_count) VALUES (4, 1, NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY), NULL, 0), (4, 2, NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY), NULL, 0), (4, 4, NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY), NULL, 0)");
$pdo->exec("UPDATE copies SET status = 'loaned' WHERE id IN (1, 2, 4)");
$r2 = $runParallel('borrow_limit', [5, 7, 9, 10, 11]);
$ok2 = count(array_filter($r2, static fn(array $r): bool => ($r['ok'] ?? false) === true));
$fail2 = count($r2) - $ok2;
$activeForUser4 = (int) $pdo->query('SELECT COUNT(*) FROM loans WHERE user_id = 4 AND returned_at IS NULL')->fetchColumn();
$pass2 = ($ok2 === 2 && $fail2 === 3 && $activeForUser4 === 5);
$allPassed = $allPassed && $pass2;
echo sprintf("[Senaryo 2 - 5 Kitap Limiti Yarışı] 3 aktif + 5 eşzamanlı istek -> Başarılı: %d (beklenen 2), Reddedilen: %d (beklenen 3), DB aktif ödünç: %d -> %s\n", $ok2, $fail2, $activeForUser4, $pass2 ? 'BAŞARILI' : 'HATALI');

// Senaryo 3: Aynı ödünç (loanId=10) için 5 paralel iade isteği -> yalnızca 1 başarılı, 1 bildirim
$seeder->seed(true);
$r3 = $runParallel('return_same_loan', [1, 2, 3, 4, 5]);
$ok3 = count(array_filter($r3, static fn(array $r): bool => ($r['ok'] ?? false) === true));
$fail3 = count($r3) - $ok3;
$notifCount = (int) $pdo->query('SELECT COUNT(*) FROM notifications')->fetchColumn();
$pass3 = ($ok3 === 1 && $fail3 === 4 && $notifCount === 1);
$allPassed = $allPassed && $pass3;
echo sprintf("[Senaryo 3 - Eşzamanlı İade/Ayırma] 5 eşzamanlı iade -> Başarılı: %d (beklenen 1), Reddedilen: %d (beklenen 4), Bildirim: %d -> %s\n", $ok3, $fail3, $notifCount, $pass3 ? 'BAŞARILI' : 'HATALI');

// Senaryo 4: 20.00 TL ceza için 5 paralel 15.00 TL ödeme isteği -> yalnızca 1 başarılı (fazla tahsilat yok)
$seeder->seed(true);
$r4 = $runParallel('pay_same_fine', [1, 2, 3, 4, 5]);
$ok4 = count(array_filter($r4, static fn(array $r): bool => ($r['ok'] ?? false) === true));
$fail4 = count($r4) - $ok4;
$totalPaid = (string) $pdo->query('SELECT COALESCE(SUM(amount), 0.00) FROM payments WHERE fine_id = 1')->fetchColumn();
$pass4 = ($ok4 === 1 && $fail4 === 4 && $totalPaid === '15.00');
$allPassed = $allPassed && $pass4;
echo sprintf("[Senaryo 4 - Eşzamanlı Ceza Ödemesi] 5 x 15.00 TL istek (borç 20.00 TL) -> Başarılı: %d (beklenen 1), Reddedilen: %d (beklenen 4), Toplam Ödenen: %s TL -> %s\n", $ok4, $fail4, $totalPaid, $pass4 ? 'BAŞARILI' : 'HATALI');

exit($allPassed ? 0 : 1);
