# Kütüphane Ödünç Sistemi ve Öneri Motoru (3. Aşama — MySQL/MariaDB Veritabanı Sürümü)

Bu proje; katmanlı mimari (`Router -> Controller -> Service -> Repository -> Model -> View`) ve **Repository**, **State**, **Strategy**, **Observer** tasarım desenleri kullanılarak geliştirilmiş, **MySQL / MariaDB** üzerinde çalışan tam kapsamlı bir Kütüphane Yönetim ve Öneri Sistemidir. 2. aşamada kullanılan JSON veri deposu soyutlaması korunmuş, 3. aşamada tüm `RepositoryInterface` sözleşmeleri `PDO` tabanlı **MySQL Repository** sınıflarıyla uygulanmış ve işlem bütünlüğü (`BEGIN / COMMIT / ROLLBACK` + `SELECT ... FOR UPDATE`) güvence altına alınmıştır.

---

## Grup Üyeleri

| Öğrenci No | Ad Soyad | Görevi |
|---|---|---|
| **2407231004** | **Ümmügülsüm Kitapçıoğlu** | Veritabanı (MySQL Şema/Migration/Seed) ve Test Sorumlusu |
| **2407231020** | **Remziye Ersun** | Proje Yöneticisi, Arayüz, Güvenlik ve Dokümantasyon Sorumlusu |
| **2407231060** | **Gizem Naz Karasu** | Sistem Mimarı, Tasarım Desenleri ve İş Kuralları Sorumlusu |

---

## 1. Gerekli Ortam ve Sürümler

* **PHP:** `>= 8.2` (Test edilen sürüm: `PHP 8.3.30`)
* **Gerekli PHP Eklentileri:** `pdo`, `pdo_mysql`, `mbstring`, `json`, `session`
* **Veritabanı:** `MySQL 8.0+` veya `MariaDB 10.4+` (`InnoDB` motoru ve `utf8mb4` karakter seti)
* **Paket Yöneticisi:** `Composer 2.x`

---

## 2. Kurulum Adımları

### Adım 1: Bağımlılıkların Kurulumu
Proje kök dizininde Composer bağımlılıklarını (`phpunit/phpunit`, `phpstan/phpstan`) yükleyin:
```bash
composer install
```

### Adım 2: Veritabanı Ayarları (`.env` Oluşturma)
Örnek ortam dosyasını kopyalayarak kendi veritabanı bilgilerinizi doldurun (kod deposunda gerçek parolalar yer almaz):
```bash
cp .env.example .env
```

`.env` dosyası içindeki doldurulabilir ayar örneği (yerel XAMPP/MariaDB ortamında `root` ve şifresiz bağlantı için hazırdır; şifreli bir veritabanı kullanıyorsanız `DB_PASSWORD` alanını doldurunuz):
```dotenv
APP_ENV=local
APP_DEMO_MODE=true
DB_DRIVER=mysql

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kutuphane_odunc
DB_USERNAME=root
DB_PASSWORD=
DB_CHARSET=utf8mb4
DB_SOCKET=

TEST_DB_HOST=127.0.0.1
TEST_DB_PORT=3306
TEST_DB_DATABASE=kutuphane_odunc_test
TEST_DB_USERNAME=root
TEST_DB_PASSWORD=
TEST_DB_SOCKET=
```
*(Not: Hiç `.env` dosyası oluşturulmasa bile `config/database.php` varsayılan olarak `127.0.0.1:3306`, kullanıcı `root` ve boş parola ile bağlanır. macOS MAMP kullanıyorsanız genellikle `DB_PORT=8889`, `DB_SOCKET=/Applications/MAMP/tmp/mysql/mysql.sock` ayarlanır.)*

### Adım 3: Veritabanı Şeması (Migration) ve Örnek Veri (Seed) Yükleme
Veritabanı tablolarını ve başlangıç verilerini **sırasıyla** aşağıdaki PHP kurulum betikleriyle oluşturabilirsiniz:

1. **Veritabanı ve tabloları (migration) oluşturma:**
   ```bash
   php bin/migrate.php
   ```
   *(Bu komut `database/migrations/001_initial_schema.sql` ve `002_add_indexes.sql` dosyalarını sırayla uygular ve `schema_migrations` tablosuna kaydeder.)*

2. **Örnek verileri (seed) yükleme:**
   ```bash
   php bin/seed.php
   ```
   *(Başlangıç verisi 5 kategori, 45 yazar, **200 kitap**, **203 fiziksel kopya**, tüm kullanıcı rolleri, örnek ödünç geçmişi, gecikme cezası ve rezervasyon kuyruğunu yükler. Mevcut verileri sıfırlayıp tekrar yüklemek için `php bin/seed.php --force` komutunu kullanabilirsiniz.)*

Alternatif olarak doğrudan MySQL istemcisi üzerinden SQL dosyalarını sırayla çalıştırabilirsiniz:
```bash
mysql -u <kullanici> -p -e "CREATE DATABASE IF NOT EXISTS kutuphane_odunc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u <kullanici> -p kutuphane_odunc < database/schema.sql
mysql -u <kullanici> -p kutuphane_odunc < database/seed.sql
```

