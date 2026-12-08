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

**Rasyonellik:** Kullanıcı yetkilerinin kontrol edilmesi ve hesapların merkezi olarak yönetilmesi amaçlanmaktadır

### 4.2 Fonksiyonel Olmayan Gereksinimler

| Kod | Gereksinim |
|---|---|
| NFR-01 | Sistem, giriş yapmamış kullanıcıların üyelere özel sayfalara erişmesini engellemelidir. |
| NFR-02 | Sistem, normal çalışma koşullarında kitap isteklerinin en az %60’ını 2 saniye içerisinde tamamlamalıdır. |
| NFR-03 | Aynı kitabın ödünç verilebilir kopya sayısından fazlasını herhangi bir kullanıcıya rezerve etmemelidir. |
| NFR-04 | Kayıt olunurken istenen kişisel bilgilerde eksik, hatalı veya geçersiz sembol kullanımı durumunda sistem ekrana hata mesajı vermelidir. |
| NFR-05 | Sistem giriş yapan üyenin yapmak istediği işlemleri kolay ve hızlı bir şekilde gerçekleştirebilmesini sağlamalıdır. |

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
	FR-01	FR-02	FR-03	FR-04	FR-05	FR-06	FR-07	FR-08	FR-09	FR-10	FR-11	FR-12	FR-13	FR-14	FR-15	FR-16	FR-17	FR-18	FR-19	FR-20	FR-21	FR-22	FR-23	FR-24	FR-25	FR-26
FR-01																										
FR-02	✖️																									
FR-03	✖️										✖️															
FR-04			✖️																							
FR-05			✖️	✖️																						
FR-06				✖️																						
FR-07													✖️													✖️
FR-08																										
FR-09										✖️																
FR-10	✖️																									
FR-11			✖️																							
FR-12					✖️																					
FR-13			✖️																							
FR-14			✖️																							
FR-15		✖️																								
FR-16		✖️																								
FR-17			✖️																							
FR-18											✖️						✖️									
FR-19					✖️																					
FR-20																			✖️							
FR-21								✖️																		
FR-22																					✖️					
FR-23																								✖️		
FR-24																									✖️	
FR-25																										✖️
FR-26							✖️																			
<img width="2161" height="649" alt="image" src="https://github.com/user-attachments/assets/76c95b64-af97-4908-ac72-91ca094a7c90" />


