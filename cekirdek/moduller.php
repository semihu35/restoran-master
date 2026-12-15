<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Açılıp kapatılabilen özellikler. Her özellik ayarlarda bir onay kutusudur; kapalı özellik
 * ziyaretçi sayfalarından, panel menüsünden ve yetki kutularından kalkar, sunucu da isteği reddeder.
 * Bağlı özellik, bağlı olduğu özellik kapalıyken de kapalı sayılır (örneğin sipariş kapalıyken bar ekranı).
 *
 * İki kullanım biçimi vardır:
 *  - Siparişli: garson ve isteğe bağlı olarak misafir QR'dan sipariş verir, mutfak, bar, adisyon, ödeme ve gün sonu çalışır.
 *  - Sadece QR menü (siparis_acik kapalı): masadaki QR kodu yalnızca menüyü gösterir. Masa oturumu, PIN,
 *    sipariş düğmesi ve sipariş ekranları yoktur. Garson çağırma ve hesap isteme ayrı ayrı açılabilir.
 */

function modul_tanimlari() {
    return array(
        'siparis_acik' => array('v' => '1', 'bagli' => null, 'ad' => t('Sipariş, adisyon ve ödeme (kapalıysa sadece QR menü olarak çalışır)')),
        'qr_siparis' => array('v' => '1', 'bagli' => 'siparis_acik', 'ad' => t('Misafir QR menüden kendisi sipariş verebilsin')),
        'garson_cagri' => array('v' => '1', 'bagli' => null, 'ad' => t('Masadan "Garson çağır" düğmesi')),
        'hesap_iste' => array('v' => '1', 'bagli' => null, 'ad' => t('Masadan "Hesabı iste" düğmesi')),
        'bar_ekrani' => array('v' => '0', 'bagli' => 'siparis_acik', 'ad' => t('Ayrı bar ekranı (kapalıysa bar ürünleri doğrudan garsona düşer)')),
        'servis_sirasi' => array('v' => '1', 'bagli' => 'siparis_acik', 'ad' => t('Servis sırası: ana yemek ve tatlı, garson başlatınca mutfağa düşer')),
        'kisi_numarasi' => array('v' => '1', 'bagli' => 'siparis_acik', 'ad' => t('Kalemlere kişi numarası verme ve hesabı kişiye göre bölme')),
        'gecikme_uyarisi' => array('v' => '1', 'bagli' => 'siparis_acik', 'ad' => t('Mutfak ve barda gecikme uyarısı')),
        'gun_sonu' => array('v' => '1', 'bagli' => 'siparis_acik', 'ad' => t('Gün sonu raporları ve kasa kapanışı')),
        'bahsis' => array('v' => '1', 'bagli' => 'siparis_acik', 'ad' => t('Bahşiş kaydı (hesaba hiçbir zaman eklenmez)')),
        'stok_takibi' => array('v' => '1', 'bagli' => 'siparis_acik', 'ad' => t('Günlük adet stoğu (kapalıyken de "bugün yok" işaretlenebilir)')),
        'fiyat_tarihi_goster' => array('v' => '1', 'bagli' => null, 'ad' => t('Menüde ürünün son fiyat güncelleme tarihini göster')),
        'rez_acik' => array('v' => '1', 'bagli' => null, 'ad' => t('Rezervasyon')),
        'bekleme_listesi' => array('v' => '1', 'bagli' => null, 'ad' => t('Bekleme listesi')),
        'yorumlar_acik' => array('v' => '1', 'bagli' => null, 'ad' => t('Değerlendirmeler')),
        'iletisim_acik' => array('v' => '1', 'bagli' => null, 'ad' => t('İletişim formu')),
        'ziyaret_sayaci' => array('v' => '1', 'bagli' => null, 'ad' => t('Ziyaretçi sayacı (kişisel bilgi tutmaz, yalnızca günlük adet)')),
    );
}

function modul_acik($ad) {
    static $onbellek = array();
    if (isset($onbellek[$ad])) return $onbellek[$ad];
    $t = modul_tanimlari();
    if (!isset($t[$ad])) return $onbellek[$ad] = false;
    $acik = ayar_acik($ad, $t[$ad]['v']);
    if ($acik && $t[$ad]['bagli'] !== null) $acik = modul_acik($t[$ad]['bagli']);
    return $onbellek[$ad] = $acik;
}

function siparis_acik_mi() {
    return modul_acik('siparis_acik');
}

// Yetkinin çalışması için açık olması gereken özellikler. Listede olmayan yetki her zaman kullanılabilir.
// Garson ekranı sadece QR menü kipinde de çağrıları göstermek için açık kalır.
function yetki_modulleri() {
    return array(
        'garson' => function () { return siparis_acik_mi() || modul_acik('garson_cagri') || modul_acik('hesap_iste'); },
        'mutfak' => 'siparis_acik', 'bar' => 'bar_ekrani',
        'siparis' => 'siparis_acik', 'masa_yonet' => 'siparis_acik', 'iptal' => 'siparis_acik',
        'odeme' => 'siparis_acik', 'duzeltme' => 'siparis_acik', 'ikram' => 'siparis_acik', 'odeme_iptal' => 'siparis_acik',
        'gun_sonu' => 'gun_sonu', 'bahsis' => 'bahsis',
        'rezervasyon' => 'rez_acik', 'bekleme' => 'bekleme_listesi', 'yorum' => 'yorumlar_acik', 'mesaj' => 'iletisim_acik',
    );
}

function yetki_modulu_acik_mi($izin) {
    $m = yetki_modulleri();
    if (!isset($m[$izin])) return true;
    return is_callable($m[$izin]) ? (bool)call_user_func($m[$izin]) : modul_acik($m[$izin]);
}
