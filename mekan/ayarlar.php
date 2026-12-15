<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Ayarlar: tek form, sekmelere ayrılmış bölümler. Betik kapalıysa bütün bölümler alt alta görünür.
 * Yalnızca yönetici. Boş bırakılan iletişim ve sosyal medya alanları sitede hiç görünmez.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/ayarlar.php';
giris_zorunlu('ayar');

function ayar_sekmeleri() {
    $saat_secenek = array();
    foreach (array(5, 10, 15) as $s) $saat_secenek[(string)$s] = t('%d saniye', $s);
    $oturum = array();
    foreach (array(1, 2, 3, 4, 6, 8, 12) as $s) $oturum[(string)$s] = t('%d saat', $s);
    $saat_listesi = array();
    for ($d = 0; $d < 1440; $d += 30) { $h = sprintf('%02d:%02d', intdiv($d, 60), $d % 60); $saat_listesi[$h] = $h; }
    $saklama = array();
    foreach (array(30, 60, 90, 180, 365) as $g) $saklama[(string)$g] = t('%d gün', $g);
    $moduller = array(array('_mod_bilgi', 'bilgi', t('Kapalı özellik sitede, panel menüsünde ve yetki kutularında görünmez; sunucu da o özelliğe gelen istekleri reddeder. Sipariş kapalıysa site sadece QR menü olarak çalışır: masadaki QR kodu yalnızca menüyü açar, masa oturumu, PIN ve sipariş ekranları olmaz. Garson çağırma ve hesap isteme ayrıca açılıp kapatılır.')));
    foreach (modul_tanimlari() as $k => $m) {
        $ek = $m['bagli'] ? ' ' . t('(sipariş açıkken çalışır)') : '';
        $moduller[] = array($k, 'onay', $m['ad'] . ($m['bagli'] === 'siparis_acik' && $k !== 'qr_siparis' ? $ek : ''));
    }
    $s = array(
        'genel' => array(t('Genel'), array(
            array('site_adi', 'metin', t('Restoranın adı'), array('zorunlu' => true, 'en' => 100)),
            array('site_basligi', 'metin_dil', t('Kısa slogan, isteğe bağlı'), array('en' => 120)),
            array('site_aciklamasi', 'uzun_dil', t('Arama motorları için kısa açıklama'), array('en' => 300, 'satir' => 2)),
            array('mutfak_turu', 'metin', t('Mutfak türü, isteğe bağlı (örneğin Türk mutfağı, ocakbaşı)'), array('en' => 80)),
            array('para_birimi', 'metin', t('Fiyatların yanında yazan para birimi'), array('en' => 10)),
            array('para_kodu', 'metin', t('Para birimi kodu (TRY, EUR, USD)'), array('en' => 3)),
            array('site_dili', 'secim', t('Sitenin varsayılan dili'), array('secenek' => dil_kodlari())),
            array('cok_dilli', 'onay', t('Ziyaretçi dili değiştirebilsin (Türkçe ve İngilizce)')),
            array('panel_dili', 'secim', t('Panelin varsayılan dili (kişi kendi dilini Hesabım sayfasından seçer)'), array('secenek' => dil_kodlari())),
            array('_gorseller', 'gorseller', t('Logo, favicon ve banner')),
        )),
        'saatler' => array(t('Saatler ve kapalı günler'), array(
            array('_saatler', 'calisma', t('Çalışma saatleri')),
            array('zaman_dilimi', 'secim', t('Saat dilimi'), array('secenek' => array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers()))),
            array('saat_yontemi', 'secim', t('Saati nasıl hesaplayalım'), array('secenek' => array('dilim' => t('Saat dilimine göre (önerilen)'), 'elle' => t('Elle girdiğim farka göre (sunucunun saat dilimi bilgisi bozuksa)')))),
            array('saat_farki_dakika', 'secim', t('Elle saat farkı (UTC\'ye göre)'), array('secenek' => saat_farki_secenekleri())),
            array('_kapali', 'kapali', t('Kapalı günler')),
        )),
        'moduller' => array(t('Özellikler'), $moduller),
        'siparis' => array(t('Sipariş ve QR'), array(
            array('qr_guvenlik', 'secim', t('Masa güvenliği'), array('secenek' => qr_guvenlik_kipleri())),
            array('qr_onay', 'secim', t('QR siparişlerinde garson onayı'), array('secenek' => qr_onay_kipleri())),
            array('acilmamis_masada_cagri', 'onay', t('Siparişli kullanımda, garsonun açmadığı masadan da garson çağrılabilsin (masa başına 5 dakikada en fazla 1)')),
            array('qr_oturum_saat', 'secim', t('Misafirin telefonundaki masa oturumu en fazla ne kadar sürsün'), array('secenek' => $oturum)),
            array('saat_disi_siparis_engeli', 'onay', t('Çalışma saatleri dışında QR siparişi alma')),
            array('canli_aralik', 'secim', t('Personel ekranları ne sıklıkla yenilensin'), array('secenek' => $saat_secenek)),
            array('gecikme_mutfak', 'sayi', t('Mutfakta kaç dakika bekleyen kalem için gecikme uyarısı verilsin'), array('min' => 1, 'max' => 240)),
            array('gecikme_bar', 'sayi', t('Barda kaç dakika bekleyen kalem için gecikme uyarısı verilsin'), array('min' => 1, 'max' => 240)),
            array('is_gunu_bitis', 'secim', t('İş günü bitiş saati (gün sonu raporu bu saatte kendiliğinden kesilir; gece yarısından sonra da açıksan ona göre seç)'), array('secenek' => $saat_listesi)),
            array('gun_sonu_saklama', 'secim', t('Gün sonu raporları kaç gün saklansın'), array('secenek' => $saklama)),
            array('gun_sonu_eposta', 'onay', t('Gün sonu raporu kesilince bildirim adresine e-postayla gönder')),
            array('wifi_adi', 'metin', t('Wi-Fi ağ adı (boşsa masa sayfasında Wi-Fi bilgisi görünmez)'), array('en' => 64)),
            array('wifi_sifre', 'metin', t('Wi-Fi parolası, isteğe bağlı (misafirlere masa sayfasında gösterilir)'), array('en' => 64)),
            array('fis_alt_yazisi', 'metin', t('Hesap fişinin altındaki yazı, isteğe bağlı'), array('en' => 200)),
            array('alerjen_notu', 'uzun_dil', t('Menünün altındaki alerjen notu, isteğe bağlı'), array('en' => 600, 'satir' => 2)),
        )),
        'rezervasyon' => array(t('Rezervasyon'), array(
            array('rez_elle_onay', 'onay', t('Rezervasyonları ben onaylayayım (kapalıysa uygun saatler kendiliğinden onaylanır)')),
            array('rez_kapasite', 'sayi', t('Aynı anda rezervasyonla ağırlanabilecek en fazla kişi'), array('min' => 1, 'max' => 5000)),
            array('rez_aralik', 'secim', t('Saat seçenekleri arası'), array('secenek' => array('15' => t('15 dakika'), '30' => t('30 dakika'), '60' => t('1 saat')))),
            array('rez_sure', 'sayi', t('Bir rezervasyonun masayı tuttuğu süre, dakika'), array('min' => 30, 'max' => 480)),
            array('rez_en_cok_kisi', 'sayi', t('Bir rezervasyonda en fazla kişi'), array('min' => 1, 'max' => 500)),
            array('rez_en_cok_gun', 'sayi', t('En fazla kaç gün sonrası için rezervasyon alınsın'), array('min' => 1, 'max' => 365)),
            array('rez_on_sure', 'sayi', t('Bugün için en az kaç dakika önceden rezervasyon yapılsın'), array('min' => 0, 'max' => 2880)),
            array('rez_ilk_saat', 'secim', t('En erken rezervasyon saati (boşsa açılış saati)'), array('secenek' => array('' => t('Açılış saati')) + $saat_listesi)),
            array('rez_iptal_son_saat', 'sayi', t('Misafir rezervasyonunu en geç kaç saat öncesine kadar e-postadaki bağlantıyla iptal edebilsin (0: her zaman)'), array('min' => 0, 'max' => 168)),
            array('rez_son_dakika', 'sayi', t('Kapanıştan kaç dakika önce son rezervasyon'), array('min' => 0, 'max' => 600)),
            array('rez_eposta_zorunlu', 'onay', t('Rezervasyonda e-posta zorunlu olsun')),
            array('rez_hatirlatma', 'onay', t('Bir gün önce hatırlatma e-postası gönder')),
            array('_alanlar', 'rez_alanlari', t('Misafirin seçebileceği alanlar')),
            array('rez_metni', 'uzun_dil', t('Rezervasyon sayfasındaki açıklama, isteğe bağlı'), array('en' => 1000, 'satir' => 3)),
            array('kvkk_metni', 'uzun_dil', t('Onay kutusunun yazısı, isteğe bağlı (kişisel verilerin korunması)'), array('en' => 600, 'satir' => 2)),
        )),
        'iletisim' => array(t('İletişim'), array(
            array('iletisim_telefon', 'metin', t('Telefon'), array('en' => 30)),
            array('iletisim_whatsapp', 'metin', t('WhatsApp numarası, ülke koduyla (örneğin 905xxxxxxxxx)'), array('en' => 30)),
            array('iletisim_eposta', 'eposta', t('E-posta')),
            array('iletisim_adres', 'uzun', t('Adres'), array('en' => 300, 'satir' => 2)),
            array('harita_adresi', 'adres', t('Harita bağlantısı (Google Haritalar paylaş bağlantısı)')),
            array('iletisim_metni', 'uzun_dil', t('İletişim sayfasındaki açıklama, isteğe bağlı'), array('en' => 600, 'satir' => 2)),
            array('mesaj_bildirimi', 'onay', t('İletişim formundan mesaj gelince e-posta ile bildir')),
            array('sosyal_instagram', 'adres', 'Instagram'), array('sosyal_facebook', 'adres', 'Facebook'), array('sosyal_x', 'adres', 'X'),
            array('sosyal_tiktok', 'adres', 'TikTok'), array('sosyal_youtube', 'adres', 'YouTube'), array('sosyal_telegram', 'adres', 'Telegram'),
            array('sosyal_tripadvisor', 'adres', 'Tripadvisor'), array('sosyal_google', 'adres', t('Google işletme profili')),
        )),
        'eposta' => array(t('E-posta (SMTP)'), array(
            array('_smtp_bilgi', 'bilgi', t('SMTP ayarlanmazsa e-postalar sunucunun kendi gönderimiyle (PHP mail) gider ve çoğu zaman gereksiz klasörüne düşer. Barındırma firmanın verdiği e-posta hesabının bilgilerini yaz.')),
            array('smtp_sunucu', 'metin', t('SMTP sunucusu (örneğin mail.siten.com)'), array('en' => 120)),
            array('smtp_port', 'sayi', t('Port (TLS için genelde 587, SSL için 465)'), array('min' => 1, 'max' => 65535)),
            array('smtp_guvenlik', 'secim', t('Şifreleme'), array('secenek' => array('tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL', 'yok' => t('Yok')))),
            array('smtp_kullanici', 'metin', t('Kullanıcı adı, genelde e-posta adresinin kendisi'), array('en' => 120)),
            array('smtp_sifre', 'parola', t('Parola')),
            array('smtp_gonderen_adi', 'metin', t('Gönderen adı (boşsa restoranın adı)'), array('en' => 80)),
            array('smtp_gonderen', 'eposta', t('Gönderen adresi')),
            array('smtp_yanit', 'eposta', t('Yanıt adresi, isteğe bağlı (boşsa iletişim e-postası)')),
            array('bildirim_eposta', 'eposta', t('Yeni rezervasyon ve mesaj bildirimlerinin gideceği adres (boşsa iletişim e-postası)')),
            array('_smtp_test', 'smtp_test', t('Test e-postası')),
        )),
        'yazilar' => array(t('Yazılar'), array(
            array('karsilama_basligi', 'metin_dil', t('Ana sayfa başlığı (boşsa restoranın adı)'), array('en' => 120)),
            array('karsilama_metni', 'uzun_dil', t('Ana sayfa karşılama yazısı (Markdown)'), array('en' => 5000, 'satir' => 5)),
            array('hakkimizda_metni', 'uzun_dil', t('Hakkımızda sayfası (boşsa sayfa ve menü bağlantısı görünmez)'), array('en' => 20000, 'satir' => 8)),
            array('hakkimizda_bicim', 'secim', t('Hakkımızda sayfasının biçimi'), array('secenek' => icerik_bicimleri())),
            array('alt_bilgi', 'metin_dil', t('Sayfanın en altındaki kısa yazı, isteğe bağlı'), array('en' => 300)),
            array('bakim_metni', 'uzun_dil', t('Bakım modundaki yazı, isteğe bağlı'), array('en' => 600, 'satir' => 2)),
        )),
        'sistem' => array(t('Sistem'), array(
            array('site_adresi', 'adres', t('Sitenin tam adresi (QR kodları ve e-postalardaki bağlantılar bununla kurulur)')),
            array('bakim_modu', 'onay', t('Bakım modu: ziyaretçiler bakım sayfası görür, personel çalışmaya devam eder')),
            array('surum_denetimi', 'onay', t('GitHub\'da yeni sürüm kontrolü: yeni sürüm çıkınca panelde haber ver (günde bir kez denetlenir; kapalıyken dışarıya hiç istek gitmez)')),
            array('_cron', 'cron', t('Zamanlanmış görev (cron)')),
        )),
    );
    return $s;
}