*(Opsiyonel) 2. Aşamadaki mevcut JSON verilerini (`storage/*.json`) MySQL'e aktarmak isterseniz:*
```bash
php bin/import-json.php
```

---

## 3. Uygulamayı Başlatma

Web sunucusunu yalnızca `public/` dizini dışarı açılacak şekilde başlatın:
```bash
php -S localhost:8080 -t public
```
Ardından tarayıcıda **`http://localhost:8080`** adresine gidin.

* **macOS (MAMP / Yerel PHP):** Proje kökündeki `baslat.command` dosyasına çift tıklayabilirsiniz.
* **Windows:** Proje kökündeki `baslat.bat` dosyasını çalıştırabilirsiniz.

---

## 4. Örnek Giriş Hesapları (Seed Verisi)

`database/seed.sql` ile yüklenen test hesapları aşağıdadır. Tüm örnek demo hesaplarının başlangıç parolası **`123456`** değerinin `bcrypt` özeti (`password_hash`) olarak saklanmıştır ve canlı ortamda değiştirilmelidir. Uygulamadaki **"Hızlı Hesap Geçişi"** yalnızca `APP_DEMO_MODE=true` iken aktiftir.

| Üye No | Ad Soyad | E-posta / Kullanıcı Adı | Rol |
|---|---|---|---|
| `UYE-0001` | Ümmügülsüm Kitapçıoğlu | `gulsum@kutuphane.edu.tr` | Üye (`member`) |
| `UYE-0002` | Gizem Naz Karasu | `gizem@kutuphane.edu.tr` | Üye (`member`) |
| `UYE-0003` | Remziye Ersun | `remziye@kutuphane.edu.tr` | Üye (`member`) |
| `UYE-0004` | Ahmet Yılmaz | `ahmet@kutuphane.edu.tr` | Üye (`member`) |
| `GOR-0001` | Ayşe Demir | `kutuphaneci@kutuphane.edu.tr` | Kütüphaneci (`librarian`) |
| `ADM-0001` | Sistem Yöneticisi | `admin@kutuphane.edu.tr` | Sistem Yöneticisi (`admin`) |

---

## 5. Testleri ve Statik Analizi Çalıştırma

Testler `.env` dosyasındaki `TEST_DB_*` ayarlarını kullanarak ayrı test veritabanı (`kutuphane_odunc_test`) üzerinde koşar:

1. **Birim ve MySQL Entegrasyon Testleri (PHPUnit):**
   ```bash
   php vendor/bin/phpunit
   ```
2. **Yarış Durumu (Concurrency) Eşzamanlılık Testleri (4 Senaryo):**
   ```bash
   php bin/concurrency-test.php
   ```
3. **Statik Kod Analizi (PHPStan Seviye 5):**
   ```bash
   php vendor/bin/phpstan analyse src tests --level=5
   ```

---

## 6. Proje Klasör ve Dosya Düzeni

| Yol | Açıklama |
|---|---|
| `public/index.php` | Tek giriş noktası, oturum başlatma, HTTP güvenlik başlıkları, CSRF doğrulaması ve bağımlılık bağlama |
| `config/database.php` | `.env` okuyucu ve PDO bağlantı yapılandırması |
| `src/Database/` | `Connection`, `DatabaseMigrator`, `DatabaseSeeder`, `PdoTransactionManager` |
| `src/Model/` | 10 domain varlık sınıfı (`User`, `Book`, `Author`, `Category`, `Copy`, `Loan`, `Reservation`, `Fine`, `Payment`, `Notification`) |
| `src/Repository/` | 12 Repository arayüzü + `MySql*Repository` (PDO) ve `Json*Repository` uygulamaları |
| `src/Service/` | İş kuralları, State, Strategy, Observer ve `BackupService` sınıfları |
| `src/Controller/` | HTTP yönlendirme ve görünüm kontrolcüleri |
| `src/Security/Csrf.php` | CSRF token üretimi ve doğrulaması |
| `views/` | HTML şablonları (tüm çıktılar `htmlspecialchars` ile kaçışlanır) |
| `database/` | `schema.sql`, `seed.sql` ve `migrations/001_initial_schema.sql`, `002_add_indexes.sql` |
| `bin/` | `migrate.php`, `seed.php`, `import-json.php`, `concurrency-test.php` |
| `tests/` | `LibrarySystemTest.php` ve `MySqlIntegrationTest.php` |
| `docs/` | `srs.md`, `tasarim.md`, `izlenebilirlik.md`, `test-raporu.md`, `guvenlik.md`, `ai-gunlugu.md`, `surec-raporu.md` |
| Kök Dosyalar | `README.md`, `composer.json`, `composer.lock`, `phpunit.xml`, `.env.example`, `baslat.command`, `baslat.bat`, `canli-onizleme.html` |
