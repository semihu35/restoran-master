<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Garson ekranı: çağrılar, onay bekleyen QR siparişleri, servise hazır kalemler ve açık masalar.
 */
require_once __DIR__ . '/ekran_ortak.php';
$dosya = 'mekan/garson.php';
giris_zorunlu('garson');

if (panel_post_denetle($dosya)) {
    panel_izin('garson', $dosya);
    $islem = girdi('islem');
    if ($islem === 'cagri') {
        if (!cagri_coz(sayi_girdisi('cagri'))) panel_hata(t('Çağrı bulunamadı ya da başka biri ilgilendi.'), $dosya);
        panel_sonuc(t('Çağrı kapatıldı.'), $dosya, '', array('canli' => true));
    }
    if ($islem === 'onayla') {
        panel_izin('siparis', $dosya);
        if (!siparis_onayla(sayi_girdisi('siparis'))) panel_hata(t('Sipariş bulunamadı ya da zaten onaylanmış.'), $dosya);
        panel_sonuc(t('Sipariş onaylandı, hazırlanmaya gönderildi.'), $dosya, '', array('canli' => true));
    }
    if ($islem === 'reddet') {
        panel_izin('siparis', $dosya);
        $s = tek_satir("SELECT id FROM siparisler WHERE id = ? AND durum = 'onay'", array(sayi_girdisi('siparis')));
        if (!$s) panel_hata(t('Sipariş bulunamadı ya da zaten işlenmiş.'), $dosya);
        $hata = siparis_iptal($s['id'], girdi_metin('neden', 200));
        if ($hata) panel_hata($hata, $dosya);
        panel_sonuc(t('Sipariş reddedildi.'), $dosya, '', array('canli' => true));
    }
    if ($islem === 'servis') {
        panel_izin('siparis', $dosya);
        $n = kalem_durum_degistir(sayi_girdisi('siparis'), null, 'teslim', sayi_girdisi('kalem'));
        if (!$n) panel_hata(t('Servis edilecek kalem bulunamadı.'), $dosya);
        panel_sonuc(t('Servis edildi olarak işaretlendi.'), $dosya, '', array('canli' => true));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

$b = ekran_bolumleri('garson');
panel_ust(t('Garson ekranı'), 'ekran');
canli_ust_bas('garson');
$basliklar = array(
    'cagrilar' => array(t('Garson çağrıları ve hesap istekleri'), t('Bekleyen çağrı yok.'), 'ul'),
    'onaylar' => array(t('Onay bekleyen QR siparişleri'), t('Onay bekleyen sipariş yok.'), 'div'),
    'servis' => array(t('Servise hazır'), t('Servise hazır kalem yok.'), 'div'),
    'masalar' => array(t('Açık masalar'), t('Açık masa yok.'), 'ul'),
);
foreach ($basliklar as $ad => $bb) {
    if (!isset($b[$ad])) continue;
    echo '<section aria-labelledby="b-' . e($ad) . '"><h2 id="b-' . e($ad) . '">' . e($bb[0]) . '</h2>';
    bolum_bas($ad, $b[$ad], $bb[0], $bb[1], $bb[2]);
    echo '</section>';
}
if (siparis_acik_mi()) {
echo '<div class="dugmeler">';
panel_dugmesi('mekan/masalar.php', t('Masalar ve adisyonlar'), array(), 'dugme birincil');
echo '</div>';
}
panel_alt();
