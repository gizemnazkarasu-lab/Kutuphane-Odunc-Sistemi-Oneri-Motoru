<?php

declare(strict_types=1);

namespace Tests;

use App\Repository\JsonAuditLogRepository;
use App\Repository\JsonAuthorRepository;
use App\Repository\JsonBookRepository;
use App\Repository\JsonCategoryRepository;
use App\Repository\JsonCopyRepository;
use App\Repository\JsonFineRepository;
use App\Repository\JsonLoanRepository;
use App\Repository\JsonNotificationRepository;
use App\Repository\JsonPaymentRepository;
use App\Repository\JsonReservationRepository;
use App\Repository\JsonStorage;
use App\Repository\JsonUserRepository;
use App\Service\AuthService;
use App\Service\BookService;
use App\Service\CalendarDayFinePolicy;
use App\Service\EventDispatcher;
use App\Service\FineService;
use App\Service\LoanService;
use App\Service\NotificationService;
use App\Service\RecommendationService;
use App\Service\ReservationNotificationListener;
use App\Service\ReservationService;
use App\Service\ReservationStateFactory;
use App\Service\WeekdayFinePolicy;
use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\TestCase;

final class LibrarySystemTest extends TestCase
{
    private string $tempDir;
    private JsonStorage $storage;
    private JsonUserRepository $userRepo;
    private JsonAuthorRepository $authorRepo;
    private JsonBookRepository $bookRepo;
    private JsonCategoryRepository $categoryRepo;
    private JsonCopyRepository $copyRepo;
    private JsonLoanRepository $loanRepo;
    private JsonReservationRepository $reservationRepo;
    private JsonFineRepository $fineRepo;
    private JsonPaymentRepository $paymentRepo;
    private JsonNotificationRepository $notificationRepo;
    private AuthService $authService;
    private BookService $bookService;
    private NotificationService $notificationService;
    private EventDispatcher $dispatcher;
    private FineService $fineService;
    private ReservationService $reservationService;
    private LoanService $loanService;
    private RecommendationService $recommendationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir() . '/library_test_' . bin2hex(random_bytes(8));
        if (!mkdir($this->tempDir, 0777, true) && !is_dir($this->tempDir)) {
            $this->fail('Gecici test klasoru olusturulamadi.');
        }

        $this->storage = new JsonStorage($this->tempDir);
        $this->storage->seedDefaults(true);

        $this->userRepo = new JsonUserRepository($this->storage);
        $this->authorRepo = new JsonAuthorRepository($this->storage);
        $this->bookRepo = new JsonBookRepository($this->storage);
        $this->categoryRepo = new JsonCategoryRepository($this->storage);
        $this->copyRepo = new JsonCopyRepository($this->storage);
        $this->loanRepo = new JsonLoanRepository($this->storage);
        $this->reservationRepo = new JsonReservationRepository($this->storage);
        $this->fineRepo = new JsonFineRepository($this->storage);
        $this->paymentRepo = new JsonPaymentRepository($this->storage);
        $this->notificationRepo = new JsonNotificationRepository($this->storage);

        $auditRepo = new JsonAuditLogRepository($this->storage);

        $this->authService = new AuthService($this->userRepo, $auditRepo);
        $this->bookService = new BookService(
            $this->bookRepo,
            $this->authorRepo,
            $this->categoryRepo,
            $this->copyRepo,
            $this->loanRepo,
            $this->reservationRepo,
            null,
            $auditRepo
        );

        $this->notificationService = new NotificationService(
            $this->notificationRepo,
            $this->copyRepo,
            $this->bookRepo
        );
        $this->dispatcher = new EventDispatcher();
        $this->dispatcher->subscribe(new ReservationNotificationListener($this->notificationService));

        $this->fineService = new FineService(
            new CalendarDayFinePolicy(),
            500,
            10000,
            $this->fineRepo,
            $this->paymentRepo
        );

        $this->reservationService = new ReservationService(
            $this->reservationRepo,
            $this->copyRepo,
            $this->bookRepo,
            new ReservationStateFactory(),
            $this->loanRepo,
            $this->dispatcher
        );

        $this->loanService = new LoanService(
            $this->loanRepo,
            $this->copyRepo,
            $this->reservationRepo,
            $this->reservationService,
            $this->fineService,
            $this->fineRepo,
            $this->dispatcher,
            $this->userRepo,
            null,
            $auditRepo
        );

