<?php

declare(strict_types=1);

namespace Tests;

use App\Database\Connection;
use App\Database\DatabaseMigrator;
use App\Database\DatabaseSeeder;
use App\Database\PdoTransactionManager;
use App\Model\Copy;
use App\Model\Reservation;
use App\Repository\MySqlAuditLogRepository;
use App\Repository\MySqlAuthorRepository;
use App\Repository\MySqlBookRepository;
use App\Repository\MySqlCategoryRepository;
use App\Repository\MySqlCopyRepository;
use App\Repository\MySqlFineRepository;
use App\Repository\MySqlLoanRepository;
use App\Repository\MySqlNotificationRepository;
use App\Repository\MySqlPaymentRepository;
use App\Repository\MySqlReservationRepository;
use App\Repository\MySqlSettingsRepository;
use App\Repository\MySqlUserRepository;
use App\Service\AdminService;
use App\Service\AuthorizationService;
use App\Service\AuthService;
use App\Service\BackupService;
use App\Service\BookService;
use App\Service\CalendarDayFinePolicy;
use App\Service\EventDispatcher;
use App\Service\FineService;
use App\Service\LoanService;
use App\Service\NotificationService;
use App\Service\RecommendationService;
use App\Service\ReportService;
use App\Service\ReservationNotificationListener;
use App\Service\ReservationService;
use App\Service\ReservationStateFactory;
use DateTimeImmutable;
use DomainException;
use PDO;
use PHPUnit\Framework\TestCase;

final class MySqlIntegrationTest extends TestCase
{
    private static PDO $pdo;
    private static DatabaseSeeder $seeder;

    private PdoTransactionManager $tx;
    private MySqlUserRepository $userRepo;
    private MySqlCategoryRepository $categoryRepo;
    private MySqlAuthorRepository $authorRepo;
    private MySqlBookRepository $bookRepo;
    private MySqlCopyRepository $copyRepo;
    private MySqlLoanRepository $loanRepo;
    private MySqlReservationRepository $reservationRepo;
    private MySqlFineRepository $fineRepo;
    private MySqlPaymentRepository $paymentRepo;
    private MySqlNotificationRepository $notificationRepo;
    private MySqlSettingsRepository $settingsRepo;
    private MySqlAuditLogRepository $auditLogRepo;

    private AuthService $authService;
    private AuthorizationService $authorizationService;
    private BookService $bookService;
    private ReservationService $reservationService;
    private FineService $fineService;
    private LoanService $loanService;
    private RecommendationService $recommendationService;
    private ReportService $reportService;
    private AdminService $adminService;

    public static function setUpBeforeClass(): void
    {
        $rootDir = dirname(__DIR__);
        $loader = require $rootDir . '/config/database.php';
        $config = $loader($rootDir, true);

        Connection::createDatabaseIfNotExists($config);
        self::$pdo = Connection::fromConfig($config, true);

        $migrator = new DatabaseMigrator(self::$pdo, $rootDir . '/database/migrations');
        $migrator->migrate();

        self::$seeder = new DatabaseSeeder(self::$pdo, $rootDir . '/database/seed.sql');
    }

