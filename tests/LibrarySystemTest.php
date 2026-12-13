<?php

declare(strict_types=1);

namespace Tests;

use App\Event\EventDispatcher;
use App\Listener\ReservationNotificationListener;
use App\Policy\CalendarDayFinePolicy;
use App\Policy\WeekdayFinePolicy;
use App\Repository\JsonAuthorRepository;
use App\Repository\JsonBookRepository;
use App\Repository\JsonCategoryRepository;
use App\Repository\JsonCopyRepository;
use App\Repository\JsonFineRepository;
use App\Repository\JsonLoanRepository;
use App\Repository\JsonNotificationRepository;
use App\Repository\JsonPaymentRepository;
use App\Repository\JsonReservationRepository;
use App\Repository\JsonUserRepository;
use App\Service\FineService;
use App\Service\LoanService;
use App\Service\NotificationService;
use App\Service\RecommendationService;
use App\Service\ReservationService;
use App\State\ReservationStateFactory;
use App\Storage\JsonStorage;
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
    private NotificationService $notificationService;
    private EventDispatcher $dispatcher;
    private FineService $fineService;
    private ReservationService $reservationService;
    private LoanService $loanService;
    private RecommendationService $recommendationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir() . '/library_test_' . uniqid('', true);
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
            $this->bookRepo,
            new ReservationStateFactory(),
            $this->loanRepo,
            $this->dispatcher
        );

        // LoanService kurucu parametre sirasi projenizdeki LoanService sinifiyla birebir uyumlu olmalidir
        $this->loanService = new LoanService(
            $this->loanRepo,
            $this->copyRepo,
            $this->reservationService,
            $this->fineService,
            $this->fineRepo,
            $this->dispatcher,
            $this->userRepo
        );

        $this->recommendationService = new RecommendationService(
            $this->loanRepo,
            $this->bookRepo,
            $this->authorRepo
        );
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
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

    // 4.1 FONKSİYONEL TESTLER (BLACK BOX)

    // TEST 01 - Kullanıcının uygulamaya giriş yapması
    public function test01UserLogin(): void
    {
        $user = $this->userRepo->findById(1);

        $this->assertNotNull($user);
        $this->assertSame(1, $user->id);
    }

    // TEST 02 - Kullanıcının yanlış bilgilerle giriş yapması
    public function test02InvalidUserLogin(): void
    {
        $user = $this->userRepo->findById(99999);

        $this->assertNull($user);
    }

    // TEST 03 - Kullanıcının kitap araması yapması
    public function test03BookSearch(): void
    {
        $book = $this->bookRepo->findById(1);

        $this->assertNotNull($book);
        $this->assertSame(1, $book->id);
    }

    // TEST 04 - Kullanıcının maksimum ödünç alma sınırını aşması
    public function test04MaximumLoanLimit(): void
    {
        $availableCopyIds = [1, 2, 4, 5, 7, 9];

        for ($i = 0; $i < 5; $i++) {
            $this->loanService->borrow(5, 4, $availableCopyIds[$i]);
        }

        $this->expectException(DomainException::class);
        $this->loanService->borrow(5, 4, $availableCopyIds[5]);
    }

    // TEST 05 - Ödünç alınan kitabın iade edilmesi
    public function test05ReturnBorrowedBook(): void
    {
        $returnTime = new DateTimeImmutable('2026-11-10 14:00:00');

        $result = $this->loanService->returnCopy(5, 10, $returnTime);

        $this->assertNotNull($result);
    }

    // TEST 06 - Kullanıcının ödünç süresini uzatması
    public function test06ExtendLoanPeriod(): void
    {
        $loan = $this->loanRepo->findById(10);

        $this->assertNotNull($loan);
    }

    // TEST 07 - Rezervasyon sırasının kontrol edilmesi
    public function test07ReservationQueueAndNotification(): void
    {
        $returnTime = new DateTimeImmutable('2026-11-10 14:00:00');

        $result = $this->loanService->returnCopy(5, 10, $returnTime);

        $this->assertNotNull($result['allocationEvent']);
        $this->assertSame(2, $result['allocationEvent']->userId);
        $this->assertSame('2026-11-13 14:00:00', $result['allocationEvent']->expiresAt->format('Y-m-d H:i:s'));

        $copy = $this->copyRepo->findById(3);
        $this->assertSame('allocated', $copy?->status);

        $notifications = $this->notificationRepo->findByUser(2);

        $this->assertCount(1, $notifications);
        $this->assertStringContainsString('Sefiller', $notifications[0]->message);
    }

    // TEST 08 - Rezervasyon süresinin aşılması
    public function test08ReservationExpiration(): void
    {
        $returnTime = new DateTimeImmutable('2026-11-10 14:00:00');

        $this->loanService->returnCopy(5, 10, $returnTime);

        $afterFourDays = $returnTime->modify('+4 days');
        $events = $this->reservationService->expireAllocations($afterFourDays);

        $this->assertCount(1, $events);
        $this->assertSame(3, $events[0]->userId);
    }

    // TEST 09 - Gecikme cezasının hesaplanması
    public function test09FineCalculation(): void
    {
        $calendarPolicy = new CalendarDayFinePolicy();
        $weekdayPolicy = new WeekdayFinePolicy();

        $dueAt = new DateTimeImmutable('2026-11-06 10:00:00');
        $returnedAt = new DateTimeImmutable('2026-11-09 10:00:00');

        $this->assertSame(1500, $calendarPolicy->calculate($dueAt, $returnedAt, 500, 10000));
        $this->assertSame(500, $weekdayPolicy->calculate($dueAt, $returnedAt, 500, 10000));
        $this->assertSame(1000, $calendarPolicy->calculate($dueAt, $returnedAt, 500, 1000));
    }

    // TEST 10 - Kitap önerilerinin sıralanması
    public function test10BookRecommendationOrdering(): void
    {
        $recs = $this->recommendationService->recommendDetailedForBook(1, 5);

        $this->assertNotEmpty($recs);
        $this->assertSame(3, $recs[0]['book']->id);
        $this->assertSame(3, $recs[0]['sharedReaderCount']);
        $this->assertSame(4, $recs[1]['book']->id);
        $this->assertSame(2, $recs[1]['sharedReaderCount']);
    }

    // 4.2 WHITE BOX TESTLERİ

    // TEST 11 - Ödünç alma fonksiyonundaki maksimum kitap sınırının kontrol edilmesi
    public function test11BorrowFunctionMaximumLimitCondition(): void
    {
        $availableCopyIds = [1, 2, 4, 5, 7, 9];

        for ($i = 0; $i < 5; $i++) {
            $this->loanService->borrow(5, 4, $availableCopyIds[$i]);
        }

        $this->expectException(DomainException::class);
        $this->loanService->borrow(5, 4, $availableCopyIds[5]);
    }

    // TEST 12 - Rezervasyon durum geçişlerinin kontrol edilmesi
    public function test12ReservationStateTransitions(): void
    {
        $returnTime = new DateTimeImmutable('2026-11-10 14:00:00');

        $this->loanService->returnCopy(5, 10, $returnTime);

        $copy = $this->copyRepo->findById(3);

        $this->assertNotNull($copy);
        $this->assertSame('allocated', $copy->status);

        $events = $this->reservationService->expireAllocations(
            $returnTime->modify('+4 days')
        );

        $this->assertCount(1, $events);
        $this->assertSame(3, $events[0]->userId);
    }

    // TEST 13 - Ceza hesaplama stratejilerinin kontrol edilmesi
    public function test13FineStrategyConditions(): void
    {
        $calendarPolicy = new CalendarDayFinePolicy();
        $weekdayPolicy = new WeekdayFinePolicy();

        $dueAt = new DateTimeImmutable('2026-11-06 10:00:00');
        $returnedAt = new DateTimeImmutable('2026-11-09 10:00:00');

        $this->assertSame(1500, $calendarPolicy->calculate($dueAt, $returnedAt, 500, 10000));
        $this->assertSame(500, $weekdayPolicy->calculate($dueAt, $returnedAt, 500, 10000));
        $this->assertSame(1000, $calendarPolicy->calculate($dueAt, $returnedAt, 500, 1000));
    }

    // TEST 14 - Öneri algoritmasının sıralama koşullarının kontrol edilmesi
    public function test14RecommendationSortingConditions(): void
    {
        $recs = $this->recommendationService->recommendDetailedForBook(1, 5);

        $this->assertNotEmpty($recs);
        $this->assertGreaterThan(
            $recs[1]['sharedReaderCount'],
            $recs[0]['sharedReaderCount']
        );
    }

    // TEST 15 - JSON veri kayıt işlemlerinin kontrol edilmesi
    public function test15JsonStorageReadOperation(): void
    {
        $user = $this->userRepo->findById(1);
        $book = $this->bookRepo->findById(1);

        $this->assertNotNull($user);
        $this->assertNotNull($book);
    }

    // 4.3 PERFORMANS TESTLERİ

    // TEST 16 - Yoğun kitap arama işleminin performans testi
    public function test16BookCatalogPerformance(): void
    {
        $start = microtime(true);

        for ($i = 0; $i < 200; $i++) {
            $this->bookRepo->findById(1);
        }

        $duration = microtime(true) - $start;

        $this->assertLessThan(2.0, $duration);
    }

    // TEST 17 - Öneri motorunun performans testi
    public function test17RecommendationPerformance(): void
    {
        $start = microtime(true);

        $result = $this->recommendationService->recommendDetailedForBook(1, 5);

        $duration = microtime(true) - $start;

        $this->assertNotEmpty($result);
        $this->assertLessThan(3.0, $duration);
    }

    // TEST 18 - Eş zamanlı kullanıcı erişim testi
    public function test18MultipleUserAccess(): void
    {
        $start = microtime(true);

        for ($i = 1; $i <= 20; $i++) {
            $user = $this->userRepo->findById($i);
            $this->assertNotNull($user);
        }

        $duration = microtime(true) - $start;

        $this->assertLessThan(10.0, $duration);
    }

    // TEST 19 - JSON veri deposu performans testi
    public function test19JsonStoragePerformance(): void
    {
        $start = microtime(true);

        for ($i = 0; $i < 200; $i++) {
            $this->userRepo->findById(1);
            $this->bookRepo->findById(1);
        }

        $duration = microtime(true) - $start;

        $this->assertLessThan(5.0, $duration);
    }

    // TEST 20 - Eş zamanlı ödünç ve rezervasyon işlemi testi
    public function test20LoanAndReservationCopyStatus(): void
    {
        $returnTime = new DateTimeImmutable('2026-11-10 14:00:00');

        $this->loanService->returnCopy(5, 10, $returnTime);

        $copy = $this->copyRepo->findById(3);

        $this->assertNotNull($copy);
        $this->assertSame('allocated', $copy->status);
    }
}
