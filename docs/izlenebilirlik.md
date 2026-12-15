# Gereksinim – Tasarım – Test İzlenebilirlik Matrisi (`izlenebilirlik.md`)

Bu belge, `docs/srs.md` içinde tanımlanan kullanıcı hikâyeleri (`US-01`..`US-12`), fonksiyonel gereksinimler (`FR-01`..`FR-12`) ve fonksiyonel olmayan gereksinimlerin (`NFR-01`..`NFR-05`) uygulama sınıfları, veritabanı tabloları ve doğrulama testleriyle birebir eşlemesini sunar.

---

## 1. Fonksiyonel Gereksinimler İzlenebilirlik Tablosu

| Kod | İlgili US | Gereksinim Özeti | Uygulama Katmanı (`Service` / `Controller`) | Veritabanı Tablosu | Doğrulama Testi / Kanıt |
|---|---|---|---|---|---|
| **FR-01** | US-01 | Üye girişi (üye no / e-posta + şifre) ve yeni üye kaydı | `AuthService`, `AuthController`, `MySqlUserRepository` | `users`, `audit_logs` | `MySqlIntegrationTest::testAuthenticationAndRegistrationPersistInMySql` |
| **FR-02** | US-01 | Kitapları başlık, yazar veya kategoriye göre arama ve filtreleme | `BookService::search`, `BookController::index` | `books`, `authors`, `book_authors`, `categories`, `copies` | HTTP `GET ?r=catalog` kontrolü ve `BookService::search` |
| **FR-03** | US-02 | Müsait fiziksel kopyanın (`Copy`) ödünç verilmesi ve eşzamanlı kilit | `LoanService::borrow`, `LoanController::borrow`, `PdoTransactionManager` | `loans`, `copies`, `reservations` | `LibrarySystemTest::testMaxFiveActiveLoansRuleIsEnforced`, `concurrency-test.php` (Senaryo 1 ve 2) |
| **FR-04** | US-02 | Ödünç alınan kopyanın iade alınması ve durum güncellemesi | `LoanService::returnCopy`, `LoanController::returnCopy` | `loans`, `copies`, `fines`, `reservations` | `MySqlIntegrationTest::testReturnAllocatesToFirstWaitingUserAndExpiresToSecondInMySql`, `concurrency-test.php` (Senaryo 3) |
| **FR-05** | US-03 | Müsait kopyası olmayan kitap için FIFO bekleme sırasına katılım ve iptal | `ReservationService::joinQueue`, `ReservationService::cancel`, `WaitingState` | `reservations` | `LibrarySystemTest::testReturnCopyAllocatesToFirstWaitingMemberForThreeDaysAndCreatesNotification`, `MySqlIntegrationTest::testAuthorizationPreventsIdorOnCancelAndBorrow` |
| **FR-06** | US-04 | Gecikme cezası hesaplama (takvim/hafta içi stratejisi, üst sınır) ve kısmi/tam tahsilat | `FineService`, `CalendarDayFinePolicy`, `WeekdayFinePolicy`, `FineController` | `fines`, `payments` | `LibrarySystemTest::testFineStrategiesCalculateCalendarAndWeekdayFinesCorrectly`, `MySqlIntegrationTest::testFineDecimalConversionAndPartialPaymentsInMySql`, `concurrency-test.php` (Senaryo 4) |
| **FR-07** | US-01 | Ortak ödünç geçmişine (co-borrowing) göre "Bunu okuyanlar şunu da okudu" öneri motoru | `RecommendationService`, `MySqlLoanRepository::findCoBorrowCounts`, `RecommendationController` | `loans`, `copies`, `books`, `book_authors` | `LibrarySystemTest::testCoBorrowRecommendationOrdersBySharedUniqueReaders`, `MySqlIntegrationTest::testCoBorrowRecommendationsAndReportsWorkOnMySql` |
| **FR-08** | US-08 | Kütüphanecinin yeni kitap, yazar, kategori, kopya eklemesi ve referans bütünlüğüne uyarak silmesi | `BookService::createBook`, `BookService::addCopy`, `BookService::removeBook` | `books`, `authors`, `book_authors`, `categories`, `copies` | `MySqlIntegrationTest::testReferentialIntegrityPreventsDeletingBookWithLoanHistory` |
| **FR-09** | US-06, US-07 | Kütüphanecinin üye bilgilerini, geciken ödünçleri ve en çok okunan kitap raporlarını görüntülemesi | `ReportService::getOverdueLoans`, `ReportService::getMostBorrowedBooks`, `ReportController` | `loans`, `copies`, `books`, `users` | `MySqlIntegrationTest::testCoBorrowRecommendationsAndReportsWorkOnMySql` + HTTP `GET ?r=librarian/reports` |
| **FR-10** | US-05, US-09, US-10, US-11, US-12 | Yöneticinin hesap/rol yönetimi, sistem ayarları, denetim kütüğü ve JSON yedeği alması | `AdminService`, `BackupService`, `AdminController` | `users`, `settings`, `audit_logs` | `MySqlIntegrationTest::testAdminSettingsAndBackupPersist` + HTTP `GET ?r=admin` |
| **FR-11** | US-02 | Üye başına en fazla 5 aktif kitap, 14 gün ödünç süresi ve en fazla 1 kez uzatma | `LoanService::borrow`, `LoanService::renew` | `loans`, `settings`, `reservations` | `LibrarySystemTest::testMaxFiveActiveLoansRuleIsEnforced`, `MySqlIntegrationTest::testRenewRejectsOverdueAndQueuedBooks` |
| **FR-12** | US-03 | İade edilen kitabın sıradaki ilk üyeye 3 gün ayrılması, süre aşımında devri ve sistem içi bildirim | `ReservationService::allocateNext`, `ReservationService::expireAllocations`, `EventDispatcher`, `ReservationNotificationListener`, `NotificationService` | `reservations`, `copies`, `notifications` | `LibrarySystemTest::testReturnCopyAllocatesToFirstWaitingMemberForThreeDaysAndCreatesNotification`, `MySqlIntegrationTest::testReturnAllocatesToFirstWaitingUserAndExpiresToSecondInMySql` |