    protected function setUp(): void
    {
        self::$seeder->seed(true);

        $this->tx = new PdoTransactionManager(self::$pdo);
        $this->userRepo = new MySqlUserRepository(self::$pdo);
        $this->categoryRepo = new MySqlCategoryRepository(self::$pdo);
        $this->authorRepo = new MySqlAuthorRepository(self::$pdo);
        $this->bookRepo = new MySqlBookRepository(self::$pdo);
        $this->copyRepo = new MySqlCopyRepository(self::$pdo);
        $this->loanRepo = new MySqlLoanRepository(self::$pdo);
        $this->reservationRepo = new MySqlReservationRepository(self::$pdo);
        $this->fineRepo = new MySqlFineRepository(self::$pdo);
        $this->paymentRepo = new MySqlPaymentRepository(self::$pdo);
        $this->notificationRepo = new MySqlNotificationRepository(self::$pdo);
        $this->settingsRepo = new MySqlSettingsRepository(self::$pdo);
        $this->auditLogRepo = new MySqlAuditLogRepository(self::$pdo);

        $notificationService = new NotificationService($this->notificationRepo, $this->copyRepo, $this->bookRepo);
        $dispatcher = new EventDispatcher();
        $dispatcher->subscribe(new ReservationNotificationListener($notificationService));

        $this->authorizationService = new AuthorizationService($this->userRepo);
        $this->authService = new AuthService($this->userRepo, $this->auditLogRepo);
        $this->fineService = new FineService(new CalendarDayFinePolicy(), 500, 10000, $this->fineRepo, $this->paymentRepo, $this->tx);

        $this->reservationService = new ReservationService(
            $this->reservationRepo,
            $this->copyRepo,
            $this->bookRepo,
            new ReservationStateFactory(),
            $this->loanRepo,
            $dispatcher,
            3,
            $this->tx,
            $this->authorizationService
        );

        $this->loanService = new LoanService(
            $this->loanRepo,
            $this->copyRepo,
            $this->reservationRepo,
            $this->reservationService,
            $this->fineService,
            $this->fineRepo,
            $dispatcher,
            $this->userRepo,
            $this->authorizationService,
            $this->auditLogRepo,
            5,
            14,
            1,
            $this->tx
        );

        $this->bookService = new BookService(
            $this->bookRepo,
            $this->authorRepo,
            $this->categoryRepo,
            $this->copyRepo,
            $this->loanRepo,
            $this->reservationRepo,
            $this->authorizationService,
            $this->auditLogRepo,
            $this->tx
        );

        $this->recommendationService = new RecommendationService($this->loanRepo, $this->bookRepo, $this->authorRepo);
        $this->reportService = new ReportService($this->loanRepo, $this->bookRepo, $this->copyRepo, $this->userRepo);

        $backupService = new BackupService(
            sys_get_temp_dir() . '/kutuphane_backup_test',
            $this->userRepo,
            $this->categoryRepo,
            $this->authorRepo,
            $this->bookRepo,
            $this->copyRepo,
            $this->loanRepo,
            $this->reservationRepo,
            $this->fineRepo,
            $this->paymentRepo,
            $this->notificationRepo,
            $this->settingsRepo
        );
        $this->adminService = new AdminService($this->userRepo, $this->authorizationService, $this->settingsRepo, $this->auditLogRepo, $backupService);
    }

    public function testAuthenticationAndRegistrationPersistInMySql(): void
    {
        $user = $this->authService->login('UYE-0001', '123456');
        $this->assertSame('gulsum@kutuphane.edu.tr', $user->email);

        $created = $this->authService->register('Yeni Deneme Üye', 'yenideneme@kutuphane.edu.tr', 'sifre123');
        $this->assertGreaterThan(6, $created->id);
        $this->assertSame(sprintf('UYE-%04d', $created->id), $created->memberNumber);

        $fetched = $this->userRepo->findByEmail('yenideneme@kutuphane.edu.tr');
        $this->assertNotNull($fetched);
        $this->assertSame($created->id, $fetched->id);
    }

