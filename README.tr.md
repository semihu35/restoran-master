# Restoran Master

Tek bir restoran, kafe, meyhane ya da ocakbaşı için yazılmış, erişilebilirliği temel alan, açık kaynak ve iki dilli (Türkçe ve İngilizce) bir web yazılımı.

Kurulum sihirbazıyla birkaç dakikada kurulur. Kurulumdan sonra restoranın bir web sitesi, masadaki QR koddan açılan bir menüsü ve personel için bir yönetim paneli olur. İstersen yalnızca QR menü olarak kullanırsın, istersen misafirin QR koddan sipariş verdiği, garsonun, mutfağın ve barın ekranlarının çalıştığı, hesabın bölündüğü ve gün sonu raporunun alındığı eksiksiz bir sistem olarak.

Bu dosya Türkçe kullanım kılavuzudur. İngilizce kılavuz README.md dosyasındadır.

Tasarım ve kodlama: Semih Uzunoğlu

## İçindekiler

1. Restoran Master nedir, ne değildir
2. Öne çıkan özellikler
3. İki kullanım biçimi: siparişli ve sadece QR menü
4. Gereksinimler
5. Kurulum
6. Kurulumdan sonra ilk yapılacaklar
7. Adresler ve giriş
8. Personel, roller ve yetkiler
9. Menü yönetimi
10. QR menü ve masa güvenliği
11. Garson, mutfak ve bar ekranları
12. Adisyon, ödeme, hesap bölme, indirim ve ek ücret
13. Gün sonu raporları
14. Rezervasyon ve bekleme listesi
15. Site içeriği
16. Erişilebilirlik
17. Ayarlar sekmeleri
18. E-posta (SMTP)
19. Zamanlanmış görev (cron)
20. Yedekler, sistem sayfası ve hata kaydı
21. Güncelleme
22. Apache ve Nginx ayarları
23. Güvenlik
24. Sorumluluk ve yasal uyumluluk
25. Klasör yapısı
26. Sık sorulan sorular ve sorun giderme
27. Katkı, lisans ve emeği geçen

## 1. Restoran Master nedir, ne değildir

Restoran Master, bir işletmenin kendi sunucusuna (paylaşımlı barındırma da olur) kurduğu bir PHP yazılımıdır. Her kurulum tek bir işletme içindir. Birden fazla şuben varsa her şube için ayrı bir kurulum yaparsın.

Yazılım masada yenen yemek içindir. Paket servis, gel al ve kapıda ödeme yoktur, bilerek eklenmedi. İnternetten kartla ödeme alınmaz; ödemeler kasada, garsonun yanında alınır ve yazılıma kaydedilir.

Restoran Master bir yazarkasa, ÖKC, e-fatura ya da e-arşiv yazılımı değildir. Yazılımın bastığı hesap fişinin altında "Bilgi fişidir, mali değeri yoktur" yazar. Yasal belgeler işletmenin kendi yazarkasasından ve mali sistemlerinden kesilir. Ayrıntısı "Sorumluluk ve yasal uyumluluk" bölümündedir.

Yazılım yalnızca görme engelliler için değildir. Herkes için yazıldı, ama baştan sona ekran okuyucuyla, klavyeyle ve büyütülmüş yazıyla rahat kullanılacak biçimde tasarlandı.

## 2. Öne çıkan özellikler

- Kurulum sihirbazı: veri tabanı bilgileri, restoranın adı, dil, para birimi, masa sayısı, yönetici hesabı ve isteğe bağlı SMTP. Sihirbaz "Sipariş alınsın mı?" ve "Alkol servisi var mı?" diye sorar, istersen örnek fiyatlı hazır bir menü yükler.
- Hazır içki menüsü: viski, votka, rakı, cin, likör, şarap ve bira gibi içkiler; tek, duble, 35'lik, 50'lik, 70'lik gibi porsiyonlarla. İsimler ve fiyatlar örnektir, hepsi değiştirilebilir.
- İki dil: arayüz Türkçe ve İngilizce. Menüdeki her ürün, kategori ve açıklama iki dilde yazılabilir. Ziyaretçi dili kendisi seçer, her personel paneli kendi dilinde kullanır.
- QR menü: her masanın QR kodu, yazdırılabilir QR kartları, üç masa güvenliği seçeneği.
- Misafirin QR koddan sipariş vermesi, canlı sipariş durumu, garson çağırma ve hesap isteme.
- Garson, mutfak ve bar ekranları: sayfa yenilenmeden güncellenir, sesli uyarı ve ekran okuyucu duyurusu verir, gecikmeleri haber verir.
- Adisyon: masa açma, taşıma, birleştirme, kişi numarası, servis sırası, ikram, indirim, hesabı elle ayarlama, gerekçeli ek ücret, kalem kalem, kişiye göre, eşit ya da tutar olarak hesap bölme.
- Gün sonu raporları: iş günü bitince kendiliğinden ya da elle, değiştirilemez, CSV, JSON ve yazdırılabilir çıktı.
- Rezervasyon: uygun saatleri gösteren iki adımlı form, kapasite, onay, iptal ve hatırlatma e-postaları; bekleme listesi.
- Site: ana sayfa, menü, günün menüsü ve kampanyalar, duyurular, misafir değerlendirmeleri, iletişim sayfası ve formu, yöneticinin eklediği özel sayfalar.
- Erişilebilirlik: sayfa yenilenmeden gezinme, her sayfada tek ve doğru ana başlık, tablosuz listeler, açılır kapanır ürünler, erişilebilirlik ayarları düğmesi.
- Bütün özellikler ayarlardan açılıp kapatılır. Kapalı özellik sitede ve panelde görünmez, sunucu da o özelliğe gelen isteği reddeder.
- Kişiye özel yetkiler: her personele işaret kutularıyla hangi işleri yapabileceği verilir.
- Güvenlik: hazır SQL sorguları, CSRF koruması, oturum sertleştirme, giriş ve istek sınırları, içerik güvenliği politikası, yükleme klasöründe PHP çalışmaz. Ayrıntılı test sonuçları "Güvenlik" bölümündedir.
- Güncelleme: isteyen, ayarlardan GitHub'da yeni sürüm kontrolünü açıp yeni sürüm çıkınca panelde haber alabilir (varsayılan olarak kapalıdır); dosyalar değiştirildikten sonra tek düğmeyle veri tabanı güncellenir, öncesinde kendiliğinden yedek alınır.

## 3. İki kullanım biçimi: siparişli ve sadece QR menü

Kurulumda "Sipariş alınsın mı?" sorusu bu iki biçimden birini seçer. Sonradan Ayarlar, Özellikler sekmesinden değiştirebilirsin.

### Siparişli kullanım

- Garson masayı açar. Misafir masadaki QR kodu okutur, gerekiyorsa garsonun söylediği 4 haneli masa kodunu girer ve sipariş verir. Ayarlarda kapatırsan misafir sipariş veremez, siparişi yalnızca garson girer.
- Sipariş, ürünün türüne göre mutfak ekranına, bar ekranına ya da doğrudan garsona düşer.
- Hazırlanan ürün garson ekranında "servise hazır" olarak görünür.
- Hesap kasada ya da garsonun telefonunda kapatılır. İstenirse bölünür.
- İş günü bitince gün sonu raporu kesilir.

### Sadece QR menü

- Masadaki QR kod yalnızca menüyü açar. Masa kodu sorulmaz, sipariş düğmesi yoktur.
- Mutfak, bar, adisyon, ödeme ve gün sonu ekranları kapanır.
- Garson çağırma ve hesap isteme düğmeleri ayrı ayrı açılabilir. Açıksa garson ekranı çağrıları göstermek için çalışır.
- Siparişi garson defterle ya da işletmenin kendi sistemiyle alır.

Bu kipe geçildiğinde eski bir masa oturumuyla bile sipariş verilemez; sunucu isteği reddeder.

## 4. Gereksinimler

