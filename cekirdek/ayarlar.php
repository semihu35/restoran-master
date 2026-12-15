<?php
// Site ayarları anahtar değer olarak tek tabloda tutulur.

function ayarlari_yukle($yenile = false) {
    static $ayarlar = null;
    if ($ayarlar === null || $yenile) {
        $ayarlar = array();
        foreach (tum_satirlar('SELECT anahtar, deger FROM ayarlar') as $satir) {
            $ayarlar[$satir['anahtar']] = $satir['deger'];
        }
    }
    return $ayarlar;
}

function ayar($anahtar, $varsayilan = '') {
    $ayarlar = ayarlari_yukle();
    return isset($ayarlar[$anahtar]) && $ayarlar[$anahtar] !== '' && $ayarlar[$anahtar] !== null ? $ayarlar[$anahtar] : $varsayilan;
}

function ayar_var_mi($anahtar) {
    $ayarlar = ayarlari_yukle();
    return isset($ayarlar[$anahtar]) && trim((string)$ayarlar[$anahtar]) !== '';
}

function ayar_acik($anahtar, $varsayilan = '0') {
    return ayar($anahtar, $varsayilan) === '1';
}

function ayar_kaydet($anahtar, $deger, $yenile = true) {
    sorgu('INSERT INTO ayarlar (anahtar, deger) VALUES (?, ?) ON DUPLICATE KEY UPDATE deger = VALUES(deger)',
        array($anahtar, (string)$deger));
    if ($yenile) ayarlari_yukle(true);
}

function ayarlari_kaydet($dizi) {
    foreach ($dizi as $anahtar => $deger) ayar_kaydet($anahtar, $deger, false);
    ayarlari_yukle(true);
}

// İki dilli ayar: İngilizce arayüzde _en anahtarı doluysa o, değilse Türkçe olan.
function ayar_dil($anahtar, $varsayilan = '') {
    if (aktif_dil() === 'en' && ayar_var_mi($anahtar . '_en')) return ayar($anahtar . '_en');
    return ayar($anahtar, $varsayilan);
}

function sosyal_hesaplar() {
    $tanim = array(
        'sosyal_facebook' => 'Facebook', 'sosyal_instagram' => 'Instagram', 'sosyal_x' => 'X',
        'sosyal_tiktok' => 'TikTok', 'sosyal_youtube' => 'YouTube', 'sosyal_telegram' => 'Telegram',
        'sosyal_tripadvisor' => 'Tripadvisor', 'sosyal_google' => 'Google'
    );
    $liste = array();
    foreach ($tanim as $anahtar => $ad) {
        $adres = ayar($anahtar);
        if ($adres !== '' && preg_match('#^https?://#i', $adres)) $liste[] = array('ad' => $ad, 'adres' => $adres);
    }
    return $liste;
}