function saat_farki_secenekleri() {
    $liste = array();
    for ($d = -720; $d <= 840; $d += 15) {
        $isaret = $d < 0 ? '-' : '+';
        $liste[(string)$d] = 'UTC' . $isaret . sprintf('%02d:%02d', intdiv(abs($d), 60), abs($d) % 60);
    }
    return $liste;
}

$sekmeler = ayar_sekmeleri();
$gun_adlari = gun_adlari();

if (panel_post_denetle($dosya)) {
    panel_izin('ayar', $dosya);
    $islem = girdi('islem');
    if ($islem === 'kapali_ekle') {
        $tarih = girdi('kapali_tarih');
        if (!is_string($tarih) || !tarih_gecerli($tarih)) panel_hata(t('Kapalı gün için geçerli bir tarih seç.'), $dosya . '?sekme=saatler', 'kapali-tarih');
        sorgu('INSERT INTO kapali_gunler (tarih, aciklama_tr, aciklama_en) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE aciklama_tr = VALUES(aciklama_tr), aciklama_en = VALUES(aciklama_en)',
              array($tarih, trim(girdi_metin('kapali_aciklama', 120)) ?: null, trim(girdi_metin('kapali_aciklama_en', 120)) ?: null));
        islem_kaydet('ayar', t('Kapalı gün eklendi: %s', $tarih));
        panel_sonuc(t('%s kapalı gün olarak eklendi.', gun_yaz($tarih)), $dosya . '?sekme=saatler', '', array('yenile' => true));
    }
    if ($islem === 'kapali_sil') {
        $g = tek_satir('SELECT * FROM kapali_gunler WHERE id = ?', array(sayi_girdisi('kapali_id')));
        if (!$g) panel_hata(t('Kayıt bulunamadı.'), $dosya . '?sekme=saatler');
        sorgu('DELETE FROM kapali_gunler WHERE id = ?', array($g['id']));
        islem_kaydet('ayar', t('Kapalı gün kaldırıldı: %s', $g['tarih']));
        panel_sonuc(t('%s artık kapalı gün değil.', gun_yaz($g['tarih'])), $dosya . '?sekme=saatler', '', array('yenile' => true));
    }
    if ($islem === 'eposta_test') {
        $adres = trim(girdi_metin('test_adres', 120));
        if ($adres === '') $adres = (string)(oturum_kullanici()['eposta'] ?? '') ?: bildirim_adresi();
        if (!filter_var($adres, FILTER_VALIDATE_EMAIL)) panel_hata(t('Test e-postasının gideceği geçerli bir adres yaz.'), $dosya . '?sekme=eposta', 'test-adres');
        if (sinir_asildi('eposta_test', 10, 3600)) panel_hata(t('Bir saatte en fazla 10 test e-postası gönderilebilir.'), $dosya . '?sekme=eposta');
        sinir_kaydet('eposta_test');
        $hata = '';
        $tamam = eposta_gonder($adres, t('%s: test e-postası', ayar('site_adi', 'Restoran')), t('Bu bir test e-postasıdır. Bunu okuyorsan e-posta ayarların çalışıyor.') . "\n\n" . tam_adres(''), $hata);
        $yol = smtp_ayarli_mi() ? t('SMTP ile') : t('sunucunun kendi gönderimiyle (SMTP ayarlanmadı)');
        if ($tamam) panel_sonuc(t('Test e-postası %s adresine %s gönderildi. Gelen kutusunu ve gereksiz klasörünü denetle.', $adres, $yol), $dosya . '?sekme=eposta');
        panel_hata(t('Test e-postası gönderilemedi: %s', $hata !== '' ? $hata : t('bilinmeyen hata')), $dosya . '?sekme=eposta', 'smtp_sunucu');
    }
    if ($islem !== 'kaydet') panel_hata(t('Geçersiz işlem.'), $dosya);

    $sekme = isset($sekmeler[girdi('sekme')]) ? girdi('sekme') : 'genel';
    $don = $dosya . '?sekme=' . $sekme;
    $kayit = array();
    foreach ($sekmeler as $sk => $s) {
        foreach ($s[1] as $a) {
            list($anahtar, $tur) = $a; $o = isset($a[3]) ? $a[3] : array();
            $hata_don = $dosya . '?sekme=' . $sk;
            $en = isset($o['en']) ? $o['en'] : 255;
            switch ($tur) {
                case 'metin': case 'uzun':
                    $d = trim(girdi_metin($anahtar, $en));
                    if (!empty($o['zorunlu']) && $d === '') panel_hata(t('%s boş olamaz.', $a[2]), $hata_don, 'a-' . $anahtar);
                    $kayit[$anahtar] = $d; break;
                case 'metin_dil': case 'uzun_dil':
                    $kayit[$anahtar] = trim(girdi_metin($anahtar, $en));
                    $kayit[$anahtar . '_en'] = trim(girdi_metin($anahtar . '_en', $en)); break;
                case 'onay':
                    $kayit[$anahtar] = evet_mi($anahtar) ? '1' : '0'; break;
                case 'secim':
                    $d = girdi($anahtar);
                    if (is_string($d) && isset($o['secenek'][$d])) $kayit[$anahtar] = $d; break;
                case 'sayi':
                    $d = girdi($anahtar);
                    if (is_string($d) && $d !== '') {
                        if (!ctype_digit($d) || (int)$d < $o['min'] || (int)$d > $o['max']) panel_hata(t('%s, %d ile %d arasında olmalı.', $a[2], $o['min'], $o['max']), $hata_don, 'a-' . $anahtar);
                        $kayit[$anahtar] = (string)(int)$d;
                    } else $kayit[$anahtar] = '';
                    break;
                case 'eposta':
                    $d = trim(girdi_metin($anahtar, 120));
                    if ($d !== '' && !filter_var($d, FILTER_VALIDATE_EMAIL)) panel_hata(t('%s geçerli bir e-posta adresi değil.', $a[2]), $hata_don, 'a-' . $anahtar);
                    $kayit[$anahtar] = $d; break;
                case 'adres':
                    $d = trim(girdi_metin($anahtar, 300));
                    if ($d !== '' && (!preg_match('#^https?://[^\s<>"]+$#i', $d) || !filter_var($d, FILTER_VALIDATE_URL))) panel_hata(t('%s adresi http:// ya da https:// ile başlayan geçerli bir adres olmalı.', $a[2]), $hata_don, 'a-' . $anahtar);
                    if ($anahtar === 'site_adresi') $d = rtrim($d, '/');
                    $kayit[$anahtar] = $d; break;
                case 'parola':
                    $d = isset($_POST[$anahtar]) && is_string($_POST[$anahtar]) ? $_POST[$anahtar] : '';
                    if (evet_mi($anahtar . '_sil')) $kayit[$anahtar] = '';
                    elseif ($d !== '') {
                        if (strlen($d) > 300) panel_hata(t('Parola çok uzun.'), $hata_don, 'a-' . $anahtar);
                        $kayit[$anahtar] = gizle($d);
                    }
                    break;
                case 'calisma':
                    $ac = girdi_dizi('gun_acik', 'post'); $bas = girdi_dizi('gun_ac', 'post'); $bit = girdi_dizi('gun_kapa', 'post');
                    $saatler = array();
                    for ($g = 1; $g <= 7; $g++) {
                        $acik = isset($ac[$g]);
                        $b = isset($bas[$g]) ? $bas[$g] : ''; $k = isset($bit[$g]) ? $bit[$g] : '';
                        if ($acik && (!saat_gecerli($b) || !saat_gecerli($k))) panel_hata(t('%s için açılış ve kapanış saatini yaz.', $gun_adlari[$g]), $hata_don, 'gun-ac-' . $g);
                        $saatler[$g] = array('acik' => $acik ? 1 : 0, 'ac' => saat_gecerli($b) ? $b : '12:00', 'kapa' => saat_gecerli($k) ? $k : '23:00');
                    }
                    $kayit['calisma_saatleri'] = json_encode($saatler); break;
                case 'rez_alanlari':
                    $secili = girdi_dizi('rez_alan', 'post');
                    foreach (masa_alanlari() as $k => $ad) if ($k !== 'diger') $kayit['rez_alan_' . $k] = in_array($k, $secili, true) ? '1' : '0';
                    break;
                case 'cron':
                    if (evet_mi('cron_yenile') || ayar('cron_anahtari') === '') $kayit['cron_anahtari'] = bin2hex(random_bytes(20));
                    break;
            }
        }
    }
    if (isset($kayit['zaman_dilimi']) && !in_array($kayit['zaman_dilimi'], DateTimeZone::listIdentifiers(), true)) unset($kayit['zaman_dilimi']);
    $gorsel_hata = '';
    foreach (array('logo', 'favicon', 'banner') as $g) {
        if (evet_mi('gorsel_sil_' . $g)) gorsel_kaldir($g);
        if (isset($_FILES['gorsel_' . $g]) && is_array($_FILES['gorsel_' . $g]) && isset($_FILES['gorsel_' . $g]['error']) && !is_array($_FILES['gorsel_' . $g]['error'])) {
            $h = '';
            if (gorsel_yukle($g, $_FILES['gorsel_' . $g], $h) === false) $gorsel_hata .= ' ' . $h;
        }
    }
    $eski = ayarlari_yukle();
    $degisen = array();
    foreach ($kayit as $k => $v) if (!isset($eski[$k]) || (string)$eski[$k] !== (string)$v) $degisen[] = $k;
    ayarlari_kaydet($kayit);
    if ($degisen) islem_kaydet('ayar', mb_substr(implode(', ', array_map(function ($k) { return $k === 'smtp_sifre' ? 'smtp_sifre (***)' : $k; }, $degisen)), 0, 480));
    if (in_array('bakim_modu', $degisen, true)) islem_kaydet('bakim', $kayit['bakim_modu'] === '1' ? t('Bakım modu açıldı') : t('Bakım modu kapatıldı'));
    if ($gorsel_hata !== '') panel_hata(t('Ayarlar kaydedildi ama görsel yüklenemedi:') . $gorsel_hata, $don, 'gorsel-logo');
    panel_sonuc(t('Ayarlar kaydedildi.'), $don, '', array('yenile' => true));
}

