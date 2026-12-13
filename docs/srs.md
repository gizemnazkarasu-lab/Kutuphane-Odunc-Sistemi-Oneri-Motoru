[srs.md](https://github.com/user-attachments/files/33435949/srs.md)
# Kütüphane Kitap Ödünç Sistemi + Öneri Motoru


## 1 Giriş


### 1.1 Grup Üyeleri

| Ad Soyad | Görevi |
|---|---|
| Remziye Ersun | Proje Yöneticisi, Arayüz ve Dokümantasyon Sorumlusu |
| Ümmügülsüm Kitapçıoğlu | Veri tabanı ve Test Sorumlusu |
| Gizem Naz Karasu | Mimar |

### 1.2 Amaç

Bu belge tasarlanan sistemin işlevlerini, kullanıcıya sunduğu hizmeti detaylı bir şekilde açıklamaktadır. Rezervasyon sırasının doğru yönetilmesi, gecikme cezalarının belirlenen kurallara göre hesaplanması ve üyenin listediği kitapların benzeri ya da sevebileceğini düşündüğü kitap önerileri alması sağlanır.


### 1.3 Çekirdek Problem Tanımı

Grup olarak Kütüphane Ödünç Sistemi ve Öneri Motoru projesini seçmemizin nedeni, günlük yaşamda karşılığı olan bir ihtiyacı çözerken veritabanı tasarımı, katmanlı mimari, algoritma geliştirme ve yazılım testi konularındaki bilgilerimizi birlikte uygulayabilmemizdir. Amacımız, üyelerin kitaplara kolayca ulaşabildiği, kütüphanecilerin kitap kopyalarını ve ödünç işlemlerini düzenli biçimde takip edebildiği, adil ve güvenilir bir sistem geliştirmektir. Projemizin çekirdek problemi; rezervasyon sırasının doğru yönetilmesi, gecikme cezalarının belirlenen kurallara göre hesaplanması ve ödünç geçmişinden anlamlı kitap önerileri üretilmesidir. Bu kapsamda İade edilen uygun kitap kopyasının rezervasyon sırasındaki ilk üyeye üç gün boyunca rezerve edilmesini, üyeye sistem içi bildirim gösterilmesini, bu süre içinde teslim alınmazsa hakkın sıradaki üyeye geçmesini ve eşzamanlı taleplerde aynı kopyanın iki kişiye verilmemesini sağlayacağız. Gecikme cezalarını günlük ücret, üst sınır ve hafta sonu kuralına göre hesaplayacak; aynı kitabı ödünç alan üyelerin okuduğu diğer kitapları ortak ödünç sayısına göre sıralayarak “Bunu okuyanlar şunu da okudu” önerileri sunacağız. Böylece yalnızca kitap kayıtlarının tutulduğu bir uygulama yerine, kaynakların adil paylaşımını sağlayan ve kullanıcıların yeni kitaplar keşfetmesine yardımcı olan, temel kuralları testlerle doğrulanmış bir sistem geliştirmeyi hedefliyoruz.


### 1.4 Proje Özeti

Projemiz, kütüphane işlemlerini dijital ortamda yönetmeyi amaçlayan bir Kütüphane Yönetim Sistemidir. Sistem üzerinden kitap ekleme, silme ve arama, kitap ödünç alma ve iade etme, üye bilgilerini yönetme, ceza sistemi oluşturma ve ödünçteki kitaplar için bekleme listesi oluşturma işlemleri gerçekleştirilebilir. Ayrıca kullanıcı rolleri ve yetkileri yönetilerek güvenli ve düzenli bir kütüphane deneyimi sunulması hedeflenmektedir.


### 1.5 Kapsam

Sistem, kütüphanede bulunan tüm kitaplara üyelerin kolaylıkla ve adil bir biçimde erişebilmesi için rezervasyon sistemini yönetir. Kitap kopyalarını ve ödünç işlemlerini düzenli bir biçimde takip eder. Bu kapsamda iade edilen uygun kitap kopyasının sistem kurallarına göre sıradaki üyelere rezervasyonunu sağlamaktadır.


### 1.6 Kapsam Dışı

E-posta ile bilgilendirme bulunmamaktadır.

Barkod okuma sistemi bulunmamaktadır.


## 2 Paydaşlar ve Roller

Sistem üç temel kullanıcı rolüne sahiptir:


**Üyeler:** Kitapları sistem üzerinden aratabilir, arama kriterlerini belirleyebilir, beğendiği kitapları listeye ekleyebilir, kitapların müsaitlik durumunu görüntüleyebilir, ödünç alma talebinde bulunabilir, bekleme sırasına girebilir, ödünç süresini belirli kurallar doğrultusunda uzatabilir ve sonuçlarını görüntüleyebilir. Gecikme cezası ve öneri kitapları görüntüleyebilir. Uygulama içi bildirim alabilir.


**Kütüphane Görevlisi:** Kitap, yazar, kategori ve kitap kopyası kayıtlarını düzenler ve görüntüleyebilir, ödünç ve iade işlemlerini gerçekleştirir. Rezervasyon sırasını takip eder ve ceza ödemelerini kaydeder. Bunun yanında en çok okunan kitaplar, geciken iadeler ve üye bazlı okuma istatistiklerine ilişkin raporları görüntüleyebilir.


**Sistem Yöneticileri:** Kullanıcı hesaplarını ve erişim yetkilerini yönetir. Ödünç limitleri, ödünç süreleri ve gecikme cezası politikaları ve miktarı gibi sistem kurallarını yapılandırır. Verileri yedekler ve yedekleme kontrolü işlemlerini gerçekleştirir.


## 3. Kullanıcı Hikâyeleri ve Kabul Kriterleri

### US-01

Bir üye olarak, kitapları adına ve yazarına göre aramak istiyorum, böylece aradığım kitabı kolayca bulabilirim.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Üye sisteme giriş yapmıştır. | Üye aradığı kitabı adına veya yazarına göre aradığında, | Sistem arama kriterlerine uygun kitapları listeler ve üyenin aradığı kitabı kolayca bulmasını sağlar. |
| Olumsuz | Üye kitap arama sayfasındadır. | Üye girdiği kitap adı veya yazar adına uygun bir kitap bulamadığında, | Sistem arama kriterlerine uygun kitap bulunamadığını belirten bir bilgilendirme mesajı gösterir. |

### US-02

Bir üye olarak, uygun durumdaki kitabı ödünç almak istiyorum, böylece kitabı belirlenen süre boyunca kullanabilirim.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Üye sisteme giriş yapmıştır ve ödünç almak istediği kitap ödünç almaya uygundur. | Üye uygun durumdaki kitabı ödünç almak istediğinde, | Sistem kitabı üyenin üzerine kaydeder, iade tarihini belirler ve ödünç alma işleminin başarıyla tamamlandığını bildiren bir mesaj gösterir. |
| Olumsuz | Üye ödünç almak istediği kitabın sayfasındadır. | Üye başka bir üyede olan veya ödünç alınmaya uygun olmayan bir kitabı ödünç almaya çalıştığında, | Sistem ödünç alma işlemini gerçekleştirmez ve kitabın ödünç alınamadığını belirten bir uyarı mesajı gösterir. |

### US-03

Bir üye olarak, ödünçte olan bir kitap için bekleme sırasına girmek istiyorum, böylece kitap iade edildiğinde sıranın bana geldiğinden haberdar olabilirim.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Üye sisteme giriş yapmıştır ve ödünç almak istediği kitap başka bir üyededir. | Üye, ödünçte olan kitap için bekleme sırasına girmek istediğinde, | Sistem üyeyi bekleme listesine ekler ve kitap iade edildiğinde üyeye sıranın kendisine geldiğini bildiren bir mesaj gönderir. |
| Olumsuz | Üye bekleme listesine katılmak istediği kitabın sayfasındadır. | Üye, sistemde bulunmayan bir kitap için bekleme sırasına girmeye çalıştığında, | Sistem üyeyi bekleme listesine eklemez ve kitabın bulunamadığını belirten bir uyarı mesajı gösterir. |

### US-04

Bir üye olarak, gecikme cezamı görüntülemek istiyorum, böylece varsa ceza tutarımı öğrenebilirim.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Üye sisteme giriş yapmıştır. | Üye gecikme cezasını görüntülemek istediğinde, | Sistem üyeye varsa gecikme cezasının tutarını gösterir. |
| Olumsuz | Üye gecikme cezasını görüntüleme sayfasındadır. | Üyenin gecikme cezası bulunmadığında, | Sistem üyeye gecikme cezası bulunmadığını belirten bir bilgilendirme mesajı gösterir. |

### US-05

Bir kütüphane görevlisi olarak, kullanıcıların rollerini ve yetkilerini düzenlemek istiyorum, böylece herkes yalnızca yetki verilen işlemleri yapabilir.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Kütüphane görevlisi sisteme giriş yapmıştır. | Kütüphane görevlisi kullanıcıların rollerini ve yetkilerini düzenlediğinde, | Sistem yapılan değişiklikleri kaydeder ve kullanıcıların yalnızca kendilerine verilen yetkiler kapsamındaki işlemleri gerçekleştirmesini sağlar. |
| Olumsuz | Kütüphane görevlisi kullanıcıların rollerini ve yetkilerini düzenleme sayfasındadır. | Kütüphane görevlisi geçersiz bir rol veya yetki tanımlamaya çalıştığında, | Sistem değişiklikleri kaydetmez ve kullanıcıya geçersiz rol veya yetki tanımlandığını belirten bir uyarı mesajı gösterir. |

### US-06

Bir kütüphane görevlisi olarak, üyelerin kayıt bilgilerini görüntülemek istiyorum, böylece kütüphane işlemlerini doğru şekilde yönetebilirim.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Kütüphane görevlisi sisteme giriş yapmıştır. | Kütüphane görevlisi bir üyenin kayıt bilgilerini görüntülemek istediğinde, | Sistem ilgili üyenin kayıt bilgilerini görüntüler ve kütüphane görevlisinin işlemleri doğru şekilde yönetmesini sağlar. |
| Olumsuz | Kütüphane görevlisi üye kayıtlarını görüntüleme sayfasındadır. | Kütüphane görevlisi sistemde kayıtlı olmayan bir üyeyi görüntülemeye çalıştığında, | Sistem üye bilgilerini görüntülemez ve üye kaydının bulunamadığını belirten bir uyarı mesajı gösterir. |

### US-07

Bir kütüphane görevlisi olarak, iade tarihi geçmiş olan kitapları listelemek istiyorum, böylece geciken ödünç işlemlerini takip edebilirim.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Kütüphane görevlisi sisteme giriş yapmıştır. | Kütüphane görevlisi iade tarihi geçmiş olan kitapları listelemek istediğinde, | Sistem iade tarihi geçmiş kitapları ve bu kitapları ödünç alan üyelerin bilgilerini listeleyerek geciken ödünç işlemlerinin takip edilmesini sağlar. |
| Olumsuz | Kütüphane görevlisi geciken kitapları listeleme sayfasındadır. | Sistemde iade tarihi geçmiş herhangi bir kitap bulunmadığında, | Sistem geciken kitap bulunmadığını belirten bir bilgilendirme mesajı gösterir. |

### US-08

Bir kütüphane görevlisi olarak, katalogda bulunmayan kitapların kaydını kaldırmak istiyorum, böylece kitap listesini güncel tutabilirim.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Kütüphane görevlisi sisteme giriş yapmıştır. | Kütüphane görevlisi katalogda bulunmayan bir kitabın kaydını kaldırmak istediğinde, | Sistem kitabın kaydını katalogdan kaldırır ve kitap listesini günceller. |
| Olumsuz | Kütüphane görevlisi kitap kayıtlarını yönetme sayfasındadır. | Kütüphane görevlisi sistemde bulunmayan bir kitabın kaydını kaldırmaya çalıştığında, | Sistem işlemi gerçekleştirmez ve kitabın kaydının bulunamadığını belirten bir uyarı mesajı gösterir. |

### US-09

Bir sistem yöneticisi olarak, kullanıcı hesaplarını oluşturmak, düzenlemek ve devre dışı bırakmak istiyorum, böylece sistemdeki kullanıcıları yönetmek istiyorum.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Sistem yöneticisi sisteme giriş yapmıştır. | Sistem yöneticisi yeni bir kullanıcı hesabı oluşturduğunda, mevcut kullanıcı bilgilerini düzenlediğinde veya bir kullanıcı hesabını devre dışı bıraktığında, | Sistem yapılan işlemi başarıyla gerçekleştirir ve kullanıcı hesabındaki değişiklikleri kaydeder. |
| Olumsuz | Sistem yöneticisi kullanıcı hesaplarını yönetme sayfasındadır. | Sistem yöneticisi zorunlu alanları boş bıraktığında, geçersiz bilgiler girdiğinde veya mevcut bir kullanıcı adıyla yeni hesap oluşturmaya çalıştığında, | Sistem işlemi gerçekleştirmez ve kullanıcıya hatanın nedenini açıklayan bir uyarı mesajı gösterir. |

### US-10

Bir sistem yöneticisi olarak, ödünç alma süresi ve gecikme cezası gibi sistem ayarlarını düzenlemek istiyorum, böylece kütüphane kurallarını güncel tutabilirim.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Sistem yöneticisi sisteme giriş yapmıştır. | Sistem yöneticisi ödünç alma süresini ve gecikme cezasını geçerli değerlerle düzenleyip kaydettiğinde, | Sistem yeni ayarları kaydeder ve kütüphane kurallarını günceller. |
| Olumsuz | Sistem yöneticisi sistem ayarlarını düzenleme formundadır. | Sistem yöneticisi ödünç alma süresi veya gecikme cezası için geçersiz bir değer girdiğinde, | Sistem ayarları kaydetmez ve kullanıcıya anlaşılır bir hata mesajı gösterir. |

### US-11

Bir sistem yöneticisi olarak, sistemde gerçekleştirilen önemli işlemlerin kayıtlarını görüntülemek istiyorum, böylece yapılan değişiklikleri takip edebilirim.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Sistem yöneticisi sisteme giriş yapmıştır. | Sistem yöneticisi sistemde gerçekleştirilen önemli işlemlerin kayıtlarını görüntülemek istediğinde, | Sistem gerçekleştirilen işlemlerin kayıtlarını tarih, işlem türü ve işlemi gerçekleştiren kullanıcı bilgileriyle birlikte gösterir. |
| Olumsuz | Sistem yöneticisi işlem kayıtlarını görüntüleme sayfasındadır. | Sistemde görüntülenecek herhangi bir işlem kaydı bulunmadığında, | Sistem kayıt bulunmadığını belirten anlaşılır bir bilgilendirme mesajı gösterir. |

### US-12

Bir sistem yöneticisi olarak, kütüphane sistemindeki verilerin yedeğini almak istiyorum, böylece veri kaybı yaşanması durumunda bilgileri geri yükleyebilirim.

| Senaryo | Verilen | Olduğunda | O zaman |
|---|---|---|---|
| Olumlu | Sistem yöneticisi sisteme giriş yapmıştır. | Sistem yöneticisi kütüphane sistemindeki verilerin yedeğini almak istediğinde, | Sistem verilerin yedeğini oluşturur ve yedekleme işleminin başarıyla tamamlandığını belirten bir mesaj gösterir. |
| Olumsuz | Sistem yöneticisi veri yedekleme sayfasındadır. | Yedekleme işlemi sırasında bir hata oluştuğunda, | Sistem yedekleme işlemini tamamlayamaz ve kullanıcıya anlaşılır bir hata mesajı gösterir. |

## 4. Fonksiyonel ve Fonksiyonel Olmayan Gereksinimler

### 4.1 Fonksiyonel Gereksinimler

| **Kod** | **Gereksinim** |
| ------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| FR-01 | Sistem, üyelerden giriş sırasında üye numarası ve şifre istemeli, üyeliği bulunmayan kişileri kayıt olma sayfasına yönlendirmelidir. |
| FR-02 | Sistem, üyelerin kitapları kitap adına, yazar adına veya kategoriye göre aramasını ve filtrelemesini sağlamalıdır. |
| FR-03 | Sistem, üyenin seçtiği kitabı ödünç alma listesine eklemesini sağlamalı ve kitabın uygunluk durumuna göre işlemi onaylamalıdır. |
| FR-04 | Sistem, ödünç alınan kitapların iade işlemlerini kaydetmeli ve kitapların durumlarını güncellemelidir. |
| FR-05 | Sistem, ödünçte bulunan kitaplar için üyelerin bekleme sırasına katılmasını sağlamalıdır. |
| FR-06 | Sistem, teslim tarihi geçmiş kitaplar için gecikme gününü ve uygulanacak ceza tutarını hesaplamalıdır. |
| FR-07 | Sistem, üyelerin ilgi alanlarına, kitap kategorilerine veya okuma geçmişlerine göre kişiselleştirilmiş kitap önerileri sunmalıdır. |
| FR-08 | Sistem, kütüphane görevlisinin yeni kitap bilgilerini girerek kitap kaydı oluşturmasını sağlamalıdır. |
| FR-09 | Sistem, kütüphane görevlilerinin üye bilgilerini görüntülemesini ve üye kayıtlarını yönetmesini sağlamalıdır. |
| FR-10 | Sistem, yöneticinin kullanıcı hesaplarını oluşturmasını, güncellemesini ve devre dışı bırakmasını sağlamalıdır. |
| FR-11 | Sistem, üyelerin en fazla 5 kitap ödünç almasına, ödünç alma süresinin 14 gün olmasına ve her kitap için bir kez süre uzatma hakkı bulunmasına izin vermelidir. |
| FR-12 | Sistem, bekleme sırası gelen üyeye rezervasyonu onaylanan kitabı 3 gün içerisinde teslim alması gerektiğini uygulama içi bildirimle iletmelidir. |
| FR-13 | Sistem, üyelerin daha önce ödünç aldıkları kitapları ve ödünç alma tarihlerini görüntüleyebilecekleri bir geçmiş sunmalıdır. |
| FR-14 | Sistem, üyelerin okudukları kitaplara puan vermesini ve kitaplar hakkında değerlendirme yazmasını sağlamalıdır. |
| FR-15 | Sistem, üyelerin beğendikleri kitapları favorilerine eklemesini ve daha sonra favori listelerinde görüntülemesini sağlamalıdır. |
| FR-16 | Sistem, üyelerin kitapları yayın yılına veya alfabetik sıraya göre sıralamasını sağlamalıdır. |
| FR-17 | Sistem, üyelerin hâlihazırda ödünç aldıkları kitapları ve bu kitapların son teslim tarihlerini görüntülemesini sağlamalıdır. |
| FR-18 | Sistem, üyelerin ödünç aldıkları kitapların teslim süresi dolmadan ve gerekli koşullar sağlandığında ödünç süresini bir kez uzatmasını sağlamalıdır. |
| FR-19 | Sistem, üyelerin bekleme listesinde bulundukları kitapları ve bu kitaplar için mevcut sıra bilgilerini görüntülemesini sağlamalıdır. |
| FR-20 | Sistem, üyelerin bekleme listesinde bulunan kitaplar için oluşturdukları rezervasyonları iptal etmesini sağlamalıdır. |
| FR-21 | Sistem, kütüphane görevlisinin kitapların mevcut stok miktarlarını görüntülemesini ve güncellemesini sağlamalıdır. |
| FR-22 | Sistem, kütüphane görevlisinin kaybolan veya hasar gören kitapları ilgili durum bilgisiyle işaretlemesini sağlamalıdır. |
| FR-23 | Sistem, yöneticinin toplam kitap sayısı, kayıtlı üye sayısı, ödünç verilen kitaplar ve iade edilen kitaplar hakkında rapor oluşturmasını sağlamalıdır. |
| FR-24 | Sistem, üyeye sunduğu kitap önerilerinde ilgili kitabın neden önerildiğine ilişkin kısa açıklamalar göstermelidir. |
| FR-25 | Sistem, ilgili ay içerisinde en çok ödünç alınan kitapları belirleyerek "Bu Ayın Enleri" başlığı altında listelemelidir. |
| FR-26 | Sistem, üyelerin ilgilendikleri kitap kategorilerini seçmesini ve bu tercihleri kullanıcı hesaplarıyla ilişkilendirmesini sağlamalıdır. |

# FR-01

**Başlık:** Üye Girişi

**ID:** FR-01

**Tanım:** Üyeler sisteme giriş yaparken üye numarası ve şifre bilgilerini girmelidir. Üyeliği bulunmayan kişiler kayıt olma sayfasına yönlendirilmelidir.

**Rasyonellik:** Sistemin güvenli kullanılması ve üyelerin kendilerine ait işlemlere erişebilmesi için kimlik doğrulaması gereklidir.

**Ölçülebilirlik:** Doğru bilgilerle giriş yapıldığında kullanıcı sisteme erişebilmelidir. Hatalı bilgilerde sistem uyarı vermelidir.

**Kaynak:** Gizem Naz Karasu

**Öncelik:** 1

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** Bulunmamaktadır.

---

# FR-02

**Başlık:** Kitap Arama ve Filtreleme

**ID:** FR-02

**Tanım:** Sistem, üyelerin kitapları kitap adına, yazar adına veya kategoriye göre filtreleyerek aramasına olanak sağlamalıdır.

**Rasyonellik:** Üyelerin aradıkları kitaplara daha hızlı ve kolay ulaşabilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Kullanıcı kitap adı, yazar adı veya kategori bilgisiyle arama yaptığında ilgili kitaplar listelenmelidir.

**Kaynak:** Ümmügülsüm Kitapçıoğlu

**Öncelik:** 5

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-01

---

# FR-03

**Başlık:** Kitap Ödünç Alma

**ID:** FR-03

**Tanım:** Sistem, üyelerin seçtikleri kitapları ödünç alma listesine eklemelerini sağlamalı ve kitabın uygunluk durumuna göre işlemi onaylamalıdır.

**Rasyonellik:** Üyelerin kütüphanedeki kitaplardan yararlanabilmesi ve ödünç işlemlerinin takip edilebilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Uygun durumdaki kitaplar için ödünç alma işlemi tamamlanmalı, uygun olmayan kitaplar için kullanıcı bilgilendirilmelidir.

**Kaynak:** Remziye Ersun

**Öncelik:** 2

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-01, FR-11

---

# FR-04

**Başlık:** Kitap İade İşlemi

**ID:** FR-04

**Tanım:** Sistem, üyelerin ödünç aldıkları kitapların iade işlemlerini kaydetmeli ve kitapların iade durumlarını güncellemelidir.

**Rasyonellik:** Kitapların kütüphane stoklarına yeniden kazandırılması ve ödünç işlemlerinin takip edilmesi gereklidir.

**Ölçülebilirlik:** İade edilen her kitap için iade tarihi ve işlem durumu sistemde kaydedilmelidir.

**Kaynak:** Gizem Naz Karasu

**Öncelik:** 3

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-03

---

# FR-05

**Başlık:** Kitap Bekleme Listesi

**ID:** FR-05

**Tanım:** Sistem, ödünçte bulunan kitaplar için üyelerin bekleme sırasına katılmasına olanak sağlamalıdır.

**Rasyonellik:** Kitapları almak isteyen üyelerin sıraya girebilmesi ve kitapların adil şekilde dağıtılması amaçlanmaktadır.

**Ölçülebilirlik:** Bekleme listesine katılan üyenin bilgileri ve sıra numarası sistemde kaydedilmelidir.

**Kaynak:** Ümmügülsüm Kitapçıoğlu

**Öncelik:** 11

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-03, FR-04

---

# FR-06

**Başlık:** Gecikme Cezası Hesaplama

**ID:** FR-06

**Tanım:** Sistem, teslim tarihi geçmiş kitaplar için gecikme gününü ve uygulanacak ceza tutarını otomatik olarak hesaplamalıdır.

**Rasyonellik:** Kitapların zamanında iade edilmesini teşvik etmek ve gecikme cezalarının doğru hesaplanmasını sağlamak amaçlanmaktadır.

**Ölçülebilirlik:** Sistem, gecikme süresini hesaplamalı ve belirlenen günlük ücret üzerinden ceza tutarını oluşturmalıdır.

**Kaynak:** Remziye Ersun

**Öncelik:** 14

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-04

---

# FR-07

**Başlık:** Kitap Öneri Sistemi

**ID:** FR-07

**Tanım:** Sistem, üyelerin ilgi alanlarına, kitap kategorilerine veya geçmiş okuma kayıtlarına göre kişiselleştirilmiş kitap önerileri sunmalıdır.

**Rasyonellik:** Üyelerin ilgi duyabilecekleri kitapları keşfetmelerini kolaylaştırmak amaçlanmaktadır.

**Ölçülebilirlik:** Sistem, kullanıcının ilgi alanları veya okuma geçmişiyle ilişkili kitap önerileri oluşturabilmelidir.

**Kaynak:** Gizem Naz Karasu

**Öncelik:** 16

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-13, FR-26

---

# FR-08

**Başlık:** Yeni Kitap Kaydı

**ID:** FR-08

**Tanım:** Sistem, kütüphane görevlisinin yeni kitapların bilgilerini girerek sisteme kitap kaydı oluşturmasını sağlamalıdır.

**Rasyonellik:** Kütüphaneye kazandırılan yeni kitapların sistemde kayıt altına alınması amaçlanmaktadır.

**Ölçülebilirlik:** Görevli tarafından girilen geçerli kitap bilgileri kaydedildiğinde kitap sistemin kitap listesinde görüntülenmelidir.

**Kaynak:** Ümmügülsüm Kitapçıoğlu

**Öncelik:** 4

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** Bulunmamaktadır.

---

# FR-09

**Başlık:** Üye Bilgilerini Yönetme

**ID:** FR-09

**Tanım:** Sistem, kütüphane görevlilerinin üyelerin kişisel ve üyelik bilgilerini görüntülemesini ve üye kayıtlarını yönetmesini sağlamalıdır.

**Rasyonellik:** Üye bilgilerinin güncel tutulması ve üyelik kayıtlarının düzenli yönetilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Yetkili görevli, kayıtlı üyelerin bilgilerini görüntüleyebilmeli ve gerekli güncelleme işlemlerini gerçekleştirebilmelidir.

**Kaynak:** Remziye Ersun

**Öncelik:** 8

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-10

---

# FR-10

**Başlık:** Kullanıcı Hesaplarını Yönetme

**ID:** FR-10

**Tanım:** Sistem, sistem yöneticisinin kullanıcı hesaplarını oluşturmasını, güncellemesini ve devre dışı bırakmasını sağlamalıdır.

**Rasyonellik:** Kullanıcı yetkilerinin kontrol edilmesi ve hesapların merkezi olarak yönetilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Yönetici yeni hesap oluşturabilmeli, mevcut hesapları güncelleyebilmeli ve devre dışı bırakabilmelidir.

**Kaynak:** Gizem Naz Karasu

**Öncelik:** 6

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-01

---

# FR-11

**Başlık:** Ödünç Alma Limitleri

**ID:** FR-11

**Tanım:** Sistem, üyelerin en fazla 5 kitap ödünç alabilmesini, ödünç alma süresinin 14 gün olmasını ve her kitap için bir kez uzatma hakkı bulunmasını sağlamalıdır.

**Rasyonellik:** Kitapların üyeler arasında dengeli dağıtılması ve ödünç alma sürelerinin kontrol altında tutulması amaçlanmaktadır.

**Ölçülebilirlik:** Sistem, 5 kitap sınırını aşan ödünç alma taleplerini engellemeli, 14 günlük süreyi uygulamalı ve yalnızca bir kez uzatmaya izin vermelidir.

**Kaynak:** Ümmügülsüm Kitapçıoğlu

**Öncelik:** 7

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-03

---

# FR-12

**Başlık:** Rezervasyon Bildirimi

**ID:** FR-12

**Tanım:** Sistem, bekleme sırası gelen üyeye rezervasyonu onaylanan kitabı 3 gün içerisinde teslim alması gerektiğini uygulama içi bildirim aracılığıyla iletmelidir.

**Rasyonellik:** Üyelerin rezervasyon durumlarından haberdar edilmesi ve kitapların zamanında teslim alınması amaçlanmaktadır.

**Ölçülebilirlik:** Üyenin sırası geldiğinde sistem bildirim oluşturmalı ve bildirimde 3 günlük teslim alma süresini belirtmelidir.

**Kaynak:** Remziye Ersun

**Öncelik:** 13

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-05

---

# FR-13

**Başlık:** Ödünç Alma Geçmişi

**ID:** FR-13

**Tanım:** Sistem, üyelerin daha önce ödünç aldıkları kitapları görüntüleyebilecekleri bir ödünç alma geçmişi sunmalıdır.

**Rasyonellik:** Üyelerin geçmişte okudukları kitapları takip edebilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Sistem, üyenin geçmiş ödünç alma kayıtlarını kitap adı ve ödünç alma tarihiyle birlikte listelemelidir.

**Kaynak:** Gizem Naz Karasu

**Öncelik:** 18

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-03

---

# FR-14

**Başlık:** Kitap Puanlama ve Değerlendirme

**ID:** FR-14

**Tanım:** Sistem, üyelerin okudukları kitaplara puan vermesine ve kitaplar hakkında değerlendirme yazmasına olanak sağlamalıdır.

**Rasyonellik:** Üyelerin kitaplar hakkındaki düşüncelerini paylaşabilmesi ve diğer üyelerin kitap seçimlerinde değerlendirmelerden yararlanabilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Üye, bir kitaba belirlenen puan aralığında puan verebilmeli ve yazılı yorumunu sisteme kaydedebilmelidir.

**Kaynak:** Ümmügülsüm Kitapçıoğlu

**Öncelik:** 22

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-03

---

# FR-15

**Başlık:** Favori Kitaplar

**ID:** FR-15

**Tanım:** Sistem, üyelerin beğendikleri kitapları favorilerine ekleyebilecekleri ve daha sonra görüntüleyebilecekleri kişisel bir favori kitaplar listesi oluşturmalıdır.

**Rasyonellik:** Üyelerin ilgilendikleri kitapları kaydedebilmesi ve bu kitaplara kolayca ulaşabilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Üye, seçtiği kitabı favorilerine ekleyebilmeli ve favori kitaplar sayfasında görüntüleyebilmelidir.

**Kaynak:** Remziye Ersun

**Öncelik:** 23

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-02

---

# FR-16

**Başlık:** Kitap Sıralama

**ID:** FR-16

**Tanım:** Sistem, üyelerin kitapları yayın yılına ve alfabetik sıraya göre sıralamasını sağlamalıdır.

**Rasyonellik:** Üyelerin kitap listelerini tercihlerine göre düzenleyebilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Kullanıcı yayın yılına veya alfabetik sıralama seçeneğine tıkladığında kitap listesi seçilen kritere göre sıralanmalıdır.

**Kaynak:** Gizem Naz Karasu

**Öncelik:** 20

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-02

---

# FR-17

**Başlık:** Mevcut Ödünç İşlemlerini Görüntüleme

**ID:** FR-17

**Tanım:** Sistem, üyelerin hâlihazırda ödünç aldıkları kitapları ve bu kitapların son teslim tarihlerini görüntülemesini sağlamalıdır.

**Rasyonellik:** Üyelerin ödünç aldıkları kitapları takip edebilmesi ve iade tarihlerini kaçırmaması amaçlanmaktadır.

**Ölçülebilirlik:** Üye, aktif ödünç işlemlerini kitap adı ve son teslim tarihiyle birlikte görüntüleyebilmelidir.

**Kaynak:** Ümmügülsüm Kitapçıoğlu

**Öncelik:** 9

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-03

---

# FR-18

**Başlık:** Ödünç Süresini Uzatma

**ID:** FR-18

**Tanım:** Sistem, üyelerin ödünç aldıkları kitapların teslim süresi dolmadan ve gerekli uygunluk koşulları sağlandığında ödünç süresini uzatabilmesini sağlamalıdır.

**Rasyonellik:** Üyelerin kitapları okumak için ek süreye ihtiyaç duymaları durumunda süreyi uzatabilmeleri amaçlanmaktadır.

**Ölçülebilirlik:** Sistem, uygunluk koşullarını sağlayan kitaplar için bir kez süre uzatma işlemine izin vermeli ve yeni teslim tarihini güncellemelidir.

**Kaynak:** Remziye Ersun

**Öncelik:** 12

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-11, FR-17

---

# FR-19

**Başlık:** Bekleme Listesini Görüntüleme

**ID:** FR-19

**Tanım:** Sistem, üyelerin bekleme listesinde bulundukları kitapları ve ilgili rezervasyon sıralarını görüntülemesini sağlamalıdır.

**Rasyonellik:** Üyelerin bekledikleri kitapların durumunu ve sıradaki konumlarını takip edebilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Üye, bekleme listesine katıldığı kitapları ve her kitap için mevcut sıra bilgisini görüntüleyebilmelidir.

**Kaynak:** Gizem Naz Karasu

**Öncelik:** 15

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-05

---

# FR-20

**Başlık:** Rezervasyon İptali

**ID:** FR-20

**Tanım:** Sistem, üyelerin bekleme listesinde bulunan kitaplar için oluşturdukları rezervasyonları iptal edebilmelerini sağlamalıdır.

**Rasyonellik:** Üyelerin artık almak istemedikleri kitaplar için bekleme sırasını iptal edebilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Üye rezervasyonu iptal ettiğinde sistem ilgili kaydı güncellemeli ve üyeyi bekleme listesinden çıkarmalıdır.

**Kaynak:** Ümmügülsüm Kitapçıoğlu

**Öncelik:** 17

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-19

---

# FR-21

**Başlık:** Kitap Stok Yönetimi

**ID:** FR-21

**Tanım:** Sistem, kütüphane görevlisinin kitapların mevcut stok miktarlarını görüntülemesini ve güncellemesini sağlamalıdır.

**Rasyonellik:** Kitapların mevcut sayılarının takip edilmesi ve ödünç verme işlemlerinde stok bilgilerinin doğru kullanılabilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Yetkili görevli, kitabın mevcut stok miktarını görüntüleyebilmeli ve yeni stok bilgisi girdiğinde sistem bu bilgiyi güncellemelidir.

**Kaynak:** Remziye Ersun

**Öncelik:** 10

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-08

---

# FR-22

**Başlık:** Kayıp veya Hasarlı Kitap Kaydı

**ID:** FR-22

**Tanım:** Sistem, kütüphane görevlisinin kaybolan veya hasar gören kitapları sistem üzerinde işaretlemesini sağlamalıdır.

**Rasyonellik:** Kitapların fiziksel durumlarının takip edilmesi ve kullanılamayacak durumdaki kitapların ödünç verme işlemlerinde değerlendirme dışı bırakılması amaçlanmaktadır.

**Ölçülebilirlik:** Görevli, ilgili kitabı kayıp veya hasarlı olarak işaretlediğinde sistem kitabın durum bilgisini güncellemelidir.

**Kaynak:** Gizem Naz Karasu

**Öncelik:** 19

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-21

---

# FR-23

**Başlık:** Yönetici Raporlama

**ID:** FR-23

**Tanım:** Sistem, yöneticinin toplam kitap sayısı, kayıtlı üye sayısı, ödünç verilen kitaplar ve iade edilen kitaplar hakkında rapor oluşturmasını sağlamalıdır.

**Rasyonellik:** Kütüphane faaliyetlerinin takip edilmesi ve yöneticinin sistemin genel durumu hakkında bilgi sahibi olabilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Yönetici, belirtilen dört veri türünü içeren raporu sistem üzerinden oluşturabilmeli ve görüntüleyebilmelidir.

**Kaynak:** Ümmügülsüm Kitapçıoğlu

**Öncelik:** 21

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-04, FR-08

---

# FR-24

**Başlık:** Kitap Önerilerinin Açıklanması

**ID:** FR-24

**Tanım:** Sistem, üyeye sunduğu kitap önerilerinde ilgili kitabın neden önerildiğine ilişkin kısa açıklamalar göstermelidir.

**Rasyonellik:** Üyelerin öneri sisteminin çalışma mantığını anlayabilmesi ve önerilen kitapların ilgi alanlarıyla ilişkisini görebilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Sistem, önerilen her kitabın yanında önerilme nedenini belirten kısa bir açıklama sunmalıdır.

**Kaynak:** Remziye Ersun

**Öncelik:** 24

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-07

---

# FR-25

**Başlık:** Ayın En Çok Ödünç Alınan Kitapları

**ID:** FR-25

**Tanım:** Sistem, ilgili ay içerisinde en çok ödünç alınan kitapları belirleyerek bu kitapları "Bu Ayın Enleri" başlığı altında listelemelidir.

**Rasyonellik:** Üyelerin popüler kitapları keşfedebilmesi ve kütüphanede en çok tercih edilen eserler hakkında bilgi sahibi olabilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Sistem, ilgili ayın ödünç alma kayıtlarını inceleyerek kitapları ödünç alınma sayılarına göre azalan şekilde sıralamalıdır.

**Kaynak:** Gizem Naz Karasu

**Öncelik:** 25

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-03, FR-04

---

# FR-26

**Başlık:** İlgi Alanı Kategorileri

**ID:** FR-26

**Tanım:** Sistem, üyelerin ilgilendikleri kitap kategorilerini seçmelerine ve bu tercihleri kullanıcı hesaplarıyla ilişkilendirmelerine olanak sağlamalıdır.

**Rasyonellik:** Üyelerin kişisel okuma tercihlerinin belirlenmesi ve kitap önerilerinin bu tercihlere göre şekillendirilmesi amaçlanmaktadır.

**Ölçülebilirlik:** Üye, mevcut kategoriler arasından bir veya daha fazla kategori seçebilmeli ve seçtiği kategoriler sistemde kaydedilmelidir.

**Kaynak:** Ümmügülsüm Kitapçıoğlu

**Öncelik:** 26

**Tarih:** 08.12.2026

**Bağımlı Olduğu Gereksinimler:** FR-07

### 4.2 Fonksiyonel Olmayan Gereksinimler

| Kod | Gereksinim |
|---|---|
| NFR-01 | Sistem, giriş yapmamış kullanıcıların üyelere özel sayfalara erişmesini engellemelidir. |
| NFR-02 | Sistem, normal çalışma koşullarında kitap isteklerinin en az %60’ını 2 saniye içerisinde tamamlamalıdır. |
| NFR-03 | Aynı kitabın ödünç verilebilir kopya sayısından fazlasını herhangi bir kullanıcıya rezerve etmemelidir. |
| NFR-04 | Kayıt olunurken istenen kişisel bilgilerde eksik, hatalı veya geçersiz sembol kullanımı durumunda sistem ekrana hata mesajı vermelidir. |
| NFR-05 | Sistem giriş yapan üyenin yapmak istediği işlemleri kolay ve hızlı bir şekilde gerçekleştirebilmesini sağlamalıdır. |
| NFR-06 | Sistem, kullanıcıların kişisel bilgilerini yetkisiz erişimlere karşı korumalıdır. |
| NFR-07 | Sistem, kullanıcı parolalarını güvenli bir şekilde saklamalıdır. |
| NFR-08 | Sistem, farklı ekran boyutlarına sahip masaüstü, tablet ve mobil cihazlarda kullanılabilir olmalıdır. |
| NFR-09 | Sistem, aynı anda birden fazla kullanıcının işlem yapmasına olanak sağlamalıdır. |
| NFR-10 | Sistem, beklenmeyen hatalar karşısında kullanıcıya anlaşılır hata mesajları sunmalıdır. |
| NFR-11 | Sistem, verilerin kaybolmasını önlemek amacıyla düzenli yedekleme mekanizmasına sahip olmalıdır. |
| NFR-12 | Sistem, kullanıcı işlemlerini gerçekleştirebilmek için kolay anlaşılır ve tutarlı bir arayüz sunmalıdır. |
| NFR-13 | Sistem, veri bütünlüğünü korumalı ve tutarsız kayıtların oluşmasını engellemelidir. |
| NFR-14 | Sistem, yeni kitap kategorileri ve kullanıcı sayısı arttığında performansını sürdürebilmelidir. |
| NFR-15 | Sistem, öneri motorunun kitap önerilerini kabul edilebilir süre içerisinde oluşturmasını sağlamalıdır. |
| NFR-16 | Sistem, yetkisiz kullanıcıların yönetici ve kütüphane görevlisi işlemlerine erişmesini engellemelidir. |
| NFR-17 | Sistem, tarayıcı üzerinden erişilebilir ve güncel web tarayıcılarıyla uyumlu olmalıdır. |
| NFR-18 | Sistem, veritabanı işlemlerinde hata oluşması durumunda veri kaybını ve tutarsızlığı önlemelidir. |
| NFR-19 | Sistem, kullanıcıların gerçekleştirdiği önemli işlemlerin kayıtlarını tutmalıdır. |
| NFR-20 | Sistem, öneri motorunun çalışma mantığının ve yazılım bileşenlerinin gerektiğinde geliştirilebilir olmasını sağlamalıdır. |

### NFR-01

**ID:** NFR1

**Tag:** Güvenlik

**Gist:** Giriş yapmamış kullanıcıların üyelere özel sayfalara erişimi engellenmelidir.

**Scale:** Yetkisiz erişimi engelleme oranı

**Meter:** Yüzde (%)

**Must:** Sistem yetkisiz erişim girişimlerinin %95'ini engelleyebilmelidir.

**Plan:** Sistem yetkisiz erişim girişimlerinin %98'ini engelleyebilmelidir.

**Wish:** Sistem yetkisiz erişim girişimlerinin %100'ünü engelleyebilmelidir.

---

### NFR-02

**ID:** NFR2

**Tag:** Performans

**Gist:** Kitap istekleri normal çalışma koşullarında hızlı bir şekilde tamamlanmalıdır.

**Scale:** Kitap isteği yanıt süresi

**Meter:** Saniye

**Must:** Sistem kitap isteklerinin en az %60'ını 2 saniye içerisinde tamamlamalıdır.

**Plan:** Sistem kitap isteklerinin en az %80'ini 1,5 saniye içerisinde tamamlamalıdır.

**Wish:** Sistem kitap isteklerinin en az %95'ini 1 saniye içerisinde tamamlamalıdır.

---

### NFR-03

**ID:** NFR3

**Tag:** Veri Bütünlüğü

**Gist:** Aynı kitabın ödünç verilebilir kopya sayısından fazla rezervasyon yapılması engellenmelidir.

**Scale:** Rezervasyon doğruluk oranı

**Meter:** Yüzde (%)

**Must:** Sistem rezervasyon işlemlerinin %95'inde kopya sayısı kontrolünü doğru gerçekleştirmelidir.

**Plan:** Sistem rezervasyon işlemlerinin %98'inde kopya sayısı kontrolünü doğru gerçekleştirmelidir.

**Wish:** Sistem tüm rezervasyon işlemlerinde kopya sayısını %100 doğrulukla kontrol etmelidir.

---

### NFR-04

**ID:** NFR4

**Tag:** Kullanılabilirlik

**Gist:** Kayıt sırasında eksik, hatalı veya geçersiz bilgi girildiğinde kullanıcıya hata mesajı gösterilmelidir.

**Scale:** Hata mesajı gösterme süresi

**Meter:** Saniye

**Must:** Sistem hatalı girişlerin en az %90'ında 3 saniye içerisinde hata mesajı göstermelidir.

**Plan:** Sistem hatalı girişlerin en az %95'inde 2 saniye içerisinde hata mesajı göstermelidir.

**Wish:** Sistem hatalı girişlerin %100'ünde 1 saniye içerisinde hata mesajı göstermelidir.

---

### NFR-05

**ID:** NFR5

**Tag:** Kullanılabilirlik

**Gist:** Üyeler, yapmak istedikleri işlemleri kolay ve hızlı bir şekilde gerçekleştirebilmelidir.

**Scale:** İşlem tamamlama süresi

**Meter:** Saniye

**Must:** Üyeler temel işlemlerin en az %70'ini 30 saniye içerisinde tamamlayabilmelidir.

**Plan:** Üyeler temel işlemlerin en az %85'ini 20 saniye içerisinde tamamlayabilmelidir.

**Wish:** Üyeler temel işlemlerin en az %95'ini 10 saniye içerisinde tamamlayabilmelidir.

---

### NFR-06

**ID:** NFR6

**Tag:** Güvenlik

**Gist:** Kullanıcıların kişisel bilgileri yetkisiz erişimlere karşı korunmalıdır.

**Scale:** Kişisel bilgileri koruma oranı

**Meter:** Yüzde (%)

**Must:** Sistem kişisel verilere yönelik yetkisiz erişim girişimlerinin %95'ini engellemelidir.

**Plan:** Sistem kişisel verilere yönelik yetkisiz erişim girişimlerinin %98'ini engellemelidir.

**Wish:** Sistem kişisel verilere yönelik yetkisiz erişim girişimlerinin %100'ünü engellemelidir.

---

### NFR-07

**ID:** NFR7

**Tag:** Güvenlik

**Gist:** Kullanıcı parolaları güvenli yöntemlerle saklanmalıdır.

**Scale:** Parola güvenliği

**Meter:** Yüzde (%)

**Must:** Sistem kayıtlı parolaların %100'ünü düz metin yerine güvenli özetleme yöntemiyle saklamalıdır.

**Plan:** Sistem parolaların %100'ünü güçlü bir parola özetleme algoritması ve salt kullanarak saklamalıdır.

**Wish:** Sistem parolaların %100'ünü güncel güvenlik standartlarına uygun, yapılandırılabilir parola özetleme yöntemiyle saklamalıdır.

---

### NFR-08

**ID:** NFR8

**Tag:** Uyumluluk

**Gist:** Sistem masaüstü, tablet ve mobil cihazların farklı ekran boyutlarına uyum sağlamalıdır.

**Scale:** Cihaz uyumluluk oranı

**Meter:** Yüzde (%)

**Must:** Sistem desteklenen cihazların en az %80'inde düzgün görüntülenmelidir.

**Plan:** Sistem desteklenen cihazların en az %90'ında düzgün görüntülenmelidir.

**Wish:** Sistem desteklenen cihazların %100'ünde düzgün görüntülenmelidir.

---

### NFR-09

**ID:** NFR9

**Tag:** Performans

**Gist:** Sistem aynı anda birden fazla kullanıcının işlem yapmasına olanak sağlamalıdır.

**Scale:** Eş zamanlı kullanıcı sayısı

**Meter:** Kullanıcı

**Must:** Sistem aynı anda en az 20 kullanıcının işlem yapmasını desteklemelidir.

**Plan:** Sistem aynı anda en az 50 kullanıcının işlem yapmasını desteklemelidir.

**Wish:** Sistem aynı anda en az 100 kullanıcının işlem yapmasını desteklemelidir.

---

### NFR-10

**ID:** NFR10

**Tag:** Kullanılabilirlik

**Gist:** Beklenmeyen hatalar oluştuğunda kullanıcıya anlaşılır hata mesajları sunulmalıdır.

**Scale:** Hata mesajı gösterme süresi

**Meter:** Saniye

**Must:** Sistem beklenmeyen hataların en az %80'inde 3 saniye içerisinde anlaşılır hata mesajı göstermelidir.

**Plan:** Sistem beklenmeyen hataların en az %90'ında 2 saniye içerisinde anlaşılır hata mesajı göstermelidir.

**Wish:** Sistem beklenmeyen hataların %100'ünde 1 saniye içerisinde anlaşılır hata mesajı göstermelidir.

---

### NFR-11

**ID:** NFR11

**Tag:** Güvenilirlik

**Gist:** Sistem verilerin kaybolmasını önlemek amacıyla düzenli yedekleme mekanizmasına sahip olmalıdır.

**Scale:** Yedekleme sıklığı

**Meter:** Saat

**Must:** Sistem veritabanını en az 24 saatte bir yedeklemelidir.

**Plan:** Sistem veritabanını en az 12 saatte bir yedeklemelidir.

**Wish:** Sistem veritabanını en az 6 saatte bir yedeklemelidir.

---

### NFR-12

**ID:** NFR12

**Tag:** Kullanılabilirlik

**Gist:** Sistem, kullanıcıların işlemlerini kolayca gerçekleştirebileceği anlaşılır ve tutarlı bir arayüz sunmalıdır.

**Scale:** Kullanıcı memnuniyet oranı

**Meter:** Yüzde (%)

**Must:** Kullanıcıların en az %70'i arayüzü kolay kullanılabilir olarak değerlendirmelidir.

**Plan:** Kullanıcıların en az %80'i arayüzü kolay kullanılabilir olarak değerlendirmelidir.

**Wish:** Kullanıcıların en az %90'ı arayüzü kolay kullanılabilir olarak değerlendirmelidir.

---

### NFR-13

**ID:** NFR13

**Tag:** Veri Bütünlüğü

**Gist:** Sistem verilerin doğruluğunu korumalı ve tutarsız kayıtların oluşmasını engellemelidir.

**Scale:** Veri bütünlüğü oranı

**Meter:** Yüzde (%)

**Must:** Sistem veri işlemlerinin en az %95'inde veri bütünlüğünü korumalıdır.

**Plan:** Sistem veri işlemlerinin en az %98'inde veri bütünlüğünü korumalıdır.

**Wish:** Sistem tüm veri işlemlerinde %100 veri bütünlüğü sağlamalıdır.

---

### NFR-14

**ID:** NFR14

**Tag:** Ölçeklenebilirlik

**Gist:** Sistem, kitap kategorileri ve kullanıcı sayısı arttığında performansını sürdürebilmelidir.

**Scale:** Desteklenen kullanıcı sayısı

**Meter:** Kullanıcı

**Must:** Sistem en az 100 kullanıcıya kadar performansını sürdürebilmelidir.

**Plan:** Sistem en az 250 kullanıcıya kadar performansını sürdürebilmelidir.

**Wish:** Sistem en az 500 kullanıcıya kadar performansını sürdürebilmelidir.

---

### NFR-15

**ID:** NFR15

**Tag:** Performans

**Gist:** Öneri motoru, kullanıcılara ait kitap önerilerini kabul edilebilir süre içerisinde oluşturmalıdır.

**Scale:** Kitap önerisi oluşturma süresi

**Meter:** Saniye

**Must:** Sistem kitap önerilerinin en az %70'ini 5 saniye içerisinde oluşturmalıdır.

**Plan:** Sistem kitap önerilerinin en az %85'ini 3 saniye içerisinde oluşturmalıdır.

**Wish:** Sistem kitap önerilerinin en az %95'ini 2 saniye içerisinde oluşturmalıdır.

---

### NFR-16

**ID:** NFR16

**Tag:** Güvenlik

**Gist:** Yetkisiz kullanıcıların yönetici ve kütüphane görevlisine ait işlemlere erişmesi engellenmelidir.

**Scale:** Yetkisiz erişimi engelleme oranı

**Meter:** Yüzde (%)

**Must:** Sistem yetkisiz yönetici ve görevli erişim girişimlerinin %95'ini engellemelidir.

**Plan:** Sistem yetkisiz yönetici ve görevli erişim girişimlerinin %98'ini engellemelidir.

**Wish:** Sistem yetkisiz yönetici ve görevli erişim girişimlerinin %100'ünü engellemelidir.

---

### NFR-17

**ID:** NFR17

**Tag:** Uyumluluk

**Gist:** Sistem güncel web tarayıcıları üzerinden erişilebilir ve kullanılabilir olmalıdır.

**Scale:** Tarayıcı uyumluluk oranı

**Meter:** Yüzde (%)

**Must:** Sistem güncel tarayıcıların en az %80'inde sorunsuz çalışmalıdır.

**Plan:** Sistem güncel tarayıcıların en az %90'ında sorunsuz çalışmalıdır.

**Wish:** Sistem güncel tarayıcıların %100'ünde sorunsuz çalışmalıdır.

---

### NFR-18

**ID:** NFR18

**Tag:** Güvenilirlik

**Gist:** Veritabanı işlemlerinde hata oluştuğunda veri kaybı ve tutarsızlık meydana gelmesi önlenmelidir.

**Scale:** Başarısız işlem sonrası veri bütünlüğü

**Meter:** Yüzde (%)

**Must:** Sistem başarısız veritabanı işlemlerinin en az %95'inde veri bütünlüğünü korumalıdır.

**Plan:** Sistem başarısız veritabanı işlemlerinin en az %98'inde veri bütünlüğünü korumalıdır.

**Wish:** Sistem başarısız veritabanı işlemlerinin %100'ünde veri bütünlüğünü korumalıdır.

---

### NFR-19

**ID:** NFR19

**Tag:** İzlenebilirlik

**Gist:** Kullanıcıların gerçekleştirdiği önemli işlemlerin kayıtları sistem tarafından tutulmalıdır.

**Scale:** İşlem kayıt oranı

**Meter:** Yüzde (%)

**Must:** Sistem önemli kullanıcı işlemlerinin en az %90'ını kayıt altına almalıdır.

**Plan:** Sistem önemli kullanıcı işlemlerinin en az %95'ini kayıt altına almalıdır.

**Wish:** Sistem önemli kullanıcı işlemlerinin %100'ünü kayıt altına almalıdır.

---

### NFR-20

**ID:** NFR20

**Tag:** Bakım Yapılabilirlik

**Gist:** Öneri motorunun çalışma mantığı ve yazılım bileşenleri gerektiğinde kolayca geliştirilebilir olmalıdır.

**Scale:** Yeni özellik ekleme süresi

**Meter:** Gün

**Must:** Sistem yeni bir öneri özelliğinin en az 7 gün içerisinde eklenmesine olanak sağlamalıdır.

**Plan:** Sistem yeni bir öneri özelliğinin en az 5 gün içerisinde eklenmesine olanak sağlamalıdır.

**Wish:** Sistem yeni bir öneri özelliğinin en az 3 gün içerisinde eklenmesine olanak sağlamalıdır.

## 5. Risk Tablosu

| Risk | Olasılık | Etki | Önlem |
|---|---|---|---|
| Aynı kitabın mevcut kopya sayısından fazla rezerve edilmesi (Çekirdek Problem) | Orta | Yüksek | Rezervasyon sırasında stok kontrolü yapılmalı ve eş zamanlı işlemler test edilmelidir. |
| Hatalı veya eksik bilgilerin kayıt sırasında kabul edilmesi | Orta | Orta | Zorunlu alan, veri tipi ve giriş doğrulama kontrolleri uygulanmalıdır. |
| Oturum yetkilendirme kontrollerinin hatalı çalışması | Düşük | Yüksek | Giriş, çıkış ve yetki kontrolleri farklı kullanıcı rolleriyle test edilmelidir. |
| Performans testlerinin yetersiz kalması nedeniyle yoğun kullanımda sistemin yavaşlaması | Orta | Orta | Farklı kullanıcı ve istek yükleri altında performans testleri yapılmalıdır. |
| Hatalı giriş denemelerine karşı yeterli güvenlik önlemi bulunmaması | Orta | Yüksek | Belirli sayıda başarısız giriş denemesinden sonra geçici hesap kilitleme uygulanmalı ve giriş denemeleri kontrol edilmelidir. |
| Ödünç geçmişine göre kitap önerilerinin yanlış oluşturulması (Çekirdek Problem) | Orta | Orta | Kitap önerileri oluşturulurken üyelerin ödünç alma geçmişi doğru analiz edilmeli ve öneri algoritması test edilmelidir. |
## 6. Use Case Diyagramı

Aşağıdaki diyagram, üye, kütüphane görevlisi ve sistem yöneticisinin sistemle etkileşimlerini göstermektedir.

![Kütüphane sistemi use case diyagramı](
kutuphane_use_case.png.jpg
)

## 6. Matrisler

## FR-FR Matrisi

| Requirement | FR-01 | FR-02 | FR-03 | FR-04 | FR-05 | FR-06 | FR-07 | FR-08 | FR-09 | FR-10 | FR-11 | FR-12 | FR-13 | FR-14 | FR-15 | FR-16 | FR-17 | FR-18 | FR-19 | FR-20 | FR-21 | FR-22 | FR-23 | FR-24 | FR-25 | FR-26 |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| FR-01 | | | | | | | | | | | | | | | | | | | | | | | | | | |
| FR-02 | | | | | | | | | | | | | | | | | | | | | | | | | | |
| FR-03 | X | | | | | | | | | | | | | | | | | | | | | | | | | |
| FR-04 | X | | | | | | | | | | X | | | | | | | | | | | | | | | |
| FR-05 | | | X | | | | | | | | | | | | | | | | | | | | | | | |
| FR-06 | | | X | X | | | | | | | | | | | | | | | | | | | | | | |
| FR-07 | | | | X | | | | | | | | | | | | | | | | | | | | | | |
| FR-08 | | | | | | | | | | | | | X | | | | | | | | | | | | | X |
| FR-09 | | | | | | | | | | | | | | | | | | | | | | | | | | |
| FR-10 | | | | | | | | | | X | | | | | | | | | | | | | | | | |
| FR-11 | X | | | | | | | | | | | | | | | | | | | | | | | | | |
| FR-12 | | | X | | | | | | | | | | | | | | | | | | | | | | | |
| FR-13 | | | X | | X | | | | | | | | | | | | | | | | | | | | | |
| FR-14 | | | X | | | | | | | | | | | | | | | | | | | | | | | |
| FR-15 | | X | | | | | | | | | | | | | | | | | | | | | | | | |
| FR-16 | | X | | | | | | | | | | | | | | | | | | | | | | | | |
| FR-17 | | | X | | | | | | | | | | | | | | | | | | | | | | | |
| FR-18 | | | | | | | | | | | X | | | | | | X | | | | | | | | | |
| FR-19 | | | | | X | | | | | | | | | | | | | | | | | | | | | |
| FR-20 | | | | | | | | | | | | | | | | | | | | X | | | | | | |
| FR-21 | | | | | | | | X | | | | | | | | | | | | | | | | | | |
| FR-22 | | | | | | | | | | | | | | | | | | | | | X | | | | | |
| FR-23 | | | | | | | | | | | | | | | | | | | | | | | | X | | |
| FR-24 | | | | | | | | | | | | | | | | | | | | | | | | | X | |
| FR-25 | | | | | | | | | | | | | | | | | | | | | | | | | | X |
| FR-26 | | | | | | | X | | | | | | | | | | | | | | | | | | | |

## FR-NFR Matrisi


| Requirement | NFR-01 | NFR-02 | NFR-03 | NFR-04 | NFR-05 | NFR-06 | NFR-07 | NFR-08 | NFR-09 | NFR-10 | NFR-11 | NFR-12 | NFR-13 | NFR-14 | NFR-15 | NFR-16 | NFR-17 | NFR-18 | NFR-19 | NFR-20 |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| FR-01 | X |  |  | X | X | X | X | X |  | X | X | X | X |  |  | X | X | X | X |  |
| FR-02 | X | X |  |  | X |  |  | X |  | X |  | X | X | X |  |  | X | X |  |  |
| FR-03 | X | X | X |  | X |  |  | X | X | X | X | X | X | X |  |  | X | X | X |  |
| FR-04 | X | X |  |  | X |  |  | X | X | X | X | X | X |  |  |  | X | X | X |  |
| FR-05 | X | X | X |  | X |  |  | X | X | X | X | X | X | X |  |  | X | X | X |  |
| FR-06 | X | X |  |  | X |  |  | X |  | X | X | X | X |  |  |  | X | X | X |  |
| FR-07 | X | X |  |  | X | X |  | X |  | X | X | X | X | X | X |  | X | X |  | X |
| FR-08 | X | X |  | X | X |  |  | X | X | X | X | X | X | X |  | X | X | X | X |  |
| FR-09 | X | X |  |  | X | X |  | X | X | X | X | X | X |  |  | X | X | X | X |  |
| FR-10 | X |  |  | X | X | X | X | X | X | X | X | X | X | X |  | X | X | X | X |  |
| FR-11 | X | X | X |  | X |  |  | X |  | X | X | X | X |  |  |  | X | X | X |  |
| FR-12 | X | X | X |  | X |  |  | X | X | X | X | X | X |  |  |  | X | X | X |  |
| FR-13 | X | X |  |  | X | X |  | X |  | X | X | X | X |  |  |  | X | X | X |  |
| FR-14 | X | X |  |  | X | X |  | X | X | X | X | X | X | X |  |  | X | X | X |  |
| FR-15 | X | X |  |  | X |  |  | X |  | X | X | X | X |  |  |  | X | X |  |  |
| FR-16 | X | X |  |  | X |  |  | X |  | X |  | X | X | X |  |  | X |  |  |  |
| FR-17 | X | X |  |  | X |  |  | X |  | X | X | X | X |  |  |  | X | X | X |  |
| FR-18 | X | X |  |  | X |  |  | X | X | X | X | X | X |  |  |  | X | X | X |  |
| FR-19 | X | X | X |  | X |  |  | X | X | X | X | X | X |  |  |  | X | X | X |  |
| FR-20 | X | X |  |  | X |  |  | X | X | X | X | X | X |  |  |  | X | X | X |  |
| FR-21 | X | X |  |  | X |  |  | X | X | X | X | X | X | X |  | X | X | X | X |  |
| FR-22 | X | X |  |  | X |  |  | X | X | X | X | X | X |  |  | X | X | X | X |  |
| FR-23 | X | X |  |  | X | X |  | X | X | X | X | X | X | X |  | X | X | X | X |  |
| FR-24 | X | X |  |  | X |  |  | X |  | X | X | X | X | X | X |  | X | X |  | X |
| FR-25 | X | X |  |  | X |  |  | X |  | X | X | X | X | X | X |  | X | X |  | X |
| FR-26 | X | X |  |  | X | X |  | X |  | X | X | X | X | X | X |  | X | X |  | X |


## WEİGER
| Requirement | Relative Benefit | Relative Penalty | Total Value | Value % | Relative Cost | Cost % | Relative Risk | Risk % | Priority |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| FR-01 | 9 | 2 | 11 | 2,48 | 4 | 2,02 | 3 | 1,97 | 0,62 |
| FR-02 | 8 | 2 | 10 | 2,25 | 3 | 1,52 | 2 | 1,32 | 0,8 |
| FR-03 | 9 | 3 | 12 | 2,7 | 5 | 2,53 | 4 | 2,63 | 0,52 |
| FR-04 | 8 | 2 | 10 | 2,25 | 4 | 2,02 | 3 | 1,97 | 0,56 |
| FR-05 | 7 | 2 | 9 | 2,03 | 4 | 2,02 | 3 | 1,97 | 0,51 |
| FR-06 | 8 | 3 | 11 | 2,48 | 5 | 2,53 | 4 | 2,63 | 0,48 |
| FR-07 | 9 | 2 | 11 | 2,48 | 7 | 3,54 | 6 | 3,95 | 0,33 |
| FR-08 | 7 | 2 | 9 | 2,03 | 4 | 2,02 | 3 | 1,97 | 0,51 |
| FR-09 | 7 | 2 | 9 | 2,03 | 5 | 2,53 | 4 | 2,63 | 0,39 |
| FR-10 | 8 | 3 | 11 | 2,48 | 6 | 3,03 | 5 | 3,29 | 0,39 |
| FR-11 | 9 | 3 | 12 | 2,7 | 5 | 2,53 | 4 | 2,63 | 0,52 |
| FR-12 | 8 | 2 | 10 | 2,25 | 3 | 1,52 | 2 | 1,32 | 0,8 |
| FR-13 | 6 | 1 | 7 | 1,58 | 3 | 1,52 | 2 | 1,32 | 0,56 |
| FR-14 | 6 | 2 | 8 | 1,8 | 4 | 2,02 | 3 | 1,97 | 0,45 |
| FR-15 | 5 | 1 | 6 | 1,35 | 2 | 1,01 | 1 | 0,66 | 0,81 |
| FR-16 | 4 | 1 | 5 | 1,13 | 2 | 1,01 | 1 | 0,66 | 0,68 |
| FR-17 | 7 | 2 | 9 | 2,03 | 3 | 1,52 | 2 | 1,32 | 0,72 |
| FR-18 | 7 | 2 | 9 | 2,03 | 4 | 2,02 | 3 | 1,97 | 0,51 |
| FR-19 | 6 | 2 | 8 | 1,8 | 3 | 1,52 | 2 | 1,32 | 0,64 |
| FR-20 | 5 | 1 | 6 | 1,35 | 2 | 1,01 | 2 | 1,32 | 0,58 |
| FR-21 | 7 | 2 | 9 | 2,03 | 4 | 2,02 | 3 | 1,97 | 0,51 |
| FR-22 | 6 | 2 | 8 | 1,8 | 3 | 1,52 | 3 | 1,97 | 0,52 |
| FR-23 | 7 | 2 | 9 | 2,03 | 6 | 3,03 | 5 | 3,29 | 0,32 |
| FR-24 | 7 | 2 | 9 | 2,03 | 4 | 2,02 | 3 | 1,97 | 0,51 |
| FR-25 | 6 | 2 | 8 | 1,8 | 3 | 1,52 | 2 | 1,32 | 0,64 |
| FR-26 | 6 | 2 | 8 | 1,8 | 3 | 1,52 | 2 | 1,32 | 0,64 |

## VOLERE

| Requirement | Value to Customer (1-10) | % Weight Applied | Value to Business (1-10) | % Weight Applied | Minimise Implementation Cost (1-10) | % Weight Applied | Ease of Implementation (1-10) | % Weight Applied | Priority Rating |
|-------------|-------------------------|------------------|--------------------------|------------------|-------------------------------------|------------------|--------------------------------|------------------|-----------------|
| FR-01 | 10 | 4,0 | 8 | 1,6 | 8 | 0,8 | 9 | 2,7 | 9,1 |
| FR-02 | 9 | 3,6 | 7 | 1,4 | 8 | 0,8 | 9 | 2,7 | 8,5 |
| FR-03 | 9 | 3,6 | 8 | 1,6 | 7 | 0,7 | 8 | 2,4 | 8,3 |
| FR-04 | 9 | 3,6 | 8 | 1,6 | 8 | 0,8 | 8 | 2,4 | 8,4 |
| FR-05 | 7 | 2,8 | 7 | 1,4 | 7 | 0,7 | 7 | 2,1 | 7,0 |
| FR-06 | 8 | 3,2 | 8 | 1,6 | 8 | 0,8 | 8 | 2,4 | 8,0 |
| FR-07 | 8 | 3,2 | 7 | 1,4 | 6 | 0,6 | 6 | 1,8 | 7,0 |
| FR-08 | 8 | 3,2 | 9 | 1,8 | 8 | 0,8 | 8 | 2,4 | 8,2 |
| FR-09 | 7 | 2,8 | 8 | 1,6 | 8 | 0,8 | 8 | 2,4 | 7,6 |
| FR-10 | 8 | 3,2 | 9 | 1,8 | 7 | 0,7 | 7 | 2,1 | 7,8 |
| FR-11 | 9 | 3,6 | 9 | 1,8 | 8 | 0,8 | 8 | 2,4 | 8,6 |
| FR-12 | 8 | 3,2 | 7 | 1,4 | 8 | 0,8 | 7 | 2,1 | 7,5 |
| FR-13 | 7 | 2,8 | 6 | 1,2 | 9 | 0,9 | 9 | 2,7 | 7,6 |
| FR-14 | 6 | 2,4 | 6 | 1,2 | 9 | 0,9 | 9 | 2,7 | 7,2 |
| FR-15 | 6 | 2,4 | 6 | 1,2 | 9 | 0,9 | 9 | 2,7 | 7,2 |
| FR-16 | 6 | 2,4 | 6 | 1,2 | 9 | 0,9 | 9 | 2,7 | 7,2 |
| FR-17 | 9 | 3,6 | 8 | 1,6 | 9 | 0,9 | 9 | 2,7 | 8,8 |
| FR-18 | 8 | 3,2 | 8 | 1,6 | 8 | 0,8 | 8 | 2,4 | 8,0 |
| FR-19 | 7 | 2,8 | 7 | 1,4 | 9 | 0,9 | 9 | 2,7 | 7,8 |
| FR-20 | 6 | 2,4 | 6 | 1,2 | 9 | 0,9 | 9 | 2,7 | 7,2 |
| FR-21 | 8 | 3,2 | 9 | 1,8 | 8 | 0,8 | 8 | 2,4 | 8,2 |
| FR-22 | 7 | 2,8 | 8 | 1,6 | 8 | 0,8 | 8 | 2,4 | 7,6 |
| FR-23 | 7 | 2,8 | 9 | 1,8 | 7 | 0,7 | 7 | 2,1 | 7,4 |
| FR-24 | 7 | 2,8 | 7 | 1,4 | 8 | 0,8 | 8 | 2,4 | 7,4 |
| FR-25 | 6 | 2,4 | 7 | 1,4 | 8 | 0,8 | 8 | 2,4 | 7,0 |
| FR-26 | 7 | 2,8 | 6 | 1,2 | 9 | 0,9 | 9 | 2,7 | 7,6 |
| **Total Weight** | | **40** | | **20** | | **10** | | **30** | **100** |

## Cost Tablosu (En önemli 10 gereksinim ile oluşturuldu.)


|        | NFR-05 | NFR-01 | FR-03 | FR-21 | FR-04 | FR-12 | FR-14 | NFR-06 | FR-01 | FR-15 |
|--------|--------|--------|-------|-------|-------|-------|-------|--------|-------|-------|
| NFR-05 | 1      | 1/7    | 1/6   | 1/5   | 1/5   | 1/5   | 1/4   | 1/3    | 1/2   | 1     |
| NFR-01 | 8      | 1      | 1/5   | 1/7   | 1/7   | 1/8   | 1/5   | 1/6    | 1/3   | 1/2   |
| FR-03  | 7      | 5      | 1     | 1/6   | 1/5   | 1/7   | 1/6   | 1/6    | 1/3   | 1/2   |
| FR-21  | 6      | 7      | 6     | 1     | 1/5   | 8     | 7     | 8      | 1/3   | 4     |
| FR-04  | 6      | 7      | 5     | 5     | 1     | 8     | 7     | 7      | 8     | 1/5   |
| FR-12  | 5      | 8      | 7     | 1/8   | 1/8   | 1     | 8     | 7      | 1     | 1/4   |
| FR-14  | 4      | 5      | 6     | 1/7   | 1/7   | 1/8   | 1     | 6      | 5     | 7     |
| NFR-06 | 3      | 6      | 6     | 1/8   | 1/7   | 1/7   | 1/6   | 1      | 8     | 6     |
| FR-01  | 2      | 3      | 2     | 3     | 1/8   | 1     | 1/5   | 1/8    | 1     | 6     |
| FR-15  | 1      | 3      | 2     | 1/4   | 5     | 4     | 1/7   | 1/6    | 1/6   | 1     |

## Normalize Cost Tablosu (1. Adım)
## En önemli 10 gereksinim ile oluşturuldu.

| Gereksinim | NFR-05 | NFR-01 | FR-03 | FR-21 | FR-04 | FR-12 | FR-14 | NFR-06 | FR-01 | FR-15 |
|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **NFR-05** | 1/43 | 1/316 | 5/1061 | 21/1066 | 28/1019 | 28/3183 | 105/10133 | 8/719 | 3/148 | 20/529 |
| **NFR-01** | 8/43 | 7/316 | 6/1061 | 15/1066 | 20/1019 | 35/6366 | 84/10133 | 4/719 | 1/74 | 10/529 |
| **FR-03** | 7/43 | 35/316 | 30/1061 | 35/2132 | 28/1019 | 20/3183 | 70/10133 | 4/719 | 1/74 | 10/529 |
| **FR-21** | 6/43 | 49/316 | 180/1061 | 105/1066 | 28/1019 | 1120/3183 | 2940/10133 | 192/719 | 1/74 | 80/529 |
| **FR-04** | 6/43 | 49/316 | 150/1061 | 525/1066 | 140/1019 | 1120/3183 | 2940/10133 | 168/719 | 12/37 | 4/529 |
| **FR-12** | 5/43 | 14/79 | 210/1061 | 105/8528 | 35/2038 | 140/3183 | 3360/10133 | 168/719 | 3/74 | 5/529 |
| **FR-14** | 4/43 | 35/316 | 180/1061 | 15/1066 | 20/1019 | 35/6366 | 420/10133 | 144/719 | 15/74 | 140/529 |
| **NFR-06** | 3/43 | 21/158 | 180/1061 | 105/8528 | 20/1019 | 20/3183 | 70/10133 | 24/719 | 12/37 | 120/529 |
| **FR-01** | 2/43 | 21/316 | 60/1061 | 315/1066 | 35/2038 | 140/3183 | 84/10133 | 3/719 | 3/74 | 120/529 |
| **FR-15** | 1/43 | 21/316 | 60/1061 | 105/4264 | 700/1019 | 560/3183 | 60/10133 | 4/719 | 1/148 | 20/529 |

## Normalize Cost Tablosu (2. Adım)


| Gereksinim | NFR-05 | NFR-01 | FR-03 | FR-21 | FR-04 | FR-12 | FR-14 | NFR-06 | FR-01 | FR-15 | Satır ortalaması |
|---|---|---|---|---|---|---|---|---|---|---|---|
| NFR-05 | 0,0233 | 0,0032 | 0,0047 | 0,0197 | 0,0275 | 0,0088 | 0,0104 | 0,0111 | 0,0203 | 0,0378 | 0,0167 |
| NFR-01 | 0,1860 | 0,0222 | 0,0057 | 0,0141 | 0,0196 | 0,0055 | 0,0083 | 0,0056 | 0,0135 | 0,0189 | 0,0299 |
| FR-03 | 0,1628 | 0,1108 | 0,0283 | 0,0164 | 0,0275 | 0,0063 | 0,0069 | 0,0056 | 0,0135 | 0,0189 | 0,0397 |
| FR-21 | 0,1395 | 0,1551 | 0,1697 | 0,0985 | 0,0275 | 0,3519 | 0,2901 | 0,2670 | 0,0135 | 0,1512 | 0,1664 |
| FR-04 | 0,1395 | 0,1551 | 0,1414 | 0,4925 | 0,1374 | 0,3519 | 0,2901 | 0,2337 | 0,3243 | 0,0076 | 0,2273 |
| FR-12 | 0,1163 | 0,1772 | 0,1979 | 0,0123 | 0,0172 | 0,0440 | 0,3316 | 0,2337 | 0,0405 | 0,0095 | 0,1180 |
| FR-14 | 0,0930 | 0,1108 | 0,1697 | 0,0141 | 0,0196 | 0,0055 | 0,0414 | 0,2003 | 0,2027 | 0,2647 | 0,1122 |
| NFR-06 | 0,0698 | 0,1329 | 0,1697 | 0,0123 | 0,0196 | 0,0063 | 0,0069 | 0,0334 | 0,3243 | 0,2268 | 0,1002 |
| FR-01 | 0,0465 | 0,0665 | 0,0566 | 0,2955 | 0,0172 | 0,0440 | 0,0083 | 0,0042 | 0,0405 | 0,2268 | 0,0806 |
| FR-15 | 0,0233 | 0,0665 | 0,0566 | 0,0246 | 0,6869 | 0,1759 | 0,0059 | 0,0056 | 0,0068 | 0,0378 | 0,1090 |
| Sütun toplamı | 43,0000 | 45,1429 | 35,3667 | 10,1524 | 7,2786 | 22,7357 | 24,1262 | 29,9583 | 24,6667 | 26,4500 | 1,0000 |