- PHP 8.1 ya da daha yenisi.
- MySQL 5.7 ve üstü, MySQL 8 ya da MariaDB 10.3 ve üstü.
- PHP eklentileri: pdo_mysql, mbstring, openssl, dom. Bunlar çoğu barındırmada zaten açıktır.
- Önerilen eklentiler: gd (menü görselleri için şart, WebP desteğiyle daha iyi), curl (yalnızca GitHub'da yeni sürüm kontrolünü açarsan gerekir), exif.
- Apache (mod_rewrite ve .htaccess desteğiyle) ya da Nginx. Nginx için gereken kurallar "Apache ve Nginx ayarları" bölümünde.
- HTTPS önerilir. Masa oturumu ve personel girişi için çerezler HTTPS'te "Secure" olarak gönderilir.
- yapilandirma ve yukleme klasörlerine yazma izni.

Kurulum sihirbazı ilk ekranda bunları denetler ve eksik olanı söyler.

## 5. Kurulum

1. Veri tabanını hazırla. Barındırma panelinden boş bir MySQL ya da MariaDB veri tabanı ve ona yetkili bir kullanıcı oluştur. Karakter seti olarak utf8mb4 seç.
2. Zip dosyasını aç. İçinden çıkan restoran-master klasörünün içindekileri sitenin kök klasörüne (çoğu barındırmada public_html) ya da bir alt klasöre yükle.
3. yapilandirma ve yukleme klasörlerine yazma izni ver. Çoğu barındırmada izin zaten vardır; yoksa dosya yöneticisinden klasör izinlerini 755 ya da 775 yap.
4. Tarayıcıda sitenin adresine git. Kurulum yapılmamışsa kurulum sihirbazı kendiliğinden açılır. Açılmazsa adresin sonuna kurulum yaz.
5. Sihirbazdaki soruları doldur:
   - Veri tabanı sunucusu (çoğunlukla localhost), port, veri tabanı adı, kullanıcı adı ve parola.
   - Restoranın adı, sitenin tam adresi (sihirbaz kendisi bulur, doğruysa dokunma), isteğe bağlı telefonu, saat dilimi ve para birimi.
   - Sitenin ve panelin dili.
   - Masa sayısı. Masalar sonradan eklenip silinebilir, alanlara (bahçe, teras, salon gibi) ayrılabilir.
   - Sipariş alınsın mı? Hayır dersen site sadece QR menü olarak kurulur.
   - Alkol servisi var mı? Evet dersen hazır içki menüsü de yüklenir.
   - Hazır menü yüklensin mi? Evet dersen örnek yemekler ve içkiler örnek fiyatlarla gelir. Bu fiyatlar yalnızca örnektir; panel, kendi fiyatlarını girene kadar seni uyarır.
   - Yönetici hesabı: ad soyad, kullanıcı adı, isteğe bağlı e-posta ve şifre (en az 10 karakter, iki kez).
   - E-posta (SMTP): "Şimdi ayarla" ya da "Sonra ayarla". Sonra ayarlarsan Ayarlar, E-posta (SMTP) sekmesinden girersin.
6. "Kurulumu başlat" düğmesine bas. Sihirbaz tabloları oluşturur, ayar dosyasını yazar, kendini siler ve kilitler. Kurulum klasörü silinemediyse ekranda söylenir; sihirbaz kilitli kalır ve tekrar çalışmaz, yine de kurulum klasörünü dosya yöneticisinden elle silmen iyi olur. Seçtiğin veri tabanında zaten bir Restoran Master kurulumu varsa sihirbaz kurulumu yapmaz ve boş bir veri tabanı seçmeni ister.
7. Panele gir. Adres, sitenin adresinin sonuna /mekan eklenerek bulunur.

Kurulum klasörü ileride yanlışlıkla yeniden yüklenirse sihirbaz "Kurulum zaten yapılmış" der ve kendini yeniden siler. Var olan kurulumun üzerine kurulum yapılamaz.

## 6. Kurulumdan sonra ilk yapılacaklar

1. Ayarlar, Genel sekmesinden logo, favicon ve banner yükle. Restoranın adını ve mutfak türünü denetle.
2. Ayarlar, Saatler ve kapalı günler sekmesinden çalışma saatlerini ve tatil günlerini gir. Rezervasyon saatleri ve "Şu an açığız" bilgisi buna göre hesaplanır.
3. Ayarlar, İletişim sekmesinden telefon, WhatsApp, e-posta, adres, harita bağlantısı ve sosyal medya adreslerini yaz. Boş bıraktığın alanlar sitede hiç görünmez.
4. Ayarlar, E-posta (SMTP) sekmesinden e-posta bilgilerini gir ve test e-postası gönder.
5. Menü sayfasında fiyatları kendi fiyatlarınla değiştir. Hazır menüden gelen ürünlerin fiyatları örnektir. Hepsini denetledikten sonra panelin en üstündeki uyarıdan "örnek fiyatları onayla" diyebilirsin.
6. Masalar sayfasından masa adlarını ve alanlarını düzenle. QR kodları sayfasından kartları yazdır.
7. Kullanıcılar sayfasından garson, mutfak ve bar personelini ekle, yetkilerini ver.
8. Ayarlar, Özellikler sekmesinden kullanmayacağın özellikleri kapat.
9. Ayarlar, Sistem sekmesindeki zamanlanmış görev komutunu sunucunun cron ayarına ekle. Eklemezsen işler site ziyaret edildikçe yapılır, yine çalışır.

## 7. Adresler ve giriş

- Site: sitenin adresi. Ana sayfa, menü, rezervasyon, değerlendirmeler, iletişim ve özel sayfalar buradadır.
- Panel: sitenin adresinin sonuna /mekan. Gizli ya da uydurma bir yönetim adresi yoktur; adres herkes için aynıdır. Yönetici, garson, mutfak ve bar personeli aynı yerden girer, her biri kendi ekranını görür.
- Masa sayfası: her masanın QR kodu, o masaya özel bir adres açar. Bu adres QR kodları sayfasından yazdırılır.

Panelde, sitede olmayan bir adrese gidilirse panelin kendi "sayfa bulunamadı" ekranı, sitede gidilirse sitenin "sayfa bulunamadı" sayfası açılır. Bu sayfalar boş değildir; sitenin üst ve alt bölümüyle birlikte ana sayfaya, menüye ve rezervasyona dönüş düğmeleri gösterir.

## 8. Personel, roller ve yetkiler

Dört rol vardır: yönetici, garson, mutfak ve bar.

- Yönetici her şeyi yapar. Kullanıcı yönetimi, ayarlar ve sistem sayfası yalnızca yöneticidedir; bu üç yetki hiçbir role verilemez.
- Garsonun varsayılan yetkileri: garson ekranı, sipariş alma, masa açma ve kapatma, iptal, ödeme alma, stok işaretleme ve bahşiş kaydı.
- Mutfak personeli yalnızca mutfak ekranını, bar personeli yalnızca bar ekranını görür.

Her personelin yetkileri tek tek değiştirilebilir. Kullanıcı düzenleme sayfasında "Rolün varsayılan yetkilerini kullan" ya da "Aşağıda işaretlediğim yetkileri kullan" seçilir. İkincisi seçilince yetkiler gruplar halinde işaret kutularıyla listelenir. Her grup bir alan grubu başlığıyla (fieldset ve legend) okunur, tablo kullanılmaz. Gruplar:

- Ekranlar: garson ekranı, mutfak ekranı, bar ekranı.
- Masa ve sipariş: sipariş alma ve adisyonları görme; masa açma, kapatma, taşıma ve birleştirme; kalem ve sipariş iptali (neden yazmak zorunlu); QR kod çıktısı alma.
- Hesap ve ödeme: hesap bölme ve ödeme alma; hesabı elle düşürme ve indirim; kalem ikramı ve kalem indirimi; alınmış ödemeyi iptal etme; bahşiş kaydetme; gün sonu raporları ve kasa kapanışı.
- Menü ve stok: menü, fiyat, toplu zam ve kategori düzenleme; günlük stok ve "bugün yok" işaretleme; günün menüsü ve kampanyalar.
- Misafirler: rezervasyon yönetimi; bekleme listesi; değerlendirme onayı ve yanıtı; iletişim mesajlarını okuma.
- Site içeriği: duyurular; özel sayfalar.
- Raporlar: panel ana sayfasındaki günlük özet; raporları, iptal ve işlem kayıtlarını görme.

Ek ücret eklemek hiçbir zaman garsona verilemez, yalnızca yöneticidedir.

Yetkiler yalnızca menüden gizlenmez; sunucu her istekte yetkiyi yeniden denetler. Kutusu işaretli olmayan bir işi yapmaya çalışan personel "Bu işlem için yetkin yok" mesajı alır. Bir özellik ayarlardan kapalıysa o özelliğe ait yetki kutusu da kalkar.

Her personel Hesabım sayfasından kendi parolasını ve panel dilini değiştirebilir.

### Giriş güvenliği

- Aynı yerden aynı kullanıcı adına 15 dakikada 8 yanlış deneme yapılırsa o kullanıcı adı o yerden 15 dakika kilitlenir. Restorandaki diğer personel girmeye devam edebilir.
- Bir yerden 15 dakikada 30 yanlış deneme yapılırsa o yerden giriş 15 dakika kapanır.
- Bir kullanıcı adına her yerden toplam 15 dakikada 50 yanlış deneme yapılırsa o kullanıcı adı 15 dakika kilitlenir.
- Var olan ve olmayan kullanıcı adları için aynı hata mesajı verilir.

## 9. Menü yönetimi

### Kategoriler

Her kategorinin Türkçe ve İngilizce adı ve açıklaması, sırası, görseli, istersen servis saatleri (örneğin kahvaltı 08:00 ile 12:00 arası) ve hedefi vardır. Hedef, o kategorideki siparişlerin nereye düşeceğini söyler: mutfak, bar ya da doğrudan garson. Bar ekranı kapalıysa bar ürünleri doğrudan garsona düşer.

Servis saati dışındaki kategori menüde görünmeye devam eder, "Şu an servis dışı" yazar ve o kategoriden sipariş verilemez.

### Ürünler

- Türkçe ve İngilizce ad ve açıklama.
- Bir ya da daha fazla porsiyon: tek porsiyonlu üründe porsiyon adı yazmana gerek yoktur. İçkilerde tek, duble, 35'lik, 50'lik, 70'lik gibi porsiyonlar kullanılır.
- Seçenek grupları: "Pişme derecesi" gibi tek seçimli, "Ekstralar" gibi çok seçimli ya da "Çıkarılacak malzeme" gibi gruplar. Her grubun en az ve en çok kaç seçim yapılacağı ve her seçeneğin ek fiyatı ayarlanır.
- 14 alerjen (gluten, kabuklular, yumurta, balık, yer fıstığı, soya, süt, sert kabuklu yemişler, kereviz, hardal, susam, sülfitler, acı bakla, yumuşakçalar) ve diyet işaretleri (vejetaryen, vegan, glutensiz, acı gibi).
- Görsel ve görselin Türkçe ve İngilizce açıklaması (alternatif metin). Görsel yalnızca süs ise "süs görseli" işaretlenir, ekran okuyucu onu atlar.
- "Bugün yok" işareti ve günlük adet stoğu. Stok bitince ürün kendiliğinden "bugün yok" olur.
- Fiyat güncelleme tarihi: istersen menüde "Fiyat güncelleme: 3 Aralık" gibi gösterilir. Her fiyat değişikliği fiyat geçmişine yazılır.

Menüde her ürün daraltılmış olarak listelenir. Ekran okuyucu ürünü "Chivas Regal 12, daraltılmış" gibi okur. Genişletince açıklama, alerjenler, porsiyonlar ve fiyatlar, sipariş açıksa seçenekler ve "Sepete ekle" düğmesi gelir. Tek porsiyonlu ürünün fiyatı daraltılmışken de okunur. Tüm ürünleri genişletme ve daraltma düğmeleri vardır.

### Menüde kategori geçişi

Menünün başında "Kategoriler" başlığı altında her kategori bir bağlantı olarak listelenir. Ekran okuyucu her bağlantıyı kategorideki ürün sayısıyla okur, örneğin "Mezeler, 8 ürün". Bağlantıya dokununca sayfa o kategoriye kayar ve odak kategorinin başlığına gider; ekran okuyucu kategorinin adını okur ve okumaya oradan devam eder. Her kategorinin sonunda "Kategorilere dön" bağlantısı vardır.

Bu davranış sayfa yenilenmeden gezinmeyle birlikte de denendi: başka bir sayfadan menüye geçildikten sonra da kategori bağlantıları çalışır. Bazı restoran sitelerinde kategoriye dokununca sayfa kaysa bile ekran okuyucunun odağı yerinde kalır ve içerik okunmaz. Restoran Master'da odak açıkça kategori başlığına taşınır, bu sorun yaşanmaz.

### Diyet ve alerjen filtresi

Menünün başındaki filtreyle misafir "vegan", "glutensiz" gibi işaretleri ya da "süt içermesin" gibi alerjenleri seçer. Süzme sunucuda yapılır, JavaScript kapalıyken de çalışır. Filtreye uyan ürünü olmayan kategori listeden ve kategori bağlantılarından kalkar; boşa giden bir bağlantı kalmaz.

### Görseller

- Ürün ve kategori görselleri JPEG, PNG ya da WebP olabilir, en fazla 8 megabayt.
- Yüklenen her menü görseli yeniden kodlanır: içine gizlenmiş kod ve telefonların eklediği konum bilgisi (EXIF) silinir, büyük görseller küçültülür. Bunun için sunucuda GD eklentisi gerekir; yoksa menüye görsel yüklenemez.
- Dosya adı yazılım tarafından rastgele verilir.
- Logo, favicon ve banner için sınır 2 megabayttır. Bunlar büyükse küçültülür; küçükse olduğu gibi, resim uzantısıyla kaydedilir.
- Ziyaretçinin erişilebilirlik ayarlarındaki "Sade görünüm: resimleri gizle" seçeneği görselleri gizler.

### Toplu zam

Toplu zam sayfasından bir kategoriye ya da bütün menüye yüzde ya da tutar olarak zam yapılır. İndirim için miktarın başına eksi konur (örneğin -10). Fiyatlar istersen en yakın 1, 5 ya da 10 liraya yuvarlanır. İstersen ücretli seçeneklere (ekstra peynir gibi) de uygulanır.

- "Önizle" dersen hangi fiyatın neye dönüşeceği listelenir, henüz hiçbir şey değişmez.
- Zam hemen ya da ileri bir tarih ve saatte uygulanır. İleri tarihli zam, o an gelince uygulama anındaki fiyatlar üzerinden hesaplanır. Bekleyen bir zam iptal edilebilir.
- Her fiyat değişikliği (elle, toplu zam ya da içe aktarma) kimin yaptığıyla fiyat geçmişine yazılır.

### İçe ve dışa aktarma

- Dosya en fazla 2 megabayt olabilir.
- Menü CSV ve JSON olarak dışa aktarılır. CSV, Excel'de açılırken formül çalıştırılmasın diye "=", "+", "-" ya da "@" ile başlayan metinlerin başına kesme işareti konur (düz sayılar hariç).
- İçe aktarmada aynı biçimler kullanılır. Aynı adlı ürün güncellenir, yeni ürün eklenir.
- Fiyat kuralı: her fiyat sıfır ya da daha büyük bir sayı olmalı (örneğin 150 ya da 150,50). Dosyada tek bir geçersiz fiyat bile varsa dosyanın tamamı reddedilir, hangi ürün olduğu söylenir ve menüye hiçbir şey alınmaz. Yarım kalmış bir içe aktarma olmaz.
- Sunucunun post_max_size ve upload_max_filesize sınırları dosyadan küçükse yazılım bu durumda dosyanın büyük olduğunu açıkça söyler.

### Günün menüsü ve kampanyalar

Günün menüsü ve kampanyalar sayfasından "Günün menüsü" ya da bir kampanya eklenir. Türkçe ve İngilizce başlık ve metin, başlangıç ve bitiş tarihi, haftanın hangi günlerinde gösterileceği (boşsa her gün), sırası ve yayında olup olmadığı ayarlanır. Geçerli olanlar ana sayfada görünür.

## 10. QR menü ve masa güvenliği

### Masa ve QR kodu

Her masanın kalıcı bir kodu ve QR kodu vardır. QR kodları sayfasından bütün masaların ya da tek bir masanın kodu yazdırılır. QR kodu yazılımın kendisi çizer, dış bir servise gitmez.

Bir masanın kodu yenilenirse eski QR kartı çalışmaz olur.

### Garsonun açmadığı masa

Siparişli kullanımda garson masayı açmadan misafir QR kodu okutursa yalnızca menüyü görür. Sipariş verilemez. Garson çağırma da kapalıdır; istersen Ayarlar, Sipariş ve QR sekmesinden "garsonun açmadığı masadan da garson çağrılabilsin" seçeneğini açarsın, bu durumda bir masadan 5 dakikada en fazla bir çağrı yapılabilir.

### Üç masa güvenliği kipi

Ayarlar, Sipariş ve QR sekmesindeki "Masa güvenliği" seçeneği, evden ya da başka bir masadan sipariş verilmesini önlemek içindir.

- PIN yok: garsonun açtığı masada sabit QR kodu okutan herkes sipariş verebilir. En kolay ama en zayıf kiptir. QR kartın fotoğrafını çeken biri o masa açıkken evden sipariş verebilir. Garson onayı açıksa bu siparişler mutfağa gitmeden önce garsona düşer.
- Sabit QR ve 4 haneli masa kodu (önerilen ve varsayılan): masa açılınca 4 haneli bir kod üretilir, garson bu kodu misafire söyler ya da masaya bırakır. Misafir QR kodu okutup bu kodu girer. Hesap kapanınca kod geçersiz olur; masa yeniden açılınca yeni kod üretilir. Yanlış kod denemeleri sınırlıdır: bir telefondan 10 dakikada 5, bir yerden 15, bir masaya 20 yanlış deneme yapılınca o masa için kod girişi kısa süre kapanır ve misafirden garsona haber vermesi istenir.
- Oturuma özel QR fişi: masa açılınca garson o oturuma özel bir QR kodu içeren küçük bir fiş yazdırır. Misafir fişteki kodu okutur, kod sormaz. Fiş bütün oturum boyunca geçerlidir ve hesap kapanınca çalışmaz olur. En güvenli kiptir, yazıcı gerektirir.

### Garson onayı

"QR siparişlerinde garson onayı" seçeneği:

- Her telefondan gelen ilk sipariş garson onayından sonra mutfağa gider (önerilen).
- Bütün QR siparişleri garson onayından sonra mutfağa gider.
- Onay beklenmez, siparişler doğrudan mutfağa gider.

### Misafirin telefonundaki masa oturumu

Misafir masaya bağlandıktan sonra telefonunda bir masa oturumu açılır. Oturum en fazla ayarlarda seçilen süre kadar (varsayılan 4 saat) ya da hesap kapanana kadar geçerlidir. Hesap kapanıp masa yeniden açılınca eski telefonlardaki oturumlar geçersiz olur.

### Sepet ve sipariş

- Misafir ürünü genişletir, porsiyonu ve seçenekleri seçer, adedi yazar, isterse not ekler ("soğansız" gibi) ve sepete ekler. Her eklemeden sonra "Sepete eklendi: 2 x Adana kebap. Sepette 3 ürün var." gibi bir mesaj okunur.
- Sepet sayfasında adetler değiştirilir, ürün çıkarılır, siparişe genel not yazılır ve "Siparişi gönder" denir.
- Fiyatlar her zaman sunucudan alınır. Tarayıcıdan gönderilen bir fiyat ya da başka ürünün porsiyonu kabul edilmez.
- Siparişlerim sayfasında siparişin durumu canlı olarak güncellenir: onay bekliyor, hazırlanıyor, hazır, servis edildi. Durum değişince ekran okuyucu duyurur.
- Sipariş yağdırmaya karşı sınır vardır: bir masa oturumundan 10 dakikada 8, bir yerden 20 sipariş.
- "Çalışma saatleri dışında QR siparişi alma" seçeneği açıksa kapalıyken sipariş verilemez.

### Garson çağırma ve hesap isteme

Masa sayfasında ve menüde, en üstte "Garson çağır" ve "Hesabı iste" düğmeleri bulunur. Çağrı garson ekranına düşer, sesli uyarı ve ekran okuyucu duyurusu verir. İkisi de ayarlardan ayrı ayrı kapatılabilir.

### Wi-Fi bilgisi

Ayarlarda Wi-Fi ağ adı yazılırsa masa sayfasında gösterilir; boşsa hiç görünmez. Parola isteğe bağlıdır.

## 11. Garson, mutfak ve bar ekranları

Üç ekran da sayfa yenilenmeden, ayarlarda seçilen aralıkla (5, 10 ya da 15 saniye, varsayılan 10) güncellenir. Değişiklik yoksa sunucu boş yanıt döner, gereksiz yük oluşmaz. Bağlantı koparsa yoklama aralığı kendiliğinden uzar, bağlantı gelince düzelir.

### Ortak özellikler

- Yeni sipariş listenin sonuna, daraltılmış olarak eklenir. Liste yerinde kalır, odağın bulunduğu yer kaybolmaz.
- Yeni sipariş ya da çağrı gelince kısa bir ses çalar ve ekran okuyucu "Masa 5, 3 kalem" gibi duyurur. Ses ekranın üstündeki düğmeyle kapatılabilir.
- Ekranı açık tutma: tablet ve telefonlarda ekranın kararmaması için ekran kilidi engellenebilir (tarayıcı destekliyorsa).
- Gecikme uyarısı: mutfakta ve barda ayarlarda belirlenen süreden (varsayılan mutfak 20, bar 10 dakika) uzun bekleyen kalem işaretlenir ve duyurulur.
- Panel, telefona uygulama olarak eklenebilir (PWA).

### Garson ekranı

- Bekleyen çağrılar ve hesap istekleri. Garson çağrıyı ilgilendikten sonra kapatır.
- Onay bekleyen QR siparişleri: onayla ya da reddet (neden yazılarak).
- Servise hazır kalemler: "servis edildi" diye işaretlenir.
- Bar ekranı kapalıysa bar ürünleri ve "doğrudan garson" hedefli ürünler buraya düşer.

### Mutfak ve bar ekranları

- Kendi hedefindeki kalemler sipariş sırasıyla listelenir. Her sipariş masa adı, saati ve notlarıyla okunur.
- Kalem "hazırlanıyor" ve "hazır" diye işaretlenir. Hazır olan kalem garson ekranına düşer.
- 80 milimetrelik termal yazıcıya mutfak fişi basılabilir.

### Servis sırası

Servis sırası açıksa ürünler başlangıç, ana yemek ve tatlı gibi sıralara ayrılır. Ana yemek ve tatlı, garson "başlat" deyince mutfağa düşer. Böylece tatlı ana yemekle birlikte hazırlanmaz.

## 12. Adisyon, ödeme, hesap bölme, indirim ve ek ücret

### Adisyon

Masa açılınca bir adisyon açılır. Masanın bütün siparişleri o adisyona yazılır. Her siparişte ürünün adı ve fiyatı o anki haliyle saklanır; menüde fiyat sonradan değişse de adisyon değişmez.

Masa sayfasında:

- Masa açma (kişi sayısıyla), kapatma, başka masaya taşıma ve iki masayı birleştirme.
- Garsonun sipariş girmesi: ürün, porsiyon, seçenekler, adet, not ve kişi numarası.
- Kişi numarası: kalemlere "1. kişi", "2. kişi" gibi numara verilir, hesap kişiye göre bölünebilir.
- Kalem iptali (neden yazmak zorunlu), ikram ve kalem indirimi.
- Hesap özeti: ara toplam, indirimler, ek ücretler, ödenen, kalan.

### Ödeme ve hesap bölme

- Tamamını öde.
- Tutar olarak öde: örneğin 500 lira nakit, kalanı kart.
- Eşit böl: kalan tutar kişi sayısına eşit bölünür.
- Kalem kalem öde: misafir yalnızca kendi kalemlerini öder. Kalemin bir kısmı da ödenebilir (örneğin 3 biradan 1'i).
- Kişiye göre öde: kişi numarası verilen kalemler o kişinin hesabı olarak ödenir.

Kurallar:

- Ödenmiş kalemler kilitlenir. Sonradan eklenen kalemler ödenmemiş kısma gider.
- Tutara göre ödeme alındıktan sonra kalem kalem bölme kapanır, çünkü hangi kalemin ödendiği artık belli değildir. Eşit bölme ve tutar ödemesi devam eder.
- Toplamdan fazla ödeme alınamaz. Aynı anda iki cihazdan "tamamını öde" denirse yalnızca biri yazılır.
- Kalan tutar sıfır olmadan hesap kapatılamaz.
- Alınmış ödeme, yetkisi olan personel tarafından neden yazılarak iptal edilebilir. İptal kayıtlarda kalır, silinmez.

### İndirim

- Yüzde ya da tutar olarak, neden yazılarak.
- İlk ödemeden önce yapılan indirim bütün hesaba oransal dağıtılır.
- İlk ödemeden sonra indirim yalnızca kalan bakiyeye uygulanır ("kalan bakiyeye indirim"). Böylece ödenmiş kısımlar değişmez.
- Hesaptan büyük ya da yüzde 100'den fazla indirim yapılamaz.

### Hesabı elle ayarla

Tanıdık bir misafir geldi, 10.000 liralık hesabı 8.000 lira yapmak istiyorsun. "Hesabı elle ayarla" ile yeni toplamı yazarsın. Fark kendiliğinden indirim (toplam düşürüldüyse) ya da ek ücret (toplam artırıldıysa) olarak kaydedilir. Neden yazmak zorunludur. Toplam, ödenmiş tutarın altına indirilemez. Varsayılan olarak yalnızca yönetici yapabilir; istersen bir personele "hesabı elle düşürme ve indirim" yetkisini verirsin. Toplamı artırmak ek ücret sayılır ve yalnızca yöneticide kalır.

### Ek ücret

Yalnızca yönetici ekleyebilir ve neden yazmak zorunludur. Yazılım hiçbir zaman kendiliğinden servis ücreti eklemez. Türkiye'de menüde yazmayan servis ücreti, kuver ve benzeri ücretlerin alınması mevzuata aykırıdır; ek ücret özelliği yalnızca misafirle konuşulmuş özel durumlar için düşünülmüştür.

### Bahşiş

Bahşiş, hesaba eklenmeden ayrıca kaydedilir: tutar, ödeme şekli ve hangi garsona ait olduğu. Raporlarda ayrı görünür. Gün sonu raporuna girmiş bir bahşiş geri alınamaz.

### Hesap fişi

Masa ya da kişi için hesap fişi yazdırılabilir. Fişte işletmenin adı, masa, kalemler, indirimler, ödenenler ve kalan yazar. Fişin altında her zaman "Bilgi fişidir, mali değeri yoktur" yazar. Ayarlardan fişin altına kendi yazını ekleyebilirsin.

### Kayıtlar

Her iptal, indirim, ikram, ek ücret, ödeme iptali, masa taşıma ve birleştirme, kim tarafından ve ne zaman yapıldığıyla kayda geçer. Bu kayıtlar panelden silinemez.

## 13. Gün sonu raporları

Gün sonu raporu yalnızca siparişli kullanımda ve özellik açıksa vardır.

- İş günü bitiş saati ayarlanır (varsayılan 05:00). Gece yarısından sonra da açık olan bir işletmede saat 02:00'deki satış bir önceki iş gününe yazılır.
- İş günü bitince rapor kendiliğinden kesilir. İstersen gün içinde "Günü şimdi kapat" diyerek elle de kesebilirsin; o an sayılan kasadaki nakdi de yazabilirsin.
- Raporlar değiştirilemez. Kapanmış bir günün hesabı yeniden açılamaz, o güne ait bahşiş geri alınamaz. Kapanmış güne ait bir ödeme sonradan iptal edilirse, iptal bir sonraki raporda "Sonradan yapılan değişiklikler" başlığı altında gösterilir.
- Aynı anda iki kişi günü kapatmaya çalışırsa yalnızca bir rapor oluşur; ikincisine "Bu iş günü zaten kapatılmış" denir.
- Otomatik kesilen bir rapora nakit sayımı sonradan bir kez girilebilir; ikinci kez değiştirilemez.
- Raporda: dönem, kapanan hesap ve kişi sayısı, ortalama masa süresi, brüt satış, ikram, indirim, ek ücret, net satış, iptal edilen kalemler, ödeme şekillerine göre tahsilat, kasada olması gereken nakit, sayılan nakit ve fark, sonradan yapılan değişiklikler, personele göre ve masalara göre satış, bahşişler (hesaplara eklenmez), kapanışta açık olan masalar ve mutfakta ortalama hazırlama süresi.
- Raporlar 60 gün saklanır. Ayarlardan 30, 60, 90, 180 ya da 365 gün seçilebilir. Süresi geçen raporlar kendiliğinden silinir.
- Her rapor CSV, JSON ya da yazdırılabilir sayfa olarak indirilir. Yazdırılabilir sayfa tarayıcının "PDF olarak kaydet" seçeneğiyle PDF'e çevrilir.
- İstersen rapor kesilince bildirim adresine e-postayla gönderilir.

Her raporun ve her indirilen dosyanın başında, panel dili ne olursa olsun Türkçe ve İngilizce olarak şu açıklama yer alır:

"Bu rapor yalnızca bu yazılım üzerinden alınan siparişler esas alınarak oluşturulmuştur. Yazılım dışında alınan siparişleri içermez. Resmî belge, Z raporu veya mali belge yerine geçmez."

Bunun nedeni şudur: her misafir yazılımı kullanmak zorunda değildir. Telefon kullanmayan bir grup geldiğinde garson siparişi defterle alabilir. Bu siparişler rapora girmez. Yasal gün sonu raporu (Z raporu) işletmenin yazarkasasından alınır.

## 14. Rezervasyon ve bekleme listesi

### Rezervasyon formu

Form iki adımlıdır ve JavaScript olmadan da çalışır:

1. Misafir günü ve kişi sayısını seçer.
2. O gün için yalnızca uygun saatler listelenir. Misafir saati, istediği alanı (bahçe, salon gibi), adını, telefonunu, isterse e-postasını, mama sandalyesi sayısını, tekerlekli sandalye ile geleceğini ve notunu yazar, kişisel verilerin işlenmesine onay verip gönderir.

Uygun saatler; çalışma saatlerine, kapalı günlere, aynı anda ağırlanabilecek kişi sayısına (kapasite), bir rezervasyonun masayı tuttuğu süreye, kapanıştan önceki son rezervasyon süresine ve bugün için en az kaç dakika önceden rezervasyon yapılacağına göre hesaplanır. Geçmiş bir gün, en fazla gün sınırının ötesi (varsayılan 60 gün), geçersiz bir saat ya da sınırın dışında kişi sayısı kabul edilmez.

Bir yerden saatte en fazla 5 rezervasyon isteği gönderilebilir. Formda robotları yakalamak için görünmez bir tuzak alanı vardır.

### Onay ve e-postalar

- "Rezervasyonları ben onaylayayım" açıksa gelen rezervasyon "bekliyor" durumunda kalır, panelden onaylanır ya da reddedilir. Kapalıysa uygun saatler kendiliğinden onaylanır.
- Misafir e-posta yazdıysa rezervasyon alındı, onaylandı, reddedildi ve iptal edildi e-postaları gider. Onay e-postasında iptal bağlantısı bulunur.
- İptal bağlantısı ayarlarda belirlenen saatten (örneğin 2 saat) öncesine kadar çalışır.
- Bir gün önce hatırlatma e-postası gönderilebilir.
- Yeni rezervasyon geldiğinde bildirim adresine e-posta gider.

### Panelde rezervasyonlar

Gün gün listelenir. Telefonla gelen rezervasyon panelden eklenir; panelden eklenen rezervasyon doğrudan onaylıdır ve saat sınırlarına takılmaz. Rezervasyona masa atanabilir, durumu değiştirilebilir (geldi, gelmedi, iptal), geçmişi görülebilir.

### Bekleme listesi

Rezervasyonsuz gelen misafirler için: ad, kişi sayısı, isteğe bağlı telefon ve not ("teras istiyor" gibi) yazılır. Listede herkesin sıraya ne zaman girdiği görünür. Sırası gelen misafir için "Oturt" denir; boş bir masa seçilirse masa da o anda açılır. Masa açma yetkisi yoksa masa seçmeden "oturdu" işaretlenir. Vazgeçen misafir listeden çıkarılır.

## 15. Site içeriği

### Ana sayfa

Restoranın adı, karşılama yazısı, bugünkü çalışma saatleri ve "Şu an açığız" bilgisi, geçerli kampanyalar, duyurular ve menüye, rezervasyona ve iletişime giden düğmeler.

### Hakkımızda

Ayarlar, Yazılar sekmesindeki hakkımızda metni yazılırsa Hakkımızda sayfası ve menü bağlantısı görünür; boşsa ikisi de görünmez. Metin düz yazı, Markdown ya da HTML olabilir.

### Duyurular

Duyurular sayfasında listelenir. Her duyurunun Türkçe ve İngilizce başlığı ve metni, isteğe bağlı son günü vardır; son gün geçince yayından kalkar. İstenirse bir duyuru siteye girişte açılır pencere olarak gösterilir. Pencere klavyeyle ve ekran okuyucuyla kapatılabilir, odak pencerenin içinde kalır, kapanınca odak eski yerine döner. Aynı duyuru bir ziyaretçiye bir kez gösterilir.

### Özel sayfalar

Yalnızca yönetici (ya da "özel sayfalar" yetkisi verilen personel) ekler. Örneğin "Etkinliklerimiz", "Canlı müzik", "Hikâyemiz".

- Türkçe ve İngilizce başlık ve içerik.
- Biçim: düz metin, Markdown ya da HTML. Kod blokları desteklenir.
- HTML temizlenir: script, iframe, form, style, olay öznitelikleri (onclick gibi) ve javascript ya da data ile başlayan adresler silinir. İzin verilen etiketler başlık, paragraf, liste, bağlantı, resim, alıntı, kod, tablo (yalnızca gerçekten tablo gereken içerik için) ve benzeri biçim etiketleridir.
- Sayfa, site menüsüne eklenip eklenmeyeceği seçilerek yayınlanır. Adresi sayfa/sayfa-adi biçimindedir.

### Değerlendirmeler

Misafir adını, 1 ile 5 arasında puanını ve yorumunu yazar. Yorum yönetici onaylayınca yayınlanır. Yönetici yoruma yanıt yazabilir. Bir yerden günde en fazla 3 değerlendirme gönderilebilir, formda tuzak alanı vardır.

### İletişim

İletişim sayfasında telefon, WhatsApp, e-posta, adres, harita ve sosyal medya bilgileri, çalışma saatleri ve iletişim formu bulunur. Ayarlarda boş bırakılan her alan sayfada hiç görünmez. Formdan gelen mesajlar panelde okunur, istenirse bildirim adresine e-postayla gönderilir.

### Arama motorları

Sitede site haritası (sitemap.xml) ve robots.txt kendiliğinden oluşturulur. Ana sayfada ve menüde schema.org verisi (restoran bilgileri, çalışma saatleri, menü) bulunur. Her sayfanın kendi başlığı ve açıklaması vardır. Panel, arama motorlarına kapalıdır.

## 16. Erişilebilirlik

Restoran Master'ın her ekranı ekran okuyucuyla (NVDA, JAWS, TalkBack, VoiceOver) ve yalnızca klavyeyle kullanılacak biçimde yazıldı.

- Sayfa yenilenmeden gezinme: her zaman açıktır, ayarlardan kapatılmaz. Bir bağlantıya ya da menü düğmesine basınca yalnızca içerik değişir. Değişim sırasında "Sayfa yükleniyor" duyurulur, yeni sayfa gelince odak ana başlığa (h1) gider ve sayfanın adı okunur. Tarayıcının geri ve ileri düğmeleri çalışır. Sayfa içi bağlantılar (kategori bağlantıları, içindekiler gibi) bu sistemden etkilenmez ve her zaman doğru yere gider.
- Her sayfada tek bir ana başlık ve düzgün sıralı alt başlıklar vardır.
- Listeler tablo yerine başlık ve liste olarak verilir. Tablo yalnızca özel sayfalarda, içerik gerçekten tablo gerektiriyorsa kullanılabilir.
- Ürünler açılır kapanır (details ve summary) öğeleriyle verilir; ekran okuyucu "daraltılmış" ve "genişletilmiş" diye okur.
- Formlar: her alanın etiketi vardır. Eksik ya da hatalı alan olursa bir uyarı kutusu açılır, sorun söylenir ve odak hatalı alana gider.
- Bildirimler hem görünür hem ekran okuyucuya duyurulur.
- Renk karşıtlığı yeterlidir, odak çerçevesi her zaman görünür.
- Hiçbir şey yalnızca renkle anlatılmaz.
- Garson çağır düğmesi masa sayfasında her zaman en üsttedir.

### Erişilebilirlik ayarları düğmesi

Her sayfanın altında "Erişilebilirlik ayarları" düğmesi vardır. Seçimler o cihazda hatırlanır:

- Yazıyı büyüt ve küçült.
- Yüksek karşıtlık.
- Koyu tema.
- Sade görünüm: resimleri gizle.
- Geniş satır aralığı.
- Belirgin odak çerçevesi.
- Hareketleri durdur.
- Ayarları sıfırla.

## 17. Ayarlar sekmeleri

Ayarlar sayfası sekmelere ayrılmıştır. Her sekme kendi formunu kaydeder.

- Genel: restoranın adı, mutfak türü, para birimi ve kodu, sitenin ve panelin varsayılan dili, ziyaretçinin dil değiştirmesi, logo, favicon ve banner.
- Saatler ve kapalı günler: haftalık çalışma saatleri, saat dilimi, saat hesaplama yöntemi, kapalı günler.
- Özellikler: bütün özelliklerin açma kapama kutuları (aşağıda).
- Sipariş ve QR: masa güvenliği, garson onayı, açılmamış masadan çağrı, masa oturumu süresi, saat dışı sipariş engeli, ekranların yenilenme sıklığı, gecikme uyarı süreleri, iş günü bitiş saati, gün sonu saklama süresi ve e-postası, Wi-Fi bilgisi, fiş alt yazısı, menünün altındaki alerjen notu.
- Rezervasyon: elle onay, kapasite, saat aralığı, masa tutma süresi, en fazla kişi, en fazla gün, en az ön süre, en erken saat, iptal süresi, son rezervasyon süresi, e-posta zorunluluğu, hatırlatma, misafirin seçebileceği alanlar, rezervasyon sayfasının açıklaması ve kişisel veri onay kutusunun yazısı.
- İletişim: telefon, WhatsApp, e-posta, adres, harita bağlantısı, iletişim sayfasının açıklaması, mesaj bildirimi, Google işletme profili ve sosyal medya adresleri. Boş alanlar sitede görünmez.
- E-posta (SMTP): sunucu, port, şifreleme, kullanıcı adı, parola, gönderen adı ve adresi, yanıt adresi, bildirim adresi ve test e-postası.
- Yazılar: ana sayfa başlığı ve karşılama yazısı, hakkımızda sayfası ve biçimi, sayfanın en altındaki kısa yazı ve bakım modundaki yazı; hepsi Türkçe ve İngilizce.
- Sistem: sitenin tam adresi, bakım modu, GitHub'da yeni sürüm kontrolü (varsayılan kapalı) ve zamanlanmış görev komutları.

### Özellikler sekmesindeki kutular

- Sipariş, adisyon ve ödeme (kapalıysa sadece QR menü olarak çalışır).
- Misafir QR menüden kendisi sipariş verebilsin.
- Masadan "Garson çağır" düğmesi.
- Masadan "Hesabı iste" düğmesi.
- Ayrı bar ekranı (kapalıysa bar ürünleri doğrudan garsona düşer).
- Servis sırası: ana yemek ve tatlı, garson başlatınca mutfağa düşer.
- Kalemlere kişi numarası verme ve hesabı kişiye göre bölme.
- Mutfak ve barda gecikme uyarısı.
- Gün sonu raporları ve kasa kapanışı.
- Bahşiş kaydı (hesaba hiçbir zaman eklenmez).
- Günlük adet stoğu (kapalıyken de "bugün yok" işaretlenebilir).
- Menüde ürünün son fiyat güncelleme tarihini göster.
- Rezervasyon.
- Bekleme listesi.
- Değerlendirmeler.
- İletişim formu.
- Ziyaretçi sayacı (kişisel bilgi tutmaz, yalnızca günlük adet).

Siparişe bağlı özellikler, sipariş kapalıyken kendiliğinden kapalı sayılır. Kapalı özellik sitede ve panel menüsünde görünmez, yetki kutularından kalkar, o özelliğe gelen istekler sunucu tarafından reddedilir.

### Bakım modu

Açılınca ziyaretçiler bakım sayfası görür, personel panelde çalışmaya devam eder. Güncelleme sırasında site kendiliğinden bakım moduna girer ve bitince çıkar.

## 18. E-posta (SMTP)

E-posta şu durumlarda gönderilir: rezervasyon alındı, onaylandı, reddedildi, iptal edildi ve hatırlatma; yeni rezervasyon ve yeni iletişim mesajı bildirimi; gün sonu raporu; test e-postası.

SMTP ayarlanmazsa e-postalar sunucunun kendi gönderimiyle (PHP mail) gider ve çoğu zaman gereksiz klasörüne düşer. Barındırma firmanın verdiği e-posta hesabını kullanman önerilir:

- Sunucu: örneğin mail.siten.com.
- Port: TLS (STARTTLS) için genellikle 587, SSL için 465.
- Kullanıcı adı: genellikle e-posta adresinin kendisi.
- Parola: veri tabanına şifrelenmiş olarak kaydedilir.
- Gönderen adresi: SMTP kullanıcısıyla aynı alan adından bir adres olmalı.

Ayarları kaydettikten sonra "Test e-postası gönder" ile denetle. Bağlantı kurulamazsa ya da kullanıcı adı ve parola kabul edilmezse nedeni ekranda yazar.

E-posta başlıklarına satır sonu sızdırılamaz; formlardan gelen ad, konu ya da e-posta alanlarına eklenen satır sonları temizlenir ya da alan reddedilir.

## 19. Zamanlanmış görev (cron)

Bazı işler belli zamanlarda yapılmalıdır: gün sonu raporunun kesilmesi, rezervasyon hatırlatmaları, ileri tarihli toplu zamların uygulanması, günlük stokların sıfırlanması, eski kayıtların ve süresi geçmiş raporların temizlenmesi, kendiliğinden yedek.

Cron kurmasan da bu işler site ziyaret edildikçe yapılır. Ama gece kimse siteye girmezse rapor sabah ilk ziyarette kesilir. Daha düzenli olması için Ayarlar, Sistem sekmesinde gösterilen komutlardan birini sunucunun cron ayarına saatte bir çalışacak şekilde ekle. İki seçenek vardır:

- Sunucuda PHP komutu çalıştırabiliyorsan: php ile sitenin klasöründeki cron.php dosyası.
- Çalıştıramıyorsan: wget ile, ayarlarda gösterilen ve gizli bir anahtar içeren cron adresi.

Örnek (saatte bir, klasör yolunu kendi yolunla değiştir):

```
0 * * * * php /home/kullanici/public_html/cron.php
```

Cron adresi anahtarsız ya da yanlış anahtarla çağrılırsa çalışmaz. Anahtarın başkasının eline geçtiğini düşünüyorsan ayarlardan yeni anahtar üret; eski adres çalışmaz olur.

## 20. Yedekler, sistem sayfası ve hata kaydı

Sistem ve yedek sayfası yalnızca yöneticiye açıktır.

- Sunucu bilgileri: PHP sürümü, veri tabanı sürümü, gerekli eklentiler, klasör izinleri. Eksik olan açıkça yazar.
- Yedekler: yedek, yazılımın bütün tablolarını (menü, masalar, hesaplar, rezervasyonlar, kullanıcılar, ayarlar) tek bir SQL dosyası olarak alır. Veri tabanı güncellemesinden önce kendiliğinden yedek alınır. En yeni 10 yedek saklanır. Yedekler yapilandirma klasöründe, tahmin edilemeyen adlarla durur; adres yazılarak tarayıcıdan açılamaz, yalnızca bu sayfadan, yönetici oturumuyla indirilir. Her indirme kayda geçer. Yüklenen görseller yedeğe girmez; yukleme klasörünü ayrıca indir.
- Hata kaydı: PHP uyarıları ve hatalar yapilandirma/hata-kaydi.php dosyasına yazılır. Bu dosya tarayıcıdan okunamaz, panelde gösterilir ve temizlenebilir.
- Zamanlı işleri şimdi çalıştır düğmesi.

Yedekten geri dönmek için yedek dosyasını barındırma panelindeki phpMyAdmin ya da benzeri bir araçla veri tabanına içe aktar.

## 21. Güncelleme

GitHub'da yeni sürüm kontrolü varsayılan olarak kapalıdır. Kapalıyken yazılım dışarıya hiçbir istek göndermez, panelde sürümle ilgili bir uyarı da çıkmaz. İstersen Ayarlar sayfasının Sistem sekmesindeki "GitHub'da yeni sürüm kontrolü" kutusunu işaretleyerek açabilirsin. Açıkken yazılım günde bir kez GitHub'daki semihu35/restoran-master deposunun son sürümüne bakar. Yeni sürüm varsa panelin üstünde haber verir. Bu denetim 3 saniyede yanıt gelmezse sessizce atlanır, siteyi yavaşlatmaz. Sunucuda curl yoksa PHP'nin allow_url_fopen ayarıyla denenir; ikisi de yoksa denetim yapılmaz.

Güncelleme adımları:

1. Panelde Sistem ve yedek sayfasından yedek al. Ayrıca barındırma panelinden dosyaların ve veri tabanının yedeğini alman önerilir.
2. Yeni sürümün zip dosyasını indir ve aç.
3. Sunucuda yapilandirma ve yukleme klasörlerine dokunma. Ayar dosyan, yedeklerin ve yüklediğin görseller bu iki klasördedir.
4. Diğer bütün dosya ve klasörleri sil (cekirdek, sayfalar, mekan, api, dil, varliklar, index.php, cron.php, .htaccess ve diğerleri).
5. Yeni sürümdeki dosyaları yükle; yapilandirma ve yukleme klasörlerini yükleme ya da üzerine yazma. Kurulum klasörünü yüklemene gerek yoktur; yüklersen ilk açılışta "Kurulum zaten yapılmış" deyip kendini siler.
6. Panele gir. Veri tabanının güncellenmesi gerekiyorsa panel "Veri tabanını güncelle" sayfasını açar. Bu sırada ziyaretçiler bakım sayfası görür.
7. "Veri tabanını güncelle" düğmesine bas. Önce kendiliğinden yedek alınır, sonra tablolar yeni sürüme göre güncellenir. İşlem genellikle birkaç saniye sürer. Bitince site yeniden açılır. Yedek alınamazsa güncelleme durur; barındırma panelinden elle yedek alıp "Yedek alınamazsa yedeksiz devam et" kutusunu işaretleyerek devam edebilirsin.

Güncelleme adımları tekrar çalıştırılabilir; yarıda kesilirse düğmeye yeniden basmak güvenlidir. Değişikliklerin listesi CHANGELOG.md dosyasındadır.

## 22. Apache ve Nginx ayarları

### Apache

Zip dosyasındaki .htaccess dosyaları gereken her şeyi yapar:

- Klasör listelemesi kapalı.
- cekirdek, sayfalar, dil, yapilandirma ve kurulum gibi klasörler tarayıcıdan açılmaz.
- .md, .sql, .log, .bak, .ini, .lock, .sh ve .zip dosyaları ile adı nokta ile başlayan dosyalar açılmaz.
- yukleme klasöründe PHP çalışmaz.
- Olmayan adresler sitenin ya da panelin "sayfa bulunamadı" sayfasına gider.
- Güvenlik başlıkları (X-Content-Type-Options, Referrer-Policy, X-Frame-Options) ve önbellek süreleri.

Site bir alt klasördeyse ve adresler çalışmazsa kök klasördeki .htaccess dosyasında RewriteBase satırının başındaki işareti kaldırıp kendi klasör yolunu yaz.

Bazı barındırmalarda .htaccess dosyaları FTP programında gizli görünür. Dosyaları yüklerken gizli dosyaları göster seçeneğini aç, yoksa .htaccess dosyaları yüklenmeyebilir.

### Nginx

Nginx .htaccess dosyalarını okumaz. Aynı korumayı sağlamak için sunucu ayarına şu kuralları ekle. PHP için kendi sunucundaki fastcgi_pass satırını kullan. Site bir alt klasördeyse yolların başına klasör adını ekle.

```
server {
    listen 80;
    server_name ornek-restoran.com;
    root /var/www/restoran;
    index index.php;
    charset utf-8;

    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "same-origin" always;
    add_header X-Frame-Options "SAMEORIGIN" always;

    # Gizli dosyalar ve belge, yedek, kayıt dosyaları
    location ~ /\. { deny all; }
    location ~* \.(md|sql|log|bak|ini|lock|dist|sh|zip)$ { deny all; }

    # Tarayıcıdan açılmaması gereken klasörler
    location ^~ /cekirdek/ { deny all; }
    location ^~ /sayfalar/ { deny all; }
    location ^~ /dil/ { deny all; }
    location ^~ /yapilandirma/ { deny all; }

    # Yükleme klasöründe PHP çalışmaz
    location ^~ /yukleme/ {
        location ~* \.(php|phtml|phar|php\d)$ { deny all; }
        try_files $uri =404;
    }

    # robots.txt ve site haritası yazılım tarafından üretilir
    location = /robots.txt { rewrite ^ /index.php?yol=robots.txt last; }
    location = /sitemap.xml { rewrite ^ /index.php?yol=site-haritasi.xml last; }

    # Panelde olmayan adresler panelin "bulunamadı" sayfasına gider
    location /mekan/ {
        try_files $uri $uri/ /mekan/bulunamadi.php;
    }

    # Sitede olmayan adresler sitenin "bulunamadı" sayfasına gider
    location / {
        try_files $uri $uri/ /index.php?yol=bulunamadi-sayfa&$args;
    }

    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }
}
```

Kurulum bittikten sonra kurulum klasörü kendiliğinden silinir. Silinemediyse elle sil ya da Nginx ayarına şunu ekle:

```
location ^~ /kurulum/ { deny all; }
```

### PHP ayarları

Menü görselleri en fazla 8 megabayt olabilir. Sunucunun upload_max_filesize ve post_max_size değerleri bundan küçükse büyük görseller yüklenemez; yazılım bu durumda dosyanın sunucunun sınırından büyük olduğunu söyler. Barındırma panelinden bu değerleri en az 10M yapman önerilir.

## 23. Güvenlik

### Neler yapıldı

- Bütün veri tabanı sorguları hazır sorgularla (prepared statements) yapılır. SQL enjeksiyonu yoktur.
- Ekrana basılan her veri kaçışlanır. Özel sayfalardaki HTML, izin listeli bir temizleyiciden geçer.
- İçerik güvenliği politikası (CSP): sayfalarda satır içi JavaScript çalışmaz.
- Her form ve her işlem isteği oturuma bağlı bir CSRF anahtarı ister.
- Oturum çerezi HttpOnly ve SameSite; HTTPS'te Secure. Girişte oturum numarası yenilenir, dışarıdan dayatılan oturum numarası kabul edilmez. Çıkışta oturum tamamen silinir.
- Parolalar güvenli biçimde karıştırılarak (password_hash) saklanır. SMTP parolası veri tabanında şifreli durur.
- Giriş, PIN, sipariş, çağrı, rezervasyon, değerlendirme ve iletişim formu için istek sınırları vardır.
- Gerçek ziyaretçi adresi olarak yalnızca sunucunun gördüğü adres kullanılır; sahte X-Forwarded-For başlığı sınırları atlatamaz.
- Yetkiler her istekte sunucuda denetlenir.
- Para işlemleri veri tabanında kilitlenerek yapılır. Aynı anda gelen iki ödeme fazladan ödeme yazamaz, ödenmemiş hesap kapanamaz, stokta tek kalan ürün iki kez satılamaz.
- Yüklenen menü görselleri yeniden kodlanır, dosya adını yazılım verir, yükleme klasöründe PHP çalışmaz.
- Yedekler ve ayar dosyası tarayıcıdan indirilemez.
- CSV dışa aktarmada formül enjeksiyonu engellenir.
- E-posta başlıklarına satır sonu sızdırılamaz.
- Dil değiştirmedeki geri dönüş adresi yalnızca sitenin kendi sayfası olabilir; başka siteye yönlendirme yapılamaz.
- Kurulum bittikten sonra sihirbaz kilitlenir ve kendini siler.

### Bilinen sınırlar

- "PIN yok" kipinde QR kartın fotoğrafını çeken biri, masa açıkken evden sipariş verebilir. Garson onayı bunu yakalar ama en güvenli seçenek PIN ya da fiş kipidir.
- PIN kipinde biri QR kartın fotoğrafıyla evden yanlış kod deneyip o masanın kod girişini kısa süre kilitleyebilir. Bu olursa garson masa için oturuma özel fiş kipine geçebilir.
- Site Cloudflare ya da başka bir vekil sunucunun arkasındaysa yazılım bütün ziyaretçileri vekil sunucunun adresinden geliyor görür, sınırlar daha erken devreye girer. Bu durumda sunucu tarafında gerçek ziyaretçi adresini aktaran ayarın (Apache için mod_remoteip, Nginx için real_ip) yapılması gerekir. Yazılım, güvenlik için X-Forwarded-For başlığına kendisi güvenmez.
- Yönetici kullanıcı adına 15 dakikada 50 yanlış deneme yapılırsa yönetici de 15 dakika giremez. Bu, parola tahminini önlemek için bilinçli bir tercihtir.
- Nginx kullanıyorsan yukarıdaki kuralları eklemezsen ayar ve yedek klasörleri korunmaz.

### Güvenlik açığı bildirmek

Bir açık bulursan lütfen herkese açık bir konu (issue) açmadan önce depo sahibine özel olarak bildir. Açık kapatılıp yeni sürüm yayınlandıktan sonra ayrıntılar paylaşılabilir.

## 24. Sorumluluk ve yasal uyumluluk

Restoran Master bir yazılımdır. Yazılımı kuran ve kullanan işletme, işletmesiyle ilgili bütün yasal yükümlülüklerden kendisi sorumludur. Yazılımın geliştiricisi bu yükümlülüklerden sorumlu tutulamaz. Özellikle:

### Basılı menü ve fiyat listesi

Türkiye'de lokantalar, kafeler ve benzeri işletmeler fiyat listesini işletmenin girişinde ve masalarda (ya da masalara verilen basılı menüde) görünür biçimde bulundurmak zorundadır. QR menü, basılı fiyat listesinin yerine geçmez; ek bir kolaylıktır. Basılı menüyü hazırlamak, güncel tutmak ve kurallara uygun bulundurmak işletmenin sorumluluğundadır. Restoran Master basılı menü üretmez ve basılı menünün varlığından ya da doğruluğundan sorumlu değildir.

### Fiyatların doğruluğu

Menüdeki fiyatları işletme girer ve günceller. Kurulumda gelen hazır menünün fiyatları yalnızca örnektir; gerçek fiyatlarla değiştirilmeden kullanılmamalıdır. Menüde yazan fiyat ile hesaba yansıyan fiyatın tutarlı olması, fiyat değişikliklerinin zamanında yapılması işletmenin sorumluluğundadır.

### Servis ücreti ve ek ücretler

Türkiye'de menüde ve fiyat listesinde yazmayan servis ücreti, kuver, masa ücreti ve benzeri adlarla ücret alınması mevzuata aykırıdır. Restoran Master kendiliğinden hiçbir ücret eklemez. Ek ücret özelliğini yalnızca yönetici, gerekçe yazarak kullanabilir. Bu özelliğin kurallara uygun kullanılması işletmenin sorumluluğundadır.

### Fiş, fatura ve yazarkasa

Restoran Master yazarkasa, ödeme kaydedici cihaz (ÖKC), e-fatura, e-arşiv ya da e-adisyon sistemi değildir; mali belge üretmez. Yazılımın bastığı hesap fişinde "Bilgi fişidir, mali değeri yoktur" yazar. Yasal fiş ve faturanın kesilmesi, yazarkasa kullanımı ve vergi mevzuatına uyum işletmenin sorumluluğundadır.

### Gün sonu raporu

Gün sonu raporu yalnızca bu yazılım üzerinden alınan siparişleri içerir. Yazılım dışında alınan siparişleri içermez. Resmî belge, Z raporu ya da mali belge yerine geçmez. Yasal gün sonu raporu işletmenin yazarkasasından alınır.

### Kişisel veriler (KVKK)

Restoran Master rezervasyon, bekleme listesi, iletişim formu ve değerlendirmelerde misafirlerin adını, telefonunu ve e-postasını; personelin ad ve kullanıcı bilgilerini; güvenlik için ziyaretçi adreslerini (IP) saklar. Bu verilerin veri sorumlusu işletmedir. 6698 sayılı Kişisel Verilerin Korunması Kanunu'na uyum, aydınlatma metninin hazırlanması ve sitede yayınlanması (örneğin bir özel sayfa olarak), açık rıza süreçleri, verilerin saklama süreleri ve silinmesi, sunucunun güvenliği ve VERBİS kaydı gibi yükümlülükler işletmenin sorumluluğundadır. Rezervasyon formundaki onay kutusu yalnızca bir araçtır; metnin içeriği işletmeye aittir.

### Alerjen ve içerik bilgisi

Ürünlerin alerjen ve diyet bilgilerini işletme girer. Bu bilgilerin doğruluğundan işletme sorumludur. Menüdeki alerjen notu (varsayılan olarak "Alerjiniz varsa sipariş vermeden önce lütfen garsonumuza söyleyin") ayarlardan değiştirilebilir.

### Alkollü içkiler

Alkollü içki satışına ilişkin izinler, yaş sınırı, satış saatleri ve tanıtım kuralları işletmenin sorumluluğundadır.

### Sunucu, yedek ve güvenlik

Yazılımın kurulduğu sunucunun güvenliği, güncel tutulması, HTTPS sertifikası, düzenli yedek alınması ve yönetici parolalarının güvenliği işletmenin sorumluluğundadır.

### Garanti yoktur

Yazılım "olduğu gibi" sunulur. Geliştirici, yazılımın kullanımından doğabilecek doğrudan ya da dolaylı hiçbir zarardan, veri kaybından, gelir kaybından ya da yasal yaptırımdan sorumlu tutulamaz. Ayrıntılar LICENSE dosyasındadır.

## 25. Klasör yapısı

- index.php: sitenin giriş noktası. Bütün ziyaretçi sayfaları buradan açılır.
- cron.php: zamanlanmış görevler.
- api: canlı ekranların ve sipariş durumunun veri uçları.
- cekirdek: yazılımın çekirdeği (veri tabanı, oturum, menü, sipariş, hesap, rezervasyon, gün sonu, e-posta, güvenlik ve diğerleri). Tarayıcıdan açılmaz.
- sayfalar: ziyaretçi sayfaları. Tarayıcıdan doğrudan açılmaz.
- mekan: yönetim paneli ve personel ekranları.
- dil: İngilizce dil dosyası. Türkçe metinler kodun içindedir; İngilizce karşılıkları en.php dosyasındadır.
- varliklar: stil dosyası ve JavaScript dosyaları.
- kurulum: kurulum sihirbazı. Kurulumdan sonra silinir.
- yapilandirma: ayar dosyası (kurulumda oluşur), hata kaydı ve yedekler. Tarayıcıdan açılmaz, güncellemede silinmez.
- yukleme: yüklenen görseller. PHP çalışmaz, güncellemede silinmez.
- README.tr.md, README.md, CHANGELOG.md, CONTRIBUTING.md, LICENSE: belgeler.

### Başka bir dil eklemek

Arayüz metinleri kodda Türkçe yazılır ve t() işleviyle çevrilir. Yeni bir dil eklemek için dil klasöründeki en.php dosyasını örnek alarak yeni bir dosya oluşturulur ve dil seçeneklerine eklenir. Katkı yapmak istersen CONTRIBUTING.md dosyasına bak.

## 26. Sık sorulan sorular ve sorun giderme

### Kurulum sayfası açılmıyor, boş sayfa ya da 500 hatası alıyorum

PHP sürümünü denetle, 8.1 ya da üstü olmalı. Barındırma panelinden PHP sürümünü değiştirebilirsin. Hata devam ederse barındırmanın hata kaydına bak.

### Adresler çalışmıyor, her sayfada "bulunamadı" çıkıyor

Apache'de mod_rewrite kapalı olabilir ya da .htaccess dosyası yüklenmemiş olabilir. Site alt klasördeyse RewriteBase satırını düzenle. Nginx kullanıyorsan yukarıdaki kuralları ekle.

### E-postalar gitmiyor ya da gereksiz klasörüne düşüyor

SMTP ayarlarını yap ve test e-postası gönder. Gönderen adresinin SMTP hesabıyla aynı alan adında olduğundan emin ol.

### Görsel yüklenmiyor

Sunucuda GD eklentisi olmalı; Sistem ve yedek sayfası bunu gösterir. Dosya 8 megabayttan büyükse ya da sunucunun yükleme sınırı küçükse yazılım bunu söyler. JPEG, PNG ya da WebP kullan.

### Misafir "Masanız henüz açılmadı" mesajı alıyor

Siparişli kullanımda garson masayı açmadan sipariş verilemez. Garson masayı açınca misafir sayfayı yenilemeden devam edebilir.

### Misafir PIN girerken kilitlendi

Çok fazla yanlış deneme yapılmış. Birkaç dakika sonra yeniden denenebilir. Sık oluyorsa masa güvenliğini oturuma özel fiş kipine al.

### Personel giriş yapamıyor, "çok fazla deneme" diyor

15 dakika sonra yeniden denenebilir. Parolasını unuttuysa yönetici Kullanıcılar sayfasından yeni parola verir.

### Yönetici parolasını unuttum

Barındırma panelinden veri tabanına (phpMyAdmin) gir, kullanicilar tablosunda yönetici satırının parola alanını PHP'nin password_hash işleviyle oluşturduğun yeni bir değerle değiştir. Bunu bilmiyorsan barındırma firmandan yardım iste.

### Gün sonu raporu sabah kesiliyor

Cron kurulmamış. Rapor ilk ziyarette kesilir; doğru zamanda kesilmesi için cron kur. Rapor yine doğru iş gününe ve doğru saat aralığına göre hesaplanır.

### Saat yanlış görünüyor

Ayarlar, Saatler sekmesinden saat dilimini denetle. Sunucunun saat dilimi yanlışsa "saat hesaplama yöntemi" ile elle saat farkı verebilirsin.

## 27. Katkı, lisans ve emeği geçen

### Katkı

Hata bildirimleri ve geliştirme önerileri GitHub deposundaki konular (issues) bölümünden yapılabilir. Kod katkısı yapmadan önce CONTRIBUTING.md dosyasını oku. Her değişiklik CHANGELOG.md dosyasına yazılır.

### Lisans

Lisans bilgisi LICENSE dosyasındadır. Sitenin altındaki "Tasarım ve kodlama: Semih Uzunoğlu" yazısı ve bağlantısı yerinde bırakılmalıdır.

### Emeği geçen

Tasarım ve kodlama: Semih Uzunoğlu (semihuzunoglu.com)

Restoran Master, aynı geliştiricinin Radyo Master projesindeki kurulum sihirbazı, ayarlar ve erişilebilirlik yaklaşımı temel alınarak yazıldı.
