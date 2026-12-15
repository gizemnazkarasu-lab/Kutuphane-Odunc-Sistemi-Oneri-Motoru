# Güvenlik Kontrol Listesi (`guvenlik.md`)

Bu belge, Kütüphane Ödünç Sistemi ve Öneri Motoru'nun 3. aşamasında uygulanan güvenlik önlemlerini ve doğrulama kontrollerini özetler.

| Kategori | Kontrol Maddesi | Uygulama Detayı ve Kod Karşılığı | Durum |
|---|---|---|---|
| **SQL Enjeksiyonu (SQLi)** | Tüm veritabanı sorgularında parametreli (Prepared Statement) yapı kullanılması | `src/Repository/MySql*Repository.php` ve `src/Database/Connection.php` içinde `PDO::ATTR_EMULATE_PREPARES => false` ayarı ile tüm kullanıcı girdileri `:parametre` bağlama üzerinden yürütülür; sorgu metnine doğrudan girdi birleştirilmez. | Sağlandı |
| **CSRF Koruması** | Durum değiştiren tüm `POST` işlemlerinde CSRF token doğrulaması | `src/Security/Csrf.php` her oturum için `random_bytes(32)` ile token üretir; `public/index.php` tüm `POST` isteklerinde `hash_equals` ile doğrular; `views/*.php` içindeki tüm formlar `Csrf::field()` kullanır. | Sağlandı |
| **XSS Koruması** | Kullanıcıdan alınan verilerin HTML çıktısında kaçışlanması | Tüm `views/*.php` dosyalarında ve `BaseController::e()` yardımcı metodunda `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` uygulanır. | Sağlandı |
| **Yetkilendirme ve IDOR Koruması** | Rol bazlı erişim ve kayıt sahipliği kontrollerinin sunucu tarafında uygulanması | Arayüz gizlemesinin yanında `BaseController::requireRole()` ve `AuthorizationService::requireStaff()` / `requireOwnerOrStaff()` sunucu tarafında doğrulanır. Üye başkasının ödünç/rezervasyon kaydını değiştiremez. | Sağlandı |
| **Parola Güvenliği** | Parolaların düz metin yerine güvenli özetleme algoritmasıyla saklanması | `AuthService` ve `database/seed.sql` tüm kullanıcı parolalarını `password_hash(..., PASSWORD_DEFAULT)` (bcrypt) ile saklar ve `password_verify()` ile doğrular. | Sağlandı |
| **Gizli Bilgi Yönetimi** | Veritabanı şifrelerinin ve ortam sırlarının kod deposundan ayrılması | Gerçek parolalar kod içinde bulunmaz; `.gitignore` içinde `/.env` hariç tutulur. `config/database.php` ayarları `.env` veya ortam değişkenlerinden okur; `.env.example` yalnızca doldurulabilir yer tutucu içerir. | Sağlandı |
| **Oturum ve Çerez Güvenliği** | Oturum sabitleme ve çerez saldırılarına karşı koruma | `public/index.php` üzerinde `httponly => true`, `samesite => 'Lax'` oturum çerezi ayarlanmıştır; giriş sonrası `session_regenerate_id(true)` (`AuthController::login`, `register`) çağrılır. | Sağlandı |
| **HTTP Güvenlik Başlıkları** | Tarayıcı tabanlı saldırıların azaltılması | `public/index.php` her yanıta `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` ve `Referrer-Policy: strict-origin-when-cross-origin` başlıklarını ekler. | Sağlandı |
| **Yönlendirme Güvenliği (Open Redirect)** | Giriş/form sonrası yönlendirmelerde başlık enjeksiyonu ve harici yönlendirme engeli | `public/index.php` ve `BaseController` içinde `return_route` değerlerinde satır sonu (`\r`, `\n`) ve harici `http` önekleri reddedilir. | Sağlandı |
| **Web Kök Dizini İzolasyonu** | Kaynak kod, `.env`, `database/` ve `storage/` dosyalarının tarayıcı erişiminden korunması | Uygulama `php -S localhost:8080 -t public` ile yalnızca `public/` dizinini web kökü olarak sunar. | Sağlandı |
| **Demo Modu Ayrımı** | Hızlı hesap geçişi çubuğunun canlı ortamda kapatılabilmesi | `APP_DEMO_MODE=false` yapıldığında üstteki hızlı hesap geçişi ve demo sıfırlama işlemleri devre dışı kalır. | Sağlandı |