$ac_sekme = isset($sekmeler[girdi('sekme')]) ? girdi('sekme') : 'genel';
panel_ust(t('Ayarlar'));
if (!smtp_ayarli_mi()) echo '<p class="mesaj mesaj-uyari" role="note">' . e(t('SMTP ayarlanmadı. E-postalar sunucunun kendi gönderimiyle gider; E-posta (SMTP) sekmesinden ayarlayabilirsin.')) . '</p>';

// Sekme düğmeleri: betik açılınca görünür olur.
echo '<div class="sekmeler" role="tablist" aria-label="' . e(t('Ayar bölümleri')) . '" hidden>';
foreach ($sekmeler as $k => $s) echo '<button type="button" role="tab" id="sekme-' . e($k) . '" aria-controls="bolum-' . e($k) . '" aria-selected="' . ($k === $ac_sekme ? 'true' : 'false') . '"' . ($k === $ac_sekme ? '' : ' tabindex="-1"') . '>' . e($s[0]) . '</button>';
echo '</div>';

echo '<form method="post" action="' . e(bag($dosya)) . '" class="form ayar-formu" enctype="multipart/form-data" data-yerinde="evet" data-sekmeli="evet">' . csrf_alan();
echo '<input type="hidden" name="islem" value="kaydet"><input type="hidden" name="sekme" value="' . e($ac_sekme) . '" data-acik-sekme="evet">';
foreach ($sekmeler as $sk => $s) {
    echo '<section class="kutu sekme-bolumu" id="bolum-' . e($sk) . '" role="tabpanel" aria-labelledby="sekme-' . e($sk) . '" tabindex="-1" data-sekme="' . e($sk) . '">';
    echo '<h2>' . e($s[0]) . '</h2>';
    foreach ($s[1] as $a) ayar_alani_bas($a, $gun_adlari);
    echo '</section>';
}
echo '<button type="submit" class="dugme birincil">' . e(t('Ayarları kaydet')) . '</button></form>';
// Ana formun dışındaki küçük formlar: düğmeler form özniteliğiyle bunlara bağlanır.
echo '<form method="post" action="' . e(bag($dosya)) . '" id="kapali-ekle-formu" data-yerinde="evet">' . csrf_alan() . '<input type="hidden" name="islem" value="kapali_ekle"></form>';
echo '<form method="post" action="' . e(bag($dosya)) . '" id="kapali-sil-formu" data-yerinde="evet" data-onay="' . e(t('Bu kapalı gün kaldırılsın mı?')) . '">' . csrf_alan() . '<input type="hidden" name="islem" value="kapali_sil"></form>';
echo '<form method="post" action="' . e(bag($dosya)) . '" id="eposta-test-formu" data-yerinde="evet">' . csrf_alan() . '<input type="hidden" name="islem" value="eposta_test"></form>';
panel_alt();

