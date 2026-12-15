# Yapay Zekâ Kullanım Günlüğü (`ai-gunlugu.md`)

**Grup Üyeleri:** Ümmügülsüm Kitapçıoğlu (`2407231004`) | Remziye Ersun (`2407231020`) | Gizem Naz Karasu (`2407231060`)

Bu belgede projenin 2. ve 3. aşamaları boyunca yapay zekâ destekli geliştirme sürecinde alınan öneriler; **kabul edilen**, **değiştirilerek uyarlanan** ve **reddedilen** başlıkları altında teknik gerekçeleriyle ve sonrasında yapılan kullanıcı/hata düzeltmeleriyle birlikte kayıt altına alınmıştır.

---

## 1. AI Öneri Karar Tablosu (Kabul Edilen / Değiştirilen / Reddedilenler)

| Aşama | AI Önerisi / Üretilen Çözüm | Karar | Gerekçe ve Yapılan Değişiklik |
|---|---|---|---|
| **2. Aşama** | İlk arayüz tasarımında standart koyu/pastel karışık kart düzeni ve ikon/emoji kullanımı | **Reddedildi** | Grup tasarım estetiğiyle uyuşmadığı ve kullanıcı tarafından "emoji kullanılmaması" istendiği için tamamen reddedildi. Yerine referans görsellerdeki 5 renkli palet (`Burgundy`, `Cherry Blossom`, `Moss`, `Sky Blue`, `Sand`), şerit arka plan çerçevesi ve sıfır emoji kuralı uygulandı. |
| **2. Aşama** | Öneri motorunda harici makine öğrenmesi kütüphanesi veya vektör veritabanı entegrasyonu | **Reddedildi** | Proje kapsamındaki "Bunu okuyanlar şunu da okudu" işlevi için ortak ödünç geçmişi (`co-borrowing`) sayımı daha şeffaf, deterministik ve `SQL JOIN / GROUP BY` ile yüksek performanslı olduğu için elendi. |
| **2. Aşama** | JSON veri deposu soyutlamasının `RepositoryInterface` sözleşmeleri arkasında başlatılması | **Kabul Edildi** | 3. aşamada iş kuralları (`Service`) ve `Controller` kodları bozulmadan `MySql*Repository` sınıflarına sorunsuz geçiş yapılmasını sağladı. |
| **3. Aşama** | Her HTTP isteğinde otomatik `CREATE DATABASE IF NOT EXISTS` ve migration çalıştırılması | **Reddedildi** | Canlı web isteklerinde DDL çalıştırmak kilitlenme ve performans sorunu doğuracağı için reddedildi. Yerine CLI kurulum betikleri (`bin/migrate.php`, `bin/seed.php`) ayrıldı. |
| **3. Aşama** | `.env.example` şablonunda özel veritabanı kullanıcısı (`kutuphane_user`) ve yer tutucu parola (`CHANGE_ME_STRONG_PASSWORD`) zorlanması | **Değiştirildi** | Değerlendirme ortamlarında (XAMPP/MariaDB) hocanın şifresiz `root` kullanıcısıyla doğrudan bağlanabilmesi için `DB_USERNAME=root` ve `DB_PASSWORD=` (boş) varsayılanına çevrildi; `config/database.php` de aynı varsayılanla uyumlu hale getirildi. |
| **3. Aşama** | Eşzamanlı ödünç alma yarış durumunda dosya kilidi (`flock`) veya iyimser kilitleme kullanılması | **Değiştirildi** | Dosya kilidi yalnızca tek sunucuda geçerli olduğundan MySQL InnoDB üzerinde `PdoTransactionManager` ile `BEGIN ... COMMIT` içine gömülü `SELECT ... FOR UPDATE` kötümser satır kilidi + tekil kısıtlar uygulandı. |
| **3. Aşama** | Başlangıç örnek kataloğunun 9 kitapla sınırlandırılması | **Değiştirildi** | Gerçekçi arama ve sayfalama testi için katalog 5 kategori ve 45 yazar altında **200 kitap ve 203 fiziksel kopya** olacak şekilde genişletildi (`database/seed.sql` ve `JsonStorage.php`). |
| **3. Aşama** | Tüm rollerde (`admin`, `librarian`, `member`) üst menüde aynı üye bağlantılarının (`ödünçlerim`, `cezalarım`, `bildirimlerim`) gösterilmesi | **Reddedildi** | Sistem Yöneticisinin kişisel ödünç/ceza/bildirim ekranlarına sahip olmasının yanlış olduğu belirtilince tüm menü ve ana giriş yönlendirmeleri ayrıldı. `admin` artık yalnızca **Sistem Genel Bakışı** ve yönetim/denetim ekranlarını görür. |
| **3. Aşama** | Üye `cezalarım` ekranının yalnızca borç görüntüleme (salt okunur) olması | **Değiştirildi** | Üyenin kendi cezasını görüntülediğinde ödeyebilmesi gerektiği için `FineController::payMyFine()` (`POST ?r=fines/pay`) ve `views/my-fines.php` içine IDOR korumalı **Öde** formu eklendi. |
| **3. Aşama** | `DECIMAL(10,2)` yerine MySQL tablolarında kuruş tutarlarının `INT` veya `FLOAT` tutulması | **Değiştirildi** | `tasarim.md` kararına uygun olarak veritabanında `DECIMAL(10,2)` (TL), PHP domain/servis sınırında ise yuvarlama hatasını önlemek için tam sayı kuruş (`int`) tutuldu. |
| **3. Aşama** | Çapraz test sırasında `LoanService::renew()` içinde gecikme kontrolünün uzatma sayısından önceye alınması | **Kabul Edildi** | Gecikmiş kitabın uzatılamamasının birincil iş kuralı olması nedeniyle kontrol sırası düzeltildi ve testlerle doğrulandı. |

