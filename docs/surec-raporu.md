# Süreç Raporu (`surec-raporu.md`)

Bu rapor, **Kütüphane Ödünç Sistemi ve Öneri Motoru** projesinin 3. aşamasında yürütülen geliştirme, veritabanına geçiş, test ve dokümantasyon süreçlerini özetler.

---

## 1. Üçüncü Aşamada Yapılan İşler

1. **İlişkisel Veritabanı Tasarımı ve Kurulum Betikleri:**
   * `database/schema.sql`, `database/migrations/001_initial_schema.sql` ve `database/migrations/002_add_indexes.sql` dosyaları oluşturuldu; `users`, `categories`, `authors`, `books`, `book_authors`, `copies`, `loans`, `reservations`, `fines`, `payments`, `notifications`, `settings`, `audit_logs` ve `schema_migrations` tabloları yabancı anahtar (`FOREIGN KEY`) ve birleşik indekslerle kuruldu.
   * Tüm rolleri (`member`, `librarian`, `admin`), 5 kategoriyi, 45 yazarı, **200 kitabı ve 203 fiziksel kopyayı**, ortak ödünç geçmişini, gecikmiş ödünç kaydını, 20.00 TL gecikme cezasını ve FIFO rezervasyon kuyruğunu içeren `database/seed.sql` (ve eşleniği `JsonStorage`) hazırlandı; büyük katalogda performans için `BookService::searchCatalog()` toplu haritalama ile optimize edildi ve kütüphaneci kitap yönetim ekranına sayfalama eklendi.
   * CLI kurulum araçları (`bin/migrate.php`, `bin/seed.php`, `bin/import-json.php`) ve `.env.example` + `config/database.php` yapılandırması eklendi.
2. **PDO / MySQL Repository Katmanı ve Transaction Yönetimi:**
   * `src/Database/Connection.php`, `DatabaseMigrator.php`, `DatabaseSeeder.php`, `TransactionManagerInterface.php`, `PdoTransactionManager.php` ve `NoopTransactionManager.php` yazıldı.
   * 12 repository arayüzü için `MySqlUserRepository`, `MySqlBookRepository`, `MySqlAuthorRepository`, `MySqlCategoryRepository`, `MySqlCopyRepository`, `MySqlLoanRepository`, `MySqlReservationRepository`, `MySqlFineRepository`, `MySqlPaymentRepository`, `MySqlNotificationRepository`, `MySqlSettingsRepository` ve `MySqlAuditLogRepository` sınıfları geliştirildi.
3. **Eşzamanlılık Koruması ve Güvenlik İyileştirmeleri:**
   * `LoanService`, `ReservationService`, `FineService` ve `BookService` kritik yazma akışları `TransactionManagerInterface::transactional()` içine alındı ve `SELECT ... FOR UPDATE` satır kilitleme eklendi.
   * `App\Security\Csrf` ile tüm `POST` formları CSRF token korumasına alındı; `public/index.php` içinde güvenlik başlıkları ve `AuthorizationService` ile IDOR/yetki denetimleri pekiştirildi.
   * Yönetici paneli için `BackupService` üzerinden JSON dışa aktarım/yedekleme ve `AuditLog` kayıtları kalıcı hale getirildi; üye (`my-fines` üzerinden kendi cezasını ödeyebilme), kütüphaneci (operasyon ekranları) ve sistem yöneticisi (`Sistem Genel Bakışı` ve yalnızca yönetim/denetim menüsü) arayüzleri rol bazlı olarak ayrıştırıldı.
4. **Doğrulama ve Belgeler:**
   * PHPUnit MySQL entegrasyon testleri (`tests/MySqlIntegrationTest.php`), 4 paralel senaryolu yarış durumu testi (`bin/concurrency-test.php`) ve PHPStan seviye 5 analizi çalıştırıldı; tüm `docs/` belgeleri ve `README.md` güncellendi.

---

## 2. JSON'dan MySQL Veritabanına Geçiş Süreci