function ayar_alani_bas($a, $gun_adlari) {
    list($anahtar, $tur, $etiket) = $a;
    $o = isset($a[3]) ? $a[3] : array();
    $id = 'a-' . $anahtar;
    $deger = (string)ayar($anahtar);
    $en = isset($o['en']) ? ' maxlength="' . (int)$o['en'] . '"' : '';
    switch ($tur) {
        case 'metin':
            echo '<div class="alan"><label for="' . e($id) . '">' . e($etiket) . '</label><input id="' . e($id) . '" name="' . e($anahtar) . '"' . $en . (!empty($o['zorunlu']) ? ' required' : '') . ' value="' . e($deger) . '"></div>'; break;
        case 'uzun':
            echo '<div class="alan"><label for="' . e($id) . '">' . e($etiket) . '</label><textarea id="' . e($id) . '" name="' . e($anahtar) . '"' . $en . ' rows="' . (int)($o['satir'] ?? 3) . '">' . e($deger) . '</textarea></div>'; break;
        case 'metin_dil': case 'uzun_dil':
            echo '<fieldset><legend>' . e($etiket) . '</legend>';
            foreach (array('' => t('Türkçe'), '_en' => t('İngilizce')) as $ek => $dil) {
                $d = (string)ayar($anahtar . $ek);
                if ($tur === 'metin_dil') echo '<div class="alan"><label for="' . e($id . $ek) . '">' . e($dil) . '</label><input id="' . e($id . $ek) . '" name="' . e($anahtar . $ek) . '"' . $en . ($ek ? ' lang="en"' : '') . ' value="' . e($d) . '"></div>';
                else echo '<div class="alan"><label for="' . e($id . $ek) . '">' . e($dil) . '</label><textarea id="' . e($id . $ek) . '" name="' . e($anahtar . $ek) . '"' . $en . ($ek ? ' lang="en"' : '') . ' rows="' . (int)($o['satir'] ?? 3) . '">' . e($d) . '</textarea></div>';
            }
            echo '</fieldset>'; break;
        case 'onay':
            $v = ayar_var_mi($anahtar) ? $deger === '1' : ayar_acik($anahtar, ayar_varsayilani($anahtar));
            echo '<div class="alan onay"><input type="checkbox" id="' . e($id) . '" name="' . e($anahtar) . '" value="1"' . isaret($v) . '><label for="' . e($id) . '">' . e($etiket) . '</label></div>'; break;
        case 'secim':
            $v = ayar($anahtar, ayar_varsayilani($anahtar));
            echo '<div class="alan"><label for="' . e($id) . '">' . e($etiket) . '</label><select id="' . e($id) . '" name="' . e($anahtar) . '">';
            foreach ($o['secenek'] as $k => $ad) echo '<option value="' . e($k) . '"' . sec($v, $k) . '>' . e($ad) . '</option>';
            echo '</select></div>'; break;
        case 'sayi':
            $v = ayar($anahtar, ayar_varsayilani($anahtar));
            echo '<div class="alan alan-kisa"><label for="' . e($id) . '">' . e($etiket) . '</label><input type="number" id="' . e($id) . '" name="' . e($anahtar) . '" min="' . (int)$o['min'] . '" max="' . (int)$o['max'] . '" value="' . e($v) . '"></div>'; break;
        case 'eposta':
            echo '<div class="alan"><label for="' . e($id) . '">' . e($etiket) . '</label><input type="email" id="' . e($id) . '" name="' . e($anahtar) . '" maxlength="120" value="' . e($deger) . '"></div>'; break;
        case 'adres':
            echo '<div class="alan"><label for="' . e($id) . '">' . e($etiket) . '</label><input type="url" id="' . e($id) . '" name="' . e($anahtar) . '" maxlength="300" value="' . e($deger) . '" placeholder="https://"></div>'; break;
        case 'parola':
            $var = ayar_var_mi($anahtar);
            echo '<div class="alan"><label for="' . e($id) . '">' . e($etiket . ($var ? ', ' . t('kayıtlı; değiştirmeyeceksen boş bırak') : '')) . '</label><input type="password" id="' . e($id) . '" name="' . e($anahtar) . '" autocomplete="new-password" maxlength="300"></div>';
            if ($var) echo '<div class="alan onay"><input type="checkbox" id="' . e($id) . '-sil" name="' . e($anahtar) . '_sil" value="1"><label for="' . e($id) . '-sil">' . e(t('Kayıtlı parolayı sil')) . '</label></div>';
            break;
        case 'bilgi':
            echo '<p class="ipucu">' . e($etiket) . '</p>'; break;
        case 'gorseller':
            echo '<fieldset><legend>' . e($etiket) . '</legend>';
            foreach (array('logo', 'favicon', 'banner') as $g) {
                $ad = gorsel_turleri()[$g]['ad'];
                if (gorsel_var_mi($g)) {
                    echo '<p><img src="' . e(gorsel_bagi($g)) . '" alt="' . e(t('Şu anki %s', $ad)) . '" class="onizleme"></p>';
                    echo '<div class="alan onay"><input type="checkbox" id="gorsel-sil-' . $g . '" name="gorsel_sil_' . $g . '" value="1"><label for="gorsel-sil-' . $g . '">' . e(t('%s kaldır', $ad)) . '</label></div>';
                }
                echo '<div class="alan"><label for="gorsel-' . $g . '">' . e(t('%s yükle', $ad)) . '</label><input type="file" id="gorsel-' . $g . '" name="gorsel_' . $g . '" accept="' . ($g === 'favicon' ? 'image/png,image/webp,image/x-icon,.ico' : 'image/jpeg,image/png,image/webp,image/gif') . '"></div>';
            }
            echo '</fieldset>'; break;
        case 'calisma':
            echo '<fieldset><legend>' . e($etiket) . '</legend>';
            foreach (calisma_saatleri() as $g => $s) {
                echo '<fieldset class="satir-grubu"><legend>' . e($gun_adlari[$g]) . '</legend>';
                echo '<div class="alan onay"><input type="checkbox" id="gun-acik-' . $g . '" name="gun_acik[' . $g . ']" value="1"' . isaret($s['acik']) . '><label for="gun-acik-' . $g . '">' . e(t('Açık')) . '</label></div>';
                echo '<div class="alan alan-kisa"><label for="gun-ac-' . $g . '">' . e(t('Açılış')) . '</label><input type="time" id="gun-ac-' . $g . '" name="gun_ac[' . $g . ']" value="' . e($s['ac']) . '"></div>';
                echo '<div class="alan alan-kisa"><label for="gun-kapa-' . $g . '">' . e(t('Kapanış (gece yarısını geçebilir)')) . '</label><input type="time" id="gun-kapa-' . $g . '" name="gun_kapa[' . $g . ']" value="' . e($s['kapa']) . '"></div>';
                echo '</fieldset>';
            }
            echo '</fieldset>'; break;
        case 'kapali':
            echo '<fieldset><legend>' . e($etiket) . '</legend><p class="ipucu">' . e(t('Bayram, tadilat gibi kapalı olacağın günler. Bu günlerde rezervasyon ve QR siparişi alınmaz.')) . '</p>';
            $liste = tum_satirlar('SELECT * FROM kapali_gunler WHERE tarih >= ? ORDER BY tarih', array(bugun()));
            if ($liste) {
                echo '<ul>';
                foreach ($liste as $k) echo '<li>' . e(gun_yaz($k['tarih']) . ($k['aciklama_tr'] ? ', ' . $k['aciklama_tr'] : '')) . ' <button type="submit" class="dugme kucuk" form="kapali-sil-formu" name="kapali_id" value="' . (int)$k['id'] . '">' . e(t('Kaldır: %s', gun_yaz($k['tarih']))) . '</button></li>';
                echo '</ul>';
            } else echo '<p>' . e(t('Önümüzdeki günlerde kapalı gün yok.')) . '</p>';
            echo '<div class="alan"><label for="kapali-tarih">' . e(t('Yeni kapalı gün')) . '</label><input type="date" id="kapali-tarih" name="kapali_tarih" form="kapali-ekle-formu"></div>';
            echo '<div class="alan"><label for="kapali-aciklama">' . e(t('Açıklama, Türkçe, isteğe bağlı')) . '</label><input id="kapali-aciklama" name="kapali_aciklama" maxlength="120" form="kapali-ekle-formu"></div>';
            echo '<div class="alan"><label for="kapali-aciklama-en">' . e(t('Açıklama, İngilizce')) . '</label><input id="kapali-aciklama-en" name="kapali_aciklama_en" maxlength="120" lang="en" form="kapali-ekle-formu"></div>';
            echo '<button type="submit" class="dugme" form="kapali-ekle-formu">' . e(t('Kapalı günü ekle')) . '</button></fieldset>'; break;
        case 'rez_alanlari':
            echo '<fieldset><legend>' . e($etiket) . '</legend>';
            $secili = rezervasyon_alanlari();
            foreach (masa_alanlari() as $k => $ad) {
                if ($k === 'diger') continue;
                echo '<div class="alan onay"><input type="checkbox" id="rez-alan-' . e($k) . '" name="rez_alan[]" value="' . e($k) . '"' . isaret(isset($secili[$k])) . '><label for="rez-alan-' . e($k) . '">' . e($ad) . '</label></div>';
            }
            echo '</fieldset>'; break;
        case 'smtp_test':
            echo '<fieldset><legend>' . e($etiket) . '</legend><p class="ipucu">' . e(t('Önce ayarları kaydet, sonra test et. Test kayıtlı ayarlarla gönderilir.')) . '</p>';
            echo '<div class="alan"><label for="test-adres">' . e(t('Test e-postasının gideceği adres (boşsa senin adresin)')) . '</label><input type="email" id="test-adres" name="test_adres" maxlength="120" form="eposta-test-formu"></div>';
            echo '<button type="submit" class="dugme" form="eposta-test-formu">' . e(t('Test e-postası gönder')) . '</button></fieldset>'; break;
        case 'cron':
            $anahtar_c = ayar('cron_anahtari');
            echo '<fieldset><legend>' . e($etiket) . '</legend><p>' . e(t('Hatırlatma e-postaları ve temizlik site ziyaret edildikçe kendiliğinden yapılır. Sunucunda cron kurabiliyorsan daha düzenli olur. Saatte bir çalışacak şekilde şu komutlardan birini ekle:')) . '</p>';
            echo '<pre><code>php ' . e(dirname(__DIR__) . '/cron.php') . '</code></pre>';
            if ($anahtar_c !== '') echo '<pre><code>wget -q -O /dev/null "' . e(tam_adres('cron.php?anahtar=' . $anahtar_c)) . '"</code></pre>';
            echo '<div class="alan onay"><input type="checkbox" id="cron-yenile" name="cron_yenile" value="1"><label for="cron-yenile">' . e(t('Yeni cron anahtarı üret (eski adres çalışmaz olur)')) . '</label></div></fieldset>'; break;
    }
}