    public function testReturnAllocatesToFirstWaitingUserAndExpiresToSecondInMySql(): void
    {
        $returnTime = new DateTimeImmutable('2026-11-10 14:00:00');
        $result = $this->loanService->returnCopy(5, 10, $returnTime);

        $this->assertNotNull($result['allocationEvent']);
        $this->assertSame(2, $result['allocationEvent']->userId);

        $copy = $this->copyRepo->findById(3);
        $this->assertSame(Copy::STATUS_ALLOCATED, $copy?->status);

        $notifs = $this->notificationRepo->findByUser(2);
        $this->assertCount(1, $notifs);

        // Başka üye ayrılan kopyayı 3 günlük süre içinde alamaz
        try {
            $this->loanService->borrow(5, 4, 3, $returnTime->modify('+1 hour'));
            $this->fail('Ayrılan kopya başka üyeye ödünç verilememeli.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('ayrılmıştır', $e->getMessage());
        }

        // 4 gün sonra süre dolduğunda hak Üye 3'e geçmeli
        $events = $this->reservationService->expireAllocations($returnTime->modify('+4 days'));
        $this->assertCount(1, $events);
        $this->assertSame(3, $events[0]->userId);

        $res1 = $this->reservationRepo->findById(1);
        $res2 = $this->reservationRepo->findById(2);
        $this->assertSame(Reservation::STATUS_EXPIRED, $res1?->status);
        $this->assertSame(Reservation::STATUS_ALLOCATED, $res2?->status);

        // Üye 3 ayrılan kopyayı teslim aldığında rezervasyon completed olmalı
        $this->loanService->borrow(5, 3, 3, $returnTime->modify('+4 days +1 hour'));
        $res2After = $this->reservationRepo->findById(2);
        $this->assertSame(Reservation::STATUS_COMPLETED, $res2After?->status);
    }

    public function testFineDecimalConversionAndPartialPaymentsInMySql(): void
    {
        // Seed verisinde Fine #1 = 20.00 TL (2000 kuruş)
        $fine = $this->fineRepo->findById(1);
        $this->assertNotNull($fine);
        $this->assertSame(2000, $fine->amountInKurus);

        $p1 = $this->fineService->recordPayment(5, 1, 750);
        $this->assertSame(750, $p1->amountInKurus);
        $this->assertSame(750, $this->paymentRepo->totalPaidForFine(1));

        // Kalan 12.50 TL'den fazla ödeme engellenmeli
        try {
            $this->fineService->recordPayment(5, 1, 1300);
            $this->fail('Kalan borçtan fazla ödeme kabul edilmemeli.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('12,50 TL', $e->getMessage());
        }

        // Tam kalan 12.50 TL ödeme kabul edilmeli
        $this->fineService->recordPayment(5, 1, 1250);
        $this->assertSame(2000, $this->paymentRepo->totalPaidForFine(1));
    }

    public function testCoBorrowRecommendationsAndReportsWorkOnMySql(): void
    {
        $this->assertCount(200, $this->bookRepo->findAll());
        $recs = $this->recommendationService->recommendDetailedForBook(1, 5);
        $this->assertNotEmpty($recs);
        $this->assertSame(3, $recs[0]['book']->id);
        $this->assertSame(3, $recs[0]['sharedReaderCount']);
        $this->assertSame(4, $recs[1]['book']->id);
        $this->assertSame(2, $recs[1]['sharedReaderCount']);

        // Rapor ekranı servisi: geciken ödünç (#11) ve en çok okunan kitaplar
        $overdue = $this->reportService->getOverdueLoans();
        $this->assertCount(1, $overdue);
        $this->assertSame(11, $overdue[0]['loan']->id);

        $mostBorrowed = $this->reportService->getMostBorrowedBooks();
        $this->assertNotEmpty($mostBorrowed);
        $this->assertSame('Kürk Mantolu Madonna', $mostBorrowed[0]['bookTitle']);
    }

    public function testAuthorizationPreventsIdorOnCancelAndBorrow(): void
    {
        // Üye 4 (userId=4), Üye 2'nin rezervasyonunu (#1) iptal edememeli (IDOR koruması)
        try {
            $this->reservationService->cancel(1, 4);
            $this->fail('Başkasının rezervasyonu iptal edilememeli.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Başka bir üyeye ait kayıt', $e->getMessage());
        }

        // Üye 4, Üye 1 adına kitap ödünç alamamalı
        try {
            $this->loanService->borrow(4, 1, 1);
            $this->fail('Başka bir üye adına ödünç alınamamalı.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Başka bir üyeye ait kayıt', $e->getMessage());
        }
    }

    public function testReferentialIntegrityPreventsDeletingBookWithLoanHistory(): void
    {
        // Geçmiş ödünç kaydı olan Kitap #1 silinememeli
        try {
            $this->bookService->removeBook(5, 1);
            $this->fail('Ödünç geçmişi olan kitap silinememeli.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('referans bütünlüğü', $e->getMessage());
        }

        // Yeni eklenen ve hiç ödünç verilmeyen kitap silinebilmeli
        $newBook = $this->bookService->createBook(5, 'Deneme Kitap', 'Deneme Yazar', '978-000-000-000-1', 1, 1);
        $this->bookService->removeBook(5, $newBook->id);
        $this->assertNull($this->bookRepo->findById($newBook->id));
    }

    public function testRenewRejectsOverdueAndQueuedBooks(): void
    {
        // Ödünç #11 gecikmiş olduğu için uzatılamamalı
        try {
            $this->loanService->renew(1, 11);
            $this->fail('Gecikmiş ödünç uzatılamamalı.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('gecikmiş', $e->getMessage());
        }

        // Ödünç #10 (Sefiller) için bekleyen rezervasyon olduğundan uzatılamamalı
        try {
            $this->loanService->renew(1, 10);
            $this->fail('Bekleyen rezervasyon varken uzatılamamalı.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('bekleyen', $e->getMessage());
        }

        // Yeni verilen bir ödünç yalnızca 1 kez uzatılabilir, 2. uzatma reddedilmeli
        $freshLoan = $this->loanService->borrow(5, 4, 1);
        $renewed = $this->loanService->renew(4, $freshLoan->id);
        $this->assertSame(1, $renewed->renewalCount);

        try {
            $this->loanService->renew(4, $freshLoan->id);
            $this->fail('Uzatma hakkı 1 kez ile sınırlı olmalı.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('en fazla 1 kez', $e->getMessage());
        }
    }

    public function testAdminSettingsAndBackupPersist(): void
    {
        $updated = $this->adminService->updateSettings(6, 21, 750, 15000, 'weekday');
        $this->assertSame(21, $updated['loanDurationDays']);
        $this->assertSame('weekday', $updated['finePolicy']);

        $reloaded = $this->settingsRepo->getAll();
        $this->assertSame(21, $reloaded['loanDurationDays']);
        $this->assertSame(750, $reloaded['dailyFineRateInKurus']);

        $backupFile = $this->adminService->createBackup(6);
        $this->assertStringStartsWith('backup_', $backupFile);
    }
}