---

## 2. Geliştirme ve Test Sürecinde Tespit Edilen Hatalar ve Çözümleri

1. **Yeni Üye Kaydında Oturum Kaybı Hatası:** İlk prototipte yeni üye oluşturulduktan sonra yönlendirmede aktif üye oturumu düşüyordu. `BaseController::setActiveUserSession()` içinde `session_write_close()` + çerez senkronizasyonu ve `AuthController` giriş eşleştirmesi güncellenerek çözüldü.
2. **Windows `baslat.bat` ve Mac MAMP Bağlantı Hataları:** PHP kurulu olmayan Windows bilgisayarlarda `localhost:8080` açılmadığı için `baslat.bat` içine otomatik XAMPP/Laragon taraması, otomatik `migrate/seed` ve PHP-siz `canli-onizleme.html` yedeği eklendi; Mac MAMP ortamında ise port `8889` / soket farkından doğan bağlantı hatası `baslat.command` otomatik algılamasıyla giderildi.
3. **N+1 Katalog Sorgusu ve Kütüphaneci Sayfa Sınırı (200 Kitap Sonrası):** 200 kitap eklendiğinde `BookService::searchCatalog()` her kitap için ayrı yazar/kategori/kopya sorgusu atıyordu ve `librarian/books` ilk 100 kitabı gösteriyordu. `searchCatalog()` toplu haritalamaya geçirildi, yönetim ekranına 25'erli sayfalama eklendi.
4. **Rapor Sıralaması Tutarsızlığı (`ReportService::getMostBorrowedBooks`):** Ödünç sayısı eşit olan kitaplarda JSON ve MySQL (`ORDER BY id DESC`) farklı ilk sıra döndürüyordu; `uksort()` ile deterministik `bookId ASC` eşitlik bozma eklendi.
5. **Zip Arşivinde Türkçe Karakterli Dosya Adı Hatası:** `docs/wireframes/sistem giriş.png` ve Türkçe adlı HTML dosyası farklı işletim sistemlerinde zip açılışında hata riski doğurduğu için `sistem-giris.png` ve `canli-onizleme.html` olarak ASCII uyumlu hale getirildi.
