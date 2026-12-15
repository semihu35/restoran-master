<?php
// İki dilli arayüz. Metinler kodun içinde Türkçe yazılır; İngilizce karşılıkları dil/en.php dosyasındadır.
// Karşılığı olmayan metin Türkçe gösterilir, hiçbir yazı kaybolmaz.

function dil_kodlari() {
    return array('tr' => 'Türkçe', 'en' => 'English');
}

function panel_baglami($deger = null) {
    static $panel = false;
    if ($deger !== null) $panel = (bool)$deger;
    return $panel;
}

function aktif_dil($yeni = null) {
    static $dil = null;
    if ($yeni !== null && isset(dil_kodlari()[$yeni])) { $dil = $yeni; return $dil; }
    if ($dil !== null) return $dil;
    $dil = 'tr';
    if (panel_baglami()) {
        $k = function_exists('oturum_kullanici') ? oturum_kullanici() : null;
        if ($k && isset(dil_kodlari()[$k['dil']])) $dil = $k['dil'];
        else $dil = ayar('panel_dili', 'tr');
    } else {
        $secilen = isset($_SESSION['dil']) ? $_SESSION['dil'] : (isset($_COOKIE['dil']) ? $_COOKIE['dil'] : '');
        if (is_string($secilen) && isset(dil_kodlari()[$secilen])) $dil = $secilen;
        else $dil = ayar('site_dili', 'tr');
    }
    if (!isset(dil_kodlari()[$dil])) $dil = 'tr';
    return $dil;
}

function ziyaretci_dilini_ayarla($kod) {
    if (!isset(dil_kodlari()[$kod])) return;
    $_SESSION['dil'] = $kod;
    setcookie('dil', $kod, array('expires' => time() + 31536000, 'path' => bag(''), 'httponly' => true, 'samesite' => 'Lax', 'secure' => https_mi()));
    aktif_dil($kod);
}

function ceviri_tablosu($dil) {
    static $tablolar = array();
    if (!isset($tablolar[$dil])) {
        $dosya = dirname(__DIR__) . '/dil/' . $dil . '.php';
        $tablolar[$dil] = ($dil !== 'tr' && preg_match('/^[a-z]{2}$/', $dil) && file_exists($dosya)) ? require $dosya : array();
    }
    return $tablolar[$dil];
}

// t('Masa %s', 'Bahçe 3') biçiminde kullanılır.
function t($metin, ...$degerler) {
    $dil = aktif_dil();
    $tablo = ceviri_tablosu($dil);
    $sonuc = isset($tablo[$metin]) ? $tablo[$metin] : $metin;
    return $degerler ? vsprintf($sonuc, $degerler) : $sonuc;
}

// Veri tabanındaki iki dilli alan: İngilizce boşsa Türkçesi gösterilir.
function cift($satir, $alan) {
    if (aktif_dil() === 'en' && isset($satir[$alan . '_en']) && trim((string)$satir[$alan . '_en']) !== '') return $satir[$alan . '_en'];
    return isset($satir[$alan . '_tr']) ? $satir[$alan . '_tr'] : '';
}

function gun_adlari() {
    return array(1 => t('Pazartesi'), 2 => t('Salı'), 3 => t('Çarşamba'), 4 => t('Perşembe'),
                 5 => t('Cuma'), 6 => t('Cumartesi'), 7 => t('Pazar'));
}

function ay_adlari() {
    return array(1 => t('Ocak'), 2 => t('Şubat'), 3 => t('Mart'), 4 => t('Nisan'), 5 => t('Mayıs'), 6 => t('Haziran'),
                 7 => t('Temmuz'), 8 => t('Ağustos'), 9 => t('Eylül'), 10 => t('Ekim'), 11 => t('Kasım'), 12 => t('Aralık'));
}