2. aşamada tüm iş mantığı (`LoanService`, `ReservationService`, `FineService`, `RecommendationService`, `ReportService` vb.) `src/Repository/*RepositoryInterface.php` arayüzlerine bağımlı olacak şekilde tasarlanmıştı. Bu sayede 3. aşamada:
* **İş kuralları ve Controller katmanı bozulmadı:** `public/index.php` içindeki sürücü seçimi (`DB_DRIVER=mysql`) `Json*Repository` yerine `MySql*Repository` örneklerini servislere enjekte etti.
* **Veri taşıma kolaylığı sağlandı:** 2. aşamadaki `storage/*.json` verilerini doğrudan ilişkisel tablolara aktaran `bin/import-json.php` betiği yazıldı.
* **Tip sınırları temiz tutuldu:** PHP tarafında tam sayı kuruş (`int`) olarak işlenen para birimleri yalnızca `MySqlFineRepository` ve `MySqlPaymentRepository` sınırında MySQL `DECIMAL(10,2)` biçimine dönüştürüldü.

---

## 3. Önemli Mimari ve Teknik Kararlar

* **Kötümser Satır Kilitleme (`SELECT ... FOR UPDATE`):** Aynı fiziksel kopyanın aynı anda iki üyeye verilmesini ve 5 kitap limitinin yarış durumunda aşılmasını engellemek için transaction içinde satır kilidi kullanılmasına karar verildi.
* **Kayıt Sahipliği ve Rol Doğrulamasının Servis Katmanında Tutulması:** Yalnızca arayüz butonlarını gizlemek yerine `AuthorizationService` ile sunucu/servis düzeyinde IDOR engellemesi uygulandı.
* **Ortam Değişkeni Tabanlı Gizli Bilgi Yönetimi:** Veritabanı kullanıcı adı ve parolalarının koda yazılmaması için `.env.example` şablonu ve `.gitignore` kuralı benimsendi.
* **Öneri Sorgusunun SQL'e İndirgenmesi:** `MySqlLoanRepository::findCoBorrowCounts()` içinde `JOIN` ve `COUNT(DISTINCT user_id)` ile tekrarlı ödünçlerin öneri puanını şişirmesi engellendi.

---

## 4. Grup Üyelerinin Katkıları

| Öğrenci No | Ad Soyad | 3. Aşama Katkıları |
|---|---|---|
| **2407231004** | **Ümmügülsüm Kitapçıoğlu** | `database/schema.sql`, `migrations/`, `seed.sql` (200 kitap / 203 kopya), `bin/migrate.php`, `bin/seed.php`, `bin/import-json.php`, `docs/tasarim.md` ER diyagramı güncellemesi, `tests/MySqlIntegrationTest.php`, `bin/concurrency-test.php` ve `docs/test-raporu.md`. |
| **2407231020** | **Remziye Ersun** | Proje koordinasyonu, `views/` şablonlarına CSRF token entegrasyonu, `my-fines` ödeme formu ve rol bazlı menü ayrımı, `docs/srs.md`, `docs/guvenlik.md`, `docs/surec-raporu.md`, `docs/ai-gunlugu.md` ve `README.md` dokümantasyonu. |
| **2407231060** | **Gizem Naz Karasu** | `src/Database/*`, 12 `MySql*Repository` sınıfı, `PdoTransactionManager` + `FOR UPDATE` eşzamanlılık mimarisi, `AuthorizationService` ve `Csrf` güvenlik katmanı, `LoanService` / `ReportService` / `BookService` optimizasyon ve hata düzeltmeleri, `docs/izlenebilirlik.md`. |

---

## 5. Karşılaşılan Sorunlar ve Çözümleri

* **Çift Yönlü Test Verisi Senkronizasyonu:** `seed.sql` ile `JsonStorage` arasındaki ödünç sıralamaları farklı olduğunda eşit oy alan kitaplarda rapor sırası kayıyordu; `ReportService::getMostBorrowedBooks()` deterministik `uksort` ile düzeltildi.
* **Gecikmiş ve Uzatılmış Ödünç Çakışması:** Seed verisinde hem gecikmiş hem `renewal_count=1` olan ödünç kaydında `LoanService::renew()` yanlış öncelikle hata fırlatıyordu; gecikme kontrolü önceye alındı.
* **Yerel MySQL Port/Socket Farklılıkları:** Windows (3306 TCP) ve macOS MAMP (8889 / Unix Socket) ortamlarının ikisini de sorunsuz desteklemek için `config/database.php` ve `Connection.php` içine opsiyonel `DB_SOCKET` ve `DB_PORT` desteği eklendi.