---

## 2. Fonksiyonel Olmayan Gereksinimler İzlenebilirlik Tablosu

| Kod | Gereksinim Özeti | Alınan Teknik Önlem | Doğrulama Yöntemi |
|---|---|---|---|
| **NFR-01** | Giriş yapmamış ve yetkisiz kullanıcıların korumalı sayfalara ve başka üyelerin kayıtlarına erişiminin engellenmesi | `BaseController::requireLogin`, `BaseController::requireRole`, `AuthorizationService::requireStaff` ve `requireOwnerOrStaff` | `MySqlIntegrationTest::testAuthorizationPreventsIdorOnCancelAndBorrow` |
| **NFR-02** | Sorgu ve rapor yanıtlarının normal koşullarda 2 saniye altında kalması | `002_add_indexes.sql` ile birleşik indeksler (`idx_loans_user_returned`, `idx_reservations_book_status_created` vb.) | PHPUnit test süresi (~1.39 sn içinde tüm 12 MySQL/JSON testi) ve HTTP yanıt kontrolleri |
| **NFR-03** | Aynı fiziksel kopyanın aynı anda birden fazla kullanıcıya ödünç verilmemesi veya ayrılmaması | `PdoTransactionManager` + MySQL `SELECT ... FOR UPDATE` satır kilitleme + tekil anahtarlar (`uq_notifications_event_key`, `uq_fines_loan`) | `bin/concurrency-test.php` (4 paralel süreç senaryosu) |
| **NFR-04** | Eksik/hatalı form girişlerinde doğrulama ve açıklayıcı hata mesajı | `AuthService`, `BookService`, `LoanService` ve `FineService` içinde alan ve kural kontrolleri (`DomainException` + flash hata mesajları) | `MySqlIntegrationTest::testFineDecimalConversionAndPartialPaymentsInMySql`, `testRenewRejectsOverdueAndQueuedBooks` |
| **NFR-05** | Basit, erişilebilir ve tutarlı kullanıcı arayüzü | Tek katmanlı editoryal şablon (`views/layout.php`), rol tabanlı menüler ve hızlı durum özetleri | Manuel HTTP ekran kontrolleri ve tarayıcı testi |
