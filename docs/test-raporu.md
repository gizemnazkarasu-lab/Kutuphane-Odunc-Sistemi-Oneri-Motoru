# Test Raporu ve Doğrulama Kanıtları (`test-raporu.md`)

**Test Ortamı:** PHP 8.3.30 (CLI), PHPUnit 11.5.57, PHPStan (Seviye 5), MySQL 8.0.44 (`InnoDB`, `utf8mb4_unicode_ci`)  
**Test Veritabanı:** `kutuphane_odunc_test`

---

## 1. Yürütülen Test Paketleri ve Gerçekleşen Sonuçlar

### 1.1. PHPUnit Birim ve MySQL Entegrasyon Testleri
Komut: `php vendor/bin/phpunit` (`phpunit.xml` yapılandırması ile `tests/` dizinindeki tüm sınıflar)

| Test Sınıfı ve Metot | Denenen Senaryo | Beklenen Sonuç | Gerçekleşen Sonuç |
|---|---|---|---|
| `LibrarySystemTest::test01UserLogin` – `test10CoBorrowRecommendation` (10 Black-Box testi) | Üye girişi, hatalı şifre reddi, katalog araması, 5 kitap limiti, iade, 14 gün uzatma, FIFO kuyruk ve bildirim, 3 gün süre aşımıyla devir, takvim/hafta içi ceza hesabı, ortak okur önerisi | Tüm iş kuralları ve hata durumlarının JSON deposu üzerinde doğrulanması | **BAŞARILI** |
| `LibrarySystemTest::test11BorrowRejectsAlreadyLoanedCopy` – `test15JsonStorageReadOperation` (5 White-Box testi) | Ödünçteki kopya reddi, State geçişleri (`allocated` -> `expired`), hafta sonu koşulları, öneri sıralama koşulu, JSON dosya okuma | İç dallanma, durum makinesi ve koşul sınırlarının doğru çalışması | **BAŞARILI** |
| `LibrarySystemTest::test16BookCatalogPerformance` – `test20LoanAndReservationCopyStatus` (5 Performans ve Durum testi) | 200x katalog araması (<5 sn), öneri süresi (<3 sn), çoklu kullanıcı erişimi, 200x JSON okuma (<5 sn), iade sonrası ödünç/kopya/rezervasyon durum bütünlüğü | Süre hedeflerinin altında tamamlanma ve tutarlı durum güncellemesi | **BAŞARILI** |
| `MySqlIntegrationTest::testAuthenticationAndRegistrationPersistInMySql` | MySQL üzerinde `UYE-0001` girişi ve yeni üye kaydı (`register`) | Üye kaydının `users` tablosuna yazılması ve otomatik `UYE-000X` numarası alması | **BAŞARILI** |
| `MySqlIntegrationTest::testReturnAllocatesToFirstWaitingUserAndExpiresToSecondInMySql` | MySQL üzerinde iade -> Üye #2'ye ayırma -> Üye #4'ün 3 günlük sürede almasının engellenmesi -> 4. günde Üye #3'e devir -> teslim alınca `completed` | State geçişleri (`waiting`->`allocated`->`expired` / `completed`) ve kopya durumları doğru | **BAŞARILI** |
| `MySqlIntegrationTest::testFineDecimalConversionAndPartialPaymentsInMySql` | MySQL `DECIMAL(10,2)` ceza (20.00 TL) <-> PHP kuruş dönüşümü, 7.50 TL kısmi ödeme, 13.00 TL fazla ödeme reddi, 12.50 TL kapanış | Fazla ödeme `DomainException` ile reddedilir, toplam ödenen `2000` kuruş olur | **BAŞARILI** |
| `MySqlIntegrationTest::testCoBorrowRecommendationsAndReportsWorkOnMySql` | 200 kitaplık katalog doğrulaması, MySQL `JOIN/GROUP BY` ile ortak okur önerisi ve `ReportService` (geciken ödünç #11 + en çok okunan kitap) | 200 kitabın listelenmesi, öneri ve raporların JSON sürümüyle birebir tutarlı olması | **BAŞARILI** |
| `MySqlIntegrationTest::testAuthorizationPreventsIdorOnCancelAndBorrow` | Üye #4'ün, Üye #2'nin rezervasyonunu iptal etmesi ve Üye #1 adına ödünç almaya çalışması | `AuthorizationService::requireOwnerOrStaff` tarafından `DomainException` ile engellenir | **BAŞARILI** |
| `MySqlIntegrationTest::testReferentialIntegrityPreventsDeletingBookWithLoanHistory` | Ödünç geçmişi olan Kitap #1'in silinmesi vs. yeni eklenen ödünçsüz kitabın silinmesi | Kitap #1 silinmez (`DomainException`), ödünçsüz yeni kitap silinir | **BAŞARILI** |
| `MySqlIntegrationTest::testRenewRejectsOverdueAndQueuedBooks` | Gecikmiş ödünç (#11), sırada bekleyeni olan kitap (#10) ve 2. uzatma denemesi | Üç durumda da `DomainException` ile süre uzatımı reddedilir | **BAŞARILI** |
| `MySqlIntegrationTest::testAdminSettingsAndBackupPersist` | Yönetici tarafından ayar güncelleme (`21` gün, `weekday` politika) ve JSON yedek alma | Ayarlar `settings` tablosunda kalıcılaşır, yedek dosyası üretilir | **BAŞARILI** |

**PHPUnit Özeti:** `OK (28 tests, 109 assertions)` — 0 hata, 0 atlanan test. (`LibrarySystemTest`: 20 test, `MySqlIntegrationTest`: 8 test)

---

### 1.2. Eşzamanlılık (Yarış Durumu / Concurrency) Testleri
Komut: `php bin/concurrency-test.php` (`proc_open` ile gerçek paralel PHP süreçleri eşzamanlı olarak MySQL'e bağlanır ve `PdoTransactionManager` + `SELECT ... FOR UPDATE` satır kilitlerini dener.)

| Senaryo | Uygulanan Yük | Beklenen Sonuç | Gerçekleşen Sonuç |
|---|---|---|---|
| **Senaryo 1: Aynı Kopya Yarışı** | Müsait tek kopyaya (`copy_id=1`) 8 paralel ödünç isteği | Yalnızca 1 istek başarılı, 7 istek kilit/iş kuralı ile reddedilir; DB'de 1 aktif ödünç kalır | **Başarılı: 1, Reddedilen: 7, DB aktif ödünç: 1 -> BAŞARILI** |
| **Senaryo 2: 5 Kitap Limiti Yarışı** | 3 aktif ödüncü bulunan üyeye (`UYE-0004`) 5 farklı kopya için eşzamanlı ödünç isteği | Limit 5 olduğundan yalnızca 2 istek başarılı, 3 istek reddedilir; DB aktif ödünç 5 olur | **Başarılı: 2, Reddedilen: 3, DB aktif ödünç: 5 -> BAŞARILI** |
| **Senaryo 3: Eşzamanlı İade / Ayırma** | Aynı ödünç (`loan_id=10`) için 5 paralel iade isteği | Yalnızca 1 iade başarılı, 4 iade reddedilir; sıradaki üyeye yalnızca 1 bildirim (`event_key` tekil) oluşur | **Başarılı: 1, Reddedilen: 4, Bildirim: 1 -> BAŞARILI** |
| **Senaryo 4: Eşzamanlı Ceza Ödemesi** | 20.00 TL borcu olan cezaya (`fine_id=1`) 5 paralel 15.00 TL ödeme isteği | Yalnızca 1 ödeme başarılı (fazla tahsilat yok), 4 istek kalan borç kontrolüyle reddedilir; toplam ödenen `15.00 TL` | **Başarılı: 1, Reddedilen: 4, Toplam Ödenen: 15.00 TL -> BAŞARILI** |

---

### 1.3. Statik Kod Analizi (PHPStan) ve HTTP Uç Nokta Doğrulaması
* **PHPUnit:** `php vendor/bin/phpunit` -> **28 test, 109 doğrulama (assertion)** geçti.
* **PHPStan:** `php vendor/bin/phpstan analyse src tests --level=5` -> **92 dosya tarandı, `[OK] No errors`**.
* **Veri Aktarım Testleri:** `php bin/migrate.php`, `php bin/import-json.php` ve `php bin/seed.php --force` komutları hatasız çalıştı.
* **HTTP Rotaları (MySQL Aktifken):** `?r=catalog` (200 kitap ve sayfalama), `?r=books/show&id=1`, `?r=my-loans`, `?r=my-reservations`, `?r=my-fines`, `POST ?r=fines/pay` (üye kendi cezasını ödeme akışı), `?r=notifications`, `?r=librarian/reports`, `?r=librarian/fines`, `POST ?r=librarian/fines/pay` (tahsilat akışı) ve `?r=admin` (`Sistem Genel Bakışı` ve ayrıştırılmış yönetici menüsü) rotalarının tamamı **HTTP 200** döndü; sunucu günlüğünde PHP uyarısı veya ölümcül hata oluşmadı.

---

## 2. Çapraz Testte Bulunan Hatalar ve Yapılan Düzeltmeler

Grup içi ve çapraz testler sırasında 2. aşamadan gelen ve MySQL entegrasyonuyla ortaya çıkan aşağıdaki hatalar tespit edilip düzeltilmiştir:

1. **Uzatma Kontrol Sırası Hatası (`LoanService::renew`):**
   * **Bulgu:** Hem gecikmiş (`dueAt < now`) hem de daha önce 1 kez uzatılmış bir ödünç için `renew()` çağrıldığında, kod önce `renewalCount >= maxRenewals` kontrolüne takılıyor ve kullanıcının kitabı geciktirdiğini bildiren öncelikli kural hatası yerine "uzatma hakkı kullanılmış" mesajı dönüyordu.
   * **Düzeltme:** `LoanService::renew()` içinde gecikme kontrolü (`$loan->dueAt < $now`) uzatma sayısı kontrolünün önüne alındı ve testlerde hem gecikmiş kitap hem de 2. uzatma denemesi ayrı ayrı doğrulandı.
2. **En Çok Okunan Kitap Raporunda Sıralama Tutarsızlığı (`ReportService::getMostBorrowedBooks`):**
   * **Bulgu:** İki kitap aynı ödünç sayısına sahip olduğunda (ör. `Kürk Mantolu Madonna` ve `Kuyucaklı Yusuf` = 3'er ödünç), JSON ve MySQL (`ORDER BY id DESC`) farklı eklenme sıraları döndürdüğü için `arsort()` sonrasında ilk sıradaki kitap sürücüye göre değişiyordu.
   * **Düzeltme:** `ReportService::getMostBorrowedBooks()` içinde `arsort()` yerine `uksort()` ile önce ödünç sayısına göre azalan, eşitlik durumunda `bookId` alanına göre artan deterministik sıralama uygulandı.
3. **Eşzamanlı Testte Zaman Damgası Kayması (`MySqlIntegrationTest::testReturnAllocatesToFirstWaitingUserAndExpiresToSecondInMySql`):**
   * **Bulgu:** Test içinde sabit bir geçmiş tarih (`2026-11-10`) ile iade sonrası 3 günlük ayırma oluşturulup hemen ardından tarih parametresi verilmeden `borrow()` çağrıldığında, `LoanService::borrow()` o anki sistem tarihini (`2026-12-15`) kullanıp 3 günlük ayırmayı erken düşürüyordu.
   * **Düzeltme:** 3 günlük aktif ayırma penceresi içindeki yetkisiz ödünç denemesi `$returnTime->modify('+1 hour')` zaman damgasıyla çağrılarak hem gerçek zamanlı otomatik süre düşümü davranışı korundu hem de pencere içi engel testi doğru çalıştırıldı.
4. **Statik Analizde Kullanılmayan Alanlar ve Gereksiz Transaction Kontrolleri:**
   * **Bulgu:** `PHPStan` taramasında `RecommendationController` içinde kullanılmayan bağımlılık özellikleri, `Reservation::fromArray()` içinde gereksiz `!== null` kontrolü ve `PdoTransactionManager` / `MySqlBookRepository` sınıflarında her zaman doğru/yanlış değerlendirilen `inTransaction()` kontrolleri bulundu.
   * **Düzeltme:** `RecommendationController::show()` içinde kitap varlık doğrulaması ve JSON öneri çıktısı desteği eklendi; gereksiz kontroller temizlenerek PHPStan Seviye 5'te 0 hata elde edildi.

---

## 3. Bilinen Eksikler ve Kapsam Dışı Sınırlamalar

* **E-posta ve SMS Bildirimi Yoktur:** SRS kapsam dışı bölümünde belirtildiği üzere bildirimler yalnızca uygulama içi (`notifications` tablosu) olarak sunulur.
* **Fiziksel Barkod Okuyucu Donanımı Yoktur:** Envanter kodları (`K-001` vb.) web formu üzerinden elle girilir veya seçilir.
* **Oturum Yönetimi Tek Sunuculudur:** PHP dosya tabanlı oturumlar (`storage/sessions/`) kullanılmıştır; çok sunuculu yük dengeleyici altında Redis tabanlı oturum saklama gerekebilir.
* **Çekirdek Kısıtlamalar:** Sistem içi tam kapsamlı tarayıcı (UI/E2E) otomasyonu yerine iş mantığı PHPUnit entegrasyonu, paralel süreç concurrency testi ve HTTP durum/içerik doğrulaması ile test edilmiştir.