        $this->recommendationService = new RecommendationService(
            $this->loanRepo,
            $this->bookRepo,
            $this->authorRepo
        );
    }

    protected function tearDown(): void
    {
        if (isset($this->tempDir) && is_dir($this->tempDir)) {
            $items = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tempDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($items as $item) {
                if ($item->isDir()) {
                    rmdir($item->getPathname());
                } else {
                    unlink($item->getPathname());
                }
            }
            rmdir($this->tempDir);
        }
        parent::tearDown();
    }

    // 4.1 FONKSIYONEL TESTLER (BLACK BOX)

    public function test01UserLogin(): void
    {
        $user = $this->authService->login('gulsum@kutuphane.edu.tr', '123456');
        $this->assertSame(1, $user->id);
        $this->assertSame('member', $user->role);
    }

    public function test02InvalidUserLogin(): void
    {
        $this->expectException(DomainException::class);
        $this->authService->login('gulsum@kutuphane.edu.tr', 'yanlis-sifre');
    }

    public function test03BookSearch(): void
    {
        $result = $this->bookService->searchCatalog('Sefiller');
        $this->assertSame(1, $result['total']);
        $this->assertSame('Sefiller', $result['items'][0]['book']->title);
    }

    public function test04MaximumLoanLimit(): void
    {
        $copyIds = [1, 2, 4, 5, 7, 9];
        for ($i = 0; $i < 5; $i++) {
            $this->loanService->borrow(5, 4, $copyIds[$i]);
        }
        $this->expectException(DomainException::class);
        $this->loanService->borrow(5, 4, $copyIds[5]);
    }

    public function test05ReturnBorrowedBook(): void
    {
        $loan = $this->loanRepo->findById(10);
        $this->assertNotNull($loan);
        $returnAt = $loan->borrowedAt->modify('+1 day');
        $result = $this->loanService->returnCopy(5, 10, $returnAt);
        $this->assertSame(10, $result['loan']->id);
        $this->assertSame($returnAt->format('Y-m-d H:i:s'), $result['loan']->returnedAt->format('Y-m-d H:i:s'));
        $this->assertSame(0, $result['fineAmountInKurus']);
    }

    public function test06ExtendLoanPeriod(): void
    {
        // Copy 9 (book 6) musait ve bu kitap icin bekleyen rezervasyon yok.
        $borrowAt = new DateTimeImmutable();
        $loan = $this->loanService->borrow(5, 4, 9, $borrowAt);
        $originalDueAt = $loan->dueAt;
        $renewed = $this->loanService->renew(5, $loan->id, $borrowAt->modify('+1 day'));
        $this->assertSame(1, $renewed->renewalCount);
        $this->assertSame(
            $originalDueAt->modify('+14 days')->format('Y-m-d H:i:s'),
            $renewed->dueAt->format('Y-m-d H:i:s')
        );
    }

    public function test07ReservationQueueAndNotification(): void
    {
        $loan = $this->loanRepo->findById(10);
        $this->assertNotNull($loan);
        $returnAt = $loan->borrowedAt->modify('+1 day');
        $result = $this->loanService->returnCopy(5, 10, $returnAt);

        $this->assertNotNull($result['allocationEvent']);
        $this->assertSame(2, $result['allocationEvent']->userId);
        $this->assertSame(
            $returnAt->modify('+3 days')->format('Y-m-d H:i:s'),
            $result['allocationEvent']->expiresAt->format('Y-m-d H:i:s')
        );
        $copy = $this->copyRepo->findById(3);
        $this->assertSame('allocated', $copy?->status);
        $notifications = $this->notificationRepo->findByUser(2);
        $this->assertCount(1, $notifications);
        $this->assertStringContainsString('Sefiller', $notifications[0]->message);
    }

    public function test08ReservationExpiration(): void
    {
        $loan = $this->loanRepo->findById(10);
        $this->assertNotNull($loan);
        $returnAt = $loan->borrowedAt->modify('+1 day');
        $this->loanService->returnCopy(5, 10, $returnAt);
        $events = $this->reservationService->expireAllocations($returnAt->modify('+4 days'));
        $this->assertCount(1, $events);
        $this->assertSame(3, $events[0]->userId);
        $secondReservation = $this->reservationRepo->findById(2);
        $this->assertNotNull($secondReservation);
        $this->assertSame('allocated', $secondReservation->status);
        $this->assertSame(3, $secondReservation->userId);
    }

    public function test09FineCalculation(): void
    {
        $calendar = new CalendarDayFinePolicy();
        $weekdays = new WeekdayFinePolicy();
        $dueAt = new DateTimeImmutable('2026-11-06 10:00:00');
        $returnedAt = new DateTimeImmutable('2026-11-09 10:00:00');
        $this->assertSame(1500, $calendar->calculate($dueAt, $returnedAt, 500, 10000));
        $this->assertSame(500, $weekdays->calculate($dueAt, $returnedAt, 500, 10000));
        $this->assertSame(1000, $calendar->calculate($dueAt, $returnedAt, 500, 1000));
    }

    public function test10BookRecommendationOrdering(): void
    {
        $recommendations = $this->recommendationService->recommendDetailedForBook(1, 5);
        $this->assertNotEmpty($recommendations);
        $this->assertSame(3, $recommendations[0]['book']->id);
        $this->assertSame(3, $recommendations[0]['sharedReaderCount']);
        $this->assertSame(4, $recommendations[1]['book']->id);
        $this->assertSame(2, $recommendations[1]['sharedReaderCount']);
    }

    // 4.2 WHITE BOX TESTLERI

    public function test11BorrowRejectsAlreadyLoanedCopy(): void
    {
        $this->loanService->borrow(5, 4, 1);
        $this->expectException(DomainException::class);
        $this->loanService->borrow(5, 3, 1);
    }

    public function test12ReservationStateTransitions(): void
    {
        $loan = $this->loanRepo->findById(10);
        $this->assertNotNull($loan);
        $returnAt = $loan->borrowedAt->modify('+1 day');
        $this->loanService->returnCopy(5, 10, $returnAt);
        $first = $this->reservationRepo->findById(1);
        $this->assertSame('allocated', $first?->status);
        $this->reservationService->expireAllocations($returnAt->modify('+4 days'));
        $expired = $this->reservationRepo->findById(1);
        $second = $this->reservationRepo->findById(2);
        $this->assertSame('expired', $expired?->status);
        $this->assertSame('allocated', $second?->status);
    }

    public function test13FineStrategyConditions(): void
    {
        $calendar = new CalendarDayFinePolicy();
        $weekdays = new WeekdayFinePolicy();
        $friday = new DateTimeImmutable('2026-11-06 10:00:00');
        $sunday = new DateTimeImmutable('2026-11-08 10:00:00');
        $monday = new DateTimeImmutable('2026-11-09 10:00:00');
        $this->assertSame(0, $calendar->calculate($friday, $friday, 500, 10000));
        $this->assertSame(1000, $calendar->calculate($friday, $sunday, 500, 10000));
        $this->assertSame(0, $weekdays->calculate($friday, $sunday, 500, 10000));
        $this->assertSame(500, $weekdays->calculate($friday, $monday, 500, 10000));
    }

    public function test14RecommendationSortingConditions(): void
    {
        $recommendations = $this->recommendationService->recommendDetailedForBook(1, 5);
        $this->assertGreaterThanOrEqual(2, count($recommendations));
        $this->assertGreaterThan(
            $recommendations[1]['sharedReaderCount'],
            $recommendations[0]['sharedReaderCount']
        );
    }

    public function test15JsonStorageReadOperation(): void
    {
        $books = $this->storage->read('books');
        $users = $this->storage->read('users');
        $this->assertCount(200, $books);
        $this->assertCount(6, $users);
        $this->assertFileExists($this->storage->getFilePath('books'));
    }

    // 4.3 PERFORMANS TESTLERI

    public function test16BookCatalogPerformance(): void
    {
        $start = microtime(true);
        for ($i = 0; $i < 200; $i++) {
            $this->bookService->searchCatalog('K');
        }
        $duration = microtime(true) - $start;
        $this->assertLessThan(5.0, $duration);
    }

    public function test17RecommendationPerformance(): void
    {
        $start = microtime(true);
        $result = $this->recommendationService->recommendDetailedForBook(1, 5);
        $duration = microtime(true) - $start;
        $this->assertNotEmpty($result);
        $this->assertLessThan(3.0, $duration);
    }

    public function test18MultipleUserAccess(): void
    {
        $start = microtime(true);
        $users = $this->userRepo->findAll();
        $this->assertCount(6, $users);
        foreach ($users as $user) {
            $this->assertNotNull($this->userRepo->findById($user->id));
        }
        $duration = microtime(true) - $start;
        $this->assertLessThan(3.0, $duration);
    }

    public function test19JsonStoragePerformance(): void
    {
        $start = microtime(true);
        for ($i = 0; $i < 200; $i++) {
            $this->storage->read('users');
            $this->storage->read('books');
        }
        $duration = microtime(true) - $start;
        $this->assertLessThan(5.0, $duration);
    }

    public function test20LoanAndReservationCopyStatus(): void
    {
        $loan = $this->loanRepo->findById(10);
        $this->assertNotNull($loan);
        $returnAt = $loan->borrowedAt->modify('+1 day');
        $result = $this->loanService->returnCopy(5, 10, $returnAt);
        $returnedLoan = $this->loanRepo->findById(10);
        $copy = $this->copyRepo->findById(3);
        $reservation = $this->reservationRepo->findById(1);
        $this->assertNotNull($returnedLoan?->returnedAt);
        $this->assertSame('allocated', $copy?->status);
        $this->assertSame('allocated', $reservation?->status);
        $this->assertNotNull($result['allocationEvent']);
    }
}
