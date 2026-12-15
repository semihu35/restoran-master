# Değişiklik günlüğü / Changelog

Bu dosyada Restoran Master'ın her sürümünde nelerin değiştiği yazılır. En yeni sürüm en üsttedir.
Sürüm numaraları "büyük.küçük.yama" biçimindedir: yama sürümü hata düzeltir, küçük sürüm yeni özellik ekler,
büyük sürüm eski kurulumlarla uyumu bozabilecek değişiklikler getirir.

This file lists what changed in each version of Restoran Master. The newest version is at the top.
Version numbers follow "major.minor.patch": a patch release fixes bugs, a minor release adds features,
a major release may contain changes that break compatibility with older installations.

## 1.0.0 (2026-12-15)

İlk sürüm. / First release.

### Türkçe

- Kurulum sihirbazı: veri tabanı, restoran adı, dil, para birimi, masa sayısı, yönetici hesabı ve isteğe bağlı SMTP. "Sipariş alınsın mı?" ve "Alkol servisi var mı?" soruları; örnek fiyatlı hazır yemek ve içki menüsü (tek, duble, 35'lik, 50'lik, 70'lik gibi porsiyonlarla). Kurulum bitince sihirbaz kendini siler ve kilitlenir.
- İki dil: Türkçe ve İngilizce arayüz, menüde her alan için Türkçe ve İngilizce, ziyaretçinin dil seçimi, kişiye özel panel dili.
- Menü: kategoriler, porsiyonlar, seçenek grupları (seçim, ekstra, çıkarılacak malzeme), 14 alerjen ve diyet işaretleri, diyet ve alerjen filtresi, "bugün yok", günlük adet stoğu, saate göre servis edilen kategoriler, ürün ve kategori görselleri (Türkçe ve İngilizce açıklama, süs seçeneği, küçültme, konum bilgisi silme), fiyat güncelleme tarihi ve fiyat geçmişi, ileri tarihli toplu zam, CSV ve JSON içe ve dışa aktarım.
- QR menü: her masaya QR kodu, yazdırılabilir QR kodları, üç masa güvenliği seçeneği (PIN yok, sabit QR ve 4 haneli masa kodu, oturuma özel QR fişi), garsonun açmadığı masada yalnızca menü, sepet, kalem notu, canlı sipariş durumu, garson çağırma ve hesap isteme.
- "Sadece QR menü" kullanımı: sipariş kapatılınca site yalnızca menü olarak çalışır. Bütün özellikler ayarlardan açılıp kapatılır; kapalı özellik her yerden kalkar ve sunucu tarafında da reddedilir.
- Personel ekranları: garson, mutfak ve bar ekranları; sayfa yenilenmeden güncellenir, yeni sipariş listenin sonuna kapalı olarak eklenir, sesli uyarı ve ekran okuyucu duyurusu, gecikme uyarısı, ekranı açık tutma, 80 mm mutfak fişi.
- Adisyon ve hesap: masa açma, taşıma, birleştirme, kişi numarası, servis sırası, ikram, kalem indirimi, hesabı elle ayarlama, indirim ve yalnızca yöneticiye açık gerekçeli ek ücret, kalem kalem, kişiye göre, eşit ya da tutar olarak hesap bölme, ödenen kısmın kilitlenmesi, bahşiş kaydı, hesap fişi ("Bilgi fişidir, mali değeri yoktur").
- Gün sonu raporları: iş günü bitiş saatinde kendiliğinden ya da elle kapanış, değiştirilemez kayıt, nakit sayımı, 60 gün saklama (ayarlanabilir), CSV, JSON ve yazdırılabilir (PDF) çıktı, "resmî belge yerine geçmez" açıklaması.
- Rezervasyon: uygun saatleri gösteren iki adımlı form, kapasite, kapalı günler, onay ve iptal e-postaları, hatırlatma, iptal bağlantısı, masa atama, telefonla gelen rezervasyon ekleme; bekleme listesi.
- Site: ana sayfa, günün menüsü ve kampanyalar, duyurular ve açılır duyuru penceresi, misafir değerlendirmeleri (onaylı, tuzak alanlı), iletişim sayfası (boş alanlar gizlenir) ve formu, yönetici eklediği özel sayfalar (düz metin, Markdown ya da temizlenmiş HTML, kod blokları), dolu bir 404 sayfası, site haritası, robots.txt, schema.org verisi.
- Erişilebilirlik: sayfa yenilemeden gezinme ("Sayfa yükleniyor" duyurusu, odak ana başlığa), tablo kullanılmadan listeler, onay kutusuyla uyarılar, yazı boyutu, yüksek karşıtlık, koyu tema, sade görünüm, satır aralığı, odak çerçevesi ve hareketleri durdurma araçları.
- Panel: sekmeli ayarlar (E-posta (SMTP) sekmesi ve test e-postası dahil), kişiye özel yetki kutuları, raporlar (personel, masa, saat, hazırlama süresi, bahşiş), iptal ve işlem kayıtları (silinemez), sistem ve yedek sayfası, veri tabanı güncelleme adımı, yeni sürüm bildirimi, uygulama olarak ekleme (PWA).
- Güvenlik: hazır SQL sorguları, CSRF koruması, oturum sertleştirme, hatalı giriş kilidi, istek sınırları, içerik güvenliği politikası (CSP), yükleme klasöründe PHP çalışmaz, yedekler adres yazılarak açılamaz (yalnızca yönetici panelden indirir), CSV formül koruması, e-posta başlık koruması.

- Menüde kategori geçişi: kategori bağlantıları ürün sayısını söyler, dokununca odak kategori başlığına gider (sayfa yenilemeden gezinmeden sonra da), her kategorinin sonunda "Kategorilere dön" bağlantısı vardır.
- Menü görselleri için GD eklentisi zorunlu: GD yoksa menüye görsel yüklenmez, böylece her menü görseli yeniden kodlanmış olur.
- robots.txt ve sitemap.xml adresleri Apache ve Nginx kurallarıyla yazılıma yönlendirilir.

### English

- Installation wizard: database, restaurant name, language, currency, number of tables, administrator account and optional SMTP. The questions "Should orders be taken?" and "Do you serve alcohol?"; a ready-made food and drinks menu with sample prices (with portions such as single, double, 35 cl, 50 cl, 70 cl). When finished, the wizard deletes itself and is locked.
- Two languages: Turkish and English interface, Turkish and English for every menu field, visitor language switch, personal panel language.
- Menu: categories, portions, option groups (choice, extra, leave out), 14 allergens and diet marks, diet and allergen filter, "not available today", daily quantity stock, categories served at certain times, product and category images (Turkish and English descriptions, decorative option, resizing, location data removal), price update date and price history, scheduled bulk price changes, CSV and JSON import and export.
- QR menu: a QR code for every table, printable QR codes, three table security options (no PIN, fixed QR with a 4-digit table code, session-specific QR slip), menu only at tables not opened by a waiter, cart, item notes, live order status, calling a waiter and asking for the bill.
- "QR menu only" usage: when ordering is off, the site works as a menu only. Every feature can be switched on and off in the settings; a feature that is off disappears everywhere and is refused on the server too.
- Staff screens: waiter, kitchen and bar screens; they update without reloading, new orders are added collapsed at the end of the list, sound alert and screen reader announcement, delay alert, keeping the screen awake, 80 mm kitchen ticket.
- Bills: opening, moving and merging tables, guest numbers, courses, complimentary items, item discounts, setting the bill manually, discounts and an extra charge with a reason that only administrators can add, splitting the bill by item, by guest, equally or by amount, locking the paid part, tip log, bill slip ("information slip, no fiscal value").
- End of day reports: closing automatically at the business day end time or manually, records that cannot be changed, cash count, 60-day retention (configurable), CSV, JSON and printable (PDF) output, a "not an official document" notice.
- Reservations: a two-step form showing available times, capacity, closed days, confirmation and cancellation emails, reminders, a cancellation link, table assignment, adding reservations that come by phone; waiting list.
- Site: home page, daily menu and campaigns, announcements and an announcement pop-up, guest reviews (moderated, with a honeypot field), contact page (empty fields are hidden) and form, custom pages added by the administrator (plain text, Markdown or cleaned HTML, code blocks), a full 404 page, sitemap, robots.txt, schema.org data.
- Accessibility: navigation without page reloads ("Page loading" announcement, focus on the main heading), lists instead of tables, alerts with dialog boxes, text size, high contrast, dark theme, simple view, line spacing, focus outline and stop animations tools.
- Panel: settings in tabs (including the Email (SMTP) tab and a test email), per-person permission boxes, reports (staff, table, hour, preparation time, tips), cancellation and activity logs (cannot be deleted), system and backup page, database update step, new version notice, add as an app (PWA).
- Security: prepared SQL statements, CSRF protection, session hardening, lockout after failed logins, rate limits, content security policy (CSP), PHP does not run in the upload folder, backups cannot be opened by address (only the administrator downloads them from the panel), CSV formula protection, email header protection.
- Moving between categories on the menu: category links say how many items they have, tapping one moves focus to the category heading (also after navigating without reloads), and each category ends with a "Back to categories" link.
- The GD extension is required for menu images: without GD no menu image is uploaded, so every menu image is re-encoded.
- The robots.txt and sitemap.xml addresses are routed to the software by the Apache and Nginx rules.