// Kurulumda yazılmamış ayarların varsayılanları, sitenin kullandığıyla aynı.
function ayar_varsayilani($anahtar) {
    $v = array();
    foreach (modul_tanimlari() as $k => $m) $v[$k] = $m['v'];
    $v += array('acilmamis_masada_cagri' => '0', 'saat_disi_siparis_engeli' => '1', 'rez_elle_onay' => '1', 'rez_eposta_zorunlu' => '0',
               'rez_hatirlatma' => '1', 'mesaj_bildirimi' => '1', 'cok_dilli' => '1', 'bakim_modu' => '0', 'surum_denetimi' => '0',
               'qr_guvenlik' => 'pin', 'qr_onay' => 'ilk', 'qr_oturum_saat' => '4', 'canli_aralik' => '10', 'site_dili' => 'tr', 'panel_dili' => 'tr',
               'zaman_dilimi' => 'Europe/Istanbul', 'saat_yontemi' => 'dilim', 'saat_farki_dakika' => '180', 'smtp_guvenlik' => 'tls', 'smtp_port' => '587',
               'rez_kapasite' => '40', 'rez_aralik' => '30', 'rez_sure' => '120', 'rez_en_cok_kisi' => '12', 'rez_en_cok_gun' => '60', 'rez_on_sure' => '60',
               'rez_son_dakika' => '60', 'rez_iptal_son_saat' => '2', 'gecikme_mutfak' => '20', 'gecikme_bar' => '10', 'is_gunu_bitis' => '05:00',
               'gun_sonu_saklama' => '60', 'gun_sonu_eposta' => '0', 'hakkimizda_bicim' => 'markdown', 'para_birimi' => 'TL', 'para_kodu' => 'TRY');
    return isset($v[$anahtar]) ? $v[$anahtar] : '';
}
